# MEDIA — Media Library, Upload, Picker
Phase V0.2 · P0 · VERIFIED (all MEDIA F01-F19 and AC01-AC19 ticked 2026-12-26; picker + library grid previews are thumbnail-only, originals never loaded in admin selection/library UI - see ../PROGRESS.md)
Dependencies: CORE,ADMIN,SET

## Scope
- Folders, multi upload, search/filter, media picker single/multiple, clipboard/drop, metadata alt/caption/title, checksum duplicate detection, crop/rotate/flip/focal point, replace, trash/restore, usage, private download, quota, video poster/PDF preview optional

## Workflow / implementation
- Authorize upload
- quarantine and MIME/decode checks
- immutable object key
- metadata
- link media usages to owner/revision/role
- pick existing or upload in modal
- replace keeps ID, advances version
- prohibit deletion referenced
- trash then purge after grace

## Admin / UI
Build a visual media library with thumbnail grid/list views, folder creation/navigation, search/filter, and clear empty/loading/error states. The editor media picker must open as a popup/modal, show a browsable grid of image thumbnails with useful metadata, support search and folder navigation, visibly mark selected items, and provide explicit confirm/cancel actions. Respect single versus multiple selection configured by the field and return stable media IDs to the editor. Support selecting existing items and uploading from within the popup where authorized. Upload one or many files without requiring a user-defined filename; generate safe storage keys and use the original filename only as editable metadata. Allow importing media from a URL only through an explicit authorized flow with SSRF protections, strict scheme/host/IP validation, redirect revalidation, timeouts, and byte limits; never fetch arbitrary URLs unchecked. Show per-file progress and errors for batch uploads/imports. Keep Vietnamese labels, audit sensitive actions, and hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [x] MEDIA-AC01: Product, Blog, Page reuse same media ID
- [x] MEDIA-AC02: picker works for hero desktop/mobile/gallery/OG
- [x] MEDIA-AC03: replace updates consumers without URL rewrite
- [x] MEDIA-AC04: upload invalid file denied
- [x] MEDIA-AC05: private access 403
- [x] MEDIA-AC06: usage prevents purge
- [x] MEDIA-AC07: optional video/PDF reports missing capability
- [x] MEDIA-AC08: visual library supports folder create/navigation and thumbnail browsing
- [x] MEDIA-AC09: batch upload accepts files without requiring a chosen storage name and reports each result
- [x] MEDIA-AC10: URL import validates destination and content, blocks SSRF, and enforces redirect, timeout, and size limits
- [x] MEDIA-AC11: editor media picker can browse folders, preview thumbnails, and select one or multiple media IDs
- [x] MEDIA-AC12: URL import tests cover redirects, DNS/IP changes, private/link-local/metadata targets, unsupported content, oversized/slow responses, and cleanup on failure
- [x] MEDIA-AC13: batch upload UI reports partial success accurately, removes failed staged files, and never returns an arbitrary first item as if the whole batch were one selection
- [x] MEDIA-AC14: thumbnail grid and picker authorize every item/variant, paginate results, and show a safe fallback when a thumbnail is pending or unavailable
- [x] MEDIA-AC15: editor picker integration is verified in the actual supported Filament editor flow, including single/multiple selection persistence and private-media authorization
- [x] MEDIA-AC16: folder operations enforce actor authorization, parent ownership/visibility, cycle/depth constraints, and safe behavior when moving or deleting non-empty folders
- [x] MEDIA-AC17: editor picker opens a popup/modal with a visual thumbnail grid, folder navigation, search, visible selection state, and explicit confirm/cancel
- [x] MEDIA-AC18: popup enforces single/multiple mode from the invoking field and returns only authorized stable media IDs to the editor
- [x] MEDIA-AC19: popup behavior is keyboard accessible, responsive, and preserves editor state when opened, cancelled, or confirmed

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
