<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;
use Inovector\Mixpost\Commands\RunScheduledPosts;
use Inovector\Mixpost\Models\User;
use Inovector\Mixpost\Support\HorizonStatus;

beforeEach(function () {
    test()->user = User::factory()->create();

    test()->mock(HorizonStatus::class)->shouldReceive('get')->andReturn('Active');
});

test('render system status when the cache does not allow unserializing classes', function () {
    // Laravel 13's default config/cache.php sets serializable_classes to false.
    Config::set('cache.default', 'array');
    Config::set('cache.serializable_classes', false);
    Config::set('cache.stores.array.serialize', true);
    Cache::forgetDriver('array');

    $this->artisan(RunScheduledPosts::class)->assertSuccessful();

    $this->actingAs(test()->user);
    $this->publishAssets();

    $this->get(route('mixpost.system.status'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('System/Status')
            ->where('health.last_scheduled_run.variant', 'success')
        );
});

test('render system status when the cache holds a Carbon object it cannot unserialize', function () {
    Config::set('cache.default', 'array');
    Config::set('cache.serializable_classes', false);
    Config::set('cache.stores.array.serialize', true);
    Cache::forgetDriver('array');

    // Written by an older version of RunScheduledPosts.
    Cache::put('mixpost-last-schedule-run', Carbon::now('UTC'));

    $this->actingAs(test()->user);
    $this->publishAssets();

    $this->get(route('mixpost.system.status'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('health.last_scheduled_run.variant', 'error')
        );
});

test('render system status with a Carbon object written by an older version', function () {
    Config::set('cache.default', 'array');

    Cache::put('mixpost-last-schedule-run', Carbon::now('UTC')->subMinutes(20));

    $this->actingAs(test()->user);
    $this->publishAssets();

    $this->get(route('mixpost.system.status'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('health.last_scheduled_run.variant', 'warning')
            ->where('health.last_scheduled_run.message', 'Ran 20 minute(s) ago')
        );
});
