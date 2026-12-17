<?php

use Illuminate\Bus\PendingBatch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Inovector\Mixpost\Enums\PostScheduleStatus;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Jobs\AccountPublishPostJob;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Models\User;

beforeEach(function () {
    Bus::fake();

    $this->actingAs(User::factory()->create());
});

function draftWithAccount(): Post
{
    $post = Post::factory()->state([
        'status' => PostStatus::DRAFT,
        'schedule_status' => PostScheduleStatus::PENDING,
        'scheduled_at' => null,
    ])->create();

    $post->accounts()->attach(Account::factory()->create()->id);

    return $post;
}

it('starts publishing right away when posting now', function () {
    $post = draftWithAccount();

    $this->postJson(route('mixpost.posts.schedule', ['post' => $post->uuid]), ['postNow' => true])
        ->assertOk();

    expect($post->refresh()->status)->toBe(PostStatus::SCHEDULED)
        ->and($post->schedule_status)->toBe(PostScheduleStatus::PROCESSING);

    Bus::assertBatched(fn (PendingBatch $batch) => $batch->jobs->count() === 1
        && $batch->jobs->first() instanceof AccountPublishPostJob);
});

it('leaves a scheduled post to the scheduler', function () {
    $post = draftWithAccount();
    $post->update(['scheduled_at' => Carbon::now()->addDay()]);

    $this->postJson(route('mixpost.posts.schedule', ['post' => $post->uuid]), ['postNow' => false])
        ->assertOk();

    expect($post->refresh()->status)->toBe(PostStatus::SCHEDULED)
        ->and($post->schedule_status)->toBe(PostScheduleStatus::PENDING);

    Bus::assertNothingBatched();
});
