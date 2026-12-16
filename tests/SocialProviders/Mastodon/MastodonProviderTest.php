<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inovector\Mixpost\Facades\SocialProviderManager;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Service;

beforeEach(function () {
    request()->setLaravelSession(app('session')->driver());

    Service::factory()->create([
        'name' => 'mastodon.mastodon.social',
        'configuration' => ['client_id' => 'md-client', 'client_secret' => 'md-secret'],
        'active' => true,
    ]);
});

it('publishes a public post that anyone can quote', function () {
    Http::fake([
        'https://mastodon.social/api/v1/statuses' => Http::response(['id' => 'S1']),
    ]);

    $account = Account::factory()->create([
        'provider' => 'mastodon',
        'provider_id' => uniqid('md_'),
        'data' => ['server' => 'mastodon.social'],
        'access_token' => ['access_token' => 'tok'],
    ]);

    $response = SocialProviderManager::connect('mastodon', $account->values())
        ->useAccessToken($account->access_token->toArray())
        ->publishPost('Hello', collect());

    expect($response->context())->toBe(['id' => 'S1']);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://mastodon.social/api/v1/statuses'
        && $request['status'] === 'Hello'
        && $request['visibility'] === 'public'
        && $request['quote_approval_policy'] === 'public');
});
