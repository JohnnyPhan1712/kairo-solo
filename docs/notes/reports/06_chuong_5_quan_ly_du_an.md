# Chương 5. Quản lý dự án

Chương này trình bày khung quản lý dự án (Project Charter, tổ chức nhóm, kế hoạch tiến độ, quy trình Git, minh chứng đóng góp và Project Hub). Các mục gắn với thông tin hành chính của nhóm đồ án, danh sách thành viên và số liệu chấm điểm nhân sự chưa có dữ liệu chính thức trong kho mã nguồn được giữ trống có chủ đích (`[Chờ bổ sung]`) để nhóm điền chính xác trước khi nộp.

## 5.1. Project Charter

### 5.1.1. Điều lệ dự án

**Bảng 5.1. Project Charter**

| Mục | Nội dung |
| --- | --- |
| **Tên dự án** | Kairo – Ứng dụng Web quản lý công việc và lập kế hoạch theo khung giờ |
| **Mục tiêu** | Xây dựng ứng dụng Web gom việc từ nhiều nguồn (nhập tay, lịch `.ics`/Google Calendar, email xác thực DKIM, gợi ý cuộc họp AI, Import CSV, giao việc nhóm) vào một nơi, lập kế hoạch theo ngày (Planner) và theo khung giờ (Schedule), theo dõi thời gian/chi phí và đảm bảo minh bạch đóng góp qua Audit Trail |
| **Phạm vi** | 13 phân hệ nghiệp vụ (74 use case, 117 quy tắc nghiệp vụ, 37 bảng CSDL MySQL 8), ứng dụng Web responsive Light/Dark bằng PHP 8.4 / Laravel 13, tích hợp Mailgun, Google APIs, Gemini AI, MCP Server (OAuth 2.0) và triển khai trực tuyến tại `https://kairo-mail.tech` |
| **Đối tượng sử dụng** | Sinh viên đại học, nhóm làm đồ án/dự án nhỏ và quản trị viên hệ thống |
| **Thời gian** | `[Chờ bổ sung]` |
| **Thành viên và vai trò** | `[Chờ bổ sung]` |
| **Sản phẩm bàn giao** | Mã nguồn Laravel 13 đầy đủ kèm bộ test tự động (857 PHPUnit, 18 E2E Playwright), bộ đặc tả sống (`docs/nghiep-vu/`), tài liệu báo cáo Markdown & sơ đồ kỹ thuật (`docs/notes/reports/`), bản triển khai trực tuyến `https://kairo-mail.tech`. Slide thuyết trình, video demo, Project Hub, tệp SQL dump: `[Chờ bổ sung]` |
| **Tiêu chí thành công** | Hoàn chỉnh luồng nghiệp vụ chính từ nguồn ngoài → My tasks → Planner → Schedule → thực hiện/ghi giờ → hoàn thành; mọi kiểm quyền thực hiện phía máy chủ; bộ kiểm thử tự động, Pint và Larastan đạt chuẩn; vận hành ổn định trên môi trường online |
| **Rủi ro chính** | Độ phức tạp đồng bộ lịch/email/OAuth ngoài (SSRF, giả mạo DKIM, giới hạn chế độ Testing của Google OAuth); độ trễ gọi API AI (Gemini) khi chép lời dài; xung đột chỉnh sửa đồng thời trên Page/View |
| **Ràng buộc** | Backend PHP + MySQL theo yêu cầu đồ án môn IS207; không đưa khóa bí mật hay `.env` vào Git; không để lộ nội dung công việc cá nhân/dự án cho quản trị viên; giới hạn tài nguyên máy ảo Azure for Students (2 vCPU, 4 GB RAM) |

### 5.1.2. Thỏa thuận làm việc nhóm

`[Chờ bổ sung: kênh liên lạc, lịch họp định kỳ, quy định hạn nộp nội bộ, quy tắc xử lý khi trễ việc của nhóm.]`

## 5.2. Tổ chức nhóm và phân công

**Bảng 5.2. Tổ chức nhóm và phân công nhiệm vụ**

| STT | Họ và tên | MSSV | Vai trò | Nhiệm vụ chính |
| --- | --- | --- | --- | --- |
| 1 | `[Chờ bổ sung]` | | | |
| 2 | `[Chờ bổ sung]` | | | |
| 3 | `[Chờ bổ sung]` | | | |
| 4 | `[Chờ bổ sung]` | | | |
| 5 | `[Chờ bổ sung]` | | | |

## 5.3. Danh sách công việc và các giai đoạn

### 5.3.1. Danh sách công việc (backlog)

`[Chờ bổ sung: ảnh chụp backlog trên GitHub Projects / Notion hoặc bảng tóm tắt các hạng mục.]`

### 5.3.2. Kế hoạch sprint

**Bảng 5.3. Kế hoạch các sprint**

| Sprint | Thời gian | Nội dung chính | Kết quả |
| --- | --- | --- | --- |
| Sprint 1 | `[Chờ bổ sung]` | | |
| Sprint 2 | `[Chờ bổ sung]` | | |
| Sprint 3 | `[Chờ bổ sung]` | | |
| Sprint 4 | `[Chờ bổ sung]` | | |
| Sprint 5 | `[Chờ bổ sung]` | | |

### 5.3.3. Mốc tiến độ

**Bảng 5.4. Các mốc báo cáo tiến độ**

| Mốc | Thời gian | Nội dung duyệt | Trạng thái |
| --- | --- | --- | --- |
| Mốc 1 – Phân tích, thiết kế | `[Chờ bổ sung]` | Khảo sát, đặc tả yêu cầu, ERD, kiến trúc | `[Chờ bổ sung]` |
| Mốc 2 – Phát triển | `[Chờ bổ sung]` | Luồng nghiệp vụ chính, đóng góp, Git, AI Development Log | `[Chờ bổ sung]` |
| Hoàn tất (Final) | `[Chờ bổ sung]` | Hệ thống hoàn thiện, bảo mật, kiểm thử, triển khai, tài liệu đầy đủ | `[Chờ bổ sung]` |

## 5.4. Quy trình Git

Quy trình quản lý mã nguồn thực tế áp dụng trong quá trình phát triển Kairo:

- **Chiến lược nhánh:** Nhánh chính `main` luôn ở trạng thái sẵn sàng triển khai; mọi tính năng mới, sửa lỗi hoặc cập nhật tài liệu lớn tách nhánh riêng theo tiền tố `feat/<ten>`, `fix/<ten>`, `docs/<ten>`.
- **Đồng bộ đặc tả cùng mã nguồn:** Khi thay đổi hành vi phân hệ hoặc lược đồ CSDL, cập nhật tương ứng tệp trong `docs/nghiep-vu/`, `docs/erd.dbml` và chạy `php tools/danh-so.php --check` trong cùng nhánh phát triển.
- **Kiểm định trước khi gộp `main`:** Chạy `php vendor/bin/pint --test`, `php vendor/bin/phpstan analyse`, `php artisan test`, kiểm thử trình duyệt (Playwright + axe) và rà soát mã/bảo mật; GitHub Actions CI (`.github/workflows/ci.yml`) tự động kiểm tra lại khi đẩy mã hoặc mở Pull Request.
- **An toàn kho mã:** Tuyệt đối không đưa `.env`, khóa OAuth Passport (`storage/oauth-*.key`) hay thông tin bí mật vào commit.

`[Chờ bổ sung Hình 5.1 – Sơ đồ quy trình Git của nhóm nếu cần chèn bản vẽ bổ sung.]`

*Hình 5.1. Quy trình Git của nhóm*

## 5.5. Minh chứng đóng góp

**Bảng 5.5. Minh chứng đóng góp của thành viên**

| Thành viên | Số commit | Issue | PR | PR đã review | Ghi chú |
| --- | --- | --- | --- | --- | --- |
| `[Chờ bổ sung]` | | | | | |

## 5.6. Đánh giá tiến độ và thành viên

`[Chờ bổ sung: nhận xét tiến độ thực tế so với kế hoạch ban đầu của nhóm.]`

**Bảng 5.6. Đánh giá thành viên**

| Thành viên | Mức độ hoàn thành | Nhận xét của nhóm | Tỷ lệ đóng góp |
| --- | --- | --- | --- |
| `[Chờ bổ sung]` | | | |

## 5.7. Project Hub

`[Chờ bổ sung: liên kết Notion / GitHub Pages và ảnh chụp các mục quản trị dự án của nhóm.]`
