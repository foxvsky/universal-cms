# CORE — CMS Kernel, Registry, Hooks, Installer, SDK
Phase V0.1 · P0 · PARTIAL (CORE-AC01..AC06 and CORE-F01/F02/F03/F04/F05/F07/F08 verified 2026-12-26; CORE-AC04/F09 partial evidence 2026-12-26; see ../PROGRESS.md)
Dependencies: -

## Scope
- Module manifest, version/dependency, feature flags, registry, events/outbox, install wizard CLI-first, developer CLI, plugin SDK contracts, release compatibility

## Workflow / implementation
- Inspect environment
- validate dependency DAG
- register modules deterministically
- block disabling dependencies
- bootstrap super admin interactively
- lock install
- provide cms:doctor/status/make-module/make-theme/make-widget/make-shortcode/make-field scaffolding
- plugin SDK full examples phase 0.8

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [x] CORE-AC01: Fresh install works using local services
- [x] CORE-AC02: repeated install cannot take over
- [x] CORE-AC03: cycle/missing dependency refused
- [x] CORE-AC04: adapter mock and real wiring distinguishable (2026-12-26: StorageProfileResolver config/wiring + StorageConnectionTester fake-disk test; see PROGRESS)
- [x] CORE-AC05: disabled module unavailable via UI and API
- [x] CORE-AC06: no credential default

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
