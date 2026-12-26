# SET — Typed System Settings
Phase V0.1 · P0 · PARTIAL (SET-AC01/02/03/04/05/06 and SET-F10 safe export/import verified 2026-12-26; see ../PROGRESS.md)
Dependencies: CORE,ADMIN

## Scope
- General site name/logo/favicon/domain/timezone/currency/language/contact/social
- content/list defaults
- SEO
- media
- mail/notification
- security
- cache/queue
- integrations
- modules
- safe import/export
- revisions

## Workflow / implementation
- Register typed key with default, validation and permission
- group forms
- compare version
- encrypt secret separate
- on commit invalidate config cache
- export only nonsecret allowlist
- test SMTP with limited timeout
- env bootstrap locked

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [x] SET-AC01: Invalid type rejected
- [x] SET-AC02: reset uses default
- [x] SET-AC03: concurrent update 409
- [x] SET-AC04: sensitive value never in export/API/log
- [x] SET-AC05: cached setting updates
- [x] SET-AC06: DB/APP_KEY cannot edit from Admin

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
