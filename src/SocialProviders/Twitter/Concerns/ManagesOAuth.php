<?php

namespace Inovector\Mixpost\SocialProviders\Twitter\Concerns;

use Illuminate\Validation\ValidationException;
use Inovector\Mixpost\Concerns\OAuth\UsesOAuthCodeChallenge;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Support\SocialProviderResponse;
use Inovector\XOAuth\Exception\InvalidGrantException;
use Inovector\XOAuth\Exception\XOAuthException;
use Inovector\XOAuth\OAuth2\AccessToken;
use Inovector\XOAuth\OAuth2\Scope;

trait ManagesOAuth
{
    use UsesOAuthCodeChallenge;

    protected function scopes(): array
    {
        return [Scope::TweetRead, Scope::TweetWrite, Scope::UsersRead, Scope::MediaWrite, Scope::OfflineAccess];
    }

    public function getAuthUrl(): string
    {
        $codeVerifier = $this->getCodeVerifier();

        try {
            $authorization = $this->client->oauth2()->authorizationRequest(
                redirectUri: $this->redirectUrl,
                scopes: $this->scopes(),
                state: $this->makeOAuthState($this->request),
                codeVerifier: $codeVerifier,
            );
        } catch (XOAuthException) {
            throw ValidationException::withMessages([
                'service_auth' => ['Could not start the X authorization. Check the X service credentials.'],
            ]);
        }

        $this->setCodeVerifierSession($this->request, $codeVerifier);

        return $authorization->url;
    }

    public function requestAccessToken(array $params): array
    {
        $codeVerifier = $this->getCodeVerifierSession($this->request);
        $stateIsValid = $this->oauthStateIsValid($this->request);

        $this->clearCodeVerifierSession($this->request);

        if (! $codeVerifier || ! $stateIsValid) {
            return ['error' => 'The page expired. Please try again.'];
        }

        try {
            $token = $this->client->oauth2()->exchangeCode($params['code'], $codeVerifier, $this->redirectUrl);
        } catch (XOAuthException $exception) {
            return ['error' => $exception->getMessage()];
        }

        return $this->tokenToArray($token);
    }

    public function refreshToken(?string $refreshToken = null): SocialProviderResponse
    {
        try {
            $token = $this->client->oauth2()->refresh($refreshToken ?: $this->getAccessToken()['refresh_token']);
        } catch (InvalidGrantException) {
            return $this->response(SocialProviderResponseStatus::UNAUTHORIZED, ['access_token_expired']);
        } catch (XOAuthException $exception) {
            return $this->response(SocialProviderResponseStatus::ERROR, [$exception->getMessage()]);
        }

        return $this->response(SocialProviderResponseStatus::OK, $this->tokenToArray($token));
    }

    // X switches the exchange off on 31 January 2027. Running it again rotates the pair, so only the
    // last result is valid.
    public function exchangeLegacyToken(): SocialProviderResponse
    {
        $token = $this->getAccessToken();

        try {
            $newToken = $this->client->oauth2()->exchangeOAuth1Token($token['oauth_token'], $token['oauth_token_secret']);
        } catch (InvalidGrantException) {
            return $this->response(SocialProviderResponseStatus::UNAUTHORIZED, ['access_token_expired']);
        } catch (XOAuthException $exception) {
            return $this->response(SocialProviderResponseStatus::ERROR, [$exception->getMessage()]);
        }

        return $this->response(SocialProviderResponseStatus::OK, $this->tokenToArray($newToken));
    }

    // OAuth 1.0a tokens stored before the move to OAuth 2.0; `mixpost:x-exchange-tokens` converts them.
    public function usesLegacyToken(): bool
    {
        return isset($this->getAccessToken()['oauth_token']);
    }

    // Runs before every API call: a legacy token cannot sign requests, and an access token lasts two hours.
    protected function prepareRequest(): ?SocialProviderResponse
    {
        if ($this->usesLegacyToken()) {
            return $this->response(SocialProviderResponseStatus::ERROR, [
                'The X account uses an old token. Run `php artisan mixpost:x-exchange-tokens` or reconnect the account.',
            ]);
        }

        return $this->refreshTokenIfNeeded();
    }

    protected function tokenToArray(AccessToken $token): array
    {
        return [
            'access_token' => $token->accessToken,
            'refresh_token' => $token->refreshToken,
            'expires_in' => $token->expiresAt?->getTimestamp(),
            'scope' => implode(' ', $token->scopes),
        ];
    }
}
