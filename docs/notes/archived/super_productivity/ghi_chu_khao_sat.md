# Ghi chú khảo sát Super Productivity

Nguồn: duyệt trực tiếp https://app.super-productivity.com bằng Playwright ngày 2026-10-11, không đăng nhập (dữ liệu lưu trên trình duyệt), chọn kiểu dùng "Productivity Suite". Chỉ tham khảo cấu trúc và luồng, không sao chép giao diện. Ảnh `01`-`10` cùng thư mục; dữ liệu là 3 việc thử (tên bị gộp do gõ nhanh).

## Thanh bên

- Nhóm 1 (làm việc hằng ngày): Today (số việc), Inbox (số việc chưa xếp), Planner, Schedule, Boards, Habits.
- Nhóm 2: Projects (thêm, thư mục, ẩn hiện), Tags.
- Nhóm 3 (đáy): Search, Upcoming, Help, Settings.
- Thu gọn được thành dạng chỉ icon ("compact mode"), kéo đổi bề rộng.

## Thanh trên (mọi màn)

- Nút ▶ lớn: bắt đầu bấm giờ cho việc đang chọn (time tracker luôn ở trên cùng).
- "+" thêm việc nhanh (phím tắt Shift+A), nút vào Focus mode, đồng bộ, lịch sử, ghi chú (mở bảng bên phải).

## Today (01)

- Dải số liệu trên đầu: Estimate remaining, Working today, Without break.
- Danh sách việc hôm nay, mỗi việc có ước tính thời gian; "Add more" kéo việc từ chỗ khác vào; nút "Finish Day".

## Planner (02), Schedule (03)

- Planner: cột theo ngày, mỗi ngày "Planned: 3h 30m / Available: 8h" kèm thanh tiến độ, thêm việc vào từng ngày.
- Schedule: lịch ngày, tuần, tháng.

## Boards (04), Habits (05)

- Boards có sẵn mẫu Eisenhower Matrix và Kanban (dựa trên tag).
- Habits: lưới tuần, tick thói quen theo ngày.

## Metrics, Worklog (06, 07, 08)

- Metrics: Activity Heatmap cả năm như GitHub; số liệu đánh giá ngày lấy từ form ở tổng kết ngày.
- Worklog: thời gian theo năm, tháng, ngày.

## Focus mode (09)

- Màn toàn trang: chọn Flowtime, Pomodoro hoặc Countdown; chọn việc để tập trung; 25:00 và nút bắt đầu.

## Finish Day / Daily summary (10)

- "Take a moment to celebrate!", giờ bắt đầu, kết thúc, việc xong x/y, thời gian làm / ước tính, số lần nghỉ.
- Ba bước: 1. Review (bảng việc: làm hôm nay, tổng, ước tính), 2. Evaluate Day, 3. Plan (xếp việc cho ngày mai).

## Phiên duyệt 2026-10-17 (bản web 19.2.0, không đăng nhập, không chụp ảnh lưu)

Mục đích: lấy danh sách tính năng đầy đủ cho Chương 1-3, không dựa vào mockup.

- Settings › App Features (bật/tắt từng tính năng): Stopwatch time tracking, Focus mode, Schedule, Planner, Boards, Schedule day panel, Issues panel, Project notes, Sync button, Search, Donate page, Finish day, Habits.
- Settings › General: chế độ sáng/tối, theme, hình nền; ngôn ngữ, ngày đầu tuần, định dạng ngày giờ; giờ bắt đầu ngày mới, trang mở mặc định, tắt hiệu ứng, tắt màn chúc mừng ở tổng kết ngày; phím tắt toàn cục (thêm việc, thêm dự án, thêm ghi chú, mở tìm kiếm, vào Focus mode, đến Today/Schedule/Settings…) và phím tắt cho việc đang chọn (sửa tên, mở panel, sửa ước tính/thời gian đã làm, lên lịch hôm nay/mai/tuần sau/tháng sau, đặt hạn chót, bỏ lên lịch, đánh dấu xong, thêm việc con, nhân bản, đính kèm, xóa, chuyển dự án, chuyển vào backlog, di chuyển lên/xuống/đầu/cuối, bắt đầu/dừng đếm giờ, sửa tag, chọn nhiều); quản lý ảnh dán vào ô markdown.
- Settings › Tasks: hỏi trước khi xóa, tự thêm việc đang làm vào Today, tự hoàn thành việc cha khi xong hết việc con, markdown trong ghi chú việc, dự án mặc định (Inbox), biểu tượng ưu tiên, mẫu mô tả việc; cú pháp tắt khi thêm việc: `+dự án`, `#tag`, `@giờ lên kế hoạch`, `!hạn chót`; âm thanh khi xong việc.
- Settings › Time & Tracking: ước tính mặc định cho việc và việc con, tự bắt đầu việc tiếp theo khi xong việc, báo khi vượt ước tính, nhắc khi chưa đếm giờ; xử lý thời gian rảnh (cần tiện ích Chrome); giờ làm việc (bắt đầu, kết thúc, nghỉ trưa) để giới hạn việc chưa xếp giờ; nhắc việc (banner đếm ngược trước giờ nhắc, kiểu nhắc mặc định, tắt mọi nhắc).
- Settings › Productivity: Focus mode (tự vào khi bắt đầu đếm giờ, âm thanh nền, tạm dừng đếm giờ lúc nghỉ, màn chuẩn bị, cho Pomodoro chạy quá giờ), nhắc nghỉ giải lao (sau X phút làm liên tục, hoãn, thông điệp, ảnh động viên), ẩn phần đánh giá ở tổng kết ngày.
- Settings › Plugins: issue provider (GitHub, GitLab qua Gitea, Jira qua tiện ích, ClickUp, Linear, Trello, Azure DevOps, Redmine, Nextcloud Deck, Google Calendar, CalDAV), Brain Dump (mỗi dòng thành một việc), Automations (thử nghiệm), nhập Todoist/TickTick, Doc Mode, cùng plugin cộng đồng (Dashboard, báo cáo theo khoảng ngày, xuất hóa đơn từ giờ làm, Goals board…).
- Settings › Sync & Backup: đồng bộ qua Dropbox, WebDAV, Nextcloud hoặc tệp trên máy; xuất/nhập dữ liệu (JSON, có bản ẩn danh), nhập từ URL, nén kho lưu trữ, nhập Todoist/TickTick, xem bản sao lưu.
- Menu chuột phải của việc: lên lịch Hôm nay / Mai / Tuần sau / chọn ngày / bỏ lên lịch, bắt đầu phiên tập trung, lên đầu / xuống cuối, thêm việc con, nhân bản, ước tính, mức ưu tiên, tag, xóa.
- Panel chi tiết việc: Subtasks, Duration (đã làm / ước tính), Schedule Task (ngày, giờ, lặp lại, nhắc), Set deadline, Note (markdown, checklist, toàn màn hình), Links & Files, Tags, ngày tạo.
- Menu `⋮` của dự án / Today / Inbox: History (worklog), Metrics, Share Task List, Add Section, Settings.
- Tạo dự án: tên, màu, icon (emoji), bật backlog dự án, tùy chọn cộng tác qua Plainspace (beta, dịch vụ ngoài).
- Upcoming (`#/scheduled-list`): việc lặp lại, việc có giờ bắt đầu, việc lên kế hoạch theo ngày.
- Search: tìm việc, ghi chú, dự án, tag; có thể gồm việc đã xong và đã lưu trữ.
- Boards: mẫu Eisenhower Matrix và Kanban (To Do / In Progress / Done), mỗi cột có tổng ước tính.
- Metrics: heatmap hoạt động theo năm, số liệu đánh giá lấy từ form ở tổng kết ngày. Worklog: tổng giờ theo năm, tháng, tuần, ngày.
- Help: hướng dẫn online, báo lỗi, góp ý, hướng dẫn tạo việc, điều hướng bằng bàn phím.
- Giao diện viết bằng Angular (thẻ `mat-*`, `ng-*` trong DOM); dữ liệu lưu trên trình duyệt hoặc máy.

## Phiên kiểm chứng 2026-10-17 (bản web, thêm dữ liệu thử; ảnh `11`-`15`)

Mục đích: xác nhận các mục Chương 1 còn nghi vấn. Cách kiểm: thao tác trực tiếp và đọc file ngôn ngữ `assets/i18n/en.json` của app (chuỗi nào không có thì coi như app không có tính năng đó).

Có (giữ trong Chương 1):

- Cú pháp tắt cho ước tính `t25m`, `t1h30m` (ô thêm nhanh ghi "A task title #tag @16:00 t25m"); gõ xong hiện chip dự án, ngày, thẻ, ước tính, lặp lại để sửa trước khi lưu; thẻ mới thì hỏi "Create new tags?" (ảnh 11).
- Today có nhóm "From previous days (n)" kèm nút "Add to Today" (việc lên kế hoạch các ngày trước mà chưa xong).
- Schedule: xem ngày / tuần / tháng, vạch Work Start, Work End, nghỉ trưa, vạch giờ hiện tại, bấm ô trống "click to create task"; việc có giờ cố định hiện đúng giờ, việc thường tự xếp vòng quanh việc cố định theo ước tính và tách khúc nếu không đủ chỗ ("task does not fit into the available time"); khối việc kéo được (`cdk-drag`, "Drop tasks here to schedule them") (ảnh 12).
- Kết nối lịch (nút webhook trên thanh trên mở bảng phải): Connect Calendar gồm Google Calendar (iCal), Outlook 365, Other (iCal), Google Calendar (đăng nhập), CalDAV Events; Setup Issue Provider gồm Jira, GitLab, CalDAV Todo, OpenProject, Plainspace, GitHub, ClickUp, Gitea, Linear, Trello, Azure DevOps, Redmine, Nextcloud Deck (ảnh 13).
- Form lịch iCal: URL nguồn, chu kỳ kiểm tra cập nhật, nhắc trước sự kiện X phút, tự nhập sự kiện hôm nay thành việc, lịch chỉ để xem (không tạo việc), màu lịch, lọc tiêu đề theo biểu thức bao gồm / loại trừ, dự án mặc định, ghi chú và thẻ mặc định cho việc nhập vào. Form ghi rõ bản web và Android "likely NOT work" vì giới hạn cross-origin, phải dùng bản desktop (ảnh 14).
- Người quản lý đã thử trên bản desktop: thêm link xuất lịch của Moodle (Courses UIT) bằng "Other (iCal)" và link lịch học Coursera bằng "Google Calendar (iCal)"; bảng lịch chia tab theo từng nguồn, sự kiện nhóm theo ngày, mỗi sự kiện có nút "+" để thành việc (ảnh 15, không ghi link vì link chứa mã xác thực).
- Thói quen: mục tiêu mỗi ngày, theo dõi chuỗi (streak) theo thứ cố định hoặc số lần mỗi tuần, hiện "Current Streak"; bộ đếm kiểu bấm đếm, bấm giờ, đếm ngược lặp lại.
- Ghi chú markdown có thanh công cụ: tiêu đề 1-3, đậm, nghiêng, gạch, danh sách, checklist, trích dẫn, mã, liên kết, chèn ảnh, chèn bảng; xem dạng thô, dạng hiển thị hoặc chia đôi.
- Boards: ngoài mẫu Kanban và Eisenhower, tự tạo bảng gồm nhiều panel, mỗi panel lọc theo thẻ bắt buộc / thẻ loại trừ, dự án, đã lên lịch hay chưa, đã xong hay chưa, việc backlog, chỉ việc cha; sắp xếp theo tay, ngày tạo, hạn, ước tính, tên.
- Planner: mỗi ngày "Planned: x / Available: y", "Reschedule all".
- Metrics (mở từ menu ⋮ của Today, từng dự án hoặc từng thẻ): Activity Heatmap theo năm; số liệu chung (số ngày làm, giờ trung bình mỗi ngày, số việc trung bình mỗi ngày, số lần nghỉ và thời gian nghỉ trung bình, giờ trung bình mỗi việc); việc xong / việc tạo; thời gian ước tính và thời gian làm; phiên tập trung theo thời gian; điểm Productivity và Sustainability theo thời gian lấy từ form đánh giá ở Finish Day (năng lượng, mức tác động của công việc, thời gian tập trung); thói quen theo thời gian; ghi chú suy ngẫm (Reflection Note).
- Worklog: xuất ra tệp hoặc sao chép, chọn cột (ngày, giờ bắt đầu, kết thúc, việc, việc cha, dự án, thẻ, ghi chú, thời gian, ước tính), nhóm, làm tròn giờ. Dữ liệu toàn app xuất / nhập JSON.

- Hộp lên lịch của việc (ảnh 16): nút nhanh Today, Tomorrow, Next week, Next month, lịch tháng, giờ; có giờ thì chọn nhắc: Never, khi bắt đầu, trước 5 / 10 / 15 / 30 phút, trước 1 giờ; Unschedule.
- Lặp lại (ảnh 17): mỗi ngày, thứ Hai đến thứ Sáu, mỗi tuần vào thứ…, mỗi tháng vào ngày…, ngày đầu / cuối tháng, thứ … thứ mấy của tháng, mỗi năm, tùy chỉnh; nâng cao: thẻ, ước tính, ghi chú mặc định, kế thừa việc con, chỉ tạo lần sau khi lần trước xong, không để lần quá hạn dồn lại.
- Ghi chú việc có mẫu sẵn ba câu: "How can I best achieve it now? / What do I want? / Why do I want it?".
- Finish Day bước 1 có bảng giờ hôm nay / tổng / ước tính từng việc, "Round Time Spent", "Export Task List" và **"Time Spent today by Tag"**; bước 2 Evaluate Day (ảnh 18): mức tác động 1-4 sao, năng lượng 3 mức (😫 Exhausted, 😐 OK, 😊 Good), giờ tập trung, tổng giờ làm, Reflection Note kèm lịch sử.
- Habits (bật ở Settings › App Features): lưới tuần; form (ảnh 19): tên, bật / tắt, kiểu (bấm đếm, bấm giờ, đếm ngược lặp lại), icon emoji, theo dõi chuỗi, mục tiêu mỗi ngày, kiểu chuỗi (thứ cố định hoặc số lần mỗi tuần), ẩn nút trên thanh trên.
- Brain Dump là plugin có sẵn: "Quickly capture many tasks at once. Each line becomes a task." App có bản dịch tiếng Việt.

Không có (bỏ khỏi Chương 1):

- "Not Today", ghim việc gấp lên đầu, ghim ghi chú (không có chuỗi nào trong app; menu chuột phải và nút khi rê chuột cũng không có).
- Biểu đồ phân bổ giờ theo thẻ và dự án trong Metrics (muốn xem theo dự án hoặc thẻ thì mở Metrics của dự án, thẻ đó); riêng Finish Day có "Time Spent today by Tag" cho ngày hôm nay.
- Xuất / nhập CSV (chỉ có JSON và xuất worklog).
- Xuất lịch ra một link iCal để ứng dụng lịch khác đăng ký (không có chuỗi nào về tính năng này).
