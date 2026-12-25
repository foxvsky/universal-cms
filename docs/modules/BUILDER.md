# BUILDER — Page Builder, Template Builder and Dynamic Binding
Phase V0.6 · P0 · NOT_STARTED
Dependencies: RENDER,LAYOUT,QUERY

## Scope
- Block editor reorder, reusable blocks/templates, hero/grid/gallery/FAQ/CTA/contact/text, responsive style tokens, dynamic binding to public content/site fields, advanced reusable single/archive/error/header/footer templates phase 0.8

## Workflow / implementation
- Select component and schema props
- choose explicit binding path allowlist (product.title, fields.power, site.hotline etc)
- validate types/context
- order blocks and slots
- preview desktop/mobile
- publish revision
- template assignment deterministic

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] BUILDER-AC01: Block reorder saves
- [ ] BUILDER-AC02: unknown binding/property/method rejected
- [ ] BUILDER-AC03: same template displays two products correctly
- [ ] BUILDER-AC04: no secret site setting binding
- [ ] BUILDER-AC05: preview and public agree for published revision
- [ ] BUILDER-AC06: no arbitrary PHP/Blade

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
