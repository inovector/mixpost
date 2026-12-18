<?php

namespace Inovector\Mixpost\SocialProviders\Meta\Concerns;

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
        $headers = array_change_key_case($response->headers());
        $appUsage = $this->getAppUsage($headers);
        $businessUsage = $this->getBusinessUsage($headers);

        $rateLimitAboutToBeExceeded = false;
        $retryAfter = 0;
        $isAppLevel = false;

        // Check App usage
        if ($appUsage['call_count'] > 90 || $appUsage['total_time'] > 90 || $appUsage['total_cputime'] > 90) {
            $rateLimitAboutToBeExceeded = true;
            $retryAfter = $appUsage['retry_after'];
            $isAppLevel = true;
        }

        // Check Business usage. Close to the limit only holds the account back when Meta says for how long.
        if (! $isAppLevel && $businessUsage && $businessUsage['retry_after'] > 0 && ($businessUsage['call_count'] > 90 || $businessUsage['total_time'] > 90 || $businessUsage['total_cputime'] > 90)) {
            $rateLimitAboutToBeExceeded = true;
            $retryAfter = $businessUsage['retry_after'];
        }

        $json = $response->json();

        // An outage page carries no JSON, so it has no error to read.
        if (! is_array($json)) {
            $json = $response->successful() ? [] : ['error' => [
                'code' => $response->status(),
                'message' => "Facebook answered with HTTP {$response->status()}.",
            ]];
        }

        if (! Arr::has($json, 'error')) {
            return $this->response(
                SocialProviderResponseStatus::OK,
                $okResult ? $okResult() : $json,
                $rateLimitAboutToBeExceeded,
                $retryAfter,
                $isAppLevel
            );
        }

        $errorCode = Arr::get($json, 'error.code');

        $rateLimitError = in_array($errorCode, [4, 613, 80000, 80004, 80003, 80002, 80005, 80006, 32, 80001, 17, 80008, 80014, 80009]);

        if ($rateLimitError) {
            $retryAfter = $retryAfter ?: self::DEFAULT_RETRY_AFTER;

            return $this->response(
                SocialProviderResponseStatus::EXCEEDED_RATE_LIMIT,
                $this->rateLimitExceedContext($retryAfter, Arr::get($json, 'error.message')),
                $rateLimitAboutToBeExceeded,
                $retryAfter,
                $isAppLevel
            );
        }

        if ($errorCode === 190) {
            return $this->response(
                SocialProviderResponseStatus::UNAUTHORIZED,
                ['access_token_expired']
            );
        }

        return $this->response(
            SocialProviderResponseStatus::ERROR,
            $json,
            $rateLimitAboutToBeExceeded,
            $retryAfter,
            $isAppLevel
        );
    }

    /**
     * App Rate Limits
     *
     * @see https://developers.facebook.com/docs/graph-api/overview/rate-limiting#applications
     */
    public function getAppUsage(array $headers): array
    {
        $usage = Arr::get($headers, 'x-app-usage', []);
        $map = Arr::map($usage, fn ($item) => json_decode($item, true));

        return [
            'call_count' => Arr::get($map, '0.call_count', 0),
            'total_cputime' => Arr::get($map, '0.total_cputime', 0),
            'total_time' => Arr::get($map, '0.total_time', 0),
            'retry_after' => 60 * 60, // 1h
        ];
    }

    /**
     * Business Use Case Rate Limits
     *
     * @see https://developers.facebook.com/docs/graph-api/overview/rate-limiting#buc-rate-limits
     */
    public function getBusinessUsage(array $headers): ?array
    {
        if (! Arr::has($this->values, 'provider_id')) {
            return null;
        }

        $usage = Arr::get($headers, 'x-business-use-case-usage.0', []);

        if (! is_array($usage)) {
            $usage = json_decode($usage, true);
        }

        $usage = Arr::get($usage, "{$this->values['provider_id']}.0");

        return [
            'business' => $usage,
            'type' => Arr::get($usage, 'type'),
            'call_count' => Arr::get($usage, 'call_count', 0),
            'total_cputime' => Arr::get($usage, 'total_cputime', 0),
            'total_time' => Arr::get($usage, 'total_time', 0),
            'retry_after' => Arr::get($usage, 'estimated_time_to_regain_access', 0) * 60,
        ];
    }
}
