# Kairo — Website quản lý công việc và dự án

> Đồ án môn **Phát triển ứng dụng Web (`IS207.R11`)** — Khoa Hệ thống Thông tin, Trường Đại học Công nghệ Thông tin, ĐHQG TP.HCM.
> Tên tiếng Anh: **Kairo Task & Project Management Website**.

**Kairo** là ứng dụng Web quản lý công việc, lập kế hoạch theo khung giờ (time-blocking) và cộng tác dự án dành cho **cá nhân** (người đi làm, sinh viên) và **các nhóm dự án nhỏ đến vừa** (nhóm công việc, nhóm đồ án). Hệ thống giúp tập trung đầu việc từ nhiều kênh khác nhau vào một nơi duy nhất, chủ động sắp xếp thời gian thực hiện và bảo đảm minh bạch tiến độ cũng như mức độ đóng góp của từng thành viên.

**Luồng nghiệp vụ chính:** Nguồn ngoài (lịch `.ics` / Google Calendar 2 chiều, email chuyển tiếp xác thực DKIM, gợi ý đầu việc từ cuộc họp AI, Import CSV, giao việc trong dự án) → vào thẳng **My tasks** (kèm dòng thông báo trong **Inbox**) → lập kế hoạch theo ngày (**Planner**) → xếp khung giờ 24h tránh giờ bận và giờ nghỉ trưa (**Schedule**) → thực hiện, bấm giờ và ghi nhận thời gian/chi phí (**Timer / Timesheets**) → hoàn thành (trả lại khung giờ dư, cập nhật tức thì **Dashboard**, bảng **Contribution** và **Audit Trail**).

Các điểm nổi bật về kỹ thuật và nghiệp vụ:

1. **Gom việc đa nguồn an toàn:** đồng bộ lịch `.ics` (chống SSRF) và Google Calendar 2 chiều, chuyển tiếp email thành việc qua Mailgun tự kiểm chữ ký DKIM (RFC 6376), tự ghi âm hoặc nhập bản chép lời Google Meet để sinh biên bản và gợi ý đầu việc bằng Gemini AI.
2. **Quản trị dự án & minh bạch đóng góp:** đa góc nhìn (List, Board, Gantt có Baseline/Critical path, Calendar, Overview, Workload, Dashboard, Documents/Page, Messages, Meetings, Timesheets, Embed), Audit Trail bắt buộc kèm Undo, History khôi phục phiên bản, Activity dự án, Trash 30 ngày và xuất minh chứng đóng góp (PDF/CSV).
3. **Đồng bộ trực tiếp 3 tầng & MCP Server:** cập nhật tức thì giữa nhiều tab/thiết bị không cần daemon WebSocket (Store cục bộ + `BroadcastChannel` + `sync_stamps`), cùng endpoint `/mcp` chuẩn Model Context Protocol (OAuth 2.0, **47 tool** và **4 prompt**) cho trợ lý AI.

---

## Mục lục

1. [Thông tin nhóm](#1-thông-tin-nhóm)
2. [Liên kết sản phẩm và bàn giao](#2-liên-kết-sản-phẩm-và-bàn-giao)
3. [Bộ công nghệ sử dụng](#3-bộ-công-nghệ-sử-dụng)
4. [Quy mô và trạng thái hiện tại](#4-quy-mô-và-trạng-thái-hiện-tại)
5. [Yêu cầu môi trường](#5-yêu-cầu-môi-trường)
6. [Cài đặt và chạy](#6-cài-đặt-và-chạy)
7. [Cấu hình môi trường](#7-cấu-hình-môi-trường)
8. [Cơ sở dữ liệu](#8-cơ-sở-dữ-liệu)
9. [Tài khoản demo](#9-tài-khoản-demo)
10. [Cấu trúc project và 16 phân hệ](#10-cấu-trúc-project-và-16-phân-hệ)
11. [Vai trò và phân quyền](#11-vai-trò-và-phân-quyền)
12. [Kiểm thử và đảm bảo chất lượng](#12-kiểm-thử-và-đảm-bảo-chất-lượng)
13. [Bảo mật](#13-bảo-mật)
14. [Quy trình Git](#14-quy-trình-git)
15. [Tài liệu và sản phẩm bàn giao](#15-tài-liệu-và-sản-phẩm-bàn-giao)
16. [AI Development Log và nguồn thư viện](#16-ai-development-log-và-nguồn-thư-viện)

---

## 1. Thông tin nhóm

| Mục | Thông tin |
| --- | --- |
| **Tên nhóm** | **Lục Vương** |
| **Lớp học phần** | `IS207.R11` — Phát triển ứng dụng Web |
| **Giảng viên hướng dẫn** | **ThS. Tạ Việt Phương** |
| **Thời gian thực hiện** | `05/10/2026 – 18/12/2026` *(Báo cáo cuối kỳ: `07/12/2026`; Hạn nộp toàn bộ sản phẩm: `18/12/2026`)* |

| STT | Họ và tên | MSSV | GitHub | Vai trò / Phân công chính | Tỷ trọng | Hoàn thành |
| :-: | --- | :-: | --- | --- | :-: | :-: |
| 1 | Phan Ngọc Đức Huy | `24520695` | `JohnnyPhan1712` | Nhóm trưởng · Điều phối kiến trúc, tích hợp, CI/CD, triển khai online & báo cáo | **22%** | 100% |
| 2 | Trần Minh Chiến | `24520219` | `tranminhchien206-dot` | Phân hệ Dự án, Thành viên, Tổ chức việc (View, Field, Gantt, Workload) & Trao đổi | **18%** | 100% |
| 3 | Nguyễn Thế Anh | `24520117` | `harry-28-nguyen` | Phân hệ Tài liệu & Page, Cuộc họp AI, Thông báo & Tích hợp Email | **18%** | 100% |
| 4 | Đỗ Hữu Phát | `24521290` | `huuphat070606` | Thiết kế CSDL 39 bảng, Model/Migration, khung giao diện dùng chung & lõi hệ thống | **15%** | 100% |
| 5 | Dương Đăng Khang | `24520731` | `KhangdaVinci` | Phân hệ Lập kế hoạch (Planner, Schedule), Đồng bộ lịch ngoài & Thời gian/Chi phí | **15%** | 100% |
| 6 | Lê Anh Quân | `24521430` | `LAQ2006` | Phân hệ Tài khoản, Công việc, Lịch sử/Audit Trail, Quản trị & Kiểm thử | **12%** | 100% |

---

## 2. Liên kết sản phẩm và bàn giao

| Hạng mục | Liên kết / Thông tin |
| --- | --- |
| **URL triển khai trực tuyến** | https://kairo-mail.tech *(kiểm tra sức khỏe dịch vụ: https://kairo-mail.tech/up)* |
| **Project Hub (Kairo)** | https://kairo-mail.tech/projects/21 *(Project Charter ghim mặc định, phân công, 23 đầu việc / 5 Sprint / 4 Milestone, kiến trúc & bàn giao)* |
| **Tài khoản demo Giảng viên** | `gv.demo@kairo-mail.tech` / `KairoDemo@2026` *(đã gắn sẵn quyền `Commenter` vào Project Hub; xem thêm Mục 9)* |
| **Thư mục Google Drive bàn giao** | https://drive.google.com/drive/folders/1l08Q_Cl5eivPbFefrzEm6cJbb9WoYx6p?usp=sharing *(chứa mã nguồn, SQL dump, video demo, ảnh sơ đồ gốc độ phân giải cao và minh chứng kiểm thử; Courses nhận Báo cáo Word & Slide)* |
| **Báo cáo đồ án (Word)** | [`docs/bao-cao/IS207.R11_LucVuong.docx`](docs/bao-cao/IS207.R11_LucVuong.docx) |
| **Kho mã nguồn (GitHub)** | https://github.com/JohnnyPhan1712/task-management-website *(repo nhóm)* · https://github.com/JohnnyPhan1712/kairo-solo *(bản phát triển độc lập)* |

---

## 3. Bộ công nghệ sử dụng

| Thành phần | Công nghệ & Phiên bản | Vai trò trong hệ thống |
| --- | --- | --- |
| **Backend** | PHP 8.3+ *(vận hành trên 8.4)*, Laravel 13 (`laravel/framework ^13.0`) | Kiến trúc MVC phân tầng (Controller → Service → Model), Policy, Middleware, Form Request, Queue, Scheduler |
| **Cơ sở dữ liệu** | MySQL 8.0 / 8.4, Eloquent ORM | **39 bảng nghiệp vụ** qua **78 migration**, ràng buộc `CHECK`, cột sinh `owner_flag`, khóa duy nhất kép, truy vấn tham số hóa |
| **Xác thực & OAuth 2.0** | Laravel Breeze (Blade), Laravel Passport 13.12 (`laravel/passport`) | Phiên đăng nhập Web (bcrypt + CSRF, tự đăng ký `REGISTRATION=true` mặc định); OAuth 2.0 + dynamic client registration cho MCP |
| **Giao diện (Frontend)** | Blade, Tailwind CSS 4.3 (`@tailwindcss/vite`, `@tailwindcss/forms`), Alpine.js 3.4, Font **Atkinson Hyperlegible Next** | Giao diện responsive Desktop/Mobile, hỗ trợ Light/Dark/System, trạng thái cục bộ phản hồi tức thì |
| **Lưới giờ kéo thả** | FullCalendar 6.1 (`core`, `timegrid`, `daygrid`, `interaction`) | Lưới lập lịch theo khung giờ 24h (Day/Week/Month, bước 15 phút), chỉ nạp tại trang Schedule |
| **Soạn thảo & Toán học** | Tiptap 3.32 (ProseMirror), `marked` 18.2, `highlight.js` 11.12, **KaTeX 0.18** | Trình soạn thảo Page/mô tả/bình luận dạng JSON, dán/nhập Markdown GFM, Callout, bảng đổi cỡ/kéo thả/màu nền, bố cục 2–3 cột, công thức LaTeX (nạp lười) |
| **Lịch `.ics` & Google APIs** | `sabre/vobject` 4.5, Google Calendar API, Google Meet API, Google Drive Picker | Phân tích & mở rộng lịch lặp RFC 5545, xuất iCal kế hoạch (`/ical/{user}/{token}.ics`), đồng bộ Google Calendar 2 chiều, nhập bản chép lời Meet, gắn link Drive |
| **Email 2 chiều & DKIM** | Mailgun (SMTP + Inbound MIME), `zbateson/mail-mime-parser` 4.0, `App\Support\MailAuth` | Gửi thông báo/lời mời/nhắc hạn; nhận email thành việc qua webhook HMAC-SHA256 kèm tự kiểm chữ ký DKIM (RFC 6376) |
| **AI Cuộc họp** | Gemini API (`GEMINI_API_KEY`, hỗ trợ danh sách model dự phòng) | Chép lời bản ghi âm WebM phân đoạn, sinh biên bản họp (JSON `responseSchema`) và tối đa 30 gợi ý việc qua hàng đợi nền |
| **MCP Server** | `laravel/mcp` 1.3 (`KairoServer`) | Endpoint `/mcp` cung cấp **47 tool** và **4 prompt** cho trợ lý AI qua OAuth 2.0 |
| **Build & Toolchain** | Vite 7.0, Node.js 20.19+ / npm, Composer 2.x | Biên dịch tài sản frontend *(Node.js chỉ phục vụ toolchain frontend & E2E, không thay thế backend PHP)* |
| **Kiểm thử & Chất lượng** | PHPUnit 12.5, Playwright 1.63, `@axe-core/playwright` 4.14, Larastan 3.15 (mức 5), Laravel Pint 1.27 | Kiểm thử tự động backend/JS, kiểm thử E2E trình duyệt + WCAG A/AA, phân tích tĩnh và định dạng mã |
| **Triển khai trực tuyến** | Azure VM (`Ubuntu 24.04 LTS`), Nginx, PHP 8.4-FPM, systemd, Let's Encrypt HTTPS, cron `mysqldump` | Vận hành thực tế tại `https://kairo-mail.tech`, queue worker `kairo-queue.service` và sao lưu CSDL hằng ngày |

---

## 4. Quy mô và trạng thái hiện tại

Số liệu đo trực tiếp trên mã nguồn và kết quả kiểm định:

| Hạng mục | Trạng thái / Số liệu thực tế |
| --- | --- |
| **Phân hệ & Đặc tả** | **16 phân hệ nghiệp vụ** (chia 5 nhóm A–E), **75 Use Case**, **115 quy tắc nghiệp vụ (BR)**, **12 yêu cầu phi chức năng (NFR)** |
| **Cơ sở dữ liệu** | **39 bảng nghiệp vụ**, **78 tệp migration**, seeder & factory đầy đủ |
| **Kiến trúc máy chủ (`app/`, `routes/`)** | **232 route** (15 tệp module + auth + `routes/ai.php`), **46 Controller**, **47 Service**, **35 Model**, **13 Policy**, **5 Middleware**, **4 FormRequest**, **2 Job**, **7 lệnh Scheduler** |
| **Tích hợp AI & Đồng bộ** | **47 tool MCP** + **4 prompt** (`/mcp`, OAuth 2.0); **Đồng bộ trực tiếp 3 tầng** (Zero-Config Live Sync qua `sync_stamps`); Cuộc họp AI (Gemini) |
| **Kiểm thử tự động & Chất lượng** | **889 PHPUnit test** (7.122 assertions, gồm `JsChecksTest`), **49 kịch bản Playwright E2E** (Desktop & Mobile 375px, **0 lỗi axe WCAG A/AA**), **Larastan mức 5** (222/222 file, 0 lỗi), **Laravel Pint** (0 lỗi) |
| **Bản triển khai & Project Hub** | Hoạt động trực tuyến tại https://kairo-mail.tech; Project Hub tại https://kairo-mail.tech/projects/21 |
| **Trang lỗi riêng** | Đầy đủ trang 403, 404, 419, 500, 503 (`resources/views/errors/`) |
| **Báo cáo đồ án** | Hoàn thiện bản Word theo template UIT tại [`docs/bao-cao/IS207.R11_LucVuong.docx`](docs/bao-cao/IS207.R11_LucVuong.docx) |

---

## 5. Yêu cầu môi trường

- **PHP 8.3+** (khuyến nghị **8.4**) với các extension: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `curl`, `gd`, `sodium`, `zip`, `bcmath`, `intl` *(extension `gd` cần cho kiểm thử tài liệu và xử lý ảnh của MCP `read_link`; `sodium` cần cho Laravel Passport)*.
- **Composer 2.x**
- **Node.js 20.19+** (khuyến nghị **22 LTS**) và **npm**
- **MySQL 8.0 / 8.4**

---

## 6. Cài đặt và chạy

### 6.1. Môi trường phát triển cục bộ (Local Development)

1. **Sao chép mã nguồn và tạo tệp cấu hình `.env`:**

   ```bash
   cp .env.example .env
   ```

   Mở `.env`, đặt `APP_URL=http://127.0.0.1:8001` và điền thông tin kết nối MySQL (`DB_DATABASE=kairo_solo`, tài khoản riêng `DB_USERNAME=kairo_solo`, `DB_PASSWORD=...` — không dùng `root`).

2. **Tạo cơ sở dữ liệu (`kairo_solo` và `kairo_solo_test` cho PHPUnit) và tài khoản MySQL:**

   - Trên **Windows (PowerShell)** — script tự đọc `.env`, hỏi mật khẩu `root` một lần (không lưu lại) và chạy lại nhiều lần vẫn an toàn:

     ```powershell
     powershell -ExecutionPolicy Bypass -File database\setup-mysql.ps1
     ```

   - Trên **macOS / Linux**, tạo thủ công bằng MySQL CLI:

     ```sql
     CREATE DATABASE IF NOT EXISTS kairo_solo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     CREATE DATABASE IF NOT EXISTS kairo_solo_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     CREATE USER IF NOT EXISTS 'kairo_solo'@'localhost' IDENTIFIED BY '<mat-khau>';
     GRANT ALL PRIVILEGES ON kairo_solo.* TO 'kairo_solo'@'localhost';
     GRANT ALL PRIVILEGES ON kairo_solo_test.* TO 'kairo_solo'@'localhost';
     FLUSH PRIVILEGES;
     ```

3. **Cài đặt gói phụ thuộc, sinh `APP_KEY`, chạy migration và biên dịch tài sản frontend:**

   ```bash
   composer run setup
   ```

4. **Sinh cặp khóa OAuth 2.0 cho MCP Server** *(tạo `storage/oauth-private.key` và `storage/oauth-public.key`, đã nằm trong `.gitignore`)*:

   ```bash
   php artisan passport:keys
   ```

5. **Nạp dữ liệu mẫu cho môi trường local** *(chỉ dùng cho máy dev/demo cục bộ)*:

   ```bash
   php artisan db:seed
   ```

6. **Khởi chạy máy chủ phát triển** *(chạy đồng thời PHP server cổng `8001`, queue listener, log `pail` và Vite)*:

   ```bash
   composer run dev
   ```

   Mở trình duyệt tại **http://127.0.0.1:8001** — đường dẫn gốc `/` tự chuyển tới `/my-tasks` (khách chưa đăng nhập sẽ được chuyển tới `/login`).

### 6.2. Lưu ý triển khai môi trường thực tế (Production)

- Mẫu biến môi trường, cấu hình Nginx và script triển khai đặt sẵn trong thư mục [`deploy/`](deploy/) (`env.production.example`, `nginx-kairo.conf`, `deploy.sh`).
- Khi triển khai thực tế: đặt `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`; kích hoạt dịch vụ nền `php artisan queue:work` và lịch cron `* * * * * cd <dir> && php artisan schedule:run >> /dev/null 2>&1`.
- **Không chạy `php artisan db:seed` trên production** (vì seeder tạo các tài khoản mẫu có mật khẩu công khai). Chỉ chạy `php artisan passport:keys` đúng một lần khi cài đặt lần đầu (`chmod 600 storage/oauth-*.key`).

---

## 7. Cấu hình môi trường

Sao chép `.env.example` thành `.env` rồi điều chỉnh theo môi trường. **Tuyệt đối không commit `.env`**, khóa OAuth (`storage/oauth-*.key`) hay bất kỳ khóa bí mật nào vào Git.

| Nhóm / Biến | Ý nghĩa | Giá trị mẫu / Ghi chú |
| --- | --- | --- |
| `APP_NAME`, `APP_URL`, `APP_DEBUG` | Tên ứng dụng, URL gốc, chế độ debug | `Kairo`, `http://127.0.0.1:8001` *(local)* / `https://kairo-mail.tech` *(prod)*, `false` khi triển khai |
| `REGISTRATION` | Bật/tắt tự đăng ký tài khoản (`/register`) | `true` *(mặc định bật)*; đặt `false` nếu chỉ vận hành nội bộ |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Kết nối MySQL 8 | `mysql`, `127.0.0.1`, `3306`, `kairo_solo` *(xem Mục 8)* |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Trình điều khiển phiên, cache và hàng đợi | Local: `file` / `file` / `sync`; Production: `database` / `database` / `database` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_*` | Gửi email (thông báo, lời mời, đặt lại mật khẩu, nhắc việc) | Local: `log`; Production: SMTP Mailgun (`smtp.mailgun.org`, cổng `587`) |
| `INBOUND_EMAIL_DOMAIN`, `INBOUND_EMAIL_SHARED`, `MAILGUN_WEBHOOK_SIGNING_KEY` | Nhận email thành việc (`UC13.08`) | Tên miền nhận thư, bí danh địa chỉ chung (`x`) và khóa ký webhook Mailgun *(thiếu khóa ký, webhook từ chối mọi yêu cầu)* |
| `GEMINI_API_KEY`, `GEMINI_MODEL` | Chép lời và tóm tắt cuộc họp AI (`UC11.01`–`UC11.08`) | Khóa từ Google AI Studio; danh sách model dự phòng cách nhau bằng dấu phẩy |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | OAuth 2.0 cho Google Calendar 2 chiều và Google Meet | Lấy từ Google Cloud Console *(redirect URI: `<APP_URL>/google/callback`)* |
| `GOOGLE_API_KEY`, `GOOGLE_APP_ID` | Gắn tệp bằng Google Drive Picker | API key giới hạn HTTP referrer và Project Number từ Google Cloud *(tùy chọn)* |

---

## 8. Cơ sở dữ liệu

- Hệ thống gồm **39 bảng nghiệp vụ** quản lý qua **78 tệp migration** cộng thêm tại `database/migrations/` (nhóm Tài khoản & Cài đặt, Dự án & Thành viên, Công việc & Tổ chức việc, Lập kế hoạch & Thời gian/Chi phí, Trao đổi & Tài liệu/Page + `page_versions`, Cuộc họp AI, Tích hợp Lịch/Email/Google, OAuth Passport, Thông báo & `sync_stamps`, Audit Trail).
- **Ràng buộc toàn vẹn ở mức CSDL:**
  - Cột sinh `project_members.owner_flag` kết hợp chỉ mục duy nhất `(project_id, owner_flag)` bảo đảm mỗi dự án chỉ có đúng một Chủ dự án.
  - Ràng buộc `CHECK` chặn khoảng thời gian âm, ngày bắt đầu sau hạn chót hoặc ngưỡng ngân sách không hợp lệ.
  - Khóa duy nhất kép chống dữ liệu trùng (idempotent) cho `calendar_events`, `inbound_emails`, `reminder_logs`, `timesheet_submissions`, `meetings`, `project_meetings`, `status_drafts`.
  - Cột thực `DOUBLE` (`position`, `my_position`) chèn thứ tự tùy chỉnh bằng trung bình cộng không cần cập nhật lại toàn bảng; `due_at` lưu UTC (giây `59` đánh dấu hạn chỉ có ngày).
- **Khởi tạo lại bảng và dữ liệu mẫu ở môi trường local:**

  ```bash
  php artisan migrate:fresh --seed
  ```

- **Tài nguyên CSDL đi kèm:**
  - Migration: `database/migrations/` · Seeder: `database/seeders/` · Factory: `database/factories/`
  - Sơ đồ ERD Crow's Foot 39 bảng: [`docs/bao-cao/tai-nguyen/erd/kairo-erd-crows-foot.png`](docs/bao-cao/tai-nguyen/erd/kairo-erd-crows-foot.png)
  - Tệp SQL dump bàn giao và ảnh ERD gốc độ phân giải cao: lưu trong thư mục Google Drive bàn giao (Mục 2).

---

## 9. Tài khoản demo

### 9.1. Bản triển khai trực tuyến (`https://kairo-mail.tech`) và Project Hub

- **Tài khoản demo dành cho Giảng viên** *(đã gắn sẵn quyền `Commenter` vào Project Hub tại https://kairo-mail.tech/projects/21)*:

  | Vai trò | Email | Mật khẩu | Ghi chú |
  | --- | --- | --- | --- |
  | Giảng viên chấm bài (`Commenter`) | `gv.demo@kairo-mail.tech` | `KairoDemo@2026` | Xem toàn bộ Project Hub, 4 trang tài liệu, 23 công việc/5 Sprint/4 Milestone, biểu đồ và bình luận |

- Ngoài ra, hệ thống bật sẵn **tự đăng ký (`REGISTRATION=true`)** tại `https://kairo-mail.tech/register` để Giảng viên có thể tạo tài khoản cá nhân mới và kiểm thử toàn bộ luồng tạo dự án, xếp lịch, ghi giờ hoặc kết nối MCP. *(Bản online không nạp `DatabaseSeeder` demo.)*

### 9.2. Môi trường phát triển cục bộ (`php artisan db:seed`)

> Dữ liệu bên dưới là dữ liệu **giả lập**, chỉ dùng cho môi trường local/demo.

| Vai trò | Email | Mật khẩu |
| --- | --- | --- |
| Quản trị viên (`admin`) | `admin@kairo.test` | `password` |
| Chủ dự án (`owner`) | `owner@kairo.test` | `password` |
| Biên tập viên (`editor`) | `editor@kairo.test` | `password` |
| Người xem (`viewer`) | `viewer@kairo.test` | `password` |

`DatabaseSeeder` khởi tạo kèm dự án mẫu **IS207 Course project** (từ mẫu dự án *Course project*, có các field `Effort`, `Category`, việc con, mốc, phụ thuộc, bình luận @mention, message), việc cá nhân (kể cả việc từ Email-to-Task), các khối giờ hôm nay, nguồn lịch `.ics` mẫu (có hai hạn Moodle trùng 00:00 và sự kiện Google Meet) cùng một biên bản họp AI mẫu kèm gợi ý công việc.

---

## 10. Cấu trúc project và 16 phân hệ

### 10.1. Cấu trúc thư mục

```text
app/
├── Console/Commands/        # Lệnh Artisan (SendNotifications, ImportMeetTranscripts;
│                            # 5 lệnh định kỳ khác khai báo trong routes/console.php)
├── Http/
│   ├── Controllers/         # 46 Controller (Auth/*, Admin/*, OAuthRegisterController, ...)
│   ├── Middleware/          # 5 Middleware (EnsureAccountActive, EnsureUserIsAdmin,
│   │                        # NoStoreHtml, SettingsPage, SetLocale)
│   └── Requests/            # 4 FormRequest (Login, ProfileUpdate, ScheduleUpdate, Task)
├── Jobs/                    # 2 Job nền: ProcessMeeting, PushGoogleCalendar
├── Mail/                    # Lớp gửi email (lời mời, xác minh email phụ, nhắc việc, unblocked)
├── Mcp/
│   ├── Servers/             # KairoServer (đăng ký 47 tool, 4 prompt chuẩn MCP)
│   ├── Tools/               # KairoTool + 47 tool đọc/ghi
│   └── Prompts/             # 4 prompt: PlanMyDay, WeeklyReview, ProjectReport, MeetingToTasks
├── Models/                  # 35 Eloquent Model ánh xạ 39 bảng nghiệp vụ (+ bảng trung gian)
│   └── Concerns/            # Auditable (trait ghi audit trail, cascade & gộp 5 phút)
├── Policies/                # 13 Laravel Policy kiểm quyền phía máy chủ
├── Services/                # 47 Service tập trung toàn bộ quy tắc nghiệp vụ
└── Support/                 # Tiện ích: Embed, Html, MailAuth (DKIM), PageMarkdown, People, TaskDates, TimeZones
database/
├── migrations/              # 78 migration cộng thêm cho 39 bảng nghiệp vụ
├── seeders/, factories/     # Dữ liệu mẫu và factory kiểm thử
└── setup-mysql.ps1          # Script PowerShell khởi tạo DB local & DB test
deploy/                      # env.production.example, nginx-kairo.conf, deploy.sh
resources/
├── css/app.css              # Tailwind CSS 4 + biến màu Light/Dark, font Atkinson Hyperlegible Next
├── views/                   # Blade theo phân hệ, components/ (app-shell, detail-panel...), shared/
└── js/                      # kairo.js, tasks/ (16 mô-đun), modules/ (22 tệp), planner.js, editor.js
routes/
├── web.php, auth.php        # Chuyển hướng `/` -> `/my-tasks`, xác thực Breeze
├── ai.php                   # POST /oauth/register và Mcp::web('/mcp', KairoServer::class)
├── console.php              # Lập lịch 7 lệnh Scheduler
└── modules/                 # 15 tệp route chia theo phân hệ nghiệp vụ
tests/
├── Unit/                    # Unit test (MailAuthTest, PageMarkdownTest, NghiepVuNumberingTest...)
├── Feature/                 # Bộ Feature test PHPUnit trên MySQL kairo_solo_test (tổng 889 test)
└── e2e/                     # Bộ kiểm thử Playwright E2E (49 kịch bản) + axe WCAG A/AA
```

### 10.2. Ánh xạ 16 phân hệ nghiệp vụ (5 nhóm A–E)

| Nhóm | # | Phân hệ | Tệp route | Use Case | Thành phần máy chủ tiêu biểu |
| --- | :-: | --- | --- | --- | --- |
| **A. Nền tảng** | 01 | Tài khoản | `auth.php`, `account.php` | `UC01.01`–`UC01.03` | `ProfileController`, `UserEmailController`, `ConnectedAppController`, `EnsureAccountActive` |
| **B. Lõi quản lý việc** | 02 | Công việc | `tasks.php` | `UC02.01`–`UC02.08` | `TaskController`, `TaskDependencyController`, `TaskCollaboratorController`, `TaskService`, `TaskPresenter`, `CollaboratorService` |
| | 03 | Dự án | `projects.php` | `UC03.01`–`UC03.07` | `ProjectController`, `ProjectMemberController`, `InvitationController`, `StatusUpdateController`, `StatusDraftController`, `TemplateController`, `ProjectService`, `MembershipService` |
| | 04 | Tổ chức việc | `organize.php`, `search.php` | `UC04.01`–`UC04.06` | `MyTasksController`, `ViewController`, `FieldController`, `SearchController`, `MyTasksService`, `ViewService`, `FieldService` |
| **C. Kế hoạch & theo dõi** | 05 | Tiến độ & Nguồn lực | `projects.php` | `UC05.01` | `BaselineService`, `WorkloadService`, `view-timeline.js`, `view-workload.js` |
| | 06 | Lập kế hoạch | `planner.php` | `UC06.01`–`UC06.04` | `PlannerController`, `TimeBlockController`, `PlannerService`, `DayReviewService`, `TimeBlockPolicy` |
| | 07 | Thời gian & Chi phí | `time.php` | `UC07.01`–`UC07.04` | `TimeEntryController`, `TimerController`, `BudgetController`, `TimesheetController`, `TimeEntryService`, `TimerService`, `BudgetService`, `TimesheetService` |
| | 08 | Báo cáo & Đóng góp | `organize.php`, `projects.php` | `UC08.01`–`UC08.02` | `MyTasksService::dashboard`, `ProjectController@exportContribution`, `view-dashboard.js` |
| **D. Cộng tác** | 09 | Trao đổi | `projects.php` | `UC09.01`–`UC09.02` | `CommentController`, `MessageController`, `CommentService`, `MentionService` |
| | 10 | Tài liệu & Page | `documents.php` | `UC10.01`–`UC10.02` | `DocumentController`, `McpUploadController`, `DocumentService`, `PageVersion`, `PagePolicy`, `AttachmentPolicy`, `App\Support\Embed` |
| | 11 | Cuộc họp AI | `meetings.php` | `UC11.01`–`UC11.08` | `MeetingController`, `MeetingRecordingController`, `MeetingScheduleController`, `MeetingService`, `GeminiService`, `ProcessMeeting` |
| | 12 | Thông báo & Inbox | `notifications.php`, `tasks.php` | `UC12.01`–`UC12.03` | `NotificationController`, `InboxController`, `InboxService`, `ReminderService`, `DigestService`, `SyncService`, `SendNotifications` |
| **E. Mở rộng & vận hành** | 13 | Tích hợp & Nhập/Xuất | `calendars.php`, `google.php`, `email.php`, `planner.php` | `UC13.01`–`UC13.12` | `CalendarSourceController`, `GoogleController`, `InboundEmailController`, `PlanFeedController`, `IcsSyncService`, `GoogleCalendarService`, `PushGoogleCalendar`, `EmailToTaskService`, `CsvService`, `MailAuth` |
| | 14 | MCP Server | `routes/ai.php` | `UC14.01`–`UC14.07` | `OAuthRegisterController`, `KairoServer`, 47 Tool (`App\Mcp\Tools\*`), 4 Prompt (`App\Mcp\Prompts\*`), `PageMarkdown` |
| | 15 | Lịch sử & Khôi phục | `history.php` | `UC15.01`–`UC15.04` | `AuditController`, `AuditService`, trait `Auditable`, `AuditLog` |
| | 16 | Quản trị | `admin.php` | `UC16.01`–`UC16.02` | `Admin\UserController`, `Admin\AuditLogController`, `AdminUserService`, `EnsureUserIsAdmin` |

### 10.3. Luồng xử lý một HTTP request tiêu biểu (`POST /time-blocks`, `UC06.02`)

```text
POST /time-blocks  { task_id, start, end } + CSRF token
  → routes/modules/planner.php        khớp route, đi qua middleware auth, EnsureAccountActive, NoStoreHtml, CSRF
  → TimeBlockController@store         validate đầu vào, kiểm quyền qua TaskPolicy / TimeBlockPolicy
  → PlannerService::createBlock()     kiểm việc todo, không phải mốc, bước 15 phút, chặn vượt hạn, phát hiện overlap, xóa planned_on
  → Model TimeBlock                   lưu vào bảng time_blocks bằng truy vấn tham số hóa Eloquent
  → JSON 201 Created + warnings[]     resources/js/modules/planner.js cập nhật lưới FullCalendar & bỏ việc khỏi khay Unscheduled
```

---

## 11. Vai trò và phân quyền

Mọi kiểm tra quyền được thực thi hoàn toàn phía máy chủ bằng **13 Laravel Policy** (`Task`, `Project`, `Field`, `Page`, `Attachment`, `Comment`, `Message`, `TimeBlock`, `TimeEntry`, `CalendarSource`, `Meeting`, `StatusUpdate`, `StatusDraft`) và **5 Middleware** (`EnsureAccountActive`, `EnsureUserIsAdmin`, `NoStoreHtml`, `SettingsPage`, `SetLocale`), không phụ thuộc vào ẩn/hiện giao diện.

| Vai trò | Phạm vi quyền chính |
| --- | --- |
| **Người dùng (User)** | Toàn quyền quản lý việc cá nhân (`Only me`), Inbox, Planner, Schedule, Timer/Timesheets, nguồn lịch `.ics`/Google, địa chỉ email nhận việc và ứng dụng MCP của chính mình |
| **Chủ dự án (`Owner`)** | Toàn quyền trong dự án: cấu hình, lưu trữ/xóa dự án, mời và phân quyền thành viên, chuyển quyền Owner, thiết lập Field access, xem & quản lý Budget/đơn giá, khôi phục mục người khác xóa từ Activity; mỗi dự án có duy nhất một Owner |
| **Biên tập (`Editor`)** | Tạo, sửa, giao, hoàn thành, xóa việc; quản lý section/field/view/tài liệu/page/message/cuộc họp; Import CSV; ghi giờ & hoàn tác thao tác của mình |
| **Bình luận (`Commenter`)** | Xem toàn bộ dự án, lọc/sắp xếp tạm cho riêng mình, xuất minh chứng đóng góp và CSV; bình luận việc/page, trả lời message, sửa/xóa bình luận của chính mình; không sửa công việc, không được giao việc |
| **Chỉ xem (`Viewer`)** | Chỉ đọc dự án, góc nhìn, History, Activity, bảng Contribution; xuất CSV và minh chứng đóng góp |
| **Quản trị viên (`Admin`)** | Khóa/mở khóa tài khoản, chỉ định người duyệt Timesheet, chuyển chủ dự án khi khóa tài khoản và xem nhật ký thao tác ở mức **siêu dữ liệu** — **tuyệt đối không đọc nội dung công việc hay `old_values`/`new_values` của người khác** |

---

## 12. Kiểm thử và đảm bảo chất lượng

### 12.1. Lệnh chạy kiểm thử

```bash
# 1. Bộ kiểm thử PHPUnit (chạy trên MySQL kairo_solo_test; gồm JsChecksTest chạy *.check.mjs)
composer test

# 2. Kiểm tra định dạng mã PHP theo chuẩn Laravel Pint
./vendor/bin/pint --test

# 3. Phân tích tĩnh PHP với Larastan (mức 5)
./vendor/bin/phpstan analyse --memory-limit=1G

# 4. Biên dịch tài sản và chạy bộ Playwright E2E + kiểm tra truy cập axe WCAG A/AA
#    (E2E dùng DB riêng kairo_solo_e2e và tự khởi động server trên cổng 8010)
npm run build
npm run e2e
```

### 12.2. Kết quả kiểm định

| Hạng mục kiểm thử | Công cụ / Phạm vi | Kết quả thực tế |
| --- | --- | --- |
| **Unit & Feature test Backend + JS logic** | PHPUnit 12.5 (`tests/Unit/`, `tests/Feature/`, `JsChecksTest`) | **889 passed** (**7.122 assertions**), 0 failed |
| **Kiểm thử phân quyền & đối nghịch** | `RouteAccessTest`, `BudgetTest`, `Mcp/*Test`, Policy theo 16 phân hệ | Đạt toàn bộ, không rò rỉ IDOR / Budget / nội dung Admin |
| **Kiểm thử E2E & Responsive** | Playwright 1.63 (`tests/e2e/` — Desktop 1280×800 & Mobile 375×812) | **49 passed**, 0 failed; không tràn ngang trên 375px |
| **Kiểm thử truy cập (Accessibility)** | `@axe-core/playwright` chuẩn **WCAG A/AA** (`smoke.spec.js`) | **0 lỗi** (baseline rỗng) |
| **Phân tích tĩnh & Định dạng mã** | Larastan 3.15 (mức 5) · Laravel Pint 1.27 | **222/222 file, 0 lỗi** · Pint **0 lỗi** |
| **Tích hợp liên tục (CI)** | GitHub Actions (`.github/workflows/ci.yml`: Pint, Larastan, PHPUnit, Build, E2E, `composer audit`, `npm audit`) | Tự động kiểm định trên mỗi lần push `main` & Pull Request |

---

## 13. Bảo mật

| Nhóm kiểm soát | Cách triển khai thực tế |
| --- | --- |
| **Xác thực & Phiên** | Mật khẩu băm `bcrypt` (12 vòng) qua Laravel Breeze; giới hạn 5 lần đăng nhập sai/IP+email; hủy phiên và cấp lại CSRF token khi đăng xuất; middleware `EnsureAccountActive` đăng xuất ngay khi tài khoản bị khóa |
| **Phân quyền phía máy chủ** | 13 Laravel Policy + 5 Middleware kiểm tra trên mọi route web và 47 tool MCP; chặn rò rỉ dữ liệu Budget và nội dung việc khỏi Admin |
| **Chống SQL Injection & XSS** | Truy vấn tham số hóa qua Eloquent/Query Builder; Blade `{{ }}` escape mặc định; mô tả việc và bình luận HTML lọc whitelist ở máy chủ qua `App\Support\Html` trước khi lưu |
| **CSRF & Chống rò rỉ Cache** | Middleware CSRF mặc định cho mọi thao tác ghi; middleware `NoStoreHtml` gắn `Cache-Control: no-store, private` kèm `Vary: Accept` cho cả HTML và JSON thuộc nhóm `web` |
| **Kiểm tra tệp tải lên & Tải xuống** | Giới hạn 100 MB, kiểm tra MIME thực tế bằng `finfo` (`DocumentService::BLOCKED_MIME` chặn SVG, HTML, script, tệp thực thi); lưu ngoài `public/`; tải xuống qua controller kèm `X-Content-Type-Options: nosniff` và `Content-Security-Policy: sandbox` |
| **Chống SSRF (Nguồn lịch `.ics`)** | Chỉ chấp nhận `http`/`https`, phân giải DNS IPv4 chặn dải nội bộ/loopback, ghim IP qua `CURLOPT_RESOLVE`, giới hạn tối đa 3 chuyển hướng, 5 MB và timeout ~10 giây |
| **Email-to-Task xác thực DKIM** | Webhook Mailgun kiểm chữ ký HMAC-SHA256, chống phát lại (`timestamp` ≤ 300s + `token` dùng một lần trong Cache) và tự kiểm chữ ký số DKIM RSA-SHA256 (`App\Support\MailAuth`, khóa ≥ 1024 bit qua DNS, RFC 6376) |
| **MCP Server OAuth 2.0** | Laravel Passport (`auth:api`, scope `mcp:use`), danh sách trắng redirect URI, giới hạn 120 lượt/phút (`throttle:mcp`), xác nhận 2 bước với `confirm_token` một lần cho thao tác dự án nhạy cảm |
| **Toàn vẹn đồng thời & Audit Trail** | Khóa phiên bản lạc quan (`version` trả HTTP 409) cho View & Page kết hợp heartbeat chỉnh sửa 60s; bắt buộc xóa trong `AuditService::batch()`; Undo + Trash 30 ngày |
| **Xử lý lỗi & Quản lý bí mật** | `APP_DEBUG=false` khi triển khai, trang lỗi riêng 403/404/419/500/503; mã hóa link `.ics`, token Google và token iCal trong CSDL; `.env` và `storage/oauth-*.key` không đưa vào Git |

---

## 14. Quy trình Git

- **Chiến lược nhánh:** nhánh chính `main` luôn ở trạng thái sẵn sàng triển khai; mọi tính năng mới, sửa lỗi hoặc cập nhật tài liệu lớn tách nhánh riêng theo tiền tố `feat/<tên>`, `fix/<tên>`, `docs/<tên>`.
- **Commit và trách nhiệm cá nhân:** mỗi thành viên sử dụng tài khoản GitHub cá nhân; commit theo từng đơn vị công việc rõ ràng, kèm mã UC khi liên quan.
- **Kiểm định trước khi gộp `main`:** chạy Laravel Pint, Larastan mức 5, PHPUnit, Playwright E2E và rà soát qua Pull Request; GitHub Actions CI (`.github/workflows/ci.yml`) tự động chạy lại toàn bộ bước kiểm tra.
- **An toàn kho mã:** không đưa `.env`, khóa bí mật, khóa OAuth Passport hay dữ liệu thật vào commit.

---

## 15. Tài liệu và sản phẩm bàn giao

| Tài liệu / Sản phẩm | Vị trí / Liên kết |
| --- | --- |
| **Báo cáo đồ án hoàn chỉnh (Word)** | [`docs/bao-cao/IS207.R11_LucVuong.docx`](docs/bao-cao/IS207.R11_LucVuong.docx) |
| **Bản nguồn Markdown 6 chương & kho sơ đồ** | [`docs/bao-cao/`](docs/bao-cao/) |
| **Định hướng sản phẩm** | [`PRODUCT.md`](PRODUCT.md) |
| **Cấu hình triển khai mẫu** | [`deploy/`](deploy/) (`env.production.example`, `nginx-kairo.conf`, `deploy.sh`) |
| **Project Hub trực tuyến** | https://kairo-mail.tech/projects/21 |
| **Google Drive tổng hợp bàn giao** | https://drive.google.com/drive/folders/1l08Q_Cl5eivPbFefrzEm6cJbb9WoYx6p?usp=sharing |

---

## 16. AI Development Log và nguồn thư viện

### 16.1. Nhật ký sử dụng công cụ AI tiêu biểu (AI Development Log)

Nhóm có sử dụng công cụ AI hỗ trợ trong phân tích, thiết kế, lập trình, kiểm thử và tài liệu hóa; mọi kết quả do AI đề xuất đều được nhóm rà soát, chỉnh sửa theo yêu cầu nghiệp vụ và xác minh bằng mã chạy thật và kiểm thử tự động.

| Nhiệm vụ (Task) | Công cụ AI | Đầu vào / Ngữ cảnh | Kết quả AI | Quyết định của nhóm | Kiểm tra / Xác minh |
| --- | --- | --- | --- | --- | --- |
| Thiết kế CSDL 39 bảng và chuẩn hóa đặc tả 16 phân hệ | Claude Code / Antigravity | Đề bài IS207, kết quả khảo sát nền tảng thực tế, yêu cầu ràng buộc MySQL 8 | Đề xuất lược đồ 39 bảng, tách 16 phân hệ (75 UC, 115 BR) và kịch bản đánh số tự động | Rà soát, giữ cột sinh `owner_flag` + JSON `field_values` thay cho EAV phức tạp; khóa các quy tắc nghiệp vụ trọng yếu | Kiểm tra migration sạch trên MySQL 8 và chạy tự động `NghiepVuNumberingTest` |
| Hiện thực hóa Audit Trail, phân quyền, Live Sync 3 tầng và các Service lõi | Claude Code / Antigravity | Đặc tả 16 phân hệ, kiến trúc MVC phân lớp Laravel 13 | Sinh khung trait `Auditable`, `AuditService`, `SyncService`, 13 Policy và 47 Service | Cưỡng chế xóa phải chạy trong `AuditService::batch()`; chọn đồng bộ 3 tầng không cần daemon WebSocket để phù hợp máy ảo Azure nhỏ | **889 PHPUnit test** (7.122 assertions) và kiểm thử đối nghịch quyền (`RouteAccessTest`, `BudgetTest`) |
| Rà soát bảo mật Email DKIM, SSRF `.ics`, Budget và MCP OAuth | Claude Code / Antigravity | Chuẩn RFC 6376, RFC 5545, OWASP, tài liệu Passport & Laravel MCP | Đề xuất tự kiểm chữ ký DKIM (`MailAuth`), ghim IP `CURLOPT_RESOLVE`, xác nhận 2 bước MCP | Không tin header kết quả DKIM chuyển tiếp từ trung gian; yêu cầu kiểm chữ ký RSA-SHA256 trực tiếp kèm khóa DNS | 44 test `MailAuthTest`, `BudgetTest`, bộ `Mcp/*Test`, Larastan mức 5 (0 lỗi) |
| Kiểm thử giao diện, truy cập (a11y) và tối ưu hiệu năng chuyển tab | Claude Code / Antigravity + Playwright | Các luồng người dùng chính, tiêu chuẩn WCAG A/AA, hồ sơ độ trễ chuyển tab | Xây bộ kịch bản E2E Playwright, phát hiện nút thắt DOM khi chuyển tab dự án lớn | Chấp nhận chuyển tab lười keep-alive + `content-visibility` để hạ p50 từ 3.321 ms còn **17,9–25,8 ms**; xử lý toàn bộ lỗi axe về 0 | **49 kịch bản Playwright E2E** (Desktop 1280×800 & Mobile 375×812), **0 lỗi axe WCAG A/AA** |
| Sinh sơ đồ kỹ thuật và đối soát chéo báo cáo đồ án | Antigravity | Lược đồ CSDL 39 bảng, đặc tả 16 phân hệ, số liệu kiểm thử thực tế | Sinh sơ đồ ERD Crow's Foot, kiến trúc, luồng request, triển khai, bảo mật, CI/CD, Git và xuất Word trên nền template UIT | Đối chiếu thủ công từng số liệu, loại bỏ đường dẫn nội bộ và kiểm tra trực quan trang PDF/PNG xuất từ Word | Kiểm định hiển thị Word/PDF (391 trang, mục lục & danh mục tự động khớp) |

*Nhật ký sử dụng AI đầy đủ và các minh chứng kèm theo được tổng hợp trong thư mục Google Drive bàn giao của nhóm (Mục 2).*

### 16.2. Ghi nguồn thư viện và công cụ mã nguồn mở

Kairo sử dụng các framework và thư viện mã nguồn mở theo giấy phép tương ứng (MIT / BSD / Apache 2.0): **Laravel Framework**, **Laravel Breeze**, **Laravel Passport**, **Laravel MCP**, **Laravel Pint**, **Larastan**, **PHPUnit**, **Tailwind CSS**, **Alpine.js**, **Vite**, **FullCalendar**, **Tiptap (ProseMirror)**, **KaTeX**, **marked**, **highlight.js**, **sabre/vobject**, **zbateson/mail-mime-parser**, **Atkinson Hyperlegible Next**, **Playwright** và **@axe-core/playwright**.
