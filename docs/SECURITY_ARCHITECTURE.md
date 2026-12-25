# Security Architecture V0.4-dev
Security is mandatory Core, not disableable plugin. Existing authorization/policies, sanitizer, routing, field and query engines reused; no redundant engines.

## Implemented boundaries (source, runtime pending)
- Apache vhost public/ only; private filesystem. PHP/exif/GD limits and optional isolated LAMP stack.
- Global exact trusted host check (APP_URL host plus explicit operator list); response headers, HSTS only secure production, no-store admin/livewire. CSP default report-only; optional public enforcement after browser rehearsal. No claim of CSP enforced admin.
- Livewire private temporary disk, media-specific auth/attempt limits, MIME limits; actor-scoped staged file path. Ingest allows only jpeg/png/webp, validates realpath, MIME/extension, dimensions, memory bound, decoder. Re-encode with GD, EXIF orientation for JPEG, strips metadata, canonical key, hash stored bytes, rejects unsafe input. Output is normalized, not original byte-for-byte; animated WebP may become static; no guarantee of color profile preservation. Legacy original objects untouched until explicit review. Potential race from other processes with filesystem write access; isolate project users/permissions.
- Private media owner/superadmin check, private local disk, type/key validation, no public cache; public URL prefix validation. S3 OAC/IAM policies remain operator setup; no presigned external upload or private cloud signing yet.
- Thumbnail bounded input and preset key. Public HTML sanitizer existing save/render, bounded shortcode grammar, escaped binding, safe URL helpers. Settings CDN restricted to HTTPS. QueryEngine binds values, rejects unsupported order/locale/filter/potentially private fields, search query bounded; request values never dynamic SQL identifiers. Native PDO prepares explicitly requested.
- Laravel/Filament CSRF and policies retained. Active session check incl persistent panel middleware; user editing restricted, role allowlist + validation, session DB deletion on credential/role change, remember token reset. Filament TOTP MFA with recovery, hidden encrypted fields, operator configuration to require. Profile/recovery flows and auth middleware must be tested with real package versions. Session store encryption and host-only cookie. Existing requests already in-flight may complete; no absolute immediate cancellation guarantee. Audit logs login/failed/user update/upload rejection without credentials. Login throttling uses Filament built-in behavior (verify).
- Trusted extensions code deployment only, not executable ZIP uploads; no generic user-configurable outbound fetch. No new remote fetch engine until a concrete approved integration; SSRF policy prohibits arbitrary URLs including DNS rebinding/redirect/private IP. AWS endpoint env trusted operator setting, least privilege required.
- Security widget reports limited counts/config, not security certification. Config checks and dry-run staging prune; no actual background malware scan, no alert service.

## Operator boundaries
Only code-config can change security limits/MFA/CSP/hosts. User-submitted templates are data only. No custom PHP/Blade/JS/SQL. Review every raw render sink and trusted extension. No general sandbox for PHP extensions. No runtime installer. Backups capture private data and require private storage/recovery.

## Reference documentation
- Laravel 12 deployment: https://laravel.com/docs/12.x/deployment
- Filament 4 MFA and shared cache: https://filamentphp.com/docs/4.x/users/multi-factor-authentication
- Livewire 3 upload configuration: https://livewire.laravel.com/docs/3.x/uploads
- OWASP file upload, XSS, SQL injection cheat sheets: https://cheatsheetseries.owasp.org/
- OWASP ASVS 5.0: https://asvs.owasp.org/
