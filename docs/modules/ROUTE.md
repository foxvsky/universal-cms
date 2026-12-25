# ROUTE — URL Registry, Redirects, 404
Phase V0.4 · P0 · NOT_STARTED
Dependencies: CONTENT,TAX

## Scope
- Config patterns per type/term/locale with slug/category/id/year/month/locale, root/no prefix, nested paths, custom override, reserved routes, aliases/history, automatic 301/302, wildcard redirect, canonical host, trailing slash/query policy, 404 stats

## Workflow / implementation
- Normalize once
- validate pattern tokens and reserved paths
- compute dry-run of bulk change
- lock/collision check with global unique path
- update canonical+history+redirect in publish transaction
- resolve exact before bounded wildcard
- no redirects to private target

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] ROUTE-AC01: Concurrent paths one winner
- [ ] ROUTE-AC02: admin/API routes reserved
- [ ] ROUTE-AC03: encoded traversal rejected
- [ ] ROUTE-AC04: old slug 301 to current canonical after multiple renames
- [ ] ROUTE-AC05: loop/chain audited
- [ ] ROUTE-AC06: 404 aggregate safe
- [ ] ROUTE-AC07: bulk collision aborts without partial publish

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
