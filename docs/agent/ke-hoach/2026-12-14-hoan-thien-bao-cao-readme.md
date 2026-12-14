# Hoàn thiện báo cáo đồ án (Word theo template UIT) và README

- Nhánh: `docs/hoan-thien-bao-cao-readme` (đã gộp `main` tại `99bb73d`, CI xanh) · Bắt đầu: 2026-12-14 · Trạng thái: **hoàn thành 7/7 bước + Task #326 + 75/75 Sơ đồ Hoạt động StarUML + cập nhật Word/PDF (403 trang) & Google Drive; còn chèn link Video demo vào Slide 17 sau khi nhóm quay**
- Mục tiêu: Hoàn thiện toàn bộ sơ đồ, 6 chương báo cáo đồ án xuất ra file `.docx` theo đúng template Word UIT của người dùng và cập nhật đồng bộ `README.md` theo đúng yêu cầu `docs/agent/de-bai.md` và mã nguồn thực tế.
- Không làm: Không thay đổi logic nghiệp vụ hay hành vi ứng dụng; không đẩy lên repo nhóm (`JohnnyPhan1712/task-management-website`) khi chưa được đồng ý rõ ràng.

## Quyết định phạm vi đã chốt (bước 1)
- **Mốc số liệu & mã nguồn:** Đồng bộ 100% theo bản code mới nhất 2026-12-14 (**39 bảng**, **16 phân hệ**, **75 UC**, **115 BR**, **47 tool MCP**, Live Sync 3 tầng, bỏ `EnsurePasswordChanged`, **889 PHPUnit + 49 E2E**).
- **Kho 144 sơ đồ chi tiết (`16 UC phân hệ + 75 Sequence + 53 Activity`):** Áp dụng **Kiểu 1 (giống cấu trúc IS201)** — nhúng trực tiếp vào thân bài Chương 2: 16 sơ đồ UC phân hệ tại mục 2.2.1, **53 khung chừa chỗ Sơ đồ Hoạt động** đặt ngay dưới bảng đặc tả UC tương ứng tại mục 2.2.2 (chờ rà sửa xong mới chèn ảnh), và 75 Sơ đồ Tuần tự tại mục 2.2.3 (`Hình 2.1`–`2.103` liên tục, đã bỏ 2 wireframe ASCII cũ và xóa `09_phu_luc_so_do.md`).
- **Kiểu ERD Chương 2:** Chỉ giữ **1 ảnh Crow's Foot vật lý tổng thể (39 bảng)** (cập nhật `schema.py` thêm `page_versions`, `sync_stamps`, bỏ `users.must_change_password`).
- **7 sơ đồ Phần 2 vẽ thêm (theo gói đề xuất):**
  - `A1`: Sơ đồ hoạt động tổng thể luồng nghiệp vụ chính (Ch. 2)
  - `A2`: Sơ đồ phân rã 16 phân hệ theo 5 nhóm (Ch. 2)
  - `A3`: Sơ đồ triển khai hệ thống Deployment trên Azure / `kairo-mail.tech` (Ch. 4)
  - `A4`: Sơ đồ kiến trúc bảo mật & xác thực đa kênh (Ch. 4)
  - `A5`: Sơ đồ quy trình kiểm thử & CI/CD (Ch. 4)
  - `A6`: Sơ đồ quy trình Git & nhánh phát triển — Hình 5.1 (Ch. 5)
  - `B1`: Sơ đồ cơ chế Đồng bộ trực tiếp 3 tầng Live Sync (Ch. 3)
- **Ảnh minh chứng chọn lọc:** Chụp bổ sung **4–6 ảnh chọn lọc** (giao diện Desktop/Mobile, kết quả test/CI, bản online `https://kairo-mail.tech`).

## Thông tin hành chính đã chốt
- **Template Word gốc:** `docs/bao-cao/Template_Bao_Cao_Dep.docx` (đã xác minh tồn tại, 391 KB).
- **Môn học / Mã lớp / Tên nhóm:** Phát triển ứng dụng Web (IS207) · `IS207.R11` · Nhóm **Lục Vương** (không ghi số nhóm).
- **Giảng viên hướng dẫn:** ThS. Tạ Việt Phương · **Thời gian bìa:** Tháng 12 năm 2026.
- **Tên đề tài:** **Website quản lý công việc và dự án Kairo** *(EN: Kairo Task & Project Management Website)*
- **Thành viên (6 sinh viên):**
  1. Phan Ngọc Đức Huy — `24520695` — GitHub: `JohnnyPhan1712`
  2. Đỗ Hữu Phát — `24521290` — GitHub: `huuphat070606`
  3. Dương Đăng Khang — `24520731` — GitHub: `KhangdaVinci`
  4. Nguyễn Thế Anh — `24520117` — GitHub: `harry-28-nguyen`
  5. Trần Minh Chiến — `24520219` — GitHub: `tranminhchien206-dot`
  6. Lê Anh Quân — `24521430` — GitHub: `LAQ2006`
- **Mốc Sprint & lịch biểu:** `05/10/2026 – 18/12/2026` (5 Sprint; Mốc 1: `18/10`, Mốc 2: `15/11`, Báo cáo cuối kỳ: `07/12`, Hạn nộp toàn bộ sản phẩm: `18/12/2026`). **Tỷ trọng đóng góp trong báo cáo (cập nhật 2026-12-15):** Huy 20% · Chiến 18% · Thế Anh 18% · Phát 15% · Khang 15% · Quân 14% (tất cả Hoàn thành 100%; Project Hub giữ nguyên theo yêu cầu).
- **Project Hub:** Thực hiện ở **Bước 5** (sau khi chốt nội dung Ch. 1–6 & mốc Sprint, trước khi xuất Word); tạo 1 dự án riêng trên `https://kairo-mail.tech` + tạo sẵn **1 tài khoản demo Commenter** gắn vào dự án (kèm link mời) để GV đăng nhập xem thẳng.

## Bảng số liệu chuẩn duy nhất (đo trực tiếp 2026-12-14)
| Hạng mục | Giá trị chuẩn |
| --- | --- |
| Phân hệ nghiệp vụ | **16 phân hệ** (chia 5 nhóm A–E) |
| Use Case / Quy tắc nghiệp vụ / NFR | **75 UC** · **115 BR** · **12 NFR** |
| Bảng CSDL nghiệp vụ (`erd.dbml`) | **39 bảng** · **78 migration** |
| Route hệ thống (`route:list`) | **232 route** (15 tệp module trong `routes/modules/`) |
| Lớp ứng dụng (`app/`) | **46 Controller**, **47 Service**, **35 Model**, **13 Policy**, **5 Middleware**, **4 FormRequest**, **2 Job** |
| MCP Server (`app/Mcp/`) | **47 tool** (+ 1 lớp cơ sở `KairoTool`) · **4 prompt** |
| Kiểm thử & chất lượng | **889 PHPUnit** (7.122 assertions, gồm `JsChecksTest`) · **49 Playwright E2E** (0 lỗi axe WCAG A/AA) · Larastan mức 5 (222/222 file, 0 lỗi) · Pint (0 lỗi) |

## Các bước
- [x] 1. Chốt phạm vi, danh sách sơ đồ, tên đề tài và lộ trình Project Hub
  - Bối cảnh: Đã chốt toàn bộ sơ đồ & thông tin nhóm, tên đề tài và phương án Project Hub.
  - File: `docs/agent/ke-hoach/2026-12-14-hoan-thien-bao-cao-readme.md`
  - Xong khi: Đã xong.
- [x] 2. Rà soát nguồn sự thật và chốt bảng số liệu chuẩn (Data Audit)
  - Bối cảnh: Đã đo trực tiếp trên mã nguồn 2026-12-14 và đối chiếu tất cả sơ đồ bị lệch (`schema.py`, `kien_truc.py`, `cac_lop.py`, `luong-xu-ly-request.puml`, `UC01.01`, `UC01.02`, `UC14.02`, `UC16.01`).
  - File: Bảng số liệu chuẩn ghi ngay trong file kế hoạch này.
  - Xong khi: Đã xong.
- [x] 3. Cập nhật sơ đồ cũ bị lệch và vẽ mới 7 sơ đồ Phần 2 (`A1`–`A6`, `B1`)
  - Bối cảnh: Đã xóa bộ Chen, slide 16x9 và `kairo-erd-crows-foot.html`, cập nhật duy nhất 1 ERD Crow's Foot 39 bảng gọn không tiêu đề/chú thích thừa (`erd/kairo-erd-crows-foot.png`); đổi sơ đồ trạng thái sang PlantUML phẳng chuẩn IS201 (`trang-thai/trang-thai-viec.puml`); cập nhật `kien_truc.py`, `cac_lop.py`, `luong-xu-ly-request.puml`, `UC01.01`, `UC01.02`, `UC14.02`, `UC16.01` (cả Sequence `.puml` lẫn 3 Activity `.drawio` + `.png`); vẽ mới 7 sơ đồ Phần 2 (`luong_chinh`, `phan_ra_module`, `dong_bo_truc_tiep`, `trien_khai` đã chỉnh không cắt mũi tên, `bao_mat`, `kiem_thu_cicd`, `quy_trinh_git`); gom gọn toàn bộ `docs/bao-cao/tai-nguyen/` thành 8 thư mục (`erd`, `hoat-dong`, `kien-truc`, `minh-chung`, `trang-thai`, `tuan-tu`, `use-case`, `van-hanh`) và xóa `hoat-dong/README.md`.
  - File: `tools/so-do/*`, `tools/so-do/erd/generate_crows_foot.py`, `docs/bao-cao/tai-nguyen/*`, `tools/README.md`.
  - Xong khi: Đã xong.
- [x] 4. Hoàn thiện nội dung các chương báo cáo (`.md`) và chụp 4–6 ảnh minh chứng chọn lọc
  - Bối cảnh: Đã đồng bộ toàn bộ 8 file báo cáo `.md` (`01_tom_tat.md` … `08_tai_lieu_tham_khao.md`) theo Task #302: cô đọng Tóm tắt/Abstract thành 3 đoạn văn xuôi (~1/3 trang A4, không nêu tên app đối thủ, phạm vi cá nhân & nhóm dự án nói chung); viết lại Mục 1.3 khảo sát đúng 7 nền tảng thực tế (`Asana, Trello, Jira, Odoo, Todoist, Super Productivity, Notion`); tách rõ nhóm tham khảo kỹ thuật mã nguồn/thư viện (`[V]`, `[K]`, `[FC]`) ở đầu Chương 2; tái cấu trúc Chương 2 theo **Kiểu 1 (chuẩn IS201 + IS210)** gồm 16 sơ đồ UC phân hệ (2.2.1), 75 bảng đặc tả UC 8 hàng kèm **53 khung chừa chỗ Sơ đồ Hoạt động** (2.2.2), 75 Sơ đồ Tuần tự (2.2.3) và Thiết kế CSDL 39 lược đồ quan hệ + 39 bảng thuyết minh 5 cột + Ràng buộc toàn vẹn (2.3) (`Bảng 2.1`–`2.130`, `Hình 2.1`–`2.103` liên tục); gắn link Google Drive tổng hợp xuyên suốt.
  - File: `docs/bao-cao/01_tom_tat.md` … `docs/bao-cao/08_tai_lieu_tham_khao.md`, `docs/bao-cao/tai-nguyen/`.
  - Xong khi: Đã xong.
- [x] 5. Dựng Project Hub trên Kairo (`https://kairo-mail.tech`)
  - Bối cảnh: Đã tạo dự án riêng `IS207.R11 — Kairo Project Hub (Nhóm Lục Vương)` (`https://kairo-mail.tech/projects/21`), thêm đủ 6 thành viên nhóm (Owner + 5 Editor), tạo tài khoản demo Commenter (`gv.demo@kairo-mail.tech` / `KairoDemo@2026`), tạo 4 trang Page (Charter ghim tab mặc định, Phân công & Gói 2, Kiến trúc/CSDL/Test, UI/UX & Sản phẩm bàn giao), dán Description trên tab Overview, tạo đủ 23 đầu việc/4 Milestone phân vào đúng 5 cột Sprint (`4 · 4 · 5 · 5 · 5`) và gán đủ 100 Story points khớp Gói 2 (`22/18/18/15/15/12`), đăng Status Update `on_track`, hạ lại tài khoản demo về `Commenter`, xác minh hiển thị trên trình duyệt và cập nhật ảnh `ui-project-hub.png` trong Chương 5.7 & Word.
  - File: `docs/bao-cao/06_chuong_5_quan_ly_du_an.md`, `docs/bao-cao/tai-nguyen/minh-chung/ui-project-hub.png`.
  - Xong khi: Đã xong.
- [x] 6. Xuất file Word `.docx` trên nền `Template_Bao_Cao_Dep.docx` và kiểm định hiển thị
  - Bối cảnh: Đã xây dựng `docs/bao-cao/IS207.R11_LucVuong.docx` (391 trang, 13,1 MB) giữ nguyên 100% khung bìa hoa văn/logo UIT (`ThS. Tạ Việt Phương`, đủ 6 thành viên, Header `Website quản lý công việc và dự án Kairo · IS207.R11 – Nhóm Lục Vương`), lề chuẩn đề bài (`2.5 / 2.5 / 3.5 / 2.0 cm`), Lời cảm ơn, Nhận xét GVHD, Bảng phân công Gói 2 (`22/18/18/15/15/12%`), Danh mục từ viết tắt, Tóm tắt, Abstract, Đề cương chi tiết, Chương 1–6 (Kiểu 1 giống IS201 + IS210: 154 bảng tự động, 112 ảnh + 53 khung nét đứt vàng chừa chỗ Sơ đồ Hoạt động, ảnh Project Hub mới đã có Description) và Tài liệu tham khảo; đã chạy Microsoft Word 16.0 COM cập nhật tự động toàn bộ `1 TOC` + `2 TOF` (Danh mục bảng/hình) và kiểm định trực quan qua PDF/PNG (0 lỗi tràn lề, 0 vỡ hình).
  - File: `docs/bao-cao/IS207.R11_LucVuong.docx`.
  - Xong khi: Đã xong.
- [x] 7. Cập nhật `README.md` và rà soát tổng thể
  - Bối cảnh: Đã viết lại đồng bộ `README.md` theo đúng mã nguồn 2026-12-14, báo cáo `IS207.R11_LucVuong.docx` và yêu cầu Mục 1.5.1, 2.9, 2.10 của `docs/agent/de-bai.md` (thông tin nhóm Lục Vương Gói 2, URL triển khai + Project Hub `/projects/21` + tài khoản demo Commenter, link Google Drive bàn giao, bộ công nghệ, số liệu chuẩn 16 phân hệ/75 UC/115 BR/39 bảng/78 migration/232 route/47 MCP tool, hướng dẫn cài local + `passport:keys` + lưu ý production, tách rõ tài khoản demo online vs local seed, phân quyền đủ 4 vai trò dự án gồm `Commenter`, lệnh kiểm thử MySQL `kairo_solo_test` + kết quả 889 PHPUnit/49 E2E/Larastan 0 lỗi/Pint 0 lỗi, bảo mật, Git, AI Development Log 6 cột, không còn `_TODO_` hay đường dẫn nội bộ). Đã xác minh `php tools/danh-so.php --check` (exit 0) và `NghiepVuNumberingTest` (3 passed, 19 assertions).
  - File: `README.md`, `docs/agent/tien-trinh.md`.
  - Xong khi: Đã xong.

## Rủi ro & Tồn đọng để phiên sau
- ~~**Rà soát, sửa 53 Sơ đồ Hoạt động hiện có và vẽ bổ sung đủ 22 UC còn thiếu → đủ 75/75 Sơ đồ Hoạt động:**~~ **Đã hoàn thành 2026-12-15** bằng engine Python StarUML (`tools/so-do/hoat_dong_engine.py` + `tools/so-do/hoat_dong/`), sinh đủ 75 `.svg` + 75 `.png` (2×) tại `docs/bao-cao/tai-nguyen/hoat-dong/`, xóa 54 `.drawio` cũ, chèn đủ 75 sơ đồ vào Chương 2 (`03_chuong_2_yeu_cau_thiet_ke.md` & `IS207.R11_LucVuong.docx`, `Hình 2.1`–`2.178`), chỉnh tỷ trọng báo cáo (Huy 20%, Quân 14%), xuất lại `IS207.R11_LucVuong.pdf` (403 trang) và đồng bộ Google Drive (`01. Báo cáo` + `03. Sơ đồ Hoạt động (Activity)` đủ 75 PNG).
- **Cập nhật đường dẫn thư mục con Google Drive & dọn 2 tệp báo cáo cũ:** Đã sắp xếp xong 5 thư mục chuẩn (`01_Bao_cao`, `02_Slide`, `03_Ma_nguon_va_CSDL` đủ `README.md` + `SourceCode.zip` + `Database.sql`, `04_So_do_phan_tich_thiet_ke` đủ 7 thư mục con rời không ZIP, `05_Video_Demo`); còn (a) người dùng xóa 2 tệp cũ `IS207R11_LucVuong_Kairo_dong-bo.docx/.pdf` do thành viên khác sở hữu trong `01_Bao_cao/`, (b) cập nhật link thư mục con vào báo cáo/`README.md`/Project Hub nếu cần, (c) chèn link Video demo thật vào Slide 17 sau khi nhóm quay xong.
- **Rà soát và chỉnh lại nội dung các chương báo cáo (`.md`):** Đã hoàn tất Task #326 (lề cân xứng `2.5 cm`, hyperlink bấm được, 0 lỗi bảng/font `✓`, bỏ dòng `Nguồn:`, viết lại Mục `3.7. Ứng dụng AI` 5 cột, đồng bộ mã UC/BR Chương 4, xuất kèm `.pdf`); chỉ còn rà lần cuối trước khi chốt bản nộp cuối cùng ngày `18/12/2026`.
- **Quyết định đã đóng (2026-12-15):** Không chèn Sơ đồ lớp lõi (`so-do-lop-loi.png` / `.puml` đã xóa hẳn vì đề bài không bắt buộc và Chương 2 đã đủ C4 + MVC + phân rã + ERD + UC/SD/AD).
- Lệch số liệu giữa báo cáo, sơ đồ, `README.md` và code khi bảo vệ → Chốt bảng số liệu chuẩn ở bước 2 và kiểm chéo ở bước 7.
- Nhét quá nhiều sơ đồ chi tiết làm báo cáo loãng, vỡ trang Word → Chỉ chèn chọn lọc trong thân bài, phần còn lại đặt Phụ lục / kho tài nguyên.
- Lọt đường dẫn nội bộ (`docs/agent/...`, `tools/...`) vào báo cáo nộp GV → Rà soát tự động bằng tìm kiếm chuỗi trước khi xuất `.docx`.
- Định dạng Word bị lệch so với template UIT → Sửa trực tiếp từ XML của file template gốc và kiểm tra hình ảnh từng trang sau khi xuất.
