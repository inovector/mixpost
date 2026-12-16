<?php

use Inertia\Testing\AssertableInertia as Assert;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\User;

beforeEach(function () {
    test()->user = User::factory()->create();
    Account::factory()->count(3)->create();
});

test('render analytics page', function () {
    $this->actingAs(test()->user);

    $this->publishAssets();

    $this->get(route('mixpost.analytics'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Analytics')
            ->has('accounts', 3)
        );
});
