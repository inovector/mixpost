# Upgrade Migrations

These migrations are **only for upgrading existing installations** to a newer version. They are NOT run on fresh installs.

Fresh installs use `database/migrations/create_mixpost_tables.php`, which creates all tables from scratch. It is published as `2023_08_28_172611_create_mixpost_tables.php`, a fixed timestamp that sorts after Laravel's default `users` migrations and before every upgrade migration here. If an app already has a published `*_create_mixpost_tables.php` under an older random timestamp, re-publishing reuses that file instead of creating a duplicate.

Run the upgrade migrations with:

```bash
php artisan mixpost:upgrade-database
```

The command uses Laravel's migrator, so executed migrations are recorded in the `migrations` table and never run twice. It supports `--force` (production) and `--pretend` (dump the SQL without running it).

On a fresh install, `create_mixpost_tables.php` marks every upgrade migration shipped with that version as executed (see `MarkUpgradeMigrationsAsRan`): the fresh schema already includes them, so `mixpost:upgrade-database` only runs migrations added by later releases. Set the `mixpost.auto_mark_upgrade_migrations` config to `false` to skip the marking; the guards below make running them safe either way.

## Writing upgrade migrations

- Name files with a real timestamp prefix and a feature slug: `YYYY_MM_DD_HHMMSS_upgrade_mixpost_<feature>.php`, for example `2026_12_16_120000_upgrade_mixpost_two_factor_auth.php`. The timestamp must be later than `2023_08_28_172611`, so they sort after the fresh-install migration.
- Guard every operation (`Schema::hasTable()`, `Schema::hasColumn()`), so the migration does nothing on a schema that is already up to date. Fresh installs may run this command too.
- Code in these files must stay compatible with every Laravel version an existing installation may still be on: feature-detect framework APIs with `method_exists()` instead of assuming the newest API exists.
- Keep `database/migrations/create_mixpost_tables.php` in sync: a fresh install must produce exactly the same schema as an old install plus all upgrade migrations.
