# Universal CMS V0.2-dev upgrade
New standalone ZIP includes V0.1 source + additive migrations; extraction does not modify the user's installed database. Copy/merge code changes into a **separate branch**, preserve .env, APP_KEY, storage, existing migrations and lockfiles if present. Do not replace a live installation or run migrate:fresh. Backup and rehearse upgrade on a clone first. Both new migrations require the V0.1 schema as shipped; installations with manually edited schema require inspection.

## Local installation / upgrade
PHP 8.3+, Composer, Node/npm and MySQL 8 required. On fresh install follow README. Existing installation:
```bash
git status
composer install
npm install
npm run build
php artisan migrate:status
# only against confirmed dev/staging database after backup
php artisan migrate
php artisan test
php artisan optimize:clear
```
Run separately: `php artisan queue:work --tries=3 --timeout=60`, `php artisan schedule:work`, `./scripts/start.sh`. Do not rerun cms:install if users exist. APP_KEY must remain unchanged, especially for encrypted leads. No runtime or dependency install was possible in source generation environment.

## New UI
- Content Types: superadmin creates key e.g. service and path /dich-vu/{slug}; Custom Content resource creates entries of that type. Key immutable and built-ins reserved.
- Custom Fields: choose type, field key, label, text/textarea/number/boolean/select/date/media, required, public flag. Changing required rules may require resaving older drafts. Fields that were public cannot be simply marked private; old public copies require explicit removal/republish. Private field values are excluded from published snapshot, not encrypted in draft; don't store secrets there.
- Page Builder: reorder blocks, heading/text/image/listing/menu/slider/form/button/binding. Template Builder enables reusable block set copied into snapshot at publish; template edits require republish to affect existing pages. Binding allows content.title/excerpt/price, fields.public_key, site.name/hotline/description only.
- Media: searchable picker with upload modal, preview column; public images use stable media reference, new private images stored only on local private disk; owner or superadmin can stream while authenticated; no public/CDN URL. Visibility immutable. Existing V0.1 images remain PUBLIC. Private signed sharing, replace/migrate, focal point and advanced image processing are not implemented. Use private ACL/malware checks in production.
- Locale: independent vi/en content records with shared translation_group UUID. English auto routes /en/...; custom paths must follow policy. Hreflang for published peers. UI labels and site settings still mostly Vietnamese, no full translation workflow.
- Workflow: save draft, send review, publish, schedule, restore revision into new draft; scheduler checks current permission. Scheduled edits cancel schedule; review is a label, not mandatory approval state machine.
- Widget conditions: exact path, content type, locale; area after-header/before-content/after-content + existing sidebar/footer. Nested menu one level, not a full arbitrary-depth Mega Menu. Dynamic slider source Product/Post, manual slides, breakpoint counts.
- Roles: superadmin manages assignable limited permissions, optional custom role overrides base role; cannot use custom role to grant superadmin. No user-driven arbitrary PHP.
- Forms: configure required fields and consent text, enable explicitly; [form name="contact"] or form block. POST /forms/contact is throttled, honeypot, opt-in, encrypted lead payload, admin view/status and superadmin erase. Scheduler purges expired records. No universal legal-compliance guarantee, no email/webhook/attachment support yet.
- Audit/404 views, health dashboard. 404 paths truncated/filter long tokens, no query; set retention before production. Audit currently content/media actions, not full admin audit.
- Theme token settings theme.primary, theme.secondary, theme.radius. Developer extension registry trusted classes in config/cms.php, TrustedExtension contract. Only registered deployment code, no web executable ZIP installation or marketplace.

## Commands
```bash
php artisan cms:health
php artisan cms:seo:audit
php artisan cms:publish-due
php artisan cms:privacy:purge          # dry-run count
php artisan cms:privacy:purge --apply
php artisan cms:content:export /tmp/public-content.json
php artisan cms:content:import /tmp/public-content.json --actor=1
php artisan cms:content:import /tmp/public-content.json --actor=1 --apply
php artisan cms:backup --confirm
php artisan cms:backup:verify 20261223-120000-0123456789ab
```
Actor ID must refer to authorized active account. Import creates drafts only, dry-run rolls back; portable format is limited to text/content metadata. No taxonomy/media ID remapping, custom fields/templates or WordPress adapters, repeat import can create duplicate drafts. Never export sensitive material entered in public rich text. 
Backup command calls installed mysqldump, reads storage configured on authorized host, writes SQL and media objects in private storage with chmod and SHA256 manifest. It is **not encrypted-at-rest by itself**; protect storage, use external encryption and retention, keep APP_KEY separately in secure secret store. Quiesce writes/worker before backup for consistency. Incomplete backup has no completed manifest. Test restore manually only in empty isolated staging DB. scripts/restore-rehearsal.sh requires restricted login-path and staging name; never use untrusted SQL. Rehydrate objects from manifest to corresponding staging disk, preserve APP_KEY for encrypted data. Do not automate live restore until a rehearsal proves DB/media integrity. Backup not run here.
