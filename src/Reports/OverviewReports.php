<?php

namespace Inovector\Mixpost\Reports;

use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inovector\Mixpost\Http\Resources\AccountResource;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Audience;
use Inovector\Mixpost\Models\ImportedPost;

class OverviewReports
{
    public function __invoke(Collection $accounts, string $period): array
    {
        $days = CarbonPeriod::create(
            Carbon::today('UTC')->subDays($this->periodLength($period) - 1),
            Carbon::today('UTC')
        );

        $startDate = $days->getStartDate()->toDateString();
        $endDate = $days->getEndDate()->toDateString();

        $audienceByAccount = $accounts->mapWithKeys(fn (Account $account) => [
            $account->id => $this->dailyFollowers($account, $days),
        ]);

        $postCounts = ImportedPost::whereIn('account_id', $accounts->pluck('id'))
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->selectRaw('account_id, COUNT(*) as total')
            ->groupBy('account_id')
            ->pluck('total', 'account_id');

        $accountRows = $accounts->map(function (Account $account) use ($audienceByAccount, $postCounts) {
            $followers = $audienceByAccount[$account->id]->filter(fn ($value) => $value !== null);

            return [
                'account' => AccountResource::make($account)->resolve(),
                'followers' => $followers->isNotEmpty() ? $followers->last() : null,
                'follower_growth' => $followers->isNotEmpty() ? $followers->last() - $followers->first() : null,
                'posts' => (int) ($postCounts[$account->id] ?? 0),
            ];
        })->sortByDesc('followers')->values();

        return [
            'total_followers' => $accountRows->sum('followers'),
            'follower_growth' => $accountRows->sum('follower_growth'),
            'posts' => $accountRows->sum('posts'),
            'audience' => $this->combinedAudience($audienceByAccount, $days),
            'accounts' => $accountRows->all(),
        ];
    }

    protected function periodLength(string $period): int
    {
        return match ($period) {
            '7_days' => 7,
            '90_days' => 90,
            default => 30,
        };
    }

    /**
     * The followers of the account on each day of the period. A day without a count keeps the one before it,
     * so a sync that skipped a day doesn't read as a drop. Days before the first count stay null.
     */
    protected function dailyFollowers(Account $account, CarbonPeriod $days): Collection
    {
        $startDate = $days->getStartDate()->toDateString();

        $counts = Audience::account($account->id)
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $days->getEndDate()->toDateString())
            ->orderBy('date')
            ->get(['date', 'total'])
            ->mapWithKeys(fn (Audience $audience) => [$audience->date->toDateString() => (int) $audience->total]);

        $current = Audience::account($account->id)
            ->whereDate('date', '<', $startDate)
            ->orderByDesc('date')
            ->value('total');

        $current = $current !== null ? (int) $current : null;

        return collect($days)->mapWithKeys(function (Carbon $day) use ($counts, &$current) {
            $current = $counts->get($day->toDateString(), $current);

            return [$day->toDateString() => $current];
        });
    }

    protected function combinedAudience(Collection $audienceByAccount, CarbonPeriod $days): array
    {
        $values = collect($days)->map(function (Carbon $day) use ($audienceByAccount) {
            $counts = $audienceByAccount
                ->map(fn (Collection $followers) => $followers[$day->toDateString()])
                ->filter(fn ($value) => $value !== null);

            return $counts->isNotEmpty() ? $counts->sum() : null;
        });

        return [
            'labels' => collect($days)->map(fn (Carbon $day) => $day->format('M j'))->values(),
            'values' => $values->values(),
        ];
    }
}
