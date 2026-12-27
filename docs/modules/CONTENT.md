# CONTENT — Content Identity, Workflow and Revisions
Phase V0.3 · P0 · VERIFIED at feature-test level 2026-12-26 (autosave is service-level dedupe; no browser autosave timer - see ../PROGRESS.md)
Dependencies: CORE,ADMIN,MEDIA

## Scope
- Common content, draft/review/approved/scheduled/published/archived/private/trash, revision compare, autosave, optimistic lock, preview grants, scheduled unpublish, restore

## Workflow / implementation
- Create content identity + locale
- save immutable revision with all fields/terms/media/SEO
- editor submits review
- publisher validates and atomically updates published projection/URL
- keep published pointer while editing
- scheduled job idempotent
- restore creates draft
- shared body editor stores stable media IDs, keeps media usage per revision, and snapshots whether the generated H2/H3/H4 table of contents is enabled

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [x] CONTENT-AC01: Draft edit does not change frontend
- [x] CONTENT-AC02: preview access bound and expires
- [x] CONTENT-AC03: concurrent edits conflict
- [x] CONTENT-AC04: archive/trash disappears from public
- [x] CONTENT-AC05: scheduler retries safe
- [x] CONTENT-AC06: locale state independent
- [x] CONTENT-AC07: revision restore reproduces old content

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
