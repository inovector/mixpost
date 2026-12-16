<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function upgradeMigrationNames(): array
{
    return array_map(
        fn ($file) => basename($file, '.php'),
        glob(__DIR__.'/../../database/migrations-upgrade/*.php')
    );
}

it('marks the upgrade migrations as ran on a fresh install', function () {
    $ran = DB::table('migrations')->pluck('migration')->all();

    expect(upgradeMigrationNames())->not->toBeEmpty()
        ->and(array_diff(upgradeMigrationNames(), $ran))->toBeEmpty();
});

it('brings an older schema up to date', function () {
    // An installation from before two factor authentication
    Schema::drop('mixpost_user_two_factor_auth');
    DB::table('migrations')->whereIn('migration', upgradeMigrationNames())->delete();

    $this->artisan('mixpost:upgrade-database', ['--force' => true])->assertSuccessful();

    expect(Schema::hasTable('mixpost_user_two_factor_auth'))->toBeTrue()
        ->and(DB::table('migrations')->whereIn('migration', upgradeMigrationNames())->count())
        ->toBe(count(upgradeMigrationNames()));
});

it('does nothing when the schema is already up to date', function () {
    DB::table('migrations')->whereIn('migration', upgradeMigrationNames())->delete();

    $this->artisan('mixpost:upgrade-database', ['--force' => true])->assertSuccessful();

    expect(Schema::hasTable('mixpost_user_two_factor_auth'))->toBeTrue();
});
