# Universal CMS 0.5-RC1

Universal CMS is a single-site CMS built on Laravel 12, Filament 4, PHP 8.3+, and MySQL 8. The source tag `v0.5-RC1` is a **release candidate**. The RC has passed the recorded install and acceptance checks, but those checks do not establish production readiness. Production deployment remains gated on the host, security, backup/restore, monitoring, and operational reviews in [Deployment](docs/DEPLOYMENT.md).

## Verified RC environment

The exact release ZIP was installed in an isolated PHP 8.3.37 container with MySQL 8 and private temporary storage. Dependencies installed from `composer.lock`; migrations, interactive `cms:install`, `cms:core:verify`, and the Vite production build passed. The release suite passed 240 tests / 1,310 assertions on a clean pre-migrated MySQL schema. A separate isolated-MySQL URL release test passed 1 test / 40 assertions. Total: 241 tests / 1,350 assertions. Optional PHP startup warnings for missing `trader` and `mcrypt` extensions were present. A host PHP 8.4 SQLite full-suite run had 23 image-validation failures and is not counted as a pass. See the dated evidence and limits in [docs/PROGRESS.md](docs/PROGRESS.md).

## Fresh installation

For a project site, use the complete [Project setup guide](docs/PROJECT_SETUP.md). In brief, clone an approved tag, configure an isolated database and `.env`, then from the project root:

```bash
composer install --no-interaction --prefer-dist
npm ci
php artisan key:generate # only for a fresh install with an empty APP_KEY
php artisan migrate
php artisan cms:install
npm run build
php artisan queue:work --tries=3 --timeout=60
# In a separate process:
php artisan schedule:work
```

Before running migrations, verify that `.env` targets the intended empty project database. `cms:install` is an interactive, one-time initial administrator setup and refuses to run when a user already exists. Configure Apache to serve the project's `public/` directory. Set `APP_KEY` once for a new install and preserve it for the life of the site. These commands do not create or configure the Apache vhost, MySQL account, scheduler service, or production infrastructure.

## Project and core guides

- [Project setup](docs/PROJECT_SETUP.md) — Solar Website example and supported project extension paths.
- [Core ownership](docs/CORE_OWNERSHIP.md) — exact protected manifest paths and customization boundaries.
- [Core upgrade](docs/CORE_UPGRADE.md) — staging-first upstream upgrades, verification, and rollback.
- [Deployment](docs/DEPLOYMENT.md) — environment and deployment gates.

Solar Website in the setup guide is a project example. It is separate from the Solar Sales demo fixture and does not require installing that fixture.

## RC status

`v0.5-RC1` is verified against the evidence above for its isolated release acceptance profile. It is not a stable production-readiness declaration. Review the unresolved items and environment-specific gates before deployment; do not infer browser, cloud, production security, backup restoration, or operational acceptance from the test totals.
