# ADMIN — Administration, RBAC, audit
Phase V0.1 · P0 · PARTIAL (ADMIN-AC01..AC06 verified 2026-12-26; password reset, login history and notification center not implemented; see ../PROGRESS.md)
Dependencies: CORE

## Scope
- Users, roles, permissions, dashboard/admin widgets, email reset, 2FA, sessions, lock/unlock, login history, activity logs, notification center, approval permissions

## Workflow / implementation
- Create roles Super Admin, Admin, Editor, SEO Manager
- create/update users with explicit allowed grants
- enforce policy for each resource/bulk/API action
- reauth for sensitive tasks
- log redacted audit
- show system widgets by permission

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [x] ADMIN-AC01: Editor cannot publish without permission or change settings
- [x] ADMIN-AC02: SEO cannot mutate unrelated content
- [x] ADMIN-AC03: disabled user loses access
- [x] ADMIN-AC04: cannot delete last superadmin
- [x] ADMIN-AC05: denial via crafted API/Livewire tested
- [x] ADMIN-AC06: audit contains no secrets

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
