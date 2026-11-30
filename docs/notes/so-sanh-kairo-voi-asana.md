# So sánh tính năng Kairo với Asana

Ngày đối chiếu: **2026-11-30**

## Cách đối chiếu

- **Phía Asana:** chỉ dùng trang Asana đọc trong ngày đối chiếu: bài trợ giúp trên `help.asana.com` (mở bằng trình duyệt để đọc phần thân bài), bảng tính năng ở [trang giá](https://asana.com/pricing) (bản đủ dấu tích: `asana.com/pricing.md`), trang tài liệu lập trình viên và một số trang giới thiệu. Không dùng khảo sát cũ trong repo, không dùng trí nhớ, không đăng nhập vào app Asana. Điều không tìm được nguồn thì đưa xuống mục D.
- **Phía Kairo:** chỉ dùng đặc tả `docs/nghiep-vu/` bản mới nhất trên nhánh `main` (commit sửa tài liệu gần nhất: `fbf6f20`, 2026-11-30). Mục ghi Kairo chưa có nghĩa là đặc tả ghi rõ không có, hoặc không mô tả tính năng đó.
- **†**: `docs/nghiep-vu/` ghi đã chủ động bỏ hoặc không làm (toàn bộ hay một phần mục đó).
- **Gói:** gói thấp nhất của Asana có tính năng. P = Personal (miễn phí), S = Starter, A = Advanced, E = Enterprise, "Add-on" = mua thêm. Dấu "-" là nguồn không nêu gói.

## A. Phát triển thêm (Kairo chưa có)

### A1. Tự động hóa và thu việc

| Tính năng Asana | Asana làm gì | Gói | Nguồn |
|---|---|:-:|---|
| Biểu mẫu (Forms) † | Gửi biểu mẫu để tạo việc, có rẽ nhánh câu hỏi (rẽ nhánh: gói A) | S | [forms](https://help.asana.com/s/article/forms), [giá](https://asana.com/pricing) |
| Tự động hóa (Rules, Automations) † | Điều kiện kích hoạt và hành động, dùng ở dự án và Portfolio (Portfolio: gói A). Kairo mới có dời ngày theo phụ thuộc | S | [rules](https://help.asana.com/s/article/rules) |
| Tự động hóa trong My tasks | Tự chuyển việc giữa các section. Gói P chỉ có mẫu "sắp đến hạn" | S | [rules-in-my-tasks](https://help.asana.com/s/article/rules-in-my-tasks) |
| Gói quy trình (Bundles) | Gộp rule, field, section, mẫu việc, áp cho nhiều dự án, sửa một chỗ đổi mọi nơi | E | [bundles](https://help.asana.com/s/article/bundles) |
| Mẫu việc (Task templates) | Lưu loại việc, tiêu đề, người phụ trách, hạn tương đối, dự án, phụ thuộc, field, mô tả, cộng tác viên, việc con, tệp | S | [task-templates](https://help.asana.com/s/article/task-templates) |

### A2. Quản lý nhiều dự án và nhân sự

| Tính năng Asana | Asana làm gì | Gói | Nguồn |
|---|---|:-:|---|
| Danh mục dự án (Portfolios) † | Gom, theo dõi tình trạng nhiều dự án; lồng danh mục | A | [portfolios-overview](https://help.asana.com/s/article/portfolios-overview) |
| Mục tiêu (Goals) † | Gắn mục tiêu với dự án, danh mục, mốc | A | [overview-of-asana-goals](https://help.asana.com/s/article/overview-of-asana-goals) |
| Khối lượng việc (Workload) † | Xem tải từng người theo số việc hoặc công sức, đặt sức chứa. Bản toàn tổ chức: gói E. Kairo chỉ có tool MCP `get_workload`, chưa có giao diện web | A | [reporting-with-workload](https://help.asana.com/s/article/reporting-with-workload), [workload](https://help.asana.com/s/article/portfolio-workload-and-universal-workload) |
| Kế hoạch nguồn lực (Capacity planning) | Phân người (cả người giữ chỗ) vào dự án theo thời gian dài | E | [capacity-planning](https://help.asana.com/s/article/capacity-planning) |
| Báo cáo gộp (Universal reporting) | Biểu đồ lấy dữ liệu từ việc, dự án, danh mục, mục tiêu | S | [universal-reporting](https://help.asana.com/s/article/universal-reporting) |

### A3. Việc và cộng tác

| Tính năng Asana | Asana làm gì | Gói | Nguồn |
|---|---|:-:|---|
| Một việc thuộc nhiều dự án (Multi-homing) † | Sửa một lần, mọi dự án cùng đổi | P | [multi-home](https://help.asana.com/s/article/multi-home-tasks-to-avoid-information-silos) |
| Cộng tác viên (Collaborators) † | Người theo dõi việc, nhận thông báo; thêm bằng nút + hoặc @ | P | [collaborating-in-asana](https://help.asana.com/s/article/collaborating-in-asana) |
| Thích và lời khen (Likes †, Appreciations) | | P | [collaborating-in-asana](https://help.asana.com/s/article/collaborating-in-asana) |
| Thả cảm xúc, ghim bình luận | Kairo chỉ chèn emoji vào chữ | P | [task-comments](https://help.asana.com/s/article/task-comments-and-attachments) |
| Thẻ (Tags) † | Gom việc cùng loại. Asana khuyên gói trả phí dùng field Multi-select thay thế | P | [tags](https://help.asana.com/s/article/tags) |
| Việc phê duyệt (Approvals) | Approved, Changes requested, Rejected. Kairo chỉ có duyệt timesheet | A | [approvals](https://help.asana.com/s/article/approvals) |
| Góp ý trên tệp (Proofing) | Ghim góp ý lên ảnh, PDF; mỗi góp ý thành một việc con | A | [proofing](https://help.asana.com/s/article/proofing) |
| Loại việc tùy chỉnh (Custom task types) | Loại việc có bộ trạng thái riêng. Kairo chỉ có `todo`, `done` † | S | [custom-task-types](https://help.asana.com/s/article/custom-task-types) |
| Gộp việc trùng (Merge duplicate tasks) | Chuyển thẻ, cộng tác viên, lượt thích; không chuyển tệp | P | [task-actions](https://help.asana.com/s/article/task-actions) |
| Việc tiếp nối (Follow-up task) | Tạo từ menu việc hoặc từ thông báo Inbox | P | [task-actions](https://help.asana.com/s/article/task-actions), [inbox](https://help.asana.com/s/article/inbox) |

### A4. Dự án, tổ chức, nền tảng

| Tính năng Asana | Asana làm gì | Gói | Nguồn |
|---|---|:-:|---|
| Trang tổng quan dự án (Overview) | Mô tả, vai trò, mục tiêu và danh mục liên quan, tài nguyên chính, bản tóm lược dự án (Project brief). Cài đặt dự án của Kairo (BR61) không có mục mô tả | P | [project-overview-tab](https://help.asana.com/s/article/project-overview-tab) |
| Trang chủ tùy chỉnh (Home) | Widget kéo thả. Đặc tả Kairo không có trang chủ | - | [Home](https://asana.com/features/project-management/home) |
| Tìm kiếm nâng cao, lưu tìm kiếm | Lọc theo nhiều thuộc tính, bấm ☆ để lưu. Lọc nâng cao: gói S | P | [search](https://help.asana.com/s/article/search-and-search-views) |
| Nhóm (Teams) | Mỗi nhóm có thành viên, quản trị, dự án, tin nhắn, lịch riêng | P | [team-basics](https://help.asana.com/s/article/team-basics) |
| Khách (Guests) | Người ngoài tên miền tổ chức, chỉ thấy phần được chia sẻ. Kairo mời được người ngoài nhưng không có loại tài khoản khách | S | [guests-faq](https://help.asana.com/s/article/guests-faq), [giá](https://asana.com/pricing) |
| Xác thực hai lớp (2FA) † | Mã từ ứng dụng xác thực | P | [two-factor](https://help.asana.com/s/article/two-factor-authentication) |
| Đăng nhập một lần (SSO, SAML) † | Google, Microsoft (gói S), SAML (gói E) | S | [giá](https://asana.com/pricing), [admin-security](https://asana.com/features/admin-security) |
| Ứng dụng điện thoại, dùng ngoại tuyến | iOS, Android; thao tác ngoại tuyến rồi đồng bộ. Kairo là web co giãn theo màn hình | P | [mobile](https://help.asana.com/s/article/getting-started-with-asana-s-mobile-app) |
| Ứng dụng máy tính | Mac, Windows; có đồng hồ tập trung, thông báo của hệ điều hành | P | [desktop](https://help.asana.com/s/article/asana-desktop-app) |
| API công khai, webhook gửi ra | Kairo chỉ có webhook nhận email và MCP | S (API) | [api](https://help.asana.com/s/article/api), [webhooks](https://developers.asana.com/docs/webhooks-guide) |
| Tệp từ Dropbox, Box, OneDrive/SharePoint | Đính kèm thẳng vào việc. Kairo chỉ có Google Drive | - | [attachments](https://help.asana.com/s/article/task-comments-and-attachments) |
| Tích hợp Slack, Zoom, hơn 100 ứng dụng | | P | [giá](https://asana.com/pricing), [zoom](https://help.asana.com/s/article/zoom-and-asana-integration) |
| AI Teammates, AI Studio, Dash | Tác tử AI, tự động hóa bằng AI, trợ lý ưu tiên. Kairo chỉ có AI cho meeting và MCP | S | [giá](https://asana.com/pricing) |

## B. Đã làm nhưng thiếu hoặc cắt giảm

### B1. Việc, field, phụ thuộc

| Phần | Asana | Kairo thiếu gì | Gói | Nguồn |
|---|---|---|:-:|---|
| Việc con | Tối đa 5 cấp; việc con thêm được vào dự án | Chỉ 1 cấp; việc con luôn theo dự án của việc cha | P | [subtasks](https://help.asana.com/s/article/subtasks) |
| Kiểu phụ thuộc | 4 kiểu: FS, FF, SS, SF (mặc định FS) | Chỉ FS | S | [dependency-types](https://help.asana.com/s/article/dependency-types) |
| Phụ thuộc khác dự án | Bài trợ giúp có nhắc phụ thuộc ngoài dự án (extra-project dependencies) | Chỉ trong cùng dự án | S | [task-dependencies](https://help.asana.com/s/article/task-dependencies) |
| Kiểu field | Single, Multi, Text (có định dạng), Date, People, Number, Percent, Currency, Formula, ID, Time tracking, Timer, Reference | Có Single, Multi, Text (chữ thường\*), Date, Number, và cặp Estimated/Actual time. Thiếu People, Percent, Currency, Formula, ID, Timer, Reference | S | [field-types](https://help.asana.com/s/article/custom-field-types-and-limitations) |
| Thư viện field | Field dùng chung toàn tổ chức | Chỉ có mẫu field riêng từng người † | S | [field-types](https://help.asana.com/s/article/custom-field-types-and-limitations) |
| Lọc theo field | Lọc, sắp xếp theo custom field | Chỉ lọc được field chọn và ngày; **Number, Text chưa lọc được** | S | [field-types](https://help.asana.com/s/article/custom-field-types-and-limitations) |
| Tìm kiếm | Lọc theo dự án, nhóm, thẻ, người giao, nhiều loại ngày…; ra cả Messages, Goals | Chỉ tiêu đề việc, tên dự án, tên hoặc email người | P / S | [search](https://help.asana.com/s/article/search-and-search-views) |
| Inbox | Có Activity, Bookmarks, Archive, lọc, sắp xếp, **tab lưu sẵn** (Saved tabs) | Đã có tab, lọc, sắp xếp, @Mentioned; chưa thấy tab tự lưu | P | [inbox](https://help.asana.com/s/article/inbox) |

\* Đặc tả Kairo (BR56) ghi field Text tối đa 1000 ký tự, không nói có định dạng.

### B2. View, báo cáo, tài liệu

| Phần | Asana | Kairo thiếu gì | Gói | Nguồn |
|---|---|---|:-:|---|
| Timeline | View riêng, bên cạnh Gantt | Chỉ có Gantt | S | [giá](https://asana.com/pricing), [timeline](https://help.asana.com/s/article/timeline) |
| Dashboard | Thêm, bỏ, tùy chỉnh biểu đồ, ô số liệu | Bố cục cố định † | S | [dashboards](https://help.asana.com/s/article/project-dashboards), [reporting](https://help.asana.com/s/article/reporting-with-dashboards) |
| Pages | **Nhiều người cùng sửa theo thời gian thực**, bình luận tại chỗ, AI | Không sửa đồng thời † (chỉ cảnh báo có người đang sửa, lần lưu sau ghi đè). Bình luận tại chỗ đã có | P | [pages](https://help.asana.com/s/article/pages-in-asana) |
| View nhúng (Embed) | Thêm Miro, Mural, Whimsical, Tableau, Looker, Airtable, Dovetail…. Asana ghi đang ở giai đoạn Early Access | Chỉ YouTube, Vimeo, Google Docs/Sheets/Slides, Figma, Canva, Loom † | A | [embedded-media](https://help.asana.com/s/article/embedded-media-project-view) |

### B3. Dự án và trao đổi

| Phần | Asana | Kairo thiếu gì | Gói | Nguồn |
|---|---|---|:-:|---|
| Vai trò trong dự án | Project admin, Editor, **Commenter**, Viewer | Chỉ Chủ dự án, Biên tập, Chỉ xem; thiếu vai trò chỉ bình luận và nhiều quản trị. Trang giá ghi dự án chỉ bình luận từ gói S; bài trợ giúp ghi từ gói A hoặc gói cũ Premium | S | [permissions](https://help.asana.com/s/article/individual-project-permissions), [giá](https://asana.com/pricing) |
| Chuyển quyền chủ | Chủ dự án giao quyền chủ cho thành viên khác | Không chuyển được | - | [permissions](https://help.asana.com/s/article/individual-project-permissions) |
| Quyền riêng tư dự án | Riêng cho thành viên, hoặc chia sẻ cả tổ chức | Chỉ thành viên | - | [project-permissions](https://help.asana.com/s/article/project-permissions) |
| Cập nhật trạng thái | Bài có nội dung, mục nổi bật, biểu đồ, nhắc cập nhật, lịch sử | Chỉ là nhãn | P | [status-updates](https://help.asana.com/s/article/project-progress-and-status-updates) |
| Mẫu dự án | Có việc, người phụ trách, hạn tương đối, field, biểu mẫu, mẫu việc, rule; chia sẻ cho nhóm | Riêng từng người, không chép việc thường †; giữ section, field, tab, tên mốc | P | [project-templates](https://help.asana.com/s/article/project-templates) |
| Messages | Gửi cho cá nhân, nhóm hoặc dự án | Chỉ trong dự án | P | [messages](https://help.asana.com/s/article/messages) |

### B4. Thời gian, timesheet, ngân sách

Kairo đã có: ghi giờ và đồng hồ, billable, mô tả, giờ chung của dự án, nộp, thu hồi bài nộp, duyệt, từ chối, thu hồi duyệt, người duyệt sửa giờ khi đang chờ duyệt, nhắc nộp, Export CSV, cảnh báo budget theo ngưỡng.

| Phần | Asana | Kairo thiếu gì | Gói | Nguồn |
|---|---|---|:-:|---|
| Kiểu ngân sách | Theo giờ **hoặc** tiền, chuyển qua lại | Chỉ theo tiền | Add-on | [budgets](https://help.asana.com/s/article/tracking-project-budgets-and-progress-with-timesheets-and-budgets-add-on) |
| Mốc cảnh báo | Chọn giá trị đem so với chi phí thực và tỷ lệ % | Chỉ so với budget | Add-on | [budgets](https://help.asana.com/s/article/tracking-project-budgets-and-progress-with-timesheets-and-budgets-add-on) |
| Đơn giá | Đặt theo người trong từng dự án, kể cả người giữ chỗ; thêm hàng loạt theo nhóm | Không có người giữ chỗ, không thêm theo nhóm | Add-on | [budgets](https://help.asana.com/s/article/tracking-project-budgets-and-progress-with-timesheets-and-budgets-add-on) |
| Gộp ngân sách | Xem tổng nhiều dự án ở Portfolio | Không có † | Add-on | [budgets](https://help.asana.com/s/article/tracking-project-budgets-and-progress-with-timesheets-and-budgets-add-on) |
| Dự báo, doanh thu tính phí | Dự báo và theo dõi chi phí, doanh thu billable | Không có † | Add-on | [setup](https://help.asana.com/s/article/timesheets-and-budgets-add-on) |
| Loại thời gian (Time categories) | Quản trị viên tạo, người ghi giờ chọn | Không có † | Add-on | [setup](https://help.asana.com/s/article/timesheets-and-budgets-add-on) |
| Khóa giờ cũ | Tự khóa sau số tuần đã đặt | Không có † | Add-on | [setup](https://help.asana.com/s/article/timesheets-and-budgets-add-on) |
| Người duyệt | Quản trị viên chỉ định cho từng người nộp | Người duyệt mặc định là Chủ dự án † | Add-on | [setup](https://help.asana.com/s/article/timesheets-and-budgets-add-on) |
| Gợi ý khi ghi giờ | Gợi ý dự án, việc để thêm (Recommendations) | Không có † | Add-on | [logging](https://help.asana.com/s/article/logging-and-submitting-timesheets) |

### B5. Nhập, xuất, lịch, meeting, cài đặt

| Phần | Asana | Kairo thiếu gì | Gói | Nguồn |
|---|---|---|:-:|---|
| Xuất dữ liệu | JSON hoặc CSV, cho dự án, kết quả tìm kiếm, My tasks | Không có JSON (BR12 chỉ có CSV), không xuất kết quả tìm kiếm | P | [import-export](https://help.asana.com/s/article/project-importing-and-exporting) |
| Nhập từ công cụ khác | Hướng dẫn nhập từ monday.com, Trello, Airtable, Smartsheet, Wrike, Google Sheets, ClickUp qua CSV; CSV tạo được dự án mới | CSV chỉ nhập vào dự án có sẵn, 6 cột đích, tối đa 500 dòng | P | [import-tools](https://help.asana.com/s/article/import-data-from-other-tools-to-projects-in-asana) |
| Đăng ký lịch bằng link | Dự án, thẻ hoặc My tasks; gửi hạn việc thành sự kiện cả ngày; một chiều; dùng được cho Google, Apple, Outlook | Link iCal chỉ có lịch kế hoạch cá nhân. Hạn việc chỉ ghi sang Google Calendar, cho việc mình phụ trách | P | [calendars](https://help.asana.com/s/article/calendars-and-asana) |
| AI Meetings | Ghi từ ứng dụng máy tính với Zoom, Google Meet, Teams; chia sẻ theo cộng tác viên hoặc theo thành viên dự án được chọn | Lấy bản chép lời Meet, hoặc ghi âm tab trình duyệt (Chrome, Edge); mỗi meeting một dự án, không mời từng người † | A | [ai-meetings](https://help.asana.com/s/article/asana-meetings) |
| Hồ sơ | Ảnh đại diện, đại từ xưng hô, cách đọc tên, chức danh, phòng ban, giới thiệu | Không có ảnh đại diện, đại từ † | P | [profile](https://help.asana.com/s/article/profile-settings) |
| Ngôn ngữ giao diện | 14 ngôn ngữ (danh sách không có tiếng Việt) | Chỉ tiếng Anh † | P | [display](https://help.asana.com/s/article/display-settings) |
| Quản trị | Admin console (gói S); SCIM, vai trò tùy chỉnh, giới hạn IP, API nhật ký kiểm toán (gói E hoặc add-on) | Chỉ quản lý tài khoản và nhật ký thao tác | S | [giá](https://asana.com/pricing), [admin-security](https://asana.com/features/admin-security) |

## C. Đã kiểm, không tính là thiếu

| Phần | Ghi chú |
|---|---|
| Calendar xem theo tuần | Asana có Week view, Kairo cũng có ([calendar-view](https://help.asana.com/s/article/calendar-view)) |
| Dán nhiều dòng thành nhiều việc | Cả hai đều có (Kairo: dán vào ô Add task thì hỏi trước, tối đa 100 việc) |
| Baseline, tự xếp lịch ở Gantt | Cả hai đều có. Asana mỗi dự án một baseline ([gantt-view](https://help.asana.com/s/article/gantt-view)). Kairo dựng baseline từ nhật ký |
| Thu hồi bài nộp timesheet | Cả hai đều có khi chưa duyệt ([setup](https://help.asana.com/s/article/timesheets-and-budgets-add-on)) |
| Giao diện sáng, tối, theo hệ thống; ngày đầu tuần | Cả hai đều có ([display](https://help.asana.com/s/article/display-settings)) |
| Nhiều email, đổi mật khẩu, đăng xuất phiên khác | Cả hai đều có ([account](https://help.asana.com/s/article/account-settings)) |

## D. Chưa xác nhận được, không đưa vào so sánh

Chưa tìm được hoặc chưa đọc được nguồn Asana. Không kết luận là Asana có hay không.

- Việc không thuộc dự án nào có bình luận được không (Kairo: việc cá nhân không bình luận).
- Redo, hoàn tác nhiều bước. Trang phím tắt đã đọc không cho thấy mục undo, redo.
- Nhân bản cả dự án.
- Giới hạn số biểu đồ mỗi dashboard.
- Tài liệu dạng bảng, chọn nhiều tài liệu để sửa hàng loạt.
- Menu view: Make a copy, đổi icon tab.
- Phím tắt riêng ở Board, Gantt, Calendar.
- Mục "Tables" (gói A) ở trang giá: chỉ thấy tên, chưa đọc nội dung.

## E. Đính chính so với báo cáo trong chat trước đó

| Mục | Trước | Sau khi kiểm lại |
|---|---|---|
| Kiểu phụ thuộc | Hai nguồn mâu thuẫn | Bài chính thức nêu đủ 4 kiểu |
| Số cấp việc con | "Khoảng 5", theo diễn đàn | Bài chính thức: tối đa 5 cấp |
| Phụ thuộc khác dự án | Theo diễn đàn | Bài chính thức có nhắc (gián tiếp) |
| Chuyển quyền chủ dự án; Slack, Zoom | Chưa có nguồn | Đã có nguồn |
| Bình luận việc cá nhân; Redo | Liệt vào thiếu | Chuyển xuống mục D |
| Nhân bản dự án; Documents dạng bảng; menu view; phím tắt Board, Gantt | Liệt vào thiếu (dựa trên khảo sát cũ) | Chuyển xuống mục D |
| Bundles | Nguồn ghi gói A hoặc E | Bài trợ giúp và trang giá: gói E (trang giới thiệu tự động hóa ghi từ gói A) |
| Bị sót | | Pages sửa đồng thời, loại việc tùy chỉnh, field Percent và Timer, tab Inbox tự lưu, chia sẻ dự án cho cả tổ chức, nhập từ công cụ khác |

## F. Tóm tắt

- **Khoảng cách lớn nhất:** tự động hóa (Forms, Rules, mẫu việc), quản lý nhiều dự án (Portfolios, Goals, Workload, báo cáo gộp), tổ chức (Teams, Guests, SSO, 2FA), nền tảng (ứng dụng điện thoại, API công khai).
- **Thiếu trong phần đã làm, đáng chú ý:** việc con 1 cấp, chỉ phụ thuộc FS, field Number và Text chưa lọc được, không có vai trò Commenter, trạng thái dự án chỉ là nhãn, Pages không sửa đồng thời, ngân sách chỉ theo tiền.
- **Giới hạn của tài liệu:** Asana đổi tính năng và gói thường xuyên. Nhiều bài trợ giúp chỉ được đọc theo đoạn liên quan, không đọc toàn bộ. Phần Kairo dựa trên đặc tả, không đối chiếu code. Chưa chạy hai ứng dụng để so giao diện.
