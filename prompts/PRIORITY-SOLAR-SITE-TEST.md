# Ưu tiên trước — Solar demo data và frontend kiểm thử

## Mục tiêu

Tạo một vertical slice kiểm thử end-to-end cho website doanh nghiệp điện mặt trời, dùng cùng một chủ đề Solar cho toàn bộ dữ liệu mẫu và frontend. Giao diện phải **mobile-friendly, hiện đại và trực quan**. Đây là **một tính năng ưu tiên duy nhất**, không tách thành các task sản phẩm/blog/page độc lập. Mục đích là làm rõ và trình diễn những năng lực CMS hiện có qua một website cụ thể, đồng thời phơi bày phần chưa có hoặc chưa xác minh.

## Cách làm

Trước khi triển khai, đọc `AGENTS.md` và source of truth theo read order; kiểm tra git status, phase, module specs liên quan (`PRODUCT`, `BLOG`, `PAGE`, `MEDIA`, `TAX`, `SEO`, `ROUTE`, `THEME`, `LAYOUT`, `MENU`, `WIDGET`, `SLIDER`, `RENDER`, `QUERY`, `SEARCH`, `FORMS`) và runtime `lamp-php83`. Không giả định tài liệu là code đã tồn tại; kiểm kê UI, routes, contracts, test và giới hạn thực tế.

## Trạng thái đối chiếu lần gần nhất

`docs/PROGRESS.md` ghi Solar vertical slice đã có fixture command, mobile-first frontend và test tự động, nhưng browser QA thủ công còn chưa xác minh. Khi mở lại task, không tạo lại các phần đã có; trước tiên đối chiếu đúng DB/host đang chạy và kiểm tra các mismatch quan sát được ngày 2026-12-26:

- Trang chủ `/` có CTA tới `/catalog/product`, `/catalog/post`, `/forms/bao-gia-solar`; `/catalog/product` hiển thị trạng thái rỗng, `/catalog/post` có một bài kiểm thử "tết" không thuộc Solar; `/forms/bao-gia-solar` trả 404.
- Menu/footer có link `/san-pham`, `/tin-tuc`, `/lien-he` nhưng ba URL này trả 404; route catalog đang chạy ở `/catalog/product` và `/catalog/post`.
- Trang chủ có thương hiệu/heading "Universal CMS" thay vì thương hiệu Solar; catalog sản phẩm rỗng nên không đạt mục tiêu demo Solar dù route tải được.
- Media tab trong admin tạo Page hiển thị các ô Chọn ảnh dạng khung rất lớn với icon placeholder; cần xác minh ảnh/thumbnail thật trong thư viện trước khi kết luận media picker lỗi. Không lưu hoặc submit form tạo page trong quá trình smoke check.
- `cms:demo:solar install --dry-run` chỉ chứng minh command lập được kế hoạch fixture, không chứng minh fixture hiện đang có trong DB. Tiến độ ghi fixture đã cleanup; cần xác định trước khi cài lại bằng thao tác `--apply` (chỉ khi môi trường được xác nhận và được yêu cầu).

Các quan sát trên là browser smoke tại viewport mobile hiện có, không phải bằng chứng desktop/tablet hay toàn bộ backend. Phân loại chúng là lỗi dữ liệu/config/route/UI theo điều tra tiếp theo; không tự sửa dữ liệu shared DB trong bước audit.

## Phạm vi dữ liệu kiểm thử Solar

- Chỉ tạo fixture nội dung về năng lượng mặt trời: tấm pin, inverter, pin lưu trữ, phụ kiện/giải pháp, danh mục, bài hướng dẫn/tin tức, trang giới thiệu/giải pháp/liên hệ và media minh họa Solar.
- Dữ liệu sản phẩm dùng các trường được CMS hỗ trợ như SKU, giá/giá khuyến mãi, đơn vị tiền, trạng thái hiển thị kho, biến thể/thuộc tính, gallery, thông số, CTA báo giá và quan hệ nội dung; không giả định có checkout, đơn hàng hay thanh toán.
- Bài blog và page dùng nội dung tiếng Việt có dấu, SEO, media, taxonomy, trạng thái draft/published, layout và quan hệ phù hợp với chức năng đã xác minh.
- Bao gồm tình huống hiển thị có/không có thumbnail, nhiều ảnh, nội dung dài/ngắn, nhiều danh mục, liên kết sản phẩm-bài viết-page, draft và published để kiểm tra quy tắc public.
- Fixture phải nhận diện rõ là dữ liệu kiểm thử, có quy trình tạo/dọn lặp lại an toàn trong database dev/test đã xác nhận. Không chạy seed hoặc thao tác ghi lên production hay database dùng chung chưa xác nhận; không dùng `migrate:fresh`, reset hoặc xóa dữ liệu người dùng.
- Media fixture phải là tài nguyên hợp lệ, không chứa dữ liệu cá nhân hoặc bí mật. Không fetch URL tùy ý để tạo ảnh.

## Phạm vi frontend Solar

Tạo một giao diện frontend kiểm thử nhất quán cho thương hiệu Solar, mobile-first, hiện đại, trực quan và sử dụng dữ liệu qua public query/render path hiện có. Mọi trang/luồng phải dùng tốt trên điện thoại, tablet và desktop; không chỉ co nhỏ bản desktop. Tối thiểu khảo sát và thiết kế các khu vực sau, rồi chỉ nối những năng lực đã có:

### Tiêu chuẩn trải nghiệm giao diện

- Bố cục responsive có phân cấp thị giác rõ, khoảng cách thoáng, typography dễ đọc và CTA nổi bật; chọn phong cách phù hợp ngành năng lượng sạch, hình ảnh Solar nhất quán và không làm giảm khả năng đọc.
- Trên mobile: menu điều hướng dễ mở/đóng bằng chạm và bàn phím; nội dung xếp một cột khi phù hợp; thẻ sản phẩm/bài viết dễ lướt; ảnh giữ tỷ lệ; bảng thông số có cách trình bày không tràn ngang; CTA chính dễ chạm.
- Các nút/điều khiển có vùng chạm thoải mái, trạng thái focus/hover/active rõ và tương phản chữ/nền đủ đọc; biểu mẫu (nếu đã có) có nhãn và lỗi dễ hiểu.
- Không có cuộn ngang ngoài chủ đích; tiêu đề, giá/thông tin sản phẩm, breadcrumb và hành động chính vẫn rõ ở viewport nhỏ.
- Hỗ trợ keyboard/focus, semantic landmarks và reduced-motion cơ bản; không dùng chuyển động gây cản trở.
- Tạo trạng thái loading, empty, lỗi và ảnh thiếu có thiết kế nhất quán, thay vì để vùng trống hoặc lỗi thô.
- Chọn và ghi lại các viewport kiểm tra thực tế; xác minh tối thiểu một viewport điện thoại hẹp, một tablet và desktop bằng browser.

- Trang chủ: điều hướng, hero/slider nếu capability tồn tại, giải pháp nổi bật, sản phẩm, bài viết, CTA liên hệ/báo giá.
- Catalog: danh sách, danh mục, thẻ sản phẩm; trang chi tiết với ảnh, gallery, thông số, SKU/giá/tình trạng hiển thị/biến thể nếu hỗ trợ và CTA báo giá.
- Blog: danh sách, phân loại, trang bài viết, ảnh đại diện, mục lục/SEO và liên kết nội dung liên quan nếu có.
- Pages: giới thiệu, giải pháp theo nhu cầu, dự án/ứng dụng nếu mô hình hiện tại hỗ trợ, FAQ hoặc liên hệ; không tạo chức năng form giả nếu Forms chưa triển khai.
- Shared UI: header/menu, footer, layout, widget, SEO/canonical, responsive media, trạng thái rỗng và fallback an toàn theo capability thực tế.

Danh sách trên là yêu cầu khảo sát và trình bày. Trước khi dựng, lập mapping từng khu vực → module/route/query/component đã xác minh. Phần thiếu phải ghi rõ là `NOT_STARTED`, `PARTIAL` hoặc `BLOCKED`, không mock để trông như đã tích hợp. Dùng theme/layout/render engine hiện có; không thêm một hệ thống render hoặc query song song. Không chạy PHP/Blade/JS/SQL lấy từ dữ liệu admin.

## Acceptance criteria

- SOLAR-DEMO-AC01: Toàn bộ fixture sản phẩm, blog, page, taxonomy và media thuộc chủ đề Solar, nhận diện được là dữ liệu test và tạo/dọn an toàn trong môi trường được xác nhận.
- SOLAR-DEMO-AC02: Các trạng thái draft/published được kiểm tra; frontend chỉ hiển thị public published content đúng quy tắc CMS.
- SOLAR-DEMO-AC03: Có trang chủ, catalog + chi tiết sản phẩm, blog + chi tiết bài, và các page Solar; mỗi vùng dùng dữ liệu/route thực của CMS hoặc được đánh dấu rõ nếu capability chưa tồn tại.
- SOLAR-DEMO-AC04: Menu, media thumbnail/gallery, taxonomy, SEO, layout/widget/slider/query được trình bày khi tính năng tương ứng đã xác minh; fallback/thiếu hụt được liệt kê.
- SOLAR-DEMO-AC05: Giao diện mobile-friendly, hiện đại, trực quan; kiểm tra viewport điện thoại hẹp, tablet, desktop, không tràn ngang ngoài chủ đích, thao tác chạm và keyboard/focus cơ bản, loading/empty/error states và điều hướng nội bộ.
- SOLAR-DEMO-AC06: Chạy kiểm tra phù hợp trong môi trường local đã xác nhận; ghi chính xác lệnh, ngày, kết quả, fixture, phạm vi chưa test trong `docs/PROGRESS.md` và cập nhật checklist/module docs nếu contract thay đổi.
- SOLAR-DEMO-AC07: Mọi CTA, menu, footer và breadcrumb nội bộ trỏ tới route đang tồn tại; không có link 404. Nội dung Solar test không bị lẫn với nội dung demo/production khác.

## Thứ tự thực hiện

1. Audit repo, phase, data sources, UI capabilities và môi trường; bảo toàn thay đổi người dùng.
2. Viết mapping capability và inventory gaps cho vertical slice Solar; quyết định fixture schema/volume theo module thật.
3. Tạo fixture lặp lại an toàn trong DB test/dev cô lập đã xác nhận; không ghi vào DB dùng chung hoặc production.
4. Dựng frontend Solar theo mapping, theo từng route thuộc cùng một feature; không mở rộng thành commerce checkout/payment.
5. Kiểm tra browser và test liên quan; cập nhật `docs/PROGRESS.md`, `docs/MASTER_CHECKLIST.md` và tài liệu module cần thiết với evidence.
6. Báo trạng thái từng acceptance, lệnh/kết quả, phần thiếu và rủi ro còn lại. Không tự chuyển phase hoặc deploy.

## Ràng buộc

- Chỉ là dữ liệu và giao diện kiểm thử Solar; không thay nội dung/brand production.
- Không sửa shared Docker/Apache/database config khi chưa xác minh chính xác scope.
- Không thay đổi major dependencies, không cài plugin từ xa, không dùng credentials thật.
- Nếu cần quyết định phá compatibility, quyền production, dữ liệu cá nhân hoặc thao tác irreversible thì dừng tại đúng điểm đó và nêu blocker.
