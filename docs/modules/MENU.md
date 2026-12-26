# MENU — Menu, Mega Menu, Navigation
Phase V0.5 · P0 · NOT_STARTED
Dependencies: THEME,ROUTE,WIDGET

## Scope
- Multiple menus/locations, hierarchy/reorder, product/blog/page/term/custom URL, icons/media/badge/target/nofollow, mobile menu, locale, schedule/conditions, mega menu with banner/widget
- breadcrumbs/TOC/previous-next/back-to-top/sticky/mobile bottom nav

## Workflow / implementation
- Menu item links stable content ref or validated URL
- prevent tree cycles, depth cap
- assign primary/footer/mobile
- group menu entries with named, sortable groups; allow an optional icon per group and per item using a trusted icon registry (stable icon key, no user supplied SVG/HTML/JS)
- resolve canonical on render, omit hidden targets
- mega menu registered components
- keyboard controls

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] MENU-AC01: Changing slug updates menu automatically
- [ ] MENU-AC02: cycle rejected
- [ ] MENU-AC03: external tab rel noopener
- [ ] MENU-AC04: mobile keyboard navigation
- [ ] MENU-AC05: unpublished link hidden
- [ ] MENU-AC06: duplicate location validation
- [ ] MENU-AC07: Admin can create, rename, reorder, and remove menu groups; group ordering and item ordering persist and render consistently
- [ ] MENU-AC08: Admin can select an icon for a group; only registered icon keys render safely and missing/disabled icons fall back without breaking navigation
- [ ] MENU-AC09: Groups and their icons render accessibly with labels, keyboard navigation, responsive behavior, and locale-aware menu output

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
