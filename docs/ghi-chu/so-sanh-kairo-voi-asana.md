# So sánh tính năng Kairo với Asana

Ngày đối chiếu: **2026-11-30** (bản cập nhật, đọc lại toàn bộ nguồn Asana cùng ngày)

## Cách đối chiếu

- **Phía Asana:** chỉ dùng trang Asana đọc trong ngày đối chiếu: bài trợ giúp trên `help.asana.com` (mở bằng trình duyệt để đọc phần thân bài), bảng tính năng ở [trang giá](https://asana.com/pricing) (bản đủ dấu tích: `asana.com/pricing.md`), trang tài liệu lập trình viên và một số trang giới thiệu. Không dùng khảo sát cũ trong repo, không dùng trí nhớ, không đăng nhập vào app Asana. Điều không tìm được nguồn thì đưa xuống mục D.
- **Phía Kairo:** chỉ dùng đặc tả `docs/agent/nghiep-vu/` bản mới nhất trên nhánh `main` (commit sửa tài liệu gần nhất: `909a8de`, 2026-11-30; bản trước đối chiếu với `fbf6f20`). Mục ghi Kairo chưa có nghĩa là đặc tả ghi rõ không có, hoặc không mô tả tính năng đó.
- **†**: `docs/agent/nghiep-vu/` ghi đã chủ động bỏ hoặc không làm (toàn bộ hay một phần mục đó).
- **(để sau)**: người dùng đã chốt để sau, chưa xếp vào kế hoạch.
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
| Mục tiêu (Goals) † | Gắn mục tiêu với dự án, danh mục, mốc | A | [get-started-with-asana-goals](https://help.asana.com/s/article/get-started-with-asana-goals) |
| Khối lượng việc nhiều dự án (Portfolio, Universal workload) | Xem tải từng người qua nhiều dự án hoặc cả tổ chức (cả tổ chức: gói E). Kairo mới có tab Workload trong từng dự án, xem mục B2; tool MCP `get_workload` | A | [workload](https://help.asana.com/s/article/portfolio-workload-and-universal-workload), [reporting-with-workload](https://help.asana.com/s/article/reporting-with-workload) |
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
| Trang chủ tùy chỉnh (Home) | Widget kéo thả. Đặc tả Kairo không có trang chủ | - | [Home](https://asana.com/features/project-management/home) |
| Lưu tìm kiếm (search views) † | Bấm ☆ để lưu, kết quả tự cập nhật, xem dạng lịch. Phần lọc nâng cao: xem mục B1 | P | [search](https://help.asana.com/s/article/search-and-search-views) |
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
| AI Assists (Smart summaries, Smart projects †, Smart fields, Smart editor) | Tóm tắt việc, dự án; dựng dự án từ tên; gợi ý field; viết lại câu chữ. Smart status: xem mục B3 | S | [ai-features](https://help.asana.com/s/article/asana-ai-features-and-admin-controls), [smart-projects](https://help.asana.com/s/article/smart-projects), [smart-summaries](https://help.asana.com/s/article/smart-summaries), [giá](https://asana.com/pricing) |
| Bảng dữ liệu (Tables) | Bảng bản ghi tham chiếu (nhà cung cấp, tài sản…), nối với việc, dự án; tạo từ dự án có sẵn | A | [tables](https://help.asana.com/s/article/tables), [giá](https://asana.com/pricing) |
| Nhân bản cả dự án (Duplicate project) | Nhân bản dự án, chọn phần được chép. Kairo chỉ có lưu thành mẫu rồi tạo lại | - | [preparing-data](https://help.asana.com/s/article/preparing-data-for-csv-import) (nhắc gián tiếp) |
| Xin quyền vào dự án (Request access) | Người ngoài dự án bấm xin, chủ dự án nhận việc để duyệt | - | [privacy](https://help.asana.com/s/article/project-privacy-settings) |

## B. Đã làm nhưng thiếu hoặc cắt giảm

### B1. Việc, field, phụ thuộc

| Phần | Asana | Kairo thiếu gì | Gói | Nguồn |
|---|---|---|:-:|---|
| Việc con | Tối đa 5 cấp; việc con thêm được vào dự án | Chỉ 1 cấp; việc con luôn theo dự án của việc cha | P | [subtasks](https://help.asana.com/s/article/subtasks) |
| Kiểu phụ thuộc | 4 kiểu: FS, FF, SS, SF (mặc định FS) | Chỉ FS | S | [dependency-types](https://help.asana.com/s/article/dependency-types) |
| Phụ thuộc khác dự án | Bài trợ giúp có nhắc phụ thuộc ngoài dự án (extra-project dependencies) | Chỉ trong cùng dự án | S | [task-dependencies](https://help.asana.com/s/article/task-dependencies) |
| Kiểu field | Single, Multi, Text (có định dạng), Date, People, Number, Percent, Currency, Formula, ID, Time tracking, Timer, Reference | Có Single, Multi, Text (chữ thường\*), Date, Number (định dạng số, %, tiền tệ), People, và cặp Estimated/Actual time. Thiếu Formula, ID, Timer (đếm ngược), Reference, nhãn đơn vị tự đặt † | S (Formula: A) | [field-types](https://help.asana.com/s/article/custom-field-types-and-limitations), [giá](https://asana.com/pricing) |
| Thư viện field | Field dùng chung toàn tổ chức | Chỉ có mẫu field riêng từng người † | S | [field-types](https://help.asana.com/s/article/custom-field-types-and-limitations) |
| Tìm kiếm | Lọc theo dự án, nhóm, thẻ, người giao, cộng tác viên, custom field, nhiều loại ngày…; toán tử `" "`, `\|`, `*`, `-`; ra cả danh mục, mục tiêu | Trang kết quả đã tìm trong tên, mô tả, bình luận, message, page và lọc Located, Assignee, Status, Due date, Title only, Sort. Thiếu: lọc theo custom field, người giao, cộng tác viên, ngày tạo, ngày xong †; toán tử; ô tìm nhanh chỉ khớp tên. Mỗi tab 100 dòng | P / S | [search](https://help.asana.com/s/article/search-and-search-views) |
| Inbox | Có Activity, Bookmarks, Archive, lọc, sắp xếp, **tab lưu sẵn** (Saved tabs), tạo việc tiếp nối | Đã có tab, lọc, sắp xếp, @Mentioned, Messages; chưa có tab tự lưu | P | [inbox](https://help.asana.com/s/article/inbox) |
| Lịch làm việc của dự án | Đặt múi giờ, ngày làm, giờ làm cho từng dự án | Chỉ chọn mọi ngày hay ngày làm việc (Work days) | - | [project-customization](https://help.asana.com/s/article/project-customization-and-views) |

\* Đặc tả Kairo (BR56) ghi field Text tối đa 1000 ký tự, không nói có định dạng.

### B2. View, báo cáo, tài liệu

| Phần | Asana | Kairo thiếu gì | Gói | Nguồn |
|---|---|---|:-:|---|
| Timeline | View riêng, bên cạnh Gantt | Chỉ có Gantt | S | [giá](https://asana.com/pricing), [timeline](https://help.asana.com/s/article/timeline) |
| Dashboard | Thêm, bỏ, tùy chỉnh biểu đồ, ô số liệu | Bố cục cố định † | S | [dashboards](https://help.asana.com/s/article/project-dashboards), [reporting](https://help.asana.com/s/article/reporting-with-dashboards) |
| Workload của dự án | Đo theo số việc, giờ, điểm hoặc %; đặt sức chứa; kéo đổi người, ngày; tạo việc ngay trên lưới; zoom tới năm; Compare với kế hoạch nguồn lực (Capacity plan: gói E) | Đo theo Estimated time, số việc, Actual time; sức chứa lấy từ giờ làm việc mỗi người. Thiếu: đo theo % hoặc field số †, đặt sức chứa tay †, kéo đổi người hay ngày †, Group †, zoom quá tháng | A | [workload](https://help.asana.com/s/article/portfolio-workload-and-universal-workload), [compare](https://help.asana.com/s/article/workload-compare-mode) |
| Trang tổng quan (Overview) | Mô tả, vai trò tự đặt tên, mục tiêu và danh mục liên quan, tài nguyên chính (Key resources), bản tóm lược (Project brief), mốc, budget | Có mô tả, thành viên, budget (chỉ Chủ dự án), mốc, Activity. Thiếu: vai trò tự đặt tên, Key resources †, Project brief, mục tiêu và danh mục † | P | [project-overview-tab](https://help.asana.com/s/article/project-overview-tab) |
| Pages | **Nhiều người cùng sửa theo thời gian thực**, bình luận tại chỗ, AI, gắn vào dự án, việc, danh mục, nhóm; quyền riêng từng trang | Không sửa đồng thời † (báo có người đang sửa; lưu trên bản cũ thì hỏi chép ra page mới, ghi đè hay lấy bản mới). Không có AI, quyền riêng từng trang. Bình luận tại chỗ, tạo việc từ chữ, lịch sử bản, xuất Markdown đã có | P | [pages](https://help.asana.com/s/article/pages-in-asana) |
| View nhúng (Embed) | Thêm Miro, Mural, Whimsical, Tableau, Looker, Airtable, Dovetail…. Asana ghi đang ở giai đoạn Early Access | Chỉ YouTube, Vimeo, Google Docs/Sheets/Slides, Figma, Canva, Loom † | A | [embedded-media](https://help.asana.com/s/article/embedded-media-project-view) |

### B3. Dự án và trao đổi

| Phần | Asana | Kairo thiếu gì | Gói | Nguồn |
|---|---|---|:-:|---|
| Vai trò trong dự án | Project admin, Editor, Commenter, Viewer; nhiều Project admin; Commenter được giao việc | Đã đủ bốn vai trò. Thiếu: nhiều quản trị một dự án †, giao việc cho Commenter † | S | [individual-project-access](https://help.asana.com/s/article/individual-project-access), [giá](https://asana.com/pricing) |
| Quyền riêng tư dự án | Riêng cho thành viên, hoặc chia sẻ cả tổ chức; thêm cả nhóm làm thành viên | Chỉ thành viên, mời từng người † | S | [privacy](https://help.asana.com/s/article/project-privacy-settings), [giá](https://asana.com/pricing) |
| Quyền chi tiết của dự án | Chọn ai được đổi giao diện và quy trình, chia sẻ và quản lý thành viên, sửa field, chia sẻ việc | Chỉ có Field access; quản lý thành viên luôn là Chủ dự án | E | [project-permissions](https://help.asana.com/s/article/project-permissions), [giá](https://asana.com/pricing) |
| Cập nhật trạng thái | Bài có nội dung, mục nổi bật, biểu đồ, custom field (gói A), nhắc mỗi tuần, lịch sử; cộng tác viên ngoài dự án đọc được; in bài; yêu cầu người khác cập nhật | Đã có trang soạn, nháp dùng chung, mục nổi bật, ba biểu đồ, nhắc thứ Sáu, lịch sử. Thiếu: custom field trong bài, in bài, người ngoài dự án đọc, yêu cầu cập nhật, bình luận ở bài † | P | [status-updates](https://help.asana.com/s/article/project-progress-and-status-updates) |
| **Draft with AI** (Smart status) | Nút Draft with AI ở trang soạn: chọn trạng thái, khoảng ngày, thêm hướng dẫn; AI đọc dự án rồi viết nháp, báo khi xong; Discard hoặc Edit draft. Có cả ở danh mục, mục tiêu (hai phần này: gói A) | Chưa có † **(để sau)** | -\*\* | [smart-status](https://help.asana.com/s/article/smart-status) |
| Mẫu cập nhật trạng thái | Lưu bố cục bài thành mẫu, thư viện mẫu, phân quyền mẫu, Ask AI điền theo mẫu | Chỉ có một mẫu cố định Summary, Next steps † | - | [status-templates](https://help.asana.com/s/article/status-updates-templates) |
| Mẫu dự án | Có việc, người phụ trách theo vai trò, hạn tương đối theo ngày bắt đầu hoặc ngày kết thúc, field, biểu mẫu, mẫu việc, rule; sửa mẫu riêng; chia sẻ cho nhóm; thư viện mẫu | Đã có việc, việc con, phụ thuộc, field, tab, hạn tương đối theo ngày bắt đầu, Template gallery. Thiếu: chia sẻ mẫu †, người phụ trách hay vai trò †, hạn theo ngày kết thúc, trình sửa mẫu †, mẫu dựng sẵn (chờ người dùng chốt) | P (tự tạo mẫu: S) | [project-templates](https://help.asana.com/s/article/project-templates), [giá](https://asana.com/pricing) |
| Messages | Gửi cho cá nhân, nhóm hoặc dự án, nhiều nơi một lần; trả lời bằng email | Chỉ trong một dự án (đã báo Inbox mọi thành viên) | P | [messages](https://help.asana.com/s/article/messages) |

\*\* Bài trợ giúp không nêu gói cho phần dự án. Trang giá ghi AI Assists từ gói S nhưng không gọi tên Smart status.

### B4. Thời gian, timesheet, ngân sách

Kairo đã có: ghi giờ và đồng hồ, billable, mô tả, giờ chung của dự án, nộp, thu hồi bài nộp, duyệt, từ chối, thu hồi duyệt, nộp hộ, quản trị viên chỉ định người duyệt cho từng người, ghi giờ ngày tương lai, nhắc nộp, Export CSV, budget theo tiền hoặc theo giờ, chọn giờ tính vào Actual (tất cả, Billable, Non-billable), cảnh báo budget theo ngưỡng.

| Phần | Asana | Kairo thiếu gì | Gói | Nguồn |
|---|---|---|:-:|---|
| Mốc cảnh báo | Chọn giá trị đem so với chi phí thực và tỷ lệ % | Chọn được tỷ lệ % và loại giờ tính; chỉ so với budget | Add-on | [budgets](https://help.asana.com/s/article/tracking-project-budgets-and-progress-with-timesheets-and-budgets-add-on) |
| Đơn giá | Đặt theo người trong từng dự án, kể cả người giữ chỗ; thêm hàng loạt theo nhóm | Không có người giữ chỗ, không thêm theo nhóm | Add-on | [budgets](https://help.asana.com/s/article/tracking-project-budgets-and-progress-with-timesheets-and-budgets-add-on) |
| Gộp ngân sách | Xem tổng nhiều dự án ở Portfolio | Không có † | Add-on | [budgets](https://help.asana.com/s/article/tracking-project-budgets-and-progress-with-timesheets-and-budgets-add-on) |
| Dự báo, doanh thu tính phí | Dự báo và theo dõi chi phí, doanh thu billable | Không có † | Add-on | [setup](https://help.asana.com/s/article/timesheets-and-budgets-add-on) |
| Loại thời gian (Time categories) | Quản trị viên tạo, người ghi giờ chọn | Không có † | Add-on | [setup](https://help.asana.com/s/article/timesheets-and-budgets-add-on) |
| Khóa giờ cũ | Tự khóa sau số tuần đã đặt | Không có † | Add-on | [setup](https://help.asana.com/s/article/timesheets-and-budgets-add-on) |
| Cài đặt timesheet toàn tổ chức | Mặc định billable, loại tiền, ngày đầu tuần, quy trình duyệt đơn giản hay đầy đủ, giới hạn ghi giờ tương lai | Cố định: tuần từ thứ Hai, luôn có duyệt, tương lai tối đa một năm; loại tiền đặt ở từng dự án | Add-on | [setup](https://help.asana.com/s/article/timesheets-and-budgets-add-on) |
| Người duyệt | Chỉ định cho từng người, hàng loạt hoặc bằng CSV; người duyệt sửa được giờ khi Draft, In review | Chỉ định từng người †; người được chỉ định không sửa giờ † (Chủ dự án sửa được giờ ở dự án mình) | Add-on | [setup](https://help.asana.com/s/article/timesheets-and-budgets-add-on) |
| Ghi giờ hộ | Người duyệt ghi giờ thay người nộp | Không có † (chỉ nộp hộ) | Add-on | [logging](https://help.asana.com/s/article/logging-and-submitting-timesheets) |
| Gợi ý khi ghi giờ | Gợi ý dự án, việc để thêm (Recommendations) | Không có † | Add-on | [logging](https://help.asana.com/s/article/logging-and-submitting-timesheets) |

### B5. Nhập, xuất, lịch, meeting, cài đặt

| Phần | Asana | Kairo thiếu gì | Gói | Nguồn |
|---|---|---|:-:|---|
| Xuất dữ liệu | JSON hoặc CSV, cho dự án, kết quả tìm kiếm, My tasks | Không có JSON (BR12 chỉ có CSV), không xuất kết quả tìm kiếm | P | [import-export](https://help.asana.com/s/article/project-importing-and-exporting) |
| Nhập từ công cụ khác | Hướng dẫn nhập từ monday.com, Trello, Airtable, Smartsheet, Wrike, Google Sheets, ClickUp qua CSV; tự tạo field mới từ cột lạ; nhập được phụ thuộc, mốc, cộng tác viên; chọn bảng mã | Đã tạo dự án mới từ CSV, nhập việc con, ngày bắt đầu, ước tính, field có sẵn. Thiếu: tự tạo field hay option mới †, phụ thuộc, mốc, bảng mã khác UTF-8; tối đa 500 dòng | P (field, ngày bắt đầu: S) | [import-tools](https://help.asana.com/s/article/import-data-from-other-tools-to-projects-in-asana), [csv-options](https://help.asana.com/s/article/advanced-csv-import-options), [preparing-data](https://help.asana.com/s/article/preparing-data-for-csv-import) |
| Đăng ký lịch bằng link | Dự án, thẻ hoặc My tasks; gửi hạn việc thành sự kiện cả ngày; một chiều; dùng được cho Google, Apple, Outlook | Link iCal chỉ có lịch kế hoạch cá nhân. Hạn việc chỉ ghi sang Google Calendar, cho việc mình phụ trách | P | [calendars](https://help.asana.com/s/article/calendars-and-asana) |
| AI Meetings | Ghi từ ứng dụng máy tính với Zoom, Google Meet, Teams, hoặc lấy bản chép lời Zoom; chia sẻ theo cộng tác viên hoặc theo thành viên dự án được chọn | Lấy bản chép lời Meet, hoặc ghi âm tab trình duyệt (Chrome, Edge); mỗi meeting một dự án, không mời từng người † | A | [ai-meetings](https://help.asana.com/s/article/asana-meetings) |
| Hồ sơ | Ảnh đại diện, đại từ xưng hô, cách đọc tên, chức danh, phòng ban, giới thiệu | Chỉ có tên, email, About me, Out of office; không có ảnh đại diện, đại từ † | P | [profile](https://help.asana.com/s/article/profile-settings) |
| Ngôn ngữ giao diện | 14 ngôn ngữ (danh sách không có tiếng Việt) | Chỉ tiếng Anh † | P | [display](https://help.asana.com/s/article/display-settings) |
| Quản trị | Admin console (gói S); SCIM, vai trò tùy chỉnh, giới hạn IP, API nhật ký kiểm toán (gói E hoặc add-on) | Chỉ quản lý tài khoản, nhật ký thao tác, chỉ định người duyệt timesheet, chuyển chủ dự án khi chủ bị khóa | S | [giá](https://asana.com/pricing), [admin-security](https://asana.com/features/admin-security) |

## C. Đã kiểm, không tính là thiếu

| Phần | Ghi chú |
|---|---|
| Calendar xem theo tuần | Asana có Week view, Kairo cũng có ([calendar-view](https://help.asana.com/s/article/calendar-view)) |
| Dán nhiều dòng thành nhiều việc | Cả hai đều có (Kairo: dán vào ô Add task thì hỏi trước, tối đa 100 việc) |
| Baseline, tự xếp lịch ở Gantt | Cả hai đều có. Asana mỗi dự án một baseline ([gantt-view](https://help.asana.com/s/article/gantt-view)). Kairo dựng baseline từ nhật ký |
| Thu hồi bài nộp timesheet | Cả hai đều có khi chưa duyệt ([setup](https://help.asana.com/s/article/timesheets-and-budgets-add-on)) |
| Giao diện sáng, tối, theo hệ thống; ngày đầu tuần | Cả hai đều có ([display](https://help.asana.com/s/article/display-settings)) |
| Nhiều email, đổi mật khẩu, đăng xuất phiên khác | Cả hai đều có ([account](https://help.asana.com/s/article/account-settings)) |
| Vai trò Commenter; chuyển quyền chủ dự án | Cả hai đều có ([individual-project-access](https://help.asana.com/s/article/individual-project-access), [project-owner](https://help.asana.com/s/article/project-owner-and-members)). Asana: chủ dự án không có thêm quyền; Kairo: chủ dự án là người quản trị duy nhất |
| Field People, định dạng số, %, tiền tệ; lọc theo field | Cả hai đều có ([field-types](https://help.asana.com/s/article/custom-field-types-and-limitations)). Kairo lọc được cả Number, Text |
| Budget theo giờ hoặc tiền; Actual theo loại giờ; chi phí trong Workload của dự án | Cả hai đều có ([budgets](https://help.asana.com/s/article/tracking-project-budgets-and-progress-with-timesheets-and-budgets-add-on)) |
| Compare giờ thực với ước tính ở Workload; Out of office trên Workload | Cả hai đều có ([compare](https://help.asana.com/s/article/workload-compare-mode), [workload](https://help.asana.com/s/article/portfolio-workload-and-universal-workload)). Kairo chỉ ở dự án |
| Dự án mới từ CSV, cột việc cha nhập thành việc con | Cả hai đều có ([csv-options](https://help.asana.com/s/article/advanced-csv-import-options)) |
| Tìm trong mô tả, bình luận ở trang kết quả tìm kiếm | Cả hai đều có ([search](https://help.asana.com/s/article/search-and-search-views)) |

## D. Chưa xác nhận được, không đưa vào so sánh

Chưa tìm được hoặc chưa đọc được nguồn Asana. Không kết luận là Asana có hay không.

- Việc không thuộc dự án nào có bình luận được không (Kairo: việc cá nhân không bình luận).
- Redo, hoàn tác nhiều bước. Trang phím tắt đã đọc không cho thấy mục undo, redo.
- Giới hạn số biểu đồ mỗi dashboard.
- Tài liệu dạng bảng, chọn nhiều tài liệu để sửa hàng loạt.
- Menu view: nhân bản tab. Nguồn chỉ nói tab không phải việc thì không nhân bản được; icon tab đặt bằng emoji ở đầu tên.
- Phím tắt riêng ở Board, Gantt, Calendar.
- Gói của Smart status ở dự án, mẫu cập nhật trạng thái, lịch làm việc của dự án.
- Bình luận, thả cảm xúc ở bài cập nhật trạng thái.

## E. Đính chính và thay đổi

### E1. Đính chính so với báo cáo trong chat trước đó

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

### E2. Thay đổi so với bản đối chiếu `fbf6f20`

| Mục | Bản trước | Bây giờ |
|---|---|---|
| Workload | A2, chỉ có tool MCP | Có tab Workload ở dự án (BR113): B2; phần nhiều dự án còn ở A2 |
| Trang Overview | A4, chưa có | Có (BR110): B2, nêu phần còn thiếu |
| Cập nhật trạng thái | Chỉ là nhãn | Bài có trang soạn, nháp, mục nổi bật, nhắc (BR110, BR114); tách riêng Draft with AI (để sau) và mẫu bài |
| Mẫu dự án | Không chép việc | Chép việc, hạn tương đối, Template gallery (BR112, BR115) |
| Nhập CSV | Dự án có sẵn, 6 cột đích | Dự án mới, việc con, field, ngày bắt đầu, ước tính (BR111) |
| Tìm kiếm | Chỉ tiêu đề, tên | Trang kết quả có lọc, tìm trong nội dung (BR59) |
| Vai trò, chuyển quyền chủ | Thiếu Commenter, không chuyển được | Có cả hai (BR13): sang C |
| Field | Number, Text chưa lọc được; thiếu People, Percent, Currency | Đã có (BR10): sang C |
| Pages | Lần lưu sau ghi đè | Hỏi khi lưu trên bản cũ (BR21); vẫn không sửa đồng thời |
| Messages | Không báo Inbox | Báo Inbox mọi thành viên (BR16) |
| Budget, người duyệt timesheet | Chỉ theo tiền; người duyệt là Chủ dự án | Theo tiền hoặc giờ (BR106); quản trị viên chỉ định (BR108) |
| Tables, nhân bản dự án | Mục D | Đã có nguồn Asana: sang A4 |
| Thêm mới phía Asana | | AI Assists, xin quyền, quyền chi tiết của dự án, lịch làm việc của dự án, ghi giờ hộ, cài đặt timesheet toàn tổ chức, mẫu cập nhật trạng thái |
| Nguồn Asana | `individual-project-permissions` | Trang không còn; thay bằng `individual-project-access`. Gói của vai trò Commenter: trả phí (hết mâu thuẫn). Goals đổi sang `get-started-with-asana-goals` |

## F. Tóm tắt

- **Khoảng cách lớn nhất:** tự động hóa (Forms, Rules, mẫu việc), quản lý nhiều dự án (Portfolios, Goals, Workload nhiều dự án, báo cáo gộp), tổ chức (Teams, Guests, SSO, 2FA), nền tảng (ứng dụng điện thoại, API công khai), AI ngoài meeting.
- **Thiếu trong phần đã làm, đáng chú ý:** việc con 1 cấp, chỉ phụ thuộc FS, Pages không sửa đồng thời, Dashboard cố định, Workload chỉ xem và chỉ trong một dự án, mẫu dự án không chia sẻ được.
- **Đã chốt để sau:** Draft with AI ở trang soạn cập nhật trạng thái.
- **Giới hạn của tài liệu:** Asana đổi tính năng và gói thường xuyên. Mọi trang nguồn được mở lại ngày 2026-11-30; bài của các mục không đổi chỉ được đọc theo đoạn liên quan, không đọc toàn bộ. Phần Kairo dựa trên đặc tả, không đối chiếu code. Chưa chạy hai ứng dụng để so giao diện.
