# Yêu cầu chờ grill (2026-11-29)

- Trạng thái: **ý tưởng** (chưa duyệt, chưa code). Mỗi mục grill riêng bằng skill `grilling`, chốt xong thì tách thành file kế hoạch riêng.
- Nguồn: tin nhắn người dùng 2026-11-29. Cùng đợt đã làm và gộp `main`: nút Sort và cột của view Meetings, kéo độ rộng cột Gantt, thêm tệp ở cột Attachments của List.

## 1. Kết nối Google Drive
- Lời người dùng: "Kết nối đến drive".
- Đã có: kết nối Google (`GoogleService`, Settings › Apps) với scope Calendar, Meet; Attachments có tệp tải lên, link, page.
- Cần chốt:
  - Mục đích: gắn tệp Drive vào việc như Asana (Google Drive picker, lưu thành link có biểu tượng Drive) hay lưu tệp Kairo lên Drive, hay đồng bộ thư mục?
  - Scope: `drive.file` (chỉ tệp người dùng chọn qua Picker, không cần xác minh nhạy cảm) hay `drive.readonly` (cần Google xác minh app, khó cho đồ án)?
  - Người khác trong dự án mở link Drive không có quyền thì sao (Asana chỉ cảnh báo, không tự chia sẻ)?
  - Có cần Picker API (API key + App ID trên Google Cloud) không; deploy bật thêm API nào (`trien-khai.md`).
- Ước lượng: vừa (Picker + lưu link + biểu tượng) nếu chỉ "gắn tệp Drive".

## 2. Quản lý chi phí
- Lời người dùng: "Quản lý chi phí (cần phân tích sâu xem Asana hỗ trợ điều này như nào rồi lên kế hoạch phát triển)".
- Việc trước khi grill: khảo sát Asana bằng Playwright (tài khoản người dùng đã đăng nhập) và tài liệu Asana: field kiểu Number/Currency có tổng ở chân cột, Time tracking (Estimated/Actual time), Budget của Portfolio/Project (gói Enterprise, nếu xem được), Reporting (biểu đồ tổng theo field). Ghi kết quả vào file này trước khi hỏi.
- Khảo sát Asana (2026-11-29, tài liệu help.asana.com, developers.asana.com, forum; không đăng nhập):
  - Lớp 1, field tiền trên việc (Starter+): Number có format Currency/Number/Percentage/Custom label/Unformatted, `precision` 0–6; mỗi field một `currency_code` (VND và USD là 2 field). Chân cột List tự Sum, đổi được Average/Min/Max/Count/None, có ở cuối mỗi section. Subtask tự cộng lên cha (forum, không tắt được). Dashboard: trục Y = Sum/Average field số.
  - Time tracking (Advanced+): field Estimated time, Actual time; timer hoặc nhập tay, xem từng lần ghi; cộng subtask lên cha 1 cấp; chart estimated vs actual.
  - Lớp 2, add-on Timesheets & Budgets (11/2025, trả thêm): budget project kiểu time (phút) hoặc cost (tiền); total đặt tay, estimate = estimated time × rate, actual = giờ log × rate; rate theo người theo project, chỉ project admin đặt và xem số tiền. Hiện ở thanh Overview, widget Time entries, cột portfolio. Chưa có: chi phí ngoài nhân công, tách billable/cost rate, budget định kỳ.
  - Formula field, Rollup() (Advanced+); private field ẩn với người khác (Enterprise); khóa sửa giá trị theo project (Enterprise); portfolio rollup chỉ SUM.
  - Kết luận: Asana không có "khoản chi", chi phí là số dẫn xuất (field tự nhập cộng lại, hoặc giờ × rate).
- Đã có ở Kairo: field Number chỉ là số trơn (không format, không tổng chân cột); `edit_access` của field là quyền sửa, không ẩn; `tasks.estimate_minutes`; không có Actual time; khối giờ (TimeBlock) ghi thời gian đã lên lịch cho việc; Dashboard cố định, chỉ cộng Story points.
- Cần chốt: chi phí gắn vào việc (field tiền) hay ngân sách dự án (Budget vs Actual), có tính tiền theo giờ làm (rate × giờ) không, đơn vị tiền (VND, một hay nhiều loại), ai được xem số tiền (field access).
- Ước lượng: lớn, nhiều module (field, dự án, dashboard, báo cáo).

## 3. Link iCal của lịch kế hoạch để đăng ký vào Google Calendar
- Lời người dùng: "export link ical của lịch lên kế hoạch để đăng ký vào google calendar".
- **Mâu thuẫn quyết định cũ:** BR34 (`nghiep-vu/tich-hop.md`) đã bỏ link xuất `.ics` ngày 2026-11-27, thay bằng ghi thẳng hạn lên Google Calendar (BR73, "không ghi Planned"); NFR12 đã gạch.
- Cần chốt:
  - Lịch xuất gồm gì: khối giờ (Schedule), `planned_on` (cả ngày), hạn, hay cả ba?
  - Link iCal (Google tự tải lại 8–24 giờ một lần, chậm) hay mở rộng BR73 ghi khối giờ thẳng lên Google Calendar (tức thì, đã có hạ tầng `GoogleCalendarPushService`)?
  - Nếu link: token bí mật mỗi người, nút đổi link (thu hồi), mã hóa khi lưu theo NFR05; khôi phục cột `users.calendar_token` hay bảng riêng.
- Ước lượng: nhỏ tới vừa sau khi chốt.

## 4. Subgroup cho Documents
- Lời người dùng: "subgroup cho document".
- Đã có: Documents nhóm một cấp theo File type, Source, Attached by, Project (My tasks), Category (`view-documents.js` `groupItems`); List việc có Group + Subgroup (`cfg.subgroup`).
- Cần chốt: nhóm con theo những khóa nào (cùng danh sách với nhóm?), có ở dạng lưới (Grid) không hay chỉ danh sách, thứ tự và thu gọn nhóm con, có lưu vào view như việc không.
- Ước lượng: vừa (một bước, `view-documents.js`, `task-view.blade.php`, `view-parts.blade.php` phần groups).
