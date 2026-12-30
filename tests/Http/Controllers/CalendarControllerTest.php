<?php

use Carbon\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Inovector\Mixpost\Enums\PostScheduleStatus;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Facades\Settings;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Models\Tag;
use Inovector\Mixpost\Models\User;

beforeEach(function () {
    test()->user = User::factory()->create();

    Account::factory()->count(3)->create();
    Tag::factory(4)->create();

    $this->publishAssets();
});

test('calendar page - Month type', function () {
    $this->actingAs(test()->user);

    Post::factory()
        ->count(2)
        ->state([
            'status' => PostStatus::SCHEDULED,
            'schedule_status' => PostScheduleStatus::PENDING,
        ])
        ->withScheduledAtBetweenDates(Carbon::now()->subMonths(3)->startOfMonth(), Carbon::now()->subMonths(3)->endOfMonth())
        ->create();

    Post::factory()
        ->count(5)
        ->state([
            'status' => PostStatus::SCHEDULED,
            'schedule_status' => PostScheduleStatus::PENDING,
        ])
        ->withScheduledAtBetweenDates(Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth())
        ->create();

    $this->get(route('mixpost.calendar'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Calendar')
            ->has('accounts', 3)
            ->has('tags', 4)
            ->has('posts.data', 5)
            ->where('type', 'month')
            ->where('selected_date', Carbon::now()->tz(Settings::get('timezone'))->toDateString())
            ->has('filter')
        );
});

test('calendar page - Week type', function () {
    $this->actingAs(test()->user);

    Post::factory()
        ->count(2)
        ->state([
            'status' => PostStatus::SCHEDULED,
            'schedule_status' => PostScheduleStatus::PENDING,
        ])
        ->withScheduledAtBetweenDates(Carbon::now()->subMonths(3)->startOfWeek(), Carbon::now()->subMonths(3)->endOfWeek())
        ->create();

    Post::factory()
        ->count(5)
        ->state([
            'status' => PostStatus::SCHEDULED,
            'schedule_status' => PostScheduleStatus::PENDING,
        ])
        ->withScheduledAtBetweenDates(Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek())
        ->create();

    $today = Carbon::now()->tz(Settings::get('timezone'))->toDateString();

    $this->get(route('mixpost.calendar', ['date' => $today, 'type' => 'week']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Calendar')
            ->has('accounts', 3)
            ->has('tags', 4)
            ->has('posts.data', 5)
            ->where('type', 'week')
            ->where('selected_date', $today)
            ->has('filter')
        );
});

test('calendar posts carry only what a calendar card shows', function () {
    $this->actingAs(test()->user);

    $media = Media::factory()->create(['mime_type' => 'image/png']);
    $tag = Tag::first();
    $accounts = Account::oldest('id')->get();

    $post = Post::factory()->create([
        'status' => PostStatus::SCHEDULED,
        'schedule_status' => PostScheduleStatus::PENDING,
        'scheduled_at' => Carbon::now('UTC')->startOfMonth()->addDays(14)->setTime(10, 30),
    ]);

    $post->accounts()->attach($accounts->pluck('id'));
    $post->tags()->attach($tag->id);

    $post->versions()->create([
        'account_id' => 0,
        'is_original' => true,
        'content' => [
            ['body' => '<div>'.str_repeat('a', 60).'</div>', 'media' => [$media->id, 999999]],
            ['body' => '<div>Second</div>', 'media' => []],
        ],
    ]);
    $post->versions()->create(['account_id' => $accounts->first()->id, 'is_original' => false, 'content' => []]);

    $scheduledAt = $post->scheduled_at->tz(Settings::get('timezone'));

    $this->get(route('mixpost.calendar', ['date' => Carbon::now('UTC')->toDateString(), 'type' => 'month']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->has('posts.data.0', fn (Assert $item) => $item
                ->where('id', $post->uuid)
                ->where('status', 'SCHEDULED')
                ->where('scheduled_at', [
                    'date' => $scheduledAt->toDateString(),
                    'time' => $scheduledAt->format('H:i'),
                ])
                ->where('tags', [['id' => $tag->id, 'hex_color' => "#$tag->hex_color"]])
                ->where('accounts', $accounts->map(fn (Account $account) => [
                    'id' => $account->id,
                    'name' => $account->name,
                    'provider' => $account->provider,
                ])->all())
                ->has('versions', 2)
                ->has('versions.0', fn (Assert $version) => $version
                    ->where('account_id', 0)
                    ->where('is_original', true)
                    ->has('content', 1)
                    ->where('content.0.excerpt', str_repeat('a', 50).'...')
                    // A file deleted since is left out rather than sent as a bare id.
                    ->has('content.0.media', 1)
                    ->where('content.0.media.0.id', $media->id)
                    ->where('content.0.media.0.is_video', false)
                    ->where('content.0.media.0.mime_type', 'image/png')
                    ->has('content.0.media.0.url')
                    ->has('content.0.media.0.thumb_url')
                )
                ->where('versions.1.content', [['excerpt' => '', 'media' => []]])
            )
        );
});

test('the calendar filter returns account and tag ids as integers', function () {
    $this->actingAs(test()->user);

    $account = Account::first();
    $tag = Tag::first();

    $this->get(route('mixpost.calendar', ['accounts' => [(string) $account->id], 'tags' => [(string) $tag->id]]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filter.accounts', [$account->id])
            ->where('filter.tags', [$tag->id])
        );
});
