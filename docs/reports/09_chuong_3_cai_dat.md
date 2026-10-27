# Chương 3. Cài đặt và quá trình phát triển

Chương này trình bày bộ công nghệ, cấu trúc mã nguồn, cách cài đặt từng module theo thiết kế ở Chương 2, đường đi của một request qua các lớp, các quyết định kỹ thuật và nhật ký sử dụng AI.

## 3.1. Bộ công nghệ sử dụng

**Bảng 3.1. Bộ công nghệ sử dụng**

| Thành phần | Công nghệ | Đáp ứng yêu cầu | Trạng thái |
| --- | --- | --- | --- |
| Backend | PHP 8.3 trở lên, Laravel 13 (MVC) | PHP là backend chính; framework hỗ trợ MVC | Đã cài |
| CSDL | MySQL/MariaDB, Eloquent ORM, migration, seeder | CSDL chính; query có binding chống SQL injection | Dự kiến |
| Xác thực | Laravel Breeze 2.4 (stack Blade) | Đăng ký, đăng nhập, quên mật khẩu, session, băm mật khẩu | Đã cài |
| Phân quyền | Laravel Policy, Gate, middleware | Kiểm tra quyền ở máy chủ | Dự kiến |
| Giao diện | Blade, Tailwind CSS 4 (Vite, `@tailwindcss/forms`), Alpine.js, biểu tượng `lucide-static` | HTML/CSS/JS; Tailwind được phép | Đã dùng trong mockup |
| Lưới giờ kéo thả | FullCalendar 6.1 (MIT): `@fullcalendar/core`, `daygrid`, `timegrid`, `interaction` | Kéo thả, kéo giãn khối giờ, thả việc từ danh sách ngoài | Đã dùng trong mockup |
| Soạn page | Tiptap 3.32 (trên ProseMirror, MIT), nạp lười khi mở page | Nội dung lưu dạng JSON vào `pages.content`, kèm `content_text` để tìm; có bảng, checklist, khối mã, ảnh | Đã dùng trong mockup |
| Đọc và tạo `.ics` | sabre/vobject | Thư viện PHP đọc iCalendar, tính luật lặp, tạo file lịch xuất; thay cho `node-ical`, `ical.js` của Node | Dự kiến |
| Nhận email | Webhook của dịch vụ email đến, mặc định Mailgun (có chữ ký HMAC); SendGrid Inbound Parse là phương án thay thế | Email-to-Task | Dự kiến |
| Lưu tệp | Laravel Filesystem, ổ `local` riêng tư | Tệp đính kèm không để trong `public` | Dự kiến |
| Gửi email | Laravel Mail (SMTP; Mailpit khi chạy local) | Email nhắc theo hạn, email tổng hợp (Inbox, @mention, bình luận), đặt lại mật khẩu, lời mời vào dự án | Dự kiến |
| Chạy nền | Laravel Scheduler (một dòng cron `schedule:run`), hàng đợi driver `database` | Đồng bộ `.ics` định kỳ; mỗi phút kiểm tra thông báo | Dự kiến |
| Kiểm thử | PHPUnit 12; script `node` cho hàm thuần của giao diện | Test luồng chính, phân quyền | Đã cài |
| Định dạng mã | Laravel Pint | Format, linting | Đã cài |
| Quản lý mã nguồn | Git, GitHub | Issue, branch, Pull Request | Đang dùng |

Vite và npm thuộc nhóm "Node chỉ là toolchain": chỉ dùng để build giao diện, mọi nghiệp vụ chạy ở PHP.

## 3.2. Cấu trúc mã nguồn

Repo hiện có **bản mockup giao diện chạy được** (mục 3.2.2), phần xác thực của Breeze và **khung backend theo module** (mục 3.2.1). Mockup dùng dữ liệu giả, không có CSDL, để nhóm chốt luồng và giao diện trước khi viết backend. Khung gồm route, controller, service, policy, view và JS của từng module dưới dạng file rỗng, đặt theo quy ước thư mục của Laravel; nội dung được cài ở giai đoạn tiếp theo. CSDL (3.2.3) là cấu trúc dự kiến.

Mã nguồn chia thành 10 module, mỗi module một tên dùng trong tên file và thư mục. Chín module ở mục 2.3.3 giữ nguyên, riêng Tích hợp lịch và email (3.3.7) tách làm hai vì hai phần độc lập với nhau:

**Bảng 3.2. Các module trong mã nguồn**

| Tên | Module | Use case |
| --- | --- | --- |
| `account` | Tài khoản | UC01–UC03 |
| `tasks` | Việc và Inbox | UC04–UC10 |
| `organize` | Tổ chức việc (view, section, field, My tasks) | UC11–UC14 |
| `projects` | Dự án, bình luận, Messages | UC15–UC19 |
| `documents` | Tài liệu | UC20–UC21 |
| `planner` | Lập kế hoạch | UC22–UC24 |
| `calendars` | Nguồn lịch `.ics` | UC25–UC27 |
| `email` | Email-to-task, địa chỉ nhận, xuất lịch | UC28–UC30 |
| `notifications` | Thông báo và báo cáo | UC31–UC33 |
| `admin` | Quản trị | UC34–UC35 |

### 3.2.1. Backend

```text
app/
├── Http/
│   ├── Controllers/        # Auth (Breeze), Profile, Inbox, MyTasks, Task, TaskDependency, Field, View,
│   │                       # Project, ProjectMember, Comment, Message, Attachment, Document, Page,
│   │                       # Planner, TimeBlock, CalendarSource, CalendarEvent,
│   │                       # InboundEmail (webhook), InboxAddress, CalendarExport,
│   │                       # NotificationSettings, Dashboard, Admin\User, Admin\AuditLog
│   ├── Requests/           # Form Request: kiểm tra dữ liệu đầu vào
│   └── Middleware/         # EnsureAccountActive (chặn tài khoản bị khóa), EnsureUserIsAdmin; đăng nhập dùng `auth` của Laravel
├── Models/                 # User, WorkingHour, Project, ProjectMember, Task, Field, View,
│                           # TimeBlock, Attachment, Page, Message, Comment, CalendarSource, CalendarEvent,
│                           # InboundEmail, ReminderLog, AuditLog
├── Policies/               # TaskPolicy, ProjectPolicy, FieldPolicy, ViewPolicy, TimeBlockPolicy,
│                           # CalendarSourcePolicy, AttachmentPolicy, PagePolicy, CommentPolicy, MessagePolicy
├── Services/               # TaskService, MyTasksService, FieldService, ProjectService, MembershipService,
│                           # DocumentService, CommentService, PlannerService, IcsSyncService, EmailToTaskService,
│                           # IcsExportService, ReminderService, DigestService,
│                           # DashboardService, AuditService
├── Jobs/                   # SyncCalendarSource
└── Console/Commands/       # SyncCalendars (calendars:sync), SendNotifications (notifications:send)
routes/
├── web.php                 # Mockup, xác thực (auth.php), rồi tự nạp mọi file trong modules/
├── modules/<module>.php    # Route web và route JSON của từng module (10 file), gồm cả route kéo thả
└── console.php             # Lịch Scheduler (đồng bộ .ics mỗi 15 phút, thông báo mỗi phút)
tests/
├── Unit/                   # Service: khối giờ, khối lỡ, đồng bộ .ics, ánh xạ email, mốc nhắc
└── Feature/<Module>/       # Luồng chính, phân quyền theo vai trò, webhook email; AppShellTest kiểm tra shell thật
```

### 3.2.2. Frontend

Mockup:

```text
app/Http/Controllers/MockupController.php   # GET /mockup/{screen}: trả view mockup tương ứng
app/Support/MockData.php                    # Dữ liệu giả (việc, dự án, field, khối giờ, sự kiện, giờ làm việc),
                                            # "bây giờ" cố định để màn hình ổn định khi demo
resources/
├── views/
│   ├── components/         # shell (thanh bên, thanh trên, thanh việc đang làm, menu avatar),
│   │                       # detail-panel, date-picker, popover, modal, share-dialog, calendar-drawer,
│   │                       # field, field-value, dep-chips, task-check, comment-thread, chip, btn, empty, icon
│   ├── mockup/             # Màn hình: inbox, my-tasks, schedule, projects, project, task, sources,
│   │                       # email, export, reminders (Notifications), profile, admin-users, audit,
│   │                       # login, register, errors, states (loading, rỗng, lỗi)
│   │                       # Phần dùng chung: _task-view (tab view, List, Board, Calendar, Options),
│   │                       # _timeline, _dashboard, _messages, _planner, _project-head, _project-page,
│   │                       # _doc-actions, _editor-bar, _view-parts
│   └── auth/, profile/     # Breeze
├── css/app.css             # Tailwind 4, token màu, bo góc, font trong @theme
└── js/
    ├── app.js              # Alpine.js, store dấu sao dự án, trạng thái thu gọn thanh bên
    ├── tasks.js            # Store `tasks` dùng chung và thành phần `taskView` (tab view, List, Board,
    │                       # Calendar, Timeline, Dashboard, Documents, Page, Messages, Options; bình luận, @mention; quy tắc ngày bắt đầu,
    │                       # mốc, phụ thuộc, khối lỡ `planOf()`, số liệu Dashboard), `nowBar`, bộ chọn ngày
    ├── planner.js          # Schedule: khởi tạo FullCalendar, Waiting, hàng Due, khối lỡ, ô trống đầu tiên
    ├── editor.js           # Thành phần `editor` của page (thanh định dạng, menu "/", mẫu trang, Outline)
    ├── tiptap.js           # Gói Tiptap, nạp lười khi mở page
    └── tasks.check.mjs     # Kiểm tra hàm thuần: `webUrl` (chỉ http, https), `fileKind`
```

Mockup giữ nguyên làm bản tham khảo và vẫn chạy ở `/mockup/...`. Trang thật nằm ở các đường dẫn của mục 2.5 và có khung riêng:

```text
resources/
├── views/
│   ├── components/app-shell.blade.php   # Shell thật: thanh bên, thanh trên, menu avatar, người dùng từ phiên đăng nhập;
│   │                                    # @include phần của module: tasks/partials/inbox-count, projects/partials/starred,
│   │                                    # planner/partials/now-bar, calendars/partials/top-bar, calendars/partials/drawer
│   └── <module>/                        # View của từng module (chép từ mockup, đổi <x-shell> thành <x-app-shell>)
└── js/
    ├── kairo.js            # Entry của trang thật: Alpine, common/, tự nạp mọi file trong modules/
    ├── modules/<module>.js # Thành phần Alpine của từng module
    └── common/             # Bản chép từ tasks.js: hàm ngày, webUrl, fileKind, planOf; popover, datePicker
                            # (kiểm tra: node resources/js/common/utils.check.mjs)
```

Khi cài một màn hình, view và đoạn JS tương ứng trong mockup được chép sang thư mục của module. `MockData` được thay bằng dữ liệu từ Controller, và các thao tác đang sửa store trong trình duyệt được thay bằng lời gọi route JSON ở mục 2.5. Component Blade không gắn dữ liệu giả (`btn`, `chip`, `icon`, `popover`, `modal`, `date-picker`, ...) dùng chung cho cả hai. Mỗi tab của My tasks và trang dự án là một thành phần Alpine riêng, lồng trong khung tab của module `organize`, vì thành phần con đọc được dữ liệu của thành phần cha.

### 3.2.3. Database

- Migration tạo bảng theo thứ tự phụ thuộc: `users` → `working_hours` → `projects` → `project_members` → `fields`, `views` → `tasks`, `pages`, `messages` → `task_dependencies`, `time_blocks`, `attachments`, `comments`, `reminder_logs` → `calendar_sources` → `calendar_events` → `inbound_emails` → `audit_logs`, `jobs`.
- `tasks.source_ref` ghi nguồn gốc (sự kiện hoặc email); `calendar_events.task_id` và `inbound_emails.task_id` trỏ ngược về `tasks`, nên khóa ngoại được thêm ở migration sau các bảng liên quan.
- `calendar_events` có chỉ mục duy nhất (`source_id`, `uid`, `recurrence_id`); `recurrence_id` lưu chuỗi rỗng khi sự kiện không lặp vì chỉ mục duy nhất của MySQL cho phép nhiều giá trị `NULL`. `inbound_emails` có chỉ mục duy nhất (`user_id`, `message_id`); `reminder_logs` có chỉ mục duy nhất (`task_id`, `user_id`, `stage`, `due_at`).
- Khi đăng ký: tạo `inbox_token`, `calendar_token` ngẫu nhiên; giờ làm việc thứ Hai đến thứ Sáu 08:00–17:00; field Section của My tasks (option Recently assigned); năm view List, Board, Calendar, Dashboard, Documents. Khi tạo dự án: field Section (option Untitled section), field Story points (`system_key = points`) và bảy view, thêm Timeline và Messages. `field_values` của `tasks`, `pages`, `attachments` là cột JSON (mặc định `{}`), không có khóa ngoại tới `fields`.
- Seeder tạo dữ liệu mẫu theo `MockData` của mockup: tài khoản đủ vai trò (quản trị viên, chủ dự án, biên tập, chỉ xem); việc cá nhân và việc dự án ở đủ trạng thái, có `created_at`, `completed_at` rải trong vài tuần, Story points, việc quá hạn, việc chưa giao ai, một khối giờ lỡ để Dashboard có dữ liệu; vài bình luận có @mention và hai message của dự án mẫu; một tệp `.ics` mẫu cục bộ để kiểm thử đồng bộ (không dùng link thật).

## 3.3. Cài đặt các module chính

Mỗi mục ứng với một module ở mục 2.3.3. Giao diện của mọi module đã có trong mockup; phần máy chủ mô tả cách cài đặt dự kiến.

### 3.3.1. Tài khoản

*Use case: UC01–UC03.*

- Đăng ký, đăng nhập, quên mật khẩu, session bằng Laravel Breeze; middleware chặn tài khoản bị khóa (BR31).
- `users.role` phân biệt người dùng và quản trị viên; vai trò dự án ở `project_members.role`; Policy so vai trò với ma trận quyền ở mục 2.1.1, chống IDOR (đổi `id` trên URL để xem dữ liệu người khác) cho cả route JSON và route tải tệp.
- Hồ sơ lưu múi giờ; giờ làm việc từng ngày ở `working_hours`, dùng để tính "đã xếp / có sẵn", tìm ô trống đầu tiên và chọn giờ gửi thông báo (BR20, BR29). Form gửi cả bảy ngày một lần; giờ kết thúc không sau giờ bắt đầu thì báo lỗi ngay ở dòng đó.
- Menu avatar ở cuối thanh bên mở Profile (tab Hồ sơ của Cài đặt), Settings, Log out (`POST /logout`). Nút thu gọn thanh bên đặt thuộc tính `data-mini` trên thẻ `html` và lưu vào `localStorage`; một đoạn script nhỏ trong `<head>` đọc lại trước khi trang hiện để thanh bên không bị nháy.

### 3.3.2. Việc và Inbox

*Use case: UC04–UC10.*

- `TaskService` tạo việc từ sự kiện `.ics`, email, khi người khác giao việc hoặc khi người dùng tự thêm; ba nguồn đầu luôn ở `inbox` (BR01, BR03), nguồn gốc ghi vào `source`, `source_ref`. Nút Add task và dòng Add task trong một nhóm cùng gọi `POST /tasks` kèm `field_values` của nhóm và `is_milestone` khi chọn Milestone; chỉ tiêu đề là bắt buộc; thiếu section thì `TaskService` điền section đầu của My tasks và của dự án (BR09).
- Chuyển trạng thái đi qua một hàm duy nhất kiểm tra chuyển hợp lệ (BR02: `inbox` → `todo` khi phân loại, `todo` ↔ `done` khi Mark complete), ghi `completed_at` và `audit_logs`; khi sang `done` gọi `PlannerService` trả giờ (BR22). Việc của dự án đã lưu trữ bị từ chối mọi thao tác ghi (BR14).
- Việc được giao: Chủ dự án hoặc Biên tập đặt `assignee_id` là người khác (UC05) thì việc ở `inbox` trong Inbox của người nhận kèm dự án và người giao (BR03); người nhận chuyển sang `todo` thì việc vào section đầu của My tasks và hiện trên bảng dự án. Việc con giao cho người khác không đi qua Inbox (BR04).
- Inbox: `GET /inbox?source=&sort=` lọc theo nguồn (`source = ics` kèm nguồn lịch cụ thể, `email`, việc được giao) và sắp xếp theo thời điểm vào Inbox hoặc hạn; số lượng của từng nguồn lấy bằng một truy vấn gộp.
- Việc con một cấp (mỗi việc con có `due_at`, `assignee_id` riêng). Đổi dự án của việc thì `TaskService` bỏ giá trị field của dự án cũ, điền section đầu của dự án mới và xóa `task_dependencies` của việc, giữ cờ mốc (BR05). Ngày bắt đầu sau hạn bị từ chối (422); dời hạn lên trước ngày bắt đầu hoặc xóa hạn thì xóa `start_at` (BR06); đặt cờ mốc thì xóa `start_at` (BR07).
- Phụ thuộc: `POST /tasks/{task}/dependencies` chỉ lưu sau khi kiểm tra cùng dự án, chưa có cặp theo cả hai chiều và không vòng lặp: nạp liên kết của dự án một lần rồi duyệt theo chiều "đang chờ" từ việc chặn (BR08).
- Tệp đính kèm lưu ở ổ riêng tư, giới hạn kích thước và đuôi tệp; tải về qua Controller có Policy, kèm `Content-Disposition: attachment` để trình duyệt không chạy nội dung tệp. Link chỉ nhận `http`, `https` (Form Request ở máy chủ; ở giao diện là hàm `webUrl`, kiểm tra bằng `node resources/js/tasks.check.mjs`), nên không lưu được `javascript:` hay `data:`.

### 3.3.3. Tổ chức việc

*Use case: UC11–UC14.*

- My tasks: `MyTasksService` lấy việc có `assignee_id` là người dùng và `status` khác `inbox` (một truy vấn, nạp sẵn dự án và field cá nhân), rồi lọc, sắp xếp, nhóm theo `config` của view đang mở. List, Board và Calendar là ba cách vẽ cùng một kết quả nên dùng chung truy vấn (Calendar giới hạn thêm khoảng ngày đang xem; việc chưa có hạn vào khay No date). Cột Planned nạp sẵn `time_blocks` của người dùng và dùng chung quy tắc "khối kế tiếp / khối lỡ" với Schedule (BR21), nên hai màn hình không thể lệch nhau.
- Thao tác trên view đều đi qua `PATCH /tasks/{task}`: kéo thả giữa nhóm ghi `field_values` (không đổi `status`); sửa nhanh một ô trong dòng; kéo việc trên Calendar dời `start_at` và `due_at` cùng số ngày (giữ giờ hạn); kéo thanh trên Timeline ghi `start_at`, `due_at` mới. Xếp các dải nhiều ngày thành hàng trong mỗi tuần làm ở trình duyệt.
- Section và field: `FieldService` thêm field mới hoặc từ thư viện (danh sách cố định trong `config`, không có Priority), sửa tên và option, xóa field. Section là option của field Section nên thêm, đổi tên, xóa section cũng là `PATCH /fields/{field}`. Xóa field gỡ khóa của nó khỏi `field_values` của mọi việc bằng một câu `UPDATE` dùng `JSON_REMOVE`; bỏ một option thì làm trống giá trị đó; xóa section thì chuyển việc về section đầu (BR09, BR10). `FieldPolicy`: field cá nhân chỉ chủ sửa, field dự án do Biên tập trở lên; field Section và Story points không xóa, không đổi tên. Story points kiểm tra ở Form Request (số không âm, chỉ trên việc dự án không phải mốc; sai trả 422).
- View: `ViewController` thêm, đổi tên, đổi icon, nhân bản, xóa, sắp xếp tab và lưu `config`; xóa List cuối cùng trả 422 (BR11). My tasks gọi `PATCH /views/{view}` mỗi khi cấu hình đổi; ở dự án thay đổi giữ trong trình duyệt và chỉ gửi khi bấm Save view. `ViewPolicy`: view My tasks chỉ chủ sửa, view dự án do Biên tập trở lên.
- Giao diện: thanh tab, các view và panel Options của My tasks và trang dự án là cùng một thành phần Alpine `taskView` với hai chế độ (`my`, `project`), đọc store `tasks` mà panel chi tiết cũng dùng, nên sửa một việc ở đâu cũng hiện ngay ở chỗ khác. Cột là danh sách động (cột có sẵn rồi tới các field); ô field ở dòng List và ở panel dùng chung một component. Ở dự án, `taskView` giữ hai bản cấu hình (đã lưu và đang sửa); khác nhau thì hiện Save view.

### 3.3.4. Dự án

*Use case: UC15–UC19.*

- `ProjectService` tạo dự án (người tạo là Chủ dự án, kèm field Section, Story points và các view mặc định); `MembershipService` mời theo email kèm vai trò, đổi vai trò, gỡ thành viên và bảo vệ Chủ dự án duy nhất (BR12). Hộp Share (Alpine) mở từ đầu trang dự án gọi `POST, PATCH, DELETE /projects/{project}/members`.
- Danh sách dự án: `ProjectController@index` nhận `q`, `owner`, `role`, `status`, `starred`, `sort` (`name`, `due`, `progress`; dự án lưu trữ luôn xếp cuối) và trả mỗi dòng kèm tiến độ bằng một truy vấn gộp. `PATCH /projects/{project}/star` đổi `project_members.starred` của chính người gọi (từ chối với dự án đã lưu trữ). Mục Starred của thanh bên dùng chung một truy vấn cho mọi trang; trạng thái thu gập chỉ là tùy chọn giao diện, lưu ở `localStorage`.
- Bình luận và Messages: `CommentService` lưu bình luận của việc (`POST /tasks/{task}/comments`), message và trả lời (`POST /projects/{project}/messages`, `POST /messages/{message}/comments`); tách tên được @mention ra `mentions` (chỉ thành viên hiện tại của dự án); `CommentPolicy`, `MessagePolicy` cho Biên tập trở lên viết, người viết sửa và xóa (BR15). Nội dung là chữ thường, Blade escape khi hiện; link http, https chỉ được nhận qua cùng hàm kiểm tra với link đính kèm. Mockup (đã có): thành phần `comment-thread` dùng chung cho panel việc và tab Messages, gợi ý thành viên khi gõ "@"; dữ liệu mẫu trong `MockData::comments()`, `MockData::messages()`.
- Timeline dùng chung truy vấn việc của dự án, nạp kèm `task_dependencies` của dự án trong một truy vấn; kéo chấm để nối gọi `POST /tasks/{task}/dependencies`, bấm mũi tên gọi `DELETE`.

### 3.3.5. Tài liệu

*Use case: UC20–UC21.*

- `DocumentService` trả danh sách tệp, link, page của My tasks hoặc của dự án trong một lần đọc (tệp của nơi đó, của các việc, của các page và chính các page), lọc, nhóm theo `views.config` (BR16).
- Page tự lưu qua `PATCH /pages/{page}` (`content` JSON, `content_text`, tiêu đề, icon, `field_values`); ảnh, tệp chèn vào page lưu bằng `POST /pages/{page}/attachments`. Tab Page là một dòng `views` có `config.page`; xóa page thì xóa trong cùng giao dịch các view trỏ tới nó.
- Ở mockup, editor là thành phần Alpine `editor` (`editor.js`) nạp lười gói Tiptap (`tiptap.js`) khi mở page, nên các màn hình khác không phải tải editor. Outline đọc các nút heading của tài liệu Tiptap mỗi lần nội dung đổi (không lưu thêm cột nào), bấm một dòng thì đặt con trỏ và cuộn tới tiêu đề; trạng thái thu gọn lưu ở `localStorage`.

### 3.3.6. Lập kế hoạch

*Use case: UC22–UC24.*

- Schedule chia đôi: bên trái cột Waiting (Alpine), bên phải lưới giờ FullCalendar (xem ngày, tuần, tháng; bước 15 phút; chế độ tháng dùng `daygrid`, chỉ để xem, bấm vào ngày thì chuyển sang chế độ ngày). Mỗi dòng Waiting là phần tử kéo được qua `Draggable` của FullCalendar, kèm `duration` 60 phút. Thả từ ngoài vào chỉ phát `eventReceive` chứ không phát `eventAdd`, nên phải cập nhật tổng giờ và danh sách ở cả hai.
- Waiting chỉ lọc, sắp xếp theo thuộc tính có sẵn: dự án (kể cả Only me), nguồn lịch của việc (qua `calendar_events.task_id`), hạn, tên; việc lỡ luôn ở đầu. Trạng thái lọc giữ trong Alpine của trang, `planner.js` đọc khi sắp xếp, nên số đếm, thông báo trống và "Reschedule all" chỉ tính việc còn hiện.
- Nguồn dữ liệu lưới giờ: `GET /time-blocks?from=&to=` trả khối giờ của người dùng, sự kiện `.ics` (đánh dấu chỉ đọc, khác màu) và việc có `due_at` trong khoảng đang xem.
- Hàng Due là hàng cả ngày của lưới: mỗi việc có hạn là một sự kiện cả ngày chỉ kéo được (không kéo giãn; việc `done` không kéo), vẽ lại từ store `tasks` mỗi khi việc đổi. Kéo trong hàng gọi `PATCH /tasks/{task}` (đổi ngày, giữ giờ); kéo vào lưới thì trả chip về chỗ cũ và gọi `POST /time-blocks` tại chỗ thả (chip của mốc chỉ được trả về); thả việc từ Waiting vào hàng Due đặt hạn thay vì tạo khối.
- Thả việc vào lưới gọi `POST /time-blocks`; dời hoặc kéo giãn gọi `PATCH /time-blocks/{block}`; xóa gọi `DELETE`. Gọi `fetch` kèm CSRF token; thất bại thì hoàn nguyên khối bằng `revert()` của FullCalendar và hiện thông báo.
- `PlannerService` kiểm tra khối (giờ kết thúc sau giờ bắt đầu, việc chưa `done`, đúng chủ khối), tìm khối và sự kiện chồng giờ để trả cảnh báo (BR17–BR19), và tính "đã xếp / có sẵn" từng ngày (BR20); lưới tô nhạt phần ngoài giờ làm việc bằng `businessHours` của FullCalendar. Khối lỡ không có cột lưu: suy ra từ `end_at` và giờ hiện tại (BR21), cùng một quy tắc cho nhãn Missed, cột Planned và Dashboard (ở mockup là hàm `planOf()`). Reschedule là `PATCH` dời khối lỡ sang ô trống đầu tiên; Remove block là `DELETE`.
- Nút "Xếp vào ô trống đầu tiên" ở mỗi dòng Waiting đặt khối 60 phút vào ô trống đầu tiên từ bây giờ (hoặc từ ngày đang xem ở chế độ Ngày), trong giờ làm việc của ngày đó, bỏ ngày nghỉ, tìm trong hai tuần; dùng được trên điện thoại và bàn phím.
- Thanh việc đang làm (FR27, BR23): component Alpine `nowBar` trong khung trang đọc khối giờ từ store chung (Schedule ghi lại store mỗi khi khối đổi), đếm lại mỗi giây và tô xanh hoặc vàng theo phần thời gian còn lại; Mark complete gọi `PATCH /tasks/{task}/status` như panel; khung trang gắn sẵn panel chi tiết cho các màn hình chưa có.

### 3.3.7. Tích hợp lịch và email

*Use case: UC25–UC30.*

**Nguồn lịch `.ics`.**

- Link lưu bằng cast `encrypted`; giao diện và thông báo lỗi chỉ hiện tên máy chủ, log không ghi link; chỉ nhận `http`/`https`, từ chối địa chỉ nội bộ và loopback, giới hạn thời gian chờ (khoảng 10 giây) và dung lượng (khoảng 5 MB); nội dung phải bắt đầu bằng `BEGIN:VCALENDAR`, nếu không thì báo "không phải tệp lịch" (NFR04, NFR05).
- `IcsSyncService` tải link bằng HTTP client của Laravel, đọc `VEVENT` bằng sabre/vobject (`UID`, tiêu đề, `DTSTART`, `DTEND` hoặc `DURATION`, cả ngày, mô tả) và mở rộng sự kiện lặp trong khoảng từ 7 ngày trước đến 90 ngày sau (bỏ `EXDATE` và `STATUS:CANCELLED`, áp ngoại lệ `RECURRENCE-ID`). Cập nhật theo bộ ba (`source_id`, `uid`, `recurrence_id`) trong một giao dịch; sự kiện biến mất bị xóa khỏi lịch nhưng việc đã chuyển vẫn giữ (BR24). Lỗi chỉ ghi vào `last_error`, không làm mất dữ liệu cũ.
- Khi tạo mới một bản ghi sự kiện có `DTSTART` từ hôm nay trở đi và nguồn bật `send_to_inbox`, `IcsSyncService` tạo luôn việc `inbox` và gắn `calendar_events.task_id` (BR25).
- `POST /calendar-events/{event}/convert` tạo việc `todo` vào section đầu của My tasks (sự kiện đã có việc còn ở Inbox thì đưa việc đó sang `todo`) mang tiêu đề, mô tả và hạn của sự kiện (sự kiện cả ngày thì 23:59 theo múi giờ người dùng), không chép thời lượng, rồi gắn `calendar_events.task_id`; bấm lần hai mở việc đã tạo.
- Scheduler chạy `calendars:sync` mỗi 15 phút, mỗi nguồn là một Job `SyncCalendarSource`; nút "Đồng bộ ngay" chạy riêng nguồn của người dùng, giới hạn một lần mỗi phút (rate limiter).

**Email-to-Task.**

- Mỗi người dùng có `inbox_token` ngẫu nhiên, địa chỉ nhận dạng `<token>@<miền nhận>`; người dùng xem, sao chép, tạo lại được.
- `POST /webhooks/inbound-email` nằm ngoài session và CSRF, xác thực bằng chữ ký của dịch vụ email (khóa trong `.env`); sai chữ ký trả 401. Với Mailgun, chữ ký là HMAC-SHA256 của `timestamp` ghép `token` bằng Webhook Signing Key, so sánh bằng `hash_equals`; từ chối `timestamp` cũ hơn khoảng 15 phút và `token` đã dùng (lưu ngắn hạn trong cache) để chống phát lại. Hai plugin Kanboard không kiểm tra chữ ký mà chỉ dùng token trong URL.
- `EmailToTaskService` tìm người dùng theo token (không có hoặc bị khóa thì bỏ qua), kiểm tra cặp (`user_id`, `message_id`) (BR26), rồi trong một giao dịch tạo việc `inbox`, ghi `inbound_emails` và `audit_logs`. Ánh xạ: tiêu đề → tên (bỏ tiền tố `Re:`, `Fw:`, `Fwd:` ở đầu, rỗng thì "Không có tiêu đề", cắt còn 255 ký tự); nội dung → mô tả (ưu tiên bản đã bỏ phần trích dẫn nếu dịch vụ có, chuyển về văn bản thuần, lọc thẻ HTML); tệp → `attachments` (tệp sai loại hoặc quá lớn bị bỏ, việc vẫn tạo). Webhook trả 200 cho mọi trường hợp bỏ qua vì Mailgun chỉ coi 200 là thành công và gửi lại trong khoảng 8 giờ với mã khác 200 hoặc 406.
- Môi trường local và demo giả lập bằng một lệnh gửi payload cùng định dạng, ký bằng khóa trong `.env`.

**Xuất lịch.**

- Mỗi người dùng có `calendar_token` ngẫu nhiên (dài, sinh bằng `Str::random`); link dạng `GET /calendar/{token}.ics`; "Tạo lại link" đổi token, link cũ trả 404.
- `IcsExportService` dùng sabre/vobject tạo `VCALENDAR`: mỗi khối giờ là một `VEVENT`, mỗi việc chưa `done` có hạn là một `VEVENT` ngắn tại thời điểm hạn (BR27); thời gian theo UTC; mỗi sự kiện có `UID` ổn định (ví dụ `block-{id}@miền`) để Google cập nhật chứ không nhân đôi.
- Route nằm ngoài session và CSRF, chỉ đọc; không ghi token vào log; giới hạn tần suất truy cập. Google làm mới lịch đăng ký qua URL chậm (vài giờ đến khoảng 24 giờ), nên thay đổi không hiện ngay bên Google.

### 3.3.8. Thông báo và báo cáo

*Use case: UC31–UC33.*

- Thông báo (FR32): Scheduler chạy `notifications:send` mỗi phút. `ReminderService` tính các mốc nhắc của việc chưa `done` có hạn theo cài đặt của từng người (BR28), dời mốc vào giờ làm việc theo `working_hours` (BR29) và bỏ các mốc đã có trong `reminder_logs`; `DigestService` gom những gì có sau `inbox_digest_sent_at`: mục vào Inbox, bình luận và message mới mà người đó được báo (BR15, tính từ người phụ trách, người tạo, tác giả các bình luận và `mentions`). Người đang tạm dừng hoặc đang ngoài giờ làm việc thì để lượt sau; tới đầu giờ làm việc kế tiếp, mọi thứ đang chờ gửi chung trong một `NotificationMail` qua hàng đợi, rồi ghi `reminder_logs` và `inbox_digest_sent_at`. Gửi trễ vài chục giây là chấp nhận được.
- Dashboard: `GET /dashboard?project=` (JSON); Policy như khi xem dự án. `DashboardService` đọc việc của nơi đó trong một truy vấn (không lấy mốc và việc con, BR30) rồi tính bốn số; với dự án là bảng Members bằng truy vấn gộp theo `assignee_id` (số việc, số việc xong, tổng Story points đọc từ `field_values` bằng `JSON_EXTRACT`, quá hạn, sắp đến hạn), biểu đồ 28 ngày dựng lại từ `created_at` và `completed_at`, danh sách mốc chưa xong nạp kèm `task_dependencies`; với My tasks là khối lỡ (cùng quy tắc của `PlannerService`), việc chưa xong theo dự án và theo section, việc xong mỗi ngày. Mỗi số trả kèm danh sách id việc, nên danh sách mở khi bấm luôn khớp với số đã thấy.
- Giao diện Dashboard (`_dashboard.blade.php`) vẽ thẻ số, bảng Members, biểu đồ bằng SVG và CSS, không thêm thư viện biểu đồ. Mockup tính các số ngay trong trình duyệt từ store `tasks`, nên sửa một việc ở panel thì Dashboard đổi theo.

### 3.3.9. Quản trị

*Use case: UC34–UC35.*

- Quản trị viên xem danh sách tài khoản, khóa hoặc mở khóa; xem `audit_logs` có lọc theo người dùng và hành động; không xem nội dung việc của người khác.
- `AuditService` ghi một dòng cho tạo, sửa, xóa việc và dự án, đổi trạng thái, đổi vai trò, thêm, xóa nguồn lịch, khóa tài khoản; bảng chỉ thêm, không sửa.

## 3.4. Một HTTP request đi qua các lớp như thế nào

Ví dụ: người dùng kéo một việc vào khung giờ 09:00–11:00 (UC23).

1. **Route** (`POST /time-blocks`, khai báo trong `routes/modules/planner.php`) có middleware đăng nhập và CSRF.
2. **Controller** (`TimeBlockController@store`) nhận request, kiểm tra dữ liệu bằng Form Request (422 nếu sai), kiểm tra quyền bằng Policy (403 nếu không có quyền sửa việc).
3. **Service** (`PlannerService`) kiểm tra quy tắc nghiệp vụ (BR17) và tìm khối chồng giờ (BR18).
4. **Model** (`TimeBlock`, Eloquent, truy vấn tham số hóa) lưu bản ghi cùng `audit_logs` trong một giao dịch.
5. Controller trả **JSON** (khối giờ kèm cảnh báo trùng giờ); trình duyệt cập nhật lưới giờ. Với request thông thường, Controller trả **View** Blade, dữ liệu được escape tự động.

[CHÈN HÌNH TẠI ĐÂY – Đường đi của request `POST /time-blocks` qua Route → Middleware → Controller → Service → Model → JSON]

*Hình 3.1. Luồng xử lý một HTTP request qua các lớp*

*Nguồn: Nhóm tự vẽ.*

## 3.5. Các quyết định kỹ thuật quan trọng

**Bảng 3.3. Các quyết định kỹ thuật quan trọng**

| Vấn đề | Phương án cân nhắc | Lựa chọn | Lý do |
| --- | --- | --- | --- |
| [Cập nhật khi code xong; gom các quyết định bên dưới vào bảng này] | | | |

**Laravel + Blade thay vì React hoặc Angular.**

| # | Lý do |
| --- | --- |
| 1 | Đề tài nặng nghiệp vụ và phân quyền hơn là nặng giao diện |
| 2 | Viết một lần (controller + view) thay vì hai lần (API + giao diện) |
| 3 | CSRF, session, escape XSS, phân quyền ở controller có sẵn và dễ chứng minh |
| 4 | Dễ giải thích MVC và đường đi của một request |
| 5 | Blade và Tailwind là HTML kèm class, dễ đọc và kiểm tra mã do AI sinh ra |

Phần cần tương tác nhiều (lưới giờ, view kéo thả, editor) được bù bằng Alpine.js, FullCalendar và Tiptap, không cần chuyển toàn bộ sang SPA.

**Làm mockup giao diện trước backend.** Nhiều quyết định (Inbox nhận gì, section hay trạng thái, view nào lưu gì) chỉ lộ ra khi bấm thử. Mockup dùng dữ liệu giả và một store chung trong trình duyệt nên đổi thiết kế nhanh; các quy tắc nghiệp vụ được chạy thử trên mockup rồi mới ghi vào BR. Đổi lại, mọi kiểm tra ở mockup mới chỉ là phía giao diện và phải viết lại ở PHP. Khi viết backend, mockup được giữ nguyên làm bản tham khảo; trang thật chép giao diện sang thư mục của module và nạp JS qua entry riêng (`kairo.js`), nên thay đổi ở backend không làm vỡ mockup.

**Chia mã nguồn theo module.** Mỗi module có route, controller, service, policy, view, JS và test trong file riêng (mục 3.2), dựng sẵn trước khi code. Nhiều người code song song mà ít khi sửa chung một file, nên lúc gộp nhánh hiếm khi xung đột. Class vẫn đặt phẳng theo loại (`app/Http/Controllers/`, `app/Policies/`, ...) như quy ước của Laravel, vì Laravel tìm Policy theo tên model trong `app/Policies/`. Phần dùng chung (model, migration, shell, `kairo.js`) chỉ một người sửa; module cần dùng chức năng của module khác thì gọi Service của module đó.

**Dùng FullCalendar cho lưới giờ.** Kéo giãn khối, thả từ danh sách ngoài và hiển thị song song nhiều sự kiện bằng HTML5 drag-and-drop thuần tốn nhiều công và dễ lỗi: Super Productivity tự cài phần này trong bốn tệp, tổng cộng khoảng 3.000 dòng. Demo External Dragging (bản 7.1.3, MIT) đã chạy thử đủ ba thao tác; Schedule-X ghi plugin kéo thả và resize là premium nên không chọn. Chọn dòng 6.1 (ổn định, nhiều tài liệu) thay vì 7.x (mới, cần `temporal-polyfill`); hai dòng không trộn lẫn được nên ghim `^6.1` cho cả bốn gói trong `package.json`. Schedule của mockup chạy bản 6.1.22 với đủ kéo từ Waiting, dời, giãn khối và hàng Due. Thư viện chỉ lo hiển thị và tương tác, mọi kiểm tra nghiệp vụ vẫn ở PHP.

**Tách `calendar_events` khỏi `tasks`.** Nguồn lịch chứa nhiều sự kiện không phải việc (giờ học, họp). Sự kiện lưu riêng và chỉ thành việc khi người dùng chọn hoặc khi nguồn bật "Gửi vào Inbox"; khử trùng lặp theo (`source_id`, `uid`, `recurrence_id`) nên đồng bộ lại không nhân đôi và không ghi đè việc đã tạo.

**Một bảng `tasks` chung cho việc cá nhân và việc dự án** (`project_id` rỗng là việc cá nhân): Inbox, Schedule, My tasks chỉ truy vấn một bảng; việc cá nhân gán vào dự án mà không phải sao chép.

**Ba trạng thái, section là một field.** `inbox`, `todo`, `done` đủ cho luồng "chưa phân loại → làm → xong" và dễ kiểm thử. Tiến độ giữa chừng (In progress, Review) là section do nhóm tự đặt, không phải giá trị của `status`. Section là field single-select do hệ thống tạo, giá trị nằm trong `tasks.field_values` như mọi field khác, nên kéo thẻ giữa section không đi qua kiểm tra chuyển trạng thái (BR02), Board theo section hay theo field khác là một cơ chế, và một việc dự án mang cùng lúc section chung của nhóm và section riêng trong My tasks mà không cần hai cột. Đổi lại mất khóa ngoại, nên chuyển việc về section đầu khi xóa section do ứng dụng làm.

**Giá trị field lưu JSON thay vì bảng EAV.** Không thêm bảng nối, đọc một việc là có đủ giá trị, MySQL lọc và nhóm được trên JSON. Field cá nhân và field dự án dùng chung bảng `fields` (đúng một trong `user_id`, `project_id`). Nhãn là field Multi-select Labels, nên không có bảng nhãn.

**Cấu hình view là một cột JSON** (`views.config`), như `project_views.filter` của Vikunja: thêm một kiểu lọc hay một tùy chọn mới không phải đổi lược đồ.

**Timeline tự vẽ, phụ thuộc là bảng riêng.** Timeline là các thanh định vị theo số ngày tính từ một ngày gốc (HTML, CSS) cùng mũi tên SVG, nằm trong `taskView`, nên không thêm thư viện Gantt chỉ cho một view. Phụ thuộc là bảng nối `task_dependencies` thay vì cột JSON vì cần khóa ngoại cascade khi xóa việc và cần tra hai chiều. Ngày bắt đầu là cột DATE chứ không phải field vì Calendar, Timeline và ràng buộc với `due_at` đều cần nó.

**Link `.ics` là cách kết nối lịch duy nhất.** Không cần OAuth hay tài khoản Google, dùng được cho lịch của trường, Coursera, Google Calendar (địa chỉ bí mật), Outlook. Máy chủ PHP tải link nên phải chặn SSRF và mã hóa link khi lưu. Chiều ngược lại cũng bằng link bí mật: không cần Google API, đổi lại chỉ một chiều và Google làm mới chậm.

**Email đến qua webhook của dịch vụ ngoài** thay vì tự dựng máy chủ mail hoặc đọc hộp thư: ít phải vận hành, dễ giả lập khi demo; webhook idempotent theo (người dùng, `message_id`).

**Laravel Scheduler và hàng đợi `database`** cho việc chạy nền: chỉ cần một dòng cron, không cần Redis. Nếu hosting hạn chế cron, người dùng vẫn bấm "Đồng bộ ngay".

**sabre/vobject** để đọc iCalendar, tính luật lặp và tạo file lịch xuất bằng PHP, thay vì tự viết bộ phân tích.

**Lưu UTC, hiển thị theo múi giờ người dùng** (mặc định Asia/Ho_Chi_Minh).

**Tự xây trên Laravel, chỉ tham khảo cấu trúc và luồng** của các ứng dụng khảo sát, không sao chép giao diện hay mã nguồn, vì môn học yêu cầu PHP + MySQL và phân quyền kiểm tra ở máy chủ.

**Phần cố ý không làm:** trang kiến thức Markdown riêng (đã có page), đếm giờ và Pomodoro, thông báo trong ứng dụng hay thông báo đẩy (chỉ email), tự dời lịch theo phụ thuộc, quy trình duyệt (approval), đăng nhập bằng Google (Socialite).

## 3.6. Quá trình phát triển

[Diễn tiến theo sprint/mốc, khó khăn gặp phải và cách giải quyết]

## 3.7. Nhật ký sử dụng AI (AI Development Log)

[Chỉ ghi tương tác AI có ý nghĩa và có bước xác minh.]

**Bảng 3.4. AI Development Log**

| Nhiệm vụ (Task) | Công cụ AI | Đầu vào / Ngữ cảnh | Kết quả AI | Quyết định của nhóm | Kiểm tra / Xác minh |
| --- | --- | --- | --- | --- | --- |
| | | | | | |
