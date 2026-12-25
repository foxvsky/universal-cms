# THUMB — Thumbnail and Image Processing
Phase V0.2 · P0 · NOT_STARTED
Dependencies: MEDIA,STORAGE

## Scope
- Preset CRUD and assignments, width/height, fit/contain/cover/stretch, no upscale default, focal point, WebP/AVIF/JPEG/PNG, quality, watermark, generation queue, on-demand allowed preset, bulk regeneration, srcset, lazy loading, video/PDF optional

## Workflow / implementation
- Select preset by module/theme/media role
- enqueue immutable (mediaVersion,presetVersion) job
- recheck version before publish
- write temp+checksum
- process image within pixel/memory bounds
- variant fallback if pending
- versioned variants
- purge old asynchronously

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] THUMB-AC01: Original bytes preserved
- [ ] THUMB-AC02: dimensions/modes tested with fixture
- [ ] THUMB-AC03: unsupported codec explicit
- [ ] THUMB-AC04: duplicate concurrent job yields one variant
- [ ] THUMB-AC05: preset changes generate new version
- [ ] THUMB-AC06: private thumbnail protected
- [ ] THUMB-AC07: no arbitrary dimension endpoint

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
