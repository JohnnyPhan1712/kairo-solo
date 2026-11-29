# Chi phí (ghi giờ, budget)
Cập nhật: 2026-11-30 · Route: `routes/modules/time.php`

Chủ dự án kiểm soát giờ làm của từng người: Estimated để lên kế hoạch, Actual để đối chiếu. Kế hoạch giai đoạn timesheet: `docs/plans/2026-11-29-quan-ly-chi-phi.md`.

## Quy tắc
- **BR105. Ghi giờ.**
  - Chủ dự án bật **Time tracking** cho từng dự án (Project settings › Time & budget, mặc định tắt). Tắt thì cột Actual time, dòng Actual ở panel, khối Time của Dashboard biến mất, số liệu giữ nguyên để hiện lại khi bật.
  - Ghi được ở mọi việc của dự án đang bật, kể cả việc con và việc đã xong; trừ mốc, việc cá nhân, việc trong Trash, dự án lưu trữ. Chủ dự án và Editor ghi giờ **của mình** (không ghi hộ); mọi thành viên, kể cả Viewer, xem giờ của mọi người. Người ghi sửa, xóa giờ của mình khi còn sửa được dự án; Chủ dự án sửa, xóa mọi lần ghi của dự án.
  - Một lần ghi: 1 phút tới 24 giờ và một ngày (mặc định hôm nay, không ngày tương lai theo múi giờ người ghi); không ghi chú. Một người một ngày tối đa 24 giờ ở mọi dự án cộng lại (khóa theo người khi kiểm); thông báo lỗi không nói giờ ở dự án khác. Undo một lần xóa cũng qua các luật này.
  - Giờ tính cho dự án của việc **lúc ghi**: việc bị chuyển, xóa, hay người ghi rời dự án thì giờ vẫn ở dự án cũ. Actual time của một việc chỉ gồm giờ ghi cho dự án hiện tại của việc.
  - Ghi mới không vào Activity; sửa, xóa thì vào, xóa có Undo. Giờ không tính vào Updates của Contribution.
  - Duplicate và lần lặp kế tiếp không chép giờ. Export CSV và Print của List có Actual time khi dự án bật.
  - Cột **Estimated time** và **Actual time** hiện sẵn ở List dự án bật (ẩn được); My tasks có cột Actual time khi mình ở ít nhất một dự án bật, tắt sẵn.
- **BR106. Budget và đơn giá.**
  - **Chỉ Chủ dự án** thấy, sửa budget, đơn giá, chi phí; không vào Activity, History, trạng thái trang, MCP, mẫu dự án, CSV. Dự án lưu trữ: xem được, không sửa.
  - Công tắc **Budget** ở Project settings › Time & budget, chỉ bật được khi Time tracking bật; tắt Time tracking thì khối Budget cũng ẩn, giữ trạng thái và số liệu.
  - Mỗi dự án một budget cho cả dự án và một loại tiền VND, USD, EUR (đổi loại tiền không quy đổi). Mỗi người mỗi dự án một đơn giá mỗi giờ, không ngày hiệu lực: đổi giá tính lại cả giờ cũ. Đặt được cho Chủ dự án, Editor và ai đã có giờ hoặc đơn giá; người rời dự án giữ dòng đơn giá. Chưa có đơn giá tính 0 và được nêu tên.
  - **Estimated** = Estimate của mọi việc chưa xóa (xong hay chưa, việc cha và việc con tính riêng, trừ mốc) × đơn giá người phụ trách. **Actual** = giờ đã ghi × đơn giá người ghi (cả giờ của việc đã xóa, chuyển đi, người đã rời). **Remaining** = Budget − Actual; âm thì Over budget. Cộng phút × đơn giá trong SQL rồi mới chia 60, làm tròn khi hiện.
  - Số thiếu nêu ở khối: người có giờ chưa có đơn giá; việc chưa xong chưa có Estimate (trừ việc cha đã có việc con được ước tính); việc có Estimate chưa giao.
  - Thanh và Cost over time luôn cả dự án; cột Cost của Time by member theo kỳ đang chọn.
- **BR107. Cảnh báo budget.** Mỗi phút (`notifications:send`), dự án bật Time tracking và Budget, đã nhập số, chưa lưu trữ, chưa xóa: Actual đạt ngưỡng (mặc định 80%, đặt 1–99) rồi 100% thì báo Inbox của Chủ dự án (không kèm số tiền), mỗi mức một lần, nhảy qua cả hai chỉ báo 100%; đổi budget hoặc ngưỡng thì tính lại. Pause notifications không làm mất; tài khoản khóa không nhận; thôi làm Chủ dự án thì không thấy dòng đó nữa. Estimated vượt Budget chỉ tô đỏ, không báo.
- Estimate của việc: BR30 (`lap-ke-hoach.md`). Dashboard: BR38 (`thong-bao.md`).

## Use case
### UC68. Ghi giờ đã làm
- Tác nhân: Chủ dự án, Editor · Tiền điều kiện: dự án bật Time tracking, sửa được việc.
- Luồng chính: 1. Bấm ô Actual time ở List hoặc dòng Actual ở panel việc. 2. Hệ thống mở Time entries: các lần ghi của mọi người, tổng trên Estimate. 3. Gõ thời lượng (`1h 30m`, `90m`, `1.5h`), chọn ngày, bấm Log. 4. Hệ thống lưu, ô Actual, Dashboard cập nhật.
- Rẽ nhánh: 2a. Viewer hoặc dự án lưu trữ: chỉ xem. 3a. Sửa hoặc xóa một lần ghi của mình (Chủ dự án: của mọi người); xóa có Undo.
- Ngoại lệ: 3b. Thời lượng sai, ngày tương lai, quá 24 giờ một ngày: báo lỗi, không lưu.
- Liên quan: BR105, BR39; Màn hình: List, panel việc, popup Time entries.

### UC69. Đặt budget, đơn giá và theo dõi chi phí
- Tác nhân: Chủ dự án · Tiền điều kiện: dự án bật Time tracking.
- Luồng chính: 1. Mở Project settings › Time & budget, bật Budget. 2. Nhập Budget amount, Currency, Notify me at, đơn giá từng người; mỗi ô lưu ngay. 3. Mở Dashboard: khối Budget (Budget, Estimated, Actual, Remaining, thanh, số thiếu), Cost over time, cột Cost ở Time by member. 4. Chi phí chạm mức thì Inbox báo (BR107).
- Rẽ nhánh: 3a. Chưa nhập số: nút Set budget mở lại tab. 3b. Bấm số thiếu: mở danh sách việc hoặc tab đơn giá.
- Ngoại lệ: 2a. Số không hợp lệ: báo lỗi, ô trở về giá trị đã lưu. 1a. Không phải Chủ dự án: không có tab, khối, cột; gọi thẳng trả 403.
- Liên quan: BR106, BR107, BR38; Màn hình: Project settings, Dashboard, Inbox.

## File code
| Phần | Máy chủ | Giao diện | Test |
|---|---|---|---|
| Ghi giờ | `TimeEntryController`, `TimeEntryService` (`of`, `log`, `edit`, `delete`, `check`), `TimeEntryPolicy`, `Models/TimeEntry`, `TaskPresenter::loadActual`, `AuditService::deletedEntry` | `components/time-entries`, `tasks/time-entries.js`, `shared/list-cells`, `components/detail-panel`, `projects/partials/settings` (tab Time & budget) | `Time/TimeEntryTest`, `CsvExportTest`, `e2e/time.spec.js` |
| Dashboard | `TimeEntryService::summary`, `estimates`, `daily` | `shared/dashboard-time`, `components/dash-columns`, `tasks/view-time.js` | `Time/TimeSummaryTest`, `view-time.check.mjs`, `e2e/time.spec.js` |
| Budget | `BudgetController`, `BudgetService` (`summary`, `update`, `alerts`), `Models/ProjectBudget`, `Models/ProjectRate` (bảng riêng, không quan hệ từ Project), `InboxService`, `SendNotifications` | `shared/dashboard-budget`, `tasks/view-budget.js`, `projects/partials/settings` | `Time/BudgetTest` (gồm quét mọi lối lộ tiền), `Time/BudgetAlertTest`, `view-budget.check.mjs`, `e2e/budget.spec.js` |

## Quyết định
| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-11-29 | Bản gọn theo Asana: nhập thời lượng và ngày, mỗi người ghi giờ mình, công tắc theo dự án | Sếp cần Actual so với Estimated; ít bước thì nhân viên mới ghi | Timer, ghi hộ, ghi chú, billable, duyệt giờ, giờ không gắn việc |
| 2026-11-29 | Giờ của nhau mọi thành viên thấy; mọi thứ về tiền chỉ Chủ dự án | Giờ giúp nhóm phối hợp, đơn giá là chuyện riêng | Chỉ thấy giờ của mình |
| 2026-11-30 | Time logged per day gồm cả giờ mình ghi ở dự án đã rời; mốc tuần, tháng của Time by member theo múi giờ người xem | Đúng tổng giờ của mình; mỗi người thấy "tuần này" của mình | Lọc theo dự án còn là thành viên |
| 2026-11-30 | Một đơn giá mỗi người mỗi dự án, đổi thì tính lại giờ cũ; không quy đổi tiền; không dự báo | Như Asana, ít số phải giữ | Đơn giá theo ngày hiệu lực, tỷ giá, dự báo lúc xong, trang gom nhiều dự án |
