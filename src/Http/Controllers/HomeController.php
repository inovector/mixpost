<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Http\Resources\AccountResource;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Widgets\GetAttentionItems;
use Inovector\Mixpost\Widgets\GetConsistency;
use Inovector\Mixpost\Widgets\GetContentRunway;
use Inovector\Mixpost\Widgets\GetScheduleTimeline;

class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $runwayAccountIds = $this->runwayAccountIds($request);

        return Inertia::render('Home', [
            'attention' => Inertia::defer(fn () => app(GetAttentionItems::class)(), rescue: true),
            'timeline' => Inertia::defer(fn () => app(GetScheduleTimeline::class)(), rescue: true),
            'runway' => Inertia::defer(fn () => app(GetContentRunway::class)($runwayAccountIds), rescue: true),
            'consistency' => Inertia::defer(fn () => app(GetConsistency::class)(), 'insights', rescue: true),

            // Only the runway's account picker reads this, so the page ships without it and the
            // picker asks for it the first time it opens.
            'accounts' => Inertia::optional(fn () => AccountResource::collection(Account::oldest()->get())->resolve()),
        ]);
    }

    /**
     * Accounts the runway should count, narrowed to ones that exist: the ids arrive from the
     * query string, where anything can be typed.
     */
    protected function runwayAccountIds(Request $request): array
    {
        $requested = Arr::map(Arr::wrap($request->input('runway_accounts', [])), 'intval');

        if (empty($requested)) {
            return [];
        }

        return Account::query()->whereIn('id', $requested)->pluck('id')->all();
    }
}
