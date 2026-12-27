# URL Engine dev upgrade plan — owner approval required

Status: **PREPARED / NOT APPLIED** (2026-12-27). This runbook is for the shared local developer database only. It does not authorize migration, URL pattern application, or data cleanup.

## Current evidence

- Shared Docker database: `universal_cms`; the two URL Engine migrations below are pending there:
  - `2026_01_18_000001_extend_url_registry_targets`
  - `2026_01_18_000002_add_term_landing_metadata`
- A local backup was created and checksum-verified before this plan: `20261226-190124-1634694728ff`. Container-private location: `storage/app/private/cms-backups/20261226-190124-1634694728ff/`. SQL checksum: `16384576d5b5012d8152228d08b512103792b7c4547b94278d99a58ff9f96343`.
- `cms:backup:verify` verified backup file checksums and explicitly reported that restore rehearsal is still required.
- The shared dev database has **not** been migrated or reset. Pattern migration is a separate, explicit operation and must not be bundled with schema migration.

## Preconditions after owner approval

1. Confirm Docker services are healthy and confirm the target database is exactly `universal_cms` (never infer from `.env` alone).
2. Keep the current backup untouched. Copy it to an owner-designated safe location if retention policy requires it; do not print dump contents or credentials.
3. Restore the backup into a newly created isolated rehearsal database, verify checksums, run both pending migrations there, then compare route counts, canonical URLs, redirects, terms, and media references against the source backup.
4. Review the actual SQL from `php artisan migrate --database=mysql --pretend`; confirm it only adds the documented target metadata and term landing metadata. Stop if the output differs.
5. Capture baseline counts and representative canonical paths for published content, archives, terms, route aliases, and reserved paths.

## Owner-approved execution only

After the owner explicitly approves the shared dev upgrade, and after the rehearsal succeeds, run only:

```sh
docker exec lamp-php83 sh -lc 'cd /var/www/html1/laravels/universal-cms && php artisan migrate --database=mysql --pretend'
docker exec lamp-php83 sh -lc 'cd /var/www/html1/laravels/universal-cms && php artisan migrate --database=mysql --force'
```

Do not run `migrate:fresh`, `db:wipe`, seed commands, fixture cleanup, or `UrlPatternMigration::apply()` as part of this step. Afterward, verify migration status, constraints, route/canonical counts, representative 200/301/404 responses, and admin diagnostics. Preserve the backup until the owner accepts verification.

## Rollback

If verification fails, stop public acceptance against the shared dev site. Prefer forward repair after inspecting the exact failure. Restoring the backup would overwrite shared data and needs a separate explicit owner decision plus a verified isolated restore rehearsal. Do not run rollback or restore automatically.

## Isolated browser QA

The separate QA database is `universal_cms_solar_qa_20261226`, served at `http://universal-cms-qa.localhost` with media storage in the project-local `storage/solar-qa`. Keep this database, vhost, manifest, and files running until the owner explicitly approves cleanup. Its URL migration rehearsal uses `DatabaseTransactions` and rolls back its test data.
