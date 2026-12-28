# Universal CMS 0.5-RC2

Universal CMS is a single-site CMS built on Laravel 12, Filament 4, PHP 8.3+, and MySQL 8. `0.5-RC2` is a **release candidate** prepared from source commit `d34176a9f54f17136631298e2a7468e22b49e857`; existing release tags remain unchanged. RC2 adds native trusted theme resolution, CMS-managed branding, and locale-root homepage canonical ownership. These acceptance checks do not establish production readiness. Production deployment remains gated on the host, security, backup/restore, monitoring, and operational reviews in [Deployment](docs/DEPLOYMENT.md).

## Verified RC environment

The RC2 full regression suite passed on PHP 8.3.37 with isolated MySQL 8.4.13: 250 passed, 2 skipped, 1,517 assertions. A clean install applied 28 migrations and initialized one administrator, 25 settings and one primary menu. An RC1-to-RC2 migration rehearsal retained both locale homepage assignments and verified `/` and `/en` as canonical roots, with old slugs redirected to those roots. Exact ZIP install and checksum evidence is recorded after package verification in [docs/PROGRESS.md](docs/PROGRESS.md).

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
