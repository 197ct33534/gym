# FIT90 · Phát hành, sao lưu và phục hồi

## Chuẩn bị bản phát hành

1. Tạo thư mục phiên bản mới từ mã nguồn và hai lockfile. Giữ phiên bản đang chạy để quay lui. Cần PHP 8.3+, GD, PDO MySQL, mbstring, intl, ZIP, Sodium, Composer, Node 22, MySQL 8 và Nginx. Cài bằng `composer install --no-interaction --prefer-dist --optimize-autoloader`, `composer check-platform-reqs`, `npm ci`, `npm run build`. Không đóng gói .env, public/hot hoặc dữ liệu cá nhân.
2. Chạy `php vendor/bin/pint --test` và `php artisan test` trong môi trường kiểm thử, dùng SQLite bộ nhớ hoặc MySQL fit90_test cách ly hoàn toàn. Test có thể xóa bảng. Tạo bản chạy production với `composer install --no-dev --prefer-dist --optimize-autoloader`. Cấu hình .env từ kho bí mật. Chỉ dùng `php artisan key:generate` cho cài đặt mới. Lưu APP_KEY cũ riêng để khôi phục.
3. Đặt APP_ENV=production, APP_DEBUG=false, APP_URL là URL HTTPS gốc, SESSION_SECURE_COOKIE=true, SESSION_HTTP_ONLY=true, SESSION_SAME_SITE=lax, SESSION_DRIVER=database và QUEUE_CONNECTION=database. Xác minh SMTP bằng tài khoản thử. Đặt khóa OpenAI tại server nếu bật AI. Dùng một DB riêng, múi giờ lưu UTC và utf8mb4. Cấp quyền ghi storage và bootstrap/cache cho tài khoản dịch vụ. Chia sẻ storage/app/private giữa các phiên bản, web, worker và scheduler. Cấm truy cập trực tiếp thư mục này.
4. Chỉ phục vụ thư mục public. Dùng chứng chỉ hợp lệ, chuyển HTTP sang HTTPS. Có thể dùng docker/nginx/default.conf làm mẫu cho PHP-FPM. Khi Nginx trực tiếp kết thúc TLS, bổ sung listen 443 ssl, chứng chỉ, đường dẫn root, fastcgi_pass và truyền HTTPS qua fastcgi_params. Nếu kết thúc TLS ở proxy ngoài, chỉ cho phép proxy đã xác thực truy cập upstream, bảo đảm PHP nhận đúng HTTPS và Host. Kiểm tra URL biểu mẫu, cookie Secure và redirect. Cấu hình Compose hiện chỉ bind HTTP loopback và chưa tự chạy worker hay scheduler.
5. Không cache HTML, API, Livewire hay ảnh riêng tư tại CDN. Manifest và sw.js phải tải được công khai với đúng MIME, không có chuyển hướng đăng nhập. Bố trí ứng dụng tại gốc tên miền riêng. Khi đổi nội dung offline, tăng version trong public/sw.js và đổi tên icon nếu thay hình. Không dùng chung origin với ứng dụng không liên quan.

## Chuyển phiên bản

- Trước triển khai, kiểm tra `php artisan migrate:status`, `php artisan migrate --pretend` và khả năng tương thích dữ liệu. Đưa hệ thống vào bảo trì, chặn ghi ở mọi instance, dừng scheduler, chờ worker và yêu cầu đang xử lý hoàn tất rồi dừng worker. Sao lưu theo quy trình dưới đây.
- Chạy `php artisan migrate --force` trên bản mới. Chỉ chạy `php artisan db:seed --force` khi dựng mới hoặc đã kiểm tra seeder. Tạo cache bằng `php artisan config:cache` và `php artisan view:cache` sau khi đặt biến môi trường. Chuyển đường dẫn web sang bản mới, tải lại PHP-FPM và Nginx sau khi kiểm tra cấu hình. Chạy `php artisan up` trên bản đang phục vụ.
- Giám sát `php artisan queue:work --tries=3 --timeout=55` và một scheduler duy nhất với cron `php artisan schedule:run` mỗi phút. Đặt retry_after lớn hơn timeout worker. Trên Laragon dùng `php artisan schedule:work` thay cron. Kiểm tra `php artisan schedule:list`, `php artisan queue:failed` và log đã lọc dữ liệu cá nhân.
- Kiểm tra /up, đăng nhập, xem dashboard, ảnh riêng, lịch tập, trạng thái worker, đăng xuất và thử truy cập lại. /up chỉ xác nhận ứng dụng khởi động. Xác minh DB bằng truy vấn thật của tài khoản thử.

## Sao lưu đồng bộ

Chạy từ thư mục dự án khi mọi nguồn ghi đã dừng. Dùng ổ mã hóa có ACL riêng, ngoài repo và web root. Ví dụ sau dùng PowerShell, MySQL client 8, thư mục D:/FIT90-vault đã tồn tại và client.cnf chứa thông tin kết nối trong nhóm [client]. Thay tên DB sau khi đối chiếu host và môi trường. Cấp FIT90_BACKUP_KEY qua kho bí mật cho tiến trình CLI, gồm 32 byte ngẫu nhiên mã hex 64 ký tự. Tách khóa khỏi bản sao, APP_KEY và tài khoản DB. Mất khóa sẽ không giải mã được.

~~~powershell
$vault = 'D:/FIT90-vault'
$run = Get-Date -Format yyyyMMdd-HHmmss
$dump = "$vault/$run.sql"
if (Test-Path -LiteralPath $dump) { throw 'Dump already exists' }
mysqldump "--defaults-file=$vault/client.cnf" --single-transaction --no-tablespaces --hex-blob --set-gtid-purged=OFF --skip-add-drop-table "--result-file=$dump" fit90
if ($LASTEXITCODE) { throw 'Dump failed' }
php tools/snapshot.php pack $dump storage/app/private "$vault/$run"
if ($LASTEXITCODE) { throw 'Pack failed' }
Get-FileHash "$vault/$run/fit90.enc" -Algorithm SHA256
~~~

Công cụ tạo ZIP tạm rồi mã hóa theo khối có xác thực bằng Sodium secretstream XChaCha20-Poly1305. Dự trù chỗ cho SQL, ZIP và tệp mã hóa. Ghi lại mã phiên bản ứng dụng, thời điểm, hash và số bản ghi đối chiếu. Sao chép fit90.enc tới nơi lưu độc lập có kiểm soát truy cập. Sau khi xác minh bản sao, xóa SQL tạm theo quy trình của ổ bảo mật. Nếu tiến trình bị ngắt, kiểm tra và dọn stage.zip, snapshot.part và thư mục giải mã dở. Chốt lịch lưu, thời gian phục hồi và mức mất dữ liệu cho phép trước khi chạy thật.

## Diễn tập phục hồi và rollback

Dùng máy cô lập, DB mới trống và kho private mới. Chặn SMTP, API bên ngoài, worker và scheduler. Kiểm tra hash và cấp đúng khóa. Dùng mã ứng dụng tương ứng với bản sao. Ví dụ dùng tên và đường dẫn không chứa khoảng trắng cho lệnh source của MySQL.

~~~powershell
$target = "$vault/restore-$run"
php tools/snapshot.php unpack "$vault/$run/fit90.enc" $target
if ($LASTEXITCODE) { throw 'Restore failed' }
mysql "--defaults-file=$vault/restore-client.cnf" fit90_restore -e "source $target/database.sql"
if ($LASTEXITCODE) { throw 'Import failed' }
~~~

Chỉ nhập sau khi unpack thành công. Thư mục đích phải mới. Không tiếp tục với DB nhập lỗi. Trỏ bản sao ứng dụng đến fit90_restore và đặt nội dung private đã giải mã vào storage/app/private của bản sao. Đối chiếu migrations, số dòng, tổng bữa ăn, ảnh và quyền truy cập giữa hai user. Kiểm tra hàng đợi cũ, vô hiệu phiên và token không còn phù hợp trước khi nối mạng lại. Dọn dữ liệu thử an toàn sau diễn tập.

Khi có lỗi, dừng nguồn ghi và lưu lại trạng thái lỗi. Nếu schema còn tương thích, chuyển về phiên bản trước, tạo lại cache cấu hình, tải lại PHP và kiểm tra sức khỏe. Nếu schema không tương thích, phục hồi vào DB và kho ảnh mới đã kiểm tra, đối soát phần phát sinh từ thời điểm sao lưu trước khi chuyển kết nối. Không rollback migration phá dữ liệu hoặc ghi đè DB đang chạy. Chỉ mở lại nguồn ghi sau khi kiểm tra thành công.

## Kiểm thử PWA

Dùng Chrome và playwright-core 1.66.0 trong môi trường thử. Cấp NODE_PATH tới node_modules chứa playwright-core, PWA_URL là URL HTTPS không có dấu gạch cuối, PWA_EMAIL và PWA_PASSWORD là tài khoản thử đã xác minh và có hồ sơ. Chạy `node tests/Browser/pwa.cjs`. Chỉ dùng PWA_LOCAL_SELF_SIGNED=1 với 127.0.0.1 cô lập. Tùy chọn này bỏ qua lỗi TLS trong hồ sơ Chrome tạm. Không dùng khi nghiệm thu chứng chỉ.

Trên thiết bị thật, mở qua HTTPS tin cậy, chọn Cài FIT90 khi trình duyệt hỗ trợ hoặc Thêm vào màn hình chính. Mở từ biểu tượng, kiểm tra chế độ standalone. Tắt mạng khi đang nhập, xác minh không có thông báo lưu thành công. Tải lại để xem trang ngoại tuyến. Bật mạng, đăng xuất, thử Quay lại, tab thứ hai và mở ứng dụng khi mất mạng. Không được hiển thị dữ liệu cũ. Xác nhận trên cả Android và iOS trước phát hành.
