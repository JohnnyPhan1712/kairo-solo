# Ghi chú khảo sát Kanboard (nhận email thành việc)

Nguồn: đọc mã nguồn, clone nông, chỉ đọc, không cài, không chạy, không gửi email thử, ngày 2026-10-18:

- `github.com/kanboard/plugin-mailgun` (`Plugin.php` ghi phiên bản 1.0.11) và `github.com/kanboard/plugin-sendgrid` (phiên bản 1.0.8). Cả hai lần cập nhật cuối ngày 2020-04-04.
- Phần lõi `github.com/kanboard/kanboard` (commit `ec3398d` ngày 2026-10-12): `app/Controller/BaseController.php`, `app/Helper/MailHelper.php`, `app/Model/ProjectModel.php`, `app/Model/UserModel.php`, `app/Model/ProjectPermissionModel.php`.

Tệp `Controller/Webhook.php` nêu trong bản khảo sát ban đầu không tồn tại; mã thật nằm ở `Controller/WebhookController.php` (rất ngắn) và `EmailHandler.php` (xử lý chính). Chỉ có ghi chú, không có ảnh trong thư mục này.

## Luồng nhận email (cả hai plugin)

- **Điểm vào:** route `/mailgun/handler/:token` gọi `WebhookController::receiver()`; `Plugin.php` đăng ký cho `Role::APP_PUBLIC`, tức không cần đăng nhập. Trang Settings › Integrations hiện URL webhook có kèm token.
- **Xác thực:** `checkWebhookToken()` ở lõi so `hash_equals(webhook_token đã cấu hình, token trong URL)`; sai thì ném ngoại lệ 403. Hai plugin **không đọc** các trường `timestamp`, `token`, `signature` mà Mailgun gửi kèm, nên không có kiểm tra chữ ký và không chống phát lại. SendGrid cũng chỉ dựa vào token này.
- **Trả lời:** văn bản `PARSED` hoặc `IGNORED`, mã 200; không phân biệt các lý do bỏ qua.
- **Trường bắt buộc:** Mailgun cần `sender`, `subject`, `recipient`; SendGrid cần `envelope` (chuỗi JSON có `from` và `to[]`) và `subject`, chỉ dùng `to[0]` làm người nhận. **Email không có tiêu đề bị bỏ qua** (`empty($payload['subject'])`).
- **Chọn dự án:** `ProjectModel::getByEmail(recipient)` so khớp đúng cột `projects.email`. Mỗi dự án tự đặt một địa chỉ email trong "Edit project"; phía Mailgun tạo route "Match recipient" cho địa chỉ đó với hành động chuyển tiếp tới URL webhook.
- **Chọn người dùng:** `UserModel::getByEmail(sender)`, khớp với email trong hồ sơ. Mailgun (1.0.11) có thêm tùy chọn "catch-all" cho từng dự án để gán người gửi lạ cho một người dùng chỉ định; để trống thì bỏ qua. SendGrid bỏ qua người gửi lạ.
- **Kiểm tra quyền:** `isAssignable`: người dùng phải đang hoạt động (`isActive`) và có vai trò trong dự án khác Viewer; nếu không thì bỏ qua, không thông báo.
- **Ánh xạ nội dung:**
  - Tiêu đề: `subject` đã lọc "RE: ", "FW: ", "Fwd: " (`str_ireplace`, ở mọi vị trí, không phân biệt hoa thường).
  - Mô tả: HTML đổi sang Markdown (bỏ các nút `meta script style link img span`). Mailgun ưu tiên `stripped-html` (bản đã bỏ phần trích dẫn do Mailgun cung cấp), không có thì `body-plain`; SendGrid dùng `html`, không có thì `text`.
  - Người tạo: người gửi (Mailgun đặt thêm người phụ trách là người gửi). Việc rơi vào swimlane hoạt động đầu tiên của dự án (`getFirstActiveSwimlane`); payload tạo việc không chỉ định cột nên lõi tự chọn mặc định (chưa đọc lõi để xác nhận cột nào).
  - Thân email gốc được lưu thêm thành tệp đính kèm `Email.html` hoặc `Email.txt`.
  - Tệp đính kèm: Mailgun đọc `attachment-count` và `attachment-N`, SendGrid đọc `attachments` và `attachmentN`; lỗi một tệp chỉ ghi log, việc vẫn được tạo.
- **Chống trùng:** không thấy kiểm tra `Message-Id` hay bản ghi email đã xử lý trong mã hai plugin; việc gửi lại cùng request sẽ tạo việc mới.
- **Test** (`Test/EmailHandlerTest.php`): kiểm người gửi lạ, dự án không tồn tại, không phải thành viên đều trả `false`; payload `{sender, subject, recipient, stripped-html}` cho mô tả `**boo**`; "RE: Test" và "FW: Test" đều thành "Test". Không có test trùng lặp.
- **Cấu hình phía dịch vụ email:** Mailgun, tạo route khớp địa chỉ dự án rồi chuyển tới URL webhook; SendGrid, một (sub)domain có bản ghi MX trỏ `mx.sendgrid.net` và khai báo URL webhook trong Inbound Parse.

## Đối chiếu Asana (chỉ đọc tài liệu, chưa xem giao diện)

- Nguồn chính thức đọc được: blog `https://asana.com/resources/asana-email-tips` (đọc 2026-10-18). Nội dung liên quan: "Forward any email to x@mail.asana.com"; "It'll appear directly in your my tasks"; "Your subject line will turn into the task name, while the body of the email will become the task description"; việc được tạo trong workspace gắn với địa chỉ email của người gửi. Trang **không** nêu: xử lý tệp đính kèm, hạn chế người gửi, CC.
- Trang không giải thích `x` là địa chỉ cố định hay chỗ giữ chỗ. Việc tạo trong workspace "gắn với địa chỉ email của bạn" và các bài diễn đàn (xem dưới) cho thấy Asana nhận diện người dùng qua **email người gửi** trên một địa chỉ nhận chung, không qua địa chỉ nhận riêng của từng người. Đây là suy luận từ tài liệu, chưa kiểm chứng bằng giao diện.
- Link `https://help.asana.com/s/article/turning-emails-into-asana-tasks` trong bản khảo sát ban đầu hiện trả 404.
- Diễn đàn cộng đồng Asana (không phải nguồn chính thức, **chưa kiểm chứng**): địa chỉ cho dự án dạng `x+<projectID>@mail.asana.com`; tệp đính kèm được giữ; gửi từ địa chỉ không khớp hồ sơ thì không tạo được việc.
- Giao diện (xem trực tiếp 2026-10-18, ảnh `../asana/39-project-emails.png`, địa chỉ đã làm mờ): Customize › Emails của dự án có mục "Add tasks via email: To add new tasks to this project, send emails to the address provided", địa chỉ dạng `x+<mã dự án>@mail.asana.com` kèm nút Copy; hai tùy chọn "Send recipients task updates automatically" và "Add members as task collaborators"; phần Advanced có "Manage email forwarding" và "Automate email replies" (chưa mở). Vậy phần `x` cố định và chung, dự án phân biệt bằng mã số trong địa chỉ; Asana không dùng token bí mật riêng cho từng người dùng. Chưa thử gửi email thật nên chưa biết cách xử lý người gửi không thuộc dự án và tệp đính kèm.
