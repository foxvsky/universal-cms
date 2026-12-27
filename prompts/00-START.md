# Prompt khởi động dự án
> **Ưu tiên kế tiếp:** thực hiện một feature vertical slice duy nhất về dữ liệu kiểm thử Solar và frontend Solar theo `prompts/PRIORITY-SOLAR-SITE-TEST.md`. Đây là phạm vi ưu tiên trước các feature website mới; audit capability hiện có trước, không giả định module trong spec đã triển khai.

Bạn là coding agent của Universal CMS Framework. Đọc AGENTS.md và toàn bộ tài liệu theo read order. Đây là SPEC, không kết luận code tồn tại. Trước khi sửa:
1. Xác định root repo, git status (không reset), PHP/Composer/Node/MySQL/Docker runtime, composer.json/package.json và version constraints, .env.example (không đọc/hiển thị credentials thật).
2. Nếu project trống, đề xuất khởi tạo Laravel 12 + Filament 4 theo tài liệu chính thức đã kiểm chứng; nếu Laravel đã tồn tại, giữ cấu trúc và audit tương thích. Không tự thay đổi major hoặc chạy destructive migration.
3. Báo inventory, mismatch, plan V0.1, test DB isolation, phụ thuộc cần cài. Chỉ cài trong môi trường được phép. Chưa có DB/credentials thì ghi blocker, dùng fixture/config mẫu phù hợp.
4. Đối chiếu MANIFEST, DECISIONS, DATABASE, CONTRACTS; lập danh sách task ID V0.1, thực hiện từng task nhỏ và ghi PROGRESS.
5. Không tự động chạy tất cả phase. Dừng sau gate V0.1, trình bày evidence và task tiếp theo.

## Trạng thái hiện tại (2026-12-26)
Repo ĐÃ tồn tại và chạy được: container `lamp-php83`, path `/var/www/html1/laravels/universal-cms`, Laravel 12 + Filament 4. Đọc mục "Current status checkpoint (2026-12-26)" trong `docs/PROGRESS.md` trước khi làm — KHÔNG giả định project trống. Toàn suite hiện tại: 62 passed / 231 assertions. V0.1 chưa đạt gate (còn CORE-F09, phần lớn ADMIN-F*, SET-F*); không tự chuyển phase.
