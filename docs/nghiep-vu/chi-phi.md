# Chi phí (ghi giờ, budget, timesheet)
Cập nhật: 2026-11-30 · Route: `routes/modules/time.php`

Chủ dự án kiểm soát giờ làm của từng người: Estimated để lên kế hoạch, Actual để đối chiếu; timesheet để biết ai đã ghi đủ.

## Quy tắc
- **BR105. Ghi giờ.**
  - Chủ dự án bật **Time tracking** cho từng dự án (Project settings › Time & budget, mặc định tắt). Tắt thì cột Actual time, dòng Actual ở panel, khối Time của Dashboard biến mất, số liệu giữ nguyên để hiện lại khi bật.
  - Ghi được ở mọi việc của dự án đang bật, kể cả việc con, mốc và việc đã xong; trừ việc trong Trash, dự án lưu trữ. Chủ dự án và Editor ghi giờ **của mình** (không ghi hộ); mọi thành viên, kể cả Viewer, xem giờ của mọi người. Người ghi sửa, xóa giờ của mình khi còn sửa được dự án; Chủ dự án sửa, xóa mọi lần ghi của dự án.
  - **Time tracking của My tasks** (công tắc ở Options của My tasks, mỗi người một cái, mặc định tắt; như Asana): bật thì ghi giờ được ở **mọi việc mình phụ trách**, cả việc riêng và việc ở dự án đang tắt (vẫn cần sửa được dự án). Luật chung: `Task::tracksTimeFor` = dự án bật, hoặc công tắc của mình bật và mình phụ trách việc. Giờ ở dự án đang tắt chưa vào Budget, Dashboard, Timesheet của dự án cho tới khi dự án bật; giờ việc riêng không thuộc dự án nào. Dự án tắt và việc riêng: Actual chỉ cộng giờ của chính mình. Tắt công tắc: đồng hồ đang chạy được dừng và lưu trước; giờ đã ghi giữ nguyên nhưng ẩn (vẫn tính vào giới hạn 24 giờ một ngày).
  - Một lần ghi: 1 phút tới 24 giờ và một ngày (mặc định hôm nay, không ngày tương lai theo múi giờ người ghi), kèm **Billing** (Choose if billable, Billable, Non-billable; chỉ để thống kê, không đổi chi phí) và **Description** tối đa 500 ký tự, đều không bắt buộc. Mô tả không hiện ở Activity. Một người một ngày tối đa 24 giờ ở mọi dự án cộng lại (khóa theo người khi kiểm); thông báo lỗi không nói giờ ở dự án khác. Undo một lần xóa cũng qua các luật này.
  - Giờ tính cho dự án của việc **lúc ghi**: việc bị chuyển, xóa, hay người ghi rời dự án thì giờ vẫn ở dự án cũ. Actual time của một việc chỉ gồm giờ ghi cho dự án hiện tại của việc.
  - **General work on project** (như Asana): giờ cho dự án, không gắn việc; dự án bật Time tracking mà mình sửa được. Vào tổng, Dashboard, Budget của dự án; không vào Actual của việc nào. Ghi ở Timesheets, không có đồng hồ.
  - Ghi mới không vào Activity; sửa, xóa thì vào, xóa có Undo. Giờ không tính vào Updates của Contribution.
  - Duplicate và lần lặp kế tiếp không chép giờ. Export CSV và Print của List có Actual time khi dự án bật.
  - Cột **Estimated time** và **Actual time** hiện sẵn ở List dự án bật (ẩn được); My tasks có cột Actual time khi mình ở ít nhất một dự án bật hoặc bật Time tracking của My tasks. Estimated luôn có (Schedule dùng), không phụ thuộc công tắc.
  - Ô Actual như Asana: rê hiện ▷ (đồng hồ) và ∨; bấm mở danh sách lần ghi (`30m Total`, Start timer, Add time; form có thời lượng với gợi ý 15m, 30m, 45m, 1h, 2h, ngày, Billing, Description; sửa thì thêm Delete time, lưu xong popup đóng); việc cha thu gọn cộng giờ việc con. Cuối mỗi nhóm có dòng tổng (Sum, Average, Count, Minimum, Maximum, có hoặc không tính việc con), lưu theo view.
- **BR106. Budget và đơn giá.**
  - **Chỉ Chủ dự án** thấy, sửa budget, đơn giá, chi phí; không vào Activity, History, trạng thái trang, MCP, mẫu dự án, CSV. Dự án lưu trữ: xem được, không sửa.
  - Công tắc **Budget** ở Project settings › Time & budget, chỉ bật được khi Time tracking bật; tắt Time tracking thì khối Budget cũng ẩn, giữ trạng thái và số liệu.
  - **Budget type**: Costs (mặc định) hoặc Time, chuyển qua lại; mỗi kiểu giữ số riêng (`amount`, `minutes`), mọi khối và cảnh báo theo kiểu đang chọn. Time: Estimated là tổng Estimate (cả việc chưa giao), Actual là tổng giờ ghi, tính bằng phút nguyên, không nhân đơn giá; ẩn Currency, People and rates, cột Cost, số thiếu về đơn giá và việc chưa giao; khối Cost over time thành Logged time.
  - Mỗi dự án một budget cho cả dự án và một loại tiền VND, USD, EUR (đổi loại tiền không quy đổi). Mỗi người mỗi dự án một đơn giá mỗi giờ, không ngày hiệu lực: đổi giá tính lại cả giờ cũ. Đặt được cho Chủ dự án, Editor và ai đã có giờ hoặc đơn giá; người rời dự án giữ dòng đơn giá. Chưa có đơn giá tính 0 và được nêu tên.
  - **Estimated** = Estimate của mọi việc chưa xóa (xong hay chưa, việc cha và việc con tính riêng, trừ mốc) × đơn giá người phụ trách. **Actual** = giờ đã ghi × đơn giá người ghi (cả giờ của việc đã xóa, chuyển đi, người đã rời). **Included time entries** chọn giờ tính vào Actual: All hours (mặc định), Billable hours, Non-billable hours, áp cho cả hai kiểu, mọi chỗ (khối, đường theo ngày, cột Cost, cảnh báo, số thiếu đơn giá); giờ chưa chọn Billable chỉ All hours tính, khối nêu số giờ đó. Estimated không đổi. **Remaining** = Budget − Actual; âm thì Over budget. Cộng phút × đơn giá trong SQL rồi mới chia 60, làm tròn khi hiện.
  - Số thiếu nêu ở khối: người có giờ chưa có đơn giá; việc chưa xong chưa có Estimate (trừ việc cha đã có việc con được ước tính); việc có Estimate chưa giao.
  - Thanh và Cost over time luôn cả dự án; cột Cost của Time by member theo kỳ đang chọn.
- **BR107. Cảnh báo budget.** Mỗi phút (`notifications:send`), dự án bật Time tracking và Budget, đã nhập số, chưa lưu trữ, chưa xóa: Actual đạt ngưỡng (mặc định 80%, đặt 1–99) rồi 100% thì báo Inbox của Chủ dự án (không kèm số tiền), mỗi mức một lần, nhảy qua cả hai chỉ báo 100%; đổi kiểu, budget của kiểu đang chọn, Included time entries hoặc ngưỡng thì tính lại. Pause notifications không làm mất; tài khoản khóa không nhận; thôi làm Chủ dự án thì không thấy dòng đó nữa. Estimated vượt Budget chỉ tô đỏ, không báo.
- **BR108. Timesheet.**
  - Trang **Timesheets** (mục ở thanh bên hiện khi mình ghi giờ được ở đâu đó: Chủ dự án hoặc Editor của dự án bật Time tracking chưa lưu trữ, hoặc bật Time tracking của My tasks), như Asana có hai tab. **My timesheet**: lưới việc × ngày, tuần thứ Hai tới Chủ nhật cho mọi người, nhóm theo dự án (thu gọn được), giờ việc riêng ở nhóm **My tasks**. **Show weekends** bật, tắt thứ Bảy, Chủ nhật (nhớ theo trình duyệt). Cột ngày, **Billable time**, **Total time**; dòng dự án có tổng từng ngày. Dòng sẵn: việc đã có giờ trong tuần, dòng General work on project của mỗi dự án, việc mình ghi giờ được có hạn hoặc ngày kế hoạch trong tuần (**Prepopulate**, tắt được ở "…" › Timesheets settings). Thêm dòng bằng **+ Add project** (kèm **Copy tasks** lấy dòng tuần trước) và **+ Add task** của từng nhóm; bỏ dòng hoặc nhóm chưa có giờ bằng "…" › Remove from timesheet, hoặc **Clear timesheet** (bỏ mọi dòng chưa có giờ). Dòng thêm, bỏ lưu theo tuần; tuần khóa thì không đổi dòng. Bấm ô: chưa có giờ thì mở form Add time, có giờ thì mở danh sách lần ghi (cùng luật, cùng Undo của BR105). **Search this view** lọc dòng, tổng giữ nguyên.
  - **Export CSV** (tiêu đề Timesheets ˅, chọn khoảng ngày tối đa một năm): giờ của mình, hoặc (Chủ dự án) giờ mọi người ở dự án mình làm chủ; dự án đã rời ghi "Projects you left".
  - **Time review** (chỉ Chủ dự án): mỗi người ghi giờ được, hoặc có giờ trong tuần, ở dự án mình làm chủ một thẻ (gồm chính mình): dự án × ngày, Billable time, Total time, ô trạng thái, ghi chú, View timesheet mở tuần của người đó. Lọc Status, People; xếp theo tên, giờ, trạng thái; nút Status, People, Sort, Options nằm cùng hàng với tuần; **Options** mở panel bên phải (Show weekends, Open timesheet cards by default, People, Sorts).
  - Dự án có view **Timesheets** (nút + của dự án bật Time tracking, mỗi dự án một cái): là My timesheet chỉ dự án đó, chỉ mình thấy ("This timesheet is only visible to you"); nộp tuần và Time review ở trang Timesheets.
  - Việc đã xóa hoặc chuyển đi gộp một dòng không tên; dự án đã rời gộp "Projects you left", không lộ tên, không sửa được. Dự án tắt Time tracking, đã xóa thì không hiện; dự án lưu trữ chỉ xem.
  - Trạng thái tuần: **Not submitted** (Draft) › **In review** (người duyệt thấy To review) › **Approved** hoặc **Rejected**. Nộp được tuần này và tuần cũ, kể cả tuần trống, kèm ghi chú; không nộp tuần tương lai.
    - In review: **chính người đó** không ghi, sửa, xóa (cả ở panel việc, Undo, đổi ngày vào hoặc ra khỏi tuần) tới khi **Recall submission**; Chủ dự án vẫn sửa, xóa giờ của người khác ở dự án mình.
    - Approved: không ai sửa, người nộp không thu hồi được, tới khi người duyệt **Recall approval** (về In review).
    - Rejected (kèm lời): người nộp sửa và nộp lại; tính là chưa nộp (nhắc, Dashboard).
  - **Người duyệt** là Chủ dự án bật Time tracking mà người đó ghi giờ được, hoặc có giờ trong tuần; duyệt cả tuần (kể cả giờ ở dự án khác, dù không xem được; có phần đó thì menu trạng thái và dải của tuần báo "time on projects you don’t own", không lộ dự án hay số giờ). Một Chủ dự án duyệt là đủ, Chủ dự án khác thu hồi được; Chủ dự án tự duyệt tuần của mình. Approve, Reject, Recall approval, **Submit on behalf** (nộp hộ tuần Not submitted hoặc Rejected).
  - Inbox: người duyệt nhận khi có người nộp; người nộp nhận khi được duyệt, bị từ chối, bị thu hồi duyệt, được nộp hộ.
  - Chủ dự án xem tuần của người ghi giờ được, hoặc đã có giờ, ở dự án mình làm chủ: chỉ thấy giờ ở các dự án đó, kèm trạng thái của tuần; không thấy kế hoạch riêng. Người khác: 403.
  - Time by member của Dashboard có cột **Timesheet** (chỉ Chủ dự án): tuần gần nhất đã tới hạn (cố định thứ Sáu 16:00 giờ người xem, không theo giờ nhắc riêng của từng người), bấm mở tuần của người đó.
  - **Nhắc** ở Inbox một lần mỗi tuần, từ ngày, giờ mỗi người chọn (Settings › Notifications › Timesheet reminder: Reminder day, Reminder time; mặc định thứ Sáu 16:00) tới hết Chủ nhật giờ địa phương, cho người chưa nộp mà có việc chưa xong ghi giờ được hoặc có giờ trong tuần; tắt ở cùng chỗ; Pause, Out of office thì bỏ lượt (hết Pause trong khoảng đó thì nhắc).
- **BR109. Đồng hồ (timer).**
  - Mỗi người một đồng hồ, chạy trên một việc ghi giờ được (BR105). Bấm ▷ ở ô Actual hoặc Start timer ở panel; bấm việc khác thì cái cũ dừng và lưu. Đang chạy: ô hiện chấm vuông và số phút, bấm là dừng; thẻ dưới góc phải (cạnh Draft message, thẻ việc đang tới giờ của Schedule) có Stop, bấm tên mở việc.
  - Chạy cả khi đóng trình duyệt. Dừng thì lưu theo từng ngày địa phương (qua nửa đêm chia hai), bỏ phần dưới 1 phút; mỗi ngày không vượt 24 giờ (phần dư bỏ, có ghi chú). Quá 12 giờ tự dừng, lưu 12 giờ, báo Inbox. Nộp tuần (hoặc thu hồi một lần từ chối) thì đồng hồ chạm tuần đó dừng và lưu trước; tuần In review, Approved không chạy được.
  - Lúc dừng không còn ghi giờ được (rời dự án, dự án tắt, việc sang người khác): không lưu, báo "this time was not saved". Tắt Time tracking của My tasks thì dừng, lưu trước khi tắt.
- Estimate của việc: BR30 (`lap-ke-hoach.md`). Dashboard: BR38 (`thong-bao.md`).

## Use case
### UC68. Ghi giờ đã làm
- Tác nhân: Chủ dự án, Editor · Tiền điều kiện: dự án bật Time tracking, sửa được việc.
- Luồng chính: 1. Bấm ô Actual time ở List hoặc dòng Actual ở panel việc. 2. Hệ thống mở Time entries: các lần ghi của mọi người, tổng trên Estimate. 3. Gõ thời lượng (`1h 30m`, `45m`, `90`), chọn ngày, Billing, Description, bấm Add time. 4. Hệ thống lưu, ô Actual, Dashboard cập nhật.
- Rẽ nhánh: 2a. Viewer hoặc dự án lưu trữ: chỉ xem. 3a. Sửa hoặc xóa một lần ghi của mình (Chủ dự án: của mọi người); xóa có Undo.
- Ngoại lệ: 3b. Thời lượng sai, ngày tương lai, quá 24 giờ một ngày: báo lỗi, không lưu.
- Liên quan: BR105, BR39; Màn hình: List, panel việc, popup Time entries.

### UC69. Đặt budget, đơn giá và theo dõi chi phí
- Tác nhân: Chủ dự án · Tiền điều kiện: dự án bật Time tracking.
- Luồng chính: 1. Mở Project settings › Time & budget, bật Budget. 2. Chọn Budget type; nhập Budget amount, Currency, đơn giá từng người (Costs) hoặc Budgeted hours (Time), Included time entries, Notify me at; mỗi ô lưu ngay. 3. Mở Dashboard: khối Budget (Budget, Estimated, Actual, Remaining, thanh, số thiếu), Cost over time, cột Cost ở Time by member. 4. Chi phí chạm mức thì Inbox báo (BR107).
- Rẽ nhánh: 3a. Chưa nhập số: nút Set budget mở lại tab. 3b. Bấm số thiếu: mở danh sách việc hoặc tab đơn giá.
- Ngoại lệ: 2a. Số không hợp lệ: báo lỗi, ô trở về giá trị đã lưu. 1a. Không phải Chủ dự án: không có tab, khối, cột; gọi thẳng trả 403.
- Liên quan: BR106, BR107, BR38; Màn hình: Project settings, Dashboard, Inbox.

### UC70. Nộp và duyệt timesheet tuần
- Tác nhân: Chủ dự án, Editor, người bật Time tracking của My tasks · Tiền điều kiện: có dự án bật Time tracking, chưa lưu trữ.
- Luồng chính: 1. Mở Timesheets › My timesheet (hoặc view Timesheets của dự án). 2. Bấm ô của việc (hoặc General work on project) và ngày, nhập giờ, bấm Add time (mũi tên hoặc nhãn tuần đổi tuần, Show weekends). 3. Bấm Submit (ở trang Timesheets), ghi chú nếu cần, Submit. 4. Hệ thống khóa tuần, hiện In review, báo Inbox người duyệt. 5. Chủ dự án mở Time review, bấm ô trạng thái › Approve. 6. Hệ thống khóa tuần với mọi người, báo người nộp.
- Rẽ nhánh: 2a. Việc chưa có dòng: + Add project, + Add task, Copy tasks; dòng thừa: Remove, Clear timesheet. 2b. Ô có giờ: sửa, xóa lần ghi, xóa có Undo. 4a. Recall submission để sửa lại. 5a. Reject kèm lời: người nộp sửa, nộp lại. 5b. View timesheet (hoặc cột Timesheet ở Dashboard) để xem, sửa giờ ở dự án của mình; Back to my timesheet để quay lại. 5c. Chưa nộp: Submit on behalf. 6a. Recall approval: về In review.
- Ngoại lệ: 2c. Thời lượng sai, quá 24 giờ một ngày: báo lỗi, popup còn mở. 3a. Tuần tương lai: không có nút Submit. 5d. Trạng thái vừa đổi ở nơi khác: báo lỗi. 5e. Không phải người duyệt: 403.
- Liên quan: BR108, BR105; Màn hình: Timesheets, Dashboard, Inbox, Settings › Notifications.

### UC71. Bấm giờ bằng đồng hồ
- Tác nhân: Chủ dự án, Editor, người bật Time tracking của My tasks · Tiền điều kiện: ghi giờ được ở việc (BR105), tuần này chưa nộp.
- Luồng chính: 1. Rê ô Actual time (List) hoặc mở panel việc, bấm ▷ / Start timer. 2. Hệ thống chạy đồng hồ, hiện ở ô và thẻ dưới góc phải. 3. Bấm chấm vuông hoặc Stop. 4. Hệ thống lưu giờ theo ngày, cập nhật Actual, báo đã ghi.
- Rẽ nhánh: 1a. Đang chạy ở việc khác: việc cũ dừng và lưu. 2a. Quá 12 giờ: tự dừng, lưu 12 giờ, báo Inbox. 3a. Nộp tuần lúc đang chạy: dừng, lưu rồi mới khóa.
- Ngoại lệ: 4a. Dưới 1 phút: không lưu. 4b. Vượt 24 giờ một ngày hoặc không còn ghi được: lưu phần được phép hoặc không lưu, kèm ghi chú.
- Liên quan: BR109, BR105, BR108; Màn hình: List, panel việc, thẻ dưới góc, Inbox.

## File code
| Phần | Máy chủ | Giao diện | Test |
|---|---|---|---|
| Ghi giờ | `TimeEntryController`, `TimeEntryService` (`of`, `log`, `logGeneral`, `edit`, `delete`, `check`), `TimeEntryPolicy`, `Task::tracksTimeFor`, `Models/TimeEntry`, `TaskPresenter::loadActual`, `AuditService::deletedEntry`, `shownValues`, `ProfileController::saveDisplay` (công tắc My tasks) | `components/time-entries`, `components/time-form`, `tasks/time-entries.js`, `shared/list-cells`, `components/detail-panel`, `projects/partials/settings` (tab Time & budget), `shared/task-view` (Options của My tasks), `tasks/view-options.js`, `tasks/store.js` (`timed`) | `Time/TimeEntryTest`, `CsvExportTest`, `e2e/time.spec.js` |
| Đồng hồ | `TimerController`, `TimerService` (`start`, `stop`, `stopFor`, `stopForgotten`, `running`), `Models/Timer`, `SendNotifications` | store `timer` ở `tasks/time-entries.js`, `shared/dock`, `components/timer-dot` | `Time/TimerTest` |
| Dashboard | `TimeEntryService::summary`, `estimates`, `daily` | `shared/dashboard-time`, `components/dash-columns`, `tasks/view-time.js` | `Time/TimeSummaryTest`, `view-time.check.mjs`, `e2e/time.spec.js` |
| Budget | `BudgetController`, `BudgetService` (`summary`, `update`, `alerts`), `Models/ProjectBudget`, `Models/ProjectRate` (bảng riêng, không quan hệ từ Project), `InboxService`, `SendNotifications` | `shared/dashboard-budget`, `tasks/view-budget.js`, `projects/partials/settings` | `Time/BudgetTest` (gồm quét mọi lối lộ tiền), `Time/BudgetAlertTest`, `view-budget.check.mjs`, `e2e/budget.spec.js` |
| Timesheet | `TimesheetController` (`index`, `show`, `review`, `submit`, `recall`, `decide`, `rows`, `bulk`, `settings`, `export`), `TimesheetService` (`week`, `review`, `shown`, `loggable`, `tracks`, `submit`, `recall`, `decide`, `canReview`, `reviewers`, `people`, `status`, `remind`, `dueAt`), `TimesheetRowService` (dòng, Copy, Clear, Export), `Models/TimesheetSubmission` (`lockOf`), `Models/TimesheetRow`, `InboxService::timesheetText`, `SearchController` (`project`), khóa ở `TimeEntryService::checkUnlocked`, `User::navItems`, view `timesheets` ở `ViewController` | `timesheets/index`, `timesheets/partials/*`, `shared/timesheets` (view của dự án), `modules/timesheet.js`, `shared/dashboard-time`, `notifications/settings` | `Time/TimesheetTest`, `Time/TimesheetApprovalTest`, `timesheet.check.mjs`, `e2e/timesheet.spec.js` |

## Quyết định
| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-11-29 | Bản gọn theo Asana: nhập thời lượng và ngày, mỗi người ghi giờ mình, công tắc theo dự án | Sếp cần Actual so với Estimated; ít bước thì nhân viên mới ghi | Timer, ghi hộ, ghi chú, billable, duyệt giờ, giờ không gắn việc |
| 2026-11-29 | Giờ của nhau mọi thành viên thấy; mọi thứ về tiền chỉ Chủ dự án | Giờ giúp nhóm phối hợp, đơn giá là chuyện riêng | Chỉ thấy giờ của mình |
| 2026-11-30 | Time logged per day gồm cả giờ mình ghi ở dự án đã rời; mốc tuần, tháng của Time by member theo múi giờ người xem | Đúng tổng giờ của mình; mỗi người thấy "tuần này" của mình | Lọc theo dự án còn là thành viên |
| 2026-11-30 | Một đơn giá mỗi người mỗi dự án, đổi thì tính lại giờ cũ; không quy đổi tiền; không dự báo | Như Asana, ít số phải giữ | Đơn giá theo ngày hiệu lực, tỷ giá, dự báo lúc xong, trang gom nhiều dự án |
| 2026-11-30 | Timesheet mức đơn giản của Asana: nộp là khóa, thu hồi được, không duyệt; nhắc thứ Sáu 16:00 | Chủ dự án chỉ cần biết ai đã ghi đủ | Duyệt, từ chối; giờ không gắn việc; tuần theo First day of the week cá nhân |
| 2026-11-30 | Theo Asana: mốc có Estimated, Actual; có đồng hồ (mỗi người một cái, quá 12 giờ tự dừng); dòng tổng cuối nhóm | Người dùng thử Asana thấy cần; đồng hồ đỡ phải nhớ giờ | Nhiều đồng hồ cùng lúc, ghi chú cho lần ghi |
| 2026-11-30 | Time tracking riêng cho My tasks, áp cho mọi việc mình phụ trách; giờ ở dự án đang tắt chưa vào số của dự án | Như Asana; một luật (`tracksTimeFor`) cho cả hai công tắc nên không lệch | Chỉ việc riêng; tự bật dự án khi ghi |
| 2026-11-30 | View Timesheets của dự án là My timesheet của mình trong dự án; xem người khác ở Time review; nhắc theo ngày, giờ mỗi người chọn | Asana làm vậy (khảo sát lại khi đã có Timesheets thật) | Lưới mọi người trong dự án; giờ nhắc chung ở Admin |
| 2026-11-30 | Timesheets y hệt Asana: có billable, mô tả, General work on project, duyệt và từ chối, dòng theo tuần, Export CSV. Thay các dòng 2026-11-29, 2026-11-30 ở trên đã loại "ghi chú, billable, duyệt, giờ không gắn việc" | Người dùng muốn giống Asana trừ khi gây hại | Ghi giờ ngày tương lai (giữ BR105); người duyệt do admin chỉ định (là Chủ dự án); ghi hộ; Timesheet project cho việc nhiều dự án; time categories; khóa giờ cũ; Recommendations; cột trống cuối lưới |
| 2026-11-30 | Budget theo tiền hoặc theo giờ, mỗi kiểu giữ số riêng, cảnh báo theo kiểu đang chọn; đổi kiểu thì báo lại từ đầu | Asana: Costs/Time chuyển qua lại; dự án không cần đơn giá vẫn theo dõi được | Chỉ có tiền |
| 2026-11-30 | Actual của budget tính mọi giờ, chỉ Billable hoặc chỉ Non-billable; giờ chưa chọn không thuộc hai lựa chọn sau và được nêu ra | Asana: Included time entries | Coi giờ chưa chọn là Non-billable |
