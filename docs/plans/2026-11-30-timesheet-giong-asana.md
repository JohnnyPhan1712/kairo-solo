# Timesheets giống Asana (2026-11-30)

Người dùng: "dùng thử timesheet Asana, Kairo thiếu gì thì làm y hệt, trừ khi ảnh hưởng thì báo lại"; cả trang Timesheets ở thanh bên lẫn tab Timesheets của dự án.
Khảo sát: dùng thử Asana (Playwright) và đọc help Asana (Logging and submitting timesheets, Managing timesheet reviewers and approvals, Setting up timesheets and budgets add-on).

## Khác biệt và cách làm

### A. Lần ghi giờ (cả panel việc)
- [x] A1. Lần ghi có **Billing** (Choose if billable / Billable / Non-billable) và **Description (optional)**; form Add time và form sửa (Delete time, Cancel, Save changes) như Asana, ở panel việc lẫn ô Timesheets.
- [x] A2. **General work on project**: giờ ghi cho dự án, không gắn việc (cột `time_entries.general`).

### B. My timesheet (trang và tab dự án)
- [x] B1. Lưới như Asana: tiêu đề "Mon, Nov 30" một dòng, ngày hôm nay gạch trên màu nhấn; dòng dự án có tổng từng ngày; số 0 ở dòng dự án và cuối bảng là "0h 00m", ô việc trống để trống; cột **Billable time**, **Total time**; dòng tổng cuối không nhãn; dấu tròn việc, hình thoi mốc.
- [x] B2. Bấm ô: chưa có giờ thì mở thẳng form Add time; có giờ thì danh sách lần ghi (bút, thùng rác khi rê), Total, Start timer, Add time; ▷ trong ô khi rê.
- [x] B3. Mỗi dự án có dòng **General work on project** và **+ Add task** riêng (ô gõ, danh sách "Tasks in project").
- [x] B4. **+ Add project** (tìm dự án; Previous timesheet › **Copy tasks**). Dòng thêm tay được lưu theo tuần (bảng `timesheet_rows`).
- [x] B5. Rê dòng việc, dòng dự án: "…" › **Remove task/project from timesheet** (phải xóa hết giờ trước, như help Asana), "›" mở việc, dự án.
- [x] B6. **Search this view** (lọc dòng theo tên; tổng cuối bảng giữ nguyên như Asana).
- [x] B7. "…": **Timesheets settings** (Prepopulate: Auto-add tasks assigned to me that are due each week, mặc định bật), **Clear timesheet** (bỏ mọi dòng chưa có giờ).
- [x] B8. Nhãn tuần "Nov 30 - Dec 6" bấm mở lịch chọn tuần; bỏ nút Current week.
- [x] B9. Tiêu đề Timesheets ˅: **Export my time entries CSV**, **Export submitters' time entries CSV** (Chủ dự án), chọn khoảng ngày.
- [x] B10. Tab dự án: nhãn "My timesheet", dải "only visible to you" có ✕ (nhớ theo trình duyệt), Search, "…".

### C. Nộp và duyệt
- [x] C1. Trạng thái tuần: Not submitted (Draft) › In review (To review) › Approved / Rejected. Submit mở hộp: Billable time, Total time, Note (optional), Submit.
- [x] C2. Người nộp: Recall submission khi đang In review; Rejected thì sửa được và nộp lại; Approved khóa cả người nộp lẫn người duyệt tới khi Recall approval.
- [x] C3. Người duyệt (Chủ dự án, như hiện nay): ô trạng thái mỗi thẻ: Not submitted › Submit on behalf (kèm note); To review › Approve, Reject; Approved/Rejected › Recall approval. Đang In review người duyệt vẫn sửa giờ.
- [x] C4. Inbox báo đổi trạng thái: người nộp khi được duyệt, bị từ chối, bị thu hồi duyệt; Chủ dự án khi có người nộp.
- [x] C5. Time review: thẻ gồm cả mình; thanh **Status** (lọc 4 trạng thái, Apply), **People**, **Sort** (Alphabetical, Total time, Billable time, Status), **Options** (Show weekends, Open timesheet cards by default); "View timesheet" hiện khi rê tên; cột Billable time; Billable, Total ở đầu thẻ.
- [x] C6. Cột Timesheet của Dashboard, nhắc nộp: theo trạng thái mới (Rejected tính là chưa nộp).

## Không làm, báo người dùng
- Recommendations trong Add project (Asana tự gợi ý theo hoạt động 24 giờ).
- Ghi giờ ngày tương lai (Asana cho admin chỉnh; Kairo giữ luật không ghi ngày tương lai, BR105).
- Người duyệt ghi giờ hộ (Logger), chọn "Timesheet project" cho việc nhiều dự án (việc Kairo chỉ thuộc một dự án), Time categories, Lock past time entries, Send feedback, nhãn BETA.
- Người duyệt riêng do admin gán: Kairo giữ Chủ dự án là người duyệt.
