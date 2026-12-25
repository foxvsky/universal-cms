# PRIV — Privacy and Security hardening
Phase V0.9 · P0 · NOT_STARTED
Dependencies: ADMIN,FORMS,MEDIA,RENDER

## Scope
- Consent categories/version/logs, policy page, retention, export/delete, script gating, CSP, rate limits, audit, dependency/secret scan, SSRF/upload hardening, session/2FA, security review

## Workflow / implementation
- Define deployment retention and consent
- gate third-party scripts
- data request authorized
- anonymize/delete through jobs with audit
- review sensitive actions, endpoints and dependencies

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] PRIV-AC01: No analytics before consent
- [ ] PRIV-AC02: revocation applied
- [ ] PRIV-AC03: export/delete authorized
- [ ] PRIV-AC04: PII removed per configured scope
- [ ] PRIV-AC05: security regression suite and audit findings resolved or accepted

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
