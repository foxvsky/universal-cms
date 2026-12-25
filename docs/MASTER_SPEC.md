# Master Specification V1.0

## 1. Product goals
Universal CMS quản lý website doanh nghiệp, catalog, blog, landing page, portfolio và lead generation. Một bản cài đặt một website, có thể tái dùng core bằng Composer/release pipeline; theme và plugin độc lập. Người dùng: super admin, admin, editor, SEO manager, developer, khách truy cập. Admin tiếng Việt mặc định, nền tảng chuẩn bị i18n.

## 2. Phạm vi và mức ưu tiên
- P0: ổn định core, admin/settings, media+CDN+thumbnail, content/fields/taxonomy/relations, SEO+URL, theme/layout/widget/menu/editor/shortcode/slider, security, privacy tối thiểu, backup/restore và kiểm thử production.
- P1: search/filter, forms/leads, multilingual, template builder nâng cao, dynamic binding, custom types UI, SDK, import/export/migration, integrations, marketing.
- P2: adapter tùy chọn, A/B, advanced layer slider, advanced visual editor, external service integrations, analytics và marketplace. Chức năng P2 không là gate V1. Phải ghi rõ deferred nếu chưa triển khai.
- Plugin ngoài V1: checkout, orders, inventory commerce phức tạp, payment, Booking, CRM đầy đủ, AI Studio, memberships, loyalty, affiliate, live chat, ERP, multi-site, marketplace. Catalog có SKU, giá, kho hiển thị, variants và quote CTA nhưng không giao dịch.
- Không hứa hỗ trợ tất cả provider bằng cùng một API; chỉ adapter có capability và kiểm thử mới được bật.

## 3. Source of truth
DECISIONS là ADR chuẩn; DATABASE/CONTRACTS định nghĩa logical schema/API (chưa executable); MASTER_CHECKLIST định danh yêu cầu; module specs ghi flows/acceptance; ROADMAP phân phase. Khi mâu thuẫn, dừng và lập ADR có phê duyệt; không tự diễn giải như tính năng đã hoàn thành.

## 4. Critical invariants
- Single canonical content identity, stable internal reference. URL duy nhất global (bao gồm locale prefix); path cũ redirect trực tiếp canonical hiện tại; không redirect loop. Các URL hệ thống reserved.
- Public rendering chỉ đọc snapshot published của đúng locale; draft edit không ảnh hưởng frontend; private/archived/trash không xuất hiện trong menu, search, listing, sitemap, shortcode.
- Media gốc giữ nguyên; content tham chiếu ID hoặc node media, không hardcode CDN domain. Private media không public URL hoặc public variant. Tách storage origin và CDN; version key khi replace/preset đổi.
- Một registry component cho widget, shortcode, block, slider renderer; một query specification cho mọi listing. Binding chỉ allowlist public fields. Không tùy ý PHP/SQL/Blade từ DB.
- Settings typed, validated, encrypted secrets, cache revision; không chỉnh bootstrap APP_KEY/database qua admin. Permissions cho mọi endpoint và server-side action, audit redacted.
- Không cache preview/private hoặc cá nhân hóa vào shared cache; mọi dependency thay đổi invalidate after commit.
- Chức năng xuất hiện trên UI tương ứng capability thực tế. Missing module/widget/preset có fallback an toàn; never silently publish invalid changes.

## 5. End-to-end vertical slice
Install → create administrator → configure site/local media → create presets → upload featured image → create category, product, post and page → add shortcode products and image via editor → select layout with sidebar widgets and menu → assign homepage and slider → preview draft → publish → canonical URL + SEO + sitemap + responsive images → edit slug/replace media/test redirects → submit lead → audit → backup and restore staging.

## 6. Default behavior
Vietnamese, Asia/Ho_Chi_Minh, VND are starter defaults editable per install; single domain canonical HTTPS production. Default theme neutral, responsive, accessible. Storage Local initially, optional S3+CloudFront; no account required to develop. Database queue/cache local; actual queue worker/scheduler required for async features. Sidebar hidden or stacked after main content on narrow view, theme declares behavior. Full-width fills viewport content area; boxed max container. Blank layout suppresses header/footer by default.

## 7. Non-functional targets (proposed targets, not measured)
WCAG 2.2 AA target, keyboard mobile navigation and reduced-motion slider; baseline test fixture 10k products/10k posts/50k URLs; bounded queries & paginated results (default 24, max 100); no N+1 in standard card list. Record p50/p95, cache hit ratio and image payload on staging; initial target warm public HTML p95 <300 ms under 20 concurrent local-region requests (environment-dependent). Track errors and slow queries. Proposed RPO 24h/RTO 4h, adjust on deployment. No hardcoded performance guarantee.

## 8. Explicitly unresolved
Version constraints/package APIs, Docker topology, real AWS bucket/distribution/IAM, SMTP, search backend, legal retention/consent applicable to deployment, exact design/theme, production traffic and backup targets require real environment validation. Detailed acceptance and status recorded before release.
