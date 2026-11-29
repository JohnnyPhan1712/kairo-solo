# Quản lý chi phí theo Asana

- Nhánh: chưa tạo (mỗi giai đoạn một nhánh `feat/<giai-doan>`, một lần gộp `main`) · Bắt đầu grill: 2026-11-29 · Trạng thái: **đang chốt** (còn Q13a, Q13b; 2C grill riêng)
- Mục tiêu: theo dõi chi phí dự án kiểu Asana: field tiền trên việc cộng tổng, ghi giờ thực tế (Time tracking), sau đó ngân sách dự án Budget vs Actual.
- Không làm: sổ khoản chi riêng (Asana không có), chi tiêu cá nhân, quy đổi tỷ giá, trình tạo biểu đồ, field Timer cho người dùng tự tạo, format Duration cho Number, nới Estimate quá 24 giờ.

## Khảo sát Asana (2026-11-29, help.asana.com, forum, không đăng nhập)
- Asana không có "khoản chi"; chi phí là số dẫn xuất: field tiền tự nhập cộng lại, hoặc giờ × đơn giá (add-on).
- Field tiền: Number format Currency/Number/Percentage/Custom label, `precision` 0–6, mỗi field một `currency_code`. Chân cột List Sum/Average/Min/Max/Count/None. Từ 6/2025 field số tự cộng subtask lên cha (tắt được theo cột), nhiều người chê cộng trùng.
- Private field (Enterprise): chỉ người được thêm đích danh mới thấy; field có vai trò Admin/Editor/User. Khóa sửa giá trị field theo project (Enterprise).
- Time tracking (Advanced+): menu Field types có mục **Time tracking** thêm cặp Estimated time + Actual time (hệ thống, không tự chọn kiểu duration); timer chỉ chạy trên Actual time; mỗi lần ghi là một entry; Estimated time nhập tay, không giới hạn trên. Can edit ghi được giờ; sửa, xóa được giờ của người khác (2023), không ghi lịch sử; không ghi hộ người khác.
- Timesheets & Budgets (add-on 11/2025): budget kiểu time hoặc cost, đơn giá theo người theo project, chỉ project admin xem tiền; billable chọn trên từng entry; duyệt Draft → Submitted → Approved/Rejected, đã nộp thì khóa.
- Dashboard: chart tùy chỉnh (≤ 20), trục Y Count/Sum/Average field số, chart Number cho tổng; Estimated và Actual không gộp chung một chart, tổng quy theo ngày 24h; chê: tổng lệch với List, bộ lọc bỏ sót subtask.
- Workload (Advanced+): mỗi người một hàng, effort từ field số (thường Estimated time) chia đều start → due, sức chứa theo tuần, kéo để đổi người/ngày; ngày nghỉ không trừ vào sức chứa; Actual time không hiện.

## Quyết định đã chốt (chuyển vào `nghiep-vu/` khi làm từng giai đoạn)
| # | Quyết định |
|---|---|
| Q1 | Chi phí theo kiểu Asana (field tiền + Time tracking + ngân sách), không làm sổ khoản chi. |
| Q2 | Field tiền: mọi thành viên thấy, sửa theo `edit_access`. Thêm công tắc **Riêng tư** trên field: bật thì chỉ owner + người trong Field access (`owner`/`selected`, không chọn được `all`) thấy và sửa; người khác không thấy ở đâu cả (cột, panel, lọc/sắp xếp/nhóm, chân cột, Dashboard, CSV, MCP, tìm kiếm, nhân bản, template, lịch sử). Không có "chỉ xem" trong nhóm riêng tư. Ngân sách, đơn giá, chi phí: chỉ owner. |
| Q3 | Mỗi field Currency một loại tiền (VND/USD/EUR, mặc định VND), không quy đổi. |
| Q5 | Giai đoạn: 2A → 2A-2 → 2B → 2B-2 → 2C. |
| Q6 | Format field Number: Number/Currency/Percent/Custom label, 0–6 chữ số thập phân; field cũ = Number 0 chữ số. |
| Q7 | Chân cột List: mặc định Sum, đổi Average/Min/Max/Count/None; chân bảng và cuối mỗi nhóm; lưu theo view; mọi field số, Estimate, Story points. |
| Q8 | Không cộng subtask lên cha trên List (subtask Kairo luôn cùng dự án và là hàng riêng, BR04). Ô hiện giá trị riêng; chân cột cộng mọi hàng, mỗi việc một lần; panel việc cha có dòng mờ "Việc con: +X". Áp cho tiền và giờ. |
| Q9a | Bật **Time tracking** ở nút + cạnh cột cuối List dự án → cột Estimated time, Actual time; tắt thì ẩn cột, giữ dữ liệu. Không có kiểu field Timer tự tạo. |
| Q9b | Estimate thành **một giá trị chung** của việc (đổi BR30): thành viên dự án thấy, người phụ trách thấy ở My tasks, Planner. Cột Estimated time có Field access như field tùy chỉnh (mặc định ai sửa được việc thì sửa được; `owner`; `selected`). Bị khóa thì ô Estimate chỉ đọc (tooltip "Owner đã khóa ước tính"), kéo thả và khối giờ vẫn bình thường. Việc ngoài dự án: người phụ trách tự sửa. Đổi Estimate ghi lịch sử. |
| Q9c | Giữ 5–1440 phút (BR30). Quá 24 giờ báo lỗi kèm gợi ý tách thành việc con. |
| Q9d | Actual time và timer có ở **mọi việc** (cả việc cá nhân); công tắc dự án chỉ quyết định hiện cột. |
| Q10 | Mỗi người chạy một timer; chạy việc khác thì timer cũ tự dừng và ghi; giờ bắt đầu lưu ở server; chỉ báo trên thanh trên cùng để dừng nhanh. |
| Q11 | Ghi giờ: editor, owner ghi giờ của mình; viewer chỉ xem. Người ghi sửa, xóa lần ghi của mình; owner sửa, xóa mọi lần ghi; sửa, xóa giờ người khác ghi vào lịch sử. Không ghi hộ người khác. |
| Q12 | Khối giờ đã qua **không tự tính**. Xác nhận một chạm: popup bắt đầu ngày (BR69) có nhóm "Khối giờ hôm qua" tick sẵn, sửa được thời lượng, [Ghi giờ]; khối đang diễn ra có nút ▶ Bắt đầu timer; khối đã có timer chạy trùng thì không gợi ý. |
| Q14 | Nhập giờ tay: thời lượng + ngày (mặc định hôm nay), không ghi chú; timer lưu thêm giờ bắt đầu, kết thúc. Billable để 2C. |

## Chưa chốt (người dùng quyết định lần sau)
- **Q13a, Dashboard dự án.** Kairo hiện cố định (BR38: 4 thẻ, burn-up, bảng đóng góp, mốc; không dùng field tùy chỉnh trừ Story points). Đề xuất: giữ cố định, không làm trình tạo chart; nới BR38 thêm (1) thẻ tổng mỗi field Currency, đúng định dạng tiền, tôn trọng Riêng tư (2A); (2) khi bật Time tracking, thẻ Estimated vs Actual bằng giờ thập phân kèm % vượt/dư (2B); (3) bảng đóng góp thêm cột Estimated, Actual theo người (2B). Cách cộng giống chân cột List để không lệch.
- **Q13b, Workload nhóm.** Kairo chỉ có workload cá nhân ở Planner (Planned/Available theo `WorkingHour`, trừ ngày nghỉ `AwayRange`, Over capacity) và MCP `get_workload`. Đề xuất: không thuộc quản lý chi phí; ghi thành ý tưởng riêng, grill sau 2B (khi Estimate đã dùng chung). Lợi thế của Kairo: ngày nghỉ đã trừ vào sức chứa (Asana bị chê điểm này).
- **2C, ngân sách dự án:** grill riêng sau 2B. Câu cần hỏi: budget kiểu giờ hay tiền; đơn giá theo người theo dự án; Estimate cost = Estimate × đơn giá có cần giữ mốc ước tính ban đầu (Q9b cho phép ghi đè); billable trên từng lần ghi; có duyệt timesheet, khóa giờ không; chi phí ngoài nhân công (field Currency) cộng vào Actual không.

## Các bước (phác thảo, chi tiết khi duyệt)
- [ ] 2A. Field tiền và tổng
  - Bối cảnh: field Number hiện là số trơn trong `tasks.field_values` (JSON), kiểm `is_numeric` (`TaskService` ~493–517); chưa có tổng chân cột.
  - File: `FieldService`, `Field` (thêm format, precision, currency), migration `fields`, `shared/list-cells`, `shared/task-view`, `tasks/view-options.js`, view config, CSV, MCP, `nghiep-vu/to-chuc-viec.md`.
  - Xong khi: tạo field Currency VND hiện "1.500.000 ₫"; chân bảng và cuối nhóm Sum đúng (gồm việc con, mỗi việc một lần); đổi Average/... lưu theo view; test PHPUnit + E2E List.
- [ ] 2A-2. Field riêng tư
  - Bối cảnh: `edit_access` `all|owner|selected` + `editor_ids` (`Field::editableBy`); chưa có ẩn field dự án.
  - File: `Field`, mọi nơi đọc `field_values` (List, Board, Gantt, panel, lọc/sắp xếp/nhóm, chân cột, Dashboard, CSV, MCP, tìm kiếm, nhân bản, template, lịch sử).
  - Xong khi: test cho từng lối đọc: người ngoài nhóm không nhận được giá trị; `security-reviewer` đạt.
- [ ] 2B. Time tracking
  - Bối cảnh: `tasks.estimate_minutes` riêng người phụ trách (BR30), dùng cho Planner (BR26), độ dài khối giờ (`PlannerService` ~52), MCP workload; chưa có giờ thực tế (`lap-ke-hoach.md`: "không bấm giờ").
  - File: migration `time_entries` (task, user, minutes, date, started_at, ended_at), cài đặt Time tracking và quyền Estimate của dự án, `TaskPresenter`, `PlannerService`, panel việc, List, thanh trên cùng (timer), lịch sử, MCP, `nghiep-vu/lap-ke-hoach.md`, `viec.md`.
  - Xong khi: bật Time tracking hiện 2 cột; owner đặt Estimate, người được giao thấy ở My tasks; khóa thì chỉ đọc; timer chạy qua tải lại trang, chạy việc khác tự dừng việc cũ; quyền Q11 có test.
- [ ] 2B-2. Ghi giờ từ khối giờ (Q12)
  - File: `DayReviewService`, `planner/partials/day-review`, `modules/day-review.js`, khối giờ trong Planner.
  - Xong khi: popup gợi ý khối hôm qua, ghi đúng giờ; khối trùng timer không gợi ý; BR28 không vỡ.
- [ ] 2C. Ngân sách (grill trước).

## Rủi ro
- Lộ giá trị field riêng tư ở một lối đọc bị sót → liệt kê lối đọc bằng grep `field_values`, test từng lối.
- Đổi BR30 làm lệch Planner của người phụ trách (Planned dùng Estimate) → giữ nguyên cách tính, chỉ đổi người thấy và sửa.
- Cộng trùng tiền và giờ giữa việc cha, việc con → một hàm cộng dùng chung cho chân cột và Dashboard.
