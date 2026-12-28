# Project setup

This guide creates **Solar Website**, a project built from Universal CMS `v0.5-RC1`. Solar Website is an example project name; it is separate from the optional Solar Sales demo fixture. The CMS does not require that fixture for a project site.

## 1. Start from the approved upstream tag

Use the approved upstream URL supplied by your release owner. Keep the upstream remote so future approved releases can be fetched, and make project changes on a separate branch.

```bash
git clone --branch v0.5-RC1 --single-branch <approved-upstream-url> solar-website
cd solar-website
git remote rename origin upstream
git switch -c project/solar-website
```

If the project has its own repository, add it as another remote after the project repository is created, then push the project branch using your normal credentials. Do not place credentials in a remote URL or documentation.

## 2. Configure the existing Docker LAMP

Use the existing shared Docker LAMP. Inspect its running container, project bind mount, Apache vhost convention, MySQL hostname/network, and published HTTP port before changing anything. The verified development setup used container `lamp-php83` and mounted the PHP projects directory at `/var/www/html1`; confirm those values on the target machine. Do not replace the shared compose file or stop other sites.

Place the project in a directory already mounted into that container. Copy [`docker/lamp/universal-cms.local.conf.example`](../docker/lamp/universal-cms.local.conf.example) into the existing vhost convention, change `ServerName` to `solar-website.local`, and replace both `PROJECT_PATH_IN_CONTAINER` placeholders with the project's verified absolute container path. Its `DocumentRoot` must end in `/public`. Validate with `apachectl -t` and inspect `apachectl -S` before enabling/reloading the vhost through the LAMP owner's procedure. If Apache publishes local port 80, map `solar-website.local` to `127.0.0.1` in the local hosts file; otherwise use the configured port. These are examples, not commands that alter a shared host automatically.

Create an independent MySQL 8 schema and least-privilege application account for Solar Website. Do not reuse Solar Sales, Universal CMS development, or QA schemas. Set `.env` from `.env.example` if `.env` does not exist, then fill in the verified values locally:

```dotenv
APP_NAME="Solar Website"
APP_ENV=local
APP_DEBUG=false
APP_URL=http://solar-website.local
DB_CONNECTION=mysql
DB_HOST=<verified-mysql-service-name>
DB_PORT=3306
DB_DATABASE=solar_website_dev
DB_USERNAME=<project-database-user>
DB_PASSWORD=<set-locally>
```

Do not commit `.env`. On a fresh install only, after checking `APP_KEY` is empty, generate it once with `php artisan key:generate`. Keep the generated key private and preserve it on every later deployment. Set only `storage` and `bootstrap/cache` writable by the runtime user; resolve bind-mount ownership with the LAMP operator. Do not use `chmod 777` or expose private storage with a public symlink.

## 3. Install, migrate, and start runtime processes

From the project root, install exactly the locked PHP and Node dependencies:

```bash
composer install --no-interaction --prefer-dist
npm ci
php artisan cms:core:verify
php artisan migrate:status
php artisan migrate
php artisan cms:install
npm run build
```

Run these migration commands only after independently checking that the configured database is the intended new Solar Website schema. `cms:install` prompts for the initial administrator name, email, and password; it refuses to initialize if a user already exists. There is no default administrator credential. Do not rerun it to repair an existing site.

Run the queue worker and scheduler as separate supervised long-lived processes in the verified application container:

```bash
php artisan queue:work --tries=3 --timeout=60
```

```bash
php artisan schedule:work
```

For a production-like deployment, use the process manager and deployment procedure owned by that environment. `schedule:work` is a foreground process, not a substitute for process supervision.

## 4. Add project-owned extensions

The registered `ProjectExtensionServiceProvider` supports four project roots: it merges `config/project.php` under the `project` config key, loads `routes/project.php`, registers `database/project-migrations`, and exposes `resources/themes/<theme>` as the Blade namespace `theme::`. It defaults `project.theme` to `default`; names must match `[A-Za-z0-9_-]+` and contain no path or namespace syntax. A missing theme directory or invalid name is skipped during bootstrap, and the resolver falls back to the matching core `cms.*` view. These files are trusted deployed project code. A theme may provide only `home.blade.php`, `detail.blade.php`, `catalog.blade.php`, `term.blade.php`, and `search.blade.php`; each missing view independently uses its matching core template. The theme receives the same prepared data and response headers as the core template. A published page assigned as homepage owns the single locale canonical in UrlRegistry: `/` for `vi` and `/en` for `en`. Its slug paths and prior aliases redirect directly to that root while retaining query parameters. Replacing a homepage restores the prior page's published detail path as canonical and assigns the root to the replacement. Breadcrumbs, canonical metadata, hreflang, and sitemap entries read those same registry paths. Use CMS block data for reusable homepage sections; do not add ordinary-content routes or repeat content queries in project routes.

Create `config/project.php`:

```php
<?php

return [
    'theme' => 'solar-website',
    'site_name' => 'Solar Website',
];
```

Create `routes/project.php`:

```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/api/solar-website/demo', function () {
    return view('theme::home', [
        'siteName' => config('project.site_name'),
    ]);
})->name('project.solar-website.demo');
```

Create `resources/themes/solar-website/home.blade.php`:

```blade
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $siteName }}</title>
</head>
<body>
    <main><h1>{{ $siteName }}</h1></main>
</body>
</html>
```

After deployment, `GET /api/solar-website/demo` renders this view through the existing provider. This sample route is public. Add the application's supported authentication and authorization middleware when a project route needs access control; do not treat a route prefix as authorization.

Create `database/project-migrations/2026_12_28_000001_create_solar_website_project_flags_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solar_website_project_flags', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solar_website_project_flags');
    }
};
```

The provider loads the migration directory; the normal Laravel `migrate` command runs its migrations. Review both forward and rollback behavior before applying a project migration to an existing database. `database/project-seeders` is an editable convention but is not auto-loaded by this provider. Project service providers are not auto-discovered from `app/Project`; do not assume additional extension hooks exist.

## 5. Use the CMS admin

Sign in at `/admin` with the administrator created by `cms:install`. Use the existing Filament resources and permissions to manage users, system settings, content, taxonomy, media, menus, widgets, sliders, and forms as available in this release. In **Cài đặt website → Thương hiệu**, select public site logo, optional dark-mode logo, and favicon images from Media Library; replace or clear a selection there. The storefront header/footer and Filament admin use the settings immediately, project theme views receive a `$siteBranding` array, and missing logo/favicon values fall back to the site name and bundled favicon. Create and publish content through the CMS workflows so draft/published state and URL/SEO behavior use the existing engines.

The homepage is rendered by the core storefront and its existing settings/content/menu/widget/slider configuration; adding a project route or a theme directory does not replace the homepage renderer. Manage page/post/product content in the relevant admin resources and use each record's publication and SEO controls. Upload and select media through the media workflow, using the supported image formats and media IDs; keep files in the configured private storage. Configure canonical metadata in the existing SEO fields/settings rather than hand-building competing canonical routes.

Create forms and configure fields, consent, and retention in the existing form admin workflow. Test a form with non-sensitive sample data in an isolated project environment. Project routes, theme Blade, and migration files are source code reviewed and deployed by maintainers; the admin is not a code editor and must not execute user-authored PHP, Blade, JavaScript, or SQL.

## References

- [Core ownership and protected paths](CORE_OWNERSHIP.md)
- [Core upgrade](CORE_UPGRADE.md)
- [Deployment](DEPLOYMENT.md)
