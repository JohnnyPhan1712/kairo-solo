# Chương 2. Yêu cầu và thiết kế hệ thống

Chương này trình bày đầy đủ quá trình phân tích yêu cầu và thiết kế hệ thống Kairo theo chuẩn kỹ thuật phân tích thiết kế hệ thống thông tin, dựa trên hai đầu vào chính: **khảo sát 7 nền tảng thực tế** (mục 1.3) và **hướng dẫn đồ án môn IS207** (kiến trúc Web MVC, bảo mật, luồng nghiệp vụ chính). Trong chương, các nguồn tham khảo được tách rõ thành hai nhóm:

- **Định hướng nghiệp vụ và trải nghiệm (từ 7 hệ thống khảo sát ở mục 1.3):**
  - **[A]** Asana *(trục chính: quản trị dự án, My tasks, Inbox, phân quyền 4 vai trò, đa góc nhìn, Field, Timesheets, Email-to-Task)*
  - **[SP]** Super Productivity *(lớp thực thi cá nhân: Planner theo ngày, Schedule 24 giờ time-blocking, nguồn lịch `.ics`)*
  - **[N]** Notion *(không gian tài liệu dạng khối: Page editor, Callout, bảng đổi cỡ/kéo thả/tô màu, bố cục cột, lịch sử phiên bản)*
- **Tham khảo kỹ thuật mã nguồn mở và thư viện cài đặt *(không thuộc danh sách khảo sát sản phẩm người dùng ở mục 1.3)*:**
  - **[V]** Vikunja *(tham khảo cấu trúc mô hình dữ liệu dự án, việc và bộ lọc view trên dự án mã nguồn mở)*
  - **[K]** Kanboard *(tham khảo mô hình tiếp nhận email qua webhook để đối chiếu và nâng cấp sang tự kiểm DKIM)*
  - **[FC]** FullCalendar *(thư viện giao diện lưới lịch 24 giờ cho trang Schedule)*

Mỗi nội dung chỉ được mô tả đầy đủ tại một vị trí và dẫn chiếu chéo theo mã chuẩn: yêu cầu chức năng (`FR`), yêu cầu phi chức năng (`NFR`), quy tắc nghiệp vụ (`BRmm.nn`) và ca sử dụng (`UCmm.nn`). Toàn bộ hệ thống gồm **16 phân hệ (module)** chia thành **5 nhóm chức năng**: **A. Nền tảng** (01 Tài khoản); **B. Lõi quản lý việc** (02 Công việc, 03 Dự án, 04 View và tổ chức việc); **C. Kế hoạch và theo dõi** (05 Tiến độ và nguồn lực, 06 Lập kế hoạch cá nhân, 07 Thời gian và chi phí, 08 Báo cáo); **D. Cộng tác** (09 Trao đổi, 10 Tài liệu, 11 Cuộc họp, 12 Thông báo); **E. Mở rộng và vận hành** (13 Tích hợp và nhập xuất, 14 MCP Server, 15 Lịch sử và khôi phục, 16 Quản trị). Mã `UCmm.nn` và `BRmm.nn` được kiểm định nhất quán tự động bằng `NghiepVuNumberingTest`.

**Bảng 2.1. Quyết định thiết kế và nguồn định hướng tham khảo**

| # | Nội dung | Nguồn định hướng | Quyết định thiết kế của Kairo | Tham chiếu |
| --- | --- | --- | --- | --- |
| 1 | Dự án, việc, việc con, người theo dõi | [A] Cấu trúc Project/Task, Collaborators · *[V] Mô hình dữ liệu* | Giữ dự án phẳng, việc và việc con một cấp (`parent_id`) có hạn và người phụ trách riêng; bổ sung **Collaborator** (`task_collaborators`) để thành viên dự án theo dõi bình luận, tệp và hoàn thành mà không nhân bản người phụ trách. | BR02.04, BR02.05, BR02.09 |
| 2 | Trạng thái và cột của Board | [A] Cột là Section, hoàn thành bằng Mark complete | Hai trạng thái duy nhất `todo`, `done`; cột Board là Section (hoặc field single-select) nên kéo thẻ đổi cột không tự làm sai lệch trạng thái hoàn thành. | BR02.02, BR04.03 |
| 3 | Vai trò trong dự án | [A] 4 vai trò dự án | Áp dụng đủ **bốn vai trò** kiểm soát ở máy chủ bằng Policy: **Chủ dự án (Owner)**, **Biên tập (Editor)**, **Bình luận (Commenter)** và **Chỉ xem (Viewer)**. Hỗ trợ mời tối đa 50 email/lần (có tài khoản vào thẳng, chưa có gửi link 7 ngày) và link mời bắt buộc đăng nhập; mỗi dự án có duy nhất một Chủ dự án (`owner_flag`). | 2.1.1, BR03.01, BR03.02 |
| 4 | Hạn chót tách khỏi giờ làm | [SP] Tách kế hoạch khỏi hạn | Tách bạch bốn lớp thời gian: **hạn chót** (`due_at`), **ngày kế hoạch** (`planned_on` ở Planner), **khối giờ dự kiến** (`time_blocks`) và **giờ thực làm** (`time_entries`). Không lớp nào tự động ghi đè lớp khác. | BR02.06, BR06.01, BR06.02 |
| 5 | Hộp thư Inbox | [A] Inbox là hộp thông báo | Inbox là hộp thông báo 4 tab (Activity, Bookmarks, Archive, @Mentioned), không phải trạng thái chờ duyệt. Việc từ lịch loại Task, email chuyển tiếp và việc được giao vào thẳng My tasks (`todo`). | BR02.01, BR02.03, BR12.01 |
| 6 | Thêm việc, mốc và lặp lại | [A] Add task tách đôi, + Create · [SP] Estimate, Repeat | Nút Add task tách đôi (Task, Milestone), dòng Add task trong nhóm và nút `+ Create` trên thanh trên; hỗ trợ ước lượng 5–1440 phút và 5 quy tắc lặp (`daily`, `weekly`, `monthly`, `yearly`, `periodic`). | BR02.01, BR02.06, BR02.10 |
| 7 | Section hệ thống | [A] Section của My tasks & dự án | Section được chuẩn hóa thành option của field hệ thống `section` (My tasks mặc định 4 section; dự án mặc định `To do`, `Doing`, `Done`), giúp Board theo Section hay theo Field single-select dùng chung một cơ chế. | BR04.03 |
| 8 | Trường tùy chỉnh & Field access | [A] Custom fields, Field access, Saved fields | **Sáu kiểu** field (`single_select`, `multi_select`, `number` có định dạng số/tiền/phần trăm, `text`, `date`, `people`); giá trị lưu JSON `tasks.field_values`; **Field access** phân quyền sửa theo field và 3 cột hệ thống; tự lưu mẫu `field_templates`. | BR04.04, BR03.11 |
| 9 | My tasks là màn hình mở đầu | [A] My tasks gom việc mọi dự án | Đặt `/my-tasks` làm đích mặc định của `/` với bộ tab dùng chung (List, Board, Calendar, Dashboard gồm thẻ Project progress, Documents, Meetings, Page ghim). | BR04.01, BR08.01 |
| 10 | Nhiều view (tab) và Save view | [A] Tab bar, Save view, Save as a new tab | Mỗi tab là một bản ghi `views`; ở dự án thay đổi giữ dạng bản nháp trình duyệt cho tới khi bấm **Save view**, **Revert** hoặc **Save as a new tab**; kiểm soát xung đột bằng mã `version` (409). | BR04.01 |
| 11 | Gantt, phụ thuộc, Baseline & Critical path | [A] Timeline/Gantt, Dependencies, Milestone | Hợp nhất thành view **Gantt** (`type = timeline`): kéo thả 2 chiều (đổi ngày ngang + đổi thứ tự/section dọc trong 1 Undo), phụ thuộc FS chặn vòng lặp và tự dời ngày, so sánh **Baseline** và đường găng (**Critical path**). | BR02.11, BR05.01 |
| 12 | Overview, Status updates và Workload | [A] Overview, Status update, Workload | Tab **Overview** tổng hợp mô tả, thành viên, budget (Owner), mốc và Activity; trang soạn **Status update** toàn màn hình có bản nháp cộng tác (`status_drafts`) và ảnh chụp mục nổi bật; tab **Workload** theo sức chứa ngày làm việc. | BR03.06, BR03.07, BR05.02 |
| 13 | Tài liệu, Page dạng khối, KaTeX & Embed | **[N] Page editor dạng khối, Callout, bảng, cột, phiên bản** · [A] Documents, Embed | Tab **Documents** gom tệp, link và Page theo Category. Trình soạn thảo **Page** (Tiptap) tham khảo sâu trải nghiệm của **Notion**: kéo thả khối, khối **Callout** 4 kiểu, bảng đổi cỡ cột/kéo thả hàng cột/8 màu nền semantic, bố cục **2–3 cột**, công thức toán **KaTeX**, Outline tự sinh, bình luận gắn chữ, **lịch sử phiên bản (`page_versions`)**, cảnh báo người đang sửa và khóa phiên bản lạc quan 409. Tab **Embed** nhúng 8 nguồn an toàn trong iframe `sandbox`. | BR10.01–BR10.06 |
| 14 | Lập kế hoạch ngày & khung giờ 24h | [SP] Planner, Schedule time-blocking · *[FC] Thư viện FullCalendar* | Tách hai trang dùng chung dữ liệu: **Planner** (`/planner`, cột ngày + `Planned / Available` đã trừ giờ nghỉ trưa, cột From previous days) và **Schedule** (`/schedule`, lưới 24 giờ Day/Week/Month, thẻ `planned_on` tự chảy nhảy qua nghỉ trưa, chặn xếp sau hạn, cảnh báo chồng giờ, dock việc đang chạy và popup Your day). | BR01.07, BR06.01–BR06.11 |
| 15 | Thời gian, Đồng hồ, Budget & Timesheets | [A] Time tracking, Budgets, Timesheets | Ghi giờ trên việc hoặc General work on project (`time_entries`), đồng hồ bấm giờ chạy nền (`timers`, tự dừng 12 giờ), Budget tiền/giờ + đơn giá (chỉ Owner thấy, cảnh báo 80%/100%) và lưới **Timesheets** tuần có quy trình nộp/duyệt/từ chối/nộp hộ. | BR07.01–BR07.05 |
| 16 | Cuộc họp & Biên bản AI (Meetings) | Nhu cầu thực tế nhóm + Google Meet + Gemini | Tự động lấy bản chép lời Google Meet hoặc tự ghi âm WebM từng đoạn 30 giây trên trình duyệt, hàng đợi nền `ProcessMeeting` gọi **Gemini API** sinh biên bản (Page ẩn) và tối đa 30 việc gợi ý; lên lịch họp Google Meet cho dự án (`project_meetings`). | BR11.01–BR11.11 |
| 17 | Tích hợp lịch 2 chiều, Google Drive & iCal | [SP] Nguồn `.ics` · [A] Google Drive Picker | Đọc nguồn `.ics` (chống SSRF, ghim IPv4) và **Google Calendar API**; đồng bộ chiều ra hạn `todo` lên Google Calendar (`PushGoogleCalendar`), xuất link iCal lịch kế hoạch bí mật (`/ical/{user}/{token}.ics`) và gắn tệp qua **Google Drive Picker**. | BR13.01–BR13.09, BR13.12 |
| 18 | Email-to-Task tự kiểm DKIM | [A] Địa chỉ chung `x@`, email phụ · *[K] Webhook Mailgun* · Chuẩn RFC 6376 | Webhook Mailgun MIME hỗ trợ cả địa chỉ chung `x@`/`x+p{id}@` (tự xác minh chữ ký mật mã **DKIM RFC 6376** trên thư gốc `body-mime`, email phụ `user_emails`, gán To/Cc) lẫn địa chỉ có mã bí mật `{inbox_token}@` cho quy tắc tự chuyển tiếp Gmail; chống trùng idempotent. | BR13.10, BR13.11 |
| 19 | MCP Server cho trợ lý AI | Chuẩn Model Context Protocol (MCP), OAuth 2.0 | Endpoint `/mcp` xác thực **OAuth 2.0 (Laravel Passport)**, **47 tool** (gồm đọc link đa phương thức `read_link`, quản lý field/view) và **4 prompt** tái sử dụng trực tiếp Policy/Service của web, xác nhận 2 bước khi thêm thành viên và hoàn tác trong 10 phút. | BR14.01–BR14.11 |
| 20 | Thông báo, Live Sync, Audit Trail & Quản trị | [A] Notifications, Dashboard, Activity · Yêu cầu đồ án | Thông báo đa kênh (Inbox, trình duyệt, email 4 mốc, Your day, gom 2 giờ, Do not disturb); **Đồng bộ trực tiếp 3 tầng (`sync_stamps`)**; Audit Trail chỉ thêm kèm Toast Undo 10s (`Ctrl+Z` 60s), History, Activity, Trash 30 ngày và bảng **Contribution** xuất PDF/CSV. Quản trị viên chỉ thấy siêu dữ liệu nhật ký. | BR08.01–BR08.02, BR12.01–BR12.03, BR15.01–BR16.02 |

## 2.1. Yêu cầu hệ thống

### 2.1.1. Tác nhân và phân quyền

**Bảng 2.2. Danh sách tác nhân**

| Tác nhân | Loại | Mô tả |
| --- | --- | --- |
| Khách | Người | Chưa đăng nhập; đăng ký (khi hệ thống mở), đăng nhập, đặt lại mật khẩu, mở link mời vào dự án (phải đăng nhập hoặc đăng ký mới tham gia được) |
| Người dùng | Người | Đã đăng nhập; toàn quyền với việc cá nhân, cài đặt, nguồn lịch, kết nối Google, địa chỉ email nhận việc, link iCal lịch kế hoạch, ghi giờ và cuộc họp cá nhân; quyền trong từng dự án theo vai trò (Bảng 2.3) |
| Quản trị viên | Người | Người dùng có thêm quyền quản lý, khóa/mở khóa tài khoản, chỉ định người duyệt timesheet, chuyển chủ dự án của tài khoản bị khóa và xem nhật ký thao tác (chỉ siêu dữ liệu, không xem nội dung việc) |
| Bộ lập lịch (Scheduler, `routes/console.php`) | Hệ thống (thời gian) | Chạy định kỳ: mỗi phút `notifications:send` (nhắc hạn, Your day, email gom, quá hạn tuần, cảnh báo budget, nhắc timesheet, nhắc cập nhật trạng thái thứ Sáu, dừng đồng hồ quá 12 giờ); mỗi 5 phút `calendars:sync` và `meetings:close-stale`; mỗi 10 phút `meet:import`; mỗi 15 phút `meetings:sync-planned`; mỗi giờ `calendar:push`; mỗi ngày `trash:purge` |
| Máy chủ nguồn `.ics` | Hệ thống ngoài | Trả tệp iCalendar qua HTTP(S) khi đồng bộ nguồn lịch |
| Google (Calendar API, Meet API, Drive Picker) | Hệ thống ngoài | Đọc/ghi lịch Google Calendar, cung cấp bản chép lời Google Meet và mở Google Picker gắn link tệp Drive sau khi người dùng cấp quyền OAuth |
| Mailgun | Hệ thống ngoài | Chuyển tiếp email gửi tới tên miền nhận việc vào webhook `/webhooks/inbound-email/mime` (kèm thư gốc `body-mime`) và gửi email thông báo/xác minh/cấp tài khoản qua SMTP |
| Gemini | Hệ thống ngoài | API trí tuệ nhân tạo xử lý chép lời tệp ghi âm WebM, viết biên bản cuộc họp theo JSON schema và gợi ý công việc |
| Ứng dụng MCP (Claude…) | Hệ thống ngoài | Trợ lý AI gọi các tool/prompt tại `/mcp` thay mặt người dùng sau khi được ủy quyền qua OAuth 2.0 (Passport) |

Chủ dự án, Biên tập, Bình luận (Commenter) và Chỉ xem không phải tác nhân riêng mà là **vai trò** của Người dùng trong từng dự án (gán cho từng cặp người dùng – dự án):

**Bảng 2.3. Ma trận phân quyền theo vai trò trong dự án**

| Chức năng | Chủ dự án | Biên tập | Bình luận | Chỉ xem |
| --- | :---: | :---: | :---: | :---: |
| Xem dự án, việc và mọi view (Overview, List, Board, Gantt, Calendar, Workload, Dashboard, Documents, Page, Messages, Meetings), đọc bình luận | ✓ | ✓ | ✓ | ✓ |
| Xem History, Activity, bảng Contribution; Export CSV, xuất minh chứng đóng góp; lưu mẫu dự án | ✓ | ✓ | ✓ | ✓ |
| Tham gia/rời theo dõi một việc (Join/Leave task làm Collaborator) | ✓ | ✓ | ✓ | ✓ |
| Bình luận việc và page, trả lời message; thêm/bỏ collaborator khác; sửa, xóa (kèm Undo) bình luận của chính mình | ✓ | ✓ | ✓ | |
| Gửi message mới, xóa message của chính mình; đính tệp, ảnh vào bình luận; Resolve luồng bình luận ở page | ✓ | ✓ | | |
| Tạo, sửa, hoàn thành, giao việc; quản lý section, field, view (Save view), phụ thuộc, tài liệu, page, bài Status update, Import CSV; ghi giờ & nộp timesheet; lên lịch/ghi âm cuộc họp dự án | ✓ | ✓ | | |
| Sửa field bị giới hạn bằng Field access (giá trị trên việc, tên, option, xóa) | ✓ | ✓ (khi được chọn) | | |
| Đặt Field access cho field và 3 cột có sẵn (Assignee, Due date, Estimated time) | ✓ | | | |
| Xóa việc; hoàn tác ngay (Undo) thao tác của mình; khôi phục giá trị cũ từ History; khôi phục mục do mình xóa từ Trash | ✓ | ✓ | | |
| Undo import ở dòng Activity | ✓ (mọi lần nhập) | ✓ (lần mình nhập) | | |
| Restore mục người khác xóa từ dòng xóa trong Activity | ✓ | | | |
| Bật/tắt Time tracking; xem và đặt Budget, đơn giá, cột Cost; xem Time review và duyệt timesheet của dự án (khi không chỉ định người duyệt riêng) | ✓ | | | |
| Sửa thông tin dự án, lưu trữ, xóa dự án; chuyển quyền Chủ dự án | ✓ | | | |
| Mời thành viên (email hoặc link), thu hồi lời mời, đổi vai trò, gỡ thành viên | ✓ | | | |

- Việc cá nhân (không thuộc dự án) chỉ người phụ trách (hoặc người tạo khi chưa giao) xem và thao tác được.
- Người Bình luận ngoài quyền bình luận, trả lời message và quản lý collaborator có phạm vi giống Chỉ xem: không được giao việc, không sửa việc, không ghi giờ (mã nguồn kiểm tra bằng tập hằng `ProjectMember::WORKERS`).
- Người Chỉ xem và Bình luận vẫn lọc, sắp xếp, nhóm tạm trong view dự án cho riêng mình (BR04.01) nhưng không lưu view cho cả nhóm.
- Quản trị viên **không** xem nội dung việc, tài liệu hay chi phí của người khác, kể cả trong nhật ký thao tác (BR16.02).
- Mọi kiểm tra quyền đều thực hiện ở máy chủ bằng Laravel Policy (`NFR02`), không phụ thuộc ẩn/hiện trên giao diện.

### 2.1.2. Yêu cầu chức năng

**Bảng 2.4. Yêu cầu chức năng theo 16 phân hệ**

| Mã | Yêu cầu chức năng | Use case |
| --- | --- | --- |
| | **01. Tài khoản và cài đặt** | |
| FR01 | Đăng ký (bật/tắt qua `REGISTRATION`, mặc định bật), đăng nhập hai bước (chặn dò 5 lần sai), đăng xuất, quên mật khẩu và đặt lại mật khẩu qua liên kết xác thực | UC01.01, UC01.02 |
| FR02 | Hồ sơ cá nhân (tên, About me; email chính chỉ đọc), quản lý tối đa 5 email phụ có xác minh chữ ký 24 giờ, giờ làm việc từng ngày kèm giờ nghỉ trưa chung, múi giờ tự đồng bộ theo trình duyệt, tối đa 20 khoảng Out of office, chọn theme Light/Dark/System, quản lý thanh điều hướng và ứng dụng đã kết nối | UC01.03 |
| | **02. Việc** | |
| FR03 | Thêm việc và mốc (nút Add task tách đôi, dòng Add task trong nhóm, hộp `+ Create` thanh trên); mọi việc mới ở `todo` và nhận giá trị nhóm đang thêm | UC02.01, UC02.02 |
| FR04 | Quản lý đầy đủ thuộc tính việc (tiêu đề, mô tả editor lọc HTML `Html::description`, ngày bắt đầu + giờ bắt đầu, hạn, quy tắc lặp lại, người phụ trách, dự án, section, 6 kiểu field, Estimate, Actual time, tệp/link, collaborator) qua panel chi tiết tự lưu hoặc sửa nhanh tại chỗ; nhân bản và xóa mềm | UC02.03, UC02.07, UC02.08 |
| FR05 | Hoàn thành (`todo` → `done`, ghi `completed_at`, trả lại giờ khối giờ, sinh kỳ kế tiếp nếu việc lặp) và mở lại; quản lý việc con một cấp (thêm, sửa, chuyển đổi qua lại việc thường ↔ việc con); nối/gỡ phụ thuộc FS cùng dự án (chặn vòng lặp, dời ngày tự động theo `dependency_shift` và `work_days`) | UC02.04–UC02.06 |
| | **03. Dự án** | |
| FR06 | Tạo dự án qua Template gallery `/projects/new` (Blank chọn tab, mẫu tự lưu hỗ trợ Include tasks tới 500 việc với ngày tương đối, hoặc dự án mới từ Import CSV); danh sách dự án có lọc, sắp xếp, gắn sao; lưu trữ chỉ đọc và xóa mềm | UC03.01, UC03.02, UC03.07 |
| FR07 | Quản lý thành viên với 4 vai trò (Owner, Editor, Commenter, Viewer): mời tối đa 50 email/lần (tài khoản sẵn có vào thẳng, chưa có gửi link 7 ngày), bật/tắt/tạo lại invite link theo vai trò, trang tham gia `/invitations/{token}`, rời dự án và chuyển quyền Chủ dự án | UC03.03–UC03.05 |
| FR08 | Tab Overview tổng hợp mô tả, vai trò, tóm tắt budget (Owner), mốc và Activity; trang soạn Status update toàn màn hình có bản nháp cộng tác và ảnh chụp mục nổi bật; mẫu thuộc tính dự án | UC03.06, UC03.07 |
| | **04. View và tổ chức việc** | |
| FR09 | My tasks (`/my-tasks`, đích mặc định của `/`) và trang dự án dùng chung cơ chế view: List, Board, Calendar, Dashboard, Documents, Meetings (dự án thêm Overview, Gantt, Workload, Messages, Timesheets, Embed); lọc nhiều điều kiện, sắp xếp nhiều cấp, nhóm và nhóm con, kéo thả đổi thứ tự (Custom order) hoặc đổi nhóm, chọn nhiều việc sửa hàng loạt | UC04.01, UC04.02 |
| FR10 | Quản lý tab view (thêm, đổi tên, sắp xếp, đặt mặc định, Save view / Revert / Save as a new tab ở dự án; ẩn/hiện section theo view), section (field hệ thống), field tùy chỉnh 6 kiểu (gồm People và định dạng số), Field access (field dự án + 3 cột hệ thống) | UC04.02–UC04.04 |
| FR11 | Tìm kiếm nhanh thanh trên (`GET /search`) và trang kết quả chi tiết (`/search/results`); hệ thống phím tắt điều hướng và thao tác | UC04.05, UC04.06 |
| | **05. Tiến độ và nguồn lực** | |
| FR12 | Biểu đồ Gantt (đường găng Critical path, so sánh Baseline, Auto-schedule, kéo thả thanh/mốc 2 chiều đổi ngày ngang và đổi thứ tự/section dọc trong một Undo); tab Workload theo dõi sức chứa theo ngày làm việc (trừ ngày nghỉ, Out of office và giờ nghỉ trưa) cùng công tắc Task count / Actual time / Cost | UC05.01 |
| | **06. Lập kế hoạch cá nhân** | |
| FR13 | Trang Planner (`/planner`, cột ngày với `Planned / Available` đã trừ giờ nghỉ trưa, cột From previous days, 3 phần chưa có giờ / có giờ / hạn) và trang Schedule (`/schedule`, FullCalendar Day/Week/Month, việc `planned_on` tự chảy vào giờ làm việc, huy hiệu hạn ⚑) dùng chung khay Unscheduled và ngăn Schedule day panel | UC06.01, UC06.02 |
| FR14 | Tạo, dời, giãn, xóa khối giờ (chặn kết thúc sau hạn, cảnh báo chồng giờ, trả lại giờ khi hoàn thành sớm); xử lý khối lỡ; thẻ việc đang chạy ở góc dưới phải (dock) và popup rà việc đầu ngày Your day | UC06.02–UC06.04 |
| | **07. Thời gian và chi phí** | |
| FR15 | Bật/tắt Time tracking theo dự án hoặc My tasks; ghi giờ (1 phút – 24 giờ/ngày, Billable/Non-billable, mô tả, General work on project); đồng hồ bấm giờ chạy nền (tối đa 12 giờ tự dừng, tách qua nửa đêm) | UC07.01, UC07.02 |
| FR16 | Quản lý Budget dự án (theo tiền hoặc giờ, chỉ Chủ dự án thấy), đơn giá từng người, chọn phạm vi giờ tính vào Actual (All/Billable/Non-billable) và cảnh báo Inbox khi chạm ngưỡng (mặc định 80%) và 100% | UC07.03 |
| FR17 | Trang Timesheets (tab My timesheet lưới tuần thứ Hai–Chủ nhật có Prepopulate, Copy tasks, Clear, Export CSV; tab Time review cho Chủ dự án hoặc người duyệt chỉ định) và view Timesheets dự án; luồng nộp – thu hồi – duyệt – từ chối – nộp hộ kèm khóa sửa giờ và nhắc Inbox hàng tuần | UC07.04 |
| | **08. Báo cáo** | |
| FR18 | Dashboard dựng sẵn cho My tasks (gồm thẻ Project progress theo hạn dự án) và dự án (4 chỉ số chính, biểu đồ SVG/CSS, tiến độ 28 ngày, mốc At risk/Overdue, tự hiện thêm khối Time/Budget/Cost khi dự án bật); bấm số mở danh sách việc gốc; bảng Contribution và trang xuất minh chứng đóng góp (PDF/CSV) | UC08.01, UC08.02 |
| | **09. Trao đổi** | |
| FR19 | Bình luận trên việc và đoạn chữ của page (editor lọc HTML `Html::safe`, @mention, tệp/ảnh cho Editor+); tab Messages cho thông báo chung của dự án | UC09.01, UC09.02 |
| | **10. Tài liệu** | |
| FR20 | Tab Documents gom tệp, link và page của My tasks hoặc dự án; phân loại bằng Category; kiểm tra tệp tải lên (tối đa 100 MB, chặn MIME nguy hiểm bằng `finfo`), chuyển nơi chứa (Move to), gắn page chia sẻ chỉ đọc (`/pages/{id}/view`), tải tệp `.md` tự tạo page; tab Embed nhận 8 nguồn an toàn trong iframe `sandbox` | UC10.01 |
| FR21 | Soạn thảo Page nâng cao bằng Tiptap: dán Markdown, công thức toán KaTeX, khối Callout 4 kiểu, bảng đổi cỡ cột/kéo thả hàng cột/tô màu ô, bố cục 2–3 cột, kéo thả khối, Outline tự sinh, lịch sử phiên bản (`page_versions`), cảnh báo đang sửa (`editing`) và khóa phiên bản lạc quan (`pages.version`, 409) | UC10.02 |
| | **11. Cuộc họp** | |
| FR22 | View Meetings gồm danh sách cuộc họp sắp tới (Upcoming) và kho biên bản; tự động lấy bản chép lời Google Meet (mỗi 10 phút) hoặc tự ghi âm WebM từng đoạn 30 giây trên trình duyệt (kèm dọn bản ghi bỏ dở) | UC11.01–UC11.03 |
| FR23 | Xử lý nền (`ProcessMeeting`) gọi Gemini chép lời ghi âm, sinh biên bản (Page ẩn) và tối đa 30 việc gợi ý để duyệt Add/Add all/Dismiss; lên lịch họp Google Meet cho dự án (`Schedule meeting`, sửa/hủy, đồng bộ 15 phút) và gắn cuộc họp sắp tới (`Add to project`) | UC11.04–UC11.08 |
| | **12. Thông báo** | |
| FR24 | Inbox thông báo 4 tab (Activity, Bookmarks, Archive, @Mentioned) gom 14 loại thông báo, đồng bộ trực tiếp 3 tầng (`sync_stamps`), cài đặt thông báo (trình duyệt, 4 mốc nhắc hạn, Your day, email gom 2 giờ, Weekly overdue, unblocked, timesheet reminder, Do not disturb, Pause notifications) và bộ lập lịch gửi định kỳ mỗi phút (`notifications:send`) | UC12.01–UC12.03 |
| | **13. Tích hợp và nhập xuất** | |
| FR25 | Quản lý và đồng bộ nguồn lịch `.ics` (chống SSRF, `sabre/vobject`, bộ lọc từ khóa) hoặc Google Calendar API (kể cả Google Classroom), phân loại nguồn Event/Task, chuyển sự kiện thành việc, ẩn/bỏ ẩn từng sự kiện | UC13.01–UC13.05 |
| FR26 | Kết nối tài khoản Google OAuth dùng chung quyền (Calendar, Meet, Drive); ghi hạn chiều ra lên lịch chính Google (Show my due dates qua job `PushGoogleCalendar` và `calendar:push`); xuất lịch kế hoạch 1 chiều qua link iCal bí mật (`/ical/{user}/{token}.ics`); gắn link tệp qua Google Drive Picker | UC13.06, UC13.07, UC13.09, UC13.10 |
| FR27 | Nhận email thành việc qua webhook Mailgun MIME (`/webhooks/inbound-email/mime`): địa chỉ chung `x@` / `x+p{id}@` tự kiểm DKIM (RFC 6376) + email phụ + gán To/Cc, và địa chỉ có mã bí mật `{inbox_token}@`; chống trùng theo `(user_id, message_id)`; Import CSV mở rộng (tới 500 dòng, Undo theo lô) và Export CSV UTF-8 BOM chống CSV injection | UC13.08, UC13.11, UC13.12 |
| | **14. MCP (trợ lý AI)** | |
| FR28 | Cấp quyền OAuth 2.0 (Passport) kèm dynamic client registration giới hạn redirect URI; cung cấp **47 tool** đọc/ghi (gồm đọc link đa phương thức `read_link`, quản lý field/view) và 4 prompt tại `/mcp` đúng quyền người dùng, giới hạn tốc độ 120 lượt/phút, lô tạo/sửa có savepoint, xác nhận 2 bước khi thêm thành viên, cập nhật page qua `based_on`/`replaced_by`, link tải tệp dùng một lần (`/mcp-uploads/{token}`), hoàn tác trong 10 phút và ngắt kết nối ứng dụng | UC14.01–UC14.07 |
| | **15. Lịch sử và khôi phục** | |
| FR29 | Ghi `audit_logs` chỉ thêm (trait `Auditable`, gộp sửa 5 phút, bắt buộc gom xóa trong `AuditService::batch`), toast Undo theo lô (hiển thị 10 giây, `Ctrl+Z` giữ hiệu lực 60 giây), History việc & page (Restore this value/version), Activity dự án và Trash 30 ngày tự dọn (`trash:purge`) | UC15.01–UC15.04 |
| | **16. Quản trị** | |
| FR30 | Quản trị viên xem danh sách, khóa/mở khóa tài khoản, chỉ định người duyệt timesheet, chuyển chủ dự án của tài khoản khóa và xem nhật ký hệ thống chỉ siêu dữ liệu | UC16.01, UC16.02 |

### 2.1.3. Yêu cầu phi chức năng

**Bảng 2.5. Yêu cầu phi chức năng**

| Mã | Nhóm | Yêu cầu |
| --- | --- | --- |
| NFR01 | Bảo mật – xác thực | Mật khẩu băm (bcrypt/argon2 của Laravel); session an toàn; đăng xuất hủy session; hỗ trợ OAuth 2.0 authorization code (Passport) cho MCP |
| NFR02 | Bảo mật – phân quyền | Policy ở máy chủ cho mọi thao tác trên việc, dự án, tài liệu, nguồn lịch, thời gian, cuộc họp và tool MCP; kiểm thử bằng tài khoản không đủ quyền |
| NFR03 | Bảo mật – đầu vào | Validation ở máy chủ (FormRequest hoặc `$request->validate()`); Eloquent/query binding chống SQL injection; Blade escape và lọc HTML `Html::description`/`Html::safe` chống XSS; CSRF token cho mọi thao tác ghi của phiên web; phản hồi HTML và JSON thuộc nhóm `web` gửi `Cache-Control: no-store, private` kèm `Vary: Accept` (middleware `NoStoreHtml`) và `api()` gửi `cache: 'no-store'` |
| NFR04 | Bảo mật – tải link ngoài | Chỉ `http`/`https`; chặn địa chỉ nội bộ và loopback (SSRF), kể cả khi bị chuyển hướng (tối đa 3 lần, ghim IP bằng `CURLOPT_RESOLVE`); chờ tối đa ≈10 giây, dung lượng tối đa ≈5 MB; nội dung phải bắt đầu bằng `BEGIN:VCALENDAR` [SP] |
| NFR05 | Bảo mật – bí mật | Link `.ics`, token Google OAuth và token link iCal lịch kế hoạch mã hóa khi lưu (`encrypted` cast); giao diện, lỗi và log chỉ hiện tên máy chủ, không lộ đường dẫn hay mã bí mật; webhook email xác thực chữ ký HMAC-SHA256, chống phát lại (`timestamp` + `token`) và tự kiểm DKIM RFC 6376 cho địa chỉ chung; không đưa khóa bí mật vào repository |
| NFR06 | Thời gian | Lưu UTC, hiển thị theo múi giờ người dùng; sự kiện cả ngày và sự kiện lặp được mở rộng đúng ở máy chủ (bỏ `EXDATE`, `STATUS:CANCELLED` và lời mời đã từ chối, áp ngoại lệ `RECURRENCE-ID`) [SP] |
| NFR07 | Hiệu năng | Danh sách việc nạp một lần, lọc và sắp xếp tại trình duyệt; trang Admin (người dùng, nhật ký) phân trang; truy vấn lưới giờ và việc đã xong nạp theo cửa sổ/con trỏ; có chỉ mục ghép cho các cột lọc chính |
| NFR08 | Tin cậy | Lỗi tải `.ics`, lỗi API Google hay lỗi webhook không làm hỏng dữ liệu cũ; đồng bộ chạy trong giao dịch CSDL; thao tác nhận email và gửi nhắc idempotent nhờ ràng buộc duy nhất |
| NFR09 | Khả dụng và truy cập | Responsive desktop và mobile (dưới 768px: menu ☰, panel toàn màn hình; Gantt, Planner, Board, Calendar, Admin không vỡ bố cục); nhãn form đầy đủ, độ tương phản đạt WCAG A/AA (kiểm tự động bằng axe), hỗ trợ phím tắt; xếp việc vào giờ không cần kéo qua dòng Planned trong panel chi tiết |
| NFR10 | Lỗi an toàn | Không hiển thị stack trace hay câu truy vấn SQL cho người dùng; có các trang lỗi 403, 404, 419, 500, 503 thân thiện |
| NFR11 | Bảo trì | Phân lớp Controller → Service → Model; có migration, seeder, factory; chuẩn hóa mã nguồn bằng Laravel Pint, phân tích tĩnh bằng Larastan mức 5; có bộ kiểm thử tự động PHPUnit và Playwright E2E |
| NFR12 | Bảo mật – link iCal lịch kế hoạch | Token 40 ký tự hex ngẫu nhiên, so sánh bằng `hash_equals`; chỉ xuất dữ liệu của chính chủ token; Reset thu hồi link cũ trả 404 ngay; route chỉ đọc không mở session/cookie, giới hạn 60 lần/phút và không ghi token vào log |

### 2.1.4. User story và tiêu chí chấp nhận

**Bảng 2.6. Danh sách user story và tiêu chí chấp nhận**

| Mã | Câu chuyện | Tiêu chí chấp nhận |
| --- | --- | --- |
| | **Tài khoản** | |
| US01 | Là người dùng, tôi muốn đăng nhập, đổi mật khẩu lần đầu và cấu hình giờ làm việc, giờ nghỉ trưa, ngày nghỉ (Out of office) để kế hoạch và thông báo khớp lịch sống của mình. | Đăng ký bật/tắt bằng cấu hình `REGISTRATION` (BR01.01); tài khoản quản trị cấp bắt đặt mật khẩu mới ở `/first-password` (BR01.04). Đặt giờ làm việc từng ngày (bước 15 phút) và giờ nghỉ trưa chung (BR01.08); múi giờ tự đồng bộ theo trình duyệt (BR01.09); cài tối đa 20 khoảng Out of office có tùy chọn dừng email (BR01.10); chọn giao diện Light/Dark/System lưu ở trình duyệt (BR01.11). |
| | **Việc** | |
| US02 | Là người dùng, tôi muốn thêm nhanh việc hoặc mốc ngay trong My tasks, dự án hoặc qua nút `+ Create` để không sót việc. | Nút Add task tách đôi (Task, Milestone) ở đầu trang và dòng Add task cuối mỗi nhóm; tiêu đề bắt buộc, tối đa 255 ký tự (BR02.01). Nút `+ Create` ở thanh trên mở hộp tạo nhanh Task, Project, Page, Message, Calendar link, Invite. |
| US03 | Là thành viên Biên tập, tôi muốn chia việc thành việc con có hạn, người làm riêng và chuyển đổi qua lại giữa việc thường và việc con. | Việc con một cấp, có hạn, người phụ trách, mô tả, tệp, bình luận và panel riêng (BR02.09). Trong List/Gantt mở thu gọn ngay dưới việc cha; đổi việc thành việc con hoặc tách ra bằng menu Convert to › Subtask / Remove as subtask hoặc kéo thả, có Undo. |
| US04 | Là chủ dự án, tôi muốn đặt mốc (milestone), quy tắc lặp lại và phụ thuộc giữa các việc để cả nhóm thấy thứ tự và xung đột tiến độ. | Tạo hoặc chuyển đổi Milestone (BR02.10); đặt quy tắc lặp `daily`/`weekly`/`monthly`/`yearly`/`periodic` sinh bản kế tiếp khi hoàn thành (BR02.06); nối phụ thuộc FS cùng dự án không tạo vòng lặp, tự dời việc chờ theo chế độ dự án (`none`/`maintain`/`consume`) và báo `unblocked` khi việc chặn xong (BR02.11). |
| US05 | Là thành viên dự án, tôi muốn theo dõi một việc (Collaborator) và xem mọi cập nhật mới trong Inbox để không bỏ lỡ trao đổi. | Hộp Members trên panel cho phép thêm/bỏ collaborator hoặc tự Join/Leave (BR02.04); tự thêm người tạo, phụ trách, người bình luận, người được @ và người ở Cc email. Inbox có 4 tab Activity, Bookmarks, Archive, @Mentioned, lọc theo Unread và loại thông báo, không có số đếm trên thanh bên (BR02.13). |
| US06 | Là thành viên dự án, tôi muốn việc được giao cho mình vào thẳng My tasks để lên kế hoạch ngay. | Khi người khác giao việc (Owner/Editor), việc giữ trạng thái `todo`, vào section đầu My tasks của người nhận và sinh dòng `assigned` ở Inbox; không có bước Accept/Decline; giao lại thì bỏ khối giờ chưa chạy và ngày kế hoạch của người cũ (BR02.03). |
| | **Tổ chức việc** | |
| US07 | Là người dùng, tôi muốn mở Kairo vào thẳng My tasks và sắp xếp việc theo section, bảng Board, lịch Calendar. | `/` chuyển về `/my-tasks`; mặc định có 4 section và 6 tab (List, Board, Calendar, Dashboard, Documents, Meetings); kéo thẻ trên Board đổi section hoặc field single-select mà không đổi trạng thái `todo`/`done` (BR03.01–BR03.03). |
| US08 | Là người dùng, tôi muốn tạo field tùy chỉnh (gồm kiểu People và định dạng số), giới hạn quyền sửa cột (Field access) và lưu nhiều view. | Hỗ trợ 6 kiểu field (Single-select, Multi-select, Number có định dạng tiền tệ/%, Text, Date, People), tự lưu Saved fields; Chủ dự án giới hạn sửa theo field và 3 cột Assignee, Due date, Estimated time (BR03.04). Thay đổi view ở dự án là bản nháp trình duyệt cho tới khi Save view / Save as a new tab (BR03.01). |
| US09 | Là thành viên dự án, tôi muốn xem tiến độ trên Gantt (kèm Baseline và đường găng), tìm kiếm nhanh và xuất CSV. | Tab Gantt hiển thị bảng trái kéo rộng cột được, thanh thời gian, nối phụ thuộc trực tiếp, hiển thị Baseline so với lịch sử và đường găng; tìm kiếm nhanh thanh trên và trang kết quả `/search/results` (BR03.06); xuất CSV UTF-8 BOM chống CSV injection (BR03.05); thao tác bằng phím tắt (BR03.07). |
| | **Dự án** | |
| US10 | Là chủ dự án, tôi muốn tạo dự án từ Template gallery (kể cả chép việc chưa xong theo ngày tương đối), mời thành viên với 4 vai trò và chuyển quyền chủ khi cần. | Trang `/projects/new` gồm Blank project (chọn view khởi tạo), Your templates (hỗ trợ Include tasks tới 500 việc, tự tính ngày theo ngày bắt đầu) và Import CSV (BR04.12–BR04.14). Hộp Share mời tối đa 50 email/lần (Owner/Editor/Commenter/Viewer) hoặc bật invite link; cho phép Leave project và chuyển Chủ dự án (BR04.01, BR04.02). |
| US11 | Là trưởng nhóm, tôi muốn nhập bảng phân công từ CSV (kể cả field tùy chỉnh và việc con) và hoàn tác cả lô nếu nhập nhầm. | Import CSV tối đa 1 MB / 500 dòng, ghép cột tiêu chuẩn, Start date, Estimated time, Subtask of và mọi field dự án được phép sửa; xem trước lỗi từng dòng; xác nhận ghi theo `batch_id` cho phép Undo import từ Activity (BR04.09, BR04.10). |
| US12 | Là thành viên dự án, tôi muốn trao đổi qua bình luận, Messages và cập nhật trạng thái dự án ở tab Overview. | Bình luận hỗ trợ editor định dạng, ảnh/tệp (Editor+), @mention; tab Messages cho chủ đề chung (BR04.06). Tab Overview tổng hợp mô tả, thành viên, budget (Owner), mốc và Activity; trang soạn Status update có bản nháp cộng tác và mục nổi bật tự chụp số liệu từ máy chủ (BR04.07, BR04.08). |
| US13 | Là quản lý dự án, tôi muốn xem tab Workload để biết tải công việc từng thành viên theo ngày so với sức chứa thực tế. | Lưới Workload theo ngày/tuần/tháng chia đều Estimated time trên ngày làm việc (trừ ngày nghỉ, Out of office và giờ nghỉ trưa), hỗ trợ chuyển số đo Task count / Actual time và công tắc Cost cho Chủ dự án; phần vượt sức chứa tô đỏ (BR04.11). |
| | **Tài liệu** | |
| US14 | Là người dùng, tôi muốn quản lý tệp, link và ghi chú Page hỗ trợ Markdown, công thức toán KaTeX, bình luận gắn chữ và không bị mất bài khi sửa trùng. | Tab Documents phân loại bằng Category, tải `.md` thành Page (BR05.04); kiểm tra MIME thực bằng `finfo`, tối đa 100 MB (BR05.01). Page hỗ trợ KaTeX (`$x$`, `$$x$$`), Outline, ghim thành tab, bình luận gắn chữ có Resolve, kiểm soát xung đột bằng `pages.version` (409) và cảnh báo "X is editing this page" (BR05.02–BR05.05). Tab Embed nhúng YouTube, Figma, Google Docs, tldraw… (BR05.06). |
| | **Lập kế hoạch** | |
| US15 | Là người dùng, tôi muốn lập kế hoạch theo ngày ở Planner và xếp khối giờ tránh giờ bận, giờ nghỉ trưa trên Schedule. | Planner chia cột ngày với `Planned / Available` (đã trừ giờ nghỉ trưa, BR06.06) và 3 phần chưa có giờ / có giờ / hạn. Schedule (Day/Week/Month) cho kéo thả tạo, dời, giãn khối giờ (bước 15 phút), chặn khối kết thúc sau hạn (BR06.04), cảnh báo chồng giờ (BR06.03); việc có `planned_on` tự chảy vào giờ làm việc nhảy qua giờ nghỉ trưa (BR06.09). |
| US16 | Là người dùng, tôi muốn rà việc đầu ngày, theo dõi khối đang chạy ở góc màn hình và xử lý khối lỡ. | Popup Your day hiện một lần mỗi ngày gồm Today, Missed, Due soon (BR06.10). Thẻ dock góc dưới phải đếm ngược khối đang chạy và chuyển vàng khi còn ≤ 25% thời lượng (BR06.11). Hoàn thành sớm tự trả lại giờ chưa dùng (BR06.05); việc có khối lỡ gom vào From previous days để lên lại kế hoạch (BR06.07, BR06.08). |
| | **Chi phí (Time tracking, Budget, Timesheets)** | |
| US17 | Là thành viên dự án, tôi muốn ghi giờ đã làm hoặc bấm đồng hồ chạy nền cho công việc để đối chiếu Actual với Estimated. | Bật Time tracking theo dự án hoặc My tasks (BR07.01); ghi giờ 1 phút – 24 giờ/ngày (kèm Billable, Description) hoặc bấm đồng hồ chạy cả khi đóng trình duyệt, tự dừng ở 12 giờ và tách qua nửa đêm (BR07.02). |
| US18 | Là chủ dự án, tôi muốn đặt ngân sách (tiền hoặc giờ), đơn giá từng thành viên và nhận cảnh báo khi sắp vượt ngân sách. | Chỉ Chủ dự án thấy và đặt Budget (`cost` hoặc `time`), đơn giá theo người và lọc All / Billable / Non-billable (BR07.03); báo Inbox khi Actual đạt ngưỡng (mặc định 80%) và 100% (BR07.04). |
| US19 | Là thành viên và quản lý, tôi muốn điền timesheet tuần, nộp duyệt, duyệt/từ chối và xuất báo cáo CSV. | Trang Timesheets có tab My timesheet (prepopulate, Copy tasks, Clear, Export CSV) và Time review cho Chủ dự án hoặc người duyệt do quản trị viên chỉ định; luồng trạng thái Not submitted → In review → Approved / Rejected kèm khóa sửa giờ và nhắc Inbox hàng tuần (BR07.05). |
| | **Cuộc họp (AI Meetings)** | |
| US20 | Là người dùng, tôi muốn nhập bản chép lời Google Meet hoặc tự ghi âm cuộc họp để AI tự viết biên bản và gợi ý công việc. | Nhập tự động từ Google Meet API mỗi 10 phút (BR08.04) hoặc tự ghi âm WebM từng đoạn 30 giây trên trình duyệt có xác nhận thông báo ghi âm (BR08.05). Job nền gọi Gemini tạo biên bản (Page ẩn) và tối đa 30 gợi ý việc để duyệt Add / Add all / Dismiss (BR08.02, BR08.03, BR08.06). |
| US21 | Là thành viên Biên tập, tôi muốn lên lịch họp Google Meet cho dự án hoặc gắn cuộc họp sắp tới vào tab Meetings của dự án. | Schedule meeting tạo sự kiện trên lịch Google chính của người lên lịch kèm danh sách khách mời dự án và link Meet (BR08.11); Add to project gắn cuộc họp sẵn có; đồng bộ thay đổi từ Google mỗi 15 phút và tự gắn biên bản/ghi âm vào đúng dự án. |
| | **Tích hợp lịch, email và Google Drive** | |
| US22 | Là người dùng, tôi muốn đồng bộ nguồn lịch `.ics` hoặc Google Calendar (chiều vào và ghi hạn chiều ra), đồng thời đăng ký lịch kế hoạch qua iCal. | Thêm nguồn `.ics` (chống SSRF) hoặc lịch từ Google Calendar API (kể cả lịch Google Classroom), lọc tiêu đề, phân loại Event/Task để tự tạo việc (BR09.01–BR09.06, BR09.08). Bật Show my due dates để đồng bộ hạn một chiều lên lịch chính Google (BR09.07) và tạo link iCal bí mật cho khối giờ/`planned_on` (BR09.09). |
| US23 | Là người dùng, tôi muốn chuyển tiếp email vào My tasks hoặc dự án một cách an toàn và gắn tệp trực tiếp từ Google Drive. | Gửi/chuyển tiếp tới địa chỉ chung `x@…` hoặc `x+p{id}@…` (tự kiểm chữ ký DKIM RFC 6376, hỗ trợ tối đa 5 email phụ đã xác minh, gán người phụ trách qua To và collaborator qua Cc) hoặc địa chỉ có mã bí mật `{inbox_token}@…` (BR09.10, BR09.11). Nút Google Drive mở Google Picker gắn link tệp bằng quyền `drive.file` (BR09.12). |
| | **MCP Server cho trợ lý AI** | |
| US24 | Là người dùng, tôi muốn kết nối trợ lý AI (như Claude) với Kairo qua MCP để tra cứu, lên kế hoạch, tạo việc hàng loạt mà vẫn giữ nguyên phân quyền và hoàn tác được. | Kết nối OAuth 2.0 (Passport) tại `/mcp` (BR10.01); mọi tool giữ đúng quyền người dùng, giới hạn 120 lượt/phút (BR10.02, BR10.03); tạo/sửa theo lô có savepoint, thêm thành viên cần xác nhận 2 bước, xóa chỉ vào Trash, hoàn tác trong 10 phút và ngắt kết nối bất cứ lúc nào ở Settings › Integrations (BR10.04–BR10.11). |
| | **Thông báo và báo cáo** | |
| US25 | Là người dùng, tôi muốn cấu hình nhắc hạn, email buổi sáng, Do not disturb và xem Dashboard trực quan. | Cài đặt 4 mốc nhắc hạn, Your day, email gom 2 giờ, Weekly overdue, Browser notifications và lịch Do not disturb tách khỏi giờ làm việc (BR11.01, BR11.02). Tab Dashboard của My tasks và dự án tính số liệu tức thời (gồm khối Time, Budget khi bật), bấm số mở danh sách việc gốc (BR11.03). |
| | **Lịch sử, khôi phục và quản trị** | |
| US26 | Là thành viên dự án, tôi muốn hoàn tác nhanh (Undo), xem History/Activity, khôi phục từ Trash và xuất minh chứng đóng góp (Contribution). | Toast Undo (6 giây / Ctrl+Z), History của việc và page kèm Restore this value/version, panel Activity dự án, Trash giữ 30 ngày tự dọn mỗi ngày và bảng Contribution xuất PDF/CSV (BR12.01–BR12.08). |
| US27 | Là quản trị viên, tôi muốn cấp/khóa tài khoản, chỉ định người duyệt timesheet và kiểm tra nhật ký hệ thống không lộ nội dung riêng tư. | Tạo tài khoản chỉ cần tên + email (gửi thẳng mật khẩu 12 ký tự tự sinh, bắt đổi lần đầu), khóa tài khoản chấm dứt phiên và tích hợp (không tự khóa mình hay admin cuối), chỉ định người duyệt timesheet, xem Audit log chỉ siêu dữ liệu (BR13.01–BR13.04). |

### 2.1.5. Quy tắc nghiệp vụ

Toàn bộ **115 quy tắc nghiệp vụ** (`BR01.01`–`BR16.02`) được tổng hợp theo 16 phân hệ:

**Bảng 2.7. Tóm tắt 115 quy tắc nghiệp vụ theo 16 phân hệ**

| Mã | Quy tắc nghiệp vụ |
| --- | --- |
| | **01. Tài khoản và cài đặt** |
| BR01.01 | **Đăng ký bật tắt được:** `config('app.registration')` đọc `REGISTRATION`, mặc định `true` (bật tự đăng ký; có thể tắt bằng `REGISTRATION=false`). |
| BR01.02 | **Một hàm tạo tài khoản:** Đăng ký gọi `User::open()` (trong giao dịch); `User::created` tạo dữ liệu mặc định cùng thành hoặc cùng hỏng: field Section của My tasks với các section Rece.... |
| BR01.03 | **Mật khẩu:** Băm bằng cast `hashed`; độ dài theo `Password::defaults()` (tối thiểu 8). |
| BR01.04 | **Chống dò mật khẩu:** Sai email hoặc mật khẩu báo chung một câu (`auth.failed`); sai 5 lần theo cặp email + IP thì chặn tạm (`auth.throttle`, báo số giây). |
| BR01.05 | **Không lộ tài khoản ở Forgot password:** Mọi trường hợp (email không có tài khoản, bị giới hạn gửi) đều báo cùng câu "If that email has an account, a reset link is on its way." Riêng `POST /login/ch.... |
| BR01.06 | **Tài khoản không bị xóa:** Không có route xóa tài khoản; chỉ khóa (BR16.01). |
| BR01.07 | **Giờ làm việc:** Mỗi ngày làm một dòng `working_hours` (`weekday` 0 là Chủ nhật, duy nhất theo người); giờ theo bước 15 phút, kết thúc sau bắt đầu; ngày không có dòng là ngày.... |
| BR01.08 | **Múi giờ tự theo trình duyệt:** Không có ô Time zone; khi múi giờ của trình duyệt khác `users.timezone`, giao diện tự gửi `PATCH /settings/display`; tên cũ (`Asia/Saigon`) được đổi về tên c.... |
| BR01.09 | **Out of office:** Tối đa 20 khoảng ngày (`away_ranges`), ngày cuối không trước ngày đầu; lưu thì thay cả danh sách. |
| BR01.10 | **Theme lưu ở trình duyệt:** Light / Dark / System (mặc định System) lưu ở `localStorage` khóa `kairo.theme`, không lưu máy chủ; trang khách theo hệ điều hành. |
| | **02. Việc** |
| BR02.01 | **Việc mới ở `todo`:** Việc tự thêm nằm đúng nhóm đang thêm (BR04.03). |
| BR02.02 | **Hai trạng thái:** `todo`, `done` (CHECK `tasks_chk_3`). |
| BR02.03 | **Giao việc như Asana:** Đặt người khác làm người phụ trách (lúc tạo việc con, giao lại, ở panel, List, Board, Timeline): việc vẫn `todo`, vào section đầu, cuối My tasks của họ, lên.... |
| BR02.04 | **Collaborator như Asana:** (2026-12-01). |
| BR02.05 | **Ai thấy việc, chuyển việc:** Việc cá nhân chỉ người phụ trách (không có thì người tạo) thấy, hiện "Only me"; việc dự án mọi thành viên thấy, hiện "Project members"; việc con hiện "See pa.... |
| BR02.06 | **Ngày bắt đầu, hạn, lặp lại:** Giao diện trao đổi ngày dạng `''`, `YYYY-MM-DD`, `YYYY-MM-DDTHH:MM` theo múi giờ người dùng; `due_at` lưu UTC, hạn không có giờ lưu 23:59:59 giờ địa phương (.... |
| BR02.07 | **Mô tả lọc HTML:** Mọi đường ghi mô tả (panel, email, CSV, `.ics`, khôi phục) đi qua `Html::description`: HTML của editor lọc theo danh sách thẻ cho phép (bỏ script, thuộc tính.... |
| BR02.08 | **Field trên việc:** Chỉ đặt được field của dự án chứa việc, hoặc field cá nhân của chính mình trên việc mình phụ trách; giá trị đúng kiểu (`single_select`, `multi_select` theo o.... |
| BR02.09 | **Việc con một cấp:** Việc con cùng dự án với việc cha (không đổi dự án riêng), thấy được khi thấy việc cha. |
| BR02.10 | **Mốc:** `is_milestone` dùng được cho việc dự án lẫn việc cá nhân: Convert to › Milestone / Task, hoặc lựa chọn Milestone khi thêm. |
| BR02.11 | **Phụ thuộc xong mới bắt đầu:** `task_dependencies` chỉ kiểu FS: A "Blocked by" B là A chờ B xong. |
| BR02.12 | **Nhân bản:** Duplicate task chỉ cho việc cấp trên, cần quyền sửa nơi chứa: bản sao "(copy)" ở `todo`, chép mô tả, cờ mốc, ngày, ước tính, việc con (một cấp) và giá trị fi.... |
| | **03. Dự án** |
| BR03.01 | **Thành viên và Chủ dự án:** Mỗi dự án có đúng một Chủ dự án, chỉ lưu ở `project_members.role = owner` (cột sinh `owner_flag` + khóa duy nhất chặn hai chủ). |
| BR03.02 | **Lời mời:** Chỉ Chủ dự án của dự án chưa lưu trữ mời, với vai trò Biên tập, Bình luận hoặc Chỉ xem. |
| BR03.03 | **Cài đặt và trạng thái dự án:** Chủ dự án sửa tên (≤100, không rỗng), Due date của dự án, Work days (`all` hoặc `business`), Dependency date shifting (`none`, `maintain`, `consume`), màu (1.... |
| BR03.04 | **Dự án đã lưu trữ:** Chỉ đọc: xem được mọi view nhưng không thêm, sửa, hoàn thành, xóa việc; không bình luận, gửi, trả lời message; không Import CSV, Set status; không mời, đổi v.... |
| BR03.05 | **Xóa dự án:** Chỉ Chủ dự án xóa. |
| BR03.06 | **Cập nhật trạng thái (2026-11-30):** Bài gồm trạng thái, tiêu đề (trống thì `<dự án> - Nov 30`), nội dung (mẫu Summary, Next steps; mục để trống bỏ khi đăng). |
| BR03.07 | **Trang soạn bài cập nhật trạng thái (2026-11-30, như Asana):** Chọn trạng thái ở Draft an update (hoặc Update status) tạo bản nháp (`status_drafts`) và mở trang toàn màn hình `/status-drafts/{id}`; nháp tự lưu khi ngừng.... |
| BR03.08 | **Mẫu dự án:** Mẫu do người dùng tự lưu (`project_templates`), của riêng người lưu (chỉ người đó thấy, dùng, xóa), tối đa 50 mẫu mỗi người, tên ≤100, lưu lại cùng tên (khôn.... |
| BR03.09 | **Mẫu dự án có việc (2026-11-30, như Asana Save as template / Use template; thay quyết định 2026-11-05 mẫu không chép việc):** Hộp Save as template có ô **Include tasks** (mặc định bật): chép mọi việc chưa xong và việc con của chúng (việc đã xong, trong Trash, việc con của việc đã xo.... |
| BR03.10 | **Template gallery và các bước tạo dự án (2026-11-30, như Asana; thay hộp New project):** New project (Projects, + Create › Project) mở trang toàn màn hình `/projects/new`: thanh trên có Import, Blank project, ✕ (về trang trước); mục **Your templates** liệt kê các mẫu dự án đã lưu kèm xem trước cấu trúc và tùy chọn chép việc theo ngày bắt đầu mới. |
| BR03.11 | **Mẫu thuộc tính:** Mẫu field do người dùng tự lưu (`field_templates`): tên ≤100, kiểu field, option (≤100, kèm màu); của riêng người lưu, tối đa 50, trùng tên là cập nhật; khôn.... |
| | **04. View và tổ chức việc** |
| BR04.01 | **View (tab):** Mỗi tab là một dòng `views` thuộc My tasks của một người hoặc một dự án. |
| BR04.02 | **Custom order:** Mỗi việc có hai thứ tự: `tasks.position` trong dự án (chung, Biên tập trở lên đổi) và `tasks.my_position` trong My tasks của người phụ trách (riêng; việc cá.... |
| BR04.03 | **Section:** Section là option của field hệ thống Section (`fields.system_key = section`): mỗi người dùng một field cho My tasks (tạo khi đăng ký), mỗi dự án một field (t.... |
| BR04.04 | **Field:** Field thuộc đúng một chủ: một người dùng (field cá nhân, tạo ở My tasks) hoặc một dự án; tên không trùng trong cùng chủ (không phân biệt hoa thường), option.... |
| BR04.05 | **Tìm kiếm thanh trên:** Chỉ trả thứ người dùng được xem: việc theo `Task::visibleTo` (thành viên dự án, hoặc chủ việc cá nhân), dự án mình là thành viên, người là mình và người chun.... |
| BR04.06 | **Phím tắt:** Phím điều hướng và phím một chữ chỉ chạy khi không đang gõ (ô nhập, editor, danh sách @mention) và không có hộp thoại, menu, popover đang mở. |
| | **05. Tiến độ và nguồn lực** |
| BR05.01 | **Gantt:** Chỉ dự án, như Gantt của Asana: bảng trái (Name kèm người phụ trách, bấm để giao; Dates, Duration, Blocked by, Blocking; bấm chỗ trống của hàng mở panel) và.... |
| BR05.02 | **Tab Workload (2026-11-30, như Asana Workload; góp ý 3.2 đổi từ cột tuần sang lưới theo ngày):** Thêm bằng nút + (Other › Workload), một tab mỗi dự án, chỉ ở dự án; ai xem được dự án đều xem. |
| | **06. Lập kế hoạch cá nhân** |
| BR06.01 | **Hạn, ngày kế hoạch, khối giờ tách bạch:** Ba khái niệm không cái nào tự đổi cái nào: **hạn** (`due_at`), **ngày kế hoạch** (`planned_on`, DATE, ngày định làm, chưa có giờ) và **khối giờ** (BR06.02). |
| BR06.02 | **Khối giờ:** Khối giờ (`time_blocks`) có `end_at` sau `start_at` và thuộc người đang thao tác (`TimeBlockPolicy::manage`). |
| BR06.03 | **Chồng giờ chỉ cảnh báo:** Khối chồng sự kiện bận hoặc khối khác của mình thì cảnh báo, không chặn: viền đỏ trên lưới, huy hiệu "n overlaps" ở đầu Schedule, trường `warnings: ['overlap.... |
| BR06.04 | **Không xếp sau hạn:** Khối phải kết thúc không sau `due_at`: tạo, dời, giãn khối kết thúc sau hạn thì bị từ chối (422, khối về chỗ cũ, báo "… is due …: plan it to end before then".... |
| BR06.05 | **Hoàn thành trả lại giờ:** Việc chuyển sang `done` (`TaskService::complete`): khối chưa bắt đầu bị xóa; khối đang chạy bị cắt `end_at` về bây giờ làm tròn lên 15 phút (khối còn ít nhất.... |
| BR06.06 | **Planned / Available:** Mỗi cột ngày của Planner ghi "Planned: … / Available: …" (`dayLoad`, `planner-days.js`). |
| BR06.07 | **Khối lỡ:** Việc chưa `done` là **lỡ** khi mọi khối của nó đã kết thúc (`end_at` ≤ bây giờ); chỉ khối kết thúc muộn nhất được đánh dấu (`planOf`). |
| BR06.08 | **Khay Unscheduled:** Một danh sách dùng chung cho Planner và Schedule (`$store.planner.unscheduled`): việc mình phụ trách, chưa xong, không phải mốc, kể cả quá hạn, không có `pla.... |
| BR06.09 | **Việc có ngày kế hoạch tự chảy lên lưới:** Ở Schedule, việc có `planned_on` mà chưa có khối trong ngày đó hiện thành thẻ "planned" (không lưu) xếp nối nhau từ Work start (hôm nay thì từ bây giờ làm tr.... |
| BR06.10 | **Popup bắt đầu ngày:** Hiện một lần mỗi ngày theo múi giờ Profile, lần đầu mở một trang có khung app (`DayReviewService::claim`, ghi `users.day_review_on`; nhiều tab cùng lúc chỉ m.... |
| BR06.11 | **Thẻ việc đang làm:** (2026-11-30: từ thanh trên chuyển thành thẻ dưới góc phải như Asana, cạnh Draft message và đồng hồ BR07.02). |
| | **07. Thời gian và chi phí** |
| BR07.01 | **Ghi giờ:** - Chủ dự án bật **Time tracking** cho từng dự án (Project settings › Time & budget, mặc định tắt); nhanh hơn, như Asana: dòng **Time tracking** ở nút + thêm.... |
| BR07.02 | **Đồng hồ (timer):** - Mỗi người một đồng hồ, chạy trên một việc ghi giờ được (BR07.01). |
| BR07.03 | **Budget và đơn giá:** - **Chỉ Chủ dự án** thấy, sửa budget, đơn giá, chi phí; không vào Activity, History, trạng thái trang, MCP, mẫu dự án, CSV. |
| BR07.04 | **Cảnh báo budget:** Mỗi phút (`notifications:send`), dự án bật Time tracking và Budget, đã nhập số, chưa lưu trữ, chưa xóa: Actual đạt ngưỡng (mặc định 80%, đặt 1–99) rồi 100% t.... |
| BR07.05 | **Timesheet:** - Trang **Timesheets** (mục ở thanh bên của mọi người như Asana, ẩn được ở Settings › Navigation; chưa ghi giờ được ở đâu thì trang nói cách bật; ghi giờ đượ.... |
| | **08. Báo cáo** |
| BR08.01 | **Dashboard và Story points:** Dashboard không tùy chỉnh (không thêm bớt khối, không thanh công cụ, Options) nên chỉ dùng thuộc tính có sẵn (dự án, người phụ trách, hạn, trạng thái, sectio.... |
| BR08.02 | **Contribution:** Tính khi xem, trên toàn bộ thời gian dự án, cho mỗi thành viên hiện tại, người đã rời (Former member: đã bị gỡ hoặc có dòng nhật ký, bình luận mà không còn l.... |
| | **09. Trao đổi** |
| BR09.01 | **Bình luận và Messages:** Bình luận chỉ có trên việc dự án (và page dự án, xem `10-tai-lieu.md`); việc cá nhân không có. |
| | **10. Tài liệu** |
| BR10.01 | **Nơi chứa, loại tệp, quyền:** Tệp, link (`attachments`) thuộc đúng một nơi: một việc, một page, một dự án hoặc một người dùng (My files); page (`pages`) thuộc một dự án (`project_id`) hoặ.... |
| BR10.02 | **Không sửa đồng thời theo thời gian thực:** Khi mở page ở chế độ sửa, trình duyệt gửi `POST /pages/{id}/editing` ngay và mỗi 30 giây, gửi `stop` khi rời; máy chủ giữ dấu trong Cache (khóa `page.editing.... |
| BR10.03 | **Nội dung page:** Tiêu đề ≤ 255 ký tự; JSON nội dung ≤ 1 MB; `content_text` (chữ thuần để tìm kiếm, đoạn trích thẻ Documents) tự tính từ JSON, cắt còn 64 KB. |
| BR10.04 | **Markdown vào editor:** Dán chữ vào mọi editor (page, mô tả, bình luận): bản dán có `<p>` hoặc thẻ định dạng (trang web, Word, chính editor) giữ HTML; chỉ chữ thuần hoặc HTML của tr.... |
| BR10.05 | **Công thức toán:** Mọi editor vẽ LaTeX bằng KaTeX. |
| BR10.06 | **Tab Embed:** Chỉ ở dự án. |
| | **11. Cuộc họp** |
| BR11.01 | **Meeting thuộc ai:** Meeting cá nhân (`project_id` rỗng, chỉ người tạo thấy) hoặc gắn **một** dự án (mọi thành viên xem, theo vai trò như page; `MeetingPolicy`). |
| BR11.02 | **Biên bản là page ẩn:** Biên bản lưu bằng một Page (icon `video`) gắn `meetings.page_id`, ẩn khỏi Documents và `list_pages`; viết bằng ngôn ngữ chính của cuộc họp: đoạn tóm tắt, mục.... |
| BR11.03 | **Việc gợi ý:** Tối đa 30 gợi ý; AI chỉ gán người khi bản chép lời rõ ràng giao cho người đó **và** tên khớp danh sách người gán được (Chủ dự án, Biên tập của dự án; meeting.... |
| BR11.04 | **Lấy bản chép lời Meet:** Cần kết nối Google có quyền `meetings.space.readonly` (chỉ đọc bản chép lời `transcripts.entries`, không đọc video, Notes by Gemini). |
| BR11.05 | **Tự ghi âm:** Chỉ Chrome, Edge trên máy tính (`getDisplayMedia` + `MediaRecorder`, `audio/webm;codecs=opus`; không hỗ trợ thì ẩn nút): âm thanh tab họp trộn micro, cắt đoạ.... |
| BR11.06 | **Chép lời và viết biên bản:** Job `ProcessMeeting` chạy một lần sau commit (timeout 900 giây; `DB_QUEUE_RETRY_AFTER` mặc định 960). |
| BR11.07 | **Dọn bản ghi bỏ dở:** `meetings:close-stale` mỗi 5 phút: bản ghi 30 phút không có đoạn mới thì tự Kết thúc và viết biên bản; chưa ghi được đoạn nào sau 1 giờ thì xóa; meeting kẹt.... |
| BR11.08 | **Người dự và email:** Người dự lấy từ `attendees` (tên Meet hoặc khách mời của sự kiện lịch) và email của sự kiện lịch đi kèm (`calendar_events.attendee_emails`). |
| BR11.09 | **Upcoming:** Chỉ ở My tasks: sự kiện của nguồn lịch kiểu Event (nguồn Task đã thành việc), có độ dài, không cả ngày, chưa kết thúc, không ẩn, và là cuộc họp (`is_meeting`.... |
| BR11.10 | **Xóa meeting:** Hỏi xác nhận; bản chép lời, gợi ý và tệp âm thanh mất hẳn; biên bản xóa mềm vào Trash trong `AuditService::batch` (khôi phục thì thành page thường); việc đã.... |
| BR11.11 | **Cuộc họp của dự án (lên lịch, gắn vào):** Asana không có, Kairo tự thiết kế. |
| | **12. Thông báo** |
| BR12.01 | **Nhắc theo hạn:** Áp cho việc `todo` có `due_at` được giao cho người dùng, việc cá nhân hoặc ở dự án chưa lưu trữ. |
| BR12.02 | **Lúc gửi và các email gom:** - Lúc gửi theo **Do not disturb** của người nhận (Settings › Notifications, múi giờ của họ), không theo giờ làm việc: không gửi vào ngày nghỉ (`quiet_days`,.... |
| BR12.03 | **Inbox là hộp thông báo:** `inbox_notifications` không chứa việc chờ phân loại; không có thao tác nào ở Inbox đổi trạng thái việc. |
| | **13. Tích hợp và nhập xuất** |
| BR13.01 | **Sự kiện lịch chỉ đọc, khóa nhận diện:** Sự kiện của nguồn lịch là dữ liệu chỉ đọc. |
| BR13.02 | **Thêm nguồn, tần suất, bộ lọc:** Thêm nguồn từ một trong hai: **A link (.ics)** (chỉ `http`/`https`, tối đa 2048 ký tự; tải theo NFR04, tối đa 3 chuyển hướng, chỉ IPv4) hoặc **My Google calendar** qua Google OAuth, cấu hình tần suất đồng bộ và bộ lọc từ khóa. |
| BR13.03 | **Loại nguồn và sự kiện thành việc:** Một sự kiện thành tối đa một việc (`calendar_events.task_id` duy nhất). |
| BR13.04 | **Ẩn sự kiện:** Người dùng Hide từng sự kiện (menu sự kiện ở Planner, Schedule; nút mắt ở ngăn Calendars); chỉ ẩn đúng sự kiện đó, không ẩn cả chuỗi lặp. |
| BR13.05 | **Kết nối Google:** Mỗi người kết nối một tài khoản Google (`google_connections`, token mã hóa) dùng chung cho Meet, đọc lịch, ghi hạn. |
| BR13.06 | **Google Calendar chiều vào:** Nguồn đọc qua Calendar API có `calendar_sources.google_calendar_id` (`url` null); chọn từ danh sách lịch mình xem được (`calendarList`, quyền từ reader, lịch.... |
| BR13.07 | **Google Calendar chiều ra (Show my due dates in Google Calendar):** Bật thì Kairo ghi **Due** của việc `todo` mình phụ trách có hạn từ 7 ngày trước tới 90 ngày sau lên **lịch chính**; không ghi Planned. |
| BR13.08 | **Google Classroom:** Không gọi Classroom API. |
| BR13.09 | **Link iCal của lịch kế hoạch:** (2026-11-29; bản xuất hạn cũ bỏ 2026-11-27, hạn do BR13.07 ghi). |
| BR13.10 | **Email thành việc:** Một email tạo tối đa một việc cho mỗi người: cặp (`inbound_emails.user_id`, `message_id`) duy nhất. |
| BR13.11 | **Nhận ra người gửi, email phụ:** (2026-11-28, Email forwarding kiểu Asana). |
| BR13.12 | **Gắn tệp Google Drive:** (2026-11-29, như "Upload from Google Drive" của Asana). |
| BR13.13 | **Export CSV:** Rows = Current view thì xuất các việc khớp bộ lọc đang xem (kể cả bản nháp ở dự án), All tasks thì thêm mọi việc cấp trên còn lại của nơi đó (My tasks: việc.... |
| BR13.14 | **Import CSV:** Chỉ Biên tập trở lên, vào dự án chưa lưu trữ. |
| BR13.15 | **Import CSV mở rộng (2026-11-30):** Thêm đích Start date, Estimated time, Subtask of và mọi field của dự án mà người nhập sửa được (Field access; Story points, Assignee, Start date/Due date, Es.... |
| | **14. MCP (trợ lý AI)** |
| BR14.01 | **Chỉ OAuth:** Đăng nhập bằng OAuth 2 (Passport, guard `api`, chỉ authorization code; tắt device code). |
| BR14.02 | **Đúng quyền của người dùng:** Một mức quyền: agent là chính người dùng, mọi tool gọi Policy và Service có sẵn (không viết luật riêng); nhật ký ghi như người dùng tự làm, không có nhãn "qu.... |
| BR14.03 | **Giới hạn:** 120 lần gọi/phút cho mỗi cặp (người dùng, ứng dụng) (`throttle:mcp`). |
| BR14.04 | **Lô và savepoint:** `create_tasks`, `update_tasks` chạy cả lô trong một `AuditService::batch` (một `batch_id`), mỗi việc một savepoint: việc lỗi báo riêng lý do, việc khác vẫn ghi. |
| BR14.05 | **Xóa chỉ vào Trash:** Chỉ có `delete_task` (một việc, kèm việc con, bình luận) và `delete_page`, gắn `#[IsDestructive]` để ứng dụng hỏi trước mỗi lần; mô tả tool dặn chỉ xóa khi n.... |
| BR14.06 | **Undo qua MCP:** Tool `undo` nhận `batch_id` của lô người dùng tạo trong **10 phút** (`AuditService::MCP_UNDO_SECONDS`; web vẫn 60 giây). |
| BR14.07 | **Thêm thành viên xác nhận 2 bước:** `update_project` có `add_members` hoặc `member_roles` mà không kèm `confirm_token` thì không đổi gì, trả bản xem trước (ai được thêm hoặc mời, ai bị bỏ qua v.... |
| BR14.08 | **Page qua Markdown, bản mới thay bản cũ:** `get_page` trả Markdown (GFM: bảng, checklist; `$x$`, `$$x$$` cho toán), mất bình luận gắn chữ, cỡ ảnh, ô gộp, tô nổi. |
| BR14.09 | **Nội dung người viết là dữ liệu:** Instructions của server và mô tả tool đọc nội dung (mô tả, bình luận, message, page, bản chép lời) nhắc agent coi đó là dữ liệu, không phải lệnh. |
| BR14.10 | **Field cá nhân:** Tool trả và nhận field dự án hoặc field cá nhân của chính người dùng (BR04.04); lọc theo field không xem được báo "Field not found.". |
| BR14.11 | **Giờ trống và khối lượng:** Tính trong giờ làm việc theo thứ (Settings › Schedule; chưa đặt thì T2–T6 09:00–17:00 và báo rõ) trừ giờ nghỉ trưa (BR01.07), bỏ phần đã qua; ngày Out of off.... |
| | **15. Lịch sử và khôi phục** |
| BR15.01 | **Nhật ký thao tác:** `audit_logs` chỉ thêm, không sửa, không xóa (`AuditLog` ném lỗi khi `updating`, `deleting`; chỗ duy nhất được sửa là gộp 5 phút trong `AuditService`). |
| BR15.02 | **Xóa phải qua lô:** Mọi lần xóa model có `Auditable` phải chạy trong `AuditService::batch()`, không thì `LogicException` (lô là đơn vị Undo, Trash). |
| BR15.03 | **Import ghi dòng `imported`:** Module Import phải ghi một dòng `imported` của dự án bằng `AuditService::record()` **trong lô** của lần nhập (kèm `count`, `skipped`, `file`); `AuditService:.... |
| BR15.04 | **Hoàn tác và khôi phục:** **Undo** đảo ngược từng dòng của một lô, mới nhất trước: xóa mềm thì restore; xóa hẳn thì tạo lại đúng dòng từ `old_values`; sửa, hoàn thành, `moved` thì đặt.... |
| BR15.05 | **Toast Undo cho thao tác sửa:** Có toast Undo (Ctrl+Z khi con trỏ không ở ô nhập liệu): xóa; Import CSV; tick hoàn thành một hay nhiều việc (bỏ tick thì không); chuyển dự án (một hay nhiều.... |
| BR15.06 | **Một toast mỗi màn:** `<x-toast>` trong shell: `$dispatch('app-toast', { text, undo, done })`; toast có Undo giữ mặc định 10 giây (toast thường 2,6 giây; Settings › Display đặt đư.... |
| BR15.07 | **Trash:** Xóa mềm và vào Trash: việc, dự án, page, bình luận, message, cập nhật trạng thái dự án, tệp, link, nguồn lịch (`AuditService::TRASHABLE`). |
| | **16. Quản trị** |
| BR16.01 | **Khóa tài khoản:** Tài khoản không bị xóa, chỉ bị khóa (`users.is_locked`). |
| BR16.02 | **Nhật ký chỉ siêu dữ liệu:** Trang Audit log chỉ `select` id, người, hành động, loại, mã đối tượng, IP, thời điểm; `old_values`, `new_values`, `user_agent` không bao giờ đọc ra, nên tiêu.... |

## 2.2. Phân tích chức năng (Use Case và đặc tả chi tiết)

### 2.2.1. Sơ đồ Use Case tổng quát, sơ đồ Use Case chi tiết và danh sách 75 Use Case

Hệ thống hiện có **75 use case** phân vào **16 phân hệ** (gồm 1 sơ đồ tổng quát, 16 sơ đồ Use Case phân hệ, 75 sơ đồ Tuần tự và 75 sơ đồ Hoạt động). Cột "Vai trò dự án" ghi vai trò tối thiểu khi use case tác động lên dữ liệu dự án; với dữ liệu cá nhân, chủ sở hữu có toàn quyền.

**Bảng 2.8. Danh sách 75 use case theo 16 phân hệ**

| Phân hệ | Mã | Use case | Tác nhân |
| --- | --- | --- | --- |
| **01. Tài khoản và cài đặt** | UC01.01 | Đăng ký | Tác nhân: Khách |
|  | UC01.02 | Đăng nhập, đăng xuất, đặt lại mật khẩu | Tác nhân: Khách (đăng nhập, quên mật khẩu), Người dùng (đăng xuất) |
|  | UC01.03 | Cập nhật hồ sơ và cài đặt cá nhân | Tác nhân: Người dùng |
| **02. Việc** | UC02.01 | Thêm việc hoặc mốc | Tác nhân: Người dùng (việc cá nhân), Biên tập trở lên (việc dự án) |
|  | UC02.02 | Tạo nhanh từ + Create | Tác nhân: Người dùng |
|  | UC02.03 | Xem, sửa chi tiết việc | Tác nhân: Người dùng (việc cá nhân), Biên tập trở lên (sửa việc dự án), Chỉ xem (chỉ xem) |
|  | UC02.04 | Hoàn thành, mở lại việc | Tác nhân: Người dùng (việc cá nhân), Biên tập trở lên (việc dự án) |
|  | UC02.05 | Thêm, sửa việc con | Tác nhân: Người dùng (việc cá nhân), Biên tập trở lên (việc dự án) |
|  | UC02.06 | Nối, gỡ phụ thuộc giữa việc | Tác nhân: Biên tập trở lên |
|  | UC02.07 | Nhân bản việc | Tác nhân: Người dùng (việc cá nhân), Biên tập trở lên (việc dự án) |
|  | UC02.08 | Xóa việc | Tác nhân: Người dùng (việc cá nhân), Chủ dự án và Biên tập (mọi việc của dự án) |
| **03. Dự án** | UC03.01 | Tạo, sửa, lưu trữ, xóa dự án | Tác nhân: Người dùng (tạo, lưu mẫu); Chủ dự án (sửa, lưu trữ, xóa) |
|  | UC03.02 | Tìm, lọc, sắp xếp danh sách dự án; gắn sao | Tác nhân: Người dùng |
|  | UC03.03 | Mời, thu hồi lời mời, đổi vai trò, gỡ thành viên | Tác nhân: Chủ dự án |
|  | UC03.04 | Tham gia dự án qua lời mời | Tác nhân: Khách, Người dùng |
|  | UC03.05 | Rời dự án | Tác nhân: thành viên không phải Chủ dự án |
|  | UC03.06 | Chuyển Chủ dự án | Tác nhân: Chủ dự án, Quản trị viên |
|  | UC03.07 | Lưu và dùng mẫu thuộc tính | Tác nhân: Người dùng |
| **04. View và tổ chức việc** | UC04.01 | Xem việc qua view; tìm, lọc, sắp xếp, nhóm; kéo thả | Tác nhân: Người dùng (My tasks); Chỉ xem trở lên (xem view dự án); Biên tập trở lên (kéo thả, đổi thứ tự ở dự án) |
|  | UC04.02 | Quản lý tab view, Options, Save view | Tác nhân: Người dùng (My tasks); Biên tập trở lên (tab dự án); Chỉ xem (chỉ đổi tạm) |
|  | UC04.03 | Thêm, đổi tên, sắp xếp, ẩn và xóa section | Tác nhân: Người dùng (My tasks); Biên tập trở lên (dự án); Chỉ xem trở lên (ẩn tạm trong view) |
|  | UC04.04 | Thêm, sửa, xóa field; Field access | Tác nhân: Người dùng (field cá nhân); Biên tập trở lên (field dự án); Chủ dự án (Field access) |
|  | UC04.05 | Tìm kiếm trên thanh trên | Tác nhân: Người dùng |
|  | UC04.06 | Dùng phím tắt | Tác nhân: Người dùng |
| **05. Tiến độ và nguồn lực** | UC05.01 | Xem và điều chỉnh tiến độ trên Gantt | Tác nhân: Chỉ xem trở lên (xem, zoom, bật critical path, baseline; không lưu view); Biên tập trở lên (kéo thanh, nối phụ thuộc, đặt ngày, Save view) |
| **06. Lập kế hoạch cá nhân** | UC06.01 | Xem Planner và Schedule (Day, Week, Month) | Tác nhân: Người dùng |
|  | UC06.02 | Lên kế hoạch cho việc: đặt ngày kế hoạch, xếp vào khung giờ | Tác nhân: Người dùng |
|  | UC06.03 | Sửa, xóa khối giờ, xử lý khối lỡ | Tác nhân: Người dùng (chủ khối) |
|  | UC06.04 | Rà việc đầu ngày (popup Your day) | Tác nhân: Người dùng |
| **07. Thời gian và chi phí** | UC07.01 | Ghi giờ đã làm | Tác nhân: Chủ dự án, Editor |
|  | UC07.02 | Bấm giờ bằng đồng hồ | Tác nhân: Chủ dự án, Editor, người bật Time tracking của My tasks |
|  | UC07.03 | Đặt budget, đơn giá và theo dõi chi phí | Tác nhân: Chủ dự án |
|  | UC07.04 | Nộp và duyệt timesheet tuần | Tác nhân: Chủ dự án, Editor, người bật Time tracking của My tasks |
| **08. Báo cáo** | UC08.01 | Xem Dashboard của My tasks hoặc dự án | Tác nhân: Người dùng; Chỉ xem trở lên (Dashboard dự án) |
|  | UC08.02 | Xem bảng Contribution, xuất minh chứng đóng góp | Tác nhân: Chỉ xem trở lên |
| **09. Trao đổi** | UC09.01 | Bình luận trong việc | Tác nhân: Commenter trở lên (viết; Commenter không có nút ảnh, tệp); Chỉ xem (đọc) |
|  | UC09.02 | Gửi, trả lời, xóa message của dự án | Tác nhân: Biên tập trở lên (gửi, xóa); Commenter (chỉ trả lời); Chỉ xem (đọc) |
| **10. Tài liệu** | UC10.01 | Quản lý tệp và link | Tác nhân: Người dùng (My tasks, việc của mình); Biên tập trở lên (dự án); Chỉ xem chỉ xem, tải. Tiền điều kiện: xem được nơi chứa. |
|  | UC10.02 | Tạo, soạn, xóa page; ghim thành tab | Tác nhân: Người dùng (My tasks); Biên tập trở lên (dự án); Chỉ xem đọc. Tiền điều kiện: có quyền với nơi chứa page. |
| **11. Cuộc họp** | UC11.01 | Xem view Meetings | Tác nhân: Người dùng |
|  | UC11.02 | Lấy biên bản từ Google Meet | Tác nhân: Bộ lập lịch, Google (Meet API), Gemini |
|  | UC11.03 | Tự ghi âm cuộc họp (Record now) | Tác nhân: Người dùng |
|  | UC11.04 | Xem biên bản, duyệt việc gợi ý | Tác nhân: thành viên dự án của meeting (cá nhân: người tạo); sửa, duyệt: Biên tập trở lên |
|  | UC11.05 | Gắn meeting vào dự án, đưa về cá nhân | Tác nhân: Người dùng |
|  | UC11.06 | Xóa meeting | Tác nhân: người tạo, Chủ dự án |
|  | UC11.07 | Lên lịch họp cho dự án (Schedule meeting) | Tác nhân: Biên tập trở lên, Google Calendar |
|  | UC11.08 | Gắn cuộc họp sắp tới vào dự án (Add to project) | Tác nhân: Người dùng |
| **12. Thông báo** | UC12.01 | Cài đặt thông báo, gửi email thử | Tác nhân: Người dùng |
|  | UC12.02 | Gửi email nhắc theo hạn, email buổi sáng, email gom | Tác nhân: Bộ lập lịch (mỗi phút, `withoutOverlapping`) |
|  | UC12.03 | Xem Inbox (thông báo) | Tác nhân: Người dùng |
| **13. Tích hợp và nhập xuất** | UC13.01 | Thêm, sửa, xóa nguồn lịch | Tác nhân: Người dùng |
|  | UC13.02 | Đồng bộ nguồn lịch | Tác nhân: Bộ lập lịch (`calendars:sync` mỗi 5 phút, nguồn tới lượt theo BR13.02), Người dùng (Sync ở ngăn Calendars; Sync now, Sync all ở Settings › Integrations); phụ: Máy chủ nguồn `.ics`, Google Calendar API |
|  | UC13.03 | Chuyển sự kiện thành việc; ẩn, bỏ ẩn sự kiện | Tác nhân: Người dùng |
|  | UC13.04 | Kết nối, cấp thêm quyền, ngắt kết nối Google | Tác nhân: Người dùng; phụ: Google OAuth |
|  | UC13.05 | Chuyển nguồn link iCal Google sang Calendar API | Tác nhân: Người dùng |
|  | UC13.06 | Bật, tắt hiện hạn trên Google Calendar | Tác nhân: Người dùng; Bộ lập lịch (`calendar:push` mỗi giờ), hàng đợi (job `PushGoogleCalendar`) |
|  | UC13.07 | Đăng ký lịch kế hoạch vào ứng dụng lịch | Tác nhân: Người dùng; phụ: ứng dụng lịch (Google Calendar, Apple, Outlook) |
|  | UC13.08 | Nhận email thành việc | Tác nhân: Mailgun (Inbound Routes) |
|  | UC13.09 | Xem, sao chép, tạo lại địa chỉ nhận email | Tác nhân: Người dùng |
|  | UC13.10 | Gắn tệp Google Drive | Tác nhân: Người dùng; phụ: Google OAuth, Google Picker |
|  | UC13.11 | Xuất danh sách việc ra CSV | Tác nhân: Người dùng (My tasks); Chỉ xem trở lên (dự án) |
|  | UC13.12 | Nhập việc từ CSV vào dự án | Tác nhân: Biên tập trở lên |
| **14. MCP (trợ lý AI)** | UC14.01 | Kết nối ứng dụng AI với Kairo | Tác nhân: Người dùng, Ứng dụng MCP |
|  | UC14.02 | Agent đọc và ghi dữ liệu thay người dùng | Tác nhân: Ứng dụng MCP (thay Người dùng) |
|  | UC14.03 | Hoàn tác thao tác của agent | Tác nhân: Ứng dụng MCP |
|  | UC14.04 | Thêm thành viên, đổi vai trò qua agent | Tác nhân: Ứng dụng MCP (thay Chủ dự án) |
|  | UC14.05 | Cập nhật tài liệu bằng page mới | Tác nhân: Ứng dụng MCP |
|  | UC14.06 | Dùng prompt có sẵn | Tác nhân: Người dùng (slash command trong Claude) |
|  | UC14.07 | Ngắt kết nối ứng dụng | Tác nhân: Người dùng |
| **15. Lịch sử và khôi phục** | UC15.01 | Hoàn tác thao tác vừa làm (Undo) | Tác nhân: Người dùng (thao tác của mình); người nhập hoặc Chủ dự án (Undo import ở Activity) |
|  | UC15.02 | Xem lịch sử của việc, page; khôi phục giá trị cũ | Tác nhân: Chỉ xem trở lên (xem); Biên tập trở lên (khôi phục); chủ việc, page cá nhân |
|  | UC15.03 | Xem Activity của dự án | Tác nhân: Chỉ xem trở lên; Chủ dự án (Restore mục người khác xóa) |
|  | UC15.04 | Xem Trash, khôi phục mục đã xóa | Tác nhân: Người dùng (mục mình đã xóa); Bộ lập lịch (xóa hẳn) |
| **16. Quản trị** | UC16.01 | Quản lý, khóa, mở khóa tài khoản | Tác nhân: Quản trị viên |
|  | UC16.02 | Xem nhật ký thao tác | Tác nhân: Quản trị viên |

![Sơ đồ use case tổng quát](tai-nguyen/use-case/UC00_TongQuat.png)

*Hình 2.1. Sơ đồ use case tổng quát (16 phân hệ và 9 tác nhân)*

#### Sơ đồ Use Case chi tiết theo 16 phân hệ

![Sơ đồ Use Case phân hệ 01 – Tài khoản và cài đặt](tai-nguyen/use-case/UC01_TaiKhoan.png)

*Hình 2.2. Sơ đồ Use Case phân hệ 01 – Tài khoản và cài đặt*

![Sơ đồ Use Case phân hệ 02 – Việc](tai-nguyen/use-case/UC02_Viec.png)

*Hình 2.3. Sơ đồ Use Case phân hệ 02 – Việc*

![Sơ đồ Use Case phân hệ 03 – Dự án](tai-nguyen/use-case/UC03_DuAn.png)

*Hình 2.4. Sơ đồ Use Case phân hệ 03 – Dự án*

![Sơ đồ Use Case phân hệ 04 – View và tổ chức việc](tai-nguyen/use-case/UC04_ToChucViec.png)

*Hình 2.5. Sơ đồ Use Case phân hệ 04 – View và tổ chức việc*

![Sơ đồ Use Case phân hệ 05 – Tiến độ và nguồn lực](tai-nguyen/use-case/UC05_TienDo.png)

*Hình 2.6. Sơ đồ Use Case phân hệ 05 – Tiến độ và nguồn lực*

![Sơ đồ Use Case phân hệ 06 – Lập kế hoạch cá nhân](tai-nguyen/use-case/UC06_LapKeHoach.png)

*Hình 2.7. Sơ đồ Use Case phân hệ 06 – Lập kế hoạch cá nhân*

![Sơ đồ Use Case phân hệ 07 – Thời gian và chi phí](tai-nguyen/use-case/UC07_ThoiGianChiPhi.png)

*Hình 2.8. Sơ đồ Use Case phân hệ 07 – Thời gian và chi phí*

![Sơ đồ Use Case phân hệ 08 – Báo cáo](tai-nguyen/use-case/UC08_BaoCao.png)

*Hình 2.9. Sơ đồ Use Case phân hệ 08 – Báo cáo*

![Sơ đồ Use Case phân hệ 09 – Trao đổi](tai-nguyen/use-case/UC09_TraoDoi.png)

*Hình 2.10. Sơ đồ Use Case phân hệ 09 – Trao đổi*

![Sơ đồ Use Case phân hệ 10 – Tài liệu](tai-nguyen/use-case/UC10_TaiLieu.png)

*Hình 2.11. Sơ đồ Use Case phân hệ 10 – Tài liệu*

![Sơ đồ Use Case phân hệ 11 – Cuộc họp](tai-nguyen/use-case/UC11_CuocHop.png)

*Hình 2.12. Sơ đồ Use Case phân hệ 11 – Cuộc họp*

![Sơ đồ Use Case phân hệ 12 – Thông báo](tai-nguyen/use-case/UC12_ThongBao.png)

*Hình 2.13. Sơ đồ Use Case phân hệ 12 – Thông báo*

![Sơ đồ Use Case phân hệ 13 – Tích hợp và nhập xuất](tai-nguyen/use-case/UC13_TichHop.png)

*Hình 2.14. Sơ đồ Use Case phân hệ 13 – Tích hợp và nhập xuất*

![Sơ đồ Use Case phân hệ 14 – MCP (trợ lý AI)](tai-nguyen/use-case/UC14_MCP.png)

*Hình 2.15. Sơ đồ Use Case phân hệ 14 – MCP (trợ lý AI)*

![Sơ đồ Use Case phân hệ 15 – Lịch sử và khôi phục](tai-nguyen/use-case/UC15_LichSu.png)

*Hình 2.16. Sơ đồ Use Case phân hệ 15 – Lịch sử và khôi phục*

![Sơ đồ Use Case phân hệ 16 – Quản trị](tai-nguyen/use-case/UC16_QuanTri.png)

*Hình 2.17. Sơ đồ Use Case phân hệ 16 – Quản trị*

*Ghi chú: Bản gốc độ phân giải cao của toàn bộ sơ đồ phân tích và thiết kế được lưu trữ tại [Thư mục Google Drive bàn giao](https://drive.google.com/drive/folders/1l08Q_Cl5eivPbFefrzEm6cJbb9WoYx6p?usp=sharing).*

### 2.2.2. Đặc tả Use Case và sơ đồ hoạt động (Activity Diagram)

Toàn bộ **75 use case** của 16 phân hệ được đặc tả đầy đủ theo chuẩn bảng 8 thành phần (Tên Use-case, Mô tả, Tác nhân, Tiền điều kiện, Hậu điều kiện, Luồng sự kiện chính, Luồng sự kiện phụ, Luồng sự kiện lỗi):

#### Phân hệ 01. Tài khoản và cài đặt

##### UC01.01. Đăng ký

**Bảng 2.9. Đặc tả Use-case UC01.01 — Đăng ký**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC01.01 — Đăng ký** |
| **Mô tả** | Cho phép khách thực hiện chức năng đăng ký. Thực hiện tại màn hình: Log in, Sign up. Quy tắc liên quan: BR01.01, -2, -4; FR01; NFR01. |
| **Tác nhân** | - Khách |
| **Tiền điều kiện** | - Chưa đăng nhập.<br>- Bật đăng ký (BR01.01). |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Khách mở Log in, nhập email, bấm Continue.<br>2. Hệ thống gọi `POST /login/check`; email chưa có tài khoản thì chuyển sang Sign up kèm email đó.<br>3. Khách nhập tên và mật khẩu.<br>4. Hệ thống kiểm tra (đủ trường, email đúng định dạng và chưa dùng, mật khẩu đủ dài), tạo tài khoản kèm dữ liệu mặc định (BR01.02).<br>5. Hệ thống đăng nhập luôn và mở My tasks. |
| **Luồng sự kiện phụ** | 1a. Khách mở thẳng Sign up thì nhập email ở đó; email đã có tài khoản thì chuyển sang Log in.<br>5a. Đến từ link mời: quay lại trang lời mời (`redirect()->intended`). |
| **Luồng sự kiện lỗi** | 4a. Email đã đăng ký: "This email is already registered. Sign in instead?".<br>4b. Thiếu trường, mật khẩu ngắn: lỗi theo trường, giữ dữ liệu đã nhập trừ mật khẩu.<br>1b. Tắt đăng ký: `/register` trả 404. |

![Sơ đồ hoạt động UC01.01 – Đăng ký](tai-nguyen/hoat-dong/UC01.01_Dang_ky.png)

*Hình 2.18. Sơ đồ hoạt động UC01.01 – Đăng ký*

##### UC01.02. Đăng nhập, đăng xuất, đặt lại mật khẩu

**Bảng 2.10. Đặc tả Use-case UC01.02 — Đăng nhập, đăng xuất, đặt lại mật khẩu**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC01.02 — Đăng nhập, đăng xuất, đặt lại mật khẩu** |
| **Mô tả** | Cho phép khách thực hiện chức năng đăng nhập, đăng xuất, đặt lại mật khẩu. Thực hiện tại màn hình: Log in, Forgot password, Reset password, menu avatar. Quy tắc liên quan: BR01.04, BR01.05, BR01.06; BR16.01; FR01; NFR01. |
| **Tác nhân** | - Khách (đăng nhập, quên mật khẩu)<br>- Người dùng (đăng xuất) |
| **Tiền điều kiện** | - Có tài khoản. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | **Luồng chính (đăng nhập):**<br>1. Khách nhập email, Continue (bật đăng ký thì hệ thống kiểm email có tài khoản chưa).<br>2. Bước 2: email khóa lại (bút chì để sửa), nhập mật khẩu, tùy chọn Remember me, Log in (một `POST /login`).<br>3. Hệ thống đối chiếu mật khẩu, kiểm tài khoản không bị khóa, tạo lại session.<br>4. Mở trang Khách định vào, mặc định My tasks.<br>**Luồng chính (đăng xuất):**<br>1. Người dùng chọn Log out ở menu avatar.<br>2. Hệ thống hủy session, tạo lại CSRF token, về `/` (khách bị chuyển sang Log in). |
| **Luồng sự kiện phụ** | 1a. Quên mật khẩu (`Can't log in?`): nhập email, hệ thống gửi link đặt lại có hạn dùng và luôn báo cùng một câu (BR01.05); mở link, nhập mật khẩu mới hai lần thì về Log in.<br>4a. Settings › Account › Log out other sessions: nhập mật khẩu, trình duyệt này vẫn đăng nhập. |
| **Luồng sự kiện lỗi** | 3b. Sai email hoặc mật khẩu: báo chung, trang mở lại ở bước mật khẩu.<br>3c. Sai 5 lần: chặn tạm.<br>3d. Tài khoản bị khóa: từ chối; session đang mở bị đăng xuất ở request kế tiếp (`EnsureAccountActive`, BR16.01). |

![Sơ đồ hoạt động UC01.02 – Đăng nhập, đăng xuất, đặt lại mật khẩu](tai-nguyen/hoat-dong/UC01.02_Dang_nhap_xuat_mat_khau.png)

*Hình 2.19. Sơ đồ hoạt động UC01.02 – Đăng nhập, đăng xuất, đặt lại mật khẩu*

##### UC01.03. Cập nhật hồ sơ và cài đặt cá nhân

**Bảng 2.11. Đặc tả Use-case UC01.03 — Cập nhật hồ sơ và cài đặt cá nhân**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC01.03 — Cập nhật hồ sơ và cài đặt cá nhân** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng cập nhật hồ sơ và cài đặt cá nhân. Thực hiện tại màn hình: Settings (Profile, Account, Display, Schedule, Navigation), Set out of office, hộp con Change password, Log out other sessions. Quy tắc liên quan: BR01.03, -8, -9, -10, -11; BR06.06, BR12.02; FR02; US23. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đã đăng nhập. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng mở Settings (hộp nổi trên trang đang xem; link cũ `/profile`, `/settings/*` chuyển về My tasks kèm `?settings=<mục>`).<br>2. Chọn mục: Profile (lưới 2 cột như Asana: Your full name, Email mờ chỉ xem, About me tối đa 500 ký tự, Out of office; không nút Save, rời ô là lưu), Account (Manage emails: email đăng nhập và email phụ BR13.11; dòng Password › Change password và Security › Log out other sessions mở hộp con: `Auth::logoutOtherDevices`, có tác dụng nhờ `AuthenticateSession` trong nhóm `web`), Display (Theme, ngày đầu tuần, thời gian toast 5/10/20 giây, compact, số dòng), Schedule (giờ làm việc, lưu ngay khi đổi; link iCal của lịch kế hoạch UC13.07), Navigation (ẩn hiện, đổi thứ tự Inbox, My tasks, Planner, Schedule, Projects, Timesheets ở thanh bên; tắt Schedule thì nút Today's schedule ở thanh trên cũng ẩn; mục ẩn biến mất hẳn, không có More, vẫn mở được bằng URL, phím tắt, tìm kiếm). Thứ tự mục: Profile, Notifications, Email forwarding, Account, Display, Schedule, Navigation, Integrations (gồm ứng dụng đã cho phép, Google, Calendars; `?settings=apps` cũ mở Integrations).<br>3. Hệ thống lưu ngay ở mục đó; hộp vẫn mở, báo toast. |
| **Luồng sự kiện phụ** | 2a. Schedule: bật tắt ngày làm bằng nút Mon…Sun, đặt Work Day Start, Work Day End (giao diện dùng một khung giờ chung cho mọi ngày làm), công tắc Lunch break kèm Lunch Break Start, End (mặc định 12:00–13:00); ô giờ là danh sách 24 giờ bước 15 phút, không dùng ô giờ của trình duyệt (hiện SA/CH theo ngôn ngữ máy); hệ thống hiện số giờ mỗi ngày và tổng mỗi tuần ngay khi đổi.<br>2b. Set out of office ở menu avatar: thêm, xóa khoảng ngày nghỉ, chọn "Pause notifications while I'm away" (BR01.09). |
| **Luồng sự kiện lỗi** | 3a. Email đã có người dùng: lỗi ở ô Email.<br>3b. Giờ kết thúc không sau giờ bắt đầu hoặc lệch bước 15 phút: "End must be after start" / "Use 15-minute steps.", nút Save tắt khi khung giờ rỗng.<br>3c. Mật khẩu hiện tại sai: "The current password is incorrect.", không đổi gì.<br>3d. Ngày cuối trước ngày đầu ở Out of office: báo lỗi. |

![Sơ đồ hoạt động UC01.03 – Cập nhật hồ sơ và cài đặt cá nhân](tai-nguyen/hoat-dong/UC01.03_Cap_nhat_ho_so_cai_dat.png)

*Hình 2.20. Sơ đồ hoạt động UC01.03 – Cập nhật hồ sơ và cài đặt cá nhân*

#### Phân hệ 02. Việc

##### UC02.01. Thêm việc hoặc mốc

**Bảng 2.12. Đặc tả Use-case UC02.01 — Thêm việc hoặc mốc**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC02.01 — Thêm việc hoặc mốc** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng thêm việc hoặc mốc. Thực hiện tại màn hình: My tasks, Chi tiết dự án, Calendar. Quy tắc liên quan: BR02.01, BR02.10, BR04.03; FR03, FR07; US01, US03. |
| **Tác nhân** | - Người dùng (việc cá nhân)<br>- Biên tập trở lên (việc dự án) |
| **Tiền điều kiện** | - Dự án chưa lưu trữ. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Bấm Add task ở đầu My tasks hoặc trang dự án (nhóm đầu), hoặc dòng Add task trong một nhóm.<br>2. Gõ tiêu đề, Enter; ở List, Board, Timeline ô nhập ở lại dưới việc vừa tạo để thêm liên tục.<br>3. Hệ thống tạo việc `todo` theo BR02.01, nhận section hoặc giá trị field của nhóm (BR04.03).<br>4. Hạn, người phụ trách, field, mô tả sửa sau ở panel (UC02.03). |
| **Luồng sự kiện phụ** | 1a. Menu của nút Add task › Milestone: tạo mốc ở nhóm đầu, mở panel để đặt hạn (BR02.10).<br>1b. Add task trong một ngày của Calendar: hạn là ngày đó.<br>1c. + Create › Task (UC02.02). |
| **Luồng sự kiện lỗi** | 3a. Tiêu đề rỗng hoặc quá 255 ký tự: lỗi tại ô, không tạo.<br>3b. Chỉ xem hoặc dự án đã lưu trữ: không có Add task; gọi thẳng thì 403. |

![Sơ đồ hoạt động UC02.01 – Thêm việc hoặc mốc](tai-nguyen/hoat-dong/UC02.01_Them_viec_hoac_moc.png)

*Hình 2.21. Sơ đồ hoạt động UC02.01 – Thêm việc hoặc mốc*

##### UC02.02. Tạo nhanh từ + Create

**Bảng 2.13. Đặc tả Use-case UC02.02 — Tạo nhanh từ + Create**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC02.02 — Tạo nhanh từ + Create** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng tạo nhanh từ + Create. Thực hiện tại màn hình: thanh trên. Quy tắc liên quan: BR02.01, BR02.03; FR03. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đã đăng nhập. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Bấm + Create ở thanh trên.<br>2. Chọn Task: hộp New task gồm Title, Description (tùy chọn, tự chuyển đường dẫn thành link bấm được qua BR02.07), Due, Project (My tasks (Only me) hoặc dự án chưa lưu trữ mình là Chủ, Biên tập), Assignee (khi chọn dự án; chỉ Chủ, Biên tập), Milestone.<br>3. Create task: hệ thống tạo việc (BR02.01) rồi giao người bằng một `PATCH` sau; toast có link tới việc. |
| **Luồng sự kiện phụ** | 2a. Project: sang `/projects?new=1`.<br>2b. Page: chọn My tasks hoặc dự án mình Biên tập trở lên.<br>2c. Message (khi có dự án mình Biên tập trở lên): khung soạn nổi góc dưới phải.<br>2d. Calendar link (.ics): `/calendar-sources?add=1`.<br>2e. Invite (khi có dự án mình là Chủ): chọn dự án, mở hộp Share.<br>2f. Create follow-up task (từ menu chuột phải một việc): mở chính hộp Task này với tiêu đề hộp `Create follow-up task`, điền sẵn `Title = Follow up on "<tên việc>"`, `Project = My tasks (Only me)` (đổi sang dự án được), `Description = link tới việc gốc`; tạo xong đồng bộ ngay danh sách việc đang mở nếu khớp nơi chứa. |
| **Luồng sự kiện lỗi** | 3a. Tạo được nhưng giao lỗi: toast ghi "(not assigned: …)". |

![Sơ đồ hoạt động UC02.02 – Tạo nhanh từ + Create](tai-nguyen/hoat-dong/UC02.02_Tao_nhanh_tu_Create.png)

*Hình 2.22. Sơ đồ hoạt động UC02.02 – Tạo nhanh từ + Create*

##### UC02.03. Xem, sửa chi tiết việc

**Bảng 2.14. Đặc tả Use-case UC02.03 — Xem, sửa chi tiết việc**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC02.03 — Xem, sửa chi tiết việc** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng xem, sửa chi tiết việc. Thực hiện tại màn hình: Chi tiết việc (panel). Quy tắc liên quan: BR02.03, BR02.05, BR02.06, BR02.10, BR04.04, BR02.07, -2; các lần sửa liên tiếp trong 5 phút gộp một dòng History (BR15.01); FR04, FR07, FR16; US03, US05, US06. |
| **Tác nhân** | - Người dùng (việc cá nhân)<br>- Biên tập trở lên (sửa việc dự án)<br>- Chỉ xem (chỉ xem) |
| **Tiền điều kiện** | - Thấy được việc (BR02.05). |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Bấm chỗ trống của dòng (hoặc `?task=<id>` trên URL): panel mở bên phải, không rời trang.<br>2. Sửa tiêu đề, mô tả, Due date (một bộ chọn cho ngày bắt đầu, giờ bắt đầu, hạn, giờ hạn, Repeats), người phụ trách, dự án (dòng Projects mở menu đổi dự án / Only me), section, giá trị field.<br>3. Hệ thống tự lưu từng thay đổi (`PATCH /tasks/{task}`); mọi view đang mở dùng chung dữ liệu nên thấy ngay. |
| **Luồng sự kiện phụ** | 2a. Sửa nhanh tên, hạn, dự án, giá trị field ngay trong ô của dòng.<br>2b. Giao người khác: theo BR02.03.<br>2c. Đổi dự án, về Only me: theo BR02.05, toast "Moved to …<br>- Undo".<br>2d. Đổi hạn: ngày bắt đầu tự bỏ khi vô nghĩa (BR02.06), mốc nhắc tính lại (BR12.01), việc chờ dời theo cài đặt dự án (BR02.11) và toast có Undo.<br>2e. Menu "…" › Convert to › Task / Milestone (BR02.10) / Subtask (UC02.05).<br>2f. Bộ chọn ngày áp dụng ngay: `+ Start date`, giờ mỗi 30 phút, gõ `DD/MM/YY`, Repeats ở chân (kiểu, On these days, tô lần lặp tới), Clear; Milestone chỉ có Due date, Due time.<br>2g. Description: bấm vào ô hiện thanh công cụ của editor Page (), rời ô là lưu (BR02.07).<br>2h. Estimate, Planned (của người phụ trách; chỉ hiện khi đã có giá trị): xem.<br>2i. Hạn hiện Yesterday, Today, Tomorrow; quá hạn đỏ, hôm nay và ngày mai xanh lá.<br>2j. Full màn: Wide / Narrow / Description view; tab All activity.<br>2k. Menu "…" còn có Add subtask, Attach files, Copy task link, Print, Duplicate task (UC02.07), Delete task (UC02.08). |
| **Luồng sự kiện lỗi** | 3a. Vi phạm BR02.03, BR02.05–BR02.06, BR02.09–BR02.10, BR02.08: 422, panel hiện lỗi tại trường, giữ giá trị cũ.<br>3b. Chỉ xem: các ô chỉ đọc; gọi thẳng thì 403. |

![Sơ đồ hoạt động UC02.03 – Xem, sửa chi tiết việc](tai-nguyen/hoat-dong/UC02.03_Xem_sua_chi_tiet_viec.png)

*Hình 2.23. Sơ đồ hoạt động UC02.03 – Xem, sửa chi tiết việc*

##### UC02.04. Hoàn thành, mở lại việc

**Bảng 2.15. Đặc tả Use-case UC02.04 — Hoàn thành, mở lại việc**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC02.04 — Hoàn thành, mở lại việc** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng hoàn thành, mở lại việc. Thực hiện tại màn hình: My tasks, Chi tiết dự án, Chi tiết việc, thanh trên, Schedule. Quy tắc liên quan: BR02.02, BR02.06, BR02.11, BR06.05, BR12.01; FR05; US06, US24. |
| **Tác nhân** | - Người dùng (việc cá nhân)<br>- Biên tập trở lên (việc dự án) |
| **Tiền điều kiện** | - Có quyền sửa việc. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | **Luồng chính (hoàn thành):**<br>1. Bấm vòng tròn ở dòng, Mark complete trong panel hoặc trên thanh việc đang làm.<br>2. Hệ thống đổi `todo` → `done`, ghi `completed_at` (BR02.02).<br>3. Trả lại giờ (BR06.05): xóa khối chưa bắt đầu, cắt khối đang chạy về bây giờ (làm tròn lên 15 phút); hủy mốc nhắc còn lại (BR12.01); báo việc hết bị chặn (BR02.11).<br>4. Toast Undo trả lại cả lô ().<br>**Luồng chính (mở lại):**<br>1. Bấm lại vòng tròn của việc đã xong.<br>2. Hệ thống đổi về `todo`, xóa `completed_at`; không khôi phục khối giờ đã xóa hay đã cắt. |
| **Luồng sự kiện phụ** | 1a. Việc đang bị chặn vẫn hoàn thành được, không hỏi lại.<br>1b. Hoàn thành từ menu của khối lỡ trên Schedule (UC06.03).<br>2a. Việc lặp: sinh lần kế tiếp (BR02.06), `PATCH /tasks/{task}/status` trả kèm `next`. |
| **Luồng sự kiện lỗi** | 2b. Việc không ở trạng thái phù hợp: 422. |

![Sơ đồ hoạt động UC02.04 – Hoàn thành, mở lại việc](tai-nguyen/hoat-dong/UC02.04_Hoan_thanh_mo_lai_viec.png)

*Hình 2.24. Sơ đồ hoạt động UC02.04 – Hoàn thành, mở lại việc*

##### UC02.05. Thêm, sửa việc con

**Bảng 2.16. Đặc tả Use-case UC02.05 — Thêm, sửa việc con**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC02.05 — Thêm, sửa việc con** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng thêm, sửa việc con. Thực hiện tại màn hình: Chi tiết việc, My tasks (List), Chi tiết dự án (List, Board, Timeline). Quy tắc liên quan: BR02.03, BR02.09; FR06; US02. |
| **Tác nhân** | - Người dùng (việc cá nhân)<br>- Biên tập trở lên (việc dự án) |
| **Tiền điều kiện** | - Việc cha là việc cấp trên.<br>- Có quyền sửa việc cha. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Bấm Add subtask trong panel, hoặc mở mũi tên của dòng ở List, Timeline rồi bấm Add subtask.<br>2. Gõ tên, tùy chọn hạn và người phụ trách.<br>3. Hệ thống kiểm tra, lưu việc con cuối danh sách (BR02.09, BR02.03).<br>4. Dòng việc cha hiện số việc con đã xong trên tổng. |
| **Luồng sự kiện phụ** | 2a. List, Timeline: việc con là hàng đủ cột (); bấm đúng chữ tên thì sửa tại chỗ, chỗ khác hoặc › mở panel; kéo thả, Move up/down đổi thứ tự.<br>1b. Board: chân thẻ có số việc con, bấm mở danh sách trên thẻ (sửa tên, hạn, `+ Add subtask`).<br>1c. Biến việc có sẵn thành việc con: menu "…" › Convert to › Subtask mở thanh "Find a task" dưới thanh đầu panel (gợi ý việc cấp trên cùng nơi, gõ từ 2 ký tự thì tìm qua `/search`); hoặc ở List, bảng trái Timeline thả một dòng vào nửa giữa dòng khác (1/4 trên/dưới là đổi thứ tự). Toast có Undo.<br>1d. Việc cha ở dự án khác (hoặc Only me): thanh hỏi một dòng "It goes to … with …" (Back / Move and convert).<br>1e. Bỏ làm việc con: menu "…" › Remove as subtask (hoặc Convert to › Task), hoặc kéo dòng việc con ra thả giữa các việc (việc thành việc thường ở chỗ thả). |
| **Luồng sự kiện lỗi** | 1a. Việc cha đã là việc con: không có Add subtask; gọi thẳng thì 422.<br>1f. Vi phạm BR02.09, BR02.05 khi đổi việc cha: 422, không đổi gì.<br>3a. Người phụ trách không hợp lệ (BR02.03): 422. |

![Sơ đồ hoạt động UC02.05 – Thêm, sửa việc con](tai-nguyen/hoat-dong/UC02.05_Them_sua_viec_con.png)

*Hình 2.25. Sơ đồ hoạt động UC02.05 – Thêm, sửa việc con*

##### UC02.06. Nối, gỡ phụ thuộc giữa việc

**Bảng 2.17. Đặc tả Use-case UC02.06 — Nối, gỡ phụ thuộc giữa việc**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC02.06 — Nối, gỡ phụ thuộc giữa việc** |
| **Mô tả** | Cho phép biên tập trở lên thực hiện chức năng nối, gỡ phụ thuộc giữa việc. Thực hiện tại màn hình: Chi tiết việc, Timeline. Quy tắc liên quan: BR02.11; FR07, FR14; US03, US12. |
| **Tác nhân** | - Biên tập trở lên |
| **Tiền điều kiện** | - Hai việc cùng một dự án chưa lưu trữ. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Mở panel việc A, dòng Dependencies › Add dependencies.<br>2. Hệ thống liệt kê việc cùng dự án, bỏ A, việc đã nối và việc gây vòng.<br>3. Chọn B làm Blocked by (hoặc Blocking).<br>4. Hệ thống kiểm lại ở máy chủ và lưu (`POST /tasks/{task}/dependencies`, BR02.11).<br>5. A hiện đồng hồ cát khi B chưa xong; xung đột ngày thì tô đỏ. |
| **Luồng sự kiện phụ** | 1a. Timeline: kéo chấm sau thanh của B thả lên thanh của A.<br>1b. Gỡ: bấm "x" ở dòng Blocked by / Blocking trong panel, hoặc bấm mũi tên trên Timeline.<br>1c. Timeline: ô Blocked by / Blocking mở hộp gồm việc đang nối (✕ để gỡ), ô tìm và việc nối được.<br>1d. Chọn nhiều việc trên Timeline (Ctrl/Cmd+click) › Create dependencies: nối theo thứ tự hàng, việc dưới chờ việc trên; cặp không hợp lệ thì bỏ qua và báo lý do. |
| **Luồng sự kiện lỗi** | 4a. Khác dự án ("Only tasks in the same project can depend on each other."), tự nối, trùng ("These tasks are already linked."), vòng ("This would create a loop of tasks waiting for each other."): 422, không lưu. |

![Sơ đồ hoạt động UC02.06 – Nối, gỡ phụ thuộc giữa việc](tai-nguyen/hoat-dong/UC02.06_Noi_go_phu_thuoc.png)

*Hình 2.26. Sơ đồ hoạt động UC02.06 – Nối, gỡ phụ thuộc giữa việc*

##### UC02.07. Nhân bản việc

**Bảng 2.18. Đặc tả Use-case UC02.07 — Nhân bản việc**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC02.07 — Nhân bản việc** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng nhân bản việc. Thực hiện tại màn hình: Chi tiết việc. Quy tắc liên quan: BR02.12. |
| **Tác nhân** | - Người dùng (việc cá nhân)<br>- Biên tập trở lên (việc dự án) |
| **Tiền điều kiện** | - Việc cấp trên. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Menu "…" của panel › Duplicate task.<br>2. Hệ thống tạo bản sao theo BR02.12 (`POST /tasks/{task}/duplicate`), đặt cuối danh sách.<br>3. Panel chuyển sang bản sao. |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | 1a. Việc con: không có mục này; gọi thẳng thì 422 "Only top-level tasks can be duplicated." 1b. Không sửa được dự án chứa việc: 403. |

![Sơ đồ hoạt động UC02.07 – Nhân bản việc](tai-nguyen/hoat-dong/UC02.07_Nhan_ban_viec.png)

*Hình 2.27. Sơ đồ hoạt động UC02.07 – Nhân bản việc*

##### UC02.08. Xóa việc

**Bảng 2.19. Đặc tả Use-case UC02.08 — Xóa việc**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC02.08 — Xóa việc** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng xóa việc. Thực hiện tại màn hình: Chi tiết việc, My tasks, Chi tiết dự án. Quy tắc liên quan: BR02.11, BR03.05, BR13.03, BR15.07; FR04, FR39, FR42; US04, US32. |
| **Tác nhân** | - Người dùng (việc cá nhân)<br>- Chủ dự án và Biên tập (mọi việc của dự án) |
| **Tiền điều kiện** | - Có quyền sửa việc (`TaskPolicy::delete` = `update`). |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Chọn Delete task ở menu "…" của panel hoặc của dòng (không hỏi lại).<br>2. Hệ thống xóa mềm việc cùng việc con, bình luận, tệp trong một lô (BR15.07); giữ liên kết phụ thuộc (BR02.11); khối giờ của việc không còn hiện.<br>3. Toast "Task 'X' deleted · Undo". |
| **Luồng sự kiện phụ** | 3a. Bấm Undo khi toast còn hiện: việc và cả lô trở lại (UC15.01).<br>3b. Phát hiện muộn: khôi phục từ Trash trong 30 ngày (UC15.04); Chủ dự án Restore việc người khác xóa ở dòng "deleted the task" của Activity (BR15.07). |
| **Luồng sự kiện lỗi** | 1a. Chỉ xem hoặc dự án đã lưu trữ: không có Delete task; gọi thẳng thì 403. |

![Sơ đồ hoạt động UC02.08 – Xóa việc](tai-nguyen/hoat-dong/UC02.08_Xoa_viec.png)

*Hình 2.28. Sơ đồ hoạt động UC02.08 – Xóa việc*

#### Phân hệ 03. Dự án

##### UC03.01. Tạo, sửa, lưu trữ, xóa dự án

**Bảng 2.20. Đặc tả Use-case UC03.01 — Tạo, sửa, lưu trữ, xóa dự án**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC03.01 — Tạo, sửa, lưu trữ, xóa dự án** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng tạo, sửa, lưu trữ, xóa dự án. Thực hiện tại màn hình: Projects, Template gallery, đầu trang dự án (menu ⌄, Project settings, Set status). Quy tắc liên quan: BR03.01, BR03.05, BR03.04, BR03.08, BR03.09, BR03.10, BR03.03, BR03.06, BR03.07, BR15.07, FR18, US14. |
| **Tác nhân** | - Người dùng (tạo, lưu mẫu); Chủ dự án (sửa, lưu trữ, xóa) |
| **Tiền điều kiện** | - Đã đăng nhập. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng bấm New project (ở Projects hoặc + Create › Project), mở Template gallery, chọn Blank project, nhập tên, màu, ngày làm việc, email người cần mời, Continue, chọn tab và tab mở đầu tiên, Create project (BR03.10); hoặc bấm một mẫu của mình, xem trước, Use template.<br>2. Hệ thống tạo dự án trong một giao dịch, người tạo là Chủ dự án, dựng section, field, tab, mốc theo BR03.08, rồi gửi lời mời.<br>3. Hệ thống mở trang dự án. |
| **Luồng sự kiện phụ** | 1a. Đổi tên: Chủ dự án bấm tên ở đầu trang dự án.<br>1b. Lưu trữ / bỏ lưu trữ: menu ⌄ của dự án hoặc menu dòng ở Projects (BR03.04).<br>1c. Xóa: Delete project, xác nhận; xóa theo BR03.05, về Projects kèm toast Undo.<br>1d. Save as template (menu ⌄, mọi thành viên): đặt tên, giữ hoặc bỏ Include tasks; hệ thống lưu theo BR03.08, BR03.09, báo chọn được ở Template gallery; mẫu có việc thì khi dùng chọn ngày bắt đầu (BR03.09).<br>1e. Xóa mẫu: mở mẫu ở Template gallery, menu ⋯ › Delete template, xác nhận, xóa hẳn.<br>- 1e2. Mời không được (email sai, chưa có tài khoản, quá giới hạn): dự án vẫn được tạo, thông báo ở trang dự án nói ai chưa mời được.<br>1f. Edit project settings (Chủ dự án): Name, Due date, Project description, Work schedule, Dependency date shifting; Set color (BR03.03).<br>1g. Set status (Biên tập trở lên): chọn trạng thái ở đầu trang dự án, soạn bài ở trang riêng, Post (BR03.06, BR03.07); View drafts mở lại nháp; Last update mở hộp Status of X để đọc, chép link, sửa (trang soạn), xóa.<br>1h. Copy project link (mọi thành viên). |
| **Luồng sự kiện lỗi** | 1i. Tên rỗng hoặc quá 100 ký tự: "Keep the name under 100 characters."<br>1j. Mẫu không phải của mình: "Start from Blank or one of your templates."<br>1k. Không phải Chủ dự án: menu không có mục sửa, lưu trữ, xóa; gọi thẳng thì 403.<br>1l. Đã có 50 mẫu và lưu tên mới: báo xóa bớt mẫu. |

![Sơ đồ hoạt động UC03.01 – Tạo, sửa, lưu trữ, xóa dự án](tai-nguyen/hoat-dong/UC03.01_Tao_sua_luu_tru_xoa_du_an.png)

*Hình 2.29. Sơ đồ hoạt động UC03.01 – Tạo, sửa, lưu trữ, xóa dự án*

##### UC03.02. Tìm, lọc, sắp xếp danh sách dự án; gắn sao

**Bảng 2.21. Đặc tả Use-case UC03.02 — Tìm, lọc, sắp xếp danh sách dự án; gắn sao**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC03.02 — Tìm, lọc, sắp xếp danh sách dự án; gắn sao** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng tìm, lọc, sắp xếp danh sách dự án; gắn sao. Thực hiện tại màn hình: Projects, thanh bên (Starred). Quy tắc liên quan: BR03.04, FR22, US17. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đã đăng nhập. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng mở Projects; hệ thống liệt kê dự án mình là thành viên (tên, chủ, vai trò, status, hạn, thành viên).<br>2. Người dùng tìm theo tên; lọc Owner, Your role, Status (nhãn Set status hoặc No status, và Active/Archived; hai nhóm phải cùng khớp), Starred; sắp xếp Name, Due soonest (không hạn xếp cuối), Status; dự án lưu trữ luôn xếp cuối. Lọc, sắp ở trình duyệt.<br>3. Người dùng bấm sao; hệ thống lưu `project_members.starred` của riêng mình, dự án hiện ở mục Starred của thanh bên. |
| **Luồng sự kiện phụ** | 3a. Bấm sao lần nữa: gỡ khỏi Starred.<br>3c. Chuột phải vào dự án ở mục Starred trên thanh bên: `Share project` (đang ở đúng trang dự án đó thì mở thẳng hộp Share tại chỗ, ở trang khác chuyển tới `/projects/{id}?share=1`), `Open in new tab`, `Copy link`, `Set color >` (Chủ dự án, bảng 16 màu `<x-ink-grid>`), `Remove from starred`, `Archive project` (Chủ dự án); đổi màu/bỏ sao/lưu trữ đồng bộ tức thời đầu trang dự án và bảng `/projects` đang mở. Trang `/projects` không có menu chuột phải (như Asana). |
| **Luồng sự kiện lỗi** | 3b. Dự án đã lưu trữ: không có nút sao, gọi thẳng thì 403.<br>2a. Không có dự án phù hợp: thông báo kèm Clear. |

![Sơ đồ hoạt động UC03.02 – Tìm, lọc, sắp xếp danh sách dự án; gắn sao](tai-nguyen/hoat-dong/UC03.02_Tim_loc_sap_xep_du_an_gan_sao.png)

*Hình 2.30. Sơ đồ hoạt động UC03.02 – Tìm, lọc, sắp xếp danh sách dự án; gắn sao*

##### UC03.03. Mời, thu hồi lời mời, đổi vai trò, gỡ thành viên

**Bảng 2.22. Đặc tả Use-case UC03.03 — Mời, thu hồi lời mời, đổi vai trò, gỡ thành viên**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC03.03 — Mời, thu hồi lời mời, đổi vai trò, gỡ thành viên** |
| **Mô tả** | Cho phép chủ dự án thực hiện chức năng mời, thu hồi lời mời, đổi vai trò, gỡ thành viên. Thực hiện tại màn hình: hộp Share. Quy tắc liên quan: BR03.01, BR03.02, BR08.02, FR19, US14. |
| **Tác nhân** | - Chủ dự án |
| **Tiền điều kiện** | - Dự án chưa lưu trữ. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Chủ dự án bấm Share ở đầu trang dự án, nhập một hoặc nhiều email, chọn Editor, Commenter hoặc Viewer, bấm Invite.<br>2. Hệ thống phân loại email theo BR03.02: thêm thẳng người đã có tài khoản (email + dòng Inbox `added`), tạo lời mời và xếp hàng gửi email có link cho người chưa có tài khoản.<br>3. Người được thêm hiện ngay ở danh sách thành viên; lời mời hiện ở Pending invitations kèm số ngày còn lại. |
| **Luồng sự kiện phụ** | 1a. Invite link: bật link cho một vai trò, Copy link; tạo lại hoặc tắt thì link cũ ngừng (`POST /projects/{project}/invite-link`, `action` on/reset/off).<br>3a. Revoke một lời mời đang chờ: link trong email không dùng được nữa.<br>1b. Đổi vai trò thành viên giữa Editor, Commenter và Viewer; hạ xuống Commenter, Viewer thì việc của họ về chưa giao (BR03.01).<br>1c. Gỡ thành viên: bấm thùng rác, xác nhận Remove; hệ quả theo BR03.01. |
| **Luồng sự kiện lỗi** | 2a. Email sai, đã là thành viên, đang có lời mời: báo riêng, các email khác vẫn xử lý.<br>2b. Tắt đăng ký mà email chưa có tài khoản: không mời, báo nhờ quản trị viên tạo tài khoản rồi mời lại.<br>2c. Thư không vào được hàng đợi: lời mời vẫn tạo, đánh dấu không gửi được, gợi ý gửi link trực tiếp.<br>2d. Quá 100 lời mời chờ hoặc gửi quá nhanh: từ chối (422 hoặc 429).<br>1d. Gỡ hoặc hạ Chủ dự án: không cho.<br>1e. Thành viên không phải chủ mở Share: chỉ xem danh sách thành viên, không có ô mời, link, lời mời chờ. |

![Sơ đồ hoạt động UC03.03 – Mời, thu hồi lời mời, đổi vai trò, gỡ thành viên](tai-nguyen/hoat-dong/UC03.03_Moi_quan_ly_thanh_vien.png)

*Hình 2.31. Sơ đồ hoạt động UC03.03 – Mời, thu hồi lời mời, đổi vai trò, gỡ thành viên*

##### UC03.04. Tham gia dự án qua lời mời

**Bảng 2.23. Đặc tả Use-case UC03.04 — Tham gia dự án qua lời mời**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC03.04 — Tham gia dự án qua lời mời** |
| **Mô tả** | Cho phép khách thực hiện chức năng tham gia dự án qua lời mời. Thực hiện tại màn hình: trang lời mời, Đăng nhập, Đăng ký. Quy tắc liên quan: BR03.01, BR03.02, FR19, FR21, US16. |
| **Tác nhân** | - Khách<br>- Người dùng |
| **Tiền điều kiện** | - Có link mời. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng mở `/invitations/{token}`.<br>2. Hệ thống kiểm token (`MembershipService::check`): còn, dự án chưa lưu trữ hoặc xóa, lời mời theo email chưa dùng, chưa hết hạn và đúng email của tài khoản.<br>3. Hệ thống hiện tên dự án, người mời, vai trò, số thành viên, "Joining as …", nút Join project.<br>4. Người dùng bấm Join; hệ thống thêm vào `project_members` với vai trò của lời mời, đánh dấu `accepted_at` cho lời mời theo email, ghi nhật ký.<br>5. Hệ thống mở trang dự án. |
| **Luồng sự kiện phụ** | 1a. Khách: trang hiện Sign in to join và (khi bật đăng ký) Create an account, email điền sẵn nếu là lời mời theo email; xong thì quay lại trang mời. Tắt đăng ký thì gợi ý nhờ quản trị viên tạo tài khoản.<br>2a. Đã là thành viên: mở thẳng dự án, vai trò không đổi.<br>3a. Sign in with another account: đăng xuất rồi mở lại link. |
| **Luồng sự kiện lỗi** | 2b. Token không còn (thu hồi, link tắt hoặc tạo lại, không có): "This invitation link does not work".<br>2c. Hết hạn: "The invitation has expired".<br>2d. Đã dùng: "This invitation was already used".<br>2e. Khác email được mời: báo địa chỉ được mời, gợi ý đăng nhập đúng tài khoản hoặc xin invite link.<br>2f. Dự án đã lưu trữ hoặc xóa: "You cannot join this project".<br>4a. Hai request Join cùng lúc: request sau coi như đã là thành viên. |

![Sơ đồ hoạt động UC03.04 – Tham gia dự án qua lời mời](tai-nguyen/hoat-dong/UC03.04_Tham_gia_qua_loi_moi.png)

*Hình 2.32. Sơ đồ hoạt động UC03.04 – Tham gia dự án qua lời mời*

##### UC03.05. Rời dự án

**Bảng 2.24. Đặc tả Use-case UC03.05 — Rời dự án**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC03.05 — Rời dự án** |
| **Mô tả** | Cho phép thành viên không phải chủ dự án thực hiện chức năng rời dự án. Thực hiện tại màn hình: menu ⌄ của dự án. Quy tắc liên quan: BR03.01, FR19. |
| **Tác nhân** | - thành viên không phải Chủ dự án |
| **Tiền điều kiện** | - Là thành viên (dự án lưu trữ cũng được). |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng chọn Leave project ở menu ⌄ của dự án.<br>2. Menu hỏi lại, người dùng bấm Leave.<br>3. Hệ thống gỡ người đó theo BR03.01 (`DELETE /projects/{project}/membership`).<br>4. Hệ thống về trang Projects kèm toast; không có Undo. |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | 1a. Chủ dự án: không có mục này; gọi thẳng thì 422 "The owner cannot leave. Make another Editor the owner first." |

![Sơ đồ hoạt động UC03.05 – Rời dự án](tai-nguyen/hoat-dong/UC03.05_Roi_du_an.png)

*Hình 2.33. Sơ đồ hoạt động UC03.05 – Rời dự án*

##### UC03.06. Chuyển Chủ dự án

**Bảng 2.25. Đặc tả Use-case UC03.06 — Chuyển Chủ dự án**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC03.06 — Chuyển Chủ dự án** |
| **Mô tả** | Cho phép chủ dự án thực hiện chức năng chuyển Chủ dự án. Thực hiện tại màn hình: hộp Share, Admin console › Users. Quy tắc liên quan: BR03.01, BR16.01. |
| **Tác nhân** | - Chủ dự án<br>- Quản trị viên |
| **Tiền điều kiện** | - Dự án có Biên tập mà tài khoản không bị khóa. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Chủ dự án mở Share, bấm vai trò của một Biên tập, chọn Owner (mục đầu menu, kèm mô tả).<br>2. Menu hỏi lại "Make <tên> the owner?".<br>3. Bấm Make owner; hệ thống đổi hai vai trò trong một giao dịch (`PUT /projects/{project}/owner`), ghi nhật ký, báo Inbox người nhận ("… made you the owner of this project").<br>4. Trang tải lại, mở hộp Share với vai trò mới. |
| **Luồng sự kiện phụ** | 1a. Tài khoản Chủ dự án bị khóa: quản trị viên mở Admin console › Users, dưới dòng tài khoản bị khóa có các dự án người đó còn là chủ (chỉ tên dự án, tên Biên tập), chọn người, bấm Make owner (`PUT /admin/projects/{project}/owner`). |
| **Luồng sự kiện lỗi** | 3a. Người nhận không phải Biên tập hoặc bị khóa: 422 "Choose an Editor of this project whose account is active."<br>3b. Người gửi không còn là Chủ dự án, hoặc quản trị viên khi chủ chưa bị khóa: 403.<br>1b. Dự án không có Biên tập hoạt động: ghi "No active Editor to take over". |

![Sơ đồ hoạt động UC03.06 – Chuyển Chủ dự án](tai-nguyen/hoat-dong/UC03.06_Chuyen_chu_du_an.png)

*Hình 2.34. Sơ đồ hoạt động UC03.06 – Chuyển Chủ dự án*

##### UC03.07. Lưu và dùng mẫu thuộc tính

**Bảng 2.26. Đặc tả Use-case UC03.07 — Lưu và dùng mẫu thuộc tính**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC03.07 — Lưu và dùng mẫu thuộc tính** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng lưu và dùng mẫu thuộc tính. Thực hiện tại màn hình: menu cột (`shared/col-head`), hộp Add field (`shared/task-view`). Quy tắc liên quan: BR03.11, FR16. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đã đăng nhập. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng chọn Save to my fields ở menu ∨ của tiêu đề cột một field.<br>2. Hệ thống lưu tên, kiểu, option kèm màu thành mẫu của mình (BR03.11).<br>3. Khi thêm field (hộp Add field, tab Saved fields), người dùng chọn một mẫu; field mới được tạo theo mẫu. |
| **Luồng sự kiện phụ** | 3a. Bỏ một mẫu: nút ✕ ở Saved fields, xóa hẳn.<br>3b. Nơi đó đã có field cùng tên: mẫu ẩn khỏi danh sách. |
| **Luồng sự kiện lỗi** | 2a. Tên Section hoặc Story points: "Section and Story points are in every project already."<br>2b. Đã có 50 mẫu: báo xóa bớt. |

![Sơ đồ hoạt động UC03.07 – Lưu và dùng mẫu thuộc tính](tai-nguyen/hoat-dong/UC03.07_Luu_va_dung_mau_thuoc_tinh.png)

*Hình 2.35. Sơ đồ hoạt động UC03.07 – Lưu và dùng mẫu thuộc tính*

#### Phân hệ 04. View và tổ chức việc

##### UC04.01. Xem việc qua view; tìm, lọc, sắp xếp, nhóm; kéo thả

**Bảng 2.27. Đặc tả Use-case UC04.01 — Xem việc qua view; tìm, lọc, sắp xếp, nhóm; kéo thả**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC04.01 — Xem việc qua view; tìm, lọc, sắp xếp, nhóm; kéo thả** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng xem việc qua view; tìm, lọc, sắp xếp, nhóm; kéo thả. Thực hiện tại màn hình: My tasks, Chi tiết dự án (List, Board, Calendar, Timeline). Quy tắc liên quan: BR02.05, BR02.06, BR02.11, BR04.03, BR04.01, BR04.02, BR06.04, FR09–FR11, FR13–FR15. |
| **Tác nhân** | - Người dùng (My tasks); Chỉ xem trở lên (xem view dự án); Biên tập trở lên (kéo thả, đổi thứ tự ở dự án) |
| **Tiền điều kiện** | - Đã đăng nhập.<br>- Với dự án là thành viên. |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | - Thực hiện thao tác theo giao diện chức năng. |
| **Luồng sự kiện phụ** |  |
| **Luồng sự kiện lỗi** |  |

![Sơ đồ hoạt động UC04.01 – Xem việc qua view; tìm, lọc, sắp xếp, nhóm; kéo thả](tai-nguyen/hoat-dong/UC04.01_Xem_viec_qua_view_loc_nhom.png)

*Hình 2.36. Sơ đồ hoạt động UC04.01 – Xem việc qua view; tìm, lọc, sắp xếp, nhóm; kéo thả*

##### UC04.02. Quản lý tab view, Options, Save view

**Bảng 2.28. Đặc tả Use-case UC04.02 — Quản lý tab view, Options, Save view**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC04.02 — Quản lý tab view, Options, Save view** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng quản lý tab view, Options, Save view. Thực hiện tại màn hình: thanh tab, panel Options, panel Embed. Quy tắc liên quan: BR04.01, FR12. |
| **Tác nhân** | - Người dùng (My tasks); Biên tập trở lên (tab dự án); Chỉ xem (chỉ đổi tạm) |
| **Tiền điều kiện** | - Đang mở My tasks hoặc một dự án. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | - Thực hiện thao tác theo giao diện chức năng. |
| **Luồng sự kiện phụ** |  |
| **Luồng sự kiện lỗi** |  |

![Sơ đồ hoạt động UC04.02 – Quản lý tab view, Options, Save view](tai-nguyen/hoat-dong/UC04.02_Quan_ly_tab_view.png)

*Hình 2.37. Sơ đồ hoạt động UC04.02 – Quản lý tab view, Options, Save view*

##### UC04.03. Thêm, đổi tên, sắp xếp, ẩn và xóa section

**Bảng 2.29. Đặc tả Use-case UC04.03 — Thêm, đổi tên, sắp xếp, ẩn và xóa section**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC04.03 — Thêm, đổi tên, sắp xếp, ẩn và xóa section** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng thêm, đổi tên, sắp xếp, ẩn và xóa section. Thực hiện tại màn hình: My tasks, Chi tiết dự án. Quy tắc liên quan: BR04.03, BR15.04, BR15.07 (section xóa không vào Trash, chỉ Undo ngay), FR15. |
| **Tác nhân** | - Người dùng (My tasks); Biên tập trở lên (dự án); Chỉ xem trở lên (ẩn tạm trong view) |
| **Tiền điều kiện** | - View nhóm theo Sections (List, Board, Timeline). |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | - Thực hiện thao tác theo giao diện chức năng. |
| **Luồng sự kiện phụ** |  |
| **Luồng sự kiện lỗi** |  |

![Sơ đồ hoạt động UC04.03 – Thêm, đổi tên, sắp xếp, ẩn và xóa section](tai-nguyen/hoat-dong/UC04.03_Quan_ly_section.png)

*Hình 2.38. Sơ đồ hoạt động UC04.03 – Thêm, đổi tên, sắp xếp, ẩn và xóa section*

##### UC04.04. Thêm, sửa, xóa field; Field access

**Bảng 2.30. Đặc tả Use-case UC04.04 — Thêm, sửa, xóa field; Field access**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC04.04 — Thêm, sửa, xóa field; Field access** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng thêm, sửa, xóa field; Field access. Thực hiện tại màn hình: hộp Add field / Edit field, hộp Field access, List. Quy tắc liên quan: BR04.04, BR15.04, FR16. |
| **Tác nhân** | - Người dùng (field cá nhân); Biên tập trở lên (field dự án); Chủ dự án (Field access) |
| **Tiền điều kiện** | - Đang ở My tasks hoặc dự án. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | - Thực hiện thao tác theo giao diện chức năng. |
| **Luồng sự kiện phụ** |  |
| **Luồng sự kiện lỗi** |  |

![Sơ đồ hoạt động UC04.04 – Thêm, sửa, xóa field; Field access](tai-nguyen/hoat-dong/UC04.04_Them_sua_xoa_field_Field_access.png)

*Hình 2.39. Sơ đồ hoạt động UC04.04 – Thêm, sửa, xóa field; Field access*

##### UC04.05. Tìm kiếm trên thanh trên

**Bảng 2.31. Đặc tả Use-case UC04.05 — Tìm kiếm trên thanh trên**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC04.05 — Tìm kiếm trên thanh trên** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng tìm kiếm trên thanh trên. Thực hiện tại màn hình: thanh trên (`components/app-shell`). Quy tắc liên quan: BR04.05. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đã đăng nhập. |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | - Thực hiện thao tác theo giao diện chức năng. |
| **Luồng sự kiện phụ** |  |
| **Luồng sự kiện lỗi** | 2d. Không có kết quả: `No results for "…"`; trang kết quả: "There isn’t anything here", có bộ lọc thì Reset filters.<br>2e. `q` quá 100 ký tự: 422. |

![Sơ đồ hoạt động UC04.05 – Tìm kiếm trên thanh trên](tai-nguyen/hoat-dong/UC04.05_Tim_kiem_tren_thanh_tren.png)

*Hình 2.40. Sơ đồ hoạt động UC04.05 – Tìm kiếm trên thanh trên*

##### UC04.06. Dùng phím tắt

**Bảng 2.32. Đặc tả Use-case UC04.06 — Dùng phím tắt**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC04.06 — Dùng phím tắt** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng dùng phím tắt. Thực hiện tại màn hình: My tasks, Chi tiết dự án (List), panel việc, Inbox, bảng Keyboard Shortcuts. Không có phím riêng cho Board, Timeline, Calendar. Quy tắc liên quan: BR04.06, BR04.02, NFR09. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đã đăng nhập.<br>- Phím theo BR04.06. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | - Thực hiện thao tác theo giao diện chức năng. |
| **Luồng sự kiện phụ** | 2a. Sort không phải Custom order khi bấm Mod+↑/↓: toast "Switch to custom order to move tasks".<br>2b. Nhóm không theo field (hạn, người phụ trách…): Mod+↑/↓ không đổi nhóm.<br>2c. Đầu/cuối danh sách: phím giữ hành vi mặc định (cuộn). |
| **Luồng sự kiện lỗi** | 2d. Field nhóm bị khóa: toast lý do, không dời.<br>2e. Không có quyền sắp xếp (Chỉ xem): Mod+↑/↓, Tab+N không làm gì. |

![Sơ đồ hoạt động UC04.06 – Dùng phím tắt](tai-nguyen/hoat-dong/UC04.06_Dung_phim_tat.png)

*Hình 2.41. Sơ đồ hoạt động UC04.06 – Dùng phím tắt*

#### Phân hệ 05. Tiến độ và nguồn lực

##### UC05.01. Xem và điều chỉnh tiến độ trên Gantt

**Bảng 2.33. Đặc tả Use-case UC05.01 — Xem và điều chỉnh tiến độ trên Gantt**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC05.01 — Xem và điều chỉnh tiến độ trên Gantt** |
| **Mô tả** | Cho phép chỉ xem trở lên thực hiện chức năng xem và điều chỉnh tiến độ trên Gantt. Thực hiện tại màn hình: Chi tiết dự án (Gantt). Quy tắc liên quan: BR05.01, BR02.11, BR04.01, BR06.04. |
| **Tác nhân** | - Chỉ xem trở lên (xem, zoom, bật critical path, baseline; không lưu view); Biên tập trở lên (kéo thanh, nối phụ thuộc, đặt ngày, Save view) |
| **Tiền điều kiện** | - Là thành viên dự án có tab Gantt. |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | 1. Người dùng mở tab Gantt của dự án.<br>2. Hệ thống vẽ bảng trái và thanh theo BR05.01.<br>3. Người dùng đổi zoom; mở Options › Dependency settings bật Highlight critical path, Baseline hoặc Auto-schedule tasks.<br>4. Người dùng kéo thân thanh, hai đầu thanh hoặc chấm nối phụ thuộc.<br>5. Hệ thống lưu ngày (`PATCH /tasks/{id}`), dời việc phụ thuộc theo cài đặt của dự án (UC02.06). |
| **Luồng sự kiện phụ** |  |
| **Luồng sự kiện lỗi** | 4b. Chỉ xem: không kéo; gọi thẳng thì 403.<br>5a. Hạn mới sớm hơn khối giờ sắp tới (BR06.04): máy chủ từ chối, thanh về chỗ cũ.<br>5b. Ngày mới làm ngược phụ thuộc: kéo một thanh không bị chặn, mũi tên chỉ tô đỏ (BR02.11); kéo cả nhóm thanh khi dự án không dời theo phụ thuộc (Stay put) thì trình duyệt chặn trước, báo việc nào sẽ bắt đầu trước việc chặn nó. |

![Sơ đồ hoạt động UC05.01 – Xem và điều chỉnh tiến độ trên Gantt](tai-nguyen/hoat-dong/UC05.01_Xem_dieu_chinh_tien_do_Gantt.png)

*Hình 2.42. Sơ đồ hoạt động UC05.01 – Xem và điều chỉnh tiến độ trên Gantt*

#### Phân hệ 06. Lập kế hoạch cá nhân

##### UC06.01. Xem Planner và Schedule (Day, Week, Month)

**Bảng 2.34. Đặc tả Use-case UC06.01 — Xem Planner và Schedule (Day, Week, Month)**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC06.01 — Xem Planner và Schedule (Day, Week, Month)** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng xem Planner và Schedule (Day, Week, Month). Thực hiện tại màn hình: Planner, Schedule, thẻ dưới góc, ngăn Today's schedule. Quy tắc liên quan: BR06.03–BR06.04, BR06.06–BR06.07, BR06.11, BR06.01, BR13.04, BR06.08; US21, US23, US25; FR27, FR29, FR30, FR31, FR33. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đã đăng nhập. |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | 1. Người dùng mở Schedule (`/schedule`) hay Planner (`/planner`) ở thanh bên.<br>2. Hệ thống nạp khối giờ của mình (30 ngày trước tới 90 ngày sau), sự kiện `.ics` và store việc.<br>3. Planner: cột From previous days (chỉ khi có việc, BR06.07), rồi 15 cột ngày từ hôm nay (màn dưới 768px là 5), rộng 300px, cuộn tới cột cuối tự thêm 7 ngày, cả bảng cuộn chung. Đầu cột: icon mặt trời và Today / Tomorrow / thứ kèm ngày, Planned / Available (BR06.06), số dòng khi trên 5. Thân cột ba phần, không kéo được; bỏ tick để mở lại): chưa có giờ (việc có `planned_on` của ngày, sự kiện cả ngày chưa thành việc; trống thì "No tasks"; nút + Add), có giờ (khối và sự kiện có độ dài, theo giờ), hạn (việc của mình có hạn trong ngày, kể cả việc có kế hoạch ngày khác kèm nhãn "Planned …"; sự kiện kiểu hạn có giờ chưa thành việc; chỉ để xem, không tính vào Planned).<br>4. Schedule: chế độ lấy từ `?view=`, nếu không có thì lần dùng trước (`localStorage` `kairo.schedule.view`), mặc định Week (màn dưới 768px mặc định Day); đổi bằng nút icon Day / Week / Month ở đầu trang. Màn dưới 768px: Week hiện 3 ngày từ ngày đang xem, ‹ › nhảy 3 ngày (7 cột không đọc được; ngăn Today's schedule không tính). Lưới giờ: tuần từ thứ Hai, mốc 1 giờ, luôn đủ 00:00–24:00, mở ra cuộn sẵn tới nửa giờ trước giờ làm; giờ nghỉ trưa là dải nền mờ viền gạch trải mọi cột ngày (cả ngày nghỉ), nằm dưới các khối (kéo thả, nhấp tạo việc vào đó vẫn được, không cảnh báo), chữ Lunch một lần ở cột giờ; mọi giờ hiện kiểu 24 giờ (`clock`, 18:00); một vạch Start, một vạch End xuyên các cột; phần đã qua của hôm nay tô mờ. Không có hàng cả ngày, không có hàng Due: hạn của ngày là huy hiệu cờ ⚑ tròn không số ở tiêu đề ngày (mọi chế độ), rê hoặc bấm mở danh sách việc tới hạn, bấm một việc mở panel.<br>5. Sự kiện `.ics` chưa thành việc, chưa ẩn: sự kiện có độ dài là khối bận chỉ đọc; sự kiện kiểu hạn (không độ dài hoặc cả ngày) vẽ thành khối 60 phút tại giờ hạn (cả ngày ở 00:00), không tính là giờ bận. Rê chuột thấy đủ thông tin sự kiện.<br>6. Khối có cảnh báo chồng giờ (BR06.03), trễ hạn (BR06.04), lỡ (BR06.07); đầu Schedule có huy hiệu n overlaps, n after due date, n missed, Over capacity.<br>7. Thẻ dưới góc phải của mọi trang hiện việc đang làm hoặc Next (BR06.11). |
| **Luồng sự kiện phụ** | 3a. Bấm sự kiện trên Planner hoặc Schedule: menu Open link (khi có link), Convert to task (nguồn cho phép và chưa thành việc, UC13.03), Open task (đã thành việc, chỉ Schedule), Hide / Unhide.<br>3b. Mỗi dòng Planner: giờ (phần có giờ, hạn), ô hoàn thành, tiêu đề đầy đủ (bấm mở panel dạng phủ), nhãn chữ mờ kèm icon (chấm màu và tên dự án; tên lịch nguồn; My tasks; Missed, After due chữ đỏ); số thời lượng căn phải (UC06.02 1g).<br>4a. Month: ô đều nhau cuộn trong ô, hôm nay khoanh tròn, chỉ hiện kế hoạch (khối giờ, thẻ planned) và lịch bận dạng thanh gọn kèm icon và giờ, không hiện thẻ hạn; bấm số ngày mở Day của ngày đó. Màn dưới 768px: mỗi khối, sự kiện là một vạch màu (trễ, lỡ: đỏ), tối đa 3 vạch kèm "+n", cờ hạn là chấm cạnh số ngày; chạm đâu trong ô cũng mở Day của ngày đó (không kéo thả, không mở việc ngay trong Month).<br>4b. Không lùi về trước kỳ chứa hôm nay: nút ‹ và nút mặt trời (thay Today) bị khóa khi đang ở kỳ hiện tại.<br>4c. Bấm khối hoặc thẻ planned: mở panel chi tiết dạng chia màn hình.<br>4d. Ngăn **Today's schedule** (nút đồng hồ trên thanh trên, mọi trang): lưới Day trong iframe `/schedule?view=day&embed=1` rộng 440px, nhớ trạng thái mở (`localStorage` `kairo.day`); ‹ › hai bên thứ ngày, bấm tiêu đề ngày về hôm nay; ở My tasks, Planner, trang dự án ngăn chen cạnh nội dung, trang khác phủ lên; ngăn loại trừ ngăn Calendars và panel; mở việc trong ngăn thì panel mở ở trang ngoài (chưa có việc thì tải về, lỗi thì sang `/my-tasks?task=`).<br>7a. Bấm tên việc hoặc Next trên thanh trên: mở panel chi tiết ngay tại trang. |
| **Luồng sự kiện lỗi** | 2a. Nguồn lịch lỗi đồng bộ: vẫn hiện sự kiện của lần đồng bộ thành công gần nhất (BR13.01, NFR08). |

![Sơ đồ hoạt động UC06.01 – Xem Planner và Schedule (Day, Week, Month)](tai-nguyen/hoat-dong/UC06.01_Xem_Planner_va_Schedule.png)

*Hình 2.43. Sơ đồ hoạt động UC06.01 – Xem Planner và Schedule (Day, Week, Month)*

##### UC06.02. Lên kế hoạch cho việc: đặt ngày kế hoạch, xếp vào khung giờ

**Bảng 2.35. Đặc tả Use-case UC06.02 — Lên kế hoạch cho việc: đặt ngày kế hoạch, xếp vào khung giờ**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC06.02 — Lên kế hoạch cho việc: đặt ngày kế hoạch, xếp vào khung giờ** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng lên kế hoạch cho việc: đặt ngày kế hoạch, xếp vào khung giờ. Thực hiện tại màn hình: Planner, Schedule, ngăn Today's schedule, panel chi tiết. Quy tắc liên quan: BR02.10, BR06.02–BR06.04, BR06.06, BR06.01, BR06.08; US21, US22, US23; FR27, FR28, FR29, FR31. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Việc `todo`, không phải mốc, mình phụ trách (việc con cũng được). |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | **Luồng chính (khung giờ):**<br>1. Người dùng kéo việc từ khay Unscheduled thả vào lưới Day / Week, hoặc kéo việc từ List, Board, Calendar, Timeline, Planner của trang ngoài thả vào giờ trong ngăn Today's schedule.<br>2. Trình duyệt kiểm hạn (BR06.04) rồi gửi `POST /time-blocks` (`task_id`, `start`, `end`); máy chủ kiểm quyền `update` trên việc và BR06.02, BR06.04.<br>3. Hệ thống lưu khối bắt đầu tại ô thả, dài bằng ước tính (chưa có thì 60 phút), thuộc mình; `planned_on` về rỗng.<br>4. Phản hồi kèm `warnings` (BR06.03); khối vẫn lưu.<br>5. Việc rời khay Unscheduled; Planned của ngày cập nhật.<br>**Luồng chính (ngày kế hoạch):**<br>1. Người dùng kéo việc từ khay Unscheduled, từ cột ngày khác, từ phần hạn hoặc từ From previous days vào một cột ngày của Planner (hoặc thả vào ô ngày của Month).<br>2. Trình duyệt kiểm BR06.01 (cột ngày không trước hạn tô đỏ khi kéo qua) rồi gửi `PATCH /tasks/{id}` với `planned`; máy chủ kiểm lại.<br>3. Hệ thống lưu `planned_on`; dòng hạn vẫn ở ngày hạn; toast có Undo. |
| **Luồng sự kiện phụ** | 1a. Nút "Plan for today" ở mỗi dòng khay Unscheduled: đặt `planned_on` hôm nay (kiểm hạn như trên); ở Schedule việc chảy vào giờ trống hôm nay (BR06.09).<br>1b. Planner "+ Add" ở phần chưa có giờ: nhập tiêu đề, chọn My tasks hoặc dự án mình là Chủ dự án / Biên tập chưa lưu trữ, ô Estimate (45m, 1h 15m; 5 phút tới 24 giờ), Enter: việc mới có `planned_on` của cột; hộp vẫn mở cho việc kế tiếp, Done để đóng; máy chủ từ chối thì giữ tiêu đề. Việc dự án đi ba request (tạo, tự giao, đặt Planned và Estimate) vì việc dự án tạo ra chưa giao ai.<br>1c. Rê chuột vào ô trống của lưới Day / Week hiện khung "+ click to create task" kèm giờ (bước 15 phút); bấm thì khung thành ô nhập tại chỗ, Enter tạo việc `todo` trong My tasks kèm khối tại giờ đó, dài bằng ước tính (60 phút); Esc hoặc rời ô thì hủy.<br>1d. Việc đã có khối: kéo từ khay thêm một khối nữa (một việc nhiều khối). Thả từ trang ngoài vào ngăn Today's schedule thì dời khối sắp tới của việc (nếu có) thay vì thêm.<br>1e. Kéo thẻ planned (BR06.09) sang giờ khác ở Day / Week: tạo khối tại giờ đó, `planned_on` về rỗng; ở Month: đổi `planned_on` sang ngày thả.<br>1f. Panel chi tiết, dòng Planned: chọn ngày đặt `planned_on`; chọn thêm giờ thì đặt khối (dời khối sắp tới nếu có, không thì tạo mới), dài bằng ước tính; Clear bỏ cả `planned_on` và khối sắp tới.<br>1g. Sửa ước tính: bấm số thời lượng ở dòng việc của Planner (kể cả dòng Missed, dòng hạn) mở popup Estimate chung (15m, 30m, 45m, 1h, 1h 30m, 2h, 3h, 4h hoặc tự gõ); dòng chưa ước tính hiện "–".<br>2a. Việc đã quá hạn: vẫn xếp khối, đặt ngày được, kèm cảnh báo đỏ (BR06.04). |
| **Luồng sự kiện lỗi** | 2b. Việc không còn `todo`, là mốc, không phải của mình, khối đã qua, trùng giờ khối khác của cùng việc, giờ không hợp lệ, không đủ quyền: từ chối, khối bị gỡ hoặc trả về chỗ cũ, báo lỗi; kế hoạch ngày cũ còn nguyên.<br>2c. Khối kết thúc sau hạn, hoặc ngày kế hoạch không trước hạn (việc chưa quá hạn): từ chối (422), báo lỗi kèm hạn (BR06.04, BR06.01).<br>1h. Ước tính gõ sai hoặc ngoài 5–1440 phút: báo "Type a length like 45m or 1h 15m (5 minutes to 24 hours)". |

![Sơ đồ hoạt động UC06.02 – Lên kế hoạch cho việc: đặt ngày kế hoạch, xếp vào khung giờ](tai-nguyen/hoat-dong/UC06.02_Len_ke_hoach_cho_viec.png)

*Hình 2.44. Sơ đồ hoạt động UC06.02 – Lên kế hoạch cho việc: đặt ngày kế hoạch, xếp vào khung giờ*

##### UC06.03. Sửa, xóa khối giờ, xử lý khối lỡ

**Bảng 2.36. Đặc tả Use-case UC06.03 — Sửa, xóa khối giờ, xử lý khối lỡ**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC06.03 — Sửa, xóa khối giờ, xử lý khối lỡ** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng sửa, xóa khối giờ, xử lý khối lỡ. Thực hiện tại màn hình: Schedule, Planner. Quy tắc liên quan: BR06.02, BR06.03, BR06.04, BR06.07, BR06.05, BR15.01, BR15.07; US22, US24; FR28, FR29, FR31. |
| **Tác nhân** | - Người dùng (chủ khối) |
| **Tiền điều kiện** | - Khối thuộc mình. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng kéo thân khối để đổi giờ bắt đầu, hoặc kéo cạnh dưới để đổi giờ kết thúc (bước 15 phút).<br>2. Trình duyệt kiểm BR06.04 rồi gửi `PATCH /time-blocks/{block}`; máy chủ kiểm BR06.02, BR06.04, lưu, trả `warnings`.<br>3. Toast "Moved … to …" hoặc "Changed the length of …" có Undo (đặt lại giờ cũ). |
| **Luồng sự kiện phụ** | 1a. Xóa khối: nút ✕ trên khối ở lưới (`DELETE /time-blocks/{block}`, trả `batch_id`); toast có Undo khôi phục đúng khối; việc không còn khối nào về khay Unscheduled.<br>1b. Planner: kéo khối sang cột ngày khác: dời sang ngày đó, giữ giờ và độ dài.<br>1c. Planner: bấm số thời lượng của khối, gõ độ dài mới (5 phút tới 24 giờ): đổi `end_at`.<br>1d. Việc đã quá hạn: dời, đổi độ dài được, kèm cảnh báo đỏ. Hạn bị đổi sớm hơn sau khi đã có khối: khối giữ nguyên, hiện cảnh báo đỏ.<br>1e. Khối lỡ (BR06.07): người dùng tự xử lý bằng các thao tác sẵn có: hoàn thành việc (ô hoàn thành, panel, popup bắt đầu ngày; BR06.05), xóa khối (1a), kéo khối sang giờ khác (luồng chính), kéo thêm một khối mới từ khay khi việc làm dở, hoặc kéo việc từ From previous days sang một ngày (chỉ đặt `planned_on`). |
| **Luồng sự kiện lỗi** | 2a. Giờ không hợp lệ hoặc khối kết thúc sau hạn của việc chưa quá hạn: khối trở về chỗ cũ, báo lỗi.<br>2b. Khối của người khác: 403. |

![Sơ đồ hoạt động UC06.03 – Sửa, xóa khối giờ, xử lý khối lỡ](tai-nguyen/hoat-dong/UC06.03_Sua_xoa_khoi_gio.png)

*Hình 2.45. Sơ đồ hoạt động UC06.03 – Sửa, xóa khối giờ, xử lý khối lỡ*

##### UC06.04. Rà việc đầu ngày (popup Your day)

**Bảng 2.37. Đặc tả Use-case UC06.04 — Rà việc đầu ngày (popup Your day)**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC06.04 — Rà việc đầu ngày (popup Your day)** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng rà việc đầu ngày (popup Your day). Thực hiện tại màn hình: popup Your day. Quy tắc liên quan: BR06.07, BR06.01, BR06.10; FR30. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Công tắc Start-of-day review bật (Settings › Notifications), hôm nay chưa hiện popup. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng mở trang có khung app lần đầu trong ngày.<br>2. Hệ thống ghi đã hiện và dựng ba nhóm Today, Missed, Due soon (BR06.10).<br>3. Popup Your day hiện ngày hôm nay và mỗi nhóm có dòng: giờ hoặc lý do, tiêu đề (link `/my-tasks?task=`), nơi chứa (tên dự án hoặc My tasks).<br>4. Mỗi dòng có Mark as done (`PATCH /tasks/{id}/status`), Snooze (Tomorrow, Next week, Pick a date: đặt `planned_on`), Schedule today (đặt `planned_on` hôm nay; không có ở nhóm Today); mốc chỉ có Mark as done. Làm xong thì dòng rời popup.<br>5. Người dùng bấm Close (hoặc Esc, bấm nền); trang có store việc tự tải lại nếu đã đổi gì. |
| **Luồng sự kiện phụ** | 4a. Move all missed to today: đặt `planned_on` hôm nay cho mọi dòng Missed không phải mốc, báo số việc đã đặt.<br>4b. Don't show this again: tắt `users.day_review` rồi đóng, báo cách bật lại. |
| **Luồng sự kiện lỗi** | 4c. Máy chủ từ chối (ví dụ ngày Snooze không trước hạn, BR06.01): dòng ở lại, báo lỗi kèm tên việc.<br>2a. Không có dòng nào: không hiện popup. |

![Sơ đồ hoạt động UC06.04 – Rà việc đầu ngày (popup Your day)](tai-nguyen/hoat-dong/UC06.04_Ra_viec_dau_ngay.png)

*Hình 2.46. Sơ đồ hoạt động UC06.04 – Rà việc đầu ngày (popup Your day)*

#### Phân hệ 07. Thời gian và chi phí

##### UC07.01. Ghi giờ đã làm

**Bảng 2.38. Đặc tả Use-case UC07.01 — Ghi giờ đã làm**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC07.01 — Ghi giờ đã làm** |
| **Mô tả** | Cho phép chủ dự án thực hiện chức năng ghi giờ đã làm. Thực hiện tại màn hình: List, panel việc, popup Time entries. Quy tắc liên quan: BR07.01, BR15.01. |
| **Tác nhân** | - Chủ dự án<br>- Editor |
| **Tiền điều kiện** | - Dự án bật Time tracking, sửa được việc. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Bấm ô Actual time ở List hoặc dòng Actual ở panel việc.<br>2. Hệ thống mở Time entries: các lần ghi của mọi người, tổng trên Estimate.<br>3. Gõ thời lượng (`1h 30m`, `45m`, `90`), chọn ngày, Billing, Description, bấm Add time.<br>4. Hệ thống lưu, ô Actual, Dashboard cập nhật. |
| **Luồng sự kiện phụ** | 2a. Viewer hoặc dự án lưu trữ: chỉ xem.<br>3a. Sửa hoặc xóa một lần ghi của mình (Chủ dự án: của mọi người); xóa có Undo. |
| **Luồng sự kiện lỗi** | 3b. Thời lượng sai, ngày sai, quá 24 giờ một ngày: báo lỗi, không lưu. |

![Sơ đồ hoạt động UC07.01 – Ghi giờ đã làm](tai-nguyen/hoat-dong/UC07.01_Ghi_gio_da_lam.png)

*Hình 2.47. Sơ đồ hoạt động UC07.01 – Ghi giờ đã làm*

##### UC07.02. Bấm giờ bằng đồng hồ

**Bảng 2.39. Đặc tả Use-case UC07.02 — Bấm giờ bằng đồng hồ**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC07.02 — Bấm giờ bằng đồng hồ** |
| **Mô tả** | Cho phép chủ dự án thực hiện chức năng bấm giờ bằng đồng hồ. Thực hiện tại màn hình: List, panel việc, thẻ dưới góc, Inbox. Quy tắc liên quan: BR07.02, BR07.01, BR07.05. |
| **Tác nhân** | - Chủ dự án<br>- Editor<br>- người bật Time tracking của My tasks |
| **Tiền điều kiện** | - Ghi giờ được ở việc (BR07.01), tuần này chưa nộp. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Rê ô Actual time (List) hoặc mở panel việc, bấm ▷ / Start timer.<br>2. Hệ thống chạy đồng hồ, hiện ở ô và thẻ dưới góc phải.<br>3. Bấm chấm vuông hoặc Stop.<br>4. Hệ thống lưu giờ theo ngày, cập nhật Actual, báo đã ghi. |
| **Luồng sự kiện phụ** | 1a. Đang chạy ở việc khác: việc cũ dừng và lưu.<br>2a. Quá 12 giờ: tự dừng, lưu 12 giờ, báo Inbox.<br>3a. Nộp tuần lúc đang chạy: dừng, lưu rồi mới khóa. |
| **Luồng sự kiện lỗi** | 4a. Dưới 1 phút: không lưu.<br>4b. Vượt 24 giờ một ngày hoặc không còn ghi được: lưu phần được phép hoặc không lưu, kèm ghi chú. |

![Sơ đồ hoạt động UC07.02 – Bấm giờ bằng đồng hồ](tai-nguyen/hoat-dong/UC07.02_Bam_gio_bang_dong_ho.png)

*Hình 2.48. Sơ đồ hoạt động UC07.02 – Bấm giờ bằng đồng hồ*

##### UC07.03. Đặt budget, đơn giá và theo dõi chi phí

**Bảng 2.40. Đặc tả Use-case UC07.03 — Đặt budget, đơn giá và theo dõi chi phí**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC07.03 — Đặt budget, đơn giá và theo dõi chi phí** |
| **Mô tả** | Cho phép chủ dự án thực hiện chức năng đặt budget, đơn giá và theo dõi chi phí. Thực hiện tại màn hình: Project settings, Dashboard, Inbox. Quy tắc liên quan: BR07.03, BR07.04, BR08.01. |
| **Tác nhân** | - Chủ dự án |
| **Tiền điều kiện** | - Dự án bật Time tracking. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Mở Project settings › Time & budget, bật Budget.<br>2. Chọn Budget type; nhập Budget amount, Currency, đơn giá từng người (Costs) hoặc Budgeted hours (Time), Included time entries, Notify me at; mỗi ô lưu ngay.<br>3. Mở Dashboard: khối Budget (Budget, Estimated, Actual, Remaining, thanh, số thiếu), Cost over time, cột Cost ở Time by member.<br>4. Chi phí chạm mức thì Inbox báo (BR07.04). |
| **Luồng sự kiện phụ** | 3a. Chưa nhập số: nút Set budget mở lại tab.<br>3b. Bấm số thiếu: mở danh sách việc hoặc tab đơn giá. |
| **Luồng sự kiện lỗi** | 2a. Số không hợp lệ: báo lỗi, ô trở về giá trị đã lưu.<br>1a. Không phải Chủ dự án: không có tab, khối, cột; gọi thẳng trả 403. |

![Sơ đồ hoạt động UC07.03 – Đặt budget, đơn giá và theo dõi chi phí](tai-nguyen/hoat-dong/UC07.03_Dat_budget_theo_doi_chi_phi.png)

*Hình 2.49. Sơ đồ hoạt động UC07.03 – Đặt budget, đơn giá và theo dõi chi phí*

##### UC07.04. Nộp và duyệt timesheet tuần

**Bảng 2.41. Đặc tả Use-case UC07.04 — Nộp và duyệt timesheet tuần**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC07.04 — Nộp và duyệt timesheet tuần** |
| **Mô tả** | Cho phép chủ dự án thực hiện chức năng nộp và duyệt timesheet tuần. Thực hiện tại màn hình: Timesheets, Dashboard, Inbox, Settings › Notifications. Quy tắc liên quan: BR07.05, BR07.01. |
| **Tác nhân** | - Chủ dự án<br>- Editor<br>- người bật Time tracking của My tasks |
| **Tiền điều kiện** | - Có dự án bật Time tracking, chưa lưu trữ. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Mở Timesheets › My timesheet (hoặc view Timesheets của dự án).<br>2. Bấm ô của việc (hoặc General work on project) và ngày, nhập giờ, bấm Add time (mũi tên hoặc nhãn tuần đổi tuần, Show weekends).<br>3. Bấm Submit (ở trang Timesheets), ghi chú nếu cần, Submit.<br>4. Hệ thống khóa tuần, hiện In review, báo Inbox người duyệt.<br>5. Người duyệt mở Time review, bấm ô trạng thái › Approve.<br>6. Hệ thống khóa tuần với mọi người, báo người nộp. |
| **Luồng sự kiện phụ** | 2a. Việc chưa có dòng: + Add project, + Add task, Copy tasks; dòng thừa: Remove, Clear timesheet.<br>2b. Ô có giờ: sửa, xóa lần ghi, xóa có Undo.<br>4a. Recall submission để sửa lại.<br>5a. Reject kèm lời: người nộp sửa, nộp lại.<br>5b. View timesheet (hoặc cột Timesheet ở Dashboard) để xem, sửa giờ ở dự án của mình; Back to my timesheet để quay lại.<br>5c. Chưa nộp: Submit on behalf.<br>6a. Recall approval: về In review. |
| **Luồng sự kiện lỗi** | 2c. Thời lượng sai, quá 24 giờ một ngày: báo lỗi, popup còn mở.<br>3a. Tuần tương lai: không có nút Submit.<br>5d. Trạng thái vừa đổi ở nơi khác: báo lỗi.<br>5e. Không phải người duyệt: 403. |

![Sơ đồ hoạt động UC07.04 – Nộp và duyệt timesheet tuần](tai-nguyen/hoat-dong/UC07.04_Nop_duyet_timesheet.png)

*Hình 2.50. Sơ đồ hoạt động UC07.04 – Nộp và duyệt timesheet tuần*

#### Phân hệ 08. Báo cáo

##### UC08.01. Xem Dashboard của My tasks hoặc dự án

**Bảng 2.42. Đặc tả Use-case UC08.01 — Xem Dashboard của My tasks hoặc dự án**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC08.01 — Xem Dashboard của My tasks hoặc dự án** |
| **Mô tả** | Cho phép người dùng; chỉ xem trở lên thực hiện chức năng xem Dashboard của My tasks hoặc dự án. Thực hiện tại màn hình: Dashboard (tab). Quy tắc liên quan: BR08.01, BR08.02, FR37; (`get_project_report` dùng `MyTasksService::dashboard`). |
| **Tác nhân** | - Người dùng; Chỉ xem trở lên (Dashboard dự án) |
| **Tiền điều kiện** | - Có tab Dashboard (mặc định có). |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | 1. Mở tab Dashboard (`/dashboard` mở bằng trình duyệt thì chuyển sang tab này).<br>2. Hệ thống tính số liệu theo BR08.01.<br>3. My tasks: bốn số Overdue, Due in 7 days, Missed blocks, Completed in 7 days; Project progress (tiến độ tổng thể và hạn các dự án chưa lưu trữ, bấm mở trang dự án) và Incomplete tasks by section; Completed per day 14 ngày, cạnh Time logged per day (điều kiện ở BR08.01).<br>4. Dự án: bốn số Progress (phần trăm, số việc xong trên tổng, mở các việc đã xong), Incomplete, Overdue, Due in 7 days; khối Time by member và Hours per week (BR07.01); Task completion over time 28 ngày; Upcoming milestones kèm lý do và trạng thái At risk, Overdue; bảng Contribution (UC08.02) ở cuối.<br>5. Bấm một số, thanh, cột hoặc ô: mở danh sách đúng các việc đó trong tab (việc mở theo hạn trước, việc xong sau), có nút quay lại. |
| **Luồng sự kiện phụ** | 5a. Bấm một việc trong danh sách: mở panel chi tiết; đánh dấu xong không làm dòng biến mất.<br>4a. Chưa việc nào có Story points: ẩn cột điểm, Share tính theo số việc.<br>4b. Bấm tên thành viên ở Contribution: xem việc của người đó và đường tới Activity của họ (UC08.02). |
| **Luồng sự kiện lỗi** | - Chưa đăng nhập chuyển về trang đăng nhập; không đủ quyền trả 403; dữ liệu không hợp lệ trả 422 kèm thông báo lỗi theo trường. |

![Sơ đồ hoạt động UC08.01 – Xem Dashboard của My tasks hoặc dự án](tai-nguyen/hoat-dong/UC08.01_Xem_Dashboard.png)

*Hình 2.51. Sơ đồ hoạt động UC08.01 – Xem Dashboard của My tasks hoặc dự án*

##### UC08.02. Xem bảng Contribution, xuất minh chứng đóng góp

**Bảng 2.43. Đặc tả Use-case UC08.02 — Xem bảng Contribution, xuất minh chứng đóng góp**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC08.02 — Xem bảng Contribution, xuất minh chứng đóng góp** |
| **Mô tả** | Cho phép chỉ xem trở lên thực hiện chức năng xem bảng Contribution, xuất minh chứng đóng góp. Thực hiện tại màn hình: Dashboard của dự án, trang Contribution evidence. Quy tắc liên quan: BR13.13, BR08.02, FR17, FR37, FR43. |
| **Tác nhân** | - Chỉ xem trở lên |
| **Tiền điều kiện** | - Là thành viên dự án. |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | 1. Người dùng mở tab Dashboard của dự án, xem bảng Contribution.<br>2. Hệ thống tính theo BR08.02: Member, Tasks done (đã xong / được giao), Story points done (khi dự án dùng điểm, thanh dài theo điểm được giao), Share, Updates, Comments, Overdue, Due in 7 days, dòng Total.<br>3. Người dùng bấm một tên hoặc một số: mở danh sách việc tương ứng, kèm nút "Activity of X".<br>4. Người dùng bấm Export evidence.<br>5. Hệ thống dựng trang in (`GET /projects/{project}/contribution/export?format=pdf`, giấy trắng bất kể theme): bảng (không có dòng Unassigned), tên dự án, lúc xuất, người xuất, câu nguồn số liệu; người dùng bấm "Print or save as PDF". |
| **Luồng sự kiện phụ** | 4a. Export CSV: `?format=csv`, tệp `contribution-<dự án>-<ngày>.csv` UTF-8 BOM (cột Member, Former member, Assigned, Done, Story points done khi có, Updates, Comments; kèm Unassigned và Total), thoát công thức như BR13.13.<br>2a. Dự án dùng điểm mà có việc chưa có điểm: dòng ghi chú mở danh sách việc đó. |
| **Luồng sự kiện lỗi** | 2b. Dự án chưa có việc: bảng hiện trạng thái rỗng, hai nút xuất bị tắt. |

![Sơ đồ hoạt động UC08.02 – Xem bảng Contribution, xuất minh chứng đóng góp](tai-nguyen/hoat-dong/UC08.02_Xem_bang_Contribution_xuat_minh_chung.png)

*Hình 2.52. Sơ đồ hoạt động UC08.02 – Xem bảng Contribution, xuất minh chứng đóng góp*

#### Phân hệ 09. Trao đổi

##### UC09.01. Bình luận trong việc

**Bảng 2.44. Đặc tả Use-case UC09.01 — Bình luận trong việc**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC09.01 — Bình luận trong việc** |
| **Mô tả** | Cho phép commenter trở lên thực hiện chức năng bình luận trong việc. Thực hiện tại màn hình: panel chi tiết việc (Comments). Quy tắc liên quan: BR09.01, BR12.02, BR15.04, FR23, US18. |
| **Tác nhân** | - Commenter trở lên (viết; Commenter không có nút ảnh, tệp); Chỉ xem (đọc) |
| **Tiền điều kiện** | - Việc thuộc một dự án. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng mở panel chi tiết, tab Comments, soạn trong editor (thanh định dạng, ảnh, tệp, emoji, @); gõ "@" kèm đầu tên thì chọn thành viên (↑ ↓ Enter Esc).<br>2. Người dùng bấm gửi hoặc Ctrl+Enter.<br>3. Hệ thống lọc HTML, giữ người được nhắc là thành viên hiện tại, lưu bình luận, tạo dòng Inbox theo BR09.01.<br>4. Bình luận hiện cuối danh sách phẳng. |
| **Luồng sự kiện phụ** | 3a. Sửa bình luận của mình: lưu, ghi `edited_at`, hiện "(edited)"; lưu lại y nguyên (so sau khi lọc HTML) thì không tính là sửa.<br>3b. Xóa bình luận của mình: xóa mềm, hiện Undo (BR15.04). |
| **Luồng sự kiện lỗi** | 3c. Nội dung rỗng (kể cả đoạn trống "<p></p>" của editor; chỉ có ảnh thì vẫn gửi được): không gửi (422, "Write something first.").<br>1a. Người Chỉ xem, dự án đã lưu trữ: không có ô viết; gọi thẳng thì 403. Việc cá nhân: không có bình luận (403). |

![Sơ đồ hoạt động UC09.01 – Bình luận trong việc](tai-nguyen/hoat-dong/UC09.01_Binh_luan_trong_viec.png)

*Hình 2.53. Sơ đồ hoạt động UC09.01 – Bình luận trong việc*

##### UC09.02. Gửi, trả lời, xóa message của dự án

**Bảng 2.45. Đặc tả Use-case UC09.02 — Gửi, trả lời, xóa message của dự án**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC09.02 — Gửi, trả lời, xóa message của dự án** |
| **Mô tả** | Cho phép biên tập trở lên thực hiện chức năng gửi, trả lời, xóa message của dự án. Thực hiện tại màn hình: Messages (tab dự án). Quy tắc liên quan: BR09.01, BR15.07, FR24, US19. |
| **Tác nhân** | - Biên tập trở lên (gửi, xóa); Commenter (chỉ trả lời); Chỉ xem (đọc) |
| **Tiền điều kiện** | - Là thành viên dự án chưa lưu trữ. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng mở tab Messages, bấm "Send message to members".<br>2. Người dùng nhập Subject và soạn nội dung trong editor như ô trả lời (định dạng, "/" menu, tệp, emoji, @), bấm Send hoặc Ctrl+Enter.<br>3. Hệ thống lọc HTML, lưu message, đặt `last_activity_at`; message lên đầu; báo theo BR09.01; toast "Message sent to the members of …". |
| **Luồng sự kiện phụ** | 1a. Trả lời: ô trả lời dưới message (cùng editor bình luận); `last_activity_at` cập nhật nên message lên đầu.<br>1d. Từ + Create › Message trên thanh trên: khung Draft message ở góc dưới (chọn dự án ở To, Subject, cùng editor nhưng không đính tệp, thu nhỏ/phóng to); gửi thì toast có link mở tab Messages.<br>1b. Người viết xóa message: xác nhận; xóa mềm message kèm trả lời trong một lô, hiện Undo; message vào Trash (BR15.07). |
| **Luồng sự kiện lỗi** | 2a. Thiếu Subject hoặc nội dung: "A message needs a subject and some text".<br>1c. Người Chỉ xem, dự án lưu trữ: chỉ đọc; gọi thẳng thì 403. |

![Sơ đồ hoạt động UC09.02 – Gửi, trả lời, xóa message của dự án](tai-nguyen/hoat-dong/UC09.02_Gui_tra_loi_xoa_message.png)

*Hình 2.54. Sơ đồ hoạt động UC09.02 – Gửi, trả lời, xóa message của dự án*

#### Phân hệ 10. Tài liệu

##### UC10.01. Quản lý tệp và link

**Bảng 2.46. Đặc tả Use-case UC10.01 — Quản lý tệp và link**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC10.01 — Quản lý tệp và link** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng quản lý tệp và link. Thực hiện tại màn hình: Documents (tab), Chi tiết việc (Attachments). Quy tắc liên quan: BR10.01, BR15.07, FR25. |
| **Tác nhân** | - Người dùng (My tasks, việc của mình); Biên tập trở lên (dự án); Chỉ xem chỉ xem<br>- tải. Tiền điều kiện: xem được nơi chứa. |
| **Tiền điều kiện** | - Người dùng đã đăng nhập và có đủ quyền hạn tương ứng theo chính sách phân quyền. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Mở tab Documents (hoặc Attachments trong panel việc), bấm Add → Upload a file, hoặc thả tệp vào trang.<br>2. Hệ thống kiểm loại, dung lượng (BR10.01), lưu tệp ngoài `public/`, tạo `attachments` thuộc nơi đó.<br>3. Tệp hiện ở Documents dạng List hoặc Card với File name, Attached by, File type, Attached to, Last modified, Category (My tasks thêm Project). |
| **Luồng sự kiện phụ** | 1a. Add a link: nhập địa chỉ và tên.<br>1b. Tải `.md` thì thành page (BR10.04); một tệp thì mở page luôn.<br>1c. Attach a page (panel việc) hoặc Add page (Documents dự án, chỉ page cá nhân của mình): tạo link chia sẻ chỉ đọc (BR10.01); chủ page bấm link về chỗ soạn, người khác xem bản chỉ đọc ("Read only. Shared with you through an attachment").<br>3a. Lọc theo loại (quick filter), nguồn (My files/Project files, Task attachments, Pages), người đính kèm, Category (My tasks thêm dự án); nhóm, sắp theo các cột đó và File type; bấm tiêu đề cột để sắp (tăng, giảm, tắt); thu gọn nhóm; Add subgroup (nhóm con theo một khóa khác khóa nhóm, ở cả Grid và List, thu gọn riêng, lưu vào view).<br>3b. Ô Category: chọn hoặc gõ tên mới rồi Enter để thêm option; Edit field ở menu ∨ cột; khi đang nhóm (hoặc nhóm con) theo Category, kéo dòng/thẻ thả sang nhóm Category khác (kể cả No category) để đổi nhanh Category (đang chọn nhiều thì kéo cả nhóm, có Undo).<br>3c. Menu chuột phải của mục (List và Cards,; trên máy tính ẩn nút ⋯ ở dòng/thẻ, chỉ giữ nút ⋯ trên thiết bị cảm ứng `pointer-coarse`): tệp/link có Open in new tab, Rename (ô sửa tại dòng, Enter/rời ô lưu, Esc hủy; tệp giữ đuôi, link chỉ đổi tiêu đề), Copy link (địa chỉ của link, đường dẫn tải của tệp), Move to › (BR10.01), Remove; tệp nhúng trong page có Open in new tab, Open page, Copy link; page có Open page, Open in new tab, Attach to, Duplicate page, Copy link, Move to ›, Pin to tab / Go to tab, Delete page (hỏi xác nhận gọn ngay trong menu, không ẩn khi rời chuột).<br>3d. Remove: xóa mềm, toast Undo, vào Trash (BR15.07).<br>3e. Chọn nhiều và thao tác hàng loạt (List và Cards,, đồng bộ với Task): Ctrl/Cmd+click thêm hoặc bỏ, Shift+click chọn dải theo thứ tự hiển thị (bấm thường không chọn, bấm tên/khung xem trước mở tệp/page; bấm chỗ khác, chuột phải ra ngoài/vào mục chưa chọn, đổi tab, mở page hoặc nút ✕ để bỏ chọn). Chuột phải vào mục đang nằm trong nhóm chọn nhiều (từ 2 mục trở lên) giữ nguyên nhóm và mở menu nhóm (Move to ›, Copy links, Delete kèm xác nhận gọn nếu có page). Thanh nổi "N item(s) selected": Move to (chuyển các mục hợp lệ theo BR10.01, bỏ qua tệp gắn việc/page hay mục không đủ quyền, 1 toast Undo chung), Category (đặt hoặc thêm option khi mọi mục sửa được cùng một nơi chứa; chọn lẫn nhiều nơi ở My tasks thì chỉ cho Clear category; có Undo), nút Rename hiện thẳng khi chọn đúng 1 tệp/link sửa được, Copy links (chép mọi link mỗi dòng một link, dùng được với cả Chỉ xem), nút Delete (bỏ qua mục chỉ đọc và tệp nhúng trong page; chỉ có tệp/link thì xóa ngay + 1 toast Undo chung, có ít nhất 1 page thì hỏi xác nhận gọn ngay trên nút thùng rác rồi mới xóa; hỗ trợ phím Tab+Delete), và nút ⋯ đặt sau Delete như Asana khi chọn đúng 1 page (Attach to, Duplicate page, Pin to tab / Go to tab). |
| **Luồng sự kiện lỗi** | 2a. Tệp sai loại, quá 100 MB (hoặc quá giới hạn PHP của máy chủ: báo giới hạn thật), link không phải http/https: 422, không lưu.<br>1d. Gắn page của dự án khác, hoặc page cá nhân của người khác (kể cả đã được chia sẻ): 403.<br>1e. Chỉ xem ở dự án: không có Add, menu sửa; gọi thẳng thì 403.<br>3e. Move to đích không hợp lệ, đã ở đó, hoặc tệp gắn việc/page: 422. |

![Sơ đồ hoạt động UC10.01 – Quản lý tệp và link](tai-nguyen/hoat-dong/UC10.01_Quan_ly_tep_va_link.png)

*Hình 2.55. Sơ đồ hoạt động UC10.01 – Quản lý tệp và link*

##### UC10.02. Tạo, soạn, xóa page; ghim thành tab

**Bảng 2.47. Đặc tả Use-case UC10.02 — Tạo, soạn, xóa page; ghim thành tab**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC10.02 — Tạo, soạn, xóa page; ghim thành tab** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng tạo, soạn, xóa page; ghim thành tab. Thực hiện tại màn hình: Page, Documents, thanh tab, bản chỉ đọc `/pages/{id}/view`. Quy tắc liên quan: BR10.01, BR10.02, BR15.01, BR15.07, BR10.03…3, FR26; (page qua Markdown). |
| **Tác nhân** | - Người dùng (My tasks); Biên tập trở lên (dự án); Chỉ xem đọc. Tiền điều kiện: có quyền với nơi chứa page. |
| **Tiền điều kiện** | - Người dùng đã đăng nhập và có đủ quyền hạn tương ứng theo chính sách phân quyền. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Bấm Add → New page trong Documents (hoặc + Create → Page).<br>2. Hệ thống tạo page, mở editor trong Documents; page trống gợi ý mẫu Lecture notes, Group meeting notes, Blank page.<br>3. Người dùng soạn tiêu đề, icon, nội dung (đoạn văn, Heading 1–3, danh sách, Checklist, trích dẫn, Callout 4 kiểu Note/Tip/Warning/Caution, bố cục 2–3 cột song song, code block, bảng nâng cao có căn lề/màu nền/kéo thả hàng cột, ảnh, tệp, link, Divider, Mention, Emoji, Equation, Inline equation) bằng thanh công cụ, menu "/" hoặc nút + ở dòng trống; khung soạn thảo có đệm cuộn đáy `Scroll Past End` (`45vh`, tắt khi in) kèm `scrollMargin` và nhấp vào vùng trống dưới đáy đặt con trỏ cuối trang; hệ thống tự lưu (BR10.03); khung Outline lấy từ các tiêu đề.<br>4. Menu "..." → Pin to tab: thêm tab Page (BR10.01); đã ghim thì là Go to tab. |
| **Luồng sự kiện phụ** |  |
| **Luồng sự kiện lỗi** | 1a. Chỉ xem, Commenter: page mở ở chế độ đọc, không có menu sửa; gọi thẳng thì 403.<br>3h. Lưu lỗi: toast báo lỗi; máy chủ từ chối (422, 403) thì page về bản của máy chủ; mất mạng thì chữ vẫn ở editor và được gửi lại ở lần sửa sau (không tự thử lại).<br>3i. Nội dung quá 1 MB: 422.<br>4c. Page là biên bản meeting: Move to, Delete page báo "These are meeting minutes. Move or delete the meeting instead." |

![Sơ đồ hoạt động UC10.02 – Tạo, soạn, xóa page; ghim thành tab](tai-nguyen/hoat-dong/UC10.02_Tao_soan_xoa_page_ghim_tab.png)

*Hình 2.56. Sơ đồ hoạt động UC10.02 – Tạo, soạn, xóa page; ghim thành tab*

#### Phân hệ 11. Cuộc họp

##### UC11.01. Xem view Meetings

**Bảng 2.48. Đặc tả Use-case UC11.01 — Xem view Meetings**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC11.01 — Xem view Meetings** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng xem view Meetings. Thực hiện tại màn hình: `shared/meetings` (view Meetings). Quy tắc liên quan: BR11.01, -9, -11. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đăng nhập.<br>- Với dự án: là thành viên. |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | 1. Người dùng mở tab Meetings ở My tasks hoặc ở dự án (view có sẵn; xóa thì thêm lại bằng "+"; mở thẳng `/meetings` thì sang My tasks).<br>2. Hệ thống trả `GET /meetings?project=`: My tasks gồm meeting cá nhân của mình và meeting của mọi dự án mình tham gia; dự án chỉ meeting của dự án; mới nhất trước, tối đa 300.<br>3. Bảng hiện Date, Time, Participants, Tasks (+ Project ở My tasks), trạng thái; Filter theo Project, Recorded by, Participants (contains any: chọn nhiều người dự, gõ để tìm, dòng Me là mình; danh sách lấy từ cột Participants của các meeting đang tải, kể cả người lạ, thành viên kèm email như Asana); Sort Newest, Oldest, Title A→Z (khác Newest thì nút ghi "Sorts: 1" kèm ✕ về Newest, như các view khác). Các cột giãn đều hết bề ngang (Meeting gấp đôi cột khác).<br>4. Người dùng bấm một dòng: mở trang `/meetings/{id}`. |
| **Luồng sự kiện phụ** | 2a. My tasks: khung Upcoming ở trên (BR11.09); Upcoming trống có "Add a calendar". Dự án: khung Upcoming meetings của dự án (BR11.11), bảng có tiêu đề Meetings.<br>2b. Chưa kết nối Google hoặc cần kết nối lại: banner Connect Google Meet.<br>3a. Menu ⋯ của dòng: Open, Move to project (dự án mình sửa được), Make private (người tạo), Delete.<br>3b. Bánh răng (My tasks) mở hộp Meeting settings: Transcription (Google Meet: kết nối, Reconnect, Disconnect; Record in this browser: trình duyệt có ghi được không), Calendar (nguồn của Upcoming, Manage calendars, Add a calendar mở Settings › Integrations tại chỗ). |
| **Luồng sự kiện lỗi** | 2c. Không phải thành viên dự án: 403. |

![Sơ đồ hoạt động UC11.01 – Xem view Meetings](tai-nguyen/hoat-dong/UC11.01_Xem_view_Meetings.png)

*Hình 2.57. Sơ đồ hoạt động UC11.01 – Xem view Meetings*

##### UC11.02. Lấy biên bản từ Google Meet

**Bảng 2.49. Đặc tả Use-case UC11.02 — Lấy biên bản từ Google Meet**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC11.02 — Lấy biên bản từ Google Meet** |
| **Mô tả** | Cho phép bộ lập lịch thực hiện chức năng lấy biên bản từ Google Meet. Quy tắc liên quan: BR11.04, -6.. |
| **Tác nhân** | - Bộ lập lịch<br>- Google (Meet API)<br>- Gemini |
| **Tiền điều kiện** | - Người dùng đã kết nối Google có quyền Meet.<br>- Cuộc họp bật Transcript và chọn đúng ngôn ngữ. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. `meet:import` chạy mỗi 10 phút.<br>2. Hệ thống đọc các cuộc họp vừa kết thúc có bản chép lời xong (BR11.04).<br>3. Hệ thống tạo meeting cá nhân `processing`, nối sự kiện lịch theo mã phòng.<br>4. Job viết biên bản và gợi ý (BR11.06).<br>5. Hệ thống báo Inbox; meeting `ready`. |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | 2a. Bản chép lời chưa xong: để lần sau.<br>2b. Mất quyền: báo Inbox cần kết nối lại, dừng nhập tới khi kết nối lại.<br>4a. Gemini lỗi: `failed`, báo Inbox, người dùng bấm Try again. |

![Sơ đồ hoạt động UC11.02 – Lấy biên bản từ Google Meet](tai-nguyen/hoat-dong/UC11.02_Lay_bien_ban_Google_Meet.png)

*Hình 2.58. Sơ đồ hoạt động UC11.02 – Lấy biên bản từ Google Meet*

##### UC11.03. Tự ghi âm cuộc họp (Record now)

**Bảng 2.50. Đặc tả Use-case UC11.03 — Tự ghi âm cuộc họp (Record now)**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC11.03 — Tự ghi âm cuộc họp (Record now)** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng tự ghi âm cuộc họp (Record now). Thực hiện tại màn hình: `meetings/show` (thanh ghi âm, hộp xin phép). Quy tắc liên quan: BR11.05, -6, -7. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Chrome hoặc Edge trên máy tính.<br>- Ở dự án cần quyền Biên tập (Viewer, dự án lưu trữ không có nút). |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng bấm Record now (view Meetings; trong dự án thì meeting gắn dự án đó) hoặc Record ở một cuộc họp Upcoming (gắn sự kiện lịch: tên, người dự).<br>2. Hệ thống tạo meeting `recording` (`POST /meetings/record`), mở trang meeting.<br>3. Hộp "Record this meeting" hướng dẫn chọn tab họp và bật "Also share tab audio"; người dùng tick đã báo mọi người, bấm Start recording, chọn tab.<br>4. Trình duyệt gửi đoạn 30 giây (`POST /meetings/{id}/chunks`); trang hiện chấm đỏ và đồng hồ.<br>5. Người dùng bấm Stop (`POST /meetings/{id}/finish`).<br>6. Hệ thống chuyển `processing`, job chép lời từng phần rồi viết biên bản; trang hỏi lại trạng thái mỗi 5 giây. |
| **Luồng sự kiện phụ** | 1a. Record ở Upcoming của dự án, hoặc ở My tasks với cuộc họp thuộc dự án mình sửa được: meeting thuộc dự án đó (BR11.11).<br>3a. Không chia sẻ âm thanh tab: hỏi có ghi chỉ micro không.<br>4a. Tải lại, đóng tab rồi mở lại: Ghi tiếp (`POST /meetings/{id}/parts`) hoặc Kết thúc.<br>4b. Dừng chia sẻ tab: bản ghi tự tạm dừng.<br>4c. Gần 2 giờ: báo trước 5 phút; đủ giờ thì dừng.<br>4d. Bỏ dở 30 phút: `meetings:close-stale` tự kết thúc (BR11.07). |
| **Luồng sự kiện lỗi** | 2a. Đang có bản ghi mở: "You are already recording … Stop it first." 4e. Quá giới hạn dung lượng, số phần: báo dừng để lấy biên bản.<br>4f. Mất đăng nhập (401, 419): giữ đoạn, báo đăng nhập lại.<br>5a. Chưa có đoạn nào: xóa meeting, về view Meetings.<br>6a. Không nghe được lời nào: `failed` "Kairo could not hear any speech in the recording." |

![Sơ đồ hoạt động UC11.03 – Tự ghi âm cuộc họp (Record now)](tai-nguyen/hoat-dong/UC11.03_Tu_ghi_am_cuoc_hop.png)

*Hình 2.59. Sơ đồ hoạt động UC11.03 – Tự ghi âm cuộc họp (Record now)*

##### UC11.04. Xem biên bản, duyệt việc gợi ý

**Bảng 2.51. Đặc tả Use-case UC11.04 — Xem biên bản, duyệt việc gợi ý**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC11.04 — Xem biên bản, duyệt việc gợi ý** |
| **Mô tả** | Cho phép thành viên dự án của meeting thực hiện chức năng xem biên bản, duyệt việc gợi ý. Thực hiện tại màn hình: `meetings/show`. Quy tắc liên quan: BR11.02, -3, -8, BR02.09. |
| **Tác nhân** | - thành viên dự án của meeting (cá nhân: người tạo); sửa<br>- duyệt: Biên tập trở lên |
| **Tiền điều kiện** | - Xem được meeting. |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | 1. Người dùng mở `/meetings/{id}`: thanh đầu, thanh thông tin (giờ, nguồn, người tổ chức, người dự, link họp, ô chọn dự án hoặc Private), biên bản sửa được (editor không có tệp), việc gợi ý, việc đã tạo, bản chép lời thu gọn (người nói, mốc giờ).<br>2. Người dùng sửa tên, người (danh sách người gán được), hạn của gợi ý.<br>3. Người dùng bấm Add hoặc Add all (`POST /meetings/{id}/suggestions`).<br>4. Hệ thống tạo việc (BR11.03), danh sách Tasks hiện việc mới. |
| **Luồng sự kiện phụ** | 3a. Dismiss (`DELETE /meetings/{id}/suggestions/{suggestion}`): bỏ gợi ý.<br>1a. Regenerate minutes, Try again (`POST /meetings/{id}/regenerate`, 10 lần/phút): viết lại từ bản chép lời, hoặc chép lời lại phần còn thiếu khi tệp âm thanh còn.<br>1b. Đổi dự án ở ô chọn (`PATCH /meetings/{id}`). |
| **Luồng sự kiện lỗi** | 3b. Gợi ý đã được người khác xử lý: báo tải lại trang.<br>3c. Người gán không còn hợp lệ: 422 theo luật giao việc.<br>1c. Chưa có bản chép lời (đang ghi, chưa có âm thanh): Regenerate báo "This meeting has no transcript yet." 1d. Viewer, dự án lưu trữ: chỉ xem. |

![Sơ đồ hoạt động UC11.04 – Xem biên bản, duyệt việc gợi ý](tai-nguyen/hoat-dong/UC11.04_Xem_bien_ban_duyet_goi_y.png)

*Hình 2.60. Sơ đồ hoạt động UC11.04 – Xem biên bản, duyệt việc gợi ý*

##### UC11.05. Gắn meeting vào dự án, đưa về cá nhân

**Bảng 2.52. Đặc tả Use-case UC11.05 — Gắn meeting vào dự án, đưa về cá nhân**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC11.05 — Gắn meeting vào dự án, đưa về cá nhân** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng gắn meeting vào dự án, đưa về cá nhân. Quy tắc liên quan: BR11.01.. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Sửa được meeting. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng chọn Move to project (menu ⋯ hoặc ô chọn ở trang meeting), hoặc ở view Meetings của dự án bấm Add meeting recap và chọn meeting cá nhân đã ghi xong của mình.<br>2. Hệ thống kiểm quyền Biên tập ở dự án đích, gắn meeting và page biên bản vào dự án.<br>3. Thành viên dự án thấy meeting; gợi ý mới gán được cho thành viên dự án. |
| **Luồng sự kiện phụ** | 1a. Make private (người tạo): meeting và biên bản về cá nhân. |
| **Luồng sự kiện lỗi** | 2a. Dự án không sửa được: 422 "You can only move a meeting to a project you can edit." 1b. Không phải người tạo mà chọn Private: 422. |

![Sơ đồ hoạt động UC11.05 – Gắn meeting vào dự án, đưa về cá nhân](tai-nguyen/hoat-dong/UC11.05_Gan_meeting_vao_du_an.png)

*Hình 2.61. Sơ đồ hoạt động UC11.05 – Gắn meeting vào dự án, đưa về cá nhân*

##### UC11.06. Xóa meeting

**Bảng 2.53. Đặc tả Use-case UC11.06 — Xóa meeting**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC11.06 — Xóa meeting** |
| **Mô tả** | Cho phép người tạo thực hiện chức năng xóa meeting. Quy tắc liên quan: BR11.10, BR15.07.. |
| **Tác nhân** | - người tạo<br>- Chủ dự án |
| **Tiền điều kiện** | - Có quyền xóa (BR11.01). |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng bấm Delete (menu ⋯ hoặc trang meeting).<br>2. Hệ thống hỏi "Its transcript is deleted for good; the minutes go to Trash. Tasks made from it stay." 3. Người dùng đồng ý; hệ thống xóa theo BR11.10, toast "Meeting deleted". |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | - Chưa đăng nhập chuyển về trang đăng nhập; không đủ quyền trả 403; dữ liệu không hợp lệ trả 422 kèm thông báo lỗi theo trường. |

![Sơ đồ hoạt động UC11.06 – Xóa meeting](tai-nguyen/hoat-dong/UC11.06_Xoa_meeting.png)

*Hình 2.62. Sơ đồ hoạt động UC11.06 – Xóa meeting*

##### UC11.07. Lên lịch họp cho dự án (Schedule meeting)

**Bảng 2.54. Đặc tả Use-case UC11.07 — Lên lịch họp cho dự án (Schedule meeting)**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC11.07 — Lên lịch họp cho dự án (Schedule meeting)** |
| **Mô tả** | Cho phép biên tập trở lên thực hiện chức năng lên lịch họp cho dự án (Schedule meeting). Thực hiện tại màn hình: `shared/meetings` (hộp Schedule meeting). Quy tắc liên quan: BR11.11. |
| **Tác nhân** | - Biên tập trở lên<br>- Google Calendar |
| **Tiền điều kiện** | - Dự án chưa lưu trữ.<br>- Đã kết nối Google có quyền ghi lịch. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Ở view Meetings của dự án, người dùng bấm Schedule meeting.<br>2. Hộp hiện Title, Date (bộ chọn ngày, từ hôm nay), Start–End (ô 24 giờ bước 15 phút, mặc định nửa giờ tới, dài 1 giờ; dời Start thì End giữ độ dài), Guests là thành viên dự án (tick sẵn, Select all / Clear all), Add a Google Meet link (bật sẵn), Agenda, dòng "Invites are sent from <email Google>".<br>3. Người dùng bấm Schedule (`POST /meetings/schedule`).<br>4. Hệ thống tạo sự kiện trên Google Calendar, gửi lời mời, lưu cuộc họp của dự án (BR11.11).<br>5. Khung Upcoming meetings của dự án hiện cuộc họp mới, toast "<tên> scheduled. Invites are on their way." |
| **Luồng sự kiện phụ** | 1a. Chưa kết nối Google hoặc thiếu quyền: hộp chỉ có lời mời Connect Google / Reconnect Google.<br>5a. Đến 5 phút trước giờ họp: dòng có Record (UC11.03).<br>5b. Người lên lịch mở menu ⋯ › Edit meeting…: hộp Edit meeting, Save (`PATCH /meetings/upcoming/{id}`), toast "<tên> updated. Guests get the change." 5c. Người lên lịch chọn Cancel meeting: hỏi xác nhận "It is deleted from Google Calendar and the guests get a cancellation.", `POST /meetings/upcoming/{id}/cancel`, toast "Meeting cancelled".<br>5d. Remove from project (BR11.11): hỏi xác nhận, `DELETE /meetings/upcoming/{id}`. |
| **Luồng sự kiện lỗi** | 3a. Thiếu tên, giờ kết thúc không sau giờ bắt đầu: nút Schedule mờ kèm lý do.<br>4a. Khách không phải thành viên: 422 "Guests must be members of this project." 4b. Giờ đã qua: 422.<br>4c. Google từ chối hoặc không kết nối được: 422, không lưu gì.<br>4d. Viewer: 422; người ngoài: 403.<br>5e. Không phải người lên lịch mà gọi Edit, Cancel: 422.<br>5f. Sự kiện đã hủy ở Google mà bấm Save: gỡ khỏi dự án, báo "This meeting was already cancelled in Google Calendar." |

![Sơ đồ hoạt động UC11.07 – Lên lịch họp cho dự án (Schedule meeting)](tai-nguyen/hoat-dong/UC11.07_Len_lich_hop_du_an.png)

*Hình 2.63. Sơ đồ hoạt động UC11.07 – Lên lịch họp cho dự án (Schedule meeting)*

##### UC11.08. Gắn cuộc họp sắp tới vào dự án (Add to project)

**Bảng 2.55. Đặc tả Use-case UC11.08 — Gắn cuộc họp sắp tới vào dự án (Add to project)**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC11.08 — Gắn cuộc họp sắp tới vào dự án (Add to project)** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng gắn cuộc họp sắp tới vào dự án (Add to project). Quy tắc liên quan: BR11.09, BR11.11.. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Cuộc họp ở Upcoming của My tasks (lịch của mình), chưa thuộc dự án.<br>- Có dự án mình sửa được. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng mở menu ⋯ của dòng Upcoming, chọn Add to project….<br>2. Hộp chọn dự án (dự án mình sửa được).<br>3. Người dùng bấm Add (`POST /meetings/upcoming`).<br>4. Hệ thống lưu cuộc họp của dự án (BR11.11); dòng có nhãn dự án, toast "Added to <dự án>". |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | 3a. Sự kiện không phải của mình: 404.<br>3b. Không còn là cuộc họp sắp tới: 422.<br>3c. Dự án không sửa được: 422. |

![Sơ đồ hoạt động UC11.08 – Gắn cuộc họp sắp tới vào dự án (Add to project)](tai-nguyen/hoat-dong/UC11.08_Gan_cuoc_hop_sap_toi_vao_du_an.png)

*Hình 2.64. Sơ đồ hoạt động UC11.08 – Gắn cuộc họp sắp tới vào dự án (Add to project)*

#### Phân hệ 12. Thông báo

##### UC12.01. Cài đặt thông báo, gửi email thử

**Bảng 2.56. Đặc tả Use-case UC12.01 — Cài đặt thông báo, gửi email thử**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC12.01 — Cài đặt thông báo, gửi email thử** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng cài đặt thông báo, gửi email thử. Thực hiện tại màn hình: Settings › Notifications. Quy tắc liên quan: BR12.01, BR12.02, FR36. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đã đăng nhập. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Mở Settings › Notifications.<br>2. Hệ thống hiện Browser notifications; Email notifications chia ba nhóm: Updates on your work (When work is assigned to you, Due date reminders với bốn mốc trên một dòng, When work you are waiting on is done, When work you assigned is completed), Communication (Someone mentions @tên, When comments or messages are posted), Summaries (Your day every morning, Start-of-day review, Weekly overdue tasks); Do not disturb (Pause notifications, Schedule: khung giờ, ngày nghỉ).<br>3. Người dùng bật tắt; hệ thống lưu ngay từng ô (`PATCH /settings/notifications`, chỉ nhận các khóa cho phép), toast "Notification settings saved". |
| **Luồng sự kiện phụ** | 2a. Browser notifications: bấm Allow xin quyền trình duyệt, được quyền thì bật; trình duyệt đã chặn thì nút mờ kèm hướng dẫn.<br>3a. Pause notifications chọn một mốc; Resume bật lại.<br>3b. Send a test email: gửi email mẫu tới địa chỉ của mình, toast báo đã gửi. |
| **Luồng sự kiện lỗi** | 3c. Lưu lỗi: công tắc trở về như cũ, toast lỗi.<br>3d. Gửi email thử lỗi: "We couldn't send the test email. Try again in a minute."<br>3e. Quá 5 lần gửi thử mỗi phút: 429. |

![Sơ đồ hoạt động UC12.01 – Cài đặt thông báo, gửi email thử](tai-nguyen/hoat-dong/UC12.01_Cai_dat_thong_bao_gui_email_thu.png)

*Hình 2.65. Sơ đồ hoạt động UC12.01 – Cài đặt thông báo, gửi email thử*

##### UC12.02. Gửi email nhắc theo hạn, email buổi sáng, email gom

**Bảng 2.57. Đặc tả Use-case UC12.02 — Gửi email nhắc theo hạn, email buổi sáng, email gom**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC12.02 — Gửi email nhắc theo hạn, email buổi sáng, email gom** |
| **Mô tả** | Cho phép bộ lập lịch thực hiện chức năng gửi email nhắc theo hạn, email buổi sáng, email gom. Thực hiện tại màn hình: không có (email `mail/reminders`, `your-day`, `mentions`, `weekly`). Quy tắc liên quan: BR09.01, BR12.01, BR12.02, BR16.01, NFR06, NFR08. |
| **Tác nhân** | - Bộ lập lịch (mỗi phút, `withoutOverlapping`) |
| **Tiền điều kiện** | - Có người dùng không bị khóa. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Bộ lập lịch chạy `notifications:send`; với mỗi người không bị khóa, không đang Pause, chạy bốn bước độc lập.<br>2. Nhắc theo hạn: lúc này được gửi (BR12.02) thì tính các mốc đang bật theo BR12.01; mốc đã tới giờ, còn hiệu lực, chưa có trong `reminder_logs` thì ghi log rồi gửi một email gom các mốc đó.<br>3. Your day: lúc được gửi, đã qua đầu ngày làm, `daily_digest_sent_on` khác hôm nay → giành quyền bằng UPDATE có điều kiện, có nội dung thì gửi (BR12.02).<br>4. Email gom: lúc được gửi, đã qua 2 giờ từ `inbox_digest_sent_at`, có dòng mới theo công tắc → giành quyền, gửi.<br>5. Weekly overdue tasks: tuần này chưa gửi, đã qua đầu ngày làm, có việc quá hạn → gửi. |
| **Luồng sự kiện phụ** | 2a. Mốc rơi vào lúc không làm phiền: lùi sớm hơn (trước hạn) hoặc chờ khung kế tiếp (When due), gom với nhắc khác cùng lúc.<br>2b. Dời hạn: mốc tính lại theo hạn mới; mốc đã gửi của hạn cũ không gửi lại. |
| **Luồng sự kiện lỗi** | 2c. Việc đã xong, bỏ hạn, dự án lưu trữ, tài khoản bị khóa: không gửi (BR12.01, BR16.01).<br>- 3a, 5a. Không có gì để báo: không gửi, ngày (tuần) coi như đã xử lý.<br>4a. Dịch vụ gửi email lỗi: giao dịch hoàn lại (log, mốc giành quyền), ghi lỗi, các email khác vẫn đi, lần chạy sau thử lại.<br>1a. Hai lần chạy chồng nhau: khóa duy nhất của `reminder_logs` và UPDATE có điều kiện chặn gửi trùng. |

![Sơ đồ hoạt động UC12.02 – Gửi email nhắc theo hạn, email buổi sáng, email gom](tai-nguyen/hoat-dong/UC12.02_Gui_email_nhac_va_tong_hop.png)

*Hình 2.66. Sơ đồ hoạt động UC12.02 – Gửi email nhắc theo hạn, email buổi sáng, email gom*

##### UC12.03. Xem Inbox (thông báo)

**Bảng 2.58. Đặc tả Use-case UC12.03 — Xem Inbox (thông báo)**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC12.03 — Xem Inbox (thông báo)** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng xem Inbox (thông báo). Thực hiện tại màn hình: Inbox. Quy tắc liên quan: BR12.03; BR02.03, BR02.11, BR09.01, BR13.03, BR13.10; FR08; US04, US05. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đã đăng nhập. |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | 1. Mở Inbox: một cột giữa, nhóm Today / Past 7 days / Earlier theo lúc đến (múi giờ Profile); dòng chưa đọc có chấm và chữ đậm.<br>2. Chọn tab Activity (mọi dòng chưa lưu trữ), Bookmarks, Archive, @Mentioned (tab ghi trên URL `?tab=`).<br>3. Tùy chọn Filter (Unread; loại Email, Assigned to me, Calendar, Comments, Mentions, Unblocked, Added to projects, Meetings), Sort Newest/Oldest, Density Detailed/Compact.<br>4. Bấm một dòng: hệ thống đánh dấu đã đọc và mở việc ở trang của nó (`?task=`; việc con mở panel việc cha), dòng `added` mở dự án, dòng `calendar_batch` mở My tasks. |
| **Luồng sự kiện phụ** | 4a. Rê chuột, ⋯ › Mark as unread / Mark as read.<br>4b. Bookmark: dòng hiện ở tab Bookmarks.<br>4c. Archive: dòng sang tab Archive (ở tab Archive nút thành Move to Inbox).<br>4d. Menu ⋯ của trang: Mark all as read, Archive all.<br>4e. Detailed: dòng `calendar_batch` kể tối đa 5 việc bằng bullet, thêm "and N more".<br>4f. Phím J/K, Enter, E, U, A/D (). |
| **Luồng sự kiện lỗi** | - Chưa đăng nhập chuyển về trang đăng nhập; không đủ quyền trả 403; dữ liệu không hợp lệ trả 422 kèm thông báo lỗi theo trường. |

![Sơ đồ hoạt động UC12.03 – Xem Inbox (thông báo)](tai-nguyen/hoat-dong/UC12.03_Xem_Inbox.png)

*Hình 2.67. Sơ đồ hoạt động UC12.03 – Xem Inbox (thông báo)*

#### Phân hệ 13. Tích hợp và nhập xuất

##### UC13.01. Thêm, sửa, xóa nguồn lịch

**Bảng 2.59. Đặc tả Use-case UC13.01 — Thêm, sửa, xóa nguồn lịch**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC13.01 — Thêm, sửa, xóa nguồn lịch** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng thêm, sửa, xóa nguồn lịch. Thực hiện tại màn hình: Settings › Integrations, ngăn Calendars. Quy tắc liên quan: BR13.01, BR13.03, BR13.02, BR13.06, FR32; NFR04, NFR05. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đã đăng nhập.<br>- Có link `.ics`, hoặc đã kết nối Google có quyền đọc lịch. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Mở Settings › Integrations (hoặc nút + ở ngăn Calendars, Add a calendar ở Meeting), bấm Add calendar.<br>2. Chọn From: A link (.ics) và dán link, hoặc My Google calendars và chọn lịch (lịch đã thêm có dấu).<br>3. Đặt Name, Color, Type (Event hoặc Task), Sync every.<br>4. Bấm Add calendar.<br>5. Hệ thống kiểm tra trùng (BR13.02), tải thử như UC13.02 (Google: BR13.06).<br>6. Tải được: lưu nguồn (link mã hóa, NFR05) và sự kiện; nguồn Task tạo việc cho sự kiện từ hôm nay (BR13.03). |
| **Luồng sự kiện phụ** | 2a. Chưa kết nối Google hoặc thiếu quyền: báo cách cấp, nút Connect Google.<br>1a. Edit: sửa Name, Color, Type, Sync every, Only/Skip events containing; đổi Type chỉ áp dụng cho sự kiện mới; đổi bộ lọc thì đồng bộ ngay.<br>1b. Delete: xóa mềm vào Trash của người xóa kèm Undo ("… deleted. Tasks made from it stay"); sự kiện không còn hiện, việc đã tạo vẫn giữ (BR15.07). Khôi phục từ Trash không đồng bộ ngay, chờ lượt của Bộ lập lịch. |
| **Luồng sự kiện lỗi** | 5a. Link sai, không phải iCalendar, quá giới hạn, địa chỉ nội bộ; lịch Google không còn trong danh sách; trùng lịch; link iCal của lịch chính khi đang ghi hạn: 422, câu lỗi chỉ có tên máy chủ, không lưu gì (NFR04). |

![Sơ đồ hoạt động UC13.01 – Thêm, sửa, xóa nguồn lịch](tai-nguyen/hoat-dong/UC13.01_Them_sua_xoa_nguon_lich.png)

*Hình 2.68. Sơ đồ hoạt động UC13.01 – Thêm, sửa, xóa nguồn lịch*

##### UC13.02. Đồng bộ nguồn lịch

**Bảng 2.60. Đặc tả Use-case UC13.02 — Đồng bộ nguồn lịch**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC13.02 — Đồng bộ nguồn lịch** |
| **Mô tả** | Cho phép bộ lập lịch thực hiện chức năng đồng bộ nguồn lịch. Thực hiện tại màn hình: ngăn Calendars, Settings › Integrations. Quy tắc liên quan: BR13.01, BR13.03, FR32, FR33; NFR04–NFR06, NFR08. |
| **Tác nhân** | - Bộ lập lịch (`calendars:sync` mỗi 5 phút, nguồn tới lượt theo BR13.02)<br>- Người dùng (Sync ở ngăn Calendars; Sync now, Sync all ở Settings › Integrations); phụ: Máy chủ nguồn `.ics`<br>- Google Calendar API |
| **Tiền điều kiện** | - Nguồn chưa bị xóa.<br>- Chủ nguồn không bị khóa (khi do Bộ lập lịch). |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Hệ thống tải: link `.ics` (giải mã link, NFR04) hoặc Calendar API.<br>2. Mở rộng sự kiện lặp, lọc theo BR13.01 và bộ lọc tiêu đề.<br>3. Trong một giao dịch: cập nhật theo khóa, thêm sự kiện mới, xóa sự kiện mất; nguồn Task tạo việc cho sự kiện mới từ hôm nay và ghi một dòng `calendar_batch` (BR13.03).<br>4. Ghi `last_synced_at`, xóa `last_error`. |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | 1a. Tải, phân tích lỗi, Google từ chối: giữ sự kiện cũ, ghi `last_error` (NFR05, NFR08); ngăn Calendars có chấm cảnh báo và hộp lỗi, Settings có nhãn Sync failed.<br>3a. Lỗi giữa giao dịch: hoàn tác cả lần đồng bộ, ghi `last_error`. |

![Sơ đồ hoạt động UC13.02 – Đồng bộ nguồn lịch](tai-nguyen/hoat-dong/UC13.02_Dong_bo_nguon_lich.png)

*Hình 2.69. Sơ đồ hoạt động UC13.02 – Đồng bộ nguồn lịch*

##### UC13.03. Chuyển sự kiện thành việc; ẩn, bỏ ẩn sự kiện

**Bảng 2.61. Đặc tả Use-case UC13.03 — Chuyển sự kiện thành việc; ẩn, bỏ ẩn sự kiện**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC13.03 — Chuyển sự kiện thành việc; ẩn, bỏ ẩn sự kiện** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng chuyển sự kiện thành việc; ẩn, bỏ ẩn sự kiện. Thực hiện tại màn hình: Schedule, Planner, ngăn Calendars. Quy tắc liên quan: BR02.02, BR06.04, BR06.01, BR13.01, BR13.03, BR13.04, FR33. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Sự kiện thuộc nguồn của mình (không thì 404, nguồn trong Trash cũng 404). |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Chọn sự kiện: menu sự kiện trên lưới Schedule hoặc dòng Planner (Convert to task), hoặc nút + ở dòng của ngăn Calendars.<br>2. Hệ thống tạo việc theo BR13.03 (trả 201 kèm khối giờ nếu có, để Planner và lưới hiện ngay).<br>3. Ngăn Calendars báo "“<tên>” is in My tasks"; sự kiện rời lưới giờ, không còn tính bận. |
| **Luồng sự kiện phụ** | 1a. Nguồn Event: nút ẩn (trừ khi sự kiện đã có việc), gọi thẳng thì 422.<br>1b. Hide: ẩn đúng sự kiện đó (`PATCH /calendar-events/{event}` `{hidden: true}`), theo BR13.04.<br>1c. Unhide: bấm nút mắt gạch ở ngăn Calendars.<br>2a. Sự kiện đã có việc (không trong Trash): không tạo thêm, trả 200 kèm việc đó; ngăn Calendars báo "Already a task: “<tên>”", Planner và Schedule hiện Open task thay Convert.<br>2b. Có việc cá nhân `todo` trùng tên chưa gắn sự kiện: gắn vào việc đó. |
| **Luồng sự kiện lỗi** | 2c. Việc cũ của sự kiện đang trong Trash: tạo việc mới. |

![Sơ đồ hoạt động UC13.03 – Chuyển sự kiện thành việc; ẩn, bỏ ẩn sự kiện](tai-nguyen/hoat-dong/UC13.03_Chuyen_su_kien_thanh_viec.png)

*Hình 2.70. Sơ đồ hoạt động UC13.03 – Chuyển sự kiện thành việc; ẩn, bỏ ẩn sự kiện*

##### UC13.04. Kết nối, cấp thêm quyền, ngắt kết nối Google

**Bảng 2.62. Đặc tả Use-case UC13.04 — Kết nối, cấp thêm quyền, ngắt kết nối Google**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC13.04 — Kết nối, cấp thêm quyền, ngắt kết nối Google** |
| **Mô tả** | Cho phép người dùng; phụ: google oauth thực hiện chức năng kết nối, cấp thêm quyền, ngắt kết nối Google. Thực hiện tại màn hình: Settings › Integrations. Quy tắc liên quan: BR13.05. |
| **Tác nhân** | - Người dùng; phụ: Google OAuth |
| **Tiền điều kiện** | - Máy chủ có `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Ở Settings › Integrations bấm Connect (hoặc Connect Google ở Integrations, Meeting).<br>2. Hệ thống tạo `state` ngẫu nhiên trong session, chuyển sang màn cho phép của Google.<br>3. Google trả về `GET /google/callback`; hệ thống so `state`, đổi mã lấy token, lưu kết nối (BR13.05).<br>4. Quay về trang xuất phát (`back` chỉ nhận meetings, apps (Integrations), calendars) với "Google connected (<email>)."; Settings › Integrations liệt kê quyền đã cấp. |
| **Luồng sự kiện phụ** | 1a. Thiếu quyền: nút Allow the rest; quyền bị thu hồi: Reconnect.<br>1b. Disconnect: theo BR13.05. |
| **Luồng sự kiện lỗi** | 2a. Chưa cấu hình OAuth, 3a. `state` sai hoặc hết hạn, 3b. bấm Hủy, 3c. không cấp quyền Meet, đọc lịch hay Drive (BR13.12) hoặc không có refresh token: quay về kèm thông báo, không lưu. |

![Sơ đồ hoạt động UC13.04 – Kết nối, cấp thêm quyền, ngắt kết nối Google](tai-nguyen/hoat-dong/UC13.04_Ket_noi_Google.png)

*Hình 2.71. Sơ đồ hoạt động UC13.04 – Kết nối, cấp thêm quyền, ngắt kết nối Google*

##### UC13.05. Chuyển nguồn link iCal Google sang Calendar API

**Bảng 2.63. Đặc tả Use-case UC13.05 — Chuyển nguồn link iCal Google sang Calendar API**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC13.05 — Chuyển nguồn link iCal Google sang Calendar API** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng chuyển nguồn link iCal Google sang Calendar API. Thực hiện tại màn hình: Settings › Integrations. Quy tắc liên quan: BR13.06. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Nguồn là link iCal của Google (`switchable`).<br>- Đã kết nối Google có quyền danh sách lịch, đọc lịch. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Ở Settings › Integrations mở menu của nguồn, bấm Sync through Google.<br>2. Hệ thống tìm lịch trùng id trong danh sách lịch Google, đọc thử sự kiện.<br>3. Trong một giao dịch: đặt `google_calendar_id`, xóa `url`, đồng bộ (sự kiện cũ khớp khóa nên giữ nguyên). |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | 2a. Lịch không có trong danh sách của tài khoản đã kết nối, hoặc đọc lỗi: 422, nguồn không đổi. |

![Sơ đồ hoạt động UC13.05 – Chuyển nguồn link iCal Google sang Calendar API](tai-nguyen/hoat-dong/UC13.05_Chuyen_nguon_iCal_sang_Google_API.png)

*Hình 2.72. Sơ đồ hoạt động UC13.05 – Chuyển nguồn link iCal Google sang Calendar API*

##### UC13.06. Bật, tắt hiện hạn trên Google Calendar

**Bảng 2.64. Đặc tả Use-case UC13.06 — Bật, tắt hiện hạn trên Google Calendar**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC13.06 — Bật, tắt hiện hạn trên Google Calendar** |
| **Mô tả** | Cho phép người dùng; bộ lập lịch thực hiện chức năng bật, tắt hiện hạn trên Google Calendar. Thực hiện tại màn hình: Settings › Integrations, menu My tasks. Quy tắc liên quan: BR13.07. |
| **Tác nhân** | - Người dùng; Bộ lập lịch (`calendar:push` mỗi giờ)<br>- hàng đợi (job `PushGoogleCalendar`) |
| **Tiền điều kiện** | - Đã kết nối Google có quyền ghi, không cần kết nối lại. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Ở Settings › Integrations, mục Show my due dates in Google Calendar, bấm Turn on (menu My tasks › Google Calendar cũng mở trang này).<br>2. Hệ thống chuyển nguồn link iCal của lịch chính sang API, bật `push_calendar`, đưa job đối soát vào hàng đợi; báo "Kairo is adding your due dates to Google Calendar…".<br>3. Từ đó mỗi lần việc đổi, job đối soát sau 30 giây; mỗi giờ đối soát lại cho mọi người đã bật (BR13.07). |
| **Luồng sự kiện phụ** | 1a. Turn off: tắt `push_calendar`, xóa ngay mọi sự kiện Kairo, báo "Removed N Kairo events from Google Calendar." |
| **Luồng sự kiện lỗi** | 2a. Thiếu quyền ghi: báo cần Allow the rest.<br>1b. Xóa lỗi khi tắt: giữ bật để còn dọn được, báo lỗi.<br>3a. Google tạm lỗi hoặc mất quyền: job bỏ qua (mất quyền thì Settings › Integrations báo kết nối lại), lần đối soát mỗi giờ làm lại. |

![Sơ đồ hoạt động UC13.06 – Bật, tắt hiện hạn trên Google Calendar](tai-nguyen/hoat-dong/UC13.06_Hien_han_tren_Google_Calendar.png)

*Hình 2.73. Sơ đồ hoạt động UC13.06 – Bật, tắt hiện hạn trên Google Calendar*

##### UC13.07. Đăng ký lịch kế hoạch vào ứng dụng lịch

**Bảng 2.65. Đặc tả Use-case UC13.07 — Đăng ký lịch kế hoạch vào ứng dụng lịch**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC13.07 — Đăng ký lịch kế hoạch vào ứng dụng lịch** |
| **Mô tả** | Cho phép người dùng; phụ: ứng dụng lịch thực hiện chức năng đăng ký lịch kế hoạch vào ứng dụng lịch. Thực hiện tại màn hình: Settings › Schedule. Quy tắc liên quan: BR13.09; NFR05, NFR12. |
| **Tác nhân** | - Người dùng; phụ: ứng dụng lịch (Google Calendar, Apple, Outlook) |
| **Tiền điều kiện** | - Đã đăng nhập. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Mở Settings › Schedule, mục Subscribe to your plan in a calendar app, bấm Create link.<br>2. Hệ thống tạo token, vẽ lại mục (hộp vẫn mở) với "New link ready…", hiện link kèm Copy.<br>3. Người dùng dán link vào ứng dụng lịch (Google: Other calendars › From URL).<br>4. Ứng dụng lịch tải `GET /ical/{user}/{token}.ics` định kỳ (không session, không cookie), nhận lịch theo BR13.09. |
| **Luồng sự kiện phụ** | 1a. Đã có link: Reset link, xác nhận; token mới, link cũ 404 ngay. |
| **Luồng sự kiện lỗi** | 4a. Token sai, đã đổi, tài khoản bị khóa: 404.<br>4b. Quá 60 lần/phút từ một địa chỉ: 429. |

![Sơ đồ hoạt động UC13.07 – Đăng ký lịch kế hoạch vào ứng dụng lịch](tai-nguyen/hoat-dong/UC13.07_Dang_ky_lich_ke_hoach.png)

*Hình 2.74. Sơ đồ hoạt động UC13.07 – Đăng ký lịch kế hoạch vào ứng dụng lịch*

##### UC13.08. Nhận email thành việc

**Bảng 2.66. Đặc tả Use-case UC13.08 — Nhận email thành việc**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC13.08 — Nhận email thành việc** |
| **Mô tả** | Cho phép mailgun thực hiện chức năng nhận email thành việc. Thực hiện tại màn hình: My tasks, trang dự án, Inbox. Quy tắc liên quan: BR13.10, BR16.01, FR34; NFR05, NFR08. |
| **Tác nhân** | - Mailgun (Inbound Routes) |
| **Tiền điều kiện** | - Người dùng có `inbox_token`.<br>- Route Mailgun `.*@INBOUND_EMAIL_DOMAIN` gọi webhook. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Mailgun gọi `POST /webhooks/inbound-email` (ngoài nhóm `web`).<br>2. Hệ thống xác thực: `signature` = HMAC-SHA256(`timestamp` + `token`) bằng `MAILGUN_WEBHOOK_SIGNING_KEY`, `timestamp` lệch ≤ 300 giây, `token` chưa dùng (`Cache::add`, 600 giây).<br>3. Chỉ nhận trường dạng chuỗi, byte UTF-8 hỏng thay bằng ?.<br>4. Phần trước `+` của `recipient` là `x` (địa chỉ chung): tìm người theo email gửi đã xác thực (BR13.11, đọc `message-headers`, `from`); không thì là token. Dự án theo phần `p{id}` sau `+` (chỉ với địa chỉ chung); người được giao theo ô To (BR13.10).<br>5. Trong một giao dịch, với người dùng là tác nhân của nhật ký (`AuditService::as`): ghi `inbound_emails` trước, tạo việc, lưu tệp qua `DocumentService::upload`, ghi dòng Inbox (BR13.10).<br>6. Trả 200. |
| **Luồng sự kiện phụ** | 4a. Địa chỉ dự án không dùng được: việc vào My tasks, dòng `email_issue` (BR13.10). |
| **Luồng sự kiện lỗi** | 2a. Chưa đặt khóa ký, sai chữ ký, `timestamp` lệch, `token` đã dùng: 401.<br>4b. Địa chỉ lạ, địa chỉ dự án có mã cũ, người gửi không xác thực được, tài khoản khóa: bỏ qua, 200 (không lộ địa chỉ có thật hay không, BR16.01).<br>4c. Địa chỉ chung, người gửi xác thực được mà chưa gắn tài khoản: thư hướng dẫn (BR13.11), 200.<br>5a. Email đã xử lý (kể cả hai lần gọi cùng lúc, vướng khóa duy nhất): bỏ qua, 200 (NFR08).<br>5b. Tệp sai loại, quá lớn, quá 10 tệp: bỏ tệp, vẫn tạo việc.<br>5c. Lỗi khác: hoàn tác, nhả `token` để Mailgun gửi lại đúng yêu cầu đó được. |

![Sơ đồ hoạt động UC13.08 – Nhận email thành việc](tai-nguyen/hoat-dong/UC13.08_Nhan_email_thanh_viec.png)

*Hình 2.75. Sơ đồ hoạt động UC13.08 – Nhận email thành việc*

##### UC13.09. Xem, sao chép, tạo lại địa chỉ nhận email

**Bảng 2.67. Đặc tả Use-case UC13.09 — Xem, sao chép, tạo lại địa chỉ nhận email**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC13.09 — Xem, sao chép, tạo lại địa chỉ nhận email** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng xem, sao chép, tạo lại địa chỉ nhận email. Thực hiện tại màn hình: Settings › Email forwarding, menu ⌄ của dự án. Quy tắc liên quan: BR13.10, FR34; NFR05. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đã đăng nhập. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Mở Settings › Email forwarding.<br>2. Hệ thống hiện địa chỉ chung `x@…` kèm Copy, gạch đầu dòng theo Asana (Subject, body, attachments, To/Cc không Bcc, địa chỉ dự án ở menu của dự án); bảng "Emails sent from \| Create tasks in" (email chính và các email phụ đã xác minh, đều My tasks) kèm "Add or remove emails from the Account tab." (mở Settings › Account); mục **Advanced** gập sẵn (mở sẵn ngay sau khi tạo lại) chứa For Gmail auto-forwarding rules: địa chỉ có mã kèm Copy. Hộp Add tasks via email của My tasks hiện địa chỉ chung.<br>3. Bấm Copy (hiện "Copied"). |
| **Luồng sự kiện phụ** | 1a. Địa chỉ của một dự án: Chủ dự án hoặc Biên tập, dự án chưa lưu trữ, mở menu ⌄ của dự án › Add tasks via email: hộp có `x+p{id}@…` kèm Copy và cách giao việc (như Customize › Emails của Asana).<br>3a. Generate a new address, xác nhận "Yes, generate": token mới ngẫu nhiên; địa chỉ có mã cũ ngừng nhận việc ngay (địa chỉ chung không đổi). |
| **Luồng sự kiện lỗi** | - Chưa đăng nhập chuyển về trang đăng nhập; không đủ quyền trả 403; dữ liệu không hợp lệ trả 422 kèm thông báo lỗi theo trường. |

![Sơ đồ hoạt động UC13.09 – Xem, sao chép, tạo lại địa chỉ nhận email](tai-nguyen/hoat-dong/UC13.09_Quan_ly_dia_chi_nhan_email.png)

*Hình 2.76. Sơ đồ hoạt động UC13.09 – Xem, sao chép, tạo lại địa chỉ nhận email*

##### UC13.10. Gắn tệp Google Drive

**Bảng 2.68. Đặc tả Use-case UC13.10 — Gắn tệp Google Drive**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC13.10 — Gắn tệp Google Drive** |
| **Mô tả** | Cho phép người dùng; phụ: google oauth thực hiện chức năng gắn tệp Google Drive. Thực hiện tại màn hình: panel việc, List, Documents, Settings › Integrations. Quy tắc liên quan: BR13.05, BR13.12. |
| **Tác nhân** | - Người dùng; phụ: Google OAuth<br>- Google Picker |
| **Tiền điều kiện** | - Máy chủ có `GOOGLE_API_KEY`, `GOOGLE_APP_ID`.<br>- Người dùng sửa được nơi gắn (việc, dự án) hoặc là My tasks. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Bấm Google Drive (panel việc, cột Attachments, menu Add của Documents).<br>2. Trình duyệt gọi `GET /google/drive-token?return=<trang đang mở, kèm ?task= khi gắn vào việc>`; máy chủ trả access token còn hạn (tự gia hạn, không bao giờ trả refresh token), API key, app id.<br>3. Trình duyệt nạp thư viện Google (lần đầu), mở Picker.<br>4. Chọn một hay nhiều tệp, bấm Select.<br>5. Mỗi tệp gọi đường Add a link như cũ; báo "“<tên>” attached" hoặc "N files attached". |
| **Luồng sự kiện phụ** | 2a. Chưa kết nối Google, chưa có quyền Drive, hoặc cần kết nối lại: 409 kèm `/google/connect?drive=1&return=…`; trình duyệt chuyển sang Google xin riêng `drive.file` (`include_granted_scopes`), xong quay về đúng trang và việc (`return` chỉ nhận đường dẫn nội bộ).<br>4a. Bấm Cancel: không gắn gì. |
| **Luồng sự kiện lỗi** | 2b. Máy chủ chưa đặt key: 503 "Google Drive is not set up on this server".<br>2c. Google tạm lỗi: 502, báo lỗi.<br>3a. Không nạp được thư viện Google: báo lỗi, vẫn còn Add a link. |

![Sơ đồ hoạt động UC13.10 – Gắn tệp Google Drive](tai-nguyen/hoat-dong/UC13.10_Gan_tep_Google_Drive.png)

*Hình 2.77. Sơ đồ hoạt động UC13.10 – Gắn tệp Google Drive*

##### UC13.11. Xuất danh sách việc ra CSV

**Bảng 2.69. Đặc tả Use-case UC13.11 — Xuất danh sách việc ra CSV**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC13.11 — Xuất danh sách việc ra CSV** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng xuất danh sách việc ra CSV. Thực hiện tại màn hình: My tasks, Chi tiết dự án (List). Export CSV của bảng Contribution xem. Quy tắc liên quan: BR13.13, FR17. |
| **Tác nhân** | - Người dùng (My tasks); Chỉ xem trở lên (dự án) |
| **Tiền điều kiện** | - Đang mở một tab List. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | - Thực hiện thao tác theo giao diện chức năng. |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | 2a. Không có việc nào: tệp chỉ có dòng tiêu đề.<br>3a. Không phải thành viên dự án: 403. |

![Sơ đồ hoạt động UC13.11 – Xuất danh sách việc ra CSV](tai-nguyen/hoat-dong/UC13.11_Xuat_danh_sach_viec_CSV.png)

*Hình 2.78. Sơ đồ hoạt động UC13.11 – Xuất danh sách việc ra CSV*

##### UC13.12. Nhập việc từ CSV vào dự án

**Bảng 2.70. Đặc tả Use-case UC13.12 — Nhập việc từ CSV vào dự án**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC13.12 — Nhập việc từ CSV vào dự án** |
| **Mô tả** | Cho phép biên tập trở lên thực hiện chức năng nhập việc từ CSV vào dự án. Thực hiện tại màn hình: hộp Import CSV, Activity (Undo import). Quy tắc liên quan: BR13.14, BR15.04, FR20, US15. |
| **Tác nhân** | - Biên tập trở lên |
| **Tiền điều kiện** | - Dự án chưa lưu trữ. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng mở menu ⌄ của dự án › Import › CSV, tải tệp lên hoặc dán nội dung, bấm Map CSV headers.<br>2. Hệ thống đọc tệp và tự ghép cột (BR13.14).<br>3. Hộp thoại hai cột: trái là bảng ghép cột (đổi được) và giá trị mặc định Section, Assignee theo bộ lọc của view; phải là bảng xem trước từng dòng kèm lỗi, section sẽ tạo mới, số dòng hợp lệ.<br>4. Người dùng chỉnh nếu cần, bấm Import.<br>5. Hệ thống kiểm lại, trong một lô tạo việc cho mọi dòng hợp lệ, tạo section mới, ghi dòng `imported`.<br>6. Hệ thống hiện "n tasks imported · Undo" và mở List của dự án. |
| **Luồng sự kiện phụ** | 6a. Undo trong thông báo, hoặc Undo import ở dòng Activity (người nhập hoặc Chủ dự án), theo BR13.14.<br>4a. Đổi ghép cột hoặc giá trị mặc định: máy chủ kiểm lại các dòng ngay.<br>1a. Dự án mới (BR13.15): Projects › New project, đặt tên, chọn Import CSV, bấm Select file to import; hệ thống tạo dự án Blank và mở hộp Import ở dự án đó, tiếp từ bước 1. |
| **Luồng sự kiện lỗi** | 2a. Tệp sai theo BR13.14 (quá lớn, quá dài, sai đuôi, không đọc được, thiếu Title): báo lỗi, không sang bước ghép cột.<br>3a. Dòng lỗi (BR13.14): đánh dấu và bỏ qua khi nhập.<br>4b. Không có dòng hợp lệ: nút Import tắt; gọi thẳng thì 422.<br>4c. Hai cột ghép vào cùng một đích: "Each field can be matched to one column only." |

![Sơ đồ hoạt động UC13.12 – Nhập việc từ CSV vào dự án](tai-nguyen/hoat-dong/UC13.12_Nhap_viec_tu_CSV.png)

*Hình 2.79. Sơ đồ hoạt động UC13.12 – Nhập việc từ CSV vào dự án*

#### Phân hệ 14. MCP (trợ lý AI)

##### UC14.01. Kết nối ứng dụng AI với Kairo

**Bảng 2.71. Đặc tả Use-case UC14.01 — Kết nối ứng dụng AI với Kairo**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC14.01 — Kết nối ứng dụng AI với Kairo** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng kết nối ứng dụng AI với Kairo. Thực hiện tại màn hình: `mcp/authorize`. Quy tắc liên quan: BR14.01. |
| **Tác nhân** | - Người dùng<br>- Ứng dụng MCP |
| **Tiền điều kiện** | - Có tài khoản Kairo chưa bị khóa. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng thêm Kairo vào ứng dụng (URL `/mcp`).<br>2. Ứng dụng đọc `/.well-known/oauth-protected-resource`, tự đăng ký client, mở trang cấp quyền.<br>3. Chưa đăng nhập thì qua Log in rồi quay lại.<br>4. Hệ thống hiện màn Allow access: "{app} wants to access your Kairo", email đang đăng nhập, danh sách việc agent làm được, câu "Anything it deletes goes to your Trash for 30 days…", nút Deny / Allow.<br>5. Người dùng bấm Allow; ứng dụng nhận mã, đổi lấy chìa (scope `mcp:use`). |
| **Luồng sự kiện phụ** | 4a. Chuyển về `claude.ai`, `claude.com`: ghi "After you choose, you go back to …".<br>4b. Chuyển về localhost: nhắc "This is an app on your computer… Allow it only if you just started connecting Kairo from it." (tên ứng dụng do nó tự khai).<br>5a. Deny: không cấp gì. |
| **Luồng sự kiện lỗi** | 2a. Địa chỉ chuyển về ngoài danh sách: từ chối đăng ký.<br>2b. Đăng ký quá 10 lần/phút: 429. |

![Sơ đồ hoạt động UC14.01 – Kết nối ứng dụng AI với Kairo](tai-nguyen/hoat-dong/UC14.01_Ket_noi_ung_dung_AI.png)

*Hình 2.80. Sơ đồ hoạt động UC14.01 – Kết nối ứng dụng AI với Kairo*

##### UC14.02. Agent đọc và ghi dữ liệu thay người dùng

**Bảng 2.72. Đặc tả Use-case UC14.02 — Agent đọc và ghi dữ liệu thay người dùng**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC14.02 — Agent đọc và ghi dữ liệu thay người dùng** |
| **Mô tả** | Cho phép ứng dụng mcp thực hiện chức năng agent đọc và ghi dữ liệu thay người dùng. Quy tắc liên quan: BR14.02, -3, -4, -9, -10, -11.. |
| **Tác nhân** | - Ứng dụng MCP (thay Người dùng) |
| **Tiền điều kiện** | - Đã kết nối (UC14.01). |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Ứng dụng gọi `tools/list` (cả 47 tool một trang).<br>2. Gọi tool kèm tham số (ngày theo múi giờ người dùng: `YYYY-MM-DD` hoặc `YYYY-MM-DDTHH:MM`).<br>3. Hệ thống kiểm chìa, scope, khóa tài khoản, giới hạn, validate, Policy rồi chạy Service như web.<br>4. Hệ thống trả JSON có cấu trúc; tool ghi kèm `batch_id`, tool theo lô kèm kết quả từng mục. |
| **Luồng sự kiện phụ** | 4a. Tool ghi trả cảnh báo (khối giờ chồng giờ bận…) mà vẫn ghi. |
| **Luồng sự kiện lỗi** | 3a. Không chìa, chìa bị thu hồi: 401.<br>3b. Tài khoản bị khóa: 403.<br>3c. Quá 120 lần/phút: 429.<br>3d. Dữ liệu sai, không đủ quyền: lỗi tool kèm lý do (không đủ quyền thì như không tồn tại). |

![Sơ đồ hoạt động UC14.02 – Agent đọc và ghi dữ liệu thay người dùng](tai-nguyen/hoat-dong/UC14.02_Agent_doc_ghi_du_lieu.png)

*Hình 2.81. Sơ đồ hoạt động UC14.02 – Agent đọc và ghi dữ liệu thay người dùng*

##### UC14.03. Hoàn tác thao tác của agent

**Bảng 2.73. Đặc tả Use-case UC14.03 — Hoàn tác thao tác của agent**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC14.03 — Hoàn tác thao tác của agent** |
| **Mô tả** | Cho phép ứng dụng mcp thực hiện chức năng hoàn tác thao tác của agent. Quy tắc liên quan: BR14.06, BR15.04.. |
| **Tác nhân** | - Ứng dụng MCP |
| **Tiền điều kiện** | - Một tool ghi đã trả `batch_id` trong 10 phút qua. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng bảo agent gỡ thay đổi.<br>2. Agent gọi `undo` với `batch_id`.<br>3. Hệ thống kiểm (BR14.06) rồi đảo ngược cả lô như Undo trên web (BR15.04). |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | 3a. Lô của người khác hoặc quá 10 phút: 403.<br>3b. Có thay đổi sau lô: 409, gợi ý dùng History, Trash trên web.<br>3c. Lô Import: 403. |

![Sơ đồ hoạt động UC14.03 – Hoàn tác thao tác của agent](tai-nguyen/hoat-dong/UC14.03_Hoan_tac_thao_tac_agent.png)

*Hình 2.82. Sơ đồ hoạt động UC14.03 – Hoàn tác thao tác của agent*

##### UC14.04. Thêm thành viên, đổi vai trò qua agent

**Bảng 2.74. Đặc tả Use-case UC14.04 — Thêm thành viên, đổi vai trò qua agent**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC14.04 — Thêm thành viên, đổi vai trò qua agent** |
| **Mô tả** | Cho phép ứng dụng mcp thực hiện chức năng thêm thành viên, đổi vai trò qua agent. Quy tắc liên quan: BR14.07; lời mời, vai trò theo.. |
| **Tác nhân** | - Ứng dụng MCP (thay Chủ dự án) |
| **Tiền điều kiện** | - Người dùng là Chủ dự án, dự án chưa lưu trữ. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Agent gọi `update_project` với `add_members` (email, vai trò) hoặc `member_roles`, không `confirm_token`.<br>2. Hệ thống trả bản xem trước và `confirm_token`, không đổi gì.<br>3. Agent cho người dùng xem; người dùng đồng ý.<br>4. Agent gọi lại cùng tham số kèm `confirm_token`.<br>5. Hệ thống thêm thẳng người đã có tài khoản (email, Inbox), gửi thư mời 7 ngày cho người chưa có; trả kết quả và `batch_id`. |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | 4a. Mã sai, hết hạn, đã dùng hoặc tham số khác lần xem trước: lỗi, phải xem trước lại.<br>5a. Quá 30 người/ngày: từ chối.<br>5b. Thư mời không gửi được: lời mời vẫn có, kết quả liệt kê `invitation_email_failed`.<br>1a. Đổi vai trò Chủ dự án hoặc người không phải thành viên: từ chối. |

![Sơ đồ hoạt động UC14.04 – Thêm thành viên, đổi vai trò qua agent](tai-nguyen/hoat-dong/UC14.04_Them_thanh_vien_qua_agent.png)

*Hình 2.83. Sơ đồ hoạt động UC14.04 – Thêm thành viên, đổi vai trò qua agent*

##### UC14.05. Cập nhật tài liệu bằng page mới

**Bảng 2.75. Đặc tả Use-case UC14.05 — Cập nhật tài liệu bằng page mới**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC14.05 — Cập nhật tài liệu bằng page mới** |
| **Mô tả** | Cho phép ứng dụng mcp thực hiện chức năng cập nhật tài liệu bằng page mới. Quy tắc liên quan: BR14.05, -8, BR10.02.. |
| **Tác nhân** | - Ứng dụng MCP |
| **Tiền điều kiện** | - Sửa được page cũ. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Agent `get_page` lấy Markdown.<br>2. Agent `create_page` với `based_on` = page cũ; page mới cùng nơi, tên mặc định "<tên cũ> (updated <ngày>)".<br>3. Người dùng duyệt page mới trên web.<br>4. Người dùng bảo xóa bản cũ; agent `delete_page` với `replaced_by` = page mới.<br>5. Hệ thống đưa page cũ vào Trash, chuyển link và tab sang page mới trong cùng lô. |
| **Luồng sự kiện phụ** | 2a. Chỉ thêm nội dung: `update_page` với `append_markdown`. |
| **Luồng sự kiện lỗi** | 4a. `replaced_by` không phải page tạo từ page này: từ chối.<br>2b. Có người đang mở sửa (`update_page`): từ chối. |

![Sơ đồ hoạt động UC14.05 – Cập nhật tài liệu bằng page mới](tai-nguyen/hoat-dong/UC14.05_Cap_nhat_tai_lieu_bang_page_moi.png)

*Hình 2.84. Sơ đồ hoạt động UC14.05 – Cập nhật tài liệu bằng page mới*

##### UC14.06. Dùng prompt có sẵn

**Bảng 2.76. Đặc tả Use-case UC14.06 — Dùng prompt có sẵn**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC14.06 — Dùng prompt có sẵn** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng dùng prompt có sẵn. Quy tắc liên quan: BR14.09.. |
| **Tác nhân** | - Người dùng (slash command trong Claude) |
| **Tiền điều kiện** | - Đã kết nối. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng chọn prompt: `plan_my_day` (`date`), `weekly_review`, `meeting_to_tasks` (`meeting_id`, mặc định meeting mới nhất còn gợi ý), `project_report` (`project_id`, bắt buộc).<br>2. Hệ thống trả lời dặn: gọi tool nào, theo thứ tự nào; ghi gì cũng hỏi người dùng trước. Tham số chỉ nhận ngày, số. |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | - Chưa đăng nhập chuyển về trang đăng nhập; không đủ quyền trả 403; dữ liệu không hợp lệ trả 422 kèm thông báo lỗi theo trường. |

![Sơ đồ hoạt động UC14.06 – Dùng prompt có sẵn](tai-nguyen/hoat-dong/UC14.06_Dung_prompt_co_san.png)

*Hình 2.85. Sơ đồ hoạt động UC14.06 – Dùng prompt có sẵn*

##### UC14.07. Ngắt kết nối ứng dụng

**Bảng 2.77. Đặc tả Use-case UC14.07 — Ngắt kết nối ứng dụng**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC14.07 — Ngắt kết nối ứng dụng** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng ngắt kết nối ứng dụng. Thực hiện tại màn hình: Settings › Integrations › Authorized integrations (cùng mục với kết nối Google). Quy tắc liên quan: BR14.01. |
| **Tác nhân** | - Người dùng |
| **Tiền điều kiện** | - Đã cho phép ít nhất một ứng dụng. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Người dùng mở Settings › Integrations.<br>2. Hệ thống liệt kê ứng dụng còn chìa dùng được (chưa hết hạn hoặc còn refresh token): tên, ngày kết nối (chìa cũ nhất còn trong bảng), lần dùng cuối (chìa mới nhất, lệch tối đa 1 giờ).<br>3. Người dùng bấm Disconnect.<br>4. Hệ thống thu hồi mọi access token, refresh token và mã cấp quyền chưa dùng của ứng dụng đó; mất quyền ngay; "App disconnected". |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | 3a. Ứng dụng không phải của mình hoặc không còn chìa: 404. |

![Sơ đồ hoạt động UC14.07 – Ngắt kết nối ứng dụng](tai-nguyen/hoat-dong/UC14.07_Ngat_ket_noi_ung_dung.png)

*Hình 2.86. Sơ đồ hoạt động UC14.07 – Ngắt kết nối ứng dụng*

#### Phân hệ 15. Lịch sử và khôi phục

##### UC15.01. Hoàn tác thao tác vừa làm (Undo)

**Bảng 2.78. Đặc tả Use-case UC15.01 — Hoàn tác thao tác vừa làm (Undo)**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC15.01 — Hoàn tác thao tác vừa làm (Undo)** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng hoàn tác thao tác vừa làm (Undo). Thực hiện tại màn hình: toast trên mọi màn. Quy tắc liên quan: BR15.04, BR15.07, BR15.02, -3, -4, FR39. |
| **Tác nhân** | - Người dùng (thao tác của mình); người nhập hoặc Chủ dự án (Undo import ở Activity) |
| **Tiền điều kiện** | - Vừa làm một thao tác có toast Undo (BR15.05), trong vòng 60 giây. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Sau thao tác, toast hiện ở giữa đáy, ví dụ "Task 'X' deleted · Undo" hoặc "Task completed · Undo".<br>2. Người dùng bấm Undo hoặc Ctrl+Z (con trỏ không ở ô nhập liệu).<br>3. Trình duyệt chờ request của thao tác xong, gọi `POST /undo/{batch}` (nhiều lô thì ngược thứ tự).<br>4. Hệ thống kiểm tra: lô của chính người dùng, chưa quá 60 giây, còn quyền Biên tập, không ai khác sửa xen giữa.<br>5. Hệ thống đảo ngược cả lô trong một giao dịch (BR15.04), ghi dòng `restored` cho mục lấy lại.<br>6. Trang tải lại việc; toast "Undone" (hoặc "Restored"), mục về đúng chỗ cũ. |
| **Luồng sự kiện phụ** | 2a. Không bấm, toast tự ẩn hoặc bị toast sau thay: mục xóa mềm lấy lại ở Trash (UC15.04).<br>3a. Sửa hàng loạt, kéo thả: trình duyệt gửi lại giá trị cũ, không qua `/undo`.<br>3b. Toast Import: gỡ lần nhập như UC15.03 4b. |
| **Luồng sự kiện lỗi** | 4a. Quá 60 giây hoặc không phải lô của mình: 403.<br>4b. Người khác sửa xen giữa: 409, toast hiện "Someone changed this, so it can't be undone." 4c. Nơi chứa đã xóa, lưu trữ, mất quyền: 403 kèm lý do.<br>5a. Dữ liệu đã đổi không tạo lại được: 422. |

![Sơ đồ hoạt động UC15.01 – Hoàn tác thao tác vừa làm (Undo)](tai-nguyen/hoat-dong/UC15.01_Hoan_tac_Undo.png)

*Hình 2.87. Sơ đồ hoạt động UC15.01 – Hoàn tác thao tác vừa làm (Undo)*

##### UC15.02. Xem lịch sử của việc, page; khôi phục giá trị cũ

**Bảng 2.79. Đặc tả Use-case UC15.02 — Xem lịch sử của việc, page; khôi phục giá trị cũ**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC15.02 — Xem lịch sử của việc, page; khôi phục giá trị cũ** |
| **Mô tả** | Cho phép chỉ xem trở lên thực hiện chức năng xem lịch sử của việc, page; khôi phục giá trị cũ. Thực hiện tại màn hình: panel việc (All activity), History của page. Quy tắc liên quan: BR15.01, BR15.04, FR38, FR40. |
| **Tác nhân** | - Chỉ xem trở lên (xem); Biên tập trở lên (khôi phục); chủ việc<br>- page cá nhân |
| **Tiền điều kiện** | - Thấy được việc hoặc page. |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | 1. Người dùng mở tab All activity trong panel việc (cạnh Comments; việc cá nhân chỉ có tab này) hoặc nút Version history của page / biên bản họp.<br>2. Với việc: hệ thống trả dòng nhật ký (`GET /tasks/{task}/history`): người, giờ, hành động, `cũ → mới`; việc dự án trộn bình luận theo thời gian; nút Newest/Oldest đảo thứ tự; mô tả dài có View previous version.<br>3. Người dùng bấm Restore this value ở một dòng.<br>4. Hệ thống kiểm tra quyền và giá trị (BR15.04), đặt lại trường, ghi dòng mới.<br>5. Dòng mới hiện trong danh sách; panel hiện giá trị đã khôi phục. |
| **Luồng sự kiện phụ** | 2a. Page và biên bản họp (chuẩn Asana): mở modal 2 cột (`GET /pages/{page}/versions`, 30 mục/trang, chỉ tải siêu dữ liệu; bấm chọn bản cũ mới tải nội dung qua `GET /pages/{page}/versions/{version}`). Cột trái hiển thị tiêu đề và nội dung Rich Text chỉ đọc đầy đủ định dạng; cột phải nhóm theo ngày gồm Avatar, tác giả, nhãn `Current` cho bản hiện tại và giờ lưu cuối cùng (gom tự động 30 phút, BR10.02). Bấm `Restore this version` ở đáy (tắt khi đang chọn `Current`) khôi phục ngay thành phiên bản mới mà không mất bản hiện tại (`POST /pages/{page}/versions/{version}/restore`), đóng modal và hiện toast thông báo.<br>3a. Trường của việc đã bị sửa tiếp sau mốc đó: hỏi "This was changed again after this point. Restore anyway?", đồng ý thì gửi lại kèm `confirm`. |
| **Luồng sự kiện lỗi** | 3b. Chỉ xem, dự án lưu trữ, mục đang trong Trash: không có nút Restore (`restorable` false).<br>4a. Giá trị không còn hợp lệ: 422 kèm lý do. |

![Sơ đồ hoạt động UC15.02 – Xem lịch sử của việc, page; khôi phục giá trị cũ](tai-nguyen/hoat-dong/UC15.02_Lich_su_khoi_phuc_gia_tri.png)

*Hình 2.88. Sơ đồ hoạt động UC15.02 – Xem lịch sử của việc, page; khôi phục giá trị cũ*

##### UC15.03. Xem Activity của dự án

**Bảng 2.80. Đặc tả Use-case UC15.03 — Xem Activity của dự án**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC15.03 — Xem Activity của dự án** |
| **Mô tả** | Cho phép chỉ xem trở lên; chủ dự án thực hiện chức năng xem Activity của dự án. Thực hiện tại màn hình: trang dự án (panel Activity). Quy tắc liên quan: BR13.14, BR15.01, BR15.07, FR41. |
| **Tác nhân** | - Chỉ xem trở lên; Chủ dự án (Restore mục người khác xóa) |
| **Tiền điều kiện** | - Là thành viên dự án. |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | 1. Người dùng bấm nút Activity (icon `history`) ở đầu trang dự án; panel mở bên phải.<br>2. Hệ thống trả dòng nhật ký có `project_id` của dự án, mới nhất trước, 50 dòng một trang (`GET /projects/{project}/activity`); panel nhóm theo ngày, mỗi dòng ghi tên đối tượng.<br>3. Người dùng lọc theo người (không lưu, `?user=`) hoặc bấm Show older.<br>4. Người dùng bấm một dòng: việc mở panel (việc con, bình luận mở việc chứa nó), page mở ở Documents, message ở Messages. |
| **Luồng sự kiện phụ** | 1a. Từ Dashboard, danh sách việc của một người có nút "Activity of X" mở panel đã lọc theo người đó.<br>4a. Dòng xóa của mục đang trong Trash: Chủ dự án bấm Restore (`POST /trash/{type}/{id}/restore`, như UC15.04); người khác thấy tên người xóa để nhờ.<br>4b. Dòng Import CSV: người nhập hoặc Chủ dự án bấm Undo import; hộp xác nhận ghi số việc đã sửa sau khi nhập; xong thì dòng ghi đã gỡ.<br>4c. Mục đã xóa hẳn: dòng ghi tên từ `old_values` kèm "Permanently deleted", không mở được. |
| **Luồng sự kiện lỗi** | 2a. Không phải thành viên: 403. |

![Sơ đồ hoạt động UC15.03 – Xem Activity của dự án](tai-nguyen/hoat-dong/UC15.03_Xem_Activity_cua_du_an.png)

*Hình 2.89. Sơ đồ hoạt động UC15.03 – Xem Activity của dự án*

##### UC15.04. Xem Trash, khôi phục mục đã xóa

**Bảng 2.81. Đặc tả Use-case UC15.04 — Xem Trash, khôi phục mục đã xóa**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC15.04 — Xem Trash, khôi phục mục đã xóa** |
| **Mô tả** | Cho phép người dùng thực hiện chức năng xem Trash, khôi phục mục đã xóa. Thực hiện tại màn hình: Trash. Quy tắc liên quan: BR03.05, BR15.07, FR42. |
| **Tác nhân** | - Người dùng (mục mình đã xóa); Bộ lập lịch (xóa hẳn) |
| **Tiền điều kiện** | - Có mục đã xóa mềm chưa quá 30 ngày. |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | 1. Người dùng bấm nút Trash (icon `trash-2`) bên phải thanh tìm kiếm trên thanh trên.<br>2. Hệ thống liệt kê mục người dùng đã xóa ở My tasks và mọi dự án (`GET /trash`): tên, loại, ở đâu (section, việc cha, Messages, Documents…), nơi (dự án hoặc My tasks), mục xóa kèm, lúc xóa, số ngày còn lại; tìm theo tên, lọc theo nơi.<br>3. Người dùng bấm Restore.<br>4. Hệ thống kiểm tra quyền (BR15.07), khôi phục cả lô (`POST /trash/{type}/{id}/restore`).<br>5. Mục về chỗ cũ (việc về section cũ, section không còn thì về section đầu, `Task::restoring`; nguồn lịch về kèm sự kiện cũ, lần đồng bộ sau chạy theo lịch như thường); danh sách tải lại. |
| **Luồng sự kiện phụ** | 3a. Bấm một việc: panel chỉ đọc với dải "Deleted by you<br>- N days left" kèm Restore, mô tả chữ thuần, việc con, bình luận; History xem được, không có Restore this value.<br>1a. Bộ lập lịch chạy `trash:purge` mỗi ngày: xóa hẳn mục quá 30 ngày (tệp trước, rồi bình luận, message, page, việc, dự án, nguồn lịch).<br>1b. Mục người khác xóa không ở Trash của mình; Chủ dự án khôi phục từ Activity (UC15.03). |
| **Luồng sự kiện lỗi** | 3b. Nơi chứa đang trong Trash, dự án lưu trữ, mất quyền Biên tập: Restore tắt kèm lý do; gọi thẳng thì 403.<br>4a. Dữ liệu đã đổi không khôi phục được: 422. |

![Sơ đồ hoạt động UC15.04 – Xem Trash, khôi phục mục đã xóa](tai-nguyen/hoat-dong/UC15.04_Trash_khoi_phuc.png)

*Hình 2.90. Sơ đồ hoạt động UC15.04 – Xem Trash, khôi phục mục đã xóa*

#### Phân hệ 16. Quản trị

##### UC16.01. Quản lý, khóa, mở khóa tài khoản

**Bảng 2.82. Đặc tả Use-case UC16.01 — Quản lý, khóa, mở khóa tài khoản**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC16.01 — Quản lý, khóa, mở khóa tài khoản** |
| **Mô tả** | Cho phép quản trị viên thực hiện chức năng quản lý, khóa, mở khóa tài khoản. Thực hiện tại màn hình: Admin console › Users. Quy tắc liên quan: BR16.01, BR15.01, FR44, US37. |
| **Tác nhân** | - Quản trị viên |
| **Tiền điều kiện** | - Đăng nhập bằng tài khoản `role = admin`. |
| **Hậu điều kiện** | - Dữ liệu tương ứng được cập nhật nhất quán trong cơ sở dữ liệu MySQL.<br>- Đồng bộ giao diện (Live Sync khi áp dụng) và ghi nhận nhật ký kiểm toán (`audit_logs`) đối với các thao tác thay đổi dữ liệu quan trọng. |
| **Luồng sự kiện chính** | 1. Quản trị viên mở menu avatar › Admin console, tab Users; hệ thống liệt kê tài khoản (tên, email, Role, số Projects, Joined = ngày tạo, Status), xếp theo tên, 25 dòng một trang.<br>2. Quản trị viên tìm theo tên hoặc email, lọc Role (User/Admin), Status (Active/Locked); bộ lọc là form GET, giữ trong URL và link phân trang.<br>3. Quản trị viên bấm Lock ở một dòng, xác nhận.<br>4. Hệ thống đặt `is_locked`, xóa session của người đó, ghi nhật ký `locked`, báo "Locked <tên>". |
| **Luồng sự kiện phụ** | 3a. Unlock: tài khoản đăng nhập lại được, ghi `unlocked` (không hỏi xác nhận).<br>1d. Tài khoản bị khóa còn là Chủ dự án: chuyển dự án cho một Biên tập ngay dưới dòng đó (UC03.06).<br>1e. Cột Timesheet reviewer: bấm, chọn người duyệt timesheet (mặc định Project owners) ở hộp Timesheet management, Save (BR07.05). |
| **Luồng sự kiện lỗi** | 3b. Tự khóa mình: dòng của chính mình (ghi "(you)") không có nút; gọi thẳng thì báo "You can't lock your own account."<br>3c. Khóa quản trị viên cuối cùng còn hoạt động: báo "At least one administrator must stay active."<br>3d. Khóa tài khoản đã khóa: không đổi, không ghi nhật ký.<br>1d. Người không phải quản trị viên mở trang: 403. |

![Sơ đồ hoạt động UC16.01 – Quản lý, khóa, mở khóa tài khoản](tai-nguyen/hoat-dong/UC16.01_Quan_ly_khoa_mo_khoa_tai_khoan.png)

*Hình 2.91. Sơ đồ hoạt động UC16.01 – Quản lý, khóa, mở khóa tài khoản*

##### UC16.02. Xem nhật ký thao tác

**Bảng 2.83. Đặc tả Use-case UC16.02 — Xem nhật ký thao tác**

| Trường thông tin | Nội dung |
| --- | --- |
| **Tên Use-case** | **UC16.02 — Xem nhật ký thao tác** |
| **Mô tả** | Cho phép quản trị viên thực hiện chức năng xem nhật ký thao tác. Thực hiện tại màn hình: Admin console › Audit log. Quy tắc liên quan: BR16.02, BR15.01, FR45, FR38, US37. |
| **Tác nhân** | - Quản trị viên |
| **Tiền điều kiện** | - Đăng nhập bằng tài khoản quản trị. |
| **Hậu điều kiện** | - Hệ thống hiển thị chính xác dữ liệu theo đúng phạm vi phân quyền của tác nhân.<br>- Không làm thay đổi dữ liệu gốc trong cơ sở dữ liệu. |
| **Luồng sự kiện chính** | 1. Quản trị viên mở Admin console, tab Audit log.<br>2. Hệ thống liệt kê dòng nhật ký mới nhất trước, 25 dòng một trang: When (giờ theo múi giờ của quản trị viên), User (hoặc "System"), Action, Object (loại + `#mã`), IP address (hoặc "Not recorded").<br>3. Quản trị viên lọc User (Everyone, System, người đã có dòng nhật ký), Action (danh sách cố định `AuditLog::ACTIONS`), From, To (tính theo múi giờ của quản trị viên, gồm cả hai đầu); bộ lọc giữ trong URL. |
| **Luồng sự kiện phụ** | - Không có luồng sự kiện phụ. |
| **Luồng sự kiện lỗi** | 3a. Bộ lọc sai (ngày sai định dạng, To trước From, người không hợp lệ): 422.<br>1a. Người không phải quản trị viên: 403. |

![Sơ đồ hoạt động UC16.02 – Xem nhật ký thao tác](tai-nguyen/hoat-dong/UC16.02_Xem_nhat_ky_thao_tac.png)

*Hình 2.92. Sơ đồ hoạt động UC16.02 – Xem nhật ký thao tác*

### 2.2.3. Sơ đồ tuần tự (Sequence Diagram) của các Use Case

Dưới đây là bộ **75 sơ đồ tuần tự** mô tả chi tiết thông điệp trao đổi theo thời gian giữa Tác nhân, Giao diện, Controller, Policy/Service, Model/CSDL và các hệ thống ngoài cho toàn bộ 75 use case của 16 phân hệ:

#### Phân hệ 01. Tài khoản và cài đặt

![Sơ đồ tuần tự UC01.01 – Đăng ký](tai-nguyen/tuan-tu/UC01.01_DangKy.png)

*Hình 2.93. Sơ đồ tuần tự UC01.01 – Đăng ký*

![Sơ đồ tuần tự UC01.02 – Đăng nhập, đăng xuất, đặt lại mật khẩu](tai-nguyen/tuan-tu/UC01.02_DangNhapDangXuatDatLaiMatKhau.png)

*Hình 2.94. Sơ đồ tuần tự UC01.02 – Đăng nhập, đăng xuất, đặt lại mật khẩu*

![Sơ đồ tuần tự UC01.03 – Cập nhật hồ sơ và cài đặt cá nhân](tai-nguyen/tuan-tu/UC01.03_CapNhatHoSoVaCaiDatCaNhan.png)

*Hình 2.95. Sơ đồ tuần tự UC01.03 – Cập nhật hồ sơ và cài đặt cá nhân*

#### Phân hệ 02. Việc

![Sơ đồ tuần tự UC02.01 – Thêm việc hoặc mốc](tai-nguyen/tuan-tu/UC02.01_ThemViecHoacMoc.png)

*Hình 2.96. Sơ đồ tuần tự UC02.01 – Thêm việc hoặc mốc*

![Sơ đồ tuần tự UC02.02 – Tạo nhanh từ + Create](tai-nguyen/tuan-tu/UC02.02_TaoNhanhTuCreate.png)

*Hình 2.97. Sơ đồ tuần tự UC02.02 – Tạo nhanh từ + Create*

![Sơ đồ tuần tự UC02.03 – Xem, sửa chi tiết việc](tai-nguyen/tuan-tu/UC02.03_XemSuaChiTietViec.png)

*Hình 2.98. Sơ đồ tuần tự UC02.03 – Xem, sửa chi tiết việc*

![Sơ đồ tuần tự UC02.04 – Hoàn thành, mở lại việc](tai-nguyen/tuan-tu/UC02.04_HoanThanhMoLaiViec.png)

*Hình 2.99. Sơ đồ tuần tự UC02.04 – Hoàn thành, mở lại việc*

![Sơ đồ tuần tự UC02.05 – Thêm, sửa việc con](tai-nguyen/tuan-tu/UC02.05_ThemSuaViecCon.png)

*Hình 2.100. Sơ đồ tuần tự UC02.05 – Thêm, sửa việc con*

![Sơ đồ tuần tự UC02.06 – Nối, gỡ phụ thuộc giữa việc](tai-nguyen/tuan-tu/UC02.06_NoiGoPhuThuocGiuaViec.png)

*Hình 2.101. Sơ đồ tuần tự UC02.06 – Nối, gỡ phụ thuộc giữa việc*

![Sơ đồ tuần tự UC02.07 – Nhân bản việc](tai-nguyen/tuan-tu/UC02.07_NhanBanViec.png)

*Hình 2.102. Sơ đồ tuần tự UC02.07 – Nhân bản việc*

![Sơ đồ tuần tự UC02.08 – Xóa việc](tai-nguyen/tuan-tu/UC02.08_XoaViec.png)

*Hình 2.103. Sơ đồ tuần tự UC02.08 – Xóa việc*

#### Phân hệ 03. Dự án

![Sơ đồ tuần tự UC03.01 – Tạo, sửa, lưu trữ, xóa dự án](tai-nguyen/tuan-tu/UC03.01_TaoSuaLuuTruXoaDuAn.png)

*Hình 2.104. Sơ đồ tuần tự UC03.01 – Tạo, sửa, lưu trữ, xóa dự án*

![Sơ đồ tuần tự UC03.02 – Tìm, lọc, sắp xếp danh sách dự án; gắn sao](tai-nguyen/tuan-tu/UC03.02_TimLocSapXepDuAnGanSao.png)

*Hình 2.105. Sơ đồ tuần tự UC03.02 – Tìm, lọc, sắp xếp danh sách dự án; gắn sao*

![Sơ đồ tuần tự UC03.03 – Mời, thu hồi lời mời, đổi vai trò, gỡ thành viên](tai-nguyen/tuan-tu/UC03.03_MoiThuHoiDoiVaiTroGoThanhVien.png)

*Hình 2.106. Sơ đồ tuần tự UC03.03 – Mời, thu hồi lời mời, đổi vai trò, gỡ thành viên*

![Sơ đồ tuần tự UC03.04 – Tham gia dự án qua lời mời](tai-nguyen/tuan-tu/UC03.04_ThamGiaDuAnQuaLoiMoi.png)

*Hình 2.107. Sơ đồ tuần tự UC03.04 – Tham gia dự án qua lời mời*

![Sơ đồ tuần tự UC03.05 – Rời dự án](tai-nguyen/tuan-tu/UC03.05_RoiDuAn.png)

*Hình 2.108. Sơ đồ tuần tự UC03.05 – Rời dự án*

![Sơ đồ tuần tự UC03.06 – Chuyển Chủ dự án](tai-nguyen/tuan-tu/UC03.06_ChuyenChuDuAn.png)

*Hình 2.109. Sơ đồ tuần tự UC03.06 – Chuyển Chủ dự án*

![Sơ đồ tuần tự UC03.07 – Lưu và dùng mẫu thuộc tính](tai-nguyen/tuan-tu/UC03.07_LuuVaDungMauThuocTinh.png)

*Hình 2.110. Sơ đồ tuần tự UC03.07 – Lưu và dùng mẫu thuộc tính*

#### Phân hệ 04. View và tổ chức việc

![Sơ đồ tuần tự UC04.01 – Xem việc qua view; tìm, lọc, sắp xếp, nhóm; kéo thả](tai-nguyen/tuan-tu/UC04.01_XemViecQuaView.png)

*Hình 2.111. Sơ đồ tuần tự UC04.01 – Xem việc qua view; tìm, lọc, sắp xếp, nhóm; kéo thả*

![Sơ đồ tuần tự UC04.02 – Quản lý tab view, Options, Save view](tai-nguyen/tuan-tu/UC04.02_QuanLyTabViewOptionsSaveView.png)

*Hình 2.112. Sơ đồ tuần tự UC04.02 – Quản lý tab view, Options, Save view*

![Sơ đồ tuần tự UC04.03 – Thêm, đổi tên, sắp xếp, ẩn và xóa section](tai-nguyen/tuan-tu/UC04.03_ThemDoiTenXoaSection.png)

*Hình 2.113. Sơ đồ tuần tự UC04.03 – Thêm, đổi tên, sắp xếp, ẩn và xóa section*

![Sơ đồ tuần tự UC04.04 – Thêm, sửa, xóa field; Field access](tai-nguyen/tuan-tu/UC04.04_ThemSuaXoaFieldVaFieldAccess.png)

*Hình 2.114. Sơ đồ tuần tự UC04.04 – Thêm, sửa, xóa field; Field access*

![Sơ đồ tuần tự UC04.05 – Tìm kiếm trên thanh trên](tai-nguyen/tuan-tu/UC04.05_TimKiemTrenThanhTren.png)

*Hình 2.115. Sơ đồ tuần tự UC04.05 – Tìm kiếm trên thanh trên*

![Sơ đồ tuần tự UC04.06 – Dùng phím tắt](tai-nguyen/tuan-tu/UC04.06_DungPhimTat.png)

*Hình 2.116. Sơ đồ tuần tự UC04.06 – Dùng phím tắt*

#### Phân hệ 05. Tiến độ và nguồn lực

![Sơ đồ tuần tự UC05.01 – Xem và điều chỉnh tiến độ trên Gantt](tai-nguyen/tuan-tu/UC05.01_XemVaDieuChinhTienDoTrenGantt.png)

*Hình 2.117. Sơ đồ tuần tự UC05.01 – Xem và điều chỉnh tiến độ trên Gantt*

#### Phân hệ 06. Lập kế hoạch cá nhân

![Sơ đồ tuần tự UC06.01 – Xem Planner và Schedule (Day, Week, Month)](tai-nguyen/tuan-tu/UC06.01_XemPlannerVaSchedule.png)

*Hình 2.118. Sơ đồ tuần tự UC06.01 – Xem Planner và Schedule (Day, Week, Month)*

![Sơ đồ tuần tự UC06.02 – Lên kế hoạch cho việc: đặt ngày kế hoạch, xếp vào khung giờ](tai-nguyen/tuan-tu/UC06.02_LenKeHoachChoViec.png)

*Hình 2.119. Sơ đồ tuần tự UC06.02 – Lên kế hoạch cho việc: đặt ngày kế hoạch, xếp vào khung giờ*

![Sơ đồ tuần tự UC06.03 – Sửa, xóa khối giờ, xử lý khối lỡ](tai-nguyen/tuan-tu/UC06.03_SuaXoaKhoiGioXuLyKhoiLo.png)

*Hình 2.120. Sơ đồ tuần tự UC06.03 – Sửa, xóa khối giờ, xử lý khối lỡ*

![Sơ đồ tuần tự UC06.04 – Rà việc đầu ngày (popup Your day)](tai-nguyen/tuan-tu/UC06.04_RaViecDauNgayPopupYourDay.png)

*Hình 2.121. Sơ đồ tuần tự UC06.04 – Rà việc đầu ngày (popup Your day)*

#### Phân hệ 07. Thời gian và chi phí

![Sơ đồ tuần tự UC07.01 – Ghi giờ đã làm](tai-nguyen/tuan-tu/UC07.01_GhiGioDaLam.png)

*Hình 2.122. Sơ đồ tuần tự UC07.01 – Ghi giờ đã làm*

![Sơ đồ tuần tự UC07.02 – Bấm giờ bằng đồng hồ](tai-nguyen/tuan-tu/UC07.02_BamGioBangDongHo.png)

*Hình 2.123. Sơ đồ tuần tự UC07.02 – Bấm giờ bằng đồng hồ*

![Sơ đồ tuần tự UC07.03 – Đặt budget, đơn giá và theo dõi chi phí](tai-nguyen/tuan-tu/UC07.03_DatBudgetDonGiaTheoDoiChiPhi.png)

*Hình 2.124. Sơ đồ tuần tự UC07.03 – Đặt budget, đơn giá và theo dõi chi phí*

![Sơ đồ tuần tự UC07.04 – Nộp và duyệt timesheet tuần](tai-nguyen/tuan-tu/UC07.04_NopVaDuyetTimesheetTuan.png)

*Hình 2.125. Sơ đồ tuần tự UC07.04 – Nộp và duyệt timesheet tuần*

#### Phân hệ 08. Báo cáo

![Sơ đồ tuần tự UC08.01 – Xem Dashboard của My tasks hoặc dự án](tai-nguyen/tuan-tu/UC08.01_XemDashboard.png)

*Hình 2.126. Sơ đồ tuần tự UC08.01 – Xem Dashboard của My tasks hoặc dự án*

![Sơ đồ tuần tự UC08.02 – Xem bảng Contribution, xuất minh chứng đóng góp](tai-nguyen/tuan-tu/UC08.02_XemBangContributionXuatMinhChung.png)

*Hình 2.127. Sơ đồ tuần tự UC08.02 – Xem bảng Contribution, xuất minh chứng đóng góp*

#### Phân hệ 09. Trao đổi

![Sơ đồ tuần tự UC09.01 – Bình luận trong việc](tai-nguyen/tuan-tu/UC09.01_BinhLuanTrongViec.png)

*Hình 2.128. Sơ đồ tuần tự UC09.01 – Bình luận trong việc*

![Sơ đồ tuần tự UC09.02 – Gửi, trả lời, xóa message của dự án](tai-nguyen/tuan-tu/UC09.02_GuiTraLoiXoaMessageDuAn.png)

*Hình 2.129. Sơ đồ tuần tự UC09.02 – Gửi, trả lời, xóa message của dự án*

#### Phân hệ 10. Tài liệu

![Sơ đồ tuần tự UC10.01 – Quản lý tệp và link](tai-nguyen/tuan-tu/UC10.01_QuanLyTepVaLink.png)

*Hình 2.130. Sơ đồ tuần tự UC10.01 – Quản lý tệp và link*

![Sơ đồ tuần tự UC10.02 – Tạo, soạn, xóa page; ghim thành tab](tai-nguyen/tuan-tu/UC10.02_TaoSoanXoaPageGhimTab.png)

*Hình 2.131. Sơ đồ tuần tự UC10.02 – Tạo, soạn, xóa page; ghim thành tab*

#### Phân hệ 11. Cuộc họp

![Sơ đồ tuần tự UC11.01 – Xem view Meetings](tai-nguyen/tuan-tu/UC11.01_XemViewMeetings.png)

*Hình 2.132. Sơ đồ tuần tự UC11.01 – Xem view Meetings*

![Sơ đồ tuần tự UC11.02 – Lấy biên bản từ Google Meet](tai-nguyen/tuan-tu/UC11.02_LayBienBanTuGoogleMeet.png)

*Hình 2.133. Sơ đồ tuần tự UC11.02 – Lấy biên bản từ Google Meet*

![Sơ đồ tuần tự UC11.03 – Tự ghi âm cuộc họp (Record now)](tai-nguyen/tuan-tu/UC11.03_TuGhiAmCuocHop.png)

*Hình 2.134. Sơ đồ tuần tự UC11.03 – Tự ghi âm cuộc họp (Record now)*

![Sơ đồ tuần tự UC11.04 – Xem biên bản, duyệt việc gợi ý](tai-nguyen/tuan-tu/UC11.04_XemBienBanDuyetViecGoiY.png)

*Hình 2.135. Sơ đồ tuần tự UC11.04 – Xem biên bản, duyệt việc gợi ý*

![Sơ đồ tuần tự UC11.05 – Gắn meeting vào dự án, đưa về cá nhân](tai-nguyen/tuan-tu/UC11.05_GanMeetingVaoDuAnDuaVeCaNhan.png)

*Hình 2.136. Sơ đồ tuần tự UC11.05 – Gắn meeting vào dự án, đưa về cá nhân*

![Sơ đồ tuần tự UC11.06 – Xóa meeting](tai-nguyen/tuan-tu/UC11.06_XoaMeeting.png)

*Hình 2.137. Sơ đồ tuần tự UC11.06 – Xóa meeting*

![Sơ đồ tuần tự UC11.07 – Lên lịch họp cho dự án (Schedule meeting)](tai-nguyen/tuan-tu/UC11.07_LenLichHopChoDuAn.png)

*Hình 2.138. Sơ đồ tuần tự UC11.07 – Lên lịch họp cho dự án (Schedule meeting)*

![Sơ đồ tuần tự UC11.08 – Gắn cuộc họp sắp tới vào dự án (Add to project)](tai-nguyen/tuan-tu/UC11.08_GanCuocHopSapToiVaoDuAn.png)

*Hình 2.139. Sơ đồ tuần tự UC11.08 – Gắn cuộc họp sắp tới vào dự án (Add to project)*

#### Phân hệ 12. Thông báo

![Sơ đồ tuần tự UC12.01 – Cài đặt thông báo, gửi email thử](tai-nguyen/tuan-tu/UC12.01_CaiDatThongBaoGuiEmailThu.png)

*Hình 2.140. Sơ đồ tuần tự UC12.01 – Cài đặt thông báo, gửi email thử*

![Sơ đồ tuần tự UC12.02 – Gửi email nhắc theo hạn, email buổi sáng, email gom](tai-nguyen/tuan-tu/UC12.02_GuiEmailNhacHanBuoiSangEmailGom.png)

*Hình 2.141. Sơ đồ tuần tự UC12.02 – Gửi email nhắc theo hạn, email buổi sáng, email gom*

![Sơ đồ tuần tự UC12.03 – Xem Inbox (thông báo)](tai-nguyen/tuan-tu/UC12.03_XemInbox.png)

*Hình 2.142. Sơ đồ tuần tự UC12.03 – Xem Inbox (thông báo)*

#### Phân hệ 13. Tích hợp và nhập xuất

![Sơ đồ tuần tự UC13.01 – Thêm, sửa, xóa nguồn lịch](tai-nguyen/tuan-tu/UC13.01_ThemSuaXoaNguonLich.png)

*Hình 2.143. Sơ đồ tuần tự UC13.01 – Thêm, sửa, xóa nguồn lịch*

![Sơ đồ tuần tự UC13.02 – Đồng bộ nguồn lịch](tai-nguyen/tuan-tu/UC13.02_DongBoNguonLich.png)

*Hình 2.144. Sơ đồ tuần tự UC13.02 – Đồng bộ nguồn lịch*

![Sơ đồ tuần tự UC13.03 – Chuyển sự kiện thành việc; ẩn, bỏ ẩn sự kiện](tai-nguyen/tuan-tu/UC13.03_ChuyenSuKienThanhViecAnBoAn.png)

*Hình 2.145. Sơ đồ tuần tự UC13.03 – Chuyển sự kiện thành việc; ẩn, bỏ ẩn sự kiện*

![Sơ đồ tuần tự UC13.04 – Kết nối, cấp thêm quyền, ngắt kết nối Google](tai-nguyen/tuan-tu/UC13.04_KetNoiCapQuyenNgatKetNoiGoogle.png)

*Hình 2.146. Sơ đồ tuần tự UC13.04 – Kết nối, cấp thêm quyền, ngắt kết nối Google*

![Sơ đồ tuần tự UC13.05 – Chuyển nguồn link iCal Google sang Calendar API](tai-nguyen/tuan-tu/UC13.05_ChuyenNguonIcalGoogleSangCalendarAPI.png)

*Hình 2.147. Sơ đồ tuần tự UC13.05 – Chuyển nguồn link iCal Google sang Calendar API*

![Sơ đồ tuần tự UC13.06 – Bật, tắt hiện hạn trên Google Calendar](tai-nguyen/tuan-tu/UC13.06_BatTatHienHanTrenGoogleCalendar.png)

*Hình 2.148. Sơ đồ tuần tự UC13.06 – Bật, tắt hiện hạn trên Google Calendar*

![Sơ đồ tuần tự UC13.07 – Đăng ký lịch kế hoạch vào ứng dụng lịch](tai-nguyen/tuan-tu/UC13.07_DangKyLichKeHoachVaoUngDungLich.png)

*Hình 2.149. Sơ đồ tuần tự UC13.07 – Đăng ký lịch kế hoạch vào ứng dụng lịch*

![Sơ đồ tuần tự UC13.08 – Nhận email thành việc](tai-nguyen/tuan-tu/UC13.08_NhanEmailThanhViec.png)

*Hình 2.150. Sơ đồ tuần tự UC13.08 – Nhận email thành việc*

![Sơ đồ tuần tự UC13.09 – Xem, sao chép, tạo lại địa chỉ nhận email](tai-nguyen/tuan-tu/UC13.09_XemSaoChepTaoLaiDiaChiNhanEmail.png)

*Hình 2.151. Sơ đồ tuần tự UC13.09 – Xem, sao chép, tạo lại địa chỉ nhận email*

![Sơ đồ tuần tự UC13.10 – Gắn tệp Google Drive](tai-nguyen/tuan-tu/UC13.10_GanTepGoogleDrive.png)

*Hình 2.152. Sơ đồ tuần tự UC13.10 – Gắn tệp Google Drive*

![Sơ đồ tuần tự UC13.11 – Xuất danh sách việc ra CSV](tai-nguyen/tuan-tu/UC13.11_XuatDanhSachViecRaCSV.png)

*Hình 2.153. Sơ đồ tuần tự UC13.11 – Xuất danh sách việc ra CSV*

![Sơ đồ tuần tự UC13.12 – Nhập việc từ CSV vào dự án](tai-nguyen/tuan-tu/UC13.12_NhapViecTuCSVVaoDuAn.png)

*Hình 2.154. Sơ đồ tuần tự UC13.12 – Nhập việc từ CSV vào dự án*

#### Phân hệ 14. MCP (trợ lý AI)

![Sơ đồ tuần tự UC14.01 – Kết nối ứng dụng AI với Kairo](tai-nguyen/tuan-tu/UC14.01_KetNoiUngDungAIVoiKairo.png)

*Hình 2.155. Sơ đồ tuần tự UC14.01 – Kết nối ứng dụng AI với Kairo*

![Sơ đồ tuần tự UC14.02 – Agent đọc và ghi dữ liệu thay người dùng](tai-nguyen/tuan-tu/UC14.02_AgentDocVaGhiDuLieuThayNguoiDung.png)

*Hình 2.156. Sơ đồ tuần tự UC14.02 – Agent đọc và ghi dữ liệu thay người dùng*

![Sơ đồ tuần tự UC14.03 – Hoàn tác thao tác của agent](tai-nguyen/tuan-tu/UC14.03_HoanTacThaoTacCuaAgent.png)

*Hình 2.157. Sơ đồ tuần tự UC14.03 – Hoàn tác thao tác của agent*

![Sơ đồ tuần tự UC14.04 – Thêm thành viên, đổi vai trò qua agent](tai-nguyen/tuan-tu/UC14.04_ThemThanhVienDoiVaiTroQuaAgent.png)

*Hình 2.158. Sơ đồ tuần tự UC14.04 – Thêm thành viên, đổi vai trò qua agent*

![Sơ đồ tuần tự UC14.05 – Cập nhật tài liệu bằng page mới](tai-nguyen/tuan-tu/UC14.05_CapNhatTaiLieuBangPageMoi.png)

*Hình 2.159. Sơ đồ tuần tự UC14.05 – Cập nhật tài liệu bằng page mới*

![Sơ đồ tuần tự UC14.06 – Dùng prompt có sẵn](tai-nguyen/tuan-tu/UC14.06_DungPromptCoSan.png)

*Hình 2.160. Sơ đồ tuần tự UC14.06 – Dùng prompt có sẵn*

![Sơ đồ tuần tự UC14.07 – Ngắt kết nối ứng dụng](tai-nguyen/tuan-tu/UC14.07_NgatKetNoiUngDung.png)

*Hình 2.161. Sơ đồ tuần tự UC14.07 – Ngắt kết nối ứng dụng*

#### Phân hệ 15. Lịch sử và khôi phục

![Sơ đồ tuần tự UC15.01 – Hoàn tác thao tác vừa làm (Undo)](tai-nguyen/tuan-tu/UC15.01_HoanTacThaoTacVuaLam.png)

*Hình 2.162. Sơ đồ tuần tự UC15.01 – Hoàn tác thao tác vừa làm (Undo)*

![Sơ đồ tuần tự UC15.02 – Xem lịch sử của việc, page; khôi phục giá trị cũ](tai-nguyen/tuan-tu/UC15.02_XemLichSuViecPageKhoiPhucGiaTriCu.png)

*Hình 2.163. Sơ đồ tuần tự UC15.02 – Xem lịch sử của việc, page; khôi phục giá trị cũ*

![Sơ đồ tuần tự UC15.03 – Xem Activity của dự án](tai-nguyen/tuan-tu/UC15.03_XemActivityCuaDuAn.png)

*Hình 2.164. Sơ đồ tuần tự UC15.03 – Xem Activity của dự án*

![Sơ đồ tuần tự UC15.04 – Xem Trash, khôi phục mục đã xóa](tai-nguyen/tuan-tu/UC15.04_XemTrashKhoiPhucMucDaXoa.png)

*Hình 2.165. Sơ đồ tuần tự UC15.04 – Xem Trash, khôi phục mục đã xóa*

#### Phân hệ 16. Quản trị

![Sơ đồ tuần tự UC16.01 – Quản lý, khóa, mở khóa tài khoản](tai-nguyen/tuan-tu/UC16.01_QuanLyKhoaMoKhoaTaiKhoan.png)

*Hình 2.166. Sơ đồ tuần tự UC16.01 – Quản lý, khóa, mở khóa tài khoản*

![Sơ đồ tuần tự UC16.02 – Xem nhật ký thao tác](tai-nguyen/tuan-tu/UC16.02_XemNhatKyThaoTac.png)

*Hình 2.167. Sơ đồ tuần tự UC16.02 – Xem nhật ký thao tác*

## 2.3. Thiết kế cơ sở dữ liệu

### 2.3.1. Mô hình dữ liệu ERD

Hệ thống gồm **39 bảng nghiệp vụ** trên MySQL 8 (tách khỏi các bảng kỹ thuật của framework như `sessions`, `jobs`, `cache`, `oauth_*`), tổ chức thành 7 nhóm: Tài khoản và lịch làm việc (5 bảng), Dự án và cộng tác (9 bảng), Công việc – thời gian – chi phí (10 bảng), Tổ chức việc và mẫu (4 bảng), Tài liệu (3 bảng), Tích hợp lịch – email – cuộc họp (6 bảng), Lịch sử kiểm toán và đồng bộ trực tiếp (2 bảng).

![Sơ đồ cơ sở dữ liệu mức vật lý (Crow's Foot, 39 bảng nghiệp vụ)](tai-nguyen/erd/kairo-erd-crows-foot.png)

*Hình 2.168. Sơ đồ cơ sở dữ liệu mức vật lý (Crow's Foot, 39 bảng nghiệp vụ)*

*Ghi chú: Xem sơ đồ ERD gốc độ phân giải cao và tệp `.drawio` tại [Thư mục Google Drive bàn giao](https://drive.google.com/drive/folders/1l08Q_Cl5eivPbFefrzEm6cJbb9WoYx6p?usp=sharing).*

### 2.3.2. Mô hình dữ liệu quan hệ

Các lược đồ quan hệ dưới đây được chuyển đổi trực tiếp từ mô hình ERD mức vật lý gồm **39 bảng nghiệp vụ** (quy ước: thuộc tính **in đậm** là khóa chính — PK, thuộc tính *in nghiêng* là khóa ngoại — FK, thuộc tính ***in đậm nghiêng*** vừa là PK vừa là FK):

1. **USERS** (**id**, name, email, email_verified_at, password, remember_token, role, is_locked, timezone, remind_day_before, remind_hour_before, remind_at_due, remind_week_before, daily_digest, daily_digest_sent_on, mention_digest, notify_unblocked, timesheet_reminder, timesheet_remind_day, timesheet_remind_at, timesheet_prepopulate, *timesheet_reviewer_id*, timesheet_reminded_on, time_tracking, email_assigned, email_comments, email_completed, weekly_overdue, weekly_overdue_sent_on, inbox_digest_sent_at, notify_paused_until, quiet_on, quiet_from, quiet_to, quiet_days, browser_notify, away_pause, day_review, day_review_on, lunch_from, lunch_to, about, week_start, toast_seconds, compact, row_numbers, nav, doc_categories, inbox_token, calendar_token, created_at, updated_at)
2. **AWAY_RANGES** (**id**, *user_id*, start_date, end_date, created_at, updated_at)
3. **WORKING_HOURS** (**id**, *user_id*, weekday, start_time, end_time)
4. **REMINDER_LOGS** (**id**, *task_id*, *user_id*, stage, due_at, sent_at)
5. **PROJECTS** (**id**, name, color, status, description, due_date, archived_at, dependency_shift, work_days, time_tracking, column_access, doc_categories, created_at, updated_at, deleted_at)
6. **PROJECT_MEMBERS** (**id**, *project_id*, *user_id*, role, owner_flag, starred, status_reminder, status_reminded_on)
7. **PROJECT_INVITATIONS** (**id**, *project_id*, email, role, token, *invited_by*, expires_at, accepted_at, created_at)
8. **STATUS_UPDATES** (**id**, *project_id*, *author_id*, status, title, body, highlights, fields, edited_at, created_at, updated_at, deleted_at)
9. **STATUS_DRAFTS** (**id**, *project_id*, *author_id*, *update_id*, status, title, body, highlights, fields, collaborators, base_at, created_at, updated_at)
10. **MESSAGES** (**id**, *project_id*, *author_id*, title, body, body_text, mentions, edited_at, last_activity_at, created_at, updated_at, deleted_at)
11. **COMMENTS** (**id**, *task_id*, *message_id*, *page_id*, thread, quote, *author_id*, body, body_text, mentions, edited_at, resolved_at, created_at, updated_at, deleted_at)
12. **MENTION_LOGS** (**id**, *user_id*, *actor_id*, mentionable_type, mentionable_id, created_at)
13. **INBOX_NOTIFICATIONS** (**id**, *user_id*, type, *task_id*, *actor_id*, data, read_at, bookmarked_at, archived_at, created_at, updated_at)
14. **TASKS** (**id**, *project_id*, *parent_id*, *creator_id*, *assignee_id*, *assigned_by*, assigned_at, title, description, description_text, status, start_date, start_time, due_at, repeat, estimate_minutes, planned_on, is_milestone, position, my_position, source, source_ref, field_values, completed_at, created_at, updated_at, deleted_at)
15. **TASK_DEPENDENCIES** (***task_id***, ***blocked_by_id***)
16. **TASK_COLLABORATORS** (***task_id***, ***user_id***, created_at)
17. **TIME_BLOCKS** (**id**, *task_id*, *user_id*, start_at, end_at)
18. **TIME_ENTRIES** (**id**, *task_id*, *project_id*, *user_id*, minutes, spent_on, billable, description, general, created_at, updated_at)
19. **TIMERS** (***user_id***, *task_id*, started_at)
20. **PROJECT_BUDGETS** (***project_id***, enabled, kind, amount, minutes, entries, currency, alert_percent, alerted, created_at, updated_at)
21. **TIMESHEET_SUBMISSIONS** (**id**, *user_id*, week, status, note, *submitted_by*, submitted_at, *reviewed_by*, reviewed_at, review_note)
22. **TIMESHEET_ROWS** (**id**, *user_id*, week, *project_id*, *task_id*, removed)
23. **PROJECT_RATES** (**id**, *project_id*, *user_id*, rate, created_at, updated_at)
24. **FIELDS** (**id**, *user_id*, *project_id*, name, type, options, format, system_key, position, edit_access, editor_ids)
25. **VIEWS** (**id**, *user_id*, *project_id*, name, type, config, position, is_default)
26. **PAGES** (**id**, *user_id*, *project_id*, title, icon, content, content_text, version, position, wide, category, based_on_id, *creator_id*, created_at, updated_at, deleted_at)
27. **PAGE_VERSIONS** (**id**, *page_id*, *user_id*, title, content, saved_at, created_at)
28. **ATTACHMENTS** (**id**, attachable_type, attachable_id, kind, inline, name, path, url, size, mime_type, category, *creator_id*, created_at, updated_at, deleted_at)
29. **CALENDAR_SOURCES** (**id**, *user_id*, name, url, google_calendar_id, color, kind, sync_minutes, skip_words, only_words, last_synced_at, last_error, created_at, updated_at, deleted_at)
30. **CALENDAR_EVENTS** (**id**, *source_id*, uid, recurrence_id, title, start_at, end_at, all_day, description, location, url, categories, organizer, attendees, attendee_emails, conference_url, is_meeting, *task_id*, hidden_at)
31. **MEETINGS** (**id**, *user_id*, *project_id*, *page_id*, *calendar_event_id*, source, external_id, title, started_at, ended_at, status, error, attendees, transcript, suggestions, parts, last_chunk_at, created_at, updated_at)
32. **PROJECT_MEETINGS** (**id**, *project_id*, *user_id*, uid, recurrence_id, google_event_id, title, start_at, end_at, conference_url, agenda, attendees, attendee_emails, created_at, updated_at)
33. **GOOGLE_CONNECTIONS** (**id**, *user_id*, email, scopes, refresh_token, access_token, expires_at, needs_reconnect, push_calendar, imported_at, created_at, updated_at)
34. **INBOUND_EMAILS** (**id**, *user_id*, message_id, subject, sender, recipient, received_at, *task_id*)
35. **USER_EMAILS** (**id**, *user_id*, email, verified_at, created_at, updated_at)
36. **PROJECT_TEMPLATES** (**id**, *user_id*, name, content, used_at, created_at, updated_at)
37. **FIELD_TEMPLATES** (**id**, *user_id*, name, type, options, format, created_at, updated_at)
38. **AUDIT_LOGS** (**id**, *user_id*, *project_id*, action, auditable_type, auditable_id, old_values, new_values, batch_id, ip, user_agent, created_at)
39. **SYNC_STAMPS** (**scope**, version, updated_at)

### 2.3.3. Bảng thuyết minh quan hệ và thuộc tính

#### Bảng `users`

*Tài khoản không bị xóa, chỉ bị khóa (BR16.01).*

**Bảng 2.84. Thành phần dữ liệu bảng `users`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `name` | `varchar(255)` | Not Null | Tên hiển thị |
| 3 | `email` | `varchar(255)` | Unique, Not Null | Địa chỉ email |
| 4 | `email_verified_at` | `timestamp` | Cho phép NULL | Cột mặc định của Laravel |
| 5 | `password` | `varchar(255)` | Not Null | Mật khẩu đã băm an toàn (bcrypt/argon2) |
| 6 | `remember_token` | `varchar(100)` | Cho phép NULL | Ghi nhớ đăng nhập (Laravel) |
| 7 | `role` | `varchar(10)` | Not Null, Default: `'user'` | User \| admin |
| 8 | `is_locked` | `boolean` | Not Null, Default: `false` | Cờ đánh dấu tài khoản bị khóa bởi quản trị viên |
| 9 | `timezone` | `varchar(64)` | Not Null | Múi giờ IANA của người dùng (mặc định đồng bộ theo trình duyệt) |
| 10 | `remind_day_before` | `boolean` | Not Null, Default: `true` | Cờ bật nhắc trước hạn 1 ngày |
| 11 | `remind_hour_before` | `boolean` | Not Null, Default: `true` | Cờ bật nhắc trước hạn 1 giờ |
| 12 | `remind_at_due` | `boolean` | Not Null, Default: `true` | Cờ bật nhắc đúng thời điểm đến hạn |
| 13 | `remind_week_before` | `boolean` | Not Null, Default: `true` | Cờ bật nhắc trước hạn 1 tuần |
| 14 | `daily_digest` | `boolean` | Not Null, Default: `true` | Email buổi sáng "Your day" |
| 15 | `daily_digest_sent_on` | `date` | Cho phép NULL | Chống gửi hai lần trong ngày |
| 16 | `mention_digest` | `boolean` | Not Null, Default: `true` | Email @mention và trả lời (UC12.01) |
| 17 | `notify_unblocked` | `boolean` | Not Null, Default: `true` | Email khi việc đang chờ đã xong |
| 18 | `timesheet_reminder` | `boolean` | Not Null, Default: `true` | Nhắc Inbox nộp timesheet (BR07.05) |
| 19 | `timesheet_remind_day` | `tinyint` | Not Null, Default: `5` | Ngày nhắc, ISO 1 thứ Hai … 7 Chủ nhật |
| 20 | `timesheet_remind_at` | `time` | Not Null, Default: `'16:00'` | Giờ nhắc, giờ địa phương |
| 21 | `timesheet_prepopulate` | `boolean` | Not Null, Default: `true` | Timesheets: tự thêm việc mình phụ trách tới hạn trong tuần |
| 22 | `timesheet_reviewer_id` | `bigint` | Foreign Key → `users.id` (ON DELETE SET NULL) | Người duyệt timesheet do quản trị viên chỉ định; null: Chủ dự án duyệt (BR07.05) |
| 23 | `timesheet_reminded_on` | `date` | Cho phép NULL | Thứ Hai của tuần đã nhắc |
| 24 | `time_tracking` | `boolean` | Not Null, Default: `false` | Time tracking của My tasks: ghi giờ mọi việc mình phụ trách (BR07.01) |
| 25 | `email_assigned` | `boolean` | Not Null, Default: `true` | Email khi được giao việc |
| 26 | `email_comments` | `boolean` | Not Null, Default: `true` | Email bình luận |
| 27 | `email_completed` | `boolean` | Not Null, Default: `true` | Email khi việc hoàn thành |
| 28 | `weekly_overdue` | `boolean` | Not Null, Default: `true` | Email tuần về việc quá hạn |
| 29 | `weekly_overdue_sent_on` | `date` | Cho phép NULL | Chống gửi hai lần |
| 30 | `inbox_digest_sent_at` | `timestamp` | Cho phép NULL | Gom @mention, tối đa 2 giờ một lần |
| 31 | `notify_paused_until` | `timestamp` | Cho phép NULL | Pause notifications đến lúc nào |
| 32 | `quiet_on` | `boolean` | Not Null, Default: `false` | Do not disturb: bật khung giờ im lặng |
| 33 | `quiet_from` | `time` | Not Null, Default: `'17:00:00'` | Giờ bắt đầu khung Do not disturb |
| 34 | `quiet_to` | `time` | Not Null, Default: `'09:00:00'` | Giờ kết thúc khung Do not disturb |
| 35 | `quiet_days` | `json` | Cho phép NULL | Ngày nghỉ, 0 là Chủ nhật |
| 36 | `browser_notify` | `boolean` | Not Null, Default: `false` | Thông báo trình duyệt |
| 37 | `away_pause` | `boolean` | Not Null, Default: `true` | Dừng email khi đang nghỉ (Out of office) |
| 38 | `day_review` | `boolean` | Not Null, Default: `true` | Popup bắt đầu ngày (Start-of-day review) |
| 39 | `day_review_on` | `date` | Cho phép NULL | Ngày popup bắt đầu ngày đã hiện |
| 40 | `lunch_from` | `time` | Cho phép NULL | Giờ nghỉ trưa, null là tắt (BR01.07) |
| 41 | `lunch_to` | `time` | Cho phép NULL | Giờ kết thúc nghỉ trưa |
| 42 | `about` | `text` | Cho phép NULL | Profile › About me |
| 43 | `week_start` | `tinyint` | Not Null, Default: `1` | Ngày đầu tuần: 1 thứ Hai, 0 Chủ nhật |
| 44 | `toast_seconds` | `tinyint` | Cho phép NULL | Thời gian thông báo nổi; NULL = mặc định |
| 45 | `compact` | `boolean` | Not Null, Default: `false` | Cờ bật chế độ hiển thị gọn (Compact mode) |
| 46 | `row_numbers` | `boolean` | Not Null, Default: `false` | Cờ bật hiển thị số thứ tự dòng trong danh sách việc |
| 47 | `nav` | `json` | Cho phép NULL | Thứ tự và ẩn/hiện mục thanh bên [{key, on}] |
| 48 | `doc_categories` | `json` | Cho phép NULL | Danh mục Documents của My tasks [{id, name, color}] |
| 49 | `inbox_token` | `varchar(64)` | Unique, Not Null | Địa chỉ nhận email |
| 50 | `calendar_token` | `text` | Cho phép NULL | Link iCal lịch kế hoạch (BR13.09), mã hóa; null = chưa tạo |
| 51 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 52 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `away_ranges`

*Out of office: các khoảng ngày nghỉ của người dùng.*

**Bảng 2.85. Thành phần dữ liệu bảng `away_ranges`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null | Khóa ngoại tham chiếu người dùng (`users.id`) |
| 3 | `start_date` | `date` | Not Null | Ngày bắt đầu |
| 4 | `end_date` | `date` | Not Null | Ngày kết thúc |
| 5 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 6 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `working_hours`

**Bảng 2.86. Thành phần dữ liệu bảng `working_hours`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null, Unique(user_id, weekday) | Khóa ngoại tham chiếu người dùng (`users.id`) |
| 3 | `weekday` | `tinyint` | Not Null, Unique(user_id, weekday) | 0 là Chủ nhật |
| 4 | `start_time` | `time` | Not Null | Giờ bắt đầu trong ngày |
| 5 | `end_time` | `time` | Not Null | CHECK end_time > start_time |

#### Bảng `reminder_logs`

**Bảng 2.87. Thành phần dữ liệu bảng `reminder_logs`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `task_id` | `bigint` | Foreign Key → `tasks.id` (ON DELETE CASCADE), Not Null, Unique(task_id, user_id, stage, due_at) | Khóa ngoại tham chiếu công việc (`tasks.id`) |
| 3 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null, Unique(task_id, user_id, stage, due_at) | Khóa ngoại tham chiếu người dùng (`users.id`) |
| 4 | `stage` | `varchar(20)` | Not Null, Unique(task_id, user_id, stage, due_at) | Day_before \| hour_before \| at_due \| overdue |
| 5 | `due_at` | `datetime` | Not Null, Unique(task_id, user_id, stage, due_at) | Hạn chót công việc (lưu UTC; giây 59 đánh dấu hạn chỉ có ngày) |
| 6 | `sent_at` | `timestamp` | Not Null | Thời điểm đã gửi thông báo |

#### Bảng `projects`

*Chủ dự án chỉ lưu ở project_members.role (BR03.01).*

**Bảng 2.88. Thành phần dữ liệu bảng `projects`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `name` | `varchar(100)` | Not Null | Tối đa 100 ký tự (UC03.01) |
| 3 | `color` | `varchar(20)` | Cho phép NULL | Mã màu hiển thị trên giao diện |
| 4 | `status` | `varchar(16)` | Cho phép NULL | Nhãn của bài cập nhật mới nhất (BR03.06) |
| 5 | `description` | `mediumtext` | Cho phép NULL | Mô tả dự án, HTML đã lọc |
| 6 | `due_date` | `date` | Cho phép NULL | Hạn của cả dự án |
| 7 | `archived_at` | `timestamp` | Cho phép NULL | Thời điểm lưu trữ dự án (chuyển chế độ chỉ đọc) |
| 8 | `dependency_shift` | `varchar(16)` | Not Null, Default: `'none'` | Dời theo phụ thuộc: none \| maintain \| consume |
| 9 | `work_days` | `varchar(10)` | Not Null, Default: `'all'` | All \| business (T2–T6) |
| 10 | `time_tracking` | `boolean` | Not Null, Default: `false` | Bật ghi giờ (BR07.01) |
| 11 | `column_access` | `json` | Cho phép NULL | Quyền sửa cột có sẵn (Assignee, Due date, Estimated time) |
| 12 | `doc_categories` | `json` | Cho phép NULL | Danh mục Documents của dự án [{id, name, color}] |
| 13 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 14 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |
| 15 | `deleted_at` | `timestamp` | Cho phép NULL | Thời điểm xóa mềm (phục vụ khôi phục trong Thùng rác 30 ngày) |

#### Bảng `project_members`

**Bảng 2.89. Thành phần dữ liệu bảng `project_members`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE), Not Null, Unique(project_id, user_id), Unique(project_id, owner_flag) | Khóa ngoại tham chiếu dự án (`projects.id`) |
| 3 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null, Unique(project_id, user_id) | Khóa ngoại tham chiếu người dùng (`users.id`) |
| 4 | `role` | `varchar(10)` | Not Null | Owner \| editor \| commenter \| viewer |
| 5 | `owner_flag` | `tinyint` | Unique(project_id, owner_flag) | Cột sinh: 1 khi owner, ngược lại NULL |
| 6 | `starred` | `boolean` | Not Null, Default: `false` | Cờ đánh dấu dự án yêu thích (gắn sao trên thanh bên) |
| 7 | `status_reminder` | `boolean` | Not Null, Default: `false` | BR03.07: nhắc viết bài thứ Sáu |
| 8 | `status_reminded_on` | `date` | Cho phép NULL | Ngày gần nhất đã nhắc viết bài cập nhật trạng thái |

#### Bảng `project_invitations`

*BR03.02: mỗi email một lời mời đang chờ trong một dự án; mỗi dự án tối đa một invite link đang bật cho mỗi vai trò. Kiểm tra trong MembershipService (MySQL không có chỉ mục duy nhất có điều kiện).*

**Bảng 2.90. Thành phần dữ liệu bảng `project_invitations`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE), Not Null | Khóa ngoại tham chiếu dự án (`projects.id`) |
| 3 | `email` | `varchar(255)` | Cho phép NULL | NULL với invite link |
| 4 | `role` | `varchar(10)` | Not Null | Editor \| commenter \| viewer |
| 5 | `token` | `varchar(64)` | Unique, Not Null | Mã định danh ngẫu nhiên dùng cho xác thực/liên kết |
| 6 | `invited_by` | `bigint` | Foreign Key → `users.id` (ON DELETE RESTRICT), Not Null | Khóa ngoại tham chiếu người gửi lời mời (`users.id`) |
| 7 | `expires_at` | `timestamp` | Cho phép NULL | Lời mời theo email; NULL với invite link |
| 8 | `accepted_at` | `timestamp` | Cho phép NULL | Thời điểm chấp nhận lời mời |
| 9 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |

#### Bảng `status_updates`

**Bảng 2.91. Thành phần dữ liệu bảng `status_updates`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE), Not Null | Khóa ngoại tham chiếu dự án (`projects.id`) |
| 3 | `author_id` | `bigint` | Foreign Key → `users.id`, Not Null | Khóa ngoại tham chiếu tác giả (`users.id`) |
| 4 | `status` | `varchar(20)` | Not Null | On_track \| at_risk \| off_track \| on_hold \| complete \| dropped |
| 5 | `title` | `varchar(255)` | Not Null | Tiêu đề hiển thị |
| 6 | `body` | `mediumtext` | Cho phép NULL | HTML đã lọc |
| 7 | `highlights` | `json` | Cho phép NULL | BR03.07: mục nổi bật, ảnh chụp số liệu |
| 8 | `fields` | `json` | Cho phép NULL | BR03.07: field hiện ở bài: owner, dates |
| 9 | `edited_at` | `timestamp` | Cho phép NULL | Thời điểm chỉnh sửa nội dung gần nhất |
| 10 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 11 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |
| 12 | `deleted_at` | `timestamp` | Cho phép NULL | Thời điểm xóa mềm (phục vụ khôi phục trong Thùng rác 30 ngày) |

#### Bảng `status_drafts`

**Bảng 2.92. Thành phần dữ liệu bảng `status_drafts`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE), Not Null | Khóa ngoại tham chiếu dự án (`projects.id`) |
| 3 | `author_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null, Unique(update_id, author_id) | Khóa ngoại tham chiếu tác giả (`users.id`) |
| 4 | `update_id` | `bigint` | Foreign Key → `status_updates.id` (ON DELETE CASCADE), Unique(update_id, author_id) | Đang sửa bài đã đăng; null là bài mới |
| 5 | `status` | `varchar(20)` | Not Null | Trạng thái hiện tại |
| 6 | `title` | `varchar(255)` | Not Null, Default: `''` | Tiêu đề hiển thị |
| 7 | `body` | `mediumtext` | Cho phép NULL | HTML đã lọc |
| 8 | `highlights` | `json` | Cho phép NULL | Ảnh chụp các mục nổi bật đính kèm bản nháp/bài cập nhật trạng thái |
| 9 | `fields` | `json` | Cho phép NULL | Cấu hình các trường thông tin hiển thị trong bài cập nhật trạng thái |
| 10 | `collaborators` | `json` | Cho phép NULL | Id người cùng soạn |
| 11 | `base_at` | `timestamp` | Cho phép NULL | Edited_at của bài lúc chép |
| 12 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 13 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `messages`

**Bảng 2.93. Thành phần dữ liệu bảng `messages`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE), Not Null | Khóa ngoại tham chiếu dự án (`projects.id`) |
| 3 | `author_id` | `bigint` | Foreign Key → `users.id` (ON DELETE RESTRICT), Not Null | Khóa ngoại tham chiếu tác giả (`users.id`) |
| 4 | `title` | `varchar(255)` | Not Null | Tiêu đề hiển thị |
| 5 | `body` | `text` | Not Null | Nội dung chi tiết (HTML đã lọc an toàn) |
| 6 | `body_text` | `text` | Cho phép NULL | Chữ thuần của body để tìm kiếm (BR04.05), model ghi ở saving |
| 7 | `mentions` | `json` | Cho phép NULL | Mảng user_id được nhắc |
| 8 | `edited_at` | `timestamp` | Cho phép NULL | Thời điểm chỉnh sửa nội dung gần nhất |
| 9 | `last_activity_at` | `timestamp` | Cho phép NULL | Message hoặc trả lời mới nhất |
| 10 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 11 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |
| 12 | `deleted_at` | `timestamp` | Cho phép NULL | Thời điểm xóa mềm (phục vụ khôi phục trong Thùng rác 30 ngày) |

#### Bảng `comments`

**Bảng 2.94. Thành phần dữ liệu bảng `comments`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `task_id` | `bigint` | Foreign Key → `tasks.id` (ON DELETE CASCADE) | Đúng một trong task_id, message_id, page_id |
| 3 | `message_id` | `bigint` | Foreign Key → `messages.id` (ON DELETE CASCADE) | Khóa ngoại tham chiếu chủ đề thảo luận (`messages.id`) |
| 4 | `page_id` | `bigint` | Foreign Key → `pages.id` (ON DELETE CASCADE) | Khóa ngoại tham chiếu trang tài liệu (`pages.id`) |
| 5 | `thread` | `varchar(36)` | Cho phép NULL | Id luồng, cũng là id dấu tô trong nội dung page |
| 6 | `quote` | `text` | Cho phép NULL | Đoạn chữ lúc bình luận (comment của page) |
| 7 | `author_id` | `bigint` | Foreign Key → `users.id` (ON DELETE RESTRICT), Not Null | Khóa ngoại tham chiếu tác giả (`users.id`) |
| 8 | `body` | `text` | Not Null | Nội dung chi tiết (HTML đã lọc an toàn) |
| 9 | `body_text` | `text` | Cho phép NULL | Chữ thuần của body để tìm kiếm (BR04.05) |
| 10 | `mentions` | `json` | Cho phép NULL | Danh sách mã người dùng được nhắc tên (`@mention`) dạng JSON |
| 11 | `edited_at` | `timestamp` | Cho phép NULL | Thời điểm chỉnh sửa nội dung gần nhất |
| 12 | `resolved_at` | `timestamp` | Cho phép NULL | Đã giải quyết; ở bình luận đầu luồng |
| 13 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 14 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |
| 15 | `deleted_at` | `timestamp` | Cho phép NULL | Thời điểm xóa mềm (phục vụ khôi phục trong Thùng rác 30 ngày) |

#### Bảng `mention_logs`

*Ai được nhắc (@) trong mô tả việc hoặc page, để gửi email mentioned you. Morph nên không có khóa ngoại tới nơi nhắc.*

**Bảng 2.95. Thành phần dữ liệu bảng `mention_logs`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null | Người được nhắc |
| 3 | `actor_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null | Người nhắc |
| 4 | `mentionable_type` | `varchar(20)` | Not Null | Morph: task \| page |
| 5 | `mentionable_id` | `bigint` | Not Null | Khóa chính thực thể đa hình nơi phát sinh `@mention` |
| 6 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |

#### Bảng `inbox_notifications`

*Inbox kiểu Asana (FR08): Activity, Bookmarks, Archive, @Mentioned.*

**Bảng 2.96. Thành phần dữ liệu bảng `inbox_notifications`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null | Người nhận |
| 3 | `type` | `varchar(20)` | Not Null | Email_task \| email_project \| email_issue \| assigned \| calendar_batch \| comment \| mention \| unblocked |
| 4 | `task_id` | `bigint` | Foreign Key → `tasks.id` (ON DELETE CASCADE) | Rỗng với dòng gộp của nguồn lịch, @mention ngoài việc |
| 5 | `actor_id` | `bigint` | Foreign Key → `users.id` (ON DELETE SET NULL) | Người làm; NULL = hệ thống |
| 6 | `data` | `json` | Cho phép NULL | Tên nguồn, số việc, người gửi email, đoạn trích, link |
| 7 | `read_at` | `timestamp` | Cho phép NULL | Thời điểm người dùng đánh dấu đã đọc |
| 8 | `bookmarked_at` | `timestamp` | Cho phép NULL | Thời điểm người dùng đánh dấu lưu (Bookmark) |
| 9 | `archived_at` | `timestamp` | Cho phép NULL | Thời điểm lưu trữ dự án (chuyển chế độ chỉ đọc) |
| 10 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 11 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `tasks`

**Bảng 2.97. Thành phần dữ liệu bảng `tasks`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE) | NULL = việc cá nhân |
| 3 | `parent_id` | `bigint` | Foreign Key → `tasks.id` (ON DELETE CASCADE) | Việc con một cấp |
| 4 | `creator_id` | `bigint` | Foreign Key → `users.id` (ON DELETE RESTRICT), Not Null | Khóa ngoại tham chiếu người tạo (`users.id`) |
| 5 | `assignee_id` | `bigint` | Foreign Key → `users.id` (ON DELETE SET NULL) | Khóa ngoại tham chiếu người phụ trách (`users.id`) |
| 6 | `assigned_by` | `bigint` | Foreign Key → `users.id` (ON DELETE SET NULL) | Người đặt người phụ trách gần nhất; NULL khi chưa giao hoặc hệ thống giao (BR02.03) |
| 7 | `assigned_at` | `timestamp` | Cho phép NULL | Lúc đặt người phụ trách |
| 8 | `title` | `varchar(255)` | Not Null | Tiêu đề hiển thị |
| 9 | `description` | `text` | Cho phép NULL | Nội dung mô tả chi tiết |
| 10 | `description_text` | `text` | Cho phép NULL | Chữ thuần của description để tìm kiếm (BR04.05) |
| 11 | `status` | `varchar(10)` | Not Null | Todo \| done; CHECK tasks_chk_3 |
| 12 | `start_date` | `date` | Cho phép NULL | Không sau ngày của due_at; mốc thì NULL |
| 13 | `start_time` | `time` | Cho phép NULL | Giờ bắt đầu, chỉ có khi có start_date |
| 14 | `due_at` | `datetime` | Cho phép NULL | Hạn chót công việc (lưu UTC; giây 59 đánh dấu hạn chỉ có ngày) |
| 15 | `repeat` | `varchar(32)` | Cho phép NULL | Daily \| weekly:<thứ> \| monthly \| yearly \| periodic:<n> |
| 16 | `estimate_minutes` | `smallint` | Cho phép NULL | Thời lượng ước tính, 5–1440 phút (BR06.01) |
| 17 | `planned_on` | `date` | Cho phép NULL | Ngày định làm, chưa có giờ; NULL khi giao lại, bỏ giao, thành mốc, tạo khối giờ (BR06.01) |
| 18 | `is_milestone` | `boolean` | Not Null, Default: `false` | Cờ đánh dấu công việc là cột mốc (Milestone) |
| 19 | `position` | `double` | Cho phép NULL | Thứ tự tự xếp trong dự án (BR04.02); số lẻ khi kéo vào giữa hai việc |
| 20 | `my_position` | `double` | Cho phép NULL | Thứ tự trong My tasks của người phụ trách (BR04.02) |
| 21 | `source` | `varchar(10)` | Not Null, Default: `'manual'` | Manual \| ics \| email |
| 22 | `source_ref` | `varchar(255)` | Cho phép NULL | Mã tham chiếu nguồn gốc ngoài (UID lịch hoặc Message-ID email) |
| 23 | `field_values` | `json` | Cho phép NULL | Khóa là id của field, gồm Section và Story points |
| 24 | `completed_at` | `timestamp` | Cho phép NULL | Thời điểm hoàn thành công việc |
| 25 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 26 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |
| 27 | `deleted_at` | `timestamp` | Cho phép NULL | Thời điểm xóa mềm (phục vụ khôi phục trong Thùng rác 30 ngày) |

#### Bảng `task_dependencies`

**Bảng 2.98. Thành phần dữ liệu bảng `task_dependencies`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `task_id` | `bigint` | Primary Key, Foreign Key → `tasks.id` (ON DELETE CASCADE) | Việc phải chờ |
| 2 | `blocked_by_id` | `bigint` | Primary Key, Foreign Key → `tasks.id` (ON DELETE CASCADE) | Việc phải xong trước; CHECK khác task_id |

#### Bảng `task_collaborators`

**Bảng 2.99. Thành phần dữ liệu bảng `task_collaborators`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `task_id` | `bigint` | Primary Key, Foreign Key → `tasks.id` (ON DELETE CASCADE) | Việc dự án (BR02.04, ); xóa việc thì xóa theo |
| 2 | `user_id` | `bigint` | Primary Key, Foreign Key → `users.id` (ON DELETE CASCADE) | Thành viên dự án theo dõi việc |
| 3 | `created_at` | `datetime` | Cho phép NULL | Rỗng: chạy bù lúc thêm bảng, email gom coi như theo dõi từ đầu |

#### Bảng `time_blocks`

**Bảng 2.100. Thành phần dữ liệu bảng `time_blocks`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `task_id` | `bigint` | Foreign Key → `tasks.id` (ON DELETE CASCADE), Not Null | Khóa ngoại tham chiếu công việc (`tasks.id`) |
| 3 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null | Khóa ngoại tham chiếu người dùng (`users.id`) |
| 4 | `start_at` | `datetime` | Not Null | Thời điểm bắt đầu (lưu UTC) |
| 5 | `end_at` | `datetime` | Not Null | CHECK end_at > start_at |

#### Bảng `time_entries`

**Bảng 2.101. Thành phần dữ liệu bảng `time_entries`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `task_id` | `bigint` | Foreign Key → `tasks.id` (ON DELETE SET NULL) | Null khi việc bị xóa hẳn |
| 3 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE) | Dự án của việc lúc ghi, không đổi khi việc chuyển đi (BR07.01); null: việc riêng, ghi qua Time tracking của My tasks |
| 4 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE RESTRICT), Not Null | Người ghi |
| 5 | `minutes` | `smallint` | Not Null | 1–1440 |
| 6 | `spent_on` | `date` | Not Null | Ngày ghi nhận giờ làm việc |
| 7 | `billable` | `boolean` | Cho phép NULL | Null: chưa chọn |
| 8 | `description` | `varchar(500)` | Cho phép NULL | Nội dung mô tả chi tiết |
| 9 | `general` | `boolean` | Not Null, Default: `false` | General work on project: giờ của dự án, không gắn việc |
| 10 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 11 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `timers`

**Bảng 2.102. Thành phần dữ liệu bảng `timers`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `user_id` | `bigint` | Primary Key, Foreign Key → `users.id` (ON DELETE CASCADE) | Mỗi người tối đa một đồng hồ; có dòng là đang chạy (BR07.02) |
| 2 | `task_id` | `bigint` | Foreign Key → `tasks.id` (ON DELETE CASCADE), Not Null | Khóa ngoại tham chiếu công việc (`tasks.id`) |
| 3 | `started_at` | `timestamp` | Not Null | Thời điểm bắt đầu |

#### Bảng `project_budgets`

**Bảng 2.103. Thành phần dữ liệu bảng `project_budgets`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `project_id` | `bigint` | Primary Key, Foreign Key → `projects.id` (ON DELETE CASCADE) | Khóa ngoại tham chiếu dự án (`projects.id`) |
| 2 | `enabled` | `boolean` | Not Null, Default: `false` | Cờ bật/tắt tính năng |
| 3 | `kind` | `varchar(4)` | Not Null, Default: `'cost'` | Cost \| time (BR07.03) |
| 4 | `amount` | `decimal(15,2)` | Cho phép NULL | Chưa nhập thì null; chỉ Chủ dự án thấy (BR07.03) |
| 5 | `minutes` | `int` | Cho phép NULL | Budget theo giờ, unsigned; chưa nhập thì null |
| 6 | `entries` | `varchar(12)` | Not Null, Default: `'all'` | All \| billable \| non_billable: giờ tính vào Actual |
| 7 | `currency` | `char(3)` | Not Null, Default: `'VND'` | VND, USD, EUR; không quy đổi |
| 8 | `alert_percent` | `tinyint` | Not Null, Default: `80` | 1–99 |
| 9 | `alerted` | `tinyint` | Not Null, Default: `0` | Mức đã báo Inbox: 0, alert_percent, 100 (BR07.04) |
| 10 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 11 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `timesheet_submissions`

**Bảng 2.104. Thành phần dữ liệu bảng `timesheet_submissions`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null, Unique(user_id, week) | Khóa ngoại tham chiếu người dùng (`users.id`) |
| 3 | `week` | `date` | Not Null, Unique(user_id, week) | Thứ Hai; không có dòng là chưa nộp, Recall submission thì xóa (BR07.05) |
| 4 | `status` | `varchar(10)` | Not Null, Default: `'submitted'` | Submitted (In review) \| approved \| rejected |
| 5 | `note` | `text` | Cho phép NULL | Ghi chú của người nộp |
| 6 | `submitted_by` | `bigint` | Foreign Key → `users.id` (ON DELETE SET NULL) | Khác user_id: nộp hộ |
| 7 | `submitted_at` | `timestamp` | Not Null | Thời điểm nộp timesheet |
| 8 | `reviewed_by` | `bigint` | Foreign Key → `users.id` (ON DELETE SET NULL) | Khóa ngoại tham chiếu người duyệt timesheet (`users.id`) |
| 9 | `reviewed_at` | `timestamp` | Cho phép NULL | Thời điểm người duyệt xử lý timesheet |
| 10 | `review_note` | `text` | Cho phép NULL | Lời người duyệt |

#### Bảng `timesheet_rows`

**Bảng 2.105. Thành phần dữ liệu bảng `timesheet_rows`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null | Khóa ngoại tham chiếu người dùng (`users.id`) |
| 3 | `week` | `date` | Not Null | Thứ Hai |
| 4 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE) | Null: nhóm My tasks |
| 5 | `task_id` | `bigint` | Foreign Key → `tasks.id` (ON DELETE CASCADE) | Null: dòng của cả dự án |
| 6 | `removed` | `boolean` | Not Null, Default: `false` | True: đã bỏ khỏi timesheet tuần đó |

#### Bảng `project_rates`

**Bảng 2.106. Thành phần dữ liệu bảng `project_rates`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE), Not Null, Unique(project_id, user_id) | Khóa ngoại tham chiếu dự án (`projects.id`) |
| 3 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null, Unique(project_id, user_id) | Khóa ngoại tham chiếu người dùng (`users.id`) |
| 4 | `rate` | `decimal(12,2)` | Not Null | Tiền mỗi giờ; người rời dự án vẫn giữ |
| 5 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 6 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `fields`

**Bảng 2.107. Thành phần dữ liệu bảng `fields`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Unique(user_id, system_key) | Field cá nhân; đúng một trong user_id, project_id |
| 3 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE), Unique(project_id, system_key) | Field dự án |
| 4 | `name` | `varchar(255)` | Not Null | Tên hiển thị |
| 5 | `type` | `varchar(20)` | Not Null | Single_select \| multi_select \| number \| text \| date \| people |
| 6 | `options` | `json` | Cho phép NULL | [{id, name, color}] |
| 7 | `format` | `json` | Cho phép NULL | Field Number: {kind: number \| percent \| currency, decimals, currency}; trống là hiện nguyên số |
| 8 | `system_key` | `varchar(20)` | Unique(project_id, system_key), Unique(user_id, system_key) | Section \| points \| NULL |
| 9 | `position` | `int` | Not Null | Vị trí sắp xếp hiển thị |
| 10 | `edit_access` | `varchar(10)` | Not Null, Default: `'all'` | All \| owner \| selected |
| 11 | `editor_ids` | `json` | Cho phép NULL | User_id được sửa khi edit_access = selected |

#### Bảng `views`

**Bảng 2.108. Thành phần dữ liệu bảng `views`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE) | Tab My tasks; đúng một trong user_id, project_id |
| 3 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE) | Tab dự án |
| 4 | `name` | `varchar(255)` | Not Null | Tên hiển thị |
| 5 | `type` | `varchar(20)` | Not Null | List \| board \| calendar \| timeline \| dashboard \| documents \| page \| messages |
| 6 | `config` | `json` | Cho phép NULL | Lọc, sắp xếp, nhóm, cột, việc con, zoom, page |
| 7 | `position` | `int` | Not Null | Vị trí sắp xếp hiển thị |
| 8 | `is_default` | `boolean` | Not Null, Default: `false` | Mỗi chủ tối đa một tab mặc định: chỉ mục duy nhất theo biểu thức IF(is_default, project_id, NULL), IF(is_default, user_id, NULL) |

#### Bảng `pages`

**Bảng 2.109. Thành phần dữ liệu bảng `pages`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE) | Page cá nhân; đúng một trong user_id, project_id |
| 3 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE) | Page dự án |
| 4 | `title` | `varchar(255)` | Not Null | Tiêu đề hiển thị |
| 5 | `icon` | `varchar(32)` | Cho phép NULL | Biểu tượng emoji/icon đại diện trang |
| 6 | `content` | `json` | Cho phép NULL | Tài liệu của editor |
| 7 | `content_text` | `text` | Cho phép NULL | Văn bản thuần để tìm |
| 8 | `version` | `varchar(12)` | Cho phép NULL | BR10.02: mã phiên bản của title + content, đổi mỗi lần ghi |
| 9 | `position` | `int` | Not Null | Vị trí sắp xếp hiển thị |
| 10 | `wide` | `boolean` | Not Null, Default: `false` | Độ rộng Wide |
| 11 | `category` | `varchar(20)` | Cho phép NULL | Id option trong doc_categories |
| 12 | `based_on_id` | `bigint` | Cho phép NULL | MCP create_page based_on: page gốc; delete_page chỉ chuyển link của page gốc sang page này |
| 13 | `creator_id` | `bigint` | Foreign Key → `users.id` (ON DELETE RESTRICT), Not Null | Khóa ngoại tham chiếu người tạo (`users.id`) |
| 14 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 15 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |
| 16 | `deleted_at` | `timestamp` | Cho phép NULL | Thời điểm xóa mềm (phục vụ khôi phục trong Thùng rác 30 ngày) |

#### Bảng `page_versions`

**Bảng 2.110. Thành phần dữ liệu bảng `page_versions`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `page_id` | `bigint` | Foreign Key → `pages.id` (ON DELETE CASCADE), Not Null | Khóa ngoại tham chiếu trang tài liệu (`pages.id`) |
| 3 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE SET NULL) | NULL = hệ thống / Kairo AI |
| 4 | `title` | `varchar(255)` | Not Null, Default: `''` | Tiêu đề hiển thị |
| 5 | `content` | `json` | Cho phép NULL | Ảnh chụp nội dung Tiptap của phiên bản |
| 6 | `saved_at` | `timestamp` | Not Null | Lúc lưu cuối cùng trong cửa sổ 30 phút |
| 7 | `created_at` | `timestamp` | Not Null | Lúc mở cửa sổ 30 phút của phiên bản |

#### Bảng `attachments`

*Morph nên không có khóa ngoại tới chủ; ứng dụng kiểm tra chủ tồn tại.*

**Bảng 2.111. Thành phần dữ liệu bảng `attachments`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `attachable_type` | `varchar(20)` | Not Null | Morph: task \| page \| project \| user |
| 3 | `attachable_id` | `bigint` | Not Null | Khóa chính thực thể đa hình chứa tệp/liên kết đính kèm |
| 4 | `kind` | `varchar(10)` | Not Null | File \| link |
| 5 | `inline` | `boolean` | Not Null, Default: `false` | Ảnh chèn trong văn bản, không hiện ở Attachments |
| 6 | `name` | `varchar(255)` | Not Null | Tên hiển thị |
| 7 | `path` | `varchar(500)` | Cho phép NULL | Tệp |
| 8 | `url` | `varchar(2048)` | Cho phép NULL | Link http, https |
| 9 | `size` | `int` | Cho phép NULL | Dung lượng tệp tính theo byte |
| 10 | `mime_type` | `varchar(100)` | Cho phép NULL | Kiểu MIME thực tế của tệp (kiểm định qua `finfo`) |
| 11 | `category` | `varchar(20)` | Cho phép NULL | Id option trong doc_categories |
| 12 | `creator_id` | `bigint` | Foreign Key → `users.id` (ON DELETE RESTRICT), Not Null | Khóa ngoại tham chiếu người tạo (`users.id`) |
| 13 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 14 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |
| 15 | `deleted_at` | `timestamp` | Cho phép NULL | Thời điểm xóa mềm (phục vụ khôi phục trong Thùng rác 30 ngày) |

#### Bảng `calendar_sources`

**Bảng 2.112. Thành phần dữ liệu bảng `calendar_sources`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null | Khóa ngoại tham chiếu người dùng (`users.id`) |
| 3 | `name` | `varchar(255)` | Not Null | Tên hiển thị |
| 4 | `url` | `text` | Cho phép NULL | Mã hóa khi lưu; null khi đọc qua Google Calendar API |
| 5 | `google_calendar_id` | `varchar(255)` | Cho phép NULL | Id lịch Google: đọc qua Calendar API thay link |
| 6 | `color` | `varchar(20)` | Cho phép NULL | Mã màu hiển thị trên giao diện |
| 7 | `kind` | `varchar(10)` | Not Null, Default: `'event'` | Event: chỉ giờ bận, không Convert; task: mọi sự kiện mới thành việc (BR13.03) |
| 8 | `sync_minutes` | `smallint` | Not Null, Default: `15` | 5, 15, 30, 60; nguồn mới: task 5, event 30 |
| 9 | `skip_words` | `text` | Cho phép NULL | Bỏ sự kiện có tiêu đề chứa cụm này, mỗi dòng một cụm |
| 10 | `only_words` | `text` | Cho phép NULL | Chỉ giữ sự kiện chứa cụm này |
| 11 | `last_synced_at` | `timestamp` | Cho phép NULL | Thời điểm đồng bộ thành công gần nhất |
| 12 | `last_error` | `varchar(255)` | Cho phép NULL | Chỉ ghi tên máy chủ, không ghi link |
| 13 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 14 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |
| 15 | `deleted_at` | `timestamp` | Cho phép NULL | Thời điểm xóa mềm (phục vụ khôi phục trong Thùng rác 30 ngày) |

#### Bảng `calendar_events`

**Bảng 2.113. Thành phần dữ liệu bảng `calendar_events`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `source_id` | `bigint` | Foreign Key → `calendar_sources.id` (ON DELETE CASCADE), Not Null, Unique(source_id, uid, recurrence_id) | Khóa ngoại tham chiếu nguồn lịch (`calendar_sources.id`) |
| 3 | `uid` | `varchar(255)` | Not Null, Unique(source_id, uid, recurrence_id) | Mã định danh duy nhất sự kiện theo chuẩn iCalendar (`UID`) |
| 4 | `recurrence_id` | `varchar(64)` | Not Null, Default: `''`, Unique(source_id, uid, recurrence_id) | Chuỗi rỗng nếu không lặp |
| 5 | `title` | `varchar(255)` | Cho phép NULL | Tiêu đề hiển thị |
| 6 | `start_at` | `datetime` | Not Null | Thời điểm bắt đầu (lưu UTC) |
| 7 | `end_at` | `datetime` | Cho phép NULL | Thời điểm kết thúc (lưu UTC) |
| 8 | `all_day` | `boolean` | Not Null, Default: `false` | Cờ đánh dấu sự kiện kéo dài cả ngày |
| 9 | `description` | `text` | Cho phép NULL | Nội dung mô tả chi tiết |
| 10 | `location` | `varchar(255)` | Cho phép NULL | Địa điểm tổ chức |
| 11 | `url` | `varchar(2048)` | Cho phép NULL | Chỉ http/https |
| 12 | `categories` | `varchar(255)` | Cho phép NULL | Moodle ghi tên môn |
| 13 | `organizer` | `varchar(255)` | Cho phép NULL | Thông tin người tổ chức sự kiện |
| 14 | `attendees` | `varchar(1000)` | Cho phép NULL | Tên hoặc email, nối bằng dấu phẩy |
| 15 | `attendee_emails` | `varchar(2000)` | Cho phép NULL | Danh sách email khách mời |
| 16 | `conference_url` | `varchar(500)` | Cho phép NULL | Link Google Meet / họp trực tuyến |
| 17 | `is_meeting` | `boolean` | Not Null, Default: `false` | Đánh dấu sự kiện cuộc họp |
| 18 | `task_id` | `bigint` | Foreign Key → `tasks.id` (ON DELETE SET NULL), Unique | Việc đã chuyển từ sự kiện |
| 19 | `hidden_at` | `timestamp` | Cho phép NULL | Người dùng ẩn khỏi Planner và Schedule; đồng bộ lại vẫn giữ (BR13.04) |

#### Bảng `meetings`

**Bảng 2.114. Thành phần dữ liệu bảng `meetings`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null, Unique(user_id, external_id) | Người tạo (người ghi âm, người kết nối Meet) |
| 3 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE SET NULL) | Rỗng: meeting cá nhân; có: thành viên dự án xem được |
| 4 | `page_id` | `bigint` | Foreign Key → `pages.id` (ON DELETE SET NULL) | Biên bản (Page ẩn khỏi Documents), có khi AI viết xong |
| 5 | `calendar_event_id` | `bigint` | Foreign Key → `calendar_events.id` (ON DELETE SET NULL) | Sự kiện lịch khớp link Meet |
| 6 | `source` | `varchar(10)` | Not Null | CHECK: meet \| recording |
| 7 | `external_id` | `varchar(255)` | Unique(user_id, external_id) | ConferenceRecords/... của Meet |
| 8 | `title` | `varchar(255)` | Not Null | Tiêu đề hiển thị |
| 9 | `started_at` | `timestamp` | Cho phép NULL | Thời điểm bắt đầu |
| 10 | `ended_at` | `timestamp` | Cho phép NULL | Thời điểm kết thúc |
| 11 | `status` | `varchar(12)` | Not Null | CHECK: recording \| processing \| ready \| failed |
| 12 | `error` | `varchar(255)` | Cho phép NULL | Thông báo lỗi gần nhất (nếu xử lý thất bại) |
| 13 | `attendees` | `json` | Cho phép NULL | Tên người dự |
| 14 | `transcript` | `json` | Cho phép NULL | [{ s: người nói, t: giây từ đầu, x: câu }] |
| 15 | `suggestions` | `json` | Cho phép NULL | Việc AI gợi ý chưa Add/Dismiss |
| 16 | `parts` | `json` | Cho phép NULL | Tự ghi âm: [{ start: giây từ đầu meeting, chunks }], mỗi lần Ghi tiếp một phần (tệp WebM) |
| 17 | `last_chunk_at` | `timestamp` | Cho phép NULL | Tự ghi âm: đoạn cuối nhận được |
| 18 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 19 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `project_meetings`

*Cuộc họp sắp tới gắn vào dự án (BR11.11, ).*

**Bảng 2.115. Thành phần dữ liệu bảng `project_meetings`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE CASCADE), Not Null, Unique(project_id, uid, recurrence_id) | Khóa ngoại tham chiếu dự án (`projects.id`) |
| 3 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE SET NULL) | Người lên lịch hoặc gắn vào; NULL nếu xóa tài khoản |
| 4 | `uid` | `varchar(255)` | Not Null, Unique(project_id, uid, recurrence_id) | Mã định danh duy nhất sự kiện theo chuẩn iCalendar (`UID`) |
| 5 | `recurrence_id` | `varchar(32)` | Not Null, Default: `''`, Unique(project_id, uid, recurrence_id) | Định danh bản lặp ngoại lệ của sự kiện định kỳ (`RECURRENCE-ID`) |
| 6 | `google_event_id` | `varchar(255)` | Cho phép NULL | Mã sự kiện tương ứng trên Google Calendar API |
| 7 | `title` | `varchar(255)` | Not Null | Tiêu đề hiển thị |
| 8 | `start_at` | `datetime` | Not Null | Thời điểm bắt đầu (lưu UTC) |
| 9 | `end_at` | `datetime` | Not Null | Thời điểm kết thúc (lưu UTC) |
| 10 | `conference_url` | `varchar(500)` | Cho phép NULL | Đường dẫn phòng họp trực tuyến (Google Meet) |
| 11 | `agenda` | `text` | Cho phép NULL | Schedule meeting: mở lại hộp Edit |
| 12 | `attendees` | `text` | Cho phép NULL | Danh sách người tham dự |
| 13 | `attendee_emails` | `text` | Cho phép NULL | Danh sách email người tham dự |
| 14 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 15 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `google_connections`

**Bảng 2.116. Thành phần dữ liệu bảng `google_connections`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Unique, Not Null | Mỗi người một tài khoản Google |
| 3 | `email` | `varchar(255)` | Not Null | Địa chỉ email |
| 4 | `scopes` | `text` | Cho phép NULL | Scope Google đã cấp, cách nhau bằng dấu cách |
| 5 | `refresh_token` | `text` | Not Null | Mã hóa (encrypted cast) |
| 6 | `access_token` | `text` | Cho phép NULL | Mã hóa, sống khoảng 1 giờ |
| 7 | `expires_at` | `timestamp` | Cho phép NULL | Thời điểm hết hiệu lực |
| 8 | `needs_reconnect` | `boolean` | Not Null, Default: `false` | Google thu hồi quyền: báo kết nối lại |
| 9 | `push_calendar` | `boolean` | Not Null, Default: `false` | Ghi hạn (Due) của việc lên lịch chính Google (Show my due dates) |
| 10 | `imported_at` | `timestamp` | Cho phép NULL | Lần cuối hỏi Meet API |
| 11 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 12 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `inbound_emails`

**Bảng 2.117. Thành phần dữ liệu bảng `inbound_emails`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null, Unique(user_id, message_id) | Khóa ngoại tham chiếu người dùng (`users.id`) |
| 3 | `message_id` | `varchar(255)` | Not Null, Unique(user_id, message_id) | Khóa ngoại tham chiếu chủ đề thảo luận (`messages.id`) |
| 4 | `subject` | `varchar(255)` | Cho phép NULL | Tiêu đề email nhận được |
| 5 | `sender` | `varchar(255)` | Cho phép NULL | Địa chỉ người gửi email |
| 6 | `recipient` | `varchar(255)` | Cho phép NULL | Địa chỉ đã gửi tới (x@, x+p{id}@ hoặc địa chỉ có mã), null với thư cũ |
| 7 | `received_at` | `timestamp` | Not Null | Thời điểm tiếp nhận bản ghi |
| 8 | `task_id` | `bigint` | Foreign Key → `tasks.id` (ON DELETE SET NULL) | Khóa ngoại tham chiếu công việc (`tasks.id`) |

#### Bảng `user_emails`

**Bảng 2.118. Thành phần dữ liệu bảng `user_emails`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null | Xóa theo user |
| 3 | `email` | `varchar(255)` | Unique, Not Null | Email phụ, chỉ để nhận ra người gửi thư tới địa chỉ chung (BR13.11) |
| 4 | `verified_at` | `timestamp` | Cho phép NULL | Null là chờ xác minh |
| 5 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 6 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `project_templates`

**Bảng 2.119. Thành phần dữ liệu bảng `project_templates`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null, Unique(user_id, name) | Chỉ người lưu thấy, dùng, xóa |
| 3 | `name` | `varchar(100)` | Not Null, Unique(user_id, name) | Tên hiển thị |
| 4 | `content` | `json` | Not Null | Section, field dự án, Work days, tên mốc, tab kèm config; tasks: việc chưa xong kèm ngày tương đối (BR03.09) |
| 5 | `used_at` | `timestamp` | Cho phép NULL | Lần gần nhất tạo dự án từ mẫu (BR03.10) |
| 6 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 7 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `field_templates`

**Bảng 2.120. Thành phần dữ liệu bảng `field_templates`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE CASCADE), Not Null, Unique(user_id, name) | Khóa ngoại tham chiếu người dùng (`users.id`) |
| 3 | `name` | `varchar(100)` | Not Null, Unique(user_id, name) | Tên hiển thị |
| 4 | `type` | `varchar(20)` | Not Null | Kiểu dữ liệu / phân loại bản ghi |
| 5 | `options` | `json` | Cho phép NULL | Danh sách tùy chọn của trường chọn (JSON) |
| 6 | `format` | `json` | Cho phép NULL | Định dạng hiển thị số/tiền tệ/phần trăm (JSON) |
| 7 | `created_at` | `timestamp` | Cho phép NULL | Thời điểm tạo bản ghi |
| 8 | `updated_at` | `timestamp` | Cho phép NULL | Thời điểm cập nhật bản ghi gần nhất |

#### Bảng `audit_logs`

**Bảng 2.121. Thành phần dữ liệu bảng `audit_logs`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `id` | `bigint` | Primary Key (Auto Increment) | Khóa chính tự tăng định danh bản ghi |
| 2 | `user_id` | `bigint` | Foreign Key → `users.id` (ON DELETE SET NULL) | NULL = hệ thống |
| 3 | `project_id` | `bigint` | Foreign Key → `projects.id` (ON DELETE SET NULL) | NULL = không thuộc dự án |
| 4 | `action` | `varchar(50)` | Not Null | Loại hành động được ghi nhận trong nhật ký kiểm toán |
| 5 | `auditable_type` | `varchar(30)` | Not Null | Loại thực thể đa hình chịu tác động |
| 6 | `auditable_id` | `bigint` | Not Null | Khóa chính của thực thể chịu tác động |
| 7 | `old_values` | `json` | Cho phép NULL | Ảnh chụp giá trị trường trước khi thay đổi (JSON) |
| 8 | `new_values` | `json` | Cho phép NULL | Ảnh chụp giá trị trường sau khi thay đổi (JSON) |
| 9 | `batch_id` | `char(36)` | Cho phép NULL | Uuid một lô: mỗi thao tác xóa (gồm mục xóa kèm) và mỗi lần Import CSV; Undo theo lô |
| 10 | `ip` | `varchar(45)` | Cho phép NULL | Địa chỉ IP thực hiện thao tác |
| 11 | `user_agent` | `varchar(255)` | Cho phép NULL | Chuỗi nhận diện trình duyệt/thiết bị thực hiện thao tác |
| 12 | `created_at` | `timestamp` | Not Null | Chỉ thêm, không sửa |

#### Bảng `sync_stamps`

**Bảng 2.122. Thành phần dữ liệu bảng `sync_stamps`**

| STT | Thuộc tính | Kiểu dữ liệu | Ràng buộc | Diễn giải |
| :-: | --- | --- | --- | --- |
| 1 | `scope` | `varchar(40)` | Primary Key | Phạm vi: user:{id} \| project:{id} \| inbox:{id} \| schedule:{id} \| timesheets:{id} \| meeting:{id} |
| 2 | `version` | `bigint` | Not Null, Default: `1` | Tăng mỗi khi phạm vi có thay đổi để trình duyệt tự làm mới không cần F5 |
| 3 | `updated_at` | `timestamp` | Not Null | Thời điểm cập nhật bản ghi gần nhất |

### 2.3.4. Mô tả ràng buộc toàn vẹn

Hệ thống thiết lập hệ thống ràng buộc toàn vẹn (RBTV) ở cả hai tầng — trực tiếp tại **MySQL 8** (`PRIMARY KEY`, `FOREIGN KEY`, `UNIQUE`, `CHECK`, cột sinh `GENERATED`) và tại **tầng nghiệp vụ Service/Policy** — chia theo hai nhóm chuẩn phân tích thiết kế dữ liệu:

#### Ràng buộc toàn vẹn trên một quan hệ

##### 1. Ràng buộc miền giá trị

**Bảng 2.123. Tổng hợp các ràng buộc miền giá trị tiêu biểu**

| STT | Bảng dữ liệu | Mô tả ràng buộc miền giá trị |
| :-: | --- | --- |
| 1 | `users` | Vai trò hệ thống (`role`) chỉ nhận `'user'` hoặc `'admin'`; ngày đầu tuần (`week_start`) chỉ nhận `0` (Chủ nhật) hoặc `1` (Thứ Hai); ngày nhắc timesheet (`timesheet_remind_day`) nằm trong đoạn `[1, 7]`. |
| 2 | `project_members` | Vai trò thành viên dự án (`role`) chỉ nhận một trong bốn giá trị: `'owner'`, `'editor'`, `'commenter'`, `'viewer'`. |
| 3 | `tasks` | Trạng thái công việc (`status`) chỉ nhận `'todo'` hoặc `'done'` (`CHECK tasks_chk_3`); nguồn tạo (`source`) thuộc `{'manual', 'ics', 'email'}`; thời lượng ước tính (`estimate_minutes`) nằm trong `[5, 1440]` khi khác NULL. |
| 4 | `time_entries` | Số phút ghi nhận (`minutes`) thuộc đoạn `[1, 1440]` (tối thiểu 1 phút, tối đa 24 giờ cho một bản ghi). |
| 5 | `project_budgets` | Loại ngân sách (`kind`) thuộc `{'cost', 'time'}`; phạm vi giờ tính Actual (`entries`) thuộc `{'all', 'billable', 'non_billable'}`; tiền tệ (`currency`) thuộc `{'VND', 'USD', 'EUR'}`; ngưỡng cảnh báo (`alert_percent`) thuộc `[1, 99]`. |
| 6 | `timesheet_submissions` | Trạng thái duyệt tuần (`status`) thuộc `{'submitted', 'approved', 'rejected'}`. |
| 7 | `fields` | Kiểu trường tùy chỉnh (`type`) thuộc `{'single_select', 'multi_select', 'number', 'text', 'date', 'people'}`; quyền sửa trường (`edit_access`) thuộc `{'all', 'owner', 'selected'}`. |
| 8 | `meetings` | Nguồn cuộc họp (`source`) thuộc `{'meet', 'recording'}`; trạng thái xử lý (`status`) thuộc `{'recording', 'processing', 'ready', 'failed'}`. |

Dưới đây là đặc tả chi tiết các ràng buộc miền giá trị tiêu biểu:

- **Ràng buộc 1 (RB1):** Trạng thái công việc chỉ nhận một trong hai giá trị `'todo'` hoặc `'done'`.
  - *Bối cảnh:* `TASKS`
  - *Nội dung:* $\forall t \in \text{TASKS}: t.\text{status} \in \{\text{'todo'}, \text{'done'}\}$
  - *Bảng tầm ảnh hưởng:*

| RB1 | Thêm | Sửa | Xóa |
| --- | :-: | :-: | :-: |
| `TASKS` | + | + (`status`) | − |

- **Ràng buộc 2 (RB2):** Vai trò thành viên trong dự án chỉ thuộc tập bốn vai trò phân quyền chuẩn.
  - *Bối cảnh:* `PROJECT_MEMBERS`
  - *Nội dung:* $\forall m \in \text{PROJECT\_MEMBERS}: m.\text{role} \in \{\text{'owner'}, \text{'editor'}, \text{'commenter'}, \text{'viewer'}\}$
  - *Bảng tầm ảnh hưởng:*

| RB2 | Thêm | Sửa | Xóa |
| --- | :-: | :-: | :-: |
| `PROJECT_MEMBERS` | + | + (`role`) | − |

- **Ràng buộc 3 (RB3):** Thời lượng ghi giờ mỗi dòng trong bảng `time_entries` phải nằm từ 1 đến 1.440 phút.
  - *Bối cảnh:* `TIME_ENTRIES`
  - *Nội dung:* $\forall e \in \text{TIME\_ENTRIES}: 1 \le e.\text{minutes} \le 1440$
  - *Bảng tầm ảnh hưởng:*

| RB3 | Thêm | Sửa | Xóa |
| --- | :-: | :-: | :-: |
| `TIME_ENTRIES` | + | + (`minutes`) | − |

##### 2. Ràng buộc liên thuộc tính

**Bảng 2.124. Tổng hợp các ràng buộc liên thuộc tính trên một quan hệ**

| STT | Bảng dữ liệu | Mô tả ràng buộc liên thuộc tính |
| :-: | --- | --- |
| 1 | `working_hours` | Giờ kết thúc làm việc phải lớn hơn giờ bắt đầu (`CHECK end_time > start_time`). |
| 2 | `away_ranges` | Ngày kết thúc khoảng nghỉ Out of office không được trước ngày bắt đầu (`end_date ≥ start_date`). |
| 3 | `time_blocks` | Thời điểm kết thúc khối giờ phải lớn hơn thời điểm bắt đầu (`CHECK end_at > start_at`). |
| 4 | `tasks` | Ngày bắt đầu (`start_date`) không được sau ngày đến hạn (`DATE(due_at)`); nếu công việc là mốc (`is_milestone = true`) thì `start_date`, `start_time` và `planned_on` phải bằng `NULL`. |
| 5 | `task_dependencies` | Một công việc không thể tự phụ thuộc vào chính nó (`CHECK task_id <> blocked_by_id`). |
| 6 | `comments` | Mỗi bình luận phải gắn vào đúng một đối tượng trong ba khóa (`task_id`, `message_id`, `page_id`). |
| 7 | `fields`, `views`, `pages` | Mỗi bản ghi chỉ thuộc sở hữu cá nhân (`user_id`) hoặc thuộc một dự án (`project_id`), không đồng thời rỗng hoặc đồng thời có cả hai. |

- **Ràng buộc 4 (RB4):** Thời điểm kết thúc của mọi khối giờ xếp lịch phải lớn hơn thời điểm bắt đầu.
  - *Bối cảnh:* `TIME_BLOCKS`
  - *Nội dung:* $\forall b \in \text{TIME\_BLOCKS}: b.\text{end\_at} > b.\text{start\_at}$
  - *Bảng tầm ảnh hưởng:*

| RB4 | Thêm | Sửa | Xóa |
| --- | :-: | :-: | :-: |
| `TIME_BLOCKS` | + | + (`start_at`, `end_at`) | − |

- **Ràng buộc 5 (RB5):** Công việc là cột mốc (`Milestone`) không có ngày bắt đầu và không có ngày kế hoạch.
  - *Bối cảnh:* `TASKS`
  - *Nội dung:* $\forall t \in \text{TASKS}: t.\text{is\_milestone} = \text{true} \Rightarrow (t.\text{start\_date} \text{ IS NULL} \land t.\text{planned\_on} \text{ IS NULL})$
  - *Bảng tầm ảnh hưởng:*

| RB5 | Thêm | Sửa | Xóa |
| --- | :-: | :-: | :-: |
| `TASKS` | + | + (`is_milestone`, `start_date`, `planned_on`) | − |

##### 3. Ràng buộc liên bộ

- **Ràng buộc 6 (RB6):** Mỗi dự án có tối đa một thành viên giữ vai trò Chủ dự án (`owner`), cưỡng chế ở mức CSDL bằng cột sinh `owner_flag` (`1` khi `role = 'owner'`, `NULL` trong các trường hợp còn lại) kết hợp chỉ mục duy nhất `(project_id, owner_flag)`.
  - *Bối cảnh:* `PROJECT_MEMBERS`
  - *Nội dung:* $\forall m_1, m_2 \in \text{PROJECT\_MEMBERS}: (m_1.\text{project\_id} = m_2.\text{project\_id} \land m_1.\text{role} = \text{'owner'} \land m_2.\text{role} = \text{'owner'}) \Rightarrow m_1.\text{id} = m_2.\text{id}$
  - *Bảng tầm ảnh hưởng:*

| RB6 | Thêm | Sửa | Xóa |
| --- | :-: | :-: | :-: |
| `PROJECT_MEMBERS` | + | + (`project_id`, `role`) | − |

- **Ràng buộc 7 (RB7):** Chống xử lý trùng lặp (idempotent) cho thư điện tử nhận qua Mailgun webhook theo cặp `(user_id, message_id)` trong bảng `inbound_emails` (và tương tự với `(source_id, uid, recurrence_id)` ở `calendar_events`, `(user_id, week)` ở `timesheet_submissions`, `(task_id, user_id, stage, due_at)` ở `reminder_logs`).
  - *Bối cảnh:* `INBOUND_EMAILS`
  - *Nội dung:* $\forall e_1, e_2 \in \text{INBOUND\_EMAILS}: (e_1.\text{user\_id} = e_2.\text{user\_id} \land e_1.\text{message\_id} = e_2.\text{message\_id}) \Rightarrow e_1.\text{id} = e_2.\text{id}$
  - *Bảng tầm ảnh hưởng:*

| RB7 | Thêm | Sửa | Xóa |
| --- | :-: | :-: | :-: |
| `INBOUND_EMAILS` | + | + (`user_id`, `message_id`) | − |

#### Ràng buộc toàn vẹn trên nhiều quan hệ

##### 1. Ràng buộc toàn vẹn khóa ngoại và chính sách xóa

Toàn bộ các liên kết khóa ngoại giữa 39 bảng được định nghĩa chặt trong migration MySQL với ba chiến lược hành vi khi bản ghi cha bị xóa hẳn:
- **`ON DELETE CASCADE`:** Áp dụng cho dữ liệu phụ thuộc hoàn toàn vào thực thể cha (`working_hours`, `away_ranges`, `project_members`, `project_invitations`, `tasks` theo `project_id`/`parent_id`, `task_dependencies`, `task_collaborators`, `time_blocks`, `fields`, `views`, `pages`, `page_versions`, `calendar_events`).
- **`ON DELETE SET NULL`:** Áp dụng cho các liên kết lịch sử hoặc gán tùy chọn cần bảo toàn bản ghi con (`tasks.assignee_id`, `tasks.assigned_by`, `time_entries.task_id`, `calendar_events.task_id`, `inbound_emails.task_id`, `meetings.project_id`/`page_id`, `audit_logs.user_id`/`project_id`).
- **`ON DELETE RESTRICT`:** Áp dụng cho tác giả/người tạo có giá trị kiểm toán (`tasks.creator_id`, `comments.author_id`, `messages.author_id`, `pages.creator_id`, `attachments.creator_id`, `time_entries.user_id`), phối hợp quy tắc tài khoản không bị xóa cứng (BR01.06, BR16.01).

##### 2. Ràng buộc liên thuộc tính và liên bộ giữa nhiều quan hệ

- **Ràng buộc 8 (RB8 — Không xếp khối giờ sau hạn chót):** Đối với công việc chưa quá hạn tại thời điểm tạo/dời khối giờ, mọi khối giờ trong `time_blocks` phải kết thúc không sau hạn chót `due_at` của công việc tương ứng trong `tasks` (BR06.04).
  - *Bối cảnh:* `TIME_BLOCKS`, `TASKS`
  - *Nội dung:* $\forall b \in \text{TIME\_BLOCKS}, \exists t \in \text{TASKS}: (b.\text{task\_id} = t.\text{id} \land t.\text{due\_at} \text{ IS NOT NULL} \land t.\text{due\_at} > \text{NOW}()) \Rightarrow b.\text{end\_at} \le t.\text{due\_at}$
  - *Bảng tầm ảnh hưởng:*

| RB8 | Thêm | Sửa | Xóa |
| --- | :-: | :-: | :-: |
| `TIME_BLOCKS` | + | + (`end_at`, `task_id`) | − |
| `TASKS` | − | + (`due_at`) | − |

- **Ràng buộc 9 (RB9 — Khóa ghi giờ khi Timesheet đã nộp hoặc đã duyệt):** Người dùng không thể thêm, sửa hoặc xóa bản ghi `time_entries` rơi vào tuần mà `timesheet_submissions` tương ứng đang ở trạng thái `'submitted'` hoặc `'approved'` (BR07.05).
  - *Bối cảnh:* `TIME_ENTRIES`, `TIMESHEET_SUBMISSIONS`
  - *Nội dung:* $\forall e \in \text{TIME\_ENTRIES}, \nexists s \in \text{TIMESHEET\_SUBMISSIONS}: (s.\text{user\_id} = e.\text{user\_id} \land s.\text{week} \le e.\text{spent\_on} \le s.\text{week} + 6 \land s.\text{status} \in \{\text{'submitted'}, \text{'approved'}\})$
  - *Bảng tầm ảnh hưởng:*

| RB9 | Thêm | Sửa | Xóa |
| --- | :-: | :-: | :-: |
| `TIME_ENTRIES` | + | + (`spent_on`, `minutes`) | + |
| `TIMESHEET_SUBMISSIONS` | + | + (`status`) | − |

##### 3. Ràng buộc thuộc tính tổng hợp

- **Ràng buộc 10 (RB10 — Tổng thời gian ghi nhận trong ngày không vượt 24 giờ):** Tổng số phút ghi nhận của một người dùng trên mọi công việc và dự án trong cùng một ngày `spent_on` không vượt quá `1.440` phút (BR07.01, cưỡng chế qua khóa hàng giao dịch theo người dùng trong `TimeEntryService`).
  - *Bối cảnh:* `TIME_ENTRIES`
  - *Nội dung:* $\forall u \in \text{USERS}, \forall d \in \text{DATE}: \sum_{e \in \text{TIME\_ENTRIES},\, e.\text{user\_id}=u.\text{id},\, e.\text{spent\_on}=d} e.\text{minutes} \le 1440$
  - *Bảng tầm ảnh hưởng:*

| RB10 | Thêm | Sửa | Xóa |
| --- | :-: | :-: | :-: |
| `TIME_ENTRIES` | + | + (`minutes`, `spent_on`) | − |

##### 4. Cơ chế xóa mềm và khóa phiên bản lạc quan

- **Xóa mềm (`deleted_at`) kết hợp Thùng rác 30 ngày:** Áp dụng trên 9 thực thể trọng yếu (`projects`, `tasks`, `status_updates`, `messages`, `comments`, `pages`, `attachments`, `calendar_sources`, kèm liên kết khôi phục qua `audit_logs`). Mọi thao tác xóa bắt buộc chạy trong `AuditService::batch()` để bảo đảm hoàn tác toàn lô (Undo) và tự động dọn cứng sau 30 ngày bởi lệnh `trash:purge` (BR15.07).
- **Khóa phiên bản lạc quan (Optimistic Locking):** Áp dụng mã `pages.version` (khi lưu nội dung Page) và `tabs_version` / `field.version` (khi đổi cấu hình hoặc thứ tự tab view, option section). Khi hai người chỉnh sửa đồng thời, máy chủ khóa dòng kiểm tra phiên bản trong giao dịch và trả HTTP `409 Conflict` để ngăn ghi đè im lặng (BR04.01, BR10.02).
- **Nhật ký kiểm toán chỉ thêm (`audit_logs`) và mốc đồng bộ (`sync_stamps`):** `audit_logs` không có cột `updated_at`/`deleted_at` (append-only) làm nguồn sự thật duy nhất cho Undo, History, Activity và bảng Contribution; bảng `sync_stamps` tăng nguyên tử cột `version` theo từng phạm vi (`user:{id}`, `project:{id}`, `inbox:{id}`, ...) phục vụ cơ chế Đồng bộ trực tiếp 3 tầng.

## 2.4. Thiết kế kiến trúc, luồng nghiệp vụ chính và giao diện

### 2.4.1. Kiến trúc tổng thể

![Sơ đồ kiến trúc tổng thể hệ thống](tai-nguyen/kien-truc/kien-truc-tong-the.png)

*Hình 2.169. Sơ đồ kiến trúc tổng thể hệ thống*

- **Ứng dụng web monolith phân tầng (Laravel 13 + MySQL 8.0/8.4):** Trình duyệt tương tác với máy chủ qua Nginx + PHP-FPM; giao diện kết xuất bằng Blade kết hợp Alpine.js, FullCalendar (riêng trang Schedule), Tiptap và KaTeX. Mọi kiểm tra phân quyền, nghiệp vụ, lọc HTML và đồng bộ ngoài đều thực thi ở phía PHP.
- **Xử lý nền bằng Queue Worker (`kairo-queue.service` qua bảng `jobs`):** Tách các tác vụ gọi dịch vụ ngoài có độ trễ lớn khỏi chu kỳ HTTP: job `ProcessMeeting` (chép lời âm thanh và viết biên bản bằng Gemini, timeout 900 giây), job `PushGoogleCalendar` (đối soát hạn lên Google Calendar sau 30 giây) và email `UnblockedMail` (trễ 60 giây khớp thời hạn Undo).
- **Bộ lập lịch (`php artisan schedule:run` mỗi phút):** Tự động chạy `notifications:send` (1 phút), `calendars:sync` và `meetings:close-stale` (5 phút), `meet:import` (10 phút), `meetings:sync-planned` (15 phút), `calendar:push` (1 giờ) và `trash:purge` (hàng ngày).
- **Tích hợp ngoài và các điểm vào không dùng session:**
  - **Mailgun (2 chiều):** Gửi email đi qua SMTP và nhận email đến qua `POST /webhooks/inbound-email/mime` (bảo vệ bằng chữ ký HMAC-SHA256 + chống phát lại + tự kiểm DKIM RFC 6376).
  - **Google APIs & Gemini API:** OAuth 2.0 cho Calendar (đọc/ghi), Meet (đọc bản chép lời), Drive Picker (`drive.file`), cùng Gemini API xử lý ngôn ngữ tự nhiên cho Meeting.
  - **MCP Server (`/mcp`):** Cấp quyền OAuth 2.0 qua Laravel Passport (`guard: api`, scope `mcp:use`) cho trợ lý AI bên ngoài, kèm endpoint tải tệp dùng một lần `/mcp-uploads/{token}`.
  - **Link xuất lịch iCal (`/ical/{user}/{token}.ics`):** Chỉ đọc, xác thực bằng token 40 ký tự hex so `hash_equals`, không tạo session/cookie.

### 2.4.2. Mô hình MVC và phân lớp

![Tổ chức Model – View – Controller và các lớp bổ sung](tai-nguyen/kien-truc/cac-lop-mvc.png)

*Hình 2.170. Tổ chức Model – View – Controller và các lớp bổ sung*

**Bảng 2.125. Trách nhiệm các thành phần trong kiến trúc**

| Lớp | Trách nhiệm | Ví dụ trong mã nguồn |
| --- | --- | --- |
| **Middleware** | Xác thực phiên/OAuth, kiểm tra khóa tài khoản (`EnsureAccountActive`), kiểm quyền quản trị (`EnsureUserIsAdmin`), chống cache trang HTML và JSON (`NoStoreHtml`), giới hạn tần suất | `app/Http/Middleware/*` |
| **Controller** | Nhận HTTP request, kiểm dữ liệu đầu vào và gọi Policy, điều phối sang Service, trả Blade view hoặc JSON; không chứa logic nghiệp vụ | `TaskController`, `TimeBlockController`, `TimesheetController`, `MeetingController`, `InboundEmailController` (46 controller) |
| **FormRequest & Policy** | Chuẩn hóa xác thực đầu vào và phân quyền tập trung ở máy chủ | `app/Http/Requests/*`, `TaskPolicy`, `ProjectPolicy`, `MeetingPolicy`, `TimeEntryPolicy` (13 policy) |
| **Service & Support** | Tầng nghiệp vụ cốt lõi và tiện ích bảo mật/định dạng | `TaskService`, `PlannerService`, `TimesheetService`, `MeetingService`, `IcsSyncService`, `EmailToTaskService`, `AuditService`, `SyncService`, `App\Support\MailAuth`, `App\Support\Html` (47 service) |
| **MCP Layer (`app/Mcp/`)** | Định nghĩa MCP Server, **47 Tool** và **4 Prompt** tái sử dụng trực tiếp Policy và Service của web | `KairoServer`, `app/Mcp/Tools/*`, `app/Mcp/Prompts/*` |
| **Queue Jobs & Commands** | Tác vụ chạy nền bất đồng bộ và lệnh định kỳ của Scheduler | `ProcessMeeting`, `PushGoogleCalendar`, `SendNotifications`, `SyncCalendars`, `ImportMeetTranscripts` |
| **Model** | Ánh xạ **39 bảng CSDL**, quan hệ Eloquent, scope truy vấn, cast mã hóa (`encrypted`) và trait `Auditable` | `Task`, `Project`, `TimeBlock`, `TimeEntry`, `Meeting`, `GoogleConnection`, `PageVersion` (35 model) |
| **View & Frontend** | Giao diện Blade (`resources/views/`) + module JavaScript Alpine.js/Vite (`resources/js/`), FullCalendar, Tiptap, KaTeX | `organize/my-tasks`, `projects/show`, `planner/schedule`, `timesheets/index`, `meetings/show` |

### 2.4.3. Thiết kế các thành phần hệ thống

![Sơ đồ phân rã 16 phân hệ theo 5 nhóm chức năng](tai-nguyen/kien-truc/phan-ra-phan-he.png)

*Hình 2.171. Sơ đồ phân rã 16 phân hệ theo 5 nhóm chức năng*

**Bảng 2.126. Danh sách 16 phân hệ chính (chia theo 5 nhóm A–E)**

| # | Phân hệ | Use case | Chức năng chính | Bảng CSDL chính |
| --- | --- | --- | --- | --- |
| 01 | Tài khoản | UC01.01–UC01.03 | Xác thực, hồ sơ, giờ làm việc, nghỉ trưa, Out of office, Settings, email phụ | `users`, `user_emails`, `working_hours`, `away_ranges` |
| 02 | Công việc | UC02.01–UC02.08 | Việc, mốc, việc con, phụ thuộc FS, lặp lại, collaborator, tạo nhanh, xóa | `tasks`, `task_dependencies`, `task_collaborators` |
| 03 | Dự án | UC03.01–UC03.07 | Dự án, Template gallery, 4 vai trò, lời mời, Overview/Status updates, mẫu dự án & field | `projects`, `project_members`, `project_invitations`, `status_updates`, `status_drafts`, `project_templates`, `field_templates` |
| 04 | Tổ chức việc | UC04.01–UC04.06 | My tasks, tab view (List/Board/Calendar), Options, Save view, section, 6 kiểu field, Field access, tìm kiếm, phím tắt | `views`, `fields`, `tasks.field_values` |
| 05 | Tiến độ & Nguồn lực | UC05.01 | Gantt (đường găng, baseline, auto-schedule, kéo thả 2 chiều), Workload theo ngày | `tasks`, `task_dependencies`, `working_hours`, `away_ranges` |
| 06 | Lập kế hoạch | UC06.01–UC06.04 | Planner, Schedule (Day/Week/Month), khối giờ, khối lỡ, Planned/Available, dock việc đang làm, popup Your day | `tasks`, `time_blocks`, `calendar_events`, `working_hours` |
| 07 | Thời gian & Chi phí | UC07.01–UC07.04 | Ghi giờ, đồng hồ bấm giờ chạy nền, Budget tiền/giờ & đơn giá, cảnh báo ngân sách, Timesheets tuần & duyệt | `time_entries`, `timers`, `project_budgets`, `project_rates`, `timesheet_submissions`, `timesheet_rows` |
| 08 | Báo cáo & Đóng góp | UC08.01–UC08.02 | Dashboard My tasks (Project progress) & dự án (Time/Budget), Story points, bảng Contribution & xuất minh chứng | `tasks`, `time_entries`, `audit_logs` |
| 09 | Trao đổi | UC09.01–UC09.02 | Bình luận việc, Messages của dự án, @mention trong bình luận | `comments`, `messages`, `mention_logs` |
| 10 | Tài liệu & Page | UC10.01–UC10.02 | Documents, Category, tệp/link an toàn, Page Tiptap nâng cao + KaTeX + Version History + chống ghi đè, ghim tab, Embed | `pages`, `page_versions`, `attachments`, `views` |
| 11 | Cuộc họp AI | UC11.01–UC11.08 | Nhập bản chép lời Google Meet, tự ghi âm WebM, biên bản AI & gợi ý việc Gemini, lên lịch/gắn họp dự án | `meetings`, `project_meetings`, `pages`, `calendar_events` |
| 12 | Thông báo & Inbox | UC12.01–UC12.03 | Inbox, Do not disturb, nhắc 4 mốc, Your day, email gom, Đồng bộ trực tiếp 3 tầng | `inbox_notifications`, `reminder_logs`, `mention_logs`, `sync_stamps` |
| 13 | Tích hợp & Nhập/Xuất | UC13.01–UC13.12 | Nguồn `.ics` & Google Calendar 2 chiều, Classroom, iCal lịch kế hoạch, Email-to-Task (DKIM), Google Drive Picker, Import/Export CSV | `calendar_sources`, `calendar_events`, `google_connections`, `inbound_emails`, `user_emails` |
| 14 | MCP Server | UC14.01–UC14.07 | OAuth 2.0 Passport, **47 tool** & **4 prompt** cho trợ lý AI, xác nhận 2 bước, đọc link đa phương thức, upload link, Undo 10 phút | Dùng chung bảng nghiệp vụ + `oauth_*` (Passport) |
| 15 | Lịch sử & Khôi phục | UC15.01–UC15.04 | Nhật ký chỉ thêm, Undo theo lô, History, Activity, Trash 30 ngày | `audit_logs`, cột `deleted_at` các bảng xóa mềm |
| 16 | Quản trị | UC16.01–UC16.02 | Quản lý, khóa/mở khóa tài khoản, chỉ định người duyệt timesheet, chuyển chủ, xem Audit log siêu dữ liệu | `users`, `audit_logs`, `project_members` |

### 2.4.4. Phân tích luồng nghiệp vụ chính

Luồng nghiệp vụ xương sống của Kairo là **"từ mọi nguồn việc đến khung giờ thực hiện và tổng kết"**: việc đi vào hệ thống (tạo tay, nguồn `.ics`/Google Calendar loại Task, email chuyển tiếp xác thực DKIM, gợi ý từ biên bản họp AI, giao việc trong dự án, Import CSV hoặc tạo qua MCP) → vào thẳng My tasks ở trạng thái `todo` (kèm thông báo Inbox) → phân bổ theo ngày trên Planner (`planned_on`) → xếp khối giờ trên Schedule tránh sự kiện bận và giờ nghỉ trưa (`time_blocks`) → thực hiện kèm theo dõi trên dock góc màn hình và ghi giờ/bấm đồng hồ (`time_entries`/`timers`) → hoàn thành (trả lại giờ thừa, sinh kỳ kế tiếp nếu lặp lại) → tổng hợp lên Dashboard, Workload, Timesheets và bảng Contribution.

**Bảng 2.127. Các bước của luồng nghiệp vụ chính**

| Bước | Hành động | Quy tắc / kiểm tra chính |
| --- | --- | --- |
| 1 | **Tiếp nhận việc:** Tự tạo, đồng bộ nguồn lịch loại Task, chuyển tiếp email (`x@` hoặc `{token}@`), duyệt gợi ý họp AI, nhận việc được giao, Import CSV hoặc gọi tool MCP. Việc ở `todo` và vào section đầu My tasks của người phụ trách (việc dự án chưa giao vào section đầu dự án). | BR02.01, BR02.03, BR04.09, BR08.03, BR09.03, BR09.10, BR10.04 |
| 2 | **Thông báo ngữ cảnh:** Inbox người phụ trách nhận dòng báo tương ứng (được giao, email thành việc, gộp đồng bộ lịch, cuộc họp sẵn sàng…), bấm mở ngay việc. | BR02.13 |
| 3 | **Lập kế hoạch theo ngày (Planner):** Việc `todo` chưa xếp nằm ở khay Unscheduled; kéo vào cột ngày hoặc chọn ngày Planned trong panel để đặt `planned_on` (phải trước hạn); đối chiếu `Planned / Available` (đã trừ giờ nghỉ trưa). | BR01.08, BR06.01, BR06.06, BR06.08 |
| 4 | **Xếp khung giờ (Schedule):** Kéo việc vào lưới giờ (hoặc chọn giờ ở panel, bấm ô trống tạo mới); máy chủ chặn kết thúc sau hạn, cảnh báo nếu chồng giờ bận; tạo khối giờ sẽ xóa `planned_on`. Việc có `planned_on` chưa có khối tự chảy lên lưới tránh giờ nghỉ trưa. | BR06.02–BR06.04, BR06.09 |
| 5 | **Thực hiện & ghi giờ:** Dock góc dưới phải đếm ngược khối đang chạy; có thể bật đồng hồ bấm giờ hoặc ghi giờ thực làm; với việc dự án, kéo thẻ sang section tiến độ mà không đổi trạng thái. Khối đã qua mà việc chưa xong là khối lỡ (gợi ý ở From previous days). | BR03.03, BR06.07, BR06.11, BR07.01, BR07.02 |
| 6 | **Hoàn thành:** Mark complete chuyển `todo` → `done`, ghi `completed_at`, xóa khối chưa bắt đầu và cắt khối đang chạy về hiện tại làm tròn 15 phút; sinh kỳ kế tiếp nếu có `repeat`; báo `unblocked` cho việc chờ. | BR02.02, BR02.06, BR02.11, BR06.05, BR12.02 |
| 7 | **Báo cáo & kiểm chứng:** Dashboard, Workload, Budget/Timesheets và bảng Contribution cập nhật tức thời theo dữ liệu và nhật ký thao tác. | BR04.11, BR07.03–BR07.05, BR11.03, BR12.08 |

![Sơ đồ hoạt động tổng thể luồng nghiệp vụ chính](tai-nguyen/van-hanh/luong-nghiep-vu-chinh.png)

*Hình 2.172. Sơ đồ hoạt động tổng thể luồng nghiệp vụ chính*

![Sơ đồ trạng thái và mốc kế hoạch của việc](tai-nguyen/trang-thai/trang-thai-viec.png)

*Hình 2.173. Sơ đồ trạng thái và mốc kế hoạch của việc*

**Bảng 2.128. Bảng chuyển trạng thái và mốc kế hoạch**

| Hiện tại | Hành động | Vai trò | Kế tiếp | Điều kiện / Quy tắc |
| --- | --- | --- | --- | --- |
| (chưa có) | Add task, Import CSV, nguồn lịch Task, Email, duyệt gợi ý Meeting, giao việc, MCP | Người dùng, Biên tập, Hệ thống | `todo`, chưa xếp | BR02.01, BR02.03, BR04.09, BR08.03, BR09.03, BR09.10 |
| (chưa có) | Bấm ô giờ trống lưới Schedule; nguồn lịch Task gặp sự kiện có độ dài chưa kết thúc | Người dùng, Hệ thống | `todo`, có khối giờ | BR06.02, BR09.03 |
| `todo`, chưa xếp | Kéo vào cột ngày ở Planner; chọn ngày dòng Planned trong panel; Snooze/Schedule today ở Your day | Người phụ trách | `todo`, có ngày kế hoạch | BR06.01, BR06.10 (trước hạn, trừ việc đã quá hạn) |
| `todo`, có ngày kế hoạch | Ngày kế hoạch đã qua mà việc chưa xong | Hệ thống (suy ra) | Hiện ở From previous days | BR06.01, BR06.07 |
| `todo`, chưa xếp hoặc có ngày kế hoạch | Kéo vào lưới Schedule / ngăn Schedule day panel; chọn giờ dòng Planned trong panel | Người phụ trách | `todo`, có khối giờ (`planned_on` về rỗng) | BR06.02, BR06.04 |
| `todo`, có khối giờ | Mọi khối giờ đã kết thúc mà việc chưa xong | Hệ thống (suy ra) | Khối lỡ (hiện ở From previous days / Schedule) | BR06.07 |
| Khối lỡ | Kéo tạo khối mới / dời khối / xóa khối / kéo sang cột ngày Planner | Người phụ trách | Có khối giờ mới, có ngày kế hoạch hoặc về chưa xếp | BR06.02, BR06.07 |
| `todo` (mọi mốc) | Giao lại cho người khác (hoặc rời/bị gỡ khỏi dự án) | Chủ dự án, Biên tập | `todo` của người mới (hoặc chưa giao), chưa xếp | BR02.03, BR03.03 (xóa khối chưa chạy và `planned_on` người cũ) |
| `todo` (mọi mốc) | Mark complete | Người phụ trách, Biên tập | `done` (và sinh bản lặp kế tiếp nếu có) | BR02.02, BR02.06, BR06.05, BR15.01 |
| `done` | Bấm lại vòng tròn (mở lại) | Người phụ trách, Biên tập | `todo` | BR02.02 (không phục hồi khối đã xóa/cắt, trừ khi Undo trong 60 giây) |

Một số luồng phụ quan trọng khác:

- **Đồng bộ lịch 2 chiều (UC13.02, UC13.06):** Chiều vào tải nguồn `.ics` (chống SSRF) hoặc Google Calendar API (`singleEvents`), mở rộng sự kiện lặp, lọc từ khóa và cập nhật trong một giao dịch; lỗi giữ nguyên dữ liệu cũ. Chiều ra (`PushGoogleCalendar` sau 30 giây và `calendar:push` mỗi giờ) đối soát tập hạn `todo` với các sự kiện mang dấu `kairoApp=1` trên lịch chính Google theo nguyên tắc Kairo luôn thắng (BR13.07).
- **Nhận email thành việc với tự kiểm DKIM (UC13.08):** Thay vì chỉ tin tiêu đề người gửi (dễ bị giả mạo), với địa chỉ chung `x@`/`x+p{id}@`, Kairo nhận thư gốc `body-mime` từ Mailgun và tự xác minh chữ ký số DKIM (`rsa-sha256` qua khóa công khai DNS) cùng trường `To`/`Cc` được ký trước khi ánh xạ sang chủ tài khoản (email chính đã xác nhận hoặc email phụ `user_emails`), kết hợp bảng `inbound_emails` chống trùng idempotent (BR13.10, BR13.11).
- **Xử lý cuộc họp bằng AI (UC11.02–UC11.04):** Job `ProcessMeeting` tách xử lý chép lời từng đoạn âm thanh WebM và sinh biên bản JSON schema bằng Gemini ra khỏi HTTP request, lưu dần từng phần để phục hồi khi lỗi và tự xóa tệp âm thanh sau khi hoàn tất (BR11.06).
- **Lập và duyệt Timesheet tuần (UC07.04):** Khóa thao tác ghi/sửa/xóa giờ theo trạng thái tuần (`submitted`/`approved`) ngay trong `TimeEntryService::checkUnlocked`, đồng thời tự dừng đồng hồ bấm giờ nếu đang chạy trong tuần sắp nộp (BR07.02, BR07.05).

### 2.4.5. Thiết kế route và endpoint

Hệ thống có tổng cộng **232 route** (đo thực tế bằng `php artisan route:list --json`, bao gồm các route xác thực, 15 tệp module trong `routes/modules/`, `routes/ai.php` cho MCP/Passport và route hệ thống). Trang gốc `/` chuyển hướng tới `/my-tasks` (khách chưa đăng nhập chuyển về `/login`). Chuẩn mã lỗi thống nhất: `401`/`403` cho xác thực và phân quyền, `404` không tồn tại, `409` xung đột phiên bản/dữ liệu, `419` hết hạn CSRF, `422` dữ liệu không hợp lệ, `429` vượt giới hạn tốc độ.

**Bảng 2.129. Tổng hợp nhóm route và endpoint chính**

| Nhóm / Tệp route | Phương thức & Đường dẫn tiêu biểu | Mô tả | Quyền |
| --- | --- | --- | --- |
| **Xác thực (`routes/auth.php`)** | `GET/POST /register`, `/login`, `/login/check`, `/logout`, `/forgot-password`, `/reset-password/{token}` | Đăng ký (mặc định bật, tắt trả 404), đăng nhập hai bước, đăng xuất, đặt lại mật khẩu | Khách / Người dùng |
| **Tài khoản & Cài đặt (`account.php`)** | `GET/PATCH /profile`, `/settings/{account,display,schedule,navigation}`, `PUT /settings/password`, `PUT /settings/away`, `POST /settings/logout-others` | Hồ sơ, mật khẩu, hiển thị, giờ làm việc + nghỉ trưa, thanh bên, Out of office | Người dùng |
| | `POST/DELETE /settings/emails/*`, `GET /settings/emails/{userEmail}/verify` (signed); `GET/DELETE /settings/apps/*` | Quản lý tối đa 5 email phụ xác minh 24 giờ; quản lý ứng dụng MCP đã kết nối | Người dùng |
| **Việc & Inbox (`tasks.php`)** | `GET /inbox`, `/inbox/peek`; `PATCH /inbox/notifications/{notification}`; `POST /inbox/notifications/{what}` | Hộp thông báo Inbox, thăm dò thông báo trình duyệt, đọc/Bookmark/Archive | Người dùng |
| | `POST /tasks`, `GET /tasks/done`, `GET/PATCH/DELETE /tasks/{task}`, `PATCH /tasks/dates`, `POST /tasks/{task}/duplicate`, `PATCH /tasks/{task}/{status,parent}` | CRUD việc, phân trang việc xong, dời ngày hàng loạt, nhân bản, hoàn thành, việc con | Policy việc |
| | `POST/DELETE /tasks/{task}/dependencies/*`, `POST/DELETE /tasks/{task}/collaborators/*` | Nối/gỡ phụ thuộc FS; thêm/bỏ collaborator hoặc tự Join/Leave | Biên tập / Bình luận+ |
| **Tổ chức việc (`organize.php`, `search.php`)** | `GET /my-tasks`, `POST/PATCH/DELETE /views/*`, `PUT /views/order`, `POST /embeds/check`, `POST /tasks/export` | My tasks, quản lý tab view, kiểm tra link Embed, xuất CSV | Người dùng / Biên tập |
| | `POST/PATCH/DELETE /fields/*`, `/fields/{field}/options/*`, `PUT /fields/{field}/access`, `PUT /projects/{project}/columns/{key}/access`, `POST/DELETE /field-templates/*` | Quản lý field (6 kiểu), option/section, Field access, mẫu thuộc tính | Biên tập / Chủ dự án |
| | `GET /search`, `GET /search/results` | Tìm nhanh thanh trên và trang kết quả tìm kiếm mở rộng | Người dùng |
| **Dự án & Trao đổi (`projects.php`)** | `GET/POST /projects`, `GET /projects/new`, `GET/PATCH/DELETE /projects/{project}`, `PATCH /projects/{project}/{star,description}`, `GET /projects/{project}/{workload,baseline,contribution/export}` | Danh sách, Template gallery, chi tiết dự án, Workload, Gantt Baseline, minh chứng Contribution | Policy dự án |
| | `POST /projects/{project}/status-drafts`, `GET/PATCH/DELETE /status-drafts/{draft}`, `POST/PUT/DELETE /status-drafts/{draft}/highlights/*`, `POST /status-drafts/{draft}/post`, `DELETE /status-updates/{update}`, `PATCH /projects/{project}/status-reminder` | Soạn nháp, quản lý mục nổi bật, đăng/xóa bài cập nhật trạng thái và nhắc thứ Sáu | Biên tập+ |
| | `GET/PATCH/DELETE /projects/{project}/members/*`, `PUT /projects/{project}/owner`, `DELETE /projects/{project}/membership`, `POST/DELETE /projects/{project}/invitations/*`, `POST /projects/{project}/invite-link`, `GET/POST /invitations/{token}` | Thành viên, chuyển chủ, rời dự án, mời email/link và trang nhận lời mời | Chủ dự án / Khách |
| | `POST /projects/{project}/import`, `/import/confirm`; `POST/DELETE /projects/{project}/template`, `/project-templates/{template}` | Import CSV xem trước/xác nhận; lưu và xóa mẫu dự án | Biên tập+ / Thành viên |
| | `GET/POST /tasks/{task}/comments`, `PATCH/DELETE /comments/{comment}`, `GET/POST /projects/{project}/messages`, `DELETE /messages/{message}`, `POST /messages/{message}/comments`, `GET/POST /pages/{page}/comments`, `POST /pages/{page}/threads/{thread}/resolve` | Bình luận việc, Messages và bình luận gắn chữ có Resolve trên Page | Bình luận+ / Biên tập+ |
| **Tài liệu (`documents.php`)** | `GET/POST /documents`, `POST/DELETE /tasks/{task}/attachments/*`, `POST /pages/{page}/attachments`, `GET/PATCH/DELETE /attachments/{attachment}`, `POST /attachments/{attachment}/move`, `POST/PUT /doc-categories` | Documents, tải lên/xem/chuyển tệp & link, quản lý Category | Người dùng / Biên tập+ |
| | `POST /pages`, `GET/PATCH/DELETE /pages/{page}`, `GET /pages/{page}/view`, `POST /pages/{page}/{duplicate,move,editing}` | Tạo, soạn, xem chia sẻ chỉ đọc, nhân bản, chuyển nơi và heartbeat đang sửa Page | Người dùng / Biên tập+ |
| | `POST /mcp-uploads/{token}` (ngoài `web`, `throttle:mcp-upload`) | Tải tệp dùng một lần do tool MCP `create_upload_link` cấp | Token ký 1 lần |
| **Lập kế hoạch (`planner.php`)** | `GET /planner`, `GET /schedule`, `GET/POST/PATCH/DELETE /time-blocks/*` | Planner, Schedule (Day/Week/Month) và CRUD khối giờ | Người dùng / Chủ khối |
| | `POST /settings/plan-calendar`, `GET /ical/{user}/{token}.ics` (ngoài `web`, 60/phút) | Tạo/reset và xuất lịch kế hoạch iCal một chiều | Người dùng / Token iCal |
| **Chi phí (`time.php`)** | `GET/POST /tasks/{task}/time`, `PATCH/DELETE /time/{entry}`, `GET/POST /projects/{project}/time`, `GET /time/daily`, `GET/POST/DELETE /timer`, `/tasks/{task}/timer` | Ghi giờ việc & General work, tổng hợp ngày/dự án, đồng hồ bấm giờ | Biên tập+ / Chủ dự án |
| | `GET/PUT /projects/{project}/budget`; `GET /timesheets`, `/timesheets/export`, `PUT /timesheets/settings`, `GET/POST/DELETE /timesheets/{week}`, `/timesheets/{week}/{rows,review,copy,clear}` | Ngân sách, đơn giá; lưới Timesheet tuần, nộp/thu hồi/duyệt/từ chối và xuất CSV | Chủ dự án / Người duyệt |
| **Cuộc họp (`meetings.php`)** | `GET /meetings`, `GET/PATCH/DELETE /meetings/{meeting}`, `POST /meetings/{meeting}/{regenerate,suggestions}`, `DELETE /meetings/{meeting}/suggestions/{suggestion}` | Kho biên bản AI, viết lại biên bản, duyệt/bỏ việc gợi ý | Policy meeting |
| | `POST /meetings/record`, `/meetings/{meeting}/{parts,chunks,finish}` | Luồng tự ghi âm WebM phân đoạn trên trình duyệt | Người dùng / Biên tập+ |
| | `POST /meetings/schedule`, `POST /meetings/upcoming`, `PATCH/DELETE /meetings/upcoming/{projectMeeting}`, `POST /meetings/upcoming/{projectMeeting}/cancel` | Lên lịch Google Meet cho dự án, gắn/sửa/hủy cuộc họp sắp tới | Biên tập+ / Người lên lịch |
| **Tích hợp (`calendars.php`, `google.php`, `email.php`)** | `GET/POST/PATCH/DELETE /calendar-sources/*`, `GET /calendar-sources/google`, `POST /calendar-sources/{source}/{google,sync}`, `POST /calendar-events/{event}/convert`, `PATCH /calendar-events/{event}` | Quản lý nguồn `.ics`/Google, đồng bộ, chuyển thành việc, ẩn sự kiện | Chủ nguồn |
| | `GET /google/{connect,callback,drive-token}`, `POST /google/calendar-push`, `DELETE /google` | Kết nối Google OAuth, cấp token Google Picker, bật/tắt ghi hạn, ngắt kết nối | Người dùng |
| | `GET/POST /settings/inbox-address`, `POST /webhooks/inbound-email`, `POST /webhooks/inbound-email/mime` (ngoài `web`) | Địa chỉ nhận email và webhook Mailgun (xác thực chữ ký + DKIM) | Người dùng / Mailgun |
| **MCP (`routes/ai.php` + Passport)** | `POST /oauth/register`, `POST/GET /mcp`, `GET/POST /oauth/*`, `GET /.well-known/*` | Đăng ký động client, luồng OAuth 2.0 và endpoint MCP (`auth:api`, `mcp:use`, 120/phút) | Ứng dụng MCP |
| **Thông báo & Lịch sử (`notifications.php`, `history.php`)** | `GET /dashboard`, `GET/PATCH /settings/notifications`, `POST /settings/notifications/test` | Dữ liệu Dashboard và cài đặt thông báo | Người dùng |
| | `POST /undo/{batch}`, `POST /audit-logs/{log}/restore`, `GET /{tasks,pages}/{id}/history`, `GET /projects/{project}/activity`, `GET /trash`, `POST /trash/{type}/{id}/restore` | Hoàn tác theo lô, khôi phục giá trị/phiên bản, Activity dự án và Trash | Policy tương ứng |
| **Quản trị (`admin.php`)** | `GET/POST/PATCH /admin/users/*`, `PUT /admin/users/{user}/reviewer`, `PUT /admin/projects/{project}/owner`, `GET /admin/audit-logs` | Quản lý/cấp/khóa tài khoản, chỉ định người duyệt timesheet, chuyển chủ dự án khóa, Audit log siêu dữ liệu | Quản trị viên |

### 2.4.6. Thiết kế UI/UX

#### Sơ đồ điều hướng và danh sách màn hình

![Sơ đồ điều hướng (sitemap)](tai-nguyen/kien-truc/so-do-dieu-huong.png)

*Hình 2.174. Sơ đồ điều hướng (sitemap)*

**Bảng 2.130. Danh sách màn hình chính**

| Màn hình | Mục đích |
| --- | --- |
| Đăng nhập, Đăng ký, Quên mật khẩu, Đặt mật khẩu lần đầu | Vào hệ thống, khôi phục truy cập và đổi mật khẩu cấp lần đầu (`/first-password`) |
| Thanh bên (mọi màn hình) | Điều hướng Inbox, My tasks, Planner, Schedule, Projects, Timesheets (tùy chỉnh ẩn/hiện, thứ tự ở Settings › Navigation; không hiện số đếm); mục Starred liệt kê dự án gắn sao; cuối thanh là menu avatar (Set out of office, Admin console cho quản trị viên, Settings, Keyboard shortcuts, Log out); thu gọn thành cột icon |
| Thanh trên (mọi màn hình) | Nút `+ Create` (Task, Project, Page, Message, Calendar link, Invite); ô tìm kiếm nhanh (mở danh sách gợi ý và dẫn sang `/search/results`); nút ngăn "Schedule day panel" (440px, ẩn trên trang Schedule); nút ngăn Calendars (440px, liệt kê sự kiện theo nguồn, Sync all, Convert/Hide); nút Trash |
| Thẻ nổi góc dưới phải (Dock) | Hiển thị thẻ việc đang tới giờ của Schedule (vòng tiến độ, đếm ngược, nút Mark complete), thẻ đồng hồ bấm giờ đang chạy (Timer) và cửa sổ soạn Message nổi (Draft message) |
| Inbox | Hộp thông báo 4 tab (Activity, Bookmarks, Archive, @Mentioned), nhóm thời gian, lọc theo Unread/loại, Bookmark, Archive, Mark all as read / Archive all |
| My tasks (màn hình mở đầu `/`) | Gom việc mình phụ trách ở mọi dự án và việc cá nhân qua các tab List, Board, Calendar, Dashboard, Documents, Meetings và Page ghim; sửa nhanh trong dòng, chọn nhiều việc sửa hàng loạt, cột Planned, Estimate, Actual time |
| Planner (`/planner`) | Bảng cột ngày (From previous days + 15 cột ngày cuộn mở rộng tự động): đầu cột hiện `Planned / Available` (đã trừ giờ nghỉ trưa), thân cột tách 3 phần chưa có giờ / có giờ / hạn; khay Unscheduled bên phải |
| Schedule (`/schedule`) | Lưới FullCalendar 3 chế độ Day / Week / Month (nhớ chế độ), dải giờ làm việc + giờ nghỉ trưa, việc `planned_on` tự chảy lên lưới, huy hiệu hạn ⚑ ở đầu ngày, huy hiệu chồng giờ/quá hạn/khối lỡ, khay Unscheduled kèm mục From previous days |
| Danh sách dự án (`/projects`) & Template gallery (`/projects/new`) | Tìm, lọc, sắp xếp và gắn sao dự án; trang tạo dự án toàn màn hình chọn Blank project (chọn view), Your templates (kèm xem trước việc/ngày) hoặc Import CSV |
| Chi tiết dự án (`/projects/{id}`) | Bộ tab đầy đủ: Overview, List (mặc định), Board, Gantt (Baseline + đường găng), Calendar, Workload, Dashboard, Documents, Messages, Meetings, Timesheets, Embed và Page ghim; nút Share, nút Activity, thanh Save view khi có thay đổi nháp |
| Chi tiết việc (Panel phải / toàn trang) | Mark complete, menu `…` (Milestone, Duplicate, Convert to subtask, Delete), hộp Members (Collaborators), người phụ trách, bộ chọn ngày chung (`+ Start date`, giờ 24h, Repeats), dự án + section, phụ thuộc, Estimated / Actual time + Start timer, Planned (chọn ngày/giờ không cần kéo), các field tùy chỉnh, mô tả Tiptap + KaTeX, việc con, tệp/link + Google Drive Picker, tab Comments và History |
| Trang soạn Status update (`/status-drafts/{id}`) | Soạn bài cập nhật trạng thái toàn màn hình, tự lưu nháp, chọn người cùng soạn, thêm mục nổi bật ảnh chụp số liệu và đăng bài |
| Timesheets (`/timesheets`) | Hai tab: My timesheet (lưới tuần T2–CN, Show weekends, Copy tasks, Clear, Submit, Export CSV) và Time review (thẻ từng người cho Chủ dự án / người duyệt chỉ định, lọc, Approve/Reject/Submit on behalf) |
| Meetings (`/meetings` & tab Meetings) | Danh sách Upcoming (Join, Record, Add to project / Schedule meeting) và kho biên bản AI (xem biên bản, bản chép lời, viết lại biên bản, duyệt việc gợi ý Add / Add all / Dismiss) |
| Documents & Page | Kho tài liệu dạng thẻ/danh sách có lọc Category, tải tệp/Google Drive/tệp `.md`; trình soạn thảo Page toàn khung kèm Outline, KaTeX, bình luận gắn chữ, cảnh báo đang sửa, Version history và hộp giải quyết xung đột 409 |
| Dashboard & Bản minh chứng Contribution | Thẻ chỉ số, biểu đồ SVG/CSS (bấm số mở danh sách việc gốc), khối Time/Budget/Cost (khi bật), bảng Contribution và trang in minh chứng PDF/CSV |
| Trash & Trang nhận lời mời | Trash cá nhân giữ 30 ngày (tìm, lọc theo nơi, xem panel chỉ đọc, Restore); trang `/invitations/{token}` xác nhận tham gia dự án |
| Cài đặt (Settings — 8 tab) | Profile (tên, About me, Out of office), Notifications (Browser, Email, Do not disturb, Timesheet reminder), Email forwarding (địa chỉ chung `x@`, bảng email đã xác minh, địa chỉ có mã), Account (đổi mật khẩu, email phụ Manage emails, đăng xuất nơi khác), Display (theme Light/Dark/System, ngày đầu tuần, toast, compact, số dòng), Schedule (giờ làm việc từng ngày, giờ nghỉ trưa, link iCal lịch kế hoạch), Navigation (tùy chỉnh thanh bên), Integrations (Google OAuth, Show my due dates, Google Drive, nguồn lịch `.ics`/Google, ứng dụng MCP đã kết nối) |
| Quản trị (`/admin/users`, `/admin/audit-logs`) | Cấp/khóa/mở khóa tài khoản, chỉ định Timesheet reviewer, chuyển chủ dự án khóa; xem Audit log chỉ siêu dữ liệu có lọc và phân trang |
| Trang lỗi 403, 404, 419, 500, 503 | Giao diện báo lỗi thân thiện, không lộ chi tiết kỹ thuật |

#### Giao diện chính và giải thích quyết định thiết kế

![Minh họa giao diện My tasks trên máy tính](tai-nguyen/minh-chung/ui-my-tasks-desktop.png)

*Hình 2.175. Giao diện màn hình My tasks (chế độ List trên Desktop)*

![Minh họa giao diện Dự án trên máy tính](tai-nguyen/minh-chung/ui-project-desktop.png)

*Hình 2.176. Giao diện chi tiết dự án (IS207 Course project với hệ thống tab đa góc nhìn)*

![Minh họa giao diện Schedule 24 giờ trên máy tính](tai-nguyen/minh-chung/ui-schedule-desktop.png)

*Hình 2.177. Giao diện lập kế hoạch theo khung giờ Schedule 24 giờ kèm giờ nghỉ trưa*

![Minh họa giao diện My tasks trên điện thoại](tai-nguyen/minh-chung/ui-my-tasks-mobile.png)

*Hình 2.178. Giao diện đáp ứng (Responsive) màn hình My tasks trên Mobile (375×812)*

Các quyết định thiết kế UI/UX chính:

- **My tasks làm màn hình mở đầu, tách riêng Planner và Schedule:** Người dùng vào thẳng danh sách việc cần xử lý (`/my-tasks`), đồng thời chuyển nhanh sang Planner (phân bổ theo ngày và sức chứa) hoặc Schedule (xếp khối giờ chi tiết bằng FullCalendar, chỉ nạp thư viện ở trang này).
- **Nhất quán giờ 24h và bộ chọn ngày tự làm:** Toàn bộ giao diện dùng định dạng 24h (`HH:mm`), không trộn AM/PM; mọi ô nhập ngày dùng một bộ chọn ngày thống nhất (`+ Start date`, giờ bước 30 phút, Repeats) thay cho `<input type="date">` lệch chuẩn giữa các trình duyệt.
- **Thẻ dock góc dưới phải thay cho thanh việc đang làm trên thanh trên:** Giúp thanh trên gọn gàng, đồng thời đặt cạnh nhau thẻ việc đang tới giờ của Schedule, đồng hồ bấm giờ (Timer) và cửa sổ soạn Message nổi mà không làm chật tiêu đề trang.
- **Gom thao tác về ngữ cảnh thực:** Panel chi tiết việc mở bên phải không mất danh sách phía sau; cấu trúc dự án (Overview, Gantt, Workload, Timesheets, Meetings) học hỏi sự mạch lạc của Asana, trong khi trình soạn thảo **Page** (Callout, bảng đổi cỡ/kéo thả/tô màu, bố cục 2–3 cột, Outline, Version history) học hỏi trải nghiệm soạn thảo dạng khối trực quan của **Notion**.
- **Hệ thống giao diện Light / Dark / System:** Token màu, bo góc và font **Atkinson Hyperlegible Next** tập trung tại `resources/css/app.css` bằng biến CSS; hỗ trợ cả chế độ sáng, tối và tự theo hệ điều hành (`localStorage` khóa `kairo.theme`), độ tương phản chữ thường đạt tối thiểu 4,5:1 (kiểm tự động bằng axe).

#### Responsive, trạng thái loading/lỗi/rỗng và accessibility

- **Responsive (`NFR09`):** Bản hiện tại hỗ trợ desktop và màn hình hẹp dưới 768px: thanh bên chuyển thành menu ngăn `☰`, panel chi tiết việc mở toàn màn hình, thanh tab dự án xuống dòng gọn, Planner hiển thị gọn các cột ngày, và các chế độ nhiều cột (Gantt, Board, Calendar, Workload, Timesheets, Admin) cho phép cuộn ngang không vỡ bố cục.
- **Loading và chống thao tác trùng:** Nút đồng bộ lịch, nút nộp/duyệt timesheet và nút gửi biểu mẫu vô hiệu hóa khi đang xử lý; các tác vụ nặng như AI viết biên bản hiển thị trạng thái `processing` rõ ràng và cập nhật qua hàng đợi.
- **Thông báo lỗi rõ ràng, an toàn:** Lỗi dữ liệu hiện ngay cạnh trường nhập; lỗi đồng bộ nguồn lịch chỉ hiện tên máy chủ kèm giữ lại sự kiện cũ; kéo thả khối giờ vi phạm hạn tự hoàn vị trí và báo lý do; xung đột sửa Page (409) dừng tự lưu và đưa 3 phương án xử lý không làm mất nội dung đang soạn.
- **Trạng thái rỗng có hướng dẫn:** Mọi màn hình trống (Inbox, Unscheduled, Planner, nguồn lịch, dự án chưa có việc/message/meeting, Timesheets khi chưa bật Time tracking) đều có thông điệp rõ ràng kèm nút hành động tiếp theo.
- **Accessibility:** Đầy đủ nhãn form, điều hướng và thao tác bàn phím (phím tắt theo BR04.06), xếp việc vào giờ không cần kéo thả thông qua dòng Planned trong panel chi tiết; không chỉ dùng màu sắc để phân biệt trạng thái (kèm biểu tượng đồng hồ cát cho việc bị chặn, hình thoi cho mốc, huy hiệu chữ cho At risk/Overdue/Missed/After due); biểu đồ Dashboard kèm bảng dữ liệu ẩn cho trình đọc màn hình và được kiểm thử tự động tiêu chuẩn WCAG A/AA bằng Playwright + axe.
