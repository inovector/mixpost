<?php

namespace Inovector\Mixpost\Commands;

use Illuminate\Console\Command;

class UpgradeDatabaseCommand extends Command
{
    public $signature = 'mixpost:upgrade-database
                        {--force : Force the operation to run in production}
                        {--pretend : Dump the SQL queries that would be run}';

    public $description = 'Run the upgrade migrations for existing Mixpost installations';

    public function handle(): int
    {
        $this->comment('Running Mixpost upgrade migrations...');

        return $this->call('migrate', [
            '--path' => __DIR__.'/../../database/migrations-upgrade',
            '--realpath' => true,
            '--force' => $this->option('force'),
            '--pretend' => $this->option('pretend'),
        ]);
    }
}
