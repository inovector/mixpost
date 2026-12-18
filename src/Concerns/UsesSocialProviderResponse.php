<?php

namespace Inovector\Mixpost\Concerns;

use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Support\SocialProviderResponse;

trait UsesSocialProviderResponse
{
    // Wait before a provider that gave no time of its own is tried again.
    protected const DEFAULT_RETRY_AFTER = 5 * 60;

    public function response(
        SocialProviderResponseStatus $status,
        array $context,
        bool $rateLimitAboutToBeExceeded = false,
        int $retryAfter = 0,
        bool $isAppLevel = false): SocialProviderResponse
    {
        return new SocialProviderResponse($status, $context, $rateLimitAboutToBeExceeded, $retryAfter, $isAppLevel);
    }

    public function pendingResponse(array $state, int $retryAfter = 0): SocialProviderResponse
    {
        return $this->response(SocialProviderResponseStatus::PENDING, [], retryAfter: $retryAfter)
            ->withResumeState($state);
    }
}
