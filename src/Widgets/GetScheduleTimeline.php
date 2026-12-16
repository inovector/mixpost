<?php

namespace Inovector\Mixpost\Widgets;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inovector\Mixpost\Facades\Settings;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Models\PostVersion;
use Inovector\Mixpost\Util;

class GetScheduleTimeline
{
    protected string $timezone;

    public function __invoke(): array
    {
        $this->timezone = Settings::get('timezone');

        $today = Carbon::now($this->timezone)->startOfDay();
        $tomorrow = $today->copy()->addDay();

        $posts = $this->posts($today, $tomorrow->copy()->endOfDay());

        return [
            'timezone' => $this->timezone,
            'days' => [
                $this->day($today, $posts, true),
                $this->day($tomorrow, $posts, false),
            ],
        ];
    }

    protected function posts(Carbon $from, Carbon $to): Collection
    {
        return Post::query()
            ->whereBetween('scheduled_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->with([
                'accounts',
                'versions' => fn ($query) => $query->where('is_original', true),
            ])
            ->orderBy('scheduled_at')
            ->get()
            ->groupBy(fn (Post $post) => $post->scheduled_at->tz($this->timezone)->toDateString());
    }

    protected function day(Carbon $date, Collection $posts, bool $isToday): array
    {
        return [
            'date' => $date->toDateString(),
            'is_today' => $isToday,
            'label' => $date->translatedFormat('D, M j'),
            'items' => $posts->get($date->toDateString(), collect())
                ->map(fn (Post $post) => $this->postItem($post))
                ->values()
                ->all(),
        ];
    }

    protected function postItem(Post $post): array
    {
        $localTime = $post->scheduled_at->tz($this->timezone);

        return [
            'type' => 'post',
            'uuid' => $post->uuid,
            'time' => $localTime->format('H:i'),
            'time_label' => $localTime->format(Util::timeFormat()),
            'status' => $post->isScheduleProcessing() ? 'PUBLISHING' : $post->status->name,
            'excerpt' => $this->excerpt($post),
            'accounts' => $post->accounts
                ->map(fn (Account $account) => [
                    'id' => $account->id,
                    'name' => $account->name,
                    'image' => $account->image(),
                    'provider' => $account->provider,
                ])
                ->all(),
        ];
    }

    protected function excerpt(Post $post): string
    {
        $version = $post->versions->first();

        if (! $version instanceof PostVersion) {
            return '';
        }

        $body = Arr::get($version->content, '0.body', '');

        return Str::limit(trim(Util::removeHtmlTags($body)), 70);
    }
}
