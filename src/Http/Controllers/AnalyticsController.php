<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Http\Resources\AccountResource;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Reports\AccountReports;
use Inovector\Mixpost\Reports\OverviewReports;

class AnalyticsController extends Controller
{
    public function __invoke(Request $request, ?Account $account = null): Response
    {
        $period = in_array($request->query('period'), ['7_days', '30_days', '90_days'], true)
            ? $request->query('period')
            : '30_days';

        $accounts = Account::oldest()->get();

        return Inertia::render('Analytics', [
            'accounts' => fn () => AccountResource::collection($accounts)->resolve(),
            'account' => fn () => $account ? AccountResource::make($account)->resolve() : null,
            'period' => $period,
            'reports' => fn () => $account ? (new AccountReports)($account, $period) : null,
            'overview' => fn () => $account ? null : (new OverviewReports)($accounts, $period),
        ]);
    }
}
