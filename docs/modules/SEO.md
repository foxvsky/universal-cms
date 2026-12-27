# SEO — SEO Engine and Discovery
Phase V0.4 · P0 · PARTIAL
Dependencies: ROUTE,CONTENT,MEDIA

## Scope
- Meta title/description/template/default, canonical, robots index/noindex, OG/Twitter, JSON-LD, hreflang, sitemap XML/HTML/image/video, robots.txt, breadcrumb, internal links, SEO score/audit, orphan/duplicate/broken link, Search Console/analytics config, IndexNow optional, landing pages

## Workflow / implementation
- Resolve explicit content > module template > generated > site default
- sanitize variables
- sitemap only canonical public indexable records split chunks
- schema type from context, actual data only
- audit async bounded
- landing pages unique helpful copy

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [x] SEO-AC01: Meta fallback correct
- [x] SEO-AC02: no draft/private/noindex URL in sitemap
- [x] SEO-AC03: canonical host safe
- [x] SEO-AC04: JSON-LD escaped and truthful
- [x] SEO-AC05: changed slug updates menu/breadcrumb/sitemap
- [x] SEO-AC06: repeated metadata flags
- [x] SEO-AC08: taxonomy/archive canonicals and sitemap entries follow URL registry; filters/search are noindex and tags default noindex
- [ ] SEO-AC07: external scans SSRF restricted — BLOCKED (2026-12-26): no external scan feature exists; SSRF boundary not implemented

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
