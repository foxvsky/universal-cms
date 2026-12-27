# ROUTE — URL Registry, Redirects, 404
Phase V0.4 · P0 · PARTIAL
Dependencies: CONTENT,TAX

## Scope
- Config patterns per type/term/locale with slug/category/id/year/month/locale, root/no prefix, nested paths, custom override, reserved routes, aliases/history, automatic 301/302, wildcard redirect, canonical host, trailing slash/query policy, 404 stats

## Workflow / implementation
- Normalize once
- validate pattern tokens and reserved paths
- compute dry-run of bulk change and require explicit atomic apply
- lock/collision check with global unique path
- update canonical and flatten aliases to one-hop 301 in publish/route migration transaction
- resolve exact before bounded wildcard
- no redirects to private target

V0.4 implementation slice (2026-12-26): `url_registry` remains the only engine. Additive fields allow content, terms and archive target kinds; existing content IDs/path values remain backfilled and unchanged. Defaults include post/product archives and details, root pages, post/product categories and tags. Locale `en` keeps `/en`; nested page/taxonomy paths are opt-in. Typed placeholders currently support `{slug}` only; `{id}`, dates, wildcard redirects and per-locale term translations remain deferred. Bulk route-pattern migration is previewed and explicitly applied from Admin → Cài đặt website; collisions abort without writing settings/routes. No live dev bulk apply was run.

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] ROUTE-AC01: Concurrent paths one winner — PARTIAL; unique-path conflicts pass in isolated SQLite, true concurrent MySQL 8 test remains required
- [x] ROUTE-AC02: admin/API routes reserved
- [x] ROUTE-AC03: encoded traversal rejected
- [x] ROUTE-AC04: old slug 301 to current canonical after multiple renames
- [x] ROUTE-AC05: loop/chain audited
- [x] ROUTE-AC06: 404 aggregate safe
- [x] ROUTE-AC07: bulk route-pattern collision aborts without partial URL/settings writes (SQLite isolated feature test)
- [x] ROUTE-AC08: archive and taxonomy destinations share the same global registry; `/catalog/post` and `/catalog/product` resolve as single-hop 301 compatibility aliases

## Test / evidence
Automated evidence (2026-12-26): `tests/Feature/UrlTaxonomyRoutingTest.php` covers defaults/placeholders/reserved locale paths, dry-run/apply, cross-type collision no-write, taxonomy landing/published-only content/tag noindex, legacy archive redirects, locale archives, alias flattening, page parent moves, term slug changes and collision abort. The final full Docker suite passed 218 tests / 1,032 assertions in 92.01s on `lamp-php83` with SQLite `:memory:`. MySQL concurrent races/upgrade rollback and migrated shared dev DB are not verified. See PROGRESS. SQLite does not prove MySQL concurrency.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
