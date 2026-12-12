# Chương 1. Tổng quan đề tài

Chương này giới thiệu đề tài, lý do chọn, kết quả khảo sát các ứng dụng tương tự và khoảng trống đề tài hướng tới; sau đó xác định mục tiêu, phạm vi, đối tượng sử dụng và công nghệ của hệ thống.

## 1.1. Giới thiệu đề tài

Đề tài xây dựng một ứng dụng Web **quản lý công việc và lập kế hoạch theo ngày, theo khung giờ (time-blocking)** trên một nền tảng duy nhất. Việc đến từ bên ngoài (sự kiện lịch `.ics`, Google Calendar, email chuyển tiếp xác thực DKIM, gợi ý việc từ biên bản cuộc họp AI, việc người khác giao trong dự án, nhập CSV hoặc qua trợ lý AI MCP) vào thẳng danh sách **My tasks** của người phụ trách, còn hộp **Inbox** báo cho người dùng biết có gì mới; việc tự nghĩ ra thì thêm thẳng vào My tasks hoặc dự án. Sau đó người dùng theo dõi việc theo dự án, lên kế hoạch theo ngày, xếp việc vào đúng khung giờ trong lưới 24 giờ và ghi nhận thời gian thực hiện.

Hệ thống kết hợp bốn trụ cột cốt lõi và mở rộng thành một không gian làm việc hoàn chỉnh:

1. **Quản lý công việc cá nhân và dự án:** phân cấp Project → Section → Task → Subtask, mốc (milestone), phụ thuộc, người theo dõi (Collaborator), trường tùy chỉnh (field), đa góc nhìn (List, Board, Gantt, Calendar, Dashboard, Workload, Overview, Documents, Messages, Meetings, Timesheets, Embed) cùng bốn vai trò phân quyền trong dự án.
2. **Đồng bộ lịch đa nguồn và hai chiều:** đọc nguồn `.ics` (lịch học, lịch thi Moodle) và kết nối Google Calendar API hai chiều (đọc lịch bận, ghi hạn việc lên Google Calendar, lên lịch họp kèm Google Meet), kèm link iCal chỉ đọc cho lịch kế hoạch.
3. **Email-to-Task và cuộc họp AI:** chuyển email thông báo deadline thành công việc qua địa chỉ riêng hoặc địa chỉ chung xác thực DKIM; tự ghi âm cuộc họp hoặc lấy bản chép lời Google Meet để Gemini AI tổng hợp biên bản và gợi ý công việc.
4. **Lập kế hoạch theo ngày, khung giờ và chi phí:** bảng Planner (Planned / Available) và lưới Schedule 24 giờ có giờ nghỉ trưa; theo dõi thời gian (Time tracking, đồng hồ bấm giờ), ngân sách (Budget), đơn giá và quy trình nộp/duyệt Timesheet theo tuần.

Bên cạnh đó, hệ thống cung cấp **máy chủ MCP (OAuth 2.0)** giúp trợ lý AI đọc/ghi dữ liệu Kairo có kiểm soát theo đúng quyền người dùng.

Định vị của sản phẩm gói trong một câu: *giúp sinh viên không sót deadline và giúp nhóm đồ án minh bạch ai làm gì*. Từ đó hệ thống có hai điểm khác biệt:

1. **Chuỗi khép kín từ nguồn ngoài → My tasks → kế hoạch ngày → khung giờ → thực hiện.** Sinh viên gắn lịch Moodle/Google Calendar hoặc chuyển tiếp email là có ngay việc trong My tasks, rồi kéo vào Planner và lưới Schedule 24 giờ mà luôn thấy rõ giờ bận.
2. **Nhóm minh bạch nhờ nhật ký thay đổi (audit trail).** Mọi thay đổi quan trọng được ghi lại để hoàn tác ngay (Undo), xem Lịch sử khôi phục giá trị cũ, khôi phục từ Thùng rác 30 ngày và lập báo cáo Đóng góp của từng thành viên làm minh chứng.

Hệ thống phát triển bằng PHP (Laravel 13) và MySQL 8 theo mô hình MVC kết hợp lớp Service, đúng yêu cầu môn Phát triển ứng dụng Web, và đã được triển khai trực tuyến tại `https://kairo-mail.tech` để sử dụng thực tế.

![Hình 1.1. Sơ đồ tổng quan hệ thống](tai-nguyen/chuong-1/tong-quan-he-thong.png)

*Hình 1.1. Sơ đồ tổng quan hệ thống*

*Nguồn: Nhóm tự vẽ.*

## 1.2. Lý do chọn đề tài

- Một sinh viên hoặc người đi làm nhận việc từ nhiều nơi: lịch học và hạn nộp bài trên Moodle, email nhắc hạn nộp, việc nhóm trên Zalo, việc tự đặt ra. Mỗi nguồn nằm ở một chỗ, không có nơi nào cho thấy "hôm nay có lịch gì, deadline gì, xếp vào giờ nào".
- Nhóm đồ án thường chia việc bằng Google Sheet và nhắn qua Zalo: tin của trưởng nhóm bị trôi giữa tin trò chuyện, nội dung bị sửa hoặc xóa nhầm thì khó lấy lại, cuối kỳ khó chứng minh ai đã làm gì.
- Công cụ quản lý dự án mạnh về trạng thái nhưng yếu hoặc nặng nề ở khâu xếp việc theo giờ; công cụ lập kế hoạch cá nhân làm tốt khâu xếp giờ nhưng thiếu quản lý dự án và không nhận email (mục 1.3).
- Việc nối được cả chuỗi "nguồn ngoài (lịch, email) → My tasks → kế hoạch ngày → khung giờ" trong một ứng dụng web là khoảng trống rõ ràng của các sản phẩm hiện có.
- Đề tài đủ phạm vi để thể hiện kiến thức môn học: phân quyền nhiều vai trò, luồng nghiệp vụ nhiều trạng thái, tích hợp dữ liệu từ dịch vụ ngoài, thiết kế CSDL, bảo mật Web, kiểm thử.

## 1.3. Khảo sát hiện trạng

### 1.3.1. Kết quả khảo sát

Để bao trọn bốn trụ cột mà không trùng lặp và đều truy cập miễn phí được, khảo sát chọn bốn đại diện tiêu biểu nhất.

**1. Asana (bản Personal Free)** – *đại diện chuẩn cho quản lý dự án và Email-to-Task*

- **Link truy cập:** [Trang chủ Asana](https://asana.com/) · [Bài hướng dẫn dùng email với Asana](https://asana.com/resources/asana-email-tips)
- **Điểm liên quan đến đề tài:**
  - Bộ khung quản lý dự án bài bản: phân cấp rõ Project → Section → Task → Subtask.
  - Quản lý trạng thái công việc qua nhiều góc nhìn: danh sách (List), bảng kéo thả (Kanban Board).
  - Hỗ trợ **Email-to-Task** trực tiếp: chuyển tiếp email vào hệ thống để tiêu đề mail thành tên việc, nội dung mail thành mô tả, giữ nguyên tệp đính kèm.
- **Hạn chế so với đề tài (điểm thiếu hụt):**
  - **Thiếu lập kế hoạch theo giờ (time-blocking):** lịch của Asana chỉ hiển thị việc theo *ngày đến hạn (Due Date)*, không có lưới 24 giờ để kéo thả việc vào từng khung giờ thực hiện (ví dụ làm từ 8:00 đến 10:00).
  - **Thiếu đọc link `.ics` từ ngoài vào:** Asana chỉ cho xuất lịch ra ngoài, không cho dán link `.ics` (thời khóa biểu, lịch trường) để hiển thị song song với công việc.

**2. Super Productivity (web app mã nguồn mở)** – *đại diện chuẩn cho time-blocking và đọc link `.ics`*

- **Link truy cập:** [Dùng ngay trên web, không cần đăng ký](https://app.super-productivity.com/) · [Mã nguồn GitHub](https://github.com/johannesjo/super-productivity)
- **Điểm liên quan đến đề tài:**
  - Giải quyết trực tiếp bài toán **lập kế hoạch theo ngày và theo giờ**: giao diện Timeline chia khung giờ, cho ước lượng thời gian (Estimate) và kéo thả việc vào đúng khung giờ trống.
  - **Đồng bộ link `.ics` trực tiếp:** gắn URL lịch ngoài (lịch học, lịch thi) để hiển thị khung giờ bận trên timeline hằng ngày, đồng thời bấm vào sự kiện để biến thành công việc.
- **Hạn chế so với đề tài (điểm thiếu hụt):**
  - **Quản lý dự án còn đơn giản:** thiên về việc cá nhân (to-do list nâng cao), thiếu công cụ quản lý dự án chuyên sâu (thành viên, phân quyền, theo dõi tiến độ đa chiều, cấu trúc dự án lớn).
  - **Thiếu Email-to-Task:** không có hộp thư nhận email hoặc cơ chế tự động đưa email deadline của nhà trường hay đối tác thành công việc.

**3. ClickUp (bản Free Forever)** – *đại diện cho nền tảng "tất cả trong một"*

- **Link truy cập:** [Trang chủ ClickUp](https://clickup.com/)
- **Điểm liên quan đến đề tài:**
  - **Quản lý dự án** rất mạnh (trạng thái tùy chỉnh, Kanban, List, Gantt) lẫn công việc cá nhân.
  - Có chế độ **Calendar chia theo khung giờ (Day/Week view)**, cho kéo các Task chưa lên lịch thả vào khung giờ cụ thể trong ngày.
  - Hỗ trợ tạo Task từ email (qua tiện ích mở rộng hoặc gửi mail trực tiếp vào từng List).
- **Hạn chế so với đề tài (điểm thiếu hụt):**
  - **Đồng bộ `.ics` bị gián đoạn, chỉ đọc một chiều:** không nạp trực tiếp luồng `.ics` (như thời khóa biểu, lịch thi từ LMS của trường) để chuyển sự kiện thành công việc có thể theo dõi trạng thái, mà phải đi vòng qua Google Calendar.
  - **Quy trình lập kế hoạch hằng ngày rườm rà:** ôm quá nhiều tính năng doanh nghiệp nên giao diện quá tải (bloatware), thiếu không gian tập trung giúp rà soát nhanh "hôm nay có lịch học gì, deadline gì từ mail, xếp vào giờ nào".

**4. Vikunja (web app mã nguồn mở)** – *đại diện chuẩn về kiến trúc quản lý công việc và chuẩn lịch mở*

- **Link truy cập:** [Trang chủ Vikunja](https://vikunja.io/) · [Web demo](https://try.vikunja.io/) · [Mã nguồn GitHub](https://github.com/go-vikunja/vikunja)
- **Điểm liên quan đến đề tài:**
  - Hệ thống mã nguồn mở có kiến trúc quản lý Project và Task rất sạch sẽ: List, Kanban, Gantt, nhãn, độ ưu tiên, tiến độ % hoàn thành.
  - Hỗ trợ giao thức lịch chuẩn (CalDAV) để đồng bộ dữ liệu thời gian.
- **Hạn chế so với đề tài (điểm thiếu hụt):**
  - **Thiếu giao diện time-blocking trực quan trên web:** chưa có màn hình chia đôi (một bên danh sách việc chờ, một bên lưới 24 giờ) để lên kế hoạch theo từng khung giờ.
  - **Chưa có luồng chuyển sự kiện lịch hoặc email thành task:** thiếu cơ chế thu thập tự động từ email và link `.ics` để quy về một mối quản lý trạng thái.

**Bảng 1.1. Đối chiếu các hệ thống tương tự**

| Tiêu chí cốt lõi của đề tài | Asana | Super Productivity | ClickUp (Free) | Vikunja | **Hệ thống đề xuất** |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **1. Quản lý dự án và trạng thái chuyên sâu** | Có | Yếu | Có | Có | **Có** |
| **2. Nhập link `.ics` và chuyển thành việc** | Không | Có | Hạn chế | Không | **Có** |
| **3. Tự động gom việc qua email (Email-to-Task)** | Có | Không | Có | Không | **Có** |
| **4. Lên kế hoạch theo khung giờ (time-blocking)** | Không | Có | Có (khá nặng) | Không | **Có (tối ưu)** |

### 1.3.2. Nhận xét

- Từng tính năng đã có người làm tốt, nhưng **không ứng dụng nào đáp ứng đủ bốn tiêu chí**; chưa có ứng dụng nào nối cả chuỗi từ nguồn ngoài đến khung giờ.
- Công cụ dự án coi *hạn chót* là thông tin thời gian chủ yếu; công cụ cá nhân coi *khung giờ thực hiện* là trung tâm nhưng bỏ qua dự án. Hai khái niệm này khác nhau (khi nào phải xong / khi nào ngồi làm) và cần tồn tại song song.
- Các mô hình đáng học: danh sách việc chưa xếp cạnh lưới giờ và trang Planner theo cột ngày (Super Productivity); Inbox gom thông báo, việc được giao vào thẳng My tasks (Asana); nguồn lịch có tên và màu, sự kiện chỉ đọc có nút chuyển thành việc (Super Productivity); cột Kanban và view có bộ lọc riêng (Vikunja); section, trường tùy chỉnh và nhiều view lưu được dùng chung cho My tasks và dự án (Asana); nhận email qua địa chỉ riêng (Asana) hoặc webhook (Kanboard).
- Trong quá trình hoàn thiện và đối chiếu với quy trình làm việc thực tế kiểu Asana, hệ thống còn mở rộng thêm các công cụ hữu ích cho nhóm đồ án dài ngày: biểu đồ **Gantt** (đường găng, baseline, tự xếp ngày theo phụ thuộc), góc nhìn **Workload** theo ngày, bài cập nhật trạng thái (**Status update**), theo dõi thời gian và **Timesheets**, biên bản cuộc họp **AI Meetings** và kết nối trợ lý AI qua **MCP**.
- Các công cụ dự án đều ghi lịch sử hoạt động, nhưng dùng để xem lại chứ chưa nhắm tới nhu cầu riêng của nhóm sinh viên: khôi phục nội dung bị xóa nhầm và tổng hợp đóng góp của từng người làm minh chứng khi chấm điểm.

### 1.3.3. Hướng tiếp cận của đề tài

- **Quản lý dự án và việc (trụ cột 1):** mô hình dữ liệu tham khảo Vikunja (Project → Task → Subtask, hạn chót tách khỏi khối giờ, view có bộ lọc riêng); cách tổ chức và giao diện học theo Asana (My tasks làm màn hình mở đầu, section, 6 kiểu trường tùy chỉnh, nhiều view dạng tab, Gantt, Overview, Workload, Collaborators, Dashboard). Cột bảng dự án là section thay vì trạng thái cố định; section và Story points đều là field hệ thống. ClickUp chỉ dùng để so sánh.
- **Giao diện lập kế hoạch** theo Super Productivity: tách hai trang Planner (cột ngày với Planned/Available) và Schedule (lưới 24 giờ kèm giờ nghỉ trưa, khay Unscheduled và From previous days), kéo thả khối giờ dùng FullCalendar; bổ sung ngăn Today's schedule mở được từ mọi trang.
- **Cơ chế lịch ngoài và Google** kết hợp Super Productivity và Google APIs: hỗ trợ cả nguồn `.ics` chỉ đọc (Moodle, Coursera…) và đồng bộ hai chiều với Google Calendar (đọc sự kiện qua Calendar API, ghi hạn việc lên lịch chính, lên lịch họp kèm Google Meet), kèm link iCal chỉ đọc cho lịch kế hoạch và Google Drive Picker đính kèm tệp.
- **Luồng nhận việc từ email** theo Asana: hỗ trợ cả địa chỉ riêng có token bí mật (cho quy tắc tự chuyển tiếp của Gmail) lẫn địa chỉ chung (`x@`, `x+p{id}@`) nhận diện người gửi qua chữ ký DKIM do Kairo tự kiểm trên thư gốc (RFC 6376) kèm email phụ đã xác minh; webhook chống trùng và đưa việc thẳng vào My tasks hoặc dự án.
- **Chi phí, cuộc họp AI và MCP:** quản lý thời gian thực tế (Time entries, Timer, Budget, đơn giá, Timesheets theo tuần) học theo Asana; biên bản họp tự động bằng Gemini AI từ bản ghi âm trình duyệt hoặc Google Meet; và máy chủ MCP (OAuth 2.0 qua Laravel Passport) với 42 tool để trợ lý AI hỗ trợ lập kế hoạch và cập nhật việc có kiểm soát.
- **Audit trail cho nhóm:** mỗi thay đổi quan trọng ghi một dòng nhật ký có giá trị cũ và mới; từ nhật ký dựng ra Hoàn tác (Undo), tab Lịch sử, Hoạt động dự án, Thùng rác 30 ngày và báo cáo Đóng góp. Messages của dự án giữ mỗi chủ đề một khung riêng, khắc phục tin bị trôi trên Zalo.
- **Dễ chuyển sang:** nhập danh sách việc từ file CSV (xem trước, ghép cột, hoàn tác cả lô); xuất CSV; thư viện mẫu dự án (`/projects/new`) lưu kèm cấu trúc, việc mẫu và cấu hình Time tracking.
- Backend viết bằng PHP theo yêu cầu môn học, dùng `sabre/vobject` thay cho thư viện `.ics` của Node.js và `zbateson/mail-mime-parser` để bóc tách MIME email gốc. Chỉ tham khảo cấu trúc và luồng, không sao chép mã nguồn.

## 1.4. Vấn đề tồn tại

1. **Việc nằm rải rác:** lịch trường, email nhắc hạn, việc nhóm, việc cá nhân ở các nơi khác nhau, dễ sót hạn.
2. **Có danh sách việc nhưng không có kế hoạch giờ:** biết "hạn thứ Sáu" nhưng không biết làm lúc nào.
3. **Xếp việc mà không thấy giờ đã bận:** thời khóa biểu nằm ngoài công cụ quản lý việc nên dễ xếp trùng giờ học.
4. **Chuyển tay thông tin từ email và lịch sang công cụ quản lý** tốn thời gian, dễ sai.
5. **Công cụ có sẵn lệch về một phía:** nặng về dự án, hoặc chỉ cá nhân, hoặc quá nhiều tính năng.
6. **Nhóm thiếu minh bạch:** nội dung bị sửa, xóa nhầm khó lấy lại; không có dữ liệu cho thấy ai đã làm gì khi chia điểm.

## 1.5. Mục tiêu hệ thống

### 1.5.1. Mục tiêu tổng quát

Xây dựng ứng dụng Web giúp người dùng gom việc từ nhiều nguồn về một nơi, quản lý trạng thái theo dự án và lập kế hoạch theo từng ngày, từng khung giờ, có kiểm soát giờ đã bận; giúp nhóm làm việc minh bạch nhờ ghi lại và khôi phục được mọi thay đổi quan trọng.

### 1.5.2. Mục tiêu cụ thể

1. Xác thực và phân quyền hai cấp: vai trò hệ thống (Người dùng, Quản trị viên) và bốn vai trò trong dự án (Chủ dự án, Biên tập, Bình luận, Chỉ xem), kiểm tra bắt buộc ở phía máy chủ bằng Policy và Middleware.
2. Quản lý việc, dự án và cộng tác:
    - CRUD, tìm kiếm toàn văn (`/search/results`), lọc (áp dụng cho cả việc con), sắp xếp, phân nhóm hai tầng; trạng thái (`todo`, `done`), ngày giờ bắt đầu và hạn chót, việc lặp lại, việc con, người theo dõi (Collaborator), tệp/link đính kèm (gồm Google Drive), mốc (milestone) và phụ thuộc giữa các việc.
    - Section; trường tùy chỉnh (field) sáu kiểu (`single_select`, `multi_select`, `number` có định dạng tiền tệ/phần trăm, `text`, `date`, `people`), quyền sửa cột (Field access) và mẫu field tự lưu; điểm Story points.
    - Xem và tùy biến đa góc nhìn: List, Board, Gantt (đường găng, baseline, auto-schedule), Calendar, Dashboard, Workload, Overview (Status update toàn trang có nháp, Budget, Milestones), Documents, Messages, Meetings, Timesheets, Embed (nhúng tldraw…) và Page ghim thành tab.
    - Mời thành viên bằng email hoặc link mời; việc được giao vào thẳng My tasks kèm thông báo ở Inbox; nhập/xuất CSV; thư viện mẫu dự án tự lưu (kèm việc mẫu và cấu hình Time tracking).
    - Tab Documents gom tệp, link và trang ghi chú (Page) phân loại theo Category; Page soạn bằng Tiptap hỗ trợ Markdown, công thức KaTeX, kéo thả nhóm khối, bình luận theo luồng và chống xung đột lưu bằng mã phiên bản.
3. Lập kế hoạch theo ngày (Planner: cột From previous days, cột ngày với Planned / Available) và theo giờ (Schedule: lưới 24 giờ Day/Week/Month, giờ nghỉ trưa, ngăn Today's schedule, popup bắt đầu ngày Your day), nhận biết và xử lý khối giờ bị lỡ.
4. Theo dõi thời gian và chi phí: ghi giờ thủ công và đồng hồ bấm giờ (Timer) trên việc hoặc My tasks; thiết lập ngân sách (theo tiền hoặc giờ), đơn giá từng thành viên, cảnh báo vượt ngưỡng; bảng Timesheets theo tuần hỗ trợ nộp, nộp hộ, duyệt/từ chối và xuất CSV.
5. Quản lý cuộc họp thông minh (AI Meetings): lấy bản chép lời Google Meet hoặc tự ghi âm trên trình duyệt, dùng Gemini AI sinh biên bản (lưu thành Page) và gợi ý công việc; lên lịch họp cho dự án trực tiếp lên Google Calendar kèm link Meet.
6. Tích hợp lịch, email và Google: đồng bộ nhiều nguồn `.ics` (Moodle…) và Google Calendar hai chiều (đọc lịch qua API, đẩy hạn việc lên Google Calendar), xuất link iCal chỉ đọc cho lịch kế hoạch; Email-to-Task qua địa chỉ riêng và địa chỉ chung xác thực DKIM (RFC 6376) cùng email phụ; gắn tệp Google Drive qua Picker.
7. Tích hợp trợ lý AI qua giao thức MCP: máy chủ MCP xác thực OAuth 2.0 (Laravel Passport) cung cấp 42 tool và 4 prompt giúp trợ lý AI đọc/ghi dữ liệu, tải tệp qua link ký tạm thời và hoàn tác an toàn.
8. Có **luồng nghiệp vụ chính hoàn chỉnh** nhiều bước: *nguồn ngoài (lịch `.ics`/Google, email, việc được giao, Import CSV, gợi ý từ cuộc họp) → My tasks (Inbox có dòng báo) → lên kế hoạch ngày (Planner) → xếp khung giờ tránh giờ bận (Schedule) → thực hiện & ghi giờ → hoàn thành*.
9. Thông báo và Dashboard: thông báo Inbox, trình duyệt và email (nhắc hạn 4 mốc, email buổi sáng "Your day", email gom @mention/bình luận/collaborator, email quá hạn hằng tuần, nhắc nộp timesheet, Do not disturb, Out of office); Dashboard My tasks và dự án kèm bảng Đóng góp (Contribution) xuất PDF/CSV.
10. Audit trail và bảo mật Web: ghi nhận mọi thay đổi quan trọng kèm giá trị cũ/mới, Hoàn tác (Undo), Lịch sử khôi phục giá trị, Hoạt động dự án, Thùng rác 30 ngày; đáp ứng bảo mật Web (hash mật khẩu, CSRF, XSS, SQL injection, Policy, chống SSRF, xác thực DKIM, mã hóa token), kiểm thử tự động (PHPUnit, E2E Playwright, axe, Larastan, Pint), giao diện Light/Dark responsive và triển khai trực tuyến.

## 1.6. Phạm vi hệ thống

### 1.6.1. Trong phạm vi

- **Chức năng:** toàn bộ 13 phân hệ nghiệp vụ đáp ứng 10 mục tiêu ở mục 1.5.2 (chi tiết 74 use case và 117 quy tắc nghiệp vụ tại Chương 2 và `docs/nghiep-vu/`).
- **Vai trò:** Khách, Người dùng, Quản trị viên; trong dự án: Chủ dự án (Owner), Biên tập (Editor), Bình luận (Commenter), Chỉ xem (Viewer).
- **Dữ liệu:** 37 bảng nghiệp vụ trong MySQL 8 (tài khoản, dự án, thành viên, lời mời, trạng thái dự án, thảo luận, bình luận, việc, phụ thuộc, cộng tác viên, khối giờ, ghi giờ, đồng hồ, ngân sách, đơn giá, timesheet, field, view, mẫu, page, tệp đính kèm, nguồn/sự kiện lịch, cuộc họp, kết nối Google, email đến, nhắc nhở, thông báo Inbox và nhật ký kiểm toán).
- **Kỹ thuật:** ứng dụng Web PHP 8.4 / Laravel 13 + MySQL 8, Blade + Tailwind CSS 4 + Alpine.js, giao diện Light/Dark hỗ trợ desktop và mobile; triển khai trực tuyến tại `https://kairo-mail.tech` trên Azure VM (Ubuntu 24.04) cùng Mailgun, Google APIs và Gemini AI.

### 1.6.2. Ngoài phạm vi hiện tại

- Ứng dụng di động bản địa (iOS/Android) và chế độ chạy ngoại tuyến (offline).
- Giao thức đồng bộ lịch CalDAV trực tiếp (hệ thống đồng bộ hai chiều với Google Calendar qua REST API và hỗ trợ nhập/xuất `.ics`).
- Thanh toán trực tuyến, xuất hóa đơn tài chính (phần chi phí dừng ở theo dõi giờ, đơn giá, ngân sách và duyệt Timesheet nội bộ).
- Thông báo đẩy (Push notification) khi đã đóng trình duyệt hoặc trên di động (chỉ hỗ trợ Inbox, thông báo trình duyệt khi đang mở Kairo và email).
- Chat thời gian thực, tin nhắn riêng 1–1, reaction, trả lời lồng nhiều cấp (trao đổi gắn theo việc, Page hoặc chủ đề Messages).
- Sửa nội dung Page đồng thời theo thời gian thực kiểu CRDT/WebSocket (hệ thống cảnh báo người đang mở sửa và chống ghi đè bằng mã phiên bản, kết hợp khôi phục qua History).
- Quản lý danh mục nhiều dự án (Portfolio), nhãn (Tags) xuyên dự án, trường công thức (Formula/Rollup) và Dashboard tự kéo thả thêm/bớt widget tùy ý.
- Đăng nhập trực tiếp bằng tài khoản Google (OAuth hiện dùng để kết nối Google Calendar, Meet và Drive cho tài khoản Kairo sẵn có).
- Nhập trực tiếp qua API từ Trello/Asana/Google Classroom (sử dụng Import CSV và nguồn lịch `.ics`).

## 1.7. Đối tượng sử dụng

### 1.7.1. Vai trò người dùng

**Bảng 1.2. Đối tượng sử dụng và quyền chính**

| Vai trò | Mô tả | Quyền chính |
| --- | --- | --- |
| Khách | Người chưa đăng nhập | Đăng ký (khi mở), đăng nhập, đặt lại mật khẩu, mở link mời vào dự án (phải đăng nhập/đăng ký để tham gia) |
| Người dùng (cá nhân) | Sinh viên, người đi làm tự quản lý việc | Toàn quyền với My tasks, Inbox, Planner, Schedule, Timesheet cá nhân, nguồn lịch, kết nối Google, email nhận việc và kết nối MCP của mình |
| Chủ dự án (Owner) | Người quản trị dự án | Mọi quyền trong dự án: sửa/lưu trữ/xóa dự án, mời và phân quyền thành viên, đặt Field access, quản lý ngân sách/đơn giá, duyệt Timesheet, khôi phục mục người khác xóa từ Activity |
| Biên tập (Editor) | Thành viên thực hiện việc | Tạo/sửa/hoàn thành/giao/xóa việc, quản lý section, field (theo Field access), view, tài liệu, Page, Messages, Meetings, ghi giờ và hoàn tác thao tác của mình |
| Bình luận (Commenter) | Thành viên góp ý, theo dõi | Xem dự án, mọi view, History/Activity/Contribution; bình luận trên việc/Page, trả lời Messages và sửa/xóa bình luận của chính mình; không sửa dữ liệu việc |
| Chỉ xem (Viewer) | Thành viên quan sát, giảng viên | Chỉ đọc dự án, mọi view, bình luận, History/Activity/Contribution, Export CSV và xuất minh chứng đóng góp |
| Quản trị viên (Admin) | Người vận hành hệ thống | Quản lý/cấp/khóa/mở khóa tài khoản, chỉ định người duyệt timesheet, xem nhật ký thao tác (chỉ siêu dữ liệu, không đọc nội dung việc của người khác) |

### 1.7.2. Persona

Hai persona dưới đây là giả định, dùng để dẫn dắt thiết kế.

**Bảng 1.3. Persona người dùng tiêu biểu**

| Thuộc tính | Persona 1 | Persona 2 |
| --- | --- | --- |
| Tên, vai trò | Minh, sinh viên năm 3 | Lan, trưởng nhóm đồ án |
| Bối cảnh | Có thời khóa biểu, lịch thi và hạn nộp bài trên Moodle, nhận email nhắc hạn nộp bài, làm đồ án nhóm | Chia việc cho nhóm 4–7 người bằng Google Sheet, nhắc việc qua Zalo, theo dõi mốc nộp của đồ án |
| Mục tiêu | Mỗi sáng thấy ngay hôm nay có tiết gì, hạn gì, còn trống giờ nào | Biết ai đang làm gì, việc nào đang chờ việc nào, mốc nào sắp tới |
| Khó khăn | Lịch, email, việc nhóm nằm rải rác; dễ sót hạn, xếp việc trùng giờ học | Việc chia không đều; tin nhắn bị trôi; nội dung bị xóa nhầm; khó theo dõi tiến độ và chứng minh đóng góp |
| Nhu cầu với hệ thống | Dán link lịch Moodle để hạn nộp tự vào My tasks, xếp việc vào khung giờ trống, thấy giờ bận | Nhập việc từ Google Sheet, mời cả nhóm bằng link, giao việc, xem Board, Timeline, Dashboard; khôi phục khi bị xóa nhầm, xuất minh chứng đóng góp |
| Thiết bị | Laptop khi lập kế hoạch, điện thoại khi xem nhanh | Laptop |

### 1.7.3. Các bên liên quan

**Bảng 1.4. Các bên liên quan (stakeholder)**

| Bên liên quan | Vai trò | Mối quan tâm | Mức ảnh hưởng |
| --- | --- | --- | --- |
| Người dùng cuối | Sử dụng hệ thống | Dễ dùng, không sót việc, dữ liệu an toàn | Cao |
| Giảng viên hướng dẫn | Đánh giá đồ án | Đáp ứng yêu cầu môn học, chất lượng kỹ thuật; về sau có thể dùng báo cáo Đóng góp để chấm điểm cá nhân | Cao |
| Nhà trường (Moodle, email) | Nguồn dữ liệu ngoài (lịch `.ics`, email) | Không tham gia vận hành | Trung bình |
| Dịch vụ email, lịch ngoài | Nhận webhook email, đăng ký link `.ics` xuất | Ổn định, đúng chuẩn | Thấp |

## 1.8. Công nghệ sử dụng

| Lớp | Công nghệ |
| --- | --- |
| Backend | PHP 8.4, Laravel 13 (MVC kết hợp tầng Service, Policy, Form Request, Queue Job) |
| CSDL | MySQL 8.0 / 8.4 (37 bảng nghiệp vụ, 75 migration, Eloquent ORM, seeder) |
| Giao diện | Blade, Tailwind CSS 4 (Vite), Alpine.js, FullCalendar 6.1, Tiptap 3, KaTeX |
| Lịch & Email | `sabre/vobject` (RFC 5545 `.ics`), `zbateson/mail-mime-parser`, tự kiểm DKIM (RFC 6376), Mailgun (SMTP & Inbound MIME webhook) |
| Tích hợp ngoài & AI | Google Calendar / Meet / Drive Picker APIs, Gemini AI API, Laravel Passport (OAuth 2.0 cho MCP Server 42 tool) |
| Kiểm thử & Chất lượng | PHPUnit 12, Playwright E2E, axe (WCAG A/AA), Larastan (mức 5), Laravel Pint, GitHub Actions CI |
| Triển khai & Quản lý mã | Ubuntu 24.04 (Microsoft Azure VM), Nginx + PHP-FPM, Let's Encrypt HTTPS, systemd queue worker, Git/GitHub |

Chi tiết và lý do lựa chọn ở Chương 3.

## 1.9. Cấu trúc báo cáo

- **Chương 1. Tổng quan đề tài:** bối cảnh, khảo sát, mục tiêu, phạm vi, đối tượng sử dụng.
- **Chương 2. Yêu cầu và thiết kế hệ thống:** yêu cầu, cơ sở dữ liệu, kiến trúc, luồng nghiệp vụ chính, route, UI/UX.
- **Chương 3. Cài đặt và quá trình phát triển:** công nghệ, cấu trúc mã nguồn, cài đặt các module, quyết định kỹ thuật, nhật ký sử dụng AI.
- **Chương 4. Kiểm thử, bảo mật và vận hành:** test case, lỗi đã xử lý, biện pháp bảo mật, cài đặt và triển khai.
- **Chương 5. Quản lý dự án:** điều lệ, phân công, sprint, quy trình Git, minh chứng đóng góp.
- **Chương 6. Kết quả và kết luận:** kết quả đạt được, so sánh, ưu điểm, hạn chế, hướng phát triển.
