# MKT — Marketing, Conversion and Navigation extras
Phase V0.8 · P1 · NOT_STARTED
Dependencies: FORMS,RENDER,SEO,SET

## Scope
- Floating Zalo/hotline/Messenger, popup, announcement bar, UTM attribution, QR, social sharing, product feed, conversion tracking, recently viewed, RSS/print, A/B advanced P2

## Workflow / implementation
- Register components with conditions/schedule, accessible dismiss
- UTM allowlist
- event consent
- public product feed accurate fields/canonical
- QR only validated URL
- analytics opt-in

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] MKT-AC01: Popup dismiss and keyboard focus
- [ ] MKT-AC02: no pixel before consent
- [ ] MKT-AC03: lead UTM saved
- [ ] MKT-AC04: feed excludes drafts and inaccurate offers
- [ ] MKT-AC05: QR canonical
- [ ] MKT-AC06: optional A/B no shared cache leakage

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
