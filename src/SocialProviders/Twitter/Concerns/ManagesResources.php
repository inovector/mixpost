<?php

namespace Inovector\Mixpost\SocialProviders\Twitter\Concerns;

use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Support\SocialProviderResponse;
use Inovector\XOAuth\Exception\MediaProcessingException;
use Inovector\XOAuth\Media\MediaCategory;
use Inovector\XOAuth\Media\MediaSource;
use Inovector\XOAuth\Media\MediaUploader;

trait ManagesResources
{
    public function getAccount(): SocialProviderResponse
    {
        if ($response = $this->prepareRequest()) {
            return $response;
        }

        $response = $this->api()->get('users/me', ['user.fields' => 'profile_image_url,created_at']);

        return $this->buildResponse($response, function ($body) {
            return [
                'id' => $body->data->id,
                'name' => $body->data->name,
                'username' => $body->data->username,
                'image' => str_replace('normal', '400x400', $body->data->profile_image_url),
            ];
        });
    }

    public function publishPost(string $text, Collection $media, array $params = []): SocialProviderResponse
    {
        if ($response = $this->prepareRequest()) {
            return $response;
        }

        try {
            $mediaResult = $this->uploadMedia($media);
        } catch (Exception $exception) {
            return $this->response(SocialProviderResponseStatus::ERROR, [$exception->getMessage()]);
        }

        if (! empty($mediaResult['errors'])) {
            return $this->response(SocialProviderResponseStatus::ERROR, $mediaResult['errors']);
        }

        $postParameters = ['text' => $text];

        if (! empty($mediaResult['ids'])) {
            $postParameters['media']['media_ids'] = $mediaResult['ids'];
        }

        $response = $this->api()->post('tweets', $postParameters);

        if ($response->status() !== 201) {
            report(new Exception($response->body() ?: 'An error occurred while creating the post.'));

            $problem = $response->problem();
            $title = $problem->title ?? '';
            $detail = $problem->detail ?? '';

            $error = trim("$title: $detail", ': ') ?: 'An error occurred while creating the post.';

            return $this->response(SocialProviderResponseStatus::ERROR, [$error]);
        }

        return $this->buildResponse($response, function ($body) {
            return [
                'id' => $body->data->id,
            ];
        });
    }

    public function uploadMedia(Collection $media): array
    {
        $uploader = $this->api()->media();

        $ids = [];
        $errors = [];

        foreach ($media as $item) {
            try {
                $ids[] = $this->uploadMediaItem($uploader, $item);
            } catch (MediaProcessingException) {
                $errors[] = "Failed to upload {$item->name} file.";
            }
        }

        return [
            'ids' => $ids,
            'errors' => $errors,
        ];
    }

    protected function uploadMediaItem(MediaUploader $uploader, Media $item): string
    {
        $category = match (true) {
            $item->isImageGif() => MediaCategory::TweetGif,
            $item->isVideo() => MediaCategory::TweetVideo,
            default => MediaCategory::TweetImage,
        };

        $readStream = $item->readStream();

        try {
            $source = $readStream
                ? MediaSource::fromResource($readStream['stream'], $item->mime_type)
                : MediaSource::spool(Http::timeout(60)->get($item->getUrl())->toPsrResponse()->getBody(), $item->mime_type);

            $uploaded = $uploader->waitUntilProcessed($uploader->upload($source, $category));
        } finally {
            ($readStream['temporaryDirectory'] ?? null)?->delete();
        }

        return $uploaded->id;
    }

    public function getAccountMetrics(): SocialProviderResponse
    {
        if ($response = $this->prepareRequest()) {
            return $response;
        }

        $response = $this->api()->get('users/me', ['user.fields' => 'public_metrics']);

        return $this->buildResponse($response, function ($body) {
            return [
                'followers_count' => $body->data->public_metrics->followers_count,
                'following_count' => $body->data->public_metrics->following_count,
                'tweet_count' => $body->data->public_metrics->tweet_count,
                'listed_count' => $body->data->public_metrics->listed_count,
            ];
        });
    }

    public function getUserTweetTimeline(string $userId, string $paginationToken = ''): SocialProviderResponse
    {
        if ($response = $this->prepareRequest()) {
            return $response;
        }

        $params = [
            'tweet.fields' => 'public_metrics,created_at,in_reply_to_user_id',
            'start_time' => Carbon::now('UTC')->subMonths(3)->startOfDay()->toRfc3339String(),
            'exclude' => 'retweets,replies',
            'max_results' => 100,
        ];

        if ($paginationToken) {
            $params['pagination_token'] = $paginationToken;
        }

        $response = $this->api()->get("users/$userId/tweets", $params);

        return $this->buildResponse($response, function ($body) {
            return [
                'data' => $body->data ?? [],
                'meta' => $body->meta ?? null,
            ];
        });
    }

    public function deletePost($id): SocialProviderResponse
    {
        return $this->response(SocialProviderResponseStatus::OK, []);
    }
}
