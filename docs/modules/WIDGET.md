# WIDGET — Widgets, Sidebar, Display Conditions
Phase V0.5 · P0 · NOT_STARTED
Dependencies: LAYOUT,THEME,CORE

## Scope
- Reusable widget instances, areas top/header/after-header/left/right/before/after-content/footer1-4/bottom, unlimited sidebars, reorder, scheduling, include/exclude type/category/page/path/device/role/locale/time, nav/search/products/posts/tags/contact/social/form/map/video/CTA/FAQ/testimonial/newsletter/embed

## Workflow / implementation
- Register typed widget renderer (component registry contract)
- save config/schema
- place in area/sidebar order
- evaluate safe rules (exclude precedence)
- CSS responsive for device
- role-specific fragments bypass shared cache
- reuse grid/query/media in phase 0.6

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] WIDGET-AC01: Reorder persists
- [ ] WIDGET-AC02: missing widget safe fallback
- [ ] WIDGET-AC03: rule truth table and date boundary
- [ ] WIDGET-AC04: private/role widget never publicly cached
- [ ] WIDGET-AC05: same instance reusable
- [ ] WIDGET-AC06: disabled module widget hidden safely

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
