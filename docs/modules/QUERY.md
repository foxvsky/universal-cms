# QUERY — Content Listing and Query Engine
Phase V0.6 · P0 · NOT_STARTED
Dependencies: CONTENT,FIELDS,TAX,ROUTE

## Scope
- Registered sources, grid/list/carousel/masonry/table, selected IDs, filters taxonomy/custom fields/price, order latest/featured/name/price/manual, pagination/facets, bounded random optional

## Workflow / implementation
- Validate QuerySpec, compile via provider against published projections
- eager load media/terms
- stable tie sort
- query result DTO
- use in shortcode/widget/slider/page/archive/search/relations
- no arbitrary SQL

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] QUERY-AC01: Identical spec returns same eligible content across render surfaces
- [ ] QUERY-AC02: no draft/private
- [ ] QUERY-AC03: invalid filters/order fail
- [ ] QUERY-AC04: cap limit/complexity
- [ ] QUERY-AC05: stable pagination, no N+1
- [ ] QUERY-AC06: numeric sort correct

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
