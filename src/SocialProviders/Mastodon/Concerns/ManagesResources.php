<?php

namespace Inovector\Mixpost\SocialProviders\Mastodon\Concerns;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inovector\Mixpost\Concerns\ResumesPublishing;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Support\SocialProviderResponse;
use Inovector\Mixpost\Util;

trait ManagesResources
{
    use ResumesPublishing;

    public function getAccount(): SocialProviderResponse
    {
        $response = Http::withToken($this->getAccessToken()['access_token'])
            ->get("$this->serverUrl/api/$this->apiVersion/accounts/verify_credentials");

        return $this->buildResponse($response, function () use ($response) {
            $data = $response->json();

            return [
                'id' => $data['id'],
                'name' => $data['display_name'],
                'username' => $data['username'],
                'image' => $data['avatar'],
                'data' => [
                    'server' => $this->values['data']['server'],
                ],
            ];
        });
    }

    public function publishPost(string $text, Collection $media, array $params = []): SocialProviderResponse
    {
        $state = Arr::get($params, 'resume') ?: [];

        // The same key on every attempt, so the server drops a status it already created.
        $state['idempotency_key'] ??= Str::uuid()->toString();

        $mediaResponse = $this->uploadMedia($media, $state);

        if (! $mediaResponse->isOk()) {
            return $mediaResponse;
        }

        $ids = $mediaResponse->ids;
        $state = array_merge($state, ['ids' => $ids, 'processing' => []]);

        // Sent on every post, so it doesn't fall back to the visibility and quote setting of the user's Mastodon profile.
        $postParameters = [
            'status' => $text,
            'visibility' => 'public',
            'quote_approval_policy' => 'public',
        ];

        if (! empty($ids)) {
            $postParameters['media_ids'] = $ids;
        }

        try {
            $response = $this->getHttpClient()::withToken($this->getAccessToken()['access_token'])
                ->withHeaders([
                    'Idempotency-Key' => $state['idempotency_key'],
                ])
                ->post("$this->serverUrl/api/$this->apiVersion/statuses", $postParameters);
        } catch (ConnectionException) {
            return $this->retryLostConnection($state);
        }

        $result = $this->buildResponse($response, function () use ($response) {
            return [
                'id' => $response->json()['id'],
            ];
        });

        return $result->hasExceededRateLimit() ? $result->withResumeState($state) : $result;
    }

    /**
     * Every id the server returned is kept in the state, so another attempt only sends what is missing.
     */
    public function uploadMedia(Collection $media, array $state = []): SocialProviderResponse
    {
        $state = array_merge(['ids' => [], 'processing' => []], $state);
        $startedAt = microtime(true);

        foreach ($media->slice(0, 4)->values()->slice(count($state['ids'])) as $item) {
            if ($this->uploadBudgetExhausted($startedAt)) {
                return $this->pendingResponse($state);
            }

            $stream = $item->readStream();

            try {
                $response = $this->buildResponse(
                    $this->getHttpClient()::timeout(60 * 10)
                        ->withToken($this->getAccessToken()['access_token'])
                        ->attach('file', $stream['stream'])
                        ->post("$this->serverUrl/api/v2/media")
                );
            } catch (ConnectionException) {
                return $this->retryLostConnection($state);
            } finally {
                Util::closeAndDeleteStreamResource($stream);
            }

            if ($response->hasExceededRateLimit()) {
                return $response->withResumeState($state);
            }

            if ($response->isUnauthorized()) {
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

            $state['ids'][] = $response->id();
            unset($state['lost_connections']);

            // No `url` means the server is still processing the file.
            if (! $response->url) {
                $state['processing'][] = $response->id();
            }
        }

        return $this->settleMedia($state);
    }

    /**
     * A status whose media is still being processed is rejected, so wait until all of it is ready.
     */
    protected function settleMedia(array $state): SocialProviderResponse
    {
        while ($id = Arr::first($state['processing'])) {
            $media = $this->getMedia($id);

            if ($media->hasExceededRateLimit()) {
                return $media->withResumeState($state);
            }

            if ($media->hasError()) {
                return $media;
            }

            if ($media->isPending()) {
                return $this->pollAgain($state)
                    ?? $this->response(SocialProviderResponseStatus::ERROR, ['The server took too long to process the media.']);
            }

            array_shift($state['processing']);
        }

        return $this->response(SocialProviderResponseStatus::OK, [
            'ids' => $state['ids'],
        ]);
    }

    /**
     * Pending while the server is still processing the file, or cannot say.
     */
    public function getMedia(string $id): SocialProviderResponse
    {
        try {
            $response = $this->getHttpClient()::withToken($this->getAccessToken()['access_token'])
                ->get("$this->serverUrl/api/$this->apiVersion/media/$id");
        } catch (ConnectionException) {
            return $this->pendingResponse([]);
        }

        if ($response->status() === 206 || $response->serverError() || ($response->ok() && ! $response->json('url'))) {
            return $this->pendingResponse([]);
        }

        return $this->buildResponse($response);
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
            'exclude_reblogs' => true,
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
        return $this->response(SocialProviderResponseStatus::OK, []);
    }
}
