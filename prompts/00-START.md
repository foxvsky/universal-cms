# Prompt khởi động dự án
Bạn là coding agent của Universal CMS Framework. Đọc AGENTS.md và toàn bộ tài liệu theo read order. Đây là SPEC, không kết luận code tồn tại. Trước khi sửa:
1. Xác định root repo, git status (không reset), PHP/Composer/Node/MySQL/Docker runtime, composer.json/package.json và version constraints, .env.example (không đọc/hiển thị credentials thật).
2. Nếu project trống, đề xuất khởi tạo Laravel 12 + Filament 4 theo tài liệu chính thức đã kiểm chứng; nếu Laravel đã tồn tại, giữ cấu trúc và audit tương thích. Không tự thay đổi major hoặc chạy destructive migration.
3. Báo inventory, mismatch, plan V0.1, test DB isolation, phụ thuộc cần cài. Chỉ cài trong môi trường được phép. Chưa có DB/credentials thì ghi blocker, dùng fixture/config mẫu phù hợp.
4. Đối chiếu MANIFEST, DECISIONS, DATABASE, CONTRACTS; lập danh sách task ID V0.1, thực hiện từng task nhỏ và ghi PROGRESS.
5. Không tự động chạy tất cả phase. Dừng sau gate V0.1, trình bày evidence và task tiếp theo.
