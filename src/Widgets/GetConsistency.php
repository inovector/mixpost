<?php

namespace Inovector\Mixpost\Widgets;

use Illuminate\Support\Carbon;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Facades\Settings;
use Inovector\Mixpost\Models\Post;

class GetConsistency
{
    protected const DAYS = 365;

    public function __invoke(): array
    {
        $timezone = Settings::get('timezone');
        $weekStartsOn = (int) Settings::get('week_starts_on');

        $end = Carbon::now($timezone)->endOfDay();
        $start = $end->copy()->startOfDay()->subDays(self::DAYS - 1);

        $counts = Post::query()
            ->where('status', PostStatus::PUBLISHED->value)
            ->whereBetween('published_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->pluck('published_at')
            ->countBy(fn (Carbon $publishedAt) => $publishedAt->tz($timezone)->toDateString());

        $days = [];
        $activeDays = 0;

        for ($offset = 0; $offset < self::DAYS; $offset++) {
            $date = $start->copy()->addDays($offset);
            $count = (int) $counts->get($date->toDateString(), 0);

            if ($count > 0) {
                $activeDays++;
            }

            $days[] = [
                'date' => $date->toDateString(),
                'label' => $date->translatedFormat('M j'),
                'count' => $count,
            ];
        }

        return [
            'weeks' => $this->weeks($days, $start, $end, $weekStartsOn),
            'weekdays' => $this->weekdays($end, $weekStartsOn),
            'active_days' => $activeDays,
            'total_days' => self::DAYS,
            'current_streak' => $this->currentStreak($days),
        ];
    }

    /**
     * One column per week, padded with empty cells so every column holds seven days
     * and the rows line up with the weekday axis.
     */
    protected function weeks(array $days, Carbon $start, Carbon $end, int $weekStartsOn): array
    {
        $leading = ($start->dayOfWeek - $weekStartsOn + 7) % 7;
        $trailing = 6 - (($end->dayOfWeek - $weekStartsOn + 7) % 7);

        $columns = array_chunk(
            array_merge(array_fill(0, $leading, null), $days, array_fill(0, $trailing, null)),
            7
        );

        $labels = $this->monthLabels($start->copy()->subDays($leading), count($columns));

        return array_map(
            fn (int $index, array $column) => [
                'month' => $labels[$index] ?? null,
                'days' => $column,
            ],
            array_keys($columns),
            $columns
        );
    }

    /**
     * A month is named above the column its first week falls in. The leading label is
     * dropped when the next one sits too close for both to stay readable, and the trailing
     * one when it has too few columns left to fit without spilling past the grid.
     */
    protected function monthLabels(Carbon $gridStart, int $columns): array
    {
        $month = null;
        $labels = [];

        for ($index = 0; $index < $columns; $index++) {
            $date = $gridStart->copy()->addWeeks($index);

            if ($date->month === $month) {
                continue;
            }

            $month = $date->month;
            $labels[$index] = $date->translatedFormat('M');
        }

        $indexes = array_keys($labels);

        if (count($indexes) > 1 && $indexes[1] - $indexes[0] < 3) {
            unset($labels[$indexes[0]]);
        }

        if ($columns - end($indexes) < 3) {
            unset($labels[end($indexes)]);
        }

        return $labels;
    }

    protected function weekdays(Carbon $reference, int $weekStartsOn): array
    {
        $weekStart = $reference->copy()->startOfWeek($weekStartsOn);

        return array_map(
            fn (int $offset) => $weekStart->copy()->addDays($offset)->translatedFormat('D'),
            range(0, 6)
        );
    }

    /**
     * Consecutive days published, counted backwards. Today is allowed to be empty without
     * breaking the streak — the day is not over yet.
     */
    protected function currentStreak(array $days): int
    {
        $reversed = array_reverse($days);

        if (($reversed[0]['count'] ?? 0) === 0) {
            array_shift($reversed);
        }

        $streak = 0;

        foreach ($reversed as $day) {
            if ($day['count'] === 0) {
                return $streak;
            }

            $streak++;
        }

        return $streak;
    }
}
