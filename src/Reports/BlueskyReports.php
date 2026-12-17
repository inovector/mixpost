<?php

namespace Inovector\Mixpost\Reports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Inovector\Mixpost\Abstracts\Report;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Metric;

class BlueskyReports extends Report
{
    public function __invoke(Account $account, string $period): array
    {
        return [
            'metrics' => $this->metrics($account, $period),
            'audience' => $this->audience($account, $period),
        ];
    }

    protected function metrics(Account $account, string $period): array
    {
        $report = Metric::account($account->id)->select(
            DB::raw('SUM(JSON_EXTRACT(data, "$.likes")) as likes'),
            DB::raw('SUM(JSON_EXTRACT(data, "$.reposts")) as reposts'),
            DB::raw('SUM(JSON_EXTRACT(data, "$.replies")) as replies'),
            DB::raw('SUM(JSON_EXTRACT(data, "$.quotes")) as quotes')
        )->when($period, function (Builder $query) use ($period) {
            return $this->queryPeriod($query, $period);
        })->first();

        return [
            'likes' => $report->likes ?? 0,
            'reposts' => $report->reposts ?? 0,
            'replies' => $report->replies ?? 0,
            'quotes' => $report->quotes ?? 0,
        ];
    }
}
