<?php

namespace Inovector\Mixpost\SocialProviders\Twitter\Concerns;

use Closure;
use Exception;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Support\SocialProviderResponse;
use Inovector\XOAuth\Exception\UnexpectedResponseException;
use Inovector\XOAuth\Http\Response;

trait ManagesRateLimit
{
    /**
     * @see https://docs.x.com/x-api/fundamentals/rate-limits
     */
    public function getRateLimitUsage(Response $response): array
    {
        $rateLimit = $response->rateLimit();

        // X sends no rate limit headers when the app's credentials don't match the selected tier.
        // A large `retry_after` would block the queue for nothing, so skip the check instead.
        if ($rateLimit->limit === null || $rateLimit->remaining === null || $rateLimit->resetAt === null) {
            return [
                'limit' => 100,
                'remaining' => 99,
                'retry_after' => 300,
            ];
        }

        return [
            'limit' => $rateLimit->limit,
            'remaining' => $rateLimit->remaining,
            'retry_after' => max(0, $rateLimit->resetAt->getTimestamp() - Carbon::now('UTC')->timestamp),
        ];
    }

    /**
     * @param  Response  $response
     */
    public function buildResponse($response, ?Closure $okResult = null): SocialProviderResponse
    {
        $usage = $this->getRateLimitUsage($response);
        $rateLimitAboutToBeExceeded = $usage['remaining'] < 5;

        if ($response->status() === 401) {
            return $this->response(
                SocialProviderResponseStatus::UNAUTHORIZED,
                ['access_token_expired']
            );
        }

        if ($response->status() === 429) {
            return $this->response(
                SocialProviderResponseStatus::EXCEEDED_RATE_LIMIT,
                $this->rateLimitExceedContext($usage['retry_after']),
                $rateLimitAboutToBeExceeded,
                $usage['retry_after']
            );
        }

        if ($response->status() === 403) {
            report(new Exception($response->body() ?: 'X API 403 error'));

            return $this->response(
                SocialProviderResponseStatus::ERROR,
                ['detail' => $response->problem()?->detail],
                $rateLimitAboutToBeExceeded,
                $usage['retry_after']
            );
        }

        try {
            $body = $response->object();
        } catch (UnexpectedResponseException) {
            report(new Exception("X API returned an unreadable body (HTTP {$response->status()})"));

            return $this->response(
                SocialProviderResponseStatus::ERROR,
                [],
                $rateLimitAboutToBeExceeded,
                $usage['retry_after']
            );
        }

        // Errors next to `data` are partial: X still returns the resources it could, and flags only
        // the fields it refused (e.g. non_public_metrics on tweets older than 30 days).
        if ($response->isSuccessful() && (! isset($body->errors) || isset($body->data))) {
            return $this->response(
                SocialProviderResponseStatus::OK,
                $okResult ? $okResult($body) : Arr::wrap($body),
                $rateLimitAboutToBeExceeded,
                $usage['retry_after']
            );
        }

        report(new Exception($response->body() ?: 'X API error'));

        return $this->response(
            SocialProviderResponseStatus::ERROR,
            Arr::wrap($body),
            $rateLimitAboutToBeExceeded,
            $usage['retry_after']
        );
    }
}
