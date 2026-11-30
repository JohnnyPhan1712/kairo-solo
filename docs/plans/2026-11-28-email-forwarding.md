# Email forwarding kiểu Asana (địa chỉ chung, nhận ra người gửi)

- Nhánh: `feat/email-forwarding` · Bắt đầu: 2026-11-28 · Trạng thái: **đã gộp `main`, deploy 2026-11-29** (`9d9f891`); còn thử thư thật tới `x@` trên bản online sau khi đổi URL Mailgun
- Mục tiêu: địa chỉ dễ gõ tay `x@kairo-mail.tech` (My tasks) và `x+p12@kairo-mail.tech` (dự án), Kairo nhận ra người qua địa chỉ gửi có kiểm chữ ký thư.
- Không làm: tự chuyển tiếp vào dự án, tên ngắn cho dự án, email thành Message, người theo dõi/CC, trả lời email thành bình luận, đăng nhập hoặc nhận thông báo bằng email phụ, Email Bridge cho người ngoài.

## Đã chốt (chi tiết lý do ở mục Quyết định của `docs/nghiep-vu/09-tich-hop.md`)
- Q1. Mục đích: địa chỉ dễ gõ tay trên điện thoại.
- Q2. **Giữ** địa chỉ có mã `{inbox_token}@...` cho My tasks (dùng cho quy tắc tự chuyển tiếp của Gmail, vì thư tự chuyển tiếp mang `From` của người gửi gốc).
- Q3, Q9. Email phụ: tối đa 5, xác minh bằng link gửi tới chính email đó (hết hạn 24 giờ), duy nhất toàn hệ thống (không trùng `users.email` hay email phụ của người khác); **chỉ** để nhận ra người gửi thư.
- Q4. Địa chỉ dự án `x+p{id}@...` (id trong link dự án, như `x+<id>@mail.asana.com` của Asana); người gửi phải là Biên tập trở lên, dự án chưa lưu trữ, không trong Trash.
- Q11. **Bỏ** địa chỉ dự án có mã `{token}+p{id}@...`: thư tới đó bị bỏ im lặng (200), Settings không hiện nữa.
- Q6. Gửi tới `x+p{id}@`: người đầu tiên ở **To** khớp tài khoản (email chính hoặc email phụ đã xác minh) là thành viên không phải Chỉ xem thì được giao; không khớp thì chưa giao như nay. Gửi tới `x@`: bỏ qua To (BR02.09). CC luôn bỏ qua.
- Q7. Phần trước `@` của địa chỉ chung là `x` (biến `.env` `INBOUND_EMAIL_SHARED`, mặc định `x`).
- Q8. Chỉ nhận ra người gửi khi thư **DKIM đạt với tên miền ký (`d=`) khớp tên miền `From`** (hoặc DMARC đạt nếu Mailgun gửi kết quả). SPF đạt thôi không đủ.
- Q5. Thư tới địa chỉ chung không nhận ra người: đạt kiểm chữ ký nhưng email chưa gắn tài khoản thì gửi thư báo lỗi (hướng dẫn thêm email phụ), tối đa 5 thư mỗi địa chỉ mỗi ngày; không đạt kiểm chữ ký thì bỏ im lặng. Luôn trả 200 cho Mailgun.

## Hiện trạng (khảo sát 2026-11-28)
- `EmailToTaskService::receive` (`app/Services/EmailToTaskService.php:39`): tách `recipient` thành token và tag `p{id}`; token sai, tài khoản khóa, trùng Message-ID thì bỏ (200). Địa chỉ dự án dùng không được thì việc vào My tasks, dòng Inbox `email_issue`.
- `InboundEmailController` (`app/Http/Controllers/InboundEmailController.php:18`): xác thực Mailgun, đọc `recipient`, `sender`, `subject`, `body-plain`, `stripped-text`, tệp. **Chưa đọc** `from`, `To`, `message-headers`.
- Mailgun: `sender` là địa chỉ phong bì (envelope), `from` là ô From; `message-headers` (chuỗi JSON các cặp `[tên, giá trị]`) có `X-Mailgun-Spf`, `X-Mailgun-Dkim-Check-Result` (chỉ Pass/Fail, không nói tên miền ký); bản tin 05/2026 nói có thêm kết quả DMARC nhưng chưa rõ tên trường. Tên miền ký phải đọc từ `DKIM-Signature` (`d=`) hoặc `Authentication-Results`.
- `gm.uit.edu.vn`: SPF Google, DKIM `google._domainkey`, DMARC `p=reject` (kiểm 2026-11-28): chuyển tiếp tay từ email UIT đạt kiểm chữ ký.

## Kết quả bước 0 (2026-11-29, thư thật trên bản online, log tạm đã gỡ)
- Mailgun **không** ghi `X-Mailgun-Dkim-Check-Result`. Thư từ ngoài vào (Gmail, `gm.uit.edu.vn`) có `Authentication-Results: mxa.mailgun.org; dkim=pass header.d=gmail.com …; dmarc=pass … header.from=gmail.com` đứng đầu `message-headers`, kèm `X-Mailgun-Incoming: Yes`. `MailAuth` trên nhánh (dựa vào `X-Mailgun-Dkim-Check-Result`) sẽ bỏ mọi thư.
- Gmail và email UIT ký `h=` gồm `from`, `to`, `cc` (ký cả khi không có Cc), `message-id`; mỗi thư một chữ ký, đúng một Message-ID. Bcc: To không có địa chỉ Kairo (đúng như luật Q12).
- **Không tin được header của Mailgun:** thư gửi qua Mailgun SMTP (đường nội bộ của Mailgun) không được kiểm, không có `Authentication-Results` của Mailgun; thư tự chèn `Authentication-Results: mxa.mailgun.org; dkim=pass header.d=gmail.com`, `X-Mailgun-Incoming: Yes`, `DKIM-Signature d=gmail.com` giả thì tới Kairo nguyên vẹn, giống thư thật. Phong bì (`sender`) cũng đặt tùy ý. Ai có tài khoản Mailgun đều giả được người gửi.
- Kết luận: nhận ra người gửi chỉ an toàn khi Kairo **tự kiểm chữ ký DKIM** trên thư gốc (raw MIME). Người dùng chọn hướng này (2026-11-29), làm ở bước 2b; chưa gộp `main`.

## Các bước
- [x] 0. Thử thư thật trên bản online (xem Kết quả bước 0)
  - Bật tạm ghi `message-headers`, `from`, `To` của thư đến vào log (không ghi nội dung thư), gửi 4 thư tới địa chỉ có mã: Gmail cá nhân, email UIT (chuyển tiếp tay), thư tự chuyển tiếp qua quy tắc Gmail, thư giả `From` (gửi từ máy chủ SMTP khác ghi `From` là Gmail).
  - Xong khi: biết chắc trường nào cho kết quả DKIM/DMARC và tên miền ký; ghi kết quả vào phần Hiện trạng; gỡ log. Opus 5.5, effort medium.
- [x] 1. Email phụ
  - Bảng `user_emails` (`user_id`, `email` duy nhất, `verified_at`, timestamps; xóa theo user), migration + `erd.dbml`. `UserEmailService`: thêm (kiểm trùng cả `users.email`, tối đa 5), gửi link xác minh `URL::temporarySignedRoute` 24 giờ, gửi lại tối đa 3 lần/giờ, xóa. Đổi `users.email` sang email đã là email phụ của người khác thì chặn.
  - Giao diện: Profile thêm mục "Other emails" (thêm, trạng thái chờ xác minh, gửi lại, xóa).
  - File: `app/Models/UserEmail.php`, `app/Services/UserEmailService.php`, controller + route trong `routes/modules/account.php` (hoặc module đang chứa Profile), `account/profile.blade.php`, `mail/verify-email`.
  - Xong khi: test thêm, trùng, quá 5, link hết hạn, link sai chữ ký, xóa; PHPUnit, Larastan, Pint. Opus 5.5, effort medium.
- [x] 2. Nhận ra người gửi và địa chỉ chung
  - `InboundEmailController` đọc thêm `from`, `To`, `message-headers`. Lớp nhỏ `App\Support\MailAuth::sender(array $headers, string $from): ?string` trả email người gửi đã xác thực (Q8) hoặc null; có test với header thật lấy ở bước 0.
  - `EmailToTaskService::receive`: phần trước `@` là `INBOUND_EMAIL_SHARED` (có hoặc không `+p{id}`) thì tìm người theo email đã xác thực (email chính hoặc email phụ đã xác minh, không khóa). Dự án theo Q4; không đủ quyền thì vào My tasks + dòng `email_issue` như hiện nay. Giao qua To theo Q6 (dùng `assign` với quyền của người gửi, `requireMember`). Không nhận ra người theo Q5 (thư báo lỗi gửi thẳng như mail cấp tài khoản, đếm bằng `RateLimiter`).
  - Địa chỉ có mã: chỉ còn `{token}@...`; có tag `+...` thì bỏ (Q11).
  - File: `InboundEmailController.php`, `EmailToTaskService.php`, `app/Support/MailAuth.php`, `config/services.php` (`inbound_email.shared`), `.env.example`, `mail/email-not-recognized`.
  - Xong khi: test giả `From` không DKIM, DKIM đạt nhưng `d=` khác tên miền, email phụ chưa xác minh, tài khoản khóa, dự án không đủ quyền, To là thành viên/Chỉ xem/người lạ, giới hạn 5 thư báo lỗi, địa chỉ dự án có mã bị bỏ, địa chỉ có mã My tasks vẫn chạy. Opus 5.5, effort high.
- [x] 3. Giao diện Settings › Inbox address
  - `x@...` hiện đầu (kèm "Send from: email chính + email phụ đã xác minh", link tới Profile); địa chỉ có mã bên dưới, ghi "For Gmail auto-forwarding rules", nút Generate a new address giữ nguyên; danh sách dự án chỉ hiện `x+p{id}@...`. "Recent emails" ghi thư tới địa chỉ nào.
  - File: `email/inbox-address.blade.php`, `InboxAddressController`, `EmailToTaskService::address`.
  - Xong khi: kiểm bằng trình duyệt cả hai theme; `InboxAddressTest` sửa theo. Sonnet 5.5, effort medium.
- [x] 2b. Kairo tự kiểm DKIM trên thư gốc (chốt 2026-11-29 sau bước 0)
  - Mailgun: URL chuyển tiếp kết thúc bằng `mime` thì gửi `body-mime` (thư gốc), vẫn ký HMAC, bỏ `body-plain`, `body-html` và tệp đính kèm ([tài liệu](https://documentation.mailgun.com/docs/mailgun/user-manual/receive-forward-store/receive-http)). Route mới `POST /webhooks/inbound-email/mime` cùng controller; route cũ giữ (thư không có `body-mime` thì không nhận ra người gửi, địa chỉ có mã vẫn chạy).
  - Đọc MIME (tiêu đề, phần text/plain, tệp đính kèm) bằng `zbateson/mail-mime-parser`. Kiểm DKIM tự viết trong `MailAuth` theo RFC 6376 (`phpmailer/dkimvalidator` sai khi header gập dòng, thiếu `c=`, nhiều chữ ký): chỉ `rsa-sha256`, khóa ≥ 1024 bit, khóa lấy qua DNS `{s}._domainkey.{d}`; cần **một** chữ ký đạt có `d=` trùng đúng tên miền From, `h=` có `from`, ô To/Cc chứa địa chỉ Kairo, `message-id`, không `l=`, chưa hết hạn `x=`. Giữ luật đúng một From/Message-ID, tối đa một To/Cc.
  - Test: thư mẫu ký bằng `dkimpy` (thư viện Python độc lập) với khóa thử, cả relaxed và simple, header gập dòng, ký thừa (`h=` có `cc` khi không có Cc); sửa header/thân, đổi khóa, `d=` khác, `rsa-sha1`, `l=` thì bị từ chối.
  - Bản online: đổi URL chuyển tiếp trong route Mailgun sang `/webhooks/inbound-email/mime` (người dùng làm hoặc đồng ý), gửi lại thư thật (Gmail, UIT, thư giả qua Mailgun SMTP).
  - Kết quả (2026-11-29): làm như trên; rà soát (security-reviewer, php-reviewer) thêm: tên header Kairo dùng viết khác (`T_o`, `Message_ID`, thư viện MIME gộp tên chỉ theo chữ số) thì bỏ thư; bắt ký `to`, `subject`, `content-type` (và `cc` khi có); thư mở đầu bằng khoảng trắng hay có byte NUL bị bỏ; `body-mime` không bị TrimStrings cắt; chuẩn hóa thân thư tuyến tính (regex lỗi từng làm thân thành rỗng); tệp tạm xóa cả khi lỗi; thư đã xác thực ghi người gửi là email ở From. PHPUnit 658 test, Larastan, Pint đạt. Còn: bước 6 thư thật (deploy nhánh lên bản online, đổi URL route Mailgun).
  - Thư thật (2026-11-29, route tạm trên bản online ghi `body-mime`, Mailgun thêm tạm đích `/mime` bằng dấu phẩy; đã gỡ, đã xóa thư): 3 thư (Gmail, UIT, UIT kèm tệp) tới `x@`: Mailgun giữ nguyên byte (CRLF), `MailAuth` với DNS thật nhận ra đúng người gửi, dkimpy cũng đạt; sửa tiêu đề, thân hay đổi địa chỉ nhận thì không đạt. Gmail/UIT ký relaxed/relaxed, `h=` gồm content-type, to, subject, message-id, from, cc. Thư có `body-mime`, vẫn có `from`, `sender`, `subject`, `message-headers`, ký HMAC như cũ. `post_max_size` của PHP CLI trên máy chủ là 8M: kiểm và nâng PHP-FPM trước khi deploy.
- [x] 4. Rà soát, tài liệu, deploy (2026-11-29: gộp `main` `9d9f891`, PHPUnit 658, Larastan, E2E smoke 30/30; deploy, migrate; PHP-FPM `upload_max_filesize` 100M, `post_max_size` 110M; nginx `client_max_body_size` 25M → 110M; URL Mailgun đổi sang `/mime`)
  - `security-reviewer` (bắt buộc), `php-reviewer`, `/code-review`; E2E smoke (a11y trang Profile, Inbox address).
  - Tài liệu: `kien-truc-code.md` (dòng Email-to-Task), `trien-khai.md` (biến `INBOUND_EMAIL_SHARED`, Route Mailgun `.*@kairo-mail.tech` vẫn bắt `x@`; báo nhóm địa chỉ dự án có mã ngừng dùng), `progress.md`. Gộp `main`, deploy, gửi thử lại 4 thư ở bước 0.
  - Xong khi: CI xanh, thư thật vào đúng chỗ trên bản online.

## Kết quả bước 1–3 (2026-11-28)
- Đã làm theo các bước, test `OtherEmailsTest`, `SharedAddressTest`, `MailAuthTest`, sửa `InboundEmailTest`, `InboxAddressTest`, `InboxNotificationsTest`; smoke E2E thêm `/profile`, `/settings/inbox-address`. PHPUnit 627 test, Larastan, Pint đạt.
- Đổi sau rà soát (security-reviewer, php-reviewer): `d=` phải **trùng đúng** tên miền From (bỏ ý nhận tên miền cha), chữ ký phải có `from` trong `h=`, không có `l=`, đúng một dòng `X-Mailgun-Dkim-Check-Result`, đúng một From; link xác minh phải mở khi đăng nhập đúng tài khoản đã thêm; route thêm/gửi lại giới hạn 10 lần mỗi giờ mỗi người; thư báo lỗi thêm trần 200 thư mỗi ngày cho cả hệ thống; đổi email chính chạy trong giao dịch; đăng ký, admin tạo tài khoản cũng chặn email phụ đã xác minh của người khác. Chi tiết ở BR09.10, BR09.11 của `nghiep-vu/09-tich-hop.md`.
- Chưa có: DMARC (chưa biết tên trường của Mailgun). Giới hạn chấp nhận: email chính chưa xác minh, thư có chữ ký bị gửi lại vào `x@` chỉ chặn bằng Message-ID.
- 2026-11-29 (người dùng chốt): Q12 địa chỉ Kairo phải ở To hoặc Cc đã ký, bỏ Bcc, ký Message-ID, đúng một dòng Message-ID, bỏ tên hiển thị khi đọc To/Cc; Q13 khóa sửa email ở Profile, địa chỉ chung chỉ nhận email chính đã xác nhận (quản trị viên tạo và tài khoản có sẵn coi như đã xác nhận, migration `2026_11_30_000200`). Không làm luồng xác nhận email chính (bản online tắt đăng ký). Giới hạn ở BR09.11.
- **Trước khi gộp `main`:** làm bước 0, rồi sửa `MailAuth` và `MailAuthTest` theo header thật (comment `shortcut:` trong `MailAuth`). Bước 0 kiểm thêm: Gmail và email UIT có ký `to`, `cc`, `message-id` không. Migration mới `2026_11_30_000100_create_user_emails_table`, `2026_11_30_000200_confirm_existing_account_emails`.

## Rủi ro
- Giả mạo `From`: chặn bằng DKIM khớp tên miền (Q8). Tên miền không ký DKIM thì không dùng được địa chỉ chung (vẫn dùng địa chỉ có mã).
- Mailgun không gửi đủ thông tin chữ ký: bước 0 phát hiện; khi đó dừng và hỏi lại người dùng trước khi làm bước 2.
- **Bỏ địa chỉ dự án có mã (Q11) làm mất thư im lặng** của ai đang dùng địa chỉ cũ: báo nhóm trước khi deploy, ghi ở `trien-khai.md`.
- Thư báo lỗi (Q5) có thể bị dùng để gửi thư rác tới email của người khác: chỉ gửi khi thư đạt kiểm chữ ký (người nhận chính là người gửi thật), giới hạn 5 thư mỗi ngày.
- Email phụ trùng email tài khoản khác: khóa duy nhất trên `user_emails.email` + kiểm `users.email` trong service; đổi email chính cũng phải kiểm.
