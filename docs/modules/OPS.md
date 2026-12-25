# OPS — Backup, Health, Performance and Update
Phase V0.9 · P0 · NOT_STARTED
Dependencies: CORE,SET,STORAGE,CONTENT,ROUTE

## Scope
- Backup DB/media/config encrypted, schedules/retention/restore, health PHP/DB/cache/storage/queue/scheduler/SMTP/TLS/disk, failed jobs retry, full-page/fragment cache, invalidation/warmup, query monitoring, asset optimization, CI/deploy/update and rollback

## Workflow / implementation
- Schedule protected backup with checksum manifest
- actual staging restore and compare
- expose redacted health
- queue/scheduler heartbeat
- versioned cache keys and dependency invalidation
- Composer release backup/preflight/migrate/smoke/rollback

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] OPS-AC01: Restore staging proof
- [ ] OPS-AC02: cache invalidates after publish and media replace
- [ ] OPS-AC03: private content not cached
- [ ] OPS-AC04: queue retry idempotent
- [ ] OPS-AC05: health detects dead worker
- [ ] OPS-AC06: benchmark recorded
- [ ] OPS-AC07: rollback rehearsed
- [ ] OPS-AC08: no writable PHP update via admin

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
