# STORAGE — Storage & CDN Profiles
Phase V0.2 · P0 · PARTIAL (profiles/CDN/resolver/migration/signed/invalidation verified locally 2026-12-26; cloud staging evidence open; see ../PROGRESS.md)
Dependencies: MEDIA,SET

## Scope
- Local, AWS S3, CloudFront, R2, DigitalOcean Spaces, MinIO/S3 compatible, Bunny storage/CDN optional, custom CDN
- multiple profiles, module assignment, connection test, migration, signed URLs, presigned upload, invalidation, cache busting

## Workflow / implementation
- Local default
- storage/config independently from CDN
- protect credentials
- test bounded random object put/read/delete
- resolver uses profile and versioned key
- copy checksum then atomic pointer switch
- private uses separate authorized signed path
- failed migration retains source

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [x] STORAGE-AC01: Local end-to-end
- [ ] STORAGE-AC02: S3 contract test plus opt-in staging integration
- [ ] STORAGE-AC03: CloudFront URL mapping test and actual staging evidence distinct
- [x] STORAGE-AC04: changed CDN base reflects existing media
- [x] STORAGE-AC05: no secret leak
- [x] STORAGE-AC06: interrupted migration resumes
- [x] STORAGE-AC07: no public fallback for private

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
