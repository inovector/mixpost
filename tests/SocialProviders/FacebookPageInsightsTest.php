<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inovector\Mixpost\Facades\ServiceManager;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Service;
use Inovector\Mixpost\Reports\FacebookPageReports;
use Inovector\Mixpost\SocialProviders\Meta\Jobs\ImportFacebookInsightsJob;

it('imports the Facebook Page insights without the metrics Facebook removed', function () {
    Http::preventStrayRequests();

    Service::factory()->create([
        'name' => 'facebook',
        'configuration' => ['client_id' => 'id', 'client_secret' => 'secret'],
        'active' => true,
    ]);
    ServiceManager::forget('facebook');

    $account = Account::factory()->create([
        'provider' => 'facebook_page',
        'provider_id' => '100',
        'access_token' => ['access_token' => 'user', 'page_access_token' => 'page'],
    ]);

    // Facebook leaves the metrics it removed out of the response.
    Http::fake(fn (Request $request) => Http::response([
        'data' => collect(explode(',', $request['metric']))
            ->intersect(['page_post_engagements', 'page_media_view'])
            ->map(fn (string $metric) => [
                'name' => $metric,
                'values' => [['value' => $metric === 'page_media_view' ? 50 : 7, 'end_time' => now()->subDay()->toIso8601String()]],
            ])
            ->values()
            ->all(),
    ]));

    ImportFacebookInsightsJob::dispatchSync($account);

    $metrics = (new FacebookPageReports)($account, '7_days')['metrics'];

    expect((int) $metrics['page_media_view'])->toBe(50)
        ->and((int) $metrics['page_post_engagements'])->toBe(7);
});
