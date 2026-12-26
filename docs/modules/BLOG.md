# BLOG — Blog and Posts
Phase V0.3 · P0 · NOT_STARTED
Dependencies: CONTENT,MEDIA,TAX

## Scope
- CRUD/duplicate, author, excerpt/body, featured image, tags/categories, TOC, related posts/products, schedule/revision, RSS later

## Workflow / implementation
- Create post draft with editor profile
- choose author and categories
- preview/publish
- TOC from safe headings, stable anchors
- previous/next context via public query

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [x] BLOG-AC01: Published article includes canonical/meta/Article schema at phase 0.4
- [x] BLOG-AC02: draft not indexed
- [x] BLOG-AC03: TOC IDs unique
- [x] BLOG-AC04: related items exclude hidden content
- [x] BLOG-AC05: restore old revision

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
