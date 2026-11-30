# Tiến độ (Active Thread)

> Cắt gọn 2026-11-28. Bản dài trước đó xem `git log -- docs/progress.md`. Hành vi từng module ở `docs/nghiep-vu/`.

## Đang ở đâu

- **Timesheets như Asana (2026-11-30, nhánh `feat/timesheet-asana`, đã gộp `main`, chưa deploy):** ô mở popup lần ghi (Billing, Description), General work on project, dòng theo tuần (+ Add project, + Add task, Copy tasks, Clear, Prepopulate), nộp kèm ghi chú, Approve, Reject, Recall approval, Submit on behalf, Export CSV, Inbox `timesheet_status`; trang Timesheets và tab của dự án (BR105, BR108, UC70). Migration `2026_11_30_001100` chỉ thêm bảng, cột; tuần đã nộp trước đó thành In review. Không làm: xem dòng quyết định 2026-11-30 cuối `nghiep-vu/chi-phi.md`. PHPUnit đặt `memory_limit` 512M ở `phpunit.xml` (cả bộ chạm 128M).
- **Page kéo cả nhóm khối đang chọn (2026-11-30, nhánh `feat/page-group-drag`, đã gộp `main`, chưa deploy):** kéo nút 6 chấm của một khối trong nhóm (3b1 ở `nghiep-vu/tai-lieu.md`); tiêu đề thu gọn kéo cùng phần ẩn, mở ra ở chỗ mới.
- **Giai đoạn 6:** dùng thử, cải tiến theo yêu cầu người dùng gửi trong chat. Giai đoạn 1–5 xong. Báo cáo đồ án ngừng cập nhật từ 2026-11-25 (`docs/notes/reports/`); tính năng mới không đưa vào báo cáo.
- **Mọi nhánh tính năng đã gộp `main`** (2026-11-28, `f5c5bf1`): MCP (41 tool, 4 prompt), Meeting, Google Calendar hai chiều (bỏ xuất lịch `.ics`), Light mode, responsive mobile, Page kiểu Asana, Markdown và KaTeX, mời thẳng, gói sửa giao diện 2026-11-27, phím tắt nhóm 1 và 2, Undo mở rộng, E2E Playwright + CI.
- **Bản online** `https://kairo-mail.tech` (Azure, Mailgun; cách làm ở `docs/trien-khai.md`). **Deploy gần nhất `ea8b6f6` (2026-11-26)**: tới hết MCP đợt 3 và Meeting. **Chưa deploy** mọi thứ sau đó: Google Calendar hai chiều (bật Calendar API và 3 scope, mục 15 `trien-khai.md`; người dùng cấp lại quyền ở Settings › Apps), Light mode, mobile, gói giao diện 2026-11-27 (migration `2026_11_29_000100` không chạy ngược: sao lưu CSDL trước), Undo, phím tắt.
- **Gantt và Calendar theo Asana đã gộp `main`** (2026-11-28, kế hoạch `docs/plans/2026-11-28-timeline-gantt.md`): tab Timeline đổi tên Gantt, zoom tới Years giữ ngày giữa, critical path, baseline từ nhật ký, Auto-schedule, Calendar Month cuộn liên tục. Migration mới `2026_11_29_000200` (đổi tên tab), chưa deploy.
- **Gantt hoàn thiện thêm (nhánh `feat/gantt-polish`, 2026-11-28, đã gộp `main`):** Weeks ghi số tuần "W52", tô xám cuối tuần rõ hơn (trước gần như không thấy ở Light), Months thêm vạch mỗi tuần, hàng Add task xem trước ngày Auto-schedule (chữ và thanh mờ), Baseline chọn bằng bộ chọn ngày chung; sửa lỗi console khi đổi Baseline. Planner bỏ làm mờ việc đã xong (lỗi tương phản axe ở smoke `/planner` khi E2E chạy trước để lại việc xong). Không làm: cột mặc định Gantt (đã đủ Dates, Blocked by), view Timeline riêng của Asana (Gantt bao trọn, Timeline chỉ là bố cục gọn hơn). So thanh Baseline với Asana chưa làm được: Asana không vẽ baseline cho việc tạo cùng ngày, thử lại khi dự án Asana có việc từ hôm trước.
- E2E: Planner kéo thả không còn lỗi (lỗi cũ là smoke `/planner` vì tương phản, đã sửa). Test đầu tiên (`auth-task`) đôi khi chạm 30 s khi `php -S` vừa khởi động; chạy lại thì qua.
- Kiểm tra trên `main`: PHPUnit, Larastan (baseline), Pint, E2E và axe đều chạy trong CI; cách chạy ở `kien-truc-code.md` mục 4.

## Việc tiếp theo (đã duyệt, quy trình ở `docs/plans/README.md`)
0. **Góp ý chi phí 2026-11-30 (học Asana), đã gộp `main`, chưa deploy:** mốc có Estimated, Actual; ô Actual và bảng Add time như Asana; đồng hồ (BR109, UC71); dòng tổng cuối nhóm; thẻ dưới góc phải thay Now bar; Time tracking riêng của My tasks (mọi việc mình phụ trách, cả việc riêng); Timesheets có My timesheet, Time review, Show weekends, view Timesheets trong dự án; nhắc nộp theo ngày, giờ mỗi người chọn. Migration `2026_11_30_000800` (timers), `000900` (cột users, `time_entries.project_id` được trống).
0b. **2026-11-30, đã gộp `main`, chưa deploy:** Settings › Email forwarding gọn như Asana (địa chỉ dự án vào menu dự án › Add tasks via email, Gmail vào Advanced, bỏ Recent emails); nội dung message soạn bằng editor ở tab Messages và Draft message (UC20, BR16). Migration `2026_11_30_001000` lọc một lần nội dung message cũ và bình luận trước Đợt 24 (`Html::safe`): **deploy phải chạy migrate trước khi người dùng mở tab Messages**.
1. **Email forwarding kiểu Asana:** `docs/plans/2026-11-28-email-forwarding.md`. **Đã gộp `main` và deploy 2026-11-29** (`9d9f891`, URL Mailgun đổi sang `/webhooks/inbound-email/mime`, PHP-FPM và nginx nâng giới hạn 110M). Còn: thử một thư thật tới `x@` trên bản online; báo nhóm địa chỉ dự án có mã ngừng nhận. Đã làm: địa chỉ chung `x@`, `x+p{id}@`, email phụ ở Profile, nhận người qua DKIM, giao qua To; 2026-11-29 thêm: địa chỉ Kairo phải ở To/Cc đã ký (bỏ Bcc), khóa sửa email ở Profile, chỉ nhận email chính đã xác nhận. Bước 0 xong 2026-11-29: header Mailgun giả được qua đường nội bộ Mailgun, `MailAuth` hiện tại không dùng được (kết quả trong kế hoạch); người dùng chọn Kairo tự kiểm DKIM trên thư gốc: bước 2b xong trên nhánh (route `/webhooks/inbound-email/mime`, `MailAuth` theo RFC 6376, test với thư ký bằng dkimpy); thư thật đã đạt (3 thư Gmail/UIT qua route tạm, 2026-11-29).
2. **Google Classroom:** không làm API; còn kiểm hạn, tên việc, link bài sau khi người dùng thêm lớp đầu tiên (cách dùng ở `nghiep-vu/tich-hop.md`).
3. **Meeting:** thử lại một buổi Meet thật có chọn ngôn ngữ Tiếng Việt ở bảng Transcripts (lần thử 2026-11-26 Meet chép tiếng Việt thành tiếng Anh vô nghĩa; họp tiếng Việt thì dùng Record now).
4. **Grill 2026-11-29, đã gộp `main`:** gắn tệp Google Drive (BR104, UC67: Picker chọn nhiều tệp, lưu thành link, scope `drive.file` xin lúc bấm lần đầu, logo Drive cho mọi link Drive/Docs; **chưa deploy**: cần người dùng tạo `GOOGLE_API_KEY`, `GOOGLE_APP_ID`, bật Drive API, Picker API, thêm scope, mục 16 `trien-khai.md`; Picker thật chưa thử vì máy dev chưa có key); Subgroup cho Documents như List việc (e7ead03); link iCal của lịch kế hoạch ở Settings › Schedule (27bde82, BR34, UC33, NFR12: khối giờ + `planned_on`, token mã hóa, Reset thu hồi; đã deploy 2026-11-29 bản `c81c1a8`, migrate xong). Quản lý chi phí: **xong cả 3 giai đoạn, đã gộp `main` 2026-11-30, chưa deploy** (ghi giờ và Dashboard mới, budget và cảnh báo, timesheet và nhắc thứ Sáu; BR105–108, UC68–70 ở `nghiep-vu/chi-phi.md`; migration `2026_11_30_000400` tới `000700`, chỉ thêm bảng, cột; deploy xong thì Estimate cũ hiện với thành viên dự án, G4). Bản đầy đủ kiểu Asana gác ở `docs/plans/2026-11-29-quan-ly-chi-phi-day-du.md`. Cùng đợt đã gộp `main`: Sort "Sorts: 1 ✕" và cột giãn đều ở Meetings, kéo độ rộng cột Gantt, thêm tệp ở cột Attachments.
5. **Settings theo Asana (2026-11-29, đã gộp `main`, chưa deploy):** grill Q1–Q8 ghi ở mục Quyết định của `nghiep-vu/tai-khoan.md`. Apps gộp vào Integrations; Profile 2 cột, Email mờ, rời ô là lưu; Schedule lưu ngay; email phụ sang Account › Manage emails; đổi mật khẩu, Log out other sessions mở hộp con; Display, Notifications, Email forwarding theo chữ Asana; Navigation bỏ More (mục ẩn biến mất hẳn); link iCal của lịch kế hoạch dời sang Schedule. Không có migration.
6. **Sản phẩm nộp chưa có:** slide, video demo, Project Hub, SQL dump, minh chứng kiểm thử (ảnh vào `docs/notes/reports/assets/`).

## Để sau (chỉ làm khi người dùng tự báo, không xếp vào kế hoạch)
- Hiệu năng đổi tab My tasks/Project (đã đo 150–950 ms vì List, Board, Timeline, Calendar luôn trong DOM): chỉ vẽ view đang mở (`x-if`, giữ vị trí cuộn).
- Embed link trong editor (menu "/"); dự án đã có tab Embed.
- Đăng nhập Google: người dùng tạo OAuth Client ID (redirect `/auth/google/callback`), agent cài `laravel/socialite`, gắn tài khoản theo email.
- Schedule tự dàn theo estimate ("Plan my day", "Replan from now"); tra cách Super Productivity làm trước.
- Hướng phát triển (ghi ở chương 6): field gộp trong cột JSON `tasks.field_values` (bảng `task_field_values` chỉ đáng khi cần lọc, báo cáo theo field ở máy chủ); hạn "cả ngày" mã hóa bằng giây thứ 59 (tách `due_date`, `due_time`).

## Nghi lỗi còn lại sau đợt sửa 2026-11-28 (nhánh `fix/nghi-loi`)
Đã sửa trong đợt: Log out other sessions, Your day mất dòng giao việc, CSV My tasks thiếu việc con, "(edited)" khi không đổi, bình luận HTML rỗng, Duplicate chép ước tính, lưới Schedule không theo ngày đầu tuần, Schedule nạp sự kiện không giới hạn, Google push và email "added" cho tài khoản khóa, chữ "Change owners in Share.", code chết "Put in first free slot", chú thích cũ.
- Thiết kế, không phải lỗi: page tự lưu bị máy chủ từ chối (403, 422) thì trả về bản máy chủ; email "unblocked" lúc Do not disturb thì bỏ (dòng Inbox vẫn có, có `shortcut:` trong `TaskDependencyService`); email lời mời, "added" qua hàng đợi nên lỗi SMTP vào `failed_jobs` (rà soát P4), lời mời vẫn dùng được.
- Chưa kiểm chạy: tìm kiếm mở panel việc cha khi bấm việc con (`to-chuc-viec`); Undo của sửa hàng loạt, kéo thả (`store.undoable`) gửi PATCH thường, không kiểm 409 như `POST /undo/{batch}` (`lich-su`).

## Tồn đọng còn đúng
- Người Chỉ xem vẫn thấy Convert to, Add subtask, Attach files, Duplicate task trong menu "…" của việc (gọi thì máy chủ chặn).
- Giờ ở trình duyệt theo múi giờ trình duyệt (Profile tự đồng bộ theo trình duyệt nên thường khớp).
- Nguồn lịch chỉ IPv4 (`gethostbynamel`), đồng bộ tuần tự; sự kiện dời ra ngoài 90 ngày tới bị coi là bị xóa ở nguồn.
- Trash: mục con có nơi chứa cũng trong Trash bị ẩn tới khi khôi phục nơi chứa.

## Ghi chú vận hành
- DB dev `kairo_solo`: Claude bị chặn `migrate:fresh`, nhờ người dùng chạy `php artisan migrate:fresh --seed`. Test dùng CSDL riêng `kairo_solo_test_main` (thêm `_w1`, `_w2`, `_w3` cho agent chạy song song).
- Cổng 8001 thường do người dùng chạy server riêng; `preview_start kairo` tự sang 8003.
- PlantUML: `tools/plantuml.jar`, chạy bằng `"C:\Program Files\Eclipse Adoptium\jdk-21.0.12.101-hotspot\bin\java.exe" -jar tools/plantuml.jar` (java trên PATH là bản 8).
- Máy dev: PHP chưa có `curl.cainfo` (link `.ics` https báo "could not connect").

## Câu hỏi cho người dùng
- (Undo, 2026-11-28) Chuyển việc từ dự án A sang B làm người phụ trách đổi về mình: field cá nhân của người cũ (section My tasks) bị bỏ mà không ghi nhật ký (BR10), nên Undo trả người phụ trách nhưng việc về section đầu trong My tasks của họ. Có cần lưu và trả lại không? Chuyển về Only me thì không bị.
