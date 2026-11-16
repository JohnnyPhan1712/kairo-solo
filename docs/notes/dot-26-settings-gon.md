# Đợt 26: Settings gọn như Asana, đăng nhập kiểu Atlassian (2026-11-17)

Bố cục, nhãn, thứ tự theo Asana (đăng nhập theo Atlassian); màu Kairo. Khảo sát Asana bằng Playwright ngày 2026-11-17 (agent `kairo-browser`).

## Đã làm
- Menu avatar: bỏ mục Profile (đã có trong Settings) và chữ `Ctrl+/` cạnh Keyboard shortcuts.
- Đầu trang dự án: bỏ breadcrumb `Projects / <tên>` ở mọi dự án.
- Tiêu đề: Schedule có chữ "Schedule" ngay đầu hàng công cụ (không thêm dòng); Planner cùng kiểu chữ với các view khác (`text-xl font-semibold`).
- Panel Calendars: nút + mở Settings › Integrations (form thêm ngay trong Settings, không popup); đóng panel khi mở. `open-settings` nhận `mục?query` (vd `integrations?add=1`).
- Bỏ tùy chọn "Send new events to my Inbox" (cột `send_to_inbox` bị xóa, migration `2026_11_17_000000`): sự kiện kiểu hạn luôn vào Inbox, sự kiện có độ dài chỉ là giờ bận.
- Mỗi lúc chỉ một popup thuộc tính: mở popover hay bộ chọn ngày thì phát `popover-open`, popup khác tự đóng (trừ popup chứa nó). Lỗi cũ do nút trong bảng dùng `@click.stop` nên `click.outside` không chạy.
- Đăng nhập/đăng ký như Atlassian: thẻ giữa trang, "Log in to continue" → email → `POST /login/check` (throttle 20/phút) → có tài khoản thì bước mật khẩu (email khóa, bút chì sửa, nút hiện mật khẩu, Remember me), chưa có thì sang "Sign up to continue" kèm email → "Finish setting up your account" (Full name, Password có nút hiện, không còn ô nhập lại). Sign up bằng email đã có thì sang Log in. Quên mật khẩu đổi thành "Can't log in?".
- Inbox như Asana: tiêu đề, thanh Filter/Sort và đường kẻ trải hết chiều rộng; nội dung mỗi mục ở cột giữa 800px; nút "Inbox address" đổi thành "Manage notifications" (mở Settings › Notifications).
- View dự án: đã có sẵn đường kẻ trải hết chiều rộng dưới hàng tab và hàng công cụ như Asana, không đổi.
- Bớt chữ (quy tắc rút từ Asana): không có dòng phụ dưới tiêu đề trang; mô tả chỉ cho tùy chọn mà tên chưa nói hết hệ quả, tối đa một câu. Đã bỏ sub của Projects, Users, Audit log; mô tả của Display (ngày đầu tuần, toast, compact); hint Email, About me ở Profile.
- Time zone: bỏ ô chọn ở Profile (Asana không có); `modules/account.js` thấy múi giờ trình duyệt khác thì `PATCH /settings/display { timezone }`.

## Đã làm thêm (cùng ngày)
- Integrations gọn: danh sách lịch (màu, tên, host · Synced, ⋯ Sync now/Edit/Delete), "Add calendar" mở form tại chỗ; thêm "Auto convert to task" (sự kiện kiểu hạn vào thẳng My tasks) và "Only events containing" (migration `2026_11_17_000100`). Không làm Notify before event, Sync every X.
- Lịch chống trùng tên (`IcsSyncService::openTwin`): sự kiện kiểu hạn trùng tên (trim, không phân biệt hoa thường) một việc đang mở mình phụ trách, chưa gắn sự kiện khác, thì gắn vào việc đó; Convert mở việc đã có. Thêm tay không nhắc (như Asana).
- Tab Navigation (migration `2026_11_17_000200`, `User::NAV`, `navItems()`): ẩn/hiện, kéo đổi thứ tự (Alt+↑/↓) Inbox, My tasks, Planner, Schedule, Projects; mục ẩn vào "More"; áp ngay qua sự kiện `nav-changed`. Không làm Icon only.
- Search: Recents (localStorage `kairo.recents`, ghi khi bấm kết quả, mở dự án, mở panel việc) + chip Tasks/Projects/People; dòng việc có chấm dự án, avatar, hạn; nhóm People (bấm người ra việc họ phụ trách); 5 dòng mỗi nhóm + Show more (máy chủ tối đa 20). Không làm trang kết quả riêng, Saved searches.
- Sửa kèm: link Settings cũ (`/profile`, `/calendar-sources?add=1`...) chuyển về `/my-tasks?settings=` không mở hộp vì My tasks ghi lại URL trước; nay `account.js` đọc query lúc trang mở. Múi giờ nhận cả tên cũ của trình duyệt (`timezone:all_with_bc`, vd Asia/Saigon), cả ở đăng ký.

## Phần 2 (đã làm)
- Working hours rời Profile sang tab Settings › **Schedule** (người dùng chọn tab riêng): `GET/PATCH /settings/schedule`, `ScheduleUpdateRequest`. Chỉ phục vụ Schedule/Planner và "đầu ngày" (hạn chỉ có ngày, email Your day; ngày không làm thì 09:00).
- **Do not disturb như Asana** (migration `2026_11_17_000300`): Pause 30 minutes / 1 hour / 2 hours / 4 hours / 8 hours / Until tomorrow 9 am; Schedule "Do not notify me from … To …" (qua đêm hay giữa ngày) + ngày nghỉ (7 nút). `ReminderService::windows/allowedAt/snap` tính khung được gửi theo lịch này thay cho giờ làm; nhắc trước hạn rơi vào lúc không làm phiền thì gửi sớm, sau hạn thì chờ. `/inbox/peek` trả `quiet` để trình duyệt không báo.
- **Email notifications như Asana**: nhóm Updates on your work (When work is assigned to you, Due date reminders 4 mốc, When work you are waiting on is done, When work you assigned is completed), Communication (Someone mentions @tên, When comments or messages are posted), Summaries (Your day, Weekly overdue tasks); bỏ mô tả, ví dụ giờ gửi, mục "How it works". Việc được giao (theo nhật ký audit) và việc mình giao đã xong đi trong email gom (tối đa 2 giờ/lần, tiêu đề "N new updates"); @mention và bình luận tách công tắc (`email_comments`); email quá hạn hằng tuần (`DigestService::weeklyOverdue`, mail `weekly`).
- Shortcut: email "việc chờ đã xong" gửi ngay, lúc Do not disturb thì bỏ (không giữ lại); người giao lấy theo người tạo.
- Sau dùng thử: panel Calendars và Schedule bỏ hàng tiêu đề như SP (Calendars có nút ⊕ cuối hàng tab; Schedule chỉ còn ‹ › hai đầu hàng thứ ngày, bấm vào ngày để về hôm nay); hai panel có nút › ở mép trái để thu lại. Projects có đường kẻ dưới tiêu đề như Asana. Inbox: đường kẻ giữa các mục và dưới nhãn nhóm chỉ dài theo cột giữa 800px (người dùng chọn), tiêu đề và hàng Filter vẫn kẻ hết chiều rộng.
- Ngăn Schedule: ‹ › nằm sát hai bên thứ ngày (trong đầu cột, `planner.js` dayHeader khi `data-embed`); cờ hạn bỏ tooltip trình duyệt (đã có bảng khi rê); bấm việc trong ngăn mở panel việc ngay tại trang (việc chưa có trong store thì `GET /tasks/{id}` rồi adopt; mọi trang luôn có dữ liệu và panel việc, `MyTasksService::nowState` không còn trả null). Mỗi lúc một ngăn bên phải: mở panel việc thì đóng Schedule, Calendars; mở Schedule thì đóng panel việc. Trang Schedule: bấm khối missed mở panel việc, bỏ thanh Missed (Mark complete, Reschedule, Remove block).
