# THEME — Theme Manager, SDK and Design Tokens
Phase V0.5 · P0 · NOT_STARTED
Dependencies: CORE,SET,MEDIA

## Scope
- Manifest, active theme, theme preview, child theme/override resolution, demo import/export, ZIP data-only installation, theme SDK, global colors/fonts/spacing/breakpoints/container/border/shadow/button/forms/cards/dark mode

## Workflow / implementation
- Register trusted theme and declared templates/areas/menu locations/components
- validate compatibility
- preview isolated
- activate transaction
- tokens whitelist converted CSS vars
- data-only ZIP path validation
- executable code via deployment only

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] THEME-AC01: Switch theme preserves content/URLs/media IDs
- [ ] THEME-AC02: incompatible rejected
- [ ] THEME-AC03: missing template safe fallback
- [ ] THEME-AC04: tokens update components
- [ ] THEME-AC05: malicious ZIP rejected
- [ ] THEME-AC06: preview not cached publicly

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
