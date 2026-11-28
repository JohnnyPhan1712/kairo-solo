# Tài khoản
Cập nhật: 2026-11-28 · Route: `routes/auth.php`, `routes/modules/account.php`

## Quy tắc
- **BR44. Đăng ký bật tắt được.** `config('app.registration')` đọc `REGISTRATION`, mặc định `false` (quên đặt vẫn đóng). Tắt thì `GET/POST /register` và `POST /login/check` trả 404; tài khoản do quản trị viên cấp ở Admin › Users (`quan-tri.md`). Không xác minh email, không hỏi lại mật khẩu.
- **BR45. Một hàm tạo tài khoản.** Đăng ký và Admin › Users cùng gọi `User::open()` (trong giao dịch); `User::created` tạo dữ liệu mặc định cùng thành hoặc cùng hỏng: field Section của My tasks với các section Recently assigned, Do today, Do next week, Do later; các tab List, Board, Calendar, Dashboard, Documents, Meetings (List mặc định); giờ làm việc thứ Hai–thứ Sáu 08:00–17:00; `inbox_token` ngẫu nhiên. Mọi công tắc email (nhắc, Your day, @mention, giao việc, bình luận, hoàn thành, quá hạn hằng tuần, hết chặn) mặc định bật. Múi giờ lấy từ trình duyệt (`Intl`), không có thì `Asia/Ho_Chi_Minh`.
- **BR46. Tài khoản không bị xóa.** Không có route xóa tài khoản; chỉ khóa (BR43).
- **BR47. Mật khẩu.** Băm bằng cast `hashed`; độ dài theo `Password::defaults()` (tối thiểu 8). Đổi mật khẩu ở Settings › Account cần mật khẩu hiện tại và nhập lại mật khẩu mới; đăng ký chỉ nhập một lần (có nút hiện mật khẩu).
- **BR48. Không lộ tài khoản ở Forgot password.** Mọi trường hợp (email không có tài khoản, bị giới hạn gửi) đều báo cùng câu "If that email has an account, a reset link is on its way." Riêng `POST /login/check` (chỉ khi bật đăng ký) có cho biết email đã đăng ký chưa, giới hạn 20 lần/phút.
- **BR49. Chống dò mật khẩu.** Sai email hoặc mật khẩu báo chung một câu (`auth.failed`); sai 5 lần theo cặp email + IP thì chặn tạm (`auth.throttle`, báo số giây). Đăng nhập thành công tạo lại session; tài khoản bị khóa báo rõ "This account has been locked" (vì mật khẩu đã đúng).
- **BR50. Đặt mật khẩu lần đầu.** Tài khoản có `users.must_change_password` (do quản trị viên cấp, mật khẩu tự sinh gửi email) bị `EnsurePasswordChanged` đưa mọi trang về `/first-password`, trừ `password.first`, `password.first.store`, `logout`; request JSON nhận 403 "Choose a new password first." Mật khẩu mới phải khác mật khẩu trong email. Đặt lại qua link quên mật khẩu cũng gỡ cờ.
- **BR51. Giờ làm việc.** Mỗi ngày làm một dòng `working_hours` (`weekday` 0 là Chủ nhật, duy nhất theo người); giờ theo bước 15 phút, kết thúc sau bắt đầu; ngày không có dòng là ngày nghỉ. Lưu thì thay cả bộ trong giao dịch. Giờ làm việc chỉ phục vụ Schedule, Planner, mốc "đầu ngày" và tool MCP; giờ gửi email theo Do not disturb riêng (BR37, `thong-bao.md`).
- **BR52. Múi giờ tự theo trình duyệt.** Không có ô Time zone; khi múi giờ của trình duyệt khác `users.timezone`, giao diện tự gửi `PATCH /settings/display` (nhận cả tên cũ như `Asia/Saigon`).
- **BR53. Out of office.** Tối đa 20 khoảng ngày (`away_ranges`), ngày cuối không trước ngày đầu; lưu thì thay cả danh sách. Đang nghỉ (theo ngày hiện tại ở múi giờ của người đó) và bật `away_pause` (mặc định bật) thì dừng email như Pause notifications. Người cùng dự án thấy khoảng nghỉ chưa qua và About me ở thẻ người dùng.
- **BR54. Theme lưu ở trình duyệt.** Light / Dark / System (mặc định System) lưu ở `localStorage` khóa `kairo.theme`, không lưu máy chủ; trang khách theo hệ điều hành.

## Use case
### UC01. Đăng ký
- Tác nhân: Khách · Tiền điều kiện: chưa đăng nhập; bật đăng ký (BR44).
- Luồng chính: 1. Khách mở Log in, nhập email, bấm Continue. 2. Hệ thống gọi `POST /login/check`; email chưa có tài khoản thì chuyển sang Sign up kèm email đó. 3. Khách nhập tên và mật khẩu. 4. Hệ thống kiểm tra (đủ trường, email đúng định dạng và chưa dùng, mật khẩu đủ dài), tạo tài khoản kèm dữ liệu mặc định (BR45). 5. Hệ thống đăng nhập luôn và mở Schedule.
- Rẽ nhánh: 1a. Khách mở thẳng Sign up thì nhập email ở đó; email đã có tài khoản thì chuyển sang Log in. 5a. Đến từ link mời: quay lại trang lời mời (`redirect()->intended`).
- Ngoại lệ: 4a. Email đã đăng ký: "This email is already registered. Sign in instead?". 4b. Thiếu trường, mật khẩu ngắn: lỗi theo trường, giữ dữ liệu đã nhập trừ mật khẩu. 1b. Tắt đăng ký: `/register` trả 404.
- Liên quan: BR44, -2, -4; FR01; NFR01. Màn hình: Log in, Sign up.

### UC02. Đăng nhập, đăng xuất, đặt lại mật khẩu
- Tác nhân: Khách (đăng nhập, quên mật khẩu), Người dùng (đăng xuất) · Tiền điều kiện: có tài khoản.
- Luồng chính (đăng nhập): 1. Khách nhập email, Continue (bật đăng ký thì hệ thống kiểm email có tài khoản chưa). 2. Bước 2: email khóa lại (bút chì để sửa), nhập mật khẩu, tùy chọn Remember me, Log in (một `POST /login`). 3. Hệ thống đối chiếu mật khẩu, kiểm tài khoản không bị khóa, tạo lại session. 4. Mở trang Khách định vào, mặc định Schedule.
- Luồng chính (đăng xuất): 1. Người dùng chọn Log out ở menu avatar. 2. Hệ thống hủy session, tạo lại CSRF token, về `/` (khách bị chuyển sang Log in).
- Rẽ nhánh: 1a. Quên mật khẩu (`Can't log in?`): nhập email, hệ thống gửi link đặt lại có hạn dùng và luôn báo cùng một câu (BR48); mở link, nhập mật khẩu mới hai lần thì về Log in. 3a. Tài khoản phải đặt mật khẩu lần đầu: mọi trang chuyển về `/first-password`; nhập mật khẩu mới hai lần (khác mật khẩu trong email) rồi vào app (BR50). 4a. Settings › Account › Log out other sessions: nhập mật khẩu, trình duyệt này vẫn đăng nhập.
- Ngoại lệ: 3b. Sai email hoặc mật khẩu: báo chung, trang mở lại ở bước mật khẩu. 3c. Sai 5 lần: chặn tạm. 3d. Tài khoản bị khóa: từ chối; session đang mở bị đăng xuất ở request kế tiếp (`EnsureAccountActive`, BR43).
- Liên quan: BR48, -6, -7; BR43; FR01; NFR01. Màn hình: Log in, Forgot password, Reset password, First password, menu avatar.

### UC03. Cập nhật hồ sơ và cài đặt cá nhân
- Tác nhân: Người dùng · Tiền điều kiện: đã đăng nhập.
- Luồng chính: 1. Người dùng mở Settings (hộp nổi trên trang đang xem; link cũ `/profile`, `/settings/*` chuyển về My tasks kèm `?settings=<mục>`). 2. Chọn mục: Profile (tên, About me tối đa 500 ký tự; email đăng nhập chỉ xem, không sửa từ 2026-11-29, gửi thư từ email khác thì thêm ở Other emails, `tich-hop.md` BR103), Account (đổi mật khẩu, Log out other sessions: `Auth::logoutOtherDevices`, có tác dụng nhờ `AuthenticateSession` trong nhóm `web`), Display (Theme, ngày đầu tuần, thời gian toast 5/10/20 giây, compact, số dòng), Schedule (giờ làm việc), Navigation (ẩn hiện, đổi thứ tự Inbox, My tasks, Planner, Schedule, Projects ở thanh bên). 3. Hệ thống lưu ngay ở mục đó; hộp vẫn mở, báo toast.
- Rẽ nhánh: 2a. Schedule: bật tắt ngày làm bằng nút Mon…Sun, đặt Work Day Start, Work Day End (giao diện dùng một khung giờ chung cho mọi ngày làm); hệ thống hiện số giờ mỗi ngày và tổng mỗi tuần ngay khi đổi. 2b. Set out of office ở menu avatar: thêm, xóa khoảng ngày nghỉ, chọn "Pause notifications while I'm away" (BR53).
- Ngoại lệ: 3a. Email đã có người dùng: lỗi ở ô Email. 3b. Giờ kết thúc không sau giờ bắt đầu hoặc lệch bước 15 phút: "End must be after start" / "Use 15-minute steps.", nút Save tắt khi khung giờ rỗng. 3c. Mật khẩu hiện tại sai: "The current password is incorrect.", không đổi gì. 3d. Ngày cuối trước ngày đầu ở Out of office: báo lỗi.
- Liên quan: BR47, -8, -9, -10, -11; BR26, BR37; FR02; US23. Màn hình: Settings (Profile, Account, Display, Schedule, Navigation), Set out of office.

## File code
| Phần | Máy chủ | Giao diện | Test |
|---|---|---|---|
| Đăng ký, đăng nhập | `Auth/RegisteredUserController`, `Auth/AuthenticatedSessionController` (`check`: 404 khi tắt đăng ký), `Requests/Auth/LoginRequest` (throttle 5 lần, kiểm `is_locked` sau khi mật khẩu đúng), `config/app.php` `registration` | `auth/login` (hai bước email → mật khẩu bằng Alpine `authSteps`, một `POST /login`, lỗi thì mở ở bước 2), `auth/register` (ô ẩn `timezone`), `components/guest`, `resources/js/modules/auth.js` | `Auth/AuthenticationTest`, `Auth/RegistrationTest`, `Auth/InternalUseTest`, `Account/AccountTest`, e2e `auth-task.spec.js` |
| Mật khẩu | `Auth/PasswordResetLinkController`, `Auth/NewPasswordController` (gỡ `must_change_password`), `Auth/FirstPasswordController`, `Middleware/EnsurePasswordChanged`, `ProfileController::password`, `logoutOthers` | `auth/forgot-password`, `auth/reset-password`, `auth/first-password`, `account/account` | `Auth/PasswordResetTest`, `Account/SettingsDialogTest` |
| Khóa tài khoản | `Middleware/EnsureAccountActive` (MCP không có session thì chỉ 403) | | `Account/AccountTest` |
| Dữ liệu mặc định | `User::open()`, `User::booted()` (`creating`: `inbox_token`; `created`: field Section, view, giờ làm việc), `Field::MY_SECTIONS`, `View::MY_TASKS` | | `Auth/InternalUseTest` |
| Settings | `ProfileController` (`update`, `saveDisplay`, `saveSchedule`, `saveNavigation`, `away`, `awayOf`), `ProfileUpdateRequest`, `ScheduleUpdateRequest` (`hours` chỉ gồm ngày làm, khóa là weekday), `Middleware/SettingsPage` (GET không `?partial=1` thì về My tasks kèm hộp), `User::navItems()` (chỗ duy nhất áp Navigation), `User::awayOn()`, `notificationsPaused()`, `Support/People` (About me, khoảng nghỉ cho người cùng dự án) | `components/settings-dialog` (danh sách mục), `components/settings-tabs`, `account/profile`, `account/account`, `account/display` (Theme `kairo.theme`), `account/schedule`, `account/navigation`, `components/away-dialog`, `resources/js/modules/account.js` (tự gửi múi giờ) | `Account/AccountTest`, `Account/SettingsDialogTest`, `Account/NavigationSettingsTest` |

Mục Apps của Settings (`ConnectedAppController`) xem `mcp.md`; Notifications xem `thong-bao.md`; Email forwarding, Integrations xem `tich-hop.md`.

## Quyết định
| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-10-29 | Đăng ký lấy múi giờ từ trình duyệt (`Intl`), không có thì `Asia/Ho_Chi_Minh`. Quên mật khẩu luôn trả cùng một thông báo, kể cả khi bị giới hạn | Không lộ ai có tài khoản (thông báo giới hạn chỉ hiện với email có tài khoản) | |
| 2026-10-29 | Bỏ hẳn hướng dẫn lần đầu 3 bước (`/onboarding`, mã UC, FR, BR của nó, cột `users.onboarded_at`) | Tài khoản mới đã có giờ làm việc mặc định; chỉ dẫn 3 bước quá hẹp so với toàn bộ tính năng và luôn đẩy về Schedule gây khó hiểu | Giữ `/onboarding`, chỉ ẩn khỏi menu |
| 2026-11-11 | Đăng nhập bằng Google không làm, xếp vào "Để sau"; trang đăng nhập chỉ có email và mật khẩu (người dùng chốt, thay quyết định 2026-11-01 bỏ hẳn) | Không cần SSO cho đồ án; cần tạo OAuth Client trước, tránh đổi UC01, UC02, BR43 | Làm ngay bằng Socialite |
| 2026-11-17 | Đăng nhập hai bước như Atlassian: `POST /login/check` cho biết email đã có tài khoản chưa (chưa có thì sang Sign up kèm email), throttle 20 lần/phút | Người dùng muốn email chưa có tài khoản thì sang trang tạo; đánh đổi: lộ email nào đã đăng ký (Atlassian, Asana cũng vậy), Forgot password vẫn không lộ | |
| 2026-11-17 | Kairo dùng nội bộ: tắt đăng ký bằng biến `.env` (giữ code UC01), quản trị viên tạo tài khoản ở `/admin/users`, thành viên tự đổi mật khẩu; không xác minh email; tắt `POST /login/check`, chỉ mời người đã có tài khoản khi đăng ký tắt | Người dùng chỉ dùng cho nhóm nội bộ | |
| 2026-11-18 | `config('app.registration')` mặc định `false`; `.env.example` đặt `true` cho máy dev, `deploy/env.production.example` đặt `false`. Route `/register`, `/login/check` vẫn đăng ký, controller trả 404 khi tắt. Tài khoản tạo qua `User::open()`. Xóa route, controller, view Breeze xác minh email, hỏi lại mật khẩu, `GuestLayout`, `layouts/guest` | Quên đặt vẫn đóng; đổi config trong test được ngay không phải nạp lại route; một hàm tạo tài khoản để dữ liệu mặc định không lệch | Bỏ route khi tắt |
| 2026-11-28 | Thêm `AuthenticateSession` vào nhóm `web` | Thiếu nó thì Log out other sessions không đăng xuất được máy khác | |
