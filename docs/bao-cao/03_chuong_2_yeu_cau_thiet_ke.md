# Chương 2. Yêu cầu và thiết kế hệ thống

Chương này phân tích yêu cầu và thiết kế hệ thống dựa trên hai nguồn: **khảo sát** các ứng dụng liên quan (mục 1.3) và **hướng dẫn thực hiện đồ án** (kiến trúc, MVC, bảo mật, luồng nghiệp vụ chính). Các ứng dụng tham khảo đã được khảo sát thực tế; ghi chú và ảnh chụp lưu ở `docs/ghi-chu/archived/<tên ứng dụng>/` (không chèn vào báo cáo). Trong chương, nguồn được ghi tắt:

- **[V]** Vikunja
- **[SP]** Super Productivity
- **[FC]** FullCalendar và Schedule-X
- **[K]** Kanboard
- **[A]** Asana

Mỗi nội dung chỉ được mô tả đầy đủ ở một chỗ, các chỗ khác dẫn mã: ràng buộc và cách tính ở quy tắc nghiệp vụ (`BRmm.nn`, mục 2.1.6), hành vi kiểm thử được ở tiêu chí chấp nhận (`US`, mục 2.1.2), chức năng ở yêu cầu chức năng (`FR`, mục 2.1.4), bố cục và lý do giao diện ở mục 2.6. Toàn bộ hệ thống chia thành **13 phân hệ (module)** khớp 1-1 với đặc tả sống trong thư mục `docs/nghiep-vu/`: (01) Tài khoản, (02) Việc, (03) Tổ chức việc, (04) Dự án, (05) Tài liệu, (06) Lập kế hoạch, (07) Chi phí (Time tracking, Budget, Timesheets), (08) Cuộc họp (AI Meetings), (09) Tích hợp lịch, email và Google Drive, (10) MCP Server cho trợ lý AI, (11) Thông báo và báo cáo, (12) Lịch sử và khôi phục, (13) Quản trị. Mã `UCmm.nn` và `BRmm.nn` đánh theo số phân hệ (`mm = 01..13`, `nn` theo thứ tự trong phân hệ) và được quản lý tự động bằng script `php tools/danh-so.php` kèm bài kiểm thử `NghiepVuNumberingTest`.

**Bảng 2.1. Quyết định thiết kế và nguồn tham khảo**

| # | Nội dung | Nguồn khảo sát | Quyết định | Xem |
| --- | --- | --- | --- | --- |
| 1 | Dự án, việc, việc con, người theo dõi | [V] `project`, `tasks`, `label`; [A] task detail, Collaborators | Giữ dự án phẳng, việc, việc con một cấp (`parent_id`) có hạn và người phụ trách riêng. Bổ sung **Collaborator** (`task_collaborators`, theo Asana) để thành viên dự án theo dõi bình luận, tệp và hoàn thành mà không nhân bản người phụ trách. Chưa làm nhãn (Tags) đa dự án, mức ưu tiên 0–5 hay nhắc riêng từng việc. | BR02.04, BR02.05, BR02.09 |
| 2 | Trạng thái và cột của Board | [V] bucket gắn `done_bucket_id`; [A] cột là section, hoàn thành bằng Mark complete | Hai trạng thái duy nhất `todo`, `done`; cột Board là section (hoặc field single-select) nên kéo thẻ không tự đổi trạng thái, tránh lệch dữ liệu. | BR02.02, BR03.03 |
| 3 | Vai trò trong dự án | [V] Read, Write, Admin; [A] Project admin, Editor, Commenter, Viewer | Áp dụng đủ **bốn vai trò** theo Asana: **Chủ dự án (Owner)**, **Biên tập (Editor)**, **Bình luận (Commenter)** và **Chỉ xem (Viewer)**. Commenter được bình luận việc/page và trả lời message nhưng không sửa việc, không được giao việc, không đính tệp. Giữ mời email (có tài khoản vào thẳng, chưa có gửi link 7 ngày) và link mời bắt buộc đăng nhập. Mỗi dự án có đúng một Chủ dự án, cho phép chuyển quyền chủ. | 2.1.1, BR04.01, BR04.02 |
| 4 | Hạn chót tách khỏi giờ làm | [V] `due_date`, `start_date`, `end_date`; [SP] `PlannerDay` tách kế hoạch và hạn | Tách bạch ba khái niệm: **hạn** (`due_at`), **ngày kế hoạch** (`planned_on` cho Planner) và **khối giờ** (`time_blocks`, một việc nhiều khối). `start_date` (kèm `start_time` tùy chọn) chỉ vẽ dải trên Calendar/Gantt. Không cái nào tự đổi cái nào. | BR02.06, BR06.01, BR06.02 |
| 5 | Inbox | [SP] danh sách việc chờ; [V] dự án mặc định; [A] Inbox là hộp thông báo | Theo Asana: Inbox là hộp thông báo (Activity, Bookmarks, Archive, @Mentioned), không phải trạng thái việc. Việc từ nguồn `.ics` loại Task, email chuyển tiếp và việc được giao vào thẳng My tasks (`todo`), không có bước Accept/Decline. | BR02.01, BR02.03, BR02.13 |
| 6 | Thêm việc và lặp lại | [SP] Estimate, Repeat; [A] nút Add task tách đôi, + Create | Nút Add task tách đôi (Task, Milestone) ở đầu My tasks, dự án và dòng Add task trong từng nhóm; nút `+ Create` ở thanh trên. Hỗ trợ ước lượng `estimate_minutes` (5–1440 phút) và quy tắc lặp (`daily`, `weekly`, `monthly`, `yearly`, `periodic`). | BR02.01, BR02.06, BR06.01 |
| 7 | Section | [A] My tasks mặc định 4 section; dự án tự đặt | Section là option của field hệ thống `section` (mỗi người một field cho My tasks với mặc định `Recently assigned`, `Do today`, `Do next week`, `Do later`; mỗi dự án một field với mặc định `To do`, `Doing`, `Done`). Board theo section hay theo field single-select dùng chung một cơ chế. | BR03.03 |
| 8 | Trường tùy chỉnh (field) | [A] Custom fields, Field access, Saved fields; [V] `labels` | **Sáu kiểu** field: Single-select, Multi-select, Number (có định dạng Number / Percent / Currency), Text, Date, **People** (chọn nhiều thành viên). Giá trị lưu JSON `tasks.field_values`. Field hệ thống `Section` và `Story points`; **Field access** phân quyền sửa theo field và 3 cột Assignee, Due date, Estimated time; tự lưu **Saved fields** (`field_templates`). | BR03.04, BR04.15 |
| 9 | My tasks là màn hình mở đầu | [A] My tasks gom việc mọi dự án | Đặt `/my-tasks` làm đích của `/` (thay `/schedule` ở giai đoạn đầu) để người dùng vào thẳng danh sách việc của mình. Gồm các tab List, Board, Calendar, Dashboard, Documents, Meetings và Page ghim; cột Planned, Estimate, Actual time (khi bật Time tracking), Project, Task visibility và field cá nhân. | BR03.01, BR07.01 |
| 10 | Nhiều view (tab) và Save view | [A] tab bar, Options, Save view, Save as a new tab | Mỗi tab là một dòng `views`. My tasks lưu ngay; ở dự án thay đổi là bản nháp trình duyệt cho tới khi Biên tập trở lên bấm **Save view**, **Revert to last save** hoặc **Save as a new tab**. Thanh tab cuộn ngang khi nhiều tab. | BR03.01 |
| 11 | Gantt, phụ thuộc, mốc, Baseline & Critical path | [A] Timeline & Gantt, Dependencies, Milestone | Hợp nhất thành view **Gantt** (`type = timeline`) của dự án: bảng trái kéo rộng cột được, thanh thời gian bên phải, nối phụ thuộc FS (xong mới bắt đầu), tự động dời ngày theo chế độ (`none`, `maintain`, `consume`) và Work days (`all`, `business`). Hỗ trợ xem **Baseline** (từ nhật ký) và đường găng (**Critical path**). | BR02.10, BR02.11, BR03.01 |
| 12 | Overview, Status updates và Workload | [A] Overview, Status update, Workload | Bổ sung tab **Overview** (mô tả dự án, thành viên, tóm tắt budget cho Chủ dự án, mốc, hoạt động), trang soạn **Status update** toàn màn hình có cộng tác bản nháp (`status_drafts`) và ảnh chụp mục nổi bật, cùng tab **Workload** lưới theo ngày so sức chứa (Estimated / Task count / Actual / Cost). | BR04.07, BR04.08, BR04.11 |
| 13 | Tài liệu, Page, KaTeX và Embed | [A] Files, Page, Embed | Tab **Documents** gom tệp, link, page và phân loại bằng **Category**. Editor Tiptap hỗ trợ Markdown, công thức toán **KaTeX**, kéo thả khối, bình luận gắn chữ có Resolve, kiểm soát xung đột bằng `pages.version` (409) và cảnh báo người đang sửa (`editing`). Tab **Embed** hỗ trợ YouTube, Vimeo, Google Docs/Sheets/Slides, Figma, Canva, Loom và tldraw. | BR05.01–BR05.06 |
| 14 | Lập kế hoạch (Planner & Schedule) | [SP] Planner, Schedule day panel; [FC] FullCalendar | Tách hai trang dùng chung dữ liệu: **Planner** (`/planner`, cột ngày + `Planned / Available`, trừ **giờ nghỉ trưa**) và **Schedule** (`/schedule`, FullCalendar Day/Week/Month, việc có `planned_on` tự chảy vào giờ làm việc nhảy qua giờ nghỉ trưa). Gỡ các nút tự xếp `Put in first free slot` / `Reschedule all`, thay bằng kéo thả trực tiếp và chọn ngày/giờ Planned trong panel. Thẻ việc đang tới giờ chuyển xuống góc dưới phải (dock). | BR01.08, BR06.01–BR06.11 |
| 15 | Ghi giờ, Đồng hồ, Budget & Timesheets | [A] Time tracking, Budgets, Timesheets | Bổ sung phân hệ **Chi phí**: ghi giờ trên việc hoặc General work on project (`time_entries`), đồng hồ bấm giờ chạy nền (`timers`, tự dừng sau 12 giờ), ngân sách theo tiền hoặc theo giờ kèm đơn giá từng thành viên (`project_budgets`, `project_rates`, chỉ Chủ dự án thấy, cảnh báo Inbox 80%/100%), và lưới **Timesheets** tuần kèm luồng nộp – duyệt (`timesheet_submissions`, có thể do quản trị viên chỉ định người duyệt). | BR07.01–BR07.05 |
| 16 | Cuộc họp & Biên bản AI (Meetings) | Nhu cầu thực tế nhóm dự án + Google Meet + Gemini | Xây mới phân hệ **Meeting**: nhập bản chép lời Google Meet tự động hoặc tự ghi âm trên trình duyệt (WebM từng đoạn 30 giây), xử lý nền bằng hàng đợi gọi **Gemini API** tạo biên bản (Page ẩn) và gợi ý việc để duyệt tạo nhanh. Bổ sung **Schedule meeting** lên lịch Google Meet cho dự án và gắn cuộc họp sắp tới (`project_meetings`). | BR08.01–BR08.11 |
| 17 | Tích hợp lịch 2 chiều, Google Drive & iCal | [SP] nguồn `.ics`; [A] Google Drive Picker | Đọc lịch qua link `.ics` (chống SSRF, `sabre/vobject`) **và** qua **Google Calendar API**; hỗ trợ ghi hạn (`Due`) một chiều ra lịch chính Google (`PushGoogleCalendar` qua hàng đợi), đăng ký link iCal bí mật cho lịch kế hoạch (`/ical/{user}/{token}.ics`), và chọn gắn link tệp qua **Google Drive Picker** (`drive.file`). | BR09.01–BR09.09, BR09.12 |
| 18 | Email-to-Task (tự kiểm DKIM) | [K] Mailgun webhook; [A] `x@mail.asana.com`, email phụ | Hỗ trợ hai cơ chế qua **Mailgun Inbound MIME**: địa chỉ chung `x@…` / `x+p{id}@…` xác thực người gửi bằng **tự kiểm chữ ký DKIM (RFC 6376)** trên thư gốc (`body-mime`, không tin header kết quả của Mailgun) kèm **email phụ đã xác minh** (`user_emails`) và gán người phụ trách/collaborator qua ô To/Cc; cùng địa chỉ có mã bí mật `{inbox_token}@…` cho quy tắc tự chuyển tiếp Gmail. | BR09.10, BR09.11 |
| 19 | MCP Server cho trợ lý AI | Model Context Protocol (MCP), Laravel Passport | Cung cấp endpoint `/mcp` chuẩn **MCP** xác thực bằng **OAuth 2.0 (Laravel Passport)** với dynamic client registration giới hạn redirect URI an toàn, **42 tool** và **4 prompt** dùng lại toàn bộ Policy và Service của Kairo; xác nhận 2 bước khi thêm thành viên, tải tệp qua link ký một lần (`/mcp-uploads/{token}`), hoàn tác qua `undo` trong 10 phút. | BR10.01–BR10.11 |
| 20 | Thông báo, Dashboard, Lịch sử & Quản trị | [A] Do not disturb, Dashboard, Activity; yêu cầu đồ án | Tách Do not disturb khỏi giờ làm việc; gửi nhắc hạn 4 mốc, Your day, email gom 2 giờ, Weekly overdue, cảnh báo budget, nhắc timesheet. Nhật ký `audit_logs` chỉ thêm kèm Undo theo lô (`AuditService::batch`), History, Activity, Trash 30 ngày, bảng Contribution xuất minh chứng PDF/CSV. Quản trị viên cấp/khóa tài khoản, chỉ định người duyệt timesheet, xem nhật ký chỉ siêu dữ liệu. | BR11.01–BR13.04 |

## 2.1. Yêu cầu hệ thống

### 2.1.1. Tác nhân và phân quyền

**Bảng 2.2. Danh sách tác nhân**

| Tác nhân | Loại | Mô tả |
| --- | --- | --- |
| Khách | Người | Chưa đăng nhập; đăng ký (khi hệ thống mở), đăng nhập, đặt lại mật khẩu, mở link mời vào dự án (phải đăng nhập hoặc đăng ký mới tham gia được) |
| Người dùng | Người | Đã đăng nhập; toàn quyền với việc cá nhân, cài đặt, nguồn lịch, kết nối Google, địa chỉ email nhận việc, link iCal lịch kế hoạch, ghi giờ và cuộc họp cá nhân; quyền trong từng dự án theo vai trò (Bảng 2.3) |
| Quản trị viên | Người | Người dùng có thêm quyền cấp/khóa/mở khóa tài khoản, chỉ định người duyệt timesheet, chuyển chủ dự án của tài khoản bị khóa và xem nhật ký thao tác (chỉ siêu dữ liệu, không xem nội dung việc) |
| Bộ lập lịch (Scheduler, `routes/console.php`) | Hệ thống (thời gian) | Chạy định kỳ: mỗi phút `notifications:send` (nhắc hạn, Your day, email gom, quá hạn tuần, cảnh báo budget, nhắc timesheet, nhắc cập nhật trạng thái thứ Sáu, dừng đồng hồ quá 12 giờ); mỗi 5 phút `calendars:sync` và `meetings:close-stale`; mỗi 10 phút `meet:import`; mỗi 15 phút `meetings:sync-planned`; mỗi giờ `calendar:push`; mỗi ngày `trash:purge` |
| Máy chủ nguồn `.ics` | Hệ thống ngoài | Trả tệp iCalendar qua HTTP(S) khi đồng bộ nguồn lịch |
| Google (Calendar API, Meet API, Drive Picker) | Hệ thống ngoài | Đọc/ghi lịch Google Calendar, cung cấp bản chép lời Google Meet và mở Google Picker gắn link tệp Drive sau khi người dùng cấp quyền OAuth |
| Mailgun | Hệ thống ngoài | Chuyển tiếp email gửi tới tên miền nhận việc vào webhook `/webhooks/inbound-email/mime` (kèm thư gốc `body-mime`) và gửi email thông báo/xác minh/cấp tài khoản qua SMTP |
| Gemini | Hệ thống ngoài | API trí tuệ nhân tạo xử lý chép lời tệp ghi âm WebM, viết biên bản cuộc họp theo JSON schema và gợi ý công việc |
| Ứng dụng MCP (Claude…) | Hệ thống ngoài | Trợ lý AI gọi các tool/prompt tại `/mcp` thay mặt người dùng sau khi được ủy quyền qua OAuth 2.0 (Passport) |

Chủ dự án, Biên tập, Bình luận (Commenter) và Chỉ xem không phải tác nhân riêng mà là **vai trò** của Người dùng trong từng dự án (gán cho từng cặp người dùng – dự án):

**Bảng 2.3. Ma trận phân quyền theo vai trò trong dự án**

| Chức năng | Chủ dự án | Biên tập | Bình luận | Chỉ xem |
| --- | :---: | :---: | :---: | :---: |
| Xem dự án, việc và mọi view (Overview, List, Board, Gantt, Calendar, Workload, Dashboard, Documents, Page, Messages, Meetings), đọc bình luận | ✓ | ✓ | ✓ | ✓ |
| Xem History, Activity, bảng Contribution; Export CSV, xuất minh chứng đóng góp; lưu mẫu dự án | ✓ | ✓ | ✓ | ✓ |
| Tham gia/rời theo dõi một việc (Join/Leave task làm Collaborator) | ✓ | ✓ | ✓ | ✓ |
| Bình luận việc và page, trả lời message; thêm/bỏ collaborator khác; sửa, xóa (kèm Undo) bình luận của chính mình | ✓ | ✓ | ✓ | |
| Gửi message mới, xóa message của chính mình; đính tệp, ảnh vào bình luận; Resolve luồng bình luận ở page | ✓ | ✓ | | |
| Tạo, sửa, hoàn thành, giao việc; quản lý section, field, view (Save view), phụ thuộc, tài liệu, page, bài Status update, Import CSV; ghi giờ & nộp timesheet; lên lịch/ghi âm cuộc họp dự án | ✓ | ✓ | | |
| Sửa field bị giới hạn bằng Field access (giá trị trên việc, tên, option, xóa) | ✓ | ✓ (khi được chọn) | | |
| Đặt Field access cho field và 3 cột có sẵn (Assignee, Due date, Estimated time) | ✓ | | | |
| Xóa việc; hoàn tác ngay (Undo) thao tác của mình; khôi phục giá trị cũ từ History; khôi phục mục do mình xóa từ Trash | ✓ | ✓ | | |
| Undo import ở dòng Activity | ✓ (mọi lần nhập) | ✓ (lần mình nhập) | | |
| Restore mục người khác xóa từ dòng xóa trong Activity | ✓ | | | |
| Bật/tắt Time tracking; xem và đặt Budget, đơn giá, cột Cost; xem Time review và duyệt timesheet của dự án (khi không chỉ định người duyệt riêng) | ✓ | | | |
| Sửa thông tin dự án, lưu trữ, xóa dự án; chuyển quyền Chủ dự án | ✓ | | | |
| Mời thành viên (email hoặc link), thu hồi lời mời, đổi vai trò, gỡ thành viên | ✓ | | | |

- Việc cá nhân (không thuộc dự án) chỉ người phụ trách (hoặc người tạo khi chưa giao) xem và thao tác được.
- Người Bình luận ngoài quyền bình luận, trả lời message và quản lý collaborator có phạm vi giống Chỉ xem: không được giao việc, không sửa việc, không ghi giờ (mã nguồn kiểm tra bằng tập hằng `ProjectMember::WORKERS`).
- Người Chỉ xem và Bình luận vẫn lọc, sắp xếp, nhóm tạm trong view dự án cho riêng mình (BR03.01) nhưng không lưu view cho cả nhóm.
- Quản trị viên **không** xem nội dung việc, tài liệu hay chi phí của người khác, kể cả trong nhật ký thao tác (BR13.04).
- Mọi kiểm tra quyền đều thực hiện ở máy chủ bằng Laravel Policy (`NFR02`), không phụ thuộc ẩn/hiện trên giao diện.

### 2.1.2. User story và tiêu chí chấp nhận

**Bảng 2.4. Danh sách user story và tiêu chí chấp nhận**

| Mã | Câu chuyện | Tiêu chí chấp nhận |
| --- | --- | --- |
| | **Tài khoản** | |
| US01 | Là người dùng, tôi muốn đăng nhập, đổi mật khẩu lần đầu và cấu hình giờ làm việc, giờ nghỉ trưa, ngày nghỉ (Out of office) để kế hoạch và thông báo khớp lịch sống của mình. | Đăng ký bật/tắt bằng cấu hình `REGISTRATION` (BR01.01); tài khoản quản trị cấp bắt đặt mật khẩu mới ở `/first-password` (BR01.04). Đặt giờ làm việc từng ngày (bước 15 phút) và giờ nghỉ trưa chung (BR01.08); múi giờ tự đồng bộ theo trình duyệt (BR01.09); cài tối đa 20 khoảng Out of office có tùy chọn dừng email (BR01.10); chọn giao diện Light/Dark/System lưu ở trình duyệt (BR01.11). |
| | **Việc** | |
| US02 | Là người dùng, tôi muốn thêm nhanh việc hoặc mốc ngay trong My tasks, dự án hoặc qua nút `+ Create` để không sót việc. | Nút Add task tách đôi (Task, Milestone) ở đầu trang và dòng Add task cuối mỗi nhóm; tiêu đề bắt buộc, tối đa 255 ký tự (BR02.01). Nút `+ Create` ở thanh trên mở hộp tạo nhanh Task, Project, Page, Message, Calendar link, Invite. |
| US03 | Là thành viên Biên tập, tôi muốn chia việc thành việc con có hạn, người làm riêng và chuyển đổi qua lại giữa việc thường và việc con. | Việc con một cấp, có hạn, người phụ trách, mô tả, tệp, bình luận và panel riêng (BR02.09). Trong List/Gantt mở thu gọn ngay dưới việc cha; đổi việc thành việc con hoặc tách ra bằng menu Convert to › Subtask / Remove as subtask hoặc kéo thả, có Undo. |
| US04 | Là chủ dự án, tôi muốn đặt mốc (milestone), quy tắc lặp lại và phụ thuộc giữa các việc để cả nhóm thấy thứ tự và xung đột tiến độ. | Tạo hoặc chuyển đổi Milestone (BR02.10); đặt quy tắc lặp `daily`/`weekly`/`monthly`/`yearly`/`periodic` sinh bản kế tiếp khi hoàn thành (BR02.06); nối phụ thuộc FS cùng dự án không tạo vòng lặp, tự dời việc chờ theo chế độ dự án (`none`/`maintain`/`consume`) và báo `unblocked` khi việc chặn xong (BR02.11). |
| US05 | Là thành viên dự án, tôi muốn theo dõi một việc (Collaborator) và xem mọi cập nhật mới trong Inbox để không bỏ lỡ trao đổi. | Hộp Members trên panel cho phép thêm/bỏ collaborator hoặc tự Join/Leave (BR02.04); tự thêm người tạo, phụ trách, người bình luận, người được @ và người ở Cc email. Inbox có 4 tab Activity, Bookmarks, Archive, @Mentioned, lọc theo Unread và loại thông báo, không có số đếm trên thanh bên (BR02.13). |
| US06 | Là thành viên dự án, tôi muốn việc được giao cho mình vào thẳng My tasks để lên kế hoạch ngay. | Khi người khác giao việc (Owner/Editor), việc giữ trạng thái `todo`, vào section đầu My tasks của người nhận và sinh dòng `assigned` ở Inbox; không có bước Accept/Decline; giao lại thì bỏ khối giờ chưa chạy và ngày kế hoạch của người cũ (BR02.03). |
| | **Tổ chức việc** | |
| US07 | Là người dùng, tôi muốn mở Kairo vào thẳng My tasks và sắp xếp việc theo section, bảng Board, lịch Calendar. | `/` chuyển về `/my-tasks`; mặc định có 4 section và 6 tab (List, Board, Calendar, Dashboard, Documents, Meetings); kéo thẻ trên Board đổi section hoặc field single-select mà không đổi trạng thái `todo`/`done` (BR03.01–BR03.03). |
| US08 | Là người dùng, tôi muốn tạo field tùy chỉnh (gồm kiểu People và định dạng số), giới hạn quyền sửa cột (Field access) và lưu nhiều view. | Hỗ trợ 6 kiểu field (Single-select, Multi-select, Number có định dạng tiền tệ/%, Text, Date, People), tự lưu Saved fields; Chủ dự án giới hạn sửa theo field và 3 cột Assignee, Due date, Estimated time (BR03.04). Thay đổi view ở dự án là bản nháp trình duyệt cho tới khi Save view / Save as a new tab (BR03.01). |
| US09 | Là thành viên dự án, tôi muốn xem tiến độ trên Gantt (kèm Baseline và đường găng), tìm kiếm nhanh và xuất CSV. | Tab Gantt hiển thị bảng trái kéo rộng cột được, thanh thời gian, nối phụ thuộc trực tiếp, hiển thị Baseline so với lịch sử và đường găng; tìm kiếm nhanh thanh trên và trang kết quả `/search/results` (BR03.06); xuất CSV UTF-8 BOM chống CSV injection (BR03.05); thao tác bằng phím tắt (BR03.07). |
| | **Dự án** | |
| US10 | Là chủ dự án, tôi muốn tạo dự án từ Template gallery (kể cả chép việc chưa xong theo ngày tương đối), mời thành viên với 4 vai trò và chuyển quyền chủ khi cần. | Trang `/projects/new` gồm Blank project (chọn view khởi tạo), Your templates (hỗ trợ Include tasks tới 500 việc, tự tính ngày theo ngày bắt đầu) và Import CSV (BR04.12–BR04.14). Hộp Share mời tối đa 50 email/lần (Owner/Editor/Commenter/Viewer) hoặc bật invite link; cho phép Leave project và chuyển Chủ dự án (BR04.01, BR04.02). |
| US11 | Là trưởng nhóm, tôi muốn nhập bảng phân công từ CSV (kể cả field tùy chỉnh và việc con) và hoàn tác cả lô nếu nhập nhầm. | Import CSV tối đa 1 MB / 500 dòng, ghép cột tiêu chuẩn, Start date, Estimated time, Subtask of và mọi field dự án được phép sửa; xem trước lỗi từng dòng; xác nhận ghi theo `batch_id` cho phép Undo import từ Activity (BR04.09, BR04.10). |
| US12 | Là thành viên dự án, tôi muốn trao đổi qua bình luận, Messages và cập nhật trạng thái dự án ở tab Overview. | Bình luận hỗ trợ editor định dạng, ảnh/tệp (Editor+), @mention; tab Messages cho chủ đề chung (BR04.06). Tab Overview tổng hợp mô tả, thành viên, budget (Owner), mốc và Activity; trang soạn Status update có bản nháp cộng tác và mục nổi bật tự chụp số liệu từ máy chủ (BR04.07, BR04.08). |
| US13 | Là quản lý dự án, tôi muốn xem tab Workload để biết tải công việc từng thành viên theo ngày so với sức chứa thực tế. | Lưới Workload theo ngày/tuần/tháng chia đều Estimated time trên ngày làm việc (trừ ngày nghỉ, Out of office và giờ nghỉ trưa), hỗ trợ chuyển số đo Task count / Actual time và công tắc Cost cho Chủ dự án; phần vượt sức chứa tô đỏ (BR04.11). |
| | **Tài liệu** | |
| US14 | Là người dùng, tôi muốn quản lý tệp, link và ghi chú Page hỗ trợ Markdown, công thức toán KaTeX, bình luận gắn chữ và không bị mất bài khi sửa trùng. | Tab Documents phân loại bằng Category, tải `.md` thành Page (BR05.04); kiểm tra MIME thực bằng `finfo`, tối đa 100 MB (BR05.01). Page hỗ trợ KaTeX (`$x$`, `$$x$$`), Outline, ghim thành tab, bình luận gắn chữ có Resolve, kiểm soát xung đột bằng `pages.version` (409) và cảnh báo "X is editing this page" (BR05.02–BR05.05). Tab Embed nhúng YouTube, Figma, Google Docs, tldraw… (BR05.06). |
| | **Lập kế hoạch** | |
| US15 | Là người dùng, tôi muốn lập kế hoạch theo ngày ở Planner và xếp khối giờ tránh giờ bận, giờ nghỉ trưa trên Schedule. | Planner chia cột ngày với `Planned / Available` (đã trừ giờ nghỉ trưa, BR06.06) và 3 phần chưa có giờ / có giờ / hạn. Schedule (Day/Week/Month) cho kéo thả tạo, dời, giãn khối giờ (bước 15 phút), chặn khối kết thúc sau hạn (BR06.04), cảnh báo chồng giờ (BR06.03); việc có `planned_on` tự chảy vào giờ làm việc nhảy qua giờ nghỉ trưa (BR06.09). |
| US16 | Là người dùng, tôi muốn rà việc đầu ngày, theo dõi khối đang chạy ở góc màn hình và xử lý khối lỡ. | Popup Your day hiện một lần mỗi ngày gồm Today, Missed, Due soon (BR06.10). Thẻ dock góc dưới phải đếm ngược khối đang chạy và chuyển vàng khi còn ≤ 25% thời lượng (BR06.11). Hoàn thành sớm tự trả lại giờ chưa dùng (BR06.05); việc có khối lỡ gom vào From previous days để lên lại kế hoạch (BR06.07, BR06.08). |
| | **Chi phí (Time tracking, Budget, Timesheets)** | |
| US17 | Là thành viên dự án, tôi muốn ghi giờ đã làm hoặc bấm đồng hồ chạy nền cho công việc để đối chiếu Actual với Estimated. | Bật Time tracking theo dự án hoặc My tasks (BR07.01); ghi giờ 1 phút – 24 giờ/ngày (kèm Billable, Description) hoặc bấm đồng hồ chạy cả khi đóng trình duyệt, tự dừng ở 12 giờ và tách qua nửa đêm (BR07.02). |
| US18 | Là chủ dự án, tôi muốn đặt ngân sách (tiền hoặc giờ), đơn giá từng thành viên và nhận cảnh báo khi sắp vượt ngân sách. | Chỉ Chủ dự án thấy và đặt Budget (`cost` hoặc `time`), đơn giá theo người và lọc All / Billable / Non-billable (BR07.03); báo Inbox khi Actual đạt ngưỡng (mặc định 80%) và 100% (BR07.04). |
| US19 | Là thành viên và quản lý, tôi muốn điền timesheet tuần, nộp duyệt, duyệt/từ chối và xuất báo cáo CSV. | Trang Timesheets có tab My timesheet (prepopulate, Copy tasks, Clear, Export CSV) và Time review cho Chủ dự án hoặc người duyệt do quản trị viên chỉ định; luồng trạng thái Not submitted → In review → Approved / Rejected kèm khóa sửa giờ và nhắc Inbox hàng tuần (BR07.05). |
| | **Cuộc họp (AI Meetings)** | |
| US20 | Là người dùng, tôi muốn nhập bản chép lời Google Meet hoặc tự ghi âm cuộc họp để AI tự viết biên bản và gợi ý công việc. | Nhập tự động từ Google Meet API mỗi 10 phút (BR08.04) hoặc tự ghi âm WebM từng đoạn 30 giây trên trình duyệt có xác nhận thông báo ghi âm (BR08.05). Job nền gọi Gemini tạo biên bản (Page ẩn) và tối đa 30 gợi ý việc để duyệt Add / Add all / Dismiss (BR08.02, BR08.03, BR08.06). |
| US21 | Là thành viên Biên tập, tôi muốn lên lịch họp Google Meet cho dự án hoặc gắn cuộc họp sắp tới vào tab Meetings của dự án. | Schedule meeting tạo sự kiện trên lịch Google chính của người lên lịch kèm danh sách khách mời dự án và link Meet (BR08.11); Add to project gắn cuộc họp sẵn có; đồng bộ thay đổi từ Google mỗi 15 phút và tự gắn biên bản/ghi âm vào đúng dự án. |
| | **Tích hợp lịch, email và Google Drive** | |
| US22 | Là người dùng, tôi muốn đồng bộ nguồn lịch `.ics` hoặc Google Calendar (chiều vào và ghi hạn chiều ra), đồng thời đăng ký lịch kế hoạch qua iCal. | Thêm nguồn `.ics` (chống SSRF) hoặc lịch từ Google Calendar API (kể cả lịch Google Classroom), lọc tiêu đề, phân loại Event/Task để tự tạo việc (BR09.01–BR09.06, BR09.08). Bật Show my due dates để đồng bộ hạn một chiều lên lịch chính Google (BR09.07) và tạo link iCal bí mật cho khối giờ/`planned_on` (BR09.09). |
| US23 | Là người dùng, tôi muốn chuyển tiếp email vào My tasks hoặc dự án một cách an toàn và gắn tệp trực tiếp từ Google Drive. | Gửi/chuyển tiếp tới địa chỉ chung `x@…` hoặc `x+p{id}@…` (tự kiểm chữ ký DKIM RFC 6376, hỗ trợ tối đa 5 email phụ đã xác minh, gán người phụ trách qua To và collaborator qua Cc) hoặc địa chỉ có mã bí mật `{inbox_token}@…` (BR09.10, BR09.11). Nút Google Drive mở Google Picker gắn link tệp bằng quyền `drive.file` (BR09.12). |
| | **MCP Server cho trợ lý AI** | |
| US24 | Là người dùng, tôi muốn kết nối trợ lý AI (như Claude) với Kairo qua MCP để tra cứu, lên kế hoạch, tạo việc hàng loạt mà vẫn giữ nguyên phân quyền và hoàn tác được. | Kết nối OAuth 2.0 (Passport) tại `/mcp` (BR10.01); mọi tool giữ đúng quyền người dùng, giới hạn 120 lượt/phút (BR10.02, BR10.03); tạo/sửa theo lô có savepoint, thêm thành viên cần xác nhận 2 bước, xóa chỉ vào Trash, hoàn tác trong 10 phút và ngắt kết nối bất cứ lúc nào ở Settings › Integrations (BR10.04–BR10.11). |
| | **Thông báo và báo cáo** | |
| US25 | Là người dùng, tôi muốn cấu hình nhắc hạn, email buổi sáng, Do not disturb và xem Dashboard trực quan. | Cài đặt 4 mốc nhắc hạn, Your day, email gom 2 giờ, Weekly overdue, Browser notifications và lịch Do not disturb tách khỏi giờ làm việc (BR11.01, BR11.02). Tab Dashboard của My tasks và dự án tính số liệu tức thời (gồm khối Time, Budget khi bật), bấm số mở danh sách việc gốc (BR11.03). |
| | **Lịch sử, khôi phục và quản trị** | |
| US26 | Là thành viên dự án, tôi muốn hoàn tác nhanh (Undo), xem History/Activity, khôi phục từ Trash và xuất minh chứng đóng góp (Contribution). | Toast Undo (6 giây / Ctrl+Z), History của việc và page kèm Restore this value/version, panel Activity dự án, Trash giữ 30 ngày tự dọn mỗi ngày và bảng Contribution xuất PDF/CSV (BR12.01–BR12.08). |
| US27 | Là quản trị viên, tôi muốn cấp/khóa tài khoản, chỉ định người duyệt timesheet và kiểm tra nhật ký hệ thống không lộ nội dung riêng tư. | Tạo tài khoản chỉ cần tên + email (gửi thẳng mật khẩu 12 ký tự tự sinh, bắt đổi lần đầu), khóa tài khoản chấm dứt phiên và tích hợp (không tự khóa mình hay admin cuối), chỉ định người duyệt timesheet, xem Audit log chỉ siêu dữ liệu (BR13.01–BR13.04). |

### 2.1.3. Use case

Hệ thống hiện có **74 use case** phân vào **13 phân hệ** (khớp 100% với bộ tài liệu đặc tả sống `docs/nghiep-vu/` và bộ 14 sơ đồ Use Case + 74 sơ đồ tuần tự trong `tai-nguyen/chuong-2/`). Cột "Vai trò dự án" ghi vai trò tối thiểu khi use case tác động lên dữ liệu dự án; với dữ liệu cá nhân, chủ sở hữu có toàn quyền.

**Bảng 2.5. Danh sách 74 use case theo 13 phân hệ**

| Phân hệ | Mã | Use case | Tác nhân | Vai trò dự án |
| --- | --- | --- | --- | --- |
| **01. Tài khoản** | UC01.01 | Đăng ký | Khách | |
| | UC01.02 | Đăng nhập, đăng xuất, đặt lại mật khẩu | Khách, Người dùng | |
| | UC01.03 | Cập nhật hồ sơ và cài đặt cá nhân (giờ làm việc, nghỉ trưa, Out of office, email phụ, theme) | Người dùng | |
| **02. Việc** | UC02.01 | Thêm việc hoặc mốc | Người dùng | Biên tập |
| | UC02.02 | Tạo nhanh từ nút `+ Create` | Người dùng | Biên tập |
| | UC02.03 | Xem, sửa chi tiết việc (giao việc, hạn, lặp lại, field, mô tả, collaborator, chuyển dự án) | Người dùng | Biên tập (đọc: Chỉ xem; collaborator: Bình luận) |
| | UC02.04 | Hoàn thành, mở lại việc | Người dùng | Biên tập |
| | UC02.05 | Thêm, sửa việc con (và chuyển đổi giữa việc thường – việc con) | Người dùng | Biên tập |
| | UC02.06 | Nối, gỡ phụ thuộc giữa việc | Người dùng | Biên tập |
| | UC02.07 | Nhân bản việc | Người dùng | Biên tập |
| | UC02.08 | Xóa việc | Người dùng | Biên tập |
| | UC02.09 | Xem Inbox (thông báo: đọc, chưa đọc, Bookmark, Archive, lọc) | Người dùng | |
| **03. Tổ chức việc** | UC03.01 | Xem việc qua view (List, Board, Calendar, Gantt, Workload); tìm, lọc, sắp xếp, nhóm; kéo thả | Người dùng | Chỉ xem (kéo thả: Biên tập) |
| | UC03.02 | Quản lý tab view, Options, Save view, Revert, Save as a new tab, Embed | Người dùng | Biên tập (xem tạm: Chỉ xem) |
| | UC03.03 | Thêm, đổi tên, xóa section | Người dùng | Biên tập |
| | UC03.04 | Thêm, sửa, xóa field (6 kiểu); đặt Field access | Người dùng | Biên tập (Field access: Chủ dự án) |
| | UC03.05 | Xuất danh sách việc ra CSV | Người dùng | Chỉ xem |
| | UC03.06 | Tìm kiếm trên thanh trên (và trang kết quả `/search/results`) | Người dùng | Chỉ xem |
| | UC03.07 | Dùng phím tắt | Người dùng | Theo thao tác |
| **04. Dự án** | UC04.01 | Tạo (Blank / Template / Import), sửa, cập nhật trạng thái (Overview/Status update), lưu trữ, xóa dự án | Người dùng | Chủ dự án (trừ tạo & Status update: Biên tập) |
| | UC04.02 | Tìm, lọc, sắp xếp danh sách dự án; gắn sao | Người dùng | Chỉ xem |
| | UC04.03 | Mời (email/invite link), thu hồi lời mời, đổi vai trò, gỡ thành viên | Người dùng | Chủ dự án |
| | UC04.04 | Tham gia dự án qua lời mời | Khách, Người dùng | |
| | UC04.05 | Rời dự án (Leave project) | Người dùng | Thành viên không phải Chủ dự án |
| | UC04.06 | Chuyển Chủ dự án | Người dùng, Quản trị viên | Chủ dự án (hoặc Admin khi chủ bị khóa) |
| | UC04.07 | Bình luận trong việc (và trên đoạn chữ của page) | Người dùng | Bình luận (đọc: Chỉ xem) |
| | UC04.08 | Gửi, trả lời, xóa message của dự án | Người dùng | Biên tập (trả lời: Bình luận; đọc: Chỉ xem) |
| | UC04.09 | Nhập việc từ CSV vào dự án | Người dùng | Biên tập |
| | UC04.10 | Lưu và dùng mẫu dự án, mẫu thuộc tính | Người dùng | Chỉ xem (lưu mẫu); cá nhân (dùng/xóa mẫu) |
| **05. Tài liệu** | UC05.01 | Quản lý tệp và link (tải lên, thêm link, đổi tên, chuyển nơi, Category, xóa) | Người dùng | Chỉ xem (sửa: Biên tập) |
| | UC05.02 | Tạo, soạn, nhân bản, chuyển, xóa page; ghim thành tab; xử lý xung đột phiên bản | Người dùng | Chỉ xem (sửa: Biên tập) |
| **06. Lập kế hoạch** | UC06.01 | Xem Planner và Schedule (Day, Week, Month), khay Unscheduled, thẻ việc đang làm | Người dùng | |
| | UC06.02 | Lên kế hoạch cho việc: đặt ngày kế hoạch (`planned_on`), xếp vào khung giờ (`time_blocks`) | Người dùng | |
| | UC06.03 | Sửa, xóa khối giờ, xử lý khối lỡ | Người dùng | |
| | UC06.04 | Rà việc đầu ngày (popup Your day) | Người dùng | |
| **07. Chi phí** | UC07.01 | Ghi giờ đã làm (trên việc hoặc General work on project) | Người dùng | Biên tập (đọc: Chỉ xem) |
| | UC07.02 | Bấm giờ bằng đồng hồ (timer chạy nền) | Người dùng | Biên tập (hoặc bật My tasks Time tracking) |
| | UC07.03 | Đặt budget (tiền/giờ), đơn giá và theo dõi chi phí, cảnh báo ngân sách | Người dùng, Bộ lập lịch | Chủ dự án |
| | UC07.04 | Nộp và duyệt timesheet tuần (My timesheet, Time review, Export CSV) | Người dùng, Bộ lập lịch | Biên tập (nộp); Chủ dự án / Người duyệt (duyệt) |
| **08. Cuộc họp** | UC08.01 | Xem view Meetings (Upcoming và biên bản đã ghi) | Người dùng | Chỉ xem |
| | UC08.02 | Lấy bản chép lời và tạo biên bản tự động từ Google Meet | Bộ lập lịch; phụ: Google Meet API, Gemini | |
| | UC08.03 | Tự ghi âm cuộc họp trên trình duyệt (Record now) | Người dùng; phụ: Gemini | Biên tập (khi ghi cho dự án) |
| | UC08.04 | Xem biên bản, tạo lại (Regenerate), duyệt việc gợi ý (Add / Add all / Dismiss) | Người dùng; phụ: Gemini | Biên tập (đọc: Chỉ xem) |
| | UC08.05 | Gắn meeting vào dự án, đưa về cá nhân | Người dùng | Biên tập (gắn vào); người tạo (đưa về cá nhân) |
| | UC08.06 | Xóa meeting | Người dùng | Người tạo hoặc Chủ dự án |
| | UC08.07 | Lên lịch họp cho dự án (Schedule meeting, sửa/hủy trên Google Calendar) | Người dùng, Bộ lập lịch; phụ: Google Calendar | Biên tập |
| | UC08.08 | Gắn cuộc họp sắp tới vào dự án (Add to project / Remove) | Người dùng | Biên tập |
| **09. Tích hợp** | UC09.01 | Thêm, sửa, xóa nguồn lịch (`.ics` hoặc Google Calendar) | Người dùng | |
| | UC09.02 | Đồng bộ nguồn lịch | Người dùng, Bộ lập lịch; phụ: Máy chủ `.ics`, Google | |
| | UC09.03 | Chuyển sự kiện thành việc; ẩn, bỏ ẩn sự kiện | Người dùng | |
| | UC09.04 | Kết nối, cấp thêm quyền, ngắt kết nối Google | Người dùng; phụ: Google | |
| | UC09.05 | Chuyển nguồn link iCal Google sang Calendar API | Người dùng; phụ: Google | |
| | UC09.06 | Bật, tắt hiện hạn trên Google Calendar (chiều ra) | Người dùng, Bộ lập lịch; phụ: Google | |
| | UC09.07 | Đăng ký lịch kế hoạch vào ứng dụng lịch ngoài (link iCal) | Người dùng | |
| | UC09.08 | Nhận email thành việc (webhook Mailgun MIME + tự kiểm DKIM) | Mailgun | |
| | UC09.09 | Xem, sao chép, tạo lại địa chỉ nhận email (địa chỉ chung, địa chỉ dự án, địa chỉ có mã) | Người dùng | Biên tập (địa chỉ dự án) |
| | UC09.10 | Gắn tệp Google Drive qua Google Picker | Người dùng; phụ: Google Drive | Biên tập (khi gắn ở dự án) |
| **10. MCP** | UC10.01 | Kết nối ứng dụng AI với Kairo qua OAuth 2.0 | Người dùng, Ứng dụng MCP | |
| | UC10.02 | Agent đọc và ghi dữ liệu thay người dùng (42 tool) | Ứng dụng MCP | Theo quyền người dùng |
| | UC10.03 | Hoàn tác thao tác của agent (`undo` trong 10 phút) | Ứng dụng MCP | Biên tập |
| | UC10.04 | Thêm thành viên, đổi vai trò qua agent (xác nhận 2 bước) | Ứng dụng MCP | Chủ dự án |
| | UC10.05 | Cập nhật tài liệu bằng page mới (`based_on` / `replaced_by`) | Ứng dụng MCP | Biên tập |
| | UC10.06 | Dùng prompt có sẵn (4 prompt nghiệp vụ) | Ứng dụng MCP | Theo quyền người dùng |
| | UC10.07 | Ngắt kết nối ứng dụng MCP | Người dùng | |
| **11. Thông báo** | UC11.01 | Cài đặt thông báo, Do not disturb, gửi email thử | Người dùng | |
| | UC11.02 | Gửi email nhắc theo hạn, email buổi sáng, email gom, quá hạn tuần | Bộ lập lịch; phụ: Mailgun | |
| | UC11.03 | Xem Dashboard của My tasks hoặc dự án (gồm khối Time/Budget khi bật) | Người dùng | Chỉ xem (Budget/Cost: Chủ dự án) |
| **12. Lịch sử** | UC12.01 | Hoàn tác thao tác vừa làm (Undo) | Người dùng | Biên tập (thao tác của mình) |
| | UC12.02 | Xem lịch sử của việc, page; khôi phục giá trị/phiên bản cũ | Người dùng | Chỉ xem (khôi phục: Biên tập) |
| | UC12.03 | Xem Activity của dự án | Người dùng | Chỉ xem |
| | UC12.04 | Xem Trash, khôi phục mục đã xóa; tự xóa hẳn sau 30 ngày | Người dùng, Bộ lập lịch | Người xóa; Chủ dự án (từ Activity) |
| | UC12.05 | Xem bảng Contribution, xuất minh chứng đóng góp (PDF/CSV) | Người dùng | Chỉ xem |
| **13. Quản trị** | UC13.01 | Quản lý, cấp, khóa, mở khóa tài khoản; chỉ định người duyệt timesheet | Quản trị viên | |
| | UC13.02 | Xem nhật ký thao tác hệ thống (chỉ siêu dữ liệu) | Quản trị viên | |

![Hình 2.1. Sơ đồ use case tổng quát](tai-nguyen/chuong-2/use-case/UC00_TongQuat.png)

*Hình 2.1. Sơ đồ use case tổng quát (13 phân hệ và 9 tác nhân)*

*Nguồn: Nhóm tự vẽ bằng PlantUML (`tai-nguyen/chuong-2/use-case/UC00_TongQuat.puml`).*

Sơ đồ use case chi tiết cho từng phân hệ (13 sơ đồ) và sơ đồ tuần tự chi tiết cho toàn bộ 74 use case được lưu trong thư mục tài sản của Chương 2 để chèn chọn lọc vào bản in cuối:

- **16 sơ đồ Use Case phân hệ** (`tai-nguyen/chuong-2/use-case/`): `UC01_TaiKhoan.png` đến `UC16_QuanTri.png`, mỗi phân hệ một sơ đồ `.puml` và `.png`.
- **75 sơ đồ Tuần tự (Sequence Diagram)** (`tai-nguyen/chuong-2/tuan-tu/`): mỗi use case từ `UC01.01_DangKy.png` đến `UC16.02_XemNhatKyThaoTac.png` có một sơ đồ `.puml` và `.png` tương ứng.
- **54 sơ đồ Hoạt động (Activity Diagram)** (`tai-nguyen/chuong-2/hoat-dong/`): tệp `UCnn.nn_Ten.drawio` kèm `.png` cùng tên.

Mô tả chi tiết một số use case tiêu biểu thuộc luồng lõi và các phân hệ mở rộng:

**Bảng 2.6. Đặc tả các use case tiêu biểu**

| | UC09.03. Chuyển sự kiện thành việc | UC09.08. Nhận email thành việc | UC06.02. Lên kế hoạch cho việc |
| --- | --- | --- | --- |
| **Tiền điều kiện** | Nguồn lịch thuộc người dùng, chưa nằm trong Trash; sự kiện đã đồng bộ thuộc nguồn loại `task` (BR09.03) | Người dùng có `inbox_token` hoặc email chính/phụ đã xác minh, tài khoản không bị khóa; Mailgun cấu hình webhook MIME | Việc `todo`, không phải mốc, người dùng là người phụ trách (BR06.01, BR06.02) |
| **Luồng chính** | 1. Chọn sự kiện ở Schedule, Planner hoặc ngăn Calendars và bấm "Convert to task". 2. Máy chủ tạo việc `todo` vào section đầu My tasks mang tiêu đề, mô tả sự kiện (ước tính, khối giờ và hạn theo BR09.03), `planned_on` rỗng và gắn `calendar_events.task_id`. 3. Trả 201 kèm khối giờ (nếu có); sự kiện rời khỏi nhóm giờ bận. | 1. Mailgun gọi `POST /webhooks/inbound-email/mime`. 2. Kiểm tra chữ ký HMAC-SHA256, `timestamp` (≤ 300 giây) và `token` dùng một lần. 3. Với địa chỉ chung `x@`/`x+p{id}@`: tự kiểm chữ ký DKIM (`rsa-sha256`, `d=` khớp miền `From`, kiểm `To`/`Cc`, BR09.11) để xác định chủ tài khoản; với `{token}@`: tra theo `inbox_token`. 4. Trong một giao dịch: ghi `inbound_emails` trước chống trùng, tạo việc `todo`, lưu tối đa 10 tệp hợp lệ, gán assignee (`To`) / collaborator (`Cc`) nếu là địa chỉ dự án, tạo dòng Inbox. 5. Trả 200. | 1. Kéo việc vào cột ngày ở Planner (hoặc chọn ngày ở dòng Planned trong panel) để đặt `planned_on`, hoặc kéo vào lưới giờ Schedule / bấm ô giờ trống để tạo `time_blocks`. 2. Máy chủ kiểm tra quyền, trạng thái `todo`, không phải mốc, giờ kết thúc sau bắt đầu, chưa qua hiện tại, không chồng khối cùng việc và không kết thúc sau hạn (BR06.04). 3. Lưu khối giờ và xóa `planned_on` (hoặc lưu `planned_on`). 4. Trả về khối kèm mảng `warnings` nếu chồng sự kiện bận/khối khác. |
| **Luồng thay thế / Ngoại lệ** | Đã có việc (không trong Trash): trả 200 kèm việc cũ, báo "Already a task". Đã có việc cá nhân `todo` trùng tên chưa gắn sự kiện: gắn vào việc đó. Nguồn `event`: từ chối 422. Hide: ẩn đúng sự kiện đó khỏi Planner, Schedule, Upcoming (BR09.04). | Sai chữ ký / `timestamp` / `token` lặp: trả 401. Địa chỉ lạ, DKIM không đạt, tài khoản khóa, `Message-ID` đã xử lý: bỏ qua im lặng, trả 200. DKIM đạt nhưng email chưa gắn tài khoản: gửi thư hướng dẫn thêm email phụ (có giới hạn tần suất), trả 200. Tệp sai loại/quá lớn: bỏ tệp đó, vẫn tạo việc. | Bấm ô trống lưới Schedule tạo việc mới vào My tasks kèm khối giờ. Việc đã quá hạn vẫn xếp được kèm cảnh báo đỏ `late`. Khối kết thúc sau hạn (việc chưa quá hạn), đã qua hiện tại hoặc việc đã `done`: từ chối 422, khối quay về vị trí cũ. |
| **Hậu điều kiện** | Sự kiện gắn duy nhất một việc `todo` | Một việc mới trong My tasks hoặc dự án, một dòng chống trùng và một dòng Inbox | Việc có `planned_on` mới hoặc thêm một `time_blocks` hợp lệ |

| | UC07.04. Nộp và duyệt timesheet tuần | UC08.03 & UC08.04. Tự ghi âm & duyệt gợi ý AI | UC10.02 & UC10.04. Agent MCP thao tác thay người dùng |
| --- | --- | --- | --- |
| **Tiền điều kiện** | Có dự án bật Time tracking (chưa lưu trữ) hoặc bật Time tracking của My tasks (BR07.01, BR07.05) | Trình duyệt Chrome/Edge hỗ trợ `getDisplayMedia` + `MediaRecorder`; cấu hình `GEMINI_API_KEY` | Ứng dụng MCP đã được cấp OAuth 2.0 token mang scope `mcp:use`, tài khoản không bị khóa (BR10.01, BR10.02) |
| **Luồng chính** | 1. Mở Timesheets › My timesheet, nhập giờ vào ô (việc × ngày) hoặc General work on project. 2. Bấm Submit (tuần hiện tại hoặc tuần cũ), kèm ghi chú nếu có. 3. Hệ thống dừng đồng hồ đang chạy (nếu chạm tuần), khóa sửa giờ của người nộp, chuyển trạng thái `submitted` (In review) và báo Inbox người duyệt. 4. Người duyệt mở Time review, kiểm tra giờ theo phạm vi quyền rồi bấm Approve. 5. Tuần chuyển `approved` (khóa mọi chỉnh sửa) và báo Inbox người nộp. | 1. Bấm Record now, xác nhận đã thông báo cho người dự và chọn tab/micro. 2. Trình duyệt gửi từng đoạn WebM 30 giây (`part`/`seq`) lên máy chủ (tối đa 2 giờ / 64 MB). 3. Bấm Kết thúc: job nền `ProcessMeeting` gọi Gemini chép lời từng phần, xóa tệp âm thanh, tạo biên bản (Page ẩn) và tối đa 30 việc gợi ý. 4. Người dùng mở biên bản, chỉnh sửa tên/người/hạn trên gợi ý và bấm Add / Add all / Dismiss. | 1. Ứng dụng MCP gửi JSON-RPC tới `/mcp` kèm Bearer token. 2. Middleware kiểm tra token, scope `mcp:use`, trạng thái khóa tài khoản và rate limit 120 lượt/phút. 3. Tool gọi Policy và Service tương ứng (tạo/sửa lô chạy trong `AuditService::batch` với savepoint từng việc). 4. Riêng thêm thành viên/đổi vai trò (`update_project`): lượt 1 trả bản xem trước + `confirm_token` 10 phút; lượt 2 gửi lại kèm mã xác nhận mới thực thi. |
| **Luồng thay thế / Ngoại lệ** | Người nộp bấm Recall submission khi còn In review; người duyệt chọn Reject kèm lý do để người nộp sửa và nộp lại, hoặc Recall approval, hoặc Submit on behalf. Tuần tương lai không có nút Submit; quá 24 giờ/ngày trả 422. | Mất mạng/đóng tab: meeting giữ `recording`, mở lại chọn Ghi tiếp hoặc Kết thúc; 30 phút không có đoạn mới thì `meetings:close-stale` tự chốt. Hai người bấm Add cùng gợi ý: khóa dòng meeting tránh tạo trùng. | Không đủ quyền hoặc mục không tồn tại: trả cùng lỗi "not found" (không lộ sự tồn tại). Hoàn tác qua tool `undo` hợp lệ trong 10 phút nếu chưa có ai sửa tiếp sau lô (BR10.06). |
| **Hậu điều kiện** | Bản ghi `timesheet_submissions` lưu trạng thái duyệt và nhật ký liên quan | Biên bản lưu ở `pages` gắn `meetings.page_id`, việc được duyệt tạo qua `TaskService` | Dữ liệu thay đổi đúng quyền kèm `batch_id` trong `audit_logs` |

### 2.1.4. Yêu cầu chức năng

**Bảng 2.7. Yêu cầu chức năng theo 13 phân hệ**

| Mã | Yêu cầu chức năng | Use case |
| --- | --- | --- |
| | **01. Tài khoản** | |
| FR01 | Đăng ký (bật/tắt qua `REGISTRATION`, mặc định tắt), đăng nhập (chặn dò 5 lần sai), đăng xuất, quên mật khẩu, bắt đặt mật khẩu lần đầu với tài khoản quản trị cấp (`EnsurePasswordChanged`) | UC01.01, UC01.02 |
| FR02 | Hồ sơ cá nhân (tên, About me; email chính chỉ đọc), quản lý tối đa 5 email phụ có xác minh chữ ký 24 giờ, giờ làm việc từng ngày kèm giờ nghỉ trưa chung, múi giờ tự đồng bộ theo trình duyệt, tối đa 20 khoảng Out of office, chọn theme Light/Dark/System, quản lý thanh điều hướng và ứng dụng đã kết nối | UC01.03 |
| | **02. Việc** | |
| FR03 | Thêm việc và mốc (nút Add task tách đôi, dòng Add task trong nhóm, hộp `+ Create` thanh trên); mọi việc mới ở `todo` và nhận giá trị nhóm đang thêm | UC02.01, UC02.02 |
| FR04 | Quản lý đầy đủ thuộc tính việc (tiêu đề, mô tả editor lọc HTML `Html::description`, ngày bắt đầu + giờ bắt đầu, hạn, quy tắc lặp lại, người phụ trách, dự án, section, 6 kiểu field, Estimate, Actual time, tệp/link, collaborator) qua panel chi tiết tự lưu hoặc sửa nhanh tại chỗ; nhân bản và xóa mềm | UC02.03, UC02.07, UC02.08 |
| FR05 | Hoàn thành (`todo` → `done`, ghi `completed_at`, trả lại giờ khối giờ, sinh kỳ kế tiếp nếu việc lặp) và mở lại; quản lý việc con một cấp (thêm, sửa, chuyển đổi qua lại việc thường ↔ việc con); nối/gỡ phụ thuộc FS cùng dự án (chặn vòng lặp, dời ngày tự động theo `dependency_shift` và `work_days`) | UC02.04–UC02.06 |
| FR06 | Inbox thông báo 4 tab (Activity, Bookmarks, Archive, @Mentioned) gom 14 loại thông báo (`email_*`, `assigned`, `calendar_batch`, `comment`, `mention`, `message`, `unblocked`, `added`, `meeting`, `collaborator`, `completed`, `attachment`), lọc theo Unread/loại, sắp xếp, đánh dấu hàng loạt | UC02.09 |
| | **03. Tổ chức việc** | |
| FR07 | My tasks (`/my-tasks`, đích mặc định của `/`) và trang dự án dùng chung cơ chế view: List, Board, Calendar, Dashboard, Documents, Meetings (dự án thêm Overview, Gantt, Workload, Messages, Timesheets, Embed); lọc nhiều điều kiện, sắp xếp nhiều cấp, nhóm và nhóm con, kéo thả đổi thứ tự (Custom order) hoặc đổi nhóm, chọn nhiều việc sửa hàng loạt | UC03.01, UC03.02 |
| FR08 | Quản lý tab view (thêm, đổi tên, sắp xếp, đặt mặc định, Save view / Revert / Save as a new tab ở dự án; tab Embed chỉ nhận 8 nguồn an toàn trong iframe `sandbox`), section (field hệ thống), field tùy chỉnh 6 kiểu (gồm People và định dạng số), Field access (field dự án + 3 cột hệ thống) | UC03.02–UC03.04 |
| FR09 | Xuất danh sách việc ra CSV (Current view / All tasks, Shown / All columns, Include subtasks, UTF-8 BOM, chống CSV injection); tìm kiếm nhanh thanh trên (`GET /search`) và trang kết quả chi tiết (`/search/results`); hệ thống phím tắt điều hướng và thao tác | UC03.05–UC03.07 |
| | **04. Dự án** | |
| FR10 | Tạo dự án qua Template gallery `/projects/new` (Blank chọn tab, mẫu tự lưu hỗ trợ Include tasks tới 500 việc với ngày tương đối, hoặc dự án mới từ Import CSV); danh sách dự án có lọc, sắp xếp, gắn sao; lưu trữ chỉ đọc và xóa mềm | UC04.01, UC04.02, UC04.10 |
| FR11 | Quản lý thành viên với 4 vai trò (Owner, Editor, Commenter, Viewer): mời tối đa 50 email/lần (tài khoản sẵn có vào thẳng, chưa có gửi link 7 ngày), bật/tắt/tạo lại invite link theo vai trò, trang tham gia `/invitations/{token}`, rời dự án và chuyển quyền Chủ dự án | UC04.03–UC04.06 |
| FR12 | Bình luận trên việc và đoạn chữ của page (editor, @mention, tệp/ảnh cho Editor+); tab Messages cho thông báo chung; tab Overview và trang soạn Status update toàn màn hình có bản nháp cộng tác và ảnh chụp mục nổi bật; tab Workload lưới theo ngày; Import CSV mở rộng (tới 500 dòng, field tùy chỉnh, Subtask of, Undo theo lô) | UC04.07–UC04.09 |
| | **05. Tài liệu** | |
| FR13 | Tab Documents gom tệp, link và page của My tasks hoặc dự án; phân loại bằng Category; kiểm tra tệp tải lên (tối đa 100 MB, chặn MIME nguy hiểm bằng `finfo`), chuyển nơi chứa (Move to), gắn page chia sẻ chỉ đọc (`/pages/{id}/view`), tải tệp `.md` tự tạo page | UC05.01 |
| FR14 | Soạn thảo Page bằng Tiptap: hỗ trợ dán Markdown, công thức toán KaTeX, kéo thả khối, Outline tự sinh, nhân bản, xuất Markdown, ghim thành tab, cảnh báo đang có người sửa (`editing`) và khóa phiên bản lạc quan chống ghi đè (`pages.version`, 409) | UC05.02 |
| | **06. Lập kế hoạch** | |
| FR15 | Trang Planner (`/planner`, cột ngày với `Planned / Available` đã trừ giờ nghỉ trưa, cột From previous days, 3 phần chưa có giờ / có giờ / hạn) và trang Schedule (`/schedule`, FullCalendar Day/Week/Month, việc `planned_on` tự chảy vào giờ làm việc, huy hiệu hạn ⚑) dùng chung khay Unscheduled và ngăn Schedule day panel | UC06.01, UC06.02 |
| FR16 | Tạo, dời, giãn, xóa khối giờ (chặn kết thúc sau hạn, cảnh báo chồng giờ, trả lại giờ khi hoàn thành sớm); xử lý khối lỡ; thẻ việc đang chạy ở góc dưới phải (dock) và popup rà việc đầu ngày Your day | UC06.02–UC06.04 |
| | **07. Chi phí (Time tracking, Budget, Timesheets)** | |
| FR17 | Bật/tắt Time tracking theo dự án hoặc My tasks; ghi giờ (1 phút – 24 giờ/ngày, Billable/Non-billable, mô tả, General work on project); đồng hồ bấm giờ chạy nền (tối đa 12 giờ tự dừng, tách qua nửa đêm) | UC07.01, UC07.02 |
| FR18 | Quản lý Budget dự án (theo tiền hoặc giờ, chỉ Chủ dự án thấy), đơn giá từng người, chọn phạm vi giờ tính vào Actual (All/Billable/Non-billable) và cảnh báo Inbox khi chạm ngưỡng (mặc định 80%) và 100% | UC07.03 |
| FR19 | Trang Timesheets (tab My timesheet lưới tuần thứ Hai–Chủ nhật có Prepopulate, Copy tasks, Clear, Export CSV; tab Time review cho Chủ dự án hoặc người duyệt chỉ định) và view Timesheets dự án; luồng nộp – thu hồi – duyệt – từ chối – nộp hộ kèm khóa sửa giờ và nhắc Inbox hàng tuần | UC07.04 |
| | **08. Cuộc họp (AI Meetings)** | |
| FR20 | View Meetings gồm danh sách cuộc họp sắp tới (Upcoming) và kho biên bản; tự động lấy bản chép lời Google Meet (mỗi 10 phút) hoặc tự ghi âm WebM từng đoạn 30 giây trên trình duyệt (kèm dọn bản ghi bỏ dở) | UC08.01–UC08.03 |
| FR21 | Xử lý nền (`ProcessMeeting`) gọi Gemini chép lời ghi âm, sinh biên bản (Page ẩn) và tối đa 30 việc gợi ý để duyệt Add/Add all/Dismiss; lên lịch họp Google Meet cho dự án (`Schedule meeting`, sửa/hủy, đồng bộ 15 phút) và gắn cuộc họp sắp tới (`Add to project`) | UC08.04–UC08.08 |
| | **09. Tích hợp lịch, email và Google Drive** | |
| FR22 | Quản lý và đồng bộ nguồn lịch `.ics` (chống SSRF, `sabre/vobject`, bộ lọc từ khóa) hoặc Google Calendar API (kể cả Google Classroom), phân loại nguồn Event/Task, chuyển sự kiện thành việc, ẩn/bỏ ẩn từng sự kiện | UC09.01–UC09.05 |
| FR23 | Kết nối tài khoản Google OAuth dùng chung quyền (Calendar, Meet, Drive); ghi hạn chiều ra lên lịch chính Google (Show my due dates qua job `PushGoogleCalendar` và `calendar:push`); xuất lịch kế hoạch 1 chiều qua link iCal bí mật (`/ical/{user}/{token}.ics`); gắn link tệp qua Google Drive Picker | UC09.04, UC09.06, UC09.07, UC09.10 |
| FR24 | Nhận email thành việc qua webhook Mailgun MIME (`/webhooks/inbound-email/mime`): địa chỉ chung `x@` / `x+p{id}@` tự kiểm DKIM (RFC 6376) + email phụ + gán To/Cc, và địa chỉ có mã bí mật `{inbox_token}@`; chống trùng theo `(user_id, message_id)` | UC09.08, UC09.09 |
| | **10. MCP Server cho trợ lý AI** | |
| FR25 | Cấp quyền OAuth 2.0 (Passport) kèm dynamic client registration giới hạn redirect URI; cung cấp 42 tool đọc/ghi và 4 prompt tại `/mcp` đúng quyền người dùng, giới hạn tốc độ 120 lượt/phút, lô tạo/sửa có savepoint, xác nhận 2 bước khi thêm thành viên, cập nhật page qua `based_on`/`replaced_by`, link tải tệp dùng một lần (`/mcp-uploads/{token}`), hoàn tác trong 10 phút và ngắt kết nối ứng dụng | UC10.01–UC10.07 |
| | **11. Thông báo và báo cáo** | |
| FR26 | Cài đặt thông báo (trình duyệt, 4 mốc nhắc hạn, Your day, email gom 2 giờ, Weekly overdue, unblocked, timesheet reminder, Do not disturb, Pause notifications, gửi email thử) và bộ lập lịch gửi định kỳ mỗi phút (`notifications:send`) | UC11.01, UC11.02 |
| FR27 | Dashboard dựng sẵn cho My tasks và dự án (4 chỉ số chính, biểu đồ SVG/CSS, tiến độ 28 ngày, mốc At risk/Overdue, bảng Contribution; tự hiện thêm khối Time/Budget/Cost khi dự án bật); bấm số mở danh sách việc gốc | UC11.03 |
| | **12. Lịch sử và khôi phục** | |
| FR28 | Ghi `audit_logs` chỉ thêm (trait `Auditable`, gộp sửa 5 phút, bắt buộc gom xóa trong `AuditService::batch`), toast Undo theo lô (6 giây / Ctrl+Z), History việc & page (Restore this value/version), Activity dự án, Trash 30 ngày tự dọn (`trash:purge`), bảng Contribution xuất PDF/CSV | UC12.01–UC12.05 |
| | **13. Quản trị** | |
| FR29 | Quản trị viên xem danh sách, tạo tài khoản (gửi thẳng email mật khẩu 12 ký tự), khóa/mở khóa tài khoản, chỉ định người duyệt timesheet, chuyển chủ dự án của tài khoản khóa và xem nhật ký hệ thống chỉ siêu dữ liệu | UC13.01, UC13.02 |

### 2.1.5. Yêu cầu phi chức năng

**Bảng 2.8. Yêu cầu phi chức năng (đồng bộ `docs/nghiep-vu/README.md`)**

| Mã | Nhóm | Yêu cầu |
| --- | --- | --- |
| NFR01 | Bảo mật – xác thực | Mật khẩu băm (bcrypt/argon2 của Laravel); session an toàn; đăng xuất hủy session; hỗ trợ OAuth 2.0 authorization code (Passport) cho MCP |
| NFR02 | Bảo mật – phân quyền | Policy ở máy chủ cho mọi thao tác trên việc, dự án, tài liệu, nguồn lịch, thời gian, cuộc họp và tool MCP; kiểm thử bằng tài khoản không đủ quyền |
| NFR03 | Bảo mật – đầu vào | Validation ở máy chủ (FormRequest hoặc `$request->validate()`); Eloquent/query binding chống SQL injection; Blade escape và lọc HTML `Html::description`/`Html::safe` chống XSS; CSRF token cho mọi thao tác ghi của phiên web; trang HTML gửi `Cache-Control: no-store` (middleware `NoStoreHtml`) |
| NFR04 | Bảo mật – tải link ngoài | Chỉ `http`/`https`; chặn địa chỉ nội bộ và loopback (SSRF), kể cả khi bị chuyển hướng (tối đa 3 lần, ghim IP bằng `CURLOPT_RESOLVE`); chờ tối đa ≈10 giây, dung lượng tối đa ≈5 MB; nội dung phải bắt đầu bằng `BEGIN:VCALENDAR` [SP] |
| NFR05 | Bảo mật – bí mật | Link `.ics`, token Google OAuth và token link iCal lịch kế hoạch mã hóa khi lưu (`encrypted` cast); giao diện, lỗi và log chỉ hiện tên máy chủ, không lộ đường dẫn hay mã bí mật; webhook email xác thực chữ ký HMAC-SHA256, chống phát lại (`timestamp` + `token`) và tự kiểm DKIM RFC 6376 cho địa chỉ chung; không đưa khóa bí mật vào repository |
| NFR06 | Thời gian | Lưu UTC, hiển thị theo múi giờ người dùng; sự kiện cả ngày và sự kiện lặp được mở rộng đúng ở máy chủ (bỏ `EXDATE`, `STATUS:CANCELLED` và lời mời đã từ chối, áp ngoại lệ `RECURRENCE-ID`) [SP] |
| NFR07 | Hiệu năng | Danh sách việc nạp một lần, lọc và sắp xếp tại trình duyệt; trang Admin (người dùng, nhật ký) phân trang; truy vấn lưới giờ và việc đã xong nạp theo cửa sổ/con trỏ; có chỉ mục ghép cho các cột lọc chính |
| NFR08 | Tin cậy | Lỗi tải `.ics`, lỗi API Google hay lỗi webhook không làm hỏng dữ liệu cũ; đồng bộ chạy trong giao dịch CSDL; thao tác nhận email và gửi nhắc idempotent nhờ ràng buộc duy nhất |
| NFR09 | Khả dụng và truy cập | Responsive desktop và mobile (dưới 768px: menu ☰, panel toàn màn hình; Gantt, Planner, Board, Calendar, Admin không vỡ bố cục); nhãn form đầy đủ, độ tương phản đạt WCAG A/AA (kiểm tự động bằng axe), hỗ trợ phím tắt; xếp việc vào giờ không cần kéo qua dòng Planned trong panel chi tiết |
| NFR10 | Lỗi an toàn | Không hiển thị stack trace hay câu truy vấn SQL cho người dùng; có các trang lỗi 403, 404, 419, 500, 503 thân thiện |
| NFR11 | Bảo trì | Phân lớp Controller → Service → Model; có migration, seeder, factory; chuẩn hóa mã nguồn bằng Laravel Pint, phân tích tĩnh bằng Larastan mức 5; có bộ kiểm thử tự động PHPUnit và Playwright E2E |
| NFR12 | Bảo mật – link iCal lịch kế hoạch | Token 40 ký tự hex ngẫu nhiên, so sánh bằng `hash_equals`; chỉ xuất dữ liệu của chính chủ token; Reset thu hồi link cũ trả 404 ngay; route chỉ đọc không mở session/cookie, giới hạn 60 lần/phút và không ghi token vào log |

### 2.1.6. Quy tắc nghiệp vụ

Toàn bộ **117 quy tắc nghiệp vụ** (`BR01.01`–`BR13.04`) trích trực tiếp từ 13 tệp đặc tả sống trong `docs/nghiep-vu/` (chi tiết kịch bản biên xem tại từng tệp phân hệ tương ứng):

**Bảng 2.9. Tóm tắt 117 quy tắc nghiệp vụ theo 13 phân hệ**

| Mã | Quy tắc nghiệp vụ |
| --- | --- |
| | **01. Tài khoản (`01-tai-khoan.md`)** |
| BR01.01 | **Đăng ký bật tắt được:** `config('app.registration')` mặc định `false`; khi tắt, `/register` và `POST /login/check` trả 404, tài khoản do quản trị viên cấp. |
| BR01.02 | **Một hàm tạo tài khoản (`User::open`):** Tự đăng ký và Admin cấp tài khoản dùng chung giao dịch tạo dữ liệu mặc định: 4 section My tasks (`Recently assigned`, `Do today`, `Do next week`, `Do later`), 6 tab mặc định, giờ làm việc T2–T6 08:00–17:00, `inbox_token` ngẫu nhiên và bật sẵn công tắc email. |
| BR01.03 | **Mật khẩu:** Băm bằng cast `hashed`, tối thiểu 8 ký tự; đổi mật khẩu ở Settings › Account cần mật khẩu hiện tại và xác nhận lại. |
| BR01.04 | **Đặt mật khẩu lần đầu:** Tài khoản có `must_change_password = true` bị `EnsurePasswordChanged` chuyển mọi trang về `/first-password` (JSON trả 403) tới khi đặt mật khẩu mới khác mật khẩu cấp; đặt lại qua link quên mật khẩu cũng gỡ cờ. |
| BR01.05 | **Chống dò mật khẩu:** Sai thông tin báo chung một câu; sai 5 lần theo cặp email + IP bị chặn tạm; đăng nhập thành công tạo lại session; tài khoản bị khóa báo rõ sau khi đúng mật khẩu. |
| BR01.06 | **Không lộ tài khoản ở Forgot password:** Mọi trường hợp trả cùng một thông báo chung; `POST /login/check` (khi mở đăng ký) giới hạn 20 lần/phút. |
| BR01.07 | **Tài khoản không bị xóa:** Không có route xóa tài khoản, chỉ khóa để bảo toàn lịch sử và đóng góp (BR13.03). |
| BR01.08 | **Giờ làm việc và giờ nghỉ trưa:** Mỗi ngày làm một dòng `working_hours` (bước 15 phút, kết thúc sau bắt đầu); `users.lunch_from`/`lunch_to` là giờ nghỉ trưa chung nằm trong giờ làm việc, trừ khỏi Available, Workload, MCP `find_free_time` và thẻ tự chảy trên Schedule. |
| BR01.09 | **Múi giờ tự theo trình duyệt:** Không có ô chọn tay; trình duyệt tự cập nhật `PATCH /settings/display` khi múi giờ khác máy chủ. |
| BR01.10 | **Out of office:** Tối đa 20 khoảng `away_ranges`; trong khoảng nghỉ và bật `away_pause` thì tạm dừng gửi email; người cùng dự án xem được khoảng nghỉ chưa qua ở thẻ người dùng. |
| BR01.11 | **Theme lưu ở trình duyệt:** Light / Dark / System (mặc định System) lưu tại `localStorage` khóa `kairo.theme`. |
| | **02. Việc (`02-viec.md`)** |
| BR02.01 | **Việc mới ở `todo`:** Việc cấp trên tạo trong dự án mặc định chưa giao ai; tạo trong My tasks là việc cá nhân; tiêu đề bắt buộc, ≤ 255 ký tự. |
| BR02.02 | **Hai trạng thái:** `todo`, `done` (`CHECK tasks_chk_3`); Mark complete ghi `completed_at`, mở lại xóa `completed_at`; tiến độ giữa chừng thể hiện bằng section. |
| BR02.03 | **Giao việc như Asana:** Giao cho Chủ dự án hoặc Biên tập (Commenter/Viewer bị từ chối 422); việc vào section đầu My tasks của người nhận kèm dòng `assigned` ở Inbox; giao lại xóa khối giờ chưa chạy, `planned_on`, giá trị field cá nhân và `my_position` của người cũ. |
| BR02.04 | **Collaborator (`task_collaborators`):** Thành viên dự án theo dõi việc nhận thông báo bình luận, tệp mới, hoàn thành và khi được thêm; tự thêm người tạo, phụ trách, người bình luận, người được @, người ở Cc email; Commenter+ thêm/bỏ người khác, mọi thành viên tự Join/Leave được; rời/chuyển dự án tự lọc người không thuộc dự án. |
| BR02.05 | **Phạm vi thấy việc và chuyển việc:** Việc cá nhân "Only me", việc dự án "Project members", việc con "See parent". Chỉ người tạo hoặc Chủ dự án chuyển việc ra khỏi dự án (và phải là Biên tập+ ở dự án đích); chuyển dự án bỏ field cũ, gỡ phụ thuộc, cập nhật người phụ trách/việc con không thuộc dự án mới và có Undo. |
| BR02.06 | **Ngày bắt đầu, hạn và lặp lại:** `due_at` lưu UTC (giây 59 biểu thị hạn không có giờ); `start_date` (kèm `start_time` tùy chọn) chỉ có khi có hạn, không sau ngày hạn và không áp dụng cho mốc. Quy tắc lặp `daily`, `weekly:<thứ>`, `monthly`, `yearly`, `periodic:<1-999>` sinh bản kế tiếp khi hoàn thành. |
| BR02.07 | **Mô tả lọc HTML:** Mọi đường ghi đi qua `Html::description` loại bỏ script, thuộc tính sự kiện, link `javascript:` và ảnh ngoài; tối đa 65.535 ký tự; @mention trong mô tả báo người được nhắc. |
| BR02.08 | **Field trên việc:** Chỉ gán field của dự án chứa việc hoặc field cá nhân của chính mình trên việc mình phụ trách; kiểm tra kiểu giá trị và quyền Field access, khóa dòng khi sửa song song. |
| BR02.09 | **Việc con một cấp:** Cùng dự án với việc cha, có hạn/người phụ trách/panel riêng, không nhân bản riêng; đổi việc cha qua `PATCH /tasks/{task}/parent` chặn việc đã có việc con riêng và có Undo/History. |
| BR02.10 | **Mốc (`is_milestone`):** Dùng cho việc dự án và cá nhân; chỉ có hạn, không vào Unscheduled, không có `planned_on` hay khối giờ (chuyển thành mốc sẽ xóa khối chưa chạy và `planned_on`). |
| BR02.11 | **Phụ thuộc xong mới bắt đầu (`task_dependencies`):** Chỉ cùng dự án, chặn tự nối, trùng và vòng lặp gián tiếp; báo xung đột đỏ; dời ngày tự động theo `projects.dependency_shift` (`none`/`maintain`/`consume`) và `work_days` (`all`/`business`), từ chối nếu làm việc chờ có khối giờ sau hạn mới; gửi Inbox + email `unblocked` khi hết việc chặn. |
| BR02.12 | **Nhân bản (`duplicate`):** Áp dụng cho việc cấp trên, sao chép mô tả, mốc, ngày, ước tính, việc con một cấp và các field người nhân bản sửa được; tôn trọng Field access. |
| BR02.13 | **Inbox là hộp thông báo (`inbox_notifications`):** Không chứa việc chờ xử lý, gồm 14 loại thông báo, tự ẩn dòng có việc trong Trash hoặc mất quyền xem, gộp cập nhật theo việc với các loại lặp, hiển thị 300 dòng mới nhất. |
| | **03. Tổ chức việc (`03-to-chuc-viec.md`)** |
| BR03.01 | **View (tab):** My tasks có List, Board, Calendar, Dashboard, Documents, Meetings, Page; dự án thêm Overview, Gantt (`timeline`), Workload, Messages, Timesheets, Embed; luôn còn ít nhất 1 List; ở dự án thay đổi cấu hình là bản nháp trình duyệt cho tới Save view / Save as a new tab; thanh tab cuộn ngang khi đầy; nhớ độ rộng cột List và Gantt. |
| BR03.02 | **Custom order:** `tasks.position` (chung trong dự án) và `tasks.my_position` (riêng trong My tasks) dùng số thực `double` chèn giữa; chỉ kéo đổi thứ tự khi Sort rỗng (`Custom order`); không ghi nhật ký. |
| BR03.03 | **Section:** Là option của field hệ thống `section` (không xóa/đổi tên); mỗi nơi luôn còn ít nhất 1 section; xóa section dời việc về section đầu trong một lô có Undo; việc dự án có hai section độc lập (trong dự án và trong My tasks). |
| BR03.04 | **Field & Field access:** 6 kiểu (`single_select`, `multi_select`, `number` kèm định dạng số/phần trăm/tiền tệ, `text`, `date`, `people`), không đổi kiểu sau khi tạo; Chủ dự án giới hạn quyền sửa (`all`/`owner`/`selected`) cho từng field dự án (trừ Section) và 3 cột Assignee, Due date, Estimated time. |
| BR03.05 | **Export CSV:** Hỗ trợ Current view / All tasks, Shown / All columns, Include subtasks; máy chủ kiểm quyền từng ID, xuất UTF-8 BOM, CRLF, không xuất Planned, thêm `'` đầu ô bắt đầu bằng `= + - @` chống CSV injection. |
| BR03.06 | **Tìm kiếm thanh trên:** Chỉ trả việc, dự án, người mà người dùng có quyền xem (`LIKE` thoát ký tự đại diện `\ % _`), 1–100 ký tự, tối đa 20 mục/nhóm (trang `/search/results` hiển thị đầy đủ kèm bộ lọc). |
| BR03.07 | **Phím tắt:** Tự vô hiệu khi đang nhập liệu hoặc mở hộp thoại/menu; không lặp lại thao tác khi giữ phím; tôn trọng phân quyền thực tế. |
| | **04. Dự án (`04-du-an.md`)** |
| BR04.01 | **Thành viên và Chủ dự án:** Đúng một Chủ dự án cưỡng chế bằng cột sinh `owner_flag` + unique; cho phép chuyển Chủ dự án cho Biên tập không bị khóa (Admin chuyển được nếu chủ bị khóa); gỡ, rời hoặc hạ xuống Commenter/Viewer sẽ bỏ giao việc, xóa khối giờ chưa chạy, bỏ `planned_on` và field cá nhân. |
| BR04.02 | **Lời mời (`project_invitations`):** Chủ dự án mời tối đa 50 email/lần (10 lượt/phút, tối đa 100 lời mời chờ/dự án); email có sẵn tài khoản thêm thẳng kèm Inbox/email; chưa có tạo token hạn 7 ngày (khi mở đăng ký); invite link tối đa 1 link bật mỗi vai trò (`editor`/`commenter`/`viewer`). |
| BR04.03 | **Cài đặt và trạng thái dự án:** Chủ dự án sửa tên (≤ 100), Due date, Work days, Dependency shifting, màu, lưu trữ, xóa; mô tả dự án ở Overview do Biên tập+ sửa; nhãn trạng thái lấy từ bài cập nhật mới nhất. |
| BR04.04 | **Dự án đã lưu trữ:** Chỉ đọc toàn bộ (chặn sửa việc, bình luận, mời thành viên, gắn sao, Import CSV — trả 403); ẩn khỏi Starred trên thanh bên cho tới khi bỏ lưu trữ. |
| BR04.05 | **Xóa dự án:** Chỉ Chủ dự án; xóa mềm theo một lô gồm việc, message, page, bài trạng thái và tệp đính kèm vào Trash của người xóa kèm Undo. |
| BR04.06 | **Bình luận và Messages:** Bình luận 1 cấp trên việc/page/message (HTML lọc `Html::safe`, tối đa 65.535 ký tự); Commenter bình luận và trả lời message nhưng không tạo message mới, không đính tệp/ảnh, không Resolve; chỉ tác giả sửa/xóa bình luận của mình; xóa message xóa cả trả lời trong một lô. |
| BR04.07 | **Cập nhật trạng thái & Tab Overview (`status_updates`):** Biên tập+ đăng bài (tối đa 6 bài/phút), báo Inbox mọi thành viên khác; nhãn dự án theo bài mới nhất còn lại; tab Overview gồm mô tả, vai trò, tóm tắt budget (Owner), Milestones và Activity. |
| BR04.08 | **Trang soạn Status update (`status_drafts`):** Tự lưu sau 1 giây ngừng gõ, cho phép chọn Draft collaborators, đính tối đa 20 mục nổi bật (ảnh chụp milestones/tasks/biểu đồ do máy chủ tính), khóa sửa trùng khi bài đăng thay đổi, hỗ trợ nhắc viết bài thứ Sáu hàng tuần theo từng người. |
| BR04.09 | **Import CSV cơ bản:** Biên tập+, ≤ 1 MB và 500 dòng, ghép cột, kiểm lỗi từng dòng không ghi trước khi xác nhận, gom theo `batch_id` kèm dòng `imported` cho phép Undo import từ Activity. |
| BR04.10 | **Import CSV mở rộng:** Hỗ trợ Start date, Estimated time, Subtask of và mọi field dự án được phép sửa; nhận lại tệp Export của Kairo; dự án mới tạo từ CSV cho phép Undo xóa cả dự án trong 1 ngày nếu chưa có dữ liệu ngoài lô. |
| BR04.11 | **Tab Workload:** Lưới theo ngày/tuần/tháng chia đều Estimated time theo ngày làm việc (trừ Out of office và giờ nghỉ trưa), chuyển đổi Task count / Actual time, công tắc Cost chỉ cho Chủ dự án; tô đỏ phần vượt sức chứa; không lộ khối giờ riêng của thành viên. |
| BR04.12 | **Mẫu dự án (`project_templates`):** Tối đa 50 mẫu/người, lưu section, field, Work days, Time tracking, tab cấu hình và tên mốc; tạo dự án mới không giữ liên kết với mẫu. |
| BR04.13 | **Mẫu dự án có việc:** Tùy chọn Include tasks chép tối đa 500 việc chưa xong + việc con + phụ thuộc, lưu ngày tương đối theo mốc sớm nhất (tôn trọng Work days); khi tạo dự án chọn ngày bắt đầu để tự tính lại hạn. |
| BR04.14 | **Template gallery (`/projects/new`):** 3 lối tạo (Blank chọn view khởi tạo, Your templates có xem trước và dấu `used_at`, Import CSV); bước lưu trên hash URL hỗ trợ nút Back. |
| BR04.15 | **Mẫu thuộc tính (`field_templates`):** Tối đa 50 mẫu/người, lưu tên, kiểu, option và định dạng số; cấm trùng tên field hệ thống `Section`, `Story points`. |
| | **05. Tài liệu (`05-tai-lieu.md`)** |
| BR05.01 | **Nơi chứa, loại tệp và quyền (`attachments`):** Morph tới `task`/`page`/`project`/`user`; tối đa 100 MB; chặn đuôi và MIME nguy hiểm đọc từ nội dung (`finfo`, chặn SVG/HTML/script/thực thi); phản hồi tải có `X-Content-Type-Options: nosniff` và `CSP: sandbox` (trừ PDF); link chỉ `http(s)`. |
| BR05.02 | **Chống sửa trùng Page:** Heartbeat `POST /pages/{id}/editing` mỗi 30 giây lưu Cache 60 giây hiện cảnh báo "X is editing this page"; khóa lạc quan bằng `pages.version` trả 409 khi lưu đè, cho chọn tách page mới, ghi đè hay tải bản mới. |
| BR05.03 | **Nội dung Page:** Tiêu đề ≤ 255 ký tự, JSON Tiptap ≤ 1 MB, tự trích `content_text` ≤ 64 KB để tìm kiếm, công thức LaTeX ≤ 2.000 ký tự, tự lưu sau 300 ms ngừng gõ. |
| BR05.04 | **Markdown vào editor:** Dán chữ thuần/mã nguồn tự đọc GFM + LaTeX, bỏ qua khi trong code block hoặc Ctrl+Shift+V; tải tệp `.md`/`.markdown` vào Documents tự chuyển thành Page. |
| BR05.05 | **Công thức toán (KaTeX):** Mọi editor hỗ trợ `$x$` (quy tắc Pandoc tránh nhầm giá tiền) và khối `$$x$$`; bấm mở ô sửa xem trước; xuất Markdown giữ nguyên cú pháp LaTeX. |
| BR05.06 | **Tab Embed:** Chỉ ở dự án; máy chủ chuẩn hóa sang URL nhúng cho 8 nguồn (YouTube, Vimeo, Google Docs/Sheets/Slides, Figma, Canva, Loom, tldraw), hiển thị trong iframe có `sandbox`. |
| | **06. Lập kế hoạch (`06-lap-ke-hoach.md`)** |
| BR06.01 | **Tách bạch Hạn – Ngày kế hoạch – Khối giờ:** `estimate_minutes` (5–1440) thuộc việc (mốc cũng có ước tính); `planned_on` chỉ người phụ trách đặt cho việc `todo` không phải mốc và phải trước hạn (trừ quá hạn), tự xóa khi giao lại, đổi thành mốc hoặc tạo khối giờ. |
| BR06.02 | **Khối giờ (`time_blocks`):** Chỉ việc `todo` không phải mốc do chính mình phụ trách; `end_at > start_at`, từ chối khối đã kết thúc và khối chồng khối cùng việc; bước kéo 15 phút; tạo khối xóa `planned_on`. |
| BR06.03 | **Chồng giờ chỉ cảnh báo:** Chồng sự kiện bận chưa ẩn/chưa thành việc hoặc khối khác chỉ cảnh báo viền đỏ và `warnings: ['overlap']`, không chặn. |
| BR06.04 | **Không xếp sau hạn:** Chặn (422) khi tạo/dời/giãn khối kết thúc sau `due_at`; gắn nhãn đỏ `late` với việc đã quá hạn hoặc hạn bị dời sớm sau khi đã xếp khối. |
| BR06.05 | **Hoàn thành trả lại giờ:** Đánh dấu `done` xóa khối chưa bắt đầu và cắt khối đang chạy về hiện tại làm tròn lên 15 phút; khối đã xong ẩn khỏi lưới Schedule; Undo hoàn thành phục hồi khối. |
| BR06.06 | **Planned / Available:** Available = giờ làm việc − giờ nghỉ trưa (không trừ giờ bận); Planned = ước tính việc `planned_on` chưa có khối + độ dài khối việc chưa xong + độ dài sự kiện có độ dài chưa ẩn/chưa thành việc; vượt Available tô đỏ. |
| BR06.07 | **Khối lỡ:** Việc `todo` có mọi khối đã kết thúc (`end_at <= now`); suy ra khi truy vấn, không tự dời hay xóa; Planner gom việc có `planned_on` cũ hoặc khối lỡ trước hôm nay vào cột From previous days. |
| BR06.08 | **Khay Unscheduled:** Dùng chung cho Planner và Schedule: việc `todo` mình phụ trách, không phải mốc, chưa có `planned_on` từ hôm nay, không có khối sắp tới; trên Schedule đầu khay có mục thu gọn From previous days. |
| BR06.09 | **Việc `planned_on` tự chảy lên lưới Schedule:** Xếp nối nhau từ giờ bắt đầu làm việc (hôm nay từ hiện tại làm tròn 15 phút), nhảy qua khối, sự kiện bận và giờ nghỉ trưa; tràn quá giờ nghỉ gạch đỏ kèm huy hiệu `! n`. |
| BR06.10 | **Popup bắt đầu ngày (Your day):** Hiện 1 lần/ngày theo múi giờ người dùng (`DayReviewService::claim`) khi bật `users.day_review` và có dữ liệu; gồm 3 nhóm Today, Missed, Due soon. |
| BR06.11 | **Thẻ việc đang làm (dock góc dưới phải):** Hiện từng khối đang chạy với vòng tiến độ và đếm ngược (chuyển vàng khi còn ≤ 25%); không có khối chạy thì hiện thẻ Next trong vòng 15 phút trước khối kế tiếp. |
| | **07. Chi phí (`07-chi-phi.md`)** |
| BR07.01 | **Ghi giờ (`time_entries`):** Bật theo dự án (Chủ dự án) hoặc My tasks cá nhân (`Task::tracksTimeFor`); ghi 1 phút – 24 giờ/lần, tối đa 24 giờ/người/ngày cộng mọi dự án (khóa theo người), hỗ trợ Billing, Description ≤ 500 ký tự và General work on project; giờ gắn chặt với dự án lúc ghi. |
| BR07.02 | **Đồng hồ (`timers`):** Mỗi người tối đa 1 đồng hồ đang chạy (bấm việc khác tự dừng lưu việc cũ); chạy nền kể cả khi đóng trình duyệt; dừng tự tách qua nửa đêm, bỏ dưới 1 phút, tự dừng và lưu ở mốc 12 giờ kèm báo Inbox; chặn chạy khi tuần đã khóa. |
| BR07.03 | **Budget và đơn giá (`project_budgets`, `project_rates`):** Chỉ Chủ dự án thấy/sửa (không lộ qua Activity/CSV/MCP); hỗ trợ kiểu Costs (VND/USD/EUR) hoặc Time, chọn giờ tính vào Actual (All/Billable/Non-billable), tính tổng phút × đơn giá bằng SQL trước khi chia 60; nêu rõ người thiếu đơn giá và việc thiếu Estimate. |
| BR07.04 | **Cảnh báo budget:** `notifications:send` kiểm tra mỗi phút; Actual chạm ngưỡng (mặc định 80%) và 100% gửi Inbox cho Chủ dự án (không kèm số tiền), mỗi mức 1 lần tới khi cấu hình budget đổi. |
| BR07.05 | **Timesheet (`timesheet_submissions`, `timesheet_rows`):** Lưới tuần T2–CN, Prepopulate, Copy tasks, Clear, Export CSV 1 năm; trạng thái Not submitted → In review (khóa người nộp) → Approved (khóa mọi người) / Rejected; người duyệt là người do Admin chỉ định hoặc Chủ dự án bật Time tracking; bảo mật ẩn tên việc/mô tả của dự án người duyệt không tham gia; nhắc Inbox hàng tuần theo lịch cá nhân. |
| | **08. Cuộc họp (`08-meeting.md`)** |
| BR08.01 | **Phạm vi Meeting:** Thuộc cá nhân (`project_id` rỗng) hoặc gắn 1 dự án; gắn vào dự án cần quyền Biên tập, đưa về cá nhân chỉ người tạo; xóa bởi người tạo hoặc Chủ dự án. |
| BR08.02 | **Biên bản là Page ẩn:** Lưu trong `pages` gắn `meetings.page_id`, ẩn khỏi Documents và `list_pages`; AI trả JSON theo `responseSchema` (tóm tắt, Decisions, Open questions) chuyển thành nút text an toàn; viết lại tạo phiên bản lịch sử mới. |
| BR08.03 | **Việc gợi ý:** Tối đa 30 gợi ý; AI chỉ gán người khi bản chép lời nêu rõ và khớp thành viên làm việc được; bấm Add khóa dòng meeting chống tạo trùng, gọi `TaskService` với `source = meeting`. |
| BR08.04 | **Lấy bản chép lời Google Meet:** Lệnh `meet:import` mỗi 10 phút quét cuộc họp kết thúc trong 48 giờ (scope `meetings.space.readonly`), chỉ nhập khi `FILE_GENERATED`, chống trùng theo `(user_id, external_id)` và lưu chữ ngay (vì Meet xóa sau 30 ngày). |
| BR08.05 | **Tự ghi âm (Record now):** Chrome/Edge desktop trộn âm thanh tab + micro thành đoạn WebM 30 giây (`part`/`seq`), bắt buộc xác nhận đã thông báo cho người dự; mỗi người 1 bản ghi mở; giới hạn ≤ 1 MB/đoạn, ≤ 2 giờ, ≤ 64 MB, ≤ 100 phần; chống nối trùng khi gửi lại, cho Ghi tiếp sau khi tải lại trang. |
| BR08.06 | **Chép lời & viết biên bản nền (`ProcessMeeting`):** Chạy sau commit (timeout 900 giây); chép từng phần qua Gemini, lưu ngay `parts[i].lines` để Try again tiếp tục phần thiếu, xóa tệp âm thanh trên máy chủ và Gemini sau khi xong; lời nhắc chống prompt injection; tự chuyển model dự phòng khi gặp 429/5xx. |
| BR08.07 | **Dọn bản ghi bỏ dở (`meetings:close-stale`):** Chạy mỗi 5 phút: tự kết thúc sau 30 phút không có đoạn mới, xóa bản ghi rỗng sau 1 giờ, đánh dấu `failed` nếu kẹt `processing` quá 30 phút, xóa âm thanh bản lỗi sau 7 ngày. |
| BR08.08 | **Người dự và bảo mật email:** Khớp email khách mời với thành viên chung dự án để hiện tên Kairo, người lạ chỉ hiện phần trước `@`; không bao giờ đưa địa chỉ email ra giao diện hay gửi sang Gemini. |
| BR08.09 | **Upcoming cuộc họp:** Ở My tasks liệt kê tối đa 50 sự kiện nguồn Event có độ dài, chưa kết thúc, không ẩn và có dấu hiệu cuộc họp (`is_meeting`); bỏ lời mời đã từ chối (`DECLINED`); nút Record hiện từ 5 phút trước giờ họp tới hết giờ. |
| BR08.10 | **Xóa meeting:** Xóa hẳn bản chép lời, gợi ý và âm thanh; đưa biên bản vào Trash trong `AuditService::batch`; việc đã tạo giữ nguyên. |
| BR08.11 | **Cuộc họp của dự án (`project_meetings`):** Hai cách tạo (Schedule meeting ghi thẳng lên lịch Google của người lên lịch kèm link Meet, hoặc Add to project từ Upcoming); chỉ người lên lịch sửa/hủy sự kiện Google, Chủ dự án gỡ liên kết khi cần; `meetings:sync-planned` đối soát mỗi 15 phút; ghi âm hoặc Meet trùng phòng tự gắn vào dự án. |
| | **09. Tích hợp (`09-tich-hop.md`)** |
| BR09.01 | **Sự kiện lịch chỉ đọc & khóa nhận diện:** Nhận diện duy nhất bằng `(source_id, uid, recurrence_id)` trong cửa sổ −7 đến +90 ngày; mở rộng lặp, bỏ `EXDATE`/`CANCELLED`/`DECLINED`; lỗi đồng bộ giữ nguyên sự kiện cũ, chỉ ghi `last_error` kèm tên máy chủ; giữ nguyên cờ ẩn `hidden_at` và việc đã tạo. |
| BR09.02 | **Thêm nguồn, tần suất, bộ lọc:** Từ link `.ics` (NFR04, tối đa 3 chuyển hướng, chỉ IPv4) hoặc Google Calendar API; tải thử trước khi lưu; chống thêm trùng lịch; tần suất 5/15/30/60 phút (`calendars:sync` mỗi 5 phút); lọc tiêu đề `only_words` / `skip_words`. |
| BR09.03 | **Loại nguồn & sự kiện thành việc:** Nguồn `event` chỉ là giờ bận (cấm Convert, 422); nguồn `task` tự tạo việc `todo` vào My tasks cho sự kiện mới từ hôm nay (gắn việc cá nhân trùng tên nếu có), gộp 1 dòng `calendar_batch` ở Inbox; sự kiện có độ dài tạo kèm Estimate, khối giờ và hạn lúc kết thúc; sự kiện kiểu hạn đặt hạn lúc bắt đầu. |
| BR09.04 | **Ẩn sự kiện (`hidden_at`):** Ẩn từng sự kiện khỏi Planner, Schedule, Upcoming và email Your day, không tính giờ bận; bỏ ẩn lại trong ngăn Calendars. |
| BR09.05 | **Kết nối Google (`google_connections`):** Mỗi người 1 tài khoản Google mã hóa token, lưu `scopes` thực cấp; tự đánh dấu `needs_reconnect` khi `invalid_grant`; ngắt kết nối tự dọn sự kiện hạn Kairo trên Google Calendar trước khi thu hồi token. |
| BR09.06 | **Google Calendar chiều vào:** Đọc qua `singleEvents` (tối đa 10 trang), bỏ `workingLocation`, `birthday` và sự kiện mang dấu `kairo` của chính Kairo; hỗ trợ chuyển nguồn link iCal Google sang API tại chỗ giữ nguyên dữ liệu. |
| BR09.07 | **Google Calendar chiều ra (Show my due dates):** Ghi hạn (`due_at` trong −7 đến +90 ngày) của việc `todo` mình phụ trách lên lịch chính Google (cả ngày hoặc 15 phút kết thúc đúng giờ hạn, trạng thái Free); Kairo luôn thắng khi đối soát qua job `PushGoogleCalendar` (trễ 30 giây) và lệnh `calendar:push` mỗi giờ. |
| BR09.08 | **Google Classroom:** Đồng bộ không cần Classroom API bằng cách thêm lịch lớp Google Calendar (`classroom…@group.calendar.google.com`) làm nguồn `task`. |
| BR09.09 | **Link iCal lịch kế hoạch:** Link bí mật `/ical/{user}/{token}.ics` (NFR12) xuất khối giờ và việc `todo` có `planned_on` trong −30 đến +90 ngày; không xuất hạn, mô tả hay việc trong Trash; tạo lại link thu hồi link cũ ngay. |
| BR09.10 | **Email thành việc (`inbound_emails`):** Chống trùng theo `(user_id, message_id)` trong giao dịch; hỗ trợ địa chỉ chung `x@` / `x+p{id}@` (gán assignee cho người đầu ở `To` là Owner/Editor, collaborator cho người ở `Cc`) và địa chỉ có mã `{inbox_token}@` cho auto-forward Gmail; tối đa 10 tệp hợp lệ; sinh dòng Inbox tương ứng. |
| BR09.11 | **Tự kiểm DKIM & email phụ (`user_emails`):** Thư tới địa chỉ chung bắt buộc đạt chữ ký DKIM `rsa-sha256` trên `body-mime` (`App\Support\MailAuth`: `d=` khớp miền `From`, không `l=`, ký đủ header quan trọng, địa chỉ Kairo nằm đúng trong `To`/`Cc` được ký — từ chối Bcc và chuyển tiếp không ký); tra email chính đã xác nhận hoặc tối đa 5 email phụ xác minh qua link ký 24 giờ; email lạ đã xác thực nhận thư hướng dẫn có giới hạn tần suất. |
| BR09.12 | **Gắn tệp Google Drive:** Mở Google Picker bằng quyền riêng `drive.file` (xin lần đầu khi bấm), lưu thành `attachment` loại `link` (không sao chép tệp, không đổi quyền chia sẻ Drive); link Drive/Docs tự hiện biểu tượng Drive. |
| | **10. MCP (`10-mcp.md`)** |
| BR10.01 | **Chỉ OAuth 2.0 (Passport):** Chỉ cho phép authorization code (tắt device code), dynamic client registration giới hạn 10 lần/phút mỗi IP và chỉ nhận redirect URI `claude.ai`, `claude.com`, `localhost`, `127.0.0.1`; access token 1 giờ, refresh token 90 ngày; `/mcp` bắt buộc scope `mcp:use`. |
| BR10.02 | **Đúng quyền người dùng:** Mọi tool dùng chung Policy và Service web; tài khoản khóa trả 403; không đủ quyền và không tồn tại trả chung thông báo "not found". |
| BR10.03 | **Giới hạn MCP:** 120 lượt gọi/phút mỗi cặp (người dùng, ứng dụng); danh sách tối đa 100 mục kèm `truncated`; tạo/sửa lô 1–50 việc; tối đa 20 dự án mới và 30 lời mời/người/ngày; cắt kích thước Markdown, bản chép lời và lịch sử. |
| BR10.04 | **Lô và savepoint:** `create_tasks` và `update_tasks` chạy trong một `AuditService::batch` với savepoint riêng cho từng việc để việc lỗi không làm mất việc hợp lệ; mọi tool ghi trả `batch_id`. |
| BR10.05 | **Xóa chỉ vào Trash:** Chỉ cấp `delete_task` và `delete_page` (đánh dấu `#[IsDestructive]`), đưa vào Trash 30 ngày; cấm hoàn toàn qua MCP các thao tác xóa hẳn, xóa dự án, gỡ thành viên, đổi chủ, quản trị, đổi mật khẩu/email. |
| BR10.06 | **Undo qua MCP:** Tool `undo` hiệu lực trong 10 phút với lô của chính người dùng, kiểm tra quyền trên mọi dự án trong lô và từ chối 409 nếu có bất kỳ thay đổi nào phát sinh sau lô; cấm hoàn tác lô Import CSV. |
| BR10.07 | **Xác nhận 2 bước thêm thành viên:** `update_project` có `add_members`/`member_roles` trả bản xem trước và `confirm_token` một lần (cache 10 phút gắn băm tham số) trước khi thực thi; không lộ email nào đã có tài khoản. |
| BR10.08 | **Cập nhật Page an toàn:** `get_page` xuất Markdown; sửa nội dung dài bằng cách tạo bản mới `create_page(based_on)` → người dùng duyệt → `delete_page(replaced_by)` tự chuyển link và tab ghim; `update_page` chỉ đổi tên hoặc nối cuối và từ chối khi có người đang sửa. |
| BR10.09 | **Nội dung người viết là dữ liệu:** Chỉ dẫn server và mô tả tool đọc nội dung nhắc agent không thực thi lệnh nằm trong dữ liệu; chặn/giới hạn các thao tác không hoàn tác được. |
| BR10.10 | **Field cá nhân & riêng tư:** Chỉ trả/nhận field dự án hoặc field cá nhân của chính người gọi; `get_task_stories` không trả `batch_id`. |
| BR10.11 | **Giờ trống & khối lượng:** Tính theo giờ làm việc trừ giờ nghỉ trưa (BR01.08), bỏ thời gian đã qua và ngày Out of office; bỏ việc của dự án đã rời. |
| | **11. Thông báo và báo cáo (`11-thong-bao.md`)** |
| BR11.01 | **Nhắc theo hạn (`reminder_logs`):** 4 mốc bật/tắt riêng (7 ngày, 1 ngày, 1 giờ, khi tới hạn) cho việc `todo` có hạn; mốc trước hạn rơi vào Do not disturb lùi về cuối khung được gửi trước đó, mốc When due đẩy sang đầu khung kế tiếp; gom thành 1 email, chống trùng theo `(task_id, user_id, stage, due_at)`. |
| BR11.02 | **Lúc gửi và các email gom:** Điều phối theo Do not disturb, Pause notifications và Out of office (`away_pause`); gồm Your day đầu ngày, email gom 2 giờ (mention, bình luận, tệp, giao việc, hoàn thành), Weekly overdue hàng tuần, email `unblocked` (trễ bằng thời hạn Undo), nhắc Timesheet (Inbox) và Browser notifications (`GET /inbox/peek`). |
| BR11.03 | **Dashboard và Story points:** Tính số liệu tức thời không tùy chỉnh bố cục, không đếm mốc (mốc có bảng riêng kèm trạng thái At risk/Overdue); dự án bật Time tracking hiện thêm Time by member & Hours per week; Chủ dự án bật Budget thấy thêm Budget, Cost over time và cột Cost; My tasks hiện thêm Time logged per day. |
| | **12. Lịch sử và khôi phục (`12-lich-su.md`)** |
| BR12.01 | **Nhật ký thao tác (`audit_logs`):** Chỉ thêm (chặn update/delete ở model trừ gộp sửa 5 phút cùng người/trường); không ghi thao tác chỉ xem, lọc, dời khối giờ, `planned_on`, field cá nhân trên việc dự án, URL lịch hay token bí mật; lưu tiêu đề/người phụ trách khi xóa để Activity còn đọc được sau khi xóa hẳn. |
| BR12.02 | **Xóa phải qua lô (`AuditService::batch`):** Bắt buộc mọi lần xóa model `Auditable` nằm trong `batch()` (giao dịch chung một `batch_id`), thiếu thì ném `LogicException`. |
| BR12.03 | **Import ghi dòng `imported`:** Lưu một dòng `imported` kèm số lượng và tên tệp trong cùng lô nhập để hỗ trợ Undo import. |
| BR12.04 | **Hoàn tác và khôi phục:** Undo web hiệu lực 60 giây, từ chối 409 nếu người khác đã sửa tiếp; Undo import hiệu lực mọi lúc với người nhập hoặc Chủ dự án; Restore this value/version kiểm tra giá trị còn hợp lệ (422) và hỏi xác nhận nếu trường đã bị sửa tiếp (409). |
| BR12.05 | **Toast Undo:** Hỗ trợ Undo (bấm nút hoặc Ctrl+Z ngoài ô nhập) cho xóa, Import CSV, hoàn thành việc, chuyển dự án, sửa hàng loạt và kéo thả đổi nhóm/ngày giờ; hoàn tác hoàn thành dọn luôn lần lặp kế tiếp chưa dùng. |
| BR12.06 | **Một toast mỗi màn:** Component `<x-toast>` hiển thị 6 giây (tùy chỉnh được), tạm dừng đếm khi rê chuột/focus, toast mới thay toast trước. |
| BR12.07 | **Trash (`deleted_at`):** Áp dụng cho việc, dự án, page, bình luận, message, bài trạng thái, tệp, link, nguồn lịch; mỗi người một Trash chứa mục chính mình đã xóa; khôi phục mục cha phục hồi cả mục con chung lô; Chủ dự án khôi phục mục người khác xóa từ Activity; `trash:purge` xóa hẳn quá 30 ngày kèm tệp đĩa. |
| BR12.08 | **Contribution:** Tính trên toàn bộ thời gian dự án cho thành viên hiện tại, Former member và Unassigned (Assigned, Done, Story points done, Share, Updates sau gộp 5 phút, Comments), xuất bản in minh chứng PDF và CSV. |
| | **13. Quản trị (`13-quan-tri.md`)** |
| BR13.01 | **Cấp tài khoản:** Nhập tên + email, sinh mật khẩu 12 ký tự chữ số, gọi `User::open()` với `must_change_password = true`, gửi thẳng email (`Mail::send`, không qua hàng đợi để không lưu mật khẩu rõ trong bảng `jobs`). |
| BR13.02 | **Mật khẩu lần đầu:** Bắt buộc đổi qua `/first-password` và mật khẩu mới phải khác mật khẩu trong email. |
| BR13.03 | **Khóa tài khoản (`is_locked`):** Chấm dứt phiên đang mở, chặn đăng nhập/MCP (403), ngừng gửi email/đồng bộ lịch/nhận webhook/xuất iCal (404); khóa dòng giao dịch để quản trị viên không tự khóa mình và không khóa được quản trị viên hoạt động cuối cùng. |
| BR13.04 | **Nhật ký chỉ siêu dữ liệu:** Trang `/admin/audit-logs` chỉ truy vấn `id`, người, hành động, loại, mã đối tượng, IP, thời điểm; không bao giờ đọc `old_values`, `new_values` hay `user_agent`. |

## 2.2. Thiết kế cơ sở dữ liệu

### 2.2.1. Mô hình dữ liệu

Cơ sở dữ liệu thực tế `kairo_solo` trên MySQL 8.0 gồm **37 bảng nghiệp vụ** (chưa tính các bảng hạ tầng của Laravel và Laravel Passport như `migrations`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens` và `oauth_*`).

Mô hình xoay quanh thực thể trung tâm `tasks`. Một việc có thể thuộc dự án hoặc cá nhân (`project_id` rỗng), hỗ trợ việc con một cấp (`parent_id`), phụ thuộc (`task_dependencies`), người theo dõi (`task_collaborators`), nhiều khối giờ lập kế hoạch (`time_blocks`), nhiều bản ghi giờ thực tế (`time_entries`), đồng hồ bấm giờ (`timers`) và có thể bắt nguồn từ sự kiện lịch (`calendar_events`), email (`inbound_emails`) hay gợi ý cuộc họp (`meetings`). Khái niệm **hạn chót** (`due_at`), **ngày kế hoạch** (`planned_on`), **khối giờ dự kiến** (`time_blocks`) và **giờ thực làm** (`time_entries`) được tách bạch hoàn toàn.

Thuộc tính mở rộng của việc dùng cơ chế `fields` (6 kiểu, gồm field hệ thống `section` và `points`) lưu giá trị trong cột JSON `tasks.field_values` (khóa là `id` của field) thay vì bảng EAV, giúp đọc trọn một việc không cần join phức tạp. Cách hiển thị lưu trong bảng `views` với cột JSON `config`.

**Bảng 2.10. Đối chiếu mô hình dữ liệu với Vikunja**

| Khái niệm | Vikunja | Kairo | Lý do |
| --- | --- | --- | --- |
| Dự án | `projects` lồng nhau (`parent_project_id`), `is_archived` | `projects` phẳng, `archived_at`, thêm `status_updates`, `status_drafts` | Dự án con nằm ngoài phạm vi; tách bài cập nhật trạng thái và bản nháp riêng |
| Trạng thái | `done` kèm bucket thuộc view, đồng bộ qua `done_bucket_id` | Một cột `tasks.status` (`todo`, `done`) | Một nguồn sự thật duy nhất, không thể lệch |
| Cột của bảng | `buckets` thuộc từng view, `task_buckets` | Field `Section` hệ thống trong `fields`, giá trị lưu tại `tasks.field_values` | Dùng chung cơ chế cho My tasks, dự án và Board theo field |
| Việc con & phụ thuộc | Bảng `task_relations` (11 kiểu, nhiều cấp) | `tasks.parent_id` (1 cấp) và `task_dependencies` (kiểu FS) | Gọn, tra cứu hai chiều nhanh, cascade sạch khi xóa |
| Thời gian & chi phí | `due_date`, `start_date`, `end_date` | `start_date`/`start_time`, `due_at`, `planned_on`, `time_blocks`, `time_entries`, `timers`, `project_budgets`, `project_rates`, `timesheet_*` | Tách hạn, kế hoạch, khối giờ dự kiến và giờ/chi phí thực tế |
| Trường tùy chỉnh | Không có (ưu tiên cố định 0–5) | `fields` (6 kiểu gồm `people` và định dạng `number`) + `tasks.field_values` JSON + `field_templates` | Linh hoạt mở rộng không cần đổi lược đồ CSDL |
| View | `project_views` (`filter` JSON) | `views` cho cả My tasks và dự án (`config` JSON, `is_default`) | Thống nhất cấu hình tab cho cá nhân lẫn dự án |
| Quyền & theo dõi | Read, Write, Admin; team, share link | 4 vai trò `owner`, `editor`, `commenter`, `viewer` (`owner_flag` duy nhất); `task_collaborators` | Khớp mô hình Asana, tách quyền sửa khỏi việc theo dõi thông báo |
| Trao đổi & họp | `task_comments` | `comments` (việc/message/page), `messages`, `mention_logs`, `inbox_notifications`, `meetings`, `project_meetings` | Gom trao đổi theo ngữ cảnh, tích hợp biên bản AI và lịch họp |

### 2.2.2. Sơ đồ ERD

Để trình bày trực quan trên khổ giấy A4 với đầy đủ **37 bảng nghiệp vụ**, thiết kế cơ sở dữ liệu được biểu diễn ở hai mức:

1. **Mức khái niệm (Chen/Merise rút gọn theo 4 phân hệ — Hình 2.2a đến Hình 2.2d):** mỗi thực thể trình bày khóa chính (gạch chân) và 3–5 thuộc tính cốt lõi cùng các mối quan hệ và bản số. Các thực thể có **viền nét đứt** là thực thể tham chiếu từ phân hệ khác để giữ từng sơ đồ gọn, dễ đọc.
2. **Mức vật lý (Crow's Foot tổng thể 37 bảng — Hình 2.2e):** thể hiện đầy đủ 37 bảng, khóa chính/khóa ngoại, nhóm màu theo phân hệ và 67 đường quan hệ vuông góc.

![Hình 2.2a. ERD mức khái niệm — Phân hệ 1: Tài khoản và Phân quyền](tai-nguyen/chuong-2/erd/chen-compact/kairo-erd-chen-01-tai-khoan.png)

*Hình 2.2a. Sơ đồ ERD mức khái niệm — Phân hệ 1: Tài khoản và Phân quyền*

![Hình 2.2b. ERD mức khái niệm — Phân hệ 2: Dự án, Trao đổi và Tài liệu](tai-nguyen/chuong-2/erd/chen-compact/kairo-erd-chen-02-du-an-tai-lieu.png)

*Hình 2.2b. Sơ đồ ERD mức khái niệm — Phân hệ 2: Dự án, Trao đổi và Tài liệu*

![Hình 2.2c. ERD mức khái niệm — Phân hệ 3: Công việc, Lập kế hoạch và Chi phí](tai-nguyen/chuong-2/erd/chen-compact/kairo-erd-chen-03-cong-viec-chi-phi.png)

*Hình 2.2c. Sơ đồ ERD mức khái niệm — Phân hệ 3: Công việc, Lập kế hoạch và Chi phí*

![Hình 2.2d. ERD mức khái niệm — Phân hệ 4: Tích hợp, Cuộc họp và Thông báo](tai-nguyen/chuong-2/erd/chen-compact/kairo-erd-chen-04-tich-hop-thong-bao.png)

*Hình 2.2d. Sơ đồ ERD mức khái niệm — Phân hệ 4: Tích hợp, Cuộc họp và Thông báo*

![Hình 2.2e. Sơ đồ lược đồ vật lý Crow's Foot 37 bảng](tai-nguyen/chuong-2/erd/crows-foot/kairo-erd-crows-foot.png)

*Hình 2.2e. Sơ đồ lược đồ vật lý (Crow's Foot, 37 bảng nghiệp vụ)*

*Nguồn: Nhóm tự sinh từ lược đồ thực tế `docs/erd.dbml` bằng bộ công cụ `tools/erd/` (`generate_chen_compact.py` và `generate_crows_foot.py`). Sơ đồ bỏ các cột dấu thời gian tạo/sửa chung và bảng nội bộ của framework/Passport (`migrations`, `sessions`, `cache`, `jobs`, `oauth_*`).*

### 2.2.3. Mô tả các bảng dữ liệu

**Bảng 2.11. Danh sách đầy đủ 37 bảng nghiệp vụ**

| # | Bảng | Vai trò | Cột và ghi chú chính |
| --- | --- | --- | --- |
| | **Nhóm Tài khoản (5 bảng)** | | |
| 1 | `users` | Tài khoản người dùng | `name`, `email` (unique), `password`, `must_change_password`, `role` (`user`/`admin`), `is_locked`, `timezone`, `lunch_from`/`lunch_to`, `about`; các công tắc thông báo & Do not disturb (`remind_*`, `daily_digest`, `mention_digest`, `notify_unblocked`, `email_*`, `weekly_overdue`, `notify_paused_until`, `quiet_*`, `browser_notify`, `away_pause`, `day_review`); cài đặt timesheet (`timesheet_reminder`, `timesheet_remind_day/at`, `timesheet_prepopulate`, `timesheet_reviewer_id`, `time_tracking`); hiển thị (`week_start`, `toast_seconds`, `compact`, `row_numbers`, `nav`, `doc_categories`); `inbox_token` (unique), `calendar_token` (mã hóa). |
| 2 | `user_emails` | Email phụ xác minh | `user_id`, `email` (unique), `verified_at` (null là chờ xác minh). Dùng nhận diện người gửi tới địa chỉ chung `x@` sau khi đạt DKIM (BR09.11). |
| 3 | `working_hours` | Giờ làm việc từng ngày | Duy nhất `(user_id, weekday)` (`0` là Chủ nhật), `start_time`, `end_time` (`CHECK end_time > start_time`). Ngày không có dòng là ngày nghỉ. |
| 4 | `away_ranges` | Khoảng nghỉ Out of office | `user_id`, `start_date`, `end_date`; chỉ mục `(user_id, end_date)`. Kết hợp `users.away_pause` để dừng email và giảm sức chứa Workload về 0. |
| 5 | `reminder_logs` | Nhật ký email nhắc đã gửi | Duy nhất `(task_id, user_id, stage, due_at)` chống gửi trùng; `stage` gồm `week_before`, `day_before`, `hour_before`, `at_due`; `sent_at`. |
| | **Nhóm Dự án và Trao đổi (9 bảng)** | | |
| 6 | `projects` | Dự án | `name` (≤ 100), `color`, `status` (theo bài cập nhật mới nhất), `description` (`mediumtext`, HTML lọc), `due_date`, `archived_at`, `dependency_shift` (`none`/`maintain`/`consume`), `work_days` (`all`/`business`), `time_tracking`, `column_access` JSON, `doc_categories` JSON, xóa mềm `deleted_at`. |
| 7 | `project_members` | Thành viên và vai trò | Duy nhất `(project_id, user_id)`; `role` (`owner`/`editor`/`commenter`/`viewer`); cột sinh `owner_flag` + unique `(project_id, owner_flag)` bảo đảm tối đa 1 Chủ dự án; `starred`, `status_reminder`, `status_reminded_on`. |
| 8 | `project_invitations` | Lời mời dự án | `project_id`, `email` (null với invite link), `role` (`editor`/`commenter`/`viewer`), `token` (unique), `invited_by`, `expires_at` (7 ngày cho mời email), `accepted_at`. |
| 9 | `status_updates` | Bài cập nhật trạng thái | `project_id`, `author_id`, `status` (`on_track`/`at_risk`/`off_track`/`on_hold`/`complete`/`dropped`), `title`, `body`, `highlights` JSON (ảnh chụp số liệu), `fields` JSON, `edited_at`, `deleted_at`. |
| 10 | `status_drafts` | Bản nháp cập nhật trạng thái | `project_id`, `author_id`, `update_id` (null là bài mới, có giá trị là đang sửa bài cũ; unique `(update_id, author_id)`), `status`, `title`, `body`, `highlights`, `fields`, `collaborators` JSON, `base_at`. |
| 11 | `messages` | Chủ đề thảo luận dự án | `project_id`, `author_id`, `title`, `body`, `body_text` (chữ thuần phục vụ tìm kiếm), `mentions` JSON, `edited_at`, `last_activity_at`, `deleted_at`. |
| 12 | `comments` | Bình luận | Đúng một trong `task_id`, `message_id`, `page_id`; `author_id`, `body`, `body_text`, `mentions` JSON, `edited_at`; riêng page có `thread`, `quote`, `resolved_at`; `deleted_at`. |
| 13 | `mention_logs` | Nhật ký @mention | `user_id`, `actor_id`, morph `(mentionable_type, mentionable_id)` (`task`/`page`), `created_at`. Phục vụ gửi email gom @mention. |
| 14 | `inbox_notifications` | Thông báo trong Inbox | `user_id`, `type` (14 loại theo BR02.13), `task_id` (nullable), `actor_id` (null = hệ thống), `data` JSON, `read_at`, `bookmarked_at`, `archived_at`. |
| | **Nhóm Công việc, Lập kế hoạch và Chi phí (10 bảng)** | | |
| 15 | `tasks` | Công việc (thực thể trung tâm) | `project_id` (null = cá nhân), `parent_id` (việc con 1 cấp), `creator_id`, `assignee_id`, `assigned_by`, `assigned_at`, `title`, `description`, `description_text`, `status` (`todo`/`done`, CHECK), `start_date`, `start_time`, `due_at`, `repeat`, `estimate_minutes`, `planned_on`, `is_milestone`, `position`, `my_position`, `source` (`manual`/`ics`/`email`/`csv`/`meeting`), `source_ref`, `field_values` JSON, `completed_at`, `deleted_at`. |
| 16 | `task_dependencies` | Phụ thuộc FS giữa hai việc | Khóa chính kép `(task_id, blocked_by_id)`, CHECK `task_id <> blocked_by_id`, cả hai cascade theo `tasks`. |
| 17 | `task_collaborators` | Người theo dõi việc dự án | Khóa chính kép `(task_id, user_id)`, `created_at` (null cho bản ghi chạy bù); cascade theo `tasks` và `users`. |
| 18 | `time_blocks` | Khối giờ trên Schedule | `task_id`, `user_id`, `start_at`, `end_at` (`CHECK end_at > start_at`); chỉ mục `(user_id, start_at)`. |
| 19 | `time_entries` | Bản ghi giờ đã làm | `task_id` (`set null` khi việc xóa hẳn), `project_id` (dự án lúc ghi, null là việc riêng), `user_id`, `minutes` (1–1440), `spent_on`, `billable` (nullable), `description` (≤ 500), `general` (General work on project). |
| 20 | `timers` | Đồng hồ bấm giờ đang chạy | Khóa chính `user_id` (mỗi người tối đa 1 đồng hồ), `task_id`, `started_at`. |
| 21 | `project_budgets` | Ngân sách dự án | Khóa chính `project_id` (1-1 với `projects`), `enabled`, `kind` (`cost`/`time`), `amount`, `minutes`, `entries` (`all`/`billable`/`non_billable`), `currency` (`VND`/`USD`/`EUR`), `alert_percent` (1–99), `alerted`. |
| 22 | `project_rates` | Đơn giá theo giờ | Duy nhất `(project_id, user_id)`, `rate` (`decimal(12,2)`). Giữ lại khi thành viên rời dự án để bảo toàn lịch sử chi phí. |
| 23 | `timesheet_submissions` | Phiếu nộp/duyệt timesheet tuần | Duy nhất `(user_id, week)` (`week` là thứ Hai), `status` (`submitted`/`approved`/`rejected`), `note`, `submitted_by`, `submitted_at`, `reviewed_by`, `reviewed_at`, `review_note`. |
| 24 | `timesheet_rows` | Cấu hình dòng trên lưới timesheet | `user_id`, `week`, `project_id`, `task_id`, `removed` (đánh dấu ẩn dòng chưa có giờ trong tuần đó). |
| | **Nhóm Tổ chức việc và Mẫu (4 bảng)** | | |
| 25 | `fields` | Trường tùy chỉnh & hệ thống | Đúng một trong `user_id`/`project_id`; `name`, `type` (`single_select`/`multi_select`/`number`/`text`/`date`/`people`), `options` JSON, `format` JSON, `system_key` (`section`/`points`/null), `position`, `edit_access`, `editor_ids` JSON. |
| 26 | `views` | Tab hiển thị | Đúng một trong `user_id`/`project_id`; `name`, `type` (`list`/`board`/`calendar`/`timeline`/`dashboard`/`documents`/`page`/`messages`/`overview`/`workload`/`timesheets`/`meetings`/`embed`), `config` JSON, `position`, `is_default`. |
| 27 | `project_templates` | Mẫu dự án tự lưu | Duy nhất `(user_id, name)`, `content` JSON (section, field, tab, mốc, Work days, Time tracking và tùy chọn danh sách việc chưa xong theo ngày tương đối), `used_at`. |
| 28 | `field_templates` | Mẫu thuộc tính tự lưu | Duy nhất `(user_id, name)`, `type`, `options` JSON, `format` JSON. |
| | **Nhóm Tài liệu (2 bảng)** | | |
| 29 | `pages` | Trang ghi chú & biên bản | Đúng một trong `user_id`/`project_id`; `title`, `icon`, `content` JSON (Tiptap), `content_text`, `version` (khóa lạc quan 12 ký tự), `position`, `wide`, `category`, `based_on_id` (MCP), `creator_id`, `deleted_at`. |
| 30 | `attachments` | Tệp đính kèm và link | Morph `(attachable_type, attachable_id)` (`task`/`page`/`project`/`user`), `kind` (`file`/`link`), `inline`, `name`, `path`, `url`, `size`, `mime_type`, `category`, `creator_id`, `deleted_at`. |
| | **Nhóm Tích hợp lịch, Cuộc họp và Email (6 bảng)** | | |
| 31 | `calendar_sources` | Nguồn lịch `.ics` / Google | `user_id`, `name`, `url` (mã hóa, null nếu dùng Google API), `google_calendar_id`, `color`, `kind` (`event`/`task`), `sync_minutes`, `skip_words`, `only_words`, `last_synced_at`, `last_error`, `deleted_at`. |
| 32 | `calendar_events` | Sự kiện lịch đã đồng bộ | Duy nhất `(source_id, uid, recurrence_id)` (`recurrence_id` mặc định `''`), `title`, `start_at`, `end_at`, `all_day`, `description`, `location`, `url`, `categories`, `organizer`, `attendees`, `attendee_emails`, `conference_url`, `is_meeting`, `task_id` (unique), `hidden_at`. |
| 33 | `meetings` | Biên bản & bản ghi âm cuộc họp | `user_id`, `project_id`, `page_id` (biên bản ẩn), `calendar_event_id`, `source` (`meet`/`recording`, CHECK), `external_id` (unique theo `user_id`), `title`, `started_at`, `ended_at`, `status` (`recording`/`processing`/`ready`/`failed`, CHECK), `error`, `attendees`, `transcript`, `suggestions`, `parts`, `last_chunk_at`. |
| 34 | `project_meetings` | Cuộc họp sắp tới của dự án | Duy nhất `(project_id, uid, recurrence_id)`, `user_id`, `google_event_id`, `title`, `start_at`, `end_at`, `conference_url`, `agenda`, `attendees`, `attendee_emails`. |
| 35 | `google_connections` | Kết nối OAuth Google | `user_id` (unique), `email`, `scopes`, `refresh_token` (mã hóa), `access_token` (mã hóa), `expires_at`, `needs_reconnect`, `push_calendar`, `imported_at`. |
| 36 | `inbound_emails` | Email đã xử lý | Duy nhất `(user_id, message_id)` chống trùng; `subject`, `sender`, `recipient`, `received_at`, `task_id`. |
| | **Nhóm Lịch sử (1 bảng)** | | |
| 37 | `audit_logs` | Nhật ký thao tác (chỉ thêm) | `user_id` (null = hệ thống), `project_id`, `action`, `auditable_type`, `auditable_id`, `old_values` JSON, `new_values` JSON, `batch_id` (UUID lô), `ip`, `user_agent`, `created_at`. |

### 2.2.4. Quan hệ và ràng buộc

- **Ràng buộc toàn vẹn dự án & phân quyền:** `project_members` có duy nhất `(project_id, user_id)` và `(project_id, owner_flag)` (chặn hai Chủ dự án ở mức CSDL); `MembershipService` khóa dòng giao dịch bảo đảm không gỡ hoặc hạ vai trò Chủ dự án duy nhất (BR04.01). `project_budgets.project_id` là khóa chính 1-1 cascade theo `projects`.
- **Ràng buộc công việc & thời gian:** `tasks` có CHECK cho `status` (`todo`/`done`), CHECK `start_date` không sau `DATE(due_at + 14 giờ)` và mốc không có `start_date`; `task_dependencies` có CHECK `task_id <> blocked_by_id` và `TaskDependencyService` duyệt đồ thị chặn vòng lặp gián tiếp (BR02.11). `time_blocks` có CHECK `end_at > start_at`; `timers` dùng `user_id` làm khóa chính bảo đảm mỗi người tối đa một đồng hồ chạy (BR07.02). `time_entries.task_id` dùng `set null` để giữ giờ khi việc bị xóa hẳn, còn `project_id` giữ nguyên dự án lúc ghi (BR07.01).
- **Ràng buộc chống trùng tích hợp & thông báo:** `calendar_events` duy nhất `(source_id, uid, recurrence_id)` với chuỗi rỗng `''` thay vì `NULL` (do MySQL cho phép nhiều `NULL` trong unique index) và `task_id` unique; `inbound_emails` duy nhất `(user_id, message_id)` để hai người cùng nhận một email vẫn tạo việc riêng nhưng gửi lại webhook không tạo trùng (BR09.10); `meetings` duy nhất `(user_id, external_id)`; `project_meetings` duy nhất `(project_id, uid, recurrence_id)`; `reminder_logs` duy nhất `(task_id, user_id, stage, due_at)`; `timesheet_submissions` duy nhất `(user_id, week)`; `status_drafts` duy nhất `(update_id, author_id)`.
- **Ràng buộc đa chủ & xóa mềm:** `fields`, `views`, `pages` chỉ thuộc đúng một chủ (`user_id` hoặc `project_id`); `comments` chỉ gắn đúng một trong `task_id`, `message_id`, `page_id`; `attachments` và `mention_logs` dùng morph map (`task`, `page`, `project`, `user`) và ứng dụng tự quản lý vòng đời khi xóa. `audit_logs.user_id` và `project_id` đặt `set null` để bảo toàn nhật ký khi đối tượng bị xóa hẳn.
- **Chỉ mục chính:** `tasks(assignee_id, status)`, `tasks(project_id, status)`, `tasks(project_id, completed_at)`, `tasks(due_at)`, `task_dependencies(blocked_by_id)`, `task_collaborators(user_id)`, `time_blocks(user_id, start_at)`, `time_entries(project_id, spent_on)`, `time_entries(user_id, spent_on)`, `timers(started_at)`, `timesheet_rows(user_id, week)`, `calendar_events(source_id, start_at)`, `meetings(project_id, started_at)`, `project_meetings(project_id, end_at)`, `project_meetings(uid)`, `inbox_notifications(user_id, created_at)`, `audit_logs(project_id, created_at)`, `audit_logs(auditable_type, auditable_id)`, `audit_logs(user_id, created_at)`, `audit_logs(batch_id)`.

## 2.3. Thiết kế kiến trúc

### 2.3.1. Kiến trúc tổng thể

![Hình 2.3. Sơ đồ kiến trúc tổng thể hệ thống](tai-nguyen/chuong-2/kien-truc-tong-the.png)

*Hình 2.3. Sơ đồ kiến trúc tổng thể hệ thống*

*Nguồn: Nhóm tự vẽ bằng Python và Graphviz theo ký pháp UML deployment diagram (kiểu StarUML) (`tools/so-do/ve_so_do.py`).*

- **Ứng dụng web monolith phân tầng (Laravel 13 + MySQL 8.0/8.4):** Trình duyệt tương tác với máy chủ qua Nginx + PHP-FPM; giao diện kết xuất bằng Blade kết hợp Alpine.js, FullCalendar (riêng trang Schedule), Tiptap và KaTeX. Mọi kiểm tra phân quyền, nghiệp vụ, lọc HTML và đồng bộ ngoài đều thực thi ở phía PHP.
- **Xử lý nền bằng Queue Worker (`kairo-queue.service` qua bảng `jobs`):** Tách các tác vụ gọi dịch vụ ngoài có độ trễ lớn khỏi chu kỳ HTTP: job `ProcessMeeting` (chép lời âm thanh và viết biên bản bằng Gemini, timeout 900 giây), job `PushGoogleCalendar` (đối soát hạn lên Google Calendar sau 30 giây) và email `UnblockedMail` (trễ 60 giây khớp thời hạn Undo).
- **Bộ lập lịch (`php artisan schedule:run` mỗi phút):** Tự động chạy `notifications:send` (1 phút), `calendars:sync` và `meetings:close-stale` (5 phút), `meet:import` (10 phút), `meetings:sync-planned` (15 phút), `calendar:push` (1 giờ) và `trash:purge` (hàng ngày).
- **Tích hợp ngoài và các điểm vào không dùng session:**
  - **Mailgun (2 chiều):** Gửi email đi qua SMTP và nhận email đến qua `POST /webhooks/inbound-email/mime` (bảo vệ bằng chữ ký HMAC-SHA256 + chống phát lại + tự kiểm DKIM RFC 6376).
  - **Google APIs & Gemini API:** OAuth 2.0 cho Calendar (đọc/ghi), Meet (đọc bản chép lời), Drive Picker (`drive.file`), cùng Gemini API xử lý ngôn ngữ tự nhiên cho Meeting.
  - **MCP Server (`/mcp`):** Cấp quyền OAuth 2.0 qua Laravel Passport (`guard: api`, scope `mcp:use`) cho trợ lý AI bên ngoài, kèm endpoint tải tệp dùng một lần `/mcp-uploads/{token}`.
  - **Link xuất lịch iCal (`/ical/{user}/{token}.ics`):** Chỉ đọc, xác thực bằng token 40 ký tự hex so `hash_equals`, không tạo session/cookie.

### 2.3.2. Mô hình MVC và phân lớp

![Hình 2.4. Tổ chức Model – View – Controller và các lớp bổ sung](tai-nguyen/chuong-2/cac-lop-mvc.png)

*Hình 2.4. Tổ chức Model – View – Controller và các lớp bổ sung*

*Nguồn: Nhóm tự vẽ bằng Python và Graphviz theo ký pháp UML component diagram (kiểu StarUML) (`tools/so-do/ve_so_do.py`).*

**Bảng 2.12. Trách nhiệm các thành phần trong kiến trúc**

| Lớp | Trách nhiệm | Ví dụ trong mã nguồn |
| --- | --- | --- |
| **Middleware** | Xác thực phiên/OAuth, kiểm tra khóa tài khoản (`EnsureAccountActive`), ép đổi mật khẩu lần đầu (`EnsurePasswordChanged`), kiểm quyền quản trị (`EnsureUserIsAdmin`), chống cache trang HTML (`NoStoreHtml`), giới hạn tần suất | `app/Http/Middleware/*` |
| **Controller** | Nhận HTTP request, kiểm dữ liệu đầu vào và gọi Policy, điều phối sang Service, trả Blade view hoặc JSON; không chứa logic nghiệp vụ | `TaskController`, `TimeBlockController`, `TimesheetController`, `MeetingController`, `InboundEmailController` (46 controller) |
| **FormRequest & Policy** | Chuẩn hóa xác thực đầu vào và phân quyền tập trung ở máy chủ | `app/Http/Requests/*`, `TaskPolicy`, `ProjectPolicy`, `MeetingPolicy`, `TimeEntryPolicy` (13 policy) |
| **Service & Support** | Tầng nghiệp vụ cốt lõi và tiện ích bảo mật/định dạng | `TaskService`, `PlannerService`, `TimesheetService`, `MeetingService`, `IcsSyncService`, `EmailToTaskService`, `AuditService`, `App\Support\MailAuth`, `App\Support\Html` (44 service) |
| **MCP Layer (`app/Mcp/`)** | Định nghĩa MCP Server, 42 Tool và 4 Prompt tái sử dụng trực tiếp Policy và Service của web | `KairoServer`, `app/Mcp/Tools/*`, `app/Mcp/Prompts/*` |
| **Queue Jobs & Commands** | Tác vụ chạy nền bất đồng bộ và lệnh định kỳ của Scheduler | `ProcessMeeting`, `PushGoogleCalendar`, `SendNotifications`, `SyncCalendars`, `ImportMeetTranscripts` |
| **Model** | Ánh xạ 37 bảng CSDL, quan hệ Eloquent, scope truy vấn, cast mã hóa (`encrypted`) và trait `Auditable` | `Task`, `Project`, `TimeBlock`, `TimeEntry`, `Meeting`, `GoogleConnection` (34 model) |
| **View & Frontend** | Giao diện Blade (`resources/views/`) + module JavaScript Alpine.js/Vite (`resources/js/`), FullCalendar, Tiptap, KaTeX | `organize/my-tasks`, `projects/show`, `planner/schedule`, `timesheets/index`, `meetings/show` |

### 2.3.3. Thiết kế các thành phần hệ thống

**Bảng 2.13. Danh sách 13 phân hệ chính**

| # | Phân hệ | Use case | Chức năng chính | Bảng CSDL chính |
| --- | --- | --- | --- | --- |
| 01 | Tài khoản | UC01.01–UC01.03 | Xác thực, mật khẩu lần đầu, hồ sơ, giờ làm việc, nghỉ trưa, Out of office, email phụ | `users`, `user_emails`, `working_hours`, `away_ranges` |
| 02 | Việc | UC02.01–UC02.09 | Việc, mốc, việc con, phụ thuộc FS, lặp lại, collaborator, nhân bản, xóa, Inbox | `tasks`, `task_dependencies`, `task_collaborators`, `inbox_notifications` |
| 03 | Tổ chức việc | UC03.01–UC03.07 | My tasks, tab view, Options, Save view, section, 6 kiểu field, Field access, CSV, tìm kiếm, phím tắt | `views`, `fields`, `tasks.field_values` |
| 04 | Dự án | UC04.01–UC04.10 | Dự án, Template gallery, 4 vai trò, lời mời, bình luận, Messages, Overview/Status updates, Workload, Import CSV | `projects`, `project_members`, `project_invitations`, `status_updates`, `status_drafts`, `messages`, `comments`, `project_templates`, `field_templates` |
| 05 | Tài liệu | UC05.01–UC05.02 | Documents, Category, tệp/link an toàn, Page Tiptap + KaTeX + chống ghi đè, ghim tab, Embed | `pages`, `attachments`, `views` |
| 06 | Lập kế hoạch | UC06.01–UC06.04 | Planner, Schedule (Day/Week/Month), khối giờ, khối lỡ, Planned/Available, dock việc đang làm, popup Your day | `tasks`, `time_blocks`, `calendar_events`, `working_hours` |
| 07 | Chi phí | UC07.01–UC07.04 | Ghi giờ, đồng hồ bấm giờ chạy nền, Budget tiền/giờ & đơn giá, cảnh báo ngân sách, Timesheets tuần & duyệt | `time_entries`, `timers`, `project_budgets`, `project_rates`, `timesheet_submissions`, `timesheet_rows` |
| 08 | Cuộc họp | UC08.01–UC08.08 | Nhập bản chép lời Google Meet, tự ghi âm WebM, biên bản AI & gợi ý việc Gemini, lên lịch/gắn họp dự án | `meetings`, `project_meetings`, `pages`, `calendar_events` |
| 09 | Tích hợp | UC09.01–UC09.10 | Nguồn `.ics` & Google Calendar 2 chiều, Classroom, iCal lịch kế hoạch, Email-to-Task (DKIM), Google Drive Picker | `calendar_sources`, `calendar_events`, `google_connections`, `inbound_emails`, `user_emails` |
| 10 | MCP | UC10.01–UC10.07 | OAuth 2.0 Passport, 42 tool & 4 prompt cho trợ lý AI, xác nhận 2 bước, upload link, Undo 10 phút | Dùng chung bảng nghiệp vụ + `oauth_*` (Passport) |
| 11 | Thông báo & Báo cáo | UC11.01–UC11.03 | Do not disturb, nhắc 4 mốc, Your day, email gom, Dashboard My tasks & dự án (kèm Time/Budget) | `users`, `reminder_logs`, `mention_logs`, truy vấn tổng hợp trên `tasks`, `time_entries` |
| 12 | Lịch sử & Khôi phục | UC12.01–UC12.05 | Nhật ký chỉ thêm, Undo theo lô, History, Activity, Trash 30 ngày, bảng Contribution & xuất minh chứng | `audit_logs`, cột `deleted_at` các bảng xóa mềm |
| 13 | Quản trị | UC13.01–UC13.02 | Cấp/khóa/mở khóa tài khoản, chỉ định người duyệt timesheet, chuyển chủ, xem Audit log siêu dữ liệu | `users`, `audit_logs`, `project_members` |

## 2.4. Phân tích luồng nghiệp vụ chính

Luồng nghiệp vụ xương sống của Kairo là **"từ mọi nguồn việc đến khung giờ thực hiện và tổng kết"**: việc đi vào hệ thống (tạo tay, nguồn `.ics`/Google Calendar loại Task, email chuyển tiếp xác thực DKIM, gợi ý từ biên bản họp AI, giao việc trong dự án, Import CSV hoặc tạo qua MCP) → vào thẳng My tasks ở trạng thái `todo` (kèm thông báo Inbox) → phân bổ theo ngày trên Planner (`planned_on`) → xếp khối giờ trên Schedule tránh sự kiện bận và giờ nghỉ trưa (`time_blocks`) → thực hiện kèm theo dõi trên dock góc màn hình và ghi giờ/bấm đồng hồ (`time_entries`/`timers`) → hoàn thành (trả lại giờ thừa, sinh kỳ kế tiếp nếu lặp lại) → tổng hợp lên Dashboard, Workload, Timesheets và bảng Contribution.

### 2.4.1. Mô tả luồng nghiệp vụ

**Bảng 2.14. Các bước của luồng nghiệp vụ chính**

| Bước | Hành động | Quy tắc / kiểm tra chính |
| --- | --- | --- |
| 1 | **Tiếp nhận việc:** Tự tạo, đồng bộ nguồn lịch loại Task, chuyển tiếp email (`x@` hoặc `{token}@`), duyệt gợi ý họp AI, nhận việc được giao, Import CSV hoặc gọi tool MCP. Việc ở `todo` và vào section đầu My tasks của người phụ trách (việc dự án chưa giao vào section đầu dự án). | BR02.01, BR02.03, BR04.09, BR08.03, BR09.03, BR09.10, BR10.04 |
| 2 | **Thông báo ngữ cảnh:** Inbox người phụ trách nhận dòng báo tương ứng (được giao, email thành việc, gộp đồng bộ lịch, cuộc họp sẵn sàng…), bấm mở ngay việc. | BR02.13 |
| 3 | **Lập kế hoạch theo ngày (Planner):** Việc `todo` chưa xếp nằm ở khay Unscheduled; kéo vào cột ngày hoặc chọn ngày Planned trong panel để đặt `planned_on` (phải trước hạn); đối chiếu `Planned / Available` (đã trừ giờ nghỉ trưa). | BR01.08, BR06.01, BR06.06, BR06.08 |
| 4 | **Xếp khung giờ (Schedule):** Kéo việc vào lưới giờ (hoặc chọn giờ ở panel, bấm ô trống tạo mới); máy chủ chặn kết thúc sau hạn, cảnh báo nếu chồng giờ bận; tạo khối giờ sẽ xóa `planned_on`. Việc có `planned_on` chưa có khối tự chảy lên lưới tránh giờ nghỉ trưa. | BR06.02–BR06.04, BR06.09 |
| 5 | **Thực hiện & ghi giờ:** Dock góc dưới phải đếm ngược khối đang chạy; có thể bật đồng hồ bấm giờ hoặc ghi giờ thực làm; với việc dự án, kéo thẻ sang section tiến độ mà không đổi trạng thái. Khối đã qua mà việc chưa xong là khối lỡ (gợi ý ở From previous days). | BR03.03, BR06.07, BR06.11, BR07.01, BR07.02 |
| 6 | **Hoàn thành:** Mark complete chuyển `todo` → `done`, ghi `completed_at`, xóa khối chưa bắt đầu và cắt khối đang chạy về hiện tại làm tròn 15 phút; sinh kỳ kế tiếp nếu có `repeat`; báo `unblocked` cho việc chờ. | BR02.02, BR02.06, BR02.11, BR06.05, BR12.02 |
| 7 | **Báo cáo & kiểm chứng:** Dashboard, Workload, Budget/Timesheets và bảng Contribution cập nhật tức thời theo dữ liệu và nhật ký thao tác. | BR04.11, BR07.03–BR07.05, BR11.03, BR12.08 |

![Hình 2.5. Sơ đồ trạng thái và mốc kế hoạch của việc](tai-nguyen/chuong-2/trang-thai-viec.png)

*Hình 2.5. Sơ đồ trạng thái và mốc kế hoạch của việc*

*Nguồn: Nhóm tự vẽ bằng Graphviz theo chuẩn UML state machine (`tools/so-do/ve_so_do.py`).*

**Bảng 2.15. Bảng chuyển trạng thái và mốc kế hoạch**

| Hiện tại | Hành động | Vai trò | Kế tiếp | Điều kiện / Quy tắc |
| --- | --- | --- | --- | --- |
| (chưa có) | Add task, Import CSV, nguồn lịch Task, Email, duyệt gợi ý Meeting, giao việc, MCP | Người dùng, Biên tập, Hệ thống | `todo`, chưa xếp | BR02.01, BR02.03, BR04.09, BR08.03, BR09.03, BR09.10 |
| (chưa có) | Bấm ô giờ trống lưới Schedule; nguồn lịch Task gặp sự kiện có độ dài chưa kết thúc | Người dùng, Hệ thống | `todo`, có khối giờ | BR06.02, BR09.03 |
| `todo`, chưa xếp | Kéo vào cột ngày ở Planner; chọn ngày dòng Planned trong panel; Snooze/Schedule today ở Your day | Người phụ trách | `todo`, có ngày kế hoạch | BR06.01, BR06.10 (trước hạn, trừ việc đã quá hạn) |
| `todo`, có ngày kế hoạch | Ngày kế hoạch đã qua mà việc chưa xong | Hệ thống (suy ra) | Hiện ở From previous days | BR06.01, BR06.07 |
| `todo`, chưa xếp hoặc có ngày kế hoạch | Kéo vào lưới Schedule / ngăn Schedule day panel; chọn giờ dòng Planned trong panel | Người phụ trách | `todo`, có khối giờ (`planned_on` về rỗng) | BR06.02, BR06.04 |
| `todo`, có khối giờ | Mọi khối giờ đã kết thúc mà việc chưa xong | Hệ thống (suy ra) | Khối lỡ (hiện ở From previous days / Schedule) | BR06.07 |
| Khối lỡ | Kéo tạo khối mới / dời khối / xóa khối / kéo sang cột ngày Planner | Người phụ trách | Có khối giờ mới, có ngày kế hoạch hoặc về chưa xếp | BR06.02, BR06.07 |
| `todo` (mọi mốc) | Giao lại cho người khác (hoặc rời/bị gỡ khỏi dự án) | Chủ dự án, Biên tập | `todo` của người mới (hoặc chưa giao), chưa xếp | BR02.03, BR04.01 (xóa khối chưa chạy và `planned_on` người cũ) |
| `todo` (mọi mốc) | Mark complete | Người phụ trách, Biên tập | `done` (và sinh bản lặp kế tiếp nếu có) | BR02.02, BR02.06, BR06.05, BR12.02 |
| `done` | Bấm lại vòng tròn (mở lại) | Người phụ trách, Biên tập | `todo` | BR02.02 (không phục hồi khối đã xóa/cắt, trừ khi Undo trong 60 giây) |

Một số luồng phụ quan trọng khác:

- **Đồng bộ lịch 2 chiều (UC09.02, UC09.06):** Chiều vào tải nguồn `.ics` (chống SSRF) hoặc Google Calendar API (`singleEvents`), mở rộng sự kiện lặp, lọc từ khóa và cập nhật trong một giao dịch; lỗi giữ nguyên dữ liệu cũ. Chiều ra (`PushGoogleCalendar` sau 30 giây và `calendar:push` mỗi giờ) đối soát tập hạn `todo` với các sự kiện mang dấu `kairoApp=1` trên lịch chính Google theo nguyên tắc Kairo luôn thắng (BR09.07).
- **Nhận email thành việc với tự kiểm DKIM (UC09.08):** Khác với plugin Kanboard chỉ dựa vào địa chỉ người gửi (dễ giả mạo), với địa chỉ chung `x@`/`x+p{id}@`, Kairo nhận thư gốc `body-mime` từ Mailgun và tự xác minh chữ ký số DKIM (`rsa-sha256` qua khóa công khai DNS) cùng trường `To`/`Cc` được ký trước khi ánh xạ sang chủ tài khoản (email chính đã xác nhận hoặc email phụ `user_emails`), kết hợp bảng `inbound_emails` chống trùng idempotent (BR09.10, BR09.11).
- **Xử lý cuộc họp bằng AI (UC08.02–UC08.04):** Job `ProcessMeeting` tách xử lý chép lời từng đoạn âm thanh WebM và sinh biên bản JSON schema bằng Gemini ra khỏi HTTP request, lưu dần từng phần để phục hồi khi lỗi và tự xóa tệp âm thanh sau khi hoàn tất (BR08.06).
- **Lập và duyệt Timesheet tuần (UC07.04):** Khóa thao tác ghi/sửa/xóa giờ theo trạng thái tuần (`submitted`/`approved`) ngay trong `TimeEntryService::checkUnlocked`, đồng thời tự dừng đồng hồ bấm giờ nếu đang chạy trong tuần sắp nộp (BR07.02, BR07.05).

## 2.5. Thiết kế route và endpoint

Hệ thống có tổng cộng **231 route** (đo thực tế bằng `php artisan route:list --json` ngày 2026-12-03, bao gồm các route xác thực, 15 tệp module trong `routes/modules/`, `routes/ai.php` cho MCP/Passport và route hệ thống). Trang gốc `/` chuyển hướng tới `/my-tasks` (khách chưa đăng nhập chuyển về `/login`). Chuẩn mã lỗi thống nhất: `401`/`403` cho xác thực và phân quyền, `404` không tồn tại, `409` xung đột phiên bản/dữ liệu, `419` hết hạn CSRF, `422` dữ liệu không hợp lệ, `429` vượt giới hạn tốc độ.

**Bảng 2.16. Tổng hợp nhóm route và endpoint chính**

| Nhóm / Tệp route | Phương thức & Đường dẫn tiêu biểu | Mô tả | Quyền |
| --- | --- | --- | --- |
| **Xác thực (`routes/auth.php`)** | `GET/POST /register`, `/login`, `/login/check`, `/logout`, `/forgot-password`, `/reset-password/{token}`, `/first-password` | Đăng ký (tắt trả 404), đăng nhập hai bước, đặt lại mật khẩu, bắt đặt mật khẩu lần đầu | Khách / Người dùng |
| **Tài khoản & Cài đặt (`account.php`)** | `GET/PATCH /profile`, `/settings/{account,display,schedule,navigation}`, `PUT /settings/password`, `PUT /settings/away`, `POST /settings/logout-others` | Hồ sơ, mật khẩu, hiển thị, giờ làm việc + nghỉ trưa, thanh bên, Out of office | Người dùng |
| | `POST/DELETE /settings/emails/*`, `GET /settings/emails/{userEmail}/verify` (signed); `GET/DELETE /settings/apps/*` | Quản lý tối đa 5 email phụ xác minh 24 giờ; quản lý ứng dụng MCP đã kết nối | Người dùng |
| **Việc & Inbox (`tasks.php`)** | `GET /inbox`, `/inbox/peek`; `PATCH /inbox/notifications/{notification}`; `POST /inbox/notifications/{what}` | Hộp thông báo Inbox, thăm dò thông báo trình duyệt, đọc/Bookmark/Archive | Người dùng |
| | `POST /tasks`, `GET /tasks/done`, `GET/PATCH/DELETE /tasks/{task}`, `PATCH /tasks/dates`, `POST /tasks/{task}/duplicate`, `PATCH /tasks/{task}/{status,parent}` | CRUD việc, phân trang việc xong, dời ngày hàng loạt, nhân bản, hoàn thành, việc con | Policy việc |
| | `POST/DELETE /tasks/{task}/dependencies/*`, `POST/DELETE /tasks/{task}/collaborators/*` | Nối/gỡ phụ thuộc FS; thêm/bỏ collaborator hoặc tự Join/Leave | Biên tập / Bình luận+ |
| **Tổ chức việc (`organize.php`, `search.php`)** | `GET /my-tasks`, `POST/PATCH/DELETE /views/*`, `PUT /views/order`, `POST /embeds/check`, `POST /tasks/export` | My tasks, quản lý tab view, kiểm tra link Embed, xuất CSV | Người dùng / Biên tập |
| | `POST/PATCH/DELETE /fields/*`, `/fields/{field}/options/*`, `PUT /fields/{field}/access`, `PUT /projects/{project}/columns/{key}/access`, `POST/DELETE /field-templates/*` | Quản lý field (6 kiểu), option/section, Field access, mẫu thuộc tính | Biên tập / Chủ dự án |
| | `GET /search`, `GET /search/results` | Tìm nhanh thanh trên và trang kết quả tìm kiếm mở rộng | Người dùng |
| **Dự án & Trao đổi (`projects.php`)** | `GET/POST /projects`, `GET /projects/new`, `GET/PATCH/DELETE /projects/{project}`, `PATCH /projects/{project}/{star,description}`, `GET /projects/{project}/{workload,baseline,contribution/export}` | Danh sách, Template gallery, chi tiết dự án, Workload, Gantt Baseline, minh chứng Contribution | Policy dự án |
| | `POST /projects/{project}/status-drafts`, `GET/PATCH/DELETE /status-drafts/{draft}`, `POST/PUT/DELETE /status-drafts/{draft}/highlights/*`, `POST /status-drafts/{draft}/post`, `DELETE /status-updates/{update}`, `PATCH /projects/{project}/status-reminder` | Soạn nháp, quản lý mục nổi bật, đăng/xóa bài cập nhật trạng thái và nhắc thứ Sáu | Biên tập+ |
| | `GET/PATCH/DELETE /projects/{project}/members/*`, `PUT /projects/{project}/owner`, `DELETE /projects/{project}/membership`, `POST/DELETE /projects/{project}/invitations/*`, `POST /projects/{project}/invite-link`, `GET/POST /invitations/{token}` | Thành viên, chuyển chủ, rời dự án, mời email/link và trang nhận lời mời | Chủ dự án / Khách |
| | `POST /projects/{project}/import`, `/import/confirm`; `POST/DELETE /projects/{project}/template`, `/project-templates/{template}` | Import CSV xem trước/xác nhận; lưu và xóa mẫu dự án | Biên tập+ / Thành viên |
| | `GET/POST /tasks/{task}/comments`, `PATCH/DELETE /comments/{comment}`, `GET/POST /projects/{project}/messages`, `DELETE /messages/{message}`, `POST /messages/{message}/comments`, `GET/POST /pages/{page}/comments`, `POST /pages/{page}/threads/{thread}/resolve` | Bình luận việc, Messages và bình luận gắn chữ có Resolve trên Page | Bình luận+ / Biên tập+ |
| **Tài liệu (`documents.php`)** | `GET/POST /documents`, `POST/DELETE /tasks/{task}/attachments/*`, `POST /pages/{page}/attachments`, `GET/PATCH/DELETE /attachments/{attachment}`, `POST /attachments/{attachment}/move`, `POST/PUT /doc-categories` | Documents, tải lên/xem/chuyển tệp & link, quản lý Category | Người dùng / Biên tập+ |
| | `POST /pages`, `GET/PATCH/DELETE /pages/{page}`, `GET /pages/{page}/view`, `POST /pages/{page}/{duplicate,move,editing}` | Tạo, soạn, xem chia sẻ chỉ đọc, nhân bản, chuyển nơi và heartbeat đang sửa Page | Người dùng / Biên tập+ |
| | `POST /mcp-uploads/{token}` (ngoài `web`, `throttle:mcp-upload`) | Tải tệp dùng một lần do tool MCP `create_upload_link` cấp | Token ký 1 lần |
| **Lập kế hoạch (`planner.php`)** | `GET /planner`, `GET /schedule`, `GET/POST/PATCH/DELETE /time-blocks/*` | Planner, Schedule (Day/Week/Month) và CRUD khối giờ | Người dùng / Chủ khối |
| | `POST /settings/plan-calendar`, `GET /ical/{user}/{token}.ics` (ngoài `web`, 60/phút) | Tạo/reset và xuất lịch kế hoạch iCal một chiều | Người dùng / Token iCal |
| **Chi phí (`time.php`)** | `GET/POST /tasks/{task}/time`, `PATCH/DELETE /time/{entry}`, `GET/POST /projects/{project}/time`, `GET /time/daily`, `GET/POST/DELETE /timer`, `/tasks/{task}/timer` | Ghi giờ việc & General work, tổng hợp ngày/dự án, đồng hồ bấm giờ | Biên tập+ / Chủ dự án |
| | `GET/PUT /projects/{project}/budget`; `GET /timesheets`, `/timesheets/export`, `PUT /timesheets/settings`, `GET/POST/DELETE /timesheets/{week}`, `/timesheets/{week}/{rows,review,copy,clear}` | Ngân sách, đơn giá; lưới Timesheet tuần, nộp/thu hồi/duyệt/từ chối và xuất CSV | Chủ dự án / Người duyệt |
| **Cuộc họp (`meetings.php`)** | `GET /meetings`, `GET/PATCH/DELETE /meetings/{meeting}`, `POST /meetings/{meeting}/{regenerate,suggestions}`, `DELETE /meetings/{meeting}/suggestions/{suggestion}` | Kho biên bản AI, viết lại biên bản, duyệt/bỏ việc gợi ý | Policy meeting |
| | `POST /meetings/record`, `/meetings/{meeting}/{parts,chunks,finish}` | Luồng tự ghi âm WebM phân đoạn trên trình duyệt | Người dùng / Biên tập+ |
| | `POST /meetings/schedule`, `POST /meetings/upcoming`, `PATCH/DELETE /meetings/upcoming/{projectMeeting}`, `POST /meetings/upcoming/{projectMeeting}/cancel` | Lên lịch Google Meet cho dự án, gắn/sửa/hủy cuộc họp sắp tới | Biên tập+ / Người lên lịch |
| **Tích hợp (`calendars.php`, `google.php`, `email.php`)** | `GET/POST/PATCH/DELETE /calendar-sources/*`, `GET /calendar-sources/google`, `POST /calendar-sources/{source}/{google,sync}`, `POST /calendar-events/{event}/convert`, `PATCH /calendar-events/{event}` | Quản lý nguồn `.ics`/Google, đồng bộ, chuyển thành việc, ẩn sự kiện | Chủ nguồn |
| | `GET /google/{connect,callback,drive-token}`, `POST /google/calendar-push`, `DELETE /google` | Kết nối Google OAuth, cấp token Google Picker, bật/tắt ghi hạn, ngắt kết nối | Người dùng |
| | `GET/POST /settings/inbox-address`, `POST /webhooks/inbound-email`, `POST /webhooks/inbound-email/mime` (ngoài `web`) | Địa chỉ nhận email và webhook Mailgun (xác thực chữ ký + DKIM) | Người dùng / Mailgun |
| **MCP (`routes/ai.php` + Passport)** | `POST /oauth/register`, `POST/GET /mcp`, `GET/POST /oauth/*`, `GET /.well-known/*` | Đăng ký động client, luồng OAuth 2.0 và endpoint MCP (`auth:api`, `mcp:use`, 120/phút) | Ứng dụng MCP |
| **Thông báo & Lịch sử (`notifications.php`, `history.php`)** | `GET /dashboard`, `GET/PATCH /settings/notifications`, `POST /settings/notifications/test` | Dữ liệu Dashboard và cài đặt thông báo | Người dùng |
| | `POST /undo/{batch}`, `POST /audit-logs/{log}/restore`, `GET /{tasks,pages}/{id}/history`, `GET /projects/{project}/activity`, `GET /trash`, `POST /trash/{type}/{id}/restore` | Hoàn tác theo lô, khôi phục giá trị/phiên bản, Activity dự án và Trash | Policy tương ứng |
| **Quản trị (`admin.php`)** | `GET/POST/PATCH /admin/users/*`, `PUT /admin/users/{user}/reviewer`, `PUT /admin/projects/{project}/owner`, `GET /admin/audit-logs` | Quản lý/cấp/khóa tài khoản, chỉ định người duyệt timesheet, chuyển chủ dự án khóa, Audit log siêu dữ liệu | Quản trị viên |

## 2.6. Thiết kế UI/UX

### 2.6.1. Sơ đồ điều hướng và danh sách màn hình

![Hình 2.6. Sơ đồ điều hướng (sitemap)](tai-nguyen/chuong-2/so-do-dieu-huong.png)

*Hình 2.6. Sơ đồ điều hướng (sitemap)*

*Nguồn: Nhóm tự vẽ bằng Python dạng cây site map (`tools/so-do/ve_so_do.py`).*

**Bảng 2.17. Danh sách màn hình chính**

| Màn hình | Mục đích |
| --- | --- |
| Đăng nhập, Đăng ký, Quên mật khẩu, Đặt mật khẩu lần đầu | Vào hệ thống, khôi phục truy cập và đổi mật khẩu cấp lần đầu (`/first-password`) |
| Thanh bên (mọi màn hình) | Điều hướng Inbox, My tasks, Planner, Schedule, Projects, Timesheets (tùy chỉnh ẩn/hiện, thứ tự ở Settings › Navigation; không hiện số đếm); mục Starred liệt kê dự án gắn sao; cuối thanh là menu avatar (Set out of office, Admin console cho quản trị viên, Settings, Keyboard shortcuts, Log out); thu gọn thành cột icon |
| Thanh trên (mọi màn hình) | Nút `+ Create` (Task, Project, Page, Message, Calendar link, Invite); ô tìm kiếm nhanh (mở danh sách gợi ý và dẫn sang `/search/results`); nút ngăn "Schedule day panel" (440px, ẩn trên trang Schedule); nút ngăn Calendars (440px, liệt kê sự kiện theo nguồn, Sync all, Convert/Hide); nút Trash |
| Thẻ nổi góc dưới phải (Dock) | Hiển thị thẻ việc đang tới giờ của Schedule (vòng tiến độ, đếm ngược, nút Mark complete), thẻ đồng hồ bấm giờ đang chạy (Timer) và cửa sổ soạn Message nổi (Draft message) |
| Inbox | Hộp thông báo 4 tab (Activity, Bookmarks, Archive, @Mentioned), nhóm thời gian, lọc theo Unread/loại, Bookmark, Archive, Mark all as read / Archive all |
| My tasks (màn hình mở đầu `/`) | Gom việc mình phụ trách ở mọi dự án và việc cá nhân qua các tab List, Board, Calendar, Dashboard, Documents, Meetings và Page ghim; sửa nhanh trong dòng, chọn nhiều việc sửa hàng loạt, cột Planned, Estimate, Actual time |
| Planner (`/planner`) | Bảng cột ngày (From previous days + 15 cột ngày cuộn mở rộng tự động): đầu cột hiện `Planned / Available` (đã trừ giờ nghỉ trưa), thân cột tách 3 phần chưa có giờ / có giờ / hạn; khay Unscheduled bên phải |
| Schedule (`/schedule`) | Lưới FullCalendar 3 chế độ Day / Week / Month (nhớ chế độ), dải giờ làm việc + giờ nghỉ trưa, việc `planned_on` tự chảy lên lưới, huy hiệu hạn ⚑ ở đầu ngày, huy hiệu chồng giờ/quá hạn/khối lỡ, khay Unscheduled kèm mục From previous days |
| Danh sách dự án (`/projects`) & Template gallery (`/projects/new`) | Tìm, lọc, sắp xếp và gắn sao dự án; trang tạo dự án toàn màn hình chọn Blank project (chọn view), Your templates (kèm xem trước việc/ngày) hoặc Import CSV |
| Chi tiết dự án (`/projects/{id}`) | Bộ tab đầy đủ: Overview, List (mặc định), Board, Gantt (Baseline + đường găng), Calendar, Workload, Dashboard, Documents, Messages, Meetings, Timesheets, Embed và Page ghim; nút Share, nút Activity, thanh Save view khi có thay đổi nháp |
| Chi tiết việc (Panel phải / toàn trang) | Mark complete, menu `…` (Milestone, Duplicate, Convert to subtask, Delete), hộp Members (Collaborators), người phụ trách, bộ chọn ngày chung (`+ Start date`, giờ 24h, Repeats), dự án + section, phụ thuộc, Estimated / Actual time + Start timer, Planned (chọn ngày/giờ không cần kéo), các field tùy chỉnh, mô tả Tiptap + KaTeX, việc con, tệp/link + Google Drive Picker, tab Comments và History |
| Trang soạn Status update (`/status-drafts/{id}`) | Soạn bài cập nhật trạng thái toàn màn hình, tự lưu nháp, chọn người cùng soạn, thêm mục nổi bật ảnh chụp số liệu và đăng bài |
| Timesheets (`/timesheets`) | Hai tab: My timesheet (lưới tuần T2–CN, Show weekends, Copy tasks, Clear, Submit, Export CSV) và Time review (thẻ từng người cho Chủ dự án / người duyệt chỉ định, lọc, Approve/Reject/Submit on behalf) |
| Meetings (`/meetings` & tab Meetings) | Danh sách Upcoming (Join, Record, Add to project / Schedule meeting) và kho biên bản AI (xem biên bản, bản chép lời, viết lại biên bản, duyệt việc gợi ý Add / Add all / Dismiss) |
| Documents & Page | Kho tài liệu dạng thẻ/danh sách có lọc Category, tải tệp/Google Drive/tệp `.md`; trình soạn thảo Page toàn khung kèm Outline, KaTeX, bình luận gắn chữ, cảnh báo đang sửa, Version history và hộp giải quyết xung đột 409 |
| Dashboard & Bản minh chứng Contribution | Thẻ chỉ số, biểu đồ SVG/CSS (bấm số mở danh sách việc gốc), khối Time/Budget/Cost (khi bật), bảng Contribution và trang in minh chứng PDF/CSV |
| Trash & Trang nhận lời mời | Trash cá nhân giữ 30 ngày (tìm, lọc theo nơi, xem panel chỉ đọc, Restore); trang `/invitations/{token}` xác nhận tham gia dự án |
| Cài đặt (Settings — 8 tab) | Profile (tên, About me, Out of office), Notifications (Browser, Email, Do not disturb, Timesheet reminder), Email forwarding (địa chỉ chung `x@`, bảng email đã xác minh, địa chỉ có mã), Account (đổi mật khẩu, email phụ Manage emails, đăng xuất nơi khác), Display (theme Light/Dark/System, ngày đầu tuần, toast, compact, số dòng), Schedule (giờ làm việc từng ngày, giờ nghỉ trưa, link iCal lịch kế hoạch), Navigation (tùy chỉnh thanh bên), Integrations (Google OAuth, Show my due dates, Google Drive, nguồn lịch `.ics`/Google, ứng dụng MCP đã kết nối) |
| Quản trị (`/admin/users`, `/admin/audit-logs`) | Cấp/khóa/mở khóa tài khoản, chỉ định Timesheet reviewer, chuyển chủ dự án khóa; xem Audit log chỉ siêu dữ liệu có lọc và phân trang |
| Trang lỗi 403, 404, 419, 500, 503 | Giao diện báo lỗi thân thiện, không lộ chi tiết kỹ thuật |

### 2.6.2. Wireframe và giải thích quyết định thiết kế

Wireframe màn hình Schedule chế độ Day (hiện giờ định dạng 24h; ngày ví dụ có 2 giờ tiết học `.ics`, dải giờ nghỉ trưa 12:00–13:00 và 2 giờ khối làm việc; thẻ việc đang làm nằm ở dock góc dưới phải; khay Unscheduled mở bên phải):

```text
┌───────────┬──────────────────────────────────────────────────────┐
│ ‹‹        │ [+ Create] [Tìm kiếm]            [Schedule][Lịch][🗑] │
│ Inbox     ├──────────────────────────────┬───────────────────────┤
│ My tasks  │ Schedule [Day|Week|Month] ☀  │ Unscheduled (2) [Lọc] │
│ Planner   │ ⚑ 1 hạn hôm nay              ├───────────────────────┤
│ Schedule  ├──────────────────────────────┤ ▸ From previous (1)   │
│ Projects  │ 08:00 ┤▒ Tiết CSDL (bận)    ▒│ ┌───────────────────┐ │
│ Timesheets│ 09:00 ┤▒ (nguồn .ics)       ▒│ │ Báo cáo chương 2  │ │
│           │ 10:00 ┤┌────────────────────┐│ │ WDG · hạn 24/10   │ │
│ Starred   │ 11:00 ┤│ Viết chương 2 (2h) ││ └───────────────────┘ │
│  ● WDG    │ 12:00 ┤┄┄ Nghỉ trưa (1h) ┄┄┄│ ┌───────────────────┐ │
│  ● DBL    │ 13:00 ┤                      │ │ Nộp bài lab 3     │ │
│           │ 14:00 ┤                      │ └───────────────────┘ │
│ (avatar)  │              ┌───────────────┴─────────────────────┐ │
│           │              │ ◔ Viết chương 2 · còn 0:42 · [✓]    │ │
└───────────┴──────────────┴─────────────────────────────────────┘ │
```

*Hình 2.7. Wireframe màn hình Schedule (chế độ Day)*

*Nguồn: Nhóm tự vẽ.*

Wireframe trang Planner (mỗi ngày một cột; giờ làm việc 08:00–17:00 trừ 1 giờ nghỉ trưa = 8 giờ Available; tất cả khung giờ dùng định dạng 24h):

```text
┌───────────┬─────────────────────────────────────────────────────────────────────────────────────┐
│ ‹‹        │ [+ Create] [Tìm kiếm]                                         [Schedule][Lịch][🗑]  │
│ Inbox     ├─────────────────────────────────────────────────────────────────────────────────────┤
│ My tasks  │ Planner   [Unscheduled (2)]                                            cuộn ngang ▸ │
│ Planner   ├───────────────┬─────────────────────────────┬──────────────────────────┬────────────┤
│ Schedule  │ From previous │ ☀ Mon 09/11                 │ Tomorrow 10/11           │ Wed 11/11  │
│ Projects  │ days       1h │ 5h 15m / 8h                 │ – / 8h                   │ – / 8h     │
│ Timesheets│ ────────────  │ ▬▬▬▬▬▬▬▬▬▬▬▬▬────────       │ ──────────────────────   │            │
│           │ ☐ Lab 2 (lỡ)  │ ── chưa có giờ ──           │ ── chưa có giờ ──        │            │
│ Starred   │   1h          │ ☐ Ôn thi CSDL       1h 15m  │ No tasks                 │            │
│  ● WDG    │               │ + Add                       │ + Add                    │            │
│  ● DBL    │               │ ── có giờ ──                │ ── có giờ ──             │            │
│           │               │ 08:00 ▒ Tiết CSDL (bận) 2h  │                          │            │
│           │               │ 14:00 ☐ Viết chương 2   2h  │                          │            │
│           │               │ ── hạn ──                   │ ── hạn ──                │            │
│ (avatar)  │               │ ⚑ Nộp bài lab 3             │                          │            │
└───────────┴───────────────┴─────────────────────────────┴──────────────────────────┴────────────┘
```

*Hình 2.8. Wireframe màn hình Planner*

*Nguồn: Nhóm tự vẽ. Ảnh chụp màn hình giao diện thực tế: `[Chờ bổ sung ảnh chụp màn hình]`.*

Các quyết định thiết kế UI/UX chính:

- **My tasks làm màn hình mở đầu, tách riêng Planner và Schedule:** Người dùng vào thẳng danh sách việc cần xử lý (`/my-tasks`), đồng thời chuyển nhanh sang Planner (phân bổ theo ngày và sức chứa) hoặc Schedule (xếp khối giờ chi tiết bằng FullCalendar, chỉ nạp thư viện ở trang này).
- **Nhất quán giờ 24h và bộ chọn ngày tự làm:** Toàn bộ giao diện dùng định dạng 24h (`HH:mm`), không trộn AM/PM; mọi ô nhập ngày dùng một bộ chọn ngày thống nhất (`+ Start date`, giờ bước 30 phút, Repeats) thay cho `<input type="date">` lệch chuẩn giữa các trình duyệt.
- **Thẻ dock góc dưới phải thay cho thanh việc đang làm trên thanh trên:** Giúp thanh trên gọn gàng, đồng thời đặt cạnh nhau thẻ việc đang tới giờ của Schedule, đồng hồ bấm giờ (Timer) và cửa sổ soạn Message nổi mà không làm chật tiêu đề trang.
- **Gom thao tác về ngữ cảnh thực:** Panel chi tiết việc mở bên phải không mất danh sách phía sau; cột Attachments, Documents, Overview, Gantt, Workload, Timesheets, Meetings bám sát bố cục thực tế của Asana để người dùng làm quen nhanh.
- **Hệ thống giao diện Light / Dark / System:** Token màu, bo góc và font **Atkinson Hyperlegible Next** tập trung tại `resources/css/app.css` bằng biến CSS; hỗ trợ cả chế độ sáng, tối và tự theo hệ điều hành (`localStorage` khóa `kairo.theme`), độ tương phản chữ thường đạt tối thiểu 4,5:1 (kiểm tự động bằng axe).

### 2.6.3. Responsive, trạng thái loading/lỗi/rỗng và accessibility

- **Responsive (`NFR09`):** Bản hiện tại hỗ trợ desktop và màn hình hẹp dưới 768px: thanh bên chuyển thành menu ngăn `☰`, panel chi tiết việc mở toàn màn hình, thanh tab dự án xuống dòng gọn, Planner hiển thị gọn các cột ngày, và các chế độ nhiều cột (Gantt, Board, Calendar, Workload, Timesheets, Admin) cho phép cuộn ngang không vỡ bố cục.
- **Loading và chống thao tác trùng:** Nút đồng bộ lịch, nút nộp/duyệt timesheet và nút gửi biểu mẫu vô hiệu hóa khi đang xử lý; các tác vụ nặng như AI viết biên bản hiển thị trạng thái `processing` rõ ràng và cập nhật qua hàng đợi.
- **Thông báo lỗi rõ ràng, an toàn:** Lỗi dữ liệu hiện ngay cạnh trường nhập; lỗi đồng bộ nguồn lịch chỉ hiện tên máy chủ kèm giữ lại sự kiện cũ; kéo thả khối giờ vi phạm hạn tự hoàn vị trí và báo lý do; xung đột sửa Page (409) dừng tự lưu và đưa 3 phương án xử lý không làm mất nội dung đang soạn.
- **Trạng thái rỗng có hướng dẫn:** Mọi màn hình trống (Inbox, Unscheduled, Planner, nguồn lịch, dự án chưa có việc/message/meeting, Timesheets khi chưa bật Time tracking) đều có thông điệp rõ ràng kèm nút hành động tiếp theo.
- **Accessibility:** Đầy đủ nhãn form, điều hướng và thao tác bàn phím (phím tắt theo BR03.07), xếp việc vào giờ không cần kéo thả thông qua dòng Planned trong panel chi tiết; không chỉ dùng màu sắc để phân biệt trạng thái (kèm biểu tượng đồng hồ cát cho việc bị chặn, hình thoi cho mốc, huy hiệu chữ cho At risk/Overdue/Missed/After due); biểu đồ Dashboard kèm bảng dữ liệu ẩn cho trình đọc màn hình và được kiểm thử tự động tiêu chuẩn WCAG A/AA bằng Playwright + axe.
