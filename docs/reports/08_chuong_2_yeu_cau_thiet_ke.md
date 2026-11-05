# Chương 2. Yêu cầu và thiết kế hệ thống

Chương này phân tích yêu cầu và thiết kế hệ thống dựa trên hai nguồn: **khảo sát** các ứng dụng liên quan (mục 1.3) và **hướng dẫn thực hiện đồ án** (kiến trúc, MVC, bảo mật, luồng nghiệp vụ chính). Các ứng dụng tham khảo đã được khảo sát thực tế; ghi chú và ảnh chụp lưu ở `docs/archived/<tên ứng dụng>/` (không chèn vào báo cáo). Trong chương, nguồn được ghi tắt:

- **[V]** Vikunja: [ghi chú](../archived/vikunja/ghi_chu_khao_sat.md)
- **[SP]** Super Productivity: [ghi chú giao diện](../archived/super_productivity/ghi_chu_khao_sat.md), [ghi chú đọc mã](../archived/super_productivity/ghi_chu_doc_ma_nguon.md)
- **[FC]** FullCalendar và Schedule-X: [ghi chú](../archived/fullcalendar/ghi_chu_khao_sat.md)
- **[K]** Kanboard: [ghi chú](../archived/kanboard/ghi_chu_khao_sat.md)
- **[A]** Asana: [ghi chú](../archived/asana/ghi_chu_khao_sat.md)

Mỗi nội dung chỉ được mô tả đầy đủ ở một chỗ, các chỗ khác dẫn mã: ràng buộc và cách tính ở quy tắc nghiệp vụ (BR, mục 2.1.6), hành vi kiểm thử được ở tiêu chí chấp nhận (US, mục 2.1.2), chức năng ở yêu cầu chức năng (FR, mục 2.1.4), bố cục và lý do giao diện ở mục 2.6. Use case, user story, yêu cầu chức năng, quy tắc nghiệp vụ và module đều xếp theo cùng chín nhóm: Tài khoản, Việc, Tổ chức việc, Dự án, Tài liệu, Lập kế hoạch, Tích hợp lịch và email, Thông báo và báo cáo, Lịch sử và khôi phục, cùng nhóm Quản trị. Mã là định danh cố định: mục bổ sung sau được đánh số tiếp (từ UC36, US30, FR36, BR32) và đặt vào đúng nhóm, nên trong một nhóm mã có thể không liền nhau.

**Bảng 2.1. Quyết định thiết kế và nguồn tham khảo**

| # | Nội dung | Nguồn khảo sát | Quyết định | Xem |
| --- | --- | --- | --- | --- |
| 1 | Dự án, việc, việc con | [V] `pkg/models` (`project`, `tasks`, `label`), `vikunja/02-list-view.png`, `04-task-detail.png`; [A] `asana/10-task-detail.png` | Giữ dự án, việc, việc con. Đổi: việc con là cột `parent_id` một cấp (Vikunja dùng bảng quan hệ 11 kiểu, nhiều cấp), có hạn và người được giao riêng. Bỏ nhãn (thành field Labels, dòng 8), cộng tác viên (muốn làm chung thì đưa việc vào dự án), mức ưu tiên 0–5 và nhắc riêng từng việc. | BR04, BR05 |
| 2 | Trạng thái và cột của Board | [V] bucket To-Do, Doing, Done và `done_bucket_id` (`vikunja/03-kanban.png`); [A] cột là section, hoàn thành bằng Mark complete (`asana/03-board.png`) | Đổi: chỉ ba trạng thái `inbox`, `todo`, `done`; cột Board là section (dòng 7) nên kéo thẻ không đổi trạng thái. Vikunja phải giữ `done` và bucket khớp nhau; tách hai thứ ra thì không thể lệch. Không giới hạn số thẻ mỗi cột. | BR02, BR09 |
| 3 | Vai trò trong dự án | [V] Read, Write, Admin; chia sẻ theo người dùng, team, link (`vikunja/06-share.png`); [A] Project admin, Editor, Commenter, Viewer (`asana/12-share-roles.png`) | Giữ ba mức Chủ dự án, Biên tập, Chỉ xem (tương ứng Admin, Write, Read). Giữ mời bằng link nhưng là **link mời** (người mở phải đăng nhập hoặc đăng ký rồi mới thành thành viên), không phải link chia sẻ công khai; mời được cả email chưa có tài khoản. Bỏ team và Commenter: Biên tập trở lên mới bình luận, Chỉ xem chỉ đọc (BR15), nên không cần thêm một mức. Mỗi dự án đúng một Chủ dự án. | 2.1.1, BR12, BR32 |
| 4 | Hạn chót tách khỏi giờ làm | [V] `due_date`, `start_date`, `end_date` cùng nằm trên việc; [SP] `PlannerDay` tách `tasks` (xếp cho ngày) và `deadlineTasks` (hạn rơi vào ngày) | Đổi: `tasks.due_at` và bảng `time_blocks`; một việc có nhiều khối giờ vì việc lớn làm trong nhiều buổi. `start_date` (chỉ ngày) chỉ để vẽ dải trên Calendar, Timeline, không thay khối giờ. | BR06, BR17 |
| 5 | Inbox | [SP] Inbox kèm số việc chưa xếp; [V] Inbox là dự án mặc định (`vikunja/01-projects.png`); [A] việc được giao vào thẳng "Recently assigned" (`asana/15-my-tasks.png`) | Đổi: Inbox là trạng thái `inbox`, không phải dự án, nên gán dự án không phải di chuyển việc. Inbox nhận sự kiện lịch (tự vào khi nguồn bật "Gửi vào Inbox") và việc người khác giao (email người dùng tự chuyển tiếp vào thẳng My tasks hoặc một dự án, vì đã được phân loại khi chuyển tiếp); người nhận xác nhận rồi việc mới vào My tasks và Schedule. Việc được giao vẫn hiện trên bảng dự án với nhãn Pending trong lúc chờ, để trưởng nhóm không tưởng việc biến mất. | BR01, BR03, FR08 |
| 6 | Thêm việc | [SP] thanh Add task (ghi chú, dự án, lịch, Tags, Estimate, Repeat); [A] nút Add task tách đôi và dòng Add task trong section | Theo Asana: nút Add task (Task, Milestone) ở đầu My tasks, trang dự án và dòng Add task trong từng nhóm; việc tự tạo là `todo` ngay. Không có hộp nhập nhanh toàn cục như SP, không Estimate, Repeat, cú pháp gõ tắt. | BR01, FR03 |
| 7 | Section | [A] My tasks có Recently assigned, Do today, Do next week, Do later; dự án có section tự đặt; section hiện như dropdown trong panel (`asana/02-list.png`, `15-my-tasks.png`, `46-section-dropdown.png`) | Đổi: section là option của một field single-select do hệ thống tạo (một cho My tasks mỗi người, một cho mỗi dự án), nên Board theo section hay theo field khác là một cơ chế. Mỗi nơi bắt đầu với một section. Bỏ ba section theo thời gian: Schedule và Group by Due date đã làm việc đó, và "Do today" của hôm qua tự sai vào hôm nay. | BR09 |
| 8 | Trường tùy chỉnh (field) | [A] Add field 12 kiểu và "Choose from library", gói Free chỉ có Priority (`asana/26-field-types.png`, `44-add-field.png`); [V] bảng `labels`, `label_tasks` | Đổi: năm kiểu Single-select, Multi-select, Number, Text, Date; không có thư viện dựng sẵn, người dùng tự lưu field đã tạo thành mẫu (Saved fields) để dùng lại, không có Priority. Field cá nhân (tạo ở My tasks) và field dự án. Giá trị lưu JSON `field_values`, không dùng EAV. Thêm field hệ thống Story points ở mỗi dự án để so độ lớn việc giữa thành viên (khác Estimate: thời gian đã thể hiện bằng khối giờ). | BR10, FR16 |
| 9 | My tasks | [A] My tasks gom việc mọi dự án; List, Board; Filter, Sort, Group, Options (`asana/15-my-tasks.png`) | Giữ bố cục Asana. Đổi: cột Task visibility gộp hai cột Projects và Task visibility; thêm cột Planned (khối giờ kế tiếp hoặc Missed); bỏ Collaborators, Share. Chỉ gom việc đã rời Inbox. | FR09 |
| 10 | Nhiều view (tab) | [A] menu tab, nút "+", panel Options, Save view (`asana/40-tab-menu.png`, `41-add-view.png`, `42-view-options.png`, `43-show-hide-columns.png`, `47-save-view-menu.png`, `48-add-filter.png`); [V] `project_views` kèm `filter` JSON | Giữ: mỗi tab là một dòng `views` của My tasks hoặc dự án. Đổi: My tasks lưu ngay; dự án giữ thay đổi tạm tới Save view để một người lọc thử không đổi màn hình cả nhóm, Revert to last save bỏ thay đổi tạm. Bỏ Add subgroup, Make a copy, Save as a new tab và đổi icon tab: nhóm 4–7 người không quản lý nhiều phiên bản view, cùng việc đó làm được bằng thêm tab rồi chỉnh. | BR11, FR12 |
| 11 | Timeline, phụ thuộc, mốc | [A] Timeline (`asana/50-timeline.png`), Gantt (`51-gantt.png`), Dependencies (`52-add-dependency.png`, `53-dependency-detail.png`), Milestone (`49-task-menu.png`, `54-milestone-detail.png`); [V] `precedes`, `follows` và view Gantt | Đổi: gộp Timeline và Gantt thành một view Timeline của dự án (bảng bên trái, thanh bên phải). Một kiểu phụ thuộc "xong mới bắt đầu", cùng dự án, không vòng lặp; xung đột tô đỏ, không tự dời. Mốc là việc có cờ `is_milestone`. Bỏ baseline, đường găng và các kiểu phụ thuộc khác. | BR07, BR08, FR14 |
| 12 | Tài liệu | [A] tab Files (`asana/57-files-list-options.png` đến `60-files-group.png`), tab Page (`56-page-tab.png`), Overview (`55-overview-milestones.png`) | Đổi: Files thành Documents (tệp, link, page của My tasks hoặc dự án, có field như việc để gom theo môn học); giữ tab Page là một page được ghim; bỏ Overview (mô tả viết trên một Page, thành viên đã có ở nút Share, mốc đã có trên các view); bỏ cột Size. | BR16, FR22, FR23 |
| 13 | Màn hình lập kế hoạch | [SP] "Schedule day panel" có vùng thả "Drop tasks here to schedule them"; [FC] demo External Dragging (`fullcalendar/01-external-dragging.png`) | Giữ: danh sách chờ và lưới giờ chia đôi, kéo việc vào lưới. | FR24 |
| 14 | Thư viện lưới giờ | [FC] FullCalendar 7.1.3 (MIT) chạy thử đủ kéo từ ngoài, dời, giãn khối; [SP] tự viết khoảng 3.000 dòng trong bốn tệp; [FC] Schedule-X: kéo thả, resize là premium | Chọn FullCalendar (mục 3.5). | — |
| 15 | "Đã xếp / Có sẵn" | [SP] `planner.selectors.ts`, `calculate-available-hours.ts` | Giữ cách tính; có sẵn theo giờ làm việc riêng từng ngày (có ngày nghỉ). Bỏ khoảng nghỉ trưa của SP. | BR20 |
| 16 | Khối giờ lỡ | [SP] nút "Reschedule all" cho việc đã xếp mà qua ngày | Giữ ý tưởng. Đổi: "lỡ" suy ra từ khối giờ, không thêm trạng thái, không tự dời; Reschedule dời chính khối lỡ. Hoàn thành sớm thì trả lại giờ còn lại. | BR21, BR22 |
| 17 | Nguồn lịch `.ics` | [SP] form iCal (`super_productivity/14-ical-config.png`), `is-likely-ical.ts`, lỗi chỉ ghi tên máy chủ | Giữ: nhiều nguồn có tên, màu, chỉ đọc, kiểm tra nội dung, giấu link. Bỏ lọc tiêu đề bằng biểu thức, nhắc trước sự kiện, tự nhập sự kiện hôm nay. | BR24, NFR04, NFR05 |
| 18 | Sự kiện lặp, trùng, cả ngày | [SP] `get-relevant-events-from-ical.ts`, `schedule.model.ts` | Giữ cách nhận diện `UID` kèm mốc lần lặp; khóa là (nguồn, `UID`, `recurrence_id`). | BR24 |
| 19 | Chuyển sự kiện thành việc | [SP] `getAddTaskData`, `generateCalendarTaskId`, nút "+" (`super_productivity/15-ical-desktop-coursera.png`) | Giữ tiêu đề, mô tả, hạn. Không chép thời lượng thành ước tính, không cập nhật việc theo sự kiện về sau (SP làm cả hai). Đổi: Convert to task trên Schedule tạo `todo` vào thẳng My tasks vì người dùng đã chủ động chọn sự kiện. | BR25 |
| 20 | Nhận email thành việc | [K] plugin Mailgun, SendGrid (webhook, ánh xạ tiêu đề, nội dung, tệp; yêu cầu email người gửi trùng hồ sơ); [A] `x@mail.asana.com`, `x+<mã dự án>@mail.asana.com`, nhận diện theo email người gửi (`asana/39-project-emails.png`) | Đổi: mỗi người dùng có địa chỉ nhận mang token bí mật, vừa xác định người dùng vừa là bằng chứng quyền gửi; nhận diện theo email người gửi không dùng được khi chuyển tiếp thư trường từ hộp thư khác email đăng ký, và email người gửi giả được. Thêm xác thực chữ ký và độ mới, chống trùng theo (người dùng, Message-ID); email không có tiêu đề vẫn tạo việc. | BR26, FR30 |
| 21 | Xuất lịch | Nhu cầu của nhóm; [SP] đẩy khối giờ lên Google Calendar bằng OAuth, phải gộp lần ghi và giới hạn 3 yêu cầu song song | Đổi: link `.ics` bí mật một chiều, không OAuth, không gọi API của Google. | BR27 |
| 22 | Giờ làm việc và Do not disturb | [A] Do not disturb: tạm dừng, khung giờ không nhận thông báo, ngày nghỉ Mon…Sun (`asana/64-do-not-disturb.png`) | Đổi: không có cài đặt Do not disturb riêng; giờ làm việc từng ngày (đã cần cho Schedule) quyết định lúc gửi thông báo. Bỏ tạm dừng, Resume và ô chọn nhịp email tổng hợp: đã chỉ gửi trong giờ làm việc, có một email buổi sáng và @mention gom tối đa 2 giờ một lần, nên không bị dội email; muốn im hẳn thì tắt công tắc. | BR29 |
| 23 | Dashboard | [A] Dashboard dự án và My tasks, trang "Chart data" khi bấm một số (`asana/05-dashboard.png`, `61-mytasks-dashboard.png`, `62-project-dashboard.png`, `63-dashboard-chart-data.png`) | Giữ: tab dựng sẵn, bốn số, Task completion over time, bấm số ra danh sách việc. Đổi: mỗi dashboard trả lời một câu hỏi (dự án: tiến độ, chia việc có đều, mốc nào có nguy cơ trễ; My tasks: mình đang chậm ở đâu); bảng Contribution thay Upcoming by assignee; bỏ Add widget, donut; chỉ dùng thuộc tính có sẵn. | US28, BR30 |
| 24 | Trao đổi | [A] bình luận trong việc (Comments / All activity, reply một cấp, ghim, reaction, @mention), tab Messages của dự án, status update, Inbox gom thông báo (`asana/07-messages.png`, `10-task-detail.png`, `16-inbox.png`); [V] `task_comments` | Giữ: bình luận trong việc dự án, tab Messages (chủ đề không thuộc việc nào, gửi mọi thành viên, trả lời bên dưới), @mention thành viên. Đổi: thông báo đi theo email tổng hợp đã có chứ không vào Inbox, vì Inbox ở đây chứa việc chờ phân loại chứ không phải thông báo. Bỏ reply lồng, reaction, ghim, rich text và tệp trong bình luận, tin nhắn riêng, chat thời gian thực, status update, join/leave luồng. All activity không trộn vào luồng bình luận mà thành tab History riêng (dòng 25). | US15, US16, BR15 |
| 25 | Lịch sử, khôi phục, đóng góp | Nhu cầu của nhóm đồ án (lỡ tay xóa, phát hiện muộn nội dung bị ghi đè, cuối kỳ phải chứng minh ai làm gì); [A] All activity trong panel việc (`asana/10-task-detail.png`) | Thêm: mỗi thay đổi quan trọng ghi một dòng `audit_logs` kèm giá trị cũ và mới. Từ đó có thông báo Undo ngay sau khi xóa, tab History của việc và page (khôi phục một giá trị cũ), panel Activity của dự án, Trash giữ 30 ngày, bảng Contribution trong Dashboard dự án kèm xuất minh chứng. Không ghi thao tác chỉ xem, đổi bộ lọc, dời khối giờ; gộp các lần sửa liên tiếp trong 5 phút. | BR36–BR39 |
| 26 | Chuyển sang dễ | Nhu cầu của trưởng nhóm (đang phân công bằng Google Sheet) | Thêm: Import CSV vào dự án có màn xem trước, ghép cột, báo dòng lỗi, cả lần nhập là một lô hoàn tác được; Export CSV theo bộ lọc đang xem; người dùng tự lưu một dự án đã dựng thành mẫu (Save as template) và chọn ở New project. Không nhập từ Trello/Asana. | BR33–BR35 |

## 2.1. Yêu cầu hệ thống

### 2.1.1. Tác nhân và phân quyền

**Bảng 2.2. Danh sách tác nhân**

| Tác nhân | Loại | Mô tả |
| --- | --- | --- |
| Khách | Người | Chưa đăng nhập; đăng ký, đăng nhập, mở link mời vào dự án (phải đăng nhập hoặc đăng ký mới tham gia được) |
| Người dùng | Người | Đã đăng nhập; toàn quyền với việc cá nhân, cài đặt, nguồn lịch, địa chỉ email nhận việc và link xuất lịch của mình; quyền trong từng dự án theo vai trò (bảng dưới) |
| Quản trị viên | Người | Người dùng có thêm quyền quản lý tài khoản và xem nhật ký thao tác (chỉ siêu dữ liệu, không nội dung) |
| Bộ lập lịch (Scheduler) | Hệ thống (thời gian) | Chạy định kỳ: đồng bộ nguồn `.ics` mỗi 15 phút; gửi email nhắc, email buổi sáng và email @mention gom lại (kiểm tra mỗi phút); mỗi ngày xóa hẳn mục đã nằm trong Thùng rác quá 30 ngày |
| Máy chủ nguồn `.ics` | Hệ thống ngoài | Trả tệp lịch qua HTTP(S) khi được đồng bộ |
| Dịch vụ email đến | Hệ thống ngoài | Gửi email nhận được tới hệ thống qua webhook |
| Ứng dụng lịch ngoài | Hệ thống ngoài | Google Calendar hoặc tương đương, định kỳ tải link `.ics` xuất của người dùng |

Chủ dự án, Biên tập, Chỉ xem không phải tác nhân riêng mà là vai trò của Người dùng trong từng dự án (gán cho từng cặp người dùng – dự án), tương ứng ba mức quyền Admin, Write, Read của Vikunja [V]:

**Bảng 2.3. Ma trận phân quyền theo vai trò**

| Chức năng | Chủ dự án | Biên tập | Chỉ xem |
| --- | :---: | :---: | :---: |
| Xem dự án, việc và mọi view (kể cả Dashboard, Documents, Page, Messages), đọc bình luận | ✓ | ✓ | ✓ |
| Xem History, Activity, bảng Contribution; Export CSV, xuất minh chứng đóng góp | ✓ | ✓ | ✓ |
| Bình luận việc, gửi và trả lời message; sửa, xóa của chính mình | ✓ | ✓ | |
| Tạo, sửa, hoàn thành, giao việc; quản lý section, field, view (kể cả Save view), phụ thuộc, tài liệu và page của dự án; Import CSV | ✓ | ✓ | |
| Xóa việc | ✓ | ✓ (việc do mình tạo) | |
| Hoàn tác ngay (Undo) | ✓ (thao tác của mình) | ✓ (thao tác của mình) | |
| Undo import ở dòng Activity | ✓ (mọi lần nhập) | ✓ (lần mình nhập) | |
| Khôi phục giá trị cũ từ History | ✓ | ✓ | |
| Khôi phục từ Trash (Trash của mỗi người chỉ có mục người đó xóa) | ✓ (mục do mình xóa) | ✓ (mục do mình xóa) | |
| Restore mục người khác xóa, từ dòng xóa trong Activity | ✓ | | |
| Sửa thông tin, lưu trữ, xóa dự án | ✓ | | |
| Mời (email hoặc link), thu hồi lời mời, đổi vai trò, gỡ thành viên | ✓ | | |

Việc cá nhân (không thuộc dự án) chỉ người phụ trách xem được. Người Chỉ xem vẫn lọc, sắp xếp, nhóm trong view của dự án cho riêng mình (thay đổi tạm, BR11) nhưng không lưu view. Quản trị viên **không** xem nội dung việc của người khác, kể cả trong nhật ký (chỉ thấy ai, hành động, loại đối tượng, thời điểm, IP). Mọi thao tác khôi phục cũng được ghi nhật ký nên khó lạm dụng quyền khôi phục của Biên tập. Mọi kiểm tra quyền thực hiện ở máy chủ bằng Policy, không dựa vào ẩn/hiện nút.

### 2.1.2. User story và tiêu chí chấp nhận

**Bảng 2.4. Danh sách user story và tiêu chí chấp nhận**

| Mã | Câu chuyện | Tiêu chí chấp nhận |
| --- | --- | --- |
| | **Tài khoản** | |
| US30 | Là người dùng mới, tôi muốn được dẫn qua vài bước đầu để không thấy app trống và biết bắt đầu từ đâu. | Lần đầu đăng nhập hiện hướng dẫn ba bước, có thanh tiến độ "1/3": (1) đặt giờ làm việc (sẵn thứ Hai đến thứ Sáu 08:00–17:00, sửa được); (2) dán link `.ics` (gợi ý lấy link lịch Moodle; dán sai thì báo lỗi như US23); (3) xếp việc đầu tiên vào lưới giờ (chưa có việc nào thì gõ tên việc ngay trong bước). Mỗi bước có Skip; xong hoặc bấm "Skip all" thì không hiện lại (BR40). Mở lại được từ menu tài khoản. Người vào từ link mời làm hướng dẫn sau khi đã vào dự án. |
| | **Việc** | |
| US01 | Là người dùng, tôi muốn thêm một việc ngay trong My tasks hoặc dự án để không quên. | Bấm nút Add task ở đầu trang (thêm vào nhóm đầu tiên) hoặc dòng Add task trong một nhóm; tiêu đề bắt buộc, tối đa 255 ký tự, rỗng thì báo lỗi. Enter thì việc ở `todo`, nằm đúng nhóm đó (nhận section hoặc giá trị field của nhóm), không qua Inbox (BR01); trong trang dự án việc thuộc dự án đó. Hạn, người phụ trách, field, mô tả sửa sau trong panel chi tiết. |
| US02 | Là thành viên Biên tập, tôi muốn chia việc thành việc con có hạn và người làm riêng, và thấy chúng ngay trong danh sách. | Việc con có hạn (ngày, giờ) và người được giao là thành viên dự án; việc cá nhân chỉ giao việc con cho chính mình (BR04). Trong List, dòng có việc con hiện mũi tên và số việc con đã xong trên tổng; mở ra là các dòng thụt vào (vòng tròn hoàn thành, tên sửa được, hạn, người được giao ở dự án) và dòng "Add subtask". Mặc định thu gọn hay mở theo Options của view; mũi tên từng dòng chỉ đổi tạm, không lưu. |
| US03 | Là chủ dự án, tôi muốn đặt các mốc (demo, nộp báo cáo) và thứ tự giữa các việc để cả nhóm biết sắp tới mốc nào và việc nào đang chờ việc nào. | Menu của nút Add task có Milestone (ở dự án và My tasks): gõ tên rồi Enter thì mốc vào nhóm đầu và panel mở để đặt hạn. Menu "…" của panel có Convert to milestone / Convert to task. Mốc có nhãn "◇ Milestone", không có ngày bắt đầu, hiện hình thoi ở mọi view và hàng Due của Schedule (BR07). Panel có dòng Dependencies (Blocked by, Blocking; Add dependencies tìm việc cùng dự án, việc gây vòng lặp không được liệt kê); việc bị chặn hiện đồng hồ cát, ngày xung đột tô đỏ (BR08). |
| US04 | Là người dùng, tôi muốn phân loại những gì vào Inbox để chỉ việc thật mới vào kế hoạch. | Thanh bên hiện số mục trong Inbox. Gán dự án rồi bấm Convert to task (hoặc chỉ Convert to task) thì việc sang `todo`, rời Inbox và vào section đầu của My tasks (BR02); mục không phải việc thì xóa ngay, kèm Undo trong thông báo (BR37). Filter theo nguồn (từng nguồn lịch theo tên, email, việc được giao), chọn nhiều, hiện số lượng, có nút xóa bộ lọc; Sort mới nhất, cũ nhất, hạn gần nhất (việc không có hạn xếp cuối). |
| US05 | Là thành viên dự án, tôi muốn việc được giao cho mình vào Inbox để xem và xác nhận trước khi đưa vào kế hoạch; là trưởng nhóm, tôi muốn việc vừa giao vẫn nằm trên bảng dự án để biết ai chưa nhận. | Việc được người khác giao vào Inbox của tôi kèm dự án và người giao (BR03). Trên mọi view của dự án, việc nằm ở section đã chọn với nhãn **Pending** cạnh tên người nhận. Tôi bấm Accept thì việc sang `todo`, mất nhãn, hiện ở My tasks và Schedule của tôi; bấm Decline thì việc bỏ người phụ trách, sang `todo` và vẫn ở bảng dự án, không bị xóa. Việc Pending quá 2 ngày được nhắc trong email buổi sáng của người giao (BR29). |
| | **Tổ chức việc** | |
| US06 | Là người dùng, tôi muốn xem mọi việc của mình ở một nơi và tự sắp xếp theo ý mình. | My tasks liệt kê việc tôi phụ trách ở mọi dự án và việc cá nhân, trừ việc còn ở Inbox, qua các tab List, Board, Calendar, Dashboard, Documents. Bắt đầu với một section Recently assigned; thêm, đổi tên (bấm vào tên), xóa section, kéo việc giữa section (BR09). Cột mặc định Due date, Planned, Task visibility và các field single-select; Planned hiện khối giờ kế tiếp hoặc "Missed", bấm vào mở Schedule. Sửa nhanh tên, hạn, dự án, giá trị field ngay trong dòng; bấm chỗ trống của dòng mở panel chi tiết; hoàn thành bằng vòng tròn hoặc Mark complete. |
| US07 | Là thành viên Biên tập, tôi muốn kéo thẻ việc giữa các section của bảng dự án để báo tiến độ cho nhóm. | Cột của Board là section (dự án mới có một section Untitled section, nhóm tự thêm như In progress). Thả thẻ vào cột thì section của việc đổi và được lưu, trạng thái không đổi (BR09). Người Chỉ xem không kéo hay sửa section được; máy chủ trả 403 dù gọi trực tiếp. |
| US08 | Là người dùng, tôi muốn tìm và lọc việc. | Lọc theo hoàn thành (chưa xong, đã xong), dự án hoặc người phụ trách, hạn (tuần này, tuần sau), giá trị field ("Add filter" chọn field rồi một hay nhiều giá trị; việc có một trong các giá trị đó được giữ); tìm theo tiêu đề; danh sách phân trang. |
| US09 | Là người dùng, tôi muốn phân loại việc theo môn học hoặc chủ đề bằng field rồi lọc, nhóm theo đó. | Nút "+" cuối hàng tiêu đề của List mở menu năm kiểu field và "Choose from library" (Course, Task type, Labels; field đã có không hiện lại). Hộp Add field có tên (bắt buộc), kiểu và, với kiểu select, option kèm màu. Bấm tên cột để sửa hoặc xóa field (có bước xác nhận). Field tạo ở My tasks có biểu tượng khóa, chỉ mình thấy; field dự án mọi thành viên thấy (BR10). Đặt giá trị trong panel hoặc ô của dòng; lọc, sắp xếp, nhóm theo field. Lọc hoặc nhóm theo field Labels thay cho trang riêng của từng nhãn. |
| US10 | Là người dùng, tôi muốn lưu nhiều cách xem (view) cho My tasks và dự án để chuyển nhanh giữa chúng. | Thanh tab mặc định List, Board, Calendar, Dashboard, Documents (dự án thêm Timeline và Messages, mở List trước). "+" thêm List, Board, Calendar, Documents, Page hoặc Timeline (dự án) bao nhiêu lần cũng được, Dashboard và Messages (dự án) tối đa một tab; tab mới mở ngay ô đổi tên. Bấm tab đang mở có Rename, Remove (dự án thêm Set as default); kéo tab để đổi thứ tự; List cuối cùng không xóa được. Options mở panel bên phải (View name, Show/hide columns, Filters, Sorts, Groups, Subtasks, Import CSV ở dự án, Export CSV ở List). Mỗi tab nhớ cấu hình riêng; My tasks lưu ngay. Ở dự án, thay đổi là tạm và chỉ mình thấy; cuối panel hiện Save view (lưu cho mọi thành viên) và Revert to last save (bỏ thay đổi tạm) (BR11). |
| US11 | Là người dùng, tôi muốn xem việc theo hạn chót trên lịch tuần hoặc tháng để thấy tuần nào dồn việc và dời hạn nhanh. | Tab Calendar đặt việc vào ngày hạn; việc có ngày bắt đầu là một dải tới ngày hạn (các dải xếp thành hàng không đè nhau, sang tuần sau thì cắt), mốc là hình thoi, việc quá hạn tô đỏ, việc đã xong gạch ngang. Xem theo tuần (mặc định, từ thứ Hai) hoặc tháng, có Today và hai mũi tên. Kéo việc sang ngày khác thì ngày bắt đầu và hạn dời cùng số ngày, giữ giờ hạn. Khay "No date (n)" chứa việc chưa có hạn, kéo vào một ngày để đặt hạn; "Add task" trong mỗi ngày tạo việc có hạn là ngày đó. |
| US12 | Là thành viên dự án, tôi muốn thấy các việc của dự án trên trục thời gian cùng thứ tự phải làm để biết việc nào trễ kéo theo việc nào. | Tab Timeline có bảng bên trái (tên kèm vòng tròn, đồng hồ cát hoặc hình thoi; người phụ trách; ngày; Bị chặn bởi; thu gọn được còn cột tên) gom theo section hoặc Group của view, và mỗi việc có hạn là một thanh từ ngày bắt đầu tới hạn (không có ngày bắt đầu thì dài một ngày); zoom Days, Weeks, Months, Today. Kéo thân thanh dời cả hai ngày, kéo hai đầu đổi từng ngày (bước một ngày, giữ giờ hạn). Kéo chấm sau thanh thả lên việc khác thì việc đó chờ việc này; mũi tên đỏ khi xung đột (BR08); bấm mũi tên để gỡ; nối vòng hoặc nối trùng bị từ chối kèm thông báo. Có khay "No date (n)", Add task theo nhóm, Add section, Filter, Sort, Group như List. |
| US31 | Là người dùng, tôi muốn xuất danh sách việc ra file CSV để mở bằng Excel hoặc nộp kèm báo cáo. | Panel Options của List (My tasks và dự án) có Export CSV, mở hộp nhỏ: Rows (Current view / All tasks), Columns (Shown / All), Include subtasks; xuất theo sắp xếp hiện tại; tên file có tên nơi xuất và ngày; Excel mở đúng tiếng Việt (BR34). Người Chỉ xem cũng xuất được. |
| | **Dự án** | |
| US13 | Là chủ dự án, tôi muốn tạo dự án từ mẫu và mời cả nhóm, kể cả bạn chưa có tài khoản. | Người tạo là Chủ dự án. Hộp New project chọn Blank hoặc **một mẫu tôi đã lưu** từ dự án cũ (section, field, tab, mốc dựng sẵn, BR35). Hộp Share mời bằng email bất kỳ kèm vai trò Biên tập hoặc Chỉ xem, hoặc bật **invite link** (chọn vai trò, sao chép, tắt để thu hồi); lời mời đang chờ hiện riêng, thu hồi được; đổi vai trò, gỡ thành viên (có xác nhận); không mời trùng thành viên hiện có; không gỡ hay hạ vai trò Chủ dự án duy nhất (BR12, BR32). |
| US32 | Là trưởng nhóm, tôi muốn nhập bảng phân công từ Google Sheet để không phải gõ lại từng việc. | Panel Options của view dự án có Import CSV, mở hộp thoại hai cột: bên trái tải file hoặc dán nội dung CSV rồi ghép cột, bên phải là bảng xem trước. Ghép cột của file với Title (bắt buộc), Assignee (email), Due date, Section, Description, Story points (tự đoán theo tên cột, đổi được); báo từng dòng lỗi (thiếu tiêu đề, ngày sai định dạng, email không phải thành viên hoặc là thành viên Chỉ xem) và cho bỏ qua dòng lỗi. Bấm Import thì các dòng hợp lệ thành việc `todo`; xong hiện "n tasks imported · Undo", Undo xóa cả lô (BR33). |
| US33 | Là người được mời, tôi muốn bấm link trong email hoặc link nhóm gửi qua Zalo để vào thẳng dự án. | Mở link mời khi đã đăng nhập: hiện tên dự án, người mời, vai trò, nút Join. Chưa đăng nhập: chuyển tới đăng nhập hoặc đăng ký (email điền sẵn nếu là lời mời theo email), xong thì quay lại và vào dự án. Link đã hết hạn, bị thu hồi hoặc đã dùng (lời mời theo email) thì báo rõ và gợi ý xin link mới (BR32). |
| US14 | Là người dùng, tôi muốn tìm, lọc và gắn sao dự án để chỉ những dự án hay dùng hiện trên thanh bên. | Trang Projects có ô tìm theo tên; lọc Owner (chọn nhiều), Your role, Status (Active, Archived), Starred; sắp xếp Name, Due soonest, Progress (dự án đã lưu trữ luôn xếp cuối); có Clear và thông báo khi không có dự án phù hợp. Bấm sao ở dòng dự án (trừ dự án đã lưu trữ) thì dự án hiện trong mục Starred của thanh bên, bấm lần nữa thì gỡ; mục Starred thu gập được và nhớ trạng thái; chưa gắn sao dự án nào thì mục này gợi ý vào Projects. |
| US15 | Là thành viên dự án, tôi muốn bình luận ngay trong một việc và nhắc tên đồng đội để trao đổi đúng việc đó mà không phải nhắn ở chỗ khác. | Panel chi tiết của việc dự án có mục Comments ở cuối (việc cá nhân không có): danh sách phẳng theo thời gian, mỗi bình luận có avatar, tên, giờ, "(edited)" nếu đã sửa; link http, https tự thành liên kết. Gõ "@" kèm đầu tên thì hiện thành viên dự án để chọn; tên được nhắc tô đậm. Gửi bằng nút Comment hoặc Ctrl+Enter; nội dung rỗng không gửi. Người viết sửa, xóa bình luận của mình. Người Chỉ xem và dự án đã lưu trữ chỉ đọc; máy chủ trả 403 dù gọi trực tiếp (BR15). |
| US16 | Là thành viên dự án, tôi muốn gửi một thông báo chung cho cả nhóm (kế hoạch sprint, lịch họp) không gắn với việc nào. | Tab Messages của dự án có ô "Send message to members" mở form Subject (bắt buộc, tối đa 255 ký tự) và nội dung (bắt buộc, @mention như US15); gửi thì message hiện cho mọi thành viên. Mỗi message có dòng "Visible to the members of …", tiêu đề, "Started … by …", nội dung và các trả lời bên dưới (cùng ô bình luận của US15). Message có bài mới nhất (message hoặc trả lời) xếp đầu. Người viết xóa được message (có xác nhận), các trả lời bị xóa theo. Chưa có message thì hiện hướng dẫn dùng. |
| | **Tài liệu** | |
| US17 | Là sinh viên, tôi muốn gom tệp, link và ghi chú của một môn hay một dự án về một chỗ, và ghim trang hay dùng lên thanh tab. | Tab Documents của My tasks và dự án liệt kê tệp, link và page của nơi đó, kể cả tệp đính kèm của các việc và tệp trong page; xem dạng thẻ hoặc danh sách; lọc theo loại (ảnh, PDF, tệp khác, link, page), nguồn và field; nhóm theo File type, File source hoặc field single-select; sắp xếp mới nhất, cũ nhất, tên. Nút Add: Upload a file (hoặc thả tệp vào trang), Add a link (chỉ http, https), New page. Đặt được giá trị field (ví dụ Course) cho tệp và page ngay ở cột của danh sách Documents; trong page không có ô field. Page mở trong editor, có mẫu khi trống, tự lưu; khung Outline bên trái liệt kê các tiêu đề H1–H3 (thụt lề theo cấp), bấm một dòng thì nhảy tới tiêu đề đó, page chưa có tiêu đề thì gợi ý "Add headings to make an outline", thu gọn được và trình duyệt nhớ trạng thái. Pin to tab biến page thành một tab Page; Remove from tabs chỉ bỏ ghim; xóa page thì bỏ luôn tab ghim nó (BR16). Khi có người khác đang mở page để sửa, đầu page hiện "X is editing this page"; không sửa đồng thời theo thời gian thực, bản bị ghi đè lấy lại ở nút History của page (BR41, US35). |
| | **Lập kế hoạch** | |
| US18 | Là người dùng, tôi muốn kéo một việc vào khung giờ 09:00–11:00. | Kéo việc từ cột Waiting thả vào lưới giờ tạo khối bắt đầu tại ô thả, dài 60 phút; khối chồng lên sự kiện bận thì cảnh báo nhưng vẫn lưu (BR18); tải lại trang vẫn còn khối. Hàng Due phía trên lưới hiện hạn các việc của tôi: kéo chip sang ngày khác đổi hạn (giữ giờ), kéo chip vào lưới tạo khối và chip ở lại ngày cũ (mốc không tạo khối); thả việc từ Waiting vào hàng Due thì đặt hạn. |
| US19 | Là người dùng, tôi muốn kéo giãn hoặc dời khối giờ. | Kéo cạnh dưới đổi giờ kết thúc, kéo thân khối đổi giờ bắt đầu (bước 15 phút); giờ kết thúc phải sau giờ bắt đầu (BR17). Không dùng chuột thì xếp việc bằng nút "Put in first free slot" ở mỗi dòng Waiting. |
| US20 | Là người dùng, tôi muốn biết hôm nay đã xếp bao nhiêu giờ so với giờ làm việc của mình. | Mỗi ngày hiện "Đã xếp x giờ / Có sẵn y giờ" theo BR20 (ngày nghỉ có sẵn 0 giờ); vượt thì tô cảnh báo. Giờ làm việc đặt riêng từng ngày trong hồ sơ. |
| US21 | Là người dùng, tôi muốn biết khối giờ nào mình đã bỏ lỡ và xếp lại dễ dàng để không sót việc. | Khối lỡ (BR21) hiện sọc đỏ kèm chữ "missed" và huy hiệu "n missed"; việc đó lên đầu Waiting kèm nhãn Missed, cột Planned ở My tasks hiện "Missed". Bấm khối lỡ có Mark complete, Reschedule (dời khối sang ô trống đầu tiên từ bây giờ, giữ độ dài), Remove block; "Reschedule all" xếp lại mọi việc lỡ; hệ thống không tự dời. Mark complete giữa một khối thì khối bị cắt về bây giờ và các khối chưa bắt đầu bị xóa (BR22). |
| US22 | Là người dùng, tôi muốn luôn thấy việc mình đã xếp cho lúc này và còn bao lâu để biết khi nào cần chuyển việc. | Thanh trên hiện việc có khối đang chạy: vòng tròn phần thời gian còn lại, tên việc, đếm ngược tới giờ kết thúc khối, nút Mark complete; xanh khi còn hơn 25%, vàng khi còn từ 25% trở xuống; nhiều khối cùng lúc thì hiện khối kết thúc sớm nhất kèm "+n" (BR23). Bấm tên việc mở panel chi tiết ngay trên trang đang xem. Không có khối đang chạy thì hiện "Next" kèm tên và giờ của khối kế tiếp. |
| | **Tích hợp lịch và email** | |
| US23 | Là người dùng, tôi muốn dán link `.ics` của trường để thấy giờ học trên lịch của mình. | Link hợp lệ (`http` hoặc `https`, nội dung bắt đầu bằng `BEGIN:VCALENDAR`) thì tải được và sự kiện hiện trên lưới giờ thành khối bận chỉ đọc theo màu nguồn; link sai, không phải lịch, quá lớn hoặc không tải được thì báo lỗi rõ ràng (không hiện nguyên link) và không lưu sự kiện (NFR04). Công tắc "Gửi vào Inbox" (mặc định bật) cho sự kiện mới tự vào Inbox (BR25). |
| US24 | Là người dùng, tôi muốn biến sự kiện "Hạn nộp đồ án" thành việc để theo dõi. | Bấm Convert to task trên Schedule tạo đúng một việc `todo` vào thẳng My tasks mang tiêu đề, mô tả và hạn của sự kiện (sự kiện cả ngày: hạn là cuối ngày đó); nếu sự kiện đã tự vào Inbox thì việc đó chuyển sang `todo`; bấm lần hai mở việc đã tạo (BR25). |
| US25 | Là người dùng, tôi muốn chuyển tiếp email deadline thành việc. | Email gửi tới địa chỉ riêng của tôi tạo một việc giao cho tôi trong My tasks; gửi tới địa chỉ của một dự án (`token+p<mã>`) thì việc vào thẳng dự án đó, không còn quyền Biên tập thì việc về Inbox: tiêu đề → tên (không có tiêu đề thì đặt "Không có tiêu đề"), nội dung → mô tả, tệp hợp lệ → tệp của việc; gửi lại cùng email (cùng Message-ID) không tạo trùng; địa chỉ lạ bị bỏ qua (BR26). Trong Cài đặt xem, sao chép và tạo lại được địa chỉ, sao chép địa chỉ của từng dự án; địa chỉ cũ ngừng nhận. |
| US26 | Là người dùng, tôi muốn xem kế hoạch của mình trong Google Calendar. | Trong Cài đặt có link `.ics` riêng để sao chép; Google Calendar đăng ký link thì thấy khối giờ đã xếp và hạn của việc chưa xong (BR27); bấm "Tạo lại link" thì link cũ trả 404. |
| | **Thông báo và báo cáo** | |
| US27 | Là người dùng, tôi muốn mỗi sáng biết hôm nay có gì, được nhắc trước và khi tới hạn, nhưng không bị làm phiền ngoài giờ làm việc. | Tab Notifications có ba phần, không có ô chọn nhịp hay nút tạm dừng: (1) bốn mốc nhắc theo hạn bật tắt riêng (1 ngày trước, 1 giờ trước, khi tới hạn, quá hạn 1 ngày), mỗi mốc có ví dụ giờ gửi thật; đây là cài đặt chung, việc không có mức nhắc riêng (BR28); (2) công tắc email buổi sáng **"Your day"** gửi lúc bắt đầu giờ làm việc: sự kiện và khối giờ hôm nay, việc tới hạn hoặc quá hạn, mục mới trong Inbox, @mention và trả lời chưa đọc, việc mình giao còn Pending quá 2 ngày; (3) công tắc "Email me about mentions and replies": trong ngày, @mention và trả lời mới gom lại gửi tối đa 2 giờ một lần; không có gì mới thì không gửi. Nút Send test email. Email chỉ gửi trong giờ làm việc (BR29); dời hạn thì nhắc theo hạn mới; việc đã xong hoặc bỏ hạn thì hủy nhắc còn lại. |
| US28 | Là người dùng, tôi muốn xem tổng quan để biết mình đang chậm ở đâu; là chủ dự án, tôi muốn biết tiến độ của nhóm và việc có được chia đều không. | Tab Dashboard của My tasks có bốn số Overdue, Due in 7 days, Missed blocks, Completed in 7 days; thanh việc chưa xong theo dự án (có "Only me") và theo section của My tasks; cột việc xong mỗi ngày trong 14 ngày (ghi giá trị trên đầu cột). Tab Dashboard của dự án có bốn số Completed, Incomplete, Overdue, Total tasks; bảng Contribution (Tasks done, Story points done kèm thanh, Share, Overdue, Due in 7 days; dòng Unassigned, dòng Total, dòng nhắc số việc chưa có Story points; chưa việc nào có điểm thì ẩn cột điểm và Share tính theo số việc); biểu đồ Task completion over time 28 ngày (rê chuột hoặc phím mũi tên để xem từng ngày); Upcoming milestones (nhãn At risk hoặc Overdue kèm lý do). Cách tính theo BR30. Bấm một số, thanh, cột hoặc ô của bảng mở danh sách các việc đó trong tab, có nút quay lại; bấm một việc mở panel chi tiết; đánh dấu xong trong danh sách không làm dòng biến mất. Số liệu đổi ngay khi việc đổi. |
| | **Lịch sử và khôi phục** | |
| US34 | Là người dùng, tôi muốn hoàn tác ngay khi lỡ tay xóa. | Mọi thao tác xóa (việc, việc con, section, field, bình luận, message, tệp, link, page, nguồn lịch, dự án) và Import CSV hiện thông báo ở góc dưới "Task 'X' deleted · Undo", tự ẩn sau khoảng 6 giây, bấm Undo hoặc Ctrl+Z khi thông báo còn hiện thì khôi phục nguyên trạng (BR37). Đã ẩn thì lấy lại ở Trash (US37). |
| US35 | Là thành viên dự án, tôi muốn xem ai đã đổi gì trong một việc hoặc page và lấy lại nội dung cũ. | Panel chi tiết có tab History cạnh Comments, page có nút History: dòng thời gian mới nhất trước, mỗi dòng ghi người, giờ, trường và `cũ → mới`; mô tả và nội dung page dài thì có "View previous version". Nút **Restore this value** trên một dòng; nếu trường đã bị sửa tiếp sau đó thì hỏi xác nhận vì sẽ ghi đè. History của page có mỗi lần lưu một dòng, **View this version** và **Restore this version** (hỏi xác nhận). Khôi phục cũng thành một dòng mới trong History (BR36, BR37). Người Chỉ xem chỉ đọc. |
| US36 | Là trưởng nhóm, tôi muốn xem mọi thay đổi của dự án ở một chỗ. | Nút Activity ở đầu trang dự án mở panel bên phải (như panel Options): dòng thời gian toàn dự án, nhóm theo ngày: tạo, sửa, hoàn thành, xóa, khôi phục việc; mời, đổi vai trò, gỡ thành viên; thêm, xóa tài liệu, page, message; Import CSV. Lọc theo người; Show older để xem thêm; bấm một dòng mở việc hoặc page đó. Dòng xóa có Restore cho Chủ dự án (BR38). |
| US37 | Là người dùng, tôi muốn tìm lại thứ đã bị xóa mà phát hiện muộn. | Trash ở thanh bên, mỗi người một Trash chứa mục chính mình đã xóa (ở My tasks hay ở dự án): tên, loại, nơi, lúc xóa, số ngày còn lại; tìm theo tên, lọc theo nơi; Restore đưa mục về đúng chỗ cũ kèm việc con, bình luận, tệp đã bị xóa cùng nó. Mục tự xóa hẳn sau 30 ngày (BR38). Mục người khác xóa trong dự án: Chủ dự án khôi phục từ Activity. |
| US38 | Là thành viên dự án, tôi muốn có bằng chứng về phần việc từng người đã làm khi chia điểm. | Dashboard của dự án có bảng **Contribution** (mở rộng bảng Members của US28): mỗi thành viên có việc được giao, việc xong, Story points xong, số lần cập nhật việc, số bình luận và message; bấm một người mở danh sách việc và dòng Activity của người đó. Nút Export evidence xuất bản in được (PDF) gồm bảng, thời điểm và người xuất; Export CSV xuất bảng (BR39). |
| | **Quản trị** | |
| US29 | Là quản trị viên, tôi muốn khóa tài khoản và xem nhật ký để điều tra sự cố. | Tài khoản bị khóa không đăng nhập được (BR31); nhật ký liệt kê ai, hành động, loại đối tượng, thời điểm, IP, lọc được theo người, hành động và ngày; không hiện tiêu đề, mô tả hay giá trị của việc (BR36). |

### 2.1.3. Use case

Cột "Vai trò dự án" ghi vai trò tối thiểu khi use case tác động lên việc hoặc tài liệu của một dự án (2.1.1); với việc cá nhân, người phụ trách luôn có toàn quyền.

**Bảng 2.5. Danh sách use case**

| Nhóm | Mã | Use case | Tác nhân | Vai trò dự án | User story |
| --- | --- | --- | --- | --- | --- |
| Tài khoản | UC01 | Đăng ký | Khách | | |
| | UC02 | Đăng nhập, đăng xuất | Khách, Người dùng | | |
| | UC03 | Cập nhật hồ sơ, múi giờ, giờ làm việc từng ngày | Người dùng | | US20 |
| | UC36 | Làm hướng dẫn lần đầu ba bước | Người dùng | | US30 |
| Việc | UC04 | Thêm việc hoặc mốc (nút Add task, dòng Add task trong nhóm) | Người dùng | Biên tập | US01, US03 |
| | UC05 | Xem, sửa chi tiết việc: người phụ trách (giao việc), ngày bắt đầu, hạn, dự án, section, giá trị field, mô tả, chuyển thành mốc; sửa nhanh trong dòng | Người dùng | Biên tập | US03, US05, US06 |
| | UC06 | Hoàn thành, mở lại việc | Người dùng | Biên tập | US06 |
| | UC07 | Thêm, sửa việc con | Người dùng | Biên tập | US02 |
| | UC08 | Nối, gỡ phụ thuộc giữa việc | Người dùng | Biên tập | US03, US12 |
| | UC09 | Xóa việc | Người dùng | Biên tập (việc mình tạo) | US34 |
| | UC10 | Phân loại việc trong Inbox: gán dự án, Convert to task, xóa; nhận (Accept) hoặc từ chối (Decline) việc được giao | Người dùng | | US04, US05 |
| Tổ chức việc | UC11 | Xem việc qua view List, Board, Calendar, Timeline; tìm, lọc, sắp xếp, nhóm; kéo thả để đổi section, giá trị field, ngày | Người dùng | Chỉ xem (kéo thả: Biên tập) | US06–US08, US11, US12 |
| | UC12 | Thêm, đổi tên, xóa, sắp xếp tab view; chỉnh Options; Save view, Revert to last save | Người dùng | Biên tập (thay đổi tạm: Chỉ xem) | US10 |
| | UC13 | Thêm, đổi tên, xóa, sắp xếp section | Người dùng | Biên tập | US06, US07 |
| | UC14 | Thêm field (mới hoặc từ thư viện), sửa tên và option, xóa field | Người dùng | Biên tập | US09 |
| | UC37 | Xuất danh sách việc ra CSV | Người dùng | Chỉ xem | US31 |
| Dự án | UC15 | Tạo dự án (trống hoặc từ mẫu tự lưu), lưu dự án thành mẫu, sửa, lưu trữ, xóa dự án | Người dùng | Chủ dự án (trừ tạo) | US13 |
| | UC16 | Mời thành viên bằng email hoặc invite link, thu hồi lời mời, đổi vai trò, gỡ thành viên | Người dùng | Chủ dự án | US13 |
| | UC17 | Tìm, lọc, sắp xếp danh sách dự án; gắn sao | Người dùng | Chỉ xem | US14 |
| | UC18 | Bình luận trong việc: thêm (kèm @mention), sửa, xóa bình luận của mình | Người dùng | Biên tập (đọc: Chỉ xem) | US15 |
| | UC19 | Gửi, trả lời, xóa message của dự án | Người dùng | Biên tập (đọc: Chỉ xem) | US16 |
| | UC38 | Nhập việc từ CSV vào dự án | Người dùng | Biên tập | US32 |
| | UC39 | Tham gia dự án qua lời mời | Khách, Người dùng | | US33 |
| Tài liệu | UC20 | Quản lý tệp và link (trên việc hoặc trong Documents): tải lên, thêm link, đặt field, lọc, nhóm, xóa | Người dùng | Chỉ xem (sửa: Biên tập) | US17 |
| | UC21 | Tạo, soạn, xóa page (cảnh báo khi người khác đang sửa); ghim page thành tab, bỏ ghim | Người dùng | Chỉ xem (sửa: Biên tập) | US17 |
| Lập kế hoạch | UC22 | Xem Schedule theo ngày, tuần (hàng Due, giờ đã xếp, thanh việc đang làm) | Người dùng | | US18, US20, US22 |
| | UC23 | Xếp việc vào khung giờ | Người dùng | | US18 |
| | UC24 | Sửa, xóa, xếp lại khối giờ (kể cả khối lỡ) | Người dùng | | US19, US21 |
| Tích hợp lịch và email | UC25 | Thêm, sửa, xóa nguồn lịch `.ics`; bật tắt "Gửi vào Inbox" | Người dùng | | US23 |
| | UC26 | Đồng bộ nguồn lịch | Người dùng, Bộ lập lịch; phụ: Máy chủ nguồn `.ics` | | US23 |
| | UC27 | Chuyển sự kiện thành việc | Người dùng | | US24 |
| | UC28 | Nhận email thành việc | Dịch vụ email đến | | US25 |
| | UC29 | Xem, sao chép, tạo lại địa chỉ nhận email và link xuất lịch | Người dùng | | US25, US26 |
| | UC30 | Tải lịch xuất `.ics` | Ứng dụng lịch ngoài | | US26 |
| Thông báo và báo cáo | UC31 | Cài đặt thông báo, gửi email thử | Người dùng | | US27 |
| | UC32 | Gửi email nhắc theo hạn, email buổi sáng và email @mention gom lại | Bộ lập lịch | | US27 |
| | UC33 | Xem Dashboard của My tasks hoặc dự án; mở danh sách việc đứng sau một số | Người dùng | Chỉ xem | US28 |
| Lịch sử và khôi phục | UC40 | Hoàn tác thao tác vừa làm (Undo) | Người dùng | Biên tập (thao tác của mình) | US34 |
| | UC41 | Xem History của việc, page; khôi phục giá trị cũ | Người dùng | Chỉ xem (khôi phục: Biên tập) | US35 |
| | UC42 | Xem Activity của dự án | Người dùng | Chỉ xem | US36 |
| | UC43 | Xem Trash, khôi phục mục đã xóa; tự xóa hẳn sau 30 ngày | Người dùng, Bộ lập lịch | Người dùng (mục mình xóa); Chủ dự án (mục người khác xóa, từ Activity) | US37 |
| | UC44 | Xem bảng Contribution, xuất minh chứng đóng góp | Người dùng | Chỉ xem | US38 |
| Quản trị | UC34 | Quản lý, khóa, mở khóa tài khoản | Quản trị viên | | US29 |
| | UC35 | Xem nhật ký thao tác (chỉ siêu dữ liệu) | Quản trị viên | | US29 |

![Hình 2.1. Sơ đồ use case tổng quát](assets/chapter_02/use_case_uml.png)

*Hình 2.1. Sơ đồ use case tổng quát*

*Mã nguồn sơ đồ: `assets/chapter_02/use_case_uml.py` (sinh `use_case_uml.svg`, chụp PNG bằng Edge headless).*

*Nguồn: Nhóm tự vẽ.*

Mô tả chi tiết ba use case thuộc luồng chính:

**Bảng 2.6. Đặc tả use case chính**

| | UC27. Chuyển sự kiện thành việc | UC28. Nhận email thành việc | UC23. Xếp việc vào khung giờ |
| --- | --- | --- | --- |
| Tiền điều kiện | Đã có nguồn lịch và sự kiện đã đồng bộ | Người dùng có địa chỉ nhận việc, tài khoản không bị khóa | Việc tồn tại và chưa `done`, người dùng có quyền sửa việc |
| Luồng chính | 1. Chọn sự kiện. 2. Bấm "Convert to task". 3. Hệ thống tạo việc `todo` (vào section đầu của My tasks) mang tiêu đề, mô tả, hạn của sự kiện và gắn với sự kiện. 4. Hiện "Added to My tasks. Open it" để mở việc vừa tạo. | 1. Dịch vụ email gọi webhook. 2. Xác thực chữ ký và độ mới của `timestamp`. 3. Tìm người dùng theo token trong địa chỉ nhận. 4. Kiểm tra Message-ID chưa xử lý. 5. Tạo việc `inbox`, lưu tệp hợp lệ. 6. Ghi bản ghi email để chống trùng. 7. Trả 200. | 1. Kéo việc vào ô giờ. 2. Máy chủ kiểm tra quyền và giờ. 3. Lưu khối giờ. 4. Trả về khối kèm cảnh báo trùng giờ nếu có. |
| Luồng thay thế | Sự kiện đã chuyển: mở việc cũ. Sự kiện đã có việc còn ở Inbox (tạo tự động khi đồng bộ): việc đó chuyển sang `todo` thay vì tạo việc mới; người dùng cũng bấm Convert to task ngay trong Inbox được | Sai chữ ký hoặc `timestamp` quá cũ: trả 401. Địa chỉ lạ, tài khoản bị khóa, Message-ID đã xử lý: bỏ qua, trả 200. Tệp sai loại hoặc quá lớn: bỏ tệp đó, vẫn tạo việc | Giờ không hợp lệ hoặc việc đã `done`: từ chối, báo lỗi |
| Hậu điều kiện | Sự kiện liên kết duy nhất một việc | Một việc mới trong Inbox | Việc có thêm một khối giờ |

### 2.1.4. Yêu cầu chức năng

**Bảng 2.7. Yêu cầu chức năng**

| Mã | Yêu cầu | Use case |
| --- | --- | --- |
| | **Tài khoản** | |
| FR01 | Đăng ký, đăng nhập, đăng xuất, quên mật khẩu; băm mật khẩu; tài khoản bị khóa không đăng nhập được (BR31) | UC01–UC02 |
| FR02 | Hồ sơ gồm múi giờ và giờ làm việc từng ngày: chọn ngày làm bằng nút Mon…Sun, mỗi ngày làm có giờ bắt đầu và kết thúc riêng (bước 15 phút, kết thúc sau bắt đầu; mặc định thứ Hai đến thứ Sáu 08:00–17:00), hiện số giờ từng ngày và tổng mỗi tuần | UC03 |
| FR36 | Hướng dẫn lần đầu ba bước (giờ làm việc → dán link `.ics` → xếp việc đầu tiên) hiện ở lần đăng nhập đầu, mỗi bước có Skip, có Skip all, mở lại được từ menu tài khoản; ghi `users.onboarded_at` khi xong hoặc bỏ qua (BR40) | UC36 |
| | **Việc** | |
| FR03 | Thêm việc bằng nút Add task tách đôi (Task, Milestone) ở đầu My tasks và trang dự án, hoặc dòng Add task trong một nhóm; việc mới là `todo` và nhận section hoặc giá trị field của nhóm (BR01, BR09) | UC04 |
| FR04 | Việc có tiêu đề, mô tả, trạng thái (BR02), ngày bắt đầu (BR06), hạn (ngày, giờ), người phụ trách, dự án, section, giá trị field (FR16), tệp và link (FR22). Ngày bắt đầu và hạn là một thuộc tính Due date, sửa bằng một bộ chọn (công tắc Start date, Include time, Clear) và hiện cùng một dạng ở dòng List và panel. Panel chi tiết mở bên phải, tự lưu; sửa nhanh tên, hạn, dự án, giá trị field ngay trong dòng; xóa mềm | UC05, UC09 |
| FR05 | Hoàn thành và mở lại bằng Mark complete hoặc vòng tròn ở dòng; ghi hoặc xóa `completed_at`; hoàn thành thì trả lại giờ của khối giờ (BR22) | UC06 |
| FR06 | Việc con một cấp, có hạn và người được giao riêng (BR04); thêm, sửa trong panel hoặc ngay trong List | UC07 |
| FR07 | Mốc (BR07): Convert to milestone / Convert to task trên mọi việc, lựa chọn Milestone của Add task. Phụ thuộc "xong mới bắt đầu" giữa việc cùng dự án (BR08): thêm, gỡ trong panel (Blocked by, Blocking, Add dependencies) hoặc trên Timeline; từ chối vòng lặp, nối trùng; cảnh báo xung đột ngày | UC04, UC05, UC08 |
| FR08 | Inbox liệt kê việc `inbox` (BR01, BR03) kèm số đếm trên thanh bên; phân loại (gán dự án, Convert to task) hoặc xóa mềm mục không phải việc (xóa ngay, kèm Undo trong thông báo); việc được giao có Accept và Decline thay cho xóa (BR03); lọc theo nguồn (từng nguồn lịch, email, việc được giao), sắp xếp mới nhất, cũ nhất, hạn gần nhất | UC09, UC10 |
| | **Tổ chức việc** | |
| FR09 | My tasks gom việc người dùng phụ trách ở mọi dự án và việc cá nhân, trừ việc `inbox`, qua các tab view (FR12); cột Due date, Planned, Task visibility, Created by, Created on, Last modified on, Completed on, Attachments, Section và field cá nhân, ẩn hiện và kéo đổi thứ tự được; Planned là khối giờ kế tiếp hoặc "Missed" (BR21); dùng chung dữ liệu với panel và trang dự án nên sửa ở đâu cũng thấy ngay | UC11 |
| FR10 | Trang dự án dùng cùng cơ chế view (FR12), mặc định List, Board, Timeline, Calendar, Dashboard, Documents, Messages; cột của Board là section hoặc option của một field single-select, kéo thẻ đổi giá trị đó, không đổi trạng thái; có thêm lọc "Just my tasks", lọc theo người phụ trách, các cột Assignee, Blocked by, Blocking, Story points; việc chờ người nhận hiện nhãn Pending ở mọi view (BR03) | UC11, UC13 |
| FR11 | Tìm theo tiêu đề; lọc theo hoàn thành, dự án hoặc người phụ trách, hạn, giá trị field; sắp xếp (thứ tự tự xếp Custom order (BR42), hạn, tên, dự án, ngày tạo, ngày sửa, ngày xong, field); nhóm (section, hạn, dự án, người phụ trách, field single-select, không nhóm); phân trang | UC11 |
| FR12 | View (tab): thêm, đổi tên, xóa, đổi thứ tự, đặt mặc định (dự án); mỗi view lưu cấu hình riêng (lọc, sắp xếp, nhóm, cột, việc con thu gọn hay mở, zoom); panel Options; lưu theo BR11 (ở dự án: Save view, Revert to last save). Không có nhân bản tab, lưu thành tab mới, đổi icon tab | UC12 |
| FR13 | Calendar: việc theo ngày hạn (dải nhiều ngày khi có ngày bắt đầu, mốc hình thoi), xem tuần hoặc tháng; kéo để dời hoặc đặt hạn, khay "No date", "Add task" theo ngày; chỉ có Filter và tìm theo tên; chưa hiện việc con | UC11 |
| FR14 | Timeline của dự án: bảng (tên, người phụ trách, ngày, Bị chặn bởi) và thanh từ ngày bắt đầu tới hạn, gom theo section hoặc Group của view, nhóm thu gọn được; trục ngày có tô cuối tuần và vạch bây giờ; zoom ngày, tuần, tháng; kéo thanh để đổi ngày, kéo chấm để nối phụ thuộc, bấm mũi tên để gỡ; mũi tên đỏ khi xung đột, không tự dời (BR08); khay "No date" chung với Calendar | UC08, UC11 |
| FR15 | Section: thêm, đổi tên tại chỗ, xóa (việc về section đầu), sắp xếp, luôn còn ít nhất một (BR09); quản lý ngay trên List, Board, Timeline khi nhóm theo section, hoặc qua field Section. Khi nhóm theo section hoặc field single-select, kéo việc giữa nhóm đổi giá trị đó và dòng Add task của nhóm tạo việc mang giá trị đó. Khi Sort là Custom order, kéo dòng (List, bảng trái Timeline) hoặc thẻ (Board) lên xuống đổi thứ tự; cách thay thế là Move up / Move down trong menu "…" của dòng (BR42) | UC13 |
| FR16 | Field: năm kiểu Single-select, Multi-select (option có tên, màu), Number, Text, Date; thêm mới hoặc từ Saved fields (mẫu thuộc tính tự lưu: tên, kiểu, option; trùng tên thì cập nhật; xóa được); sửa tên, option; xóa (có xác nhận); field cá nhân và field dự án (BR10); mỗi field là một cột ẩn hiện được; field hệ thống Section (BR09) và Story points (BR30) không đổi tên, không xóa | UC05, UC14 |
| FR37 | Export CSV từ panel Options của List ở My tasks và dự án, mở hộp nhỏ: Rows (Current view theo bộ lọc, hoặc All tasks), Columns (Shown columns hoặc All columns), Include subtasks (mặc định tắt), rồi Export; giữ thứ tự đang hiện; không xuất cột Planned; việc Pending ghi "(pending)" sau tên người phụ trách; UTF-8 có BOM; tên file gồm tên nơi xuất và ngày; Export CSV của bảng Contribution tải ngay (BR34) | UC37, UC44 |
| | **Dự án** | |
| FR17 | Tạo dự án trống hoặc từ mẫu dự án tự lưu, lưu một dự án thành mẫu (BR35), sửa, xóa mềm dự án (BR13); lưu trữ thì chỉ đọc (BR14) | UC15 |
| FR18 | Hộp Share mở từ đầu trang dự án: mời theo email bất kỳ kèm vai trò (gửi email có link), bật/tắt invite link theo vai trò, danh sách lời mời đang chờ kèm thu hồi; đổi vai trò, gỡ thành viên; chỉ Chủ dự án thấy ô mời, invite link và đổi vai trò; bảo vệ Chủ dự án duy nhất (BR12, BR32) | UC16 |
| FR38 | Import CSV vào dự án từ panel Options của view dự án, trong một hộp thoại: bên trái tải file hoặc dán nội dung rồi ghép cột (Title, Assignee, Due date, Section, Description, Story points; tự đoán theo tên cột), bên phải bảng xem trước báo lỗi từng dòng; bỏ qua dòng lỗi; xác nhận mới ghi; cả lần nhập là một lô (`batch_id`) hoàn tác được (BR33, BR37) | UC38 |
| FR39 | Trang lời mời `/invitations/{token}`: hiện dự án, người mời, vai trò, nút Join; chưa đăng nhập thì qua đăng nhập hoặc đăng ký rồi quay lại; lời mời hết hạn, bị thu hồi hoặc đã dùng thì báo lỗi rõ (BR32) | UC39 |
| FR19 | Danh sách dự án: tìm theo tên; lọc Owner, Your role, Status, Starred; sắp xếp Name, Due soonest, Progress (dự án lưu trữ xếp cuối); dấu sao riêng từng người, không ảnh hưởng thành viên khác; thanh bên liệt kê dự án đã gắn sao và chưa lưu trữ | UC17 |
| FR20 | Bình luận của việc dự án ở cuối panel chi tiết: danh sách phẳng, chữ thường (tự nhận link http, https), @mention thành viên dự án, sửa và xóa mềm bình luận của mình (BR15) | UC18 |
| FR21 | Tab Messages của dự án: gửi message (tiêu đề, nội dung, @mention) tới mọi thành viên, trả lời bằng ô bình luận của FR20, xóa message kèm trả lời, xếp theo bài mới nhất (BR15) | UC19 |
| | **Tài liệu** | |
| FR22 | Documents của My tasks và dự án: gom tệp, link của nơi đó, của các việc, của các page và chính các page; dạng thẻ hoặc danh sách (cột File name, Attached by, File type, Attached to, Last modified và field); Upload, Add a link (chỉ http, https), New page, thả tệp vào trang; đặt field cho tài liệu; lọc theo loại, nguồn, field; nhóm, sắp xếp; xóa (BR16) | UC20 |
| FR23 | Page: tiêu đề, icon, nội dung soạn bằng editor (đoạn văn, H1–H3, danh sách, checklist, trích dẫn, khối mã, bảng, ảnh, tệp, link, menu "/"), tự lưu; mẫu Lecture notes, Group meeting notes, Blank page; Pin to tab và Remove from tabs (tên tab là tiêu đề page); khung Outline từ các tiêu đề (tính từ nội dung, không lưu); giá trị field của page đặt trong Documents (FR22); xóa page kèm tệp và tab ghim nó (BR16); cảnh báo "X is editing this page" khi người khác đang mở chế độ sửa, không sửa đồng thời theo thời gian thực (BR41) | UC21 |
| | **Lập kế hoạch** | |
| FR24 | Schedule có hai chế độ Ngày và Tuần (xem theo tháng dùng tab Calendar, FR13): cột Waiting (việc `todo` của người dùng trừ mốc, kể cả quá hạn; việc lỡ lên đầu; việc đã có khối chưa kết thúc ở nhóm Scheduled thu gập; Filter theo dự án và nguồn lịch, Sort theo hạn, tên, dự án; chỉ dùng thuộc tính có sẵn, không lưu qua lần tải trang) và lưới 24 giờ. Hàng Due phía trên lưới hiện hạn của việc: kéo trong hàng đổi hạn, kéo vào lưới tạo khối, thả việc từ Waiting vào hàng thì đặt hạn | UC22, UC23 |
| FR25 | Khối giờ: tạo bằng kéo thả (60 phút) hoặc nút "Put in first free slot" (BR17); dời, đổi độ dài (bước 15 phút), xóa; một việc nhiều khối (BR17); khối lỡ xử lý bằng Mark complete, Reschedule, Remove block, "Reschedule all" (BR21) | UC23, UC24 |
| FR26 | Hiện "đã xếp / có sẵn" theo ngày, tuần đang xem (BR20); cảnh báo khi khối chồng sự kiện hoặc khối khác (BR18) và khi khối kết thúc sau hạn (BR19), bằng viền đỏ, huy hiệu và chú thích khi rê chuột | UC22–UC24 |
| FR27 | Thanh việc đang làm trên thanh trên của mọi màn hình (US22, BR23); bấm tên việc mở panel chi tiết ngay tại trang đang xem | UC22 |
| | **Tích hợp lịch và email** | |
| FR28 | Nguồn `.ics`: thêm, sửa tên, màu, công tắc "Gửi vào Inbox", xóa; tải và phân tích ở máy chủ, chỉ nhận iCalendar; đồng bộ thủ công và theo lịch; ghi lần đồng bộ cuối và lỗi; lỗi không làm mất dữ liệu cũ (BR24) | UC25, UC26 |
| FR29 | Sự kiện hiện thành khối bận chỉ đọc theo màu nguồn (sự kiện cả ngày ở hàng Due) và trong ngăn Lịch của thanh trên; Convert to task không tạo trùng (BR25) | UC22, UC27 |
| FR30 | Mỗi người dùng có địa chỉ nhận việc riêng, tạo lại được, kèm địa chỉ cho từng dự án mình Biên tập được; webhook xác thực chữ ký, ánh xạ tiêu đề, nội dung, tệp, chống trùng (BR26) | UC28, UC29 |
| FR31 | Xuất lịch một chiều: link `.ics` riêng (token ngẫu nhiên) chứa khối giờ và hạn của việc `todo` mình phụ trách (BR27); tạo lại link thì thu hồi link cũ | UC29, UC30 |
| | **Thông báo và báo cáo** | |
| FR32 | Thông báo qua email, một cài đặt chung: bốn mốc nhắc theo hạn bật tắt riêng (BR28); email buổi sáng "Your day" (bật/tắt); email @mention và trả lời gom tối đa 2 giờ một lần (bật/tắt); gửi email thử. Không có tạm dừng và chọn nhịp. Bộ lập lịch kiểm tra mỗi phút, chỉ gửi trong giờ làm việc (BR29) | UC31, UC32 |
| FR33 | Dashboard là một tab dựng sẵn của My tasks và của dự án (nội dung ở US28; dự án có thêm bảng Contribution, FR45), không thêm bớt khối, không có thanh công cụ và Options; số liệu tính khi xem theo BR30; bấm một số, thanh, cột hoặc ô mở danh sách việc đứng sau nó ngay trong tab | UC33 |
| | **Lịch sử và khôi phục** | |
| FR40 | Ghi `audit_logs` cho các thao tác ở BR36 qua sự kiện model (trait `Auditable`): người làm (rỗng nếu là hệ thống), hành động, đối tượng, dự án, giá trị cũ và mới, `batch_id`, IP, user agent; chỉ thêm, không sửa, không xóa; gộp các lần sửa liên tiếp cùng người, cùng trường trong 5 phút | UC40–UC44, UC35 |
| FR41 | Sau mỗi thao tác xóa hoặc Import CSV, hiện thông báo kèm Undo khoảng 6 giây (Ctrl+Z khi thông báo còn hiện); Undo khôi phục nguyên trạng cả lô (BR37) | UC40 |
| FR42 | Tab History trong panel việc (cạnh Comments): dòng thời gian `cũ → mới`, View previous version cho nội dung dài, Restore this value (hỏi xác nhận khi trường đã bị sửa tiếp). Nút History của page: mỗi lần lưu một dòng, View this version, Restore this version (hỏi xác nhận, thêm dòng mới) (BR37) | UC41 |
| FR43 | Activity của dự án: nút ở đầu trang dự án mở panel bên phải; dòng thời gian toàn dự án nhóm theo ngày, lọc theo người, Show older, bấm dòng mở đối tượng; dòng xóa có Restore cho Chủ dự án | UC42 |
| FR44 | Trash của từng người dùng (mục thanh bên): mục người đó đã xóa ở My tasks và ở các dự án (loại, nơi, lúc xóa, số ngày còn lại), tìm theo tên, lọc theo nơi, Restore kèm mục con bị xóa cùng; Bộ lập lịch xóa hẳn mục quá 30 ngày mỗi ngày một lần (BR38) | UC43 |
| FR45 | Bảng Contribution trong Dashboard dự án: mỗi thành viên có việc được giao, việc xong, Story points xong, số lần cập nhật, số bình luận và message; bấm một người mở danh sách việc và Activity của người đó; Export evidence (bản in/PDF) và Export CSV (BR39) | UC44 |
| | **Quản trị** | |
| FR34 | Danh sách tài khoản; khóa, mở khóa | UC34 |
| FR35 | Quản trị viên xem nhật ký thao tác (FR40) của toàn hệ thống, chỉ siêu dữ liệu: người, hành động, loại đối tượng, thời điểm, IP; không hiện tiêu đề, giá trị cũ, mới; lọc theo người, hành động, ngày, phân trang | UC35 |

### 2.1.5. Yêu cầu phi chức năng

**Bảng 2.8. Yêu cầu phi chức năng**

| Mã | Nhóm | Yêu cầu |
| --- | --- | --- |
| NFR01 | Bảo mật – xác thực | Mật khẩu băm (bcrypt/argon2 của Laravel); session an toàn; đăng xuất hủy session |
| NFR02 | Bảo mật – phân quyền | Policy ở máy chủ cho mọi thao tác trên việc, dự án, nguồn lịch; kiểm thử bằng tài khoản không đủ quyền |
| NFR03 | Bảo mật – đầu vào | Validation ở máy chủ (FormRequest); Eloquent/query binding chống SQL injection; Blade escape chống XSS; CSRF token cho mọi thao tác thay đổi dữ liệu, kể cả gọi bằng JS |
| NFR04 | Bảo mật – tải link ngoài | Chỉ `http`/`https`; chặn địa chỉ nội bộ và loopback (SSRF), kể cả khi bị chuyển hướng; giới hạn thời gian chờ (≈10 giây) và dung lượng (≈5 MB); nội dung phải là iCalendar (bắt đầu bằng `BEGIN:VCALENDAR`) [SP] |
| NFR05 | Bảo mật – bí mật | Link `.ics` thường chứa mã xác thực nên mã hóa khi lưu; giao diện và thông báo lỗi chỉ hiển thị tên máy chủ, không hiển thị đường dẫn hay mã, và log không ghi link [SP]; token địa chỉ email và token link xuất lịch ngẫu nhiên, không đoán được; webhook email xác thực chữ ký, từ chối `timestamp` quá cũ và `token` đã dùng (chống phát lại); không đưa secret vào repository |
| NFR06 | Thời gian | Lưu UTC, hiển thị theo múi giờ người dùng; sự kiện cả ngày và sự kiện lặp được xử lý đúng trong khoảng đang xem (mở rộng luật lặp ở máy chủ, bỏ `EXDATE` và `STATUS:CANCELLED`, áp ngoại lệ `RECURRENCE-ID`) [SP] |
| NFR07 | Hiệu năng | Trang danh sách phân trang; truy vấn lưới giờ chỉ lấy khoảng ngày đang xem; có chỉ mục cho cột lọc thường dùng |
| NFR08 | Tin cậy | Lỗi tải `.ics` hoặc webhook không làm hỏng dữ liệu cũ (SP giữ bản sự kiện cũ làm dự phòng khi tải lỗi [SP]); đồng bộ chạy trong giao dịch; thao tác nhận email idempotent |
| NFR09 | Khả dụng và truy cập | Responsive desktop/mobile; có nhãn form, độ tương phản đủ, thao tác bàn phím cho luồng chính; xếp việc vào lưới giờ có nút thay thế "Put in first free slot", đổi section có ô chọn section trong panel (dời, giãn khối giờ bằng bàn phím làm sau) |
| NFR10 | Lỗi an toàn | Không hiển thị stack trace hay câu truy vấn cho người dùng; có trang 403, 404, 419, 500 thân thiện |
| NFR11 | Bảo trì | Phân lớp Controller → Service → Model; có migration, seeder, factory; mã định dạng bằng Pint; có test tự động |
| NFR12 | Bảo mật – link xuất lịch | Token dài, ngẫu nhiên, không đoán được; chỉ xuất dữ liệu của chính chủ token; tạo lại token thu hồi link cũ; link không cho thay đổi dữ liệu; không ghi token vào log |

### 2.1.6. Quy tắc nghiệp vụ

**Bảng 2.9. Quy tắc nghiệp vụ**

| Mã | Quy tắc |
| --- | --- |
| | **Tài khoản** |
| BR40 | Hướng dẫn lần đầu hiện khi `users.onboarded_at` rỗng. Bước đã có dữ liệu thì tự đánh dấu xong (đã lưu giờ làm việc, đã có nguồn lịch, đã có khối giờ); bước 3 khi chưa có việc nào thì cho gõ tên việc ngay trong bước, không tạo việc mẫu. Xong bước 3 hoặc bấm Skip all thì ghi `onboarded_at`; mở lại từ menu tài khoản không xóa giá trị này. |
| | **Việc** |
| BR01 | Việc mới từ `.ics`, email hoặc do người khác giao (BR03) ở trạng thái `inbox` cho đến khi người dùng phân loại. Việc người dùng tự thêm bằng nút Add task hoặc dòng Add task (My tasks hoặc dự án) là `todo` ngay và nằm đúng nhóm đó (BR09). |
| BR02 | Trạng thái chỉ có ba giá trị `inbox`, `todo`, `done`. Việc rời `inbox` khi được gán dự án hoặc bấm Convert to task; cả hai đều đưa việc về `todo`. Việc tạo từ sự kiện bằng Convert to task trên Schedule bắt đầu ở `todo` (BR25). Hoàn thành bằng Mark complete (`todo` → `done`, ghi `completed_at`); bấm lại thì mở lại về `todo` và xóa `completed_at`. Việc không quay lại `inbox`. Quy tắc giống nhau cho việc cá nhân và việc dự án; tiến độ giữa chừng của việc dự án thể hiện bằng section (BR09), không phải trạng thái (Hình 2.5). |
| BR03 | Việc cấp trên (không phải việc con) mà người khác đặt tôi làm người phụ trách trong dự án ở trạng thái `inbox` cho tới khi tôi nhận, dù đã có dự án (ngoại lệ của BR02, vốn cho rời `inbox` khi gán dự án). Trong lúc đó việc nằm ở hai nơi: Inbox của tôi (kèm dự án và người giao) và mọi view của dự án, ngay trong section đã chọn hoặc section đầu, với nhãn **Pending**; việc không vào My tasks, Waiting hay Schedule của ai. **Accept**: việc sang `todo`, mất nhãn, vào section đầu của My tasks của tôi. **Decline**: việc bỏ người phụ trách và sang `todo`, vẫn ở dự án; việc dự án không xóa được từ Inbox. Tự đặt mình làm người phụ trách thì việc là `todo` ngay. Người phụ trách (việc và việc con) phải là Chủ dự án hoặc Biên tập; thành viên Chỉ xem không nhận được việc, như Import (BR33). Giao lại cho người khác thì việc trở về Pending với người mới và các khối giờ chưa bắt đầu của người cũ bị xóa. Người giao là người đặt người phụ trách gần nhất (theo `audit_logs`); việc Pending quá 2 ngày được nhắc trong email buổi sáng của người giao (BR29). Việc nhập từ CSV là ngoại lệ, vào `todo` ngay (BR33). |
| BR04 | Việc con thuộc cùng dự án với việc cha; chỉ một cấp lồng nhau. Mỗi việc con có hạn riêng và có thể giao cho một thành viên của dự án, không bắt buộc cùng người phụ trách với việc cha; việc cá nhân thì việc con chỉ giao cho chính mình. Việc con là một mục nằm trong việc cha: không tự vào Inbox hay My tasks của người được giao (BR03 chỉ áp dụng cho việc cấp trên). Chuyển việc cha sang dự án khác thì việc con giao cho người không thuộc dự án mới bị bỏ người được giao. |
| BR05 | Task visibility: việc cá nhân (không có dự án) chỉ người phụ trách thấy và hiện "Only me"; việc dự án mọi thành viên thấy và hiện tên dự án. Không có cộng tác viên: người cùng làm là thành viên dự án. Chỉ người tạo việc hoặc Chủ dự án được đưa việc ra khỏi dự án (về "Only me" hoặc sang dự án khác), như quyền xóa (BR13); dòng nhật ký của lần chuyển thuộc dự án cũ. Chuyển việc sang dự án khác thì người phụ trách trở về người đang thao tác nếu không thuộc dự án mới, việc con giao cho người ngoài dự án mới bị bỏ người được giao (BR04), giá trị field của dự án cũ bị bỏ (BR10), việc vào section đầu tiên của dự án mới (BR09), các liên kết phụ thuộc bị gỡ (BR08); việc là mốc thì vẫn là mốc, kể cả khi chuyển về "Only me" (BR07). |
| BR06 | Ngày bắt đầu (`start_date`) chỉ có ngày, chỉ đặt được khi việc đã có hạn và không sau ngày hạn (như một CHECK). Hạn bị dời lên trước ngày bắt đầu hoặc bị xóa, hoặc ngày bắt đầu trùng ngày hạn, thì ngày bắt đầu tự bỏ (việc một ngày không có dải); mốc không có ngày bắt đầu. Việc có ngày bắt đầu chiếm các ngày từ ngày bắt đầu tới ngày hạn ở Calendar và Timeline; kéo việc trên Calendar hoặc kéo thân thanh trên Timeline dời cả hai ngày cùng số ngày, giữ giờ hạn. Ngày bắt đầu không tạo khối giờ và không ảnh hưởng Waiting. |
| BR07 | Mốc (`is_milestone`) dùng được cho việc dự án lẫn việc cá nhân: bật, tắt bằng Convert to milestone / Convert to task trong menu của panel, hoặc tạo mới bằng lựa chọn Milestone của nút Add task (vào nhóm đầu; ở dự án thì chưa giao ai, ở My tasks là việc cá nhân của người tạo; tạo ở Calendar thì hạn là ngày đó); đổi dự án hay chuyển về "Only me" không đổi cờ. Phụ thuộc chỉ giữa việc cùng dự án (BR08), nên mốc cá nhân không có phụ thuộc. Mốc chỉ có hạn, hoàn thành bằng Mark complete như việc thường, có thể chờ việc khác và được việc khác chờ. Mốc là một mốc thời gian chứ không phải phần việc cần làm: không vào Waiting của Schedule, không có ô Planned, kéo chip của mốc vào lưới giờ không tạo khối. |
| BR08 | Phụ thuộc (`task_dependencies`) chỉ có kiểu xong mới bắt đầu (FS): việc A "bị chặn bởi" B nghĩa là A chờ B xong. Chỉ nối giữa hai việc cùng dự án; không tự nối, không nối trùng hay nối ngược một cặp đã có, không tạo vòng lặp kể cả gián tiếp (kiểm tra trước khi lưu; danh sách chọn trong panel bỏ luôn các việc gây vòng). Việc còn ít nhất một việc chặn chưa xong là **bị chặn**: vòng tròn đổi thành đồng hồ cát, nhưng vẫn hoàn thành được. Xung đột: việc chờ bắt đầu vào hoặc trước ngày hạn của việc chặn còn mở thì mũi tên và ngày tô đỏ; hệ thống chỉ cảnh báo, không tự dời ngày. Xóa việc thì xóa các liên kết của nó (cascade); chuyển việc sang dự án khác hoặc về "Only me" thì gỡ mọi liên kết. |
| | **Tổ chức việc** |
| BR09 | Section dùng chung một cơ chế cho My tasks và dự án, mỗi nơi bắt đầu với một section. Section là option của field Section do hệ thống tạo (mỗi người dùng một field cho My tasks khi đăng ký, mỗi dự án một field khi tạo dự án); thứ tự option là thứ tự section; field này không xóa được. Giá trị field không có khóa ngoại nên việc chuyển việc về section đầu khi xóa section do ứng dụng làm. Section của My tasks là riêng của từng người dùng, mặc định chỉ Recently assigned. Section của dự án thuộc dự án, mặc định chỉ Untitled section, do Biên tập trở lên quản lý và cả nhóm cùng thấy. Ở cả hai nơi: luôn còn ít nhất một section; xóa section thì việc trong đó chuyển về section đầu tiên; việc vừa rời Inbox vào section đầu tiên của My tasks, việc mới trong dự án vào section được chọn hoặc section đầu của dự án. Section chỉ là cách sắp xếp, không đổi trạng thái, dự án hay hạn của việc (kéo thẻ sang một section tên Done không tự hoàn thành). Một việc dự án có hai section độc lập: section trong dự án (chung) và section trong My tasks của người phụ trách (riêng). Việc cá nhân tạo trong My tasks có dự án rỗng, trạng thái `todo`, người phụ trách là người tạo. |
| BR10 | Field thuộc đúng một chủ: một người dùng (field cá nhân, tạo ở My tasks) hoặc một dự án (field dự án); tên không trùng trong cùng chủ. Field cá nhân chỉ chủ thấy và đặt được trên việc chủ đang phụ trách, kể cả việc dự án; các thành viên khác không thấy, việc không bị đổi gì với họ. Field dự án mọi thành viên thấy, Biên tập trở lên thêm, sửa, xóa. Kiểu của field không đổi sau khi tạo. Xóa field thì giá trị của nó trên mọi việc bị xóa, việc giữ nguyên; bỏ một option thì việc đang chọn option đó thành trống. Chuyển việc sang dự án khác thì giá trị các field của dự án cũ bị bỏ (kể cả Story points). Hai field hệ thống Section (BR09) và Story points (BR30) không xóa, không đổi tên được. |
| BR11 | View: mỗi tab là một view thuộc My tasks của một người dùng hoặc thuộc một dự án, kiểu List, Board, Calendar, Dashboard, Documents, Page, hoặc (chỉ ở dự án) Timeline, Messages; luôn còn ít nhất một view List; mỗi nơi có tối đa một view Dashboard và (dự án) một view Messages, hai view này không có cấu hình. Activity không phải view mà là panel mở từ nút ở đầu trang dự án (FR43). Xóa tab chỉ bỏ cách hiển thị, không xóa việc, tài liệu, message hay nhật ký: Dashboard và Messages luôn có trong menu "+" (khi đã là tab thì ghi "Already a tab" và bấm vào mở tab đó), nên xóa rồi vẫn thêm lại được; tab Page bỏ ghim thì ghim lại từ Documents (BR16). Thêm, đổi tên, xóa, đổi thứ tự, đặt làm mặc định có hiệu lực ngay (ở dự án do Biên tập trở lên). Cấu hình của view (bộ lọc, sắp xếp, nhóm, cột, việc con thu gọn hay mở, xem tuần hay tháng của Calendar, zoom của Timeline): ở My tasks lưu ngay mỗi khi đổi; ở dự án chỉ là tạm trên trình duyệt của người đang xem cho đến khi Biên tập trở lên bấm Save view, khi đó mọi thành viên thấy; Revert to last save bỏ thay đổi tạm. Không có nhân bản tab, lưu thành tab mới hay icon riêng của tab. Board chỉ nhóm theo section hoặc một field single-select. View nhắc tới field đã bị xóa thì bỏ cột và bộ lọc đó, sắp xếp và nhóm quay về mặc định. Ô tìm theo tên, nhóm đang thu gọn và mũi tên mở việc con trên từng dòng không được lưu. |
| BR34 | Export CSV theo ba tùy chọn của hộp Export: Rows = Current view thì xuất những việc khớp bộ lọc đang xem (kể cả thay đổi tạm ở dự án), All tasks thì mọi việc của nơi đó mà người xem thấy được; Columns = Shown thì các cột đang hiện, All thì mọi cột; Include subtasks (mặc định tắt) thì việc con thành dòng riêng kèm cột Parent task. Luôn giữ sắp xếp hiện tại và xuất toàn bộ kết quả chứ không chỉ trang đang xem; không xuất cột Planned. File UTF-8 có BOM, dấu phẩy, ngày giờ theo ISO 8601 ở múi giờ người dùng, field nhiều giá trị nối bằng "; ". Ô bắt đầu bằng `=`, `+`, `-`, `@` được thêm dấu `'` ở đầu để Excel không chạy như công thức (chống CSV injection). |
| | **Dự án** |
| BR12 | Mỗi dự án có đúng một Chủ dự án; không gỡ hay hạ vai trò của Chủ dự án duy nhất. Gỡ một thành viên thì người đó mất quyền vào dự án ngay; việc đang giao cho họ bỏ người phụ trách (về chưa giao, vẫn ở dự án, kể cả việc Pending) và khối giờ chưa bắt đầu của họ cho các việc đó bị xóa; bình luận, message của họ giữ nguyên; bảng Contribution ghi họ là Former member (BR39). |
| BR13 | Xóa dự án là xóa mềm cùng các việc và message của dự án, dự án vào Trash (BR38); việc cá nhân chỉ người phụ trách xóa được. |
| BR14 | Dự án đã lưu trữ chỉ đọc: xem được nhưng không thêm, sửa hay hoàn thành việc ("Archived projects are read-only" [V]). |
| BR15 | Trao đổi: bình luận chỉ có trên việc dự án (việc cá nhân chỉ một người thấy). Chủ dự án và Biên tập viết bình luận, gửi và trả lời message; Chỉ xem chỉ đọc; dự án đã lưu trữ chỉ đọc (BR14). Bình luận và message là chữ thường, không rỗng, chỉ một cấp: trả lời của message là bình luận, không trả lời được một bình luận. @mention chỉ nhắc thành viên hiện tại của dự án; người được nhắc lưu cùng bình luận hoặc message (`mentions`). Chỉ người viết sửa (ghi `edited_at`) hoặc xóa (xóa mềm) bình luận, message của mình; xóa message thì xóa các trả lời. Người được báo: bình luận của việc báo người phụ trách, người tạo, những người đã bình luận trong việc và người được nhắc; message mới báo mọi thành viên; trả lời báo người viết message, những người đã trả lời và người được nhắc; không báo người viết và người không còn là thành viên. Không có bảng thông báo riêng: email tổng hợp (BR29) đọc bình luận, message tạo sau lần gửi trước. Chuyển việc sang dự án khác thì bình luận đi theo việc; chuyển về "Only me" thì bình luận được giữ nhưng ẩn tới khi việc vào lại một dự án; xóa việc thì xóa bình luận. |
| BR32 | Lời mời (`project_invitations`) do Chủ dự án tạo, vai trò Biên tập hoặc Chỉ xem. **Theo email**: mỗi email một lời mời đang chờ, gửi email chứa link, hết hạn sau 7 ngày, dùng một lần và chỉ tài khoản có đúng email đó nhận được (khác email thì báo lời mời gửi cho địa chỉ nào và gợi ý xin invite link). **Invite link**: mỗi dự án tối đa một link đang bật cho mỗi vai trò, ai có link và đăng nhập đều vào được, dùng tới khi Chủ dự án tắt hoặc tạo lại (link cũ ngừng hoạt động). Token ngẫu nhiên, không đoán được, không ghi vào log. Người mở link phải đăng nhập hoặc đăng ký trước; đã là thành viên thì chỉ mở dự án, vai trò không đổi. Dự án đã lưu trữ hoặc đã xóa thì lời mời không dùng được. Mời, tham gia, thu hồi đều ghi nhật ký (BR36). |
| BR33 | Import CSV chỉ cho Biên tập trở lên, vào dự án chưa lưu trữ. File tối đa 1 MB và 500 dòng, UTF-8 (có hoặc không BOM), phân cách bằng dấu phẩy hoặc chấm phẩy, dòng đầu là tên cột. Title bắt buộc, tối đa 255 ký tự; Assignee phải là email của thành viên hiện tại; Due date nhận `YYYY-MM-DD` hoặc `DD/MM/YYYY`, có thể kèm `HH:MM`; Story points là số không âm; Section chưa có thì được tạo mới (màn xem trước liệt kê section sẽ tạo). Assignee là thành viên Chỉ xem thì dòng bị báo lỗi (người Chỉ xem không nhận việc qua Import). Dòng lỗi không được nhập; không ghi gì cho tới khi người dùng xác nhận. Việc nhập vào ở `todo` (người nhập chủ động phân công nên không qua Inbox và Pending, ngoại lệ của BR03). Mọi việc của một lần nhập có chung `batch_id`: Undo trong thông báo, hoặc Undo import ở dòng Activity của lần nhập (người nhập hoặc Chủ dự án), xóa mềm cả lô vào Trash. |
| BR35 | Mẫu dự án do người dùng tự lưu (2026-11-05, thay danh sách cố định trong mã): **Save as template** ở trang dự án lưu section (kèm màu), field dự án, các tab đã lưu kèm cấu hình và tên các mốc (không ngày), không chép việc, thành viên, tệp; mẫu là của riêng người lưu, trùng tên thì cập nhật, xóa được. Hộp New project chọn **Blank** (một section Untitled section) hoặc một mẫu của mình. Story points đã có ở mọi dự án (BR30). Tạo từ mẫu là tạo dự án bình thường, không giữ liên kết với mẫu. |
| | **Tài liệu** |
| BR16 | Tệp, link và page thuộc đúng một nơi (một việc, một page, một dự án hoặc một người dùng); page thuộc người dùng hoặc dự án. Link chỉ nhận địa chỉ http, https. Tab Page chỉ trỏ tới page (`views.config.page`): bỏ ghim không xóa page; xóa page thì xóa các tab ghim nó và tệp của page. Ảnh, tệp trong page chỉ hiện ở Documents khi nội dung page còn dùng tới. Field của tệp và page là field của nơi chứa chúng (field cá nhân với tài liệu của My tasks, field dự án với tài liệu của dự án), không gồm Section, và chỉ đặt trong danh sách Documents. Ở dự án, Biên tập trở lên mới thêm, sửa, xóa tài liệu. |
| BR41 | Page không sửa đồng thời theo thời gian thực. Khi một người mở page ở chế độ sửa, trình duyệt báo "đang sửa" mỗi 30 giây; máy chủ giữ dấu này trong cache, tự hết sau 60 giây, không lưu vào CSDL. Người khác mở page thấy "X is editing this page" (nhiều người: "X and n others") nhưng vẫn sửa được. Mỗi lần lưu ghi cả nội dung, lần lưu sau ghi đè lần trước; bản bị ghi đè lấy lại từ History (BR36, BR37). |
| BR42 | Thứ tự tự xếp (Custom order): mỗi việc có hai thứ tự, `position` trong dự án (chung cả nhóm, Biên tập trở lên đổi) và `my_position` trong My tasks của người phụ trách (riêng từng người; việc cá nhân chỉ dùng thứ tự này). Thứ tự dùng chung cho mọi view của cùng nơi, không riêng từng view. Kéo dòng hoặc thẻ chỉ đổi thứ tự khi view sắp theo Custom order; sắp theo kiểu khác thì báo cần chuyển sang Custom order. Kéo sang nhóm khác đổi cả giá trị nhóm (FR15) lẫn thứ tự. Việc mới vào cuối nhóm. Đổi thứ tự không ghi vào nhật ký (BR36). |
| | **Lập kế hoạch** |
| BR17 | Khối giờ phải có giờ kết thúc sau giờ bắt đầu và thuộc người dùng đang thao tác. Chỉ việc `todo` không phải mốc mới được thêm khối giờ (việc `done`, việc ở `inbox` kể cả Pending thì không, BR03). **Ô trống đầu tiên** (nút "Put in first free slot", Reschedule của BR21): khoảng dài bằng khối cần xếp (khối mới là 60 phút), bắt đầu từ bây giờ làm tròn lên 15 phút, nằm trọn trong giờ làm việc, không chồng sự kiện bận hay khối khác, tìm tối đa 14 ngày tới; không có ô nào thì báo và gợi ý kéo tay, không lưu gì. |
| BR18 | Khối giờ chồng sự kiện bận hoặc khối khác thì **cảnh báo, không chặn** (người dùng có thể cố ý). |
| BR19 | Khối giờ kết thúc sau hạn chót của việc thì **cảnh báo, không chặn** (người dùng có thể đã thỏa thuận gia hạn). Việc chỉ có ngày hạn tính đến hết ngày đó (23:59); việc không có hạn thì không bao giờ trễ. Trong Waiting, hạn còn không quá 4 ngày hiển thị màu vàng, hạn đã qua màu đỏ. |
| BR20 | "Có sẵn" mỗi ngày = giờ kết thúc – giờ bắt đầu làm việc của ngày đó trong hồ sơ (không trừ nghỉ trưa; ngày nghỉ là 0; số của tuần hay tháng là tổng từng ngày). "Đã xếp" = tổng độ dài các khối giờ của ngày đó cộng tổng độ dài các sự kiện `.ics` có giờ trong ngày, sự kiện cả ngày không tính [SP]. Phần chồng nhau không được trừ ra, nên số "đã xếp" có thể cao hơn thực tế khi có khối chồng sự kiện. |
| BR21 | Khối lỡ: một việc chưa `done` là **lỡ** khi mọi khối giờ của nó đã kết thúc (`end_at` trước bây giờ); chỉ khối cuối được đánh dấu lỡ. Việc còn khối chưa kết thúc (kể cả khối đang chạy) không lỡ, kể cả khi một buổi trước đó đã qua mà chưa xong, vì việc lớn làm qua nhiều buổi. Lỡ là trạng thái suy ra khi truy vấn, không có cột lưu và không thêm trạng thái cho việc (BR02). Hệ thống không tự dời, tự hoàn thành hay xóa khối. Người dùng chọn: Mark complete; Reschedule (dời chính khối lỡ sang ô trống đầu tiên theo BR17, giữ độ dài, không để lại bản sao nên giờ "đã xếp" không bị tính hai lần); hoặc Remove block (việc về Waiting như việc chưa xếp). Việc đã làm dở thì kéo thêm một khối mới từ Waiting thay vì Reschedule. |
| BR22 | Hoàn thành trả lại giờ: khi việc chuyển sang `done`, các khối chưa bắt đầu bị xóa và khối đang chạy bị cắt giờ kết thúc về bây giờ (làm tròn lên 15 phút, đúng bước kéo của lưới), nên việc dự định 4 giờ mà xong sau 2 giờ chỉ còn chiếm 2 giờ. Khối đã kết thúc giữ nguyên vì hệ thống không ghi nhận giờ làm thật. Mở lại việc không khôi phục khối đã xóa hay đã cắt. |
| BR23 | Thanh việc đang làm: khối đang chạy là khối giờ của việc chưa `done` có `start_at` ≤ bây giờ < `end_at`; nhiều khối thì lấy khối kết thúc sớm nhất. Phần còn lại = (`end_at` – bây giờ) / (`end_at` – `start_at`); trên 25% là xanh, từ 25% trở xuống là vàng (khối 2 giờ chuyển vàng ở 30 phút cuối). Hoàn thành việc từ thanh áp dụng BR22 và thanh chuyển sang khối kế tiếp (khối sớm nhất có `start_at` sau bây giờ của việc chưa `done`). Khối đã kết thúc mà việc chưa xong không hiện trên thanh, chỉ hiện là khối lỡ ở Schedule (BR21). |
| | **Tích hợp lịch và email** |
| BR24 | Sự kiện `.ics` là dữ liệu chỉ đọc. Mỗi sự kiện, hoặc mỗi lần lặp của sự kiện lặp, được nhận diện bằng (nguồn, `UID`, `recurrence_id`). Mỗi lần đồng bộ chỉ lấy khoảng từ 7 ngày trước đến 90 ngày sau hôm nay (SP lấy 7 ngày trước đến 31 ngày sau; hệ thống kéo dài để thấy lịch thi và hạn nộp xa hơn một tháng), mở rộng luật lặp ở máy chủ, bỏ lần lặp bị `EXDATE` hoặc `STATUS:CANCELLED`, và chỉ giữ một bản khi nguồn phát cùng `UID` hai lần (ưu tiên bản có mô tả). Đồng bộ lại cập nhật theo khóa nhận diện; sự kiện biến mất khỏi nguồn hoặc ra ngoài khoảng thì xóa khỏi lịch nhưng **việc đã chuyển vẫn giữ**. Giới hạn đã biết: sự kiện bị xóa rồi tạo lại với cùng `UID` sau khi đã bị dọn có thể chuyển thành việc lần nữa. |
| BR25 | Một sự kiện chỉ chuyển thành tối đa một việc. Mỗi nguồn lịch có công tắc "Gửi vào Inbox" (`send_to_inbox`, mặc định bật): khi đồng bộ, sự kiện mới (bản ghi vừa được tạo trong lần đồng bộ đó) có thời điểm bắt đầu từ hôm nay trở đi tự tạo việc `inbox`; sự kiện đã qua hoặc đã có từ trước không tự tạo, nên việc đã xóa khỏi Inbox không bị tạo lại. Tắt công tắc thì sự kiện chỉ hiện trong lịch và Schedule; muốn thành việc thì bấm Convert to task trên Schedule (việc `todo` vào thẳng My tasks, BR02). Việc mang tiêu đề và mô tả của sự kiện; hạn là thời điểm bắt đầu của sự kiện (sự kiện cả ngày, tức `DTSTART` kiểu DATE hoặc dài từ 24 giờ trở lên: 23:59 ngày đó theo múi giờ người dùng); `source = ics`, `source_ref` là khóa nhận diện sự kiện. Việc là bản sao độc lập, đổi sự kiện về sau không ghi đè việc. Xóa việc thì sự kiện chuyển lại được. |
| BR26 | Một email chỉ tạo tối đa một việc cho mỗi người dùng: cặp (người dùng, Message-ID) là duy nhất. Email gửi tới địa chỉ không tồn tại hoặc tài khoản bị khóa thì bị bỏ qua. Tên việc là tiêu đề email đã bỏ tiền tố Re:, Fw:, Fwd: ở đầu; email không có tiêu đề vẫn tạo việc, tên là "No subject" (Kanboard bỏ qua loại email này [K]). Bản ghi chống trùng được ghi trước, trong cùng giao dịch với việc tạo việc, nên webhook gửi lại cùng lúc cũng chỉ tạo một việc (NFR08). Việc từ email ở `todo`, giao cho chủ địa chỉ, vào section đầu của My tasks (ngoại lệ của BR01 như Import CSV ở BR33: người dùng đã tự phân loại khi chuyển tiếp). Địa chỉ `token+p<mã dự án>` đưa việc vào dự án đó nếu người dùng là Chủ dự án hoặc Biên tập và dự án chưa lưu trữ, chưa xóa; không thì việc vào Inbox (`inbox`). |
| BR27 | Lịch xuất gồm: mỗi khối giờ của người dùng là một sự kiện (tiêu đề là tên việc) và mỗi việc `todo` có hạn mà người dùng phụ trách là một sự kiện ngắn tại thời điểm hạn; không xuất việc ở `inbox` (kể cả Pending và việc tự tạo từ `.ics`, tránh trùng hạn với lịch gốc), việc đã xong, việc trong Trash cùng khối giờ của nó, sự kiện `.ics` nhập từ ngoài, mô tả và tệp đính kèm. Xuất một chiều: thay đổi bên lịch ngoài không quay lại hệ thống. |
| | **Thông báo và báo cáo** |
| BR28 | Nhắc theo hạn áp dụng cho việc chưa `done` có hạn được giao cho người dùng, theo một cài đặt chung gồm bốn mốc bật tắt riêng: 1 ngày trước, 1 giờ trước, khi tới hạn, 1 ngày sau hạn (quá hạn). Hạn chỉ có ngày được coi là lúc bắt đầu giờ làm việc của ngày đó, và bỏ mốc 1 giờ trước. Mốc **trước hạn** rơi ngoài giờ làm việc thì gửi sớm hơn, vào cuối khung giờ làm việc gần nhất trước nó, để không bao giờ tới sau hạn; mốc khi tới hạn và quá hạn rơi ngoài giờ làm việc thì chờ tới đầu khung giờ làm việc kế tiếp (BR29). Ví dụ hạn thứ Năm 18:00, giờ làm 08:00–17:00 (thứ Bảy 09:00–12:00): 1 ngày trước gửi thứ Tư 17:00, 1 giờ trước gửi thứ Năm 17:00, khi tới hạn gửi thứ Sáu 08:00, quá hạn gửi thứ Bảy 09:00. Mỗi mốc của một hạn gửi tối đa một email (`reminder_logs`); dời hạn thì các mốc tính lại theo hạn mới; việc đã xong, bỏ hạn hoặc tài khoản bị khóa thì không gửi. Khối giờ không có email nhắc (khối đang chạy đã hiện trên thanh việc đang làm). Giờ của hạn chọn trong panel không tự tạo khối giờ. |
| BR29 | Giờ gửi thông báo: mọi email (nhắc theo hạn, buổi sáng, @mention) chỉ gửi trong giờ làm việc của người nhận theo múi giờ của họ, không gửi vào ngày nghỉ; email rơi ngoài giờ chờ tới đầu khung giờ làm việc kế tiếp và được gom thành một email (trừ mốc trước hạn, BR28). Không có tạm dừng và chọn nhịp; tắt công tắc thì ngừng loại email đó. **Email buổi sáng "Your day"** (`users.daily_digest`, mặc định bật) gửi một lần lúc bắt đầu giờ làm việc của mỗi ngày làm (`daily_digest_sent_on` chống gửi hai lần): sự kiện và khối giờ hôm nay, việc tới hạn hôm nay và việc quá hạn, mục vào Inbox, @mention và trả lời mới kể từ email trước, việc mình giao còn Pending quá 2 ngày (BR03); không có gì thì không gửi. **Email @mention và trả lời**: trong ngày, lượt được @mention, bình luận và trả lời mà người nhận được báo (BR15) tạo sau email trước (`inbox_digest_sent_at`) được gom lại và gửi khi đã qua ít nhất 2 giờ kể từ email trước; nội dung đã nằm trong email buổi sáng thì không gửi lại. |
| BR30 | Dashboard và Story points: Dashboard không tùy chỉnh được nên chỉ dùng thuộc tính có sẵn (dự án, người phụ trách, hạn, trạng thái, section, Story points, khối giờ, phụ thuộc), không dùng field người dùng thêm. Dashboard chỉ đếm việc cấp trên, không đếm mốc (mốc có danh sách riêng ở Dashboard dự án) và việc con. Overdue: việc chưa `done` đã qua hạn (BR19). Due in 7 days: việc chưa `done`, chưa quá hạn, ngày hạn từ hôm nay đến 7 ngày sau. Missed blocks: việc có khối lỡ (BR21). Completed in 7 days: `completed_at` từ 6 ngày trước đến hôm nay. Task completion over time: mỗi ngày trong 28 ngày gần nhất, Total là số việc có `created_at` đến hết ngày đó, Completed là số việc có `completed_at` đến hết ngày đó. Story points là số không âm trên việc dự án (mốc không có); Share của một thành viên là tổng điểm các việc được giao cho người đó chia tổng điểm của dự án, làm tròn phần trăm; khi chưa việc nào có điểm thì tính theo số việc. Mốc **At risk** khi còn chờ việc chưa xong và: hạn của mốc trong 7 ngày tới, hoặc một việc nó chờ đã quá hạn, hoặc một việc nó chờ có hạn vào hoặc sau ngày của mốc (xung đột của BR08); mốc đã qua hạn mà chưa xong là **Overdue**. Số liệu tính khi xem, không lưu; danh sách mở từ một số giữ đúng các việc lúc bấm. |
| | **Lịch sử và khôi phục** |
| BR36 | Nhật ký (`audit_logs`) chỉ thêm, không sửa, không xóa. **Ghi**: việc và việc con (tạo; sửa tiêu đề, mô tả, ngày bắt đầu, hạn, người phụ trách, dự án, section, field, mốc; hoàn thành, mở lại; xóa, khôi phục), phụ thuộc (nối, gỡ); dự án (tạo, đổi tên, lưu trữ, xóa, khôi phục); thành viên và lời mời (mời, tham gia, thu hồi, đổi vai trò, gỡ); section, field, option (thêm, đổi tên, xóa); page (lưu nội dung, xóa, khôi phục); bình luận, message (sửa, xóa); tệp, link (thêm, xóa); nguồn lịch (thêm, xóa); khối giờ (xóa); Import CSV; khóa, mở khóa tài khoản. **Không ghi**: thao tác chỉ xem, đổi bộ lọc, sắp xếp, view tạm, dời hay đổi độ dài khối giờ, từng sự kiện khi đồng bộ `.ics`. Các lần sửa liên tiếp của cùng người trên cùng trường của cùng đối tượng trong 5 phút gộp thành một dòng (giữ giá trị cũ đầu tiên và giá trị mới cuối cùng). Thao tác của hệ thống (đồng bộ, webhook email) có người làm rỗng. Dòng của thao tác xóa lưu thêm tiêu đề (hoặc tên) và người phụ trách của đối tượng vào `old_values`, để Activity và Contribution vẫn đọc được sau khi đối tượng bị xóa hẳn; dòng đó không mở được nữa và ghi "Permanently deleted". Ai thấy dòng nào: dòng của việc cá nhân chỉ chủ việc; dòng của dự án mọi thành viên hiện tại; quản trị viên chỉ thấy siêu dữ liệu (người, hành động, loại đối tượng, thời điểm, IP). |
| BR37 | Hoàn tác và khôi phục. **Undo** (nút trong thông báo, hoặc Ctrl+Z khi con trỏ không ở ô nhập liệu để không trùng hoàn tác khi gõ) chỉ cho thao tác của chính mình, khi thông báo còn hiện (ngoại lệ: Undo import ở dòng Activity của lần nhập, người nhập hoặc Chủ dự án bấm được bất cứ lúc nào, BR33), và khôi phục nguyên trạng cả lô (xóa mềm thì bỏ `deleted_at`, Import thì xóa mềm cả lô, xóa section hay field thì tạo lại kèm giá trị trên các việc từ `old_values`). **Restore this value** đặt lại một trường về giá trị cũ và ghi thành một dòng nhật ký mới, không xóa dòng cũ; trường đã bị sửa tiếp sau mốc đó thì hỏi xác nhận; giá trị không còn hợp lệ (người phụ trách không còn là thành viên, section hay option đã xóa) thì từ chối kèm lý do. Khôi phục mô tả hoặc page thay cả nội dung bằng bản đã chọn. Quyền theo Bảng 2.3; dự án đã lưu trữ chỉ đọc nên không khôi phục được (BR14). |
| BR38 | Trash: việc, dự án, page, bình luận, message, tệp, link, nguồn lịch, mục Inbox bị xóa là xóa mềm và vào Trash; section, field, option, view, khối giờ không vào Trash (chỉ Undo ngay được). Mục bị xóa kèm theo mục cha (việc con, bình luận, tệp của việc; việc và message của dự án; trả lời của message) có chung lô với mục cha nên khôi phục mục cha thì khôi phục lại chúng; mục đã bị xóa riêng từ trước thì không. Mỗi người dùng có một Trash (không có Trash riêng cho dự án hay My tasks): mục vào Trash của **người đã xóa nó**, kể cả khi mục do người khác tạo; dự án bị xóa vào Trash của Chủ dự án đã xóa nó (khôi phục dự án thì khôi phục cả việc, message cùng lô). Chỉ người xóa thấy và khôi phục mục từ Trash; việc thuộc dự án mà người đó không còn quyền Biên tập thì Restore bị tắt kèm lý do. Lối thoát khi người khác xóa nhầm: dòng xóa trong Activity của dự án có Restore cho Chủ dự án (UC42). Việc khôi phục về section cũ, section không còn thì về section đầu; khôi phục nguồn lịch thì đồng bộ lại. Bấm một việc trong Trash mở panel chỉ đọc: dải "Deleted by X · n days left" kèm Restore (theo quyền ở trên), tab History xem được nhưng không có Restore this value. Mục nằm trong Trash quá 30 ngày bị Bộ lập lịch xóa hẳn (kèm tệp trên đĩa) và không khôi phục được nữa; dòng nhật ký vẫn giữ. |
| BR39 | Contribution tính khi xem, trên toàn bộ thời gian của dự án, cho mỗi thành viên hiện tại và người đã rời (ghi Former member): Assigned là việc cấp trên đang giao cho người đó (trừ mốc, gồm cả Pending); Done là phần trong đó đã `done`; Story points done là tổng điểm việc đã xong; Updates là số dòng nhật ký người đó tạo trên việc và page của dự án (sau khi gộp 5 phút); Comments là số bình luận, message và trả lời còn hiện. Việc giao lại thì tính cho người phụ trách hiện tại. Không chấm điểm hay xếp hạng. Bản minh chứng ghi tên dự án, thời điểm xuất, người xuất và dòng "Số liệu tính từ nhật ký thao tác của hệ thống". |
| | **Quản trị** |
| BR31 | Tài khoản bị khóa không đăng nhập được, các session đang mở bị chấm dứt, không nhận email thông báo, webhook email không tạo việc và link xuất lịch trả 404. Quản trị viên không tự khóa mình và không khóa được quản trị viên cuối cùng còn hoạt động. |

## 2.2. Thiết kế cơ sở dữ liệu

### 2.2.1. Mô hình dữ liệu

Mô hình xoay quanh `tasks`. Một việc có thể thuộc dự án hoặc cá nhân (`project_id` rỗng), có nhiều khối giờ (`time_blocks`) và có thể bắt nguồn từ sự kiện lịch hoặc email. Khái niệm **hạn chót** (`due_at`, khi nào phải xong) tách khỏi **khối giờ** (khi nào ngồi làm), đúng khoảng trống khảo sát ở mục 1.3.2. Việc còn có **ngày bắt đầu** (`start_date`, khoảng dự kiến cho Calendar và Timeline), có thể là **mốc** (`is_milestone`), và việc dự án **phụ thuộc** được việc khác (bảng `task_dependencies`).

Mô hình lấy Vikunja [V] làm mẫu. Trạng thái của việc chỉ có `inbox`, `todo`, `done`. Cột của bảng dự án là section (option của field Section trong bảng `fields`), không phải trạng thái; `inbox` không nằm trong cột nào vì Inbox là danh sách riêng.

Thuộc tính thêm của việc là field (bảng `fields`); giá trị lưu ở cột JSON `tasks.field_values` (page và tệp đính kèm cũng có cột này), khóa là `id` của field, thay vì bảng EAV (mỗi giá trị một dòng). Đọc một việc là có đủ giá trị, không thêm bảng nối, và MySQL vẫn lọc, nhóm được trên JSON; khi đo thấy chậm mới thêm generated column kèm chỉ mục. Cách hiển thị (các tab) lưu ở bảng `views`, mỗi view một cột `config` JSON.

**Bảng 2.10. Đối chiếu mô hình dữ liệu với Vikunja**

| Khái niệm | Vikunja | Hệ thống | Lý do |
| --- | --- | --- | --- |
| Dự án | `projects`, lồng nhau (`parent_project_id`), `is_archived` | `projects` phẳng, `archived_at` | Dự án con nằm ngoài phạm vi |
| Trạng thái | `done` kèm bucket thuộc view, đồng bộ qua `done_bucket_id` | Một cột `tasks.status` (`inbox`, `todo`, `done`) | Một nguồn sự thật, không lệch |
| Cột của bảng | `buckets` thuộc từng view, `task_buckets` | Field Section hệ thống (`fields.system_key = section`), giá trị trong `tasks.field_values` | Cột không gắn với trạng thái; dùng chung với section của My tasks; Board theo section hay theo field khác là cùng một cơ chế |
| Việc con | Quan hệ `subtask` trong `task_relations` (11 kiểu) | `tasks.parent_id`, một cấp | Chỉ cần việc con |
| Phụ thuộc | `precedes`, `follows`, `blocking`, `blocked` trong `task_relations` | `task_dependencies` (`task_id`, `blocked_by_id`), chỉ kiểu xong mới bắt đầu | Đủ cho Timeline của đồ án nhóm; tra được hai chiều, cascade khi xóa việc |
| Thời gian | `due_date`, `start_date`, `end_date` trên việc | `start_date` (chỉ ngày), `due_at` và nhiều `time_blocks` | Một việc làm trong nhiều buổi; ngày bắt đầu chỉ để vẽ dải trên Calendar và Timeline |
| Nhãn | `labels`, `label_tasks` | Field Multi-select Labels trong `fields` | Dùng chung cách lọc, nhóm, cột với các field khác |
| Trường tùy chỉnh | Không có (ưu tiên là cột cố định 0–5) | `fields` (năm kiểu, `options` JSON; field hệ thống Section và Story points) và `tasks.field_values` JSON | Người dùng tự thêm thuộc tính (môn học, loại việc) mà không đổi lược đồ |
| View | `project_views` (list, gantt, table, kanban; `filter` JSON, `position`) | `views` của dự án hoặc của My tasks (`config` JSON, `position`, `is_default`) | My tasks cũng cần view; cấu hình là một cột JSON |
| Quyền | Read, Write, Admin; theo người dùng, team, link | `viewer`, `editor`, `owner` theo người dùng; một chủ dự án | Đủ cho phạm vi đề tài |
| Xóa | Xóa mềm việc, giữ 30 ngày | Xóa mềm `tasks`, `projects` | Giữ ý tưởng |
| Trao đổi | `task_comments` (bình luận của việc) | `comments` thuộc một việc hoặc một message, `messages` cho chủ đề của dự án | Message dùng lại cách lưu bình luận cho phần trả lời; người được nhắc lưu JSON `mentions` thay vì bảng nối |

### 2.2.2. Sơ đồ ERD

[CHÈN HÌNH TẠI ĐÂY – ERD dựng từ `assets/chapter_02/erd.dbml`]

*Hình 2.2. Sơ đồ ERD*

*Nguồn: Nhóm tự vẽ.*

*Sơ đồ bỏ cột thời điểm tạo và sửa (`created_at`, `updated_at`); mã nguồn sơ đồ: `assets/chapter_02/erd.dbml` (DBML).*

### 2.2.3. Mô tả các bảng dữ liệu

**Bảng 2.11. Danh sách bảng dữ liệu**

| Bảng | Vai trò | Ghi chú | Nguồn |
| --- | --- | --- | --- |
| `users` | Tài khoản | `role` hệ thống, `is_locked`, múi giờ, `inbox_token` tạo địa chỉ nhận email, `calendar_token` tạo link xuất lịch; cài đặt thông báo chung: `remind_day_before`, `remind_hour_before`, `remind_at_due`, `remind_overdue` (boolean, mặc định bật), `daily_digest` (bật/tắt email buổi sáng "Your day"), `daily_digest_sent_on` (ngày đã gửi, chống gửi hai lần), `mention_digest` (bật/tắt email @mention và trả lời, mặc định bật), `inbox_digest_sent_at` (gom @mention và trả lời, tối đa 2 giờ một lần), `onboarded_at` (đã xong hướng dẫn lần đầu) | [V] múi giờ trong cài đặt; [A] Do not disturb |
| `working_hours` | Giờ làm việc từng ngày | Khóa chính `id`, duy nhất (`user_id`, `weekday` 0–6, 0 là Chủ nhật); `start_time`, `end_time` (CHECK `end_time` > `start_time`); ngày không có dòng là ngày nghỉ; tạo sẵn thứ Hai đến thứ Sáu 08:00–17:00 khi đăng ký | [SP] giờ làm việc; [A] ngày nghỉ |
| `reminder_logs` | Email nhắc đã gửi | Khóa duy nhất (`task_id`, `user_id`, `stage`, `due_at`) chống gửi trùng; `stage` là `day_before`, `hour_before`, `at_due` hoặc `overdue`; `sent_at`. Dời hạn thì `due_at` khác nên các mốc được tính lại (BR28) | Thiết kế mới |
| `projects` | Dự án | Không có cột chủ dự án (chủ nằm ở `project_members`); `archived_at` để lưu trữ; xóa mềm; không có cột mô tả (mô tả dự án viết trên một page) | [V], [A] |
| `project_members` | Thành viên và vai trò dự án | Khóa chính `id`, duy nhất (`project_id`, `user_id`); `role` (`owner`, `editor`, `viewer`) là nơi duy nhất lưu Chủ dự án; cột sinh `owner_flag` (1 khi `owner`, ngược lại rỗng) kèm khóa duy nhất (`project_id`, `owner_flag`) nên CSDL không cho một dự án có hai chủ (BR12); `starred` (mặc định false) là dấu sao riêng của từng thành viên, quyết định dự án có hiện trong mục Starred của thanh bên | [V], [A] |
| `messages` | Message của dự án | `project_id`, `author_id`, `title` (tối đa 255 ký tự), `body` (chữ thường), `mentions` JSON (mảng `user_id` được nhắc), `edited_at`, `last_activity_at` (thời điểm message hoặc trả lời mới nhất, để sắp xếp và phân trang); xóa mềm (BR15) | [A] |
| `comments` | Bình luận | Đúng một trong `task_id` (bình luận của việc) hoặc `message_id` (trả lời message); `author_id`, `body`, `mentions` JSON, `edited_at`; xóa mềm; không có cột cha nên chỉ một cấp (BR15) | [A], [V] |
| `tasks` | Việc | Thực thể trung tâm; `parent_id` cho việc con; `start_date` (DATE, BR06); `position`, `my_position` (thứ tự tự xếp trong dự án và trong My tasks của người phụ trách, BR42); `is_milestone` (BR07); `source`, `source_ref` ghi nguồn gốc; `field_values` (JSON, khóa là `id` của field: một option, mảng option, số, chuỗi hoặc ngày), gồm cả section trong dự án, section trong My tasks của người phụ trách và Story points; không có cột ước tính thời gian (thời gian dự định là độ dài các khối giờ); `creator_id`, `created_at`, `updated_at`, `completed_at` hiện được thành cột và dựng lại biểu đồ hoàn thành của Dashboard (BR30); xóa mềm | [V] |
| `task_dependencies` | Phụ thuộc giữa hai việc | Khóa chính kép (`task_id`, `blocked_by_id`): `task_id` chờ `blocked_by_id` xong (kiểu FS); hai việc cùng dự án, không vòng lặp (BR08); cả hai cột cascade theo `tasks` | [A], [V] |
| `fields` | Field của người dùng hoặc của dự án | Đúng một trong `user_id` hoặc `project_id`; `name`, `type` (`single_select`, `multi_select`, `number`, `text`, `date`), `options` JSON (`[{id, name, color}]`), `system_key` (`section`, `points` hoặc rỗng), `position`. Khi đăng ký tạo field Section của My tasks (option Recently assigned); khi tạo dự án tạo field Section (option Untitled section) và field Story points. Không có thư viện field dựng sẵn: Saved fields là mẫu thuộc tính người dùng tự lưu (`field_templates`); chọn một mẫu là tạo một dòng `fields` mới, không giữ liên kết | [A] |
| `views` | Tab của My tasks hoặc của dự án | Đúng một trong `user_id` hoặc `project_id`; `name`, `type` (`list`, `board`, `calendar`, `dashboard`, `documents`, `page`; dự án thêm `timeline`, `messages`), `config` JSON (`quick`, `filters`, `sort`, `group`, `columns`, `subtasks`, `zoom`, `layout` của Documents, `page` của tab Page; Dashboard không dùng), `position`, `is_default`; tạo sẵn List, Board, Calendar, Dashboard, Documents khi đăng ký và khi tạo dự án, dự án thêm Timeline và Messages (BR11) | [A], [V] |
| `time_blocks` | Khối giờ | Nhiều khối cho một việc; truy vấn theo (`user_id`, `start_at`); không có cột trạng thái lỡ hay xong, hai trạng thái này suy ra từ `end_at` và trạng thái của việc (BR21, BR22) | [SP], [FC] |
| `pages` | Trang ghi chú | Đúng một trong `user_id` hoặc `project_id`; `title`, `icon`, `content` JSON (tài liệu của editor), `content_text` (văn bản thuần để tìm), `field_values` JSON, `position`, `creator_id`; xóa mềm | [A] |
| `attachments` | Tệp và link | Thuộc một việc, page, dự án hoặc người dùng (morph `attachable_type`, `attachable_id`); `kind` (`file`, `link`), tên, `url` (link) hoặc đường dẫn lưu, kích thước, kiểu MIME (tệp), `field_values` JSON, `creator_id`; xóa mềm; morph map `task`, `page`, `project`, `user` (không lưu tên class); từ upload, Add a link hoặc email | [V], [K], [A] |
| `calendar_sources` | Nguồn `.ics` | `url` mã hóa; lần đồng bộ cuối và lỗi; `send_to_inbox` (mặc định true, BR25); xóa mềm | [SP] |
| `calendar_events` | Sự kiện đã đồng bộ | Duy nhất theo (`source_id`, `uid`, `recurrence_id`); `task_id` duy nhất khi đã chuyển; `location`, `url` (chỉ `http`/`https`, tối đa 2048), `categories` (Moodle ghi tên môn), `organizer`, `attendees` (tên hoặc email, nối bằng dấu phẩy) cho Inbox và Schedule; sự kiện không có độ dài (`end_at` rỗng hoặc bằng `start_at`, như hạn Moodle) hiện ở hàng Due | [SP] |
| `inbound_emails` | Email đã xử lý | Duy nhất theo (`user_id`, `message_id`) để chống trùng; `sender` hiện ở Inbox (cột Arrived from) | [K] không có bảng này |
| `project_templates` | Mẫu dự án người dùng tự lưu | `user_id`, `name` (tối đa 100, duy nhất theo người), `content` JSON: section (kèm màu, id option), field dự án, tên mốc, tab kèm `config`; chỉ người lưu thấy, dùng, xóa; dự án tạo từ mẫu không giữ liên kết (BR35) | [A] Save as template |
| `field_templates` | Mẫu thuộc tính người dùng tự lưu | `user_id`, `name` (duy nhất theo người), `type`, `options` JSON; dùng lại ở My tasks và mọi dự án qua Add field > Saved fields (FR16) | Thiết kế mới |
| `audit_logs` | Nhật ký thao tác (audit trail) | Chỉ thêm, không sửa, không xóa. `user_id` (rỗng khi hệ thống làm: đồng bộ `.ics`, webhook email), `project_id` (rỗng khi không thuộc dự án), `action`, `auditable_type`, `auditable_id`, `old_values` và `new_values` JSON (chỉ các trường thay đổi, dùng để khôi phục giá trị), `batch_id` (một lô cho mỗi thao tác xóa, gồm cả các mục xóa kèm như việc con, bình luận, tệp, và cho mỗi lần Import CSV; Undo theo lô), `ip`, `user_agent`, `created_at`. Nguồn cho tab History, panel Activity, Trash và bảng Contribution | Hướng dẫn đồ án; thiết kế mới |
| `project_invitations` | Lời mời vào dự án | `project_id`, `email` (có thể chưa có tài khoản; rỗng với invite link), `role` (`editor`, `viewer`), `token` duy nhất, `invited_by`, `expires_at` (lời mời theo email; rỗng với invite link), `accepted_at` (lời mời theo email); thu hồi hoặc tắt link là xóa dòng (đã ghi nhật ký) (BR32) | Thiết kế mới |

### 2.2.4. Quan hệ và ràng buộc

- `project_members` cascade khi xóa dự án; duy nhất (`project_id`, `user_id`) và (`project_id`, `owner_flag`). "Ít nhất một chủ" do `MembershipService` kiểm tra khi gỡ hoặc hạ vai trò (BR12). `project_invitations` cascade theo dự án, `token` duy nhất.
- `tasks.project_id` cho phép rỗng; `tasks.parent_id` tham chiếu chính bảng `tasks` (xóa cha thì xóa việc con); `creator_id` → `users.id` (`restrict`); `assignee_id` → `users.id` (`set null`). Tài khoản không bị xóa, chỉ bị khóa (BR31).
- `tasks`: CHECK `start_date` rỗng hoặc (`due_at` có giá trị và `start_date` không sau ngày của `due_at`); CHECK mốc thì `start_date` rỗng (BR06, BR07). Ngày của `due_at` tính theo múi giờ người dùng trước khi so.
- `task_dependencies`: khóa chính (`task_id`, `blocked_by_id`), hai khóa ngoại tới `tasks.id` cascade, CHECK `task_id <> blocked_by_id`. "Cùng dự án" và "không vòng lặp" không viết được bằng ràng buộc CSDL nên `TaskService` kiểm tra khi thêm: nối A chờ B thì duyệt các việc B đang chờ (trực tiếp và gián tiếp), gặp A thì từ chối (BR08).
- `messages.project_id` → `projects.id`, `messages.author_id` và `comments.author_id` → `users.id`. `comments`: CHECK đúng một trong `task_id`, `message_id` có giá trị; `task_id` cascade theo `tasks`, `message_id` cascade theo `messages` (BR15). "Việc phải thuộc dự án" và "người viết là Biên tập trở lên" do Policy kiểm tra; người được báo suy ra từ người phụ trách, người tạo, tác giả các bình luận và `mentions`, nên không cần bảng người theo dõi.
- `fields.user_id` → `users.id` và `fields.project_id` → `projects.id` (cascade), CHECK đúng một trong hai có giá trị; `views` và `pages` cũng vậy. `attachments` dùng morph nên không có khóa ngoại tới chủ: ứng dụng kiểm tra chủ tồn tại và xóa tệp khi xóa việc, page hoặc dự án. Tên field không trùng trong cùng chủ (kiểm tra ở ứng dụng).
- `field_values` không có khóa ngoại tới `fields`: xóa field thì ứng dụng xóa khóa đó khỏi `field_values` của mọi việc, page và tệp; bỏ một option thì làm trống giá trị đó, riêng xóa section thì chuyển việc về section đầu (BR09, BR10). Một việc dự án mang hai giá trị Section (của dự án và của My tasks người phụ trách) trong cùng `field_values`, nên không cần hai cột hay bảng nối.
- `time_blocks.task_id` cascade theo việc; đổi người phụ trách thì xóa các khối chưa bắt đầu của người cũ, giữ khối đã qua; kiểm tra `end_at > start_at` ở tầng ứng dụng và (nếu CSDL hỗ trợ) bằng CHECK.
- `calendar_events`: duy nhất (`source_id`, `uid`, `recurrence_id`). `recurrence_id` rỗng khi sự kiện không lặp và là mốc bắt đầu gốc (UTC) của lần lặp khi có luật lặp hoặc ngoại lệ; cột lưu chuỗi rỗng thay vì `NULL` vì chỉ mục duy nhất của MySQL cho phép nhiều giá trị `NULL`. Nhờ vậy đồng bộ lại là cập nhật chứ không nhân đôi, kể cả sự kiện lặp có chung `UID`. `task_id` duy nhất để một sự kiện chỉ thành một việc; xóa nguồn thì xóa sự kiện, `tasks` đã tạo vẫn giữ (BR24); xóa việc thì gỡ `task_id`.
- `inbound_emails`: duy nhất (`user_id`, `message_id`) (BR26). Ràng buộc theo người dùng chứ không theo riêng `message_id`, vì cùng một email gửi tới địa chỉ của hai người dùng phải tạo việc cho cả hai.
- Chỉ mục: `tasks(assignee_id, status)`, `tasks(project_id, status)`, `tasks(project_id, completed_at)` (Dashboard dự án), `tasks(due_at)`, `task_dependencies(blocked_by_id)`, `time_blocks(user_id, start_at)`, `calendar_events(source_id, start_at)`, `pages(project_id)`, `pages(user_id)`, `attachments(attachable_type, attachable_id)`, `comments(task_id, created_at)`, `comments(message_id, created_at)`, `messages(project_id, created_at)`. Vikunja cũng đặt chỉ mục ghép trên `(project_id, done, due_date)` cho truy vấn danh sách [V]. Lọc, nhóm theo field đọc thẳng JSON (`field_values->>'$."<id>"'`); chỉ thêm generated column kèm chỉ mục cho field Section khi đo thấy chậm.
- `inbound_emails.task_id`, `calendar_events.task_id` → `set null` khi xóa việc; `audit_logs.user_id`, `audit_logs.project_id` → `set null` để giữ nhật ký.
- Chỉ mục của `audit_logs`: (`project_id`, `created_at`), (`auditable_type`, `auditable_id`), (`user_id`, `created_at`), (`batch_id`).
- Khóa ngoại còn lại dùng `restrict` hoặc `cascade` theo từng quan hệ, ghi trong migration.

## 2.3. Thiết kế kiến trúc

### 2.3.1. Kiến trúc tổng thể

![Hình 2.3. Sơ đồ kiến trúc tổng thể hệ thống](assets/chapter_02/architecture.png)

*Hình 2.3. Sơ đồ kiến trúc tổng thể hệ thống*

*Nguồn: Nhóm tự vẽ.*

- Trình duyệt chỉ nói chuyện với ứng dụng Laravel; việc tải và phân tích `.ics` do máy chủ PHP thực hiện. Lưới giờ kéo thả chạy bằng FullCalendar ở trình duyệt, mọi kiểm tra nghiệp vụ vẫn ở PHP.
- Bộ lập lịch gọi lệnh đồng bộ nguồn `.ics` và lệnh gửi thông báo định kỳ; người dùng cũng bấm đồng bộ tay được.
- Webhook email và link xuất lịch là hai điểm vào công khai ngoài đăng nhập: webhook bảo vệ bằng chữ ký, link xuất lịch bằng token bí mật, đều không dùng session.

### 2.3.2. Mô hình MVC và phân lớp

[CHÈN HÌNH TẠI ĐÂY – Route → Middleware → Controller → Service → Model → DB; View]

*Hình 2.4. Tổ chức Model – View – Controller và các lớp bổ sung*

*Nguồn: Nhóm tự vẽ.*

**Bảng 2.12. Trách nhiệm các thành phần trong kiến trúc**

| Lớp | Trách nhiệm | Ví dụ |
| --- | --- | --- |
| Model | Thực thể, quan hệ, scope truy vấn, cast (ví dụ `encrypted` cho `url`) | `Task`, `Project`, `TimeBlock`, `CalendarSource` |
| View | Giao diện Blade, component dùng chung | `planner`, `inbox`, `my-tasks`, `project` |
| Controller | Nhận request, gọi FormRequest và Policy, gọi Service, trả view hoặc JSON; không chứa nghiệp vụ | `TaskController`, `TimeBlockController`, `CalendarSourceController`, `InboundEmailController` |
| Service | Nghiệp vụ: chuyển trạng thái, kiểm tra khối giờ, đồng bộ `.ics`, ánh xạ email | `TaskService`, `PlannerService`, `IcsSyncService`, `EmailToTaskService` |
| Policy / FormRequest | Phân quyền và kiểm tra đầu vào | `TaskPolicy`, `ProjectPolicy`, `StoreTimeBlockRequest` |

Luồng xử lý một request đi theo Controller → Service → Model. Đây là MVC có thêm lớp Service, đúng cách hướng dẫn đồ án cho phép (mục 2.5 của hướng dẫn).

### 2.3.3. Thiết kế các thành phần hệ thống

Module chia theo đúng các nhóm use case ở mục 2.1.3.

**Bảng 2.13. Danh sách module chính**

| Module | Use case | Chức năng | Bảng chính | Nguồn |
| --- | --- | --- | --- | --- |
| Tài khoản | UC01–UC03, UC36 | Đăng ký, đăng nhập, hồ sơ, giờ làm việc, hướng dẫn lần đầu | `users`, `working_hours` | Hướng dẫn đồ án |
| Việc và Inbox | UC04–UC10 | Thêm, sửa, hoàn thành, xóa việc; việc con, mốc, phụ thuộc; Inbox và phân loại (kể cả việc được giao) | `tasks`, `task_dependencies` | [V], [SP], [A] |
| Tổ chức việc | UC11–UC14, UC37 | My tasks, trang dự án dạng view (List, Board, Calendar, Timeline), tìm, lọc, nhóm; tab view và Options; section; field; Export CSV | `views`, `fields`, `tasks.field_values` | [A], [V] |
| Dự án | UC15–UC19, UC38–UC39 | Dự án (kể cả mẫu dự án, mẫu thuộc tính tự lưu), thành viên, lời mời, vai trò, lưu trữ, dấu sao; bình luận trong việc, Messages; Import CSV | `projects`, `project_members`, `project_invitations`, `comments`, `messages`, `project_templates`, `field_templates` | [V], [A] |
| Tài liệu | UC20–UC21 | Documents (tệp, link, page của một nơi), page và editor, ghim page thành tab | `attachments`, `pages`, `views` | [A] |
| Lập kế hoạch | UC22–UC24 | Schedule ngày, tuần; khối giờ, khối lỡ, tổng giờ; thanh việc đang làm | `time_blocks`, `calendar_events`, `working_hours` | [SP], [FC] |
| Tích hợp lịch và email | UC25–UC30 | Nguồn `.ics`, đồng bộ, tự vào Inbox, chuyển thành việc; Email-to-Task; xuất lịch | `calendar_sources`, `calendar_events`, `inbound_emails`, `users.inbox_token`, `users.calendar_token` | [SP], [K], [A] |
| Thông báo và báo cáo | UC31–UC33 | Cài đặt và gửi email nhắc, email buổi sáng, email @mention gom lại; Dashboard của My tasks và dự án | `users`, `reminder_logs`, đọc `comments`, `messages`; truy vấn gộp trên `tasks`, `task_dependencies`, `time_blocks` | [A] |
| Lịch sử và khôi phục | UC40–UC44 | Ghi nhật ký (trait `Auditable`), Undo, History, Activity, Trash, Contribution và xuất minh chứng | `audit_logs`, cột `deleted_at` của các bảng xóa mềm | Rà soát sản phẩm; [A] |
| Quản trị | UC34–UC35 | Tài khoản, xem nhật ký (chỉ siêu dữ liệu) | `users`, `audit_logs` | Hướng dẫn đồ án |

## 2.4. Phân tích luồng nghiệp vụ chính

Luồng chính là **"từ nguồn ngoài đến khung giờ"**: một việc đi từ lịch hoặc email, qua Inbox và phân loại, được xếp giờ, thực hiện rồi hoàn thành. Luồng có nhiều bước (`inbox → todo → xếp giờ → done`, kèm section để tự sắp xếp) và nhiều quy tắc (BR01–BR03, BR09, BR17–BR22, BR24–BR26), không chỉ là CRUD độc lập.

### 2.4.1. Mô tả luồng nghiệp vụ

**Bảng 2.14. Các bước của luồng nghiệp vụ chính**

| Bước | Hành động | Quy tắc / kiểm tra |
| --- | --- | --- |
| 1 | Việc vào Inbox từ `.ics` (tự vào khi đồng bộ nếu nguồn bật "Gửi vào Inbox") hoặc do người khác giao trong dự án; việc tự thêm, email chuyển tiếp đi thẳng vào section của My tasks hoặc dự án (`todo`) | BR01, BR03, BR24–BR26 |
| 2 | Việc nằm ở Inbox, chưa có trạng thái làm việc. Việc được giao đã có dự án: vẫn ở Inbox đến khi người nhận Accept, đồng thời hiện trên bảng dự án với nhãn Pending | Mục Inbox chỉ người phụ trách thấy; nhãn Pending cả nhóm thấy (BR03) |
| 3 | Phân loại: gán dự án (cần quyền Biên tập trở lên) rồi bấm Convert to task, hoặc Accept việc được giao (`todo`); Decline thì việc bỏ người phụ trách và ở lại dự án. Việc rời Inbox vào section đầu của My tasks | BR02, BR03, BR09, BR14, Policy dự án |
| 4 | Xếp vào khung giờ: Waiting liệt kê việc `todo` chưa có khối (kể cả việc quá hạn), kéo vào lưới giờ hoặc bấm "Put in first free slot"; lưới hiển thị khối bận từ `.ics` | BR17–BR19 |
| 5 | Làm việc theo khối giờ; với việc dự án, kéo thẻ sang section nhóm tự đặt (ví dụ In progress) để báo tiến độ (không đổi trạng thái). Khối đã qua mà việc chưa xong và không còn khối sau là khối lỡ: người dùng Mark complete, Reschedule hoặc Remove block | BR09, BR21 |
| 6 | Xong thì bấm Mark complete, đổi sang `done`, ghi `completed_at`; khối chưa bắt đầu bị xóa, khối đang chạy bị cắt về bây giờ | BR02, BR22; ghi `audit_logs` |
| 7 | Tổng "đã xếp / có sẵn" và Dashboard cập nhật (việc xong trong 7 ngày, biểu đồ hoàn thành, phần đã làm của từng thành viên) | BR20, BR30 |

![Hình 2.5. Sơ đồ trạng thái của việc](assets/chapter_02/state_task_status.png)

*Hình 2.5. Sơ đồ trạng thái của việc*

*Nguồn: Nhóm tự vẽ.*

**Bảng 2.15. Bảng chuyển trạng thái**

| Trạng thái hiện tại | Hành động | Vai trò | Trạng thái kế tiếp | Điều kiện |
| --- | --- | --- | --- | --- |
| (chưa có) | Đồng bộ `.ics`, nhận email, được người khác giao | Hệ thống, Chủ dự án/Biên tập | `inbox` | BR01, BR03, BR25, BR26 |
| (chưa có) | Add task trong My tasks hoặc dự án; Convert to task trên Schedule | Người dùng, Biên tập | `todo` | BR01, BR25 |
| `inbox` | Gán dự án rồi Convert to task, hoặc Accept việc được giao | Người phụ trách | `todo` | BR02, BR03 |
| `inbox` (Pending) | Decline việc được giao | Người phụ trách | `todo`, không người phụ trách | BR03 |
| `todo` | Mark complete | Người phụ trách, Biên tập | `done` | BR02, BR22; ghi `audit_logs` |
| `done` | Bấm lại vòng tròn (mở lại) | Người phụ trách, Biên tập | `todo` | BR02; không khôi phục khối giờ đã xóa |

Ba luồng phụ đáng chú ý:

- **Đồng bộ nguồn `.ics` (UC26).** Tải link, kiểm tra nội dung là iCalendar, phân tích, mở rộng sự kiện lặp trong khoảng đồng bộ, loại bản trùng `UID`, rồi cập nhật theo (nguồn, `UID`, `recurrence_id`) trong một giao dịch và xóa sự kiện không còn; mục còn ở Inbox của sự kiện bị xóa ở nguồn cũng bị xóa mềm (xóa nguồn thì các mục Inbox đó đi cùng lô Undo). Khi lỗi, giữ nguyên dữ liệu cũ, chỉ ghi `last_error` (kèm tên máy chủ, không kèm link) (BR24, NFR05, NFR08).
- **Đổi section của thẻ trên Board của dự án (UC11).** Kiểm tra vai trò Biên tập trở lên, ghi section mới vào giá trị field Section của dự án trong `tasks.field_values`; trạng thái của việc không đổi (BR09).

- **Nhận email thành việc (UC28).** Khác với hai plugin Kanboard [K], luồng này kiểm tra chữ ký và độ mới của `timestamp`, tra người dùng theo token trong địa chỉ nhận thay vì theo email người gửi, và kiểm tra Message-ID để thao tác nhận email idempotent. Ở Kanboard, gửi lại cùng một request sẽ tạo việc mới. Webhook trả 200 cho mọi trường hợp bỏ qua để dịch vụ email không gửi lại liên tục; sai chữ ký thì trả 401.

## 2.5. Thiết kế route và endpoint

Ứng dụng chủ yếu render Blade; một số endpoint trả JSON cho thao tác kéo thả và được bảo vệ CSRF + session. Có thể gom dạng `Route::resource`. Dùng tên route (`route()`) khi tạo liên kết. Route xếp theo nhóm module của mục 2.3.3.

**Bảng 2.16. Danh sách route và endpoint chính**

| Phương thức | Đường dẫn | Mô tả | Quyền |
| --- | --- | --- | --- |
| GET | `/register`, `/login` | Form đăng ký, đăng nhập | Khách |
| POST | `/register`, `/login`, `/logout` | Xử lý xác thực | Khách / Người dùng |
| GET, PATCH | `/profile` | Hồ sơ, múi giờ, giờ làm việc từng ngày (`working_hours`) | Người dùng |
| GET, POST | `/onboarding` | Hướng dẫn lần đầu ba bước (giờ làm việc, link `.ics`, xếp việc đầu tiên); `POST` lưu từng bước, Skip all ghi `onboarded_at` (UC36) | Người dùng |
| GET | `/inbox?source=&sort=` | Danh sách việc chờ phân loại (lọc theo nguồn, sắp xếp) | Người dùng |
| POST | `/inbox/bulk` | Chuyển thành việc (My tasks hoặc một dự án) hoặc xóa nhiều mục Inbox trong một lô, một Undo; bỏ qua việc Pending | Người dùng |
| GET | `/search?q=` | Tìm việc và dự án theo tiêu đề (2–100 ký tự, tối đa 8 mục mỗi nhóm), chỉ những gì người dùng được xem | Người dùng |
| GET, POST | `/tasks` | Danh sách (lọc, tìm, phân trang), tạo việc (kèm `field_values` để vào đúng section hoặc nhóm, `is_milestone` khi tạo mốc) | Người dùng |
| GET, PATCH, DELETE | `/tasks/{task}` | Xem, sửa, xóa; sửa gồm cả `field_values`, `start_date`, `due_at`, `is_milestone`, `assignee_id`, dùng khi kéo thả giữa section hoặc nhóm và khi kéo thanh trên Timeline (JSON) | Policy việc |
| PATCH | `/tasks/{task}/status` | Mark complete và mở lại: đổi giữa `todo` và `done`; phân loại từ Inbox: `inbox` → `todo`; Accept (`inbox` → `todo`) và Decline (`decline`: bỏ người phụ trách, `inbox` → `todo`) việc được giao (JSON, BR03) | Policy việc; Accept, Decline: người phụ trách |
| PATCH | `/tasks/reorder` | Đổi thứ tự tự xếp: việc, nơi (`project` hoặc `my`), việc đứng trước; kèm giá trị nhóm mới khi kéo sang nhóm khác (JSON, BR42) | Policy việc |
| GET | `/tasks/export?project=&rows=view\|all&columns=shown\|all&subtasks=0\|1&ids=&cols=` | Export CSV của view List (My tasks khi không có `project`): `ids` là việc theo thứ tự đang hiện, `cols` là cột theo thứ tự; UTF-8 có BOM (UC37, BR34) | Người dùng; Chỉ xem trở lên (dự án) |
| POST, DELETE | `/tasks/{task}/dependencies`, `/tasks/{task}/dependencies/{blocker}` | Nối việc với việc nó chờ (`blocked_by_id`), gỡ liên kết (JSON); 422 khi khác dự án, trùng hoặc gây vòng lặp (BR08) | Biên tập trở lên |
| GET | `/my-tasks?view={view}` | My tasks: mở tab `view` (mặc định tab List đầu tiên); bộ lọc, sắp xếp, nhóm, cột lấy từ `views.config` | Người dùng |
| POST, PATCH, DELETE | `/views`, `/views/{view}` | Thêm, đổi tên, xóa, sắp xếp tab; lưu `config` (My tasks gọi mỗi khi đổi, dự án gọi khi bấm Save view); đặt làm mặc định (dự án). Xóa List cuối cùng trả 422 | Chủ view (My tasks); Biên tập trở lên (dự án) |
| POST, DELETE | `/field-templates`, `/field-templates/{template}` | Lưu một field (tên, kiểu, option) thành mẫu thuộc tính của tôi (trùng tên thì cập nhật), xóa mẫu (JSON) | Người dùng (chỉ mẫu của mình) |
| POST, DELETE | `/projects/{project}/template`, `/project-templates/{template}` | Save as template: lưu cấu trúc dự án thành mẫu của tôi (trùng tên thì cập nhật); xóa mẫu (JSON) | Thành viên dự án; chỉ người lưu xóa |
| POST, PATCH, DELETE | `/fields`, `/fields/{field}` | Thêm field (mới hoặc từ Saved fields), sửa tên và option, xóa field của tôi hoặc của dự án (JSON; field dự án kèm `project_id`). Section là option của field Section nên thêm, đổi tên, xóa, sắp xếp section cũng đi qua `PATCH`; field hệ thống không xóa được | Chủ field (cá nhân); Biên tập trở lên (dự án) |
| GET, POST | `/projects` | Danh sách (`?q=&owner=&role=&status=&starred=&sort=`), tạo dự án | Người dùng |
| GET, PATCH, DELETE | `/projects/{project}?view={view}` | Xem (tab view), sửa, lưu trữ, xóa | Policy dự án |
| PATCH, DELETE | `/projects/{project}/members` | Đổi vai trò, gỡ thành viên (BR12) | Chủ dự án |
| POST, DELETE | `/projects/{project}/invitations`, `/projects/{project}/invite-link` | Mời nhiều email, thu hồi lời mời; bật, tắt, tạo lại link mời theo vai trò (UC16) | Chủ dự án |
| GET, POST | `/invitations/{token}` | Trang nhận lời mời: xem dự án, vai trò; chấp nhận (chưa đăng nhập thì qua đăng nhập, đăng ký rồi quay lại); link hết hạn, bị thu hồi báo lỗi (UC39) | Khách, Người dùng |
| POST | `/projects/{project}/import`, `/projects/{project}/import/confirm` | Import CSV: đọc file, ghép cột, trả xem trước kèm lỗi từng dòng (JSON cho hộp thoại); xác nhận tạo việc trong một lô (UC38, BR33) | Biên tập trở lên |
| GET | `/projects/{project}/activity?user=&page=` | Activity của dự án cho panel bên phải, mới nhất trước, lọc theo người, Show older (JSON, UC42) | Chỉ xem trở lên |
| GET | `/projects/{project}/contribution/export?format=pdf\|csv` | Minh chứng đóng góp: `pdf` mở trang Evidence in được (lưu PDF bằng trình duyệt), `csv` tải bảng Contribution (UC44) | Chỉ xem trở lên |
| PATCH | `/projects/{project}/star` | Gắn hoặc gỡ dấu sao của tôi cho dự án (không áp dụng cho dự án đã lưu trữ) | Thành viên dự án |
| GET, POST | `/tasks/{task}/comments` | Bình luận của việc dự án; thêm bình luận kèm `mentions` (JSON) | Thành viên dự án (thêm: Biên tập trở lên) |
| PATCH, DELETE | `/comments/{comment}` | Sửa, xóa bình luận hoặc trả lời | Người viết (còn là Biên tập trở lên) |
| GET, POST | `/projects/{project}/messages` | Message của dự án (tab Messages mở bằng `/projects/{project}?view=`), gửi message | Thành viên dự án (gửi: Biên tập trở lên) |
| POST | `/messages/{message}/comments` | Trả lời message | Biên tập trở lên |
| PATCH, DELETE | `/messages/{message}` | Sửa, xóa message (kèm trả lời) | Người viết (còn là Biên tập trở lên) |
| POST, DELETE | `/tasks/{task}/attachments` | Tải lên tệp, thêm link, xóa | Policy việc |
| GET, POST | `/documents?project={project}` | Documents của My tasks (không có `project`) hoặc của dự án: danh sách tệp, link, page; tải tệp lên, thêm link cho nơi đó | Người dùng; Biên tập trở lên (thêm ở dự án) |
| PATCH, DELETE | `/attachments/{attachment}` | Sửa tên, `field_values`; xóa tệp hoặc link | Policy của chủ (việc, page, dự án, người dùng) |
| POST | `/pages` | Tạo page cho tôi hoặc cho dự án (kèm `project_id`) | Người dùng; Biên tập trở lên (dự án) |
| GET, PATCH, DELETE | `/pages/{page}` | Mở page; tự lưu tiêu đề, icon, `content`, `field_values`; xóa page (kèm tệp và các tab ghim nó) | Chủ page hoặc thành viên dự án (sửa: Biên tập) |
| POST | `/pages/{page}/attachments` | Tải ảnh, tệp chèn vào page | Như `/pages/{page}` |
| POST | `/pages/{page}/editing` | Báo đang sửa page; trả danh sách người đang sửa cho dải "X is editing this page" (JSON, BR41) | Biên tập trở lên |
| GET | `/schedule?view=day\|week&date=` | Schedule (ngày, tuần) | Người dùng |
| GET | `/time-blocks?from=&to=` | Khối giờ, sự kiện bận và hạn của việc trong khoảng (JSON) | Người dùng |
| POST, PATCH, DELETE | `/time-blocks`, `/time-blocks/{block}` | Tạo, dời/đổi độ dài, xóa khối giờ (JSON); Reschedule khối lỡ là `PATCH` | Chủ khối |
| GET, POST | `/calendar-sources` | Danh sách, thêm nguồn | Người dùng |
| PATCH, DELETE | `/calendar-sources/{source}` | Sửa tên, màu, `send_to_inbox`; xóa | Chủ nguồn |
| POST | `/calendar-sources/{source}/sync` | Đồng bộ ngay | Chủ nguồn |
| POST | `/calendar-events/{event}/convert` | Chuyển thành việc `todo` vào My tasks (sự kiện đã có việc còn ở Inbox thì đưa việc đó sang `todo`) | Chủ nguồn |
| POST | `/webhooks/inbound-email` | Nhận email (không dùng session/CSRF, xác thực chữ ký) | Dịch vụ email |
| GET, POST | `/settings/inbox-address` | Xem, tạo lại địa chỉ nhận việc | Người dùng |
| GET, POST | `/settings/calendar-export` | Xem link, tạo lại link | Người dùng |
| GET | `/calendar/{token}.ics` | Lịch xuất (không dùng session, xác thực bằng token) | Ứng dụng lịch ngoài |
| GET, PATCH, POST | `/settings/notifications`, `/settings/notifications/test` | Mốc nhắc theo hạn, email buổi sáng, email @mention; gửi email thử | Người dùng |
| GET | `/dashboard?project={project}` | Số liệu Dashboard của My tasks (không có `project`) hoặc của dự án (JSON), mỗi số kèm danh sách id việc đứng sau nó; tab Dashboard mở bằng `/my-tasks?view=` hoặc `/projects/{project}?view=` | Người dùng; Thành viên dự án |
| GET | `/tasks/{task}/history`, `/pages/{page}/history` | History của việc, page: người, giờ, `cũ → mới`; bản cũ của nội dung dài (JSON, UC41) | Thấy được việc, page |
| POST | `/audit-logs/{log}/restore` | Restore this value (việc) hoặc Restore this version (page), ghi thành dòng nhật ký mới; 422 khi giá trị không còn hợp lệ (BR37) | Biên tập trở lên (dự án); chủ việc, page (cá nhân) |
| POST | `/undo/{batch}` | Hoàn tác cả lô thao tác vừa làm: xóa, Import (UC40); Undo import từ dòng Activity cũng gọi route này (BR33) | Người tạo lô; lô Import: người nhập hoặc Chủ dự án |
| GET | `/trash?place=` | Trash của người đang đăng nhập: mục mình đã xóa ở mọi nơi, lọc theo nơi (UC43) | Người dùng |
| POST | `/trash/{type}/{id}/restore` | Khôi phục việc, dự án, page, bình luận, message, tệp, link, nguồn lịch, mục Inbox (dự án kèm cả lô); từ chối việc con khi việc cha còn trong Trash (BR38) | Người đã xóa; Chủ dự án (từ Activity) |
| GET, PATCH | `/admin/users`, `/admin/users/{user}` | Quản lý, khóa/mở khóa | Quản trị viên |
| GET | `/admin/audit-logs?user=&action=&from=&to=&page=` | Nhật ký thao tác, chỉ siêu dữ liệu; lọc người, hành động, khoảng ngày; phân trang (UC35) | Quản trị viên |

Chuẩn lỗi: 401/403 cho quyền, 404 không có, 419 hết hạn CSRF, 422 dữ liệu sai kèm danh sách lỗi theo trường. Hệ thống không cung cấp API công khai cho ứng dụng bên thứ ba.

## 2.6. Thiết kế UI/UX

### 2.6.1. Sơ đồ điều hướng và danh sách màn hình

![Hình 2.6. Sơ đồ điều hướng (sitemap)](assets/chapter_02/navigation.png)

*Hình 2.6. Sơ đồ điều hướng (sitemap)*

*Nguồn: Nhóm tự vẽ.*

**Bảng 2.17. Danh sách màn hình**

| Màn hình | Mục đích |
| --- | --- |
| Đăng nhập, Đăng ký | Vào hệ thống |
| Thanh bên (mọi màn hình) | Inbox (kèm số việc), My tasks, Schedule, Projects, Trash; mục Starred liệt kê dự án đã gắn sao (thu gập được, nhớ trạng thái; chưa có thì gợi ý vào Projects); Admin (Users, Audit log) với quản trị viên. Cuối thanh là avatar, tên, email: bấm mở menu Profile, Settings, Getting started, Log out. Nút ở đầu thanh thu gọn thanh thành cột icon (rê chuột hiện tên, Inbox giữ số đếm ở góc icon, dự án gắn sao còn chấm màu); trình duyệt nhớ trạng thái |
| Thanh trên (mọi màn hình) | Tìm kiếm; nút Lịch mở ngăn bên phải, mỗi nguồn `.ics` một tab liệt kê sự kiện sắp tới, có công tắc "Send new events to my Inbox" và nút đồng bộ; thanh việc đang làm (FR27). Không có nút Add task |
| Inbox | Phân loại việc mới: Filter theo nguồn, Sort, Convert to task, xóa |
| My tasks (tab List, Board, Calendar, Dashboard, Documents, Page ghim, thêm bằng "+") | Xem việc của tôi, tự thêm section; Filter, Sort, Group, Options; cột Planned, cột field cá nhân; việc con mở ngay trong List; sửa nhanh trong dòng; nút Add task tách đôi, dòng Add task trong nhóm, Add section |
| Schedule | Màn hình mở mặc định; chuyển Ngày / Tuần trong trang. Ngày và Tuần: Waiting bên trái (việc cần xếp, việc lỡ, nhóm Scheduled thu gập; Filter, Sort), lưới giờ bên phải, thanh xử lý khối lỡ phía trên lưới, hàng Due ngay trên lưới |
| Danh sách dự án | Ô tìm; lọc Owner, Your role, Status, Starred; sắp xếp Name, Due soonest, Progress; biểu tượng sao ở cuối dòng |
| Hộp New project | Tên (tối đa 100 ký tự), chọn Blank hoặc một mẫu tự lưu (xem trước section, field, mốc; xóa mẫu có hỏi xác nhận) |
| Chi tiết dự án (tab List, Board, Timeline, Calendar, Dashboard, Documents, Messages, Page ghim) | Như My tasks, thêm Save view khi có thay đổi; avatar thành viên và nút Share mở hộp mời (email, link mời), quản lý thành viên; nút đồng hồ mở panel Activity |
| Chi tiết việc (panel bên phải, không rời trang) | Mark complete; menu "…" Convert to milestone / task; nhãn "◇ Milestone"; dòng báo ai thấy việc; người phụ trách (kèm ô chọn section trong My tasks), Due date (một bộ chọn: công tắc Start date, Include time, Clear), dự án kèm ô chọn section trong dự án, phụ thuộc, các field (Story points và field dự án trước, field cá nhân có biểu tượng khóa), mô tả, việc con, tệp và link, tab Comments | History (Restore this value); dải Pending kèm Accept / Decline cho người nhận; tự lưu |
| Panel Options của view (bên phải, thay chỗ panel chi tiết) | Tên view, Show/hide columns (công tắc, kéo đổi thứ tự, "+ Add" thêm field), Filters, Sorts, Groups, Subtasks; Import CSV, Export CSV; Save view và Revert to last save ở đáy khi view dự án có thay đổi |
| Panel Activity (bên phải, mở từ đầu trang dự án) | Dòng thời gian của dự án nhóm theo ngày, lọc theo người, Show older changes; dòng xóa ghi mục nằm trong Trash của ai, Chủ dự án có Restore |
| Hộp Import CSV (từ panel Options, Biên tập trở lên) | Hai cột: trái là tải hoặc dán CSV, ghép cột, đếm dòng sẵn sàng / bỏ qua, Import; phải là bảng xem trước kèm cột Check báo lỗi từng dòng; xong có toast Undo cả lô |
| Hộp Export CSV (từ panel Options của List) | Rows (Current view / All tasks), Columns (Shown / All), Include subtasks, Export |
| Hộp Add field / Edit field | Tên, kiểu, danh sách option kèm màu cho kiểu select; Delete field có bước xác nhận |
| Documents (tab) | Tệp, link, page của một nơi, dạng thẻ hoặc danh sách; nút Add, Filter, Sort, Group, Options; menu "…" của page: Pin to tab, Delete page |
| Page (trong Documents hoặc tab Page) | Editor toàn khung: thanh định dạng, khung Outline bên trái (thu gọn được), tiêu đề, icon, nội dung, mẫu trang khi trống; trong Documents có nút quay lại và Pin to tab; dải "X is editing this page" ở page dự án; nút History |
| History của Page (bảng bên phải) | Mỗi lần lưu một dòng (người, giờ, bản hiện tại ở đầu); View this version; Restore this version hỏi xác nhận rồi thêm dòng mới; người Chỉ xem không có Restore |
| Dashboard (tab) | Thẻ số, biểu đồ, bảng Contribution (dự án: giao, xong, Story points, cập nhật, bình luận; Activity of X, Export CSV, Export evidence), mốc có nguy cơ trễ; bấm một số mở danh sách việc trong tab, có nút quay lại |
| Messages (tab của dự án) | Ô "Send message to members" mở form Subject và nội dung; các message dạng thẻ (ai đọc được, tiêu đề, người bắt đầu, nội dung, trả lời, ô trả lời có @mention) |
| Trash (mục thanh bên) | Mục mình đã xóa ở mọi nơi: tên, Where, ngày xóa, số ngày còn lại; tìm, lọc theo nơi; Restore; bấm mở panel chỉ đọc |
| Getting started (hộp hướng dẫn lần đầu) | Ba bước có thanh tiến độ: ngày và giờ làm việc, dán link `.ics`, Put in first free slot; Skip từng bước, Skip all; mở lại từ menu tài khoản |
| Bản minh chứng đóng góp (trang in, từ Export evidence) | Bảng Contribution của dự án trên nền giấy trắng, ngày xuất, người xuất; in hoặc lưu PDF bằng trình duyệt |
| Trang nhận lời mời | Dự án, người mời, vai trò; Join project (chưa có tài khoản thì đăng ký); link hết hạn, bị thu hồi, đã là thành viên |
| Cài đặt (mở từ menu avatar, năm tab như Global Settings của SP) | Hồ sơ và giờ làm việc; Nguồn lịch; Địa chỉ nhận email; Link xuất lịch; Notifications (bốn mốc nhắc, email buổi sáng, email @mention, gửi email thử) |
| Quản trị: Người dùng, Nhật ký | Vận hành; Nhật ký chỉ siêu dữ liệu (người hoặc System, hành động, loại + mã đối tượng, giờ, IP), lọc người, hành động, ngày, phân trang |
| Trang lỗi 403, 404, 419, 500 | Lỗi thân thiện |

### 2.6.2. Wireframe/mockup và giải thích quyết định thiết kế

Wireframe màn hình Schedule (chế độ Ngày). Ngày trong ví dụ có 2 giờ tiết học (sự kiện `.ics`) và 2 giờ khối làm việc nên hiển thị "Đã xếp 4h":

```text
┌───────────┬──────────────────────────────────────────────────────┐
│ ‹‹        │ [Tìm kiếm]           ◔ Viết chương 2  0:42  ✓  [Lịch] │
│ Inbox   3 ├───────────────────────┬──────────────────────────────┤
│ My tasks  │ Schedule  [Ngày|Tuần]            Đã xếp 4h / 9h      │
│ Schedule  ├───────────────────────┼──────────────────────────────┤
│ Projects  │ Waiting [Filter][Sort]│ Due   ⚑ Nộp bài lab 3        │
│           │ ┌───────────────────┐ │ 07:00 ┤                      │
│ Starred   │ │ Báo cáo chương 2  │ │ 08:00 ┤▒ Tiết Cơ sở dữ liệu ▒│
│  ● WDG    │ │ WDG · hạn 24/10   │ │ 09:00 ┤▒ (bận, chỉ đọc)    ▒│
│  ● DBL    │ └───────────────────┘ │ 10:00 ┤                      │
│           │ ┌───────────────────┐ │ 11:00 ┤┌────────────────────┐│
│           │ │ Nộp bài lab 3     │ │ 12:00 ┤│ Viết chương 2      ││
│ (avatar)  │ └───────────────────┘ │ 13:00 ┤└────────────────────┘│
└───────────┴───────────────────────┴──────────────────────────────┘
```

*Hình 2.7. Wireframe màn hình chính (Schedule, chế độ Ngày)*

*Nguồn: Nhóm tự vẽ.*

Quyết định thiết kế và nguồn (quyết định về chức năng và dữ liệu ở Bảng 2.1; dưới đây là lý do về bố cục và thao tác):

- **Schedule là màn hình mở mặc định, danh sách chờ và lưới giờ chia đôi** [SP], [FC]: câu hỏi mỗi sáng là "hôm nay có gì, xếp vào giờ nào" (SP đặt Today đầu thanh bên); thấy việc và giờ trống cùng lúc, kéo thả không phải chuyển màn hình.
- **Khối mới dài 60 phút, kéo giãn theo bước 15 phút** [SP], [FC]: việc không có ô ước tính; độ dài khối chính là thời gian dự định làm. FullCalendar cho khai báo `duration` cho phần tử kéo và cho kéo giãn khối.
- **Khối bận từ `.ics` khác màu, chỉ đọc; hạn chót ở hàng Due** [SP], [A]: người dùng thấy ngay giờ nào không nên xếp việc; hạn và sự kiện cả ngày nằm ở hàng cả ngày phía trên lưới, nên khi xếp khối giờ vẫn thấy hạn, đúng việc tách hạn khỏi khối giờ (mục 1.3.2).
- **Thanh việc đang làm trên thanh trên** (thiết kế mới): khối giờ chỉ có ích khi người dùng biết lúc này phải làm gì, nên mọi màn hình hiện việc đang tới giờ, đếm ngược và đổi màu theo phần thời gian còn lại (BR23). Vì vậy khối giờ không cần email nhắc.
- **Lịch ở thanh trên, sự kiện tự vào Inbox** [SP]: SP đặt nút tích hợp (lịch, đồng bộ) ở thanh trên nên không chiếm chỗ thanh bên; mỗi nguồn một tab trong ngăn bên phải. Công tắc "Gửi vào Inbox" để tắt với lịch chỉ để xem (ngày lễ, họp), tránh Inbox ngập sự kiện.
- **Inbox: số đếm trên thanh bên, một nút Filter, một nút Sort, nút Convert to task** [SP], [A]: số đếm nhắc việc chưa phân loại như SP; Filter dạng chip kèm số lượng, mỗi nguồn lịch liệt kê riêng bằng tên. Không có view tùy chỉnh như Asana vì Inbox là danh sách chờ ngắn, xử lý xong là rời đi. Nút ghi Convert to task vì mục trong Inbox chưa được coi là việc của người dùng.
- **Panel chi tiết mở bên phải** [A]: không mất ngữ cảnh khi đang xem Board hoặc Schedule (`asana/10-task-detail.png`); Vikunja dùng hộp thoại che màn hình.
- **Thêm việc ngay tại chỗ** [A]: nút Add task tách đôi ở đầu thanh công cụ và dòng Add task mờ cuối mỗi nhóm. Menu của Asana có Task, Approval, Milestone, Section; bản này giữ Task và Milestone (cả ở My tasks, cho mốc riêng như hạn nộp học bổng), bỏ Approval (không có việc duyệt) và Section (thêm bằng "Add section" cuối danh sách). Mốc còn chuyển được từ một việc có sẵn vì mốc thường là việc đã có trong kế hoạch, như buổi demo.
- **My tasks và trang dự án dùng chung một bố cục** [A]: My tasks đặt ngay dưới Inbox theo luồng "nhận ở Inbox, xác nhận, rồi lập kế hoạch". List có tiêu đề cột kẻ dọc, section có mũi tên thu gọn; Filter, Sort, Group, Options bên phải. Bấm tên để đổi tên tại chỗ, bấm ô Due, Task visibility hoặc ô field để sửa ngay trong dòng, bấm chỗ trống của dòng để mở panel. Kéo thả giữa nhóm chỉ có khi nhóm theo section hoặc field single-select, và Board chỉ nhóm theo hai loại đó, để kéo thẻ luôn đổi một giá trị rõ ràng. Board theo field (ví dụ Sprint) thêm cột "No <tên field>" cho việc chưa có giá trị. Panel, My tasks và trang dự án dùng chung một nguồn dữ liệu nên sửa ở đâu cũng thấy ngay ở chỗ khác.
- **Một cơ chế field cho mọi cách phân loại** [A]: section, nhãn, môn học đều là field, nên lọc, sắp xếp, nhóm, cột và Board chỉ viết một lần. Thêm field bằng nút "+" cuối hàng tiêu đề như Asana (`asana/44-add-field.png`), sửa bằng cách bấm tên cột; field cá nhân có biểu tượng khóa.
- **Nhiều view dạng tab, Options bên phải** [A]: bấm tab đang mở để có menu, "+" để thêm view, Options mở panel bên phải thay chỗ panel chi tiết (`asana/40-tab-menu.png`, `42-view-options.png`). Nút Save view chỉ hiện ở dự án khi có thay đổi tạm.
- **Việc con mở ngay trong List** [A]: dòng có việc con hiện mũi tên và số việc con; mở ra là các dòng thụt vào sửa nhanh được (`asana/45-subtasks-save-view.png`).
- **Một view Timeline theo bố cục Gantt** [A]: Timeline của Asana phải nhìn mũi tên mới biết việc nào chờ việc nào (`asana/50-timeline.png`), Gantt có cột Blocked by (`asana/51-gantt.png`); gộp lại thì bảng bên trái đọc được tên, ngày, việc đang chờ, thanh bên phải để kéo. Mũi tên vẽ dưới thanh để không che thao tác kéo; mũi tên dưới con trỏ đậm lên, báo trước sẽ gỡ cái nào. Việc bị chặn đổi vòng tròn thành đồng hồ cát (`asana/53-dependency-detail.png`). Người không dùng chuột sửa ngày và phụ thuộc trong panel.
- **Documents và tab Page** [A]: một tab gom mọi tài liệu của nơi đó, nên không cần thêm tab danh sách page riêng; page hay dùng thì ghim thành tab (`asana/56-page-tab.png`, `57-files-list-options.png`). Trong page có khung Outline bên trái như Asana để đi nhanh trong ghi chú dài (đề cương, biên bản họp); không đặt ô field trong page để trang chỉ dành cho nội dung, phân loại page (ví dụ theo môn) làm ở danh sách Documents, nơi cũng lọc và nhóm theo field đó.
- **Dashboard dựng sẵn, bấm số ra danh sách việc** [A]: danh sách việc mở ngay trong tab thay vì trang "Chart data" riêng của Asana (`asana/63-dashboard-chart-data.png`). Bảng Contribution thay biểu đồ cột theo người phụ trách vì trên một dòng đọc được người đó được giao bao nhiêu, đã xong bao nhiêu, chiếm bao nhiêu phần của nhóm, nên so độ công bằng dễ hơn so chiều cao các cột; thanh nhỏ trong ô dài theo điểm được giao, phần tô là điểm đã xong. Dashboard My tasks đặt quá hạn, khối lỡ, sắp đến hạn lên đầu. Biểu đồ vẽ bằng SVG và CSS, không thêm thư viện.
- **Trao đổi gắn vào việc, không có chat** [A]: Asana không có chat thời gian thực; mọi trao đổi gắn vào một việc (bình luận cuối panel, `asana/10-task-detail.png`) hoặc một chủ đề của dự án (tab Messages dạng thẻ, `asana/07-messages.png`), nên đọc lại vẫn biết đang bàn về việc gì. Bản này giữ hai chỗ đó và dùng chung một ô bình luận. Không có tab Inbox thông báo như Asana (`asana/16-inbox.png`) vì Inbox đã là nơi phân loại việc; lượt được nhắc và trả lời đi vào email @mention (gom tối đa 2 giờ một lần, chỉ gửi trong giờ làm việc). Bỏ reaction (Asana bị phàn nàn vì mỗi reaction thành một thông báo) và reply lồng.
- **Nút Share cạnh avatar thành viên, không có tab Members** [A]: hộp "Share <tên dự án>" gồm ô mời bằng email kèm vai trò, danh sách "Who has access" để đổi vai trò hoặc gỡ (có xác nhận) và công tắc invite link theo vai trò (tạo lại link thì link cũ hết hiệu lực). Quản lý thành viên là việc thỉnh thoảng làm nên không chiếm một tab. Bỏ "Access settings" của Asana vì không có workspace.
- **Starred trên thanh bên, gắn sao ở trang Projects** [A]: thanh bên chỉ liệt kê dự án đã gắn sao. Như Asana, sao ẩn cho tới khi rê chuột vào dòng, luôn hiện khi đã gắn; dự án đã lưu trữ không có sao. Bỏ bộ lọc Members, Portfolios và sắp xếp Last modified của Asana vì chưa có dữ liệu tương ứng.
- **Bộ chọn ngày kèm giờ dùng chung** [A]: panel, việc con và ô Due của dòng dùng một bộ chọn kiểu Notion: Due date của việc có hai ô Start | Due, công tắc Start date, Include time, nút Clear; việc con và field ngày chỉ một ngày, có Include time. Không có ô ước tính, mức ưu tiên hay mức nhắc cho từng việc.
- **Giờ làm việc thay cho Do not disturb** [A]: giờ làm việc đặt riêng từng ngày, ngày làm chọn bằng nút Mon…Sun như hộp Do not disturb của Asana (`asana/64-do-not-disturb.png`); người dùng chỉ phải đặt một chỗ cho cả Schedule lẫn thông báo. Không có tạm dừng thông báo: mỗi loại email tắt được riêng ở tab Notifications.
- **Menu tài khoản ở avatar, thanh bên thu gọn được** [A]: avatar mở menu Profile, Settings, Getting started, Log out (`asana/65-account-menu.png`). Bỏ danh sách workspace và New workspace (không có workspace), Admin console (Admin đã ở thanh bên), Invite (mời trong Share của dự án), Set out of office (email chỉ gửi trong giờ làm việc và tắt được từng loại), Add another account (mỗi người một tài khoản). Thanh bên thu gọn thành cột icon chứ không ẩn hẳn như Asana để vẫn chuyển màn hình bằng một lần bấm.
- **Phong cách: nền tối mặc định, gọn, chữ rõ.** Nền xám than nhiều tầng (không đen tuyền) cho người ngồi lâu trước màn hình; một màu nhấn xanh cho thao tác chính và mục đang chọn; mỗi nguồn lịch hoặc dự án có một màu riêng cùng mã ba chữ (như WDG, TT) để nhận ra ngay một khối thuộc nguồn nào; khối bận từ `.ics` có nền gạch chéo, khối làm việc là nền đặc. Tương phản kiểm tra bằng số (chữ thường đạt 4,5:1 trở lên). Font Atkinson Hyperlegible Next, tự lưu trong dự án, chọn vì dễ đọc. Token màu, bo góc và font đặt tập trung trong `@theme` và biến CSS ở `resources/css/app.css`; chủ đề sáng làm sau bằng cách đổi bộ biến theo `data-theme`. Chữ giao diện bằng tiếng Anh; mockup làm cho desktop trước, mobile theo 2.6.3.

### 2.6.3. Responsive, trạng thái loading/lỗi/rỗng và accessibility

- **Responsive:** màn hình rộng chia đôi; màn hình hẹp (mobile) chuyển thành hai tab "Việc chờ" và "Lịch", lưới giờ cuộn dọc, thanh điều hướng dưới đáy. SP dùng bottom sheet cho lịch trong ngày trên màn hình hẹp [SP]; hệ thống chọn hai tab cho đơn giản, vì không kéo thả giữa hai tab được nên dùng nút "Put in first free slot". Board cuộn ngang mỗi cột một màn hình.
- **Loading:** khung xương (skeleton) cho lưới giờ và danh sách; nút đồng bộ `.ics` hiện trạng thái đang chạy và vô hiệu hóa khi đang gửi.
- **Lỗi:** thông báo ngay cạnh trường nhập; lỗi tải `.ics` nằm trên thẻ của nguồn, kèm tên máy chủ (không hiện link), giờ lần đồng bộ cuối và nút thử lại; kéo thả thất bại thì khối quay về vị trí cũ kèm thông báo.
- **Rỗng:** Inbox rỗng ("Không còn việc chờ xử lý"), Waiting rỗng ("Everything open has a slot"), chưa có nguồn lịch (kèm nút thêm nguồn và hướng dẫn lấy link `.ics`), dự án chưa có việc, dự án chưa có message (gợi ý dùng message cho kế hoạch, lịch họp; bàn về một việc thì bình luận trong việc đó).
- **Accessibility:** nhãn cho mọi ô nhập; tương phản đủ; phần tử tương tác tối thiểu 44 px trên mobile; thao tác bàn phím cho luồng chính; **xếp việc vào lưới giờ có phương án thay thế** là nút "Put in first free slot" ở mỗi dòng việc chờ, và đổi section có ô chọn section trong panel (dời, giãn khối giờ bằng bàn phím làm sau); trên Timeline, ngày và phụ thuộc có phương án thay thế là các ô trong panel chi tiết; không dùng chỉ màu để phân biệt trạng thái (kèm chữ hoặc biểu tượng: đồng hồ cát cho việc bị chặn, hình thoi cho mốc, mũi tên đỏ có chú thích khi rê chuột, nhãn "At risk" kèm biểu tượng và lý do). Biểu đồ của Dashboard không bắt người dùng rê chuột mới đọc được số: thanh và cột ghi giá trị ngay bên cạnh, mỗi số và mỗi cột là một nút có nhãn đọc được; biểu đồ hoàn thành theo thời gian nhận phím mũi tên để xem từng ngày và có bảng dữ liệu ẩn cho trình đọc màn hình.
