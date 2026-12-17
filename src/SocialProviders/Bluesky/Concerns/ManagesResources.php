<?php

namespace Inovector\Mixpost\SocialProviders\Bluesky\Concerns;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\SocialProviders\Bluesky\Helpers;
use Inovector\Mixpost\Support\SocialProviderResponse;
use Inovector\Mixpost\Util;

trait ManagesResources
{
    /**
     * @see https://docs.bsky.app/docs/api/com-atproto-repo-upload-blob
     */
    private const MAX_BLOB_SIZE = 976560; // ~0.93 MB

    private const VIDEO_SERVICE_URL = 'https://video.bsky.app/xrpc/';

    private const VIDEO_SERVICE_DID = 'did:web:video.bsky.app';

    public function getAccount(): SocialProviderResponse
    {
        if ($response = $this->refreshTokenIfNeeded()) {
            return $response;
        }

        $response = $this->client()->get('app.bsky.actor.getProfile', [
            'actor' => $this->getDid(),
        ]);

        return $this->buildResponse($response, function ($data) {
            return [
                'id' => $data['did'],
                'name' => ($data['displayName'] ?? null) ?: $data['handle'],
                'username' => $data['handle'],
                'image' => $data['avatar'] ?? '',
                'data' => [
                    'server' => $this->getServer(),
                ],
            ];
        });
    }

    public function publishPost(string $text, Collection $media, array $params = []): SocialProviderResponse
    {
        if ($response = $this->refreshTokenIfNeeded()) {
            return $response;
        }

        $parsed = Helpers::parseFacetsAndShortenText($text, $this->getServer());

        $record = [
            '$type' => 'app.bsky.feed.post',
            'text' => $parsed['text'],
            'facets' => $parsed['facets'],
            'createdAt' => Carbon::now('UTC')->toIso8601ZuluString('millisecond'),
        ];

        if ($video = $media->first(fn (Media $item) => $item->isVideo())) {
            $upload = $this->uploadVideo($video);

            if ($upload->hasError()) {
                return $upload;
            }

            $record['embed'] = [
                '$type' => 'app.bsky.embed.video',
                'video' => $upload->blob,
            ];
        } elseif ($media->isNotEmpty()) {
            $images = [];

            foreach ($media->filter(fn (Media $item) => $item->isImage())->take(4) as $item) {
                $upload = $this->uploadBlob($item);

                if ($upload->hasError()) {
                    return $upload;
                }

                $images[] = ['image' => $upload->blob, 'alt' => ''];
            }

            if ($images) {
                $record['embed'] = [
                    '$type' => 'app.bsky.embed.images',
                    'images' => $images,
                ];
            }
        }

        $response = $this->client()->post('com.atproto.repo.createRecord', [
            'repo' => $this->getDid(),
            'collection' => 'app.bsky.feed.post',
            'record' => $record,
        ]);

        // The AT-URI identifies the post: its URL and its deletion are built from it.
        return $this->buildResponse($response, fn ($data) => ['id' => $data['uri']]);
    }

    public function deletePost($id): SocialProviderResponse
    {
        if ($response = $this->refreshTokenIfNeeded()) {
            return $response;
        }

        $response = $this->client()->post('com.atproto.repo.deleteRecord', [
            'repo' => $this->getDid(),
            'collection' => 'app.bsky.feed.post',
            'rkey' => Str::afterLast($id, '/'),
        ]);

        return $this->buildResponse($response);
    }

    public function getAccountMetrics(): SocialProviderResponse
    {
        if ($response = $this->refreshTokenIfNeeded()) {
            return $response;
        }

        $response = $this->client()->get('app.bsky.actor.getProfile', [
            'actor' => $this->getDid(),
        ]);

        return $this->buildResponse($response, fn ($data) => [
            'followers' => (int) ($data['followersCount'] ?? 0),
        ]);
    }

    public function getAuthorFeed(string $cursor = ''): SocialProviderResponse
    {
        if ($response = $this->refreshTokenIfNeeded()) {
            return $response;
        }

        $response = $this->client()->get('app.bsky.feed.getAuthorFeed', array_filter([
            'actor' => $this->getDid(),
            'filter' => 'posts_no_replies',
            'limit' => 100,
            'cursor' => $cursor,
        ]));

        return $this->buildResponse($response);
    }

    /**
     * Images above the blob limit are sent as JPEG, lowering the quality and then the size until they fit.
     */
    public function uploadBlob(Media $media): SocialProviderResponse
    {
        $contents = $media->contents();

        if ($contents === null) {
            return $this->response(SocialProviderResponseStatus::ERROR, ["File {$media->name}: it could not be read."]);
        }

        $mimeType = $media->mime_type;

        if (strlen($contents) > self::MAX_BLOB_SIZE) {
            $contents = $this->compressImage($contents);
            $mimeType = 'image/jpeg';
        }

        return $this->buildResponse(
            $this->client()->withBody($contents, $mimeType)->post('com.atproto.repo.uploadBlob'),
            fn ($data) => ['blob' => $data['blob'] ?? null]
        );
    }

    private function compressImage(string $contents): string
    {
        $manager = ImageManager::usingDriver(GdDriver::class);

        foreach ([85, 75, 65, 50, 40] as $quality) {
            $compressed = $manager->decode($contents)->encode(new JpegEncoder(quality: $quality))->toString();

            if (strlen($compressed) <= self::MAX_BLOB_SIZE) {
                return $compressed;
            }
        }

        $width = $manager->decode($contents)->width();

        foreach ([0.75, 0.5, 0.4] as $scale) {
            $compressed = $manager->decode($contents)
                ->scaleDown(width: (int) ($width * $scale))
                ->encode(new JpegEncoder(quality: 70))
                ->toString();

            if (strlen($compressed) <= self::MAX_BLOB_SIZE) {
                return $compressed;
            }
        }

        return $manager->decode($contents)->scaleDown(width: 800)->encode(new JpegEncoder(quality: 60))->toString();
    }

    /**
     * A video goes to Bluesky's video service, and the post waits until it is processed. A video the
     * service refuses (unverified email, daily limit, length) fails the post instead of leaving it
     * without the video.
     *
     * @see https://docs.bsky.app/docs/tutorials/video
     */
    public function uploadVideo(Media $video): SocialProviderResponse
    {
        $limits = $this->checkVideoUploadLimits();

        if ($limits->hasError()) {
            return $limits;
        }

        $token = $this->serviceAuthToken('did:web:'.parse_url($this->getPdsUrl(), PHP_URL_HOST), 'com.atproto.repo.uploadBlob');

        if ($token->hasError()) {
            return $token;
        }

        if (! $stream = $video->readStream()) {
            return $this->response(SocialProviderResponseStatus::ERROR, ["File {$video->name}: it could not be read."]);
        }

        try {
            $response = $this->getHttpClient()::withToken($token->token)
                ->withBody($stream['stream'], $video->mime_type)
                ->withHeaders(['Content-Length' => $video->size])
                ->timeout(60 * 10)
                ->post(self::VIDEO_SERVICE_URL.'app.bsky.video.uploadVideo?'.http_build_query([
                    'did' => $this->getDid(),
                    'name' => basename($video->path),
                ]));
        } finally {
            Util::closeAndDeleteStreamResource($stream);
        }

        // The same file sent twice is answered 409 with the job that already holds it.
        if ($response->status() === 409 && $response->json('jobId')) {
            return $this->awaitVideoJob($response->json('jobId'));
        }

        $upload = $this->buildResponse($response);

        if ($upload->hasError()) {
            return $upload;
        }

        return $this->awaitVideoJob($upload->jobId ?? $upload->jobStatus['jobId'] ?? '');
    }

    private function checkVideoUploadLimits(): SocialProviderResponse
    {
        $token = $this->serviceAuthToken(self::VIDEO_SERVICE_DID, 'app.bsky.video.getUploadLimits');

        if ($token->hasError()) {
            return $token;
        }

        $limits = $this->buildResponse(
            $this->getHttpClient()::withToken($token->token)->get(self::VIDEO_SERVICE_URL.'app.bsky.video.getUploadLimits')
        );

        if ($limits->isOk() && ! $limits->canUpload) {
            return $this->response(SocialProviderResponseStatus::ERROR, [
                $limits->message ?? 'Bluesky does not allow this account to upload a video right now.',
            ]);
        }

        return $limits;
    }

    private function awaitVideoJob(string $jobId): SocialProviderResponse
    {
        $result = Util::performTaskWithDelay(function () use ($jobId) {
            try {
                $response = $this->getHttpClient()::get(self::VIDEO_SERVICE_URL.'app.bsky.video.getJobStatus', ['jobId' => $jobId]);
            } catch (ConnectionException) {
                return null;
            }

            $status = $this->buildResponse($response);

            if ($status->hasError()) {
                return $status;
            }

            $jobStatus = Arr::wrap($response->json('jobStatus'));

            if (($jobStatus['state'] ?? null) === 'JOB_STATE_FAILED') {
                return $this->response(SocialProviderResponseStatus::ERROR, [
                    $jobStatus['message'] ?? $jobStatus['error'] ?? 'Bluesky could not process the video.',
                ]);
            }

            if ($blob = $jobStatus['blob'] ?? null) {
                return $this->response(SocialProviderResponseStatus::OK, ['blob' => $blob]);
            }

            // Still processing: check again.
            return null;
        }, 5, 30, 20);

        return $result ?? $this->response(SocialProviderResponseStatus::ERROR, ['Bluesky is still processing the video. Try again later.']);
    }

    private function serviceAuthToken(string $audience, string $method): SocialProviderResponse
    {
        return $this->buildResponse($this->client()->get('com.atproto.server.getServiceAuth', [
            'aud' => $audience,
            'lxm' => $method,
            'exp' => Carbon::now('UTC')->addMinutes(30)->timestamp,
        ]));
    }
}
