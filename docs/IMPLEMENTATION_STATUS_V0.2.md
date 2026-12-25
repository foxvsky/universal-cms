# V0.2-dev status (23/12/2026)
This extends the V0.1 source without claiming stable V1.0. No PHP, Composer or Docker installed in executor. No PHP lint, Laravel boot, migration, PHPUnit, npm build, browser/AWS or backup restore test run. Static source header/bracket checks, JSON parsing, shell/JS syntax and ZIP integrity only. Exact package compatibility still needs local integration verification. Reviewed version-specific Filament 4 builder/select docs and Laravel 12 scheduler docs.

| Module | Implemented as initial code | Outstanding |
|---|---|---|
| Content | revision restore, review marker, scheduled publication, published snapshot; type registry | mandatory multi-step approval, edit locks across sessions, preview grants, rich revision diff, outbox |
| Fields/Taxonomy | typed fields, validation, public projection, multi terms, parent cycle validation, exact filter | groups, conditional fields, repeater, complex faceting, taxonomy SEO/archive/translation |
| Localization | vi/en independent linked content + hreflang | localized menus/widgets/settings, fallback, locale-specific home, translated admin |
| Appearance | block builder/template snapshot, bindings, design tokens, nested menu, widget conditions, responsive dynamic slider | arbitrary theme installer/child SDK, reusable block dependencies, full mega menu, designer layers, template assignment inheritance/drag canvas |
| Media | searchable picker/upload modal, preview, new immutable local private images, authenticated owner access | full visual modal browser, private signed URLs, remote upload, migration/replacement/usage tracking, AVIF/focal point/provider management |
| Admin | custom role permission list, health statistics, read-only audit | 2FA, session revoke, fine-grained scoped permission, full audit trail |
| Marketing | form builder basic, lead encrypted payload, consent, throttle, expiration/erase | advanced form conditions/steps/files, UTM, notifications, API/webhooks, popup/A-B, product feed |
| Operations | scheduler, 404 logging, SEO audit, dry-run portable JSON drafts, MySQL/object backups & checksum, staging restore helper | encrypted backup, retention/automated full restore, real migration adapters, monitoring, update pipeline and benchmark |
| Security/privacy | checks on public/private, allowlisted bindings, consent and lead purge | comprehensive security review, malware scan, tracking consent script gating, privacy export, credential rotation, production compliance |
| Extension | trusted code registry via config | version/dependency management, module toggle, theme/plugin SDK packaging; no executable ZIP |
| Tests | added five planned feature tests | all execution pending |

Keep all 320 original feature checkboxes and phase gates unchecked until tests pass. Starter schema uses single-locale rows linked by UUID rather than separate content_locales aggregate, public snapshots + typed projection; this is an explicitly provisional design. Role implementation is custom enum + permission config, not Spatie; settings retain allowlisted string schema; no real outbox. S3/CloudFront remain optional and unverified. No secrets or production customer records included. See UPGRADE_V0.2.md for operator cautions.
