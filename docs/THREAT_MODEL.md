# Threat model
Assets: admin identity/session, drafts/revisions, published content, media, credentials/APP_KEY, leads, backups, DB integrity, CPU/queue/storage. Trust boundaries: client→Apache→Laravel/Livewire→auth and policies→domain engines→DB/storage→CDN. Trusted deployer controls code and env; admin is not code-trusted. Shared LAMP projects are a filesystem/network isolation risk; dedicate service accounts and credentials; shared container is local only.
| Threat | Control | Residual / evidence required |
|---|---|---|
| Malicious upload or polyglot | byte caps, MIME/extension/decoder, rewrite, private root | decoder CVEs, legacy originals, scanning, rate/load tests |
| ID guessing/private media leakage | object policy, private storage/cache control | S3 OAC and CDN tests |
| XSS/template injection | sanitizer, escaping, allowlisted registry, CSP report-only | browser CSP/DOM/Filament audit |
| SQLi/property tampering | bound values, allowlisted sort/filter, model validation | MySQL query tests and full resource review |
| CSRF/session theft | framework middleware, HttpOnly/SameSite, session encryption, MFA | HTTPS, real session/recovery tests |
| SSRF | no arbitrary fetch surface | future secure client with egress policy |
| Host poisoning/open redirect | exact host allowlist and local paths | reverse proxy/SSL test |
| privilege escalation | policy per action, role validation | Livewire direct calls, concurrent identity changes |
| supply chain / plugin RCE | trusted deployment only, no executable installer | lockfiles/audit/SBOM, package review |
| resource exhaustion | caps/rate limits, bounded shortcode and query | quotas, concurrency, queue and host benchmarking |
| data loss / PII exposure | encrypted leads, restricted backups, retention | restore rehearsal and retention evidence |
