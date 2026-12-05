# Cập nhật tài liệu báo cáo (.md) và toàn bộ assets theo Kairo hiện tại

- Nhánh: `docs/cap-nhat-bao-cao` · Bắt đầu: 2026-12-03 · Trạng thái: **hoàn thành 8/8** (đã duyệt 2026-12-03: giữ nguyên bộ ERD hiện tại, chạy thật kiểm thử, đã đồng bộ `docs/erd.dbml`)
- Mục tiêu: Đồng bộ toàn bộ sơ đồ trong `docs/notes/reports/assets/` và các chương báo cáo `01_abstract.md`–`08_tai_lieu_tham_khao.md` khớp 100% với code, CSDL (37 bảng) và đặc tả sống `docs/nghiep-vu/` (13 module, mã `BRmm.nn`/`UCmm.nn`) tại thời điểm 2026-12-03.
- Nguyên tắc bắt buộc:
  - **Không chế, không bịa:** mục nào chưa có số liệu/minh chứng thật (thông tin nhóm/MSSV, đánh giá thành viên, bảng test case thủ công chưa chạy, ảnh chụp màn hình chưa chụp, kết quả kiểm thử responsive/video/Project Hub…) thì **để trống** kèm chú thích ngắn `[Chờ bổ sung]`.
  - Nguồn sự thật duy nhất: code hiện tại, CSDL thực tế `kairo_solo` (37 bảng), `docs/nghiep-vu/` (13 module), `docs/decision.md`, `docs/trien-khai.md`, `docs/kien-truc-code.md`.
- Không làm:
  - **Không sửa file Word** `docs/notes/archived/IS207R11_LucVuong_Kairo.docx`.
  - **Không giữ `09_phu_luc.md`** (đã xóa).
  - Không đụng code ứng dụng hay migration (chỉ sửa tài liệu trong `docs/notes/reports/` và đồng bộ `docs/erd.dbml`).

## Đã làm trước (2026-12-03)
- [x] Đã xóa 5 asset lỗi thời đã có bản thay thế: `chapter_02/activity/`, `chapter_02/erd.png`, `erd_png.py`, `use_case_uml.png`, `use_case_uml.py`.
- [x] Đã có sẵn bộ tài sản mới: 14 sơ đồ Use Case (`chapter_02/usecase/`), 74 sơ đồ Sequence (`chapter_02/sequence/`), bộ ERD mới (`chapter_02/erd/crows-foot/` và `chen-compact/`).
- [x] Đã chuyển `01_abstract.md` sang bản tiếng Việt (để trống mục Kết quả tới bước 7) và xóa `09_phu_luc.md`.
- [x] Đã đồng bộ `docs/erd.dbml` khớp 100% CSDL thực tế `kairo_solo` (thêm `project_meetings`, 3 cột của `calendar_events`, 2 `Ref` của `timers`, cột timestamp còn thiếu và `TableGroup`).

## Các bước

- [x] 1. Cập nhật & vẽ lại 6 sơ đồ assets cũ từ `2026-11-25` cho khớp 100% Kairo hiện tại
  - File đã vẽ lại và kiểm tra trực quan:
    - `docs/notes/reports/assets/chapter_01/overview.{mmd,png}`
    - `docs/notes/reports/assets/chapter_02/architecture.{mmd,png}`
    - `docs/notes/reports/assets/chapter_02/mvc_layers.{mmd,png}`
    - `docs/notes/reports/assets/chapter_02/state_task_status.{mmd,png}`
    - `docs/notes/reports/assets/chapter_02/navigation.{mmd,png}`
    - `docs/notes/reports/assets/chapter_03/request_flow.{puml,png}` (đã đổi sang `BR06.01`–`BR06.04` và thêm `EnsurePasswordChanged`).
  - Bộ ERD `chapter_02/erd/chen-compact/` giữ nguyên theo quyết định người dùng.

- [x] 2. Cập nhật `02_chuong_1_tong_quan.md` (Chương 1 — Tổng quan đề tài)
  - Đã cập nhật đủ 13 phân hệ, loại bỏ các tính năng đã hoàn thành khỏi mục 1.6.2 (Ngoài phạm vi), bổ sung vai trò Bình luận (Commenter) và Khách ở Bảng 1.2, cập nhật bảng công nghệ 1.8 và bảo đảm mục 1.9 chỉ dẫn Chương 1–6.

- [x] 3. Cập nhật `03_chuong_2_yeu_cau_thiet_ke.md` (Chương 2 — Yêu cầu và thiết kế hệ thống)
  - Đã cập nhật toàn bộ chương theo 13 phân hệ, 9 tác nhân, 4 vai trò dự án, 74 use case (`UC01.01`–`UC16.02`), 12 NFR (`NFR01`–`NFR12`), 117 BR (`BR01.01`–`BR16.04`), 4 sơ đồ ERD Chen phân hệ + 1 sơ đồ Crow's Foot 37 bảng, Bảng 2.11 đủ 37 bảng, 231 route và sơ đồ mới.

- [x] 4. Cập nhật `04_chuong_3_cai_dat.md` (Chương 3 — Cài đặt và quá trình phát triển)
  - Đã cập nhật Bảng 3.1 (37 bảng / 75 migration, Passport/MCP, Mailgun MIME + tự kiểm DKIM, Queue worker, Google APIs, Gemini, KaTeX, số liệu kiểm thử 857/857 PHPUnit, Pint, Larastan), Bảng 3.2 theo 13 phân hệ + cây thư mục thực tế, mục 3.3 đủ 13 phân hệ, mục 3.4 khớp `request_flow.png` mới (`BR06.01`–`BR06.04`), Bảng 3.3 theo `docs/decision.md`; mục 3.6–3.7 chỉ ghi mốc có thật, để `[Chờ bổ sung]` phần chưa ghi nhận theo thành viên.

- [x] 5. Cập nhật `05_chuong_4_kiem_thu_bao_mat_van_hanh.md` (Chương 4 — Kiểm thử, bảo mật và vận hành)
  - Đã điền kết quả chạy thật Pint (`passed`), Larastan mức 5 (`0 errors`), PHPUnit (**857/857 test, 6.624 assertion**), ghi nhận 18 file Playwright E2E + axe trong CI; liệt kê 6 lỗi thật đã xử lý ở mục 4.2; điền đầy đủ mục 4.3 bảo mật kèm đường dẫn file code/test thật; cập nhật mục 4.4 vận hành thực tế (`https://kairo-mail.tech`, Azure VM Ubuntu 24.04); để `[Chờ bổ sung]` các bảng đo tay responsive, tài khoản demo online và video/SQL dump.

- [x] 6. Rà soát `06_chuong_5_quan_ly_du_an.md` (Chương 5 — Quản lý dự án)
  - Đã điền thông tin kỹ thuật/quy trình có căn cứ thật ở Bảng 5.1 và mục 5.4; giữ `[Chờ bổ sung]` toàn bộ mục thuộc về thành viên/MSSV/sprint/đóng góp/Project Hub.

- [x] 7. Cập nhật `07_chuong_6_ket_qua_ket_luan.md` & `08_tai_lieu_tham_khao.md` + chốt mục Kết quả ở `01_abstract.md`
  - Đã điền Bảng 6.1, 6.2, 6.3, 6.4, 6.5 (kỹ thuật; để trống phần nhóm), 6.6 (bỏ AI Meetings đã làm xong, sửa dẫn mã quy tắc sang `BR02.05`/`BR04.04`, giữ đúng danh sách Để sau ở `docs/progress.md`).
  - Đã bổ sung 23 tài liệu tham khảo IEEE chính thức và điền mục **Kết quả** ở `01_abstract.md` theo số liệu đo thật.

- [x] 8. Kiểm tra chéo tự động cuối cùng
  - Script kiểm tra chéo 8 file báo cáo đạt 0 lỗi, 0 cảnh báo (0 link ảnh gãy, 0 tham chiếu tới file đã xóa, 0 mã kiểu cũ); `php tools/danh-so.php --check` và `NghiepVuNumberingTest` đạt 100%.

## Quyết định đã chốt (2026-12-03)
1. **ERD Chen:** Giữ nguyên bộ hiện có trong `docs/notes/reports/assets/chapter_02/erd/chen-compact/`, trong Chương 2 chèn 4 hình phân hệ Chen và 1 hình Crow's Foot 37 bảng.
2. **Số liệu kiểm thử ở Chương 4:** Chạy thật Pint, Larastan và toàn bộ PHPUnit để ghi số liệu thực tế.
3. **Đồng bộ `docs/erd.dbml`:** Đã đồng bộ khớp 100% lược đồ MySQL thực tế `kairo_solo`.

## Rủi ro
- Tránh suy diễn số liệu chưa đo (thời gian phản hồi, số commit nhóm, kết quả test thủ công): mọi mục không có bằng chứng trực tiếp trong repo đều để `[Chờ bổ sung]`.
