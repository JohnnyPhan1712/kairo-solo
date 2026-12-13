# Quản trị
Cập nhật: 2026-12-13 · Route: `routes/modules/admin.php` (prefix `/admin`, middleware `auth`, `admin`)

## Quy tắc
- **BR16.01. Khóa tài khoản.** Tài khoản không bị xóa, chỉ bị khóa (`users.is_locked`). Tài khoản bị khóa không đăng nhập được (báo "This account has been locked. Contact an administrator."), các session đang mở bị chấm dứt (xóa dòng `sessions`; driver khác thì `EnsureAccountActive` đăng xuất ở request kế tiếp, request MCP nhận 403), không nhận email thông báo của `notifications:send` và email "unblocked", email gửi tới địa chỉ Inbox của họ bị bỏ qua (không tạo việc), nguồn `.ics` của họ không được đồng bộ, hạn của họ không được ghi lên Google Calendar (BR13.07), thêm họ vào dự án không gửi email "added". Quản trị viên không tự khóa mình và không khóa được quản trị viên cuối cùng còn hoạt động; kiểm trong giao dịch, `lockForUpdate` các admin đang hoạt động để hai admin khóa nhau cùng lúc vẫn còn một người. Khóa, mở khóa ghi nhật ký với action `locked`/`unlocked` (không phải `updated`).
- **BR16.02. Nhật ký chỉ siêu dữ liệu.** Trang Audit log chỉ `select` id, người, hành động, loại, mã đối tượng, IP, thời điểm; `old_values`, `new_values`, `user_agent` không bao giờ đọc ra, nên tiêu đề, nội dung việc không lộ dù view bị sửa sai. Trang chỉ đọc.

## Use case
### UC16.01. Quản lý, khóa, mở khóa tài khoản
- Tác nhân: Quản trị viên · Tiền điều kiện: đăng nhập bằng tài khoản `role = admin`
- Luồng chính: 1. Quản trị viên mở menu avatar › Admin console, tab Users; hệ thống liệt kê tài khoản (tên, email, Role, số Projects, Joined = ngày tạo, Status), xếp theo tên, 25 dòng một trang. 2. Quản trị viên tìm theo tên hoặc email, lọc Role (User/Admin), Status (Active/Locked); bộ lọc là form GET, giữ trong URL và link phân trang. 3. Quản trị viên bấm Lock ở một dòng, xác nhận. 4. Hệ thống đặt `is_locked`, xóa session của người đó, ghi nhật ký `locked`, báo "Locked <tên>".
- Rẽ nhánh: 3a. Unlock: tài khoản đăng nhập lại được, ghi `unlocked` (không hỏi xác nhận). · 1d. Tài khoản bị khóa còn là Chủ dự án: chuyển dự án cho một Biên tập ngay dưới dòng đó (UC03.06, `03-du-an.md`). · 1e. Cột Timesheet reviewer: bấm, chọn người duyệt timesheet (mặc định Project owners) ở hộp Timesheet management, Save (BR07.05, `07-thoi-gian-chi-phi.md`).
- Ngoại lệ: 3b. Tự khóa mình: dòng của chính mình (ghi "(you)") không có nút; gọi thẳng thì báo "You can't lock your own account." · 3c. Khóa quản trị viên cuối cùng còn hoạt động: báo "At least one administrator must stay active." · 3d. Khóa tài khoản đã khóa: không đổi, không ghi nhật ký. · 1d. Người không phải quản trị viên mở trang: 403.
- Liên quan: BR16.01, BR15.01, FR44, US37; Màn hình: Admin console › Users

### UC16.02. Xem nhật ký thao tác
- Tác nhân: Quản trị viên · Tiền điều kiện: đăng nhập bằng tài khoản quản trị
- Luồng chính: 1. Quản trị viên mở Admin console, tab Audit log. 2. Hệ thống liệt kê dòng nhật ký mới nhất trước, 25 dòng một trang: When (giờ theo múi giờ của quản trị viên), User (hoặc "System"), Action, Object (loại + `#mã`), IP address (hoặc "Not recorded"). 3. Quản trị viên lọc User (Everyone, System, người đã có dòng nhật ký), Action (danh sách cố định `AuditLog::ACTIONS`), From, To (tính theo múi giờ của quản trị viên, gồm cả hai đầu); bộ lọc giữ trong URL.
- Ngoại lệ: 3a. Bộ lọc sai (ngày sai định dạng, To trước From, người không hợp lệ): 422. · 1a. Người không phải quản trị viên: 403.
- Liên quan: BR16.02, BR15.01, FR45, FR38, US37; Màn hình: Admin console › Audit log

## File code
| Phần | Máy chủ | Giao diện | Test |
|---|---|---|---|
| Users, khóa | `Admin/UserController` (`index`, `update` chỉ nhận `is_locked`, `reviewer`, `transferProject`), `AdminUserService::setReviewer`, `AdminUserService::setLocked` (BR16.01: không tự khóa, không khóa admin cuối, xóa `sessions`), `Middleware/EnsureUserIsAdmin` (bí danh `admin`), `Middleware/EnsureAccountActive`, `LoginRequest` (từ chối tài khoản khóa); `AuditService::recordUpdate` đặt action `locked`/`unlocked` cho User; lọc `is_locked = false` ở `SendNotifications`, `EmailToTaskService`, `TaskDependencyService`, `calendars:sync` (`routes/console.php`) | `admin/users`, `admin/partials/console-tabs`, `admin/partials/pager` (Blade server-render, form GET, không JS riêng); mục Admin console ở menu avatar (`components/app-shell`) | `Admin/AdminUsersTest` |
| Audit log | `Admin/AuditLogController` (chỉ `select` siêu dữ liệu; danh sách người lọc bằng `whereExists`, không DISTINCT cả bảng), `AuditLog::ACTIONS` (phải có mọi action, kể cả `moved`) | `admin/audit`, `admin/partials/pager` | `Admin/AdminAuditLogTest` |

## Quyết định
| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-10-30 | Users và Audit log là Blade server-render với form GET (lọc, phân trang 25 dòng ở máy chủ, giữ query string). Nút Lock có ở cả dòng quản trị viên khác (trừ chính mình) vì BR16.01 chỉ cấm tự khóa và khóa admin cuối. Cột "Last sign-in" của mockup đổi thành "Joined" vì CSDL không lưu lần đăng nhập cuối. Khóa chạy trong giao dịch, `lockForUpdate` các admin hoạt động; xóa `sessions` của người bị khóa, còn lại `EnsureAccountActive` chặn ở request kế tiếp. Dòng nhật ký của User dùng action `locked`/`unlocked` để lọc được. Audit log không bao giờ đọc `old_values`, `new_values`, `user_agent` | Đúng BR16.01, BR15.01; ít JS, trạng thái lọc ở URL (chia sẻ, tải lại được); không thể lộ nội dung việc dù view bị sửa sai | Lọc bằng Alpine trên dữ liệu nạp sẵn (không phân trang được bảng lớn); thêm cột `last_login_at` |
| 2026-12-13 | Gỡ hoàn toàn chức năng quản trị viên tạo tài khoản (`POST /admin/users`, nút/form Create user) và luồng mật khẩu lần đầu (`FirstPasswordController`, `EnsurePasswordChanged`, `users.must_change_password`, `mail/account`), thay quyết định ngày 2026-11-21 và 2026-11-22; bật tự đăng ký mặc định (`01-tai-khoan.md`) | Người dùng tự đăng ký trực tiếp hoặc qua link mời dự án; giữ nguyên quản lý danh sách, khóa/mở khóa, Timesheet reviewer và chuyển chủ dự án | Giữ luồng tạo tài khoản dự phòng ở Admin |
