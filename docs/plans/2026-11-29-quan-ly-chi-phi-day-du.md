# Quản lý chi phí theo Asana (bản đầy đủ, gác lại)

- Nhánh: chưa tạo (mỗi giai đoạn một nhánh `feat/<giai-doan>`, một lần gộp `main`) · Bắt đầu grill: 2026-11-29 · Trạng thái: **ý tưởng, gác lại** 2026-11-29 (bản gọn đã làm xong 2026-11-30, `docs/nghiep-vu/07-thoi-gian-chi-phi.md`; không xếp vào kế hoạch tới khi người dùng nhắc; Q19, Q23, Q28–Q32 chưa trả lời)
- Mục tiêu: theo dõi chi phí dự án kiểu Asana: field tiền trên việc cộng tổng, ghi giờ thực tế (Time tracking), sau đó ngân sách dự án Budget vs Actual.
- Không làm: sổ khoản chi riêng (Asana không có), chi tiêu cá nhân, quy đổi tỷ giá, field Timer cho người dùng tự tạo, format Duration cho Number, nới Estimate quá 24 giờ.

## Khảo sát Asana (2026-11-29, help.asana.com, forum, không đăng nhập)
- Asana không có "khoản chi"; chi phí là số dẫn xuất: field tiền tự nhập cộng lại, hoặc giờ × đơn giá (add-on).
- Field tiền: Number format Currency/Number/Percentage/Custom label, `precision` 0–6, mỗi field một `currency_code`. Chân cột List Sum/Average/Min/Max/Count/None. Từ 6/2025 field số tự cộng subtask lên cha (tắt được theo cột), nhiều người chê cộng trùng.
- Private field (Enterprise): chỉ người được thêm đích danh mới thấy; field có vai trò Admin/Editor/User. Khóa sửa giá trị field theo project (Enterprise).
- Time tracking (Advanced+): menu Field types có mục **Time tracking** thêm cặp Estimated time + Actual time (hệ thống, không tự chọn kiểu duration); timer chỉ chạy trên Actual time; mỗi lần ghi là một entry; Estimated time nhập tay, không giới hạn trên. Can edit ghi được giờ; sửa, xóa được giờ của người khác (2023), không ghi lịch sử; không ghi hộ người khác.
- Timesheets & Budgets (add-on 11/2025): budget kiểu time hoặc cost, đơn giá theo người theo project, chỉ project admin xem tiền; billable chọn trên từng entry; duyệt Draft → Submitted → Approved/Rejected, đã nộp thì khóa.
- Dashboard: chart tùy chỉnh (≤ 20), trục Y Count/Sum/Average field số, chart Number cho tổng; Estimated và Actual không gộp chung một chart, tổng quy theo ngày 24h; chê: tổng lệch với List, bộ lọc bỏ sót subtask.
- Workload (Advanced+): mỗi người một hàng, effort từ field số (thường Estimated time) chia đều start → due, sức chứa theo tuần, kéo để đổi người/ngày; ngày nghỉ không trừ vào sức chứa; Actual time không hiện.
- Bổ sung 2026-11-29 (kết quả tìm kiếm, API, forum; bài help.asana.com không đọc được thân bài): Dashboard của Asana không có số liệu budget (forum còn đang xin); chart không cộng giá trị subtask. Budget gồm 3 số `estimate` (Estimated time × đơn giá), `actual` (giờ ghi × đơn giá), `total` (mục tiêu tự đặt, giữ riêng cho kiểu time và cost); mở từ menu tên dự án hoặc thanh budget ở Overview; cảnh báo theo % so với estimate hoặc total; đơn giá theo người theo dự án, 2 số lẻ. Không thấy nêu: đơn giá mặc định, đổi đơn giá có tính lại quá khứ không, chi phí từ field. Workload cấp dự án: tab thêm bằng nút +, việc phải có người, hạn; hàng Unassigned riêng; vượt sức chứa tuần thì vạch đỏ; người xem chỉ thấy việc mình có quyền xem.

## Quyết định đã chốt (chuyển vào `nghiep-vu/` khi làm từng giai đoạn)
| # | Quyết định |
|---|---|
| Q1 | Chi phí theo kiểu Asana (field tiền + Time tracking + ngân sách), không làm sổ khoản chi. |
| Q2 | Field tiền: mọi thành viên thấy, sửa theo `edit_access`. Thêm công tắc **Riêng tư** trên field: bật thì chỉ owner + người trong Field access (`owner`/`selected`, không chọn được `all`) thấy và sửa; người khác không thấy ở đâu cả (cột, panel, lọc/sắp xếp/nhóm, chân cột, Dashboard, CSV, MCP, tìm kiếm, nhân bản, template, lịch sử). Không có "chỉ xem" trong nhóm riêng tư. Ngân sách, đơn giá, chi phí: chỉ owner. |
| Q3 | Mỗi field Currency một loại tiền (VND/USD/EUR, mặc định VND), không quy đổi. |
| Q5 | Giai đoạn: 2A → 2A-2 → 2B → 2B-2 → 2C → 2D. |
| Q6 | Format field Number: Number/Currency/Percent/Custom label, 0–6 chữ số thập phân; field cũ = Number 0 chữ số. |
| Q7 | Chân cột List: mặc định Sum, đổi Average/Min/Max/Count/None; chân bảng và cuối mỗi nhóm; lưu theo view; mọi field số, Estimate, Story points. |
| Q8 | Không cộng subtask lên cha trên List (subtask Kairo luôn cùng dự án và là hàng riêng, BR02.09). Ô hiện giá trị riêng; chân cột cộng mọi hàng, mỗi việc một lần; panel việc cha có dòng mờ "Việc con: +X". Áp cho tiền và giờ. |
| Q9a | Bật **Time tracking** ở nút + cạnh cột cuối List dự án → cột Estimated time, Actual time; tắt thì ẩn cột, giữ dữ liệu. Không có kiểu field Timer tự tạo. |
| Q9b | Estimate thành **một giá trị chung** của việc (đổi BR06.01): thành viên dự án thấy, người phụ trách thấy ở My tasks, Planner. Cột Estimated time có Field access như field tùy chỉnh (mặc định ai sửa được việc thì sửa được; `owner`; `selected`). Bị khóa thì ô Estimate chỉ đọc (tooltip "Owner đã khóa ước tính"), kéo thả và khối giờ vẫn bình thường. Việc ngoài dự án: người phụ trách tự sửa. Đổi Estimate ghi lịch sử. |
| Q9c | Giữ 5–1440 phút (BR06.01). Quá 24 giờ báo lỗi kèm gợi ý tách thành việc con. |
| Q9d | Actual time và timer có ở **mọi việc** (cả việc cá nhân); công tắc dự án chỉ quyết định hiện cột. |
| Q10 | Mỗi người chạy một timer; chạy việc khác thì timer cũ tự dừng và ghi; giờ bắt đầu lưu ở server; chỉ báo trên thanh trên cùng để dừng nhanh. |
| Q11 | Ghi giờ: editor, owner ghi giờ của mình; viewer chỉ xem. Người ghi sửa, xóa lần ghi của mình; owner sửa, xóa mọi lần ghi; sửa, xóa giờ người khác ghi vào lịch sử. Không ghi hộ người khác. |
| Q12 | Khối giờ đã qua **không tự tính**. Xác nhận một chạm: popup bắt đầu ngày (BR06.10) có nhóm "Khối giờ hôm qua" tick sẵn, sửa được thời lượng, [Ghi giờ]; khối đang diễn ra có nút ▶ Bắt đầu timer; khối đã có timer chạy trùng thì không gợi ý. |
| Q15 | Timer chạy quá 8 giờ: khi bấm dừng hiện hộp sửa thời lượng trước khi ghi; tự dừng vì chạy việc khác thì ghi luôn, toast có Edit. Một lần ghi tối đa 24 giờ. |
| Q16 | Chốt hết mọi giai đoạn (kể cả 2C, Workload) trước, rồi agent làm liền một mạch: mỗi giai đoạn một nhánh, test, review, trình duyệt sạch lỗi mới gộp `main`, push; tự chia phiên. Không deploy. |
| Q22 | Workload (2D) theo Asana: cộng việc của mỗi người ở **mọi dự án mà người xem có quyền xem**, không gộp ẩn danh việc người xem không thấy (hai người xem có thể thấy hai mức tải khác nhau; chấp nhận sót quá tải). Không tính việc cá nhân "Only me" của người khác. |
| Q13a | Dashboard giữ cố định, không trình tạo chart. 2A: một thẻ tổng mỗi field Currency (tôn trọng Riêng tư). 2B: thẻ Estimated vs Actual kèm % vượt/dư, bảng đóng góp thêm 2 cột giờ theo người. Số tiền, giờ cộng cả việc con (khớp chân cột List); số cũ giữ nguyên (BR08.01). |
| Q17 | Ngân sách như Asana: mỗi dự án chọn Time hoặc Cost, ba số Estimate, Actual, Total; mỗi kiểu giữ Total riêng. Total là mốc so sánh, không lưu ước tính ban đầu; không lặp theo tháng. |
| Q18 | Bỏ billable. |
| Q20 | Budget Cost: owner chọn tối đa một field Currency cho Other estimated costs và một cho Other actual costs, cùng loại tiền với budget. |
| Q21 | Cài ở Project settings › Budget; xem ở thẻ trên đầu Dashboard, chỉ owner thấy. Cảnh báo Inbox owner khi Actual đạt X% Total (mặc định 80%) và 100%; không email. |
| Q24 | Estimate cũ giữ và hiện cho thành viên dự án (lịch sử việc vốn đã hiện). |
| Q25 | Hoàn thành việc: timer của người bấm tự dừng và ghi, Undo gỡ cả hai; timer người khác vẫn chạy. Việc đã xong vẫn ghi giờ được. Mốc không có giờ. |
| Q26 | Workload chia giờ như Asana: chia đều trên các ngày thứ Hai–Sáu từ bắt đầu tới hạn, chỉ rơi vào cuối tuần khi khoảng chỉ có cuối tuần; không có ngày bắt đầu thì dồn vào ngày hạn. Chỉ việc chưa xong; việc con tính theo người phụ trách của nó. |
| Q27 | Việc chưa giao: hàng Unassigned dưới cùng, không sức chứa. Việc chưa có hạn: dòng "n tasks without a due date" mở danh sách. Hai phần này chỉ tính việc của dự án đang mở. |
| Q14 | Nhập giờ tay: thời lượng + ngày (mặc định hôm nay), không ghi chú; timer lưu thêm giờ bắt đầu, kết thúc. Billable để 2C. |

## Chưa chốt (người dùng quyết định lần sau)
- Đang chờ trả lời vòng cuối (2026-11-29): Q19 timesheet, Q23 effort và sức chứa Workload, Q28 quyền Workload, Q29–Q31 đơn giá, Q32 Story points bật theo dự án.

## Ràng buộc tìm thấy trong code (2026-11-29, dùng khi viết bước chi tiết)
- Dự án: `taskView.tasks` chỉ có việc cấp trên, việc con nằm riêng trong `st.items` → chân cột phải cộng thêm việc con (Q8); Dashboard (BR08.01) hiện không đếm việc con.
- Việc đã xong chỉ nạp 50 việc mỗi trang (`doneNext`) → chân cột phải `loadDone(scope, true)` như Dashboard, không thì tổng thiếu.
- `editableBy` không dùng làm quyền xem: nó sai khi dự án lưu trữ. Cần `Field::visibleTo` riêng; người bị hạ xuống Chỉ xem (`changeRole`) hiện vẫn còn trong `editor_ids`, nên `visibleTo` phải đòi vai trò Biên tập trở lên.
- Lối lộ field riêng tư dễ sót: câu lỗi 422 in tên field (`TaskService` 156, 503); History và Activity (`AuditService::row`, kể cả ảnh chụp `created`, `deleted` và dòng của chính field); `restoreValue`; `SearchTasksTool::whereField`; `KairoTool::fields`; `MyTasksService::state` (`fields`); `TaskPresenter::visibleFields`; `CsvService::export` (cột); `TemplateService::saveProject` (mọi thành viên, kể cả Chỉ xem, lưu được mẫu).
- Lưu view: người không thấy field riêng tư bấm Save view sẽ làm mất cột đó trong `views.config` → máy chủ giữ lại cột của field người lưu không thấy.
- Estimate bị xóa ở `TaskService::assign`, `Task::booted` (restoring), `MembershipService::unassign`; CSV và Print bỏ Estimate (BR13.13). Q9b đổi cả bốn chỗ. Estimate cũ của mọi người sẽ hiện với thành viên dự án.
- Một timer mỗi người: cột sinh + khóa duy nhất như `project_members.owner_flag`.
- Mã tiếp theo: BR07.01, UC07.01. Action nhật ký mới phải thêm vào `AuditLog::ACTIONS`; `AuditLog` không sửa được.

## Các bước (phác thảo, chi tiết khi duyệt)
- [ ] 2A. Field tiền và tổng
  - Bối cảnh: field Number hiện là số trơn trong `tasks.field_values` (JSON), kiểm `is_numeric` (`TaskService` ~493–517); chưa có tổng chân cột.
  - File: `FieldService`, `Field` (thêm format, precision, currency), migration `fields`, `shared/list-cells`, `shared/task-view`, `tasks/view-options.js`, view config, CSV, MCP, `nghiep-vu/04-to-chuc-viec.md`.
  - Xong khi: tạo field Currency VND hiện "1.500.000 ₫"; chân bảng và cuối nhóm Sum đúng (gồm việc con, mỗi việc một lần); đổi Average/... lưu theo view; test PHPUnit + E2E List.
- [ ] 2A-2. Field riêng tư
  - Bối cảnh: `edit_access` `all|owner|selected` + `editor_ids` (`Field::editableBy`); chưa có ẩn field dự án.
  - File: `Field`, mọi nơi đọc `field_values` (List, Board, Gantt, panel, lọc/sắp xếp/nhóm, chân cột, Dashboard, CSV, MCP, tìm kiếm, nhân bản, template, lịch sử).
  - Xong khi: test cho từng lối đọc: người ngoài nhóm không nhận được giá trị; `security-reviewer` đạt.
- [ ] 2B. Time tracking
  - Bối cảnh: `tasks.estimate_minutes` riêng người phụ trách (BR06.01), dùng cho Planner (BR06.06), độ dài khối giờ (`PlannerService` ~52), MCP workload; chưa có giờ thực tế (`06-lap-ke-hoach.md`: "không bấm giờ").
  - File: migration `time_entries` (task, user, minutes, date, started_at, ended_at), cài đặt Time tracking và quyền Estimate của dự án, `TaskPresenter`, `PlannerService`, panel việc, List, thanh trên cùng (timer), lịch sử, MCP, `nghiep-vu/06-lap-ke-hoach.md`, `02-viec.md`.
  - Xong khi: bật Time tracking hiện 2 cột; owner đặt Estimate, người được giao thấy ở My tasks; khóa thì chỉ đọc; timer chạy qua tải lại trang, chạy việc khác tự dừng việc cũ; quyền Q11 có test.
- [ ] 2B-2. Ghi giờ từ khối giờ (Q12)
  - File: `DayReviewService`, `planner/partials/day-review`, `modules/day-review.js`, khối giờ trong Planner.
  - Xong khi: popup gợi ý khối hôm qua, ghi đúng giờ; khối trùng timer không gợi ý; BR06.05 không vỡ.
- [ ] 2C. Ngân sách (đang grill).
- [ ] 2D. Workload nhóm (đang grill).

## Rủi ro
- Lộ giá trị field riêng tư ở một lối đọc bị sót → liệt kê lối đọc bằng grep `field_values`, test từng lối.
- Đổi BR06.01 làm lệch Planner của người phụ trách (Planned dùng Estimate) → giữ nguyên cách tính, chỉ đổi người thấy và sửa.
- Cộng trùng tiền và giờ giữa việc cha, việc con → một hàm cộng dùng chung cho chân cột và Dashboard.
