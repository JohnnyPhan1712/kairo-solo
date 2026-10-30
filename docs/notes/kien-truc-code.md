# Kiến trúc code giai đoạn 4 (đọc trước khi code tiếp)

Cập nhật: 2026-10-30 · Commit cuối: xem `git log -1` · Test: `php artisan test` (195/195 đạt lúc viết)

## 1. Cách trang thật dùng lại mockup

- Trang thật đặt trong `<x-app-shell>`, nạp `resources/js/kairo.js` (tự nạp mọi file `resources/js/modules/*.js`). Mockup (`/mockup`, `app.js`) giữ nguyên làm tham khảo.
- **My tasks và trang dự án dùng lại thẳng view của mockup**: `@include('mockup._task-view')` + `<x-detail-panel />`, store `tasks` trong `resources/js/tasks.js` (không chép sang module).
  - Máy chủ dựng `window.taskState` đúng dạng store: `App\Services\MyTasksService::state($user, ?$project)` (việc ở dạng `TaskService::present`, fields, projects, people, views).
  - `resources/js/modules/organize.js`: đổi việc sang dạng store (`toStore`), rồi `Alpine.effect` so từng việc và từng field với bản đã lưu; khác thì gọi route (tạo, PATCH, status, dependencies, việc con, fields), sau đó lấy lại bản của máy chủ. Mockup sửa thẳng `t.title`... nên không phải sửa template.
  - Trong `tasks.js` có móc chỉ bật khi có `window.taskSync`: `loadViews/saveViews` (tab lưu bằng `PUT /views`), `remove()` (xóa + Undo qua `/undo/{batch}`), `histOf/restore` (History thật), `canTalk` (dự án lưu trữ chỉ đọc). Mockup vẫn chạy như cũ.
  - Người được nhận diện bằng **nhãn** (`state.people`: id → tên, trùng tên thì thêm email). Field gửi xuống với **id dạng chuỗi**. Id tạm (`seq` 5000+, `s5001`, `f5001`) đổi sang id thật sau khi tạo (`remap`).
- **Schedule cũng dùng lại mockup**: `mockup/_planner` nhận `$cfg`, `$waiting`, `$calendars` (không truyền thì tự dựng từ MockData); `resources/js/planner.js` nhận tham số `sync` (add, move, remove) và chỉ gửi thay đổi giờ của khối có id; thay đổi chỉ phản chiếu máy chủ (BR22) bọc trong `quiet`.
- Trang khác (Inbox, Projects, Share, Profile, đăng nhập...) là Blade riêng trong `resources/views/<module>/`, chép từ mockup, logic Alpine trong `modules/<module>.js`.
- Bình luận không nằm trong `toStore` (nạp riêng khi mở panel), nên lấy lại việc từ máy chủ không xóa bình luận đang hiện. `detail-panel` dựng một khối cho **mỗi** việc: hiệu ứng nào chỉ dành cho việc đang mở phải kiểm `panel === t.id`.
- Panel Activity (`mockup/_activity`) dùng dữ liệu thật qua `taskSync.activity/restoreItem`; dòng nhật ký đổi sang dạng dòng mockup ở `activityRows` (`modules/organize.js`), câu hiển thị nằm ở `verb`. Tab Documents, Page và tệp trong panel dùng dữ liệu thật qua `DocumentService` + `taskSync`; tab Dashboard dùng số liệu đóng góp thật (`former`, `counts`) từ `MyTasksService::state` và xuất PDF/CSV qua `ProjectController::exportContribution`.

## 2. Quy ước bắt buộc

- **Audit trail** (`app/Models/Concerns/Auditable.php`, `app/Services/AuditService.php` singleton): model khai báo `protected array $audit = ['events' => [...], 'fields' => [...], 'cascade' => [...], 'except' => [...]]`. **Mọi lần xóa phải chạy trong `AuditService::batch(fn () => ...)`** (không thì LogicException); `batch()` trả `batch_id` cho nút Undo. Ghi tay: `AuditService::record($model, 'action', $old, $new)`. Lô Import phải có dòng `imported` của dự án.
- **Hạn**: giao diện `''` | `YYYY-MM-DD` | `YYYY-MM-DDTHH:MM` theo múi giờ người dùng; `due_at` lưu UTC; hạn cả ngày lưu 23:59:59 giờ địa phương (**giây 59** = không có giờ). Xem `TaskService::parseDue/formatDue`.
- Luật nghiệp vụ của việc chỉ ở `TaskService` (BR03–BR08, BR22); Restore value của việc cũng đi qua đây. Field: `FieldService`. Thành viên, lời mời: `MembershipService`.
- Quyền: Policy (`TaskPolicy`, `ProjectPolicy`, `FieldPolicy`); `Project::roleOf($user)`, `isEditableBy($user)`. Controller gốc có `AuthorizesRequests` (Laravel 13 bỏ sẵn).
- JS: gọi API bằng `api(method, url, body)` trong `resources/js/common/utils.js` (CSRF, ném lỗi kèm message máy chủ). Thông báo: `$dispatch('app-toast', 'text')` hoặc `{ text, undo: async () => ..., done }` (`<x-toast>`, 6 giây, Ctrl+Z) hoặc `{ kind: 'error', text }`.
- Lỗi nghiệp vụ trả `ValidationException` (422, message tiếng Anh cho giao diện). Comment code tiếng Việt, giao diện tiếng Anh.

## 3. Bản đồ file theo module

| Module | Máy chủ | Giao diện | Test |
|---|---|---|---|
| Dữ liệu | `database/migrations/2026_10_29_000000_create_kairo_tables.php`, `app/Models/*`, seeder | | `DataLayerTest` |
| Audit trail | `Concerns/Auditable`, `AuditService`, `AuditController`, `routes/modules/history.php`, lệnh `trash:purge` (`routes/console.php`) | `components/history-list`, `components/toast`, panel Activity `mockup/_activity`, trang `history/trash` + `modules/history.js` (nạp `taskState` của My tasks để có store `tasks` cho History chỉ đọc) | `AuditTrailTest`, `AuditAdversarialTest` |
| Tài khoản | `ProfileController`, `ProfileUpdateRequest`, `Middleware/EnsureAccountActive`, `Auth/*` | `auth/*`, `account/profile`, `components/guest` | `Account/AccountTest` |
| Việc + Inbox | `TaskService`, `TaskPolicy`, `TaskRequest`, `TaskController`, `TaskDependencyController`, `InboxController` | `tasks/inbox`, `tasks/partials/inbox-count`, `modules/tasks.js` | `Tasks/TaskTest` |
| My tasks, tab, field, Timeline, Dashboard | `MyTasksService` (state, dashboard, contribution, contributionTable), `MyTasksController` (`index`, `dashboard`), `ViewController` (`PUT /views`), `FieldService`, `FieldController`, `FieldPolicy`, `ProjectController::exportContribution` | `organize/my-tasks`, `mockup/_timeline`, `mockup/_dashboard`, `mockup/evidence`, `modules/organize.js`, móc trong `tasks.js` | `Organize/MyTasksTest`, `Organize/FieldTest`, `DashboardAndContributionTest` |
| Dự án | `ProjectService`, `ProjectPolicy`, `ProjectController`, `MembershipService`, `ProjectMemberController`, `InvitationController`, `Mail/ProjectInvitationMail` | `projects/index`, `projects/show`, `projects/partials/share`, `projects/partials/starred`, `invitations/show`, `modules/projects.js` | `Projects/ProjectTest`, `Projects/MembershipTest` |
| Bình luận, Messages | `CommentService` (bình luận, message, trả lời), `CommentPolicy`, `MessagePolicy`, `CommentController` (kể cả `reply`), `MessageController`, route trong `routes/modules/projects.php`; `MyTasksService::state` gửi kèm `messages` của dự án | `components/comment-thread` (prop `url`), tab Comments của `detail-panel` (`x-effect` nạp khi mở việc), `mockup/_messages`, `taskSync.comments/addComment/editComment/addMessage/remove` trong `modules/organize.js` | `Projects/CommentTest`, `Projects/MessageTest` |
| Xuất lịch | `IcsExportService`, `CalendarExportController`, `routes/modules/email.php` (route `.ics` gỡ nhóm `web`) | `email/calendar-export` | `Email/CalendarExportTest` |
| Email-to-Task | `InboundEmailController` (xác thực Mailgun: chữ ký, timestamp, token dùng một lần trong Cache; chỉ nhận trường dạng chuỗi), `EmailToTaskService::receive` (ghi `inbound_emails` trước, bắt `UniqueConstraintViolationException`, `messageKey`, tiêu đề, tệp qua `DocumentService::upload`), `InboxAddressController`, `config/services.php` khóa `inbound_email` (`INBOUND_EMAIL_DOMAIN`, `MAILGUN_WEBHOOK_SIGNING_KEY`), route webhook gỡ nhóm `web` | `email/inbox-address` (Blade server-render, hộp xác nhận Alpine như `calendar-export`) | `Email/InboundEmailTest`, `Email/InboxAddressTest` |
| Nguồn lịch | `IcsSyncService` (fetch, parse, sync, convert), `CalendarSourceController`, `CalendarEventController`, `CalendarSourcePolicy`, `routes/modules/calendars.php`, lệnh `calendars:sync` (`routes/console.php`) | `calendars/sources`, `calendars/partials/drawer`, `calendars/partials/top-bar`, `modules/calendars.js` | `Calendars/CalendarSourceTest` |
| Lập kế hoạch | `PlannerService` (dữ liệu lưới, luật khối giờ BR17–BR19), `PlannerController`, `TimeBlockController`, `TimeBlockPolicy`, `routes/modules/planner.php` | `planner/schedule` (dùng lại `mockup/_planner`), `planner.js` của mockup nhận `sync`, `modules/planner.js` (tải FullCalendar động, `window.plannerSync`), `planner/partials/now-bar` | `Planner/ScheduleTest` |
| Quản trị | `AdminUserService` (BR31: không tự khóa, không khóa admin cuối, xóa `sessions`), `Middleware/EnsureUserIsAdmin` (bí danh `admin`), `Admin/UserController`, `Admin/AuditLogController` (chỉ `select` siêu dữ liệu), `routes/modules/admin.php`; `AuditService::recordUpdate` đặt action `locked`/`unlocked` cho User | `admin/users`, `admin/audit`, `admin/partials/pager` (Blade server-render, form GET, không có JS riêng) | `Admin/AdminUsersTest`, `Admin/AdminAuditLogTest` |
| Thông báo | `ReminderService` (giờ làm việc `window`/`inHours`/`snap`, mốc `sendTimes`, `pending`, `send`, `example`), `DigestService` (`yourDay`, `mentions`, `mentionLines` theo BR15), `NotificationMail` (`kind` chọn view `mail.{kind}`), `NotificationController`, lệnh `notifications:send` (`app/Console/Commands/SendNotifications`, lịch mỗi phút ở `routes/console.php`), `routes/modules/notifications.php`, cột `users.mention_digest` | `notifications/settings` (chép `mockup/reminders`, công tắc lưu ngay), `modules/notifications.js`, `mail/{reminders,your-day,mentions,test}` (email chữ thường, `{!! !!}` vì không phải HTML) | `Notifications/DueRemindersTest`, `YourDayTest`, `MentionsTest`, `NotificationSettingsTest` (nền `NotificationTestCase`) |
| Tài liệu, Page | `DocumentService` (tải tệp ≤10 MB, chặn đuôi thực thi/kịch bản, liên kết http/https, tạo/sửa/xóa Page, BR41 presence trong Cache), `DocumentController`, `PagePolicy`, `AttachmentPolicy`, `routes/modules/documents.php` | `mockup/_task-view` (tab Documents, trình soạn Page, Page History), `editor.js` (Tiptap + tải ảnh/tệp + khôi phục phiên bản), `modules/organize.js` (`pqueue`, `fqueue`, `taskSync.upload/addLink/createPage/pingEditing/pageHistory/restorePage`) | `DocumentTest` |

## 4. Kiểm tra

- Test: `php artisan test` (MySQL `kairo_solo_test`, RefreshDatabase). Seed thử trên DB test: `DB_DATABASE=kairo_solo_test php artisan migrate:fresh --seed`.
- Giao diện: `npm run build`, rồi `preview_start` tên `kairo` (cổng 8001 thường bận vì người dùng chạy server riêng, sẽ tự sang 8003). Đăng nhập `owner@kairo.test` / `password` (4 tài khoản demo, README mục 9).
- Khung trình duyệt bị ẩn thì `requestAnimationFrame` không chạy: Alpine treo bước ẩn của `x-show` (thấy cả khung loading lẫn dữ liệu). Không phải lỗi code; kiểm bằng dữ liệu (`Alpine.$data`) thay vì ảnh chụp.
- Khung trình duyệt hay không vẽ được (screenshot timeout): điều khiển bằng `javascript_tool`, ví dụ `Alpine.$data(document.querySelector('[x-data^="shareDialog"]'))`, `Alpine.store('tasks')`. Lỗi mạng xem bằng `read_network_requests`.
- `migrate:fresh` trên DB dev `kairo_solo` bị chặn với Claude: nhờ người dùng chạy.

## 5. Lỗi đã gặp, tránh lặp lại

- Laravel 13 `Model::isSoftDeletable()` là static có sẵn: không tự định nghĩa lại.
- `sed` xóa theo mẫu dễ xóa nhầm dòng khác (đã xóa nhầm `use ...PasswordController`): sửa file PHP bằng Edit.
- Python với chuỗi chứa `\U` (namespace `App\Users`) lỗi unicode escape: dùng Edit.
- Heredoc bash rất dài (nhiều file một lệnh) bị lỗi phân tích: ghi từng file bằng Write.
- Tạo `User` (kể cả `User::factory()->create()`) ghi nhật ký `created` của field, view mặc định: test đếm hay liệt kê `audit_logs` phải lọc theo `auditable_type` hoặc `DB::table('audit_logs')->delete()` sau khi tạo người dùng (model chặn xóa).
- `x-btn` render `\nLabel</button>` (có xuống dòng): test tìm nút bằng `preg_match`, không `substr_count('>Label</button>')`. `php artisan tinker` treo trong Bash tool (tương tác), không dùng.
- Test gộp 5 phút (BR36): hai lần sửa cùng trường trong 5 phút thành một dòng; muốn hai dòng thì `travel(6)->minutes()`.
- `Builder::each()` khi vừa đọc vừa xóa bỏ sót dòng: dùng `->get()->each`.
- `composer require` xóa `bootstrap/cache/packages.php`, `services.php`; thư mục có thuộc tính Read-only của Windows thì PHP coi là không ghi được và `php artisan` hỏng hẳn: `attrib -R bootstrap\cache` rồi `php artisan package:discover`.
- Guzzle chỉ nhận một số tùy chọn `curl` (có `CURLOPT_RESOLVE`, không có `CURLOPT_MAXFILESIZE`) và không cho dùng `curl` khi bật `stream`: giới hạn dung lượng bằng tùy chọn `progress` (trả `true` là dừng).
- Test webhook có tệp: `$this->post()` không nhận tệp, dùng `$this->call('POST', $uri, $fields, [], $files)`. PHPUnit 12 chỉ nhận attribute `#[DataProvider('tên')]` (chú thích `@dataProvider` bị bỏ qua). `route()->gatherMiddleware()` trả tên nhóm (`web`) chứ không phải lớp: kiểm "ngoài nhóm web" bằng `assertSame([], ...)` kèm đối chứng một trang thường. Trường form dạng mảng (`x[]=1`) ép sang chuỗi sinh lỗi "Array to string conversion" thành 500: ở endpoint công khai dùng `is_string($request->input(...))`.
- `Http::fake` gọi lần hai trong cùng test không thay stub cũ (stub đầu khớp trước): dùng một `Http::sequence()`. Mẫu URL không khớp query string: thêm `*` cuối. Luôn `Http::preventStrayRequests()` để test không gọi mạng thật.
- Test thông báo: `Carbon::setTestNow(...->utc())` (Carbon giữ múi giờ của mốc, ghi vào CSDL sẽ lệch); `whereBetween`/`where` với Carbon theo múi giờ người dùng phải `->utc()` trước khi làm tham số (cột lưu UTC); `User::factory()->create()` không nạp mặc định của CSDL (cột boolean là null): thêm `->fresh()`; thay `Mail::fake()` bằng bản ném lỗi: lớp con của `MailFake` cần `new MailManager($app)` (`app('mail.manager')` lúc này đã là bản giả); `Mail::sent(Lớp::class, fn)` trả danh sách để `assertSeeInText`; model `Auditable` (nguồn lịch, thành viên...) xóa trong test cũng phải `AuditService::batch`. Chạy `php artisan migrate` (không phải `migrate:fresh`) trên DB dev khi chỉ thêm cột.
