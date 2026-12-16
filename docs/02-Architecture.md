# FIT90 · Kiến trúc đề xuất
[Đặc tả](01-SRS.md) · [ERD](03-ERD.md) · [Sprint](04-Sprints.md)

## Hiện trạng ngày 15/12/2026
D:\nghia\gym có 0 mục kể cả mục ẩn trước khi tạo tài liệu. Git báo ngoài repository. Không có composer.json, package.json, lockfile, mã nguồn, migration hoặc test để đánh giá. PHP CLI 8.2.12 thấp hơn yêu cầu. Composer 2.8.12, Node 22.14.0, npm 10.9.2, Git 2.48.1.windows.1. Không tìm thấy docker, mysql, nginx qua PATH. Chưa kết luận tình trạng dịch vụ hoặc WSL. Không thay đổi máy trong bước thiết kế.

## Ranh giới hệ thống
Chọn một ứng dụng Laravel chia theo nghiệp vụ. Một cơ sở dữ liệu giúp ghi nhật ký nguyên tử, một phiên đăng nhập dùng chung cho giao diện và API nội bộ. Chưa cần dịch vụ phân tán.

~~~mermaid
flowchart LR
  P[Trình duyệt PWA] --> N[Nginx HTTPS]
  N --> F[PHP FPM 8.3 / Laravel 12]
  F --> L[Livewire 3 và Blade]
  F --> H[HTTP controllers và Form Requests]
  L --> S[Policies và dịch vụ nghiệp vụ]
  H --> S
  S --> M[(MySQL 8)]
  S --> V[(Kho ảnh riêng)]
  S --> Q[Hàng đợi database]
  Q --> W[Laravel worker]
  W --> O[OpenAI qua HTTPS]
  W --> M
~~~

- Tailwind CSS và ApexCharts đóng gói bằng Vite. Chốt phiên bản tương thích và kiểm tra giấy phép thư viện khi tạo lockfile. Laravel Auth dùng session và xác minh email, đề xuất Fortify với Blade tùy chỉnh.
- app/Livewire quản lý trạng thái hiển thị, dùng Livewire Form và bộ quy tắc chung với app/Http/Requests. Controller chỉ nhận input đã lọc và trả Resource. app/Actions thực hiện lệnh, app/Services tính dinh dưỡng, tổng hợp và giao tiếp AI. app/Queries đọc theo user và ngày, eager load tránh truy vấn từng dòng.
- Điều hướng đáy gồm Hôm nay, Nhật ký, Tập, Tiến độ, Thêm. Dashboard ưu tiên phần còn lại, nút ghi nhanh, ba bữa, lịch, biểu đồ. Nền than chì, chữ sáng, xanh chanh cho hành động chính, cảnh báo kèm chữ. Màn rộng chia hai cột. Biểu mẫu giữ dữ liệu khi lỗi và khóa gửi trong lúc xử lý.
- PWA có manifest, icon, service worker chỉ cache tài nguyên công khai có phiên bản và trang báo ngoại tuyến. Bỏ qua HTML riêng tư, API, ảnh, Livewire và mọi thao tác ghi. Xóa cache cũ khi nâng phiên bản.

## Hợp đồng HTTP dự kiến
Dùng nhóm /api/v1 trong routes/web.php với web, auth, verified, CSRF và throttle theo user. Không cấp token cho trình duyệt. Mọi ID đều kiểm tra quyền, user_id lấy từ phiên. Ngày YYYY-MM-DD. CRUD gồm danh sách, tạo, xem, sửa và xóa mềm nếu hỗ trợ.

| Tài nguyên | Phương thức và dữ liệu chính |
|---|---|
| /profile, /goals | GET/PATCH hồ sơ, GET/POST phiên bản mục tiêu |
| /dashboard?date= | GET tổng, phần còn lại, cờ ước tính, số đo và lịch |
| /foods?q=, /foods/{id}/favorite | CRUD món riêng, GET kho chung, PUT/DELETE yêu thích |
| /meals?date=, /meals/{id}/items, /items/{id} | GET nhật ký, POST food_id + amount + unit hoặc bản ước tính đã duyệt, PATCH/DELETE dòng |
| /meals, /meals/{id}/photo | POST ngày + bữa + items[] và ảnh tùy chọn, GET ảnh qua policy |
| /weights, /measurements, /water, /habits | CRUD theo ngày, GET khoảng from/to |
| /workout-plans, /exercises, /workouts, /workouts/{id}/sets | CRUD theo quyền, POST /workouts/{id}/finish để chốt |
| /meal-plans, /meal-plans/{id}/items | CRUD, GET /meal-plans/{id}/shopping và POST /meal-plans/{id}/copy-to-diary |
| /recognitions, /recognitions/{id} | POST ảnh, GET trạng thái, PATCH câu trả lời, DELETE hủy, POST /recognitions/{id}/confirm |
| /conversations, /conversations/{id}/messages | GET/POST, DELETE hội thoại, GET /reports?period=week hoặc month kèm date |

Trả JSON data và meta, 201 khi tạo, 202 khi xếp hàng, 401 chưa đăng nhập, 403 thiếu quyền chức năng, 404 đối tượng ngoài phạm vi, 409 xung đột, 422 lỗi trường, 429 kèm thời gian chờ, 503 khi dịch vụ phụ thuộc lỗi. Lệnh ghi nhiều bảng dùng transaction, khóa bản ghi liên quan và khóa chống gửi lặp theo người dùng. Không gọi HTTP trong transaction. Dọn file tạm khi rollback.

## AI và riêng tư
1. Kiểm tra đồng ý, giới hạn đề xuất 60 request/phút cho API và riêng 5 tác vụ AI/phút/user. Chỉ nhận JPEG, PNG, WebP tối đa 5 MiB và 4096 px mỗi chiều, kiểm tra MIME, giải mã, mã hóa lại bỏ EXIF, đặt tên ngẫu nhiên ngoài public. Ảnh nháp hết hạn sau 24 giờ, tác vụ định kỳ dọn bỏ.
2. CoachContext lấy trường hồ sơ cần thiết, đích hiệu lực, tổng nhật ký, lượng còn lại, các dòng ước tính và buổi tập gần đây kèm ngày. Không gửi email, khóa, đường dẫn nội bộ. Xem ghi chú và nội dung ảnh là dữ liệu không đáng tin. Không cấp công cụ ghi CSDL cho mô hình.
3. OpenAIService ở server đọc OPENAI_API_KEY và model qua config/services.php. Worker đặt connect timeout 5 giây, tổng 30 giây mỗi lần, tối đa 2 lần thử lại có backoff và jitter cho lỗi tạm thời, tôn trọng Retry-After. Giới hạn tổng số lần ở một tầng. Log mã tác vụ, thời lượng, loại lỗi, không log nội dung hoặc khóa. Chặn job trùng.
4. Ảnh đi qua các trạng thái pending → needs_input → ready → confirmed hoặc failed/cancelled/expired. Kiểm tra schema, khoảng không âm và min ≤ max, hỏi lại lượng và dầu/sốt. Ghép món có nguồn khi có thể, tính lại trên server. Thiếu căn cứ thì yêu cầu bổ sung. Khóa nháp theo chủ sở hữu khi xác nhận, ghi snapshot và đánh dấu đã dùng một lần. Xác nhận của người dùng vẫn giữ nguồn AI.
5. Coach chỉ gợi ý từ dữ liệu có căn cứ, server tính lại khẩu phần và tổng, từ chối con số không xác minh được. Hội thoại lỗi có trạng thái rõ ràng. Test dùng HTTP fake, kiểm thử thật chỉ khi có khóa và dữ liệu được phép.

## Vận hành
Docker Compose gồm Nginx chỉ phục vụ public/, app, worker, scheduler và MySQL 8 trên mạng nội bộ, volume riêng cho DB và ảnh. Dùng UTC, utf8mb4, HTTPS, cookie Secure/HttpOnly/SameSite, đổi session ID khi đăng nhập, APP_DEBUG=false khi phát hành. Secret ngoài Git. CI chạy lint, test MySQL và build asset. Sao lưu mã hóa DB và ảnh đồng bộ, thử phục hồi vào môi trường tách biệt. Triển khai migration tương thích ngược, kiểm tra health, restart worker và smoke test. Khi lỗi quay về image trước, phục hồi dữ liệu theo kế hoạch đã diễn tập.
