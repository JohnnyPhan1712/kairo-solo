# Chương 3. Cài đặt và quá trình phát triển

Chương này trình bày bộ công nghệ, cấu trúc mã nguồn, cách cài đặt từng module theo thiết kế ở Chương 2 và kiến trúc mã nguồn giai đoạn 4, đường đi của một request qua các lớp, các quyết định kỹ thuật quan trọng và nhật ký sử dụng AI.

## 3.1. Bộ công nghệ sử dụng

**Bảng 3.1. Bộ công nghệ sử dụng**

| Thành phần | Công nghệ | Đáp ứng yêu cầu | Trạng thái |
| --- | --- | --- | --- |
| Backend | PHP 8.3+ (phát triển trên 8.4), Laravel 13 (MVC) | PHP là backend chính; framework hỗ trợ cấu trúc MVC hiện đại, DI container, Service Provider | Đã cài đặt |
| CSDL | MySQL 8.4, Eloquent ORM, migration, seeder | CSDL chính; 24 bảng migration; ràng buộc CHECK; chỉ mục duy nhất; truy vấn tham số hóa chống SQL injection | Đã cài đặt và kiểm thử |
| Xác thực | Laravel Breeze (stack Blade) | Đăng ký, đăng nhập, quên mật khẩu, phiên làm việc (session), băm mật khẩu Bcrypt; Profile tích hợp đổi mật khẩu | Đã cài đặt |
| Phân quyền | Laravel Policy, Gate, Middleware | Kiểm tra quyền ở máy chủ (TaskPolicy, ProjectPolicy, FieldPolicy, PagePolicy...); chặn IDOR; middleware EnsureAccountActive, EnsureUserIsAdmin; NoStoreHtml gửi `Cache-Control: no-store` cho trang HTML để nút Back không hiện trang cũ | Đã cài đặt |
| Giao diện | Blade, Tailwind CSS 4 (Vite, `@tailwindcss/forms`), Alpine.js, biểu tượng `lucide-static` | HTML/CSS/JS hiện đại; token màu sắc, bo góc trong `@theme`; Alpine.js quản lý phản ứng giao diện (reactive) và đồng bộ store | Đã dùng trong mockup và trang thật |
| Lưới giờ kéo thả | FullCalendar 6.1 (MIT): `@fullcalendar/core`, `timegrid`, `interaction` | Time-blocking: kéo thả, kéo giãn khối giờ bước 15 phút (chế độ Ngày `timeGridDay`, Tuần `timeGridWeek`, Tháng `dayGridMonth`); kéo việc từ khay Unscheduled | Đã cài đặt và kiểm thử |
| Soạn page | Tiptap 3.32 (trên ProseMirror, MIT), nạp lười khi mở page | Nội dung lưu dạng JSON vào `pages.content`, kèm `content_text` để tìm kiếm; hỗ trợ bảng, checklist, khối mã, ảnh; theo dõi mở sửa qua Cache | Đã cài đặt |
| Đọc và tạo `.ics` | sabre/vobject (PHP) | Phân tích cú pháp iCalendar, tính toán luật lặp (RRULE, EXDATE, RECURRENCE-ID), tạo file lịch xuất theo chuẩn RFC 5545 | Đã cài đặt và kiểm thử |
| Nhận email | Mailgun Inbound Routes chuyển thư tới webhook `POST /webhooks/inbound-email` (xác thực chữ ký HMAC-SHA256) | Email-to-Task: bóc tách tiêu đề/nội dung/tệp đính kèm, chống trùng lặp theo `(user_id, message_id)`; địa chỉ riêng và địa chỉ dự án `{token}+p{id}@INBOUND_EMAIL_DOMAIN`, thư vào thẳng My tasks hoặc dự án | Đã cài đặt webhook và kiểm thử |
| Lưu tệp | Laravel Filesystem, ổ `local` riêng tư | Tệp đính kèm lưu ngoài thư mục `public/`, chặn đuôi kịch bản/thực thi, tải về qua Controller kèm kiểm tra Policy | Đã cài đặt và kiểm thử |
| Gửi email | Laravel Mail (hỗ trợ Log, Mailpit và SMTP) | Email nhắc hạn (4 mốc trong giờ làm việc), email buổi sáng "Your day", email gom @mention/bình luận, đặt lại mật khẩu, mời vào dự án, Send test email | Đã cấu hình |
| Chạy nền | Laravel Scheduler (cron `schedule:run`), lệnh Artisan | Đồng bộ `.ics` theo tần suất của từng nguồn (`calendars:sync` chạy mỗi 5 phút); dọn thùng rác quá 30 ngày mỗi ngày (`trash:purge`); kiểm tra thông báo mỗi phút | Đã cài đặt |
| Kiểm thử | PHPUnit 12, cơ sở dữ liệu MySQL test riêng (`kairo_solo_test`) | 381 test cases (gồm `JsChecksTest` chạy các tệp `*.check.mjs` bằng Node; riêng `DocumentTest` cần extension GD của PHP); kiểm thử luồng chính, phân quyền, kiểm tra đối nghịch Audit Trail | Đã cài đặt và vận hành |
| Định dạng mã | Laravel Pint | Chuẩn hóa mã nguồn PHP theo PSR-12 | Đã cài đặt |
| Quản lý mã nguồn | Git, GitHub | Quản lý phiên bản cục bộ, commit riêng cho từng use case | Đang dùng |

## 3.2. Cấu trúc mã nguồn

Mã nguồn Kairo được tổ chức bám sát nguyên tắc **"Tái sử dụng tối đa giao diện đã duyệt, tập trung toàn bộ kiểm tra nghiệp vụ ở máy chủ"**. Mockup 19 màn hình (giai đoạn 3) là chuẩn giao diện. Trang thật kế thừa trực tiếp cấu trúc view và store của mockup; khi trang thật đã thay hết, mockup được xóa (2026-11-17) và phần view dùng chung chuyển sang `resources/views/shared/`. Trang thật kết hợp với tầng backend chuẩn mực của Laravel (Route, Middleware, Form Request, Controller, Service, Policy, Model).

Mã nguồn chia thành các module nghiệp vụ đồng nhất giữa backend và frontend:

**Bảng 3.2. Các module trong mã nguồn**

| Tên | Module | Use case | Phụ trách chính |
| --- | --- | --- | --- |
| `account` | Tài khoản & Xác thực | UC01–UC03 | Breeze, ProfileController, EnsureAccountActive |
| `tasks` | Việc và Inbox | UC04–UC10 | TaskService, TaskPresenter, TaskDependencyService, TaskCopyService, InboxService, TaskController, TaskDependencyController, InboxController |
| `organize` | Tổ chức việc (view, section, field, My tasks) | UC11–UC14 | MyTasksService, ViewController, FieldService, FieldController |
| `projects` | Dự án, Thành viên, Bình luận, Messages | UC16–UC20, UC22 | ProjectService, MembershipService, CommentService, ProjectController |
| `documents` | Tài liệu, Tệp đính kèm, Page | UC23, UC24, UC38 | DocumentService, DocumentController, PagePolicy, AttachmentPolicy |
| `planner` | Lập kế hoạch (Planner, Schedule, Time-blocking) | UC25–UC27 | PlannerService, PlannerController, TimeBlockController |
| `calendars` | Nguồn lịch `.ics` | UC28–UC30 | IcsSyncService, CalendarSourceController, CalendarEventController |
| `email` | Email-to-Task, Xuất lịch `.ics` | UC31–UC33 | EmailToTaskService, IcsExportService, CalendarExportController |
| `notifications` | Thông báo và Dashboard | UC34–UC36, UC41 | ReminderService, DigestService, NotificationController, MyTasksService (dashboard/contribution) |
| `history` | Lịch sử và Khôi phục (Audit Trail, Trash) | UC39–UC40 | AuditService, AuditController, Trait Auditable |
| `admin` | Quản trị hệ thống | UC42–UC43 | Admin/UserController, Admin/AuditLogController, EnsureUserIsAdmin |

### 3.2.1. Backend

Cấu trúc tầng máy chủ được chia theo các tầng trách nhiệm rõ ràng của Laravel:

```text
app/
├── Http/
│   ├── Controllers/        # Auth, ProfileController, InboxController, TaskController,
│   │                       # TaskDependencyController, MyTasksController, ViewController,
│   │                       # FieldController, ProjectController, ProjectMemberController,
│   │                       # InvitationController, CommentController, MessageController,
│   │                       # DocumentController, PlannerController, TimeBlockController,
│   │                       # CalendarSourceController, CalendarEventController,
│   │                       # CalendarExportController, AuditController, TemplateController,
│   │                       # Admin/UserController, Admin/AuditLogController
│   ├── Requests/           # Form Request kiểm tra dữ liệu đầu vào (TaskRequest, ProfileUpdateRequest...)
│   └── Middleware/         # EnsureAccountActive (chặn tài khoản bị khóa), EnsurePasswordChanged, EnsureUserIsAdmin
├── Models/                 # 20 Eloquent Models: User, WorkingHour, Project, ProjectMember,
│   │                       # ProjectInvitation, Task, Field, View,
│   │                       # TimeBlock, Attachment, Page, Message, Comment,
│   │                       # CalendarSource, CalendarEvent, InboundEmail, ReminderLog, AuditLog,
│   │                       # ProjectTemplate, FieldTemplate
│   └── Concerns/           # Auditable.php (trait ghi nhật ký tự động, cascade và gộp 5 phút)
├── Policies/               # TaskPolicy, ProjectPolicy, FieldPolicy, PagePolicy,
│   │                       # AttachmentPolicy, CommentPolicy, MessagePolicy,
│   │                       # TimeBlockPolicy, CalendarSourcePolicy
├── Services/               # Lớp nghiệp vụ tập trung:
│   │                       # TaskService (luật hạn, chuyển trạng thái, chuyển dự án, phụ thuộc)
│   │                       # MyTasksService (dựng state My tasks/Project, Dashboard, Contribution)
│   │                       # FieldService (thêm, sửa, xóa field/section, dọn giá trị)
│   │                       # ProjectService & MembershipService (dự án, mời thành viên, link mời)
│   │                       # DocumentService (tệp đính kèm, URL, Page, presence qua Cache)
│   │                       # PlannerService (dữ liệu Planner và Schedule, khay Unscheduled, luật khối giờ)
│   │                       # IcsSyncService & IcsExportService (đồng bộ và xuất lịch .ics)
│   │                       # AuditService (singleton: batch, undo, gộp 5 phút, trash, activity)
│   │                       # ReminderService (tính mốc nhắc trong giờ làm việc)
│   │                       # DigestService (email "Hôm nay của bạn" và gom @mention)
│   │                       # CommentService, EmailToTaskService, CsvService, TemplateService, AdminUserService
└── Console/Commands/       # notifications:send (gửi nhắc và email gom, chạy mỗi phút); calendars:sync và trash:purge khai báo trong routes/console.php
routes/
├── web.php                 # Tuyến đường xác thực và nạp tự động routes/modules/*.php
├── console.php             # Đăng ký lịch chạy cron Scheduler
└── modules/                # Tuyến đường chia theo module: account.php, tasks.php, organize.php,
                            # projects.php, documents.php, planner.php, calendars.php,
                            # email.php, history.php, notifications.php, search.php, admin.php
tests/
├── Feature/                # Feature tests (tổng 381 test) trên MySQL test: DataLayerTest, AuditTrailTest,
                            # AuditAdversarialTest, TaskTest, MyTasksTest, FieldTest,
                            # ProjectTest, MembershipTest, CommentTest, MessageTest,
                            # ScheduleTest, CalendarSourceTest, CalendarExportTest,
                            # DocumentTest, DashboardAndContributionTest, AccountTest...
```

### 3.2.2. Frontend

Giao diện người dùng áp dụng giải pháp kiến trúc độc đáo: **kết nối phản ứng giữa view Blade dùng chung (kế thừa từ mockup) và Store Alpine.js**:

```text
resources/
├── views/
│   ├── components/         # Blade components dùng chung: app-shell (thanh bên, thanh trên,
│   │                       # menu avatar, nút Trash topbar), toast (thông báo hoàn tác Ctrl+Z),
│   │                       # detail-panel (panel việc), comment-thread, history-list...
│   ├── shared/             # View dùng chung (từ mockup): task-view (tab List, Board, Calendar, Timeline,
│   │                       # Dashboard, Documents, Messages), activity, import-dialog, editor-bar...
│   └── <module>/           # View trang thật kế thừa: organize/my-tasks, projects/show,
│                           # planner/schedule, tasks/inbox, history/trash, calendars/sources...
├── js/
│   ├── kairo.js            # Entry point chính của trang thật: nạp Alpine, common/utils,
│   │                       # và tự động nạp toàn bộ resources/js/modules/*.js
│   ├── tasks.js            # Store `tasks` trung tâm (quản lý việc, field, views, people, panel)
│   ├── planner.js          # FullCalendar 6.1 (khởi tạo lưới ngày/tuần/tháng, kéo thả, khay Unscheduled)
│   ├── editor.js           # Trình soạn thảo Tiptap (tự lưu, outline, tải tệp, lịch sử phiên bản, ô sửa công thức)
│   ├── markdown-read.js    # Markdown thành HTML (marked) khi dán chữ và tải .md; tải lười cùng tiptap.js
│   ├── tex.js              # Công thức LaTeX vẽ bằng KaTeX; tải lười
│   └── modules/            # Cầu nối đồng bộ phản ứng giữa giao diện và API máy chủ:
│       ├── organize.js     # Đồng bộ state giữa view dùng chung và API máy chủ (toStore, Alpine.effect)
│       ├── planner.js      # Đồng bộ khối giờ với API (window.plannerSync)
│       └── <module>.js     # Logic riêng cho từng màn hình (tasks.js, projects.js, history.js...)
```

**Cơ chế tái sử dụng view (kế thừa từ mockup) trên trang thật:**
1. **My tasks và Trang dự án:** Dùng chung `@include('shared.task-view')` và `<x-detail-panel />`. Máy chủ serialize toàn bộ dữ liệu cần thiết thành `window.taskState` qua `MyTasksService::state($user, ?$project)` (danh sách việc đã qua `TaskPresenter::present`, danh sách fields, projects, people, tabs). File `modules/organize.js` nạp dữ liệu này vào store `tasks`.
2. **Cơ chế phản ứng hai chiều:** `modules/organize.js` sử dụng `Alpine.effect` để theo dõi từng thay đổi trên object việc và field trong store. Khi người dùng thao tác trên giao diện (sửa tiêu đề, kéo thả nhóm, gán nhãn, đổi trạng thái), hiệu ứng phát hiện sự khác biệt và gửi request ngầm tương ứng (`PATCH /tasks/{task}`, `PUT /views`...) tới máy chủ, sau đó cập nhật lại dữ liệu chuẩn từ máy chủ trả về. Nhờ vậy, hơn 2.000 dòng mã JavaScript và giao diện phức tạp đã duyệt ở mockup được giữ nguyên vẹn mà không cần viết lại.
3. **Móc đồng bộ (`window.taskSync`):** Bật các chức năng máy chủ khi ở trang thật: lưu tabs qua `PUT /views`, xóa kèm Undo qua `/undo/{batch}`, tải lịch sử thay đổi thật (`taskSync.histOf`), và kiểm tra quyền sửa (`canTalk` khóa khi dự án lưu trữ).

### 3.2.3. Database

- **24 bảng nghiệp vụ** được khởi tạo qua migration (19 bảng ban đầu, 2 bảng mẫu cộng thêm ngày 2026-11-05, `mention_logs` ngày 2026-11-16 và `away_ranges` ngày 2026-11-17, `inbox_notifications` ngày 2026-11-19; các migration khác chỉ thêm hoặc bỏ cột; 36 tệp migration gồm cả bảng người dùng, cache, jobs của Laravel): `users`, `working_hours`, `projects`, `project_members`, `project_invitations`, `fields`, `views`, `tasks`, `pages`, `messages`, `task_dependencies`, `time_blocks`, `attachments`, `comments`, `reminder_logs`, `calendar_sources`, `calendar_events`, `inbound_emails`, `audit_logs`, `project_templates`, `field_templates`, `mention_logs`, `away_ranges`, `inbox_notifications`.
- **Bảo vệ Chủ dự án duy nhất (BR13):** Bảng `project_members` sử dụng cột sinh (generated column) `owner_flag` (`CASE WHEN role = 'owner' THEN 1 ELSE NULL END`) kết hợp chỉ mục duy nhất `(project_id, owner_flag)`. MySQL chỉ cho phép một giá trị `1` duy nhất cho mỗi dự án, ngăn chặn triệt để tình trạng hai Chủ dự án ở cấp độ CSDL.
- **Thứ tự tùy biến (Custom Order, BR22):** Bảng `tasks` lưu hai cột `position` (thứ tự trong dự án) và `my_position` (thứ tự trong My tasks của người phụ trách) với kiểu dữ liệu số thực `DOUBLE`. Khi người dùng kéo thả một việc vào giữa hai việc khác, hệ thống chỉ cần tính trung bình cộng vị trí của hai việc liền kề mà không cần phải cập nhật lại toàn bộ bảng.
- **Quy ước Hạn chót (Due date):** Cột `due_at` lưu trữ theo chuẩn UTC. Giao diện người dùng trao đổi dạng `YYYY-MM-DD` hoặc `YYYY-MM-DDTHH:MM` theo múi giờ cá nhân. Đặc biệt, hạn cả ngày (không chỉ định giờ) được lưu trữ tại thời điểm **23:59:59** theo giờ địa phương của người dùng (giây 59 đóng vai trò dấu hiệu nhận biết hạn không có giờ).
- **Ràng buộc toàn vẹn CHECK:** Sử dụng cú pháp `ALTER TABLE ... ADD CONSTRAINT` của MySQL 8.4 để đảm bảo ngày bắt đầu không sau hạn chót (`start_date <= DATE(due_at + INTERVAL 14 HOUR)`).
- **Seeder:** Khởi tạo sẵn 4 tài khoản demo đầy đủ vai trò (`owner@kairo.test`, `editor@kairo.test`, `viewer@kairo.test`, `admin@kairo.test`), dữ liệu dự án mẫu, các loại field, khối giờ và tệp `.ics` cục bộ phục vụ kiểm thử.

## 3.3. Cài đặt các module chính

### 3.3.1. Tài khoản & Xác thực

*Use case: UC01–UC03.*

- Xác thực tài khoản dựa trên Laravel Breeze với giao diện tùy biến chuẩn Kairo: đăng ký, đăng nhập, quên mật khẩu, đặt lại mật khẩu và đăng xuất.
- Middleware `EnsureAccountActive` kiểm tra trạng thái `is_active` của tài khoản trên mọi request, lập tức chấm dứt phiên làm việc nếu tài khoản bị quản trị viên khóa (BR43).
- Tài khoản do quản trị viên cấp (UC42, 2026-11-21) có cờ `users.must_change_password`: middleware `EnsurePasswordChanged` đưa mọi trang về `/first-password` (`FirstPasswordController`), request JSON nhận 403; mật khẩu mới phải khác mật khẩu trong email. Đặt lại qua "Can't log in?" (`NewPasswordController`) cũng gỡ cờ.
- Trang Profile (`ProfileController`) được thiết kế thành một form duy nhất tổng hợp thông tin cá nhân, múi giờ, cấu hình giờ làm việc từng ngày (`working_hours`), và đổi mật khẩu (yêu cầu mật khẩu hiện tại, bỏ route riêng của Breeze để tinh gọn).
- Múi giờ mặc định được tự động nhận diện từ trình duyệt khi đăng ký (`Intl.DateTimeFormat().resolvedOptions().timeZone`), tránh bắt người dùng phải chọn thủ công.
- Nút Thùng rác (Trash) được chuyển từ chân thanh bên lên vị trí thanh trên (topbar, bên cạnh ô tìm kiếm), luôn sẵn sàng thao tác ở mọi màn hình. Màn hình hướng dẫn lần đầu `/onboarding` 3 bước rườm rà được loại bỏ hoàn toàn để người dùng vào thẳng màn hình làm việc.

### 3.3.2. Việc và Inbox

*Use case: UC04–UC10.*

- `TaskService` quản lý toàn bộ các quy tắc nghiệp vụ của việc: tạo việc từ sự kiện lịch, email, việc được giao hoặc tự tạo (BR01, BR03); xác thực ngày bắt đầu và hạn chót theo múi giờ người dùng (BR06); xử lý việc con một cấp (BR04); chuyển dự án và làm sạch field cũ (BR05); kiểm tra phụ thuộc không vòng lặp (BR08).
- **Trạng thái việc:** chỉ hai trạng thái `todo`, `done` (BR02, CHECK `tasks_chk_3`; migration `2026_11_19_000500_drop_inbox_and_pending_status` chuyển việc `inbox`, `pending` cũ thành `todo`). Việc mới từ lịch loại Task, email, Import hoặc người khác giao đều là `todo` và vào section đầu của My tasks người phụ trách. Hook `saving` của `Task` đặt `assigned_by`, `assigned_at` mỗi khi `assignee_id` đổi và ghi dòng `assigned` vào Inbox của người được giao (người tự nhận thì không), nên mọi đường giao (panel, List, Board, Timeline, Import, khôi phục) đi qua một chỗ.
- **Tích hợp Audit Trail và Undo:** Mọi thao tác xóa việc hoặc cập nhật trạng thái đều được bọc trong lô `AuditService::batch()`. Khi xóa, hệ thống trả về `batch_id` kèm Toast thông báo có nút Undo (thời hạn 60 giây, hỗ trợ phím tắt Ctrl+Z). Xóa việc giữ nguyên liên kết phụ thuộc để khi hoàn tác có thể phục hồi toàn vẹn.
- **Giờ bắt đầu và việc lặp lại (Đợt 9, migration `2026_11_12_000000_add_start_time_and_repeat_to_tasks`):** cột `tasks.start_time` (TIME, rỗng, chỉ có khi có `start_date`) và `tasks.repeat` (VARCHAR 32, rỗng) theo `TaskDates::REPEAT_RULE`: `daily`, `weekly:<thứ>`, `monthly`, `yearly`, `periodic:<n>`. Mục Repeats ở chân bộ chọn ngày; không có hạn thì lỗi "Set a due date before making the task repeat.". Hoàn thành việc lặp thì `TaskCopyService` sinh lần kế tiếp (bản sao như Duplicate, hạn dời theo múi giờ người phụ trách, giữ giờ) và `PATCH /tasks/{task}/status` trả kèm `next` (BR06).
- **Thêm việc:** nút + Create ở thanh trên (Task: hộp thêm nhanh gồm tiêu đề, hạn, dự án, người phụ trách, Milestone; Project, Page, Message, Calendar link, Invite); thêm liên tục bằng Enter giữ ô nhập dưới việc vừa tạo ở List, Board, Timeline; bộ chọn ngày của Milestone chỉ có Due date và Due time chọn từ danh sách.
- **Inbox (`InboxController`, `InboxService`, bảng `inbox_notifications`, 2026-11-19):** hộp thông báo kiểu Asana, không chứa việc chờ xử lý. `InboxNotification::send()` là chỗ duy nhất ghi một dòng (loại `email_task`, `email_project`, `email_issue`, `assigned`, `calendar_batch`, `comment`, `mention`, `unblocked`); người làm tự báo cho mình thì bỏ (trừ email), các loại gắn với một việc chỉ giữ một dòng mỗi người và báo lại thì đưa dòng lên đầu. `InboxService::feed()` trả 300 dòng mới nhất đã dựng sẵn câu chữ và nhóm Today / Past 7 days / Earlier theo múi giờ Profile, bỏ dòng có việc trong Trash hoặc không còn quyền xem; tab, lọc, sắp xếp chạy ở trình duyệt. `PATCH /inbox/notifications/{notification}` đặt đã đọc, Bookmark, Archive; `GET /inbox/peek` cho thông báo trình duyệt.

### 3.3.3. Tổ chức việc (My tasks, Tabs, Fields)

*Use case: UC11–UC14.*

- **My tasks (`MyTasksService`):** Gom toàn bộ các việc mà người dùng được giao (`assignee_id = auth->id`); việc đã xong nạp theo trang 50 việc qua `GET /tasks/done` (`MyTasksService::donePage`, nút "Load more completed tasks"). Cung cấp các chế độ xem List, Board, Calendar, Dashboard, Documents thông qua cùng một tập dữ liệu chuẩn hóa. Cột Planned tính toán khối giờ kế tiếp hoặc phát hiện khối giờ bị lỡ đồng nhất với trang Schedule (BR27).
- **Đồng bộ danh sách Tab (`ViewController`):**
  - Khác với thiết kế phân tán ban đầu (mỗi thao tác thêm, đổi tên, xóa tab là một route lẻ), Kairo áp dụng cơ chế **đồng bộ toàn bộ danh sách tab qua một route duy nhất `PUT /views` (`ViewController@sync`)**.
  - Trình duyệt gửi toàn bộ mảng `tabs` kèm cấu hình `config` và tab mặc định `def`.
  - Phía máy chủ kiểm tra các ràng buộc bắt buộc (BR11): luôn giữ ít nhất một tab List; tab Dashboard và Messages tối đa một; tab Timeline và Messages chỉ được phép tồn tại ở phạm vi dự án.
  - Quá trình lưu diễn ra trong một Database Transaction: xóa các bản ghi view cũ của đối tượng và tạo mới danh sách tab theo đúng thứ tự `position`.
  - Để đơn giản hóa và tập trung cho nhóm nhỏ, hệ thống loại bỏ các tính năng gây thừa tải như đổi icon tab, nhân bản tab (Make a copy); chỉ giữ lại tính năng Lưu chế độ xem (Save view) và Hoàn nguyên (Revert to last save).
- **Section và Field tùy biến (`FieldService`, `FieldController`):**
  - Section là option của một field đặc biệt do hệ thống tạo. Giá trị field của các việc được lưu trữ dưới dạng JSON trong cột `field_values`.
  - Thao tác xóa field hoặc xóa option section được thực hiện trong một lô của `AuditService`, tự động dọn dẹp các giá trị liên quan trong `field_values` của việc (page và tệp không có field) và trả về `batch_id` cho phép người dùng bấm Undo phục hồi lại nguyên trạng.

### 3.3.4. Dự án và Thành viên

*Use case: UC16–UC20, UC22.*

- `ProjectService` quản lý vòng đời dự án: tạo dự án mới (gán người tạo làm Owner duy nhất), đổi tên, màu sắc, lưu trữ (Archived - chuyển toàn bộ dự án sang chế độ chỉ đọc) và xóa mềm đưa vào Thùng rác.
- `MembershipService` quản lý thành viên: mời qua email (2026-11-21: email đã có tài khoản thì `add()` thêm thẳng vào dự án, gửi email "X added you to Y" và dòng `added` ở Inbox; email chưa có tài khoản nhận lời mời có link 7 ngày) hoặc qua liên kết mời trực tiếp (`/invitations/{token}`). `leave()` cho thành viên không phải Chủ dự án tự rời (`DELETE /projects/{project}/membership`), hệ quả như bị gỡ, không có Undo. Hộp thoại Chia sẻ (Share dialog) tương tác qua API `POST /projects/{project}/invite-link` với các hành động bật/tắt/tạo lại link (`action = on|reset|off`).
- **Trao đổi qua Messages:** Tab Messages trong dự án hiển thị danh sách các chủ đề thảo luận chung (lưu trong `taskState.messages`), cho phép thành viên gửi bài viết mới và trả lời bên dưới (mỗi câu trả lời là một bản ghi comment gắn với message). Xóa message sẽ xóa kèm toàn bộ câu trả lời trong cùng một lô audit và hỗ trợ Undo khôi phục đầy đủ.
- **Bảng điều khiển Hoạt động (Activity Panel):** Activity không chiếm dụng một tab riêng mà được thiết kế thành một bảng trượt bên phải (slide-over panel) mở từ nút Activity ở đầu trang dự án (`shared/activity`). Dữ liệu tải từ `GET /projects/{project}/activity`, hỗ trợ lọc theo từng thành viên (kể cả cựu thành viên đã rời dự án) và cho phép Chủ dự án khôi phục trực tiếp các mục đã bị xóa nhầm.

### 3.3.5. Tài liệu, Tệp đính kèm và Page

*Use case: UC23, UC24, UC38.*

- `DocumentService` quản lý thống nhất ba loại tài nguyên: tệp tải lên, liên kết web và các trang ghi chú (Page).
- **Tệp đính kèm (`Attachment`):** Giới hạn dung lượng tối đa 100 MB, lưu trữ tại thư mục riêng tư của Laravel ngoài `public/`, chủ động chặn các phần mở rộng nguy hiểm (thực thi, kịch bản như `.php`, `.exe`, `.sh`). Phục vụ tệp thông qua `DocumentController` có kiểm tra Policy và ép buộc header `Content-Disposition: attachment`.
- **Trang ghi chú (Page):** Trình soạn thảo Tiptap lưu trữ nội dung kép: dạng JSON ở `pages.content` để hiển thị giàu tính năng và dạng văn bản thuần ở `content_text` để phục vụ tìm kiếm. Trang Page có thể được ghim thành một tab trên thanh điều hướng của dự án.
- **Move to (2026-11-21):** `DocumentService::moveAttachment` chuyển tệp/link nằm thẳng ở dự án hoặc My files (Undo ở trình duyệt: chuyển ngược, đặt lại Category); `movePage` chuyển page trong một lô `AuditService` có dòng `moved` đầu lô (Undo đảo lại như `updated`), gỡ tab ghim ở nơi cũ và liên kết Add page trùng ở nơi mới; ảnh, tệp trong page đi theo, bình luận giữ nguyên và ẩn khi page ở My files.
- **Markdown và công thức (2026-11-21, 2026-11-22):** `markdown-read.js` (thư viện `marked`, GFM) đổi chữ Markdown thành HTML để `tiptap.js` đọc theo schema editor: dán chữ Markdown, tải tệp `.md` lên Documents thành page. `tex.js` vẽ công thức LaTeX bằng KaTeX (`@tiptap/extension-mathematics`); cả hai chỉ tải lười cùng editor, không vào bundle chính. Máy chủ `Support\Html` giữ `data-type` (inline-math, block-math) và `data-latex` (≤ 2000 ký tự); bình luận đã lưu vẽ công thức bằng `window.kairoTex`.
- **Theo dõi chỉnh sửa đồng thời (Presence, BR21):** Để tránh việc hai người cùng sửa đè nội dung nhau mà không cần dựng cụm WebSocket phức tạp, hệ thống sử dụng Laravel Cache: trình duyệt gửi nhịp tim định kỳ mỗi 20 giây tới `POST /pages/{page}/editing`, lưu khóa `page-editing:{id}` với thời gian sống (TTL) 45 giây. Khi người khác mở trang, hệ thống sẽ hiển thị cảnh báo "X đang chỉnh sửa trang này".
- **Lịch sử phiên bản Page (Page History):** Lịch sử lưu trữ của Page được trích xuất trực tiếp từ các bản ghi `audit_logs` tương ứng. Người dùng có thể xem lại nội dung tại bất kỳ mốc thời gian nào và bấm "Khôi phục phiên bản này" (`POST /audit-logs/{log}/restore`) để phục hồi nội dung một cách an toàn.

### 3.3.6. Lập kế hoạch (Schedule & Time-blocking)

*Use case: UC25–UC27, UC30.*

- **Hai trang riêng (cập nhật 2026-11-08):** **Planner** (`/planner`, bảng cột ngày, không nạp FullCalendar) và **Schedule** (`/schedule?view=day|week|month`, lưới FullCalendar `timeGridDay`, `timeGridWeek`, `dayGridMonth`, bước 15 phút; nút icon, chế độ nhớ trong `localStorage`; `/` chuyển tới `/schedule`). Cả hai dùng chung khay **Unscheduled (n)** thay cột Waiting cố định: nút ở đầu trang mở ngăn bên phải, có Filters theo dự án và nguồn lịch, Sort Due date / Alphabetical / Project, Reschedule all và nút "Put in first free slot" ở mỗi dòng; việc lỡ có nhãn Missed.
- **Ba mốc thời gian tách bạch:** hạn (`tasks.due_at`, không bao giờ bị lên kế hoạch tự dời), kế hoạch theo ngày chưa có giờ (`tasks.planned_on`), kế hoạch có giờ (`time_blocks`); thêm `tasks.estimate_minutes` (thời lượng ước tính) (BR30).
- **Planner** (`planner/partials/board`, hàm thuần `resources/js/planner-days.js` có tệp kiểm `planner-days.check.mjs`; cập nhật 2026-11-11 theo Super Productivity): cột "From previous days" (việc trễ kế hoạch hoặc có khối lỡ) và 15 cột ngày từ hôm nay (màn hẹp 5), rộng 300px, cuộn tới cột cuối thì tự thêm 7 ngày, cả bảng cuộn chung; đầu cột có icon mặt trời (hôm nay) hoặc Today, Tomorrow, thứ kèm ngày, `Planned / Available` dạng `1h 30m / 8h` (Available = nguyên giờ làm việc; Planned cộng thêm độ dài trọn của sự kiện có độ dài chưa ẩn, chưa thành việc; BR26, chỉ có ở Planner) và số việc khi trên 5. Bấm sự kiện trên Planner mở menu (Open link, Convert to task với sự kiện của nguồn Task, Hide). Mỗi cột có ba phần: chưa có giờ (kèm hộp **+ Add**: tiêu đề, dự án, ước tính), có giờ (khối giờ và sự kiện bận), hạn (việc chưa xong có hạn trong ngày và sự kiện kiểu hạn chưa thành việc). Kéo thả giữa các cột bằng HTML5 Drag and Drop; kế hoạch nằm sau hạn (hạn bị đổi sớm hơn hoặc việc đã quá hạn) gắn nhãn đỏ "After due" (BR25).
- **Bố cục màn hình lưới (Schedule):**
  - Khay **Unscheduled** mở ở ngăn bên phải (xem trên).
  - Lưới giờ **FullCalendar**: hiển thị các khối giờ cá nhân (`time_blocks`) và sự kiện lịch ngoài `.ics` có độ dài (khối bận nền trung tính, viền trái 3px, chỉ đọc; rê hoặc bấm xem đủ thông tin của sự kiện). Không có hàng Due và hàng cả ngày (`allDaySlot` tắt): hạn của ngày hiện bằng huy hiệu cờ ⚑ tròn không số ở tiêu đề mỗi ngày (mọi chế độ), danh sách hạn ở tooltip; việc có ngày kế hoạch chưa có giờ tự xếp vào đầu giờ làm việc. Có nhãn Start/End giờ làm việc, phần đã qua của hôm nay tô mờ, việc tự xếp tràn quá End gạch đỏ kèm huy hiệu `! n` ở đầu cột; không lùi về quá khứ được, nút mặt trời thay Today; không hiện Planned / Available. Month: ô đều nhau cuộn trong ô, hôm nay khoanh tròn, chỉ hiện kế hoạch (khối giờ, `planned_on`) và lịch bận `.ics`, không hiện thẻ hạn.
  - **Ngăn Schedule day panel** (Đợt 8, `planner/partials/day-panel`, `modules/day-panel.js`): nút trên thanh trên (không có ở trang Schedule) mở ngăn bên phải rộng 440px, nhớ trạng thái mở; nội dung là `/schedule?view=day&embed=1` trong iframe; kéo việc từ List, Board, Calendar, Planner thả vào giờ trong ngăn; bấm ô giờ trống để thêm việc vào My tasks kèm khối giờ. Ngăn chen cạnh nội dung ở My tasks, dự án, Planner, phủ lên ở trang khác; loại trừ với ngăn Lịch (cùng rộng 440px).
- **Tương tác kéo thả (`plannerSync`):**
  - Kéo một việc từ khay Unscheduled thả vào lưới giờ: gọi API `POST /time-blocks` tạo khối giờ mới.
  - Dời vị trí hoặc kéo giãn khối giờ: gọi API `PATCH /time-blocks/{block}` cập nhật `start_at` và `end_at`.
  - Xóa khối giờ: gọi API `DELETE /time-blocks/{block}` có hỗ trợ Undo trong Toast.
  - Thả việc từ khay Unscheduled vào ô ngày của Month: đặt ngày kế hoạch (`planned_on`).
  - Bấm ô giờ trống: nhập tiêu đề để tạo việc (My tasks) kèm khối giờ tại đó; việc có ngày kế hoạch tự xếp ở đầu giờ làm việc, kéo sang giờ khác thì thành khối giờ (máy chủ xóa `planned_on`).
  - Khối giờ kết thúc sau hạn bị chặn ở cả trình duyệt (hoàn lại ngay) và máy chủ (`PlannerService::checkTimes`, 422), trừ việc đã quá hạn (BR25).
- **Thuật toán "Xếp vào ô trống đầu tiên" (`firstFree`, hàm thuần trong `resources/js/planner-days.js`):** xếp nhanh một việc (dài bằng ước tính, mặc định 60 phút) vào khoảng trống gần nhất trong giờ làm việc, bỏ qua ngày nghỉ và sự kiện bận chưa ẩn; chỉ tìm trước hạn (mốc cuối là 14 ngày tới hoặc hạn, cái nào đến trước), không còn chỗ thì báo "No free slot before the due date" (BR23).
- **Thanh việc đang làm (`nowBar`):** Hiển thị trên thanh trên của ứng dụng (`app-shell`) ở mọi trang (kể cả Inbox, Projects, Settings); bấm tên việc hoặc "Next" mở panel chi tiết ngay tại trang. Tự động đếm ngược thời gian còn lại của khối giờ hiện tại và đổi màu cảnh báo, cho phép đánh dấu hoàn thành việc ngay tại chỗ (BR29).

### 3.3.7. Tích hợp Lịch và Email

*Use case: UC28–UC33.*

**Nguồn lịch `.ics` ngoài:**
- `IcsSyncService` tải tệp iCalendar từ các nguồn giáo dục/công việc (như Moodle trường học, Google Calendar), sử dụng thư viện `sabre/vobject` để phân tích cú pháp và mở rộng các quy tắc lặp (`expand()`).
- **An toàn mạng (NFR04, NFR05):** Kiểm tra chống tấn công SSRF bằng cách phân giải IP trước khi tải, từ chối toàn bộ dải IP nội bộ và loopback, ghim IP qua tùy chọn `CURLOPT_RESOLVE`, và ngắt kết nối nếu tệp vượt quá giới hạn 5 MB thông qua theo dõi tiến trình (`progress`).
- Việc tạo từ sự kiện theo **loại nguồn** (`calendar_sources.kind`): Task (`kind` = `task`) đưa mọi sự kiện mới từ hôm nay thành việc `todo` ở My tasks, Event (`kind` = `event`) chỉ là giờ bận, không Convert được (422); "Convert to task" chỉ nhận sự kiện của nguồn Task (BR32). Sự kiện có độ dài (không cả ngày, tối đa 24 giờ) thành việc có ước tính bằng độ dài, khối giờ đúng giờ sự kiện (chưa kết thúc), hạn là lúc kết thúc (`IcsSyncService::makeTask`); sự kiện đã thành việc không còn là giờ bận. `CalendarEvent::isPoint()` (không có độ dài hoặc cả ngày) quyết định cách hiện: mốc hạn hay khối bận. Một sự kiện tối đa một việc: bấm lại thì báo "Already a task".
- Ẩn từng sự kiện (`PATCH /calendar-events/{event}`, cột `calendar_events.hidden_at`): sự kiện ẩn không hiện, không tính bận; vẫn hiện mờ (nút mắt gạch) ở ngăn Lịch để bỏ ẩn; đồng bộ lại vẫn giữ cờ ẩn (BR35).
- Lệnh Artisan `calendars:sync` được Scheduler chạy mỗi 5 phút, chỉ đồng bộ nguồn chưa đồng bộ được lần nào hoặc đã quá `sync_minutes` từ lần thành công cuối (`CalendarSource::isDue()`, chừa 1 phút cho độ trễ của lần chạy trước).

**Xuất lịch `.ics`:**
- `IcsExportService` sinh tệp `VCALENDAR` chuẩn mực bằng thư viện `sabre/vobject`.
- Đường dẫn xuất dạng `GET /calendar/{token}.ics` được đặt ngoài nhóm middleware `web` (không yêu cầu session hay CSRF cookie) để các ứng dụng lịch bên ngoài như Google Calendar có thể định kỳ tải về.
- Chỉ xuất các khối giờ và hạn chót của những việc `todo` do chính người dùng phụ trách (không xuất việc của người khác, việc trong Trash hay việc đã hoàn thành) nhằm đảm bảo tính riêng tư và không làm rác lịch Google (BR34).

**Email-to-Task:**
- Mỗi người dùng sở hữu một địa chỉ nhận thư mang token bí mật riêng. Webhook tiếp nhận thư được bảo vệ bằng chữ ký số HMAC-SHA256 (Mailgun) và cơ chế chống phát lại/trùng lặp theo cặp `(user_id, message_id)`. Bóc tách tự động tiêu đề, nội dung văn bản và tệp đính kèm; thư gửi tới địa chỉ riêng vào thẳng My tasks, thư gửi tới địa chỉ dự án `{token}+p{id}@INBOUND_EMAIL_DOMAIN` vào thẳng dự án (người gửi là Chủ dự án hoặc Biên tập, dự án chưa lưu trữ), không thì vào My tasks; mỗi email thành việc ghi một dòng Inbox (`email_task`, `email_project`, `email_issue` kèm lý do và số tệp bị bỏ) (BR33).

### 3.3.8. Thông báo và Báo cáo Đóng góp

*Use case: UC34–UC36, UC41.*

- **Ba kênh thông báo:** dòng trong Inbox (luôn có, mục 3.3.2), thông báo trình duyệt khi đang mở Kairo (trình duyệt hỏi `GET /inbox/peek`, không báo khi `quiet`) và email theo từng công tắc ở Settings › Notifications (US30). Không có ô chọn nhịp gửi.
  - Lệnh `notifications:send` chạy mỗi phút: email nhắc theo bốn mốc của hạn: 7 ngày trước, 1 ngày trước, 1 giờ trước, khi tới hạn (`ReminderService`, `reminder_logs` chống gửi trùng, BR36), email buổi sáng "Your day", email gom @mention, bình luận, việc được giao, việc mình giao đã xong tối đa 2 giờ một lần, email quá hạn hằng tuần (`DigestService`).
  - Giờ gửi theo **Do not disturb** của người nhận (`ReminderService::allowedAt`): Pause notifications (`notify_paused_until`), khung giờ không nhận và ngày nghỉ (`quiet_*`), Out of office có dừng email (`away_ranges`, `away_pause`); giờ làm việc (`working_hours`) chỉ quyết định mốc đầu ngày (BR37).
  - Thư phát sinh trong request (lời mời, "hết bị chặn") đi qua hàng đợi `database` sau khi commit; thư của lệnh định kỳ và thư thử gửi ngay.
- **Dashboard & Báo cáo Đóng góp thành viên (`MyTasksService`):**
  - Cung cấp 4 thẻ chỉ số tiến độ tổng quan (số việc, việc hoàn thành, tổng Story points, việc quá hạn).
  - Bảng Đóng góp thành viên (Contribution Table) tổng hợp dữ liệu thực tế: số lượt cập nhật (`updates` được gộp theo cửa sổ 5 phút trên việc và page), số bình luận/thảo luận còn hoạt động (`comments`). Đặc biệt, số liệu của cựu thành viên đã rời dự án (`former`) vẫn được bảo lưu chính xác để phục vụ đánh giá cuối kỳ môn học.
  - Hỗ trợ xuất minh chứng đóng góp (`ProjectController::exportContribution`) dưới hai định dạng: bản in PDF được render từ máy chủ và tệp CSV chuẩn UTF-8 BOM có cơ chế chống tiêm công thức độc hại (chèn dấu nháy đơn trước các ký tự `=`, `+`, `-`, `@`).

### 3.3.9. Lịch sử và Khôi phục (Audit Trail & Trash)

*Use case: UC39–UC40.*

Đây là một trong hai trụ cột khác biệt lớn nhất của Kairo, được hiện thực hóa ở mức máy chủ một cách nghiêm ngặt:

- **Trait `Auditable` (`app/Models/Concerns/Auditable.php`):** Khai báo trên các model nghiệp vụ danh sách các sự kiện (`events`), trường cần theo dõi (`fields`), quan hệ xóa tầng (`cascade`) và trường loại trừ (`except`).
- **Singleton `AuditService`:**
  - **Bắt buộc thao tác trong Lô:** Mọi thao tác xóa dữ liệu trên hệ thống bắt buộc phải được thực thi thông qua `AuditService::batch(fn () => ...)`. Nếu gọi hàm xóa trực tiếp ngoài lô, hệ thống sẽ ném ra `LogicException`.
  - **Cơ chế Hoàn tác (Undo):** `batch()` trả về mã `batch_id` duy nhất. Người dùng có thể bấm nút Undo trên Toast trong vòng 60 giây để đảo ngược toàn bộ các thay đổi trong lô (phục hồi bản ghi xóa mềm, tạo lại bản ghi xóa cứng từ `old_values`, trả lại giá trị cũ khi sửa).
  - **Gộp nhật ký 5 phút (BR39):** Các thao tác chỉnh sửa liên tiếp trên cùng một trường bởi cùng một người dùng trong vòng 5 phút sẽ được tự động gộp thành một dòng log duy nhất ghi nhận giá trị ban đầu và giá trị cuối cùng.
  - **Thùng rác cá nhân (`/trash`):** Mỗi người dùng có một trang Thùng rác riêng lưu trữ các mục do chính mình xóa. Người dùng có thể mở xem chi tiết ở chế độ chỉ đọc trước khi quyết định bấm "Khôi phục". Lệnh chạy nền `trash:purge` tự động dọn sạch các mục nằm trong Thùng rác quá 30 ngày.

## 3.4. Một HTTP request đi qua các lớp như thế nào

Ví dụ: người dùng kéo một việc từ khay Unscheduled thả vào khung giờ 09:00–10:00 trên lưới Schedule (UC26).

1. **Route & Middleware:**
   - Trình duyệt gửi `POST /time-blocks` kèm CSRF token và dữ liệu `{ task_id, start, end }`.
   - Request đi qua `routes/modules/planner.php`, được kiểm tra đăng nhập bởi middleware `auth` và kiểm tra tài khoản hoạt động bởi `EnsureAccountActive`.
2. **Controller và kiểm tra dữ liệu:**
   - `TimeBlockController@store` tiếp nhận request.
   - Dữ liệu được xác thực ngay trong Controller bằng `$request->validate()` (có đủ `task_id`, `start`, `end` đúng định dạng ngày giờ).
   - Kiểm tra quyền truy cập thông qua Policy: gọi `$this->authorize('update', $task)` để đảm bảo người dùng có quyền chỉnh sửa việc này.
3. **Service & Quy tắc nghiệp vụ:**
   - Controller chuyển tiếp dữ liệu sang `PlannerService`.
   - `PlannerService` kiểm tra các quy tắc nghiệp vụ: việc phải `todo`, không là mốc và do chính người dùng phụ trách (BR23); giờ kết thúc phải sau giờ bắt đầu và chưa qua (`checkTimes`); khối kết thúc sau hạn bị từ chối, trừ việc đã quá hạn (BR25); tìm các khối giờ hoặc sự kiện lịch chưa ẩn bị trùng để đưa ra cảnh báo (BR24). Tạo khối thành công thì xóa ngày kế hoạch (`planned_on`) của việc (BR30).
4. **Model & Database Transaction:**
   - Model `TimeBlock` được khởi tạo và lưu vào cơ sở dữ liệu MySQL thông qua Eloquent với truy vấn tham số hóa an toàn.
   - Tạo và dời khối giờ không ghi `audit_logs` (BR39); trait `Auditable` của `TimeBlock` chỉ ghi khi xóa khối để Undo được.
5. **JSON Response & Đồng bộ giao diện:**
   - Controller trả về JSON (201) chứa khối giờ vừa tạo kèm `warnings` (`overlap` khi chồng giờ, `late` khi kết thúc sau hạn của việc đã quá hạn).
   - Module `modules/planner.js` tại trình duyệt nhận kết quả, cập nhật FullCalendar và bỏ việc khỏi khay Unscheduled.

![Hình 3.1. Luồng xử lý một HTTP request qua các lớp](assets/chapter_03/request_flow.png)

*Hình 3.1. Luồng xử lý một HTTP request qua các lớp*

*Nguồn: Nhóm tự vẽ.*

## 3.5. Các quyết định kỹ thuật quan trọng

**Bảng 3.3. Tổng hợp các quyết định kỹ thuật quan trọng**

| Vấn đề kỹ thuật | Phương án cân nhắc | Lựa chọn chính thức | Lý do quyết định |
| --- | --- | --- | --- |
| Kiến trúc ứng dụng | SPA (React/Vue) + REST API tách rời | Server-rendered Blade + Tailwind CSS 4 + Alpine.js | Đề tài nặng về quy tắc nghiệp vụ và phân quyền máy chủ hơn là hiệu ứng giao diện; viết MVC một lần tránh trùng lặp logic; CSRF, Session, escape XSS có sẵn |
| Tái sử dụng Mockup | Chép lại mã nguồn, viết lại toàn bộ giao diện và Store JS | Dùng lại trực tiếp view mockup qua store `tasks.js` và cầu nối `modules/organize.js` | Tiết kiệm hơn 3.000 dòng mã; đảm bảo giao diện trang thật khớp 100% với mockup 19 màn hình đã được duyệt; cơ chế `Alpine.effect` đồng bộ ngầm rất mượt mà |
| Đồng bộ tab chế độ xem | Mỗi thao tác thêm, sửa, xóa, đổi icon là một API riêng | Một API duy nhất `PUT /views` đồng bộ nguyên mảng tab (`ViewController@sync`) | Tránh xung đột thứ tự; đơn giản hóa backend; nhóm nhỏ không cần quản lý nhiều biến thể view; kiểm tra toàn vẹn danh sách tab trong một Transaction |
| Phạm vi xem của Schedule | Một trang nhiều chế độ hoặc tách Planner khỏi lưới giờ | Hai trang: Planner (`/planner`, cột ngày) và Schedule (`/schedule`, lưới Ngày, Tuần, Tháng; Month chỉ hiện kế hoạch và lịch bận) | Planner cho thấy ngày nào kín, ngày nào trống, lưới để chỉnh từng khối giờ; tách trang để Planner không nạp FullCalendar (decision 2026-11-08) |
| Xây dựng lưới giờ | Tự viết HTML5 Drag-and-drop thuần | Thư viện FullCalendar 6.1 (MIT) | Tự viết tốn hàng nghìn dòng mã và dễ phát sinh lỗi hiển thị sự kiện song song; FullCalendar 6.1 hoạt động rất ổn định với chế độ TimeGrid |
| Quản lý Chủ dự án | Lưu cột `projects.owner_id` và bảng `project_members` | Cột sinh `owner_flag` kết hợp chỉ mục duy nhất tại `project_members` | Duy trì duy nhất một nguồn chân lý (Single Source of Truth); CSDL MySQL tự động bảo đảm quy tắc BR13 (mỗi dự án chỉ có đúng một Owner) |
| Thứ tự sắp xếp tùy biến | Đánh số nguyên thứ tự `int` và cập nhật lại cả danh sách | Hai cột `position` và `my_position` kiểu `DOUBLE` | Kéo thả vào giữa hai phần tử chỉ cần tính trung bình cộng số thực, không phải chạy vòng lặp cập nhật lại toàn bộ bảng CSDL |
| Lưu trữ giá trị Field | Bảng quan hệ EAV (Entity-Attribute-Value) | Cột JSON `field_values` trên các bảng đối tượng | Đọc một truy vấn là có đủ toàn bộ giá trị field; MySQL hỗ trợ trích xuất và lọc trực tiếp trên JSON; không làm phình bảng quan hệ |
| An toàn xóa và Phục hồi | Xác nhận qua hộp thoại cảnh báo | Bắt buộc xóa trong lô `AuditService::batch()` + Toast Undo 60 giây | Thao tác nhanh không bị ngắt quãng; người dùng có thể đổi ý phục hồi ngay lập tức; mục xóa được chuyển vào Thùng rác 30 ngày |
| Theo dõi chỉnh sửa Page | Cài đặt WebSockets (Laravel Reverb / Pusher) | Laravel Cache lưu trạng thái `page-editing:{id}` với TTL 45 giây | Tiết kiệm tài nguyên máy chủ; không cần duy trì kết nối Socket phức tạp; đáp ứng hoàn hảo yêu cầu cảnh báo người đang mở sửa |
| Minh chứng đóng góp | Chỉ đếm số commit Git | Bảng Contribution thật: đếm lượt `updates` gộp 5 phút và `comments` còn sống | Commit Git không phản ánh đầy đủ hoạt động thảo luận và quản lý việc; bảo lưu số liệu của cựu thành viên đã rời nhóm |

## 3.6. Quá trình phát triển

Quá trình phát triển hệ thống được tổ chức thành các giai đoạn chặt chẽ:

1. **Giai đoạn 1 & 2 (Khảo sát, Phân tích và Thiết kế):** Hoàn thành khảo sát 5 sản phẩm tương tự, xây dựng bộ đặc tả 43 Use Case, 41 Quy tắc nghiệp vụ (BR, nay là 43 sau khi bổ sung và đánh số lại), thiết kế CSDL 19 bảng (`erd.dbml`, nay 24 bảng) và vẽ sơ đồ trình tự cho các use case phức tạp.
2. **Giai đoạn 3 (Thiết kế Mockup và Kiểm thử người dùng):** Xây dựng hoàn chỉnh bản mockup 19 màn hình chạy được với dữ liệu mẫu (`MockData`), thông qua hai lượt rà soát thiết kế độc lập (`kairo-design-reviewer`) với 37 lỗi được khắc phục triệt để.
3. **Giai đoạn 4 (Hiện thực hóa mã nguồn Backend & Đồng bộ):**
   - Triển khai theo từng module khép kín: Tầng dữ liệu → Audit Trail → Tài khoản → Việc & Inbox → My tasks & Field → Dự án & Thành viên → Bình luận & Messages → Lịch & Schedule → Tài liệu & Page → Dashboard & Đóng góp.
   - Áp dụng nguyên tắc lập trình tinh gọn (Ponytail) nhằm loại bỏ các lớp trừu tượng thừa, tận dụng tối đa sức mạnh có sẵn của Laravel 13.
   - Toàn bộ 381 test case được xây dựng song song với mã nguồn, đảm bảo độ bao phủ các luồng nghiệp vụ và kiểm tra đối nghịch bảo mật.

## 3.7. Nhật ký sử dụng AI (AI Development Log)

**Bảng 3.4. Nhật ký sử dụng AI trong phát triển hệ thống**

| Nhiệm vụ (Task) | Công cụ AI | Đầu vào / Ngữ cảnh | Kết quả AI | Quyết định của nhóm | Kiểm tra / Xác minh |
| --- | --- | --- | --- | --- | --- |
| Thiết kế CSDL và quy tắc nghiệp vụ | Claude Code / Antigravity | Yêu cầu đồ án IS207, ghi chú khảo sát Vikunja, Asana | Đề xuất lược đồ 19 bảng, cột sinh `owner_flag`, các quy tắc BR01–BR22 | Chấp nhận và tinh chỉnh để tương thích tốt với MySQL 8.4 | Viết file `erd.dbml`, kiểm tra bằng `DataLayerTest` |
| Xây dựng Mockup giao diện | Claude Code | Đặc tả use case, bảng màu Tailwind CSS 4, Lucide icons | Bộ mockup 19 màn hình hoàn chỉnh bằng Blade và Alpine.js | Giữ lại làm chuẩn mực giao diện; xóa ngày 2026-11-17 khi trang thật đã thay hết | Rà soát độc lập bằng agent `kairo-design-reviewer` |
| Hiện thực hóa Audit Trail máy chủ | Antigravity / Claude Code | Đặc tả UC39, UC40, quy tắc hoàn tác lô và gộp 5 phút | Trait `Auditable`, singleton `AuditService`, kiểm tra đối nghịch quyền | Áp dụng bắt buộc: mọi thao tác xóa phải chạy qua `AuditService::batch()` | 12 test cases trong `AuditTrailTest` và `AuditAdversarialTest` đạt 100% |
| Tái sử dụng Mockup trên trang thật | Antigravity | Nhu cầu không viết lại 2.000 dòng JS giao diện | Cầu nối `modules/organize.js` dùng `Alpine.effect` đồng bộ ngầm với API | Chọn giải pháp này thay vì viết lại SPA hay tách riêng view | Kiểm tra trực quan trên trình duyệt và qua các bài test tích hợp |
| Tinh gọn module Lập kế hoạch và Tab view | Antigravity | Nhận thấy Schedule tháng và route sửa tab lẻ tẻ gây dư thừa | Tối ưu Schedule chỉ dùng Ngày/Tuần; gộp route sửa tab thành `PUT /views` | Chốt quyết định vào `decision.md` và tinh gọn mã nguồn | Chạy `ScheduleTest` và `MyTasksTest` đạt 100% |
