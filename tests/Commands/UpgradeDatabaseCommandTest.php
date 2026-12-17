<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inovector\Mixpost\Database\Factories\PostVersionFactory;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Audience;
use Inovector\Mixpost\Models\FacebookInsight;
use Inovector\Mixpost\Models\ImportedPost;
use Inovector\Mixpost\Models\Metric;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Models\PostVersion;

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

it('removes the Facebook group accounts and what belongs to them', function () {
    $group = Account::factory()->create(['provider' => 'facebook_group']);
    $page = Account::factory()->create(['provider' => 'facebook_page']);
    $post = Post::factory()->create();
    $post->accounts()->attach([$group->id, $page->id]);

    foreach ([0, $group->id, $page->id] as $accountId) {
        PostVersionFactory::new()->create(['post_id' => $post->id, 'account_id' => $accountId, 'is_original' => $accountId === 0]);
    }

    Metric::factory()->create(['account_id' => $group->id]);
    Audience::factory()->create(['account_id' => $group->id]);
    ImportedPost::factory()->create(['account_id' => $group->id]);
    FacebookInsight::factory()->create(['account_id' => $group->id]);

    DB::table('migrations')->where('migration', '2026_12_16_140000_upgrade_mixpost_remove_facebook_groups')->delete();

    $this->artisan('mixpost:upgrade-database', ['--force' => true])->assertSuccessful();

    expect(Account::pluck('id')->all())->toBe([$page->id])
        ->and($post->accounts()->pluck('mixpost_accounts.id')->all())->toBe([$page->id])
        ->and(PostVersion::where('post_id', $post->id)->pluck('account_id')->sort()->values()->all())->toBe([0, $page->id])
        ->and(Metric::count() + Audience::count() + ImportedPost::count() + FacebookInsight::count())->toBe(0);
});
