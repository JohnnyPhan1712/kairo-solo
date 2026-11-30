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
- [ ] 2. **Status update toàn trang** † (`feat/status-page`; 3.1)
- [ ] 3. **Workload theo ngày** (`feat/workload-days`; 3.2)
- [ ] 4. **Overview: Project budget, Milestones, Project description ở Settings** † (`feat/overview-asana`; 3.5)
- [ ] 5. **Template gallery và các bước tạo dự án trống** † (`feat/template-gallery`; 3.7)
- [ ] 6. **Cỡ chữ, kích thước gọn như Asana** (`feat/compact-type`; 3.6)
- [ ] 7. **Kiểm cuối đợt**, cập nhật `progress.md`

## Câu hỏi gom cho người dùng
- (bước 2) Asana có "Draft with AI" ở cuối trang Status update. Kairo có Gemini: có làm không? Chưa làm, chờ trả lời.
