# Tiến độ (Active Thread)

Cập nhật lần cuối: 2026-10-27

## Đang làm
- [ ] Bước 2e: vẽ sơ đồ activity trên Lucid (file "IS207 Kairo – Sơ đồ")

## Tồn đọng
- [ ] Hình 2.1 (use case tổng quát) còn là ảnh cũ của nhóm, chưa có UC36–UC44 → vẽ lại ở bước 2g
- [ ] Route (2.5) và màn hình (2.6) chưa có mục cho audit trail, lời mời, CSV, hướng dẫn lần đầu → thêm ở bước 3 (mockup); đã sửa các chỗ cũ (Tháng, tạm dừng, đổi icon/nhân bản view)
- [ ] Chương 3 còn mô tả cũ: `ViewController` đổi icon/nhân bản (dòng 172), Schedule tháng (dòng 196), email tổng hợp/`DigestService` (dòng 21, 69, 234) → sửa khi viết lại chương 3 ở giai đoạn 4
- [ ] Các file `.md` phần đầu và chương 4–6 mới là khung (`[...]`), điền dần theo giai đoạn

## Việc tiếp theo
1. Bước 2e–2g: activity (Lucid), sequence (PlantUML), đưa vào báo cáo và Phụ lục E

## Đã xong gần đây
<!-- Giữ khoảng 1 tuần rồi xóa; việc quan trọng thì đã nằm ở decision.md -->
- 2026-10-27: khảo sát dự án nhóm (chỉ đọc), lập kế hoạch tổng thể
- 2026-10-27: rà soát sản phẩm (chương 1–2, đề bài), kế hoạch bản 2 có subagent
- 2026-10-27: chốt 7 câu sản phẩm + 3 sửa thiết kế (decision.md); kế hoạch bản 3 tách giai đoạn 1a/1b
- 2026-10-27: thêm Import/Export CSV và Mẫu dự án (rà soát mục 4.5)
- 2026-10-27: chốt 3 câu kỹ thuật (MySQL, git local, không chép giao-viec); xong giai đoạn 1a: `docs/reports/`, CLAUDE.md trỏ mới, đóng gói skill sửa
- 2026-10-27: tổ chức lại `docs/reports/` theo file Word: 15 file `.md` có số thứ tự, chương 1–3 khớp đề mục và chú thích Word; bỏ `_mapping.md`, `template/`, sơ đồ activity/sequence, 49 ảnh khảo sát không dùng (13 MB → 6,6 MB); skill sửa lần 2
- 2026-10-27: giai đoạn 1b: chép code (robocopy, trừ .git/vendor/node_modules/docs/.env), gỡ cờ chỉ đọc thư mục, git init (bỏ `docs/` khỏi .gitignore), composer + npm, `.env` MySQL + `SESSION_COOKIE=kairo_solo_session`, cổng 8001/5174, build ok, 26/26 test đạt (sửa ExampleTest: `/` chuyển hướng `/mockup`), 18 màn mockup trả 200
- 2026-10-27: commit đầu tiên `1346f79` (danh tính git giữ JohnnyPhan1712 theo ý người dùng); skill second-brain-setup bản mới đã tải lên claude.ai
- 2026-10-27: rà soát CSDL (`notes/ra-soat-csdl.md`), tạo `database/setup-mysql.ps1`
- 2026-10-27: duyệt hết rà soát CSDL; cập nhật `erd.mmd` + xuất lại `erd.png` (19 bảng), sửa mục 2.2 chương 2, đổi `tasks.start_at` → `start_date`
- 2026-10-27: xong giai đoạn 1b: bạn chạy `setup-mysql.ps1` thành công; MySQL `kairo_solo` có 9 bảng mặc định, seed tài khoản mẫu, đăng nhập thử trên cổng 8001 vào được dashboard
- 2026-10-27: xong giai đoạn 2: PRODUCT.md (định vị, 2 điểm khác biệt, 3 trạng thái, responsive), README (trạng thái, cài đặt MySQL/cổng 8001, test, tài liệu trong `docs/`), chương 1 (định vị, audit trail, CSV, mẫu dự án, thông báo mới, mục tiêu 9 audit trail → 10 mục tiêu, phạm vi ngoài)
- 2026-10-27: duyệt kế hoạch sơ đồ (giai đoạn 3 bước 2a–2g, 7 quyết định mới); xong bước 2a: chương 2 thêm nhóm "Lịch sử và khôi phục", UC36–UC44, US30–US38, FR36–FR45, BR32–BR41; sửa BR03 (Pending, Accept/Decline), BR11, BR29, FR12, FR24, FR32, US05, US10, US13, US27, ma trận quyền, Bảng 2.1, module, luồng, route/màn hình cũ; thêm kiểu view `activity` vào ERD
- 2026-10-27: xong bước 2b (bản nháp): đặc tả 44 UC vào `notes/dac-ta-use-case.md`, kiểm tra chéo mã với chương 2 khớp; 4 điểm cần chốt; sửa thêm chương 2 (panel Options bỏ Icon, cột `project_invitations`)
- 2026-10-27: duyệt đặc tả 44 UC và 4 điểm chốt → BR12 (gỡ thành viên), BR17 (ô trống đầu tiên, tối đa 14 ngày), BR31 (khóa tài khoản), BR37 (Ctrl+Z); xong bước 2c (chờ duyệt): 17 activity, 11 sequence, 23 UC không vẽ, thêm 2 sơ đồ ghép luồng chính
- 2026-10-27: duyệt bảng chọn sơ đồ; bắt đầu ERD Chen trên Lucid rồi bỏ theo ý bạn (Hình 2.2 giữ ERD Mermaid); tạo file Lucid "IS207 Kairo – Sơ đồ" (trang ERD còn bản dựng dở)
