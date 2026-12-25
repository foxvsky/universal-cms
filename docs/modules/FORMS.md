# FORMS — Forms, Leads, Notification, Webhooks/API
Phase V0.7 · P1 · NOT_STARTED
Dependencies: CORE,ADMIN,CONTENT,RENDER

## Scope
- Form builder field types, conditional logic, multiple steps, upload private, validation/CAPTCHA adapter, consent/UTM, lead states, export permissions, email templates/queue/retry, notification channels incl Zalo optional, webhook signed delivery, REST API/Sanctum scoped

## Workflow / implementation
- Publish immutable form version
- validate conditional DAG and server-side steps
- rate limit/idempotency
- persist lead+consent
- async notification outbox
- webhook HMAC/retry
- private upload authorization
- lead state audit

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] FORMS-AC01: Duplicate submission no duplicate lead
- [ ] FORMS-AC02: hidden field rules cannot bypass validation
- [ ] FORMS-AC03: spam throttle
- [ ] FORMS-AC04: private file permission
- [ ] FORMS-AC05: notification failure retry without duplicating record
- [ ] FORMS-AC06: API pagination/scope/revoke tested

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
