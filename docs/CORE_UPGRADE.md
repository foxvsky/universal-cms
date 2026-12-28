# Core upgrade guide

Upgrade a derived project from an approved Universal CMS tag in staging first. Keep project code and site data separate from upstream changes. Read [Core ownership](CORE_OWNERSHIP.md) before changing source, and use the approved release's `core-manifest.json` as the checksum baseline.

## 1. Back up and establish the current baseline

Before touching the checkout or database:

1. Schedule a maintenance window and stop or drain application writers and queue workers using the site's normal process manager.
2. Take an authorized, restorable database backup and a separate backup of all configured media/storage. Protect backup files because they can contain personal data. Preserve the current `.env` and `APP_KEY` securely; do not put secrets in Git or command output.
3. Record the current Git commit/tag, database migration status, storage location, and deployment configuration.
4. Run `php artisan cms:core:verify` against the current release and record its result. Resolve protected drift before upgrading.
5. Rehearse backup restoration and the upgrade against an isolated staging database and storage copy. Do not point staging at production data.

The built-in `php artisan cms:backup --confirm` can create an application backup in private storage, and `php artisan cms:backup:verify <name>` verifies archive checksums. A checksum check is not a restore rehearsal and does not replace the site's approved database/media backup procedure.

## 2. Fetch the approved tag and create an upgrade branch

Keep the upstream remote configured as `upstream`. Replace `<approved-tag>` only with a release explicitly approved for this project.

```bash
git fetch upstream --tags
git switch -c upgrade/<approved-tag>
git merge --no-ff <approved-tag>
```

If the project branch is not based on the expected previous upstream history, stop and inspect the graph before choosing a merge/rebase strategy. Do not force-move the project branch or retag an existing release. Keep Solar/project-owned code on its project paths and preserve upstream changes to protected core paths.

## 3. Resolve source conflicts without losing project work

Review every conflict in staging. Keep project-specific configuration in `config/project.php`, routes in `routes/project.php`, project migrations in `database/project-migrations`, and project views in `resources/themes/<theme>`. Resolve genuine upstream fixes by accepting/merging the approved upstream implementation and then adapt the project extension at its supported boundary. Do not copy a changed core file into the project and call it an override.

Preserve the site's `.env`, `APP_KEY`, database contents, and storage/media. These are environment data, not Git merge inputs. Do not overwrite them from an upstream archive or another site's deployment. Review dependency lockfile changes that arrived with the approved tag; do not run `composer update` as an upgrade shortcut.

## 4. Install dependencies and verify on staging

Confirm the checkout, `.env` target, isolated staging schema, storage copy, and PHP runtime before running commands. Install the approved lockfiles:

```bash
composer install --no-interaction --prefer-dist
npm ci
php artisan cms:core:verify
php artisan migrate:status
```

If the release has pending migrations, review them and their rollback behavior, take/verify the staging backup, then apply them to the confirmed staging database using the deployment's approved command (for unattended production the normal command is `php artisan migrate --force`). Never run migrations against an unverified target. Build frontend assets and run the release checks:

```bash
npm run build
php artisan cms:core:verify
php artisan cms:hybrid:audit
php artisan cms:security:check
php artisan test
```

The hybrid audit checks membership integrity, not full data equivalence. The security command checks configuration and explicitly does not verify Apache, cloud policy, CSP compatibility, malware protection, or penetration testing. Add the project's regression suite, reviewed browser/admin flows, queue and scheduler checks, and required environment-specific acceptance checks. Record exact commands, environment, and outcomes; do not label skipped or unavailable checks as passed.

Do **not** run `php artisan cms:install` during an upgrade. It is only for a fresh empty install and refuses when users exist. Do not run `migrate:fresh`, `db:wipe`, or any reset/seed command against project data.

## 5. Validate the approved manifest and deploy

The approved release manifest must arrive with the approved upstream tag/commit. Verify protected files with `php artisan cms:core:verify`; do not run `php artisan cms:core:manifest` to regenerate a local baseline. A modified, missing, unexpected, or invalid protected file blocks the gate until corrected from the approved source or explicitly resolved by the release owner.

Promote the same reviewed source commit, lockfiles, and built artifact that passed staging. Before production deployment, require all of the following:

- Staging migration, project tests, core verification, required integration/browser checks, and operational checks pass.
- Database and media backups are current, accessible, and have a rehearsed restore path.
- The production `.env`, `APP_KEY`, DB connection, storage target, queue, and scheduler configuration are preserved and verified for the target site.
- The deployment owner has approved the maintenance window, monitoring, and rollback decision points.
- Production security and infrastructure gates in [DEPLOYMENT.md](DEPLOYMENT.md) are satisfied.

After deployment, run `php artisan cms:core:verify`, `php artisan cms:hybrid:audit`, the project's health/smoke checks, and observe logs, queue, scheduler, database, and media behavior. Keep the previous code artifact available until acceptance is complete.

## Rollback

If acceptance fails, stop writes and workers using the normal operational process, preserve logs and the failed artifact for diagnosis, and follow the rehearsed rollback plan. Restoring prior code alone may not reverse database migrations or preserve writes made after the upgrade. Decide explicitly whether the migration is backward-compatible; otherwise restore the matching pre-upgrade database and media backup only under the site's approved recovery procedure, with a plan for any post-backup writes. Restore the previous code and environment configuration together, preserving the site's `APP_KEY` and credentials. Verify core checks and smoke behavior before reopening traffic.

Never use `migrate:fresh`, rerun `cms:install`, overwrite `.env` / `APP_KEY`, or replace project database/media with another environment's data as a rollback shortcut. If restoration could discard post-upgrade writes, stop and obtain the data-recovery decision from the site owner before proceeding.
