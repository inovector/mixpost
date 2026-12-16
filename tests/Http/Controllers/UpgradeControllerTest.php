<?php

use Inertia\Testing\AssertableInertia as Assert;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\User;

beforeEach(function () {
    test()->user = User::factory()->create();
});

test('show what moves to Pro and the steps of this install', function () {
    $this->actingAs(test()->user);

    $this->publishAssets();

    Account::factory()->count(2)->create();

    $this->get(route('mixpost.upgrade'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Upgrade')
            ->where('moving.accounts', 2)
            ->where('moving.users', 1)
            ->where('install.base_path', base_path())
            ->has('environment')
            ->where('bluesky_needs_reconnect', false)
        );
});

test('warn that Bluesky accounts reconnect when a callback path is set', function () {
    $this->actingAs(test()->user);

    $this->publishAssets();

    config()->set('mixpost.callback_path', 'mixpost');

    Account::factory()->create(['provider' => 'bluesky']);

    $this->get(route('mixpost.upgrade'))
        ->assertInertia(fn (Assert $page) => $page->where('bluesky_needs_reconnect', true));
});

test('keep the upgrade page from guests', function () {
    $this->get(route('mixpost.upgrade'))->assertRedirect();
});
