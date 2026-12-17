<?php

namespace Inovector\Mixpost\SocialProviders\Bluesky\Jobs;

use Carbon\Carbon;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Inovector\Mixpost\Concerns\Job\HasSocialProviderJobRateLimit;
use Inovector\Mixpost\Concerns\Job\SocialProviderException;
use Inovector\Mixpost\Concerns\Job\SocialProviderJobFail;
use Inovector\Mixpost\Concerns\UsesSocialProviderManager;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\ImportedPost;
use Inovector\Mixpost\SocialProviders\Bluesky\BlueskyProvider;
use Inovector\Mixpost\Support\SocialProviderResponse;

class ImportBlueskyPostsJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use HasSocialProviderJobRateLimit;
    use SocialProviderException;
    use SocialProviderJobFail;
    use UsesSocialProviderManager;

    public $deleteWhenMissingModels = true;

    public Account $account;

    public array $params;

    public function __construct(Account $account, array $params = [])
    {
        $this->account = $account;
        $this->params = $params;
    }

    public function handle(): void
    {
        if ($this->account->isUnauthorized()) {
            return;
        }

        if (! $this->account->isServiceActive()) {
            return;
        }

        if ($retryAfter = $this->rateLimitExpiration()) {
            $this->release($retryAfter);

            return;
        }

        /**
         * @see BlueskyProvider
         *
         * @var SocialProviderResponse $response
         */
        $response = $this->connectProvider($this->account)->getAuthorFeed($this->params['cursor'] ?? '');

        if ($response->isUnauthorized()) {
            $this->account->setUnauthorized();
            $this->captureException($response);

            return;
        }

        if ($response->hasExceededRateLimit()) {
            $this->storeRateLimitExceeded($response->retryAfter(), $response->isAppLevel());
            $this->release($response->retryAfter());

            return;
        }

        if ($response->rateLimitAboutToBeExceeded()) {
            $this->storeRateLimitExceeded($response->retryAfter(), $response->isAppLevel());
        }

        if ($response->hasError()) {
            $this->captureException($response);

            return;
        }

        $feed = $response->feed ?? [];
        $posts = $this->filterPosts($feed);

        $this->import($posts);

        // The feed is newest first: once a page reaches past the period, the rest is older still.
        if (($cursor = $response->cursor) && count($posts) === count($feed) && count($feed)) {
            ImportBlueskyPostsJob::dispatch($this->account, ['cursor' => $cursor])->delay(60);
        }
    }

    protected function filterPosts(array $feed): array
    {
        return array_values(Arr::where($feed, function ($item) {
            // A repost is someone else's post.
            if (isset($item['reason']) || ! isset($item['post']['record']['createdAt'])) {
                return false;
            }

            return Carbon::parse($item['post']['record']['createdAt'], 'UTC')->greaterThan(Carbon::now('UTC')->subDays(90));
        }));
    }

    protected function import(array $items): void
    {
        if (empty($items)) {
            return;
        }

        $data = Arr::map($items, function ($item) {
            $post = $item['post'];

            return [
                'account_id' => $this->account->id,
                'provider_post_id' => $post['uri'],
                'content' => json_encode(['text' => $post['record']['text'] ?? '']),
                'metrics' => json_encode([
                    'likes' => (int) ($post['likeCount'] ?? 0),
                    'reposts' => (int) ($post['repostCount'] ?? 0),
                    'replies' => (int) ($post['replyCount'] ?? 0),
                    'quotes' => (int) ($post['quoteCount'] ?? 0),
                ]),
                'created_at' => Carbon::parse($post['record']['createdAt'], 'UTC')->toDateString(),
            ];
        });

        ImportedPost::upsert($data, ['account_id', 'provider_post_id'], ['content', 'metrics']);
    }
}
