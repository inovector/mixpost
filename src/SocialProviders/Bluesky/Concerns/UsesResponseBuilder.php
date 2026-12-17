<?php

namespace Inovector\Mixpost\SocialProviders\Bluesky\Concerns;

use Closure;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Support\SocialProviderResponse;

trait UsesResponseBuilder
{
    /**
     * @param  $response  Response
     */
    public function buildResponse($response, ?Closure $okResult = null): SocialProviderResponse
    {
        $usage = $this->getRateLimitUsage($response->headers());

        $rateLimitAboutToBeExceeded = $usage['limit'] > 0 && $usage['remaining'] < 5;
        $retryAfter = $rateLimitAboutToBeExceeded ? 5 * 60 : $usage['retry_after'];

        if ($response->tooManyRequests()) {
            return $this->response(
                SocialProviderResponseStatus::EXCEEDED_RATE_LIMIT,
                $this->rateLimitExceedContext($usage['retry_after'] ?: 5 * 60),
                $rateLimitAboutToBeExceeded,
                $usage['retry_after'] ?: 5 * 60
            );
        }

        // A DPoP nonce challenge is also a 401, but it asks for a resend and says nothing about the token.
        if ($response->unauthorized() && $response->json('error') !== 'use_dpop_nonce') {
            return $this->response(
                SocialProviderResponseStatus::UNAUTHORIZED,
                ['access_token_expired'],
                $rateLimitAboutToBeExceeded,
                $retryAfter,
            );
        }

        // A server behind a proxy answers 5xx with a plain-text body.
        if ($response->serverError()) {
            return $this->response(
                SocialProviderResponseStatus::ERROR,
                ['server_error' => $response->status(), 'body' => Str::limit($response->body(), 500)],
                $rateLimitAboutToBeExceeded,
                $retryAfter,
            );
        }

        if ($response->failed() || $response->json('error')) {
            return $this->response(
                SocialProviderResponseStatus::ERROR,
                Arr::wrap($response->json() ?? $response->body()),
                $rateLimitAboutToBeExceeded,
                $retryAfter,
            );
        }

        $data = Arr::wrap($response->json());

        return $this->response(
            SocialProviderResponseStatus::OK,
            $okResult ? $okResult($data) : $data,
            $rateLimitAboutToBeExceeded,
            $retryAfter,
        );
    }

    /**
     * @see https://docs.bsky.app/docs/advanced-guides/rate-limits
     */
    public function getRateLimitUsage(array $headers): array
    {
        $headers = array_change_key_case($headers, CASE_LOWER);

        $reset = (int) Arr::get($headers, 'ratelimit-reset.0');

        return [
            'limit' => (int) Arr::get($headers, 'ratelimit-limit.0'),
            'remaining' => (int) Arr::get($headers, 'ratelimit-remaining.0'),
            'retry_after' => $reset ? max(0, (int) Carbon::now('UTC')->diffInSeconds(Carbon::createFromTimestamp($reset, 'UTC'))) : 0,
        ];
    }
}
