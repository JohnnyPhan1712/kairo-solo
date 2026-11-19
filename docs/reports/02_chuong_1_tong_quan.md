# Chương 1. Tổng quan đề tài

Chương này giới thiệu đề tài, lý do chọn, kết quả khảo sát các ứng dụng tương tự và khoảng trống đề tài hướng tới; sau đó xác định mục tiêu, phạm vi, đối tượng sử dụng và công nghệ của hệ thống.

## 1.1. Giới thiệu đề tài

Đề tài xây dựng một ứng dụng Web **quản lý công việc và lập kế hoạch theo ngày, theo khung giờ (time-blocking)** trên một nền tảng duy nhất. Việc đến từ bên ngoài (sự kiện lịch `.ics`, email chuyển tiếp, việc người khác giao trong dự án) vào thẳng danh sách **My tasks** của người phụ trách, còn hộp **Inbox** báo cho người dùng biết có gì mới; việc tự nghĩ ra thì thêm thẳng vào My tasks hoặc dự án. Sau đó người dùng theo dõi việc theo dự án, lên kế hoạch theo ngày và xếp việc vào đúng khung giờ trong ngày.

Hệ thống kết hợp bốn trụ cột mà các ứng dụng hiện có chỉ đáp ứng từng phần:

1. **Quản lý công việc cá nhân và dự án:** phân cấp, trạng thái, hạn chót, trường tùy chỉnh (field), danh sách và bảng theo section với nhiều view lưu được, thành viên và phân quyền.
2. **Đồng bộ lịch qua link `.ics`:** kiểm soát lịch học, lịch thi, sự kiện từ nguồn ngoài.
3. **Email-to-Task:** chuyển nhanh email thông báo deadline thành công việc để quản lý trạng thái.
4. **Lập kế hoạch theo ngày và khung giờ:** kéo việc từ danh sách chờ vào lưới giờ, tránh khung giờ đã bận.

Ngoài ra, hệ thống **xuất lịch của người dùng thành một link `.ics`** để Google Calendar (hoặc ứng dụng lịch khác) đăng ký và xem kế hoạch ngay trên điện thoại. Đây là chiều xuất một chiều, bổ sung cho chiều nhập `.ics` ở trụ cột 2.

Định vị của sản phẩm gói trong một câu: *giúp sinh viên không sót deadline và giúp nhóm đồ án minh bạch ai làm gì*. Từ đó hệ thống có hai điểm khác biệt:

1. **Lịch Moodle `.ics` và email → My tasks → xếp giờ.** Moodle của trường xuất được lịch thành link `.ics`; sinh viên dán một link là hạn nộp bài cả học kỳ thành việc trong My tasks, chuyển tiếp email là có việc, rồi kéo việc vào ngày và khung giờ trống.
2. **Nhóm minh bạch nhờ nhật ký thay đổi (audit trail).** Mọi thay đổi quan trọng được ghi lại để hoàn tác ngay khi lỡ tay, xem Lịch sử của từng việc, khôi phục từ Thùng rác và lập báo cáo Đóng góp của từng thành viên làm minh chứng.

Hệ thống phát triển bằng PHP (Laravel) và MySQL theo mô hình MVC, đúng yêu cầu môn Phát triển ứng dụng Web. Mục tiêu không dừng ở bản demo: hệ thống được triển khai online để sinh viên và nhóm đồ án dùng thật.

![Hình 1.1. Sơ đồ tổng quan hệ thống](assets/chapter_01/overview.png)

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
- Nhiều tính năng doanh nghiệp (Portfolio, workload, baseline và đường găng của Gantt...) không cần cho bài toán này; chỉ cần một Timeline gọn để nhóm đồ án thấy ngày làm và việc nào phải chờ việc nào.
- Các công cụ dự án đều ghi lịch sử hoạt động, nhưng dùng để xem lại chứ chưa nhắm tới nhu cầu riêng của nhóm sinh viên: khôi phục nội dung bị xóa nhầm và tổng hợp đóng góp của từng người làm minh chứng khi chấm điểm.

### 1.3.3. Hướng tiếp cận của đề tài

- **Quản lý dự án và việc (trụ cột 1):** mô hình dữ liệu lấy Vikunja làm mẫu (Project → Task → Subtask, hạn chót tách khỏi khối giờ, view có bộ lọc riêng); cách tổ chức và giao diện lấy Asana làm mẫu (My tasks, section, trường tùy chỉnh, nhiều view dạng tab, Timeline, Dashboard). Cột bảng dự án là section thay vì trạng thái cố định; nhãn chỉ là một field nhiều giá trị, và section cũng là một field do hệ thống tạo sẵn. ClickUp chỉ dùng để so sánh.
- **Giao diện lập kế hoạch** theo Super Productivity: bố cục chia đôi (danh sách việc chờ | lưới giờ của ngày hoặc tuần), kéo thả và kéo giãn khối giờ; lưới giờ dùng thư viện FullCalendar thay vì tự cài đặt.
- **Cơ chế lịch ngoài** theo Super Productivity: nhiều nguồn `.ics` chỉ đọc, đặt tên và màu; sự kiện hiện thành khung giờ bận; người dùng chọn loại nguồn: lịch môn học (Task) thì mọi sự kiện mới thành việc trong My tasks, lịch cá nhân (Event) chỉ là giờ bận; sự kiện của nguồn Task còn có nút Convert to task.
- **Luồng nhận việc từ email** theo Asana và Kanboard ở cách ánh xạ (tiêu đề → tên việc, nội dung → mô tả, tệp đính kèm → tệp của việc), nhưng mỗi người dùng có một địa chỉ nhận riêng mang token bí mật thay vì nhận diện bằng email người gửi; webhook xác thực chữ ký và không tạo trùng; việc mới vào thẳng My tasks (hoặc dự án), Inbox có dòng báo.
- **Audit trail cho nhóm:** mỗi thay đổi quan trọng ghi một dòng nhật ký có giá trị cũ và mới; từ nhật ký dựng ra thông báo hoàn tác, tab Lịch sử, Hoạt động của dự án, Thùng rác và báo cáo Đóng góp. Messages của dự án giữ mỗi chủ đề một khung riêng, trả lời nằm bên dưới, khắc phục chuyện tin bị trôi trên Zalo.
- **Dễ chuyển sang:** nhập danh sách việc từ file CSV (xuất từ Google Sheet phân công) có xem trước và hoàn tác cả lô; xuất CSV; người dùng tự lưu một dự án đã dựng (section, field, tab, mốc) thành mẫu để dùng lại.
- Backend viết bằng PHP theo yêu cầu môn học, nên các thư viện đọc `.ics` phổ biến của Node.js (`node-ical`, `ical.js`) được thay bằng thư viện PHP tương đương (sabre/vobject). Chỉ tham khảo cấu trúc và luồng, không sao chép giao diện hay mã nguồn.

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

1. Xác thực và phân quyền hai cấp: vai trò hệ thống (Người dùng, Quản trị viên) và vai trò trong dự án (Chủ dự án, Biên tập, Chỉ xem), kiểm tra ở phía máy chủ.
2. Quản lý việc và dự án:
    - CRUD, tìm kiếm, lọc, phân trang; trạng thái (todo, done), ngày bắt đầu và hạn chót, việc con (có hạn và người được giao riêng), tệp và link đính kèm; mốc (milestone) và phụ thuộc giữa các việc cùng dự án.
    - Section; trường tùy chỉnh (field) năm kiểu và mẫu field tự lưu (Saved fields); điểm Story points cho việc dự án.
    - Xem dạng danh sách, bảng, lịch và Timeline qua nhiều view (tab), mỗi view có bộ lọc, sắp xếp, nhóm và cột riêng; ở dự án, thay đổi chỉ là tạm cho tới khi Save view, bỏ bằng Revert.
    - Mời thành viên bằng email bất kỳ hoặc link mời; việc được giao vào thẳng My tasks của người nhận, kèm thông báo ở Inbox.
    - Nhập việc từ file CSV (xem trước, ghép cột, báo dòng lỗi, hoàn tác cả lô); xuất CSV theo bộ lọc đang xem; lưu dự án thành mẫu và tạo dự án từ mẫu tự lưu.
    - Tab Documents gom tệp, link và trang ghi chú (page) của My tasks hoặc dự án, phân loại bằng Category; page soạn bằng editor và ghim được thành tab; khi có người khác đang sửa thì hiện cảnh báo.
    - Trao đổi trong nhóm: bình luận ngay trong việc dự án và tab Messages cho chủ đề chung của dự án, có @mention thành viên.
3. Đồng bộ nhiều nguồn `.ics` (cửa vào chính là lịch Moodle): lưu link an toàn, tải và phân tích ở máy chủ, hiển thị sự kiện thành khung giờ bận, đưa sự kiện thành việc (nguồn loại Task tự tạo việc, hoặc chuyển thủ công) không bị trùng.
4. Email-to-Task: địa chỉ nhận riêng cho mỗi người dùng, ánh xạ tiêu đề, nội dung, tệp đính kèm sang việc trong My tasks hoặc dự án, không tạo trùng.
5. Lập kế hoạch theo ngày (Planner: mỗi ngày một cột, Planned / Available) và theo giờ (Schedule: ngày, tuần, tháng), kéo thả để xếp, đổi giờ, đổi độ dài khối giờ; nhận biết khối giờ đã lỡ và xếp lại.
6. Có **luồng nghiệp vụ chính hoàn chỉnh** nhiều bước: *nguồn ngoài (lịch `.ics`, email, việc được giao, Import CSV) → My tasks (Inbox có dòng báo) → lên kế hoạch theo ngày → xếp khung giờ tránh giờ bận → thực hiện (lỡ thì xếp lại) → hoàn thành*.
7. Dashboard dựng sẵn cho My tasks và cho từng dự án, tính trực tiếp từ dữ liệu: My tasks cho biết mình đang chậm ở đâu (việc quá hạn, sắp đến hạn trong 7 ngày, khối giờ bị lỡ, việc đã xong trong 7 ngày, việc chưa xong theo dự án và theo section, số việc xong mỗi ngày); dự án cho biết tiến độ chung, công việc và Story points của từng thành viên (ai đang quá tải, việc có được chia đều không), việc hoàn thành theo thời gian và mốc có nguy cơ trễ, kèm bảng Đóng góp (mục tiêu 9). Bấm vào một con số thì xem được danh sách việc đứng sau nó.
8. Xuất lịch một chiều: mỗi người dùng có một link `.ics` riêng, bí mật, thu hồi được, chứa khối giờ đã xếp và hạn chót của việc để Google Calendar đăng ký.
9. Audit trail: ghi lại các thay đổi quan trọng kèm giá trị cũ và mới; hoàn tác ngay sau khi xóa; tab Lịch sử của việc và page, khôi phục giá trị cũ; Hoạt động của dự án; Thùng rác giữ 30 ngày; báo cáo Đóng góp của từng thành viên, xuất được làm minh chứng.
10. Đáp ứng bảo mật Web cơ bản (hash mật khẩu, CSRF, XSS, SQL injection, phân quyền ở server, chống SSRF khi tải link `.ics`), có kiểm thử luồng chính và phân quyền, dùng được trên desktop và mobile, triển khai online.

## 1.6. Phạm vi hệ thống

### 1.6.1. Trong phạm vi

- **Chức năng:** các mục tiêu 1 đến 10 ở trên, gồm xuất lịch một chiều ra link `.ics`; thông báo trong Inbox, qua trình duyệt (khi đang mở Kairo) và qua email: nhắc theo hạn chót chia bốn mốc, email buổi sáng "Your day" (lịch và khối giờ hôm nay, việc tới hạn, quá hạn, @mention và trả lời mới), email gom @mention, bình luận, việc được giao tối đa 2 giờ một lần, email quá hạn hằng tuần; tạm dừng thông báo và lịch Do not disturb; trang quản trị người dùng.
- **Vai trò:** Khách, Người dùng, Quản trị viên; trong dự án: Chủ dự án, Biên tập, Chỉ xem.
- **Dữ liệu:** việc, phụ thuộc giữa việc, dự án, thành viên, lời mời vào dự án, field và giá trị field, view, khối giờ, nguồn lịch và sự kiện, email nhận, thông báo trong Inbox, tệp và link đính kèm, trang ghi chú (page), bình luận và message của dự án, nhật ký thao tác.
- **Kỹ thuật:** ứng dụng Web PHP/Laravel + MySQL, Blade và Tailwind CSS; chạy được trên local và triển khai online để có người dùng thật.

### 1.6.2. Ngoài phạm vi hiện tại

- Ứng dụng di động bản địa, chạy ngoại tuyến.
- Đồng bộ hai chiều với lịch ngoài (CalDAV, ghi ngược lên Google Calendar). Hệ thống chỉ **nhập** từ link `.ics` và **xuất** ra link `.ics`; thay đổi bên Google Calendar không quay lại hệ thống.
- Phần nâng cao của Gantt (baseline, đường găng, các kiểu phụ thuộc ngoài "xong mới bắt đầu"), Portfolio, quản lý workload và các tính năng dành cho doanh nghiệp lớn. Timeline gọn (thanh ngày, phụ thuộc, mốc) nằm trong phạm vi.
- Tính năng AI, thanh toán, thông báo đẩy khi đã đóng trình duyệt hoặc trên di động (chỉ có Inbox, thông báo trình duyệt khi đang mở Kairo và email).
- Chat thời gian thực, tin nhắn riêng giữa hai người, reaction, ghim bình luận, trả lời lồng nhiều cấp, status update của dự án: trao đổi chỉ gắn vào một việc hoặc một message của dự án.
- Field kiểu nâng cao (công thức, người, tham chiếu, rollup, đếm giờ) và field Ưu tiên; hệ thống chỉ có năm kiểu field đơn giản (mục tiêu 2), việc chỉ có làm hoặc xong.
- Cộng tác viên (người cùng theo dõi) của từng việc: muốn làm cùng người khác thì đưa việc vào dự án.
- Dashboard tự thêm, bớt widget, chọn khoảng thời gian, báo cáo gộp nhiều dự án: hệ thống chỉ có hai dashboard dựng sẵn (mục tiêu 7).
- Sửa page đồng thời theo thời gian thực: chỉ cảnh báo khi có người khác đang sửa, khôi phục bản cũ bằng audit trail.
- Nhân bản view, lưu view thành tab mới, đổi icon tab; tự chọn nhịp gửi email tổng hợp.
- Nhập từ Trello/Asana (CSV đã đủ).

## 1.7. Đối tượng sử dụng

### 1.7.1. Vai trò người dùng

**Bảng 1.2. Đối tượng sử dụng và quyền chính**

| Vai trò | Mô tả | Quyền chính |
| --- | --- | --- |
| Người dùng (cá nhân) | Sinh viên, người đi làm tự quản lý việc | Quản lý việc cá nhân, Inbox, khối giờ, nguồn lịch, địa chỉ nhận email và link xuất lịch của mình |
| Chủ dự án | Người tạo dự án | Tạo và giao việc, mời (email hoặc link) và phân quyền thành viên, sửa, lưu trữ, xóa dự án, khôi phục mục bị xóa nhầm từ Activity; theo dõi tiến độ và đóng góp qua Dashboard |
| Thành viên dự án | Vai trò Biên tập hoặc Chỉ xem | Biên tập: tạo, sửa, hoàn thành việc, bình luận, hoàn tác thao tác của mình; Chỉ xem: chỉ đọc, xem Lịch sử và xuất minh chứng đóng góp |
| Quản trị viên | Người vận hành | Quản lý, khóa tài khoản, xem nhật ký thao tác; không đọc nội dung việc của người khác |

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
| Backend | PHP 8.3+ (phát triển trên 8.4), Laravel 13 (MVC kết hợp lớp Service) |
| CSDL | MySQL 8.4, Eloquent ORM, migration, seeder |
| Giao diện | Blade, Tailwind CSS, JavaScript (Alpine.js, FullCalendar cho lưới giờ, Tiptap cho trang ghi chú) |
| Đọc và xuất `.ics` | Thư viện PHP sabre/vobject |
| Email đến | Webhook từ dịch vụ email đến |
| Kiểm thử và định dạng | PHPUnit, Laravel Pint |
| Quản lý mã nguồn | Git/GitHub |

Chi tiết và lý do lựa chọn ở Chương 3.

## 1.9. Cấu trúc báo cáo

- **Chương 1. Tổng quan đề tài:** bối cảnh, khảo sát, mục tiêu, phạm vi, đối tượng sử dụng.
- **Chương 2. Yêu cầu và thiết kế hệ thống:** yêu cầu, cơ sở dữ liệu, kiến trúc, luồng nghiệp vụ chính, route, UI/UX.
- **Chương 3. Cài đặt và quá trình phát triển:** công nghệ, cấu trúc mã nguồn, cài đặt các module, quyết định kỹ thuật, nhật ký sử dụng AI.
- **Chương 4. Kiểm thử, bảo mật và vận hành:** test case, lỗi đã xử lý, biện pháp bảo mật, cài đặt và triển khai.
- **Chương 5. Quản lý dự án:** điều lệ, phân công, sprint, quy trình Git, minh chứng đóng góp.
- **Chương 6. Kết quả và kết luận:** kết quả đạt được, so sánh, ưu điểm, hạn chế, hướng phát triển.
