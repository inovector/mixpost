<?php

namespace Inovector\Mixpost\Concerns\OAuth;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Support\SocialProviderResponse;

trait RefreshesAccessToken
{
    // Many OAuth providers rotate refresh tokens: each refresh mints a new refresh token and
    // invalidates the previous one. Two workers refreshing the same token at once would leave the
    // loser with invalid_grant and disconnect a healthy account, so every refresh for an account is
    // serialized through one lock and re-checked against the freshly persisted token before firing.
    protected int $refreshLockWait = 15;

    public function refreshTokenIfNeeded(): ?SocialProviderResponse
    {
        if (! $this->hasRefreshToken() || ! $this->tokenIsAboutToExpire()) {
            return null;
        }

        $accountId = $this->values['account_id'] ?? null;

        if (! $accountId) {
            return $this->refreshAccessToken();
        }

        try {
            return Cache::lock("mixpost:refresh-token:$accountId", $this->refreshLockSeconds())
                ->block($this->refreshLockWait, function () {
                    $this->syncTokenFromDatabase();

                    if (! $this->tokenIsAboutToExpire()) {
                        return null;
                    }

                    return $this->refreshAccessToken();
                });
        } catch (LockTimeoutException) {
            $this->syncTokenFromDatabase();

            return null;
        }
    }

    // Must outlast the provider's refresh request, or a second worker can spend the token mid-flight.
    protected function refreshLockSeconds(): int
    {
        return 30;
    }

    protected function refreshAccessToken(): ?SocialProviderResponse
    {
        $spentCredential = $this->refreshCredential();

        $response = $this->refreshToken();

        if ($response->hasError()) {
            // A concurrent reconnect (or refresh) may have replaced the token while this one was in
            // flight. If the stored credential has since changed, our failure is stale — swallow it
            // rather than disconnect an account that now holds a valid token.
            $this->syncTokenFromDatabase();

            if ($this->refreshCredential() !== $spentCredential) {
                return null;
            }

            return $response;
        }

        $this->updateToken($response->context());

        return null;
    }

    protected function syncTokenFromDatabase(): void
    {
        if ($account = Account::find($this->values['account_id'] ?? null)) {
            $this->useAccessToken($account->access_token->toArray());
        }
    }
}
