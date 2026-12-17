<?php

use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;
use Inovector\Mixpost\Models\User;
use Inovector\Mixpost\Util;

// Routes are registered when the app boots, so a test of another prefix registers them again.
function registerMixpostRoutes(?string $corePath, ?string $callbackPath = null): void
{
    config()->set('mixpost.core_path', $corePath);
    config()->set('mixpost.callback_path', $callbackPath);

    Route::setRoutes(new RouteCollection);

    require __DIR__.'/../../routes/web.php';

    Route::getRoutes()->refreshNameLookups();
}

it('serves Mixpost from the root by default', function () {
    expect(Util::corePath())->toBe('')
        ->and(route('mixpost.dashboard', [], false))->toBe('/')
        ->and(route('mixpost.posts.index', [], false))->toBe('/posts')
        ->and(route('mixpost.callbackSocialProvider', ['provider' => 'x'], false))->toBe('/callback/x');
});

it('serves Mixpost under a custom path', function () {
    registerMixpostRoutes('/social/');

    $this->actingAs(User::factory()->create());

    expect(route('mixpost.posts.index', [], false))->toBe('/social/posts')
        ->and(route('mixpost.services.index', [], false))->toBe('/social/admin/services')
        ->and(route('mixpost.callbackSocialProvider', ['provider' => 'x'], false))->toBe('/social/callback/x');

    $this->get('/social/admin')->assertRedirect(route('mixpost.services.index'));
});

it('serves Mixpost from the root of the application', function () {
    registerMixpostRoutes(null);

    $this->actingAs(User::factory()->create());

    expect(route('mixpost.dashboard', [], false))->toBe('/')
        ->and(route('mixpost.posts.index', [], false))->toBe('/posts')
        ->and(route('mixpost.services.index', [], false))->toBe('/admin/services')
        ->and(route('mixpost.callbackSocialProvider', ['provider' => 'x'], false))->toBe('/callback/x');

    $this->get('/admin')->assertRedirect(route('mixpost.services.index'));
});

it('keeps the callback URLs under their own path', function () {
    registerMixpostRoutes('', 'mixpost');

    expect(route('mixpost.posts.index', [], false))->toBe('/posts')
        ->and(route('mixpost.callbackSocialProvider', ['provider' => 'x'], false))->toBe('/mixpost/callback/x');
});

it('treats every request as a Mixpost request when served from the root', function () {
    config()->set('mixpost.core_path', '');

    expect(Util::isMixpostRequest(request()->create('/anything')))->toBeTrue();

    config()->set('mixpost.core_path', 'mixpost');

    expect(Util::isMixpostRequest(request()->create('/mixpost/posts')))->toBeTrue()
        ->and(Util::isMixpostRequest(request()->create('/mixpost')))->toBeTrue()
        ->and(Util::isMixpostRequest(request()->create('/other')))->toBeFalse();
});

it('answers not found for an unknown URL when served from the root', function () {
    registerMixpostRoutes(null);

    $this->get('/no-such-page')->assertNotFound();
});
