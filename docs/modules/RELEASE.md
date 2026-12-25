# RELEASE — Stable V1 Release
Phase V1.0 · P0 · NOT_STARTED
Dependencies: OPS,PRIV,IMPORT,CUSTOM,SEARCH,MKT,SLIDER,BUILDER

## Scope
- Integration tests, docs, deployment, accessibility, upgrade tests, demo neutral theme, feature availability matrix, release notes

## Workflow / implementation
- Verify all P0 and committed P1 requirements with test evidence
- list P2 deferred
- install on clean environment and upgrade fixture
- run E2E vertical slice
- release tag only with approval

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] RELEASE-AC01: All release gates pass
- [ ] RELEASE-AC02: no unresolved critical defects
- [ ] RELEASE-AC03: actual provider evidence per capability
- [ ] RELEASE-AC04: documented setup/build/worker/scheduler
- [ ] RELEASE-AC05: rollback and known limitations recorded

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
