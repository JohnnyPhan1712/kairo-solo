# Quản lý chi phí theo Asana — phần mở rộng còn lại (gác lại)

- Nhánh: chưa tạo · Bắt đầu grill: 2026-11-29 · Rà lại: 2026-12-06 · Trạng thái: **ý tưởng, gác lại** (phần lõi đã làm xong ở các đợt 2026-11-30 – 2026-12-02; chỉ giữ lại các mục chưa làm, không xếp vào kế hoạch tới khi người dùng nhắc)
- Mục tiêu: các phần nâng cao của quản lý chi phí, field tiền và nguồn lực chưa làm trong bản hiện tại.
- Không làm: sổ khoản chi riêng (Asana không có), chi tiêu cá nhân, quy đổi tỷ giá, field Timer tự tạo, định dạng Custom label cho Number (đã bỏ 2026-11-30), nới Estimate quá 24 giờ.

## Đã làm xong (đối chiếu 2026-12-06, đã gộp `main`)
Chi tiết hành vi và quyết định đã chuyển sang `docs/agent/nghiep-vu/`:
- [x] **2A (phần lõi) — Field Number định dạng & tổng nhóm:** định dạng Number / Percent / Currency (VND, USD, EUR, 0–6 số lẻ, None) và lọc Number (`04-to-chuc-viec.md`, BR04.04); dòng tổng cuối mỗi nhóm (Sum/Average/Min/Max/Count, có hoặc không tính việc con, lưu theo view — `07-thoi-gian-chi-phi.md`, BR07.01).
- [x] **2B — Time tracking, đồng hồ & Timesheets:** Estimate thành giá trị chung của việc có Field access (`06-lap-ke-hoach.md`, BR06.01); bật/tắt Time tracking theo dự án và riêng cho My tasks; ghi giờ tay kèm Billing, Description, General work on project; đồng hồ mỗi người 1 cái chạy qua máy chủ (thẻ dưới góc phải, tự dừng quá 12 giờ); Dashboard có Time by member, Hours per week, Time logged per day; trọn bộ Timesheets (My timesheet, Time review, duyệt/từ chối, Admin chỉ định Reviewer, Export CSV, nhắc định kỳ — đã giải quyết Q19; `07-thoi-gian-chi-phi.md`, BR07.01–BR07.02, BR07.05; `08-bao-cao.md`, BR08.01).
- [x] **2C (phần lõi) — Ngân sách & đơn giá:** Budget kiểu Costs hoặc Time chuyển qua lại giữ số riêng (Q17), Included time entries (All/Billable/Non-billable, thay Q18), đơn giá theo người theo dự án đổi tính lại cả giờ cũ (đã giải quyết Q29–Q31), xem ở Dashboard và Overview (chỉ Chủ dự án), cảnh báo Inbox 80%/100% (`07-thoi-gian-chi-phi.md`, BR07.03–BR07.04).
- [x] **2D (bản cấp dự án) — Tab Workload trong dự án:** lưới theo ngày (Days large/small, Weeks, Months), số đo Estimated time / Task count / Actual time / Cost, Compare Actual time, sức chứa từ Working hours (trừ nghỉ trưa, Out of office), hàng Unassigned, danh sách No date, ai xem được dự án đều xem (đã giải quyết Q23, Q26–Q28; `05-tien-do.md`, BR05.02).

## Các phần chưa làm (còn lại)

- [ ] **1. Field riêng tư (2A-2, Q2)**
  - Nội dung: thêm công tắc **Riêng tư** trên field dự án — khi bật, chỉ Chủ dự án và người trong Field access (`owner`/`selected`, không chọn được `all`) mới thấy và sửa; người khác không thấy ở bất kỳ đâu. Không có mức "chỉ xem" trong nhóm riêng tư.
  - Ràng buộc kỹ thuật đã ghi nhận:
    - Không dùng `Field::editableBy` làm quyền xem (sai khi dự án lưu trữ). Cần `Field::visibleTo` riêng; kiểm luôn vai trò Biên tập trở lên vì người bị hạ xuống Chỉ xem/Commenter vẫn có thể còn trong `editor_ids`.
    - Mọi lối đọc `field_values` phải lọc: List, Board, Gantt, panel việc, lọc/sắp xếp/nhóm, dòng tổng, Dashboard, CSV, MCP (`SearchTasksTool::whereField`, `KairoTool::fields`), tìm kiếm, nhân bản, mẫu dự án (`TemplateService::saveProject`), `MyTasksService::state`, `TaskPresenter::visibleFields`, History/Activity (`AuditService::row`, kể cả ảnh chụp `created`/`deleted` và dòng của chính field), `restoreValue`, và câu lỗi 422 không in tên field.
    - Save view: người không thấy field riêng tư bấm Save view không được làm mất cột đó trong `views.config` (máy chủ giữ lại cột của field người lưu không thấy).
  - Xong khi: test cho từng lối đọc đảm bảo người ngoài nhóm không nhận giá trị/tên field; `security-reviewer` đạt.

- [ ] **2. Ghi giờ từ khối giờ Planner & dừng đồng hồ khi hoàn thành (2B-2, Q12, Q25)**
  - Nội dung:
    - Khối giờ đã qua không tự tính thành Actual time; thêm xác nhận một chạm: popup bắt đầu ngày (`DayReviewService`, BR06.10) có nhóm **"Khối giờ hôm qua"** tick sẵn, sửa được thời lượng, bấm `[Ghi giờ]`; khối đã có timer chạy trùng thì không gợi ý.
    - Khối giờ đang diễn ra trên Planner/Schedule có nút `▶ Bắt đầu timer`.
    - Hoàn thành việc (`TaskService::complete`): tự dừng và ghi đồng hồ của người bấm (Undo gỡ cả hai); đồng hồ người khác vẫn chạy.
  - File: `DayReviewService`, `planner/partials/day-review`, `modules/day-review.js`, lưới/bảng Planner, `TaskService::complete`, `TimerService`.
  - Xong khi: popup gợi ý đúng khối hôm qua, không gợi ý khối trùng timer, không vỡ BR06.05; hoàn thành việc dừng đúng timer của người bấm và Undo khôi phục được.

- [ ] **3. Chi phí ngoài giờ làm trong Budget Cost (phần còn lại của 2C, Q20)**
  - Nội dung: trong Project settings › Time & budget (khi Budget là kiểu Costs), cho Chủ dự án chọn tối đa một field `Currency` làm **Other estimated costs** và một làm **Other actual costs** (cùng loại tiền với budget) để cộng thêm vào Estimated và Actual của Budget.
  - File: migration `project_budgets`, `BudgetService`, `BudgetController`, `projects/partials/settings`, `shared/dashboard-budget`.
  - Xong khi: tổng Budget Estimated/Actual cộng đúng phần field đã chọn (gồm việc con, không cộng trùng), giữ nguyên quyền chỉ Chủ dự án thấy.

- [ ] **4. Phần tổng & hiển thị mở rộng cho field tiền (phần còn lại của 2A, Q7/Q8/Q13a)**
  - Nội dung (chỉ làm nếu thấy cần):
    - Dòng tổng **chân toàn bảng** List (hiện mới có dòng tổng cuối mỗi nhóm).
    - Panel việc cha hiện dòng mờ `"Việc con: +X"` cho field tiền/giờ (Q8).
    - Dashboard dự án: thẻ tổng cho từng field `Currency` (tôn trọng Field riêng tư; hiện BR08.01 quy ước Dashboard không dùng custom field).
  - Lưu ý: nếu làm tổng chân bảng/Dashboard cho custom field, cần `loadDone(scope, true)` để không thiếu việc đã xong (mặc định chỉ nạp 50 việc xong đầu tiên) và cộng việc con không bị trùng.

- [ ] **5. Workload đa dự án & kéo thả trực tiếp (phần còn lại của 2D, Q22)**
  - Nội dung:
    - Mở rộng Workload cộng việc của mỗi người trên **mọi dự án mà người xem có quyền xem** (không gộp ẩn danh việc người xem không thấy; không tính việc cá nhân "Only me" của người khác). Hiện BR05.02 chỉ tính việc của dự án đang mở.
    - Cho kéo thả đổi người phụ trách / đổi ngày trực tiếp trên lưới Workload với người có quyền sửa (hiện chỉ xem).

## Câu hỏi chưa chốt còn lại
- **Q32:** Có cần công tắc bật/tắt `Story points` theo từng dự án không? (Hiện `Story points` là field hệ thống có sẵn ở mọi dự án, chỉ tự ẩn cột trên Dashboard khi chưa có việc nào nhập điểm.)

## Rủi ro
- Lộ tên hoặc giá trị field riêng tư ở một lối đọc bị sót → grep toàn bộ `field_values` trước khi triển khai, viết test phủ từng lối.
- Cộng trùng tiền/giờ giữa việc cha và việc con khi thêm chân bảng hoặc Other costs → dùng chung một hàm cộng thống nhất giữa List, Budget và Dashboard.
