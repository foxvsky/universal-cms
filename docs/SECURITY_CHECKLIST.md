# Security release checklist
Legend PARTIAL = source/control present but unverified or residual work; NOT_STARTED = absent; BLOCKED = requires runtime/infra. No VERIFIED status for unexecuted tests. P0 all mandatory before production; conditional features gate activation.
| ID | Area | Status / remaining |
|---|---|---|
| SEC-01 | Upload | PARTIAL — normalization, limits, staging, audit; verify live uploads, old objects, malformed fixtures |
| SEC-02 | XSS | PARTIAL — sanitizer and bounded render; DOM/browser test |
| SEC-03 | SQLi | PARTIAL — binding/allowlists; MySQL integration |
| SEC-04 | CSRF | PARTIAL — existing middleware; actual browser tests |
| SEC-05 | Auth | PARTIAL — MFA + built-in rate limiting; challenge/recovery and reauth tests |
| SEC-06 | Authorization / IDOR | PARTIAL — policies and private media; full matrix |
| SEC-07 | Mass assignment | PARTIAL — user guards, prior draft/service validation; all resources |
| SEC-08 | RCE | PARTIAL — trusted code only; dependency/call-site review |
| SEC-09 | Traversal | PARTIAL — paths/realpath/vhost; symlink, static route tests |
| SEC-10 | SSRF | PARTIAL — arbitrary remote import disabled; secure HTTP adapter NOT_STARTED |
| SEC-11 | Secrets | PARTIAL — env/encrypted MFA; rotate, scan, secret store |
| SEC-12 | Private media | PARTIAL — local authorization; cloud private signing NOT_STARTED |
| SEC-13 | Docker/Apache | PARTIAL — templates; existing LAMP actual configuration BLOCKED |
| SEC-14 | Plugin/theme | PARTIAL — code-only trusted registry; no runtime installer, signature/SBOM pending |
| SEC-15 | Headers | PARTIAL — CSP report-only/admin; test/enforce |
| SEC-16 | Backup/disaster recovery | PARTIAL — prior backup commands; actual restore BLOCKED |
| SEC-17 | Rate/DoS | PARTIAL — limits; hard concurrent quotas and worker limits pending |
| SEC-18 | Session | PARTIAL — encrypted/host-only/revocation; test multi-session and role changes |
| SEC-19 | Host/redirect | PARTIAL — exact hosts/local path; proxy and production TLS |
| SEC-20 | Dependency | BLOCKED — install/lock/audit with runtime |
| SEC-21 | Privacy | PARTIAL — existing lead retention; end-to-end governance |
| SEC-22 | Audit | PARTIAL — redacted event types, existing logs; retention/tamper-resistance |
| SEC-23 | API/webhooks | NOT_STARTED — disabled, verify signing/scopes before activation |
| SEC-24 | Monitoring | PARTIAL — dashboard counters only; external alerting NOT_STARTED |
| SEC-25 | WAF | NOT_STARTED |
| SEC-26 | Malware scanning | NOT_STARTED — no file claimed scanned |
| SEC-27 | Security dashboard advanced | PARTIAL — basic widget, no fake data |
