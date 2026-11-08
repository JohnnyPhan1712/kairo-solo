# Yêu cầu cải tiến (gom từ dùng thử)

Cập nhật: 2026-11-08 (bổ sung đợt cải tiến giao diện Schedule, Planner, Panel Lịch học theo Super Productivity và 2 nút mở rộng trên Top bar)

## Cách dùng
- Chỉ duy trì 3 phần: **Mới gom (chưa phân loại)**, **Đã chốt, chờ làm**, và **Đã làm**.
- Người dùng ghi thô vào "Mới gom", không cần định dạng.
- Khi lên kế hoạch đợt, agent phân loại Lỗi / Nhóm 2 (chỉ giao diện, cấu hình view) / Nhóm 1 (route, service, CSDL); người dùng chốt thì chuyển sang "Đã chốt, chờ làm" và ghi `docs/decision.md`.
- Làm xong chuyển sang "Đã làm" kèm commit.
- **Cơ chế dọn dẹp "Đã làm":** Định kỳ làm gọn (khoảng 1 tuần một lần), chỉ lưu giữ các mục hoàn thành trong vòng 1 tuần gần nhất. Các mục cũ hơn hoặc không còn giá trị theo dõi sẽ được lược bỏ để tài liệu luôn ngắn gọn (lịch sử chi tiết đã có git lưu trữ). Không duy trì mục "Để sau" hay "Không làm" (không làm thì không ghi).

## Mới gom (chưa phân loại)
- **Đợt cải tiến giao diện Schedule, Planner và Panel Lịch (học theo Super Productivity — người dùng, 2026-11-08)**:
  1. **Panel Lịch (Calendars Drawer)**:
     - Tiêu đề ngày căn giữa (`text-align: center`), chữ màu sáng nổi bật, có đường gạch phân cách giữa các ngày; hiển thị định dạng số ngắn `D/M/YY` (ví dụ `9/11/26`).
     - Bố cục dòng sự kiện đổi thành: `[HH:mm] – [Tên sự kiện]` theo chuẩn 24h (ví dụ `00:00 – Nộp minh chứng...`), giữ nguyên các nút thao tác bên phải (`Task`, `+`, icon ẩn/hiện).
  2. **Khắc phục lỗi dãn chiều cao thẻ `Working hours` (Profile)**:
     - Gom các thẻ `<input type="hidden">` của từng ngày làm việc vào chung 1 wrapper duy nhất để tránh bị thuộc tính `gap-4` của flexbox sinh ra khoảng trắng thừa làm dài khung khi chọn nhiều ngày.
  3. **Đồng nhất cột ngày trên lưới Schedule (bỏ phân biệt `day off`)**:
     - Bỏ kiểu bôi tối màu nền riêng và nhãn `day off` ở cột Thứ 7 / Chủ nhật. Mọi cột ngày trong tuần hiển thị phẳng, thoáng và đồng nhất như SP.
  4. **Giảm mật độ đường kẻ ngang trên lưới Schedule**:
     - Loại bỏ các đường kẻ ngang chia 15m/30m đứt nét; chỉ giữ các đường kẻ phân cách theo mốc 1 giờ để lưới thoáng và sạch sẽ như SP.
  5. **Đổi kiểu khối bận (Busy block)**:
     - Bỏ hoa văn sọc gạch chéo (`repeating-linear-gradient`); hiển thị khối bận dạng màu mờ (translucent/dimmed) với đường viền màu bên trái như SP.
  6. **Cải tiến giao diện Schedule Tháng (Month View)**:
     - Học theo giao diện Month của SP: các ô ngày đều đặn, sự kiện/task hiển thị dạng thanh (bar/pill) nhỏ gọn gồm icon, thời lượng/giờ, tên ngắn gọn và dải màu viền trái, sắp xếp ngay ngắn.
  7. **Bổ sung nút Lọc (Filter) và Sắp xếp (Sort) cho panel Unscheduled của Planner**:
     - Bổ sung popover lọc theo Dự án/Lịch và popover sắp xếp (Due date, Alphabetical, Project) vào panel Unscheduled của Planner tương tự như bên Schedule.
  8. **Khắc phục lỗi tự bật panel trống khi phóng to/thu nhỏ (Zoom/Resize) màn hình**:
     - Kiểm tra và xử lý triệt để điều kiện đóng mở của `panel` / `drawer` khi kích hoạt sự kiện resize/zoom.
  9. **Ý tưởng mở rộng trên Top bar (cạnh nút Lịch) — học theo SP (đang cân nhắc)**:
     - Nút Schedule (icon đồng hồ): mở ngăn trượt xem nhanh timeline ngày hôm nay (Schedule day panel) từ bất kỳ trang nào.
     - Nút Notes: mở ngăn trượt xem nhanh danh sách tài liệu cá nhân/dự án do mình tạo.
  - *Mã nguồn tham khảo SP:* `src/app/features/schedule/` (schedule-week, schedule-month, schedule-event, schedule-day-panel), `src/app/features/planner/` (planner.component, planner-day), và tài liệu `docs/archived/super_productivity/ghi_chu_doc_ma_nguon.md`.
- **Hiển thị đồng thời cả `My tasks` và `Project` trong mục `Projects` của `Detail Panel` khi việc dự án giao cho mình (kiểu Asana — người dùng, 2026-11-08)**:
  - Khi một việc thuộc dự án (`project_id != null`) và được giao cho mình (đã vào `My tasks`), trong vùng `Projects` của `Detail Panel` hiển thị thành **2 khối thu/mở (`collapsible`) nằm cùng một chỗ** thay vì tách phần `Only you can see these` xuống dưới:
    1. Khối **`▾ My tasks`** kèm dropdown chọn Section cá nhân ngay bên cạnh (`Recently assigned ⌄`) và bảng 2 cột (40/60) chứa các custom fields cá nhân của mình bên dưới.
    2. Khối **`▾ [Màu] Tên dự án`** kèm dropdown chọn Section dự án ngay bên cạnh (`To do ⌄`) và bảng 2 cột (40/60) chứa các custom fields của dự án bên dưới.
  - Phân loại sơ bộ: **Nhóm 2** (chỉ chỉnh giao diện `components/detail-panel.blade.php`, dữ liệu field cá nhân và section `My tasks` đã có sẵn trên client).
- **Quản lý 1 Subtask như 1 Task đầy đủ trong `Detail Panel` (kiểu Asana — người dùng, 2026-11-08)**:
  - Bấm vào một subtask sẽ mở `Detail Panel` riêng của subtask đó (có đường dẫn breadcrumb `Tên việc cha /` phía trên tiêu đề subtask để bấm quay lại việc cha).
  - Subtask được quản lý đầy đủ thuộc tính như một task: `Assignee`, `Due date` (kèm `Start date`/`Start time`), `Planned`, `Dependencies`, `Projects` (nếu giao cho mình thì hiện khối `My tasks`; phần dự án hiện dưới mục **`Inherited projects`** kế thừa dự án và bảng custom fields từ việc cha), `Description`, `Attachments`, và `Comments` / `History`.
  - Phân loại sơ bộ: **Nhóm 1 + Nhóm 2** (bảng `tasks` trong CSDL đã dùng chung tự tham chiếu `parent_id` cho subtask nên đã có đủ cột `description`, `field_values`, `start_date`, `planned_on`...; cần mở rộng `TaskService`/`MyTasksService` trả đầy đủ dữ liệu subtask, cho phép mở `panel = subtask.id` trong `detail-panel.blade.php` và gỡ giới hạn chặn sửa chi tiết subtask).
- Email-to-Task chưa dùng được: cần bản online có tên miền MX về Mailgun và webhook công khai (chờ giai đoạn 5, xem mục "Chạy thật cần" trong `docs/progress.md`).
- Từ đối chiếu chương 2 với code (2026-11-07), agent đã phân loại sơ bộ, chờ người dùng chốt:
  - **Nhóm 2**: Responsive mobile theo NFR09, mục 2.6.3 (đợt bắt buộc trước mốc chấm, xem `ke-hoach-tong-the.md` mục 3).
  - **Nhóm 2 (nhỏ)**: thanh việc đang làm chưa có ở Inbox, Projects, Settings (FR27).
- Nút **+ Create** kiểu Asana trên thanh trên (người dùng, 2026-11-07; ảnh mẫu Asana: menu Task, Project, Page, Message, Team, Portfolio, Goal, AI Teammate, Table, Invite). Agent phân loại **Nhóm 2**: chỉ giao diện, mọi route tạo đã có. Đề xuất menu:
  - **Task** → hộp thêm nhanh: tiêu đề, hạn, dự án (mặc định "Only me", vào My tasks), người phụ trách; `POST /tasks`. Có lựa chọn **Milestone** (`is_milestone`) như nút Add task tách đôi (FR03).
  - **Project** → hộp tạo dự án trống hoặc từ mẫu tự lưu (FR17), như nút New project ở trang Projects.
  - **Page** → tạo page trong Documents của My tasks hoặc một dự án (`POST /pages`), rồi mở editor.
  - **Message** → mở **khung soạn nổi** góc dưới phải như Asana "Draft message": Add subject, To, nội dung có @mention, nút Send, thu nhỏ, phóng to, đóng. Ô **To chỉ chọn dự án** mà mình là Chủ dự án hoặc Biên tập (chưa lưu trữ). Gửi qua `POST /projects/{project}/messages`, người được @mention nhận email như hiện có. Nhóm 2.
  - Không làm lúc này: gửi message thẳng cho người hoặc email kèm hộp thông báo kiểu Inbox của Asana. Đây là Nhóm 1, xem mục "Để sau".
  - **Calendar link (.ics)** → mở Settings > Calendars, focus ô dán link (`POST /calendar-sources`). Đây là bước kích hoạt chính của người mới.
  - (gạch ngang) **Invite** → chọn dự án mình là Chủ dự án, mở hộp Share (`POST /projects/{project}/invitations`).
  - Không đưa vào: Team, Portfolio, Goal, Table (Kairo không có các thực thể này), AI Teammate (giai đoạn 7 chưa chốt).
  - Vị trí: bên trái ô tìm kiếm của thanh trên (`components/app-shell.blade.php`). Mục nào không có quyền thì ẩn: Message và Invite ẩn khi người dùng không Biên tập hay sở hữu dự án nào. Cần cập nhật chương 2 mục 2.6 (thanh trên) và mockup nếu làm. Lưu ý mobile: ở bản responsive, nút này thu thành icon "+".
- Lịch và kế hoạch (người dùng, 2026-11-07). Lịch học vẫn quản lý trên Google Calendar hoặc nguồn của trường, rồi dán link iCal vào Kairo để hiện thành khối bận như hiện nay; Kairo không tự tạo sự kiện lịch học. Agent phân loại:
  - **Giờ bắt đầu + việc lặp lại** (gộp mục 14 bên dưới): lặp kiểu Asana (xong thì sinh lần kế tiếp; dùng chung hàm sao chép với Duplicate task mục 13); link xuất hiện "giờ bắt đầu – hạn". Sửa BR06. Nhóm 1.
  - **Để sau: Schedule tự dàn theo estimate** (chỉ làm khi người dùng đã dùng Schedule đều): Estimate (`tasks.estimate_minutes`), Planner theo ngày (`tasks.planned_on`), "Plan my day" tự đặt việc vào chỗ trống tránh giờ học, "Replan from now" khi trễ; bấm giờ xét sau. Phải tra lại cách Super Productivity làm (nguồn chính thức) trước khi thiết kế.
- Mở lại từ "Không làm" (người dùng, 2026-11-07), cần xét lại; lý do không làm trước đây ghi kèm:
  - **Đăng nhập Google**: trước đây bỏ vì không cần SSO cho đồ án, tránh cấu hình Google Cloud và đổi UC01, UC02, BR31 (`decision.md` 2026-11-01). Nếu làm: **người dùng** tạo OAuth Client ID (Web) trên Google Cloud Console, thêm redirect URI `http://localhost:8000/auth/google/callback` (và tên miền thật khi triển khai), dán `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` vào `.env`; **agent** cài `laravel/socialite`, route redirect/callback, gắn tài khoản theo email, nút "Continue with Google", test giả lập, sửa chương 2. Để sau, chờ người dùng làm phần Google Cloud.
  - 14 Start time + Repeats: trước đây không làm vì trái quyết định không làm việc lặp lại (Moodle `.ics` đã lặp sẵn); `tasks.start_date` là DATE nên không có giờ bắt đầu. Nguồn: `ra-soat-san-pham.md` (bảng "Đã cân nhắc nhưng không thêm"), `cai-tien-giao-dien-giai-doan-4.md` mục 14 (cả hai đã xóa, xem git `a751879`).
  - 17 Save as a new tab: đã bỏ khỏi menu lưu view, chỉ còn Save view và Revert. Nguồn: `decision.md` 2026-10-27.
  - 21.7 Đổi font vì số 0 gạch chéo: số 0 gạch chéo là đặc điểm chủ ý của Atkinson Hyperlegible Next. Nguồn: `cai-tien-giao-dien-giai-doan-4.md` mục 21.7 (người dùng chốt 2026-10-31).
  - 21.8 Cắt hậu tố "is due" của Moodle: giữ tiêu đề nguyên bản của nguồn lịch (BR25). Nguồn: `cai-tien-giao-dien-giai-doan-4.md` mục 21.8 (người dùng chốt 2026-10-31).

## Đã chốt, chờ làm
| Yêu cầu | Nhóm | Thiết kế, kế hoạch | Ngày chốt |
|---------|------|--------------------|-----------|
| *(Trống — đã hoàn thành toàn bộ đợt 2026-11-08)* | — | — | — |

## Đã làm (lưu trong vòng 1 tuần gần nhất)
| Đợt / Mục | Nội dung | Commit | Ngày |
|-----------|----------|--------|------|
| 1, 4, 8 | Panel chi tiết kiểu Asana: Delete trong menu `...`, kéo giãn 440px–50vw, toàn màn hình hai cột, Projects một dòng, bảng field 40/60, ô bình luận dính đáy | 1c6d2e0, e7984f6 | 11-03, 11-04 |
| 2 | Bộ chọn ngày kiểu Asana (+ Start date, gõ DD/MM/YY, giờ hạn mỗi 30 phút, Clear) | 5e4c81e | 11-03 |
| 3, 6, 7 | Cột kéo đổi thứ tự/độ rộng, menu cột, sort 3 lần bấm, Sorts nhiều cấp, nhóm 2 tầng | 410b3ed | 11-03 |
| 5, 9, 10, 11 | Panel Options của Board, Timeline, Calendar | cd38dfb, 4cf99d5 | 11-03 |
| Đợt 11-04 | Min/max độ rộng cột List; Email-to-Task vào My tasks | 84e0107, e2b32b3, 1fc258f | 11-04 |
| Phần A–H | Inbox đủ dữ liệu `.ics` (LOCATION, URL, CATEGORIES, ORGANIZER, ATTENDEE), giải mã `&amp;` | 86ee6b0, 6c85e42 | 11-05 |
| Phần A–H | Timeline Layout options (Color tasks by) | 8097448 | 11-05 |
| Phần A–H | Nhóm con cho Board (swimlane) và Timeline | 01df72a | 11-05 |
| Phần A–H | Schedule: hạn không có độ dài nằm ở hàng Due; ẩn thanh cuộn thừa | 4b9a7cc, 58dbd51 | 11-05 |
| Phần A–H | Inbox (Phần G): bấm dòng chỉ mở rộng, thu lại bằng nút mũi tên | db66344 | 11-05 |
| Phần A–H | Mẫu dự án và mẫu thuộc tính do người dùng tự lưu | 1a93cde | 11-05 |
| Lỗi 11-07 | Schedule: xóa khối giờ có Undo (US34); Starred nhớ thu gập (US14); đồng hồ trang chạy mỗi phút nên ô trống và "missed" theo giờ thật; tạo khối chỉ cho việc mình phụ trách (BR17) | 922e351 | 11-07 |
| Planner 11-07 | Planner + Schedule kiểu Super Productivity: cột ngày (chưa có giờ, có giờ, hạn), From previous days, Planned/Available, + Add, ước tính, ngày kế hoạch, chặn khối sau hạn, chỉ sự kiện kiểu hạn vào Inbox/Convert, Hide/Show hidden, hover tạo việc, Work end (`thiet-ke-planner-schedule.md`) | 9a5bf62 | 11-07 |
| Đợt 11-08 (4 bước) | Tách riêng `/planner` & `/schedule` trên sidebar; bỏ cột `Waiting` cố định, thêm khay `Unscheduled (n)` và kéo từ `Due` kèm badge `Planned` + khóa cột `BR43`; thêm `Month view` cho Schedule (ẩn thẻ `due`, gắn huy hiệu lá cờ `⚑ n` trên tiêu đề ngày); đồng bộ `detail-panel` cho My tasks + dòng `Planned` + `#13 Duplicate task` + chế độ `split-screen` trên view Lịch; 4 mục sửa nhỏ backend (xuất `.ics` chỉ còn hạn, giữ `Missed` > 14 ngày cho việc `todo`, fallback `body-html` cho email, `throttle:10,1` cho sync `.ics`) | working tree | 11-08 |
| Đợt 11-08 (bổ sung UX/UI SP & Asana) | (1) Sửa lỗi khối bận `.ics` mất khung (`PlannerService::color()`, fallback `--ink`), sự kiện `.ics` chưa Convert luôn hiện trên lưới giờ (rê chuột/bấm xem đủ thông tin như Inbox: Course, Location, Link, Organizer, Attendees, Description), khi Convert xong ẩn khỏi lưới và gom vào cờ `⚑`; (2) Bỏ hàng `Plan` (`all-day`) trên `Schedule`, tự xếp việc `Planned` chưa có giờ vào đầu `Work start`; (3) Huy hiệu cờ `⚑` tròn kiểu SP không lặp 3 lần + popover danh sách việc tới hạn; (4) Khóa điều hướng lùi quá khứ trên `Schedule` + `Month view` các ô đều nhau và cuộn dọc; (5) Vạch `Work start`/`Work end` 1 đường ngang xuyên suốt + thu gọn cài đặt giờ làm việc thành 1 khung chung; (6) Sửa tạo việc tại chỗ `+ click to create task` trên lưới giờ; (7) Thêm `Start time` dưới `Start date` và chọn giờ ở dòng `Planned` (`Detail Panel`); (8) Bảng `Projects` rút gọn còn `Project`, `Your role`, `Members` (vòng tròn avatar kiểu Asana) và đưa `Project progress` vào `Project Dashboard` | working tree | 11-08 |

Đặc tả chi tiết cũ đã xóa (2026-11-07); tra lại: `git show a751879:docs/archived/cai-tien-giao-dien-giai-doan-4.md`.
