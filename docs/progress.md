# Tiến độ (Active Thread)

Cập nhật lần cuối: 2026-10-29 (cuối phiên)

## Đang ở đâu
- Giai đoạn 1–3 xong (tài liệu, thiết kế, mockup 19 màn đã duyệt). **Đang ở giai đoạn 4 (code).**
- Bộ nhớ dùng chung Claude Code và Antigravity: quy tắc ở `AGENTS.md`, `CLAUDE.md` chỉ là cầu nối (2026-10-29). Lần đầu mở bằng Antigravity: hỏi thử quy tắc dự án để chắc nó đã nạp `AGENTS.md`.
- **Trước khi code tiếp: đọc `docs/notes/kien-truc-code.md`** (cách trang thật dùng lại mockup, quy ước audit/hạn/API, bản đồ file, cách kiểm tra, lỗi đã gặp).
- Đã xong ở giai đoạn 4 (mỗi bước một commit, 97/97 test đạt):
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
  11. Panel Activity UC42: nút Activity ở trang dự án, `mockup/_activity` nạp `GET /projects/{project}/activity` (tên, loại, việc mở do `AuditService::subject`), lọc theo người ở máy chủ, Show older theo trang 50 dòng, Chủ dự án Restore mục trong Trash
  12. Trang Trash UC43: `/trash` (HTML, JSON khi `wantsJson`), mục Trash ở đáy thanh bên, lọc theo nơi, tìm theo tên, panel chỉ đọc của việc (History chỉ xem), Restore cả lô; `AuditService::trashDetail` cho loại, nơi, mục xóa kèm
  13. Nguồn lịch `.ics` UC25–UC27: `IcsSyncService` (tải an toàn NFR04, sabre/vobject, đồng bộ trong giao dịch, việc Inbox BR25, Convert to task), trang Settings → Calendar sources, ngăn Lịch có Convert to task, nút Sync trên thanh trên, lệnh `calendars:sync` mỗi 15 phút
  14. Schedule UC22–UC24: trang `/schedule` dùng lại `mockup/_planner` + `planner.js` (FullCalendar) với dữ liệu `PlannerService::schedule`, khối giờ lưu qua `/time-blocks` (tạo, dời, đổi độ dài, xóa, ô trống đầu tiên, khối lỡ), Convert to task từ khối bận, thanh đang làm trên thanh trên
  15. Hướng dẫn lần đầu UC36: `/onboarding` (giờ làm việc, link `.ics` qua `/calendar-sources`, xếp việc đầu tiên bằng `PlannerService::firstFree`), người mới được chuyển tới từ Schedule và sau khi vào dự án qua lời mời (UC39 5a), mục Getting started ở menu tài khoản
  16. Xuất lịch UC29 (phần Calendar export), UC30: `/settings/calendar-export` (chép, tạo lại link), `GET /calendar/{token}.ics` ngoài nhóm `web` (không session, cookie), `IcsExportService` dựng bằng sabre/vobject theo BR27

## Việc tiếp theo (theo thứ tự; effort đề xuất `high`; ponytail `full`, thiết kế là bắt buộc)
1. Module lõi còn lại theo `notes/ke-hoach-tong-the.md` giai đoạn 4: Documents + Page → Timeline, Dashboard, Contribution → thông báo → Import/Export CSV → Email-to-Task → admin
2. Sau mỗi nhóm UC: chạy test, đối chiếu `notes/dac-ta-use-case.md`, `/ponytail-review`. Xong giai đoạn 4: agent `kairo-code-reviewer`

## Tồn đọng
- [ ] `/ponytail-review` UC22–UC30, UC36 (chưa áp dụng, cắt được khoảng 15 dòng): (1) `PlannerService::warnings` và trường `warnings` của `/time-blocks` không ai đọc vì `planner.js` tự tính chồng giờ, sau hạn; (2) `GET /time-blocks` không có giao diện gọi. Cả hai có trong đặc tả UC23 bước 4 và bảng route chương 2 nên giữ hay bỏ là quyết định của người dùng; (3) `calendars.js`: bỏ `export` ở `ago`
- [ ] Còn giả lập trên trang thật: tab Documents, Dashboard; tệp trong panel; giờ hiển thị theo múi giờ trình duyệt thay vì múi giờ trong Profile
- [ ] Các module sau phải xóa qua `AuditService::batch()`; Import ghi dòng `imported` của dự án trong lô; khôi phục nguồn lịch: sự kiện cũ hiện lại ngay, lần đồng bộ 15 phút kế tiếp cập nhật (BR38)
- [ ] Undo xóa field cá nhân không trả lại giá trị trên việc dự án (BR10 không ghi nhật ký); khi có Documents: giá trị field trên page, tệp chưa được dời/xóa khi bỏ option hay xóa field; dọn Trash bỏ sót tệp của page dự án khi dự án bị xóa hẳn
- [ ] `MAIL_MAILER=log` ghi link mời (token) vào `laravel.log` ở máy dev, trái BR32 → bản online dùng SMTP
- [ ] Chưa có sửa message (`PATCH /messages/{message}` ở bảng route chương 2; mockup không có nút sửa, UC19 không nêu). Người được báo qua email (BR15) làm cùng module thông báo
- [ ] Activity: Undo import (UC42 4b) làm cùng Import CSV (UC38); dòng message, page mở được khi bấm (giờ chỉ mở việc); Contribution "Activity of X" nối khi làm Dashboard
- [ ] Trash: mục con có nơi chứa cũng trong Trash bị ẩn tới khi khôi phục nơi chứa (mockup hiện kèm thông báo "Restore the task first")
- [ ] Máy dev: PHP chưa có bộ chứng chỉ gốc (`curl.cainfo` trong `php.ini`) nên mọi link `.ics` https báo "could not connect"; cần đặt `curl.cainfo` trỏ tới `cacert.pem` (hoặc dùng SMTP/hosting thật) để thử với lịch thật
- [ ] Nguồn lịch: chỉ IPv4 khi tải (`gethostbynamel`); đồng bộ chạy tuần tự trong lệnh, chưa qua hàng đợi
- [ ] Hướng dẫn lần đầu: bước 1 chỉ tính là xong khi đã qua hướng dẫn một lần (tài khoản mới luôn có giờ mặc định), xem `decision.md`
- [ ] Trang Inbox address (nửa còn lại của UC29) làm cùng Email-to-Task UC28 (cần tên miền nhận thư); link xuất lịch dựng từ `APP_URL` nên Google Calendar chỉ tải được khi app chạy ở địa chỉ công khai
- [ ] Schedule: nạp sẵn khối giờ 30 ngày trước đến 90 ngày sau (xem xa hơn thì trống); thanh đang làm chỉ có ở trang có store `tasks` (Schedule, My tasks, dự án, Trash); Waiting dựng lúc tải trang (việc mới thêm ở trang khác cần tải lại); hạn Moodle lúc 00:00 làm lưới mở rộng cả ngày
- [ ] Trang verify-email, confirm-password của Breeze còn giao diện cũ (không nằm trong luồng)
- [ ] Chương 3 còn mô tả cũ (`ViewController` đổi icon/nhân bản, Schedule tháng, `DigestService`) → viết lại chương 3 theo `notes/kien-truc-code.md`
- [ ] Word chưa sửa: chương 2 `.md` đã bỏ Hình 2.5, 2.7 và đánh lại số hình, Hình 2.2 (ERD) để trống → giai đoạn 7
- [ ] Các file `.md` phần đầu và chương 4–6 mới là khung (`[...]`)

## Ghi chú vận hành
- DB dev `kairo_solo`: Claude bị chặn `migrate:fresh`, nhờ người dùng chạy `php artisan migrate:fresh --seed`. Test dùng `kairo_solo_test`.
- Cổng 8001 thường do người dùng chạy server riêng; `preview_start kairo` tự sang 8003.
- PlantUML: `tools/plantuml.jar`, chạy bằng `"C:\Program Files\Eclipse Adoptium\jdk-21.0.12.101-hotspot\bin\java.exe" -jar tools/plantuml.jar` (java trên PATH là bản 8)

## Đã xong gần đây
<!-- Giữ khoảng 1 tuần rồi xóa; chi tiết nằm ở git log và decision.md -->
- 2026-10-29 (phiên chiều tối): UC18, UC19, UC42, UC43, UC25–UC27, UC22–UC24, UC36, UC29–UC30; hai lượt ponytail-review đã áp dụng; lịch Moodle thật của người dùng đã đồng bộ được trên máy dev (đã đặt `curl.cainfo`)
- 2026-10-29: giai đoạn 4 bước 1 → 3n (3g: bình luận UC18, 3h: Messages UC19, 3i: Activity UC42, 3j: Trash UC43, 3k: nguồn lịch UC25–UC27, 3l: Schedule UC22–UC24, 3m: hướng dẫn lần đầu UC36, 3n: xuất lịch UC29–UC30) (xem "Đang ở đâu"); quyết định kỹ thuật ghi ở `decision.md` các dòng 2026-10-29
- 2026-10-29: chốt ponytail `full` cho giai đoạn 4; test chuyển sang MySQL `kairo_solo_test`
- 2026-10-28/29: xong giai đoạn 3 (mockup 19 màn, rà soát thiết kế 37 lỗi, đối chiếu sequence)
