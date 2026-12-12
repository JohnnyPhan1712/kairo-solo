# Kairo — Quản lý công việc và lập kế hoạch theo khung giờ

> Đồ án môn **Phát triển ứng dụng Web (IS207)** — Trường Đại học Công nghệ Thông tin, ĐHQG TP.HCM.
> Tên **Kairo** là tên tạm, chưa chốt.

> Đây là **bản tự phát triển** (chạy độc lập, git local). Mục 1, 2, bảng phân công ở mục 10 và mục 14 giữ nguyên theo nhóm.

**Kairo giúp sinh viên không sót deadline và giúp nhóm đồ án minh bạch ai làm gì.**

Ứng dụng Web gom việc từ nhiều nguồn (nhập tay, lịch `.ics` như lịch Moodle, email chuyển tiếp) vào thẳng **My tasks** (Inbox là hộp thông báo có dòng báo), cho người dùng lên kế hoạch theo ngày, gắn vào dự án, theo dõi và xếp vào đúng khung giờ trong ngày (time-blocking).

Luồng nghiệp vụ chính: **Nguồn ngoài (lịch `.ics` loại Task, email chuyển tiếp, việc được giao, Import CSV) → việc vào thẳng My tasks (Inbox có dòng báo) → lên kế hoạch theo ngày (Planner) → xếp khung giờ tránh giờ bận (Schedule) → thực hiện (thanh việc đang làm; lỡ thì xếp lại) → hoàn thành (trả lại giờ, Dashboard cập nhật).** Trạng thái chỉ có `todo`, `done`; bảng dự án chia cột theo section.

Hai điểm khác biệt:

1. **Lịch Moodle `.ics` / email → My tasks → xếp giờ:** dán một link là có hết deadline cả học kỳ.
2. **Nhóm minh bạch nhờ audit trail:** hoàn tác ngay, tab Lịch sử, Hoạt động của dự án, Thùng rác 30 ngày, báo cáo Đóng góp xuất được làm minh chứng.

---

## Mục lục

1. [Thông tin nhóm](#1-thông-tin-nhóm)
2. [Liên kết](#2-liên-kết)
3. [Công nghệ](#3-công-nghệ)
4. [Trạng thái hiện tại](#4-trạng-thái-hiện-tại)
5. [Yêu cầu môi trường](#5-yêu-cầu-môi-trường)
6. [Cài đặt và chạy](#6-cài-đặt-và-chạy)
7. [Cấu hình môi trường](#7-cấu-hình-môi-trường)
8. [Cơ sở dữ liệu](#8-cơ-sở-dữ-liệu)
9. [Tài khoản demo](#9-tài-khoản-demo)
10. [Cấu trúc project](#10-cấu-trúc-project)
11. [Vai trò và phân quyền](#11-vai-trò-và-phân-quyền)
12. [Kiểm thử](#12-kiểm-thử)
13. [Bảo mật](#13-bảo-mật)
14. [Quy trình Git](#14-quy-trình-git)
15. [Tài liệu](#15-tài-liệu)
16. [AI Development Log](#16-ai-development-log)

---

## 1. Thông tin nhóm

| | |
| --- | --- |
| **Tên nhóm** | _TODO_ |
| **Giảng viên** | _TODO_ |
| **Lớp** | _TODO_ |
| **Thời gian thực hiện** | _TODO_ → _TODO_ |

| STT | Họ và tên | MSSV | Vai trò | GitHub |
| --- | --- | --- | --- | --- |
| 1 | _TODO_ | _TODO_ | Nhóm trưởng | _TODO_ |
| 2 | _TODO_ | _TODO_ | _TODO_ | _TODO_ |
| 3 | _TODO_ | _TODO_ | _TODO_ | _TODO_ |
| 4 | _TODO_ | _TODO_ | _TODO_ | _TODO_ |
| 5 | _TODO_ | _TODO_ | _TODO_ | _TODO_ |
| 6 | _TODO_ | _TODO_ | _TODO_ | _TODO_ |
| 7 | _TODO_ | _TODO_ | _TODO_ | _TODO_ |
| 8 | _TODO_ | _TODO_ | _TODO_ | _TODO_ |

## 2. Liên kết

| | |
| --- | --- |
| **Repository** | https://github.com/JohnnyPhan1712/task-management-website |
| **Project Hub** | _TODO_ |
| **Backlog / Board** | _TODO_ |
| **URL triển khai** | https://kairo-mail.tech |
| **Video demo** | _TODO_ |
| **Báo cáo PDF / Slide** | _TODO_ |

## 3. Công nghệ

| Lớp | Công nghệ |
| --- | --- |
| Backend | PHP 8.3+ (khuyến nghị 8.4), Laravel 13 (MVC) |
| Xác thực | Laravel Breeze (session + CSRF) |
| View | Blade, Tailwind CSS 4, Alpine.js |
| Soạn thảo / lịch | Tiptap (editor), FullCalendar 6.x (lưới giờ) |
| Build frontend | Vite 7 (Node.js chỉ dùng làm toolchain, không thay backend PHP) |
| CSDL | MySQL 8 (dùng ngay từ khi phát triển); test tự động dùng SQLite trong bộ nhớ |
| Công cụ | Composer, npm, PHPUnit, Laravel Pint |

## 4. Trạng thái hiện tại

| Hạng mục | Trạng thái |
| --- | --- |
| Tài liệu phân tích – thiết kế (Chương 1–2) | Có, trong `docs/bao-cao/` (mục 15); báo cáo ngừng cập nhật từ 2026-11-25; đặc tả hiện hành ở `docs/agent/nghiep-vu/` |
| UI mockup (Blade tĩnh, dữ liệu giả lập) | Đã xóa 2026-11-17 khi trang thật thay hết; partial dùng chung ở `resources/views/shared/` |
| Giai đoạn 4 (code) | Xong và đã rà soát cuối: tài khoản, Inbox, My tasks, dự án (List/Board/Timeline/Calendar), section/field, thành viên + lời mời, bình luận, Messages, Activity, Trash, nguồn lịch `.ics`, Schedule, xuất lịch, Tài liệu/Page, Dashboard + Đóng góp, Quản trị, Email-to-Task, Thông báo, Import/Export CSV + Undo import, mẫu dự án/thuộc tính tự lưu |
| CSDL | 23 bảng nghiệp vụ theo ERD (gồm `project_templates`, `field_templates`, `mention_logs`, `away_ranges`), khóa ngoại, CHECK, cột sinh `owner_flag`; seeder demo |
| Audit trail, phân quyền ở server, tìm kiếm | Có (trait `Auditable`, `AuditService`, Policy theo module, `GET /search`) |
| Kiểm thử tự động | 381 test, đạt hết (`DocumentTest` cần extension GD), gồm `JsChecksTest` chạy các file `*.check.mjs` bằng Node |
| Triển khai online | Đã chạy từ 2026-11-09 trên Azure for Students (Ubuntu 24.04, Nginx, PHP 8.4, MySQL, HTTPS Let's Encrypt, cron `schedule:run`); cách làm ở `docs/agent/trien-khai.md` |
| Trang lỗi riêng 403/404/419/500/503 | Có (`resources/views/errors/`, `components/error-page`, `ErrorPagesTest`) |
| Còn tồn đọng nhỏ (N+1, múi giờ hiển thị theo Profile…) | Xem `docs/agent/tien-trinh.md` |

## 5. Yêu cầu môi trường

- PHP **8.3+** với các extension: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `curl` (`pdo_sqlite` chỉ cần khi chạy test, bật bằng cờ `-d`, mục 12)
- Composer 2.x
- Node.js **20+** và npm
- MySQL 8.4

## 6. Cài đặt và chạy

1. Tạo `.env` từ `.env.example`, điền `DB_*` theo mục 7–8.
2. Tạo database và tài khoản MySQL (hỏi mật khẩu root, không lưu lại):

```powershell
powershell -ExecutionPolicy Bypass -File database\setup-mysql.ps1
```

3. Cài đặt (Composer + npm, sinh `APP_KEY`, migrate, build asset):

```bash
composer run setup
```

4. Seed tài khoản mẫu:

```bash
php artisan db:seed
```

5. Chạy môi trường dev (server PHP cổng 8001, queue, log, Vite cổng 5174 cùng lúc):

```bash
composer run dev
```

Mở http://127.0.0.1:8001 — trang gốc chuyển tới `/my-tasks` (khách chưa đăng nhập bị chuyển sang trang đăng nhập). Cổng 8001/5174 và cookie riêng để chạy song song được với bản của nhóm (8000/5173).

## 7. Cấu hình môi trường

Sao chép `.env.example` thành `.env` rồi chỉnh. **Không commit `.env`** hay bất kỳ secret nào.

| Biến | Ý nghĩa | Giá trị mẫu |
| --- | --- | --- |
| `APP_NAME` | Tên ứng dụng | `Kairo` |
| `APP_URL` | URL gốc | `http://127.0.0.1:8001` |
| `APP_DEBUG` | Bật debug (tắt khi triển khai) | `true` (local) / `false` (prod) |
| `DB_CONNECTION` | Loại CSDL | `mysql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Kết nối MySQL | xem mục 8 |
| `SESSION_COOKIE` | Tên cookie phiên, tránh đè phiên của bản nhóm | `kairo_solo_session` |
| `MAIL_*` | Gửi mail (reset mật khẩu, nhắc việc) | _TODO_ |
| _Biến nhận email / đồng bộ `.ics`_ | _TODO_ | _TODO_ |

## 8. Cơ sở dữ liệu

Trong `.env` (tài khoản riêng, không dùng `root`):

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kairo_solo
DB_USERNAME=kairo_solo
DB_PASSWORD=
```

`database/setup-mysql.ps1` đọc các giá trị này, tạo database `utf8mb4` và tài khoản; chạy lại nhiều lần vẫn an toàn.

Tạo lại bảng và dữ liệu mẫu:

```bash
php artisan migrate:fresh --seed
```

- Migration: `database/migrations/`
- Seeder: `database/seeders/`
- ERD: `docs/agent/erd.dbml`, mô tả ở mục 2.2 chương 2
- File SQL dump nộp kèm: _TODO_

## 9. Tài khoản demo

> Dữ liệu demo là dữ liệu **giả lập**. Tài khoản bên dưới chỉ dùng cho môi trường local/demo.

| Vai trò | Email | Mật khẩu |
| --- | --- | --- |
| Quản trị viên (admin) | `admin@kairo.test` | `password` |
| Chủ dự án (owner) | `owner@kairo.test` | `password` |
| Thành viên sửa (editor) | `editor@kairo.test` | `password` |
| Thành viên xem (viewer) | `viewer@kairo.test` | `password` |

Kairo dùng nội bộ: `REGISTRATION=false` (mặc định khi không đặt, bản online đặt như vậy) tắt tự đăng ký và `/login/check`, quản trị viên tạo tài khoản ở Admin › Users chỉ với tên và email (hệ thống sinh mật khẩu, gửi email đăng nhập; lần đăng nhập đầu phải đặt mật khẩu mới); chỉ mời vào dự án được email đã có tài khoản, và người đó vào thẳng dự án (email + dòng Inbox). `.env.example` đặt `REGISTRATION=true` cho máy dev.

Seeder tạo thêm dự án "IS207 Course project" (từ mẫu dự án "Course project" mà owner đã tự lưu; owner là Chủ dự án, editor và viewer là thành viên; field Effort, Category), việc đủ trạng thái (todo, done, việc con, phụ thuộc, mốc), khối giờ hôm nay, một nguồn lịch mẫu (có hai hạn Moodle trùng 00:00), mẫu thuộc tính Effort của owner.

## 10. Cấu trúc project

```
app/
  Http/Controllers/     Controller của các module (Admin/, Auth/ của Breeze)
  Http/Middleware/      Chặn tài khoản bị khóa, chỉ cho quản trị viên
  Http/Requests/        Form Request — kiểm tra dữ liệu phía server
  Models/               Model Eloquent (Phát)
  Policies/             Ai được xem, sửa, xóa
  Services/             Logic nghiệp vụ, module khác gọi vào đây
  Console/              Lệnh gửi thông báo; lệnh theo lịch chạy khai báo ở routes/console.php (thư lời mời và "hết bị chặn" qua hàng đợi `database`, cần worker khi chạy thật)
  Support/              Html (lọc HTML), Embed, People
  View/Components/      Blade component dạng class
database/
  migrations/           Cấu trúc bảng (Phát)
  seeders/, factories/  Dữ liệu mẫu (Phát)
resources/
  views/                View Blade: <module>/ của từng module, components/ (app-shell là shell), shared/ (task-view và các phần dùng chung)
  js/                   kairo.js + modules/<module>.js + common/; tasks.js + tasks/ (store "tasks", taskView theo tab), planner.js (lưới Schedule), editor.js dùng chung
  css/app.css           Tailwind
  svg/icons/            Icon SVG
routes/
  web.php, auth.php     Breeze, nạp mọi file trong modules/
  modules/<module>.php  Route của từng module
tests/                  PHPUnit (Feature/<Module>/, Unit)
```

### Module và người phụ trách

Mỗi file chỉ có một người phụ trách, ghi ở đầu file. Chỉ sửa file có tên mình; cần đổi file của người khác thì nhắn người đó.

| Module (tên trong file) | Use case | Phụ trách | File |
| --- | --- | --- | --- |
| `account` | UC01.01–UC01.03 |  | `ProfileController` (Breeze), `routes/auth.php`, `Middleware/EnsureAccountActive` |
| `tasks` | UC02.01, UC02.03–UC02.06, UC02.08–UC12.03 |  | `InboxController`, `TaskController`, `TaskDependencyController`, `SearchController`; `TaskService`, `TaskPresenter`, `TaskDependencyService`, `TaskCopyService`, `InboxService`; `TaskPolicy` |
| `organize` | UC04.01–UC04.04 |  | `MyTasksController`, `ViewController`, `FieldController`; `MyTasksService`, `FieldService`; `FieldPolicy` (quyền lưu tab kiểm trong `ViewController`) |
| `projects` | UC03.01–UC03.03, UC09.01–UC09.02 |  | `ProjectController`, `ProjectMemberController`, `CommentController`, `MessageController`, `TemplateController`; `ProjectService`, `TemplateService`, `MembershipService`, `CommentService`; `ProjectPolicy`, `CommentPolicy`, `MessagePolicy` |
| `documents` | UC10.01–UC10.02 |  | `DocumentController` (tệp, link, page); `DocumentService`; `AttachmentPolicy`, `PagePolicy` |
| `planner` | UC06.01–UC06.03 |  | `PlannerController`, `TimeBlockController`; `PlannerService`; `TimeBlockPolicy` |
| `calendars` | UC13.01–UC13.03 |  | `CalendarSourceController`, `CalendarEventController`; `IcsSyncService`, `GoogleCalendarService` (đọc lịch Google qua API), `GoogleCalendarPushService` + job `PushGoogleCalendar` (ghi Due lên lịch chính); `CalendarSourcePolicy`; lệnh `calendars:sync`, `calendar:push` (`routes/console.php`) |
| `email` | UC13.08 |  | `InboundEmailController`, `InboxAddressController`; `EmailToTaskService` (UC13.09, UC13.07 xuất lịch `.ics` bỏ 2026-11-27, thay bằng ghi thẳng lên Google Calendar) |
| `notifications` | UC12.01–UC08.01 |  | `NotificationController`, `MyTasksController@dashboard`; `ReminderService`, `DigestService` (email buổi sáng, @mention), `MyTasksService`; lệnh `notifications:send` |
| `csv` | UC13.11, UC13.12 |  | `MyTasksController@export`, `ProjectController@import`/`confirmImport`; `CsvService` |
| `invitations` | UC03.04 |  | `InvitationController`; `MembershipService` (lời mời, invite link) |
| `history` | UC15.01–UC08.02 |  | `AuditController` (Undo, History, Activity, Trash), `ProjectController@exportContribution`; trait `Models/Concerns/Auditable`, `AuditService`, `MyTasksService` (Contribution); lệnh `trash:purge` |
| `admin` | UC16.01–UC16.02 |  | `Admin\UserController`, `Admin\AuditLogController` (chỉ siêu dữ liệu của `audit_logs`); `Middleware/EnsureUserIsAdmin` |

Ngoài các class trên, mỗi module có: `routes/modules/<module>.php`, `resources/views/<module>/`, `resources/js/modules/<module>.js`, `tests/Feature/<Module>/`. Model, migration, seeder (`app/Models/`, `database/`) chỉ Phát sửa.

**File dùng chung, chỉ Phát sửa:** model, migration, seeder, `routes/web.php`, `components/app-shell.blade.php`, `resources/css/app.css`, `resources/js/kairo.js`, `resources/js/common/`, `vite.config.js`, `bootstrap/app.php`.

### Một request đi qua những file nào

```text
GET /inbox
 → routes/modules/tasks.php              /inbox gọi InboxController
 → InboxController                       kiểm tra quyền (TaskPolicy), gọi Service, trả về view
 → TaskService                           logic nghiệp vụ (BR); module khác cần việc thì gọi Service này
 → app/Models/Task.php (Phát)            đọc, ghi bảng tasks
 → resources/views/tasks/inbox.blade.php HTML, đặt trong <x-app-shell>
 → resources/js/modules/tasks.js         tương tác bằng Alpine; lưu bằng fetch() tới route của module
```

### Giao diện dùng chung

- Mockup tĩnh (`/mockup`, `MockData`, `app.js`) đã xóa ngày 2026-11-17. Mọi trang nạp `resources/js/kairo.js`; trang mới đặt trong `<x-app-shell>`, dữ liệu do Controller truyền vào.
- **My tasks và trang dự án** dùng chung `resources/views/shared/task-view.blade.php` (và các phần con trong `shared/`), store `tasks` và `taskView` trong `resources/js/tasks/` (đăng ký qua `resources/js/tasks.js`).
- **Shell:** `components/app-shell.blade.php` `@include` các phần của module: `projects/partials/starred` (Chiến), `planner/partials/now-bar`, `planner/partials/day-panel`, `planner/partials/day-panel-button`, `planner/partials/day-review`, `create/partials/top-bar`, `calendars/partials/top-bar`, `calendars/partials/drawer` (Khang). Sửa file partial của mình, không sửa shell.
- **Component Blade dùng thẳng:** `btn`, `chip`, `icon`, `popover`, `modal`, `empty`, `date-picker`, `page-head`, `status`, `settings-tabs`. Component đọc store `tasks`: `detail-panel`, `task-check`, `dep-chips`, `comment-thread`, `field-value`, `avatar-js`.
- **JS:** code của module đặt ở `resources/js/modules/<module>.js`, mỗi component một `Alpine.data(...)` trong hàm `register`. `kairo.js` tự nạp mọi file trong `modules/`. Hàm ngày, `webUrl`, `planOf` và component `popover`, `datePicker` đã có trong `resources/js/common/` (kiểm tra: `node resources/js/common/utils.check.mjs`).
- **Tab của My tasks và dự án:** khung tab là của Chiến (`organize.js`); mỗi tab là component con của người phụ trách, đặt trong khung, ví dụ `<div x-data="documentsTab">`. Component con đọc được dữ liệu của khung nên không phải sửa file của Chiến.

## 11. Vai trò và phân quyền

| Vai trò | Quyền chính |
| --- | --- |
| Người dùng | Quản lý việc cá nhân, Inbox (thông báo), khối giờ, nguồn lịch của mình |
| Owner (chủ dự án) | Tạo/giao việc, mời (email bất kỳ hoặc link mời) và phân quyền thành viên, khôi phục mục bị xóa nhầm từ Activity; mỗi dự án một owner |
| Editor | Tạo, sửa, hoàn thành việc trong dự án; hoàn tác thao tác của mình |
| Viewer | Chỉ xem dự án, History, Activity; xuất minh chứng đóng góp |
| Admin | Quản lý tài khoản, xem audit log; **không** đọc nội dung việc của người khác |

Quy tắc nghiệp vụ: việc chỉ có `todo`, `done`; tiến độ trong dự án thể hiện bằng section. Việc được giao vào thẳng section đầu, cuối My tasks của người được giao, Inbox của họ có dòng "X assigned you this task" (không có Accept/Decline). Sự kiện `.ics` chỉ đọc, mỗi sự kiện chuyển thành tối đa một việc.

Cách kiểm tra quyền ở server: Policy theo module trong `app/Policies/` (Task, Project, Field, Comment, Message, Page, Attachment, TimeBlock, CalendarSource), middleware chặn tài khoản bị khóa và chỉ cho quản trị viên; test ở `tests/Feature/RouteAccessTest.php`.

## 12. Kiểm thử

```bash
php -d extension=pdo_sqlite vendor/bin/phpunit
```

Test dùng SQLite trong bộ nhớ; cờ `-d` bật `pdo_sqlite` mà không phải sửa `php.ini` chung của máy.

| Hạng mục | Trạng thái / Minh chứng |
| --- | --- |
| Test Breeze có sẵn (đăng ký, đăng nhập, hồ sơ) | Có — `tests/Feature/` |
| Test case luồng nghiệp vụ chính (hợp lệ / không hợp lệ / biên) | Có — `tests/Feature/<Module>/` (275 test) |
| Kiểm thử phân quyền | Có — `tests/Feature/RouteAccessTest.php`, test Policy trong từng module |
| Kiểm thử responsive | _TODO_ |
| Format code (`./vendor/bin/pint`) | _TODO_ |
| Nhật ký lỗi đã xử lý | _TODO — link issue_ |

## 13. Bảo mật

| Kiểm soát | Cách làm |
| --- | --- |
| Băm mật khẩu | `Hash::make` (bcrypt) qua Breeze |
| Session / đăng xuất | Session Laravel, invalidate + regenerate token khi đăng xuất |
| CSRF | Middleware CSRF mặc định, `@csrf` trong form |
| SQL Injection | Eloquent / Query Builder (parameter binding) |
| XSS | Blade `{{ }}` escape mặc định; mô tả việc (`Task::description` gọi `Html::description`) và bình luận dạng HTML (`CommentService`, `Html::clean`) lọc ở máy chủ trước khi lưu, trình duyệt chỉ `x-html` nội dung dạng HTML; nội dung page là JSON của editor; tệp tải về có `X-Content-Type-Options: nosniff` và CSP `sandbox` (`DocumentController`) |
| Kiểm tra đầu vào | Phía server: Form Request (`TaskRequest`, `ProfileUpdateRequest`, `LoginRequest`) hoặc `$request->validate()` trong controller |
| Phân quyền server | Policy / middleware theo module (mục 11) |
| Xử lý lỗi an toàn | `APP_DEBUG=false` khi triển khai; trang lỗi riêng 403/404/419/500/503 (`resources/views/errors/`) |
| Audit log | Bảng `audit_logs` chỉ thêm, ghi qua sự kiện model (trait `Auditable`) và `AuditService::batch()` |
| Secret | `.env` nằm trong `.gitignore`; link `.ics` được coi là secret |

## 14. Quy trình Git

- Nhánh chính: `main`, không commit thẳng vào đây.
- Mỗi người một nhánh: `feature/phat`, `feature/quan`, `feature/chien`, `feature/the-anh`, `feature/khang`. Trước khi code: `git checkout feature/<tên>`.
- Merge: Phát merge các nhánh vào `main` vào thứ Sáu 06/11, 13/11, 20/11 và lần cuối 23/11; mọi người push trước 17:00 hôm đó. Sau mỗi lần merge, cập nhật nhánh của mình: `git checkout feature/<tên>` rồi `git merge main`.
- Commit: mỗi commit một việc, ghi ngắn việc đã làm kèm mã UC, ví dụ `UC06.02 lưu khối giờ khi kéo vào lịch`.
- Review: mỗi Pull Request cần ít nhất 1 thành viên khác duyệt khi khả thi
- Mỗi thành viên commit bằng tài khoản riêng

## 15. Tài liệu

| Tài liệu | Nội dung |
| --- | --- |
| [docs/agent/de-bai.md](docs/agent/de-bai.md) | Đề bài |
| [docs/agent/nghiep-vu/](docs/agent/nghiep-vu/README.md) | Đặc tả sống theo module: quy tắc, use case, file code, quyết định; được ưu tiên khi tài liệu mâu thuẫn |
| [docs/agent/quyet-dinh.md](docs/agent/quyet-dinh.md) | Quyết định chung: phạm vi, quy trình, công cụ, triển khai, giao diện chung |
| [docs/agent/tien-trinh.md](docs/agent/tien-trinh.md) | Việc đang làm, tồn đọng |
| [docs/agent/kien-truc-code.md](docs/agent/kien-truc-code.md) | Quy ước code, cách kiểm tra, lỗi đã gặp |
| [docs/agent/erd.dbml](docs/agent/erd.dbml) | CSDL |
| [docs/agent/trien-khai.md](docs/agent/trien-khai.md) | Triển khai, vận hành bản online |
| [docs/agent/ke-hoach/](docs/agent/ke-hoach/README.md) | Kế hoạch việc lớn |
| `docs/ghi-chu/` | Tài liệu người dùng lưu; `reports/`: báo cáo đồ án (Word và các chương `.md`), ngừng cập nhật từ 2026-11-25 |
| [PRODUCT.md](PRODUCT.md) | Định hướng sản phẩm / UI |

## 16. AI Development Log

Nhóm có dùng AI hỗ trợ. Log chi tiết: _TODO — link file/trang_

| Nhiệm vụ | Công cụ AI | Đầu vào / Ngữ cảnh | Kết quả AI | Quyết định của nhóm | Kiểm tra / Xác minh |
| --- | --- | --- | --- | --- | --- |
| _TODO_ | | | | | |

---

_Tài liệu tham khảo, ghi nguồn template/thư viện: TODO_
