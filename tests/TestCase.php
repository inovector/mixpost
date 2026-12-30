<?php

namespace Inovector\Mixpost\Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Inertia\ServiceProvider;
use Inovector\Mixpost\MixpostServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    use LazilyRefreshDatabase;

    protected static bool $assetsPublished = false;

    protected function setUp(): void
    {
        parent::setUp();

        Redis::flushAll();
        Cache::clear();
        $this->filesystem()->delete($this->filesystem()->allFiles());

        Gate::define('viewMixpost', fn () => true);

        Factory::guessFactoryNamesUsing(
            fn (string $modelName) => 'Inovector\\Mixpost\\Database\\Factories\\'.class_basename($modelName).'Factory'
        );
    }

    protected function getPackageProviders($app)
    {
        return [
            MixpostServiceProvider::class,
            ServiceProvider::class,
        ];
    }

    protected function refreshTestDatabase()
    {
        if (! RefreshDatabaseState::$migrated) {
            $this->ensureParallelDatabaseExists();
            $this->setUpMixpostDatabase();

            $migration = include __DIR__.'/../vendor/orchestra/testbench-core/laravel/migrations/0001_01_01_000002_testbench_create_jobs_table.php';
            $migration->up();

            $this->app[Kernel::class]->setArtisan(null);

            RefreshDatabaseState::$migrated = true;
        }

        $this->beginDatabaseTransaction();
    }

    /**
     * Publishing the migrations writes into the shared vendor directory,
     * so parallel processes take turns through a file lock.
     */
    protected function setUpMixpostDatabase(): void
    {
        $lockFile = sys_get_temp_dir().'/mixpost_migrate.lock';
        $fp = fopen($lockFile, 'c');

        if (flock($fp, LOCK_EX)) {
            try {
                $migrationPath = __DIR__.'/../vendor/orchestra/testbench-core/laravel/database/migrations';

                foreach (glob("$migrationPath/*_mixpost_*.php") as $file) {
                    @unlink($file);
                }

                $this->artisan('vendor:publish', ['--tag' => 'mixpost-migrations', '--force' => true]);

                // The users table comes first: Mixpost tables point to it, as in an app where it already exists.
                $this->artisan('db:wipe');

                $migration = include __DIR__.'/../vendor/orchestra/testbench-core/laravel/migrations/0001_01_01_000000_testbench_create_users_table.php';
                $migration->up();

                $this->artisan('migrate');
            } finally {
                flock($fp, LOCK_UN);
            }
        }

        fclose($fp);
    }

    public function getEnvironmentSetUp($app)
    {
        $token = ParallelTesting::token();
        $suffix = $token ? "_test_{$token}" : '';

        config()->set('database.default', 'mysql');

        config()->set('database.connections.mysql', [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'mixpost_test').$suffix,
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'prefix' => '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ]);

        config()->set('mixpost.disk', 'mixpost_test');

        config()->set('filesystems.disks.mixpost_test', [
            'driver' => 'local',
            'root' => storage_path('app/public/mixpost'.$suffix),
            'url' => env('APP_URL').'/storage/mixpost',
            'visibility' => 'public',
            'throw' => false,
        ]);

        config()->set('mixpost.temporary_directory_path', storage_path('mixpost-media/temp'.$suffix));

        config()->set('inertia.testing.ensure_pages_exist', false);
    }

    public function processQueuedJobs(): void
    {
        foreach (Queue::pushedJobs() as $jobs) {
            foreach ($jobs as $job) {
                $job['job']->handle();
            }
        }
    }

    public function filesystem(): Filesystem
    {
        return Storage::disk(config('mixpost.disk'));
    }

    public function publishAssets(): void
    {
        if (static::$assetsPublished) {
            return;
        }

        $lockFile = sys_get_temp_dir().'/mixpost_publish_assets.lock';
        $fp = fopen($lockFile, 'c');

        if (flock($fp, LOCK_EX)) {
            if (! $this->assetsAreUpToDate()) {
                $this->artisan('mixpost:publish-assets', ['--force' => true])->run();
            }

            flock($fp, LOCK_UN);
        }

        fclose($fp);

        static::$assetsPublished = true;
    }

    /**
     * Publishing deletes the assets first, so doing it again would pull them
     * from under the parallel processes that are already using them.
     */
    protected function assetsAreUpToDate(): bool
    {
        $published = public_path('vendor/mixpost/manifest.json');

        return file_exists($published)
            && md5_file($published) === md5_file(__DIR__.'/../resources/dist/vendor/mixpost/manifest.json');
    }

    /**
     * Each parallel process gets its own database, created on first use.
     */
    protected function ensureParallelDatabaseExists(): void
    {
        $token = ParallelTesting::token();

        if (! $token) {
            return;
        }

        $database = config('database.connections.mysql.database');

        config()->set('database.connections.mysql_setup', array_merge(
            config('database.connections.mysql'),
            ['database' => null]
        ));

        DB::connection('mysql_setup')
            ->statement("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        DB::purge('mysql_setup');
    }
}
