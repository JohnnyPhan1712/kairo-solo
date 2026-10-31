# So sánh Kairo với Asana

Cập nhật: 2026-10-31 · Trạng thái: bản nháp để đưa vào báo cáo (chương 1, mục khảo sát sản phẩm tương tự)

**Nguồn:** báo cáo "Phân tích Toàn diện Hệ sinh thái Tính năng và Kiến trúc Quản trị Công việc của Asana" (file Word do người dùng cung cấp, 2026), đối chiếu với `PRODUCT.md`, `docs/decision.md`, `notes/ra-soat-san-pham.md`, `notes/dac-ta-use-case.md`, `notes/cai-tien-giao-dien-giai-doan-4.md`, `docs/progress.md` và code hiện tại. Mọi nhận định về Asana lấy từ báo cáo đó, không kiểm chứng thêm với Asana.

## 0. Cách đọc

- **Đã làm** = có trong code giai đoạn 4 (theo `progress.md` ngày 2026-10-31: 224/224 test đạt, đã qua ponytail-review và rà soát cuối giai đoạn 4; UC36 đã bỏ).
- **Đủ** = Kairo làm tương đương phần Asana có (chấm chặt, nên rất ít mục đạt). **Cắt giảm** = có làm nhưng thiếu một phần, cột "Cắt giảm gì" ghi rõ phần thiếu. **Chưa kiểm** = chưa xác nhận được trong code.
- **Chưa làm** chia ba loại: đã có đặc tả chờ làm, đã chốt không làm, chưa có trong thiết kế.
- Asana là nền tảng doanh nghiệp năm gói (Personal đến Enterprise+) với ba trụ: AI, quản trị chiến lược nhiều dự án, bảo mật doanh nghiệp. Kairo là ứng dụng cho sinh viên và nhóm đồ án 4–7 người nên phần lớn khoảng cách nằm ở ba trụ này, không phải ở lõi quản lý việc.

## 1. Tóm tắt

| | Số mục | Ghi chú |
|---|---|---|
| Giống, làm đủ | 2 | Mốc (G9); hoàn thành và mở lại việc (G11). "Đủ" chấm chặt: chỉ khi không thiếu phần nào Asana có |
| Giống, có cắt giảm | 30 | Hầu hết lõi quản lý việc đều có nhưng thu hẹp: dự án, việc, phụ thuộc, 4 view, My tasks, trường tùy chỉnh (5/17 kiểu), Timeline (không Gantt), Dashboard dựng sẵn, quyền, quản trị |
| Giống, chưa kiểm | 1 | G23: phạm vi tìm của thanh tìm kiếm trên |
| Khác có chủ đích | 16 | Inbox phân loại, time-blocking, `.ics`, Pending, audit trail và Contribution |
| Chưa làm | Mục 4 | 15 mục đã có đặc tả hoặc hướng (C1–C15), 7 mục đã chốt không làm (X1–X7), và nhóm chưa có trong thiết kế (AI, Goals, Portfolios, tự động hóa, theo dõi giờ, SSO...) |

Kairo không cạnh tranh trên bề rộng. Hai thứ Asana không có trong báo cáo mà Kairo đặt làm trung tâm: **xếp việc vào khung giờ trong ngày** và **báo cáo đóng góp từng thành viên làm minh chứng**.

## 2. Khác (có chủ đích, không phải thiếu)

| # | Chủ đề | Asana | Kairo | Lý do |
|---|---|---|---|---|
| K1 | Đối tượng | Doanh nghiệp, 5 gói trả phí, quản trị đa tổ chức | Sinh viên và nhóm đồ án; một mức dùng chung, chưa thu phí | `PRODUCT.md` mục Users |
| K2 | Cửa vào của việc | Tạo trong dự án, biểu mẫu, email, tích hợp. Inbox của Asana là hộp **thông báo** | Mọi nguồn (nhập tay, lịch `.ics`, email) vào **Inbox phân loại**: `inbox → todo`, rồi gắn dự án. Cùng tên "Inbox" nhưng nghĩa khác | Nguyên tắc 1: không nguồn nào ghi thẳng vào kế hoạch (BR01) |
| K3 | Xếp việc theo giờ | Báo cáo không nêu tính năng xếp việc vào khung giờ; chỉ có ngày giờ bắt đầu, hạn, Workload theo nỗ lực | **Schedule** Ngày/Tuần: kéo việc vào khung giờ, "Put in first free slot", khối lỡ, đã xếp so với có sẵn, thanh "đang làm" | Điểm khác biệt số 1. Hạn (khi nào phải xong) tách khỏi khối giờ (khi nào sẽ làm), một việc có nhiều khối |
| K4 | Lịch ngoài | Tích hợp hai chiều (Jira Cloud, Slack, Teams...) | Chỉ một chiều: đọc `.ics` (Moodle) làm **busy block** chỉ đọc, và xuất `.ics` bí mật cho Google Calendar | Cổng vào rẻ nhất cho sinh viên; sự kiện `.ics` chỉ chuyển thành tối đa một việc (BR25) |
| K5 | Trạng thái | Báo cáo mô tả tiến độ bằng section và trường chọn | Ba trạng thái cố định `inbox/todo/done`; tiến độ bằng section, không có trạng thái tùy chỉnh | BR02 |
| K6 | Giao việc | Gán Assignee là có hiệu lực ngay | Việc giao đi ở trạng thái **Pending**: vẫn hiện trên bảng dự án kèm nhãn, người nhận xác nhận ở Inbox; quá 2 ngày chưa nhận thì vào email buổi sáng của người giao | BR03, quyết định 2026-10-27 |
| K7 | Một việc ở nhiều dự án | **Multi-homing**: một việc nằm trong nhiều dự án, đồng bộ tức thời | Mỗi việc thuộc đúng một dự án hoặc là việc cá nhân; việc cá nhân chỉ người phụ trách thấy | BR05; không cần cho nhóm nhỏ |
| K8 | Dời ngày theo phụ thuộc | Tự dịch ngày (auto-shifting) các việc phụ thuộc | Không tự dời: chỉ tô đỏ ngày và mũi tên khi việc chờ bắt đầu vào hoặc trước hạn việc chặn | Nguyên tắc 4 "cảnh báo, không chặn"; BR08 |
| K9 | Lịch sử và khôi phục | Nhật ký hoạt động trên từng việc; Audit Log API và SIEM chỉ ở Enterprise+ | **Audit trail cho mọi nhóm**: Undo 60 giây (toast, Ctrl+Z), History từng việc/Page với Restore value, Activity của dự án, Trash 30 ngày (Chủ dự án khôi phục mục người khác xóa), dòng log xóa vẫn đọc được sau khi xóa hẳn | Điểm khác biệt số 2; BR36–BR38 |
| K10 | Minh chứng đóng góp | Báo cáo không có chức năng tương đương (Workload đo tải, không đo đóng góp) | **Contribution** theo thành viên (việc xong, Story points, cập nhật, bình luận, cựu thành viên giữ số liệu), xuất PDF in và CSV | UC44; trọng số bằng Story points |
| K11 | Quyền của quản trị viên | Super Admin có eDiscovery, Audit Log API, chặn ứng dụng... | Admin chỉ khóa/mở khóa tài khoản và xem nhật ký **siêu dữ liệu**; không đọc nội dung việc của ai | BR31, BR36 |
| K12 | Mời thành viên | Khách miễn phí, danh sách miền khách tin cậy | Mời bằng email bất kỳ hoặc link mời; người chưa có tài khoản vào thẳng dự án sau khi đăng ký | Đường lan truyền chính của sản phẩm (UC16, UC39) |
| K13 | Thông báo | Inbox thông báo trong ứng dụng, lọc nhiễu, AI tóm tắt | Chỉ qua email (thiết kế không có thông báo trong ứng dụng): 4 mốc nhắc hạn trong giờ làm việc, email buổi sáng "Your day", @mention gom tối đa 2 giờ một lần. Không có Pause, không chọn nhịp gửi | Quyết định 2026-10-27 |
| K14 | Soạn thảo cộng tác | Pages/Notes nhưng không thay Google Docs | Giống triết lý, nhưng thêm cảnh báo "X đang sửa" và khôi phục bản cũ bằng audit trail; không sửa đồng thời | Quyết định 2026-10-27 |
| K15 | Nền tảng | SaaS, app macOS, Windows, iOS, Android | Chỉ web (Laravel 13, MySQL), giao diện tiếng Anh, chủ yếu desktop; mobile chỉ cần bố cục không chặn đường sau | Quyết định 2026-10-28 |
| K16 | Nhập việc | CSV Project Import tạo cả dự án | Import CSV **vào dự án có sẵn**, đi qua màn xem trước, báo lỗi từng dòng, cả lần nhập là một lô **Undo được bất kỳ lúc nào** | UC38; ngoại lệ BR37 |

## 3. Giống đã làm

Cột **Cắt giảm gì** để trống khi Kairo làm tương đương. Thứ tự theo các mục của báo cáo Asana.

### 3.1. Dự án, việc và cộng tác

| # | Tính năng Asana | Kairo đã làm | Cắt giảm gì | Mức |
|---|---|---|---|---|
| G1 | Dự án làm không gian chung cho các việc | Danh sách Projects (tìm, lọc, sắp xếp, gắn sao), trang dự án, lưu trữ (chỉ đọc), xóa vào Trash | Không có Portfolio gom nhiều dự án; một mẫu dự án cố định "Course project" (xem G25) | Cắt giảm |
| G2 | Người chịu trách nhiệm (Assignee) | Một người phụ trách mỗi việc; đổi người thì xóa khối giờ chưa bắt đầu của người cũ | Không có người cộng tác/theo dõi (Collaborators/Followers). Thay thế một phần: người tham gia bình luận và người được @mention nhận email (BR15) | Cắt giảm |
| G3 | Ngày bắt đầu, hạn đến từng phút | Một thuộc tính **Due date** có bộ chọn kiểu Notion: ngày bắt đầu (chỉ ngày) và giờ của hạn | Ngày bắt đầu không có giờ (BR06); không có Start time. Bỏ Date format, Timezone | Cắt giảm |
| G4 | Nhiệm vụ con | Việc con có hạn và người được giao riêng, hiện "đã xong/tổng" ở việc cha | Chỉ **một cấp**; việc con không vào Inbox hay My tasks của người được giao (BR04) | Cắt giảm |
| G5 | Tệp đính kèm | Tệp và link của việc/dự án, tab Documents, xóa mềm kèm Undo | Tệp tối đa **10 MB** (Asana 100 MB); chặn đuôi thực thi và kịch bản; link chỉ http/https; không tích hợp Drive, SharePoint | Cắt giảm |
| G6 | Luồng thảo luận ngay tại việc | Bình luận trong việc với @mention (người được nhắc là id thành viên), sửa, xóa có Undo | Người **Chỉ xem không bình luận được** (Asana có vai trò Commenter) | Cắt giảm |
| G7 | Tin nhắn nội bộ (Messages) | Tab Messages: mỗi chủ đề một khung, trả lời nằm dưới, xóa kèm trả lời có Undo | Chưa có sửa message (`PATCH /messages/{message}` còn trong bảng route) | Cắt giảm |
| G8 | Trang ghi chú chia sẻ (Pages) | Page cá nhân/dự án, trình soạn Tiptap, ghim thành tab, Page History + Restore this version | Không sửa đồng thời; thay bằng cảnh báo "X đang sửa" | Cắt giảm |
| G9 | Cột mốc (Milestones) | Mốc có hạn, Convert to milestone/task, "Upcoming milestones" kèm At risk, Overdue ở Dashboard | | Đủ |
| G10 | Phụ thuộc nhiệm vụ (waiting on / blocking) | Blocked by/Blocking trong panel, kéo chấm nối trên Timeline, đồng hồ cát, chống vòng lặp kể cả gián tiếp | Chỉ kiểu Hoàn thành-để-Bắt đầu (Asana Gantt cũng chỉ FS); chỉ trong cùng dự án; không tự dời ngày (xem K8) | Cắt giảm |
| G11 | Hoàn thành và mở lại việc | Vòng tròn hoàn thành, mở lại; hoàn thành trả lại giờ đã xếp (xóa khối chưa bắt đầu, cắt khối đang chạy) | | Đủ |
| G12 | Tạo việc từ email | Mỗi người một địa chỉ nhận riêng qua Mailgun; xác thực chữ ký, chống trùng, tối đa 10 tệp đính kèm; xem, chép, tạo lại địa chỉ | Chỉ vào **Inbox cá nhân**, không gửi thẳng vào dự án; không có hộp thư phòng ban | Cắt giảm |
| G13 | Nhật ký hoạt động của việc | Tab History trong việc và Page; Activity của dự án (lọc theo người, Show older) | Activity chỉ lọc theo người, không lọc theo hành động, khoảng ngày (quyết định 2026-10-28) | Cắt giảm |

### 3.2. Chế độ xem, trường tùy chỉnh, không gian cá nhân

| # | Tính năng Asana | Kairo đã làm | Cắt giảm gì | Mức |
|---|---|---|---|---|
| G14 | List | List có tìm, lọc, sắp xếp, nhóm, cột, việc con, kéo đổi section hoặc thứ tự (Custom order) | Sắp xếp **một tiêu chí**; nhóm **một tầng** (đa tiêu chí và nhóm hai tầng mới có đặc tả, mục 4.1) | Cắt giảm |
| G15 | Board (Kanban) | Cột theo section hoặc field chọn một giá trị, kéo thẻ đổi section/giá trị | Chưa có tùy chọn bố cục thẻ, ẩn hiện field trên thẻ (đã đặc tả, mục 4.1) | Cắt giảm |
| G16 | Calendar | Tab Calendar theo tháng hoặc tuần, kéo việc dời ngày, khay "No date" | Chưa có Calendar Options (đã đặc tả) | Cắt giảm |
| G17 | Timeline | Timeline theo thanh ngày, mốc, zoom, kéo thân thanh dời cả hai ngày, kéo hai đầu đổi từng ngày, kéo chấm nối phụ thuộc, khóa chỉ đọc với Viewer/dự án lưu trữ | Không có Gantt: **không** tự lên lịch theo thời lượng, không baseline, không đường găng, không bảng cột cố định bên trái có công thức | Cắt giảm |
| G18 | Danh sách tệp (Files view), Pages | Tab Documents (tệp, link, Page) | Không có Project Overview, Embedded media, Tables | Cắt giảm |
| G19 | Trường tùy chỉnh | Tạo, sửa, xóa field với 5 kiểu: single-select, multi-select, number, text, date; thành cột; field cá nhân chỉ chủ thấy (tương đương trường riêng tư); field hệ thống Section, Story points | **5/17 kiểu**; chỉ **6 màu** (Asana 16); thư viện cố định 3 field (Course, Task type, Labels) thay thư viện toàn tổ chức; không khóa field; xem mục 4.3 | Cắt giảm |
| G20 | Tab view, lưu view | Thêm, đổi tên, xóa, sắp xếp tab; Options (lọc, sắp xếp, nhóm, cột); Save view và Revert to last save ở dự án (thay đổi tạm là cá nhân) | Bỏ Make a copy, Save as a new tab, đổi icon tab (quyết định 2026-10-27) | Cắt giảm |
| G21 | My tasks | Mọi việc được giao hội tụ về My tasks: List, Board, Calendar, Dashboard, Documents; section và field cá nhân; thêm việc cá nhân | Không có quy tắc tự động, mẫu Scrum/Pomodoro | Cắt giảm |
| G22 | Home (tổng quan hằng ngày) | Schedule làm màn lập kế hoạch trong ngày, thanh "đang làm" ở thanh trên, Dashboard của My tasks (Overdue, Due in 7 days, Missed blocks, Completed in 7 days) | Không có trang Home riêng, không có mục tiêu trọng tâm | Cắt giảm |
| G23 | Tìm kiếm | Thanh tìm kiếm trên thanh trên (gợi ý "Search tasks, projects, events") và ô tìm trong từng view, danh sách dự án, Trash | Chưa kiểm phạm vi tìm của thanh trên so với Asana | Chưa kiểm |

### 3.3. Tự động hóa và chuẩn hóa vận hành

| # | Tính năng Asana | Kairo đã làm | Cắt giảm gì | Mức |
|---|---|---|---|---|
| G24 | CSV Project Import | Import CSV vào dự án: xem trước, ghép cột tự động, báo lỗi từng dòng, tối đa 1 MB/500 dòng, UTF-8 có/không BOM | Chỉ 6 cột: tiêu đề, người phụ trách (email), hạn, section, mô tả, Story points. Không nhập ngày bắt đầu, phụ thuộc, người theo dõi, field tùy chỉnh; không tạo dự án mới | Cắt giảm |
| G25 | Mẫu dự án | Một mẫu dựng sẵn "Course project" (section, mốc, Story points) | Không có thư viện 50+ mẫu, không tự lưu mẫu dự án, mẫu việc, mẫu báo cáo | Cắt giảm |
| G26 | Xuất dữ liệu | Export CSV theo bộ lọc đang xem (hàng, cột, việc con + Parent task), UTF-8 BOM, chống công thức; xuất bảng Contribution | Không xuất toàn miền (Domain Export) | Cắt giảm |

### 3.4. Nguồn lực, thời gian, báo cáo

| # | Tính năng Asana | Kairo đã làm | Cắt giảm gì | Mức |
|---|---|---|---|---|
| G27 | Workload (tải công việc) | Mỗi người thấy **đã xếp so với có sẵn** (Planned/Available hours) theo giờ làm việc riêng từng ngày; khối chồng lên giờ bận hoặc khối khác được cảnh báo, không chặn | Chỉ **cá nhân**; không xem tải cả nhóm, không kéo giao lại việc giữa người | Cắt giảm |
| G28 | Ước lượng nỗ lực | **Story points** làm trọng số việc, cộng theo thành viên ở Contribution | Không có Estimated time/Actual time; không tính nỗ lực theo giờ | Cắt giảm |
| G29 | Bảng điều khiển dự án | Dashboard dự án dựng sẵn: Completed, Incomplete, Overdue, Total; Task completion over time (28 ngày); Upcoming milestones; bấm số liệu mở danh sách việc | Không tự chọn widget, kiểu biểu đồ; không bảng điều khiển dùng chung toàn tổ chức; không Power BI, Tableau | Cắt giảm |
| G30 | Xuất báo cáo cho giao ban | Contribution xuất PDF (bản in HTML) và CSV | Không xuất PowerPoint | Cắt giảm |

### 3.5. Bảo mật và quản trị

| # | Tính năng Asana | Kairo đã làm | Cắt giảm gì | Mức |
|---|---|---|---|---|
| G31 | Phân quyền cấp dự án | Chủ dự án (một người), Biên tập, Chỉ xem; Policy kiểm quyền ở máy chủ; việc cá nhân riêng tư | Asana 4 vai trò dự án (thêm Commenter); không có vai trò cấp không gian làm việc (Super Admin, Admin, Member, Guest) ngoài quản trị viên hệ thống; không RBAC tùy biến | Cắt giảm |
| G32 | Admin Console | Danh sách người dùng (tìm, lọc, khóa/mở khóa, không tự khóa, không khóa admin cuối), xóa phiên của người bị khóa; Audit log siêu dữ liệu (lọc theo người, hành động, ngày) | Không SCIM, giới hạn phiên, đồng bộ danh bạ; không Audit Log API | Cắt giảm |
| G33 | Xác thực | Đăng ký, đăng nhập, quên mật khẩu, mật khẩu băm, CSRF, session | Chưa có SSO (đăng nhập Google đã đặc tả, C14), không 2FA/MFA | Cắt giảm |

## 4. Chưa làm

### 4.1. Đã có đặc tả hoặc đã nêu hướng, chờ làm

Nguồn: `notes/cai-tien-giao-dien-giai-doan-4.md` (Phần I–II viết 2026-10-30, Phần III mục 18–23 viết 2026-10-31; kiểm bằng tìm từ khóa trong code, chưa thấy hạng mục nào của Phần I–II) và `notes/ke-hoach-tong-the.md`.

| # | Hạng mục | Tương ứng Asana | Ghi chú |
|---|---|---|---|
| C1 | Menu "..." và bố cục lại panel chi tiết việc; kéo giãn độ rộng panel; xem toàn màn hình | Task detail pane | Phần I, mục 1, 4, 8: chỉ sửa giao diện, không đụng CSDL |
| C2 | Bộ chọn ngày thông minh (hàng ngày, hàng giờ, lưới lịch, thanh thao tác nhanh) | Date picker | Phần I, mục 2 |
| C3 | Kéo đổi thứ tự cột, bấm tiêu đề để sắp xếp nhanh, menu cột, kéo đổi độ rộng cột | List column controls | Phần I, mục 3 |
| C4 | Sắp xếp đa tiêu chí và nhóm hai tầng (Primary Group + Subgroup) | Multi-sort, Subgroup | Phần I, mục 6, 7 |
| C5 | Tùy chọn Board (bố cục thẻ, ẩn hiện field), Timeline (zoom, cột), Calendar | Board/Timeline/Calendar options | Phần I, mục 9–11 |
| C6 | Bỏ huy hiệu phím tắt Ctrl K ở thanh tìm kiếm | Chuẩn hóa thanh tìm kiếm | Phần I, mục 12 |
| C7 | Nhân bản việc (Duplicate task) | Duplicate task | Phần II, mục 13; cần endpoint nhân bản |
| C8 | Giờ bắt đầu (Start time) và lặp lại việc (Repeats) | Start time, Recurring tasks | Phần II, mục 14; đụng CSDL (`tasks.start_date`, thêm cột quy tắc lặp). **Mâu thuẫn**: `ra-soat-san-pham.md` mục 4.5 đã chốt không làm việc lặp lại vì Moodle `.ics` đã lặp sẵn; mở lại thì phải chốt trong `decision.md` |
| C9 | Khóa field và phân quyền field (Field access and permissions) | Lock fields (gói Advanced) | Phần II, mục 15; mở rộng `FieldPolicy` |
| C10 | Cài đặt phụ thuộc nâng cao: Auto-schedule, Highlight critical path, Show baseline | Gantt auto-scheduling, Baselines | Phần II, mục 16; trái nguyên tắc "cảnh báo, không chặn" nếu bật tự dời ngày |
| C11 | Save as a new tab (nút kép Save view) | Save view as new tab | Phần II, mục 17; **mâu thuẫn** quyết định 2026-10-27 (đã bỏ) |
| C12 | Trang đăng nhập đổi sang kiểu Asana (một cột giữa trang) | Trang đăng nhập Asana | Phần III, mục 18: chỉ Blade, CSS |
| C13 | Cải tiến Inbox: sửa lỗi mục lịch mồ côi sau khi xóa nguồn lịch, nút kép Convert to task, xem trước nội dung ngay trên dòng, **chọn nhiều mục và thao tác hàng loạt** (một lô audit, một Undo) | Multi-select (một phần, chỉ trong Inbox) | Phần III, mục 19, 21; thao tác hàng loạt cần thêm route |
| C14 | Đăng nhập bằng Google (Socialite, cột `users.google_id`, liên kết tài khoản theo email đã xác minh) | Google SSO (gói Starter) | Phần III, mục 23; đổi UC01, UC02, BR31; cần cấu hình OAuth ngoài Google Cloud, người dùng tự làm |
| C15 | Tính năng AI: email thành bản nháp việc, thêm nhanh bằng câu tự nhiên, gợi ý xếp lịch, chia nhỏ việc, tóm tắt hoạt động dự án | Smart fields, Smart summaries, Smart editor, Smart rule creator, Asana Dash | Giai đoạn 6, **chưa chốt** (chốt sau giai đoạn 4). Nguyên tắc: AI chỉ đề xuất, người dùng xác nhận; không có khóa API thì tự tắt |

### 4.2. Đã chốt không làm

| # | Hạng mục | Tương ứng Asana | Lý do (`decision.md`, `ra-soat-san-pham.md`) |
|---|---|---|---|
| X1 | Chế độ Tháng của Schedule | Không có đối ứng trực tiếp | Trùng mục đích với tab Calendar |
| X2 | Make a copy, Save as a new tab, đổi icon tab | Quản lý nhiều phiên bản view | Nhóm 4–7 người không cần; xem C11 |
| X3 | Pause/Resume thông báo, chọn nhịp gửi email tổng hợp | Cài đặt thông báo | Đã chỉ gửi trong giờ làm việc và gom cố định |
| X4 | Sửa đồng thời Page theo thời gian thực | Chỉnh sửa cộng tác | Khó và không cần; thay bằng cảnh báo và khôi phục |
| X5 | Import từ Trello, Asana | Chuyển đổi dữ liệu | Sinh viên ít dùng; CSV đã đủ |
| X6 | Người dùng tự tạo mẫu dự án | Custom templates | Chưa có nhu cầu thật |
| X7 | Hướng dẫn lần đầu 3 bước (UC36) | Custom onboarding workflows | Bỏ ngày 2026-10-29: tài khoản mới đã có giờ làm việc mặc định |

### 4.3. Chưa có trong thiết kế (ngoài phạm vi hiện tại)

| Nhóm | Hạng mục Asana chưa có ở Kairo |
|---|---|
| Việc và dự án | Multi-homing; người cộng tác/theo dõi (Followers); chọn nhiều việc để sửa/di chuyển hàng loạt trong List, Board (Multi-select; riêng Inbox đã có kế hoạch, C13); chuyển việc thành dự án; Approvals và Proofing (ghim nhận xét lên tệp); Project Overview, Embedded media, Tables |
| Trường tùy chỉnh | 12 kiểu còn lại: Percent, Currency, Formula, ID, Reference, People, Estimated time, Actual time, Timer...; thư viện field toàn tổ chức; trường tùy chỉnh trên hồ sơ người dùng; 16 màu |
| Tự động hóa | Forms (biểu mẫu rẽ nhánh), Rules và Workflow Builder, biến động (Dynamic variables), Script Actions, Workflow Bundles, thư viện 50+ mẫu |
| Gantt | Tự lên lịch theo thời lượng, baseline, đường găng, nhiều kiểu phụ thuộc, Gantt gộp nhiều dự án |
| Nguồn lực và thời gian | Workload cả nhóm, Capacity Planning, theo dõi giờ thực tế (hẹn giờ, nhập tay), Timesheets, Budgets, giờ tính phí/không tính phí |
| Chiến lược và báo cáo | Goals (mục tiêu phân cấp, tiến độ tự tính), Portfolios, Status updates (Đúng tiến độ, Có rủi ro, Trễ hạn), Universal Reporting, kết nối Power BI/Tableau, xuất PowerPoint |
| Sản phẩm chuyên biệt | Service Management (hàng đợi ticket, SLA, cơ sở tri thức), Client Management, Command (backlog, sprint, release), StackAI |
| Tích hợp | 400+ tích hợp, Slack/Teams/Zoom/Jira (đồng bộ hai chiều), Salesforce, Zapier, API công khai, MCP |
| Bảo mật doanh nghiệp | SAML SSO (đăng nhập Google đã có đặc tả, C14), 2FA/MFA, SCIM, vai trò RBAC tùy biến, Divisions, IP Allowlist, EKM, SOC 2/HIPAA/GDPR, SIEM/DLP/CASB, Sandboxes, Multi-Org, Intune, trung tâm dữ liệu theo vùng |
| Nền tảng | App gốc macOS, Windows, iOS, Android; giao diện sáng (chưa quyết định); tiếng Việt; thu phí và phân gói |

## 5. Nhận xét dùng cho báo cáo

1. **Lõi giống nhau, bề rộng khác nhau.** Kairo có vòng lặp cốt lõi của Asana ở quy mô nhóm nhỏ (dự án, việc, mốc, phụ thuộc, 4 view, My tasks, bình luận, tệp, email thành việc, nhập/xuất CSV), mỗi phần thu hẹp theo nhu cầu nhóm 4–7 người. Phần thiếu chủ yếu là các tầng dành cho doanh nghiệp (mục 4.3).
2. **Hai điểm vượt Asana trong phạm vi sinh viên:** time-blocking gắn với lịch Moodle `.ics` (K3, K4) và audit trail kèm Contribution (K9, K10).
3. **Cắt giảm có lý do:** ba nguyên tắc dẫn đến phần lớn cắt giảm là "mọi thứ vào Inbox", "cảnh báo, không chặn" và "không làm mất gì âm thầm". Cắt giảm lớn nhất về chức năng là trường tùy chỉnh (5/17 kiểu), Timeline không có Gantt và Dashboard dựng sẵn.
4. **Việc rẻ nhất để thu hẹp khoảng cách** (gợi ý, chưa chốt): Duplicate task (C7) và sắp xếp đa tiêu chí kèm nhóm hai tầng (C4). Cả hai chỉ thêm tiện ích, không đụng nguyên tắc thiết kế nào. Thêm vai trò Commenter (G6, G31) tốn hơn vì phải sửa bảng quyền BR.
5. **Chưa nên đụng:** Auto-schedule (C10) và Repeats (C8) vì mâu thuẫn quyết định đã chốt; muốn làm thì ghi lại quyết định mới trước.
