# LAYOUT — Layout and Template Assignment
Phase V0.5 · P0 · NOT_STARTED
Dependencies: THEME,CONTENT,ROUTE

## Scope
- Full Width, boxed, left/right/both sidebar, blank landing, inheritance, header/footer, title/breadcrumb, container width, responsive sidebar, templates single/archive/category/search/error/maintenance
- template builder advanced 0.8

## Workflow / implementation
- Resolve property-specific theme < site < type < primary category < content
- localized override wins within specificity
- explicit none distinct from inherit
- templates from trusted registry
- render main/aside/header/footer widget areas
- mobile responsive

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] LAYOUT-AC01: Each layout desktop/mobile tested
- [ ] LAYOUT-AC02: blank disables default header/footer
- [ ] LAYOUT-AC03: explicit sidebar overrides only selected property
- [ ] LAYOUT-AC04: multi-category tie deterministic
- [ ] LAYOUT-AC05: 404 theme doesn't execute arbitrary code
- [ ] LAYOUT-AC06: nonexistent template fallback

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
