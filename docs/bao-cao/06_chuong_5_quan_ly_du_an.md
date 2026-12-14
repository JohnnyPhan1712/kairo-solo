# Chương 5. Quản lý dự án

Chương này trình bày khung quản lý dự án của nhóm **Lục Vương** (lớp `IS207.R11`), bao gồm Project Charter, tổ chức nhóm và phân công, kế hoạch tiến độ, quy trình Git, minh chứng đóng góp và Project Hub trên chính nền tảng Kairo.

## 5.1. Project Charter

### 5.1.1. Điều lệ dự án

**Bảng 5.1. Project Charter**

| Mục | Nội dung |
| --- | --- |
| **Tên đề tài** | Website quản lý công việc và dự án Kairo *(Kairo Task & Project Management Website)* |
| **Nhóm thực hiện** | Nhóm Lục Vương — Lớp `IS207.R11` (6 thành viên) |
| **Mục tiêu** | Xây dựng ứng dụng Web gom việc từ nhiều nguồn (nhập tay, lịch `.ics`/Google Calendar, email xác thực DKIM, gợi ý cuộc họp AI, Import CSV, giao việc nhóm) vào một nơi, lập kế hoạch theo ngày (Planner) và theo khung giờ (Schedule), theo dõi thời gian/chi phí và đảm bảo minh bạch đóng góp qua Audit Trail |
| **Phạm vi** | **16 phân hệ nghiệp vụ** (5 nhóm chức năng, **75 use case**, **115 quy tắc nghiệp vụ**, **39 bảng CSDL** MySQL 8), ứng dụng Web responsive Light/Dark bằng PHP 8.4 / Laravel 13, tích hợp Mailgun, Google APIs, Gemini AI, MCP Server (OAuth 2.0, **47 tool**), Đồng bộ trực tiếp 3 tầng và triển khai trực tuyến tại `https://kairo-mail.tech` |
| **Đối tượng sử dụng** | Cá nhân cần quản lý công việc và lập lịch theo khung giờ (người đi làm, sinh viên), các nhóm dự án nhỏ đến vừa (nhóm công việc, nhóm đồ án) và quản trị viên hệ thống |
| **Thời gian** | `05/10/2026 – 18/12/2026` (Báo cáo cuối kỳ: `07/12/2026`; hạn nộp toàn bộ sản phẩm: `18/12/2026`) |
| **Sản phẩm bàn giao** | Nộp trên Courses: Báo cáo đồ án Word/PDF và Slide thuyết trình. Tổng hợp đầy đủ trên Google Drive (`https://drive.google.com/drive/folders/1l08Q_Cl5eivPbFefrzEm6cJbb9WoYx6p?usp=sharing`): mã nguồn Laravel 13 kèm bộ test tự động (**889 PHPUnit**, **49 Playwright E2E**), `README.md`, tệp SQL dump, video demo, ảnh sơ đồ gốc độ phân giải cao và minh chứng kiểm thử; vận hành trực tuyến & Project Hub tại `https://kairo-mail.tech` |
| **Tiêu chí thành công** | Hoàn chỉnh luồng nghiệp vụ chính từ nguồn ngoài → My tasks → Planner → Schedule → thực hiện/ghi giờ → hoàn thành; mọi kiểm quyền thực hiện phía máy chủ; bộ kiểm thử tự động, Pint và Larastan đạt chuẩn; vận hành ổn định trên môi trường online |
| **Rủi ro chính** | Độ phức tạp đồng bộ lịch/email/OAuth ngoài (SSRF, giả mạo DKIM, giới hạn chế độ Testing của Google OAuth); độ trễ gọi API AI (Gemini) khi chép lời dài; xung đột chỉnh sửa đồng thời trên Page/View |
| **Ràng buộc** | Backend PHP + MySQL theo yêu cầu đồ án môn IS207; không đưa khóa bí mật hay `.env` vào Git; không để lộ nội dung công việc cá nhân/dự án cho quản trị viên; giới hạn tài nguyên máy ảo Azure for Students (2 vCPU, 4 GB RAM) |

### 5.1.2. Thỏa thuận làm việc nhóm

- **Kênh trao đổi và điều phối:** Dùng trực tiếp Project Hub trên Kairo (`https://kairo-mail.tech`) để theo dõi công việc, mốc tiến độ, trao đổi chủ đề (Messages) và lưu biên bản họp (Meetings/Pages).
- **Quy ước hoàn thành công việc:** Mọi thay đổi chức năng đều gắn với test tự động, kiểm tra định dạng (Pint), phân tích tĩnh (Larastan) và rà soát qua Pull Request trước khi gộp vào `main`.
- **Xử lý chậm tiến độ:** Thành viên báo sớm trước mốc kiểm tra nội bộ để trưởng nhóm điều phối lại khối lượng trên bảng Workload.

## 5.2. Tổ chức nhóm và phân công

**Bảng 5.2. Tổ chức nhóm Lục Vương, phân công nhiệm vụ và tỷ trọng đóng góp**

| STT | Họ và tên | MSSV | GitHub | Vai trò / Phân công chính | Tỷ trọng | Hoàn thành |
| :-: | --- | :-: | --- | --- | :-: | :-: |
| 1 | Phan Ngọc Đức Huy | 24520695 | `JohnnyPhan1712` | Nhóm trưởng · Điều phối kiến trúc, tích hợp, CI/CD, triển khai online & báo cáo | **22%** | 100% |
| 2 | Trần Minh Chiến | 24520219 | `tranminhchien206-dot` | Phân hệ Dự án, Thành viên, Tổ chức việc (View, Field, Gantt, Workload) & Trao đổi | **18%** | 100% |
| 3 | Nguyễn Thế Anh | 24520117 | `harry-28-nguyen` | Phân hệ Tài liệu & Page, Cuộc họp AI, Thông báo & Tích hợp Email | **18%** | 100% |
| 4 | Đỗ Hữu Phát | 24521290 | `huuphat070606` | Thiết kế CSDL 39 bảng, Model/Migration, khung giao diện dùng chung & lõi hệ thống | **15%** | 100% |
| 5 | Dương Đăng Khang | 24520731 | `KhangdaVinci` | Phân hệ Lập kế hoạch (Planner, Schedule), Đồng bộ lịch ngoài & Thời gian/Chi phí | **15%** | 100% |
| 6 | Lê Anh Quân | 24521430 | `LAQ2006` | Phân hệ Tài khoản, Công việc, Lịch sử/Audit Trail, Quản trị & Kiểm thử | **12%** | 100% |

## 5.3. Danh sách công việc và các giai đoạn

### 5.3.1. Danh sách công việc (backlog)

Danh sách công việc chi tiết được quản lý trực tiếp trên Project Hub của nhóm tại `https://kairo-mail.tech` (chia theo 5 nhóm phân hệ và các mốc tiến độ).

### 5.3.2. Kế hoạch sprint

**Bảng 5.3. Kế hoạch các sprint**

| Sprint | Thời gian | Nội dung chính | Kết quả |
| --- | --- | --- | --- |
| Sprint 1 | `05/10 – 18/10/2026` | Phân tích yêu cầu, khảo sát, thiết kế ERD, kiến trúc, khung xác thực & tài khoản | Hoàn thành |
| Sprint 2 | `19/10 – 01/11/2026` | Quản lý công việc, dự án, phân quyền 4 vai trò, đa góc nhìn (List, Board, Calendar) | Hoàn thành |
| Sprint 3 | `02/11 – 15/11/2026` | Lập kế hoạch Planner & Schedule 24h, đồng bộ lịch `.ics` & Google Calendar, Email-to-Task | Hoàn thành |
| Sprint 4 | `16/11 – 29/11/2026` | Tài liệu/Page nâng cao, Chi phí/Timesheets, Cuộc họp AI Gemini, MCP Server OAuth 2.0 | Hoàn thành |
| Sprint 5 | `30/11 – 18/12/2026` | Live Sync 3 tầng, Mobile responsive, bảo mật, kiểm thử (889 PHPUnit + 49 E2E), triển khai online, báo cáo cuối kỳ (`07/12`) và hoàn thiện gói bàn giao (`18/12`) | Hoàn thành |

### 5.3.3. Mốc tiến độ

**Bảng 5.4. Các mốc báo cáo tiến độ**

| Mốc | Thời gian | Nội dung duyệt | Trạng thái |
| --- | --- | --- | --- |
| Mốc 1 – Phân tích, thiết kế | `18/10/2026` | Khảo sát, đặc tả yêu cầu, ERD, kiến trúc, UI/UX và backlog | Đạt |
| Mốc 2 – Phát triển | `15/11/2026` | Luồng nghiệp vụ chính, đóng góp, Git, AI Development Log | Đạt |
| Báo cáo cuối kỳ (Demo & Phản biện) | `07/12/2026` | Trình diễn hệ thống trực tuyến `kairo-mail.tech`, phản biện kiến trúc/mã nguồn & ghi nhận góp ý | Hoàn thành |
| Hạn nộp toàn bộ sản phẩm (Final) | `18/12/2026` | Nộp hoàn chỉnh báo cáo Word/PDF, mã nguồn, `README.md`, SQL dump, Project Hub, slide & video demo | Hoàn thành |

## 5.4. Quy trình Git

Quy trình quản lý mã nguồn thực tế áp dụng trong quá trình phát triển Kairo:

- **Chiến lược nhánh:** Nhánh chính `main` luôn ở trạng thái sẵn sàng triển khai; mọi tính năng mới, sửa lỗi hoặc cập nhật tài liệu lớn tách nhánh riêng theo tiền tố `feat/<ten>`, `fix/<ten>`, `docs/<ten>`.
- **Đồng bộ đặc tả cùng mã nguồn:** Khi thay đổi hành vi phân hệ hoặc lược đồ CSDL, cập nhật tương ứng đặc tả nghiệp vụ và lược đồ ERD trong cùng nhánh phát triển.
- **Kiểm định trước khi gộp `main`:** Chạy Laravel Pint, Larastan mức 5, PHPUnit (889 test), Playwright E2E + axe (49 test) và rà soát mã/bảo mật; GitHub Actions CI tự động kiểm tra lại khi đẩy mã hoặc mở Pull Request.
- **An toàn kho mã:** Tuyệt đối không đưa `.env`, khóa OAuth Passport (`storage/oauth-*.key`) hay thông tin bí mật vào commit.

![Hình 5.1. Sơ đồ quy trình Git và nhánh phát triển](tai-nguyen/van-hanh/quy-trinh-git.png)

*Hình 5.1. Sơ đồ quy trình Git và nhánh phát triển*

*Nguồn: Nhóm tự vẽ.*

## 5.5. Minh chứng đóng góp

**Bảng 5.5. Minh chứng đóng góp của thành viên**

| Thành viên | MSSV | GitHub | Phần đóng góp chính | Tỷ trọng |
| --- | :-: | --- | --- | :-: |
| Phan Ngọc Đức Huy | 24520695 | `JohnnyPhan1712` | Kiến trúc tổng thể, tích hợp, CI/CD, triển khai online & báo cáo | 22% |
| Trần Minh Chiến | 24520219 | `tranminhchien206-dot` | Dự án, thành viên, View/Field, Gantt, Workload & Messages | 18% |
| Nguyễn Thế Anh | 24520117 | `harry-28-nguyen` | Documents/Page editor, AI Meetings, Thông báo & Email-to-Task | 18% |
| Đỗ Hữu Phát | 24521290 | `huuphat070606` | CSDL 39 bảng, Model/Migration, layout dùng chung & lõi | 15% |
| Dương Đăng Khang | 24520731 | `KhangdaVinci` | Planner, Schedule 24h, lịch `.ics`/Google & Time/Budget/Timesheets | 15% |
| Lê Anh Quân | 24521430 | `LAQ2006` | Tài khoản, Công việc, Audit Trail/Undo/Trash, Quản trị & Kiểm thử | 12% |

## 5.6. Đánh giá tiến độ và thành viên

Cả 6 thành viên nhóm Lục Vương đều hoàn thành đầy đủ phần việc được phân công, phối hợp kiểm thử chéo và bàn giao sản phẩm vận hành ổn định đúng hạn. Chi tiết đánh giá đóng góp thể hiện đồng nhất ở Bảng phân công đầu báo cáo và bảng Contribution trên Project Hub.

## 5.7. Project Hub

Nhóm sử dụng **chính hệ thống Kairo đang triển khai trực tuyến tại `https://kairo-mail.tech`** làm **Project Hub** của đồ án với dự án riêng **`IS207.R11 — Kairo Project Hub (Nhóm Lục Vương)`**, tích hợp đầy đủ các hạng mục tối thiểu của đề bài: Project Charter & thỏa thuận làm việc nhóm (ghim thành tab mặc định), bảng phân công & tỷ trọng đóng góp 6 thành viên, tài liệu kiến trúc/CSDL/kiểm thử, thiết kế UI/UX & liên kết sản phẩm bàn giao, danh sách 23 đầu việc/mốc tiến độ chia theo 5 Sprint kèm 4 Milestone và bảng Dashboard theo dõi tiến độ.

- **Đường dẫn Project Hub:** `https://kairo-mail.tech/projects/21`
- **Tài khoản demo dành cho Giảng viên (đã gắn sẵn quyền Commenter vào Project Hub):**
  - Email: `gv.demo@kairo-mail.tech`
  - Mật khẩu: `KairoDemo@2026`
- **Thư mục Google Drive tổng hợp toàn bộ sản phẩm bàn giao** *(vì hệ thống Courses chỉ nhận Báo cáo Word và Slide; thư mục chứa mã nguồn, SQL dump, video demo, ảnh sơ đồ gốc độ phân giải cao gồm ERD/144 sơ đồ và minh chứng kiểm thử)*: `https://drive.google.com/drive/folders/1l08Q_Cl5eivPbFefrzEm6cJbb9WoYx6p?usp=sharing`

![Hình 5.2. Giao diện Project Hub của nhóm Lục Vương trên Kairo](tai-nguyen/minh-chung/ui-project-hub.png)

*Hình 5.2. Giao diện Project Hub của nhóm Lục Vương trên Kairo (góc nhìn tài khoản demo Commenter)*

*Nguồn: Nhóm tự chụp từ bản triển khai trực tuyến `https://kairo-mail.tech`.*
