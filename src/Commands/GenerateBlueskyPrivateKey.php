<?php

namespace Inovector\Mixpost\Commands;

use Illuminate\Console\Command;
use Inovector\Mixpost\SocialProviders\Bluesky\Crypt\PrivateKey;

class GenerateBlueskyPrivateKey extends Command
{
    public $signature = 'mixpost:generate-bluesky-private-key';

    public $description = 'Generate a new private key for Bluesky OAuth';

    public function handle(): int
    {
        $this->info(PrivateKey::create()->privateB64());

        return self::SUCCESS;
    }
}
