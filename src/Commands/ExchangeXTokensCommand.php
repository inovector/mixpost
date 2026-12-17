<?php

namespace Inovector\Mixpost\Commands;

use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Inovector\Mixpost\Concerns\UsesSocialProviderManager;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\SocialProviders\Twitter\TwitterProvider;

class ExchangeXTokensCommand extends Command
{
    use UsesSocialProviderManager;

    public $signature = 'mixpost:x-exchange-tokens';

    public $description = 'Exchange the OAuth 1.0a tokens of connected X accounts for OAuth 2.0 tokens. X retires OAuth 1.0a on 31 January 2027.';

    public function handle(): int
    {
        // A second run over the same accounts would rotate the pairs the first one just stored.
        $lock = Cache::lock('mixpost:x-exchange-tokens', 3600);

        if (! $lock->get()) {
            $this->error('The X token exchange is already running.');

            return self::FAILURE;
        }

        try {
            $result = $this->exchange();
        } finally {
            $lock->release();
        }

        $this->table(['Exchanged', 'Need reconnect', 'Failed'], [[$result['exchanged'], $result['unauthorized'], $result['failed']]]);

        if ($result['failed']) {
            $this->warn('Some accounts could not be exchanged. Run the command again; accounts already exchanged are skipped.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    protected function exchange(): array
    {
        $result = ['exchanged' => 0, 'unauthorized' => 0, 'failed' => 0];

        Account::where('provider', 'twitter')
            ->each(function (Account $account) use (&$result) {
                if (! isset($account->access_token['oauth_token'])) {
                    return;
                }

                /** @var TwitterProvider $provider */
                $provider = $this->connectProvider($account);

                $response = $provider->exchangeLegacyToken();

                if ($response->isUnauthorized()) {
                    $account->setUnauthorized();
                    $result['unauthorized']++;

                    return;
                }

                if ($response->hasError()) {
                    report(new Exception("X token exchange failed for account {$account->id}: ".json_encode($response->context())));
                    $result['failed']++;

                    return;
                }

                $account->updateAccessToken($response->context());
                $result['exchanged']++;
            });

        return $result;
    }
}
