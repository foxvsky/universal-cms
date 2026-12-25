# Universal CMS Framework — Master Specification V1.0

Ngày chốt bản đặc tả: 23/12/2026. Ngôn ngữ tài liệu: tiếng Việt, tên kỹ thuật tiếng Anh.

**Trạng thái: SPEC / NOT IMPLEMENTED.** Đây là bộ tài liệu thiết kế và kế hoạch thực thi, không phải mã nguồn Laravel đã cài đặt. V1.0 là phiên bản đặc tả, không phải bản phát hành phần mềm.

## Định hướng
Một nền tảng Laravel single-site sử dụng lại cho HadiGarden, HadiBridal, Bigman, Solar Sales và website khác; mỗi deployment sở hữu database, storage, domain, cấu hình độc lập. Không hardcode thương hiệu. Product là catalog; checkout/payment/booking/CRM thuộc plugin sau V1.

## Stack mục tiêu
PHP 8.3+, Laravel 12, Filament 4, MySQL 8, Blade, Tailwind, Alpine, Vite; Composer; Laravel Queue/Cache (database mặc định, Redis tùy môi trường). Pest, Pint, PHPStan/Larastan; Docker tùy môi trường. TipTap/Filament editor, Swiper, Intervention Image, Flysystem, Spatie Permission/Activitylog, Scout, Sanctum là ứng viên tích hợp, phải xác minh phiên bản và extension thực tế trước khi khóa lockfile. Không giả định chúng đã được cài đặt.

## Bắt đầu với Codex / OpenCode
1. Giải nén thư mục này vào root project mới (hoặc sao chép tài liệu vào Laravel hiện tại sau khi kiểm tra xung đột). Không ghi đè AGENTS.md/README/docs có sẵn nếu chưa hợp nhất.
2. Mở đúng root project; yêu cầu agent đọc AGENTS.md, docs/MASTER_SPEC.md, docs/DECISIONS.md, docs/PROGRESS.md, docs/ROADMAP.md.
3. Chạy prompt trong prompts/00-START.md. Agent phải khảo sát repository trước khi cài đặt hay sửa file.
4. Thực hiện từng prompt V0.1 → V1.0, mỗi giai đoạn chia task nhỏ, chỉ chuyển sau khi gate được xác minh hoặc blocker được ghi nhận và chấp thuận.
5. Sau mỗi task, cập nhật PROGRESS, DECISIONS, checklist, test evidence, commit riêng khi người dùng yêu cầu; không tự đánh dấu hoàn thành.

## Bản đồ tài liệu
- docs/MASTER_SPEC.md: phạm vi và các quy tắc chuẩn.
- docs/ARCHITECTURE.md, docs/DATABASE.md, docs/CONTRACTS.md: mô hình triển khai.
- docs/MANIFEST.md, docs/MASTER_CHECKLIST.md, docs/docs-index.md: tra cứu ID chức năng / module / prompt.
- docs/SECURITY.md, docs/CODING_STANDARDS.md, docs/TEST_PLAN.md, docs/ACCEPTANCE_CRITERIA.md: chất lượng.
- docs/ROADMAP.md, docs/PROGRESS.md, docs/DECISIONS.md: quản lý dự án.
- docs/modules/: đặc tả nghiệp vụ và shared engines.
- docs/diagrams/: dependency và sơ đồ hệ thống Mermaid.
- prompts/: prompt theo thứ tự thực thi.

Không có mật khẩu, token, credentials hay dữ liệu khách hàng thật trong ZIP.
