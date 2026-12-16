<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inovector\Mixpost\Facades\SocialProviderManager;
use Inovector\Mixpost\Http\Resources\AccountResource;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Models\Service;
use Inovector\Mixpost\Models\User;
use Inovector\Mixpost\SocialProviders\Bluesky\BlueskyProvider;
use Inovector\Mixpost\SocialProviders\Bluesky\Crypt\Base64Url;
use Inovector\Mixpost\SocialProviders\Bluesky\Crypt\DPoP;
use Inovector\Mixpost\SocialProviders\Bluesky\Crypt\PrivateKey;

const BSKY_DID = 'did:plc:abc123';

beforeEach(function () {
    Queue::fake();
    Carbon::setTestNow('2026-12-05 12:00:00');
    request()->setLaravelSession(app('session')->driver());

    Service::factory()->create([
        'name' => 'bluesky',
        'configuration' => ['private_key' => PrivateKey::create()->privateB64()],
        'active' => true,
    ]);

    // The DID document names the account's own server.
    Cache::put(config('mixpost.cache_prefix').'.bsky:resolve-did:'.BSKY_DID, [
        'service' => [['id' => '#atproto_pds', 'serviceEndpoint' => 'https://pds.example']],
    ]);
});

function bskyServerMeta(): array
{
    return [
        'https://bsky.social/.well-known/oauth-authorization-server' => Http::response([
            'authorization_endpoint' => 'https://bsky.social/oauth/authorize',
            'token_endpoint' => 'https://bsky.social/oauth/token',
            'pushed_authorization_request_endpoint' => 'https://bsky.social/oauth/par',
        ]),
    ];
}

function bskyNonceChallenge(): \GuzzleHttp\Promise\PromiseInterface
{
    return Http::response(['error' => 'use_dpop_nonce'], 400, ['DPoP-Nonce' => 'nonce-1']);
}

function bskyAccount(array $token = []): Account
{
    return Account::factory()->create([
        'provider' => 'bluesky',
        'provider_id' => BSKY_DID,
        'username' => 'jane.bsky.social',
        'data' => ['server' => 'https://bsky.social'],
        'access_token' => array_merge([
            'access_token' => 'tok',
            'refresh_token' => 'ref',
            'expires_in' => Carbon::now('UTC')->addHour()->timestamp,
            'dpop_key' => DPoP::generate(),
        ], $token),
    ]);
}

function bskyProvider(Account $account): BlueskyProvider
{
    return SocialProviderManager::connect('bluesky', $account->values())
        ->useAccessToken($account->access_token->toArray());
}

function jwtParts(string $jwt): array
{
    [$head, $payload] = explode('.', $jwt);

    return [json_decode(Base64Url::decode($head), true), json_decode(Base64Url::decode($payload), true)];
}

it('serves the client metadata and the public key', function () {
    $this->getJson(route('mixpost.blueskyOauth.clientMeta'))
        ->assertOk()
        ->assertJsonPath('client_id', route('mixpost.blueskyOauth.clientMeta'))
        ->assertJsonPath('jwks_uri', route('mixpost.blueskyOauth.jwks'))
        ->assertJsonPath('redirect_uris.0', route('mixpost.callbackSocialProvider', ['provider' => 'bluesky']))
        ->assertJsonPath('token_endpoint_auth_method', 'private_key_jwt')
        ->assertJsonPath('dpop_bound_access_tokens', true);

    $key = $this->getJson(route('mixpost.blueskyOauth.jwks'))->assertOk()->json('keys.0');

    expect($key)->toMatchArray(['kty' => 'EC', 'crv' => 'P-256', 'kid' => 'illuminate', 'alg' => 'ES256'])
        ->and($key)->not->toHaveKey('d');
});

it('hides the metadata while the service is not active', function () {
    Service::where('name', 'bluesky')->update(['active' => false]);
    Cache::flush();

    $this->getJson(route('mixpost.blueskyOauth.clientMeta'))->assertForbidden();
});

it('generates a private key for the service', function () {
    $this->actingAs(User::factory()->create());

    $key = $this->postJson(route('mixpost.services.generateBlueskyPrivateKey'))->assertOk()->json('private_key');

    expect(PrivateKey::load($key)->publicJwk()['crv'])->toBe('P-256');
});

it('pushes the authorization request and resends it with the DPoP nonce', function () {
    Http::fake(bskyServerMeta() + [
        'https://bsky.social/oauth/par' => Http::sequence()
            ->pushResponse(bskyNonceChallenge())
            ->push(['request_uri' => 'urn:ietf:params:oauth:request_uri:req-1'], 201),
    ]);

    $url = SocialProviderManager::connect('bluesky')->getAuthUrl();

    expect($url)->toBe('https://bsky.social/oauth/authorize?'.http_build_query([
        'client_id' => route('mixpost.blueskyOauth.clientMeta'),
        'request_uri' => 'urn:ietf:params:oauth:request_uri:req-1',
    ]));

    $par = Http::recorded(fn (Request $request) => $request->url() === 'https://bsky.social/oauth/par')->map(fn ($pair) => $pair[0])->values();

    expect($par)->toHaveCount(2);

    [, $firstProof] = jwtParts($par[0]->header('DPoP')[0]);
    [, $secondProof] = jwtParts($par[1]->header('DPoP')[0]);
    [$assertionHead, $assertion] = jwtParts($par[1]['client_assertion']);

    expect($firstProof['nonce'])->toBe('')
        ->and($secondProof['nonce'])->toBe('nonce-1')
        ->and($secondProof['htu'])->toBe('https://bsky.social/oauth/par')
        ->and($par[1]['code_challenge_method'])->toBe('S256')
        ->and($par[1]['scope'])->toBe('atproto transition:generic')
        ->and(strlen($par[1]['state']))->toBe(40)
        ->and($assertionHead['kid'])->toBe('illuminate')
        ->and($assertion['iss'])->toBe(route('mixpost.blueskyOauth.clientMeta'))
        ->and($assertion['aud'])->toBe('https://bsky.social');
});

it('explains a server it cannot reach', function () {
    Http::fake(['*' => Http::response('Down', 503)]);

    SocialProviderManager::connect('bluesky')->getAuthUrl();
})->throws(ValidationException::class);

it('exchanges the code for a token bound to the DPoP key', function () {
    Http::fake(bskyServerMeta() + [
        'https://bsky.social/oauth/par' => Http::response(['request_uri' => 'urn:req'], 201),
        'https://bsky.social/oauth/token' => Http::sequence()
            ->pushResponse(bskyNonceChallenge())
            ->push(['access_token' => 'new-access', 'refresh_token' => 'new-refresh', 'expires_in' => 3600, 'sub' => BSKY_DID]),
        'https://pds.example/xrpc/app.bsky.actor.getProfile*' => Http::response([
            'did' => BSKY_DID, 'handle' => 'jane.bsky.social', 'displayName' => 'Jane', 'avatar' => 'https://cdn/a.jpg',
        ]),
    ]);

    $provider = SocialProviderManager::connect('bluesky');
    parse_str((string) parse_url($provider->getAuthUrl(), PHP_URL_QUERY), $query);

    $state = Http::recorded()->map(fn ($pair) => $pair[0])->first(fn (Request $request) => $request->url() === 'https://bsky.social/oauth/par')['state'];
    request()->merge(['state' => $state]);

    $token = $provider->requestAccessToken(['code' => 'the-code']);

    expect($token)->toMatchArray([
        'access_token' => 'new-access',
        'refresh_token' => 'new-refresh',
        'expires_in' => Carbon::now('UTC')->addHour()->timestamp,
    ])->and($token['dpop_key'])->not->toBeEmpty();

    $exchange = Http::recorded()->map(fn ($pair) => $pair[0])->filter(fn (Request $request) => $request->url() === 'https://bsky.social/oauth/token')->last();

    expect($exchange['code'])->toBe('the-code')
        ->and($exchange['code_verifier'])->not->toBeEmpty();

    $provider->setAccessToken($token);

    expect($provider->getAccount()->context())->toMatchArray([
        'id' => BSKY_DID,
        'name' => 'Jane',
        'username' => 'jane.bsky.social',
        'data' => ['server' => 'https://bsky.social'],
    ]);
});

it('refuses a callback from another browser', function () {
    Http::fake();

    $token = SocialProviderManager::connect('bluesky')->requestAccessToken(['code' => 'the-code']);

    expect($token)->toBe(['error' => 'The page expired. Please try again.']);

    Http::assertNothingSent();
});

it('connects to a custom server', function () {
    $this->actingAs(User::factory()->create());

    Http::fake([
        'https://pds.custom.example/.well-known/oauth-authorization-server' => Http::response([
            'authorization_endpoint' => 'https://pds.custom.example/oauth/authorize',
            'token_endpoint' => 'https://pds.custom.example/oauth/token',
            'pushed_authorization_request_endpoint' => 'https://pds.custom.example/oauth/par',
        ]),
        'https://pds.custom.example/oauth/par' => Http::response(['request_uri' => 'urn:req'], 201),
    ]);

    $this->post(route('mixpost.accounts.add', ['provider' => 'bluesky']), ['service' => 'custom', 'server' => 'https://pds.custom.example/'])
        ->assertRedirect();

    Http::assertSent(fn (Request $request) => $request->url() === 'https://pds.custom.example/oauth/par');

    $this->post(route('mixpost.accounts.add', ['provider' => 'bluesky']), ['service' => 'custom', 'server' => 'pds.custom.example'])
        ->assertSessionHasErrors('server');
});

it('publishes text with its links and hashtags as facets', function () {
    Http::fake([
        'https://pds.example/xrpc/com.atproto.repo.createRecord' => Http::sequence()
            ->push(['error' => 'use_dpop_nonce'], 401, ['DPoP-Nonce' => 'api-nonce'])
            ->push(['uri' => 'at://'.BSKY_DID.'/app.bsky.feed.post/3kpost', 'cid' => 'cid1']),
    ]);

    $response = bskyProvider(bskyAccount())->publishPost('Read https://mixpost.app #launch', collect());

    expect($response->isOk())->toBeTrue()
        ->and($response->id())->toBe('at://'.BSKY_DID.'/app.bsky.feed.post/3kpost');

    $requests = Http::recorded()->map(fn ($pair) => $pair[0]);
    $record = $requests->last()['record'];

    [, $proof] = jwtParts($requests->last()->header('DPoP')[0]);

    expect($requests)->toHaveCount(2)
        ->and($requests->last()->header('Authorization')[0])->toBe('DPoP tok')
        ->and($proof['nonce'])->toBe('api-nonce')
        ->and($proof['ath'])->toBe(Base64Url::encode(hash('sha256', 'tok', true)))
        ->and($record['text'])->toBe('Read mixpost.app #launch')
        ->and($record['facets'][0]['features'][0])->toBe(['$type' => 'app.bsky.richtext.facet#link', 'uri' => 'https://mixpost.app'])
        ->and($record['facets'][1]['features'][0])->toBe(['$type' => 'app.bsky.richtext.facet#tag', 'tag' => 'launch']);
});

it('uploads the photos of a post', function () {
    Storage::fake('public');
    Storage::disk('public')->put('cat.jpg', 'jpeg-bytes');

    $media = Media::factory()->create(['mime_type' => 'image/jpeg', 'disk' => 'public', 'path' => 'cat.jpg', 'size' => 10]);

    $blob = ['$type' => 'blob', 'ref' => ['$link' => 'bafy'], 'mimeType' => 'image/jpeg', 'size' => 10];

    Http::fake([
        'https://pds.example/xrpc/com.atproto.repo.uploadBlob' => Http::response(['blob' => $blob]),
        'https://pds.example/xrpc/com.atproto.repo.createRecord' => Http::response(['uri' => 'at://'.BSKY_DID.'/app.bsky.feed.post/3k', 'cid' => 'c']),
    ]);

    bskyProvider(bskyAccount())->publishPost('', collect([$media]));

    Http::assertSent(fn (Request $request) => $request->url() === 'https://pds.example/xrpc/com.atproto.repo.uploadBlob'
        && $request->body() === 'jpeg-bytes'
        && $request->header('Content-Type')[0] === 'image/jpeg');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://pds.example/xrpc/com.atproto.repo.createRecord'
        && $request['record']['embed'] === ['$type' => 'app.bsky.embed.images', 'images' => [['image' => $blob, 'alt' => '']]]);
});

it('refreshes a token about to expire and keeps its DPoP key', function () {
    Http::fake(bskyServerMeta() + [
        'https://bsky.social/oauth/token' => Http::response(['access_token' => 'fresh', 'refresh_token' => 'fresh-ref', 'expires_in' => 3600]),
        'https://pds.example/xrpc/app.bsky.actor.getProfile*' => Http::response(['did' => BSKY_DID, 'handle' => 'jane.bsky.social', 'followersCount' => 12]),
    ]);

    $account = bskyAccount(['expires_in' => Carbon::now('UTC')->addMinutes(5)->timestamp]);
    $dpopKey = $account->access_token['dpop_key'];

    $response = bskyProvider($account)->getAccountMetrics();

    expect($response->context())->toBe(['followers' => 12])
        ->and($account->fresh()->access_token->toArray())->toMatchArray([
            'access_token' => 'fresh',
            'refresh_token' => 'fresh-ref',
            'dpop_key' => $dpopKey,
        ]);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://bsky.social/oauth/token'
        && $request['grant_type'] === 'refresh_token'
        && $request['refresh_token'] === 'ref');
});

it('reports a refresh token Bluesky no longer accepts', function () {
    Http::fake(bskyServerMeta() + [
        'https://bsky.social/oauth/token' => Http::response(['error' => 'invalid_grant', 'error_description' => 'Session expired'], 400),
    ]);

    $response = bskyProvider(bskyAccount(['expires_in' => Carbon::now('UTC')->subMinute()->timestamp]))->getAccountMetrics();

    expect($response->isUnauthorized())->toBeTrue();
});

it('links a published post to the Bluesky app', function () {
    $resource = new AccountResource(bskyAccount());
    $resource->resource->setRelation('pivot', (object) ['provider_post_id' => 'at://'.BSKY_DID.'/app.bsky.feed.post/3kpost']);

    expect(BlueskyProvider::externalPostUrl($resource))->toBe('https://bsky.app/profile/jane.bsky.social/post/3kpost');
});

it('links the account to its profile in the Bluesky app', function () {
    expect(BlueskyProvider::externalAccountUrl(new AccountResource(bskyAccount())))
        ->toBe('https://bsky.app/profile/jane.bsky.social');
});
