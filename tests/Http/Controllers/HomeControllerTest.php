<?php

use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Inovector\Mixpost\Enums\PostScheduleStatus;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Models\User;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00', 'UTC'));

    test()->user = User::factory()->create();
    test()->account = Account::factory()->create();
});

afterEach(function () {
    Carbon::setTestNow();
});

function homePost(PostStatus $status, ?string $scheduledAt, ?string $publishedAt = null, ?Account $account = null): Post
{
    $post = Post::factory()->create([
        'status' => $status->value,
        'schedule_status' => $status === PostStatus::PUBLISHED ? PostScheduleStatus::PROCESSED : PostScheduleStatus::PENDING,
        'scheduled_at' => $scheduledAt,
        'published_at' => $publishedAt,
    ]);

    $post->accounts()->attach(($account ?? test()->account)->id);

    $post->versions()->create([
        'account_id' => 0,
        'is_original' => true,
        'content' => [['body' => '<p>Hello from the home page</p>', 'media' => []]],
    ]);

    return $post;
}

it('renders the home page with its widgets deferred', function () {
    $this->actingAs(test()->user);
    $this->publishAssets();

    $this->get(route('mixpost.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->missing('runway')
            ->missing('timeline')
            ->missing('accounts')
            ->missing('attention')
            ->missing('consistency')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('attention')
                ->has('consistency.weeks')
                ->has('runway.days', 14)
                ->has('timeline.days', 2)
            )
        );
});

it('counts the days of content left', function () {
    $this->actingAs(test()->user);
    $this->publishAssets();

    homePost(PostStatus::PUBLISHED, '2026-12-16 08:00:00', '2026-12-16 08:00:00');
    homePost(PostStatus::SCHEDULED, '2026-12-17 10:00:00');
    homePost(PostStatus::SCHEDULED, '2026-12-17 12:00:00');
    homePost(PostStatus::SCHEDULED, '2026-12-19 10:00:00');
    homePost(PostStatus::DRAFT, null);
    homePost(PostStatus::FAILED, '2026-12-18 10:00:00');

    $this->get(route('mixpost.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('runway.runway_days', 2)
                ->where('runway.total', 4)
                ->where('runway.has_history', true)
                ->where('runway.days.0.count', 1)
                ->where('runway.days.1.count', 2)
                ->where('runway.days.2.count', 0)
                ->where('runway.days.3.count', 1)
            )
        );
});

it('counts only the chosen accounts in the runway', function () {
    $this->actingAs(test()->user);
    $this->publishAssets();

    $other = Account::factory()->create();

    homePost(PostStatus::SCHEDULED, '2026-12-16 10:00:00');
    homePost(PostStatus::SCHEDULED, '2026-12-17 10:00:00', account: $other);

    $this->get(route('mixpost.dashboard', ['runway_accounts' => [$other->id, 999]]))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('runway.total', 1)
                ->where('runway.days.0.count', 0)
                ->where('runway.days.1.count', 1)
            )
        );
});

it('lists the posts of today and tomorrow', function () {
    $this->actingAs(test()->user);
    $this->publishAssets();

    $today = homePost(PostStatus::SCHEDULED, '2026-12-16 15:30:00');
    $tomorrow = homePost(PostStatus::SCHEDULED, '2026-12-17 08:00:00');
    homePost(PostStatus::SCHEDULED, '2026-12-18 08:00:00');

    $this->get(route('mixpost.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('timeline.days.0.is_today', true)
                ->has('timeline.days.0.items', 1)
                ->where('timeline.days.0.items.0.uuid', $today->uuid)
                ->where('timeline.days.0.items.0.status', 'SCHEDULED')
                ->where('timeline.days.0.items.0.excerpt', 'Hello from the home page')
                ->where('timeline.days.0.items.0.accounts.0.id', test()->account->id)
                ->where('timeline.days.1.is_today', false)
                ->has('timeline.days.1.items', 1)
                ->where('timeline.days.1.items.0.uuid', $tomorrow->uuid)
            )
        );
});

it('loads the accounts only when the runway picker asks for them', function () {
    $this->actingAs(test()->user);
    $this->publishAssets();

    $this->get(route('mixpost.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->reloadOnly('accounts', fn (Assert $reload) => $reload->has('accounts', 1))
        );
});

it('flags recent failed posts and disconnected accounts', function () {
    $this->actingAs(test()->user);
    $this->publishAssets();

    homePost(PostStatus::FAILED, '2026-12-15 10:00:00');
    homePost(PostStatus::FAILED, '2026-11-01 10:00:00');
    $disconnected = Account::factory()->create(['authorized' => false, 'name' => 'Old Page']);

    $this->get(route('mixpost.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('attention.failed_posts', 1)
                ->has('attention.unauthorized_accounts', 1)
                ->where('attention.unauthorized_accounts.0.uuid', $disconnected->uuid)
                ->where('attention.unauthorized_accounts.0.name', 'Old Page')
            )
        );
});

it('reports how consistently posts went out', function () {
    $this->actingAs(test()->user);
    $this->publishAssets();

    // Yesterday and the day before; today is still open, so the streak counts from yesterday.
    homePost(PostStatus::PUBLISHED, '2026-12-15 10:00:00', '2026-12-15 10:00:00');
    homePost(PostStatus::PUBLISHED, '2026-12-14 10:00:00', '2026-12-14 10:00:00');
    homePost(PostStatus::PUBLISHED, '2026-12-14 12:00:00', '2026-12-14 12:00:00');
    homePost(PostStatus::PUBLISHED, '2026-12-01 10:00:00', '2026-12-01 10:00:00');
    homePost(PostStatus::SCHEDULED, '2026-12-17 10:00:00');

    $this->get(route('mixpost.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('consistency.active_days', 3)
                ->where('consistency.total_days', 365)
                ->where('consistency.current_streak', 2)
                ->has('consistency.weekdays', 7)
            )
        );
});

it('treats an empty runway on a fresh install as a start', function () {
    $this->actingAs(test()->user);
    $this->publishAssets();

    homePost(PostStatus::DRAFT, null);

    $this->get(route('mixpost.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('runway.total', 0)
                ->where('runway.has_history', false)
            )
        );
});

it('remembers posts from before the runway window', function () {
    $this->actingAs(test()->user);
    $this->publishAssets();

    homePost(PostStatus::PUBLISHED, '2026-10-01 10:00:00', '2026-10-01 10:00:00');

    $this->get(route('mixpost.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('runway.total', 0)
                ->where('runway.has_history', true)
            )
        );
});
