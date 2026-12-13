# UX & MCP Polish (8 Workstreams)

- Nhánh: `feat/ux-mcp-polish` · Bắt đầu: 2026-12-13 · Trạng thái: đang làm bước 6/9
- Mục tiêu: Hoàn thành trọn vẹn 8 workstream nâng cấp trải nghiệm tổ chức việc, tài khoản, Gantt 2D drag, hiệu năng chuyển tab, Page editor kiểu Notion, hướng dẫn kết nối MCP, tool `read_link` đa phương thức và tool MCP cá nhân hóa field/view dự án.
- Không làm: Không đụng `D:\Workspace\Projects\task-management-website`, không push lên repo nhóm, không deploy lên server online.

## Các bước
- [x] 1. Shared `ViewService` + Canonical Section Reordering & Dual View-Scoped Section Hiding (`hiddenGroups` + nổi bật `hideEmpty`)
  - Bối cảnh: Tách `ViewService` khỏi `ViewController`, thêm `PUT /fields/{field}/options/order` kiểm `Field::version()` (409), kéo thả section thật ở List/Board/Gantt + fallback menu, thêm `views.config.hiddenGroups` và hiện nổi `Hide empty groups`.
  - File: `app/Services/ViewService.php`, `app/Http/Controllers/ViewController.php`, `app/Http/Controllers/FieldController.php`, `app/Services/FieldService.php`, `routes/modules/organize.php`, `resources/js/modules/organize.js`, `resources/js/tasks/*`, `resources/views/shared/*`, tests & `04-to-chuc-viec.md`.
  - Xong khi: PHPUnit (`ViewTabTest`, `ViewConfigRulesTest`, `SectionOptionTest`, `FieldTest`), Larastan, Pint, E2E section reorder/hide xanh.
- [x] 2. Self-Serve Registration Flip & Clean Removal of Admin Account Provisioning
  - Bối cảnh: Đổi mặc định `config('app.registration')` thành `true`, bỏ `POST /admin/users` + UI "Create user", gỡ sạch luồng `must_change_password` / `/first-password`, thêm migration drop cột và cập nhật `erd.dbml`.
  - File: `config/app.php`, `.env.example`, `deploy/env.production.example`, `app/Http/Controllers/Admin/UserController.php`, `resources/views/admin/users.blade.php`, xóa `FirstPasswordController`, `EnsurePasswordChanged`, `auth/first-password.blade.php`, `mail/account.blade.php` (nếu không còn dùng), `bootstrap/app.php`, `routes/auth.php`, `routes/modules/admin.php`, migration, `docs/agent/erd.dbml`, tests & `01-tai-khoan.md`, `16-quan-tri.md`.
  - Xong khi: `ErdSyncTest`, `RouteAccessTest`, `Auth/*`, `Admin/*` xanh.
- [x] 3. Gantt Vertical Bar Drag-and-Drop (2D Bar Interaction)
  - Bối cảnh: Kéo thả dọc trực tiếp thanh việc (và mốc hình thoi) trên biểu đồ Gantt để đổi thứ tự (Custom order) và đổi section/nhóm, giữ mượt kéo ngang đổi ngày, resize mép, nối phụ thuộc, 1 toast Undo, không gây bão PATCH giữa lúc kéo.
  - File: `resources/views/shared/timeline.blade.php`, `resources/js/tasks/view-timeline.js`, `resources/js/tasks/view.js`, `resources/css/app.css`, `05-tien-do.md`, E2E test.
  - Xong khi: Kéo dọc + kéo ngang + resize + dependency mượt, E2E xanh.
- [x] 4. Tab-Switch Responsiveness Optimization (My tasks & Project)
  - Bối cảnh: Viết benchmark Playwright có thể tái lập (100+ việc, việc con, custom field, page), so sánh (a) `x-if` lazy mount + phục hồi scroll vs (b) lazy keep-alive (`visited`) + reactivity-gated getters + `content-visibility: hidden`, chọn phương án đo tốt hơn đạt p95 < 50 ms.
  - File: `resources/views/shared/task-view.blade.php`, `resources/js/tasks/*`, `resources/css/app.css`, benchmark script & E2E assertion.
  - Xong khi: p95 < 50 ms, giữ vị trí cuộn, không hỏng desktop parity/mobile/axe.
- [x] 5. Notion-Style Page Editor Tables & Editor UX/Logic Audit
  - Bối cảnh: Bật resize cột bảng trong `tiptap.js`, `.tableWrapper` cuộn ngang, padding rộng, wrap URL/email đẹp, thêm nút `+` theo cạnh thêm hàng/cột và menu ngữ cảnh hàng/cột; rà soát và sửa lỗi logic/UX thực tế trên Page editor, ghi nhận đề xuất tính năng Notion mới cho báo cáo cuối.
  - File: `resources/js/tiptap.js`, `resources/js/editor.js`, `resources/css/app.css`, `resources/views/shared/*`, `resources/views/documents/page.blade.php`, `app/Support/PageMarkdown.php`, `10-tai-lieu.md`, tests & E2E.
  - Xong khi: colwidth bền vững qua reload/read-only/PDF/Markdown, nút inline `+`/menu hoạt động, E2E & PHPUnit xanh.
- [ ] 6. Compact Always-Visible MCP Quick-Connect Guide (`Settings › Integrations`)
  - Bối cảnh: Luôn hiện thẻ hướng dẫn kết nối nhanh MCP gọn gàng trong `resources/views/account/apps.blade.php` bất kể đã có ứng dụng ủy quyền hay chưa, copy URL `/mcp` 1 chạm + lệnh cấu hình ngắn cho Claude.ai, Claude Code CLI và local MCP client.
  - File: `resources/views/account/apps.blade.php`, `ConnectedAppsTest`, `14-mcp.md`.
  - Xong khi: Hiển thị gọn, sáng/tối & mobile đẹp, test xanh.
- [ ] 7. MCP `read_link` Tool (Zero-Discovery, Token-Budgeted Multimodal Context)
  - Bối cảnh: Tạo `App\Mcp\Tools\ReadLinkTool` nhận URL nội bộ Kairo (task/page), chống SSRF/IDOR tuyệt đối (Policy container + `AttachmentPolicy::view` từng ảnh), đo thực nghiệm GD downsampling (WebP vs JPEG, 1024/1280/1568, q 75–85) trên ảnh chụp Kairo thật, giữ khung chống prompt injection BR14.09.
  - File: `app/Mcp/Tools/ReadLinkTool.php`, `app/Mcp/Servers/KairoServer.php`, `app/Support/*` (nếu tách helper), tests & `14-mcp.md`.
  - Xong khi: Benchmark hoàn tất, chống SSRF/IDOR/GD test xanh.
- [ ] 8. MCP Project Personalization Tools (Custom Fields & Views)
  - Bối cảnh: Đăng ký tool MCP quản lý custom field (6 kiểu, option, format, reorder) và view dự án (tạo, đổi tên, lọc/sort/group/`hideEmpty`/`hiddenGroups`, bật tắt cột) qua `FieldService` và `ViewService`; mở rộng `get_project` trả tóm tắt tab đầy đủ; kiểm `KairoServer::$defaultPaginationLength`.
  - File: `app/Mcp/Tools/*`, `app/Mcp/Tools/GetProjectTool.php`, `app/Mcp/Servers/KairoServer.php`, tests & `14-mcp.md`.
  - Xong khi: PHPUnit MCP tests xanh, pagination bao trọn mọi tool trong 1 trang.
- [ ] 9. Kiểm thử toàn diện, tự rà soát (interrogate, blast-radius, security), kiểm UI Light/Dark Desktop/Mobile, gộp `main` & push `origin`
  - Bối cảnh: Chạy Pint, Larastan, toàn bộ PHPUnit, `npm run build`, toàn bộ Playwright E2E, `php tools/danh-so.php --check`, kiểm UI trực quan, gộp `main`, xóa file kế hoạch, cập nhật `tien-trinh.md`, push `origin` và kiểm tra trạng thái CI.
  - Xong khi: 0 lỗi ở mọi công cụ và CI đã được kiểm tra sau push.

## Rủi ro
- Thay đổi cấu trúc view/Alpine cho tối ưu chuyển tab có thể ảnh hưởng khởi tạo `$refs.tl`/`$refs.cal`, `mobile.spec.js` hoặc axe: kiểm kỹ bằng E2E đầy đủ và so sánh thực nghiệm.
- Migration xóa `users.must_change_password` đòi hỏi cập nhật `erd.dbml` khớp 100% và tránh đụng `migrate:fresh` trên DB dev (chỉ dùng `php artisan migrate` nếu cần cho dev, còn test dùng DB test).
- `document.spec.js` từng ghi nhận có thể nhạy trên Windows ở test Version History; cần chạy kỹ và kiểm tra nguyên nhân nếu tái diễn.
