<?php

use Illuminate\Support\Facades\Http;
use Inovector\Mixpost\Facades\ServiceManager;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Service;
use Inovector\Mixpost\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    Service::factory()->create([
        'name' => 'mastodon.mastodon.social',
        'configuration' => ['client_id' => 'old-id', 'client_secret' => 'old-secret'],
        'active' => true,
    ]);
});

function serverAccount(string $provider, string $server): Account
{
    return Account::factory()->create([
        'provider' => $provider,
        'provider_id' => uniqid(),
        'data' => ['server' => $server],
        'authorized' => true,
    ]);
}

it('lists the apps registered on each server', function () {
    Service::factory()->create(['name' => 'pixelfed.pixelfed.social', 'configuration' => ['client_id' => 'x'], 'active' => true]);

    $this->get(route('mixpost.services.index'))
        ->assertInertia(fn ($page) => $page
            ->where('mastodonServers.0.server', 'mastodon.social')
            ->where('pixelfedServers.0.server', 'pixelfed.social')
            ->has('mastodonServers', 1)
            ->has('pixelfedServers', 1));
});

it('deletes an app and unauthorizes the accounts on its server', function () {
    $onServer = serverAccount('mastodon', 'mastodon.social');
    $elsewhere = serverAccount('mastodon', 'fosstodon.org');

    $this->delete(route('mixpost.services.deleteMastodonService'), ['server' => 'mastodon.social'])
        ->assertRedirect();

    expect(Service::where('name', 'mastodon.mastodon.social')->exists())->toBeFalse()
        ->and(ServiceManager::get('mastodon.mastodon.social', 'configuration'))->toBe([])
        ->and($onServer->refresh()->authorized)->toBeFalse()
        ->and($elsewhere->refresh()->authorized)->toBeTrue();
});

it('recreates an app and unauthorizes the accounts on its server', function () {
    Http::fake(['https://mastodon.social/api/v1/apps' => Http::response(['client_id' => 'new-id', 'client_secret' => 'new-secret'])]);

    $account = serverAccount('mastodon', 'mastodon.social');

    $this->postJson(route('mixpost.services.recreateMastodonService'), ['server' => 'mastodon.social'])
        ->assertOk();

    expect(ServiceManager::get('mastodon.mastodon.social', 'configuration')['client_id'])->toBe('new-id')
        ->and($account->refresh()->authorized)->toBeFalse();
});

it('keeps the accounts authorized when the server does not answer', function () {
    Http::fake(['https://mastodon.social/api/v1/apps' => Http::response(null, 500)]);

    $account = serverAccount('mastodon', 'mastodon.social');

    $this->postJson(route('mixpost.services.recreateMastodonService'), ['server' => 'mastodon.social'])
        ->assertStatus(422)
        ->assertJsonStructure(['error']);

    expect($account->refresh()->authorized)->toBeTrue();
});

it('refuses a server that has no app', function () {
    $this->postJson(route('mixpost.services.recreatePixelfedService'), ['server' => 'mastodon.social'])
        ->assertNotFound();
});
