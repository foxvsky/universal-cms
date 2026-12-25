# SLIDER — Slider and Banner Engine
Phase V0.6 · P0 · NOT_STARTED
Dependencies: RENDER,QUERY,MEDIA,THEME

## Scope
- Hero/carousel/product/blog/logo/gallery/testimonial/video, manual or dynamic providers
- separate desktop/tablet/mobile media
- title/subtitle/description, overlay, text position/colors, buttons/link, order/schedule
- Swiper effects, autoplay/delay/speed, loop/pause, arrows/dots/fraction/progress/thumb pagination, breakpoints, spacing, height/aspect/full/boxed, swipe/keyboard/RTL, lazy/preload
- layer builder/presets/revision/analytics advanced P2

## Workflow / implementation
- Create slider key+locale, choose source and validated options
- manage slides/media/CTA
- resolve via QueryEngine or manual sorted schedule
- register slider component, shortcode/widget/page/header
- initialize Swiper scoped per instance
- reduced motion and pause controls

## Admin / UI
Filament navigation group tương ứng: Core/System, Content, Appearance, Media, SEO, Marketing hoặc Operations. Resource CRUD khi phù hợp; form theo schema, searchable lists, pagination, bulk actions authorized, empty/loading/error state, Vietnamese labels. Audit sensitive changes. Render preview isolated; hide unavailable capabilities.

## Data / interfaces
Theo bảng logical schema trong ../DATABASE.md và interface trong ../CONTRACTS.md. Không thêm bảng hoặc contract trùng engine khác. Validate input + domain invariants; lưu media/content refs thay URL; public reads chỉ published projection. Nếu cần thay đổi schema, bổ sung ADR trước.

## Acceptance
- [ ] SLIDER-AC01: Manual and product dynamic slider work
- [ ] SLIDER-AC02: schedule excludes inactive
- [ ] SLIDER-AC03: mobile fallback media
- [ ] SLIDER-AC04: two instances independent
- [ ] SLIDER-AC05: config invalid combinations rejected (e.g. fade multi-card)
- [ ] SLIDER-AC06: keyboard/reduced motion tested
- [ ] SLIDER-AC07: first slide LCP not lazy
- [ ] SLIDER-AC08: no unsafe link

## Test / evidence
Unit tests cho validation/logic; feature tests qua HTTP/Filament policy và persistence; integration theo dependencies, failure/retry khi có I/O; browser smoke khi có UI. Record command, actual result, environment, date and artifact in PROGRESS. Fakes không chứng minh cloud production.

## Out of scope
Executable arbitrary PHP/SQL/Blade/JS từ DB, multi-site và commerce checkout. P2/optional provider chỉ bật nếu có capability + tests; không tự tuyên bố hoàn thành.
