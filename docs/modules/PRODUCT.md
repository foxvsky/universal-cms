# PRODUCT — Product Catalog
Phase V0.3 · P0 · NOT_STARTED
Dependencies: CONTENT,MEDIA,FIELDS,TAX

## Scope
- CRUD/duplicate product, categories/brand/tags, SKU, decimal prices/promo/currency, variants/attributes/stock display, gallery/video/specs, featured flag, publish schedule, related, import/export phase 0.8, CTA quote

## Workflow / implementation
- Create product identity, validated unique SKU/options/price
- draft fields/media roles
- publish projection
- template renders media and SEO
- CTA leads to form/contact
- no checkout/order/payment

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [x] PRODUCT-AC01: SKU collision race rejected
- [x] PRODUCT-AC02: price decimal and sale validation
- [x] PRODUCT-AC03: draft not listed
- [x] PRODUCT-AC04: gallery order maintained
- [x] PRODUCT-AC05: product/related post links follow canonical
- [x] PRODUCT-AC06: categories/tags indexable as configured

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
