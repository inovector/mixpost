<?php

namespace Inovector\Mixpost\Widgets;

use Illuminate\Support\Carbon;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Facades\Settings;
use Inovector\Mixpost\Models\Post;

class GetContentRunway
{
    protected const DAYS = 14;

    public function __invoke(array $accountIds = []): array
    {
        $timezone = Settings::get('timezone');

        $start = Carbon::now($timezone)->startOfDay();
        $end = $start->copy()->addDays(self::DAYS - 1)->endOfDay();

        $startUtc = $start->copy()->utc();
        $endUtc = $end->copy()->utc();

        // A day is covered by whatever occupies it: posts still due to go out, and posts that
        // already went out today. Publishing takes a post out of the queue, so counting only
        // scheduled ones would empty today the moment its last post is published.
        $counts = Post::query()
            ->where(function ($query) use ($startUtc, $endUtc) {
                $query->where(fn ($scheduled) => $scheduled
                    ->where('status', PostStatus::SCHEDULED->value)
                    ->whereBetween('scheduled_at', [$startUtc, $endUtc]))
                    ->orWhere(fn ($published) => $published
                        ->where('status', PostStatus::PUBLISHED->value)
                        ->whereBetween('published_at', [$startUtc, $endUtc]));
            })
            ->when($accountIds, fn ($query) => $query->whereHas(
                'accounts',
                fn ($accounts) => $accounts->whereIn('mixpost_accounts.id', $accountIds)
            ))
            ->get(['status', 'scheduled_at', 'published_at'])
            ->countBy(function (Post $post) use ($timezone) {
                $occupiedAt = $post->status === PostStatus::PUBLISHED ? $post->published_at : $post->scheduled_at;

                return $occupiedAt->tz($timezone)->toDateString();
            });

        $days = [];

        for ($offset = 0; $offset < self::DAYS; $offset++) {
            $date = $start->copy()->addDays($offset);

            $days[] = [
                'date' => $date->toDateString(),
                'label' => $date->translatedFormat('D, M j'),
                'count' => (int) $counts->get($date->toDateString(), 0),
            ];
        }

        return [
            'days' => $days,
            'runway_days' => $this->runwayDays($days),
            'total' => (int) $counts->sum(),
            // Whether anything was ever scheduled or published: an empty runway on a fresh install
            // is a start, not a gap to warn about.
            'has_history' => $counts->isNotEmpty() || Post::query()
                ->whereIn('status', [PostStatus::SCHEDULED->value, PostStatus::PUBLISHED->value, PostStatus::FAILED->value])
                ->exists(),
        ];
    }

    /**
     * Days of content left before the queue runs dry: the streak of upcoming days that hold
     * a post, counted from today. A gap ends the streak.
     */
    protected function runwayDays(array $days): int
    {
        $streak = 0;

        foreach ($days as $day) {
            if ($day['count'] === 0) {
                return $streak;
            }

            $streak++;
        }

        return $streak;
    }
}
