---
name: gym-fit-90-ui
description: Design, implement, style, refactor and review Vietnamese Gym Fit 90 (FIT90) frontend pages and components in the Athletic Editorial and Tactical Performance style. Use for landing pages, dashboards, workout and nutrition logs, 90-day progress, coaching, charts, forms and responsive PWA interactions in this project.
---

# Gym Fit 90 UI

Thiết kế như một ấn phẩm thể thao có thể dùng ngay giữa buổi tập. Người dùng phải nhìn ra hôm nay là ngày nào, kết quả đã ghi và thao tác tiếp theo. Giữ tiếng Việt có dấu, đúng thuật ngữ và thương hiệu FIT90.

## Tích hợp với FIT90

- Đọc màn hình liên quan và nguồn dữ liệu trước khi sửa. Kiểm tra `resources/views/components/shell.blade.php`, `resources/css/app.css` và các component sẵn có. Dùng Blade, Livewire 3, Tailwind CSS 4, Vite và ApexCharts theo dự án.
- Đặt biến màu, font và trạng thái dùng chung ở CSS gốc. Tái sử dụng component cho cùng một mẫu tương tác. Chỉnh trong phạm vi được giao, không nhân bản layout hay thay toàn bộ ứng dụng khi chỉ sửa một màn hình.
- Giữ route, phân quyền, CSRF, định dạng gửi dữ liệu, liên kết nhãn và trường nhập, trạng thái Livewire, xác nhận hành động và quyền riêng tư của ảnh. Không tạo nút chưa có hành vi hay dùng dữ liệu mẫu làm kết quả thật.
- Khi đánh giá giao diện, mô tả lỗi bằng màn hình, thao tác, tác động và cách kiểm chứng. Nếu chỉ được yêu cầu đánh giá, không tự sửa mã.

## Bố cục và màu sắc

Dùng lưới thẳng hàng, chia vùng bằng đường 1px, góc 0–4px và bề mặt phẳng. Bố cục desktop có thể bất đối xứng với vùng số liệu chính rộng hơn cột phụ. Trên điện thoại ưu tiên hành động hiện tại và thứ tự đọc. Tránh thẻ lồng nhau, bóng nặng, kính mờ, gradient xanh tím, dãy thẻ đồng dạng và khoảng trống trang trí làm chìm số liệu.

Phân bổ nền, nội dung và điểm nhấn khoảng 60/30/10. Chọn một hệ màu chủ đạo cho từng ngữ cảnh.

| Biến CSS | Dark Tactical · ứng dụng, lịch tập, nhật ký | Light Editorial · trang giới thiệu, cẩm nang |
|---|---|---|
| `--surface` | #0D0E10 | #F5F3EE |
| `--panel` | #15171A | #ECE9E1 |
| `--ink` | #F2F1ED | #141517 |
| `--muted` | #8E9299 | #5C6066 |
| `--line` | #26292E | #D6D2C8 |
| `--accent` | #E84C22 | #D9381E |
| `--on-accent` | #0D0E10 | #FFFFFF |

- Dùng cam đỏ cho hành động chính, ngày hiện tại và số liệu trọng tâm. Volt Lime `#C6F135` chỉ đánh dấu hoàn thành hoặc kỷ lục cá nhân trên nền tối. Thêm chữ, dấu kiểm hoặc hình dạng để phân biệt trạng thái khi không thấy màu.
- Kiểm tra tương phản tối thiểu 4,5:1 cho chữ thường, 3:1 cho chữ lớn và dấu hiệu điều khiển thiết yếu. Đường chia mảnh chỉ dùng phân vùng. Dùng viền rõ hơn cho focus, trường nhập và lựa chọn. Trên nền giấy, dành đỏ Track Red cho nền nút hoặc chữ lớn.
- Không dùng emoji. Nếu cần biểu tượng, dùng Lucide hoặc Phosphor nét khoảng 1,5px với tên truy cập rõ ràng. Ưu tiên nhãn ngắn như “Lưu hiệp”, “Nghỉ 60 giây”, “Xem lịch tuần”. Tránh khẩu hiệu chung chung.

## Chữ và số

- Chọn một bộ nhất quán cho dự án. Mặc định Barlow Condensed cho tiêu đề, DM Sans cho nội dung, JetBrains Mono cho số. Có thể thay tương ứng bằng Oswald hoặc Space Grotesk, Plus Jakarta Sans, IBM Plex Mono.
- Ưu tiên font tự lưu trữ có giấy phép phù hợp, đủ glyph tiếng Việt và đúng độ đậm. Dùng `font-display: swap` và font dự phòng. Không tải đồng thời mọi phương án.
- Tiêu đề ngắn in hoa, đậm, tracking −0.02em đến −0.03em, line-height 0.95–1.1. Kiểm tra dấu ở các từ “TIẾN ĐỘ”, “BỮA SÁNG”, “TẬP LUYỆN”. Nới chiều cao nếu cắt dấu. Nhãn phân đoạn in hoa, tracking 0.1em. Nội dung thường line-height 1.55.
- Số liệu, ngày, thời gian, bảng và bộ đếm dùng monospace với `font-variant-numeric: tabular-nums`. Canh phải cột số, luôn ghi đơn vị. Hiển thị theo vi-VN, ngày dd/mm/yyyy, giờ 24h và múi giờ hồ sơ. Giữ ISO cho giá trị máy đọc, URL và API. Tôn trọng tùy chọn đơn vị, tránh quy đổi hai lần.

## Chương trình 90 ngày

- Khi có lịch chương trình, đặt “NGÀY 01/90”, “GIAI ĐOẠN 1/3” cùng chỉ số liên quan ở vùng đầu màn hình theo dõi. Ở trang phụ dùng nhãn gọn. Trang công khai chỉ giới thiệu cấu trúc chương trình.
- Dùng ngày bắt đầu và ranh giới giai đoạn đã xác định trong nghiệp vụ. Không suy diễn từ ngày đăng ký, lần cân đầu, lịch tuần hiện hành, mục tiêu 90 kg hoặc tự chia ba giai đoạn bằng nhau. Khi thiếu dữ liệu, hiển thị “Chưa thiết lập lộ trình” hoặc bỏ chỉ số chưa biết. Phân biệt chưa bắt đầu, đang diễn ra và đã kết thúc.
- Trên Tổng quan hoặc Tiến độ, ưu tiên ma trận 90 ô vuông thay thanh tiến độ đơn. Có thể dùng 15 cột × 6 hàng trên mobile, 30 × 3 trên desktop. Giữ thứ tự ngày, chú giải và tóm tắt văn bản. Nếu ô nhỏ, để ma trận ở dạng chỉ đọc và cung cấp bộ chọn ngày riêng.
- Phân biệt đã hoàn thành, nghỉ theo lịch, chưa ghi và tương lai. Đánh dấu hôm nay bằng viền độc lập với trạng thái. Xét lịch có hiệu lực đúng ngày, buổi đã chốt và số hiệp đã lưu. Không coi phiên đang tập là hoàn tất, ngày thiếu lịch là ngày nghỉ hay ngày chưa ghi là thất bại. Chỉ tính chuỗi liên tiếp khi đã có quy tắc rõ ràng.

## Mẫu tương tác

- **Buổi tập.** Dùng hàng gọn “Hiệp | Lần trước | Kg | Số lần | Lưu”. Lần trước phải cùng bài và có kết quả hợp lệ. Thiếu dữ liệu dùng dấu gạch ngang. Tách khởi động, bài chính và kết thúc bằng đường kẻ khi lịch thực sự có phân đoạn. Giữ đồng hồ tập, đếm nghỉ và nút dừng dễ chạm. Xác nhận bắt đầu, hủy, xóa và chốt buổi ngay trong trang.
- **Dinh dưỡng.** Đặt kcal và đạm còn lại cạnh lượng đã ghi và mục tiêu của ngày xem. Hiển thị carb, chất béo, bữa ăn và đơn vị khẩu phần. Phân biệt chưa ghi, bằng 0 và vượt mục tiêu. Gắn nhãn ước tính, giữ bước duyệt ảnh trước khi lưu. Khi AI tắt, giải thích ngắn và dẫn về thao tác thủ công.
- **Điều hướng và nhập liệu.** Thể hiện mục hiện tại bằng `aria-current`, có hover, focus và trạng thái nhấn. Dùng thông báo tiếng Việt sát trường, không lặp thông báo. Giữ vị trí khi phân trang. Không giả báo lưu thành công lúc ngoại tuyến.
- **Di động.** Nút và điều khiển tập tối thiểu 44 × 44 CSS px. Hỗ trợ thao tác một tay, bàn phím số, phím Tab và Escape. Không để thanh dính che input hoặc CTA. Hiệu ứng xác nhận hiệp 120ms ease-out chỉ chạy khi lưu thành công. Tôn trọng `prefers-reduced-motion`.

## Kiểm tra khi triển khai

Chạy build Vite và test đúng phần đã thay đổi trên dữ liệu thử cách ly. Kiểm tra trang thực ở 360px, 768px và desktop 1314 × 881 khi phù hợp. Kiểm tra tràn ngang, dấu tiếng Việt, số dài, tương phản, bàn phím, trạng thái trống, lỗi, đang lưu và thành công. Với lịch 90 ngày, kiểm tra ngày 1, ngày 90, ngoài kỳ và ngày đổi giai đoạn. Báo rõ thao tác đã thử và phần còn thiếu, phân biệt mô phỏng trình duyệt với thiết bị thật.
