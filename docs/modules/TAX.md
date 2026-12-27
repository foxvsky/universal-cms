# TAX — Taxonomy and Relationships
Phase V0.3 · P0 · PARTIAL
Dependencies: CONTENT,FIELDS

## Scope
- Category, tags, brands, arbitrary taxonomy hierarchical/flat, term SEO/media/layout/slug, related products/posts/pages/docs/upsell, manual/auto, two-way, order

## Workflow / implementation
- Register taxonomy allowed types
- prevent cycles
- assign terms and primary term per revision
- publish term projection
- resolve relation manually first then related taxonomy via QueryEngine
- reciprocal relation has explicit semantics
- dedupe/exclude self
- create category landing routes through the shared URL registry; do not create a taxonomy-only router

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [x] TAX-AC01: Tree cycle rejected
- [x] TAX-AC02: primary term deterministic
- [x] TAX-AC03: only published targets shown
- [x] TAX-AC04: cross-type related content works
- [x] TAX-AC05: deleting term with uses safe
- [x] TAX-AC06: same taxonomy drives listing/filter/breadcrumb
- [x] TAX-AC07: category landing renders term metadata, canonical/robots, hierarchy links, pagination and published-only query; tags are noindex by default

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
