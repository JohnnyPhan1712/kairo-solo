# Quản lý chi phí nhân công (bản gọn)

- Nhánh: `feat/ghi-gio` (giai đoạn 1), `feat/budget` (giai đoạn 2), `feat/timesheet` (giai đoạn 3), mỗi nhánh một lần gộp `main` · Bắt đầu: 2026-11-29 · Trạng thái: **đang làm** (duyệt 2026-11-29)
- Mục tiêu: sếp (Chủ dự án) kiểm soát chi phí giờ làm của từng nhân viên so với budget của dự án: lên kế hoạch bằng Estimated, đối chiếu thực tế bằng Actual.
- Không làm: timer, field tiền và tổng chân cột, field riêng tư, Workload nhóm, billable, duyệt/từ chối timesheet, ghi giờ hộ người khác, "general work" (giờ không gắn việc), xác nhận giờ từ khối giờ, bật/tắt Story points, trình tạo chart, quy đổi tỷ giá, dự báo lúc xong, đơn giá theo ngày hiệu lực, cột Budget ở trang Projects, hệ số làm thêm giờ, budget theo tháng, ghi giờ và budget qua MCP, xuất CSV chi phí. Bản đầy đủ đã gác: `2026-11-29-quan-ly-chi-phi-day-du.md`.

## Cách tính (theo Asana: Budgeted, Estimated, Actual)
- **Budget** = số tiền sếp đặt cho cả dự án.
- **Estimated** = tổng (Estimate của mọi việc chưa xóa, xong hay chưa × đơn giá người phụ trách): kế hoạch, không đổi theo giờ ghi.
- **Actual** = tổng (giờ đã ghi × đơn giá người ghi): thực tế. **Remaining** = Budget − Actual.
- Trước khi làm so Estimated với Budget; khi làm so Actual với Budget. Không trộn hai số. Việc cha và việc con tính riêng, mỗi việc một lần, không cộng lên cha.
- Số thiếu thì nói rõ: người có giờ (ghi hoặc ước tính) mà chưa có đơn giá, việc chưa xong chưa có Estimate (bỏ qua việc cha đã có việc con được ước tính), việc có Estimate mà chưa giao.
- Tiền tính bằng phép nhân số nguyên phút × đơn giá DECIMAL trong SQL rồi mới chia 60, làm tròn lúc hiện; không dùng số thực PHP.

## Đã chốt
| # | Quyết định |
|---|---|
| G1 | Làm bản gọn (người dùng chốt 2026-11-29 "thu gọn"); duyệt xong agent làm liền một mạch, tự chia phiên, mỗi giai đoạn một nhánh, sạch lỗi mới gộp `main`, push; không deploy (Q16). |
| G2 | Ngân sách, đơn giá, chi phí: chỉ owner thấy (Q2). Vì vậy budget và đơn giá **không ghi** vào Activity của dự án. |
| G3 | Ghi giờ: editor, owner ghi giờ của mình; viewer chỉ xem; owner sửa, xóa mọi lần ghi của dự án; sửa, xóa giờ vào lịch sử (Q11). Nhập thời lượng + ngày, mặc định hôm nay, không ghi chú (Q14). Một lần ghi 1 phút tới 24 giờ (Q15). Mọi việc của dự án bật Time tracking trừ mốc đều ghi được, kể cả việc đã xong (Q25); việc cá nhân không ghi (C6). |
| G4 | Estimate thành một giá trị chung của việc, thành viên dự án thấy; đổi Estimate ghi lịch sử; giữ 5–1440 phút (Q9b, Q9c, Q24). Đổi người phụ trách không xóa Estimate nữa. Áp cho mọi dự án, không phụ thuộc công tắc. |
| G5 | Mỗi dự án một loại tiền VND/USD/EUR, mặc định VND, không quy đổi (Q3). |
| C1 | Nhân viên thấy giờ của cả dự án (đã ghi, ước tính); mọi thứ về tiền chỉ Chủ dự án thấy. |
| C2 | Ai sửa được việc thì sửa được Estimate, có lịch sử; Chủ dự án khóa được cột Estimate bằng Field access như Due date. Bị khóa thì vẫn kéo thả kế hoạch bình thường. |
| C3 | Ba số Budget, Estimated, Actual như Cách tính; Actual × đơn giá so với Budget để biết vượt; không dự báo, không xử lý riêng việc quá Estimate. |
| C4 | Theo Asana: mỗi người mỗi dự án một đơn giá mỗi giờ, không ngày hiệu lực; đổi giá thì tính lại cả giờ cũ, ô nhập có dòng nhắc. Người rời dự án vẫn giữ dòng đơn giá. |
| C5 | Giờ ghi lúc việc ở dự án nào thì tính cho dự án đó, kể cả khi việc bị xóa, chuyển dự án hay người ghi rời dự án; thẻ ghi rõ phần trên "deleted or moved tasks". |
| C6 | Công tắc Time tracking theo dự án (Chủ dự án bật, như Asana "Time your work"); tắt thì ẩn, giữ dữ liệu. Timesheet mức B như mức đơn giản của Asana: lưới tuần, Draft/Submitted, nộp thì khóa, thu hồi được; không duyệt. Nhắc Inbox thứ Sáu 16:00 cho người chưa nộp, tắt được ở Settings. Bảng của Chủ dự án có cột Timesheet (thay Last logged). Bỏ thông báo lúc xong việc. |
| C7 | Không làm cột Budget hay trang gom nhiều dự án: không phải dự án nào cũng cần budget. |
| C8 | Bảng theo người có All time / This week / This month; thanh Budget, Estimated, Actual luôn cả dự án. |
| C9 | Cảnh báo Inbox của Chủ dự án khi Actual đạt 80% (đổi được) và 100% Budget; mỗi mức một lần, đổi budget hoặc ngưỡng thì tính lại. Estimated vượt Budget chỉ tô đỏ trên thẻ, không báo Inbox. |

## Chi tiết tự chọn (nêu khi duyệt, im lặng là đồng ý)
| # | Chọn |
|---|---|
| D1 | Hai công tắc (DB2), budget, đơn giá ở một tab mới **Time & budget** của Project settings (hộp vốn chỉ owner mở được). |
| D2 | Cột **Estimated time** (đổi nhãn từ Estimate) và **Actual time** hiện sẵn ở List dự án bật Time tracking, ẩn được như cột khác. Dự án tắt: không có cột Actual, Estimated vẫn bật tay như hiện nay. |
| D3 | Actual của một việc = giờ ghi cho **dự án hiện tại** của việc (giờ ở dự án cũ không theo sang, người dự án mới không thấy). |
| D4 | Không ghi ngày tương lai (theo múi giờ người ghi). Giờ của một người trong một ngày tối đa 24 giờ, mọi dự án cộng lại. |
| D5 | Ghi giờ mới không vào Activity (tránh ồn); sửa, xóa thì vào. Xóa có Undo. |
| D6 | Tuần timesheet là thứ Hai–Chủ nhật cho mọi người (Asana cũng dùng chung một ngày đầu tuần), không theo First day of the week cá nhân. Không nộp tuần tương lai; nộp tuần trống được (nghĩa là không làm giờ nào). |
| D7 | Tuần đã nộp khóa mọi cách ghi, sửa, xóa của chính người đó (cả ở panel việc); Chủ dự án vẫn sửa, xóa được giờ của dự án mình. Thu hồi lúc nào cũng được. |
| D8 | Trang Timesheet của nhân viên gồm mọi dự án bật Time tracking; Chủ dự án xem người khác thì chỉ thấy phần giờ của dự án mình làm chủ, kèm Submitted/Not submitted của tuần. |
| D9 | Mục **Timesheets** ở thanh bên chỉ hiện khi mình là owner/editor của ít nhất một dự án bật Time tracking, chưa lưu trữ. |
| D10 | Dòng sẵn của lưới tuần: việc đã có giờ trong tuần + việc mình phụ trách có hạn hoặc ngày kế hoạch trong tuần (như "Auto-add tasks" của Asana); thêm việc khác bằng + Add task. |
| D11 | Duplicate việc (khi được sửa cột Estimate, như Due date) và lần lặp kế tiếp chép Estimate, không chép giờ. Mẫu dự án không lưu công tắc, budget, đơn giá. |
| D12 | Export CSV và Print của List thêm Estimated time, Actual time (đã là dữ liệu chung; Planned vẫn không xuất, BR12). |

## Dashboard dự án thiết kế lại (đã chốt 2026-11-29)
Nguyên tắc: vẫn làm sẵn, không trình tạo chart (BR38). Mỗi khối gắn với một tính năng: bật thì khối tự hiện, tắt thì biến mất hẳn (không để khung trống, không mời gọi); số liệu còn nguyên khi bật lại. Khối tiền chỉ owner. Người dùng không tự sắp xếp, ẩn từng khối.

Hiện tại (xem bằng Playwright): Completed, Incomplete, Total, Project progress, Total của Contribution lặp cùng một con số 2/8; bảng Contribution trộn theo dõi công việc với minh chứng; không có chỗ cho giờ, tiền.

| Thứ tự | Khối | Hiện khi | Ai thấy |
|---|---|---|---|
| 1 | Bốn số: Progress (thanh %, gộp Completed, Total, Project progress) · Incomplete · Overdue · Due in 7 days | luôn | mọi thành viên |
| 2 | Budget: Budget, Estimated, Actual, Remaining; thanh Actual trên Budget, vạch Estimated; dòng số thiếu; bên phải Cost over time (Actual cộng dồn, đường Budget) | Budget bật | owner |
| 3 | Time by member: Estimated, Actual mỗi người (thanh Actual, vạch Estimated), All time / This week / This month; owner và có Budget thì thêm cột Cost; giai đoạn 3 thêm cột Timesheet cho owner; bên phải Hours per week 8 tuần | Time tracking bật | mọi thành viên (cột tiền, Timesheet: owner) |
| 4 | Task completion over time · Upcoming milestones | luôn | mọi thành viên |
| 5 | Contribution (giữ nguyên, cả Export) | luôn | mọi thành viên |

Chọn This week, This month thì cột và vạch Estimated ẩn (Estimate không có ngày). Dashboard My tasks: thêm Time logged per day (14 ngày, cạnh Completed per day) khi mình ở dự án bật Time tracking; không có tiền.
Asana: dashboard tự có sẵn vài chart rồi người dùng thêm widget (Time entries: Time hoặc Financials, theo Staff, Working date); tiền chỉ project admin thấy. Budget của Asana nằm ở Overview, không ở Dashboard.

| # | Đã chốt |
|---|---|
| DB1 | Bố cục, thứ tự khối như bảng trên. |
| DB2 | Hai công tắc riêng Time tracking, Budget ở Project settings › Time & budget; Budget chỉ bật được khi Time tracking bật, tắt Time tracking thì khối Budget cũng ẩn (giữ trạng thái và số liệu). |
| DB3 | Story points giữ như hiện nay: cột điểm tự hiện khi dự án có việc có điểm, không thêm công tắc. |
| DB4 | Thêm hai biểu đồ: Cost over time (tiền Actual cộng dồn theo ngày, đường Budget) và Hours per week (tổng giờ cả nhóm, 8 tuần gần nhất, tuần thứ Hai–Chủ nhật). |
| DB5 | Dashboard My tasks thêm Time logged per day 14 ngày khi mình ở dự án bật Time tracking; giờ của mình, không có tiền. |
| DB6 | Gộp Completed, Total, Project progress thành thẻ Progress; chỗ trống là Due in 7 days. Bấm số vẫn mở danh sách việc (Progress mở các việc đã xong). |
| DB7 | Biểu đồ vẫn là SVG tự vẽ, không thêm thư viện (so với Chart.js, ECharts, ApexCharts: ít loại biểu đồ, màu theo biến CSS sẵn). Cần phóng to, heatmap hay trình tạo chart thì mới xét ECharts bản SVG. |
| DB8 | Phần nhìn mới ở mục dưới, áp cho cả Dashboard dự án và My tasks; không đổi khối, cột, thứ tự của DB1. |

Chi tiết dựng: SVG và thanh CSS sẵn có như `burn`; màu Actual dùng accent, Estimated là vạch trung tính, vượt dùng danger kèm chữ "Over budget" (không chỉ dựa vào màu); mỗi biểu đồ có tooltip, bảng ẩn cho trình đọc màn hình (như `burn`), light, dark, 375px xếp một cột. Chưa có dữ liệu thì khối còn tiêu đề và một dòng hướng dẫn. Tổng giờ trong Time by member lấy từ máy chủ theo `project_id` của lần ghi (gồm việc đã xóa, chuyển đi), không cộng từ store.

### Phần nhìn (DB8)
- Thẻ số thấp, canh trái, số khoảng 24px, một dòng giải thích (Progress thêm thanh). Overdue > 0 mới tô danger kèm biểu tượng; bằng 0 thì màu thường.
- Biểu đồ đường, cột: rê chuột hoặc phím mũi tên hiện giá trị từng mốc (đường dóng, tooltip); bảng ẩn giữ như `burn`.
- Kỳ hiện tại (tuần này, hôm nay) đậm, kỳ trước nhạt. Đường, cột chạy vào khoảng 0,5 giây một lần khi mở; tắt khi `prefers-reduced-motion`.
- Time by member: vượt Estimated có chữ "5h over". Dòng không có giờ lẫn Estimated (gồm Former member) gộp vào nút "Show N members with no time".
- Hai cột khoảng 3:2 trên màn rộng, thẻ bớt khoảng trống; 375px một cột. Thanh ngang My tasks dùng cùng kiểu thanh, nhãn, tooltip.

## Các bước
Mỗi bước: test trước (PHPUnit, `*.check.mjs` cho hàm JS thuần), rồi code, `vendor/bin/pint`, Larastan, `php-reviewer` (thêm `security-reviewer` ở 1b, 2a, 3a). Hết mỗi giai đoạn: full PHPUnit, build, E2E (có axe), tự mở Playwright xem cả vai sếp lẫn nhân viên, light và dark, 375px; sạch mới gộp `main`, push, theo dõi CI. Đầu giai đoạn 2, 3 rẽ nhánh từ `main` mới. Không deploy.

### Giai đoạn 1 · `feat/ghi-gio`
- [x] 1a. Estimate chung (G4, C2)
  - Bối cảnh: `tasks.estimate_minutes` đang riêng người phụ trách (BR30). Bỏ chặn người phụ trách ở `TaskDates::setPlanned`, thay bằng kiểm `columnEditableBy('estimate')` như Due date (`TaskService` ~524); bỏ ẩn ở `TaskPresenter::present`; bỏ xóa ở `TaskService::assign` (~359), `Task::booted` restoring, `MembershipService::unassign` (chỉ giữ xóa `planned_on`); `TaskCopyService` chép khi được sửa cột (như `due`). Thêm `estimate` vào `Project::LOCKABLE` (`MyTasksService::columnAccess`, `MembershipService` ~175 tự theo). Mốc không có Estimate. Planner chỉ đọc estimate của việc mình nên BR26 giữ nguyên; ô sửa ở Planner, panel, phím Tab+E phải theo khóa. MCP `CreateTasksTool`, `UpdateTasksTool`, `KairoTool::schema` bỏ câu "only for tasks assigned to the user". Đường tạo việc của Planner gửi `estimate` bằng PATCH sau khi tạo: bị khóa thì không được làm hỏng việc tạo. Lịch thành việc (`IcsSyncService`) là việc cá nhân, không bị khóa.
  - File: `app/Support/TaskDates.php`, `app/Services/{TaskService,TaskPresenter,TaskCopyService,MembershipService,CsvService}.php`, `app/Models/{Task,Project}.php`, `app/Mcp/Tools/*`, `shared/list-cells`, `components/{detail-panel,estimate-picker}`, `planner/partials/board-row`, `tasks/{helpers,store,view-options,planner-store}.js`, `nghiep-vu/{lap-ke-hoach,viec,to-chuc-viec,mcp}.md` (BR30, BR12).
  - Xong khi: owner đặt Estimate thì người được giao thấy và ngược lại; viewer, người bị khóa nhận 403/422 ở PATCH, sửa hàng loạt, Restore value, MCP, CSV; đổi người, gỡ thành viên, khôi phục giữ Estimate; `planned_on` vẫn riêng; test Planner cũ xanh.
- [x] 1b. Ghi giờ, phía máy chủ
  - Bối cảnh: migration `time_entries` (`task_id` null khi việc bị xóa hẳn, `user_id`, `project_id` cascade, `minutes`, `spent_on` DATE, timestamps; index `(project_id, spent_on)`, `(user_id, spent_on)`, `(task_id)`) và `projects.time_tracking` boolean mặc định false. `TimeEntry` dùng `Auditable` với event `updated`, `deleted` (thêm morph map; `auditProjectId` = `project_id`; không tính vào Updates của Contribution vì chỗ đó lọc `task`, `page`). `TimeEntryPolicy`: tạo = update việc + dự án bật; sửa, xóa = của mình khi còn sửa được dự án, hoặc owner; dự án lưu trữ, việc trong Trash thì không. `TimeEntryService` giữ mọi luật (D3, D4, G3) để timesheet dùng lại, khóa theo người khi kiểm tổng 24 giờ/ngày. Route `GET/POST /tasks/{task}/time`, `PATCH/DELETE /time/{entry}`; chuyển, xóa việc không đụng entry. `TaskPresenter` thêm `actual` (một `withSum`, không N+1: `QueryCountTest`).
  - File: migration, `Models/TimeEntry`, `Policies/TimeEntryPolicy`, `Services/TimeEntryService`, `Http/Controllers/TimeEntryController`, `routes/modules/time.php`, `ProjectController::update` (`time_tracking`, chỉ owner), `AuditService`, `docs/erd.dbml`.
  - Xong khi: test đủ vai (owner, editor, viewer, người ngoài, người đã rời) × bật/tắt × lưu trữ × việc con, việc xong, mốc, việc cá nhân; chuyển việc, xóa, dọn Trash giữ giờ; ngày tương lai, 0 phút, quá 24 giờ bị chặn; Undo xóa; người dự án khác không đọc được.
- [x] 1c. Ghi giờ, giao diện
  - Bối cảnh: tab Time & budget (mới có công tắc) ở `projects/partials/settings`; `state.projects` thêm `timeTracking` (không có tiền). Cột Actual time ở `COLUMNS` (`tasks/helpers.js`, `merged`, D2), ô và dòng panel mở popover Time entries: ô thời lượng (`parseMins`), ngày, danh sách lần ghi theo người, sửa, xóa kèm Undo. Học bố cục Asana (`dung-playwright`, phiên Asana đã hết hạn: dùng ảnh, bài trợ giúp công khai).
  - File: `shared/list-cells`, `components/{detail-panel,time-entries}`, `modules/{organize,projects}.js`, `tasks/*.js`, `components/shortcuts` (không thêm phím), `CsvService`, Print.
  - Xong khi: E2E nhân viên ghi, sửa, xóa, Undo; sếp thấy; viewer chỉ xem; cột lọc/ẩn/CSV/Print đúng; axe sạch.
- [x] 1d. Dashboard nền và khối Time (DB1, DB3–DB8)
  - Bối cảnh: `dashCards` đổi bốn số (DB6), bỏ dải Project progress, dời Contribution xuống cuối; áp phần nhìn DB8 cho cả khối đang có và My tasks. Khối Time hiện khi `timeTracking`: `GET /projects/{project}/time?period=` (mọi thành viên, chỉ giờ; `TimeEntryService::summary`) trả theo người và theo tuần, tải khi mở tab và sau khi giờ đổi. My tasks: `GET /time/daily` giờ của mình. Tách `tasks/view-time.js` để `view-dashboard.js` không phình, blade tách `shared/dashboard-time`. `get_project_report` của MCP dùng `MyTasksService::dashboard` riêng: giữ nguyên, không thêm giờ.
  - File: `tasks/view-dashboard.js`, `tasks/view-time.js`, `tasks/view.js` (mix), `shared/{dashboard,dashboard-time}`, `TimeEntryService`, `TimeEntryController`, `DashboardAndContributionTest`, `nghiep-vu/thong-bao.md` (BR38, UC36).
  - Xong khi: bật, tắt Time tracking thì khối hiện, biến mất không cần tải lại trang (cả trên máy thành viên sau khi tải lại); số khớp List; người dự án khác, viewer đúng quyền; bốn số mở đúng danh sách; E2E, axe, 375px.
- [x] 1e. Tài liệu, gộp: file mới `docs/nghiep-vu/chi-phi.md` (BR105 ghi giờ, UC68), mục lục `README.md`, `progress.md`; kiểm toàn bộ, gộp, push.

### Giai đoạn 2 · `feat/budget`
- [x] 2a. Budget, đơn giá, phía máy chủ
  - Bối cảnh: bảng riêng để không lộ qua model `Project`: `project_budgets` (`project_id` khóa chính, `amount` decimal(15,2) null, `currency` VND|USD|EUR, `enabled`, `alert_percent` 1–99 mặc định 80, `alerted` mức đã báo) và `project_rates` (`project_id`, `user_id` duy nhất, `rate` decimal(12,2) ≥ 0). Không `Auditable` (G2). `BudgetService::summary($project, $period)` là chỗ tính duy nhất (thẻ, cảnh báo). Route `GET/PUT /projects/{project}/budget` `authorize('manage')`; danh sách người: thành viên owner, editor + người đã có giờ hoặc đơn giá. Đổi loại tiền không quy đổi.
  - File: migration, `Models/{ProjectBudget,ProjectRate}`, `Services/BudgetService`, `Http/Controllers/BudgetController`, `routes/modules/time.php`, `erd.dbml`.
  - Xong khi: khớp ví dụ Estimated 9.000.000, Actual 8.500.000, Remaining 1.500.000 trên Budget 10.000.000; đổi đơn giá tính lại hết; chưa có đơn giá = 0 + cảnh báo; việc chuyển, xóa, người rời vẫn tính; tuần, tháng theo `spent_on`; một test quét mọi lối của người không phải owner (state, `GET /projects/{id}`, Dashboard, Activity, History, MCP, mẫu dự án, CSV, tìm kiếm) không thấy số tiền nào.
- [x] 2b. Khối Budget và tab Time & budget (DB1, DB2, DB4, DB8)
  - Bối cảnh: khối ngay dưới bốn số (chỉ owner, tải `GET …/budget` khi mở tab và sau khi giờ đổi, không nằm trong `window.taskState`): Budget, Estimated, Actual, Remaining (hoặc Over budget), thanh Actual với vạch Estimated, dòng số thiếu bấm mở danh sách, câu giờ của "deleted or moved tasks", biểu đồ Cost over time. Cột Cost của Time by member lấy từ cùng câu trả lời này (không trộn vào `/time`). Công tắc Budget là `project_budgets.enabled`. Tab settings: Budget, Currency, Notify me at …%, People and rates (kèm câu "Changing a rate recalculates all logged time").
  - File: `shared/{dashboard,dashboard-budget}`, `tasks/view-budget.js`, `projects/partials/settings`, `modules/projects.js`.
  - Xong khi: E2E sếp đặt budget, đơn giá, thấy vượt; nhân viên không thấy khối, cột Cost; bật Budget mà chưa nhập số thì khối có nút mở tab Time & budget; định dạng tiền VND không số lẻ.
- [x] 2c. Cảnh báo Inbox (C9)
  - Bối cảnh: `InboxNotification::TYPES` thêm `budget` (data: project_id, project, percent; actor null); `InboxService` viết câu và bỏ dòng khi người nhận không còn là owner; `SendNotifications` gọi `BudgetService::alerts()` một lần mỗi lượt cho dự án bật Time tracking và Budget, đã nhập số, chưa lưu trữ, chưa xóa (chạy ngoài vòng lặp người dùng để Pause notifications không làm mất); nhảy qua cả hai mức thì chỉ báo 100%; giành quyền báo bằng UPDATE có điều kiện.
  - Xong khi: test mỗi mức một lần, đổi budget/ngưỡng báo lại, hai lần chạy chồng không trùng, tài khoản khóa không nhận.
- [x] 2d. Tài liệu (BR106 budget, BR107 cảnh báo, UC69, `thong-bao.md`), kiểm toàn bộ, gộp, push.

### Giai đoạn 3 · `feat/timesheet`
- [ ] 3a. Timesheet, phía máy chủ
  - Bối cảnh: `timesheet_submissions` (`user_id`, `week` DATE thứ Hai, `submitted_at`; duy nhất `user_id, week`). `TimesheetService`: tuần của một người (`week()`), nộp, thu hồi, `locked($user, $date)` mà `TimeEntryService` gọi ở tạo, sửa (cả ngày cũ lẫn ngày mới), xóa, Undo; nộp và ghi giờ cùng lúc phải khóa theo người. Route `GET /timesheets?week&user`, `POST/DELETE /timesheets/{week}`. Xem người khác: chỉ khi mình là owner của dự án có người đó, chỉ trả dòng của các dự án đó.
  - Xong khi: test D6–D8, D10; giờ của dự án đã rời vẫn nằm trong tuần của mình nhưng không lộ tên việc nay không còn xem được và không sửa được; không đọc được tuần của người lạ.
- [ ] 3b. Trang Timesheets
  - Bối cảnh: `x-app-shell`, lưới việc × 7 ngày nhóm theo dự án, tổng hàng, cột; ô gõ `1h 30m` lưu khi rời ô; ô có nhiều lần ghi thì mở danh sách; nút tuần trước, sau, This week; Submit/Recall; chọn người (sếp). `User::NAV` thêm Timesheets (D9, lọc ở `navItems`). Time by member (Dashboard) thêm cho owner cột Timesheet của tuần gần nhất đã tới hạn nộp, bấm tên mở tuần của người đó.
  - File: `resources/views/timesheets/index.blade.php`, `modules/timesheet.js` (hàm thuần có `*.check.mjs`), `User.php`, Settings › Navigation, `smoke.spec.js`.
  - Xong khi: E2E nhập lưới, nộp, khóa ở panel việc, thu hồi; sếp xem và sửa; 375px dùng được; axe sạch.
- [ ] 3c. Nhắc thứ Sáu 16:00
  - Bối cảnh: loại Inbox `timesheet` (data week, url), công tắc `users.timesheet_reminder` (mặc định bật) ở Settings › Notifications, `users.timesheet_reminded_on` để mỗi tuần một lần; gửi từ thứ Sáu 16:00 tới hết Chủ nhật giờ địa phương trong vòng lặp `SendNotifications` (Pause, Out of office tự bỏ qua); chỉ người D9 có việc phụ trách chưa xong hoặc có giờ trong tuần ở dự án bật, mà chưa nộp.
  - Xong khi: test múi giờ, mỗi tuần một lần, đã nộp, đã tắt, không có việc thì không nhắc.
- [ ] 3d. Tài liệu (BR108 timesheet, UC70, `thong-bao.md`, `tai-khoan.md`), kiểm toàn bộ, gộp, push; tóm tắt vào `progress.md`, xóa file kế hoạch này.

## Rủi ro
- Nhân viên không ghi giờ thì chi phí thấp giả tạo → timesheet, nhắc thứ Sáu, cột Timesheet.
- Lộ đơn giá, budget → bảng riêng, tải riêng cho owner, không nhét vào `window.taskState`; test quét mọi lối. Nhân viên vẫn thấy giờ của nhau (C1).
- Đổi BR30 làm lệch Planner → giữ cách tính, chỉ đổi người thấy và sửa. Estimate cũ của mọi người hiện với thành viên dự án ngay khi deploy (Q24 đã đồng ý).
- Cộng trùng: sếp đặt Estimate cả ở việc cha lẫn việc con thì tính cả hai (Asana cũng cộng) → dòng chú ở thẻ.
- Migration chỉ thêm bảng và cột, chạy ngược được; không đụng dữ liệu cũ.
- Nguồn Asana: help.asana.com đọc bằng Playwright không đăng nhập; add-on trả phí nên chưa xem được màn hình thật.
