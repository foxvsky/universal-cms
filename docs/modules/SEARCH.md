# SEARCH — Search, Filters, Localization
Phase V0.7 · P1 · NOT_STARTED
Dependencies: QUERY,ROUTE,SEO

## Scope
- Site search product/blog/page/custom, SKU/fields, Vietnamese accent insensitive, autocomplete, facets, analytics, DB default/Scout external adapter optional
- translation admin/public content/categories/SEO/menus/widgets/sliders/email/settings, locale paths, hreflang/fallback

## Workflow / implementation
- Index only published projections per locale
- rebuild/idempotent incremental events
- validate query and rate limit
- normalize accents consistently
- locale routing explicit
- missing translated content fallback by policy not misleading hreflang
- track no-result aggregate

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] SEARCH-AC01: Search excludes drafts even stale index
- [ ] SEARCH-AC02: Vietnamese fixture có dấu/không dấu
- [ ] SEARCH-AC03: filter facets correct
- [ ] SEARCH-AC04: language canonical/hreflang reciprocal
- [ ] SEARCH-AC05: normalized localized route collision caught
- [ ] SEARCH-AC06: reindex resumable

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
