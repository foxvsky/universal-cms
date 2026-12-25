# CUSTOM — Custom Content Types and Plugin SDK
Phase V0.8 · P1 · NOT_STARTED
Dependencies: CONTENT,FIELDS,TAX,QUERY,RENDER

## Scope
- Custom types project/service/portfolio/team/testimonial/partner/FAQ/event/property/job/document/store, custom schema/URL/SEO/layout/taxonomy/permissions, trusted plugin providers, theme SDK examples, template builder advanced

## Workflow / implementation
- Create stable content type key via metadata
- attach field groups and capabilities
- generated admin schema not executable
- register type projector/query/SEO/template
- prevent deletion with published records
- plugin via reviewed Composer release

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] CUSTOM-AC01: Create Service type without PHP migration per field
- [ ] CUSTOM-AC02: publish URL and SEO
- [ ] CUSTOM-AC03: list/shortcode/widget
- [ ] CUSTOM-AC04: policy scoped
- [ ] CUSTOM-AC05: incompatible plugin blocked
- [ ] CUSTOM-AC06: uninstall requires export/dependency check

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
