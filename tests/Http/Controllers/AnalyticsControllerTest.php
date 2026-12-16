<?php

use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Audience;
use Inovector\Mixpost\Models\ImportedPost;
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
            ->where('account', null)
            ->where('period', '30_days')
            ->where('reports', null)
            ->has('overview.accounts', 3)
        );
});

test('render the analytics of one account at its own address', function () {
    $this->actingAs(test()->user);

    $this->publishAssets();

    $account = Account::factory()->create(['provider' => 'mastodon', 'data' => ['server' => 'mastodon.social']]);

    $this->get(route('mixpost.analytics', ['account' => $account->uuid, 'period' => '7_days']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Analytics')
            ->where('account.uuid', $account->uuid)
            ->where('period', '7_days')
            ->has('reports.metrics')
            ->has('reports.audience')
            ->where('overview', null)
        );
});

test('fall back to the last 30 days for an unknown period', function () {
    $this->actingAs(test()->user);

    $this->publishAssets();

    $this->get(route('mixpost.analytics', ['period' => 'all_time']))
        ->assertInertia(fn (Assert $page) => $page->where('period', '30_days'));
});

test('answer not found for an unknown account', function () {
    $this->actingAs(test()->user);

    $this->get(route('mixpost.analytics', ['account' => 'missing']))->assertNotFound();
});

test('sum the followers, their growth and the posts of every account in the overview', function () {
    $this->actingAs(test()->user);

    $this->publishAssets();

    Account::query()->delete();

    $first = Account::factory()->create();
    $second = Account::factory()->create();

    Audience::factory()->create(['account_id' => $first->id, 'date' => Carbon::today('UTC')->subDays(40), 'total' => 90]);
    Audience::factory()->create(['account_id' => $first->id, 'date' => Carbon::today('UTC')->subDays(2), 'total' => 100]);
    Audience::factory()->create(['account_id' => $second->id, 'date' => Carbon::today('UTC')->subDays(5), 'total' => 20]);
    Audience::factory()->create(['account_id' => $second->id, 'date' => Carbon::today('UTC'), 'total' => 25]);

    ImportedPost::factory()->create(['account_id' => $first->id, 'created_at' => Carbon::today('UTC')->subDays(3)]);
    ImportedPost::factory()->create(['account_id' => $first->id, 'created_at' => Carbon::today('UTC')->subDays(60)]);

    $this->get(route('mixpost.analytics'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('overview.total_followers', 125)
            ->where('overview.follower_growth', 15)
            ->where('overview.posts', 1)
            ->where('overview.accounts.0.account.id', $first->id)
            ->where('overview.accounts.0.follower_growth', 10)
            ->where('overview.audience.values.29', 125)
            ->where('overview.audience.values.27', 120)
        );
});
