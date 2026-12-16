# FIT90 · Kiểm thử trình duyệt

## Chạy trên Windows x64

Dùng PowerShell 7, Git, Node 22.18+ và npm, uv, PHP 8.3+ với GD và pdo_sqlite, Composer. Có thể dùng PHP của Laragon trong PATH. Nếu Node hiện tại cũ hơn 22.18, bước cài đặt sẽ đặt bản Node 22.22 riêng trong thư mục công cụ. Dừng Vite dev nếu có. Chờ build xong trước khi chạy PHPUnit vì Vite thay manifest khi build.

```powershell
composer install
npm ci
npm run test:agents -- -Install
npm run test:agents
php artisan test
```

Lệnh có -Install vừa cài vừa chạy. Lệnh kế tiếp dành cho những lần chạy sau. `test.ps1` ghim hai kho theo SHA và kiểm tra thay đổi ở tệp được Git theo dõi. Công cụ, trình duyệt và kết quả nằm ngoài repo, mặc định ở thư mục Codex-tmp/gym trên cùng ổ đĩa. Để đổi vị trí, truyền `-- -Tools D:/fit90-tools` cho các lần chạy, thêm `-Install` ở lần đầu.

## Phạm vi

- [web-agent-testers](https://github.com/pierridotite/web-agent-testers) cung cấp Recorder, Playwright Chromium và ảnh màn hình. desktop.mjs chạy 1314 × 881, kiểm tra 20 trang ở 360, 768 và 1314 px, điều hướng 11 mục và kiểm tra thao tác bằng DOM.
- [mobile-agent-testers](https://github.com/pierridotite/mobile-agent-testers) cung cấp Browser và các lệnh tap, screen. phone.py chạy hai hồ sơ Pixel 5 trên Chromium và iPhone 13 Mini trên WebKit với cảm ứng, tiếng Việt và giảm chuyển động. Đây là mô phỏng web, không phải thiết bị thật.
- sizes.py dùng Chrome DevTools Protocol để kiểm tra đúng 390 × 844 và 360 × 800, khôi phục tìm kiếm sau khi xóa, vùng chạm điều hướng và ghi hiệp, chọn ảnh, số thập phân và buổi tập dài. Mô phỏng bàn phím bằng cách giảm chiều cao vùng nhìn 300 px và gửi văn bản qua CDP. Cần thiết bị thật để kiểm tra bàn phím hệ điều hành.
- tests/Browser/pwa.cjs kiểm tra manifest, bộ nhớ đệm công khai, mất mạng, đăng xuất và nút quay lại. Chế độ HTTP chỉ mở cho URL loopback trùng với máy chủ thử.
- Tám nhóm kiểm tra gồm tài khoản, tiến độ cơ thể, bữa ăn, tập luyện, thực đơn, trạng thái AI, giao diện và nhập liệu bất hợp lệ. Xem thêm các test Laravel trong tests/Feature, nhất là AuthTest, GeminiTest và RecognitionTest.

## Cách ly và kết quả

run.py tạo khóa ứng dụng ngẫu nhiên, SQLite mới, thư mục storage và cache riêng, ba tài khoản mẫu và máy chủ 127.0.0.1 trên cổng tạm. seed.php kiểm tra cấu hình trước khi migrate. Không dùng cổng 8080, không gửi email. Bộ test mặc định không gọi Gemini hay OpenAI. Máy chủ dừng và vùng dữ liệu tạm được dọn khi kết thúc bình thường hoặc test thất bại. Mỗi lần chạy giữ thư mục fit90-*-results riêng, đường dẫn in ở dòng Report. Mã 0 trong results.json là đạt. Xem server.log và ảnh PNG theo thiết bị khi điều tra lỗi.

Quy trình GitHub Actions trong agent-browsers.yml chạy theo yêu cầu hoặc trên pull request phù hợp. Chỉ lưu ảnh và results.json trong ba ngày. Không đưa dữ liệu sản xuất hoặc khóa API vào artifact.

## Kiểm tra Gemini thật theo yêu cầu

Chạy riêng sau khi cài công cụ và build. Có thể phát sinh phí API. Chỉ lệnh có đối số duy nhất `gemini` sau đường dẫn công cụ mới bật Gemini. Máy chủ PHP và worker đọc khóa từ môi trường hoặc .env. Không ghi khóa vào mã nguồn. Không chạy bài này trên CI.

Dùng ảnh [Banana-Single.jpg của Evan-Amos](https://commons.wikimedia.org/wiki/File:Banana-Single.jpg) và hồ sơ do seeder tạo. Kiểm tra SHA-256 trước khi gửi. Bài kiểm thử đối chiếu 100 g chuối với kho thực phẩm, kiểm tra nhật ký trống trước khi xác nhận, sau đó đối chiếu câu trả lời của Coach với mục tiêu 2400 kcal và 160 g đạm.

```powershell
$tools = 'D:/Codex-tmp/gym'
$env:PLAYWRIGHT_BROWSERS_PATH = "$tools/pw"
curl.exe -fsSL https://upload.wikimedia.org/wikipedia/commons/8/8a/Banana-Single.jpg -o "$tools/Banana-Single.jpg"
& "$tools/mobilepy/Scripts/python.exe" -X utf8 tests/Agents/run.py $tools gemini
```

## Giới hạn của chế độ tự động

Các kịch bản FIT90 điều khiển trực tiếp hai thư viện theo từng bước đã định. Không khởi động Claude Code, không dùng mô hình tạo hành động, không tự tạo test từ hội thoại. Nếu chọn chạy thêm persona AI, dùng môi trường staging riêng chỉ chứa dữ liệu tổng hợp, đăng nhập Claude Code và kiểm tra chi phí cùng quyền chia sẻ ảnh trước khi chạy. Trong workflow gốc mobile-agent-testers, đặt android_personas và ios_personas thành none, chọn web_personas và web_url mà runner truy cập được. Không dùng địa chỉ local của máy cá nhân trên runner từ xa.
