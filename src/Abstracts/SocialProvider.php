<?php

namespace Inovector\Mixpost\Abstracts;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inovector\Mixpost\Concerns\UsesSocialProviderResponse;
use Inovector\Mixpost\Contracts\SocialProvider as SocialProviderContract;
use Inovector\Mixpost\Http\Resources\AccountResource;
use Inovector\Mixpost\Models\Account;

abstract class SocialProvider implements SocialProviderContract
{
    use UsesSocialProviderResponse;

    // For some social service providers, it is enough that the user himself can manage the content.
    // But some providers, such as Facebook, require a user account to select some entities to manage (pages or groups).
    // When you need to change this value, just overwrite it in the provider class that extends this class.
    // In case of `false` value, `getEntities()` method is required.
    public bool $onlyUserAccount = true;

    public array $callbackResponseKeys = [];

    protected array $accessToken = [];

    protected Request $request;

    protected string $clientId = '';

    protected string $clientSecret = '';

    protected string $redirectUrl;

    protected array $values = [];

    const ACCESS_TOKEN_SESSION_NAME = 'mixpost_provider_access_token';

    public function __construct(Request $request, string $clientId, string $clientSecret, string $redirectUrl, array $values = [])
    {
        $this->request = $request;
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->redirectUrl = $redirectUrl;
        $this->values = $values;
    }

    public function identifier(): string
    {
        $className = basename(str_replace('\\', '/', get_class($this)));

        return Str::of($className)->replace('Provider', '')->snake();
    }

    // The account's public profile; an empty string when the network has none to link to.
    public static function externalAccountUrl(AccountResource $accountResource): string
    {
        return '';
    }

    public static function name(): string
    {
        $className = basename(str_replace('\\', '/', static::class));

        return Str::of($className)->replace('Provider', '');
    }

    public function isOnlyUserAccount(): bool
    {
        return $this->onlyUserAccount;
    }

    public function getCallbackResponse(): array
    {
        return $this->request->only($this->callbackResponseKeys);
    }

    // Use this method into web app. For example, in Controllers..etc.
    public function setAccessToken(array $token = []): void
    {
        $this->accessToken = $token;

        $this->request->session()->put(self::ACCESS_TOKEN_SESSION_NAME, $token);
    }

    public function getAccessToken()
    {
        if (! empty($this->accessToken)) {
            return $this->accessToken;
        }

        $token = $this->request->session()->get(self::ACCESS_TOKEN_SESSION_NAME);

        if (! $token) {
            throw new Exception('Missing Access Token.');
        }

        return $token;
    }

    // Use this method outside of web app. For example, in Jobs..etc.
    public function useAccessToken(array $token = []): static
    {
        $this->accessToken = $token;

        return $this;
    }

    public function forgetAccessToken(): void
    {
        $this->accessToken = [];
        $this->request->session()->forget(self::ACCESS_TOKEN_SESSION_NAME);
    }

    public function hasRefreshToken(): bool
    {
        return ! empty($this->refreshCredential());
    }

    // The stored value a refresh spends. Providers that identify it differently override this.
    protected function refreshCredential(): ?string
    {
        return Arr::get($this->getAccessToken(), 'refresh_token');
    }

    public function tokenIsAboutToExpire(): bool
    {
        $expires_in = $this->getAccessToken()['expires_in'] ?? null;

        if (! $expires_in) {
            return false;
        }

        $expiresAt = Carbon::createFromTimestamp($expires_in, 'UTC');
        $minutesAhead = Carbon::now('UTC')->addMinutes($this->refreshLeadTimeMinutes());

        return $expiresAt->lte($minutesAhead);
    }

    // How far ahead of expiry a token counts as due for refresh.
    protected function refreshLeadTimeMinutes(): int
    {
        return 12;
    }

    public function updateToken(array $newAccessToken): void
    {
        $accessToken = array_merge($this->getAccessToken(), $newAccessToken);

        $this->useAccessToken($accessToken);

        if ($account = Account::find($this->values['account_id'])) {
            $account->updateAccessToken($accessToken);
        }
    }

    public function getHttpClient(): Http
    {
        return resolve(Http::class);
    }

    public function buildUrlFromBase(string $url, array $params): string
    {
        return $url.'?'.http_build_query($params, '', '&');
    }

    public function rateLimitExceedContext(int $retryAfter, ?string $customText = null): array
    {
        $defaultText = 'The rate limit has been exceeded';
        $date = Carbon::now('UTC')->addSeconds($retryAfter)->format('Y-m-d H:i');

        return [
            'rate_limit_exceed' => true,
            'message' => $customText ?? $defaultText,
            'next_attempt_at' => $date,
        ];
    }
}
