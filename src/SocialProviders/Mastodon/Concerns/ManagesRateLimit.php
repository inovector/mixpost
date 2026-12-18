<?php

namespace Inovector\Mixpost\SocialProviders\Mastodon\Concerns;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Support\SocialProviderResponse;

trait ManagesRateLimit
{
    /**
     * @param  $response  Response
     */
    public function buildResponse($response, ?Closure $okResult = null): SocialProviderResponse
    {
        $usage = $this->getRateLimitUsage($response->headers());

        // Not every server that speaks the Mastodon API reports its limits.
        $rateLimitAboutToBeExceeded = $usage['remaining'] !== null && $usage['remaining'] < 5;
        $retryAfter = $rateLimitAboutToBeExceeded ? 5 * 60 : $usage['retry_after'];

        if (in_array($response->status(), [200, 201, 202])) {
            return $this->response(
                SocialProviderResponseStatus::OK,
                $okResult ? $okResult() : ($response->json() ?? []),
                $rateLimitAboutToBeExceeded,
                $retryAfter
            );
        }

        if ($response->status() === 429) {
            $retryAfter = $usage['retry_after'] ?: self::DEFAULT_RETRY_AFTER;

            return $this->response(
                SocialProviderResponseStatus::EXCEEDED_RATE_LIMIT,
                $this->rateLimitExceedContext($retryAfter),
                $rateLimitAboutToBeExceeded,
                $retryAfter
            );
        }

        if ($response->status() === 401) {
            return $this->response(
                SocialProviderResponseStatus::UNAUTHORIZED,
                ['access_token_expired']
            );
        }

        return $this->response(
            SocialProviderResponseStatus::ERROR,
            $response->json() ?? ['error' => "The server answered with HTTP {$response->status()}."],
            $rateLimitAboutToBeExceeded,
            $retryAfter
        );
    }

    /**
     * Rate limit
     *
     * @see https://docs.joinmastodon.org/api/rate-limits/#headers
     * @see https://docs.joinmastodon.org/client/intro/#http
     * @see https://docs.joinmastodon.org/entities/Error
     */
    public function getRateLimitUsage(array $headers): array
    {
        $headers = array_change_key_case($headers, CASE_LOWER);

        $remaining = Arr::get($headers, 'x-ratelimit-remaining.0');
        $regainAccessAt = Carbon::parse(Arr::get($headers, 'x-ratelimit-reset.0'));

        return [
            'limit' => (int) Arr::get($headers, 'x-ratelimit-limit.0'),
            'remaining' => $remaining === null ? null : (int) $remaining,
            'retry_after' => max(0, $regainAccessAt->getTimestamp() - Carbon::now('UTC')->getTimestamp()),
        ];
    }
}
