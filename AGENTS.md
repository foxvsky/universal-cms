# AGENTS.md — Universal CMS Framework

## Core ownership (0.5-RC1)
- Before any source change, read `docs/CORE_OWNERSHIP.md` and `docs/CORE_UPGRADE.md`; before adding project behavior, also read `docs/PROJECT_SETUP.md`. Follow the source ownership and approved-manifest upgrade boundaries in those guides.
- Treat paths listed in `core-manifest.json` as protected CORE files in derived projects. Do not edit them locally; submit fixes to Universal CMS and consume an approved release.
- Industry-specific behavior belongs in the documented project extension directories in `docs/CORE_OWNERSHIP.md`.
- Before release packaging run `php artisan cms:core:verify`; a non-zero result blocks packaging. Never regenerate a derived project's manifest to bless local core edits.
- Universal CMS maintainers may regenerate the manifest only in local/testing or an approved clean release snapshot with `php artisan cms:core:manifest`.

## Mandate
Bạn đang triển khai Universal CMS theo Master Specification V1.0. Tài liệu chỉ là yêu cầu; không coi bất kỳ class, migration, config hoặc package nào là tồn tại trước khi kiểm tra repo. Trả lời tiếng Việt; code, identifiers và commit messages tiếng Anh.

## Read order
README → docs/MASTER_SPEC → docs/DECISIONS → docs/ARCHITECTURE → docs/DATABASE → docs/CONTRACTS → docs/SECURITY → docs/CODING_STANDARDS → docs/ROADMAP → docs/PROGRESS → module liên quan → prompt giai đoạn → docs/TEST_PLAN.

## Rules
- Preserve existing files and user changes; inspect git status, tree, composer.json/lock, PHP extensions and environment. Never reset/clean destructively or overwrite user data. Không chạy migrate:fresh, restore, reset, seed production, deploy hoặc cài plugin từ xa nếu chưa có phê duyệt phù hợp.
- Chúng ta dùng Laravel 12, PHP 8.3+, Filament 4, MySQL 8, Blade/Tailwind/Alpine; verify APIs và constraints bằng docs chính thức hoặc package source trước khi coding. Không tự đổi major version.
- Single-site modular monolith; không tạo multi-tenant layer. Core không phụ thuộc business module; module đăng ký provider/registry. Sử dụng interface, explicit DI, events after commit.
- Một engine cho SEO, URL, media, fields/taxonomy, query, rendering và RBAC; không viết lại từng resource. Dùng stable alias morph map, media ID, canonical URL service, published query scope.
- Không thực thi PHP/Blade/JS hoặc SQL do admin nhập. Không đưa secrets vào docs, output, logs, fixtures, exported config. Không tự ghi credentials hay thay đổi APP_KEY. Mọi action cần authorization server-side.
- Thiết kế theo phase hiện tại; tránh scaffold rỗng đánh lừa, mock thay tích hợp thật, tính năng nằm ngoài scope. Feature flag chỉ mở khi đủ dependency.
- Mọi thay đổi behavior có test; migration forward/backward và rollback strategy được xem xét. Ưu tiên integration MySQL thay vì chỉ SQLite. Cập nhật tài liệu khi contract/schema thay đổi.
- Không ghi DONE nếu test không chạy hoặc chỉ kiểm tra cú pháp. Phân biệt VERIFIED, PARTIAL, BLOCKED, NOT_STARTED; ghi lệnh, kết quả, môi trường, ngày, bằng chứng. Không nói đã test S3/CloudFront production nếu chỉ test Fake.
- Dừng hỏi nếu cần quyết định phá vỡ compatibility, credentials thực, quyền truy cập production, dữ liệu cá nhân, thao tác irreversible.

## Execution loop
1. Audit repo và phase, xác định mismatch.
2. Chọn một task có ID, mô tả acceptance và files dự kiến.
3. Viết test/implementation nhỏ, migration và authorization.
4. Chạy formatter, static analysis, unit/feature/integration liên quan; ghi lỗi thật.
5. Review security, query count, concurrency, cache invalidation và docs.
6. Cập nhật docs/PROGRESS.md, docs/MASTER_CHECKLIST.md và ADR nếu có quyết định mới.
7. Báo cáo thay đổi, test commands/results, hạn chế, task tiếp theo. Không tự chuyển phase nếu gate chưa đạt.

## Security workstream and environment
Primary local Docker LAMP lamp-php83 (confirm container and path); virtual host universal-cms.local. Read docs/ENVIRONMENT.md, SECURITY_ARCHITECTURE.md, THREAT_MODEL.md, SECURITY_CHECKLIST.md, SECURITY_TEST_PLAN.md and SECURITY_ACCEPTANCE_CRITERIA.md before editing. Keep shared Apache/database configs intact until actual paths confirmed. Do not expose project root, secrets, or private media. No arbitrary upload formats, URL fetch, executable plugins, or user-authored PHP/SQL. Do not mark a security gate done based solely on static checks. Do not disable enforced controls to pass tests; document residual scope and staged rollout.
