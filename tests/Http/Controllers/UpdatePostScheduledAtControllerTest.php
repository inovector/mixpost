<?php

use Carbon\Carbon;
use Inovector\Mixpost\Enums\PostScheduleStatus;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Models\User;

beforeEach(function () {
    test()->user = User::factory()->create();
});

it('moves a scheduled post to a new date and time', function () {
    $this->actingAs(test()->user);

    $post = Post::factory()->state([
        'status' => PostStatus::SCHEDULED,
        'schedule_status' => PostScheduleStatus::PENDING,
        'scheduled_at' => Carbon::now()->addDay(),
    ])->create();

    $target = Carbon::now('UTC')->addDays(3)->setTime(14, 30);

    $this->patchJson(route('mixpost.posts.scheduledAt', ['post' => $post->uuid]), [
        'date' => $target->toDateString(),
        'time' => '14:30',
    ])
        ->assertOk()
        ->assertJsonPath('id', $post->uuid)
        ->assertJsonPath('status', 'SCHEDULED')
        ->assertJsonPath('scheduled_at.date', $target->toDateString())
        ->assertJsonPath('scheduled_at.time', '14:30');

    expect($post->refresh()->scheduled_at->toDateTimeString())->toEqual($target->toDateTimeString())
        ->and($post->status)->toEqual(PostStatus::SCHEDULED);
});

it('moves a draft to a date in the past', function () {
    $this->actingAs(test()->user);

    $post = Post::factory()->state([
        'status' => PostStatus::DRAFT,
        'scheduled_at' => Carbon::now()->addDay(),
    ])->create();

    $target = Carbon::now('UTC')->subDays(2);

    $this->patchJson(route('mixpost.posts.scheduledAt', ['post' => $post->uuid]), [
        'date' => $target->toDateString(),
        'time' => '09:00',
    ])->assertOk();

    expect($post->refresh()->scheduled_at->toDateString())->toEqual($target->toDateString())
        ->and($post->status)->toEqual(PostStatus::DRAFT);
});

it('refuses to move a scheduled post into the past', function () {
    $this->actingAs(test()->user);

    $scheduledAt = Carbon::now('UTC')->addDay()->startOfMinute();

    $post = Post::factory()->state([
        'status' => PostStatus::SCHEDULED,
        'schedule_status' => PostScheduleStatus::PENDING,
        'scheduled_at' => $scheduledAt,
    ])->create();

    $this->patchJson(route('mixpost.posts.scheduledAt', ['post' => $post->uuid]), [
        'date' => Carbon::now('UTC')->subDay()->toDateString(),
        'time' => '10:00',
    ])->assertUnprocessable()->assertJsonValidationErrors('date');

    expect($post->refresh()->scheduled_at->toDateTimeString())->toEqual($scheduledAt->toDateTimeString());
});

it('refuses to move a post in history', function () {
    $this->actingAs(test()->user);

    $post = Post::factory()->state([
        'status' => PostStatus::PUBLISHED,
        'scheduled_at' => Carbon::now()->subDay(),
    ])->create();

    $this->patchJson(route('mixpost.posts.scheduledAt', ['post' => $post->uuid]), [
        'date' => Carbon::now('UTC')->addDay()->toDateString(),
        'time' => '10:00',
    ])->assertUnprocessable()->assertJsonValidationErrors('in_history');
});

it('refuses to move a post that is being published', function () {
    $this->actingAs(test()->user);

    $post = Post::factory()->state([
        'status' => PostStatus::SCHEDULED,
        'schedule_status' => PostScheduleStatus::PROCESSING,
        'scheduled_at' => Carbon::now()->addDay(),
    ])->create();

    $this->patchJson(route('mixpost.posts.scheduledAt', ['post' => $post->uuid]), [
        'date' => Carbon::now('UTC')->addDays(2)->toDateString(),
        'time' => '10:00',
    ])->assertUnprocessable()->assertJsonValidationErrors('publishing');
});

it('validates the date and time', function () {
    $this->actingAs(test()->user);

    $post = Post::factory()->create();

    $this->patchJson(route('mixpost.posts.scheduledAt', ['post' => $post->uuid]), [
        'date' => 'tomorrow',
        'time' => '25:99',
    ])->assertUnprocessable()->assertJsonValidationErrors(['date', 'time']);
});

it('prevents unauthorized users from moving a post', function () {
    $post = Post::factory()->create();

    $this->patchJson(route('mixpost.posts.scheduledAt', ['post' => $post->uuid]), [
        'date' => Carbon::now('UTC')->addDay()->toDateString(),
        'time' => '10:00',
    ])->assertUnauthorized();
});
