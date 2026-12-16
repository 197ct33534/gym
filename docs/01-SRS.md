# FIT90 · Đặc tả yêu cầu phần mềm
Bản đề xuất 0.1 · 15/12/2026 · [Kiến trúc](02-Architecture.md) · [Dữ liệu](03-ERD.md) · [Kế hoạch](04-Sprints.md)

## Mục tiêu và phạm vi
Người dùng cá nhân cần biết hôm nay còn bao nhiêu kcal và protein, buổi tập kế tiếp là gì và các số đo thay đổi ra sao. Mỗi tài khoản có không gian riêng. MVP bao gồm F01–F06 và F08. Các chức năng còn lại phát hành sau khi kiểm thử luồng nhập liệu. Chưa tích hợp đồng hồ, thanh toán, mạng xã hội hay chẩn đoán y khoa.

## Thiết lập lần đầu
Nam, 25–30 tuổi, cao 180 cm, làm văn phòng, 120 kg hướng đến 90 kg, 5 buổi/tuần, 3 bữa chính, không giới hạn ngân sách. Hiển thị các gợi ý này để người dùng xác nhận. Hỏi tuổi cụ thể và mức vận động thực tế. Đề xuất Asia/Ho_Chi_Minh, tuần bắt đầu thứ Hai. Không tự tạo lần cân.
Mục tiêu ban đầu 2300–2500 kcal và 150–170 g protein mỗi ngày. Đề xuất dùng trung điểm 2400 kcal và 160 g cho phép tính còn lại, hiển thị cả khoảng. Carb và fat vẫn cộng thực tế khi chưa đặt mục tiêu. Mọi mục tiêu có thể sửa và xem lại theo ngày hiệu lực.

## Chức năng và điều kiện chấp nhận
| ID | Luồng sử dụng | Kết quả kiểm chứng |
|---|---|---|
| F01 | Đăng ký, xác minh email, đăng nhập, quên mật khẩu, đăng xuất | Email duy nhất, liên kết đặt lại hết hạn, phiên cũ mất quyền sau đăng xuất |
| F02 | Xác nhận hồ sơ, múi giờ, cân đầu và đích, sửa mục tiêu | Không chấp nhận số âm hoặc khoảng đảo ngược. Sửa từ ngày mai giữ nguyên tổng và đích hôm nay |
| F03 | Mở tổng quan, đổi ngày, chọn thêm món, ghi cân hoặc bắt đầu tập | Thấy số cân gần nhất kèm ngày, tiến độ, kcal, P/C/F, ba bữa và lịch. Sửa món cập nhật tổng ngay |
| F04 | Tra cứu kho chung và món riêng, tạo khẩu phần, đánh dấu yêu thích | Tìm theo tên tiếng Việt, hiển thị nguồn, trạng thái sống/chín và đơn vị. Món riêng chỉ chủ sở hữu thấy |
| F05 | Chọn sáng/trưa/tối, thêm nhiều món, định lượng, ảnh tùy chọn, sửa hoặc xóa | 150 g tính bằng 1,5 lần giá trị trên 100 g. Đổi dữ liệu danh mục không làm đổi lịch sử. Gửi lặp không nhân đôi |
| F06 | Ghi cân và/hoặc vòng bụng, chỉnh ngày, xem 7/30/90 ngày | Hai chuỗi có đơn vị riêng, ngày thiếu để trống, không suy ra vòng bụng từ cân |
| F07 | Gửi ảnh để nhận diện, trả lời câu hỏi về lượng ăn và cách chế biến, xem lại | Có khoảng kcal và từng macro, nhãn ước tính và giá trị được chọn. Hủy hoặc lỗi không tạo món. Chỉ ghi sau xác nhận |
| F08 | Lập lịch 5 buổi, thay đổi ngày nghỉ, bắt đầu, ghi từng hiệp, tiếp tục và kết thúc | Lưu bài, số hiệp, reps, kg, giây nghỉ thực tế, xem lịch sử kể cả sau sửa lịch. Buổi dang dở không tính hoàn thành |
| F09 | Tạo thực đơn 7 ngày × 3 bữa, đổi nguyên liệu, xem tổng và danh sách mua | Gom theo nguyên liệu và đơn vị tương thích. Chỉ chuyển sang nhật ký khi xác nhận đã ăn và lượng thực tế |
| F10 | Hỏi Coach về bữa còn lại hoặc lịch tập, xem và xóa hội thoại | Dẫn ngày và số liệu đã ghi, nêu dữ liệu thiếu. Gợi ý định lượng từ kho có nguồn, không tự ghi hoặc đổi chỉ tiêu |
| F11 | Thêm nước từng lần, nhập giờ ngủ, phút vận động | Sửa/xóa cập nhật tổng. Trạng thái tập lấy từ buổi đã kết thúc, phân biệt ngày nghỉ |
| F12 | Chọn tuần hoặc tháng theo lịch địa phương | Thấy độ phủ dữ liệu, trung bình dinh dưỡng, thay đổi cân/vòng bụng, số buổi và thói quen. So với kỳ trước cùng loại nếu đủ dữ liệu |

## Quy tắc tính và ngoại lệ
- Tổng ngày cộng các dòng đã lưu chưa xóa. Phần còn lại bằng đích trừ tổng. Nếu âm hiển thị mức vượt. Khoảng đạt xét cả hai biên. Tổng có món ước tính luôn kèm nhãn.
- Tiến độ giảm cân = (cân đầu − cân mới nhất đến ngày xem) / (cân đầu − cân đích) × 100%. Chỉ giới hạn thanh vẽ trong 0–100%. Thiếu cân hoặc đích không thấp hơn cân đầu thì chỉ hiện chênh lệch có nghĩa.
- Báo cáo dùng ngày có ghi nhận riêng từng chỉ số. Chênh lệch lấy lần cuối trừ lần đầu trong kỳ khi có ít nhất hai điểm. Không diễn giải ngày chưa nhập là nhịn ăn. So mục tiêu đúng phiên bản của ngày đó.
- Mất kết nối báo chưa lưu, cho thử lại. Khi AI không khả dụng vẫn nhập thủ công. Ảnh và hội thoại chỉ gửi ra ngoài sau thông báo và đồng ý.

## Chất lượng đề xuất
Kiểm tra ở 360, 390, 768 và 1440 px, không cuộn ngang toàn trang. Vùng chạm tối thiểu 44 px, có focus bàn phím, nhãn số thay cho chỉ báo chỉ dùng màu, bảng thay thế biểu đồ. Mục tiêu p95 phản hồi dashboard dưới 1 giây trên môi trường thử có 365 ngày × 3 bữa × 5 món, đo 100 lần sau làm nóng, loại trừ AI. Yêu cầu kiểm thử phân quyền hai tài khoản, CSRF, lỗi mạng, khôi phục sao lưu trước phát hành.
