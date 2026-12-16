<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Mixpost no longer publishes to Facebook groups, so their accounts and what belongs to them go.
return new class extends Migration
{
    // Rows that point to an account. Most of these tables have no foreign key that would delete them too.
    protected array $accountTables = [
        'mixpost_post_accounts',
        'mixpost_post_versions',
        'mixpost_imported_posts',
        'mixpost_facebook_insights',
        'mixpost_metrics',
        'mixpost_audience',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('mixpost_accounts')) {
            return;
        }

        $accountIds = DB::table('mixpost_accounts')->where('provider', 'facebook_group')->pluck('id')->all();

        if (empty($accountIds)) {
            return;
        }

        foreach ($this->accountTables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereIn('account_id', $accountIds)->delete();
            }
        }

        DB::table('mixpost_accounts')->whereIn('id', $accountIds)->delete();
    }
};
