# Universal CMS Framework — Security hardening V0.4-dev
Mã nguồn Laravel 12 / Filament 4 / PHP 8.3 / MySQL 8 theo Master Specification V1.0. Đây là **starter vertical slice chưa verify runtime**, không phải release V1.0 ổn định. Các tài liệu gốc nằm trong docs/ và prompts/.

## Nâng cấp từ V0.2

Đọc [UPGRADE_V0.3.md](docs/UPGRADE_V0.3.md) trước khi migrate. Product/Post/Page/Custom Entry có bảng detail riêng; contents giữ ID dùng chung. Legacy columns giữ nguyên nhưng không còn là dữ liệu draft chính. Không downgrade code đơn thuần; backup và staging bắt buộc. Xem [IMPLEMENTATION_STATUS_V0.3.md](docs/IMPLEMENTATION_STATUS_V0.3.md).

## Chạy local macOS (fresh install)
Yêu cầu PHP 8.3+, Composer 2, Node/npm, MySQL 8, extensions pdo_mysql, gd (JPEG/PNG/WebP), intl, mbstring, DOM, fileinfo, openssl, zip; SQLite extension cho test. Composer/npm cần mạng tải package. Không có vendor/node_modules/lockfile trong ZIP.
```bash
cd Universal-CMS-Secure
./scripts/install.sh   # lần đầu tạo .env.example -> .env rồi dừng
# sửa .env: DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_URL
./scripts/install.sh
# xác nhận database dev riêng biệt trước khi chạy
php artisan migrate
php artisan cms:install
./scripts/start.sh
```
Nếu chạy PHP built-in server, đặt APP_URL=http://127.0.0.1:8000 trước khi mở http://127.0.0.1:8000/admin với tài khoản vừa tạo qua CLI. Không có tài khoản mật khẩu mặc định. Terminal thứ hai: `php artisan queue:work --tries=3 --timeout=60`. `php artisan cms:media:regenerate --preset=product-card` để tạo lại. `npm run dev` optional, hoặc build đã có qua install.

### Docker LAMP (primary)

Use existing `lamp-php83` stack and `http://universal-cms.local/admin`. Read [ENVIRONMENT.md](docs/ENVIRONMENT.md) before modifying shared Apache / container config. The bundled standalone compose is an isolated fallback on port 8080, not a replacement for the shared stack.

## Original V0.1 vertical slice (historical baseline)
- Admin: roles cố định super_admin/admin/editor/seo; quản lý user (superadmin được bảo vệ), Settings, Product/Post/Page, Terms, Media & presets, Menu, Widget, Slider.
- Product/Post/Page có draft, revisions, publish/unpublish tách read projection; layout full/boxed/left/right/both/blank; feature image & gallery media ID; SEO title/description/OG, noindex, basic JSON-LD; hero desktop/mobile và nội dung liên quan thủ công.
- URL custom path, pattern {slug}, reserved route, canonical registry + alias redirect một bước. Thay pattern chỉ áp dụng khi publish lại từng nội dung; chưa hỗ trợ bulk dry-run.
- Local media lưu private filesystem, proxy public delivery; S3 optional via env and CloudFront base URL in Settings. **Mọi media trong starter là tài nguyên công khai**, không upload dữ liệu riêng tư. Local file path không được trực tiếp expose. Thumbnail JPEG/PNG/WebP input -> WebP (cover/contain) qua queue. Chưa hỗ trợ private media ACL, signed URLs, replace/migration, CDN invalidation.
- RichEditor basic HTML sanitized, shortcode dạng đoạn riêng: [products limit="8"], [latest_posts limit="4"], [image id="1" preset="product-card"], [slider name="homepage-slider"], [menu name="primary"], [site_setting key="site.hotline"]. Chưa có editor shortcode picker, inline media node hoặc drag-drop Page Builder.
- Menu flat, widget area left/right/footer, Slider manual desktop/mobile image, autoplay/delay/loop/navigation; Swiper + responsive theme; component/query shared. Search basic title, sitemap và robots.
- Thiết kế full spec bao gồm custom fields, custom content types, localization, advanced taxonomy, backup, privacy, integration, etc.; chưa triển khai các phần này trong starter.

## Cấu hình CDN AWS
1. Set CMS_MEDIA_DISK=s3, AWS_DEFAULT_REGION, AWS_BUCKET và IAM credentials via env/role. Không lưu credentials trong source.
2. Tạo bucket private và CloudFront OAC/distribution ngoài CMS, chỉ cấp quyền đọc prefix media cho distribution. CMS upload private; CloudFront là delivery công khai.
3. Trong Admin → Cấu hình hệ thống → CloudFront CDN URL, nhập https://cdn.example.com (không có trailing object prefix trùng). CDNs chỉ dùng cho record disk=s3; file local vẫn served via media route.
4. Kiểm tra upload, object permissions, variant and CDN response trên staging. Không tự giả định AWS access policy hoặc invalidation đã cấu hình.
5. Đổi disk không di chuyển ảnh cũ; media lưu disk cố định. CDN chỉ thay base URL. Tắt nếu staging chưa verify.

## Test
Test config SQLite in-memory cố định, cần pdo_sqlite; không dùng DB thật. `php artisan test`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse app --level=5`, `npm run build`. MySQL concurrency, Filament, cloud/browser, benchmark phải kiểm chứng riêng. Xem docs/IMPLEMENTATION_STATUS.md và docs/PROGRESS.md.

# V0.2-dev expansion
This archive supersedes the V0.1 starter for further local development. Additive migrations, no data wipe. Read docs/UPGRADE_V0.2.md (new features and CLI) and docs/IMPLEMENTATION_STATUS_V0.2.md (verified scope and residual backlog). No V1.0 release claim. Start the scheduler as well as queue worker.

## V0.4-dev security hardening
See docs/SECURITY_ARCHITECTURE.md, docs/SECURITY_CHECKLIST.md, docs/SECURITY_TEST_PLAN.md and docs/IMPLEMENTATION_STATUS_V0.4.md. Runtime and deployment gates are pending.
