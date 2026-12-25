# IMPORT — Import, Export, Migration
Phase V0.8 · P1 · NOT_STARTED
Dependencies: CONTENT,MEDIA,ROUTE,SET

## Scope
- CSV/Excel/JSON product/blog/content, media ZIP/allowed URL, WordPress/Woo/Laravel mapping adapters optional, URL/SEO preservation, configuration export, dry-run, checkpoint, idempotent rollback

## Workflow / implementation
- Upload staged source
- validate schema/mapping, report conflicts
- batch apply through domain actions, map source IDs, preserve original URL or explicit redirect, track changes
- rollback only own untouched changes else conflict report

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] IMPORT-AC01: Dry-run no writes
- [ ] IMPORT-AC02: repeat same source deterministic
- [ ] IMPORT-AC03: partial failure resume
- [ ] IMPORT-AC04: collisions reported
- [ ] IMPORT-AC05: rollback avoids later edits
- [ ] IMPORT-AC06: secrets excluded export
- [ ] IMPORT-AC07: optional adapters fixture-verified only

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
