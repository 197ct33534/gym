# FIT90 · Sprint 9

## Kiểm thử trình duyệt

Xem [hướng dẫn chạy desktop, Android, iPhone và PWA](tests/Agents/README.md). Trên Windows, chạy `npm run test:agents -- -Install` lần đầu và `npm run test:agents` để kiểm tra lại. Bộ test dùng SQLite tạm, không cần tài khoản người dùng thật.

## Chọn nhà cung cấp AI

Cấu hình trong .env bằng AI_PROVIDER=gemini, GEMINI_API_KEY, GEMINI_COACH_MODEL và GEMINI_VISION_MODEL. Hai model mặc định là gemini-3.5-flash-lite. FIT90 gọi [Gemini generateContent](https://ai.google.dev/api/generate-content) phía máy chủ. Không dùng tiền tố VITE_ cho khóa. Để dùng OpenAI theo hướng dẫn Sprint 7–8, chọn AI_PROVIDER=openai và cấu hình khóa OpenAI. Chỉ nhà cung cấp đã chọn nhận yêu cầu. Job đang chờ bị từ chối nếu đổi nhà cung cấp.

Sau khi thay cấu hình, chạy `php artisan config:clear`, khởi động lại web và worker với cùng cấu hình MySQL. Duy trì `php artisan queue:work database --sleep=1 --tries=3 --timeout=55` và một tiến trình `php artisan schedule:work` khi chạy local với QUEUE_CONNECTION=database. Kiểm tra bằng `php artisan test --filter=GeminiTest` với HTTP giả lập. Kiểm thử trực tiếp tiêu thụ hạn mức Gemini và cần dữ liệu được phép gửi.


[Triển khai, PWA, sao lưu và phục hồi](docs/Deployment.md)

Chạy `npm run build` và tắt Vite dev server để thử PWA. Mở FIT90 qua HTTPS tại gốc tên miền. Nút Cài FIT90 xuất hiện khi trình duyệt cho phép. Trên iOS dùng menu Chia sẻ → Thêm vào màn hình chính. Ứng dụng cần mạng để đọc và ghi dữ liệu cá nhân. Khi mất kết nối, hãy kiểm tra lại nhật ký trước khi gửi lại. Sprint 9 không thêm migration.

Nền tảng Laravel 12, PHP 8.3+, MySQL 8.4, Livewire 3, Tailwind CSS 4 và Vite 7. ApexCharts đã cài, biểu đồ thuộc Sprint 3. Trang / mở đăng ký và đăng nhập. /up kiểm tra Laravel khởi động được. Kết nối DB được kiểm tra riêng trong test.

[Đặc tả](docs/01-SRS.md) · [Kiến trúc](docs/02-Architecture.md) · [ERD](docs/03-ERD.md) · [Lộ trình](docs/04-Sprints.md)

## Sprint 6 · Thói quen và báo cáo

Nếu đã chạy Sprint 5, kiểm tra .env trỏ tới MySQL phát triển và chọn PHP 8.3 trong Laragon. Chạy php artisan migrate, npm run build rồi php artisan serve --host=127.0.0.1 --port=8080. Không cần seeder mới. Đăng nhập bằng tài khoản đã xác minh, hoàn tất hồ sơ và đặt các chỉ tiêu tùy chọn tại /goals.

### Ghi nhận mỗi ngày

- /habits lấy ngày mặc định theo múi giờ hồ sơ. Mỗi lần uống lưu riêng số ml, ngày địa phương, múi giờ và thời điểm UTC. Chỉ nhận thời điểm đã qua hoặc hiện tại. Khi nhập lại ngày cũ, hãy chọn đúng giờ uống. Mở từng lần để sửa lượng, ngày, giờ hoặc xóa.
- Ngủ và vận động được nhập theo tổng phút của ngày, từ 0 đến 1440. Để trống khi chưa biết. Số 0 vẫn được tính vào số ngày ghi nhận. Mỗi ngày có tối đa một bản ghi thời gian. Có thể xóa và nhập lại. Cập nhật một trường qua PATCH giữ nguyên trường còn lại nếu không gửi. Gửi null để bỏ một chỉ số.
- Dashboard đối chiếu lượng nước và thời gian với mục tiêu đang có hiệu lực. Mục tiêu thói quen được xem là đạt khi giá trị ghi nhận bằng hoặc cao hơn mốc. Buổi tập phải có ít nhất một hiệp và đã chốt. Lịch nghỉ tách biệt với ngày chưa có lịch. Hoàn thành buổi tập không tự cộng vào số phút vận động.

### Báo cáo

- /reports cho chọn tuần (thứ hai đến chủ nhật) hoặc tháng theo lịch, ngày trong kỳ và một trong chín chỉ số biểu đồ. Mở mục đối chiếu từng ngày để xem tổng, chỉ tiêu và liên kết đến nhật ký.
- Kỳ đã kết thúc được so với toàn bộ kỳ trước. Kỳ đang diễn ra chỉ tính đến hôm nay và so với cùng số ngày đầu kỳ trước, tối đa đến ngày cuối kỳ trước. Mỗi chỉ số có mẫu số riêng. Thiếu bản ghi không tự tính thành 0. Trung bình dinh dưỡng tính trên ngày có ít nhất một món đã ghi, kể cả khi chưa ghi đủ ba bữa. Kế hoạch chưa xác nhận không được tính.
- Cân nặng và vòng bụng chỉ có mức thay đổi khi có ít nhất hai lần ghi trong kỳ. Tính số cuối trừ số đầu. Tỷ lệ đạt kcal và protein xét khoảng gồm cả hai biên. Với mọi ngày, dùng phiên bản mục tiêu mới nhất có hiệu lực tại ngày đó. Carb và fat hiển thị mốc tham chiếu nếu đã đặt. Chỉ tính các ngày có cả dữ liệu và mục tiêu khi đánh giá mức đạt.

### API và kiểm thử

API dùng phiên, xác minh email, hồ sơ cá nhân và CSRF khi ghi.

| Đường dẫn | Tham số |
|---|---|
| /api/v1/water | POST logged_on, volume_ml, drank_at dạng HH:mm địa phương (mặc định giờ hiện tại), request_uuid tùy chọn để chống gửi lại |
| /api/v1/habits | POST logged_on và sleep_minutes hoặc active_minutes |
| Cả hai tài nguyên | GET danh sách theo date hoặc from/to, mặc định 30 ngày, 100 dòng mỗi trang. GET, PATCH, DELETE theo /{id}. Ngày dùng YYYY-MM-DD |
| /api/v1/reports | GET period=week hoặc month, date là ngày thuộc kỳ. Trả current, previous, differences, chuỗi ngày và số ngày có dữ liệu |
| /api/v1/dashboard | GET date tùy chọn, mục data.habits gồm value, target và met |

Chạy php artisan test --filter=HabitsTest, php artisan test --filter=ReportsTest rồi php artisan test. Chỉ dùng MySQL thử nghiệm cô lập theo hướng dẫn bên dưới.

## Sprint 5 · Thực đơn và danh sách đi chợ

Trên môi trường Sprint 4, kiểm tra .env trỏ đúng MySQL phát triển. Chạy php artisan migrate và npm run build bằng PHP 8.3 của Laragon và Node đã cài. Không cần seeder mới. Với cài đặt mới, nạp kho chung bằng php artisan db:seed sau khi thiết lập kết nối.

### Lập và dùng thực đơn

1. Mở /meal-plans sau khi hoàn tất hồ sơ. Chọn một thứ hai làm ngày đầu tuần. Mỗi tài khoản có một thực đơn cho mỗi tuần. Tạo lại tuần đã xóa sẽ khôi phục các món trong tuần đó.
2. Chọn ô sáng, trưa hoặc tối trong bảy ngày. Tìm thực phẩm theo tên hoặc yêu thích. Dùng cùng tên món để nhóm nhiều nguyên liệu trong một bữa. Mỗi bữa tối đa 30 dòng. Sửa lượng giữ nguyên phiên bản dinh dưỡng và hệ số quy đổi lúc lập. Thay thực phẩm dùng phiên bản của nguyên liệu mới.
3. Danh sách đi chợ cộng lượng theo thực phẩm, tên, cách chế biến và đơn vị tương thích. Suất được đổi theo cỡ suất đã lưu. Chỉ đổi ml sang g nếu có mật độ phù hợp. Lượng thực phẩm đã nấu không được tự quy thành khối lượng sống. Dấu đã mua gắn với nguyên liệu và tổng lượng, được lưu trên tài khoản.
4. Chọn Xác nhận đã ăn tại ngày hiện tại hoặc trước đó theo múi giờ hồ sơ. Chỉnh lượng thực tế, bỏ qua dòng không ăn, đánh dấu xác nhận rồi ghi. Chỉ những dòng đã xác nhận mới làm thay đổi nhật ký và tổng quan. Món đã ghi được sửa từ /diary. Chuyển sang bữa khác hoặc thay thực phẩm trong kế hoạch không thay đổi lịch sử đã ghi.

### API nội bộ

Dùng tiền tố /api/v1/meal-plans và cookie phiên đã xác minh. Gửi CSRF khi ghi. Mốc ngày dùng YYYY-MM-DD.

| Đường dẫn tương đối | Thao tác |
|---|---|
| / | GET danh sách tuần, POST title và week_start |
| /{plan} | GET bảy ngày, tổng từng bữa, ngày, tuần và số ô có món. PATCH title. DELETE xóa mềm |
| /{plan}/items | GET danh sách hoặc POST day_offset từ 0 đến 6, slot, recipe, food_id, amount và unit |
| /{plan}/items/{item} | GET, PATCH hoặc DELETE. Dùng ID phản hồi sau PATCH vì chuyển bữa hoặc thay thực phẩm đã ghi sẽ tạo dòng mới |
| /{plan}/shopping | GET danh sách đi chợ. PUT key và checked để đánh dấu hoặc bỏ dấu |
| /{plan}/copy-to-diary | POST request_uuid, confirmed=true, day_offset, slot và items. Mỗi dòng gồm item_id, amount, unit và tùy chọn skip, version_id |

slot thuộc breakfast, lunch, dinner. unit thuộc g, ml, serving. version_id là ID food_nutrition để phát hiện thay nguyên liệu sau khi mở màn hình xác nhận. Gửi lại đúng UUID và nội dung khi thử lại. Không tự gửi ngày ghi hoặc tổng dinh dưỡng. Chạy php artisan test --filter=PlannerTest và php artisan test trên database thử nghiệm cô lập.

## Sprint 4 · Lịch tập, ghi hiệp và tổng quan MVP

Dùng PHP 8.3 của Laragon. Với môi trường đã chạy Sprint 3, kiểm tra .env trỏ đúng database phát triển trước khi chạy các lệnh dưới đây. Nếu cài mới, thiết lập .env và dependency như hướng dẫn bên dưới rồi chạy php artisan db:seed để nạp cả kho thực phẩm và thư viện bài tập.

~~~powershell
php artisan migrate
php artisan db:seed --class=ExerciseSeeder
npm run build
php artisan serve --host=127.0.0.1 --port=8080
~~~

- /exercises có 14 bài chung chỉ đọc. Tạo và sửa bài riêng tại đây. Muốn xóa bài riêng, trước tiên gỡ bài khỏi các lịch đang dùng.
- /workout-plans hiển thị bảy ngày. Chọn lịch mẫu 5 buổi khi chưa có lịch hoặc tạo từng buổi. Mỗi thứ có tối đa một buổi theo lịch. Để đổi ngày nghỉ, chuyển buổi sang thứ còn trống. Mỗi lần sửa tạo phiên bản mới từ hôm nay theo múi giờ hồ sơ. Khoảng hiệu lực gồm ngày bắt đầu, không gồm ngày kết thúc. Mẫu không đặt mức tạ thực tế.
- Bắt đầu từ /dashboard hoặc chọn bất kỳ buổi nào ở lịch tuần để tập hôm nay. Ứng dụng giữ một buổi đang tập cho mỗi tài khoản. Đăng nhập lại hoặc tải lại để tiếp tục từ hiệp đã lưu. Nhập số lần, kg và giây nghỉ thực tế. Giá trị 0 hợp lệ cho tạ và thời gian nghỉ. Chỉ số đã lưu mới được tính.
- /workouts hiển thị lịch sử. Buổi lưu tên bài, thứ tự và chỉ tiêu lúc bắt đầu. Cho phép sửa và xóa từng hiệp trước khi chốt. Hoàn tất cần ít nhất một hiệp và khóa kết quả. Chốt lặp không tăng tổng. Xóa buổi sẽ ẩn cả buổi và các hiệp khỏi báo cáo.
- Tổng quan lấy ngày bắt đầu làm ngày của buổi, kể cả buổi qua nửa đêm. Số buổi trong tuần tính từ thứ hai đến ngày đang xem. Mục tiêu tuần lấy từ hồ sơ. Ngày nghỉ vẫn có thể ghi buổi thực tế.

### API tập luyện

Các đường dẫn sau có tiền tố /api/v1. Dùng phiên đã xác minh, CSRF khi ghi và Accept application/json.

| Đường dẫn | Thao tác |
|---|---|
| /exercises | GET danh sách, POST name, muscle_group, instructions tùy chọn. GET, PUT, DELETE theo /{id} |
| /workout-plans | GET danh sách hiện hành, POST title, weekday (1–7) và lines (1–20 bài). GET, PUT, DELETE theo /{id}. PUT trả ID phiên bản mới |
| /workouts | GET lịch sử, lọc from/to và page. POST workout_plan_id. GET hoặc DELETE theo /{id} |
| /workouts/{id}/sets | GET danh sách, POST position và set_no bắt đầu từ 1 kèm reps, load_kg, rest_seconds. PATCH ba số thực tế hoặc DELETE theo /{setId} |
| /workouts/{id}/finish | POST chốt buổi |
| /dashboard?date=YYYY-MM-DD | GET data.training gồm lịch, buổi thực tế, buổi đang tập và tổng tuần |

Mỗi phần tử lines gồm exercise_id, sets, reps, rest_seconds và load_kg tùy chọn. Thứ tự mảng xác định position. Sau khi xóa một hiệp, các hiệp sau của cùng bài được đánh số lại.

### Kiểm tra Sprint 4

Các lớp ScheduleTest, WorkoutTest, TrainingDayTest kiểm tra lịch, quyền sở hữu, lưu và chốt hiệp, đổi lịch và ngày địa phương. Chỉ dùng database test tách biệt. Đã chạy Chrome cùng Mailpit với tài khoản mới qua xác minh, hồ sơ, mục tiêu, bữa ăn, số đo, tập, tổng quan, đổi ngày và đăng xuất.

Đo ngày 15/12/2026 trên PHP 8.3.30 và MySQL 8.4.3 tại loopback, tài khoản thử có 365 ngày × 3 bữa × 5 dòng. Từ Chrome đã đăng nhập, gọi GET /dashboard tuần tự với cache no-store, đọc hết HTML, bỏ 5 lượt đầu rồi lấy mẫu thứ 95 trong 100 mẫu sắp tăng dần. Trung vị 250 ms, p95 296,6 ms, tối đa 313,7 ms. Phép đo không gồm vẽ trang, AI hoặc tải đồng thời.

## Sprint 3 · Cân nặng và vòng bụng

Sau khi cấu hình PHP 8.3, MySQL và .env như bên dưới, chạy php artisan migrate và npm run build. Không cần seeder số đo. Dùng tài khoản đã xác minh và hoàn tất hồ sơ.

- /progress ghi cân nặng (kg), vòng bụng (cm) hoặc cả hai. Mỗi chỉ số có tối đa một bản ghi mỗi ngày, từ 0,01 đến 999,99 với hai chữ số thập phân. Không ghi ngày tương lai theo múi giờ hồ sơ. Dữ liệu cũ giữ ngày địa phương và múi giờ tại thời điểm ghi.
- Chọn ngày kết thúc và khoảng 7, 30 hoặc 90 ngày. Mặc định 30 ngày gồm ngày cuối. Biểu đồ chỉ tải khi có số đo. Khoảng trống nghĩa là chưa ghi. Chênh lệch là số cuối trừ số đầu trong kỳ khi có ít nhất hai lần đo. Mở lịch sử để sửa ngày, sửa giá trị hay xóa riêng từng chỉ số. Nhập trùng bị từ chối, không tự ghi đè. Ghi lại ngày đã xóa sẽ khôi phục dòng đó. Khi chuyển sang ngày từng bị xóa, dùng ID bản ghi được trả về.
- /dashboard và /api/v1/dashboard trả tiến độ theo lần cân và lần đo bụng gần nhất đến ngày xem. Mốc đầu và đích lấy từ hồ sơ hiện tại. Không tạo lần cân từ hồ sơ. Chỉ tính phần trăm khi đích thấp hơn cân ban đầu và đã có số cân. Số âm hoặc trên 100% được giữ nguyên, thanh hiển thị giới hạn từ 0 đến 100%.
- API nội bộ /api/v1/weights dùng kg, /api/v1/measurements dùng waist_cm. POST kèm logged_on dạng YYYY-MM-DD. GET danh sách hỗ trợ from, to và page (mặc định 30 ngày, tối đa 90 dòng mỗi trang). GET, PATCH và DELETE theo /{id}. PATCH cho phép đổi ngày hoặc giá trị. Yêu cầu cookie phiên, hồ sơ đã xác minh và CSRF khi ghi.
- Kiểm thử trong MeasurementsTest, TrendTest và ProgressTest. Chỉ chạy kiểm thử MySQL trên database fit90_test tách riêng theo hướng dẫn cuối tài liệu.

## Sprint 2 · Dinh dưỡng trên Laragon

Chọn PHP 8.3 có GD (JPEG, PNG, WebP), pdo_mysql và fileinfo. Cấu hình MySQL và email như phần Sprint 1. Đặt upload_max_filesize tối thiểu 5M, post_max_size tối thiểu 8M. Chạy trong thư mục dự án sau khi kiểm tra .env trỏ đúng database phát triển.

~~~powershell
composer install
npm ci
npm run build
php artisan config:clear
php artisan migrate
php artisan db:seed --class=FoodSeeder
php artisan serve --host=127.0.0.1 --port=8080
~~~

Dùng router Laravel khi chạy local để trình duyệt tải được /livewire/livewire.min.js. Chạy PHP trực tiếp chỉ với -t public có thể gây 404 cho tài nguyên Livewire. DatabaseSeeder nạp thực phẩm và bài tập chung, không tạo tài khoản mẫu.

### Sử dụng

- /foods cho phép tìm có hoặc không dấu, đánh dấu sao, lọc yêu thích và quản lý món riêng. Nguồn kho chung là [USDA FoodData Central, SR Legacy 04/2018](https://fdc.nal.usda.gov/download-datasets/). 22 bản ghi trong database/seeders/usda.json dùng FDC ID làm khóa. Bốn trường lấy từ nutrient_id 1008, 1003, 1005, 1004 cho kcal, protein, carb và fat trên 100 g. Tên và mô tả được Việt hóa. Suất 100 g là quy ước nhập liệu. Không có hệ số g/ml mặc định. Seeder chạy lại không ghi đè lịch sử.
- /diary chọn ngày và bữa, tìm món rồi bấm dấu cộng. Nhập tối đa 30 dòng mỗi lần. Ảnh tùy chọn theo bữa, tối đa 5 MiB, 4096 × 4096 px, chuyển thành JPEG trong storage/app/private. Mở dòng đã ghi để sửa lượng hoặc xóa. Ảnh được quản lý riêng, vẫn giữ khi xóa món cuối cùng cho đến khi thay hoặc xóa ảnh. Sao lưu cả MySQL và kho ảnh.
- /dashboard hiển thị tổng kcal, macro, mục tiêu theo ngày địa phương, phần còn lại hoặc vượt mốc và ba bữa. Không có nhật ký khác với đã ăn 0 kcal. Carb và fat không có đích vẫn hiển thị lượng đã ghi. Khi sửa lượng, hệ thống dùng phiên bản dinh dưỡng và khẩu phần lúc ghi. Khi thay món qua API, dùng phiên bản mới của món thay thế.

### API cho tài khoản đã xác minh

Dùng cùng cơ chế session và CSRF với hồ sơ, tiền tố /api/v1. Yêu cầu hồ sơ để xem dashboard và ghi nhật ký.

| HTTP | Đường dẫn | Nội dung |
|---|---|---|
| GET | /foods?q=...&favorite=1 | Danh sách, có thể bỏ bộ lọc |
| POST, GET, PUT, DELETE | /foods hoặc /foods/{food} | Tạo, xem, thay toàn bộ hoặc xóa mềm món riêng. Quy tắc trong FoodRequest |
| PUT, DELETE | /foods/{food}/favorite | Thêm, bỏ yêu thích |
| GET | /meals?date=YYYY-MM-DD hoặc /dashboard?date=YYYY-MM-DD | Nhật ký, tổng ngày |
| POST | /meals hoặc /meals/{meal}/items | Ghi nhiều dòng. Bữa hiện có lấy ngày và slot từ đường dẫn |
| PATCH, DELETE | /items/{item} | Sửa amount và unit, kèm food_id nếu thay món, hoặc xóa |
| GET, DELETE | /meals/{meal}/photo | Xem hoặc xóa ảnh riêng |

Ghi mới cần request_uuid duy nhất do client tạo, logged_on dạng YYYY-MM-DD, slot thuộc breakfast/lunch/dinner và items là danh sách gồm food_id, amount, unit (g, ml, serving). Gửi multipart/form-data với trường photo nếu có ảnh. Dùng lại cùng UUID và nội dung khi gửi lại do mất mạng. Đổi nội dung với UUID đã ghi trả 409. Mỗi dòng lưu snapshot đến 3 chữ số thập phân. Không nhận tổng kcal hay macro từ client.

Chạy php artisan test với các bộ NutritionCalculatorTest, FoodTest, DiaryTest và DashboardTest. Kiểm tra cả MySQL cô lập như hướng dẫn bên dưới. Không nạp dữ liệu cá nhân vào database test.

## Sprint 1 trên Laragon

Chọn PHP 8.3 và cài dependency như mục chạy không dùng Docker. Dùng database MySQL 8 dành riêng cho FIT90. Cấu hình .env với DB_HOST=127.0.0.1, cổng và tài khoản của database đó. Không dùng fit90_test cho dữ liệu cá nhân. Đặt APP_LOCALE=vi. Để nhận email thử cục bộ, dùng các biến sau trong phiên PowerShell chạy web.

~~~powershell
$env:APP_URL='http://127.0.0.1:8080'
$env:MAIL_MAILER='smtp'
$env:MAIL_HOST='127.0.0.1'
$env:MAIL_PORT='11025'
php artisan config:clear
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8080
~~~

Trước khi đăng ký, chạy Mailpit trong cửa sổ PowerShell riêng nếu chưa có SMTP thử nghiệm. Nếu Mailpit đang chạy sẵn, dùng cổng SMTP và giao diện hiện có.

~~~powershell
& 'C:\laragon\bin\mailpit\1.22.3\mailpit.exe' --listen 127.0.0.1:18025 --smtp 127.0.0.1:11025
~~~

Mở http://127.0.0.1:8080/register rồi mở thư trong http://127.0.0.1:18025 bằng cùng trình duyệt. Không chuyển đổi giữa localhost và 127.0.0.1 khi xác minh. Chỉ dùng hộp thư thử cho tài khoản thử. Khi chạy thật phải thay bằng SMTP riêng. Không ghi liên kết đặt lại mật khẩu vào log.

- /profile lưu hồ sơ. Không tự tạo bản ghi cân nặng. Tuổi được ghi kèm ngày khai báo. Ngân sách bỏ trống nghĩa là không giới hạn, đơn vị đồng/ngày.
- /goals lưu phiên bản mục tiêu. Ngày hiệu lực từ hôm nay theo múi giờ hồ sơ. Các bản cùng ngày được đánh số tăng dần. Xem ngày quá khứ để tra cứu. Phiên bản mới gồm đầy đủ các chỉ tiêu, giá trị tùy chọn bỏ trống sẽ không có đích ở phiên bản mới.
- API nội bộ dùng cookie phiên, CSRF khi ghi và Accept application/json. GET/PATCH /api/v1/profile, GET /api/v1/goals?date=YYYY-MM-DD và POST /api/v1/goals. Không truyền user_id. GET mục tiêu trả lịch sử phân trang và meta.current theo ngày tra cứu.
- Chạy php artisan test --filter=AuthTest, ProfileTest và GoalHistoryTest lần lượt bằng cách thay tên sau --filter. Chạy toàn bộ bằng php artisan test. Cần build frontend trước. Các test dùng RefreshDatabase, chỉ dùng MySQL thử nghiệm riêng có thể xóa toàn bộ dữ liệu.

## Dựng môi trường phát triển bằng Docker

Cần Docker Engine đang chạy Linux containers và Compose v2 trở lên. Từ thư mục gốc, kiểm tra bằng docker version và docker compose version. Nếu đã có .env thì giữ nguyên khóa. Với checkout mới, chạy PowerShell sau để tạo cấu hình một lần.

~~~powershell
if (!(Test-Path .env)) {
    $key = New-Object byte[] 32
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    $rng.GetBytes($key)
    $rng.Dispose()
    $config = (Get-Content .env.example -Raw).Replace('APP_KEY=', 'APP_KEY=base64:' + [Convert]::ToBase64String($key)).Replace('DB_PASSWORD=', 'DB_PASSWORD=' + [guid]::NewGuid().ToString('N'))
    [IO.File]::WriteAllText((Join-Path $PWD '.env'), $config)
}
~~~

~~~sh
docker compose config -q
docker compose up -d --build --wait
docker compose exec app php -v
docker compose exec app composer check-platform-reqs
docker compose exec app php artisan migrate
docker compose exec web nginx -t
~~~

Mở http://localhost:8080 và http://localhost:8080/up. Nếu đổi FIT90_PORT phải sửa APP_URL tương ứng. Chỉ Nginx mở cổng trên loopback. MySQL và PHP-FPM ở mạng nội bộ. Mã và asset được đóng vào image, chạy lại lệnh up có --build sau khi sửa. Xem lỗi bằng docker compose logs và storage/logs trong app. Dừng bằng docker compose down để giữ volume. Mật khẩu MySQL từ .env chỉ được áp dụng khi khởi tạo volume trống.

## Chạy không dùng Docker

Cần PHP 8.3 với pdo_mysql, pdo_sqlite, mbstring, XML, OpenSSL, fileinfo, cURL và ZIP, Composer 2, Node 22.14+ và npm. Với Laragon trên máy phát triển, chọn PHP trong phiên PowerShell hiện tại trước khi chạy Composer.

~~~powershell
$env:Path = 'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64;' + $env:Path
php -v
composer install
npm ci
npm run build
php artisan test
php vendor/bin/pint --test
~~~

Tạo .env như trên trước khi chạy test. Test mặc định dùng SQLite trong bộ nhớ. Để chạy web, tạo database fit90 và user riêng có quyền trên database này, đặt DB_HOST=127.0.0.1, DB_PORT, DB_USERNAME và DB_PASSWORD tương ứng trong .env rồi chạy php artisan migrate và php artisan serve --port=8080. Không trỏ đến database đang dùng cho ứng dụng khác.

## Kiểm thử tích hợp

Dùng MySQL 8 riêng, schema fit90_test trống, tài khoản chỉ có quyền trên schema này. Từ một phiên PowerShell mới với PHP 8.3 và thông tin kết nối thử nghiệm riêng, chạy các lệnh dưới đây. Rollback chỉ thực hiện trên dữ liệu thử có thể bỏ.

~~~powershell
$env:APP_ENV='testing'
$env:DB_CONNECTION='mysql'
$env:DB_HOST='127.0.0.1'
$env:DB_PORT='33907'
$env:DB_DATABASE='fit90_test'
# Cung cấp DB_USERNAME và DB_PASSWORD qua biến môi trường của phiên thử.
php artisan config:clear
php artisan migrate
php artisan migrate:rollback
php artisan migrate
php artisan test
~~~

Đóng phiên sau khi thử. Không chạy test trong container ứng dụng đang dùng database cá nhân. Workflow .github/workflows/ci.yml dùng Compose và volume tạm riêng trên runner, kiểm tra PHP, migrations, Pint, PHPUnit, HTTP rồi dọn môi trường.

## Giới hạn triển khai

Compose hiện dùng cho phát triển và CI. Chưa phát hành production. Trước khi phát hành cần image không có dev dependencies, TLS, APP_ENV=production, APP_DEBUG=false, secret riêng, sao lưu và thử phục hồi, theo dõi log, worker và scheduler khi có tác vụ nền. Không đưa .env, dữ liệu cá nhân hoặc khóa API vào Git. Kiểm tra điều kiện giấy phép ApexCharts trước khi phân phối.

## Kết quả máy phát triển ngày 15/12/2026

PHP 8.3.30, Laravel 12.77.0, Livewire 3.8.15, MySQL 8.4.3. MySQL thử nghiệm cổng 33907 đạt 3 tests / 8 assertions, SQLite đạt 3 tests / 6 assertions. Nginx Windows và PHP-CGI trả 200 cho / và /up khi thay đường dẫn, cổng và upstream theo máy. Môi trường thử đã dừng. Compose config hợp lệ. Chưa chạy Docker build, PHP-FPM trong container hoặc GitHub Actions do không có Docker Engine khả dụng và chưa có remote CI.

## Sprint 7 · Nhận diện bữa ăn

Sau khi sao lưu và kiểm tra kết nối MySQL, chạy `php artisan migrate`. Bật GD, đặt upload_max_filesize ít nhất 5M và post_max_size lớn hơn 5M. Cấu hình OPENAI_API_KEY trong .env phía server, OPENAI_VISION_MODEL mặc định gpt-5.4-mini, QUEUE_CONNECTION=database. Đặt ngân sách trên tài khoản API trước khi bật. Sau khi đổi cấu hình chạy `php artisan config:clear` và khởi động lại worker.

Chạy hai tiến trình riêng trên Laragon và giám sát chúng khi triển khai.

```sh
php artisan queue:work --tries=3 --timeout=55
php artisan schedule:work
```

Có thể dùng cron chạy `php artisan schedule:run` mỗi phút thay schedule:work. Web và worker cần chung ổ riêng storage/app/private. Lịch dọn mỗi 5 phút xóa ảnh và câu trả lời tạm sau 24 giờ. Snapshot món đã xác nhận vẫn còn trong nhật ký.

Vào Nhật ký → Nhận diện ảnh bằng AI. Thiếu khóa vẫn ghi món thủ công được. Khi người dùng đồng ý, FIT90 gửi JPEG đã mã hóa lại qua [Responses API](https://developers.openai.com/api/docs/guides/images-vision) với store=false. [Structured Outputs](https://developers.openai.com/api/docs/guides/structured-outputs) trả ứng viên và câu hỏi. Người dùng chọn từng món có nguồn, bổ sung dầu hoặc sốt thành dòng riêng, nhập khoảng và lượng chọn. Ghi chú không tham gia phép tính. Chỉ xác nhận sau khi xem kết quả tính trên máy chủ. Hủy không thu hồi được ảnh đã gửi cho nhà cung cấp.

API dùng phiên đăng nhập, CSRF và tiền tố /api/v1. POST /recognitions nhận photo, logged_on, slot, consent, tối đa 5 lần/phút/người. GET /recognitions/{id} lấy trạng thái. PATCH cùng URL nhận revision, detail và items gồm food_id, min, amount, max, unit. POST /recognitions/{id}/confirm nhận revision mới và confirmed=1. DELETE /recognitions/{id} hủy. Lỗi 409 cần tải lại phiên bản, 410 là hết hạn. Chạy `php artisan test --filter=RecognitionTest` với HTTP giả lập, không cần khóa.

## Sprint 8 · AI Coach

Chạy migration và cấu hình worker như Sprint 7. Coach dùng cùng OPENAI_API_KEY và model riêng OPENAI_COACH_MODEL (mặc định gpt-5.4-mini). Khởi động lại worker sau khi cập nhật cấu hình. Nếu thiếu khóa, /conversations chỉ cho xem và xóa lịch sử.

Sau khi bạn đồng ý, Coach gửi tối đa 7 tin nhắn gần nhất gồm câu hỏi hiện tại, mục tiêu và tổng ngày, phần còn lại, các dòng ước tính, mức vận động, số bữa và buổi tập mục tiêu, lịch tập trong ngày, tối đa 7 buổi đã hoàn thành trong 7 ngày và tối đa 40 thực phẩm có nguồn theo thứ tự ID. Tránh nhập thông tin riêng tư vào câu hỏi hoặc tên món. Ngày tính theo múi giờ hồ sơ khi gửi. Worker đọc dữ liệu khi xử lý.

OpenAI xác định chủ đề và đề xuất món, định lượng theo đơn vị gốc. FIT90 dựng câu trả lời từ dữ liệu đã ghi và tính lại số liệu. Coach hỗ trợ tổng quan, lịch tập hôm nay và gợi ý bữa ăn. Khi thiếu nhật ký, thiếu mục tiêu hoặc không xác minh được món, Coach không đưa ra khẩu phần. Coach không ghi bữa, thay đổi lịch hay mục tiêu. Giới hạn chung 5 yêu cầu AI mỗi phút mỗi tài khoản.

API phiên đăng nhập và CSRF dùng GET hoặc POST /api/v1/conversations để liệt kê hoặc hỏi mới, GET hoặc POST /api/v1/conversations/{id}/messages để đọc hoặc hỏi tiếp. POST nhận question (tối đa 1200 ký tự), consent=1 và request_uuid mới cho mỗi câu hỏi. Dùng lại UUID khi gửi lại cùng yêu cầu. HTTP 202 trả ID hội thoại. Tải lại tin nhắn đến trạng thái completed hoặc failed. DELETE /api/v1/conversations/{id} xóa vĩnh viễn tin nhắn cục bộ và không thu hồi được dữ liệu đã gửi ra ngoài.

Chạy `php artisan test --filter=CoachTest` để kiểm tra bằng HTTP giả lập.
