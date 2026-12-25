# Cập nhật CSDL chatbot

Hai migration trong `database/migrations/` cần được chạy **một lần, theo thứ tự tên file**, trên CSDL hiện có:

1. `20261224_chat_reservations.sql`
2. `20261224_claim_verification_owner.sql`

Chúng bổ sung bảng lưu liên kết đơn với chat và nhật ký xử lý; không chạy lại file `database/restaurant_db.sql` trên CSDL đang sử dụng vì file đó xóa và tạo lại database. Docker Compose tự chạy hai migration sau file CSDL gốc khi khởi tạo một volume mới. Volume đã tồn tại cần áp dụng migration thủ công một lần.

Kiểm thử nghiệp vụ với `docker compose exec -T web php tests/chat_workflow_test.php`. Bài kiểm thử tự tạo rồi xóa một database tạm có tên bắt đầu bằng `chat_workflow_test_`; không sử dụng email thật hay ghi vào các đơn đang hoạt động.

Kiểm thử chatbot dự phòng bằng `docker compose exec -T web php tests/chat_fallback_test.php` và `docker compose exec -T web php tests/chat_fallback_api_test.php`. Bài thử API dùng bản fixture và nhà cung cấp giả trong thư mục tạm, không thay đổi API key hay gọi Gemini thật.

Khi thiếu khóa hoặc Gemini lỗi/không trả lời, chatbot lưu câu trả lời dự phòng như một tin bot và trả lời theo dữ liệu hiện có (giờ, địa chỉ, thực đơn, khuyến mãi); thông tin chưa biết được chuyển cho nhân viên. Quy tắc lưu lịch sử: tin khách đã được API chấp nhận, phản hồi bot thành công, thông báo dự phòng và phản hồi nhân viên được lưu vào `chat_messages`. Lỗi xác thực/CSRF, mã OTP, lỗi kiểm tra dữ liệu tại biểu mẫu và lỗi kỹ thuật chi tiết không được ghi vào hội thoại; lỗi mất mạng phía trình duyệt hoặc CSDL không khả dụng không thể được server lưu. Không lưu API key hay mã xác minh vào lịch sử chat.

Mã nhận đơn được tạo và QR được vẽ cục bộ trong trình duyệt; khách có thể tải ảnh QR và cần lưu ngay khi tạo đơn. Khách vãng lai phải cung cấp email hợp lệ khi đặt bàn; các đơn cũ không có email cần nhờ nhân viên hỗ trợ. Xác minh nhận đơn cần cấu hình SMTP thật; mã xác minh không được ghi vào `logs/mail.log`. Ảnh QR được đọc tại thiết bị bằng jsQR (Apache-2.0) và không phụ thuộc `BarcodeDetector`; chỉ mã được đọc mới gửi về API của nhà hàng. Nếu không đọc được, khách có thể chọn ảnh khác hoặc liên hệ nhân viên.

Giờ nhận đặt bàn được kiểm tra theo `contact.hours` với định dạng `HH:MM - HH:MM`, dùng múi giờ Việt Nam. Giờ mở cửa được phép; giờ đóng cửa không được phép. Chuỗi cấu hình không hợp lệ sẽ chặn tạo đơn và yêu cầu khách liên hệ nhà hàng. Bản nháp có phiên bản riêng; sau khi khách gửi tin nhắn mới, bản nháp cũ phải được kiểm tra/cập nhật trước khi xác nhận.

Thông tin khách đang cung cấp được giữ theo phiên chat trong PHP session; đây chưa phải đơn đặt bàn. Server kiểm tra sức chứa và lịch thực tế khi đã có số khách cùng thời gian. Kết quả kiểm tra chỉ phản ánh thời điểm hỏi, chưa giữ bàn; khi khách xác nhận, hệ thống kiểm tra lại trong giao dịch trước khi tạo đơn.

Các câu hỏi nối tiếp về bàn được đối chiếu với trạng thái đang thu thập; nếu phiên cũ chưa có trạng thái, hệ thống thử khôi phục từ lượt khách gần nhất có thông tin đặt bàn, bỏ qua các câu hỏi nối tiếp thuần túy và dừng khi gặp chủ đề khác. Hệ thống không dùng câu trả lời của mô hình làm căn cứ. Khi thiếu hoặc mơ hồ số khách/ngày giờ, chatbot cần hỏi lại thay vì tự khẳng định đã kiểm tra.
