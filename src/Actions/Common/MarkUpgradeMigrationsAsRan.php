<?php

namespace Inovector\Mixpost\Actions\Common;

use Inovector\Mixpost\Util;

class MarkUpgradeMigrationsAsRan
{
    public function __invoke(): void
    {
        if (! Util::config('auto_mark_upgrade_migrations', true)) {
            return;
        }

        $repository = app('migration.repository');

        if (! $repository->repositoryExists()) {
            return;
        }

        $ran = $repository->getRan();
        $batch = $repository->getNextBatchNumber();

        foreach (glob(dirname(__DIR__, 3).'/database/migrations-upgrade/*.php') as $file) {
            $migrationName = basename($file, '.php');

            if (in_array($migrationName, $ran)) {
                continue;
            }

            $repository->log($migrationName, $batch);
        }
    }
}
