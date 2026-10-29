# Tiến độ (Active Thread)

Cập nhật lần cuối: 2026-10-29

## Đang làm
- [x] Giai đoạn 3 bước 3 (mockup 19 màn) và bước 4 (rà soát thiết kế, 37 lỗi đã sửa hết)
- [x] Đối chiếu 6 sequence còn lại (02, 23, 26, 27, 28, 30) với đặc tả UC: 9 chỗ lệch đã sửa. Giai đoạn 3 xong; kế tiếp giai đoạn 4 (code)
- [x] Giai đoạn 4 bước 1 (tầng dữ liệu): migration 19 bảng, 18 model + quan hệ, morph map, seeder demo, `DataLayerTest`; 29/29 test đạt
- [x] Giai đoạn 4 bước 2 (audit trail, phần máy chủ): trait `Auditable`, `AuditService`, route JSON `/undo/{batch}`, `/audit-logs/{log}/restore`, `/tasks|pages/{id}/history`, `/projects/{id}/activity`, `/trash`, `/trash/{type}/{id}/restore`, lệnh `trash:purge` chạy hằng ngày; kiểm tra đối nghịch xong (sửa 5 lỗi); 46/46 test đạt
- [x] Giai đoạn 4 bước 3a (module tài khoản UC01–UC03, BR31): đăng nhập, đăng ký (múi giờ trình duyệt), quên mật khẩu không lộ tài khoản, Profile một form (hồ sơ, mật khẩu cần mật khẩu cũ, múi giờ, giờ làm việc bước 15 phút), chặn tài khoản bị khóa và chấm dứt session; bỏ xóa tài khoản, dashboard Breeze; `/schedule` là khung tạm; 46/46 test đạt
- [x] Giai đoạn 4 bước 3b (module việc + Inbox UC04–UC10): `TaskService` (tạo, sửa, BR03 Pending/Accept/Decline, BR04 việc con, BR05 đổi dự án, BR06 ngày bắt đầu theo múi giờ, BR07 mốc, BR08 phụ thuộc chống vòng, BR22 trả lại giờ, xóa theo lô), `TaskPolicy`, route JSON `/tasks…`, trang Inbox thật (lọc, sắp xếp, Convert, gán dự án, Delete + Undo, Accept/Decline), số đếm Inbox thật, shell thật dùng `<x-toast>`; 56/56 test đạt
- [x] Giai đoạn 4 bước 3c (My tasks UC11, phần việc): trang `/my-tasks` dùng lại `mockup/_task-view` + `detail-panel` với dữ liệu thật (`MyTasksService` dựng `window.taskState`), `modules/organize.js` đồng bộ mọi thay đổi việc về API (tạo, sửa, hoàn thành, Accept/Decline, phụ thuộc, việc con, thứ tự, xóa + Undo/Ctrl+Z), History đọc `audit_logs` và Restore thật, tab lưu bằng `PUT /views` (BR11); 58/58 test đạt, đã thử trên trình duyệt
- [x] Giai đoạn 4 bước 3d (section và field UC13, UC14): `FieldService`, `FieldController`, `FieldPolicy`, route `/fields`; tên không trùng, field hệ thống không đổi tên/xóa, luôn còn một section; xóa section dời việc về section đầu, bỏ option xóa giá trị, xóa field xóa giá trị, đều trong một lô kèm Undo (mockup chưa có Undo nên lớp đồng bộ tự hiện); `organize.js` đồng bộ `store.fields`, đổi id tạm sang id thật trong giá trị việc và cấu hình tab; 62/62 test đạt, đã thử trên trình duyệt
- [x] Giai đoạn 4 bước 3e (dự án UC15, UC17): danh sách Projects thật (lọc, sắp xếp, sao, New project với mẫu Blank/Course, lưu trữ, xóa + Undo cho Chủ dự án), trang dự án dùng `taskView` mode project với dữ liệu thật, đổi tên tại chỗ, mục Starred thật trên thanh bên, dự án lưu trữ chỉ đọc (BR14); `ProjectPolicy`, `ProjectController`; 66/66 test đạt, đã thử trên trình duyệt
- [x] Giai đoạn 4 bước 3f (thành viên và lời mời UC16, UC39): `MembershipService` (mời nhiều email kiểm tra riêng từng email, gửi mail, invite link theo vai trò bật/tạo lại/tắt, thu hồi, đổi vai trò, gỡ thành viên theo BR12, kiểm tra và nhận lời mời theo BR32), hộp Share thật trên trang dự án, trang `/invitations/{token}` (khách đăng nhập/đăng ký xong quay lại, email điền sẵn); 70/70 test đạt, đã thử hộp Share trên trình duyệt
- Công cụ PlantUML: `tools/plantuml.jar` v1.2026.9 (gitignore), chạy bằng `"C:\Program Files\Eclipse Adoptium\jdk-21.0.12.101-hotspot\bin\java.exe" -jar tools/plantuml.jar` (java trên PATH vẫn là 8)

## Tồn đọng
- [ ] Giao diện audit trail gắn khi có màn thật: toast `<x-toast>` gọi `/undo/{batch}` (6 giây, Ctrl+Z), tab History trong panel việc, History của Page, panel Activity, trang Trash (hiện `/trash` trả JSON)
- [ ] Các module khác xóa qua `AuditService::batch()`; Import ghi dòng `imported` của dự án trong lô; khôi phục nguồn lịch phải đồng bộ lại (BR38)
- [ ] Dọn Trash: tệp của page dự án còn trên đĩa khi dự án bị xóa hẳn (page bị xóa theo khóa ngoại, không qua Eloquent)
- [ ] Trang dự án chưa hiện nút Activity (mockup dùng dữ liệu giả viết cứng; chờ UC42); `MAIL_MAILER=log` ghi cả link mời (token) vào `laravel.log` ở máy dev, trái BR32 "không ghi token vào log" → bản online dùng SMTP; người dùng mới vào từ link mời chưa chạy hướng dẫn lần đầu (UC39 5a, làm cùng UC36); thanh bên thật chưa có mục Trash (trang Trash chưa dựng)
- [ ] My tasks còn giả lập: tab Documents, Dashboard (dữ liệu tệp, page rỗng), bình luận và tệp trong panel (làm ở module dự án, tài liệu); thời gian hiển thị theo múi giờ trình duyệt thay vì múi giờ trong Profile
- [ ] Undo xóa field cá nhân không trả lại giá trị của nó trên việc dự án (giá trị đó không ghi nhật ký theo BR10); Documents chưa có nên giá trị field trên page, tệp chưa được dời/xóa khi bỏ option hay xóa field
- [ ] Tài khoản còn lại: hướng dẫn lần đầu UC36 (`/onboarding`, cần nguồn lịch + Schedule, làm cùng module planner); đăng ký từ link mời quay lại trang lời mời (UC01 4a, làm cùng UC39); trang verify-email, confirm-password của Breeze còn giao diện cũ (không nằm trong luồng)
- [ ] Chương 3 còn mô tả cũ: `ViewController` đổi icon/nhân bản (dòng 172), Schedule tháng (dòng 196), email tổng hợp/`DigestService` (dòng 21, 69, 234) → sửa khi viết lại chương 3 ở giai đoạn 4
- [ ] Word chưa sửa: chương 2 `.md` đã bỏ Hình 2.5, 2.7 và đánh lại số hình, Hình 2.2 (ERD) để trống → cập nhật khi dựng Word (giai đoạn 7)
- [ ] Các file `.md` phần đầu và chương 4–6 mới là khung (`[...]`), điền dần theo giai đoạn

## Việc tiếp theo
1. Bình luận (UC18), Messages (UC19), panel Activity thật (UC42), trang Trash thật (UC43)
2. Các module lõi còn lại theo luồng chính: nguồn lịch `.ics` → Schedule + khối giờ → xuất `.ics` (`notes/ke-hoach-tong-the.md` giai đoạn 4); dùng ponytail `full` (decision.md 2026-10-29)

## Đã xong gần đây
<!-- Giữ khoảng 1 tuần rồi xóa; việc quan trọng thì đã nằm ở decision.md -->
- 2026-10-29: thành viên và lời mời: `ProjectMemberController`, `InvitationController`, `ProjectInvitationMail`, `projects/partials/share`, `invitations/show`; đăng ký quay lại `url.intended`
- 2026-10-29: module dự án phần UC15, UC17: `ProjectService::listFor/update/delete/toggleStar`, `MyTasksService::state` dùng cho cả trang dự án, `modules/projects.js`; mockup đổi `canTalk` để dự án lưu trữ chỉ đọc
- 2026-10-29: section và field lưu về máy chủ; `/my-tasks` trả JSON khi tải lại sau Undo; id field gửi xuống dạng chuỗi
- 2026-10-29: My tasks thật: `MyTasksService`, `MyTasksController`, `ViewController` (`PUT /views`), `modules/organize.js` (lớp đồng bộ), móc nhỏ trong `tasks.js` và `history-list` (chỉ chạy khi có `window.taskSync`); `tasks.position`, `my_position` sang double
- 2026-10-29: module việc + Inbox phía máy chủ và trang Inbox; Restore value của việc đi qua `TaskService`; controller gốc thêm `AuthorizesRequests` (Laravel 13 bỏ sẵn); seeder: hạn cả ngày lưu giây 59, mục Inbox `.ics` gắn sự kiện. DB dev nên chạy lại `php artisan migrate:fresh --seed` để có dữ liệu seed mới
- 2026-10-29: module tài khoản: trang đăng nhập, đăng ký, quên/đặt lại mật khẩu, Profile theo mockup trên `<x-app-shell>`; middleware `EnsureAccountActive` (BR31); `/` về `/schedule`; README bảng module theo tên class thật
- 2026-10-29: kiểm tra đối nghịch audit trail (`AuditAdversarialTest`, 7 kịch bản): sửa nhận diện lô Import, 3 đường Restore value vượt quyền, khôi phục việc khi người phụ trách đã rời, lỗi thứ tự khi khôi phục dự án, Undo gặp dữ liệu đã đổi trả 422
- 2026-10-29: audit trail phần máy chủ: ghi nhật ký qua sự kiện model, gộp 5 phút, lô xóa kèm, Undo, Restore this value/version, History, Activity, Trash, dọn Trash 30 ngày; `/ponytail-review` rút gọn 3 chỗ
- 2026-10-29: tầng dữ liệu giai đoạn 4: migration 18 bảng + sửa `users` theo `erd.dbml` (CHECK, cột sinh `owner_flag`, mã hóa link `.ics`), model + quan hệ, `ProjectService::create` (mẫu Blank/Course), dữ liệu mặc định tài khoản trong `User::created`, seeder 4 tài khoản demo, README mục 9; DB dev `kairo_solo` đã dựng lại (4 tài khoản, 1 dự án, 15 việc)
- 2026-10-29: test chuyển sang MySQL (`kairo_solo_test`, tạo bằng `setup-mysql.ps1`), 26/26 đạt, không cần `pdo_sqlite`
- 2026-10-29: chốt dùng ponytail `full` cho giai đoạn 4 với điều kiện thiết kế là bắt buộc (decision.md); viết lời nhắn bàn giao sang phiên mới
- 2026-10-29: chỉnh mockup theo góp ý: nút Trash chuyển xuống đáy sidebar (trên menu tài khoản, giống Notion); ở Projects, dự án Archived có chỗ trống thay ngôi sao để nút 3 chấm thẳng cột
- 2026-10-29: đối chiếu 6 sequence còn lại: sửa BR17 (khối giờ chỉ cho việc `todo`), BR26/UC28/sequence 28 ("No subject", bỏ Re:/Fw:, chống trùng ghi trước trong giao dịch), BR27/FR31/UC30/sequence 30 (lịch xuất chỉ việc `todo` mình phụ trách, bỏ Trash), UC02/sequence 02 (mở Getting started), UC26/sequence 26 (nguồn đã xóa, chủ bị khóa), UC23/sequence 23 (kiểm tra quyền ở hàng Due, tên nút "Put in first free slot"); xuất lại 5 PNG
- 2026-10-29: bước 4 rà soát thiết kế (`kairo-design-reviewer`): 37 lỗi (Nặng 2, Vừa 10, Nhẹ 25), bạn duyệt hết, đã sửa: xóa mục Inbox không hỏi xác nhận (UC09, UC10, FR08, US04, sequence 10), Undo import từ Activity là ngoại lệ BR37, ma trận quyền Trash/Activity, BR34/UC37/US31 theo Export 3 tùy chọn, US32/UC38/sequence 38 theo hộp Import, `batch_id`, bỏ Pause/Resume và email tổng hợp ở 2.6.2, Hình 2.6 sitemap và Hình 2.5 trạng thái vẽ lại (mermaid-cli dùng Edge), README thêm module UC36–UC44, ERD (`views.type`, `projects.name` 100, note BR32); mockup: focus và Tab trong hộp Import/Export, History của Page có tải/lỗi/rỗng + Esc, Trash có mục Inbox, onboarding có mẫu bước đã xong và hết ô trống, trang mục lục mockup có US30–US38
- 2026-10-29: ghi 5 điểm tự quyết của mockup vào BR06, FR37, UC15, UC36, UC37, UC41, decision.md; bổ sung Bảng 2.16 (14 route mới: History, Restore, Undo, Trash, Activity, Contribution export, lời mời, Import, Export, onboarding, page editing, lọc audit log) và Bảng 2.17 (Trash, panel Activity, hộp Import/Export CSV, New project, Getting started, History của Page, trang nhận lời mời); `/projects/{project}/members` bỏ POST (mời đi qua `/invitations`)
- 2026-10-28: sửa mockup theo góp ý: Trash một trang của mỗi người trên sidebar; Activity thành panel (lọc người, Restore cho Chủ dự án); Import (hộp thoại hai cột) và Export (3 tùy chỉnh) trong Options; Timeline kéo đổi thứ tự; Viewer không nhận việc qua Import; đã sửa BR11, BR33, BR38, US10, US36, US37, FR37, FR38, FR43, FR44, UC12, UC37, UC38, UC42, UC43, decision.md
- 2026-10-28: xong màn 17 mockup: chăm chút Inbox (Convert, Undo, tải/lỗi/rỗng) và tiêu đề Today của Schedule
- 2026-10-28: xong màn 16 mockup: Notifications gọn: 4 mốc nhắc, Your day, mentions, gửi thử
- 2026-10-28: xong màn 15 mockup: View bỏ Make a copy, Save as a new tab, đổi icon tab
- 2026-10-28: xong màn 14 mockup: Schedule chỉ còn Day / Week
- 2026-10-28: xong màn 13 mockup: Page: dải "X is editing this page" + History của Page
- 2026-10-28: xong màn 12 mockup: hướng dẫn lần đầu 3 bước
- 2026-10-28: xong màn 11 mockup: Export CSV ở List và bảng Contribution
- 2026-10-28: xong màn 10 mockup: Import CSV 3 bước, xem trước lỗi từng dòng, Undo cả lô
- 2026-10-28: xong màn 9 mockup: hộp New project chọn mẫu Blank / Course project
- 2026-10-28: xong màn 19 mockup: kéo đổi thứ tự (Custom order) ở List, Board, Move up/Move down
- 2026-10-28: xong màn 18 mockup: Due date một bộ chọn kiểu Notion (Start date, Include time, dải ngày)
- 2026-10-28: chốt 2 việc bổ sung: Due date một bộ chọn kiểu Notion (màn 18), Custom order lưu `position`/`my_position` + BR42 (màn 19); đã sửa FR04, FR11, FR15, bảng `tasks`, route, bảng màn hình, UC11, ERD
- 2026-10-28: xong màn 8 mockup hộp Share (UC16) + trang nhận lời mời (UC39), bạn đã duyệt
- 2026-10-28: xong màn 7 mockup việc Pending, bạn đã duyệt: nhãn ở List, Board, Timeline, Calendar, dải trong panel, Accept/Decline ở panel và Inbox; Pending không vào My tasks, Schedule
- 2026-10-28: xong màn 6 mockup Nhật ký admin, bạn đã duyệt: chỉ siêu dữ liệu (người hoặc System, hành động, loại + mã đối tượng, giờ, IP), lọc, phân trang, 403, bỏ Export
- 2026-10-28: xong màn 5 mockup Dashboard dự án + Contribution, bạn đã duyệt; dừng phiên, chuyển giao sang phiên mới (Sonnet)
- 2026-10-28: xong màn 4 mockup Activity của dự án, bạn đã duyệt
- 2026-10-28: xong màn 3 mockup Trash, bạn đã duyệt; chốt dự án bị xóa nằm trong Trash của My tasks của Chủ dự án (BR38, UC43)
- 2026-10-28: chốt 2 điểm audit trail (Trash mở panel chỉ đọc; log xóa lưu tiêu đề, người phụ trách vào `old_values`) → sửa BR36, BR38, UC42, UC43, decision.md
- 2026-10-28: xong màn 2 mockup, bạn đã duyệt: component `<x-toast>` thay toast cũ trong `<x-shell>`, Undo cho xóa việc và bình luận, Ctrl+Z, thanh Mockup "Undo: Works/Fails" ở My tasks
- 2026-10-28: xong màn 1 mockup (màn mẫu) "Chi tiết việc + tab History", bạn đã duyệt: tab Comments | History, `cũ → mới`, View previous version, Restore this value (hỏi xác nhận khi bị sửa tiếp, từ chối kèm lý do), trạng thái tải/lỗi/rỗng, Viewer chỉ đọc; chuyển động 150–240ms, luật chung tắt transition khi `prefers-reduced-motion` trong `app.css`
- 2026-10-28: lập danh sách 17 màn mockup + route đề xuất (`notes/danh-sach-man-mockup.md`)
- 2026-10-28: tạo 2 subagent rà soát độc lập `.claude/agents/kairo-design-reviewer.md` (sau thiết kế + mockup) và `kairo-code-reviewer.md` (sau code)
- 2026-10-28: commit `fe84131` phần sơ đồ và dọn tài liệu (archived, sequence, Hình 2.1, xóa `erd.mmd`, `erd.png`)
- 2026-10-28: xong 2e (17 activity trên Lucid), 2f (11 sequence, bạn đã duyệt); bỏ activity khỏi kế hoạch
- 2026-10-28: `docs/archived/` cho tài liệu không dùng (khảo sát, mẫu sơ đồ); sửa đường dẫn ở chương 2, đặc tả, kế hoạch, CLAUDE.md
- 2026-10-28: ERD chỉ giữ `erd.dbml` (xóa `erd.mmd`, `erd.dbdiagram`); Phụ lục E (`14_phu_luc.md`) ghi đường dẫn đặc tả và sơ đồ; vẽ lại Hình 2.1 bằng `use_case_uml.py` (44 UC)
- 2026-10-28: bỏ hẳn Hình 2.5, 2.7 và `erd.png`; chương 2 đánh lại số hình, 2.4.1 giờ là Mô tả luồng nghiệp vụ
- 2026-10-27: khảo sát dự án nhóm (chỉ đọc), lập kế hoạch tổng thể
- 2026-10-27: rà soát sản phẩm (chương 1–2, đề bài), kế hoạch bản 2 có subagent
- 2026-10-27: chốt 7 câu sản phẩm + 3 sửa thiết kế (decision.md); kế hoạch bản 3 tách giai đoạn 1a/1b
- 2026-10-27: thêm Import/Export CSV và Mẫu dự án (rà soát mục 4.5)
- 2026-10-27: chốt 3 câu kỹ thuật (MySQL, git local, không chép giao-viec); xong giai đoạn 1a: `docs/reports/`, CLAUDE.md trỏ mới, đóng gói skill sửa
- 2026-10-27: tổ chức lại `docs/reports/` theo file Word: 15 file `.md` có số thứ tự, chương 1–3 khớp đề mục và chú thích Word; bỏ `_mapping.md`, `template/`, sơ đồ activity/sequence, 49 ảnh khảo sát không dùng (13 MB → 6,6 MB); skill sửa lần 2
- 2026-10-27: giai đoạn 1b: chép code (robocopy, trừ .git/vendor/node_modules/docs/.env), gỡ cờ chỉ đọc thư mục, git init (bỏ `docs/` khỏi .gitignore), composer + npm, `.env` MySQL + `SESSION_COOKIE=kairo_solo_session`, cổng 8001/5174, build ok, 26/26 test đạt (sửa ExampleTest: `/` chuyển hướng `/mockup`), 18 màn mockup trả 200
- 2026-10-27: commit đầu tiên `1346f79` (danh tính git giữ JohnnyPhan1712 theo ý người dùng); skill second-brain-setup bản mới đã tải lên claude.ai
- 2026-10-27: rà soát CSDL (`notes/ra-soat-csdl.md`), tạo `database/setup-mysql.ps1`
- 2026-10-27: duyệt hết rà soát CSDL; cập nhật `erd.mmd` + xuất lại `erd.png` (19 bảng), sửa mục 2.2 chương 2, đổi `tasks.start_at` → `start_date`
- 2026-10-27: xong giai đoạn 1b: bạn chạy `setup-mysql.ps1` thành công; MySQL `kairo_solo` có 9 bảng mặc định, seed tài khoản mẫu, đăng nhập thử trên cổng 8001 vào được dashboard
- 2026-10-27: xong giai đoạn 2: PRODUCT.md (định vị, 2 điểm khác biệt, 3 trạng thái, responsive), README (trạng thái, cài đặt MySQL/cổng 8001, test, tài liệu trong `docs/`), chương 1 (định vị, audit trail, CSV, mẫu dự án, thông báo mới, mục tiêu 9 audit trail → 10 mục tiêu, phạm vi ngoài)
- 2026-10-27: duyệt kế hoạch sơ đồ (giai đoạn 3 bước 2a–2g, 7 quyết định mới); xong bước 2a: chương 2 thêm nhóm "Lịch sử và khôi phục", UC36–UC44, US30–US38, FR36–FR45, BR32–BR41; sửa BR03 (Pending, Accept/Decline), BR11, BR29, FR12, FR24, FR32, US05, US10, US13, US27, ma trận quyền, Bảng 2.1, module, luồng, route/màn hình cũ; thêm kiểu view `activity` vào ERD
- 2026-10-27: xong bước 2b (bản nháp): đặc tả 44 UC vào `notes/dac-ta-use-case.md`, kiểm tra chéo mã với chương 2 khớp; 4 điểm cần chốt; sửa thêm chương 2 (panel Options bỏ Icon, cột `project_invitations`)
- 2026-10-27: duyệt đặc tả 44 UC và 4 điểm chốt → BR12 (gỡ thành viên), BR17 (ô trống đầu tiên, tối đa 14 ngày), BR31 (khóa tài khoản), BR37 (Ctrl+Z); xong bước 2c (chờ duyệt): 17 activity, 11 sequence, 23 UC không vẽ, thêm 2 sơ đồ ghép luồng chính
- 2026-10-27: duyệt bảng chọn sơ đồ; tạo file Lucid "IS207 Kairo – Sơ đồ" cho activity
- 2026-10-27/28: bỏ bước ERD Chen, giữ ERD Mermaid (Hình 2.2); thêm `erd.dbml` (19 bảng) và `erd.dbdiagram` (chưa commit)
- 2026-10-28: sửa kế hoạch bản 4: bỏ bước Hiệu ứng, 2e/2f vẽ một sơ đồ mẫu cho bạn duyệt trước
- 2026-10-28: bước 2e: vẽ 17 activity trên Lucid bằng hàm vẽ chung (3 làn + dải tiêu đề, lane rộng theo số cột; UC26 thêm làn Máy chủ nguồn .ics; UC32 dùng fork/join cho 3 loại email)
- 2026-10-28: rà soát kế hoạch 2e/2f; Hình 2.5 không cần làm mẫu nên chọn UC38 (đủ rẽ nhánh, vòng lặp, fork/join, bảng CSDL, kích hoạt UC40); vẽ xong mẫu trên Lucid (hình hành động là ProcessBlock bo góc 14, chữ 13, 3 làn + dải tiêu đề)
