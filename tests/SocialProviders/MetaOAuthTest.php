<?php

use Illuminate\Support\Facades\Http;
use Inovector\Mixpost\Facades\SocialProviderManager;
use Inovector\Mixpost\Models\Service;

beforeEach(function () {
    request()->setLaravelSession(app('session')->driver());

    Service::factory()->create([
        'name' => 'facebook',
        'configuration' => ['client_id' => 'fb-client', 'client_secret' => 'fb-secret', 'api_version' => 'v25.0'],
        'active' => true,
    ]);
});

it('exchanges the code for a long-lived user token', function () {
    Http::fake(['graph.facebook.com/v25.0/oauth/access_token' => Http::sequence()
        ->push(['access_token' => 'short', 'token_type' => 'bearer'])
        ->push(['access_token' => 'long', 'token_type' => 'bearer', 'expires_in' => 5183944]),
    ]);

    $token = SocialProviderManager::connect('facebook_page')->requestAccessToken(['code' => 'auth-code']);

    expect($token['access_token'])->toBe('long');

    Http::assertSent(fn ($request) => $request['grant_type'] === 'fb_exchange_token' && $request['fb_exchange_token'] === 'short');
});

it('returns a readable error when the long-lived exchange fails', function () {
    Http::fake(['graph.facebook.com/v25.0/oauth/access_token' => Http::sequence()
        ->push(['access_token' => 'short', 'token_type' => 'bearer'])
        ->push(['error' => ['message' => 'Invalid OAuth access token.', 'code' => 190]], 400),
    ]);

    $token = SocialProviderManager::connect('facebook_page')->requestAccessToken(['code' => 'auth-code']);

    expect($token)->toBe(['error' => 'Invalid OAuth access token.']);
});
