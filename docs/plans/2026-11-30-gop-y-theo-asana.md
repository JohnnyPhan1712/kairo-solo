# Góp ý sau kế hoạch Asana (7 mục)

- Nhánh: mỗi bước một nhánh ghi ở bước đó, xong thì gộp `main`, push · Bắt đầu: 2026-11-30 · Trạng thái: **xong 2026-11-30, đã gộp `main`, chưa deploy**
- Mục tiêu: làm 7 góp ý người dùng gửi trong `docs/notes/2026-11-30-gop-y-sau-ke-hoach-asana.docx` (kèm ảnh), theo thứ tự mục 4 của file đó.
- Không làm: Slack, approvals, Connected goals, portfolios, team, AI tạo mẫu, gợi ý theo vai trò, danh mục ngành; deploy (phải hỏi).
- Cách làm (người dùng chốt): tới bước nào mở Asana bằng Playwright dùng thử rồi mới code, bố cục Asana, màu Kairo; mỗi bước test, sửa `docs/nghiep-vu/`, kiểm Light và Dark, `php-reviewer` (thêm `security-reviewer` khi đụng quyền hoặc dữ liệu gửi lên), commit, gộp `main`, push. Cuối đợt: PHPUnit, E2E, Larastan, Pint.

## Các bước
- [x] 1. **Timesheets: panel tại chỗ, popup, ngày tương lai** (`fix/timesheet-panel`; góp ý 3.3, 3.4)
  - Đã xem Asana (2026-11-30, My timesheet): tên việc là link gạch chân khi rê, nút › cuối dòng; cả hai mở panel ngay cạnh lưới (lưới hẹp lại, URL không đổi), Esc đóng. Ô ngày tương lai mở popup như mọi ô, lưu được ("1h 00m"); tuần tương lai chỉ mờ nút Submit, hiện "Current week". Popup không đóng khi bấm bên trong; Enter ở ô giờ lưu luôn.
  - Cố ý khác: giới hạn ngày một năm tới (Asana không thấy giới hạn). Asana giữ popup mở để ghi tiếp sau Add time; Kairo đóng (E2E và BR07.01 đã chốt).
  - Popup tự ẩn: không tái hiện được bằng cú bấm thường (quét lưới mọi điểm trong popup ở 3 cỡ màn hình); các đường đóng ngoài ý muốn còn lại là kéo chọn chữ từ trong ra ngoài, cuộn, đổi cỡ cửa sổ: đã chặn hết bằng `x-popover stay`.
- [x] 2. **Status update toàn trang** † (`feat/status-page`; 3.1)
  - Đã xem Asana (2026-11-30): menu nút trạng thái (Last update; Draft an update 4 + 2 trạng thái; View drafts ›; Draft update with AI); chọn trạng thái tạo nháp ngay, trang toàn màn hình có URL riêng, tự lưu, Esc về dự án. Thanh trên 80px: chấm màu, tên dự án › Status update; công tắc Remind me to update every Friday; Private; N people will be notified; Add recipients (hộp Share); Post; `…` (chỉ Save as template). Cột soạn ~600px: tiêu đề 24px (placeholder "Test - Nov 30"), Status *, Draft collaborators ⓘ, Owner, Connected channel, Show or hide fields (Owner, Connected channel, Dates), Add attachment, Summary, Next steps, mục nổi bật ở cuối bài ("as of just now", ↻, …, ✕). Cột phải 368px Build your update: Previous update (mặc định khi có bài trước), Highlights (milestones, tasks, approvals: completed/overdue/upcoming, 1–4 weeks; ba biểu đồ que; kéo thả hoặc Add to update), Drafts (thẻ nháp, nháp đang mở viền xanh). Bài đã đăng: hộp Status of Test, trái danh sách, phải View project, tiêu đề, người · lúc, Status, Project, Owner, Summary, Next steps. Nút Post không bấm được (phiên chặn đăng), bố cục bài lấy từ bài đã có.
  - Cố ý khác: không có Slack, approvals, Save as template, Draft with AI (để sau), bình luận và cảm xúc ở bài; thêm Delete draft (Asana không thấy chỗ xóa ở trang); Show or hide fields áp ngay, không Apply và ô lọc (chỉ hai field); Add attachment chèn tệp vào Summary; mục nổi bật không đổi thứ tự; sửa bài đã đăng cũng ở trang này (nháp riêng, Save changes); nhắc thứ Sáu 9:00 qua Inbox, tuần đã có bài thì thôi.
- [x] 3. **Workload theo ngày** (`feat/workload-days`; 3.2)
  - Đã xem Asana (2026-11-30): thanh công cụ + Add task, ‹ Today ›, No date (n) | zoom (Days large/small, Weeks, Months large/medium/small) | Filter, Sort, Group, Compare, Estimated time (Task count, Percent allocation, Actual time, Cost, Edit capacity), công tắc Cost | Options; cột trái 320px, hàng ~49px; Days small 40px, large 90px, Weeks 24px/ngày (nhãn "Nov 30" đầu tuần), Months theo tháng (hàng trên là năm); cuối tuần nền sáng hơn, chấm + vạch hôm nay; vùng hình thang cao theo tỉ lệ sức chứa, nhãn trên đỉnh; mở hàng: ô xanh có số hoặc "-", tên, "Due …", việc xong mờ có ✓; rê: Estimated effort, Adjusted capacity (Baseline, Out of office), Available capacity; Task count: "Total tasks".
  - Cố ý khác: bỏ Group (người không có thuộc tính), Percent allocation, Edit capacity (sức chứa từ giờ làm việc), Months medium/small, Send feedback, kéo thả; Days small là mặc định; thêm ô tìm chung của view; màu Kairo; phần vượt tô đỏ.
- [x] 4. **Overview: Project budget, Milestones, Project description ở Settings** †
  - Đã xem Asana (2026-11-30): cột giữa 750px, tiêu đề mục 20px, các mục cách nhau ~48px; Project budget là khung viền cao 142px (câu giữa, nút chữ Set up budget mở hộp Project budget settings), đã đặt thì "$0 spent", thanh 36px, "-% of total budget used", dòng dưới; Milestones có nút + cạnh tiêu đề, hàng 36px kẻ trên dưới (hình thoi, tên, ngày, người); cột phải Activity 368px, chấm nối vạch. Project settings › Project details: Name, Owner, Due date, kẻ, Project description, kẻ, Connected portfolios.
  - Cố ý khác: Set up budget mở Project settings › Time & budget sẵn có; chỉ Chủ dự án thấy mục budget (BR07.03); giữ nút Update status ở Activity; Activity không có dòng thêm section; không có goals, portfolios, Key resources, Associated team. (`feat/overview-asana`; 3.5)
- [x] 5. **Template gallery và các bước tạo dự án trống** † (`feat/template-gallery`; 3.7)
  - Đã xem Asana (2026-11-30): gallery (thanh 64px; thẻ mẫu 324×360, rê thì nền xanh; Used today, avatar; Start something new); bấm mẫu mở trang xem trước (trái 560px: Created by, tên, Used today, Use template, Edit; phải xem trước, Description/Usage); Use template ra New project (Template, Project name sẵn tên mẫu, Privacy, Share with, Choose a start date, Create project; phải là khung xương có tên và tab); Blank project: New project (Project name báo "Project name is required.", Project access, Share with, Set up with Asana AI, Continue) › Choose views for your project (Asana recommended đã chọn năm tab, List bắt buộc; Popular; Show more views mở Other; xem trước theo tab đang rê; Back, Create project) › vào List của dự án. Import: "First, tell us about your project" (tên, Privacy, Select file to import).
  - Cố ý khác: bước 1 có Color, Work days (Asana không hỏi), không có Privacy, AI; chín tab mặc định của Kairo chọn sẵn cả; có Open the project on; thẻ có số việc, mốc; trang mẫu liệt kê section, tab, field thay Description/Usage; không có Edit, yêu thích, danh mục, Templates for you. Kairo không có mẫu dựng sẵn (bỏ 2026-11-05) nên Your templates chỉ là mẫu của mình.
- [x] 6. **Cỡ chữ, kích thước gọn như Asana** (`feat/compact-type`; 3.6)
  - Đã xem Asana (2026-11-30, đo `getComputedStyle` ở 1440×900: List, Board, Overview, Inbox, Home, panel việc). Chữ Asana là Segoe UI, rộng gần bằng Atkinson cùng cỡ (412 và 414px cho một câu 14px); thang chữ 10, 12, 14, 16, 20, 24. Chỗ Kairo to hơn là chiều cao và cỡ chữ của nút, thanh công cụ, đầu trang, ô List, chữ số:

    | Chỗ | Asana | Kairo trước | Kairo sau |
    |---|---|---|---|
    | Thanh trên | 48 | 48 | 48 |
    | Đầu trang dự án, My tasks, Inbox (tên + tab) | 84 (48→132) | 100 | 80 |
    | Hàng tab | 28, chữ 14 | 36, 13 (Inbox 40, 14) | 36, 13 |
    | Nút (Share, Manage notifications...) | 28, chữ 12 | 32, 13 | 28, 12 |
    | Filter, Sort, Group, Options | 28, 12 | 36, 13 | 28, 12 |
    | Hàng List | 36, tên 14, ô 12 | 36, tên 13, ô 13 | 36, tên 13, ô 12 |
    | Tiêu đề cột List | 36, 12 | 36, 12 | 36, 12 |
    | Hàng Timesheets | 36 | 44, tên 14 | 36, tên 13 |
    | Mục thanh bên | 32 liền nhau, 14/400 | 32 cách 2, 14/500 | 32 liền nhau, 14/400 |
    | Nhãn nhóm thanh bên | 12 thường | 11 đậm, chữ hoa | 12 thường |
    | Inbox: cột, dòng phụ | 802, 12 | 900, 13 | 800, 12 |
    | Panel việc: nhãn trường | 12 | 13 | 12 |
    | Panel Options: dòng | không đo | 44, 14 | 36, 13 |
    | Chữ số trong câu | theo font | ép bề rộng đều (rộng hơn ~10%) | theo font; số trong bảng (`.num`) vẫn đều |
  - Cách sửa: class chung `.btn`, `.btn-sm`, `.btn-icon`, `.qa-btn`, `.nav-item`, `body` trong `app.css`; phần còn lại ở component (`page-head`, `app-shell`, `detail-panel`, `task-view`, lưới Timesheets).
  - Cố ý khác: giữ font Atkinson và tab có icon, gạch chân (Asana: nền xanh, không icon); chữ nào của Kairo đã nhỏ hơn Asana thì giữ; nút ở trang đăng nhập 40px, chữ 14; ô nhập 32px; màn hình cảm ứng không đổi bố cục.
- [x] 7. **Kiểm cuối đợt**, cập nhật `progress.md`: PHPUnit 822, E2E 67/67 (kèm axe Light, Dark), Larastan, Pint đạt

## Câu hỏi gom cho người dùng
- (bước 5) Kairo không còn mẫu dựng sẵn từ 2026-11-05: có muốn thêm lại vài mẫu Kairo (vd. Đồ án môn học) vào Template gallery không? Chưa làm, chờ trả lời.
- (bước 2) Asana có "Draft with AI" ở cuối trang Status update. Kairo có Gemini. **Người dùng chốt để sau (2026-11-30)**; ghi ở `docs/notes/so-sanh-kairo-voi-asana.md` mục B3.
