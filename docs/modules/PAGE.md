# PAGE — Pages and Landing Pages
Phase V0.3 · P0 · PARTIAL
Dependencies: CONTENT,MEDIA,FIELDS

## Scope
- Page hierarchy, title/slug/description, content mode editor or builder, hero desktop/tablet/mobile, featured/background/gallery/OG image, homepage selection, layout/header/footer/sidebar, SEO/publishing/revisions

## Workflow / implementation
- Select parent without cycles
- choose image roles via picker
- save draft and layout settings
- assign published homepage explicitly as root
- choose blank/full/boxed/sidebar at phase 0.5
- landing uses listing/query/FAQ components

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [x] PAGE-AC01: Page media stored by ID
- [x] PAGE-AC02: parent cycle blocked
- [x] PAGE-AC03: one homepage per locale
- [x] PAGE-AC04: unpublishing home requires safe fallback or replacement
- [x] PAGE-AC05: root route unique
- [x] PAGE-AC06: full-width/sidebar verified when layout implemented
- [x] PAGE-AC07: opt-in nested canonical paths update on parent move and historical paths redirect directly to the current page

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
