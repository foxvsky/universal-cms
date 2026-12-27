# RENDER — Editor, Shortcode, Reusable Blocks, Rendering
Phase V0.6 · P0 · NOT_STARTED
Dependencies: MEDIA,QUERY,WIDGET,THEME

## Scope
- TipTap/Filament reusable rich editor, formatted text/table/link, source mode sanitized, upload/paste/drop/picker, video/gallery/file, shortcode builder and preview, nested bounded shortcode, autosave/fullscreen/TOC, reusable blocks, component registry, dependency tracking

## Workflow / implementation
- Store versioned document AST with typed media/shortcode nodes
- insert via schema form
- server sanitize, render registered renderer
- escape unknown token
- block recursion and limit nodes
- track dependencies
- preview isolated

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

Shared content body editors for posts, pages, products and custom types use the existing `MediaPickerField` in a Filament RichEditor action. Inserted image nodes retain a media ID; the server replaces client `src` values with `MediaUrl` output, rejects private/unknown media, records each saved revision's usage, and sanitizes markup. The editor provides multi-select, alt text from the media record (editable through Filament's image attachment action), caption, alignment and preset width, plus H2/H3/H4 controls. `TableOfContents` owns anchor generation and nested preview/public output; a content-level `toc_enabled` snapshot controls output. Manual authenticated browser acceptance is still pending.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] RENDER-AC01: Round-trip document and shortcode attributes
- [ ] RENDER-AC02: changing CDN updates media node
- [ ] RENDER-AC03: image picker uploads
- [ ] RENDER-AC04: same component renders consistent via editor/shortcode/widget
- [ ] RENDER-AC05: XSS/eval/cycle denied
- [ ] RENDER-AC06: block edit invalidates dependent public page

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
