# Chi phí (ghi giờ)
Cập nhật: 2026-11-30 · Route: `routes/modules/time.php`

Chủ dự án kiểm soát giờ làm của từng người: Estimated để lên kế hoạch, Actual để đối chiếu. Kế hoạch các giai đoạn sau (budget, timesheet): `docs/plans/2026-11-29-quan-ly-chi-phi.md`.

## Quy tắc
- **BR105. Ghi giờ.**
  - Chủ dự án bật **Time tracking** cho từng dự án (Project settings › Time & budget, mặc định tắt). Tắt thì cột Actual time, dòng Actual ở panel, khối Time của Dashboard biến mất, số liệu giữ nguyên để hiện lại khi bật.
  - Ghi được ở mọi việc của dự án đang bật, kể cả việc con và việc đã xong; trừ mốc, việc cá nhân, việc trong Trash, dự án lưu trữ. Chủ dự án và Editor ghi giờ **của mình** (không ghi hộ); mọi thành viên, kể cả Viewer, xem giờ của mọi người. Người ghi sửa, xóa giờ của mình khi còn sửa được dự án; Chủ dự án sửa, xóa mọi lần ghi của dự án.
  - Một lần ghi: 1 phút tới 24 giờ và một ngày (mặc định hôm nay, không ngày tương lai theo múi giờ người ghi); không ghi chú. Một người một ngày tối đa 24 giờ ở mọi dự án cộng lại (khóa theo người khi kiểm); thông báo lỗi không nói giờ ở dự án khác. Undo một lần xóa cũng qua các luật này.
  - Giờ tính cho dự án của việc **lúc ghi**: việc bị chuyển, xóa, hay người ghi rời dự án thì giờ vẫn ở dự án cũ. Actual time của một việc chỉ gồm giờ ghi cho dự án hiện tại của việc.
  - Ghi mới không vào Activity; sửa, xóa thì vào, xóa có Undo. Giờ không tính vào Updates của Contribution.
  - Duplicate và lần lặp kế tiếp không chép giờ. Export CSV và Print của List có Actual time khi dự án bật.
  - Cột **Estimated time** và **Actual time** hiện sẵn ở List dự án bật (ẩn được); My tasks có cột Actual time khi mình ở ít nhất một dự án bật, tắt sẵn.
- Estimate của việc: BR30 (`lap-ke-hoach.md`). Dashboard: BR38 (`thong-bao.md`).

## Use case
### UC68. Ghi giờ đã làm
- Tác nhân: Chủ dự án, Editor · Tiền điều kiện: dự án bật Time tracking, sửa được việc.
- Luồng chính: 1. Bấm ô Actual time ở List hoặc dòng Actual ở panel việc. 2. Hệ thống mở Time entries: các lần ghi của mọi người, tổng trên Estimate. 3. Gõ thời lượng (`1h 30m`, `90m`, `1.5h`), chọn ngày, bấm Log. 4. Hệ thống lưu, ô Actual, Dashboard cập nhật.
- Rẽ nhánh: 2a. Viewer hoặc dự án lưu trữ: chỉ xem. 3a. Sửa hoặc xóa một lần ghi của mình (Chủ dự án: của mọi người); xóa có Undo.
- Ngoại lệ: 3b. Thời lượng sai, ngày tương lai, quá 24 giờ một ngày: báo lỗi, không lưu.
- Liên quan: BR105, BR39; Màn hình: List, panel việc, popup Time entries.

## File code
| Phần | Máy chủ | Giao diện | Test |
|---|---|---|---|
| Ghi giờ | `TimeEntryController`, `TimeEntryService` (`of`, `log`, `edit`, `delete`, `check`), `TimeEntryPolicy`, `Models/TimeEntry`, `TaskPresenter::loadActual`, `AuditService::deletedEntry` | `components/time-entries`, `tasks/time-entries.js`, `shared/list-cells`, `components/detail-panel`, `projects/partials/settings` (tab Time & budget) | `Time/TimeEntryTest`, `CsvExportTest`, `e2e/time.spec.js` |
| Dashboard | `TimeEntryService::summary`, `estimates`, `daily` | `shared/dashboard-time`, `components/dash-columns`, `tasks/view-time.js` | `Time/TimeSummaryTest`, `view-time.check.mjs`, `e2e/time.spec.js` |

## Quyết định
| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-11-29 | Bản gọn theo Asana: nhập thời lượng và ngày, mỗi người ghi giờ mình, công tắc theo dự án | Sếp cần Actual so với Estimated; ít bước thì nhân viên mới ghi | Timer, ghi hộ, ghi chú, billable, duyệt giờ, giờ không gắn việc |
| 2026-11-29 | Giờ của nhau mọi thành viên thấy; mọi thứ về tiền chỉ Chủ dự án | Giờ giúp nhóm phối hợp, đơn giá là chuyện riêng | Chỉ thấy giờ của mình |
| 2026-11-30 | Time logged per day gồm cả giờ mình ghi ở dự án đã rời; mốc tuần, tháng của Time by member theo múi giờ người xem | Đúng tổng giờ của mình; mỗi người thấy "tuần này" của mình | Lọc theo dự án còn là thành viên |
