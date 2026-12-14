# Tóm tắt

Trong bối cảnh công việc của cá nhân và các nhóm dự án ngày càng phân tán trên nhiều kênh rời rạc như lịch bận bên ngoài, thư điện tử giao việc, trao đổi nhóm và ghi chú tài liệu, việc duy trì tiến độ chung song song với kế hoạch thực thi hằng ngày gặp nhiều trở ngại. Các công cụ phổ biến hiện nay thường chỉ giải quyết tốt một vế: nền tảng quản trị dự án tập trung vào trạng thái và hạn chót nhưng thiếu khả năng xếp lịch theo khung giờ trong ngày, trong khi ứng dụng lập lịch cá nhân lại thiếu cơ chế phân quyền cộng tác, quản lý tài liệu có cấu trúc, kiểm soát giờ công và đối soát đóng góp.

Đề tài xây dựng **Kairo** — ứng dụng Web quản lý công việc, dự án nhóm và lập kế hoạch theo khung giờ trên một không gian thống nhất. Hệ thống kết nối xuyên suốt quy trình từ khâu tiếp nhận công việc đa nguồn (đồng bộ lịch `.ics`, Google Calendar hai chiều, chuyển tiếp email có xác thực chữ ký DKIM, trích xuất biên bản và gợi ý việc từ cuộc họp bằng AI, nhập CSV và tương tác qua trợ lý AI theo giao thức MCP) về danh sách việc cá nhân, tổ chức dự án đa góc nhìn (List, Board, Gantt, Calendar, Workload, Dashboard), soạn thảo tài liệu dạng khối có lịch sử phiên bản, lập kế hoạch theo ngày (Planner) và xếp khung giờ trên lưới 24 giờ (Schedule) song song với lịch bận, đồng thời tích hợp theo dõi thời gian, ngân sách và quy trình phê duyệt bảng chấm công (Timesheets).

Về mặt kỹ thuật, ứng dụng được phát triển trên nền tảng PHP 8.4, Laravel 13 và MySQL 8 theo kiến trúc MVC kết hợp tầng Service và Policy kiểm quyền chặt ở máy chủ, cơ chế đồng bộ giao diện trực tiếp ba tầng và nhật ký kiểm toán bất biến hỗ trợ hoàn tác theo lô, khôi phục từ thùng rác 30 ngày cùng báo cáo minh chứng đóng góp thành viên. Hệ thống đã vượt qua bộ kiểm thử tự động đa tầng và đang vận hành thực tế ổn định tại `https://kairo-mail.tech`.

---

# Abstract

In modern workflows, individuals and project teams frequently face severe fragmentation across external calendar schedules, task-assignment emails, team communications, and scattered project documents. Existing software solutions typically address only half of the problem: team project management platforms focus on task statuses and deadlines while lacking native daily time-blocking, whereas personal scheduling applications omit multi-role authorization, structured collaborative documentation, timesheet approval workflows, and team accountability.

This project presents **Kairo**, a unified web application for task orchestration, team project management, and 24-hour time-blocking. Kairo bridges the end-to-end lifecycle from multi-channel work intake—including `.ics` calendar feeds, two-way Google Calendar synchronization, DKIM-verified Email-to-Task ingestion, AI-generated meeting minutes and action items, CSV imports, and an OAuth 2.0 Model Context Protocol (MCP) server—into personal task lists, multi-view project workspaces (List, Board, Gantt, Calendar, Workload, and Dashboard), block-based collaborative pages with version history, capacity-aware daily planning (Planner), conflict-aware 24-hour scheduling (Schedule), and integrated time, budget, and weekly timesheet management.

Engineered with PHP 8.4, Laravel 13, and MySQL 8 under a layered MVC, Service, and server-side Policy architecture, the platform incorporates a zero-config three-tier live synchronization mechanism and an append-only audit trail enabling batch undo, 30-day trash recovery, and verifiable member contribution reports. The system is thoroughly validated through automated unit, integration, static-analysis, and end-to-end accessibility test suites, and is deployed in production at `https://kairo-mail.tech`.

---

# Đề cương chi tiết

- **TÊN ĐỀ TÀI:** Website quản lý công việc và dự án Kairo
- **TÊN ĐỀ TÀI (TIẾNG ANH):** Kairo Task & Project Management Website
- **Giảng viên hướng dẫn:** ThS. Tạ Việt Phương
- **Thời gian thực hiện:** `05/10/2026` – `18/12/2026` (Báo cáo cuối kỳ: `07/12/2026`; hạn nộp sản phẩm: `18/12/2026`)
- **Nhóm thực hiện:** Nhóm Lục Vương (Lớp `IS207.R11`)
  - Phan Ngọc Đức Huy (MSSV: 24520695)
  - Đỗ Hữu Phát (MSSV: 24521290)
  - Dương Đăng Khang (MSSV: 24520731)
  - Nguyễn Thế Anh (MSSV: 24520117)
  - Trần Minh Chiến (MSSV: 24520219)
  - Lê Anh Quân (MSSV: 24521430)

**Short Description:**
Kairo is a full-stack web application designed for individuals and project teams to consolidate fragmented tasks, collaborate on projects, and schedule daily execution in one unified workspace. The platform ingests work from multiple external sources—`.ics` calendar feeds, two-way Google Calendar synchronization, DKIM-verified Email-to-Task via Mailgun, Gemini AI meeting minutes, CSV imports, and an OAuth 2.0 MCP server with 47 tools—directly into a personal task list (My tasks). Users organize projects with four-tier server-side role authorization, author collaborative block-based pages, plan daily capacity in Planner, allocate conflict-aware time blocks on a 24-hour Schedule grid, track actual time and weekly Timesheets, and maintain team transparency through an append-only audit trail with batch undo, 30-day trash recovery, and exportable Contribution reports.

**Technologies / Frameworks / Tools / Languages:**
PHP 8.4, Laravel 13 (MVC + Service/Policy), Laravel Breeze, Laravel Passport (OAuth 2.0), Laravel MCP, MySQL 8.0/8.4, Blade, Tailwind CSS 4, Alpine.js 3, Vite 7, FullCalendar 6, Tiptap 3, KaTeX, `sabre/vobject`, `zbateson/mail-mime-parser`, Mailgun, Google APIs (Calendar/Meet/Drive), Gemini AI API, PHPUnit 12, Playwright + axe-core, Larastan (Level 5), Laravel Pint, GitHub Actions CI, Ubuntu 24.04 (Microsoft Azure VM), Nginx, Let's Encrypt HTTPS.

## Tóm tắt nội dung đề tài

1. **Lý do chọn đề tài:** Cá nhân và các nhóm dự án thường nhận công việc từ nhiều kênh rời rạc (lịch `.ics`, email giao việc/nhắc hạn, trao đổi nhóm, danh sách cá nhân) khiến dễ sót hạn hoặc xếp việc trùng lịch bận; trong khi công cụ quản trị dự án thiếu lập lịch theo khung giờ 24 giờ, còn công cụ lập lịch cá nhân lại thiếu cộng tác nhóm, tài liệu cấu trúc và minh chứng đóng góp.
2. **Mục tiêu:** Xây dựng hệ thống Web hoàn chỉnh nối liền chuỗi nghiệp vụ từ tiếp nhận đa nguồn → quản lý công việc, dự án & tài liệu → lập kế hoạch ngày & khung giờ 24 giờ → ghi nhận thời gian/chi phí → báo cáo & minh chứng đóng góp qua Audit Trail, vận hành trực tuyến ổn định.
3. **Phạm vi:**
   - *Phạm vi chức năng:* 16 phân hệ nghiệp vụ (5 nhóm chức năng, 75 use case, 115 quy tắc nghiệp vụ).
   - *Phạm vi người dùng/vai trò:* Khách, Người dùng, Quản trị viên; 4 vai trò trong dự án (Chủ dự án, Biên tập, Bình luận, Chỉ xem).
   - *Phạm vi dữ liệu:* 39 bảng nghiệp vụ trên MySQL 8 (78 migration).
   - *Phạm vi kỹ thuật và triển khai:* PHP 8.4 / Laravel 13 + MySQL 8, giao diện responsive Light/Dark, triển khai trực tuyến tại `https://kairo-mail.tech`.
4. **Đối tượng sử dụng:** Cá nhân cần quản lý công việc và lập lịch theo khung giờ (người đi làm, sinh viên), các nhóm dự án nhỏ đến vừa (nhóm công việc, nhóm đồ án) và quản trị viên hệ thống.
5. **Phương pháp thực hiện:** Làm việc nhóm theo nhánh Git và Project Hub trên Kairo; phân tích thiết kế theo chuẩn UML (Use Case, ERD Crow's Foot, C4, Sequence, Activity, State Machine); phát triển phân lớp MVC + Service/Policy; kiểm định tự động nhiều tầng (PHPUnit, Playwright E2E + axe, Larastan, Pint, CI).
6. **Kết quả mong đợi:** Ứng dụng Web chạy ổn định tại `https://kairo-mail.tech`, đạt đầy đủ yêu cầu chức năng, bảo mật và kiểm thử tự động; nộp Báo cáo Word/PDF và Slide trên Courses, kèm kho Google Drive tổng hợp mã nguồn, SQL dump, video demo, sơ đồ gốc độ phân giải cao và minh chứng kiểm thử tại [Thư mục Google Drive bàn giao](https://drive.google.com/drive/folders/1l08Q_Cl5eivPbFefrzEm6cJbb9WoYx6p?usp=sharing), `README.md` và Project Hub.

## Kế hoạch làm việc

Thời gian thực hiện: `05/10/2026` – `18/12/2026` (11 tuần, gồm **5 Sprint**, báo cáo cuối kỳ ngày `07/12/2026` và hạn nộp toàn bộ sản phẩm ngày `18/12/2026`):

- **Sprint 1 (`05/10 – 18/10/2026`):** Phân tích yêu cầu, khảo sát, thiết kế ERD, kiến trúc tổng thể, khung xác thực và tài khoản *(Mốc 1 – Thiết kế: 18/10/2026)*.
- **Sprint 2 (`19/10 – 01/11/2026`):** Quản lý công việc, dự án, phân quyền 4 vai trò và đa góc nhìn (List, Board, Calendar).
- **Sprint 3 (`02/11 – 15/11/2026`):** Lập kế hoạch Planner & Schedule 24 giờ, đồng bộ lịch `.ics` & Google Calendar, Email-to-Task xác thực DKIM *(Mốc 2 – Phát triển: 15/11/2026)*.
- **Sprint 4 (`16/11 – 29/11/2026`):** Tài liệu/Page nâng cao, Thời gian/Chi phí/Timesheets, Cuộc họp AI Gemini và MCP Server OAuth 2.0.
- **Sprint 5 (`30/11 – 18/12/2026`):** Đồng bộ trực tiếp 3 tầng, Mobile responsive, bảo mật, kiểm thử tự động (889 PHPUnit + 49 E2E), triển khai trực tuyến, báo cáo cuối kỳ (`07/12/2026`), chỉnh sửa hoàn thiện Project Hub, báo cáo đồ án và chốt bàn giao toàn bộ sản phẩm (`18/12/2026`).
