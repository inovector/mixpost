<?php

namespace Inovector\Mixpost\SocialProviders\Pixelfed\Concerns;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Support\SocialProviderResponse;
use Inovector\Mixpost\Util;

trait ManagesResources
{
    public function getAccount(): SocialProviderResponse
    {
        $response = Http::withToken($this->getAccessToken()['access_token'])
            ->get("$this->serverUrl/api/$this->apiVersion/accounts/verify_credentials");

        return $this->buildResponse($response, function () use ($response) {
            $account = $response->json();

            return [
                'id' => $account['id'],
                'name' => $account['display_name'] ?: $account['username'],
                'username' => $account['username'],
                'image' => $account['avatar'],
                'data' => array_filter([
                    'server' => $this->values['data']['server'],
                    ...$this->getServerLimits(),
                ]),
            ];
        });
    }

    /**
     * The caption length and the number of items a post can carry, as the server sets them.
     */
    protected function getServerLimits(): array
    {
        try {
            $instance = Http::get("$this->serverUrl/api/$this->apiVersion/instance")->json();
        } catch (\Exception) {
            return [];
        }

        if (! is_array($instance)) {
            return [];
        }

        return array_filter([
            'max_chars' => (int) Arr::get($instance, 'configuration.statuses.max_characters'),
            'max_media_count' => (int) Arr::get($instance, 'configuration.statuses.max_media_attachments'),
        ]);
    }

    public function publishPost(string $text, Collection $media, array $params = []): SocialProviderResponse
    {
        // Pixelfed is a photo and video sharing platform: every post must include media.
        if ($media->isEmpty()) {
            return $this->response(SocialProviderResponseStatus::ERROR, ['A Pixelfed post needs at least one photo or video.']);
        }

        $mediaResponse = $this->uploadMedia($media);

        if ($mediaResponse->hasError()) {
            return $mediaResponse;
        }

        $response = $this->getHttpClient()::withToken($this->getAccessToken()['access_token'])
            ->withHeaders([
                'Idempotency-Key' => Str::uuid()->toString(),
            ])
            ->post("$this->serverUrl/api/$this->apiVersion/statuses", [
                'status' => $text,
                'media_ids' => $mediaResponse->ids,
            ]);

        return $this->buildResponse($response, function () use ($response) {
            return [
                'id' => $response->json()['id'],
            ];
        });
    }

    public function uploadMedia(Collection $media): SocialProviderResponse
    {
        $maxItems = $this->values['data']['max_media_count'] ?? Util::config('social_provider_options.pixelfed.media_limit', 20);

        $ids = [];

        foreach ($media->slice(0, $maxItems) as $item) {
            $stream = $item->readStream();

            $response = $this->buildResponse(
                $this->getHttpClient()::timeout(60 * 10)
                    ->withToken($this->getAccessToken()['access_token'])
                    ->attach('file', $stream['stream'])
                    ->post("$this->serverUrl/api/v2/media")
            );

            Util::closeAndDeleteStreamResource($stream);

            if ($response->hasExceededRateLimit()) {
                return $response;
            }

            if ($response->hasError()) {
                return $response->useContext([
                    "File {$item['name']}: $response->error",
                ]);
            }

            if (! $response->id()) {
                return $this->response(SocialProviderResponseStatus::ERROR, ['upload_failed']);
            }

            // A video comes back without a `url` while the server is still processing it,
            // and a post with an unprocessed attachment is rejected.
            if (! $response->url) {
                $ready = Util::performTaskWithDelay(function () use ($response) {
                    $media = $this->getMedia($response->id());

                    return $media->isOk() && $media->url ? $media : null;
                }, 30);

                if (! $ready) {
                    return $this->response(SocialProviderResponseStatus::ERROR, [
                        "File {$item['name']}: the server is still processing it. Try again later.",
                    ]);
                }
            }

            $ids[] = $response->id();
        }

        return $this->response(SocialProviderResponseStatus::OK, [
            'ids' => $ids,
        ]);
    }

    public function getMedia(string $id): SocialProviderResponse
    {
        return $this->buildResponse(
            $this->getHttpClient()::withToken($this->getAccessToken()['access_token'])
                ->get("$this->serverUrl/api/$this->apiVersion/media/$id")
        );
    }

    public function getAccountMetrics(): SocialProviderResponse
    {
        $response = Http::withToken($this->getAccessToken()['access_token'])
            ->get("$this->serverUrl/api/$this->apiVersion/accounts/verify_credentials");

        return $this->buildResponse($response);
    }

    public function getUserStatuses(string $userId, string $maxId = ''): SocialProviderResponse
    {
        $params = [
            'exclude_replies' => true,
            'only_media' => true,
            'limit' => 40,
        ];

        if ($maxId) {
            $params['max_id'] = $maxId;
        }

        $response = Http::withToken($this->getAccessToken()['access_token'])
            ->get("$this->serverUrl/api/$this->apiVersion/accounts/$userId/statuses", $params);

        return $this->buildResponse($response, function () use ($response) {
            return [
                'data' => $response->json(),
            ];
        });
    }

    public function deletePost($id): SocialProviderResponse
    {
        $response = Http::withToken($this->getAccessToken()['access_token'])
            ->delete("$this->serverUrl/api/$this->apiVersion/statuses/$id");

        // The post was already deleted on the server.
        if ($response->notFound()) {
            return $this->response(SocialProviderResponseStatus::OK, []);
        }

        return $this->buildResponse($response);
    }
}
