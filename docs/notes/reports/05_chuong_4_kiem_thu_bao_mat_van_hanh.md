# Chương 4. Kiểm thử, bảo mật và vận hành

Chương này trình bày chiến lược và kết quả kiểm thử tự động thực tế của hệ thống Kairo (đo chạy trực tiếp ngày 2026-12-03), các lỗi quan trọng đã phát hiện và khắc phục, hệ thống biện pháp bảo mật đối chiếu theo yêu cầu phi chức năng (`NFR01`–`NFR12`), cùng quy trình cài đặt và vận hành bản trực tuyến tại `https://kairo-mail.tech`.

## 4.1. Kiểm thử

### 4.1.1. Chiến lược kiểm thử

Hệ thống kết hợp nhiều tầng kiểm thử tự động tích hợp sẵn trong GitHub Actions CI (`.github/workflows/ci.yml`) chạy trên MySQL 8.0 thật (không dùng giả lập SQLite) nhằm kiểm chứng đầy đủ các ràng buộc `CHECK`, cột sinh `owner_flag`, khóa duy nhất và giao dịch khóa dòng của MySQL.

**Bảng 4.1. Phạm vi, công cụ và kết quả kiểm thử tự động (xác minh ngày 2026-12-03)**

| Loại kiểm thử | Phạm vi | Công cụ / Phương pháp | Số lượng & Kết quả xác minh |
| --- | --- | --- | --- |
| Kiểm thử đơn vị (Unit) | Xác thực chữ ký DKIM (`MailAuth`), kiểm mã đặc tả sống (`NghiepVuNumberingTest`), chuyển đổi Markdown Page (`PageMarkdownTest`) | PHPUnit 12.5 (`tests/Unit/`, 4 tệp) | **52 test — Đạt 100%** (chạy thật 2026-12-03) |
| Kiểm thử tích hợp / tính năng (Feature) | 13 phân hệ nghiệp vụ, phân quyền Policy, Audit Trail đối nghịch, Email-to-Task, MCP OAuth & 42 tool, Chi phí/Timesheet, AI Meeting, Google 2 chiều, đếm truy vấn (`QueryCountTest`), 9 hàm thuần JS (`JsChecksTest`) | PHPUnit 12.5 trên MySQL `kairo_solo_test` (`tests/Feature/`, 113 tệp) | **805 test — Đạt 100%** (tổng PHPUnit: **857/857 test, 6.624 assertion — Đạt 100%**) |
| Kiểm thử đầu-cuối (E2E) & Truy cập (a11y) | Luồng trình duyệt thật (đăng nhập, kéo thả Planner/Schedule, tài liệu/Page conflict, Collaborator, Overview/Status, Time/Budget/Timesheet, Meeting, MCP OAuth, phím tắt, Undo) và kiểm chuẩn tương phản WCAG A/AA | Playwright 1.63 + `@axe-core/playwright` 4.14 (`tests/e2e/`, 18 tệp `*.spec.js`, cấu hình trong `.github/workflows/ci.yml`) | Có đủ 18 tệp kịch bản E2E trong repo và CI; kết quả chạy mới nhất kèm ảnh báo cáo: `[Chờ bổ sung]` |
| Định dạng mã nguồn | Toàn bộ mã PHP theo chuẩn PSR-12 / Laravel | Laravel Pint 1.27 (`php vendor/bin/pint --test`) | **Đạt 100%** (`passed`, 0 lỗi định dạng, chạy thật 2026-12-03) |
| Phân tích tĩnh (Static Analysis) | Kiểm tra kiểu dữ liệu, gọi sai phương thức/thuộc tính trên toàn bộ `app/` | Larastan 3.15 / PHPStan mức 5 (`php vendor/bin/phpstan analyse`) | **Đạt 100%** (`[OK] No errors`, chạy thật 2026-12-03) |
| Kiểm tra lỗ hổng gói phụ thuộc | Gói Composer và npm mức cao trở lên | `composer audit`, `npm audit --audit-level=high` (tích hợp CI) | Cấu hình tự động trong `.github/workflows/ci.yml` |
| Kiểm thử thủ công trên thiết bị thật | Giao diện đa màn hình (Desktop, Tablet, Mobile) | Trình duyệt thực tế | `[Chờ bổ sung]` |

Phân bố **857 bài kiểm thử PHPUnit** đã chạy đạt trên MySQL `kairo_solo_test` ngày 2026-12-03 theo từng nhóm thư mục:

- `tests/Unit/` (52), `tests/Feature/` gốc (86, gồm `AuditTrailTest`, `AuditAdversarialTest`, `DataLayerTest`, `RouteAccessTest`, `ErrorPagesTest`, `NoStoreHtmlTest`, `QueryCountTest`, `JsChecksTest`, `SearchTest`, `SearchResultsTest`, `DashboardAndContributionTest`, `DocumentTest`…),
- `Account` (36), `Admin` (22), `Auth` (16), `Calendars` (43), `Documents` (32), `Email` (52), `Mcp` (66), `Meetings` (66), `Notifications` (46), `Organize` (70), `Planner` (25), `Projects` (94), `Tasks` (71), `Time` (80).

### 4.1.2. Test case luồng nghiệp vụ chính

**Bảng 4.2. Các test case tiêu biểu của luồng nghiệp vụ chính (trích từ bộ PHPUnit đã chạy đạt 2026-12-03)**

| Mã TC | Phân hệ / Mô tả | Điều kiện & Dữ liệu kiểm thử | Kết quả mong đợi | Minh chứng tệp test | Trạng thái |
| --- | --- | --- | --- | --- | --- |
| TC01 | Cấp tài khoản nội bộ & bắt đổi mật khẩu lần đầu (UC01.02, BR01.04) | Admin tạo tài khoản mới (`REGISTRATION=false`), người dùng đăng nhập lần đầu và truy cập `/my-tasks` | Bị `EnsurePasswordChanged` chuyển về `/first-password` (JSON trả 403); đổi sang mật khẩu khác mật khẩu cấp mới vào được app | `tests/Feature/Admin/AdminUsersTest.php`, `tests/Feature/Auth/InternalUseTest.php` | Đạt |
| TC02 | Tạo việc, giao việc, việc con, lặp lại & phụ thuộc FS (UC02.01–UC02.06) | Editor tạo việc, giao cho Editor khác, nối phụ thuộc FS và đánh dấu hoàn thành việc lặp | Việc vào section đầu My tasks người nhận kèm dòng Inbox `assigned`; hoàn thành sinh kỳ kế tiếp giữ giờ và báo `unblocked` cho việc chờ | `tests/Feature/Tasks/AssignmentTest.php`, `RepeatTest.php`, `DependencyShiftTest.php`, `SubtaskParentTest.php` | Đạt |
| TC03 | Collaborator & nhận thông báo ngữ cảnh (BR02.04) | Thành viên bình luận, thêm collaborator hoặc tự Join/Leave rồi đăng bình luận/đính tệp | Collaborator nhận Inbox/email gom bình luận, tệp, hoàn thành; rời dự án tự gỡ khỏi collaborator | `tests/Feature/Tasks/CollaboratorTest.php`, `InboxNotificationsTest.php` | Đạt |
| TC04 | Quản lý tab view, 6 kiểu field, Field access & Export CSV (UC03.01–UC03.05) | Tạo field People, Number có định dạng tiền tệ; chỉnh view dự án và xuất CSV | View dự án giữ nháp cho tới Save view; CSV UTF-8 BOM thoát công thức `= + - @` và đúng cột/thứ tự | `tests/Feature/Organize/ViewTabTest.php`, `PeopleFieldTest.php`, `FieldAccessTest.php`, `CsvExportTest.php` | Đạt |
| TC05 | Template gallery, Import CSV mở rộng & Undo import (UC04.01, UC04.09, UC04.10) | Lưu mẫu dự án kèm việc, tạo dự án với ngày bắt đầu mới; nhập CSV có Start date, Subtask of, field tùy chỉnh rồi bấm Undo import | Ngày tự dịch theo Work days; lỗi từng dòng hiển thị ở xem trước không ghi DB; Undo import xóa mềm cả lô | `tests/Feature/Projects/TemplateTasksTest.php`, `CsvImportMoreTest.php` | Đạt |
| TC06 | Status update cộng tác & tab Workload (BR04.07, BR04.08, BR04.11) | Tạo bản nháp trạng thái, chia sẻ collaborator, thêm mục nổi bật, đăng bài; mở Workload | Nháp riêng tư tới khi đăng; đăng xong đổi nhãn dự án và báo Inbox; Workload tính sức chứa trừ ngày nghỉ/Out of office/nghỉ trưa | `tests/Feature/Projects/StatusDraftTest.php`, `StatusUpdateTest.php`, `WorkloadTest.php` | Đạt |
| TC07 | Tài liệu, Page KaTeX & giải quyết xung đột phiên bản 409 (UC05.01, UC05.02) | Hai người cùng mở Page; người A lưu trước làm đổi `pages.version`, người B gửi lưu bản cũ | Yêu cầu của B bị từ chối 409 kèm bản mới nhất để xử lý, không âm thầm ghi đè nội dung của A | `tests/Feature/Documents/PageConflictTest.php`, `DocumentTest.php` | Đạt |
| TC08 | Lập kế hoạch Planner & Schedule, hoàn thành trả lại giờ (UC06.01–UC06.04) | Kéo việc đặt `planned_on`, tạo khối giờ trên Schedule, hoàn thành giữa chừng | Tạo khối tự xóa `planned_on`; hoàn thành xóa khối chưa chạy và cắt khối đang chạy làm tròn lên 15 phút; popup Your day chỉ hiện 1 lần/ngày | `tests/Feature/Planner/ScheduleTest.php`, `PlanningTest.php`, `DayReviewTest.php` | Đạt |
| TC09 | Ghi giờ, đồng hồ bấm giờ, Budget & Timesheets tuần (UC07.01–UC07.04) | Chạy timer qua nửa đêm, ghi giờ, đặt Budget & đơn giá, nộp tuần Timesheet và duyệt Approve/Reject | Dừng timer tách ngày tự động; Actual đạt 80%/100% báo Inbox Chủ dự án; tuần In review khóa sửa giờ của người nộp | `tests/Feature/Time/TimerTest.php`, `BudgetTest.php`, `BudgetAlertTest.php`, `TimesheetApprovalTest.php` | Đạt |
| TC10 | Cuộc họp AI & lên lịch họp Google Meet cho dự án (UC08.02–UC08.08) | Nhận đoạn WebM phân đoạn, chạy job `ProcessMeeting` với Gemini giả lập, duyệt gợi ý việc; Schedule meeting cho dự án | Biên bản tạo thành Page ẩn; Add gợi ý khóa dòng chống trùng; đồng bộ sửa/hủy từ Google Calendar | `tests/Feature/Meetings/MeetingRecordingTest.php`, `MeetingAiTest.php`, `MeetingSuggestionsTest.php`, `MeetingScheduleTest.php` | Đạt |
| TC11 | Đồng bộ `.ics`, Google Calendar 2 chiều & link iCal (UC09.01–UC09.07) | Đồng bộ nguồn Task `.ics` và Google Calendar API, bật Show my due dates, truy cập `/ical/{user}/{token}.ics` | Nguồn Task tự tạo việc không trùng; Google push đối soát hạn theo Kairo; reset link iCal làm link cũ trả 404 ngay | `tests/Feature/Calendars/CalendarSourceTest.php`, `GoogleCalendarTest.php`, `GoogleCalendarPushTest.php`, `tests/Feature/Planner/PlanFeedTest.php` | Đạt |
| TC12 | Nhận email thành việc qua Mailgun MIME & tự kiểm DKIM (UC09.08) | Gửi webhook `POST /webhooks/inbound-email/mime` với thư ký DKIM RSA-SHA256 hợp lệ tới `x@` và `x+p{id}@` | Xác thực đúng người gửi từ email chính/phụ, tạo việc đúng dự án, gán người ở `To` và collaborator ở `Cc`, chống trùng theo `(user_id, message_id)` | `tests/Unit/MailAuthTest.php`, `tests/Feature/Email/SharedAddressTest.php`, `InboundEmailTest.php` | Đạt |
| TC13 | MCP OAuth 2.0, gọi tool theo lô, xác nhận 2 bước & Undo (UC10.01–UC10.07) | Kết nối OAuth Passport, gọi `create_tasks`, `update_project` thêm thành viên, `create_upload_link`, `undo` | Savepoint cô lập việc lỗi; `update_project` bắt buộc gửi lại kèm `confirm_token`; `undo` hoàn tác cả lô trong 10 phút | `tests/Feature/Mcp/McpOAuthTest.php`, `WriteTaskToolsTest.php`, `ProjectToolsTest.php`, `UploadToolTest.php`, `DeleteUndoToolsTest.php` | Đạt |
| TC14 | Nhắc hạn 4 mốc, Your day, Audit Trail, Trash & Contribution (UC11.02–UC12.05) | Chạy `notifications:send` trong/ngoài Do not disturb; xóa mục rồi Undo hoặc Restore từ Trash; xuất Contribution | Mốc trước hạn lùi trước giờ im lặng; xóa ngoài `AuditService::batch` ném `LogicException`; Contribution giữ cựu thành viên | `tests/Feature/Notifications/DueRemindersTest.php`, `YourDayTest.php`, `tests/Feature/AuditTrailTest.php`, `DashboardAndContributionTest.php` | Đạt |

### 4.1.3. Trường hợp biên

**Bảng 4.3. Kiểm thử các trường hợp biên trọng yếu (đã chạy đạt trong PHPUnit 2026-12-03)**

| Mã | Tình huống biên | Kết quả mong đợi | Minh chứng tệp test |
| --- | --- | --- | --- |
| EC01 | Tạo/kéo giãn khối giờ kết thúc sau hạn chót của việc chưa quá hạn (BR06.04) | Máy chủ từ chối `422` kèm thông báo hạn; không lưu khối | `tests/Feature/Planner/ScheduleTest.php` |
| EC02 | Nối phụ thuộc tạo vòng lặp gián tiếp A → B → C → A (BR02.11) | Máy chủ từ chối `422`, không ghi bảng `task_dependencies` | `tests/Feature/Tasks/TaskTest.php` |
| EC03 | Hai webhook Mailgun cùng `Message-ID` gửi đồng thời hoặc phát lại `token` (BR09.10, NFR08) | Token phát lại trả `401`; trùng `Message-ID` bị khóa duy nhất chặn, hoàn tác giao dịch và trả `200`, chỉ tạo đúng 1 việc | `tests/Feature/Email/InboundEmailTest.php` |
| EC04 | Giả mạo header kết quả DKIM của Mailgun, gửi `Bcc` tới `x@`, đổi nội dung/chủ đề sau khi ký, dùng `rsa-sha1` hoặc thẻ `l=` (BR09.11) | Toàn bộ 40+ biến thể tấn công bị `App\Support\MailAuth` từ chối, bỏ qua im lặng (không tạo việc) | `tests/Unit/MailAuthTest.php`, `tests/Feature/Email/SharedAddressTest.php` |
| EC05 | Tải link `.ics` trỏ vào địa chỉ nội bộ (`127.0.0.1`, `10.x`, `169.254.169.254`), chuyển hướng vòng hoặc vượt 5 MB (NFR04) | `IcsSyncService::fetch` chặn trước khi tải, giữ nguyên sự kiện cũ và chỉ ghi tên máy chủ vào `last_error` | `tests/Feature/Calendars/CalendarSourceTest.php` |
| EC06 | Tải tệp chứa mã HTML/SVG/PHP đổi đuôi thành `.png` hoặc `.txt` (BR05.01) | Kiểm tra `finfo` phát hiện MIME cấm (`DocumentService::BLOCKED_MIME`), từ chối `422` | `tests/Feature/DocumentTest.php` |
| EC07 | Ghi giờ vượt quá tổng 24 giờ trong một ngày cộng dồn trên nhiều dự án, hoặc bấm Undo khôi phục giờ vào tuần đã nộp (BR07.01, BR07.05) | Từ chối `422` mà không tiết lộ giờ ở dự án khác; tuần đã khóa chặn cả sửa lẫn Undo | `tests/Feature/Time/TimeEntryTest.php`, `TimesheetTest.php` |
| EC08 | Gửi lại đoạn ghi âm WebM trùng `part`/`seq` khi rớt mạng hoặc bỏ dở bản ghi quá 30 phút (BR08.05, BR08.07) | Máy chủ không nối trùng byte âm thanh, trả số đoạn mong đợi; `meetings:close-stale` tự chốt hoặc dọn | `tests/Feature/Meetings/MeetingRecordingTest.php` |
| EC09 | Quản trị viên tự khóa chính mình hoặc khóa quản trị viên hoạt động cuối cùng (BR13.03); Chủ dự án tự rời khi chưa chuyển chủ (BR04.01) | Từ chối `422` trong giao dịch khóa dòng; bảo toàn tối thiểu 1 admin và 1 chủ dự án | `tests/Feature/Admin/AdminUsersTest.php`, `tests/Feature/Projects/MembershipTest.php` |
| EC10 | Hoàn tác (`POST /undo/{batch}`) sau khi người khác đã chỉnh sửa hoặc bình luận lên mục trong lô (BR12.04, BR10.06) | Từ chối `409 Conflict` tránh ghi đè công sức của người khác | `tests/Feature/Tasks/UndoConflictTest.php`, `tests/Feature/Mcp/DeleteUndoToolsTest.php` |

### 4.1.4. Kiểm thử phân quyền

Tất cả các kiểm thử phân quyền dưới đây đều gọi thẳng HTTP endpoint/API bằng tài khoản không đủ quyền (không chỉ kiểm tra ẩn/hiện nút giao diện) và đều đã chạy đạt trong bộ PHPUnit ngày 2026-12-03.

**Bảng 4.4. Kiểm thử phân quyền phía máy chủ**

| Mã | Chức năng / Đường dẫn | Tài khoản thử | Kết quả mong đợi & Thực tế | Minh chứng tệp test |
| --- | --- | --- | --- | --- |
| AUTH01 | Toàn bộ route cần đăng nhập khi chưa xác thực | Khách chưa đăng nhập | Chuyển hướng `/login` hoặc `401` (JSON/MCP) | `tests/Feature/RouteAccessTest.php`, `tests/Feature/Mcp/McpOAuthTest.php` |
| AUTH02 | Xem/sửa/xóa việc cá nhân hoặc dự án của người khác (IDOR) | Người dùng không phải thành viên dự án | Từ chối `403` (web) hoặc cùng thông báo `not found` (MCP, BR10.02) | `tests/Feature/Tasks/TaskTest.php`, `tests/Feature/Mcp/ReadTaskToolsTest.php` |
| AUTH03 | Thành viên Chỉ xem (Viewer) sửa việc, kéo thẻ, bình luận hoặc ghi giờ | Vai trò `viewer` | Từ chối `403` ở mọi đường ghi | `tests/Feature/Projects/ProjectTest.php`, `CommentTest.php`, `Time/TimeEntryTest.php` |
| AUTH04 | Thành viên Bình luận (Commenter) bình luận việc/trả lời message so với sửa việc/gửi message mới/đính tệp | Vai trò `commenter` | Cho phép bình luận & trả lời; từ chối `403`/`422` khi sửa việc, tạo message, đính tệp, nhận giao việc | `tests/Feature/Projects/CommenterTest.php` |
| AUTH05 | Biên tập sửa field hoặc cột Assignee/Due date/Estimated time bị Chủ dự án khóa Field access | Vai trò `editor` không có trong `editor_ids` | Từ chối `403` ở cả sửa tay lẫn Import CSV | `tests/Feature/Organize/FieldAccessTest.php`, `Projects/CsvImportMoreTest.php` |
| AUTH06 | Biên tập hoặc Chỉ xem truy cập Budget, đơn giá, cột Cost hoặc dữ liệu trang dự án | Vai trò `editor`, `viewer` | Trả `403` khi gọi `/projects/{id}/budget`, quét toàn bộ JSON phản hồi không rò rỉ tiền/đơn giá | `tests/Feature/Time/BudgetTest.php`, `Projects/WorkloadTest.php` |
| AUTH07 | Người duyệt Timesheet được chỉ định xem tuần có giờ ở dự án mình không tham gia | Tài khoản `timesheet_reviewer` | Thấy tên dự án và số giờ để duyệt, ẩn hoàn toàn tên việc/mô tả và chặn sửa giờ (`403`) | `tests/Feature/Time/TimesheetReviewerTest.php` |
| AUTH08 | Thao tác ghi trên dự án đã lưu trữ (`archived_at != null`) | Chủ dự án, Biên tập | Từ chối `403 "Archived projects are read-only."` | `tests/Feature/Projects/ProjectTest.php` |
| AUTH09 | Người dùng thường gọi `/admin/*`; Quản trị viên truy cập `/admin/audit-logs` | Người dùng thường / Quản trị viên | Người dùng thường nhận `403`; Quản trị viên chỉ nhận siêu dữ liệu, không có `old_values`/`new_values` | `tests/Feature/Admin/AdminAuditLogTest.php`, `AuditAdversarialTest.php` |
| AUTH10 | Tài khoản bị khóa (`is_locked = true`) duy trì phiên web, gọi `/mcp` hoặc tải `/ical/{user}/{token}.ics` | Tài khoản bị khóa | Web tự đăng xuất, MCP trả `403`, iCal trả `404`, email/đồng bộ bỏ qua | `tests/Feature/Account/AccountTest.php`, `Mcp/McpOAuthTest.php`, `Planner/PlanFeedTest.php` |

### 4.1.5. Kiểm thử responsive

Hệ thống đã hiện thực hóa bố cục responsive dưới ngưỡng `768px` (menu ngăn `☰`, panel chi tiết toàn màn hình, thanh tab cuộn/xuống dòng gọn) và tích hợp kiểm tra tự động tương phản màu WCAG A/AA bằng `@axe-core/playwright` trong `tests/e2e/smoke.spec.js`. Bảng đo kiểm thủ công chi tiết trên từng kích thước thiết bị thực tế chưa ghi nhận biên bản đầy đủ:

**Bảng 4.5. Ma trận kiểm thử responsive thủ công**

| Màn hình / Luồng | Desktop (≥ 1280px) | Tablet (768–1024px) | Mobile (< 768px) | Ghi chú |
| --- | --- | --- | --- | --- |
| Đăng nhập, My tasks (List/Board/Calendar) | `[Chờ bổ sung]` | `[Chờ bổ sung]` | `[Chờ bổ sung]` | `[Chờ ghi nhận kiểm thử tay]` |
| Trang dự án (Overview, Gantt, Workload, Documents) | `[Chờ bổ sung]` | `[Chờ bổ sung]` | `[Chờ bổ sung]` | `[Chờ ghi nhận kiểm thử tay]` |
| Planner, Schedule, Timesheets, Meetings | `[Chờ bổ sung]` | `[Chờ bổ sung]` | `[Chờ bổ sung]` | `[Chờ ghi nhận kiểm thử tay]` |

### 4.1.6. Lint, định dạng và phân tích tĩnh

Các công cụ kiểm soát chất lượng mã nguồn được chạy trực tiếp trên kho mã ngày 2026-12-03 và đồng thời cấu hình bắt buộc trong CI (`.github/workflows/ci.yml`):

- **Laravel Pint 1.27 (`php vendor/bin/pint --test`):** Đạt **100%** (`{"tool":"pint","result":"passed"}`), không có tệp PHP nào vi phạm chuẩn định dạng.
- **Larastan 3.15 / PHPStan mức 5 (`php vendor/bin/phpstan analyse --no-progress`):** Đạt **`[OK] No errors`** (cấu hình tại `phpstan.neon`, baseline lịch sử lưu tại `phpstan-baseline.neon` để mọi mã mới đều không phát sinh lỗi kiểu).
- **Kiểm tra nhất quán đặc tả sống (`php tools/danh-so.php --check` qua `NghiepVuNumberingTest`):** Đạt **100%**, xác nhận toàn bộ 74 mã `UCmm.nn`, 117 mã `BRmm.nn` và các tham chiếu trong mã nguồn, kiểm thử, tài liệu kỹ thuật không trùng lặp, không thiếu và không còn mã kiểu cũ.

### 4.1.7. Rà soát mã nguồn và kiểm thử có hỗ trợ AI

Mỗi tính năng phát triển trên nhánh riêng (`feat/*`, `fix/*`) trước khi gộp vào `main` đều đi qua quy trình rà soát nhiều lớp: viết kiểm thử tự động song song mã nguồn, chạy rà soát chất lượng mã (`php-reviewer`), bổ sung rà soát bảo mật (`security-reviewer`) khi đụng xác thực, phân quyền, tải tệp, webhook email, chi phí hoặc MCP, và tự mở trình duyệt đối chiếu giao diện thực tế (Playwright + axe). Mọi đề xuất từ công cụ AI đều được xác minh lại bằng bộ test chạy thật trên MySQL và kiểm tra diff trước khi gộp.

## 4.2. Lỗi quan trọng đã phát hiện và xử lý

Bảng dưới đây tổng hợp các lỗi thực tế đã phát hiện và khắc phục trong quá trình phát triển và rà soát (trích từ lịch sử xử lý tại `docs/progress.md`; kho lưu trữ phát triển cá nhân không mở GitHub Issue riêng nên cột `Issue / PR` để trống theo đúng thực tế):

**Bảng 4.6. Các lỗi quan trọng đã phát hiện và xử lý**

| Mã lỗi | Mô tả lỗi | Nguyên nhân | Cách xử lý | Issue / PR |
| --- | --- | --- | --- | --- |
| BUG-01 | Lỗ hổng giả mạo người gửi ở Email-to-Task địa chỉ chung `x@`: header kết quả xác thực của Mailgun có thể bị giả mạo qua đường nội bộ Mailgun | Quá tin vào header kết quả SPF/DKIM do trung gian đính kèm thay vì tự xác minh chữ ký mật mã của thư gốc | Chuyển webhook sang `/webhooks/inbound-email/mime` nhận toàn bộ thư gốc `body-mime`; xây dựng `App\Support\MailAuth` tự kiểm chữ ký DKIM RFC 6376 (`rsa-sha256`, khóa DNS ≥ 1024 bit, bắt buộc ký `From`/`To`/`Cc`/`Subject`/`Message-ID`/`Content-Type`), bổ sung 44 test trong `MailAuthTest` | |
| BUG-02 | Link xác minh email phụ gửi qua thư trả lỗi `403 Invalid signature` khi người dùng bấm mở | Template thư chữ thường dùng cú pháp Blade `{{ $url }}` làm escape ký tự `&` thành `&amp;`, phá hỏng chữ ký URL ký sẵn của Laravel | Đổi sang `{!! $url !!}` trong template thư chữ thường và bổ sung bài kiểm thử trích trực tiếp đường link từ nội dung thư gửi ra (`OtherEmailsTest`) | |
| BUG-03 | Các tab `Dependencies`, `Scheduling`, `Time & budget` trong hộp Project settings biến mất, làm hỏng 4 bài kiểm thử E2E | Thẻ đóng `</label>` dư thừa khi thay ô chọn ngày chuẩn Kairo (`components/date-field`) làm gãy cấu trúc DOM Alpine | Loại bỏ thẻ `</label>` thừa trong `projects/partials/settings`, chạy lại toàn bộ E2E xác nhận hiển thị đủ tab | |
| BUG-04 | Race condition sinh dòng trùng trên lưới Timesheets khi bấm thao tác song song, hoặc thay đổi dòng sau khi tuần đã nộp | Thao tác thêm/bỏ dòng `timesheet_rows` chưa đặt trong khóa theo người dùng và chưa kiểm lại trạng thái khóa tuần | Bọc toàn bộ thao tác dòng Timesheet trong khóa người dùng, chặn sửa khi tuần ở `submitted`/`approved`, chuyển Export CSV sang phát dần từng dòng (`TimesheetTest`) | |
| BUG-05 | Bài kiểm thử truy cập `axe` trên trang `/planner` báo lỗi tương phản màu dưới ngưỡng WCAG AA | Giao diện làm mờ (`opacity`) quá thấp đối với các công việc đã hoàn thành trên nền tối | Bỏ làm mờ quá mức ở Planner, tinh chỉnh bộ biến màu Dark trung tính trong `resources/css/app.css` và xác minh lại toàn bộ lượt kiểm tra axe | |
| BUG-06 | Sao lưu tự động CSDL hằng ngày trên máy chủ sản phẩm chưa tạo tệp backup nào | Crontab ban đầu thiếu dòng chạy `mysqldump`, thiếu thư mục `/var/backups/kairo`, `/var/www/.my.cnf` và tài khoản MySQL `kairo` không có quyền `PROCESS` | Thiết lập thư mục backup phân quyền `700`, tạo `/var/www/.my.cnf` quyền `600`, cấu hình cron 03:30 UTC dùng cờ `--single-transaction --no-tablespaces` và kiểm chứng tệp `.sql.gz` kết thúc bằng `-- Dump completed` | |

## 4.3. Biện pháp bảo mật

**Bảng 4.7. Tổng hợp biện pháp bảo mật theo nhóm kiểm soát**

| Nhóm kiểm soát | Biện pháp áp dụng | Minh chứng (mã nguồn / kiểm thử) |
| --- | --- | --- |
| Xác thực & Phiên (`NFR01`) | Băm mật khẩu (`hashed` cast), chống dò 5 lần/IP+email, đổi mật khẩu lần đầu bắt buộc, chấm dứt phiên khi khóa tài khoản, OAuth 2.0 Passport cho MCP | `app/Http/Requests/Auth/LoginRequest.php`, `app/Http/Middleware/EnsureAccountActive.php`, `EnsurePasswordChanged.php`, `tests/Feature/Auth/*`, `tests/Feature/Mcp/McpOAuthTest.php` |
| Phân quyền máy chủ (`NFR02`) | 13 Laravel Policy cho mọi tài nguyên, Field access kiểm ở mọi đường ghi, phân tách 4 vai trò dự án, tách riêng dữ liệu tiền tệ chỉ cho Chủ dự án | `app/Policies/*`, `app/Models/Field.php`, `tests/Feature/RouteAccessTest.php`, `Organize/FieldAccessTest.php`, `Time/BudgetTest.php`, `Projects/CommenterTest.php` |
| Đầu vào, SQLi, XSS & Tệp (`NFR03`) | Validation máy chủ, Eloquent/query binding, lọc HTML (`Html::description`, `Html::safe`), `NoStoreHtml` (`Cache-Control: no-store`), kiểm MIME thực bằng `finfo` (`BLOCKED_MIME`) + `nosniff` + `CSP: sandbox` | `app/Http/Requests/*`, `app/Support/Html.php`, `app/Http/Middleware/NoStoreHtml.php`, `app/Services/DocumentService.php`, `tests/Feature/NoStoreHtmlTest.php`, `DocumentTest.php` |
| Chống SSRF & Chống giả mạo Email (`NFR04`, `NFR05`) | Chỉ `http`/`https`, chặn IP nội bộ/loopback kể cả qua 3 chuyển hướng, ghim IP `CURLOPT_RESOLVE`, giới hạn 5 MB / 10 giây; Mailgun HMAC-SHA256 + replay cache + tự kiểm DKIM RFC 6376 | `app/Services/IcsSyncService.php`, `app/Http/Controllers/InboundEmailController.php`, `app/Support/MailAuth.php`, `tests/Unit/MailAuthTest.php`, `Calendars/CalendarSourceTest.php` |
| CSRF & Link công khai an toàn (`NFR03`, `NFR12`) | CSRF token bắt buộc cho mọi route ghi phiên web; route ngoài `web` bảo vệ bằng chữ ký/token riêng (`hash_equals` cho `/ical/{user}/{token}.ics`, token ký 1 lần 10 phút + throttle cho `/mcp-uploads/{token}`) | `routes/modules/planner.php`, `routes/modules/documents.php`, `tests/Feature/Planner/PlanFeedTest.php`, `Mcp/UploadToolTest.php` |
| Thông tin bí mật (`NFR05`) | Không commit `.env`, `oauth-*.key`; mã hóa `encrypted` cast cho URL `.ics`, token Google OAuth, `calendar_token`; log và thông báo lỗi chỉ hiện tên máy chủ | `.gitignore`, `app/Models/CalendarSource.php`, `GoogleConnection.php`, `User.php`, `deploy/env.production.example` |
| Xử lý lỗi an toàn (`NFR10`) | `APP_DEBUG=false` trên sản phẩm; ẩn chi tiết lỗi hệ thống với người dùng (kể cả lỗi Gemini); trang lỗi riêng 403, 404, 419, 500, 503 | `resources/views/errors/*`, `tests/Feature/ErrorPagesTest.php` |
| Audit Trail (`BR12.01`–`BR13.04`) | Bảng `audit_logs` chỉ thêm (chặn update/delete ở model), bắt buộc xóa trong `AuditService::batch()`, quản trị viên chỉ đọc siêu dữ liệu | `app/Services/AuditService.php`, `app/Models/Concerns/Auditable.php`, `tests/Feature/AuditTrailTest.php`, `AuditAdversarialTest.php`, `Admin/AdminAuditLogTest.php` |

### 4.3.1. Xác thực và phiên

Mật khẩu được băm bằng thuật toán chuẩn Laravel (`hashed` cast), đăng nhập thành công luôn tái tạo session ID để chống session fixation, đăng xuất hủy toàn bộ phiên và token CSRF. Chế độ nội bộ tắt tự đăng ký (`REGISTRATION=false`), quản trị viên cấp tài khoản gửi thẳng mật khẩu ngẫu nhiên 12 ký tự (`Mail::send`, không đi qua bảng `jobs` để tránh lưu mật khẩu rõ trong hàng đợi) và `EnsurePasswordChanged` ép đổi mật khẩu ngay lần đầu. Với trợ lý AI, ứng dụng dùng chuẩn OAuth 2.0 authorization code của Laravel Passport (tắt device code), access token sống 1 giờ, refresh token 90 ngày và giới hạn danh sách trắng redirect URI trong `config/mcp.php`.

### 4.3.2. Phân quyền phía server

Mọi thao tác đọc, tạo, sửa, xóa trên cả web lẫn 42 tool MCP đều đi qua 13 lớp Policy trong `app/Policies/` cùng các middleware `EnsureAccountActive` và `EnsureUserIsAdmin`. Các ranh giới nhạy cảm được kiểm chứng bằng bài test đối nghịch chuyên biệt: vai trò Bình luận (`CommenterTest`), khóa sửa theo cột/field (`FieldAccessTest`), tách biệt tuyệt đối dữ liệu chi phí/đơn giá cho riêng Chủ dự án (`BudgetTest`) và ẩn chi tiết việc của dự án ngoài phạm vi người duyệt timesheet (`TimesheetReviewerTest`).

### 4.3.3. Kiểm tra đầu vào

Dữ liệu đầu vào được kiểm tra chặt ở phía máy chủ bằng Form Request (`LoginRequest`, `ProfileUpdateRequest`, `ScheduleUpdateRequest`, `TaskRequest`) và `$request->validate()` theo kiểu, giới hạn độ dài, khoảng thời gian, quy tắc nghiệp vụ và giới hạn tần suất (`throttle`). Tệp tải lên kiểm tra đồng thời giới hạn 100 MB, phần mở rộng và kiểu MIME thực trích từ nội dung tệp bằng `finfo`, lưu ngoài `public/` và trả kèm `X-Content-Type-Options: nosniff` cùng `Content-Security-Policy: sandbox`.

### 4.3.4. SQL Injection và XSS

Toàn bộ truy vấn CSDL sử dụng Eloquent ORM và Query Builder với tham số hóa (parameter binding), kể cả các câu tổng hợp SQL của Budget và tìm kiếm `LIKE` (thoát ký tự `\`, `%`, `_`). Đầu ra Blade mặc định thoát HTML qua `{{ }}`; nội dung định dạng của mô tả việc, bình luận và message đều đi qua bộ lọc danh sách trắng thẻ/thuộc tính `App\Support\Html` (loại bỏ `<script>`, thuộc tính sự kiện `on*`, URL `javascript:` và ảnh ngoài); nội dung Page lưu cấu trúc JSON Tiptap có kiểm soát schema và kết quả AI cuộc họp chỉ đi vào nút văn bản thuần.

### 4.3.5. CSRF và bảo vệ endpoint không dùng phiên

Mọi thao tác thay đổi dữ liệu trên trình duyệt (kể cả gọi `fetch()` từ Alpine.js) đều bắt buộc mang CSRF token hợp lệ; trang HTML gắn `Cache-Control: no-store` qua middleware `NoStoreHtml` để nút Back sau khi đăng xuất không hiển thị lại dữ liệu nhạy cảm. Các điểm vào không dùng session đều có cơ chế bảo vệ tương ứng: webhook Mailgun kiểm HMAC-SHA256 + `timestamp` ≤ 300 giây + `token` chống phát lại + tự kiểm DKIM RFC 6376; link iCal kiểm 40 ký tự hex bằng `hash_equals` + giới hạn 60 lượt/phút; link tải tệp MCP dùng token ký một lần hết hạn sau 10 phút + giới hạn tốc độ.

### 4.3.6. Thông tin bí mật

`.env` và cặp khóa `storage/oauth-*.key` của Passport nằm trong `.gitignore` và chỉ đặt quyền đọc riêng cho chủ tiến trình (`chmod 600`) trên máy chủ sản phẩm. Các bí mật lưu trong CSDL (`calendar_sources.url`, `google_connections.access_token`/`refresh_token`, `users.calendar_token`) đều mã hóa bằng cast `encrypted` của Laravel. Nhật ký hệ thống và thông báo lỗi đồng bộ lịch chỉ ghi tên máy chủ, không ghi đường dẫn hay token.

### 4.3.7. Xử lý lỗi an toàn

Môi trường triển khai luôn đặt `APP_DEBUG=false`, cung cấp đủ 5 trang lỗi riêng thân thiện (`403`, `404`, `419`, `500`, `503`) tại `resources/views/errors/` và không bao giờ trả stack trace hay câu SQL ra trình duyệt. Lỗi phát sinh từ dịch vụ ngoài (Google, Gemini, nguồn `.ics`) được ghi vào log nội bộ và chỉ trả thông điệp an toàn cho người dùng.

### 4.3.8. Audit log

Bảng `audit_logs` được bảo vệ ở tầng Model (`AuditLog` chặn mọi thao tác `updating`/`deleting` trừ gộp sửa 5 phút nội bộ trong `AuditService`). Mọi thao tác xóa model có trait `Auditable` bắt buộc chạy trong `AuditService::batch()` (vi phạm sẽ ném `LogicException`), bảo đảm tính toàn vẹn cho cơ chế Undo theo lô, Trash 30 ngày, History, Activity và minh chứng Contribution. Trang `/admin/audit-logs` chỉ truy vấn cột siêu dữ liệu, tuyệt đối không đọc nội dung công việc hay giá trị cũ/mới (`BR13.04`).

## 4.4. Môi trường cài đặt và vận hành

### 4.4.1. Yêu cầu môi trường và hướng dẫn cài đặt

**Bảng 4.8. Yêu cầu môi trường cài đặt**

| Thành phần | Yêu cầu / Phiên bản |
| --- | --- |
| PHP | 8.3 trở lên (khuyến nghị **8.4** theo `composer.lock`); extension: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `curl`, `zip`, `bcmath`, `intl`, `gd`, `sodium` (Passport) |
| Composer | 2.x |
| Node.js & npm | Node.js **20.19+** hoặc **22 LTS** (Vite 7 toolchain build frontend) |
| Cơ sở dữ liệu | MySQL **8.0 / 8.4** (`utf8mb4_unicode_ci`) |
| Trình duyệt | Chrome, Edge hoặc Firefox bản mới (tự ghi âm cuộc họp yêu cầu Chrome/Edge desktop trên HTTPS hoặc localhost) |
| Hệ điều hành | Windows, macOS (phát triển) hoặc Linux / Ubuntu 24.04 LTS (triển khai) |

Tóm tắt các bước cài đặt trên môi trường phát triển cục bộ (từ `README.md`):

1. Tạo tệp `.env` từ `.env.example` và cấu hình thông số kết nối MySQL (`DB_DATABASE=kairo_solo`, tài khoản riêng không dùng `root`).
2. Khởi tạo cơ sở dữ liệu và người dùng MySQL (trên Windows chạy `powershell -ExecutionPolicy Bypass -File database\setup-mysql.ps1`).
3. Cài đặt gói PHP/JS, tạo `APP_KEY`, chạy 75 migration và biên dịch tài sản frontend bằng một lệnh: `composer run setup`.
4. (Tùy chọn phát triển) Nạp dữ liệu mẫu cục bộ bằng `php artisan db:seed` và sinh khóa OAuth Passport nếu thử MCP bằng `php artisan passport:keys`.
5. Khởi chạy đồng thời máy chủ PHP (cổng `8001`), hàng đợi `queue:listen`, log `pail` và Vite (`5174`) bằng lệnh `composer run dev`, truy cập `http://127.0.0.1:8001`.

### 4.4.2. Cấu hình, CSDL, dữ liệu mẫu và tài khoản demo

Tệp cấu hình mẫu sản phẩm đặt tại `deploy/env.production.example` (giữ `APP_DEBUG=false`, `REGISTRATION=false`, `SESSION_SECURE_COOKIE=true`, `QUEUE_CONNECTION=database`, `DB_QUEUE_RETRY_AFTER=960`). Trên môi trường triển khai online **không chạy `--seed`** để tránh tạo tài khoản mật khẩu công khai; tài khoản quản trị đầu tiên tạo bằng cách bật tạm `REGISTRATION=true` rồi nâng quyền và tắt lại, các tài khoản sau cấp trực tiếp tại Admin › Users.

**Bảng 4.9. Tài khoản demo giả lập (chỉ dùng cho môi trường cục bộ `php artisan db:seed`)**

| Vai trò | Email | Mật khẩu | Ghi chú |
| --- | --- | --- | --- |
| Quản trị viên (Admin) | `admin@kairo.test` | `password` | Dữ liệu giả lập chạy cục bộ |
| Chủ dự án (Owner) | `owner@kairo.test` | `password` | Dữ liệu giả lập chạy cục bộ (kèm dự án mẫu "IS207 Course project") |
| Biên tập (Editor) | `editor@kairo.test` | `password` | Dữ liệu giả lập chạy cục bộ |
| Chỉ xem (Viewer) | `viewer@kairo.test` | `password` | Dữ liệu giả lập chạy cục bộ |

*Tài khoản demo riêng phục vụ chấm bài trên bản trực tuyến `https://kairo-mail.tech` (nếu nhóm tạo bổ sung khi bảo vệ): `[Chờ bổ sung]`.*

### 4.4.3. Triển khai trực tuyến

Hệ thống đã được triển khai vận hành thực tế tại **`https://kairo-mail.tech`** (chi tiết cấu hình và lệnh vận hành lưu tại `docs/trien-khai.md` và thư mục `deploy/`):

- **Hạ tầng máy chủ:** Máy ảo Azure for Students (`Standard_B2als_v2`: 2 vCPU, 4 GB RAM, 28 GB SSD, Ubuntu 24.04 LTS, vùng East Asia), tường lửa hai lớp (Azure NSG + UFW chỉ mở cổng 22, 80, 443).
- **Web server & HTTPS:** Nginx reverse proxy (`deploy/nginx-kairo.conf`, `client_max_body_size 110M`, chặn truy cập `.env`/`.git`, header bảo mật) kết nối PHP 8.4-FPM qua Unix socket (`upload_max_filesize = 100M`, `post_max_size = 110M`), chứng chỉ TLS cấp và tự động gia hạn bởi Let's Encrypt (`certbot`).
- **Tích hợp DNS & Email (Mailgun):** Tên miền `kairo-mail.tech` cấu hình bản ghi A, MX (`inbox.kairo-mail.tech` trỏ Mailgun nhận thư), SPF và DKIM (`mg.kairo-mail.tech` gửi thư SMTP cổng 587 TLS); route nhận thư chuyển tiếp thư gốc `body-mime` tới `https://kairo-mail.tech/webhooks/inbound-email/mime`.
- **Xử lý nền & Lập lịch:** Dịch vụ `systemd` `kairo-queue.service` chạy `php artisan queue:work --tries=3 --backoff=60 --max-time=3600` xử lý hàng đợi (`ProcessMeeting`, `PushGoogleCalendar`, email lời mời/unblocked); cron của `www-data` chạy `php artisan schedule:run` mỗi phút.
- **Sao lưu & Quy trình cập nhật:** Cron chạy hằng ngày lúc 03:30 UTC (10:30 giờ Việt Nam) thực hiện `mysqldump --single-transaction --no-tablespaces kairo | gzip` lưu xoay vòng 7 bản theo thứ trong `/var/backups/kairo` (quyền `700`). Cập nhật mã nguồn tự động hóa bằng kịch bản `deploy/deploy.sh` (bật trang bảo trì 503 → `git pull --ff-only` → cài gói & build Vite → `migrate --force` → tối ưu cache → `queue:restart` → tự mở lại qua `trap EXIT`), kết hợp endpoint kiểm tra sức khỏe `https://kairo-mail.tech/up` và CI kiểm thử tự động trên GitHub Actions.

### 4.4.4. Phương án demo dự phòng

- **Môi trường chính:** Bản vận hành trực tuyến tại `https://kairo-mail.tech`.
- **Môi trường dự phòng cục bộ:** Chạy ngay trên máy trình bày bằng `composer run dev` (`http://127.0.0.1:8001`) kèm dữ liệu mẫu đã seed (`php artisan migrate:fresh --seed`).
- **Video demo & tệp SQL dump nộp kèm:** `[Chờ bổ sung]`.
