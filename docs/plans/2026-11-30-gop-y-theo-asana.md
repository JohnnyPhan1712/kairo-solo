# Góp ý sau kế hoạch Asana (7 mục)

- Nhánh: mỗi bước một nhánh ghi ở bước đó, xong thì gộp `main`, push · Bắt đầu: 2026-11-30 · Trạng thái: **đã duyệt 2026-11-30, đang làm**
- Mục tiêu: làm 7 góp ý người dùng gửi trong `docs/notes/2026-11-30-gop-y-sau-ke-hoach-asana.docx` (kèm ảnh), theo thứ tự mục 4 của file đó.
- Không làm: Slack, approvals, Connected goals, portfolios, team, AI tạo mẫu, gợi ý theo vai trò, danh mục ngành; deploy (phải hỏi).
- Cách làm (người dùng chốt): tới bước nào mở Asana bằng Playwright dùng thử rồi mới code, bố cục Asana, màu Kairo; mỗi bước test, sửa `docs/nghiep-vu/`, kiểm Light và Dark, `php-reviewer` (thêm `security-reviewer` khi đụng quyền hoặc dữ liệu gửi lên), commit, gộp `main`, push. Cuối đợt: PHPUnit, E2E, Larastan, Pint.

## Các bước
- [x] 1. **Timesheets: panel tại chỗ, popup, ngày tương lai** (`fix/timesheet-panel`; góp ý 3.3, 3.4)
  - Đã xem Asana (2026-11-30, My timesheet): tên việc là link gạch chân khi rê, nút › cuối dòng; cả hai mở panel ngay cạnh lưới (lưới hẹp lại, URL không đổi), Esc đóng. Ô ngày tương lai mở popup như mọi ô, lưu được ("1h 00m"); tuần tương lai chỉ mờ nút Submit, hiện "Current week". Popup không đóng khi bấm bên trong; Enter ở ô giờ lưu luôn.
  - Cố ý khác: giới hạn ngày một năm tới (Asana không thấy giới hạn). Asana giữ popup mở để ghi tiếp sau Add time; Kairo đóng (E2E và BR105 đã chốt).
  - Popup tự ẩn: không tái hiện được bằng cú bấm thường (quét lưới mọi điểm trong popup ở 3 cỡ màn hình); các đường đóng ngoài ý muốn còn lại là kéo chọn chữ từ trong ra ngoài, cuộn, đổi cỡ cửa sổ: đã chặn hết bằng `x-popover stay`.
- [x] 2. **Status update toàn trang** † (`feat/status-page`; 3.1)
  - Đã xem Asana (2026-11-30): menu nút trạng thái (Last update; Draft an update 4 + 2 trạng thái; View drafts ›; Draft update with AI); chọn trạng thái tạo nháp ngay, trang toàn màn hình có URL riêng, tự lưu, Esc về dự án. Thanh trên 80px: chấm màu, tên dự án › Status update; công tắc Remind me to update every Friday; Private; N people will be notified; Add recipients (hộp Share); Post; `…` (chỉ Save as template). Cột soạn ~600px: tiêu đề 24px (placeholder "Test - Nov 30"), Status *, Draft collaborators ⓘ, Owner, Connected channel, Show or hide fields (Owner, Connected channel, Dates), Add attachment, Summary, Next steps, mục nổi bật ở cuối bài ("as of just now", ↻, …, ✕). Cột phải 368px Build your update: Previous update (mặc định khi có bài trước), Highlights (milestones, tasks, approvals: completed/overdue/upcoming, 1–4 weeks; ba biểu đồ que; kéo thả hoặc Add to update), Drafts (thẻ nháp, nháp đang mở viền xanh). Bài đã đăng: hộp Status of Test, trái danh sách, phải View project, tiêu đề, người · lúc, Status, Project, Owner, Summary, Next steps. Nút Post không bấm được (phiên chặn đăng), bố cục bài lấy từ bài đã có.
  - Cố ý khác: không có Slack, approvals, Save as template, Draft with AI (chờ hỏi), bình luận và cảm xúc ở bài; thêm Delete draft (Asana không thấy chỗ xóa ở trang); Show or hide fields áp ngay, không Apply và ô lọc (chỉ hai field); Add attachment chèn tệp vào Summary; mục nổi bật không đổi thứ tự; sửa bài đã đăng cũng ở trang này (nháp riêng, Save changes); nhắc thứ Sáu 9:00 qua Inbox, tuần đã có bài thì thôi.
- [x] 3. **Workload theo ngày** (`feat/workload-days`; 3.2)
  - Đã xem Asana (2026-11-30): thanh công cụ + Add task, ‹ Today ›, No date (n) | zoom (Days large/small, Weeks, Months large/medium/small) | Filter, Sort, Group, Compare, Estimated time (Task count, Percent allocation, Actual time, Cost, Edit capacity), công tắc Cost | Options; cột trái 320px, hàng ~49px; Days small 40px, large 90px, Weeks 24px/ngày (nhãn "Nov 30" đầu tuần), Months theo tháng (hàng trên là năm); cuối tuần nền sáng hơn, chấm + vạch hôm nay; vùng hình thang cao theo tỉ lệ sức chứa, nhãn trên đỉnh; mở hàng: ô xanh có số hoặc "-", tên, "Due …", việc xong mờ có ✓; rê: Estimated effort, Adjusted capacity (Baseline, Out of office), Available capacity; Task count: "Total tasks".
  - Cố ý khác: bỏ Group (người không có thuộc tính), Percent allocation, Edit capacity (sức chứa từ giờ làm việc), Months medium/small, Send feedback, kéo thả; Days small là mặc định; thêm ô tìm chung của view; màu Kairo; phần vượt tô đỏ.
- [ ] 4. **Overview: Project budget, Milestones, Project description ở Settings** † (`feat/overview-asana`; 3.5)
- [ ] 5. **Template gallery và các bước tạo dự án trống** † (`feat/template-gallery`; 3.7)
- [ ] 6. **Cỡ chữ, kích thước gọn như Asana** (`feat/compact-type`; 3.6)
- [ ] 7. **Kiểm cuối đợt**, cập nhật `progress.md`

## Câu hỏi gom cho người dùng
- (bước 2) Asana có "Draft with AI" ở cuối trang Status update. Kairo có Gemini: có làm không? Chưa làm, chờ trả lời.
