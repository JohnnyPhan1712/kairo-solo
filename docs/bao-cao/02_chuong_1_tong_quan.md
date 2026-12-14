# Chương 1. Tổng quan đề tài

Chương này giới thiệu đề tài, lý do chọn, kết quả khảo sát các ứng dụng tương tự và khoảng trống đề tài hướng tới; sau đó xác định mục tiêu, phạm vi, đối tượng sử dụng và công nghệ của hệ thống.

## 1.1. Giới thiệu đề tài

Đề tài xây dựng ứng dụng Web **quản lý công việc, dự án nhóm và lập kế hoạch cá nhân theo ngày/khung giờ (time-blocking)** mang tên **Kairo** trên một nền tảng duy nhất. Kairo kết hợp chặt chẽ ba năng lực cốt lõi: **quản trị dự án và cộng tác nhóm bài bản đa góc nhìn**, **lập kế hoạch ngày và xếp khung giờ 24 giờ có kiểm soát lịch bận**, cùng **không gian soạn thảo tài liệu dạng khối hiện đại**. Việc đến từ bên ngoài (sự kiện lịch `.ics`, Google Calendar, email chuyển tiếp xác thực DKIM, gợi ý việc từ biên bản cuộc họp AI, việc người khác giao trong dự án, nhập CSV hoặc qua trợ lý AI MCP) vào thẳng danh sách **My tasks** của người phụ trách, còn hộp **Inbox** báo cho người dùng biết có gì mới; việc tự nghĩ ra thì thêm thẳng vào My tasks hoặc dự án. Sau đó người dùng theo dõi tiến độ theo dự án, lên kế hoạch theo ngày, xếp việc vào đúng khung giờ trong lưới 24 giờ và ghi nhận thời gian thực hiện.

Hệ thống kết hợp bốn trụ cột cốt lõi và mở rộng thành một không gian làm việc hoàn chỉnh:

1. **Quản lý công việc cá nhân và dự án:** phân cấp Project → Section → Task → Subtask, mốc (milestone), phụ thuộc, người theo dõi (Collaborator), trường tùy chỉnh (field), đa góc nhìn (List, Board, Gantt, Calendar, Dashboard, Workload, Overview, Documents, Messages, Meetings, Timesheets, Embed) cùng bốn vai trò phân quyền trong dự án.
2. **Đồng bộ lịch đa nguồn và hai chiều:** đọc nguồn `.ics` (lịch học, lịch thi Moodle) và kết nối Google Calendar API hai chiều (đọc lịch bận, ghi hạn việc lên Google Calendar, lên lịch họp kèm Google Meet), kèm link iCal chỉ đọc cho lịch kế hoạch.
3. **Email-to-Task và cuộc họp AI:** chuyển email thông báo deadline thành công việc qua địa chỉ riêng hoặc địa chỉ chung xác thực DKIM; tự ghi âm cuộc họp hoặc lấy bản chép lời Google Meet để Gemini AI tổng hợp biên bản và gợi ý công việc.
4. **Lập kế hoạch theo ngày, khung giờ và chi phí:** bảng Planner (Planned / Available) và lưới Schedule 24 giờ có giờ nghỉ trưa; theo dõi thời gian (Time tracking, đồng hồ bấm giờ), ngân sách (Budget), đơn giá và quy trình nộp/duyệt Timesheet theo tuần.

Bên cạnh đó, hệ thống cung cấp **máy chủ MCP (OAuth 2.0)** giúp trợ lý AI đọc/ghi dữ liệu Kairo có kiểm soát theo đúng quyền người dùng.

Định vị của sản phẩm gói trong một câu: *giúp mỗi cá nhân chủ động kế hoạch không sót hạn và giúp mọi nhóm dự án cộng tác minh bạch*. Từ đó hệ thống có hai điểm khác biệt:

1. **Chuỗi khép kín từ nguồn ngoài → My tasks → kế hoạch ngày → khung giờ → thực hiện.** Người dùng gắn nguồn lịch `.ics`/Google Calendar hoặc chuyển tiếp email là có ngay việc trong My tasks, rồi kéo vào Planner và lưới Schedule 24 giờ mà luôn thấy rõ giờ bận.
2. **Nhóm minh bạch nhờ nhật ký thay đổi (audit trail).** Mọi thay đổi quan trọng được ghi lại để hoàn tác ngay (Undo), xem Lịch sử khôi phục giá trị cũ, khôi phục từ Thùng rác 30 ngày và lập báo cáo Đóng góp của từng thành viên làm minh chứng khách quan.

Hệ thống phát triển bằng PHP (Laravel 13) và MySQL 8 theo mô hình MVC kết hợp lớp Service, đúng yêu cầu môn Phát triển ứng dụng Web, và đã được triển khai trực tuyến tại `https://kairo-mail.tech` để sử dụng thực tế.

![Hình 1.1. Sơ đồ tổng quan hệ thống](tai-nguyen/kien-truc/tong-quan-he-thong.png)

*Hình 1.1. Sơ đồ tổng quan hệ thống*

*Nguồn: Nhóm tự vẽ.*

## 1.2. Lý do chọn đề tài

- Một sinh viên hoặc người đi làm nhận việc từ nhiều nơi: lịch học và hạn nộp bài trên Moodle, email nhắc hạn nộp, việc nhóm trên Zalo, việc tự đặt ra. Mỗi nguồn nằm ở một chỗ, không có nơi nào cho thấy "hôm nay có lịch gì, deadline gì, xếp vào giờ nào".
- Nhóm đồ án thường chia việc bằng Google Sheet và nhắn qua Zalo: tin của trưởng nhóm bị trôi giữa tin trò chuyện, nội dung bị sửa hoặc xóa nhầm thì khó lấy lại, cuối kỳ khó chứng minh ai đã làm gì.
- Công cụ quản lý dự án mạnh về trạng thái nhưng yếu hoặc nặng nề ở khâu xếp việc theo giờ; công cụ lập kế hoạch cá nhân làm tốt khâu xếp giờ nhưng thiếu quản lý dự án và không nhận email (mục 1.3).
- Việc nối được cả chuỗi "nguồn ngoài (lịch, email) → My tasks → kế hoạch ngày → khung giờ" trong một ứng dụng web là khoảng trống rõ ràng của các sản phẩm hiện có.
- Đề tài đủ phạm vi để thể hiện kiến thức môn học: phân quyền nhiều vai trò, luồng nghiệp vụ nhiều trạng thái, tích hợp dữ liệu từ dịch vụ ngoài, thiết kế CSDL, bảo mật Web, kiểm thử.

## 1.3. Khảo sát hiện trạng

### 1.3.1. Kết quả khảo sát các hệ thống hiện có

Để phục vụ quá trình **thu thập yêu cầu** và xác định bài toán thiết kế thực tế cho Kairo, nhóm tiến hành khảo sát **7 nền tảng phổ biến đang có đông đảo người dùng thực tế**, phân thành **3 nhóm đại diện** theo đúng các nhu cầu mà sinh viên và nhóm dự án thường gặp:

#### Nhóm 1. Nền tảng quản lý dự án và cộng tác nhóm

**1. Asana** — *đại diện tiêu biểu cho tổ chức dự án đa góc nhìn và cộng tác nhóm*
- **Link truy cập:** [Trang chủ Asana](https://asana.com/) · [Hướng dẫn Email-to-Task](https://asana.com/resources/asana-email-tips)
- **Điểm mạnh liên quan:** Cấu trúc tổ chức dự án trực quan (`Project → Section → Task → Subtask`), màn hình mở đầu `My tasks` gom toàn bộ việc cá nhân, hệ thống đa góc nhìn (List, Board, Timeline/Gantt, Calendar, Dashboard, Overview, Workload), phân quyền 4 vai trò, hỗ trợ Collaborator, Custom fields, Email-to-Task và theo dõi thời gian/Timesheets.
- **Hạn chế so với bài toán:** Thiếu cơ chế **lập kế hoạch theo khung giờ 24 giờ (time-blocking)** tích hợp sẵn (lịch chỉ hiển thị theo ngày đến hạn); không cho nhập trực tiếp luồng `.ics` (thời khóa biểu, lịch thi Moodle) để chuyển sự kiện thành việc; đồng thời nhiều tính năng thiết yếu cho nhóm đồ án (Gantt, Field access, Workload, Time tracking, Budget, Timesheets, AI) bị giới hạn ở các gói trả phí cao.

**2. Trello** — *đại diện cho quản lý công việc trực quan theo bảng Kanban*
- **Link truy cập:** [Trang chủ Trello](https://trello.com/)
- **Điểm mạnh liên quan:** Cực kỳ gọn nhẹ, dễ làm quen với thao tác kéo thả thẻ qua các cột Kanban (`Board → List → Card`), hỗ trợ Email-to-Board tạo thẻ từ email và bổ sung một số góc nhìn mở rộng (Calendar, Timeline, Dashboard) qua gói trả phí/Power-Ups.
- **Hạn chế so với bài toán:** Thiếu chiều sâu quản trị tiến độ chuyên biệt (không có Gantt có đường găng, phụ thuộc tự dời ngày hay Workload theo sức chứa ngày làm việc), thiếu lưới time-blocking 24h gắn trực tiếp nguồn `.ics`, thiếu trình soạn thảo tài liệu dạng khối và không có luồng Budget/Timesheets duyệt tuần hay minh chứng đóng góp từ nhật ký kiểm toán.

**3. Jira** — *đại diện cho quản lý dự án phần mềm chuyên sâu theo Agile/Scrum*
- **Link truy cập:** [Trang chủ Jira](https://www.atlassian.com/software/jira)
- **Điểm mạnh liên quan:** Quản lý backlog, Sprint, Story points, quy trình trạng thái (workflow), phụ thuộc và phân quyền rất chặt chẽ cho đội ngũ kỹ thuật phần mềm; tích hợp chặt với Confluence cho tài liệu và các tiện ích Marketplace cho timesheet.
- **Hạn chế so với bài toán:** Cấu hình phức tạp, đường cong học tập cao đối với cá nhân và các nhóm dự án đa dạng không thuần quy trình Scrum doanh nghiệp; tách rời khỏi bài toán lập kế hoạch cá nhân hằng ngày (không đọc lịch `.ics`, không có lưới time-blocking 24 giờ gốc, tài liệu tách sang sản phẩm Confluence riêng).

**4. Odoo (Phân hệ Project & Timesheets)** — *đại diện cho bộ giải pháp ERP quản trị doanh nghiệp tổng thể*
- **Link truy cập:** [Trang chủ Odoo Project](https://www.odoo.com/app/project)
- **Điểm mạnh liên quan:** Gắn kết chặt quản lý dự án với theo dõi thời gian, đơn giá, ngân sách, phê duyệt Timesheets và tạo việc qua Email alias trong hệ sinh thái ERP thống nhất.
- **Hạn chế so với bài toán:** Kiến trúc ERP đồ sộ và nặng về quy trình kế toán/vận hành doanh nghiệp; giao diện kém linh hoạt cho thao tác lập kế hoạch cá nhân hằng ngày, thiếu lưới time-blocking 24 giờ kéo thả trực quan, không đọc trực tiếp nguồn `.ics` thành việc và thiếu biên bản họp AI tích hợp gọn nhẹ.

#### Nhóm 2. Ứng dụng quản lý việc cá nhân và lập lịch theo khung giờ

**5. Todoist** — *đại diện cho danh sách việc cá nhân gọn nhẹ*
- **Link truy cập:** [Trang chủ Todoist](https://todoist.com/)
- **Điểm mạnh liên quan:** Tốc độ nhập liệu nhanh với cú pháp ngôn ngữ tự nhiên, hỗ trợ lọc thông minh, đồng bộ Google Calendar, hỗ trợ Calendar layout (time-blocking ở gói trả phí) và không gian chia sẻ nhóm nhẹ (Teams).
- **Hạn chế so với bài toán:** Trọng tâm vẫn là danh sách việc cá nhân và nhóm nhỏ gọn nhẹ; thiếu phân quyền dự án chuyên sâu theo cột/trường, thiếu Gantt đường găng và Workload, không có quản lý Budget/duyệt Timesheets tuần, thiếu không gian tài liệu dạng khối và báo cáo minh chứng đóng góp.

**6. Super Productivity** — *đại diện tiêu biểu cho lập kế hoạch ngày (Planner), time-blocking 24h và đọc lịch `.ics`*
- **Link truy cập:** [Ứng dụng Web](https://app.super-productivity.com/) · [Kho mã nguồn](https://github.com/johannesjo/super-productivity)
- **Điểm mạnh liên quan:** Giải quyết xuất sắc khâu thực thi cá nhân hằng ngày với màn hình Planner theo cột ngày, lưới lịch kéo thả theo khung giờ kèm ước lượng thời gian (Estimate), đồng hồ bấm giờ, tích hợp kéo issue từ các kho ngoài (Jira/GitHub) và khả năng gắn trực tiếp nguồn lịch `.ics` để hiển thị giờ bận lẫn chuyển sự kiện thành công việc.
- **Hạn chế so với bài toán:** Kiến trúc **local-first thuần cá nhân** (dữ liệu lưu cục bộ hoặc đồng bộ tệp cá nhân), không phải nền tảng đa người dùng có máy chủ phân quyền dự án, không có Email-to-Task, không có trình soạn thảo tài liệu cộng tác, không có Budget/duyệt Timesheets nhóm hay nhật ký kiểm toán nhóm.

#### Nhóm 3. Không gian tri thức và nền tảng lắp ghép tài liệu

**7. Notion** — *đại diện cho không gian tài liệu dạng khối và nền tảng lắp ghép không cần code (no-code workspace builder)*
- **Link truy cập:** [Trang chủ Notion](https://www.notion.so/)
- **Điểm mạnh liên quan:** Trình soạn thảo tài liệu dạng khối vượt trội (Callout, bảng tùy biến, bố cục nhiều cột, công thức toán, lịch sử phiên bản, Wiki); đặc biệt Notion cho phép người dùng **tự dựng và cá nhân hóa cực kỳ sâu** qua cơ chế kéo thả khối, cơ sở dữ liệu (Database), Relation/Rollup và công thức — gần như tự lắp ghép một "ứng dụng web thu nhỏ" mà không cần viết code, kèm ứng dụng lịch tách riêng (Notion Calendar).
- **Hạn chế so với bài toán:** Chính vì bản chất là nền tảng kéo thả phải **tự dựng từ giấy trắng**, cá nhân và nhóm dự án tốn nhiều công sức thiết lập cấu trúc ban đầu, khó duy trì quy chuẩn thống nhất và dễ bị sai lệch bố cục khi nhiều thành viên thao tác chung. Ngoài ra, Notion không đóng gói sẵn ở tầng mã nguồn các luồng nghiệp vụ chuyên sâu như phân quyền 4 vai trò chặt theo cột/trường, lưới time-blocking 24 giờ nội tại gắn lịch `.ics`/Google 2 chiều, Email-to-Task xác thực chữ ký DKIM, duyệt Timesheets theo tuần hay bảng minh chứng đóng góp gắn với Audit Trail bất biến.

**Bảng 1.1. Tổng hợp đối chiếu 7 hệ thống hiện có với Kairo theo 8 năng lực cốt lõi**

| Năng lực cốt lõi | Asana | Trello | Jira | Odoo | Todoist | Super Prod. | Notion | **Kairo** |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **1. Quản lý dự án & phân quyền nhiều vai trò** | Có | Cơ bản | Rất mạnh | Mạnh | Nhóm nhẹ | Không *(cá nhân)* | Tự dựng | **4 vai trò + Policy** |
| **2. Đa góc nhìn (List, Board, Gantt, Workload)** | Có *(trả phí)* | Hạn chế | Có | Có | Không | Không | Tự dựng *(thiếu Workload)* | **Có đầy đủ** |
| **3. Planner theo ngày & Time-blocking 24h** | Không gốc | Hạn chế | Không | Không | Có *(gói Pro)* | **Rất mạnh** | App lịch rời | **Tích hợp gốc** |
| **4. Tài liệu dạng khối (Callout, bảng, cột, phiên bản)** | Cơ bản | Không | Cần Confluence | Cơ bản | Không | Không | **Rất mạnh** | **Tiptap + KaTeX + Version** |
| **5. Thời gian, Ngân sách (Budget) & duyệt Timesheets** | Có *(trả phí)* | Không | Plugin | **Rất mạnh** | Không | Ghi giờ cá nhân | Tự dựng | **Tích hợp đầy đủ** |
| **6. Đồng bộ lịch `.ics`/Google 2 chiều & Email DKIM** | Email có, `.ics` hạn chế | Email-to-Board | Email có | Email alias | Lịch Google | `.ics` có, không Email | Không gốc | **Lịch 2 chiều + Email DKIM** |
| **7. Cuộc họp AI (biên bản/gợi ý việc) & MCP Server** | Trả phí + MCP | Không | Không gốc | Không | Không | Không | AI trả phí + MCP | **Gemini AI + 47 tool MCP** |
| **8. Audit Trail bất biến, Undo & Minh chứng đóng góp** | Lịch sử cơ bản | Cơ bản | Có log | Có log | Không | Không | Lịch sử trang | **Undo 60s + Trash + Contribution** |

### 1.3.2. Nhận xét và đúc kết yêu cầu từ khảo sát

Từ quá trình khảo sát 7 nền tảng thực tế trên, nhóm rút ra bốn nhận xét trọng tâm làm đầu vào trực tiếp cho bước phân tích và thiết kế Kairo:

1. **Sự phân mảnh giữa "quản lý dự án nhóm" và "thực thi cá nhân theo giờ":** Các hệ thống Nhóm 1 (Asana, Trello, Jira, Odoo) coi *hạn chót* và *trạng thái dự án* là trung tâm nhưng bỏ ngỏ bài toán xếp khung giờ làm việc cá nhân; ngược lại, Nhóm 2 (Todoist, Super Productivity) tối ưu lịch cá nhân hằng ngày nhưng thiếu cộng tác nhóm và phân quyền. Hạn chót (*khi nào phải xong*) và khung giờ thực hiện (*khi nào ngồi làm*) là hai khái niệm độc lập cần tồn tại song song trong cùng một hệ thống.
2. **Đánh đổi giữa "tự lắp ghép linh hoạt" và "nghiệp vụ đóng gói sẵn":** Notion chứng minh sức hấp dẫn của trải nghiệm soạn thảo khối và khả năng cá nhân hóa, nhưng việc bắt người dùng tự dựng quy trình bằng kéo thả vừa tốn công thiết lập vừa không bảo đảm toàn vẹn dữ liệu nghiệp vụ như một ứng dụng Web chuyên biệt viết bằng code.
3. **Rào cản chi phí và độ phức tạp đối với sinh viên/nhóm nhỏ:** Nhiều tính năng thiết yếu cho đồ án dài ngày (Gantt đường găng, Workload, Field access, Timesheets, AI hỗ trợ họp) hoặc bị khóa sau các gói thuê bao doanh nghiệp đắt đỏ (Asana, Notion), hoặc đi kèm cấu hình ERP/Agile quá nặng nề (Odoo, Jira).
4. **Khoảng trống về minh bạch đóng góp và an toàn dữ liệu nhóm:** Chưa có công cụ nào thiết kế riêng cho bài toán chấm điểm đồ án — nơi mọi thao tác chỉnh sửa/xóa đều được ghi nhận trong nhật ký bất biến để hoàn tác an toàn (Undo, Trash 30 ngày) và tổng hợp thành bản minh chứng đóng góp minh bạch cho từng thành viên.

### 1.3.3. Hướng tiếp cận thiết kế của Kairo

Thay vì sao chép nguyên bản bất kỳ một công cụ đơn lẻ nào, Kairo chắt lọc điểm mạnh của cả 3 nhóm khảo sát và đóng gói thành một **ứng dụng Web chuyên biệt, mở lên là sử dụng ngay**:

- **Trục chính — Quản trị công việc & cộng tác nhóm (định hướng từ Nhóm 1, tiêu biểu là Asana):** Áp dụng màn hình mở đầu `My tasks`, Inbox làm hộp thông báo tập trung, cấu trúc `Project → Section → Task → Subtask`, 4 vai trò phân quyền máy chủ, 6 kiểu trường tùy chỉnh kèm Field access, đa góc nhìn dùng chung (List, Board, Gantt có đường găng & Baseline, Calendar, Workload, Overview, Status update, Dashboard), theo dõi thời gian/Budget/Timesheets tuần và nhận việc qua Email-to-Task.
- **Lớp thực thi cá nhân — Lập kế hoạch ngày & Time-blocking (định hướng từ Nhóm 2, tiêu biểu là Super Productivity):** Tách bạch hai trang dùng chung dữ liệu là **Planner** (cột ngày với `Planned / Available` đã trừ giờ nghỉ trưa) và **Schedule** (lưới 24 giờ kéo thả khối giờ song song lịch bận), hỗ trợ đồng bộ nhiều nguồn `.ics` (Moodle, thời khóa biểu) chuyển sự kiện thành việc và bổ sung đồng bộ hai chiều với Google Calendar API.
- **Không gian tài liệu dạng khối (định hướng từ Nhóm 3 — Notion):** Xây dựng trình soạn thảo **Page** trên nền Tiptap hỗ trợ kéo thả khối, khối Callout 4 kiểu, bảng đổi cỡ cột/kéo thả hàng cột/tô màu ô, bố cục 2–3 cột, công thức toán KaTeX, Outline tự sinh, bình luận gắn chữ, lịch sử phiên bản (`page_versions`) và khóa chống ghi đè 409 — giúp nhóm viết tài liệu ngay trong dự án mà không cần công cụ rời.
- **Giá trị mở rộng & khác biệt tự xây dựng cho bài toán Web engineering:** Tự kiểm chữ ký mật mã DKIM (RFC 6376) trên thư gốc Email-to-Task; phân hệ **Cuộc họp AI** (ghi âm WebM/Google Meet + Gemini sinh biên bản & gợi ý việc); máy chủ **MCP OAuth 2.0** với **47 tool**; **Đồng bộ trực tiếp 3 tầng (Zero-Config Live Sync)**; và **Audit Trail bất biến** tạo nên bộ công cụ Hoàn tác (Undo), Lịch sử khôi phục từng trường, Thùng rác 30 ngày và bảng **Đóng góp (Contribution)** xuất PDF/CSV.
- **Tự chủ công nghệ PHP/Laravel:** Toàn bộ backend xây dựng bằng PHP 8.4 / Laravel 13 và MySQL 8 theo kiến trúc MVC kết hợp tầng Service/Policy đúng yêu cầu môn IS207, tích hợp các thư viện mã nguồn mở chuẩn hóa (`FullCalendar`, `Tiptap`, `sabre/vobject`, `zbateson/mail-mime-parser`) và triển khai trực tuyến ổn định tại `https://kairo-mail.tech`.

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
7. Tích hợp trợ lý AI qua giao thức MCP: máy chủ MCP xác thực OAuth 2.0 (Laravel Passport) cung cấp **47 tool** và **4 prompt** giúp trợ lý AI đọc/ghi dữ liệu, tải tệp qua link ký tạm thời và hoàn tác an toàn.
8. Có **luồng nghiệp vụ chính hoàn chỉnh** nhiều bước: *nguồn ngoài (lịch `.ics`/Google, email, việc được giao, Import CSV, gợi ý từ cuộc họp) → My tasks (Inbox có dòng báo) → lên kế hoạch ngày (Planner) → xếp khung giờ tránh giờ bận (Schedule) → thực hiện & ghi giờ → hoàn thành*.
9. Thông báo và Dashboard: thông báo Inbox, trình duyệt và email (nhắc hạn 4 mốc, email buổi sáng "Your day", email gom @mention/bình luận/collaborator, email quá hạn hằng tuần, nhắc nộp timesheet, Do not disturb, Out of office); Dashboard My tasks và dự án kèm bảng Đóng góp (Contribution) xuất PDF/CSV.
10. Audit trail và bảo mật Web: ghi nhận mọi thay đổi quan trọng kèm giá trị cũ/mới, Hoàn tác (Undo), Lịch sử khôi phục giá trị, Hoạt động dự án, Thùng rác 30 ngày; đáp ứng bảo mật Web (hash mật khẩu, CSRF, XSS, SQL injection, Policy, chống SSRF, xác thực DKIM, mã hóa token), kiểm thử tự động (PHPUnit, E2E Playwright, axe, Larastan, Pint), giao diện Light/Dark responsive và triển khai trực tuyến.

## 1.6. Phạm vi hệ thống

### 1.6.1. Trong phạm vi

- **Chức năng:** toàn bộ **16 phân hệ nghiệp vụ** chia theo 5 nhóm đáp ứng 10 mục tiêu ở mục 1.5.2 (chi tiết **75 use case** và **115 quy tắc nghiệp vụ** tại Chương 2).
- **Vai trò:** Khách, Người dùng, Quản trị viên; trong dự án: Chủ dự án (Owner), Biên tập (Editor), Bình luận (Commenter), Chỉ xem (Viewer).
- **Dữ liệu:** **39 bảng nghiệp vụ** trong MySQL 8 (tài khoản, dự án, thành viên, lời mời, trạng thái dự án, thảo luận, bình luận, việc, phụ thuộc, cộng tác viên, khối giờ, ghi giờ, đồng hồ, ngân sách, đơn giá, timesheet, field, view, mẫu, page, lịch sử phiên bản page, tệp đính kèm, nguồn/sự kiện lịch, cuộc họp, kết nối Google, email đến, nhắc nhở, thông báo Inbox, mốc đồng bộ trực tiếp và nhật ký kiểm toán).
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
| Quản trị viên (Admin) | Người vận hành hệ thống | Quản lý, khóa/mở khóa tài khoản, chỉ định người duyệt timesheet, chuyển Chủ dự án của tài khoản khóa, xem nhật ký thao tác (chỉ siêu dữ liệu, không đọc nội dung việc của người khác) |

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
| CSDL | MySQL 8.0 / 8.4 (39 bảng nghiệp vụ, 78 migration, Eloquent ORM, seeder) |
| Giao diện | Blade, Tailwind CSS 4 (Vite), Alpine.js, FullCalendar 6.1, Tiptap 3, KaTeX |
| Lịch & Email | `sabre/vobject` (RFC 5545 `.ics`), `zbateson/mail-mime-parser`, tự kiểm DKIM (RFC 6376), Mailgun (SMTP & Inbound MIME webhook) |
| Tích hợp ngoài & AI | Google Calendar / Meet / Drive Picker APIs, Gemini AI API, Laravel Passport (OAuth 2.0 cho MCP Server 47 tool) |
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
