# Environment V0.4-dev — Docker LAMP
Primary: existing Docker LAMP PHP 8.3+ container (expected name lamp-php83, confirm actual name). Apache 2.4, Laravel 12, Filament 4, MySQL 8, Blade/Tailwind/Alpine. Single site. Host http://universal-cms.local, admin /admin. No new shared DB/container is created automatically.

## Existing LAMP (preferred)
1. Inspect existing Docker services, networks, mount paths, Apache vhosts and database service name. No secrets in output. Do not replace the shared compose or stop other sites. Identify PHP extensions pdo_mysql, pdo_sqlite (tests), gd JPEG/PNG/WebP, exif, intl, mbstring, dom, fileinfo, openssl, zip. Apache rewrite and headers modules required.
2. Put this project in the existing mounted projects directory. Determine its exact path **inside container**. Copy docker/lamp/universal-cms.local.conf.example into the existing Apache vhost convention, substitute PROJECT_PATH_IN_CONTAINER with that path. No path assumed. Never point DocumentRoot at project root. Enable only this new vhost; inspect apachectl -t and apachectl -S, then reload through the owner's normal LAMP procedure. Avoid duplicate ServerName and default-vhost conflicts. No automatic edits to host config.
3. On Mac, add `127.0.0.1 universal-cms.local` to /etc/hosts if Apache publishes 80 locally; test name lookup. If another port is mapped, use it in URL and APP_URL, or adjust existing stack deliberately. .local may interact with mDNS; verify hosts resolution. No real DNS changes.
4. Copy .env.example only if .env is absent. Set APP_URL=http://universal-cms.local, APP_DEBUG=false, DB_HOST to the actual MySQL service hostname on the LAMP network, DB_DATABASE=universal_cms (separate dev schema), DB_USERNAME/DB_PASSWORD from operator. Do not use root; grant only project schema. Keep existing APP_KEY if upgrading. Local SESSION_SECURE_COOKIE=false only for HTTP; set true with HTTPS. No DB port exposed by CMS. Keep SESSION_DRIVER=database, CACHE_STORE=database, QUEUE_CONNECTION=database.
5. PHP limits: docker/lamp/php-security.ini is a reference for the CMS. Shared php.ini changes affect other projects; review before applying, prefer per-vhost PHP settings if supported. Limit request body 23 MiB, app upload 20 MiB, 16 MP, side max 8192; app checks independent of Apache. Do not enable public/storage link, no public symlinks, no writable executable directories, no permission 777. Ensure only storage and bootstrap/cache writable by runtime user; coordinate bind mount UID/GID with operator.
6. Verify:
   ```bash
   LAMP_CONTAINER=lamp-php83 LAMP_PROJECT_PATH=/verified/container/path ./scripts/lamp-doctor.sh
   # In the verified container project directory:
   composer install
   # only if new project, APP_KEY empty: php artisan key:generate
   # On host project directory (Node installed):
   npm install
   npm run build
   ```
   Migration after DB backup, isolated staging and explicit target confirmation. Read UPGRADE_V0.3.md for V0.2 -> V0.3 hybrid migration. V0.4 adds nullable encrypted MFA columns; no destructive removal. Fresh install only: php artisan cms:install (interactive).
   ```bash
   php artisan migrate:status
   php artisan migrate
   php artisan cms:hybrid:audit
   php artisan cms:security:check
   php artisan test
   php artisan queue:work --tries=3 --timeout=60
   # separately:
   php artisan schedule:work
   ```
   Existing users may need to sign in after new session encryption/cookie configuration. Test admin MFA enrollment and recovery before requiring it.

## Optional isolated fallback
Bundled Dockerfile and compose.yaml use php:8.3-apache + dedicated MySQL. Not the shared LAMP stack. Local port 8080, DB not exposed. Set APP_URL=http://universal-cms.local:8080, DB_HOST=db and credentials in local .env. Map hosts as above. Run docker compose build, docker compose up -d db, docker compose run --rm app composer install, npm install/build on host, confirm new dev DB, migrate and install inside app container. Start app via docker compose up -d app; run queue and scheduler separately via docker compose exec. Resolve ownership of runtime writable paths without 777. Stop only this isolated compose project. Never docker compose down -v on a DB with data. This fallback is untested.

## Production gate
No HTTP production. TLS, correct trusted host and proxy boundaries, private origin/storage/IAM, separate runtime DB grants, read-only code, locked dependencies, isolated workers, backups and monitoring required. CMS_REQUIRE_MFA=true only after enrollment/recovery rehearsal; production check fails if false. CMS_CSP_MODE=report-only until browser compatibility verified, then public enforce; admin CSP remains report-only pending tested policy. No login or storage credentials committed.
