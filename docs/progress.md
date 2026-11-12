# Tiến độ (Active Thread)

**Mới nhất 2026-11-12 (đánh số lại mã):** UC, US, FR, BR đã đánh số liên tiếp theo bảng chương 2 (43 UC, 37 US, 45 FR, 43 BR); đã đổi mã ở mọi `.md`, mã nguồn, test, mockup, tên file sequence và vẽ lại ảnh Hình 2.1 + 11 sequence; 302 test đạt. **Việc còn lại: file Word `IS207R11_LucVuong_Kairo.docx` vẫn dùng mã cũ, cần sửa theo `.md`.**

Trước đó: **Mới nhất 2026-11-12:** Sửa sau Đợt 11 (`d063e11` → `88e2c93`, `main`, chưa push): Schedule Month theo SP, Schedule bỏ Planned/Available, cờ ⚑ không số, Planner cuộn chung, bộ chọn ngày Milestone tách Due date/Due time. Đồng bộ tài liệu `.md` tới chương 3 theo code (Planner/Schedule tách trang, khay Unscheduled, ngăn Schedule, + Create, giờ bắt đầu và lặp lại, Now bar mọi trang, no-store; email ghi theo thiết kế: SMTP gửi, Mailgun nhận). **Word chưa sửa**, cần sửa theo `.md`: chương 2 (Bảng 2.1 dòng 4, 6, 9, 13, 15; US03, 06, 21–24, 27; FR03, 04, 09, 14, 27, 29, 30, 33, 31; BR03, 06, 07, 25–27, 32; NFR03; UC25, UC26; bảng `tasks`, `calendar_events`; endpoint `/tasks`, `/status`, `/planner`, `/schedule`; danh sách màn hình; vẽ lại Hình 2.7, 2.8), chương 3 (Bảng 3.1, 3.3; mục 3.2, 3.2.3, 3.3.2, 3.3.6, 3.3.7, 3.4, 3.5: 302 test); `erd.dbml` đã thêm `start_time`, `repeat`, chưa xuất lại `erd.png`. Dọn báo cáo: bỏ file bìa, lời cảm ơn, nhận xét, phân công, từ viết tắt, đề cương; đánh lại số `01`–`09`; xóa ảnh khảo sát Asana trong `docs/archived/asana/`. Kế tiếp: sửa Word chương 2, 3 theo `.md`; Đợt 12–14.

Trước đó: **Mới nhất 2026-11-11 (tối muộn):** Xong Đợt 10 và 11 (`65a400b`, `main`, chưa push): no-store cho trang HTML, Documents ẩn Add column, cột `Project`, thêm task liên tục, Milestone chỉ kéo và một ô ngày giờ, badge ngày Timeline kiểu Gantt Asana; Planner và Schedule theo SP (15 ngày cuộn thêm 7, cột 260px, mặt trời, `! n` việc tràn End, Start/End, tô mờ giờ đã qua). Sửa kèm lỗi console `fileGroups`. 302 test đạt; đã kiểm Playwright. Kế tiếp: Đợt 12 (Inbox kiểu Asana, chọn nhiều), 13, 14 trong `yeu-cau-cai-tien.md`.

Trước đó: **Mới nhất 2026-11-11 (khuya):** Sửa theo dùng thử sau Đợt 7–9 (commit `27043a3` → `e0c0536`, `main`, chưa push): ngăn Schedule và Calendars loại trừ nhau, cùng rộng 440px; nút Sync all vào đầu ngăn Calendars; kéo việc từ mọi view (List, Board, Calendar, Planner) thả vào giờ trong ngăn Schedule; nút mặt trời thay Today, bỏ dòng ngày đầy đủ trong ngăn; ngăn chen cạnh nội dung ở My tasks/dự án/Planner, phủ lên ở trang khác (kể cả Schedule); mục Repeats kiểu Asana (Daily, Weekly theo thứ, Monthly, Yearly, Periodically; dropdown và nút thứ kiểu Kairo; tô lần lặp tới), việc con lặp được; bộ chọn ngày chọn hướng một lần, không nhảy, cuộn khi thiếu chỗ; thêm việc trong nhóm dự án ở My tasks (nhóm theo Project) vào đúng dự án; ô Planned ở List mở bộ chọn tại chỗ. 300 test đạt. DB dev đã migrate (cột `repeat` 32 ký tự). Kế tiếp: người dùng dùng thử tiếp; `/code-review` + `/ponytail-review` Đợt 2–9; responsive mobile (để sau, cần trước khi nộp); deploy Azure cần `php artisan migrate`.

Trước đó: **Mới nhất 2026-11-11 (tối):** Xong Đợt 7, 8, 9 (`1a41749`, `main`, chưa push): nút + Create, ngăn Schedule ngày trên thanh trên (bấm ô giờ trống để thêm việc), giờ bắt đầu lưu máy chủ và việc lặp lại. 300 test PHP đạt; đã chạy `php artisan migrate` trên DB dev; đã kiểm Playwright đủ các mục (Task, Page, Message, Invite, Project, Calendar link, ngăn Schedule nhớ trạng thái, tạo việc trong ngăn, Repeat Weekly sinh lần kế tiếp); việc thử đã xóa vào Trash. Kế tiếp: người dùng kiểm tra; responsive mobile (để sau, cần trước khi nộp); chưa chạy `/code-review`, `/ponytail-review` cho Đợt 2–9; Azure cần `migrate` khi deploy.

Trước đó 2026-11-11: Xong Đợt 3 (Add filter đủ như Asana; chọn ngày trên Timeline theo **Gantt** của Asana: ghost bar có dấu +, bấm đặt Start–Due, ô Dates có bộ chọn ngày và nút x), đã commit trên `main`, chưa push. 289 test PHP đạt; test JS đạt; đã kiểm Playwright (lọc ngày/khoảng ngày/Task type/Completion status, ghost bar, lưu và xóa ngày qua tải lại, bộ chọn không bị header che, Viewer chỉ đọc, My tasks, Documents). Máy dev: người dùng đã tắt Smart App Control (trước đó chặn `php.exe` không ký số). Kế tiếp: responsive (Đợt 4) bắt đầu chậm nhất 14/11; chưa chạy `/code-review`, `/ponytail-review` cho Đợt 2, 3.

Trước đó 2026-11-10: Đợt 1, 2 UX/UI theo Asana đã merge `main`, push `origin` (`5c1bfcd`); chưa deploy Azure; chưa chạy `/code-review`, `/ponytail-review`, chưa thử tài khoản Editor.

Cập nhật lần cuối: 2026-11-09 (**GIAI ĐOẠN 5 TRIỂN KHAI ONLINE THÀNH CÔNG 100%**: Web Kairo chính thức chạy tại `https://20.24.213.130.sslip.io` trên Microsoft Azure for Students Ubuntu 24.04, PHP 8.4, Nginx, MySQL, HTTPS Let's Encrypt, Cron scheduler; đã commit & push lên `main` commit `b5828e2`; tài khoản admin đầu tiên đã tạo).

## Đang ở đâu
- **Giai đoạn 1–5 HOÀN THÀNH TRỌN VẸN**: Code, test (288/288 pass), giao diện, và **đã triển khai bản online thành công trên đám mây (Azure)**.
- **Hiện tại chuyển sang Giai đoạn 6 (Dùng thử online & cải tiến liên tục)** và viết Báo cáo đồ án (sửa Word chương 2, 3 và hoàn thiện chương 4, 5, 6).
- Ghi chú hướng dẫn & kiến thức triển khai thực tế lưu tại: [`docs/notes/huong-dan-trien-khai-thuc-te.md`](notes/huong-dan-trien-khai-thuc-te.md).
- Mã nguồn hiện tại: `main` (`b5828e2`), đã đồng bộ 100% giữa Local, GitHub và Máy chủ Azure VPS.
- **Tiến độ đợt 2026-11-08 (Milestone M0 – M3):**
  - **M0 (Baseline Safety):** Đã commit an toàn toàn bộ thay đổi trên working tree vào git local (`3087916`), tuyệt đối không push remote.
  - **M1 (8 mục UI Nhóm A):** Đã triển khai hoàn chỉnh 8 mục cải tiến giao diện (Panel Lịch, Working hours Profile, đồng nhất cột T7/CN Schedule, giảm mật độ đường kẻ 15m/30m, khối bận nền mờ viền trái, Schedule Month view thanh pill gọn, khay Unscheduled Planner có Lọc & Sắp xếp, fix tự bung panel trống khi zoom/resize). Đã được kiểm chứng độc lập và toàn diện 100%: 2 Reviewers (`APPROVE`), 2 Challengers (chạy Playwright kiểm tra trực tiếp giao diện và chụp ảnh màn hình minh chứng), 1 Auditor (`CLEAN`).
  - **M2 (Đánh giá Top bar):** Đã khảo sát mã nguồn tham khảo SP (`src/app/features/schedule/`, `ghi_chu_doc_ma_nguon.md`) về 2 nút Schedule và Notes trên thanh trên; đánh giá bảo lưu trạng thái "đang cân nhắc" để giữ sự tối giản và không gây phức tạp lúc này.
  - **M3 (Nghiệm thu & Đồng bộ):** 288/288 tests pass (100%), tài liệu đã đồng bộ, working tree giữ nguyên trạng thái chưa commit để bàn giao người dùng nghiệm thu.
- **288 test đạt 100% (1968 assertions)**, gồm `JsChecksTest` chạy các file `*.check.mjs` bằng Node.
- Quy tắc ở `AGENTS.md` (`CLAUDE.md` chỉ là cầu nối). **Trước khi code tiếp: đọc `docs/notes/kien-truc-code.md`.**
- Phạm vi đã code: tài khoản, Inbox, My tasks, dự án (List/Board/Timeline/Calendar), section/field, thành viên + lời mời, bình luận, Messages, Activity, Trash, nguồn lịch `.ics`, Planner (`/planner`) & Schedule (`/schedule` — Day/Week/Month), xuất lịch, Tài liệu/Page, Dashboard + Đóng góp, Quản trị, Email-to-Task (My tasks + địa chỉ dự án), Thông báo, Import/Export CSV + Undo import, mẫu dự án/thuộc tính tự lưu, nhân bản việc (`POST /tasks/{task}/duplicate`). Hướng dẫn lần đầu đã bỏ (quyết định 2026-10-29). Chi tiết từng bước: bản lưu trữ và `decision.md`.

## Việc tiếp theo
**Bàn giao working tree cho người dùng tự kiểm tra và nghiệm thu trước khi tạo commit mới:**
- Người dùng mở trình duyệt kiểm tra thực tế 8 mục cải tiến giao diện vừa hoàn thiện trên working tree:
  1. **Panel Lịch (Calendars Drawer):** Tiêu đề ngày căn giữa `D/M/YY`, vạch phân cách ngày, dòng sự kiện `[HH:mm] – [Tên sự kiện]` 24h.
  2. **Profile Working hours:** Các thẻ `<input type="hidden">` gom vào 1 wrapper, không bị khoảng trắng thừa do `gap-4`.
  3. **Schedule tuần:** Cột T7/CN đồng nhất, phẳng thoáng, không bôi tối nền và không nhãn `day off`.
  4. **Schedule lưới giờ:** Lưới thoáng sạch, bỏ vạch đứt 15m/30m, chỉ giữ đường kẻ mốc 1 giờ.
  5. **Schedule khối bận:** Nền mờ viền màu bên trái, không còn sọc gạch chéo lặp lại.
  6. **Schedule Month view:** Ô ngày đều đặn, sự kiện/task dạng thanh pill gọn gàng có viền màu.
  7. **Planner khay Unscheduled:** Đầy đủ popover Lọc (Dự án/Lịch) và Sắp xếp (Due date, Alphabetical, Project).
  8. **Trình duyệt zoom/resize:** Panel/drawer không tự bung mở khi thay đổi kích thước cửa sổ.
- Sau khi người dùng nghiệm thu hài lòng, tạo commit lưu lại working tree theo quy định (tuyệt đối không push lên remote).
- Tiếp tục lộ trình tổng thể: Giai đoạn 5 (triển khai sớm bản dùng thử), Báo cáo đồ án (sửa Word chương 2, 3 và hoàn thiện chương 4, 5, 6), Giai đoạn 6 (dùng thử và cải tiến liên tục, responsive mobile).

**Đã hoàn thành trọn vẹn 4 bước đợt 2026-11-08 (commit `3087916`, 288 test xanh):**
1. **Bước 1 (XONG):** Đồng bộ `detail-panel` cho `My tasks` (`Projects 1` → `Project`, `Only me (no project)` → `My tasks`, đặt dropdown Section cá nhân cạnh `My tasks`, gộp custom fields cá nhân vào bảng 40/60 có nút thu/mở, thêm dòng `Planned` dưới `Due date` có `maxPlanDay`); thêm `#13 Duplicate task` (`POST /tasks/{task}/duplicate`); bật chế độ `split-screen` cho `detail-panel` trên `Schedule` và tab `Calendar` (`My tasks` & `Project`) kèm `ResizeObserver`.
2. **Bước 2 (XONG):** Tách riêng route `GET /planner` (`PlannerController::planner`) và `GET /schedule` (`PlannerController::show`) cùng 2 mục riêng trên sidebar (`Planner` & `Schedule`); bỏ `view-switch.blade.php`; tách `plannerBoard` không phụ thuộc FullCalendar; bỏ cột `Waiting` 340px cố định và nhóm `Scheduled` trùng lặp, thay bằng khay đóng/mở `Unscheduled (n)` góc phải thanh công cụ; hỗ trợ kéo từ Phần 3 (`⚑ Due`) lên Phần 1 (giữ nguyên dòng ở `Due` kèm badge `Planned ...`, làm mờ/chặn cột sau hạn theo `BR30`).
3. **Bước 3 (XONG):** Thêm chế độ `Month` (`dayGridMonth`) cho `/schedule`; ẩn thẻ `kind === 'due'` trên lưới `Schedule`; gắn huy hiệu lá cờ (`⚑ n` + tooltip danh sách việc tới hạn) lên tiêu đề cột ngày (`Day`/`Week`) và góc ô ngày (`Month`); hỗ trợ kéo việc vào ô ngày `Month` gán `planned_on` và bấm số ngày mở `Day` view.
4. **Bước 4 (XONG):** 4 sửa nhỏ backend: (1) `IcsExportService` chỉ xuất sự kiện hạn chót `Due: ...` (bỏ `time_blocks`), (2) `MyTasksService` giữ đủ khối giờ quá khứ cho việc `todo` để không mất nhãn `Missed` sau 14 ngày, (3) `InboundEmailController` fallback sang `strip_tags(body-html)` khi `body-plain` rỗng, (4) thêm `throttle:10,1` cho `POST /calendar-sources/{source}/sync`.
5. **Đợt bổ sung UX/UI Super Productivity & Asana (XONG, 288/288 test xanh):**
   - Khối bận `.ics`: sửa lỗi mất viền/nền (`PlannerService::color()` + fallback CSS `--ink`); sự kiện `.ics` chưa Convert luôn hiện trên lưới giờ (`allDay: false`, sự kiện điểm vẽ khối 60 phút), rê chuột/bấm vào hiện đầy đủ thông tin như Inbox (`Course`, `Location`, `Link`, `Organizer`, `Attendees`, `Description`); sau khi Convert thành task thì ẩn khỏi lưới và gom vào cờ `⚑` (`deadline-badge`).
   - Bỏ hàng `Plan` (`allDaySlot: false`) trên `Schedule`; việc có `planned_on` (chưa có `TimeBlock`) tự động chảy vào đầu giờ làm việc (`Work start`), kéo sang giờ khác trên lưới sẽ chốt thành `TimeBlock`.
   - Huy hiệu cờ `⚑` (`deadline-badge`) kiểu SP không bị lặp 3 lần (chỉ gắn `dayCellContent` cho `dayGridMonth`), kèm popover danh sách việc tới hạn khi rê chuột/bấm vào.
   - Điều hướng `Schedule` khóa lùi về trước ngày/tuần/tháng hiện tại; `Month view` chia đều chiều cao các hàng tuần và cuộn dọc trong từng ô ngày.
   - Vạch `Work start` / `Work end` là 1 đường ngang đứt nét xuyên suốt lưới giờ kèm 1 nhãn bên trái; thu gọn cài đặt giờ làm việc trong `Profile` thành công tắc chọn thứ + 1 cặp giờ `Work Day Start` – `Work Day End` chung.
   - Khung `+ click to create task` khi lia chuột trong giờ làm việc nhận diện cột theo `clientX`, bấm vào biến thẳng thành ô `<input>` nhập tiêu đề tại chỗ.
   - Bộ chọn ngày (`<x-date-picker>`): thêm `Start time` dưới `Start date` khi bật đồng hồ; dòng `Planned` trong `Detail Panel` cho phép chọn cả giờ để tạo/dời `TimeBlock` ngay.
   - Bảng `Projects` (`/projects`) rút gọn còn 3 cột dữ liệu `Project`, `Your role`, `Members` (hiển thị vòng tròn avatar thành viên kiểu Asana); đưa thanh tổng quan `Project progress` vào `Project Dashboard`.
6. **Đợt 8 mục cải tiến UI Schedule, Planner và Profile theo SP (XONG — working tree chờ nghiệm thu, 288/288 test xanh):**
   - Đã triển khai và kiểm thử 100% 8 mục: (1) Panel Lịch căn giữa tiêu đề ngày `D/M/YY`, sự kiện chuẩn `[HH:mm] – [Tên]`; (2) Profile gom `<input type="hidden">` Working hours vào 1 wrapper tránh `gap-4` dãn khung; (3) Schedule bỏ nền tối và nhãn `day off` cột T7/CN; (4) Schedule bỏ vạch kẻ đứt 15m/30m, chỉ giữ mốc 1 giờ; (5) Đổi khối bận từ sọc chéo sang màu mờ viền trái; (6) Schedule Month view hiển thị sự kiện/task dạng thanh pill gọn có viền màu; (7) Bổ sung popover Lọc & Sắp xếp cho khay Unscheduled của Planner; (8) Khắc phục triệt để lỗi tự bung panel trống khi zoom/resize trình duyệt.
   - Xác minh toàn diện bởi 2 Reviewers (`APPROVE`), 2 Challengers (Playwright visual + screenshots), 1 Auditor (`CLEAN`).
   - Đánh giá Top bar (Mục 9): bảo lưu trạng thái "đang cân nhắc".

**Đã xong đợt 1 (2026-11-07, commit `9a5bf62`, người dùng đã thử tay đạt):** nền tảng Planner + Schedule kiểu Super Productivity (`docs/notes/thiet-ke-planner-schedule.md` mục 1–8).
- Xong: backend (migration `2026_11_07_000000_add_planning_columns`, `planned_on`/`estimate_minutes`/`hidden_at`, chặn khối sau hạn, `isPoint`, `PATCH /calendar-events/{event}`, test `Planner/PlanningTest`), frontend (board Planner, chuyển Planner/Day/Week, + Add, kéo thả, bấm ô lưới tạo việc, Hide/Show hidden, ngăn Lịch), badge "After due"; chương 2 (BR30, BR35, FR31 mới), chương 3, `dac-ta-use-case`, `thong-tin-co-so-du-lieu`, `erd.dbml`, `kien-truc-code`. DB dev đã `migrate`. Đã thử trình duyệt: + Add, đổi ngày, 422 sau hạn, Hide, tạo nhanh trên lưới (2 việc thử đã xóa vào Trash: "Thu Planner them viec", "Thu tao nhanh tren luoi").
- Đã sửa đủ 16 lỗi rà soát (Inbox có hạn ở phần Hạn qua `cfg.inbox` + Convert; lưới dùng `dayLoad` theo BR26; `firstFree` thuần trong `planner-days.js`; `taskSync.mirror`; `meId`; hover "+ click to create task", vạch "Work end"). 287 test (286 đạt, DocumentTest cần GD). Người dùng đã thử tay đạt.
- Còn lại: bật extension GD trong `php.ini` (DocumentTest đỏ). Word: thêm vào danh sách sửa Word các Bảng 2.1, 2.4–2.7, 2.9, 2.11, 2.13–2.17, Hình 2.7, Hình 2.8 mới, chương 3 mục 3.3.6–3.3.7; chụp lại `erd.png`, `use_case_uml.png`.
- Lỗi có sẵn thấy khi làm (chưa sửa): `TaskService::move` sang "Only me" luôn gọi `assign` kể cả khi đã là mình, xóa khối giờ tương lai và field cá nhân.

0. **Máy dev (người dùng):** `git pull`, `php artisan migrate` (2 migration 2026-11-05: cột chi tiết `calendar_events`, bảng mẫu; không cần `migrate:fresh`), `npm run build`, bấm Sync nguồn lịch (sự kiện cũ có LOCATION/URL/CATEGORIES, mục Inbox còn `&amp;` tự sửa), chạy một lần `php artisan calendars:clean-orphans`. Dự án tạo từ "Course project" cũ giữ nguyên; muốn mẫu đó thì Save as template.
1. **Giai đoạn 5, triển khai sớm** (việc chính): code đã sẵn (trang lỗi 403/404/419/500/503, `deploy/`), hướng dẫn từng bước ở `docs/notes/trien-khai.md`. **Tạm hoãn (2026-11-07): người dùng dùng thử bằng `php artisan serve` và gom cải tiến trước (giai đoạn 6 chạy local); khi deploy, phương án 0 đồng là Oracle Cloud Always Free + sslip.io + Gmail SMTP (không có Email-to-Task)**; mail dùng Mailgun cả gửi và nhận. Chưa có tên miền thì chạy tạm `<ip>.sslip.io` (Email-to-Task chưa chạy). Xong khi qua checklist mục 6 của `trien-khai.md`.
2. **Báo cáo (song song, mốc 13/11, 20/11, chốt 23/11):** `.md` chương 1–3 và `assets/chapter_02` đã khớp code (2026-11-07, xem `decision.md` cùng ngày). Còn lại:
   - **Word:** sửa chương 2, 3 theo `.md` (đợt trước: BR19, FR16, FR18, US14, UC14, UC16, UC28 1b, UC29 bước 4–5, bảng `project_templates`, `field_templates`, cột mới `calendar_events`, bỏ Hình 2.5/2.7 đánh lại số hình; đợt này: Bảng 2.16, 2.2, 2.15, 2.17, US09, US23/BR26/FR29, US34, BR16, NFR03/07/09, FR04/30/42, mục 2.6.3; chương 3 số test 275, Model, Service); chèn ảnh mới: `erd.png` (Hình 2.2), `architecture.png`, `navigation.png`, `state_task_status.png`, sequence 02/21/27/28/38/39.
   - `erd.png` sinh tự động từ `erd.dbml` qua `erd.puml` (PlantUML smetana): đủ 21 bảng nhưng đường nối dài, đan chéo; muốn đẹp hơn thì vẽ tay trên dbdiagram.io từ `erd.dbml`.
   - **Chưa viết:** chương 4 (test case, bảo mật, vận hành), chương 5 (Git, backlog, đóng góp), chương 6 (cả chương), phụ lục A–D; AI Development Log mới ở mục 3.7 (đề yêu cầu phụ lục). README còn `_TODO_` (nhóm, Project Hub, URL, video, slide, `MAIL_*`, SQL dump, Pint, responsive).
   - **Sản phẩm nộp chưa có:** slide, video demo, Project Hub, SQL dump, minh chứng kiểm thử (ảnh), CI (`.github/workflows`), kết quả Pint. Sơ đồ hoạt động 16 UC mới vẽ trên Lucid, chưa xuất ảnh.
3. Kiểm thử luồng chính trên bản online, chụp minh chứng vào `docs/reports/assets/`.
4. **Giai đoạn 6:** đã sửa Undo xóa khối giờ, Starred nhớ thu gập, `now` của Schedule, BR23 người phụ trách (2026-11-07, chưa thử tay trên trình duyệt); **kế tiếp: thiết kế lại Planner + Schedule kiểu Super Productivity đã chốt (`docs/notes/thiet-ke-planner-schedule.md`, bắt đầu đợt 0 sửa chương 2, đợt 1 nền CSDL)**; còn lỗi "Lỡ" bị cắt 14/30 ngày (xem lại sau khi làm Planner vì From previous days thay một phần), nút + Create, nhóm Lịch và kế hoạch, Đăng nhập Google (chờ người dùng tạo OAuth Client) trong `yeu-cau-cai-tien.md`; **đợt responsive mobile bắt buộc trước mốc chấm** (NFR09, 2.6.3); dùng thật, ghi yêu cầu vào `docs/notes/yeu-cau-cai-tien.md` (mục đầu: Email-to-Task chờ bản online), lên kế hoạch theo đợt; mời nhóm mình và 2–3 nhóm; ghi lỗi vào chương 4, phản hồi vào chương 6.

## Tồn đọng
### Chạy thật cần (giai đoạn 5)
- Mail: `MAIL_MAILER` là SMTP (dev đang `log`, link mời/token ghi vào `laravel.log`, trái BR17); cron `schedule:run` mỗi phút (không có thì không có email nhắc). Chưa thử SMTP thật.
- Email-to-Task: tên miền nhận thư có MX về Mailgun; Route `match_recipient(".*@INBOUND_EMAIL_DOMAIN")` → `forward("https://<app>/webhooks/inbound-email")`; `.env` có `INBOUND_EMAIL_DOMAIN`, `MAILGUN_WEBHOOK_SIGNING_KEY` (thiếu thì webhook 401 hết); PHP `post_max_size`, `upload_max_filesize` ≥ 25M; `CACHE_STORE` dùng chung nhiều tiến trình (file/database/redis). Chưa thử Mailgun thật, chưa thử địa chỉ có dấu `+`.
- `SESSION_DRIVER=database` để khóa tài khoản xóa session ngay (với `file` thì người bị khóa bị đăng xuất ở request kế tiếp).
- Link xuất lịch dựng từ `APP_URL`: Google Calendar chỉ tải được khi app ở địa chỉ công khai.
- Máy dev: PHP chưa có `curl.cainfo` (link `.ics` https báo "could not connect"); thiếu GD (`DocumentTest` đỏ); DB `kairo_solo_test_b`, `_c` chưa tạo.

### Cần làm / cần xem
- Giờ hiển thị ở trình duyệt theo múi giờ trình duyệt, chưa theo Profile (`fmtDue`, `isOverdue`, nhóm Due date): gần nửa đêm có thể lệch ngày.
- N+1: `MyTasksService::state` → `TaskService::present` (~150 truy vấn / 25 việc), `InboxController::index` (`present()` từng mục). `SearchController` chép luật xem việc thành SQL (trùng `TaskPolicy::view`, gom thành scope khi sửa quyền).
- Chưa chứng minh (rà soát cuối): SSRF IPv6 dạng IPv4-mapped, dải CGNAT 100.64/10; Convert to task đồng thời có thể tạo 2 việc; Join lời mời đồng thời có thể ra 500; History cũ của việc cá nhân lộ field cá nhân khi chuyển vào dự án; Decline không dọn field cá nhân; Undo lô reset invite link/thu hồi lời mời luôn 422; `href` `javascript:` trong JSON Page gửi thẳng qua API; Contribution Updates tính cả dòng `created` của việc nhập CSV; đổi tên dự án đã lưu trữ (BR15 chưa rõ).
- Chưa kiểm được (agent hết lượt): đối chiếu từng sequence `.puml`, luồng ngoại lệ mọi UC, `ReminderService`/`DigestService`, view thật so với mockup và mobile, JS client (BR26, BR27, BR29, BR23).
- Giao diện: chưa ẩn ô chọn dự án với Biên tập không phải người tạo; bộ chọn ngày giữ `draft.start` sau khi BR06 bỏ ngày bắt đầu; việc không rơi vào nhóm con nào mất khỏi nhóm cha và Export "view"; Delete field từ menu `∨` không có Undo và không ẩn theo vai trò; Viewer thêm/đổi tên/xóa tab thì mất im lặng khi tải lại; field mới từ Board > Show/hide fields mặc định ẩn trên thẻ; JS mới (sort nhiều cấp, `typed()`, `bucketsOf`) chưa có test ngoài `moveKey`; việc con trên Timeline chỉ có thanh một ngày; Timeline không có Add task theo nhóm con; swimlane Board hiện mọi option kể cả hàng trống, thẻ cao vì `cardClass` cố định; Word/FR04 còn ghi công tắc Start date, Include time.
- Inbox/Lịch: sự kiện dời ra ngoài 90 ngày tới bị coi là bị xóa ở nguồn; mục mồ côi có nguồn đã purge trước `clean-orphans` hiện lại nhãn "Calendar"; `/search` có thể trả mục Inbox mồ côi chưa dọn; `mockup/login`, `mockup/inbox` còn bản cũ; người đã đăng nhập mở `/login` bị chuyển tới `/dashboard` trả JSON thô; "Course:" của trình đọc màn hình bị chép khi bôi đen dòng môn.
- Mẫu (2026-11-05): mẫu dự án chỉ lưu tab **đã lưu**; mẫu cá nhân; không sửa tên tại chỗ; mẫu thuộc tính không giữ liên kết; xóa mẫu không Undo; `/mockup` còn dùng `MockData::fieldLibrary`.
- Message không sửa được (chốt 2026-11-07: tài liệu theo code, bỏ `PATCH /messages` khỏi Bảng 2.16, BR16). Danh sách việc (My tasks, dự án) không phân trang, nạp một lần (NFR07 đã sửa theo).
- Undo xóa field cá nhân không trả giá trị trên việc dự án (BR10 không ghi nhật ký); Undo xóa field chưa trả giá trị trên page/tệp.
- Trash: mục con có nơi chứa cũng trong Trash bị ẩn tới khi khôi phục nơi chứa. Khôi phục nguồn lịch: sự kiện cũ hiện lại ngay, lần đồng bộ kế tiếp cập nhật (BR41).
- Import/Export: Export gửi `ids` qua query string (~1.500 việc thì URL cỡ 8 KB); hộp Import gửi lại cả tệp mỗi lần đổi ghép cột.
- Email-to-Task: việc tạo ghi `created` với `user_id` rỗng khi không có người (đường `.ics`); tệp đã lưu không dọn nếu giao dịch hoàn tác sau đó; email trùng Message-ID không để lại dòng.
- Thông báo: gửi tuần tự (chưa hàng đợi); ~5–8 truy vấn/người/phút; chỉ xét hạn ±9 ngày; "Pending quá 2 ngày" lấy người tạo + `updated_at`; mục Inbox mới tính từ đầu ngày lần gửi trước (có thể lặp); nhắc hạn và "Your day" là hai email riêng; log test ghi stack trace giả vào `laravel.log`. Quên mật khẩu vẫn gửi email cho tài khoản khóa.
- Nguồn lịch: chỉ IPv4 (`gethostbynamel`); đồng bộ tuần tự. Schedule: nạp sẵn khối giờ 30 ngày trước–90 ngày sau; thanh đang làm chỉ có ở trang có store `tasks`; Waiting dựng lúc tải trang.
- Admin → Audit log: `DISTINCT` toàn bảng cho danh sách hành động (thêm chỉ mục `action` khi lớn). Inbox, Trash, Admin render ở máy chủ nên không có khung loading/lỗi như mockup. Trang verify-email, confirm-password của Breeze còn giao diện cũ.
- Quy tắc cho module sau: xóa phải qua `AuditService::batch()`; Import ghi dòng `imported` trong lô.

## Ghi chú vận hành
- DB dev `kairo_solo`: Claude bị chặn `migrate:fresh`, nhờ người dùng chạy `php artisan migrate:fresh --seed`. Test dùng `kairo_solo_test`.
- Cổng 8001 thường do người dùng chạy server riêng; `preview_start kairo` tự sang 8003.
- PlantUML: `tools/plantuml.jar`, chạy bằng `"C:\Program Files\Eclipse Adoptium\jdk-21.0.12.101-hotspot\bin\java.exe" -jar tools/plantuml.jar` (java trên PATH là bản 8).

## Đã xong gần đây
- 2026-11-10: thêm agent `kairo-browser` (Sonnet, Playwright); quy tắc tự test giao diện trước khi báo người dùng ở `AGENTS.md`; xem web đổi hẳn sang Playwright.
- 2026-11-09: phân tầng agent để tiết kiệm: thêm `kairo-worker` (Sonnet), `kairo-scout` (Haiku), xóa `kairo-code-reviewer`, `kairo-design-reviewer` (rà soát chuyển sang `/code-review`, `/ponytail-review`, skill `impeccable`); quy tắc giao việc ở `AGENTS.md`.
- 2026-11-07 (chiều): đồng bộ báo cáo theo code:
  - Chương 2: Bảng 2.16 theo `route:list`, mục 2.2–2.6, FR/US/BR/NFR lệch.
  - Chương 1, 3, abstract: PHP 8.3+, MySQL 8.4, 275 test, 20 Model, tên lớp.
  - `thong-tin-co-so-du-lieu.md`, README.
  - Assets: sửa control 4 sequence; ERD mới `erd.puml`/`erd.png`; xuất lại 9 PNG.
  - Ghi quy tắc ponytail vào `kien-truc-code.md`; thêm đợt responsive vào kế hoạch.
  - Gom 8 mục mới vào `yeu-cau-cai-tien.md`.
- 2026-11-07: chuẩn bị giai đoạn 5: trang lỗi thật (`components/error-page` + `errors/{403,404,419,500,503}`, `ErrorPagesTest`), `deploy/` (`env.production.example`, `deploy.sh`, `nginx-kairo.conf`), `notes/trien-khai.md` (chi phí cho team, cài máy chủ, cron + sao lưu CSDL, Mailgun, checklist).
- 2026-11-06: kế hoạch bản 5 (triển khai sớm, cải tiến liên tục); tạo `notes/yeu-cau-cai-tien.md`; lưu trữ 5 ghi chú lỗi thời (`cai-tien-giao-dien-giai-doan-4`, `ra-soat-csdl`, `ra-soat-san-pham`, `danh-sach-man-mockup`, `so-sanh-asana`); sửa README, PRODUCT; dọn `.claude/` (worktree, agent và skill trùng plugin).
- 2026-11-05: đợt Phần A–H (Inbox đủ dữ liệu `.ics`, Timeline Layout options, nhóm con Board/Timeline, tìm kiếm hiện tên dự án, Schedule sửa lưới và hạn Moodle, Inbox mở/thu dòng, mẫu dự án/thuộc tính tự lưu), commit `86ee6b0`…`1a93cde`, tài liệu `dd1ee59`; kiểm bằng Playwright trên DB seed.
- 2026-11-04: Email-to-Task vào My tasks + địa chỉ dự án; độ rộng cột min/max; panel chi tiết kiểu Asana.
- 2026-11-03: Phần I giao diện (panel, cột, bộ chọn ngày, Options Board/Timeline/Calendar).
- 2026-11-01: tìm kiếm topbar, đăng nhập hai bước, Inbox bản mới, lỗi mục lịch mồ côi.
