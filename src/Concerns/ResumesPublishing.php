<?php

namespace Inovector\Mixpost\Concerns;

use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Support\SocialProviderResponse;

/**
 * For providers that publish over several attempts. Instead of keeping a worker busy, the provider
 * returns a pending response with its state, and gets the state back in `$params['resume']`.
 */
trait ResumesPublishing
{
    use UsesSocialProviderResponse;

    /**
     * How long one attempt uploads before a new one carries on, to stay inside the worker timeout.
     */
    protected function uploadBudgetExhausted(float $startedAt): bool
    {
        return microtime(true) - $startedAt >= 120;
    }

    /**
     * Only for requests that are safe to send twice.
     */
    protected function retryLostConnection(array $state): SocialProviderResponse
    {
        $lostConnections = ($state['lost_connections'] ?? 0) + 1;

        if ($lostConnections > 3) {
            return $this->response(SocialProviderResponseStatus::ERROR, ['The connection to the social network was lost.']);
        }

        return $this->pendingResponse(
            array_merge($state, ['lost_connections' => $lostConnections]),
            30 * $lostConnections
        );
    }

    /**
     * Null once the platform has been asked often enough.
     */
    protected function pollAgain(array $state, int $maxPolls = 30): ?SocialProviderResponse
    {
        $polls = ($state['polls'] ?? 0) + 1;

        if ($polls > $maxPolls) {
            return null;
        }

        return $this->pendingResponse(array_merge($state, ['polls' => $polls]), min(15 * $polls, 60));
    }
}
