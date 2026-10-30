# Tiến độ (Active Thread)

Cập nhật lần cuối: 2026-10-30 (phiên Thông báo)

## Đang ở đâu
- Giai đoạn 1–3 xong (tài liệu, thiết kế, mockup 19 màn đã duyệt). **Đang ở giai đoạn 4 (code).**
- Bộ nhớ dùng chung Claude Code và Antigravity: quy tắc ở `AGENTS.md`, `CLAUDE.md` chỉ là cầu nối (2026-10-29). Lần đầu mở bằng Antigravity: hỏi thử quy tắc dự án để chắc nó đã nạp `AGENTS.md`.
- **Trước khi code tiếp: đọc `docs/notes/kien-truc-code.md`** (cách trang thật dùng lại mockup, quy ước audit/hạn/API, bản đồ file, cách kiểm tra, lỗi đã gặp).
- Đã xong ở giai đoạn 4 (mỗi bước một commit, 195/195 test đạt):
  1. Tầng dữ liệu: migration 19 bảng theo `erd.dbml` (CHECK, cột sinh `owner_flag`), model, seeder 4 tài khoản demo
  2. Audit trail phía máy chủ + kiểm tra đối nghịch: ghi nhật ký, gộp 5 phút, lô, Undo, Restore value, History, Activity (JSON), Trash (JSON), dọn Trash 30 ngày
  3. Tài khoản UC01–UC03 (BR31): đăng nhập, đăng ký, quên mật khẩu, Profile
  4. Việc + Inbox UC04–UC10: `TaskService`, trang Inbox thật
  5. My tasks UC11–UC12: dùng lại view mockup, đồng bộ về API, tab lưu `PUT /views`
  6. Section, field UC13–UC14, có Undo
  7. Dự án UC15, UC17: danh sách Projects, trang dự án, lưu trữ, xóa, gắn sao
  8. Thành viên, lời mời UC16, UC39: hộp Share, invite link, trang `/invitations/{token}`
  9. Bình luận việc UC18: `CommentService`/`CommentPolicy`, panel nạp bình luận khi mở việc, sửa, xóa có Undo, `mentions` là id thành viên
  10. Messages UC19: tab Messages thật (message nằm trong `taskState.messages` của trang dự án), gửi, trả lời (là bình luận của message), xóa kèm trả lời có Undo
  11. Panel Activity UC42: nút Activity ở trang dự án, `mockup/_activity` nạp `GET /projects/{project}/activity` (tên, loại, việc/page/message mở do `AuditService::subject`), lọc theo người ở máy chủ, Show older theo trang 50 dòng, Chủ dự án Restore mục trong Trash
  12. Trang Trash UC43: `/trash` (HTML, JSON khi `wantsJson`), nút icon Trash bên phải thanh tìm kiếm trên thanh trên, lọc theo nơi, tìm theo tên, panel chỉ đọc của việc (History chỉ xem), Restore cả lô; `AuditService::trashDetail` cho loại, nơi, mục xóa kèm
  13. Nguồn lịch `.ics` UC25–UC27: `IcsSyncService` (tải an toàn NFR04, sabre/vobject, đồng bộ trong giao dịch, việc Inbox BR25, Convert to task), trang Settings → Calendar sources, ngăn Lịch có Convert to task, nút Sync trên thanh trên, lệnh `calendars:sync` mỗi 15 phút
  14. Schedule UC22–UC24: trang `/schedule` dùng lại `mockup/_planner` + `planner.js` (FullCalendar) với dữ liệu `PlannerService::schedule`, khối giờ lưu qua `/time-blocks` (tạo, dời, đổi độ dài, xóa, ô trống đầu tiên, khối lỡ), Convert to task từ khối bận, thanh đang làm trên thanh trên
  15. Xuất lịch UC29 (phần Calendar export), UC30: `/settings/calendar-export` (chép, tạo lại link), `GET /calendar/{token}.ics` ngoài nhóm `web` (không session, cookie), `IcsExportService` dựng bằng sabre/vobject theo BR27
  16. Tài liệu, tệp đính kèm và Page UC20, UC21, UC41 (BR16, BR38, BR41): `DocumentService`, `DocumentController`, `PagePolicy`, `AttachmentPolicy`; tải tệp ≤10 MB ngoài `public/` (chặn đuôi thực thi/kịch bản), liên kết http/https, xóa mềm + Undo + dọn tệp trên đĩa khi xóa hẳn; trình soạn Tiptap cho Page cá nhân/dự án, ghim tab, Page History + Restore this version, báo thành viên đang mở sửa qua Cache (`/pages/{page}/editing`), đồng bộ giá trị field tùy biến trên Page/tệp
  17. Timeline, Dashboard và Đóng góp thành viên UC08, UC11, UC33, UC44 (BR06, BR07, BR08, BR30, BR34, BR39): Timeline khóa chỉ đọc với Viewer/dự án lưu trữ (`canOrder`); `MyTasksService::contribution`, `contributionTable`, `dashboard` tính số liệu đóng góp thật (`updates` gộp 5 phút trên task/page, `comments` từ bình luận/message/reply còn sống, cựu thành viên `former` giữ nguyên số liệu); nối nút "Activity of X" sang lọc Activity của cả thành viên cũ; `GET /dashboard` trả thẻ đếm kèm danh sách id việc; `GET /projects/{project}/contribution/export?format=pdf|csv` xuất bản in HTML server-rendered và file CSV UTF-8 BOM thoát công thức
  18. Quản trị UC34, UC35 (BR31, BR36, FR34, FR35): middleware `admin` (`EnsureUserIsAdmin`), `AdminUserService::setLocked` (không tự khóa, không khóa admin hoạt động cuối cùng trong giao dịch `lockForUpdate`, xóa dòng `sessions` của người bị khóa), dòng nhật ký `locked`/`unlocked` (`AuditService::recordUpdate`), `/admin/users` (tìm, lọc vai trò/trạng thái, 25 dòng/trang, Lock có hỏi xác nhận, Unlock), `/admin/audit-logs` (chỉ `select` siêu dữ liệu; lọc người/System, hành động, từ–đến theo múi giờ admin; 25 dòng/trang), cả hai là Blade server-render + form GET; 125/125 test đạt
  19. Email-to-Task UC28, UC29 (BR26, BR31; NFR05, NFR08): webhook Mailgun `POST /webhooks/inbound-email` ngoài nhóm `web` (`InboundEmailController` xác thực HMAC-SHA256 trên `timestamp`+`token`, timestamp lệch quá 300 giây, token dùng một lần lưu Cache, nhả token khi lỗi để Mailgun gửi lại), `EmailToTaskService::receive` (ghi `inbound_emails` trước trong giao dịch, vướng khóa duy nhất thì bỏ qua, tạo việc `inbox` nguồn `email`, tối đa 10 tệp qua `DocumentService::upload`, tệp xấu bị bỏ), trang `/settings/inbox-address` (xem, chép, tạo lại, 10 email gần đây); 159/159 test đạt (942 assertions)
  20. Thông báo UC31, UC32 (BR15, BR28, BR29, BR31; NFR06): `notifications:send` mỗi phút (`routes/console.php`, `withoutOverlapping`), ba bước độc lập mỗi người, từng bước bọc `try/catch`: `ReminderService` (bốn mốc nhắc, giờ làm việc từng người `window`/`snap`/`sendTimes`, `reminder_logs` ghi trước bằng `insertOrIgnore` trong giao dịch), `DigestService` (`yourDay`, `mentions`, `mentionLines` theo BR15), `NotificationMail` (một Mailable cho 4 loại, view `resources/views/mail/{reminders,your-day,mentions,test}`), trang `/settings/notifications` (`NotificationController`, `notifications/settings.blade.php`, `modules/notifications.js`, công tắc lưu ngay, email thử giới hạn 5 lần/phút), cột mới `users.mention_digest` (migration cộng thêm, đã chạy `migrate` trên DB dev); 195/195 test đạt (1180 assertions)
  *(Hướng dẫn lần đầu UC36 `/onboarding` đã bỏ theo quyết định ngày 2026-10-29).*

## Việc tiếp theo (theo thứ tự; effort đề xuất `high`; ponytail `full`, thiết kế là bắt buộc)
1. Module lõi còn lại theo `notes/ke-hoach-tong-the.md` giai đoạn 4: Import/Export CSV (UC37–UC38, kèm Undo import ở Activity UC42 4b). Mọi email phải bỏ qua tài khoản `is_locked` (BR31); Import không gửi email
2. Sau mỗi nhóm UC: chạy test, đối chiếu `notes/dac-ta-use-case.md`, `/ponytail-review`. Xong giai đoạn 4: agent `kairo-code-reviewer`

## Tồn đọng
- [ ] `/ponytail-review` UC22–UC30, UC36 (chưa áp dụng, cắt được khoảng 15 dòng): (1) `PlannerService::warnings` và trường `warnings` của `/time-blocks` không ai đọc vì `planner.js` tự tính chồng giờ, sau hạn; (2) `GET /time-blocks` không có giao diện gọi. Cả hai có trong đặc tả UC23 bước 4 và bảng route chương 2 nên giữ hay bỏ là quyết định của người dùng; (3) `calendars.js`: bỏ `export` ở `ago`
- [ ] Giờ hiển thị ở trình duyệt đang theo múi giờ trình duyệt thay vì múi giờ trong Profile
- [ ] Các module sau phải xóa qua `AuditService::batch()`; Import ghi dòng `imported` của dự án trong lô; khôi phục nguồn lịch: sự kiện cũ hiện lại ngay, lần đồng bộ 15 phút kế tiếp cập nhật (BR38)
- [ ] Undo xóa field cá nhân không trả lại giá trị trên việc dự án (BR10 không ghi nhật ký) và Undo xóa field chưa trả lại giá trị trên page/tệp (nhưng bỏ option hoặc xóa field đã tự dọn giá trị trên cả việc, page và tệp; dọn Trash dự án đã xóa kèm cả page và tệp của page)
- [ ] `MAIL_MAILER=log` ghi link mời (token) vào `laravel.log` ở máy dev, trái BR32 → bản online dùng SMTP
- [ ] Chưa có sửa message (`PATCH /messages/{message}` ở bảng route chương 2; mockup không có nút sửa, UC19 không nêu). Email báo người liên quan (BR15) đã làm ở phiên Thông báo
- [ ] Activity: Undo import (UC42 4b) làm cùng Import CSV (UC38)
- [ ] Trash: mục con có nơi chứa cũng trong Trash bị ẩn tới khi khôi phục nơi chứa (mockup hiện kèm thông báo "Restore the task first")
- [ ] Máy dev: PHP chưa có bộ chứng chỉ gốc (`curl.cainfo` trong `php.ini`) nên mọi link `.ics` https báo "could not connect"; cần đặt `curl.cainfo` trỏ tới `cacert.pem` (hoặc dùng SMTP/hosting thật) để thử với lịch thật
- [ ] Nguồn lịch: chỉ IPv4 khi tải (`gethostbynamel`); đồng bộ chạy tuần tự trong lệnh, chưa qua hàng đợi
- [ ] Link xuất lịch dựng từ `APP_URL` nên Google Calendar chỉ tải được khi app chạy ở địa chỉ công khai
- [ ] Email-to-Task chạy thật cần: tên miền nhận thư có MX về Mailgun, Route của Mailgun (`match_recipient(".*@INBOUND_EMAIL_DOMAIN")` → `forward("https://<app>/webhooks/inbound-email")`), `.env` đặt `INBOUND_EMAIL_DOMAIN`, `MAILGUN_WEBHOOK_SIGNING_KEY` (không đặt khóa thì webhook trả 401 mọi yêu cầu); PHP `post_max_size`, `upload_max_filesize` ≥ 25M (Mailgun gửi tới 25 MB, vượt giới hạn thì thân yêu cầu bị bỏ, webhook thấy thiếu chữ ký và trả 401, email mất); `CACHE_STORE` phải là loại dùng chung nhiều tiến trình (file, database, redis) để chặn token phát lại. Chưa thử với Mailgun thật, chỉ thử bằng test ký tay
- [ ] Schedule: nạp sẵn khối giờ 30 ngày trước đến 90 ngày sau (xem xa hơn thì trống); thanh đang làm chỉ có ở trang có store `tasks` (Schedule, My tasks, dự án, Trash); Waiting dựng lúc tải trang (việc mới thêm ở trang khác cần tải lại); hạn Moodle lúc 00:00 làm lưới mở rộng cả ngày
- [ ] Trang verify-email, confirm-password của Breeze còn giao diện cũ (không nằm trong luồng)
- [ ] Thông báo chạy thật cần: `MAIL_MAILER` là SMTP (máy dev đang `log` nên email ghi vào `laravel.log`), cron hệ thống gọi `php artisan schedule:run` mỗi phút (không có cron thì không có email nhắc), `CACHE_STORE` không bắt buộc. Chưa thử với SMTP thật
- [ ] Thông báo, giới hạn đã biết: gửi tuần tự trong lệnh (chưa qua hàng đợi); mỗi phút mỗi người trong giờ làm chạy khoảng 5–8 truy vấn; chỉ xét việc có hạn trong ±9 ngày quanh giờ chạy; "Pending quá 2 ngày" lấy người tạo và `updated_at` (xấp xỉ người giao); mục mới ở Inbox lấy từ đầu ngày của lần gửi trước (mục còn ở Inbox có thể xuất hiện lại); nhắc hạn và "Your day" là hai email riêng (BR29 chỉ nói gom các nhắc hạn); log test Thông báo ghi stack trace giả (`SMTP down`) vào `storage/logs/laravel.log`
- [ ] Settings → Notifications bỏ nút "Save changes" của mockup vì UC31 bước 3 yêu cầu lưu ngay (đã ghi `decision.md`)
- [ ] Email-to-Task: việc tạo ra ghi nhật ký `created` với `user_id` rỗng (không có người đăng nhập, như việc từ `.ics`); tệp đã lưu ra đĩa không được dọn nếu giao dịch hoàn tác ở bước sau (bước tệp là bước cuối nên hiếm); email có Message-ID trùng không để lại dòng nào (chỉ email đã tạo việc có trong "Recent emails"), mockup có dòng "Duplicate, skipped" nhưng thiết kế hoàn tác bản ghi trùng
- [ ] Khóa tài khoản: `SESSION_DRIVER=file` (máy dev) thì không xóa được session ở đĩa, người bị khóa bị đăng xuất ở request kế tiếp nhờ `EnsureAccountActive`; bản online nên dùng `SESSION_DRIVER=database` để session bị xóa ngay. Quên mật khẩu vẫn gửi email cho tài khoản khóa (đăng nhập vẫn bị chặn)
- [ ] Chưa có trang lỗi thật `resources/views/errors/{403,404,419,500}` (mockup `errors` đã duyệt); 403 của Admin hiện là trang mặc định của Laravel, mockup Audit log còn khung "You can't open the audit log"
- [ ] Admin → Audit log: danh sách hành động lấy bằng `DISTINCT` toàn bảng (thêm chỉ mục `action` khi nhật ký lớn); trang render ở máy chủ nên không có khung loading/lỗi như mockup
- [x] Chương 3 đã đồng bộ lại theo kiến trúc code giai đoạn 4 (`notes/kien-truc-code.md`): thay `ViewController` đổi icon/nhân bản bằng `PUT /views`, bỏ Schedule tháng (dồn cho tab Calendar), tinh gọn hệ thống thông báo, bổ sung cơ chế tái sử dụng view mockup qua store `tasks` và trụ cột Audit Trail
<!-- Đã hoàn thành ngày 2026-10-30 -->
- [ ] Word chưa sửa: chương 2 `.md` đã bỏ Hình 2.5, 2.7 và đánh lại số hình, Hình 2.2 (ERD) để trống → giai đoạn 7
- [ ] Các file `.md` phần đầu và chương 4–6 mới là khung (`[...]`)

## Ghi chú vận hành
- DB dev `kairo_solo`: Claude bị chặn `migrate:fresh`, nhờ người dùng chạy `php artisan migrate:fresh --seed`. Test dùng `kairo_solo_test`.
- Cổng 8001 thường do người dùng chạy server riêng; `preview_start kairo` tự sang 8003.
- PlantUML: `tools/plantuml.jar`, chạy bằng `"C:\Program Files\Eclipse Adoptium\jdk-21.0.12.101-hotspot\bin\java.exe" -jar tools/plantuml.jar` (java trên PATH là bản 8)

## Đã xong gần đây
<!-- Giữ khoảng 1 tuần rồi xóa; chi tiết nằm ở git log và decision.md -->
- 2026-10-30 (phiên Thông báo): UC31, UC32 xong, chưa commit; 195/195 test đạt (1180 assertions; 36 test mới ở `tests/Feature/Notifications`); đã mở thử `/settings/notifications` trên máy dev (công tắc lưu, email thử ghi vào `laravel.log`), chạy `notifications:send` thật trên DB dev không lỗi; tự rà soát theo `kairo-code-reviewer`, sửa người tham gia bình luận sau nhận ngược phần cũ
- 2026-10-30 (phiên Email-to-Task): UC28, UC29 (trang Inbox address) xong, chưa commit; 159/159 test đạt (942 assertions); đã mở thử `/settings/inbox-address` trên máy dev (chưa có Mailgun thật); tự rà soát theo `kairo-code-reviewer`, sửa trường dạng mảng làm webhook trả 500 thay vì 401 và UTF-8 hỏng làm INSERT lỗi
- 2026-10-30 (phiên Admin): UC34, UC35 xong, đã commit `e7f110b`; 125/125 test đạt (815 assertions), đã xem thử `/admin/users`, `/admin/audit-logs` trên máy dev
- 2026-10-30: hoàn thành viết lại và đồng bộ Chương 3 báo cáo (`docs/reports/09_chuong_3_cai_dat.md`) theo đúng kiến trúc code giai đoạn 4 (`docs/notes/kien-truc-code.md`), khớp quyết định `PUT /views`, Schedule Ngày/Tuần, tinh gọn thông báo và kiến trúc Audit Trail
- 2026-10-30 (phiên đêm): chỉnh vị trí nút Trash lên thanh tìm kiếm + bỏ hẳn `/onboarding` (UC36); hoàn thành module Tài liệu, tệp đính kèm & Page (UC20, UC21, UC41; BR16, BR38, BR41) và cụm Timeline, Dashboard & Đóng góp thành viên (UC08, UC11, UC33, UC44; BR06–BR08, BR30, BR34, BR39); 105/105 test đạt (693 assertions)
- 2026-10-29 (phiên chiều tối): UC18, UC19, UC42, UC43, UC25–UC27, UC22–UC24, UC36, UC29–UC30; hai lượt ponytail-review đã áp dụng; lịch Moodle thật của người dùng đã đồng bộ được trên máy dev (đã đặt `curl.cainfo`)
- 2026-10-29: giai đoạn 4 bước 1 → 3n (3g: bình luận UC18, 3h: Messages UC19, 3i: Activity UC42, 3j: Trash UC43, 3k: nguồn lịch UC25–UC27, 3l: Schedule UC22–UC24, 3m: hướng dẫn lần đầu UC36, 3n: xuất lịch UC29–UC30) (xem "Đang ở đâu"); quyết định kỹ thuật ghi ở `decision.md` các dòng 2026-10-29
- 2026-10-29: chốt ponytail `full` cho giai đoạn 4; test chuyển sang MySQL `kairo_solo_test`
- 2026-10-28/29: xong giai đoạn 3 (mockup 19 màn, rà soát thiết kế 37 lỗi, đối chiếu sequence)
