# Đợt 25: khung ứng dụng như Asana (đã chốt 2026-11-17)

Người dùng gửi ảnh Asana (menu ⌄ của My tasks và dự án, góc dưới sidebar, Help, menu avatar, Profile, Settings, Keyboard shortcuts) và chọn từng mục qua hỏi đáp. Đã tự xem Asana bằng Playwright: Project settings, Import/Export, Set out of office, 9 mục Settings.
Đánh dấu `[x]` khi xong.

## Đã xong trong Đợt 25
- [x] Group: `+ Add custom field` ở cuối menu Group, menu Add subgroup và ô chọn nhóm (sau vạch ngăn); trường single-select mới được dùng để nhóm ngay (`fieldFor` trong `tasks.js`).
- [x] Màu avatar tự động theo tên (8 màu nhạt, chữ tối): `avIndex()` ở `resources/js/common/utils.js` = công thức PHP trong `components/avatar.blade.php`; CSS `.avatar[data-av]`.

## Còn làm
### Góc dưới sidebar, phím tắt
- [x] Invite: giữ Create › Invite và Share của dự án; không thêm icon sidebar hay mục trong menu avatar.
- [x] Nút `?` ở góc dưới sidebar mở thẳng bảng Keyboard shortcuts (không có hộp Help).
- [x] Bộ phím tắt nhỏ chạy thật (Tab+Q thêm nhanh, Ctrl+K tìm, Tab+X full màn, Tab+Z My tasks, Tab+I Inbox, Ctrl+Enter hoàn thành, Esc đóng panel, Ctrl+/ mở bảng...); bảng chỉ liệt kê phím có thật, kể cả phím định dạng của editor. Code: `modules/shortcuts.js` (đích là `data-sc` trong detail-panel), bảng `components/shortcuts.blade.php`.

### Menu ⌄ cạnh tiêu đề
- [x] Đầu trang dự án như Asana: `Tên ⌄ ☆ ○ Set status ⌄`. Sao gắn/bỏ sao nhanh (đã có API star). Set status chỉ là nhãn: On track, At risk, Off track, On hold | Complete, Dropped (màu Kairo); hiện cạnh tên và cột Status ở trang Projects, ghi Activity; chủ dự án, editor đổi được; không có bài status update, không AI. Cột mới `projects.status`.
- [x] My tasks ⌄: Add tasks via email (địa chỉ + Copy), Sync/Export › Export CSV (tất cả), Sync to calendar (.ics đã có). Không có AI.
- [x] Dự án ⌄: Edit project settings, Set color (6 màu, không icon), Copy project link, Save as template (bỏ icon rời), Import › CSV, Export or sync › Project tasks CSV (mọi việc, mọi cột) + Print (view đang xem), Archive, Delete project. Không có Manage permissions (trùng Share), Duplicate, Portfolio, Create table, JSON, Sync .ics dự án.
- [x] Project settings (hộp có cột tab trái): Project details (Name, Owner chỉ xem, Due date dự án mới), Dependencies (Maintain/Consume/None; Timeline › Layout options vẫn giữ), Scheduling (Work days: Business days T2–T6 / Every day; dời ngày phụ thuộc bỏ qua ngày nghỉ, Timeline tô ngày nghỉ; không có work hours). Không có tab Notifications.
- [x] Import CSV chuyển hẳn khỏi Options vào menu dự án; hộp Import có "Dòng để trống thì dùng": Section (sẵn section đang đứng) và Assignee (sẵn người nếu view đang lọc đúng 1 người hoặc Just my tasks; giao thẳng như cột Assignee của tệp, theo BR18, không qua Pending), sửa được trước khi nhập.
- [x] Export CSV trong Options giữ ("this view": đúng lọc, sort, group, cột đang hiện), thêm cột Group/Subgroup khi đang nhóm. Export của thẻ Contribution giữ trên Dashboard.
- [x] Dán nhiều dòng vào ô Add task: hỏi "Tạo N việc?" rồi tạo trong nhóm đang thêm, có Undo.

### Menu avatar, Settings
- [x] Menu avatar: Set out of office, Profile (mở Settings › Profile), Settings, Admin console (chỉ admin; mở Users có tab Users | Audit log), Log out. Bỏ Users, Audit log khỏi sidebar.
- [x] Settings là hộp nổi trên trang đang xem, cột mục trái; link cũ (/profile, /settings/...) mở My tasks kèm hộp ở đúng mục.
  - Profile: tên, email, About me (mới), Signed up on (chỉ xem), múi giờ, giờ làm + nghỉ trưa, Out of office.
  - Notifications: ba khối như Asana: Browser notifications (khi đang mở Kairo, hỏi `/inbox/peek` mỗi phút), Email notifications (các mục đã có), Do not disturb = nút Pause notifications (30 phút … đến tuần sau) + dòng nhắc lịch là giờ làm việc ở Profile (chốt: không làm lịch riêng vì trùng giờ làm).
  - Email forwarding: địa chỉ tạo việc qua email.
  - Integrations: Calendar sources + Calendar export (.ics).
  - Account: đổi mật khẩu + Log out other sessions.
  - Display: First day of the week, Pop-up duration (toast), Compact mode, Show row numbers.
  - Không có: Personalization, Navigation, Hacks, Theme, Language, ảnh đại diện, ghi âm tên, Job title, Pronouns.
- [x] Hovercard khi rê lên avatar/tên: tên, email, About me, đang nghỉ đến ngày nào.

### Set out of office (như Asana + cảnh báo)
- [x] Nhiều khoảng ngày (First day – Last day, + Add date range, mục Past); xem trước "Tên (away)" kèm icon; ô "Pause notifications while I'm away" mặc định bật (dừng email nhắc, mention, digest).
- [x] Tên/avatar có icon + "(away)" khi đang nghỉ; cảnh báo khi giao việc cho người đang nghỉ hoặc hạn rơi vào ngày nghỉ của họ.

## Cách làm (để sửa sau)
- Hộp Settings: `components/settings-dialog` tải phần thân các trang cũ bằng `?partial=1` (`<x-app-shell>` chỉ in slot; middleware `SettingsPage` chuyển link cũ về `/my-tasks?settings=<mục>`); form gửi bằng fetch với `referrer` là phần đó nên `back()` trả lại đúng phần. Mục mới: `account.account`, `account.display` (`ProfileController`).
- Dữ liệu trang: `App\Support\People` → `window.kairoPrefs` (Display, Out of office, đang tạm dừng) và `window.kairoPeople` (người cùng dự án theo tên: email, About me, khoảng nghỉ chưa qua). JS: `modules/account.js` (`avAway`, `awayNote`, settingsDialog, awayDialog, hovercard, thông báo trình duyệt).
- Tạm dừng email: `User::notificationsPaused()` (Pause notifications, hoặc đang nghỉ và chọn dừng) chặn `notifications:send` và email "việc chờ đã xong".
- Ngày đầu tuần: `mondayOf` (tasks.js, common/utils.js) và bộ chọn ngày đọc `kairoPrefs.weekStart`.
- Dự án: cột `projects.status`, `due_date`, `work_days` (business thì dời ngày phụ thuộc theo `addWeekdays`); `projects/partials/head`, `settings`.
