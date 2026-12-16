<?php

namespace Inovector\Mixpost\SocialProviders\Bluesky\Concerns;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inovector\Mixpost\Concerns\OAuth\UsesOAuthCodeChallenge;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\SocialProviders\Bluesky\Crypt\Base64Url;
use Inovector\Mixpost\SocialProviders\Bluesky\Crypt\DPoP;
use Inovector\Mixpost\SocialProviders\Bluesky\Crypt\JsonWebToken;
use Inovector\Mixpost\SocialProviders\Bluesky\Crypt\PrivateKey;
use Inovector\Mixpost\SocialProviders\Bluesky\Support\DidDocument;
use Inovector\Mixpost\SocialProviders\Bluesky\Support\Identity;
use Inovector\Mixpost\SocialProviders\Bluesky\Support\OAuthSession;
use Inovector\Mixpost\Support\SocialProviderResponse;
use Inovector\Mixpost\Util;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

/**
 * AT Protocol OAuth for a confidential client: pushed authorization requests, PKCE, DPoP-bound tokens
 * and a client assertion signed with the key of the Bluesky service.
 *
 * @see https://docs.bsky.app/docs/advanced-guides/oauth-client
 */
trait ManagesOAuth
{
    use UsesOAuthCodeChallenge;

    protected const CLIENT_ASSERTION_TYPE = 'urn:ietf:params:oauth:client-assertion-type:jwt-bearer';

    public static array $scopes = ['atproto', 'transition:generic'];

    protected int $tokenRequestTimeout = 60;

    protected ?OAuthSession $oauthSession = null;

    protected ?array $authServerMetadata = null;

    // The DPoP key of an authorization in progress. Once connected, the key is kept with the token.
    protected ?string $pendingDPoPKey = null;

    public function getAuthUrl(): string
    {
        try {
            $this->pendingDPoPKey = DPoP::generate();
            $this->request->session()->put($this->dpopKeySessionKey(), $this->pendingDPoPKey);

            $codeVerifier = $this->getCodeVerifier();
            $this->setCodeVerifierSession($this->request, $codeVerifier);

            $requestUri = $this->sendParRequest([
                'response_type' => 'code',
                'code_challenge' => Base64Url::encode(hash('sha256', $codeVerifier, true)),
                'code_challenge_method' => 'S256',
                'client_id' => $this->clientId,
                'state' => $this->makeOAuthState($this->request),
                'redirect_uri' => $this->redirectUrl,
                'scope' => implode(' ', self::$scopes),
                'client_assertion_type' => self::CLIENT_ASSERTION_TYPE,
                'client_assertion' => $this->getClientAssertion(),
            ])->json('request_uri');

            if (! $requestUri) {
                throw new RuntimeException('The server returned no request URI.');
            }

            return $this->buildUrlFromBase($this->authServerMeta('authorization_endpoint'), [
                'client_id' => $this->clientId,
                'request_uri' => $requestUri,
            ]);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'service_auth' => ['Could not start the Bluesky authorization. Check the server address, the Bluesky service and that this Mixpost is reachable from the internet.'],
            ]);
        }
    }

    public function requestAccessToken(array $params = []): array
    {
        $codeVerifier = $this->getCodeVerifierSession($this->request);
        $stateIsValid = $this->oauthStateIsValid($this->request);
        $dpopKey = $this->request->session()->get($this->dpopKeySessionKey());

        $this->clearCodeVerifierSession($this->request);
        $this->request->session()->forget($this->dpopKeySessionKey());

        if (! $codeVerifier || ! $stateIsValid || ! $dpopKey || empty($params['code'])) {
            return ['error' => 'The page expired. Please try again.'];
        }

        $this->pendingDPoPKey = $dpopKey;

        try {
            $response = $this->sendTokenRequest([
                'client_id' => $this->clientId,
                'redirect_uri' => $this->redirectUrl,
                'grant_type' => 'authorization_code',
                'code' => $params['code'],
                'client_assertion_type' => self::CLIENT_ASSERTION_TYPE,
                'client_assertion' => $this->getClientAssertion(),
                'code_verifier' => $codeVerifier,
            ]);
        } catch (Throwable $exception) {
            return ['error' => $exception->getMessage()];
        }

        if (empty($response['access_token'])) {
            return ['error' => $response['error_description'] ?? 'Bluesky did not accept the authorization. Please try again.'];
        }

        // The account is known by its DID, which the token response names.
        $this->values['provider_id'] = $response['sub'] ?? '';

        return [
            'access_token' => $response['access_token'],
            'expires_in' => Carbon::now('UTC')->addSeconds((int) $response['expires_in'])->timestamp,
            'refresh_token' => $response['refresh_token'],
            'dpop_key' => $dpopKey,
        ];
    }

    public function refreshToken(?string $refreshToken = null): SocialProviderResponse
    {
        $this->pendingDPoPKey = null;

        try {
            $response = $this->sendTokenRequest([
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken ?: Arr::get($this->getAccessToken(), 'refresh_token'),
                'client_id' => $this->clientId,
                'client_assertion_type' => self::CLIENT_ASSERTION_TYPE,
                'client_assertion' => $this->getClientAssertion(),
            ]);
        } catch (Throwable $exception) {
            return $this->response(SocialProviderResponseStatus::ERROR, [$exception->getMessage()]);
        }

        if (($response['error'] ?? null) === 'invalid_grant') {
            return $this->response(SocialProviderResponseStatus::UNAUTHORIZED, ['access_token_expired']);
        }

        if (empty($response['access_token'])) {
            return $this->response(SocialProviderResponseStatus::ERROR, [
                $response['error_description'] ?? $response['error'] ?? 'Bluesky did not refresh the token.',
            ]);
        }

        return $this->response(SocialProviderResponseStatus::OK, [
            'access_token' => $response['access_token'],
            'expires_in' => Carbon::now('UTC')->addSeconds((int) $response['expires_in'])->timestamp,
            'refresh_token' => $response['refresh_token'],
        ]);
    }

    /**
     * The API client: every request carries a DPoP proof made with the account's key.
     *
     * Every provider instance starts without a DPoP nonce, so its first request is answered by a nonce
     * challenge. The challenge is always resent; any other failure only when it is the first one.
     */
    protected function client(): PendingRequest
    {
        $failedAttempts = 0;

        return $this->getHttpClient()::withToken($this->getToken(), 'DPoP')
            ->withRequestMiddleware(function (RequestInterface $request): RequestInterface {
                return $request->withHeader('DPoP', DPoP::apiProof(
                    key: PrivateKey::load($this->getDPoPKey()),
                    iss: self::DEFAULT_SERVER,
                    url: (string) $request->getUri(),
                    token: $this->getToken(),
                    nonce: $this->oauthSession()->get(DPoP::API_NONCE, ''),
                    method: $request->getMethod(),
                ));
            })
            ->withResponseMiddleware(fn (ResponseInterface $response) => $this->keepNonce($response, DPoP::API_NONCE))
            ->retry(
                times: 3,
                when: function (Throwable $e) use (&$failedAttempts): bool {
                    $failedAttempts++;

                    return $failedAttempts === 1 || $this->isDPoPNonceChallenge($e);
                },
                throw: false,
            )
            ->baseUrl($this->getPdsUrl().'/xrpc/');
    }

    protected function sendParRequest(array $fields): Response
    {
        $parUrl = $this->authServerMeta('pushed_authorization_request_endpoint');

        if (! $parUrl) {
            throw new RuntimeException('The server does not support pushed authorization requests.');
        }

        return $this->getHttpClient()::asForm()
            ->withRequestMiddleware(fn (RequestInterface $request) => $this->withAuthProof($request))
            ->withResponseMiddleware(fn (ResponseInterface $response) => $this->keepNonce($response, DPoP::AUTH_NONCE))
            ->retry(times: 2, throw: false)
            ->throw()
            ->post($parUrl, $fields);
    }

    // Bluesky deletes the whole session when a spent refresh token is sent again, so a request that may
    // have reached the server is never resent. Only a DPoP nonce challenge is retried: the server
    // rejects it before reading the grant.
    protected function sendTokenRequest(array $fields): array
    {
        return $this->getHttpClient()::asForm()
            ->timeout($this->tokenRequestTimeout)
            ->retry(times: 2, when: fn (Throwable $e) => $this->isDPoPNonceChallenge($e), throw: false)
            ->withRequestMiddleware(fn (RequestInterface $request) => $this->withAuthProof($request))
            ->withResponseMiddleware(fn (ResponseInterface $response) => $this->keepNonce($response, DPoP::AUTH_NONCE))
            ->post($this->authServerMeta('token_endpoint'), $fields)
            ->throwIf(fn (Response $response) => $response->serverError())
            ->json() ?? [];
    }

    protected function withAuthProof(RequestInterface $request): RequestInterface
    {
        return $request->withHeader('DPoP', DPoP::authProof(
            key: PrivateKey::load($this->getDPoPKey()),
            url: (string) $request->getUri(),
            nonce: $this->oauthSession()->get(DPoP::AUTH_NONCE, ''),
        ));
    }

    protected function keepNonce(ResponseInterface $response, string $key): ResponseInterface
    {
        if ($nonce = $response->getHeaderLine('DPoP-Nonce')) {
            $this->oauthSession()->put($key, $nonce);
        }

        return $response;
    }

    protected function isDPoPNonceChallenge(Throwable $e): bool
    {
        return $e instanceof RequestException && $e->response->json('error') === 'use_dpop_nonce';
    }

    /**
     * Proves to the authorization server that the request comes from this Mixpost.
     */
    protected function getClientAssertion(): string
    {
        return JsonWebToken::encode(['kid' => PrivateKey::KID], [
            'iss' => $this->clientId,
            'sub' => $this->clientId,
            'aud' => $this->getServer(),
            'jti' => Str::random(40),
            'iat' => Carbon::now()->timestamp,
        ], PrivateKey::load());
    }

    /**
     * @see https://bsky.social/.well-known/oauth-authorization-server
     */
    protected function authServerMeta(string $key): string
    {
        $this->authServerMetadata ??= $this->getHttpClient()::timeout(30)
            ->get(rtrim($this->getServer(), '/').'/.well-known/oauth-authorization-server')
            ->json() ?? [];

        return (string) data_get($this->authServerMetadata, $key, '');
    }

    protected function oauthSession(): OAuthSession
    {
        return $this->oauthSession ??= new OAuthSession;
    }

    protected function getServer(): string
    {
        return Arr::get($this->values, 'data.server') ?: self::DEFAULT_SERVER;
    }

    protected function getDid(): ?string
    {
        return Arr::get($this->values, 'provider_id');
    }

    protected function getToken(): string
    {
        return (string) Arr::get($this->getAccessToken(), 'access_token');
    }

    protected function getDPoPKey(): string
    {
        return $this->pendingDPoPKey ?? (string) Arr::get($this->getAccessToken(), 'dpop_key');
    }

    /**
     * The account's own server (PDS), named in its DID document.
     */
    protected function getPdsUrl(): string
    {
        $did = $this->getDid();

        if (! Identity::isDID($did)) {
            return self::DEFAULT_SERVER;
        }

        $document = app(Identity::class)->resolveDID($did)->json();

        return rtrim(DidDocument::make($document)->pdsServiceEndpoint(self::DEFAULT_SERVER), '/');
    }

    private function dpopKeySessionKey(): string
    {
        return Util::config('cache_prefix').'.bluesky_dpop_key';
    }
}
