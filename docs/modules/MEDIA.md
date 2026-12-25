# MEDIA — Media Library, Upload, Picker
Phase V0.2 · P0 · NOT_STARTED
Dependencies: CORE,ADMIN,SET

## Scope
- Folders, multi upload, search/filter, media picker single/multiple, clipboard/drop, metadata alt/caption/title, checksum duplicate detection, crop/rotate/flip/focal point, replace, trash/restore, usage, private download, quota, video poster/PDF preview optional

## Workflow / implementation
- Authorize upload
- quarantine and MIME/decode checks
- immutable object key
- metadata
- link media usages to owner/revision/role
- pick existing or upload in modal
- replace keeps ID, advances version
- prohibit deletion referenced
- trash then purge after grace

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] MEDIA-AC01: Product, Blog, Page reuse same media ID
- [ ] MEDIA-AC02: picker works for hero desktop/mobile/gallery/OG
- [ ] MEDIA-AC03: replace updates consumers without URL rewrite
- [ ] MEDIA-AC04: upload invalid file denied
- [ ] MEDIA-AC05: private access 403
- [ ] MEDIA-AC06: usage prevents purge
- [ ] MEDIA-AC07: optional video/PDF reports missing capability

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
