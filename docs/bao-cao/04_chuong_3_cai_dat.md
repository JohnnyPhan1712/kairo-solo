# Chương 3. Cài đặt và quá trình phát triển

Chương này trình bày bộ công nghệ thực tế, cấu trúc mã nguồn của **16 phân hệ**, cách hiện thực hóa từng phân hệ theo thiết kế ở Chương 2, đường đi của một HTTP request qua các lớp, các quyết định kỹ thuật quan trọng (kèm cơ chế đồng bộ trực tiếp 3 tầng) và quá trình phát triển hệ thống.

## 3.1. Bộ công nghệ sử dụng

**Bảng 3.1. Bộ công nghệ sử dụng thực tế trong dự án**

| Thành phần | Công nghệ & Phiên bản | Đáp ứng yêu cầu | Trạng thái |
| --- | --- | --- | --- |
| Backend | PHP 8.3+ (phát triển và vận hành trên 8.4), Laravel 13 (`laravel/framework ^13.0`) | Kiến trúc MVC phân tầng, DI container, Service Provider, Middleware, Policy, Queue, Scheduler | Đã cài đặt và vận hành |
| Cơ sở dữ liệu | MySQL 8.0 / 8.4, Eloquent ORM, 78 tệp migration, seeder, factory | **39 bảng nghiệp vụ** (gồm `page_versions`, `sync_stamps`); ràng buộc CHECK, cột sinh `owner_flag`, khóa duy nhất chống trùng, truy vấn tham số hóa chống SQL injection | Đã cài đặt và kiểm thử |
| Xác thực & OAuth | Laravel Breeze (Blade), Laravel Passport 13.12 (`laravel/passport`) | Phiên đăng nhập web băm mật khẩu, tự đăng ký mặc định bật (`REGISTRATION=true`), chống dò 5 lần; OAuth 2.0 authorization code + dynamic client registration cho MCP | Đã cài đặt và kiểm thử |
| Phân quyền & Bảo mật HTTP | 13 Laravel Policy, 5 Middleware (`EnsureAccountActive`, `EnsureUserIsAdmin`, `NoStoreHtml`, `SettingsPage`, `SetLocale`), Form Request | Kiểm quyền máy chủ chống IDOR; `Cache-Control: no-store, private` + `Vary: Accept` cho cả HTML và JSON; kiểm MIME thực tế bằng `finfo`; lọc HTML an toàn (`App\Support\Html`) | Đã cài đặt và kiểm thử |
| Giao diện | Blade, Tailwind CSS 4.3 (`@tailwindcss/vite`, `@tailwindcss/forms`), Alpine.js 3.4, Font **Atkinson Hyperlegible Next** | HTML/CSS/JS hiện đại; token màu Light/Dark/System qua biến CSS; quản lý trạng thái giao diện phản ứng, đồng bộ API | Đã cài đặt và kiểm thử |
| Lưới giờ kéo thả | FullCalendar 6.1 (`core`, `timegrid`, `daygrid`, `interaction`) | Time-blocking trên trang Schedule (Day, Week, Month), kéo thả/giãn bước 15 phút, chỉ nạp tại Schedule | Đã cài đặt và kiểm thử |
| Soạn thảo & Toán học | Tiptap 3.32 (ProseMirror), `marked` 18.2, `highlight.js` 11.12, **KaTeX 0.18** | Soạn Page, mô tả, bình luận dạng JSON + chữ thuần tìm kiếm; dán Markdown GFM, tải `.md` thành Page, hiển thị công thức LaTeX (`$x$`, `$$x$$`), nạp lười | Đã cài đặt và kiểm thử |
| Lịch `.ics` & Google APIs | `sabre/vobject` 4.5, Google Calendar API, Google Meet API, Google Drive Picker | Phân tích & mở rộng luật lặp RFC 5545, xuất lịch kế hoạch iCal (`/ical/{user}/{token}.ics`); đồng bộ Google Calendar 2 chiều, nhập bản chép lời Meet, gắn link Drive | Đã cài đặt và kiểm thử |
| Email 2 chiều & DKIM | Mailgun (SMTP + Inbound MIME), `zbateson/mail-mime-parser` 4.0, `App\Support\MailAuth` | Gửi email thông báo/mời/cấp tài khoản; nhận email thành việc qua `/webhooks/inbound-email/mime` xác thực HMAC-SHA256 và **tự kiểm chữ ký DKIM (RFC 6376)** | Đã cài đặt và vận hành |
| AI Cuộc họp | Gemini API (`GEMINI_API_KEY`, danh sách model dự phòng) | Chép lời tệp ghi âm WebM phân đoạn, sinh biên bản theo JSON `responseSchema` và tối đa 30 gợi ý việc qua hàng đợi nền | Đã cài đặt và kiểm thử |
| MCP Server | `laravel/mcp` 1.3 (`KairoServer`) | Cung cấp endpoint `/mcp` gồm **47 tool** và **4 prompt** chuẩn Model Context Protocol cho trợ lý AI qua OAuth 2.0 | Đã cài đặt và kiểm thử |
| Chạy nền & Lập lịch | Laravel Queue (`database`, dịch vụ `kairo-queue.service`), Laravel Scheduler (cron `schedule:run`) | Xử lý bất đồng bộ `ProcessMeeting`, `PushGoogleCalendar`, `UnblockedMail`; chạy 7 lệnh định kỳ (`notifications:send`, `calendars:sync`, `meetings:close-stale`, `meet:import`, `meetings:sync-planned`, `calendar:push`, `trash:purge`) | Đã cài đặt và vận hành |
| Kiểm thử & Chất lượng mã | PHPUnit 12.5 (`kairo_solo_test`), Playwright 1.63 + `@axe-core/playwright` 4.14, Larastan 3.15 (mức 5), Laravel Pint 1.27 | **889 test PHPUnit** (**7.122 assertions**, gồm `JsChecksTest`); **49 kịch bản E2E Playwright** (Desktop & Mobile) + kiểm chuẩn truy cập WCAG A/AA (0 lỗi); Larastan 222/222 file (0 lỗi); Pint đạt chuẩn | Đã kiểm chứng 12/2026 |
| Triển khai & Vận hành | Azure VM (`Standard_B2als_v2`, Ubuntu 24.04 LTS), Nginx, PHP 8.4-FPM, systemd, cron `mysqldump` | Bản vận hành thực tế tại `https://kairo-mail.tech` với HTTPS, hàng đợi nền `kairo-queue.service` và sao lưu CSDL tự động hằng ngày | Đã triển khai online |

## 3.2. Cấu trúc mã nguồn

Trong quá trình phát triển, giao diện xuất phát từ bộ mockup 19 màn hình (giai đoạn 3); sau khi trang thật thay thế hoàn toàn (2026-11-17), mã mockup đã được gỡ bỏ và các thành phần dùng chung được tổ chức gọn vào `resources/views/shared/` cùng bộ module JavaScript tách nhỏ trong `resources/js/tasks/` và `resources/js/modules/`. Toàn bộ quy tắc nghiệp vụ, phân quyền và toàn vẹn dữ liệu đặt tập trung ở tầng máy chủ Laravel.

**Bảng 3.2. Ánh xạ 16 phân hệ nghiệp vụ trong mã nguồn**

| # | Phân hệ | Tệp route | Use case | Thành phần máy chủ tiêu biểu |
| --- | --- | --- | --- | --- |
| 01 | Tài khoản | `auth.php`, `account.php` | UC01.01–UC01.03 | `ProfileController`, `UserEmailController`, `ConnectedAppController`, `EnsureAccountActive` |
| 02 | Công việc | `tasks.php` | UC02.01–UC02.08 | `TaskController`, `TaskDependencyController`, `TaskCollaboratorController`, `TaskService`, `TaskPresenter`, `TaskDependencyService`, `CollaboratorService` |
| 03 | Dự án | `projects.php` | UC03.01–UC03.07 | `ProjectController`, `ProjectMemberController`, `InvitationController`, `StatusUpdateController`, `StatusDraftController`, `TemplateController`, `ProjectService`, `MembershipService`, `StatusDraftService` |
| 04 | Tổ chức việc | `organize.php`, `search.php` | UC04.01–UC04.06 | `MyTasksController`, `ViewController`, `FieldController`, `SearchController`, `MyTasksService`, `ViewService`, `FieldService` |
| 05 | Tiến độ & Nguồn lực | `projects.php` | UC05.01 | `BaselineService`, `WorkloadService`, `view-timeline.js`, `view-workload.js` |
| 06 | Lập kế hoạch | `planner.php` | UC06.01–UC06.04 | `PlannerController`, `TimeBlockController`, `PlannerService`, `DayReviewService`, `TimeBlockPolicy` |
| 07 | Thời gian & Chi phí | `time.php` | UC07.01–UC07.04 | `TimeEntryController`, `TimerController`, `BudgetController`, `TimesheetController`, `TimeEntryService`, `TimerService`, `BudgetService`, `TimesheetService`, `TimesheetRowService`, `TimeEntryPolicy` |
| 08 | Báo cáo & Đóng góp | `organize.php`, `projects.php` | UC08.01–UC08.02 | `MyTasksService::dashboard`, `ProjectController@exportContribution`, `view-dashboard.js` |
| 09 | Trao đổi | `projects.php` | UC09.01–UC09.02 | `CommentController`, `MessageController`, `CommentService`, `MentionService` |
| 10 | Tài liệu & Page | `documents.php` | UC10.01–UC10.02 | `DocumentController`, `McpUploadController`, `DocumentService`, `PageVersion`, `PagePolicy`, `AttachmentPolicy`, `App\Support\Embed`, `App\Support\Html` |
| 11 | Cuộc họp AI | `meetings.php` | UC11.01–UC11.08 | `MeetingController`, `MeetingRecordingController`, `MeetingScheduleController`, `MeetingService`, `MeetingRecordingService`, `MeetingScheduleService`, `MeetImportService`, `GeminiService`, `ProcessMeeting` (Job), `MeetingPolicy` |
| 12 | Thông báo & Inbox | `notifications.php`, `tasks.php` | UC12.01–UC12.03 | `NotificationController`, `InboxController`, `InboxService`, `ReminderService`, `DigestService`, `SyncService`, `SendNotifications` (Command) |
| 13 | Tích hợp & Nhập/Xuất | `calendars.php`, `google.php`, `email.php`, `planner.php` | UC13.01–UC13.12 | `CalendarSourceController`, `CalendarEventController`, `GoogleController`, `InboundEmailController`, `InboxAddressController`, `PlanFeedController`, `IcsSyncService`, `GoogleService`, `GoogleCalendarService`, `GoogleCalendarPushService`, `PushGoogleCalendar` (Job), `EmailToTaskService`, `CsvService`, `App\Support\MailAuth` |
| 14 | MCP Server | `routes/ai.php` | UC14.01–UC14.07 | `OAuthRegisterController`, `App\Mcp\Servers\KairoServer`, 47 Tool (`App\Mcp\Tools\*`), 4 Prompt (`App\Mcp\Prompts\*`), `App\Support\PageMarkdown` |
| 15 | Lịch sử & Khôi phục | `history.php` | UC15.01–UC15.04 | `AuditController`, `AuditService`, trait `Auditable`, `AuditLog` |
| 16 | Quản trị | `admin.php` | UC16.01–UC16.02 | `Admin\UserController`, `Admin\AuditLogController`, `AdminUserService`, `EnsureUserIsAdmin` |

### 3.2.1. Backend

Cấu trúc thư mục máy chủ thực tế trong `app/`, `routes/` và `tests/`:

```text
app/
├── Console/Commands/       # 2 lớp lệnh: SendNotifications, ImportMeetTranscripts
│                           # (5 lệnh khác khai báo gọn trong routes/console.php)
├── Http/
│   ├── Controllers/        # 46 controllers (gồm Auth/*, Admin/*, OAuthRegisterController,
│   │                       # McpUploadController, StatusDraftController, TimesheetController,
│   │                       # MeetingController, MeetingRecordingController, MeetingScheduleController...)
│   ├── Middleware/         # 5 middleware: EnsureAccountActive, EnsureUserIsAdmin,
│   │                       # NoStoreHtml, SettingsPage, SetLocale
│   └── Requests/           # 4 Form Requests: LoginRequest, ProfileUpdateRequest,
│                           # ScheduleUpdateRequest, TaskRequest
├── Jobs/                   # 2 hàng đợi bất đồng bộ: ProcessMeeting, PushGoogleCalendar
├── Mail/                   # Lớp mail thông báo, mời, xác minh email phụ, unblocked
├── Mcp/
│   ├── Servers/            # KairoServer.php (đăng ký 47 tool, 4 prompt, server instructions)
│   ├── Tools/              # 48 tệp (lớp cơ sở KairoTool + 47 tool đọc/ghi)
│   └── Prompts/            # 4 prompt: PlanMyDay, WeeklyReview, ProjectReport, MeetingToTasks
├── Models/                 # 35 Eloquent Models ánh xạ 39 bảng nghiệp vụ (+ bảng trung gian)
│   └── Concerns/           # Auditable.php (trait ghi audit trail, cascade và gộp 5 phút)
├── Policies/               # 13 Policies: Task, Project, Field, Page, Attachment, Comment,
│                           # Message, TimeBlock, TimeEntry, CalendarSource, Meeting,
│                           # StatusUpdate, StatusDraft
├── Services/               # 47 Services tập trung toàn bộ quy tắc nghiệp vụ
└── Support/                # Tiện ích: Embed, Html, MailAuth (DKIM), PageMarkdown,
                            # People, TaskDates, TimeZones
routes/
├── web.php                 # Chuyển hướng `/` -> `/my-tasks`, nạp auth.php và modules/*.php
├── auth.php                # Đăng ký, đăng nhập, quên mật khẩu
├── ai.php                  # POST /oauth/register và Mcp::web('/mcp', KairoServer::class)
├── console.php             # Lập lịch 7 lệnh định kỳ cho Scheduler
└── modules/                # 15 tệp route theo phân hệ: account, admin, calendars, documents,
                            # email, google, history, meetings, notifications, organize,
                            # planner, projects, search, tasks, time
tests/
├── Unit/                   # Unit test (MailAuthTest, NghiepVuNumberingTest, PageMarkdownTest...)
├── Feature/                # Bộ Feature test PHPUnit trên MySQL kairo_solo_test (tổng 889 test)
└── e2e/                    # Bộ kiểm thử trình duyệt Playwright (49 kịch bản) + axe WCAG A/AA
```

### 3.2.2. Frontend

Giao diện kết xuất máy chủ bằng Blade kết hợp quản lý trạng thái tại trình duyệt bằng Alpine.js và biên dịch tài sản qua Vite:

```text
resources/
├── css/app.css             # Tailwind CSS 4 + biến màu Light/Dark, font Atkinson Hyperlegible Next
├── views/
│   ├── components/         # app-shell, toast, detail-panel, time-entries, time-form,
│   │                       # timer-dot, dash-columns, comment-thread, history-list...
│   ├── shared/             # task-view (List, Board, Gantt, Calendar, Overview, Workload,
│   │                       # Dashboard, Documents, Messages, Meetings, Timesheets, Embed),
│   │                       # dock (thẻ góc dưới phải), activity, import-dialog, dashboard-time/budget
│   └── <module>/           # organize/my-tasks, projects/{index,create,show,evidence},
│                           # planner/{planner,schedule}, timesheets/*, meetings/*,
│                           # status-drafts/*, tasks/inbox, history/trash, admin/*...
└── js/
    ├── kairo.js            # Điểm vào chính: nạp Alpine, tiện ích và 22 tệp modules/*.js
    ├── tasks.js            # Kết nối kho trạng thái trung tâm của My tasks & Dự án
    ├── tasks/              # 16 mô-đun chia nhỏ: store, view, view-timeline, view-workload,
    │                       # view-dashboard, view-time, view-budget, view-calendar,
    │                       # view-documents, view-options, view-select, time-entries,
    │                       # drive (Google Picker), planner-store, helpers, widgets
    ├── modules/            # 22 cầu nối API theo màn hình: organize, planner, tasks, projects,
    │                       # timesheet, meetings, recorder, status-draft, page-conflict,
    │                       # calendars, documents, day-panel, day-review, notifications,
    │                       # account, admin, auth, create, email, history, search, shortcuts
    ├── planner.js          # FullCalendar 6.1 (chỉ nạp tại trang Schedule)
    ├── planner-days.js     # Hàm thuần tính lịch ngày, Planned/Available (có planner-days.check.mjs)
    ├── editor.js           # Tiptap 3.32 (tự lưu 300ms, Outline, ảnh, Version history, KaTeX)
    └── tiptap.js, markdown.js, markdown-read.js, tex.js, emoji.js  # Nạp lười khi mở editor
```

**Cơ chế đồng bộ giữa Blade và Alpine.js:**
1. Trang My tasks và trang dự án dùng chung `@include('shared.task-view')` và `<x-detail-panel />`. Máy chủ chuẩn bị trạng thái ban đầu qua `MyTasksService::state($user, ?$project)` (sử dụng `TaskPresenter` để định dạng dữ liệu nhất quán).
2. Các tệp trong `resources/js/tasks/` và `resources/js/modules/organize.js` quản lý lọc, sắp xếp, nhóm và chế độ xem trực tiếp trên trình duyệt (đảm bảo phản hồi tức thì, `NFR07`), đồng thời gửi yêu cầu JSON (`PATCH /tasks/{task}`, `PATCH /views/{key}`, `POST /tasks/{task}/time`…) tới máy chủ mỗi khi ghi dữ liệu.
3. Thư viện nặng (`FullCalendar`, `Tiptap`, `KaTeX`, `marked`, `highlight.js`, Google Picker) đều được tách gói hoặc **nạp lười (lazy-load)** theo đúng trang/ngữ cảnh sử dụng để không làm nặng gói JavaScript chung.

### 3.2.3. Cơ sở dữ liệu

- **39 bảng nghiệp vụ qua 78 tệp migration:** Tăng dần theo quy tắc migration cộng thêm (không sửa migration cũ sau khi đã chạy) để nâng cấp an toàn trên môi trường online; chi tiết toàn bộ 39 bảng được trình bày tại Chương 2.
- **Toàn vẹn ở mức CSDL:** Cột sinh `project_members.owner_flag` kết hợp unique `(project_id, owner_flag)` bảo vệ duy nhất một Chủ dự án; cột thực `DOUBLE` (`position`, `my_position`) chèn thứ tự Custom order bằng trung bình cộng không cần cập nhật lại bảng; quy ước `due_at` lưu UTC với giây `59` đánh dấu hạn chỉ có ngày; ràng buộc `CHECK` chặn ngày bắt đầu sau hạn hoặc khối giờ âm; khóa duy nhất kép chống trùng cho `calendar_events`, `inbound_emails`, `reminder_logs`, `timesheet_submissions`, `meetings`, `project_meetings`, `status_drafts`.
- **Seeder phục vụ phát triển & kiểm thử:** Khởi tạo sẵn tài khoản thử nghiệm đủ vai trò (chỉ chạy trong môi trường phát triển cục bộ; bản triển khai online không chạy seeder demo).

## 3.3. Cài đặt các phân hệ chính

### 3.3.1. Tài khoản và Cài đặt (`UC01.01`–`UC01.03`)

- Xây dựng trên nền Laravel Breeze với tự đăng ký mặc định bật (`REGISTRATION=true`, có thể tắt khi triển khai nội bộ, BR01.01), chống dò mật khẩu 5 lần/IP+email và hàm tạo tài khoản duy nhất `User::open()` bảo đảm dữ liệu khởi tạo đồng nhất (BR01.02).
- Middleware `EnsureAccountActive` lập tức chấm dứt phiên web (hoặc trả 403 trên API MCP) khi `users.is_locked = true` (BR16.01).
- Hộp Settings quản lý hồ sơ, giờ làm việc từng ngày kèm giờ nghỉ trưa (`lunch_from`/`lunch_to`, BR01.07), Out of office (`away_ranges`), tối đa 5 email phụ xác minh qua URL có chữ ký 24 giờ (`UserEmailController`), chế độ Light/Dark/System (`localStorage` khóa `kairo.theme`), danh sách ứng dụng MCP đã cấp quyền (`ConnectedAppController`) cùng thẻ hướng dẫn kết nối nhanh MCP.

### 3.3.2. Việc (`UC02.01`–`UC02.08`)

- `TaskService`, `TaskDependencyService`, `TaskCopyService` và `CollaboratorService` bao bọc toàn bộ nghiệp vụ việc: hai trạng thái `todo`/`done` (BR02.02), việc con một cấp (BR02.09), mốc `is_milestone` (BR02.10), quy tắc lặp `TaskDates::REPEAT_RULE` sinh bản kế tiếp khi hoàn thành (BR02.06), lọc HTML mô tả bằng `App\Support\Html::description` (BR02.07), phụ thuộc FS chặn vòng lặp và tự dời ngày theo `dependency_shift` + `work_days` (BR02.11).
- Cơ chế **Collaborator** (`task_collaborators`, BR02.04) tự động gắn người tạo, người phụ trách, người bình luận, người được @ và người ở Cc email; cho phép thêm/bỏ hoặc tự Join/Leave qua `TaskCollaboratorController` kèm ghi lịch sử và Undo.

### 3.3.3. Dự án và Trao đổi (`UC03.01`–`UC03.07`, `UC09.01`–`UC09.02`)

- `ProjectService` và `TemplateService` vận hành **Template gallery** (`/projects/new`, BR03.09–BR03.11) gồm Blank project (chọn tập view khởi tạo), mẫu dự án có tùy chọn chép tới 500 việc chưa xong theo ngày tương đối, và tạo dự án mới từ Import CSV mở rộng (BR13.12).
- `MembershipService` quản lý 4 vai trò (`owner`, `editor`, `commenter`, `viewer`), mời tối đa 50 email/lần (có tài khoản thêm thẳng, chưa có tạo lời mời 7 ngày), invite link theo vai trò, tự rời dự án và chuyển quyền Chủ dự án trong giao dịch có khóa dòng (BR03.01, BR03.02).
- **Overview & Status updates (`StatusUpdateController`, `StatusDraftController`, `StatusDraftService`, BR03.06, BR03.07):** Tab Overview gom mô tả, vai trò, tóm tắt budget (Owner), mốc và Activity; trang soạn `/status-drafts/{id}` tự lưu sau 1 giây, hỗ trợ cộng tác bản nháp và tính ảnh chụp mục nổi bật (milestones, tasks, 3 biểu đồ) phía máy chủ.
- **Trao đổi (`CommentController`, `MessageController`, `CommentService`, BR09.01):** Bình luận 1 cấp trên việc, message và đoạn chữ của page (lọc HTML `Html::safe`, hỗ trợ @mention); phân tách quyền Commenter (bình luận/trả lời) và Editor+ (gửi message mới, đính tệp/ảnh, Resolve).

### 3.3.4. View, Tổ chức việc, Tiến độ và Nguồn lực (`UC04.01`–`UC05.01`)

- `/` chuyển hướng tới `/my-tasks`; `MyTasksService::state()` cấp chung cấu trúc dữ liệu cho My tasks và dự án, nạp phân trang việc đã xong theo con trỏ 50 việc qua `GET /tasks/done`.
- **Quản lý tab (`ViewService`, `ViewController`, BR04.01):** Tách thao tác chuẩn REST (`POST /views`, `PATCH /views/{key}`, `DELETE /views/{key}`, `PUT /views/order`) kèm kiểm tra phiên bản lạc quan `version` trả 409 khi hai người sửa trùng thứ tự/cấu hình; ở dự án thay đổi giữ dạng bản nháp trình duyệt cho tới khi Save view, Revert to last save hoặc Save as a new tab; hỗ trợ kéo thả/ẩn section theo view (`hiddenGroups`).
- **Field và Field access (`FieldService`, `FieldController`, BR04.04):** Hỗ trợ đủ 6 kiểu (kể cả `people` và định dạng số `format` cho kiểu `number`), khóa quyền sửa từng field và 3 cột hệ thống qua `Field::editableBy()`, bảo vệ chống sửa trùng bằng khóa dòng giao dịch.
- **Gantt & Workload (`BaselineService`, `WorkloadService`, BR05.01, BR05.02):** `view-timeline.js` hiển thị thanh thời gian, nối phụ thuộc, Baseline, đường găng và kéo thả 2 chiều (đổi ngày ngang + đổi thứ tự/section dọc trong 1 Undo); `WorkloadService` tính sức chứa theo ngày làm việc (trừ ngày nghỉ, Out of office và giờ nghỉ trưa) hỗ trợ Task count, Actual time và Cost cho Chủ dự án mà không lộ khối giờ cá nhân.
- **Tìm kiếm và Phím tắt:** `SearchController` phục vụ tìm nhanh (`GET /search`) và trang kết quả chi tiết (`GET /search/results`, BR04.05); hệ thống phím tắt điều hướng và thao tác chuẩn hóa theo `BR04.06`.

### 3.3.5. Lập kế hoạch cá nhân: Planner và Schedule (`UC06.01`–`UC06.04`)

- Tách hai màn hình dùng chung kho dữ liệu: **Planner** (`/planner`, `planner-days.js`, cột ngày kèm `Planned / Available` đã trừ giờ nghỉ trưa và cột From previous days, BR06.06–BR06.08) và **Schedule** (`/schedule`, FullCalendar 6.1 Day/Week/Month, dải giờ làm + giờ nghỉ trưa, thẻ `planned_on` tự chảy vào giờ trống nhảy qua giờ nghỉ trưa, huy hiệu hạn ⚑, BR06.09).
- `PlannerService` kiểm tra mọi luật tạo/dời/giãn khối giờ (bước 15 phút, chặn kết thúc sau hạn theo BR06.04, cảnh báo chồng giờ theo BR06.03, xóa `planned_on` khi tạo khối theo BR06.01, trả lại giờ khi hoàn thành sớm theo BR06.05).
- Nút "Schedule day panel" (ngăn 440px trên thanh trên, `modules/day-panel.js`) cho phép kéo việc từ mọi danh sách vào lưới ngày; thẻ việc đang chạy đặt tại `shared/dock` góc dưới phải (BR06.11); `DayReviewService::claim` hiển thị popup đầu ngày Your day tối đa một lần mỗi ngày (BR06.10).

### 3.3.6. Thời gian và Chi phí: Time tracking, Budget và Timesheets (`UC07.01`–`UC07.04`)

- **Ghi giờ & Đồng hồ (`TimeEntryService`, `TimerService`, BR07.01, BR07.02):** Quy tắc thống nhất `Task::tracksTimeFor()` áp dụng cho công tắc dự án lẫn công tắc My tasks; khóa theo người để tổng giờ mọi dự án không vượt 24 giờ/ngày; đồng hồ bấm giờ (`timers`, khóa chính `user_id`) chạy nền ngay cả khi đóng tab, tự tách qua nửa đêm khi dừng và tự dừng lưu ở mốc 12 giờ trong lệnh `notifications:send`.
- **Budget & Đơn giá (`BudgetService`, `BudgetController`, BR07.03, BR07.04):** Bảng `project_budgets` và `project_rates` chỉ cấp cho Chủ dự án (được kiểm tra chống rò rỉ trong `BudgetTest`); tính chi phí bằng `phút × đơn giá` ngay trong SQL trước khi chia 60; hỗ trợ kiểu Costs hoặc Time, lọc All/Billable/Non-billable và cảnh báo Inbox khi chạm ngưỡng (mặc định 80%) và 100%.
- **Timesheets (`TimesheetService`, `TimesheetRowService`, `TimesheetController`, BR07.05):** Lưới tuần T2–CN hỗ trợ Prepopulate, Copy tasks, Clear, Export CSV 1 năm và view Timesheets riêng trong dự án. Luồng trạng thái `submitted` / `approved` / `rejected` khóa ghi giờ tại `TimeEntryService::checkUnlocked`; hỗ trợ người duyệt do quản trị viên chỉ định (`users.timesheet_reviewer_id`) với cơ chế ẩn tên việc/mô tả của dự án người duyệt không tham gia.

### 3.3.7. Báo cáo Dashboard và Thông báo (`UC08.01`–`UC08.02`, `UC12.01`–`UC12.03`)

- **Báo cáo (`MyTasksService::dashboard()`, BR08.01, BR08.02):** Kết hợp `view-dashboard.js`, `view-time.js`, `view-budget.js` vẽ biểu đồ bằng SVG/CSS thuần (không nạp thư viện biểu đồ ngoài) có bảng dữ liệu ẩn cho trình đọc màn hình, hỗ trợ bấm số mở danh sách việc gốc, thẻ Project progress theo hạn dự án trên My tasks, tự động mở rộng khối Time/Budget/Cost khi dự án bật tính năng, kèm bảng Contribution xuất PDF/CSV.
- **Inbox & Thông báo (`InboxService`, `InboxController`, `inbox_notifications`, BR12.01–BR12.03):** Hỗ trợ 14 loại thông báo, 4 tab (Activity, Bookmarks, Archive, @Mentioned), tự lọc bỏ mục thuộc Trash hoặc mất quyền xem, nạp 300 dòng mới nhất và cung cấp `GET /inbox/peek`. Lệnh `notifications:send` chạy mỗi phút điều phối 6 nhóm tác vụ độc lập bọc `try/catch` từng người: nhắc hạn 4 mốc (`ReminderService`), email buổi sáng Your day, email gom 2 giờ và quá hạn tuần (`DigestService`), cảnh báo budget, nhắc timesheet, nhắc cập nhật trạng thái thứ Sáu và tự dừng đồng hồ quá 12 giờ, tất cả tuân thủ Do not disturb, Pause notifications và Out of office.

### 3.3.8. Tài liệu và Page (`UC10.01`–`UC10.02`)

- `DocumentService` quản lý thống nhất tệp, link và Page; kiểm tra tệp tải lên tối đa 100 MB bằng cả phần mở rộng lẫn nội dung thực (`finfo` chặn SVG, HTML, script, tệp thực thi — `DocumentService::BLOCKED_MIME`, BR10.01), lưu tại đĩa `local` ngoài `public/`, phục vụ qua `GET /attachments/{id}` kèm `X-Content-Type-Options: nosniff` và `Content-Security-Policy: sandbox`. Hỗ trợ tab **Embed** chuẩn hóa URL qua `App\Support\Embed` (`POST /embeds/check`, BR10.06).
- Trình soạn thảo **Tiptap 3.32** (`editor.js`, `tiptap.js`, `markdown-read.js`, `tex.js`) hỗ trợ dán Markdown GFM, tải tệp `.md` thành Page, hiển thị công thức toán **KaTeX**, khối Callout 4 kiểu, bảng đổi cỡ cột/kéo thả hàng cột/8 màu nền semantic, bố cục 2–3 cột, kéo thả khối, Outline tự sinh, lịch sử phiên bản (`page_versions`) và xuất Markdown (BR10.03–BR10.05).
- **Chống ghi đè hai lớp (BR10.02):** Heartbeat `POST /pages/{page}/editing` mỗi 30 giây lưu Cache 60 giây hiện dải "X is editing this page"; đồng thời cột `pages.version` kiểm soát khóa lạc quan trong giao dịch khóa dòng, trả 409 khi có xung đột để trình duyệt (`modules/page-conflict.js`) đưa 3 lựa chọn an toàn (tách page mới, ghi đè, tải bản mới).

### 3.3.9. Cuộc họp AI và Google Meet (`UC11.01`–`UC11.08`)

- **Nhập bản chép lời & Tự ghi âm (`MeetImportService`, `MeetingRecordingService`, `modules/recorder.js`):** Lệnh `meet:import` mỗi 10 phút kéo bản chép lời Google Meet đã `FILE_GENERATED` trong 48 giờ; tính năng Record now trên Chrome/Edge desktop trộn âm thanh tab và micro, gửi từng đoạn WebM 30 giây kèm chỉ số `part`/`seq` chống nối trùng khi gửi lại (BR11.04, BR11.05). Lệnh `meetings:close-stale` mỗi 5 phút dọn bản ghi bỏ dở (BR11.07).
- **Xử lý nền bằng Gemini (`ProcessMeeting`, `GeminiService`, `MeetingService`, BR11.02, BR11.03, BR11.06):** Chạy trên hàng đợi `kairo-queue.service` sau commit (timeout 900 giây), chép lời từng đoạn âm thanh và lưu dần `parts[i].lines` để Try again chỉ chạy phần thiếu, xóa tệp âm thanh sau khi xong, sinh biên bản (Page ẩn) qua JSON `responseSchema` và tối đa 30 gợi ý việc; bấm Add khóa dòng meeting chống tạo trùng.
- **Lên lịch & gắn cuộc họp dự án (`MeetingScheduleService`, `MeetingScheduleController`, `project_meetings`, BR11.11):** Ghi sự kiện kèm link Google Meet thẳng lên lịch chính của người lên lịch, gắn cuộc họp sắp tới từ Upcoming và đối soát thay đổi từ Google mỗi 15 phút qua `meetings:sync-planned`.

### 3.3.10. Tích hợp Lịch 2 chiều, Email DKIM, Google Drive và CSV (`UC13.01`–`UC13.12`)

- **Lịch chiều vào & chiều ra (`IcsSyncService`, `GoogleCalendarService`, `GoogleCalendarPushService`, `PushGoogleCalendar`):** Nguồn `.ics` chống SSRF (phân giải IPv4, chặn dải nội bộ/loopback, ghim IP qua `CURLOPT_RESOLVE`, tối đa 3 chuyển hướng và 5 MB, phân tích bằng `sabre/vobject`). Nguồn Google Calendar đọc qua API (`singleEvents`), cho phép chuyển nguồn link iCal Google sang API tại chỗ (BR13.06). Chiều ra ghi hạn `todo` lên lịch chính Google qua job `PushGoogleCalendar` (trễ 30 giây) và lệnh `calendar:push` mỗi giờ theo quy tắc Kairo luôn thắng (BR13.07).
- **Xuất lịch kế hoạch iCal (`PlanFeedController`, BR13.09, NFR12):** Route công khai ngoài `web` `GET /ical/{user}/{token}.ics` giới hạn 60 lượt/phút, kiểm token 40 ký tự hex bằng `hash_equals`, chỉ xuất khối giờ và `planned_on` của chủ link.
- **Email-to-Task tự kiểm DKIM (`InboundEmailController`, `EmailToTaskService`, `App\Support\MailAuth`, BR13.10, BR13.11):** Webhook `POST /webhooks/inbound-email/mime` xác thực chữ ký HMAC-SHA256 của Mailgun, chống phát lại (`timestamp` ≤ 300 giây, `token` một lần trong Cache) và dùng `zbateson/mail-mime-parser` + `MailAuth` tự kiểm chữ ký số DKIM (`rsa-sha256`, khóa RSA ≥ 1024 bit qua DNS, kiểm chặt header `From`, `To`, `Cc`, `Subject`, `Message-ID`, `Content-Type`) cho địa chỉ chung `x@`/`x+p{id}@`; địa chỉ có mã `{inbox_token}@` hỗ trợ quy tắc tự chuyển tiếp Gmail; chống trùng idempotent bằng khóa duy nhất `(user_id, message_id)` ghi trước trong giao dịch.
- **Google Drive Picker & CSV (`GoogleController::driveToken`, `CsvService`, BR13.12–BR13.15):** Xin riêng quyền `drive.file` khi dùng lần đầu, cấp access token ngắn hạn cho trình duyệt mở Picker và lưu kết quả như attachment `kind = link`; `CsvService` nhập tới 500 dòng (kèm Undo theo lô) và xuất UTF-8 BOM chống CSV injection.

### 3.3.11. MCP Server cho Trợ lý AI (`UC14.01`–`UC14.07`)

- Sử dụng `laravel/mcp` và `laravel/passport` cung cấp endpoint `/mcp` xác thực OAuth 2.0 (`auth:api`, `CheckToken::using('mcp:use')`, `EnsureAccountActive`, `throttle:mcp` 120 lượt/phút) và `POST /oauth/register` giới hạn 10 lần/phút mỗi IP kèm danh sách trắng redirect URI (`claude.ai`, `claude.com`, `localhost`, `127.0.0.1`, BR14.01).
- `KairoServer` đăng ký **47 tool** (quản lý dự án, việc, field, view, bình luận, message, page, tệp, đọc link đa phương thức `read_link`, lịch, khối giờ, workload, cuộc họp, thông báo, hoàn tác) và **4 prompt** (`PlanMyDay`, `WeeklyReview`, `ProjectReport`, `MeetingToTasks`). Mọi tool tái sử dụng trực tiếp Policy và Service của web (BR14.02), lô `create_tasks`/`update_tasks` dùng savepoint từng việc trong `AuditService::batch` (BR14.04), `update_project` áp dụng xác nhận 2 bước với `confirm_token` một lần (BR14.07), tải tệp qua `create_upload_link` (`/mcp-uploads/{token}`) và `undo` hiệu lực 10 phút (BR14.06).

### 3.3.12. Lịch sử, Khôi phục và Quản trị (`UC15.01`–`UC16.02`)

- **Audit Trail & Trash (`AuditService`, trait `Auditable`, BR15.01–BR15.07):** Cưỡng chế mọi lệnh xóa chạy trong `AuditService::batch()` (ném `LogicException` nếu vi phạm), tự gộp sửa liên tiếp cùng trường trong 5 phút, cung cấp Toast Undo 10 giây kèm `Ctrl+Z` giữ hiệu lực 60 giây, History kèm Restore this value/version, panel Activity dự án và Trash cá nhân 30 ngày (`trash:purge` dọn hằng ngày).
- **Quản trị (`Admin\UserController`, `Admin\AuditLogController`, `AdminUserService`, BR16.01–BR16.02):** Khóa/mở khóa tài khoản kèm `lockForUpdate` ngăn tự khóa hoặc khóa admin cuối, chỉ định `timesheet_reviewer_id`, chuyển chủ dự án của tài khoản khóa và trang Audit log chỉ `select` cột siêu dữ liệu, tuyệt đối không đọc `old_values`/`new_values`.

## 3.4. Một HTTP request đi qua các lớp như thế nào

Ví dụ: người dùng kéo một việc từ khay Unscheduled thả vào khung giờ 09:00–10:00 trên lưới Schedule (`UC06.02`).

1. **Route & Middleware:**
   - Trình duyệt gửi `POST /time-blocks` kèm CSRF token và `{ task_id, start, end }`.
   - Request đi qua `routes/modules/planner.php`, được kiểm tra phiên đăng nhập (`auth`), trạng thái khóa tài khoản (`EnsureAccountActive`), tiêu đề chống cache (`NoStoreHtml`) và mã CSRF.
2. **Controller, kiểm tra đầu vào và phân quyền:**
   - `TimeBlockController@store` xác thực dữ liệu bằng `$request->validate()` (`task_id`, `start`, `end` đúng định dạng).
   - Kiểm tra quyền bằng Policy: đảm bảo người dùng có quyền thao tác trên công việc và khối giờ thuộc chính người dùng đó (`NFR02`).
3. **Service & Quy tắc nghiệp vụ (`PlannerService`):**
   - Kiểm tra việc ở trạng thái `todo`, không phải mốc và do chính người dùng phụ trách (`BR06.02`).
   - Kiểm tra thời gian qua `PlannerService::checkTimes`: giờ kết thúc sau giờ bắt đầu, khối chưa kết thúc ở quá khứ, không chồng khối khác của cùng việc (`BR06.02`), và chặn trả 422 nếu kết thúc sau hạn chót của việc chưa quá hạn (`BR06.04`).
   - Tìm sự kiện lịch bận chưa ẩn/chưa thành việc hoặc khối khác trùng khung giờ để gắn cảnh báo `overlap` (`BR06.03`); sau khi tạo khối thành công thì đặt `tasks.planned_on = null` (`BR06.01`).
4. **Model & Cơ sở dữ liệu:**
   - Model `TimeBlock` lưu bản ghi vào bảng `time_blocks` qua Eloquent với truy vấn tham số hóa. Theo `BR15.01`, tạo và dời khối giờ không ghi `audit_logs` (chỉ thao tác xóa khối giờ mới ghi để hỗ trợ Undo).
5. **JSON Response & Đồng bộ giao diện:**
   - Controller trả JSON (`201 Created`) gồm khối giờ mới kèm mảng `warnings` (`overlap` / `late`).
   - `resources/js/modules/planner.js` cập nhật trực tiếp lưới FullCalendar và bỏ việc khỏi khay Unscheduled.

![Hình 3.1. Luồng xử lý một HTTP request qua các lớp](tai-nguyen/tuan-tu/luong-xu-ly-request.png)

*Hình 3.1. Luồng xử lý một HTTP request qua các lớp (`POST /time-blocks`, `UC06.02`)*

## 3.5. Các quyết định kỹ thuật quan trọng

**Bảng 3.3. Tổng hợp các quyết định kỹ thuật quan trọng**

| Vấn đề kỹ thuật | Phương án cân nhắc | Lựa chọn chính thức | Lý do quyết định |
| --- | --- | --- | --- |
| Kiến trúc ứng dụng | SPA (React/Vue) + REST API tách rời | Server-rendered Blade + Tailwind CSS 4 + Alpine.js | Đề tài nặng về quy tắc nghiệp vụ và phân quyền máy chủ; tránh trùng lặp logic và tận dụng sẵn Session, CSRF, Policy của Laravel 13 |
| Đồng bộ giao diện trực tiếp | Laravel Reverb (WebSocket) hoặc SSE trên PHP-FPM | **Đồng bộ 3 tầng không cấu hình (Zero-Config Live Sync):** Store cục bộ + `BroadcastChannel` + bảng `sync_stamps` / `GET /sync/pulse` | Cập nhật tức thì đa tab, đa thiết bị không cần cài thêm daemon WebSocket/Nginx hay khóa PHP-FPM worker; bảo vệ không ghi đè dữ liệu đang nhập |
| Hiệu năng chuyển tab lớn | Giữ toàn bộ DOM các view cùng lúc | Chuyển tab lười keep-alive + `tabData` + `content-visibility` | Hạ độ trễ chuyển tab ấm trên dự án 150 việc từ 3.321 ms xuống **17,9–25,8 ms** (p50) |
| Màn hình mặc định & tách Planner/Schedule | Mở thẳng Schedule, gộp Planner vào chung một trang | `/` chuyển về `/my-tasks`; tách `/planner` (cột ngày) và `/schedule` (FullCalendar) | My tasks là điểm bắt đầu tự nhiên như Asana; tách trang giúp Planner không phải nạp thư viện FullCalendar |
| Chế độ màu, giờ & bộ chọn ngày | Chỉ Dark mode, dùng `<input type="date">` của trình duyệt, giờ 12h/24h lẫn lộn | Light / Dark / System (`localStorage`), thống nhất **giờ 24h**, tự xây bộ chọn ngày dùng chung | Hiển thị đồng nhất giữa các trình duyệt, tránh lệch AM/PM và hỗ trợ cả người thích nền sáng lẫn nền tối |
| Xếp khối giờ không cần kéo | Giữ nút tự xếp "Put in first free slot" / "Reschedule all" | Gỡ nút tự xếp, dùng dòng Planned chọn ngày/giờ ngay trong panel việc | Thuật toán tự xếp thường đặt vào khung giờ không đúng ý định thực tế; chọn trực tiếp trong panel vừa nhanh vừa hỗ trợ bàn phím (`NFR09`) |
| Kiểm soát đồng bộ Tab & Page | Gửi đè không kiểm tra hoặc dựng WebSocket thời gian thực | Khóa phiên bản lạc quan (`version` trả 409) kết hợp Cache heartbeat `page.editing.{id}` 60 giây | Chặn mất dữ liệu khi hai người sửa cùng lúc mà không tốn hạ tầng WebSocket; người dùng chủ động chọn tách bản sao, ghi đè hay tải mới |
| Bảo vệ Chủ dự án & Field tùy chỉnh | Lưu `projects.owner_id` tách rời; bảng EAV cho field | Cột sinh `owner_flag` + unique trên `project_members`; JSON `tasks.field_values` | CSDL cưỡng chế duy nhất một Chủ dự án; đọc trọn việc không cần join EAV phức tạp |
| Xác thực người gửi Email-to-Task | Tin header kết quả SPF/DKIM do Mailgun chuyển tiếp | Nhận thư gốc `body-mime` và **tự kiểm chữ ký DKIM (RFC 6376)** trong `App\Support\MailAuth` | Header kết quả có thể bị giả mạo; tự kiểm chữ ký RSA-SHA256 kèm khóa DNS và đối chiếu `To`/`Cc` ký bảo vệ triệt để địa chỉ chung `x@` |
| Xử lý tác vụ ngoài có độ trễ lớn | Chạy đồng bộ trong HTTP request | Hàng đợi `database` + dịch vụ nền `kairo-queue.service` chạy sau commit (`ProcessMeeting`, `PushGoogleCalendar`, `UnblockedMail`) | Tránh treo request khi gọi Gemini (tối đa 900 giây) hay Google API; chạy sau commit bảo đảm job luôn đọc được dữ liệu đã ghi |
| Cung cấp công cụ cho Trợ lý AI | Cấp API key tĩnh không giới hạn | MCP Server `/mcp` qua OAuth 2.0 (Passport), dùng chung Policy/Service, giới hạn 120/phút, xác nhận 2 bước | Không lưu mật khẩu/khóa dài hạn ở ứng dụng ngoài; giữ nguyên toàn bộ luật phân quyền, Audit Trail và Undo 10 phút |
| An toàn xóa & Minh chứng đóng góp | Hộp thoại xác nhận xóa hẳn; chỉ đếm commit Git | Bắt buộc xóa trong `AuditService::batch()` + Toast Undo (10s, `Ctrl+Z` 60s) + Trash 30 ngày; bảng Contribution tính từ `audit_logs` | Bảo vệ dữ liệu trước thao tác nhầm và cung cấp minh chứng khách quan gồm cả cựu thành viên đã rời dự án |

![Hình 3.2. Sơ đồ cơ chế Đồng bộ trực tiếp 3 tầng](tai-nguyen/kien-truc/dong-bo-truc-tiep-3-tang.png)

*Hình 3.2. Sơ đồ cơ chế Đồng bộ trực tiếp 3 tầng (Zero-Config Live Sync)*

## 3.6. Quá trình phát triển

Quá trình phát triển hệ thống trải qua các mốc thực tế đã được ghi nhận trong lịch sử dự án:

1. **Giai đoạn phân tích, thiết kế và thử nghiệm giao diện (05/10 – 18/10/2026):** Khảo sát 7 nền tảng thực tế (Asana, Trello, Jira, Odoo, Todoist, Super Productivity, Notion), đặc tả yêu cầu, thiết kế lược đồ CSDL ban đầu và hoàn thiện bộ mockup giao diện để chốt bố cục.
2. **Giai đoạn hiện thực hóa lõi quản lý công việc, dự án và lập kế hoạch (19/10 – 15/11/2026):** Hoàn thành trục quản lý công việc – dự án – đa góc nhìn, lập kế hoạch ngày Planner & khung giờ 24 giờ Schedule, đồng bộ lịch `.ics`/Google Calendar và Email-to-Task xác thực DKIM.
3. **Giai đoạn mở rộng tính năng và tích hợp nâng cao (16/11 – 29/11/2026):** Triển khai các phân hệ chuyên sâu:
   - **Tích hợp Google 2 chiều & Google Drive:** Google OAuth dùng chung, đọc Google Calendar API, ghi hạn chiều ra (`PushGoogleCalendar`), link iCal lịch kế hoạch, gắn tệp Google Drive Picker.
   - **Email forwarding an toàn:** Mailgun Inbound MIME kết hợp bộ tự kiểm chữ ký DKIM (`MailAuth`) cùng quản lý email phụ xác minh (`user_emails`).
   - **Cuộc họp AI (Phân hệ 11):** Nhập bản chép lời Google Meet, tự ghi âm phân đoạn WebM, viết biên bản & gợi ý việc bằng Gemini trên hàng đợi nền, lên lịch/gắn cuộc họp dự án (`project_meetings`).
   - **Thời gian & Chi phí (Phân hệ 07):** Ghi giờ, đồng hồ bấm giờ chạy nền, Budget tiền/giờ + đơn giá, cảnh báo ngân sách, Timesheets tuần có luồng nộp và duyệt.
   - **MCP Server (Phân hệ 14):** Tích hợp `laravel/mcp` và `laravel/passport` (OAuth 2.0) với 47 tool, 4 prompt và trang quản lý ứng dụng kết nối.
   - **Nâng cấp trải nghiệm dự án:** Vai trò Bình luận (Commenter), Collaborator trên việc, tab Overview & trang soạn Status update cộng tác, tab Workload theo ngày, Gantt Baseline/đường găng, field kiểu People & định dạng Number, giờ nghỉ trưa, Template gallery có việc.
4. **Giai đoạn triển khai online, hoàn thiện trải nghiệm và kiểm định chất lượng (30/11 – 18/12/2026):** Đưa hệ thống lên máy chủ thực tế tại `https://kairo-mail.tech` (Azure VM Ubuntu 24.04 + Mailgun), bổ sung **Version History Page** (`page_versions`), **Đồng bộ trực tiếp 3 tầng** (`sync_stamps`), **Mobile responsive**, nâng cấp **Page editor hướng Notion** (Callout, bảng đổi cỡ/màu/kéo thả, bố cục 2–3 cột), kéo thả Gantt 2 chiều, tối ưu hiệu năng chuyển tab, hoàn thiện bộ **889 test PHPUnit**, **49 kịch bản Playwright E2E** + axe WCAG A/AA và Larastan mức 5 (0 lỗi), báo cáo cuối kỳ (`07/12`) và chốt gói bàn giao (`18/12`).

*Lịch trình chi tiết theo từng tuần và phân công từng thành viên nhóm được trình bày ở Chương 5.*

## 3.7. Ứng dụng AI

Trong quá trình phát triển Kairo, nhóm trực tiếp đảm nhận các khâu phân tích nghiệp vụ, thiết kế cơ sở dữ liệu, xây dựng kiến trúc và cài đặt mã nguồn. Công cụ AI lập trình được nhóm sử dụng có chọn lọc như một trợ lý kỹ thuật nhằm hỗ trợ mở rộng ca kiểm thử, rà soát lỗi biên và đối chiếu chất lượng mã trước khi gộp nhánh, tuân thủ nguyên tắc **nhóm hiểu, tự xác minh và chịu trách nhiệm cuối cùng** đối với mọi dòng mã đưa vào hệ thống.

Để tránh tình trạng phụ thuộc vào đầu ra chưa được kiểm chứng của AI, nhóm áp dụng quy trình làm việc theo hướng **kiểm chứng trước (*verification-first*)** — tham khảo tư duy tổ chức kỹ năng và luồng kiểm soát chất lượng cho trợ lý lập trình từ bộ quy trình mã nguồn mở `pstack` (do kỹ sư Lauren Tan xây dựng). Cụ thể, thay vì chấp nhận ngay đoạn mã hay gợi ý từ AI, mỗi lần sử dụng hỗ trợ đều đi qua hai lớp kiểm soát:

1. **Tự kiểm chứng bằng công cụ thực tế:** Yêu cầu AI tự chạy lại các công cụ kiểm định của dự án (PHPUnit trên CSDL MySQL thử nghiệm, phân tích tĩnh Larastan, kiểm tra định dạng Pint, kiểm thử giao diện Playwright) và tự rà soát phạm vi ảnh hưởng cũng như các lỗ hổng tiềm ẩn; chỉ những kết quả được chứng minh bằng thực thi thật mới được giữ lại.
2. **Thành viên nhóm kiểm tra chéo (*double-check*):** Trước khi gộp vào nhánh chính, thành viên phụ trách trực tiếp đọc lại `git diff`, đối chiếu với đặc tả nghiệp vụ và tự thao tác kiểm chứng trên trình duyệt; các đề xuất dư thừa hạ tầng hoặc không phù hợp với bài toán đều bị lược bỏ hoặc viết lại.

Bảng 3.4 tóm tắt một số hạng mục tiêu biểu mà nhóm áp dụng AI hỗ trợ trong quá trình hoàn thiện và kiểm định sản phẩm:

**Bảng 3.4. Một số hạng mục tiêu biểu ứng dụng AI hỗ trợ kiểm thử và rà soát**

| Nhiệm vụ | Đầu vào / Ngữ cảnh | Gợi ý của AI | Quyết định của nhóm | Kiểm tra / Xác minh |
| --- | --- | --- | --- | --- |
| Mở rộng ca kiểm thử biên và bảo mật | Quy tắc nghiệp vụ phân quyền, tải tệp và xác thực Email-to-Task | Đề xuất thêm các kịch bản biên (IDOR, giả mạo header DKIM, MIME đổi đuôi, vượt giới hạn 24h/ngày) | Chọn lọc các tình huống sát luồng thực tế, lược bỏ ca trùng lặp và tự bổ sung vào bộ kiểm thử | Chạy thực tế trên MySQL qua PHPUnit (`MailAuthTest`, `BudgetTest`, `RouteAccessTest`) |
| Hỗ trợ kịch bản kiểm thử E2E & truy cập | Các luồng chính trên Desktop và Mobile cùng chuẩn WCAG A/AA | Gợi ý khung kịch bản Playwright và kiểm tra tương phản màu với `@axe-core/playwright` | Chỉ giữ luồng nghiệp vụ trọng yếu, tự tinh chỉnh bộ chọn DOM và kiểm tra lại độ tương phản nền tối | Chạy bộ Playwright `smoke` / `mobile` và tự kiểm tra trực tiếp trên trình duyệt |
| Rà soát mã nguồn và nút thắt hiệu năng | Mã nguồn tầng Service/Alpine và cấu hình triển khai VPS hạn chế tài nguyên | Gợi ý một số hướng cải thiện phản hồi khi chuyển tab và cảnh báo nguy cơ thiếu `no-store` ở cache JSON | Từ chối các phương án đòi hỏi dựng thêm hạ tầng ngoài (WebSocket/Redis); chỉ áp dụng tối ưu cục bộ gọn nhẹ | Đo thời gian chuyển tab thực tế, kiểm tra `NoStoreHtmlTest`, Larastan mức 5 và Pint |
| Hỗ trợ rà soát tính nhất quán tài liệu | Đặc tả phân hệ, sơ đồ và bản thảo các chương báo cáo | Hỗ trợ đối chiếu số liệu, mã tham chiếu và kiểm tra lỗi hiển thị bảng/định dạng khi xuất Word | Tự rà soát toàn bộ nội dung chuyên môn và chỉnh sửa trực tiếp từng chương theo yêu cầu đề bài | Chạy `NghiepVuNumberingTest` và kiểm tra trực quan bản PDF xuất từ Word |
