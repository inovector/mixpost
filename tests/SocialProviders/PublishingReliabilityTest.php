<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inovector\Mixpost\Actions\PublishPost;
use Inovector\Mixpost\Enums\PostScheduleStatus;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Facades\ServiceManager;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Models\Service;

beforeEach(function () {
    config()->set('queue.default', 'database');
    config()->set('queue.connections.database.connection', 'mysql');
    config()->set('queue.batching.database', 'mysql');
    config()->set('queue.failed.database', 'mysql');
    Http::preventStrayRequests();

    foreach (['facebook', 'mastodon.example.social'] as $name) {
        Service::factory()->create([
            'name' => $name,
            'configuration' => ['client_id' => 'id', 'client_secret' => 'secret'],
            'active' => true,
        ]);
        ServiceManager::forget($name);
    }
});

function publishingAccount(string $provider): Account
{
    return Account::factory()->create([
        'provider' => $provider,
        'provider_id' => '100',
        'data' => $provider === 'mastodon' ? ['server' => 'example.social'] : null,
        'access_token' => ['access_token' => 'user', 'page_access_token' => 'page'],
    ]);
}

function publishingMedia(string $mimeType, string $path): Media
{
    test()->filesystem()->put($path, 'file-contents');

    return Media::factory()->create([
        'name' => $path,
        'mime_type' => $mimeType,
        'disk' => config('mixpost.disk'),
        'path' => $path,
        'size' => 13,
    ]);
}

// A real worker, because the sync driver rolls the batch back when a job throws.
function workPublishQueue(int $attempts): void
{
    for ($attempt = 0; $attempt < $attempts && DB::table('jobs')->exists(); $attempt++) {
        test()->travelTo(Carbon::createFromTimestamp(max(now()->timestamp, DB::table('jobs')->min('available_at'))));
        test()->artisan('queue:work', ['--queue' => 'publish-post', '--once' => true, '--sleep' => 0])->run();
    }
}

function publishTo(Account $account, array $media = [], int $attempts = 40): Post
{
    $post = Post::factory()->create([
        'status' => PostStatus::SCHEDULED,
        'schedule_status' => PostScheduleStatus::PENDING,
        'scheduled_at' => now(),
    ]);
    $post->accounts()->attach($account);

    $post->versions()->create([
        'account_id' => 0,
        'is_original' => 1,
        'content' => [['body' => '<div>Hello</div>', 'media' => array_map(fn (Media $item) => $item->id, $media)]],
    ]);

    app(PublishPost::class)($post->fresh());

    workPublishQueue($attempts);

    return $post->fresh();
}

it('does not create the Mastodon status while the video is still processing', function () {
    $statusSentEarly = false;
    $polls = 0;

    Http::fake(function (Request $request) use (&$statusSentEarly, &$polls) {
        $headers = ['X-RateLimit-Remaining' => 100];

        if (str_ends_with($request->url(), '/api/v2/media')) {
            return Http::response(['id' => '1', 'url' => null], 202, $headers);
        }

        if (str_ends_with($request->url(), '/media/1')) {
            return ++$polls < 3
                ? Http::response(['id' => '1', 'url' => null], 206, $headers)
                : Http::response(['id' => '1', 'url' => 'https://example.social/1.mp4'], 200, $headers);
        }

        $statusSentEarly = $polls < 3;

        return Http::response(['id' => '2'], 200, $headers);
    });

    $post = publishTo(publishingAccount('mastodon'), [publishingMedia('video/mp4', 'video.mp4')]);

    expect($statusSentEarly)->toBeFalse()
        ->and($post->status)->toBe(PostStatus::PUBLISHED)
        ->and(Http::recorded(fn (Request $request) => str_ends_with($request->url(), '/api/v2/media')))->toHaveCount(1);
});

it('does not hold back a Mastodon account when the server sends no rate limit headers', function () {
    Http::fake(['*/statuses' => Http::response(['id' => '2'])]);

    $account = publishingAccount('mastodon');
    publishTo($account);

    expect(Cache::get("mixpost-$account->id-api-limit"))->toBeNull();
});

it('fails the post when the connection drops', function (string $provider) {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    $post = publishTo(publishingAccount($provider));

    expect($post->status)->toBe(PostStatus::FAILED)
        ->and($post->accounts->first()->pivot->errors)->toContain('connection');
})->with(['mastodon', 'facebook_page']);

it('does not publish the Facebook post without a photo that failed to upload', function () {
    Http::fake([
        '*/photos' => Http::response(['error' => ['code' => 324, 'message' => 'Invalid image']], 400),
        '*/feed' => Http::response(['id' => '100_1']),
    ]);

    $post = publishTo(publishingAccount('facebook_page'), [publishingMedia('image/jpeg', 'photo.jpg')]);

    Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/feed'));
    expect($post->status)->toBe(PostStatus::FAILED);
});

it('fails the post when Facebook answers with a gateway error page', function () {
    Http::fake(['*/feed' => Http::response('<html>Bad gateway</html>', 502)]);

    expect(publishTo(publishingAccount('facebook_page'))->status)->toBe(PostStatus::FAILED);
});

it('waits as long as Facebook asks when the page quota is spent', function () {
    Http::fake(['*/feed' => Http::response(['error' => ['code' => 80001, 'message' => 'Limit']], 400, [
        'X-Business-Use-Case-Usage' => json_encode(['100' => [[
            'type' => 'pages', 'call_count' => 100, 'total_cputime' => 1, 'total_time' => 1,
            'estimated_time_to_regain_access' => 10,
        ]]]),
    ])]);

    $account = publishingAccount('facebook_page');
    publishTo($account, attempts: 1);

    expect(DB::table('jobs')->value('available_at'))->toBeGreaterThan(now()->addMinutes(9)->timestamp);
    expect(Cache::get("mixpost-$account->id-api-limit"))->toBeGreaterThan(now()->addMinutes(9)->timestamp);
});

it('does not send the whole video as the Facebook thumbnail when there is no thumb', function () {
    $finishBody = null;

    Http::fake(function (Request $request) use (&$finishBody) {
        $body = $request->body();

        if (str_contains($body, 'finish')) {
            $finishBody = $body;

            return Http::response(['success' => true]);
        }

        return match (true) {
            str_contains($body, '"start"') => Http::response(['upload_session_id' => '1', 'video_id' => '9', 'start_offset' => '0', 'end_offset' => '13']),
            str_contains($body, 'transfer') => Http::response(['start_offset' => '13', 'end_offset' => '13']),
            default => Http::response(['post_id' => '100_9', 'status' => ['video_status' => 'ready', 'publishing_phase' => ['status' => 'complete']]]),
        };
    });

    publishTo(publishingAccount('facebook_page'), [publishingMedia('video/mp4', 'video.mp4')]);

    expect($finishBody)->toContain('Hello')->not->toContain('file-contents');
});

it('retries a Mastodon status with the same idempotency key and without uploading the media again', function () {
    $keys = [];

    Http::fake(function (Request $request) use (&$keys) {
        if (str_ends_with($request->url(), '/api/v2/media')) {
            return Http::response(['id' => '1', 'url' => 'https://example.social/1.jpg']);
        }

        $keys[] = $request->header('Idempotency-Key')[0];

        return match (count($keys)) {
            1 => throw new ConnectionException('timeout'),
            2 => Http::response(['error' => 'Too many requests'], 429),
            default => Http::response(['id' => '2']),
        };
    });

    $post = publishTo(publishingAccount('mastodon'), [publishingMedia('image/jpeg', 'photo.jpg')]);

    expect($post->status)->toBe(PostStatus::PUBLISHED)
        ->and($post->accounts->first()->pivot->errors)->toBeNull()
        ->and($keys)->toHaveCount(3)
        ->and(array_unique($keys))->toHaveCount(1)
        ->and(Http::recorded(fn (Request $request) => str_ends_with($request->url(), '/media')))->toHaveCount(1);
});

it('fails when the Mastodon server cannot process the media', function () {
    Http::fake([
        '*/api/v2/media' => Http::response(['id' => '1', 'url' => null], 202),
        '*/media/1' => Http::response(['error' => 'Error processing thumbnail'], 422),
    ]);

    $post = publishTo(publishingAccount('mastodon'), [publishingMedia('video/mp4', 'video.mp4')]);

    expect($post->status)->toBe(PostStatus::FAILED)
        ->and($post->accounts->first()->pivot->errors)->toContain('Error processing thumbnail');
});

it('attaches Facebook photos in order and only resends the ones that were lost', function () {
    $uploads = [];
    $attached = null;

    Http::fake(function (Request $request) use (&$uploads, &$attached) {
        if (str_ends_with($request->url(), '/feed')) {
            $attached = array_column($request['attached_media'], 'media_fbid');

            return Http::response(['id' => '100_1']);
        }

        preg_match('/filename="photo-(\d)/', $request->body(), $matches);
        $uploads[] = $matches[1];

        if ($matches[1] === '1' && count(array_keys($uploads, '1')) === 1) {
            return Http::failedConnection()($request);
        }

        return Http::response(['id' => "fb-$matches[1]"]);
    });

    $photos = array_map(fn (int $i) => publishingMedia('image/jpeg', "photo-$i.jpg"), range(0, 6));
    $post = publishTo(publishingAccount('facebook_page'), $photos);

    expect($post->status)->toBe(PostStatus::PUBLISHED)
        ->and($attached)->toBe(['fb-0', 'fb-1', 'fb-2', 'fb-3', 'fb-4', 'fb-5', 'fb-6'])
        ->and($uploads)->toHaveCount(8);
});

function fakeFacebookVideo(array $video, array &$offsets = []): void
{
    Http::fake(function (Request $request) use ($video, &$offsets) {
        $body = $request->body();

        if ($request->method() === 'GET') {
            return Http::response($video);
        }

        if (str_contains($body, 'finish')) {
            return Http::response(['success' => true]);
        }

        if (! str_contains($body, 'transfer')) {
            return Http::response(['upload_session_id' => '1', 'video_id' => '9', 'start_offset' => '0', 'end_offset' => '5']);
        }

        $offsets[] = str_contains($body, 'file-') ? 0 : 5;

        return match (count($offsets)) {
            1 => Http::response(['start_offset' => '5', 'end_offset' => '13']),
            2 => throw new ConnectionException('timeout'),
            default => Http::response(['start_offset' => '13', 'end_offset' => '13']),
        };
    });
}

it('carries on a Facebook video from the last offset and stores the id of the post', function () {
    $offsets = [];
    fakeFacebookVideo(['post_id' => '77', 'status' => ['video_status' => 'ready', 'publishing_phase' => ['status' => 'complete']]], $offsets);

    $post = publishTo(publishingAccount('facebook_page'), [publishingMedia('video/mp4', 'video.mp4')]);

    expect($post->status)->toBe(PostStatus::PUBLISHED)
        ->and($post->accounts->first()->pivot->provider_post_id)->toBe('100_77')
        ->and($offsets)->toBe([0, 5, 5]);
});

it('fails when Facebook cannot process the video', function () {
    fakeFacebookVideo(['status' => ['video_status' => 'error', 'processing_phase' => ['errors' => [['message' => 'Unsupported codec']]]]]);

    $post = publishTo(publishingAccount('facebook_page'), [publishingMedia('video/mp4', 'video.mp4')]);

    expect($post->status)->toBe(PostStatus::FAILED)
        ->and($post->accounts->first()->pivot->errors)->toContain('Unsupported codec');
});

it('keeps the video id when Facebook never confirms the post', function () {
    fakeFacebookVideo(['status' => ['video_status' => 'processing']]);

    $post = publishTo(publishingAccount('facebook_page'), [publishingMedia('video/mp4', 'video.mp4')]);

    expect($post->status)->toBe(PostStatus::PUBLISHED)
        ->and($post->accounts->first()->pivot->provider_post_id)->toBe('9');
});

it('does not publish again when the queue hands out a job twice', function () {
    Http::fake(['*/feed' => Http::response(['id' => '100_1'])]);

    $account = publishingAccount('facebook_page');
    $post = publishTo($account, attempts: 0);
    $post->accounts()->updateExistingPivot($account->id, ['provider_post_id' => '100_1']);
    workPublishQueue(1);

    Http::assertNothingSent();
});

it('records an error when the job crashes', function () {
    Http::fake(['*/feed' => Http::response(['unexpected' => true])]);

    $post = publishTo(publishingAccount('facebook_page'));

    expect($post->status)->toBe(PostStatus::FAILED)
        ->and($post->accounts->first()->pivot->errors)->toContain('unexpected error');
});
