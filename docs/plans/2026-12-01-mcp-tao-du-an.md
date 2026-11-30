# MCP tạo dự án trọn gói: đi qua Project Template như Asana

- Nhánh: `feat/template-time-tracking` · Ghi: 2026-12-01 · Trạng thái: **đang chốt** (grill xong 2026-12-01, chờ người dùng duyệt)
- Mục tiêu: một prompt cho agent tạo dự án có đủ section, việc, việc con, mốc, phụ thuộc (Gantt), custom field và Time tracking. Không thêm tool MCP; field và Time tracking đi qua Project Template như Asana.
- Không làm: tool tạo, sửa field; `time_tracking`, Budget, đơn giá, mô tả, tab trong `update_project`; prompt `plan_project`; lưu Budget, đơn giá trong mẫu (Asana cũng không có).

## Nhu cầu (2026-12-01)
Một prompt: tạo dự án, lên kế hoạch việc cụ thể, xếp Gantt, thêm custom field hợp dự án, bật budget. Bản phân tích của Antigravity đã đối chiếu code, đúng:
- MCP làm được ngay: `create_project` (trống hoặc `template_id`), `update_project` (`add_sections`, `due_date`, `work_days`, `dependency_shift`, thành viên có `confirm_token`), `create_tasks` (việc con, mốc, `start`, `due`, `estimate`, `assignee_id`, section, `field_values`), `update_tasks` (`blocked_by`), `create_page`.
- Chưa có tool: tạo field (`FieldService`), bật Time tracking (`ProjectService::update` nhận được, `UpdateProjectTool::SETTINGS` chưa mở), Budget và đơn giá (`BudgetService::update`), mô tả dự án, tab.

## Asana (2026-12-01)
- MCP V2: `create_project` tạo kèm section và việc; `create_tasks`, `update_tasks` điền custom field; **không tạo field, không Budget**. Asana khuyên dùng Project Template.
- Mẫu giữ field Estimated time, Actual time (Time tracking theo mẫu); Budget, đơn giá không lưu trong mẫu (người dùng đang xin).

## Quyết định (grill 2026-12-01)
1. Không thêm tool MCP; y như Asana, field lấy từ Project Template người dùng tạo trên web.
2. Không thêm prompt `plan_project`.
3. Project Template lưu cờ Time tracking; tạo từ mẫu (web và MCP) bật theo mẫu. Budget, đơn giá vẫn đặt tay trên web.

## Cách dùng sau khi xong (không cần code thêm)
Tạo sẵn mẫu trên web (custom field, tab, Time tracking) → prompt agent: `list_projects` lấy `template_id` → `create_project(template_id, start_date)` → `get_project` lấy id field, option → `update_project add_sections` → `create_tasks` (kèm `field_values`, `estimate`) → `update_tasks blocked_by` → `create_page` dự toán giờ, budget → người dùng nhập Budget ở Project settings › Time & budget.

## Các bước
- [ ] 1. Mẫu lưu Time tracking
  - `TemplateService::saveProject` ghi `time_tracking` vào cấu hình mẫu; `apply` bật theo mẫu (mẫu cũ không có khóa thì tắt như nay). `ProjectService::create` giữ luật dự án trống.
  - File: `app/Services/TemplateService.php`, test mẫu dự án.
  - Xong khi: PHPUnit lưu mẫu có Time tracking rồi tạo dự án (web và `create_project`) thấy bật; mẫu cũ vẫn tắt.
- [ ] 2. Tài liệu: BR19 hoặc BR112 ở `nghiep-vu/du-an.md` (mẫu giữ Time tracking), dòng quyết định ở `nghiep-vu/mcp.md` (không thêm tool, đi qua mẫu như Asana).
- [ ] 3. Kiểm: PHPUnit, Pint, Larastan; `php-reviewer`; gộp `main`, push.
