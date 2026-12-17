<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inovector\Mixpost\Facades\SocialProviderManager;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Models\Service;
use Inovector\Mixpost\SocialProviders\Twitter\TwitterProvider;

beforeEach(function () {
    Queue::fake();
    Carbon::setTestNow('2026-12-05 12:00:00');
    request()->setLaravelSession(app('session')->driver());

    Service::factory()->create([
        'name' => 'twitter',
        'configuration' => ['client_id' => 'x-client', 'client_secret' => 'x-secret', 'tier' => 'pay_as_you_go'],
        'active' => true,
    ]);
});

function xAccount(array $accessToken): Account
{
    return Account::factory()->create([
        'provider' => 'twitter',
        'provider_id' => uniqid('x_'),
        'access_token' => $accessToken,
    ]);
}

function xOAuth2Token(array $overrides = []): array
{
    return array_merge([
        'access_token' => 'tok',
        'refresh_token' => 'ref',
        'expires_in' => Carbon::now('UTC')->addHour()->timestamp,
        'scope' => 'tweet.read tweet.write users.read media.write offline.access',
    ], $overrides);
}

function xProvider(Account $account): TwitterProvider
{
    return SocialProviderManager::connect('twitter', $account->values())
        ->useAccessToken($account->access_token->toArray());
}

function xTokenResponse(string $accessToken, string $refreshToken): array
{
    return [
        'token_type' => 'bearer',
        'expires_in' => 7200,
        'access_token' => $accessToken,
        'refresh_token' => $refreshToken,
        'scope' => 'tweet.read tweet.write users.read media.write offline.access',
    ];
}

it('sends the user to X with PKCE, the posting scopes and a state', function () {
    $url = SocialProviderManager::connect('twitter')->getAuthUrl();

    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($url)->toStartWith('https://x.com/i/oauth2/authorize?')
        ->and($query['client_id'])->toBe('x-client')
        ->and(strlen($query['state']))->toBe(40)
        ->and($query['redirect_uri'])->toBe(route('mixpost.callbackSocialProvider', ['provider' => 'twitter']))
        ->and(explode(' ', $query['scope']))->toEqualCanonicalizing(['tweet.read', 'tweet.write', 'users.read', 'media.write', 'offline.access'])
        ->and($query['code_challenge_method'])->toBe('S256')
        ->and($query['code_challenge'])->not->toBeEmpty();
});

it('exchanges the callback code with the stored code verifier', function () {
    Http::fake(['api.x.com/2/oauth2/token' => Http::response(xTokenResponse('new-access', 'new-refresh'))]);

    $provider = SocialProviderManager::connect('twitter');
    parse_str((string) parse_url($provider->getAuthUrl(), PHP_URL_QUERY), $query);

    request()->merge(['state' => $query['state']]);

    $token = $provider->requestAccessToken(['code' => 'auth-code']);

    expect($token)->toBe([
        'access_token' => 'new-access',
        'refresh_token' => 'new-refresh',
        'expires_in' => Carbon::now('UTC')->addSeconds(7200)->timestamp,
        'scope' => 'tweet.read tweet.write users.read media.write offline.access',
    ]);

    Http::assertSent(fn (Request $request) => $request['grant_type'] === 'authorization_code'
        && $request['code'] === 'auth-code'
        && strlen($request['code_verifier']) === 96
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('x-client:x-secret')));
});

it('refuses a callback whose state does not match', function () {
    Http::fake();

    $provider = SocialProviderManager::connect('twitter');
    $provider->getAuthUrl();

    request()->merge(['state' => 'forged']);

    expect($provider->requestAccessToken(['code' => 'auth-code']))->toHaveKey('error');

    Http::assertNothingSent();
});

it('reports an expired page when the code verifier is gone', function () {
    Http::fake();

    $token = SocialProviderManager::connect('twitter')->requestAccessToken(['code' => 'auth-code']);

    expect($token)->toHaveKey('error');

    Http::assertNothingSent();
});

it('refreshes an expiring token, stores the rotated pair and calls X with it', function () {
    Http::fake([
        'api.x.com/2/oauth2/token' => Http::response(xTokenResponse('fresh-access', 'fresh-refresh')),
        'api.x.com/2/users/me*' => Http::response(['data' => ['public_metrics' => [
            'followers_count' => 10, 'following_count' => 2, 'tweet_count' => 5, 'listed_count' => 0,
        ]]]),
    ]);

    $account = xAccount(xOAuth2Token(['expires_in' => Carbon::now('UTC')->addMinutes(5)->timestamp]));

    $response = xProvider($account)->getAccountMetrics();

    expect($response->hasError())->toBeFalse()
        ->and($response->context()['followers_count'])->toBe(10)
        ->and($account->fresh()->access_token['access_token'])->toBe('fresh-access')
        ->and($account->fresh()->access_token['refresh_token'])->toBe('fresh-refresh');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.x.com/2/oauth2/token'
        && $request['grant_type'] === 'refresh_token'
        && $request['refresh_token'] === 'ref');
    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/2/users/me') && $request->hasHeader('Authorization', 'Bearer fresh-access'));
});

it('does not refresh a token that is still valid', function () {
    Http::fake([
        'api.x.com/2/users/me*' => Http::response(['data' => ['public_metrics' => [
            'followers_count' => 10, 'following_count' => 2, 'tweet_count' => 5, 'listed_count' => 0,
        ]]]),
    ]);

    xProvider(xAccount(xOAuth2Token()))->getAccountMetrics();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer tok'));
});

it('reports the account unauthorized when X refuses the refresh token', function () {
    Http::fake(['api.x.com/2/oauth2/token' => Http::response(['error' => 'invalid_request', 'error_description' => 'Value passed for the token was invalid.'], 400)]);

    $account = xAccount(xOAuth2Token(['expires_in' => Carbon::now('UTC')->subMinute()->timestamp]));

    $response = xProvider($account)->getAccountMetrics();

    expect($response->isUnauthorized())->toBeTrue();

    Http::assertSentCount(1);
});

it('refuses to call X with an OAuth 1.0a token', function () {
    Http::fake();

    $account = xAccount(['oauth_token' => 'legacy', 'oauth_token_secret' => 'legacy-secret']);

    $response = xProvider($account)->publishPost('Hello', collect());

    expect($response->hasError())->toBeTrue()
        ->and($response->context()[0])->toContain('mixpost:x-exchange-tokens');

    Http::assertNothingSent();
});

it('uploads media through API v2 and attaches it to the post', function () {
    Storage::fake('public');
    Storage::disk('public')->put('cat.jpg', 'jpeg-bytes');

    $media = Media::factory()->create([
        'mime_type' => 'image/jpeg',
        'disk' => 'public',
        'path' => 'cat.jpg',
        'size' => 10,
    ]);

    Http::fake([
        'api.x.com/2/media/upload' => Http::response(['data' => ['id' => '1880000000000000001', 'media_key' => '3_1880000000000000001']]),
        'api.x.com/2/tweets' => Http::response(['data' => ['id' => 'POST_1']], 201),
    ]);

    $response = xProvider(xAccount(xOAuth2Token()))->publishPost('Hello', collect([$media]));

    expect($response->context())->toBe(['id' => 'POST_1']);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.x.com/2/media/upload'
        && str_contains($request->body(), 'jpeg-bytes')
        && str_contains($request->body(), 'tweet_image'));
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.x.com/2/tweets'
        && $request['text'] === 'Hello'
        && $request['media']['media_ids'] === ['1880000000000000001']);
});

it('passes on the problem X returns when a post is refused', function () {
    Http::fake(['api.x.com/2/tweets' => Http::response([
        'title' => 'Forbidden',
        'detail' => 'You are not allowed to create a Tweet with duplicate content.',
        'type' => 'about:blank',
        'status' => 403,
    ], 403)]);

    $response = xProvider(xAccount(xOAuth2Token()))->publishPost('Hello', collect());

    expect($response->hasError())->toBeTrue()
        ->and($response->context())->toBe(['Forbidden: You are not allowed to create a Tweet with duplicate content.']);
});

it('exchanges every OAuth 1.0a token and flags the ones X refuses', function () {
    Http::fake(['api.x.com/2/oauth2/token' => function (Request $request) {
        return $request['subject_token'] === 'revoked'
            ? Http::response(['error' => 'invalid_grant', 'error_description' => 'Token revoked'], 400)
            : Http::response(xTokenResponse("exchanged-{$request['subject_token']}", 'exchanged-refresh'));
    }]);

    $legacy = xAccount(['oauth_token' => 'legacy', 'oauth_token_secret' => 'legacy-secret']);
    $revoked = xAccount(['oauth_token' => 'revoked', 'oauth_token_secret' => 'revoked-secret']);
    $current = xAccount(xOAuth2Token());

    $this->artisan('mixpost:x-exchange-tokens')->assertSuccessful();

    expect($legacy->fresh()->access_token['access_token'])->toBe('exchanged-legacy')
        ->and($legacy->fresh()->access_token['refresh_token'])->toBe('exchanged-refresh')
        ->and($legacy->fresh()->isAuthorized())->toBeTrue()
        ->and($revoked->fresh()->isUnauthorized())->toBeTrue()
        ->and($revoked->fresh()->access_token['oauth_token'])->toBe('revoked')
        ->and($current->fresh()->access_token['access_token'])->toBe('tok');

    Http::assertSent(fn (Request $request) => $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:token-exchange'
        && $request['subject_token'] === 'legacy'
        && $request['oauth_token_secret'] === 'legacy-secret');
    Http::assertSentCount(2);
});

it('fails the exchange run when X is unavailable, keeping the old token for the next run', function () {
    Http::fake(['api.x.com/2/oauth2/token' => Http::response(['error' => 'server_error'], 503)]);

    $legacy = xAccount(['oauth_token' => 'legacy', 'oauth_token_secret' => 'legacy-secret']);

    $this->artisan('mixpost:x-exchange-tokens')->assertFailed();

    expect($legacy->fresh()->access_token['oauth_token'])->toBe('legacy')
        ->and($legacy->fresh()->isAuthorized())->toBeTrue();
});

it('reports the configured X tier', function () {
    expect((new \Inovector\Mixpost\Reports\TwitterReports)(xAccount(xOAuth2Token()), '7_days')['tier'])->toBe('pay_as_you_go');
});

it('keeps the rotated token when an X account is refreshed from the accounts page', function () {
    $this->actingAs(\Inovector\Mixpost\Models\User::factory()->create());

    Http::fake([
        'api.x.com/2/oauth2/token' => Http::response(xTokenResponse('fresh-access', 'fresh-refresh')),
        'api.x.com/2/users/me*' => Http::response(['data' => [
            'id' => '1', 'name' => 'X user', 'username' => 'xuser', 'profile_image_url' => null,
        ]]),
    ]);

    $account = xAccount(xOAuth2Token(['expires_in' => Carbon::now('UTC')->addMinutes(5)->timestamp]));
    $account->update(['provider_id' => '1']);

    $this->put(route('mixpost.accounts.update', ['account' => $account->uuid]))->assertRedirect();

    expect($account->fresh()->access_token['access_token'])->toBe('fresh-access')
        ->and($account->fresh()->access_token['refresh_token'])->toBe('fresh-refresh');
});
