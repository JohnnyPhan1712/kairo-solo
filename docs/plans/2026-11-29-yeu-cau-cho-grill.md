# Yêu cầu chờ grill (2026-11-29)

- Trạng thái: **ý tưởng**. Chỉ còn mục quản lý chi phí (người dùng hẹn grill sau).
- Đã grill xong ngày 2026-11-29 và tách thành kế hoạch riêng: `2026-11-29-google-drive.md`, `2026-11-29-ical-lich-ke-hoach.md`, `2026-11-29-documents-subgroup.md`.

## Quản lý chi phí
- Lời người dùng: "Quản lý chi phí (cần phân tích sâu xem Asana hỗ trợ điều này như nào rồi lên kế hoạch phát triển)".
- Khảo sát Asana (2026-11-29, tài liệu help.asana.com, developers.asana.com, forum; không đăng nhập):
  - Lớp 1, field tiền trên việc (Starter+): Number có format Currency/Number/Percentage/Custom label/Unformatted, `precision` 0–6; mỗi field một `currency_code` (VND và USD là 2 field). Chân cột List tự Sum, đổi được Average/Min/Max/Count/None, có ở cuối mỗi section. Subtask tự cộng lên cha (forum, không tắt được). Dashboard: trục Y = Sum/Average field số.
  - Time tracking (Advanced+): field Estimated time, Actual time; timer hoặc nhập tay, xem từng lần ghi; cộng subtask lên cha 1 cấp; chart estimated vs actual.
  - Lớp 2, add-on Timesheets & Budgets (11/2025, trả thêm): budget project kiểu time (phút) hoặc cost (tiền); total đặt tay, estimate = estimated time × rate, actual = giờ log × rate; rate theo người theo project, chỉ project admin đặt và xem số tiền. Hiện ở thanh Overview, widget Time entries, cột portfolio. Chưa có: chi phí ngoài nhân công, tách billable/cost rate, budget định kỳ.
  - Formula field, Rollup() (Advanced+); private field ẩn với người khác (Enterprise); khóa sửa giá trị theo project (Enterprise); portfolio rollup chỉ SUM.
  - Kết luận: Asana không có "khoản chi", chi phí là số dẫn xuất (field tự nhập cộng lại, hoặc giờ × rate).
- Đã có ở Kairo: field Number chỉ là số trơn (không format, không tổng chân cột); `edit_access` của field là quyền sửa, không ẩn; `tasks.estimate_minutes`; không có Actual time; khối giờ (TimeBlock) ghi thời gian đã lên lịch cho việc; Dashboard cố định, chỉ cộng Story points.
- Câu hỏi đã đặt, chưa trả lời (vòng grill đầu khi làm tiếp), kèm đề xuất:
  - Chia hai giai đoạn: 2A field tiền + tổng (vừa); 2B ngân sách dự án Budget vs Actual, Actual time lấy từ khối giờ đã qua, cost = giờ × đơn giá (lớn). Đề xuất làm 2A trước, grill 2B sau.
  - Format field Number: Number/Currency/Percent/Custom label, 0–6 chữ số thập phân; Currency một loại tiền mỗi field (VND/USD/EUR, mặc định VND); field cũ = Number 0 chữ số.
  - Chân cột List: Sum mặc định, đổi Average/Min/Max/Count/None; ở chân bảng và cuối mỗi nhóm/nhóm con; lưu view config; cả Estimate, Story points.
  - Không tự cộng subtask lên cha (tránh tính hai lần).
  - Dashboard: thẻ tổng cho mỗi field Currency, không làm trình tạo biểu đồ.
  - 2A không ẩn số tiền (dùng `edit_access` sẵn có); ẩn và đơn giá để 2B.
