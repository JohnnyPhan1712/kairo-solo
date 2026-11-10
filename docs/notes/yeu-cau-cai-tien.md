# Yêu cầu cải tiến (gom từ dùng thử)

Cập nhật: 2026-11-11 (xong Đợt 1 đến 4; còn Đợt 5, 6)

## Cách dùng
- Chỉ duy trì 4 phần: **Mới gom (chưa phân loại)**, **Đã chốt, chờ làm**, **Để sau**, và **Đã làm**.
- Người dùng ghi thô vào "Mới gom", không cần định dạng.
- Khi lên kế hoạch đợt, agent phân loại Lỗi / Nhóm 2 (chỉ giao diện, cấu hình view) / Nhóm 1 (route, service, CSDL); người dùng chốt thì chuyển sang "Đã chốt, chờ làm" và ghi `docs/decision.md`.
- Làm xong chuyển sang "Đã làm" kèm commit.
- **Cơ chế dọn dẹp "Đã làm":** Định kỳ làm gọn (khoảng 1 tuần một lần), chỉ lưu giữ các mục hoàn thành trong vòng 1 tuần gần nhất. Các mục cũ hơn hoặc không còn giá trị theo dõi sẽ được lược bỏ để tài liệu luôn ngắn gọn (lịch sử chi tiết đã có git lưu trữ). Mục **Để sau** chỉ giữ việc người dùng chủ động hoãn (hiện chỉ responsive mobile); không duy trì mục "Không làm" (không làm thì không ghi).
- **Quy tắc khảo sát thực tế qua Playwright:** Khi người dùng yêu cầu chỉnh sửa hoặc cải tiến tính năng đối chiếu với ứng dụng tham khảo (Asana, Super Productivity, Linear...), Agent bắt buộc phải dùng Playwright (không dùng Claude in Chrome, người dùng chốt 2026-11-10) để tự mở, tương tác trực tiếp với ứng dụng mẫu (xem hành vi hover, click, animation, cấu trúc popover, luồng thao tác) để hiểu rõ trải nghiệm thực tế trước khi viết code, đảm bảo tính trực quan và chính xác 100%, không suy đoán chủ quan.

## Mới gom (chưa phân loại)
- **Ý tưởng mở rộng trên Top bar (cạnh nút Lịch) — học theo SP (đang cân nhắc)**:
  - Nút Schedule (icon đồng hồ): mở ngăn trượt xem nhanh timeline ngày hôm nay (Schedule day panel) từ bất kỳ trang nào.
  - Nút Notes: mở ngăn trượt xem nhanh danh sách tài liệu cá nhân/dự án do mình tạo.
  - *Mã nguồn tham khảo SP:* `src/app/features/schedule/` (schedule-week, schedule-month, schedule-event, schedule-day-panel), `src/app/features/planner/` (planner.component, planner-day), và tài liệu `docs/archived/super_productivity/ghi_chu_doc_ma_nguon.md`.
- Email-to-Task chưa dùng được: cần bản online có tên miền MX về Mailgun và webhook công khai (chờ giai đoạn 5, xem mục "Chạy thật cần" trong `docs/progress.md`).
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
- **Knowledge kiểu Asana hoặc tích hợp Notion** (người dùng, 2026-11-10; Asana Knowledge gồm Pages, Tables, AI Meetings). Agent đề xuất:
  - **Giữ Tài liệu/Page của Kairo làm phần Knowledge chính** (đã có, tự quản lý được).
  - **Liên kết ngoài + xem trước Notion**: gắn link (Notion, Google Docs, GitHub...) vào việc hoặc dự án, hiện thẻ xem trước (tiêu đề, biểu tượng). Mức 1: chỉ dán link. Mức 2: OAuth "Kết nối Notion", chọn trang qua API, hiện người sửa cuối và thời điểm sửa (lưu token mã hóa, giới hạn khoảng 3 lượt gọi/giây, cần HTTPS: bản Azure đã có). Nhóm 1 (bảng liên kết, route, service).
  - Hạn chế: Notion chặn hiển thị trong iframe, không sửa trực tiếp trong Kairo được; hiện đầy đủ nội dung phải tự render block JSON; giảng viên cần tài khoản Notion để chấm. Không làm đồng bộ hai chiều database Notion (mức 3), vì tốn công và dễ lỗi.
  - **Tables** (bảng dữ liệu cấu trúc, liên kết bản ghi với việc) và **AI Meetings**: không code; đưa vào phần "Hướng phát triển" ở chương 6 của báo cáo. Bản nhỏ thay thế: thuộc tính "Liên kết Page", để việc trỏ tới Page làm hồ sơ tham khảo.

## Đã chốt, chờ làm
*Chốt 2026-11-10 (Đợt 4 thu hẹp 2026-11-11), đã ghi `docs/decision.md`. Thứ tự làm từ trên xuống. Đợt 1 đến 4 xong, xem "Đã làm".*

**Cách chia việc (áp dụng cho mọi đợt)**
- **Phiên chính (Opus):** khảo sát Asana bằng Playwright, viết đặc tả ngắn, quyết định nghiệp vụ, kiểm trên trình duyệt, chạy `/code-review` và `/ponytail-review` cuối đợt.
- **`kairo-scout` (Haiku):** tìm mọi nơi code bị ảnh hưởng trước khi giao việc; chạy `php artisan test` rồi tóm tắt.
- **`kairo-worker` (Sonnet):** code theo đặc tả đã rõ, viết test theo mẫu; gặp chỗ mơ hồ thì dừng và báo lại. Không giao worker quyết định nghiệp vụ.
- File dùng chung (`routes`, migration, `app-shell`, `app.css`): không chạy hai worker song song.

**Đợt 5: Subtask như task kiểu Asana** (sau responsive, trước 23/11 nếu còn thời gian; Nhóm 1 + Nhóm 2; khảo sát Asana trước)
- **Chốt 2026-11-10, thay phương án bản gọn:** subtask được quản lý như một task đầy đủ. Bấm `›` trên dòng subtask mở panel riêng, có breadcrumb `‹ [Tên việc cha]`, đủ Assignee, Due date (kèm Start date/Start time), Planned, Dependencies, Description, Attachments, Comments, History; khối My tasks khi giao cho mình; phần dự án hiện dưới `Inherited projects`, kế thừa dự án và custom field từ việc cha. Badge `💬 n` cạnh subtask trên panel việc cha. Vẫn chỉ một cấp: không thêm subtask lồng nhau.
- **My tasks và kế hoạch:** subtask có người phụ trách hiện trong My tasks của người đó kèm liên kết về việc cha, lên Planner/Schedule và time-block được. Danh sách của dự án vẫn chỉ hiện subtask dưới việc cha.
- **Giao việc:** người khác giao subtask cho mình thì vào Inbox dạng Pending, chấp nhận mới vào My tasks (cùng luật BR03 với task).
- **Dòng subtask ở My tasks (khảo sát Asana 2026-11-11):** sau tên có nhãn xám nhỏ cùng dòng `‹ [Tên việc cha]`; bấm nhãn mở panel của chính subtask (về việc cha qua breadcrumb). Giữ một cột `Task visibility`, không tách: dòng subtask hiện dự án kế thừa kèm ghi chú theo việc cha (Asana ghi "See parent"); panel có dòng "Visible to people who can see its parent task".
- **Người được giao (chốt 2026-11-10):** chỉ thành viên dự án không phải Chỉ xem (giữ BR05 và quyết định 2026-10-31); việc cá nhân chỉ giao cho chính mình. **Không làm** giao cho người ngoài dự án, nên không có collaborator.
- **Cần sửa:** BR03, BR04 ở chương 2 (subtask vào Inbox, My tasks, lên kế hoạch được); `TaskService` (`setPlanned` dòng 265, Duplicate); các truy vấn `whereNull('parent_id')` của My tasks, Inbox (`Task::scope`), Planner, xuất `.ics`, nhắc hạn, Dashboard, Contribution (xét từng chỗ, không đếm trùng); `$store.tasks.find` và vòng lặp `detail-panel` phải mở được id subtask; `TaskService::present` trả đủ dữ liệu subtask (tránh N+1). Chuyển việc cha sang dự án khác: giữ luật BR04, subtask giao cho người không thuộc dự án mới bị bỏ người được giao.

**Đợt 6: Documents 4 cột, không Tags** (mục 10; sau Đợt 5, trước 23/11 nếu còn thời gian; chủ yếu Nhóm 2 + gỡ code)
- **Bỏ Tags (chốt 2026-11-11):** muốn quản lý riêng một chủ đề thì tạo dự án; My tasks tự gom. Điểm yếu (một việc chỉ một dự án, không gom chủ đề xuyên dự án, chuyển dự án mất field) ghi vào "Hướng phát triển" chương 6.
- **Documents ở My tasks (chốt 2026-11-11, theo Asana + bổ sung):** gồm tệp đính kèm của việc đang trong My tasks (như Asana), Page/tệp cá nhân, và Page/tệp do mình tạo ở dự án mình còn quyền xem; mất quyền xem dự án thì tự ẩn. Lọc, sort, group được theo `Project` và `Attached by` (Asana không có, Kairo bổ sung).
- **Gỡ hẳn custom field khỏi Documents (chốt 2026-11-10, chưa có người dùng thật nên không cần giữ dữ liệu):** bỏ cột field, nút `+` tạo field, ô sửa giá trị, filter theo field; gỡ `DocumentService::setFieldValues` và `field_values` của Page/tệp (gồm cột CSDL nếu có, test, chương 2). `kairo-scout` liệt kê đủ chỗ trước khi gỡ.
- **Đúng 4 cột, bật/tắt được:** `Attached by`, `File type`, `Attached to`, `Last modified` (ở My tasks thêm `Project`).
- **Bộ lọc:** quick filter `Pages`, `Images`, `PDFs`, `Files`, `Links` (bỏ `Links` nếu Kairo chưa có tệp kiểu link); `+ Add filter` gồm `Attachment type`, `Attachment source`, `Attached by` (+ `Project` ở My tasks).
- **Cần sửa:** UC, FR, BR (Documents ở My tasks); bỏ câu "Bỏ nhãn (thành field Labels)" ở chương 2 (Labels không tồn tại với người dùng thật).

## Để sau
- **Responsive mobile** theo NFR09, mục 2.6.3 (Nhóm 2, `ke-hoach-tong-the.md` mục 3). Trước đây nằm ở Đợt 4 "bắt buộc trước mốc chấm"; người dùng chuyển xuống để sau (2026-11-11). Lưu ý: đề bài mục 2.6, 2.7 yêu cầu dùng được trên mobile (`decision.md` 2026-11-07), nên cần làm trước khi nộp.

## Đã làm (lưu trong vòng 1 tuần gần nhất)
| Đợt / Mục | Nội dung | Commit | Ngày |
|-----------|----------|--------|------|
| Đợt 1 (Asana) | Mục 7: dòng Add task ở mọi nhóm và khi không nhóm (List, Timeline); mục 3: đường kẻ dọc, ngang cho List, Timeline, Documents; mục 4: cụm `Save view ⌄` có `Save as a new tab`, `Revert to last save`; mục 8: badge `Groups: n` + `✕`, Clear về phẳng, `Hide/Show empty groups` từng tầng | f10be94 | 11-10 |
| Đợt 4 | Now bar (FR27) ở mọi view: trang không có panel riêng (Inbox, Projects, Settings...) nhận khối giờ chưa hết kèm việc của chúng (`MyTasksService::nowState`) và panel chi tiết; bấm tên việc đang làm hoặc "Next" mở panel ngay tại trang, không chuyển sang Schedule | 97111c5 | 11-11 |
| Hàng List kiểu Asana | Pending không còn chữ, người nhận làm mờ + ghi chú ở tooltip (List, Board); mũi tên ⌄ ở mép phải ô field, chỉ hiện khi rê vào đúng ô (kể cả ô đã có giá trị); icon lịch trống cũng theo ô; câu ghi chú Pending bỏ "by" khi không biết người giao | 490e9df | 11-11 |
| Bổ sung Đợt 3 | Nút Filter thành `Filters: n ×` như Sort, Group; Timeline rê chuột kiểu Gantt Asana: hàng sáng, thanh viền nhấn + tay nắm hai đầu, chấm trước (việc này chờ) và chấm sau (việc kia chờ), nhãn ngày trên trục | 618a015 | 11-11 |
| Đợt 3 (Asana) | Mục 2: Add filter đủ như Asana (Completion status, Project/Assignee, Start date, Due date, Created by, Created on, Last modified on, Completed on, Task type, field select và ngày); toán tử is / is not / is empty / is not empty / is between / is not between; mốc ngày, Specific date, Custom range; Filters đếm theo dòng. Mục 1 (Timeline của Kairo = Gantt của Asana, đã khảo sát Gantt): thanh viền có dấu + theo chuột trên hàng việc chưa có ngày, bấm lưới đặt Start–Due theo độ rộng thanh; ô Dates có bộ chọn ngày (nút lịch nét đứt khi rê) và nút x xóa ngày; ẩn với Viewer | e8f9872 | 11-11 |
| Đợt 2 (Asana) | Mục 5: thẻ Board chỉ còn custom field ở thân, footer luôn có Assignee và Due, bấm để sửa tại chỗ (Viewer chỉ xem), bỏ hai mục đó khỏi Show/hide fields; mục 6: ô `Add an option...` ở dropdown field (List, panel), Enter tạo và gán (Asana khảo sát không có dòng tạo này, làm theo yêu cầu đã chốt); mục 9: `+` mở menu `New field`, `+ Add` mở hộp 2 tab `Create new` / `Saved fields`; panel hai khối My tasks + Project; sửa lỗi Add task ở dự án trả 422 (có từ 3087916) | 5c1bfcd | 11-10 |
| Mục 1 | Panel Lịch (Calendars Drawer): tiêu đề ngày căn giữa (`text-align: center`), định dạng `D/M/YY`, vạch phân cách ngày; dòng sự kiện chuẩn `[HH:mm] – [Tên sự kiện]` 24h, giữ nút bên phải (`Task`, `+`, ẩn/hiện) | working tree (chờ nghiệm thu) | 11-08 |
| Mục 2 | Profile: gom toàn bộ `<input type="hidden">` của Working hours vào 1 wrapper duy nhất tránh `gap-4` làm dài khung | working tree (chờ nghiệm thu) | 11-08 |
| Mục 3 | Schedule: đồng nhất cột ngày, bỏ bôi tối nền và nhãn `day off` ở cột T7/CN, hiển thị phẳng thoáng | working tree (chờ nghiệm thu) | 11-08 |
| Mục 4 | Schedule: giảm mật độ đường kẻ ngang, bỏ nét đứt 15m/30m, chỉ giữ đường kẻ phân cách mốc 1 giờ | working tree (chờ nghiệm thu) | 11-08 |
| Mục 5 | Schedule: đổi khối bận sang nền mờ (translucent/dimmed) với đường viền màu bên trái, bỏ sọc gạch chéo | working tree (chờ nghiệm thu) | 11-08 |
| Mục 6 | Schedule Month view: ô ngày đều đặn, sự kiện/task hiển thị dạng thanh pill gọn gồm icon, giờ/thời lượng, tên ngắn gọn và viền màu trái, xếp ngay ngắn | working tree (chờ nghiệm thu) | 11-08 |
| Mục 7 | Planner Unscheduled: bổ sung popover Lọc theo Dự án/Lịch và popover Sắp xếp (Due date, Alphabetical, Project) | working tree (chờ nghiệm thu) | 11-08 |
| Mục 8 | Khắc phục lỗi tự bật panel trống khi resize/zoom cửa sổ trình duyệt | working tree (chờ nghiệm thu) | 11-08 |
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
| Đợt 11-08 (4 bước) | Tách riêng `/planner` & `/schedule` trên sidebar; bỏ cột `Waiting` cố định, thêm khay `Unscheduled (n)` và kéo từ `Due` kèm badge `Planned` + khóa cột `BR43`; thêm `Month view` cho Schedule (ẩn thẻ `due`, gắn huy hiệu lá cờ `⚑ n` trên tiêu đề ngày); đồng bộ `detail-panel` cho My tasks + dòng `Planned` + `#13 Duplicate task` + chế độ `split-screen` trên view Lịch; 4 mục sửa nhỏ backend (xuất `.ics` chỉ còn hạn, giữ `Missed` > 14 ngày cho việc `todo`, fallback `body-html` cho email, `throttle:10,1` cho sync `.ics`) | 3087916 | 11-08 |
| Đợt 11-08 (bổ sung UX/UI SP & Asana) | (1) Sửa lỗi khối bận `.ics` mất khung (`PlannerService::color()`, fallback `--ink`), sự kiện `.ics` chưa Convert luôn hiện trên lưới giờ (rê chuột/bấm xem đủ thông tin như Inbox: Course, Location, Link, Organizer, Attendees, Description), khi Convert xong ẩn khỏi lưới và gom vào cờ `⚑`; (2) Bỏ hàng `Plan` (`all-day`) trên `Schedule`, tự xếp việc `Planned` chưa có giờ vào đầu `Work start`; (3) Huy hiệu cờ `⚑` tròn kiểu SP không lặp 3 lần + popover danh sách việc tới hạn; (4) Khóa điều hướng lùi quá khứ trên `Schedule` + `Month view` các ô đều nhau và cuộn dọc; (5) Vạch `Work start`/`Work end` 1 đường ngang xuyên suốt + thu gọn cài đặt giờ làm việc thành 1 khung chung; (6) Sửa tạo việc tại chỗ `+ click to create task` trên lưới giờ; (7) Thêm `Start time` dưới `Start date` và chọn giờ ở dòng `Planned` (`Detail Panel`); (8) Bảng `Projects` rút gọn còn `Project`, `Your role`, `Members` (vòng tròn avatar kiểu Asana) và đưa `Project progress` vào `Project Dashboard` | 3087916 | 11-08 |

Đặc tả chi tiết cũ đã xóa (2026-11-07); tra lại: `git show a751879:docs/archived/cai-tien-giao-dien-giai-doan-4.md`.
