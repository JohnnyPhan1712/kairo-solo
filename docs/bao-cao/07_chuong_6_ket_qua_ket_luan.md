# Chương 6. Kết quả và kết luận

## 6.1. Kết quả đạt được

Đối chiếu toàn bộ 10 mục tiêu cụ thể đã đặt ra tại mục 1.5.2 (Chương 1) với sản phẩm hiện thực thực tế tính đến tháng 12/2026:

**Bảng 6.1. Mức độ đáp ứng mục tiêu và yêu cầu**

| # | Mục tiêu / Yêu cầu (Mục 1.5.2) | Mức độ đáp ứng | Minh chứng thực tế |
| --- | --- | --- | --- |
| 1 | Xác thực và phân quyền hai cấp (2 vai trò hệ thống, 4 vai trò dự án gồm Bình luận) | **Đạt đầy đủ** | 13 Policy (`app/Policies/`), 5 Middleware (`EnsureAccountActive`, `EnsureUserIsAdmin`, `NoStoreHtml`, `SettingsPage`, `SetLocale`), `RouteAccessTest`, `CommenterTest` |
| 2 | Quản lý việc, dự án, cộng tác, 6 kiểu field, Field access, đa view (List, Board, Gantt kéo thả 2 chiều, Calendar, Overview, Workload, Dashboard, Documents, Messages, Embed), Page Tiptap nâng cao + KaTeX + Version History | **Đạt đầy đủ** | Nhóm phân hệ Lõi & Tài liệu (phân hệ 02–05, 09–10), **39 bảng CSDL**, `FieldAccessTest`, `PeopleFieldTest`, `PageConflictTest`, `StatusDraftTest`, `WorkloadTest`, `BaselineTest`, `CsvImportMoreTest`, `TemplateTasksTest` |
| 3 | Lập kế hoạch theo ngày (Planner, Planned/Available trừ giờ nghỉ trưa) và theo giờ (Schedule 24h FullCalendar, xử lý khối lỡ, Your day) | **Đạt đầy đủ** | Phân hệ 06 (Lập kế hoạch cá nhân), `PlannerController`, `TimeBlockController`, `PlannerService`, `DayReviewService`, `ScheduleTest`, `PlanningTest`, `DayReviewTest` |
| 4 | Theo dõi thời gian và chi phí (Time entries, Timer chạy nền, Budget tiền/giờ, đơn giá, cảnh báo, Timesheets tuần và luồng duyệt) | **Đạt đầy đủ** | Phân hệ 07 (Thời gian và chi phí), 6 bảng (`time_entries`, `timers`, `project_budgets`, `project_rates`, `timesheet_submissions`, `timesheet_rows`), bộ test `tests/Feature/Time/` |
| 5 | Quản lý cuộc họp thông minh (AI Meetings: Google Meet transcripts, tự ghi âm WebM, biên bản & gợi ý việc Gemini, Schedule meeting cho dự án) | **Đạt đầy đủ** | Phân hệ 11 (Cuộc họp), bảng `meetings` & `project_meetings`, job `ProcessMeeting`, lệnh `meet:import`/`meetings:close-stale`/`meetings:sync-planned`, bộ test `tests/Feature/Meetings/` |
| 6 | Tích hợp lịch `.ics`, Google Calendar 2 chiều, link iCal kế hoạch, Email-to-Task (tự kiểm DKIM RFC 6376 + email phụ) và Google Drive Picker | **Đạt đầy đủ** | Phân hệ 13 (Tích hợp và nhập xuất), `IcsSyncService`, `GoogleCalendarService`, `GoogleCalendarPushService`, `App\Support\MailAuth`, `PlanFeedController`, bộ test `Calendars/`, `Email/`, `MailAuthTest`, `GoogleDriveTest` |
| 7 | Máy chủ MCP (OAuth 2.0 Passport) cho trợ lý AI với **47 tool**, **4 prompt**, xác nhận 2 bước, đọc link đa phương thức và tải tệp dùng một lần | **Đạt đầy đủ** | Phân hệ 14 (MCP Server), `routes/ai.php`, `app/Mcp/` (47 tool + 4 prompt), `McpUploadController`, bộ test `tests/Feature/Mcp/` |
| 8 | Luồng nghiệp vụ chính xuyên suốt nhiều bước từ nguồn ngoài → My tasks → Planner → Schedule → thực hiện/ghi giờ → hoàn thành | **Đạt đầy đủ** | Kết nối xuyên suốt **16 phân hệ**, kiểm chứng qua PHPUnit tích hợp và **49 kịch bản Playwright E2E** (Desktop & Mobile) |
| 9 | Thông báo đa kênh (Inbox, trình duyệt, email 4 mốc, Your day, email gom 2 giờ, Do not disturb), Đồng bộ trực tiếp 3 tầng và Dashboard kèm bảng Contribution | **Đạt đầy đủ** | Phân hệ 08 & 12, `SendNotifications`, `ReminderService`, `DigestService`, `SyncService`, `MyTasksService::dashboard`, bộ test `Notifications/` & `DashboardAndContributionTest` |
| 10 | Audit Trail, Undo (toast 10s, `Ctrl+Z` 60s), History, Activity, Trash 30 ngày, bảo mật Web, kiểm thử tự động và triển khai trực tuyến | **Đạt đầy đủ** | Phân hệ 15–16, `AuditService` & trait `Auditable`, **889/889 test PHPUnit** (**7.122 assertions**), **49/49 E2E Playwright** (0 lỗi axe WCAG A/AA), Larastan mức 5 (0 lỗi), Pint đạt chuẩn, vận hành tại `https://kairo-mail.tech` |

## 6.2. So sánh với các hệ thống tương tự

Đối chiếu sản phẩm hoàn thiện của Kairo với ba đại diện cốt lõi nhất từ 3 nhóm khảo sát ở Mục 1.3 (**Asana**, **Super Productivity**, **Notion**), đồng thời liên hệ với nhóm công cụ dự án/cá nhân còn lại (**Trello**, **Jira**, **Odoo**, **Todoist**):

**Bảng 6.2. So sánh Kairo với các hệ thống tiêu biểu sau khi hoàn thiện**

| Tiêu chí | Kairo (Đề tài) | Asana (Free / trả phí) | Super Productivity | Notion |
| --- | --- | --- | --- | --- |
| **Quản lý dự án & phân quyền** | 4 vai trò (Owner, Editor, Commenter, Viewer), Field access, Overview, Status update, Workload | Đầy đủ (nhiều tính năng như Field access, Workload, Gantt, Timesheets nằm ở gói trả phí) | Rất cơ bản (thuần việc cá nhân, không phân quyền nhóm) | Tự lắp ghép bằng Database kéo thả, tốn công thiết lập và khó ép quy tắc chặt |
| **Lập kế hoạch ngày & Time-blocking** | Tích hợp trực tiếp Planner (Planned/Available trừ nghỉ trưa) và lưới 24h Schedule, chặn xếp sau hạn | Không có time-blocking gốc (phải gắn ứng dụng lịch thứ ba) | Rất mạnh (Planner + Schedule + Repeat), nhưng thiếu phân quyền nhóm | Cần tự dựng hoặc dùng ứng dụng lịch rời (Notion Calendar) |
| **Soạn thảo tài liệu (Page)** | Tiptap tích hợp sẵn (Callout, bảng đổi cỡ/kéo thả/tô màu, bố cục 2–3 cột, KaTeX, Version history, khóa 409) | Ghi chú/Overview cơ bản | Không có | Rất mạnh (cá nhân hóa cực sâu theo mô hình no-code kéo thả) |
| **Nhập `.ics` & chuyển thành việc** | Có (phân loại nguồn Event/Task, chống SSRF, mở rộng RRULE) **và** đồng bộ 2 chiều Google Calendar | Chỉ đồng bộ một chiều cơ bản, không chuyển sự kiện `.ics` (Moodle) thành việc theo nguồn | Có nhập `.ics` và chuyển sự kiện thành việc | Không có gốc |
| **Email-to-Task** | Có cả địa chỉ chung `x@`/`x+p{id}@` tự kiểm DKIM (RFC 6376) + email phụ lẫn địa chỉ có mã cho auto-forward | Có (`x@mail.asana.com` theo email xác minh) | Không có | Không có gốc |
| **Thời gian, Budget & Timesheets** | Đầy đủ: ghi giờ, Timer nền, Budget tiền/giờ, đơn giá, cảnh báo, Timesheets tuần có duyệt | Có ở gói doanh nghiệp trả phí | Chỉ ghi giờ cá nhân, không có Budget/duyệt nhóm | Phải tự dựng bảng tính thủ công, không có luồng khóa duyệt |
| **Cuộc họp AI & Trợ lý AI (MCP)** | Nhập bản chép lời Meet, tự ghi âm WebM, biên bản & gợi ý việc Gemini, MCP OAuth 2.0 (47 tool) | AI Studio trả phí + MCP server | Không có | Notion AI trả phí + MCP |
| **Minh bạch nhóm & Khôi phục** | Audit Trail chỉ thêm, Undo theo lô 60 giây, History khôi phục từng trường, Trash 30 ngày, bảng Contribution xuất PDF/CSV cho cả cựu thành viên | Có lịch sử hoạt động, không có bảng Contribution xuất minh chứng đóng góp theo nhật ký | Không có Audit Trail nhóm | Có lịch sử trang, không có Audit Trail/Contribution nghiệp vụ |
| **Tự chủ triển khai (Self-hosted)** | PHP 8.4 / Laravel 13 / MySQL 8, chạy gọn trên 1 VM Azure | SaaS đóng, phụ thuộc gói thuê bao | Mã nguồn mở, chạy cục bộ / đồng bộ cá nhân | SaaS đóng, phụ thuộc gói thuê bao |

So với bốn hệ thống còn lại trong khảo sát: Kairo giữ được sự trực quan dễ làm quen của **Trello** và **Todoist**, nhưng vượt trội về chiều sâu nghiệp vụ (Gantt, Workload, phân quyền 4 vai trò, Budget/Timesheets) mà không đòi hỏi cấu hình kỹ thuật nặng như **Jira** hay kiến trúc ERP đồ sộ như **Odoo**.

## 6.3. Ưu điểm

- **Khép kín trọn vẹn chuỗi quy trình:** Giải quyết trực tiếp khoảng trống khảo sát ở Chương 1 bằng cách nối liền tiếp nhận đa nguồn (`.ics`, Google Calendar, Email DKIM, AI Meetings, CSV, MCP) với quản trị dự án nhóm và lập kế hoạch theo khung giờ trong cùng một không gian.
- **Tách bạch rõ ràng dữ liệu thời gian và chi phí:** Phân định rành mạch 4 lớp dữ liệu (hạn chót `due_at`, ngày kế hoạch `planned_on`, khối giờ dự kiến `time_blocks`, giờ thực làm `time_entries`), tránh xung đột trạng thái và hỗ trợ phân tích Planned/Available lẫn Estimated/Actual/Budget chính xác.
- **Bảo mật thực chất, kiểm chứng bằng kiểm thử đối nghịch:** Áp dụng Policy máy chủ toàn diện, tự xác minh chữ ký mật mã DKIM RFC 6376 trên thư gốc thay vì tin header trung gian, chống SSRF có ghim IP, lọc MIME thực bằng `finfo`, bảo vệ dữ liệu tiền tệ riêng cho Chủ dự án và kiểm chứng bằng **889 bài PHPUnit** (gồm `MailAuthTest`, `BudgetTest`, `AuditAdversarialTest`).
- **Tính minh bạch, đồng bộ tức thì và an toàn dữ liệu cao cho nhóm đồ án:** Mọi thao tác xóa bắt buộc qua lô `AuditService::batch()` đi kèm Undo (`Ctrl+Z` 60 giây), Trash 30 ngày, History khôi phục từng trường/phiên bản Page, cơ chế Đồng bộ trực tiếp 3 tầng (`sync_stamps` + `BroadcastChannel`), khóa lạc quan 409 chống ghi đè và báo cáo Contribution bảo toàn cả cựu thành viên.
- **Kỷ luật đặc tả sống và chất lượng mã:** 16 phân hệ đặc tả được ràng buộc tự động với mã nguồn qua `NghiepVuNumberingTest`, kết hợp Pint, Larastan mức 5, 49 bài Playwright E2E + axe WCAG A/AA và CI tự động trên GitHub Actions.

## 6.4. Hạn chế

Ghi nhận khách quan các hạn chế kỹ thuật và vận hành hiện còn tồn tại:

- **Phụ thuộc cấu hình và giới hạn dịch vụ Google ở chế độ Testing:** Ứng dụng OAuth Google hiện chạy ở trạng thái Testing (tối đa 100 người dùng thử, token có thể hết hạn sau 7 ngày cần Reconnect); tính năng Google Drive Picker cần cấu hình `GOOGLE_API_KEY` và `GOOGLE_APP_ID` trên máy chủ sản phẩm; và nhận diện tiếng Việt của Google Meet Transcripts API chưa ổn định bằng tự ghi âm trên trình duyệt (Record now).
- **Hạn chế của bộ đồng bộ `.ics`:** Hiện mới kiểm tra phân giải IPv4 (`gethostbynamel`), chạy đồng bộ tuần tự trong lệnh cron (chưa tách thành job song song theo từng nguồn), và sự kiện bị dời ra ngoài cửa sổ 90 ngày tới sẽ tạm bị coi là không còn ở nguồn.
- **Giới hạn phạm vi nghiệp vụ:** Việc con hiện chỉ hỗ trợ một cấp lồng nhau (`parent_id`), chưa hỗ trợ đồng soạn thảo Page thời gian thực kiểu CRDT (hệ thống cảnh báo người đang sửa + khóa lạc quan 409 + Version History), chưa có ứng dụng di động bản địa hay chế độ ngoại tuyến (offline), và việc nhóm nhiều dự án thành Portfolio hay gắn nhãn Tags xuyên dự án chưa được xây dựng.

## 6.5. Bài học rút ra

**Về kỹ thuật và thiết kế hệ thống:**

- **Tách bạch khái niệm ngay từ lược đồ dữ liệu:** Việc tách trạng thái (`todo`/`done`) khỏi section (field hệ thống) và tách hạn chót khỏi ngày kế hoạch, khối giờ, giờ thực làm giúp toàn bộ quy tắc nghiệp vụ mạch lạc và tránh lỗi dây chuyền khi mở rộng sang Gantt, Workload và Timesheets.
- **Không đặt niềm tin vào tầng trung gian hay giao diện:** Kiểm tra thực tế cho thấy header xác thực email của bên trung gian có thể bị giả mạo; chỉ tự kiểm chữ ký mật mã (DKIM RFC 6376), ép quyền bằng Policy/ràng buộc CSDL (`owner_flag`, unique index) và kiểm thử đối nghịch mới bảo đảm an toàn.
- **Đặc tả sống đi cùng kiểm thử tự động:** Gắn tài liệu đặc tả 16 phân hệ với kịch bản kiểm tra mã tự động (`NghiepVuNumberingTest`), Larastan và bộ test chạy trên MySQL thật giúp mở rộng nhanh lên **39 bảng** và tối ưu hiệu năng chuyển tab (warm p50 còn 17,9–25,8 ms trên dự án 150 việc so với baseline 3.321 ms) mà không làm vỡ các phân hệ cũ.

**Về quản lý dự án và làm việc nhóm:**

- Thống nhất chuẩn phân chia module theo từng tệp route, controller, service và view giúp 6 thành viên làm song song trên các nhánh riêng ít xung đột gộp mã.
- Áp dụng kiểm thử tự động và phân tích tĩnh ngay trên CI trước khi gộp nhánh `main` giúp phát hiện sớm lỗi hồi quy và giảm thời gian sửa lỗi cận ngày nộp.

## 6.6. Hướng phát triển

Các hướng nâng cấp ưu tiên trong giai đoạn tiếp theo:

- **Nhãn (Tags) xuyên dự án:** Bổ sung hệ thống thẻ gắn nhãn để gom một chủ đề trải rộng trên nhiều dự án mà không phải chuyển việc làm mất giá trị field dự án cũ.
- **Tách bảng giá trị field (`task_field_values`):** Tách dần giá trị field khỏi cột JSON `tasks.field_values` (tối thiểu tách riêng cột section và bảng giá trị cá nhân theo `(task_id, user_id)`) khi cần đánh chỉ mục và báo cáo tổng hợp theo field trực tiếp trên máy chủ.
- **Tách hạn chỉ có ngày khỏi giờ hạn (`due_date`, `due_time`):** Thay quy ước mã hóa hạn cả ngày bằng giây thứ 59 (`23:59:59` theo múi giờ địa phương) bằng hai cột riêng để tránh lệch ngày khi thành viên làm việc ở nhiều múi giờ khác nhau.
- **Mở rộng trợ lý thông minh và đăng nhập nhanh:** Bổ sung tính năng **Draft with AI** tại trang soạn Status update, hỗ trợ tự động dàn lịch làm việc trong ngày theo ước lượng ("Plan my day" / "Replan from now"), đăng nhập trực tiếp bằng tài khoản Google OAuth (`laravel/socialite`), và bảng dữ liệu có cấu trúc liên kết công việc.
- **Mở rộng nền tảng vận hành:** Đưa ứng dụng Google OAuth qua quy trình xác minh công khai (rời chế độ Testing), hỗ trợ IPv6 và hàng đợi song song cho đồng bộ lịch `.ics`, và hướng tới ứng dụng di động / PWA có thông báo đẩy.
