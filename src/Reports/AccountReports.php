<?php

namespace Inovector\Mixpost\Reports;

use Inovector\Mixpost\Contracts\ProviderReports;
use Inovector\Mixpost\Models\Account;

class AccountReports
{
    public function __invoke(Account $account, string $period): array
    {
        $providerReports = match ($account->provider) {
            'twitter' => TwitterReports::class,
            'facebook_page' => FacebookPageReports::class,
            'mastodon' => MastodonReports::class,
            'pixelfed' => PixelfedReports::class,
            'bluesky' => BlueskyReports::class,
            default => null
        };

        if (! $providerReports) {
            return [];
        }

        $providerReports = new $providerReports;

        if (! $providerReports instanceof ProviderReports) {
            throw new \Exception('The provider reports must be an instance of ProviderReports');
        }

        return $providerReports($account, $period);
    }
}
