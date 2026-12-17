<?php

namespace Inovector\Mixpost\Widgets;

use Illuminate\Support\Carbon;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Post;

class GetAttentionItems
{
    protected const RECENT_FAILURE_DAYS = 14;

    public function __invoke(): array
    {
        return [
            'failed_posts' => Post::failed()
                ->where('scheduled_at', '>=', Carbon::now('UTC')->subDays(self::RECENT_FAILURE_DAYS))
                ->count(),
            'unauthorized_accounts' => Account::query()
                ->where('authorized', false)
                ->get(['uuid', 'name', 'provider'])
                ->map(fn (Account $account) => [
                    'uuid' => $account->uuid,
                    'name' => $account->name,
                    'provider' => $account->provider,
                ])
                ->all(),
        ];
    }
}
