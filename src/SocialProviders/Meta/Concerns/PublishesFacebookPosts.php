<?php

namespace Inovector\Mixpost\SocialProviders\Meta\Concerns;

use GuzzleHttp\Exception\ConnectException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Inovector\Mixpost\Concerns\ResumesPublishing;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Support\SocialProviderResponse;
use Inovector\Mixpost\Util;
use Throwable;

trait PublishesFacebookPosts
{
    use ResumesPublishing;

    protected function publishFeedPost(string $text, Collection $media, array $state): SocialProviderResponse
    {
        // `attached_media` supports only images
        $photos = $this->uploadPhotos($media->filter(fn (Media $item) => $item->isImage())->values(), $state);

        if (! $photos->isOk()) {
            return $photos;
        }

        $params = [
            'message' => $text,
            'access_token' => $this->accessToken(),
        ];

        if ($photos->ids) {
            $params['attached_media'] = array_map(fn (string $id) => ['media_fbid' => $id], $photos->ids);
        }

        // Not retried when the connection drops: the post may be out already, and Facebook would publish it twice.
        $response = $this->getHttpClient()::timeout(60)->post($this->pageUrl('feed'), $params);

        $result = $this->buildResponse($response, function () use ($response) {
            return [
                'id' => $response->json()['id'],
            ];
        });

        return $result->hasExceededRateLimit() ? $result->withResumeState(['photos' => $photos->ids]) : $result;
    }

    /**
     * Uploads a few photos at a time. The ones Facebook took are kept in the state, by position, so
     * another attempt only sends what is missing.
     */
    protected function uploadPhotos(Collection $photos, array $state): SocialProviderResponse
    {
        $ids = $state['photos'] ?? [];
        $startedAt = microtime(true);

        foreach ($photos->diffKeys($ids)->chunk(5) as $chunk) {
            if ($this->uploadBudgetExhausted($startedAt)) {
                return $this->pendingResponse(['photos' => $ids]);
            }

            $failure = null;
            $lostConnection = false;

            foreach ($this->sendPhotos($chunk) as $position => $response) {
                // Older Laravel versions hand back the Guzzle exception from a pool.
                if ($response instanceof ConnectionException || $response instanceof ConnectException) {
                    $lostConnection = true;

                    continue;
                }

                if ($response instanceof Throwable) {
                    throw $response;
                }

                $result = $this->buildResponse($response);

                if ($result->isOk() && $result->id()) {
                    $ids[$position] = $result->id();

                    continue;
                }

                $failure ??= $this->photoFailure($photos[$position], $result);
            }

            if ($failure) {
                return $failure->hasExceededRateLimit() ? $failure->withResumeState(['photos' => $ids]) : $failure;
            }

            if ($lostConnection) {
                return $this->retryLostConnection(array_merge($state, ['photos' => $ids]));
            }
        }

        ksort($ids);

        return $this->response(SocialProviderResponseStatus::OK, ['ids' => array_values($ids)]);
    }

    /**
     * @return array<int, Response|Throwable>
     */
    private function sendPhotos(Collection $photos): array
    {
        $streams = $photos->map(fn (Media $photo) => $photo->readStream());

        try {
            return $this->getHttpClient()::pool(fn (Pool $pool) => $streams->map(
                fn (array $stream, int $position) => $pool->as((string) $position)
                    ->timeout(120)
                    ->attach('source', $stream['stream'])
                    ->post($this->pageUrl('photos'), [
                        'published' => false,
                        'access_token' => $this->accessToken(),
                    ])
            )->all());
        } finally {
            $streams->each(fn (array $stream) => Util::closeAndDeleteStreamResource($stream));
        }
    }

    private function photoFailure(Media $photo, SocialProviderResponse $result): SocialProviderResponse
    {
        if ($result->hasExceededRateLimit() || $result->isUnauthorized()) {
            return $result;
        }

        $reason = $result->{'error.error_user_msg'} ?: $result->{'error.message'} ?: 'upload failed';

        return $this->response(SocialProviderResponseStatus::ERROR, ["File $photo->name: $reason"]);
    }

    protected function publishVideo(string $text, Media $video, array $state): SocialProviderResponse
    {
        if (! isset($state['finished'])) {
            $upload = $this->uploadVideo($video, $state);

            if (! $upload->isOk()) {
                return $upload;
            }

            return $this->finishVideo($text, $video, $upload->context());
        }

        return $this->resolveVideoPost($state);
    }

    /**
     * Facebook keeps the upload session, so another attempt carries on from the last offset.
     */
    protected function uploadVideo(Media $video, array $state): SocialProviderResponse
    {
        if (! isset($state['upload_session_id'])) {
            try {
                $session = $this->buildResponse($this->getHttpClient()::post($this->pageUrl('videos'), [
                    'upload_phase' => 'start',
                    'file_size' => $video->size,
                    'access_token' => $this->accessToken(),
                ]));
            } catch (ConnectionException) {
                return $this->retryLostConnection($state);
            }

            if (! $session->isOk()) {
                return $session;
            }

            $state = Arr::only($session->context(), ['upload_session_id', 'video_id', 'start_offset', 'end_offset']);
        }

        if ((int) $state['start_offset'] === (int) $state['end_offset']) {
            return $this->response(SocialProviderResponseStatus::OK, $state);
        }

        $startedAt = microtime(true);
        $stream = $video->readStream();

        try {
            while ((int) $state['start_offset'] !== (int) $state['end_offset']) {
                if ($this->uploadBudgetExhausted($startedAt)) {
                    return $this->pendingResponse($state);
                }

                $chunk = stream_get_contents($stream['stream'], $state['end_offset'] - $state['start_offset'], (int) $state['start_offset']);

                $response = $this->buildResponse(
                    $this->getHttpClient()::timeout(120)
                        ->attach('video_file_chunk', $chunk, $video->name, ['Content-Type' => $video->mime_type])
                        ->post($this->pageUrl('videos'), [
                            'upload_phase' => 'transfer',
                            'upload_session_id' => $state['upload_session_id'],
                            'start_offset' => $state['start_offset'],
                            'access_token' => $this->accessToken(),
                        ])
                );

                if ($response->hasExceededRateLimit()) {
                    return $response->withResumeState($state);
                }

                if ($response->hasError()) {
                    return $response;
                }

                $state = array_merge($state, Arr::only($response->context(), ['start_offset', 'end_offset']));
                unset($state['lost_connections']);
            }
        } catch (ConnectionException) {
            return $this->retryLostConnection($state);
        } finally {
            Util::closeAndDeleteStreamResource($stream);
        }

        return $this->response(SocialProviderResponseStatus::OK, $state);
    }

    protected function finishVideo(string $text, Media $video, array $state): SocialProviderResponse
    {
        $params = [
            'upload_phase' => 'finish',
            'upload_session_id' => $state['upload_session_id'],
            'access_token' => $this->accessToken(),
            'description' => $text,
        ];

        // Without the conversion, `readStream` would return the video itself.
        $thumb = $video->getConversion('thumb') ? $video->readStream('thumb') : null;

        if ($thumb) {
            $params['thumb'] = $thumb['stream'];
        }

        try {
            $response = $this->buildResponse(
                $this->getHttpClient()::timeout(120)->asMultipart()->post($this->pageUrl('videos'), $params)
            );
        } catch (ConnectionException) {
            // Facebook may have taken the request. Ask about the video instead of sending it again.
            return $this->pollAgain(['video_id' => $state['video_id'], 'finished' => false]);
        } finally {
            if ($thumb) {
                Util::closeAndDeleteStreamResource($thumb);
            }
        }

        if ($response->hasExceededRateLimit()) {
            return $response->withResumeState($state);
        }

        if ($response->hasError()) {
            return $response;
        }

        if (! $response->success) {
            return $this->response(SocialProviderResponseStatus::ERROR, ['Error uploading video file.']);
        }

        return $this->pollAgain(['video_id' => $state['video_id'], 'finished' => true]);
    }

    /**
     * Facebook encodes the video after the upload, and only then is there a post, or an error.
     * `finished` tells whether Facebook confirmed that it took the video.
     */
    protected function resolveVideoPost(array $state): SocialProviderResponse
    {
        $videoId = $state['video_id'];

        try {
            $video = $this->buildResponse($this->getHttpClient()::get("$this->apiUrl/$this->apiVersion/$videoId", [
                'fields' => 'post_id,status',
                'access_token' => $this->accessToken(),
            ]));
        } catch (ConnectionException) {
            $video = $this->pendingResponse([]);
        }

        if ($video->isOk() && in_array($video->{'status.video_status'}, ['error', 'expired'])) {
            $reason = $video->{'status.processing_phase.errors.0.message'} ?: 'Facebook could not process the video.';

            return $this->response(SocialProviderResponseStatus::ERROR, [$reason]);
        }

        $postId = $video->isOk() ? $video->post_id : null;

        if ($postId && $video->{'status.publishing_phase.status'} === 'complete') {
            return $this->videoPost($postId);
        }

        if ($pending = $this->pollAgain($state, maxPolls: 12)) {
            return $pending;
        }

        if (! $postId && ! $state['finished']) {
            return $this->response(SocialProviderResponseStatus::ERROR, ['The connection to the social network was lost.']);
        }

        // Facebook has the video and is only slow to confirm. The link works with the video id too.
        return $postId ? $this->videoPost($postId) : $this->response(SocialProviderResponseStatus::OK, ['id' => $videoId]);
    }

    private function videoPost(string $postId): SocialProviderResponse
    {
        return $this->response(SocialProviderResponseStatus::OK, [
            'id' => str_contains($postId, '_') ? $postId : "{$this->values['provider_id']}_$postId",
        ]);
    }

    private function pageUrl(string $edge): string
    {
        return "$this->apiUrl/$this->apiVersion/{$this->values['provider_id']}/$edge";
    }
}
