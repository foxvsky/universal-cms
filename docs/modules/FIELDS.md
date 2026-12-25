# FIELDS — Custom Fields and Field Groups
Phase V0.3 · P0 · NOT_STARTED
Dependencies: CONTENT,MEDIA

## Scope
- Text, textarea, numeric, select, multiselect, checkbox, radio, date, color, image/gallery/file, richtext, relationship, repeater/group, location, URL/email
- validation, grouping, conditional visibility, defaults, locale, filter/search/display flags

## Workflow / implementation
- Define stable key/type and schema
- assign group by type/category predicates
- validate server side
- store revision value
- project typed searchable values
- changing field type requires migration/dry-run
- hidden rules explicit retention

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] FIELDS-AC01: Numeric ranges filter numerically
- [ ] FIELDS-AC02: required conditional validation tested
- [ ] FIELDS-AC03: media fields use ID
- [ ] FIELDS-AC04: arbitrary field keys/operators rejected
- [ ] FIELDS-AC05: revision and localization preserve values
- [ ] FIELDS-AC06: no private field binding

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
