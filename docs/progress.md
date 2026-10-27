# Tiến độ (Active Thread)

Cập nhật lần cuối: 2026-10-27

## Đang làm
- [ ] Giai đoạn 1b gần xong: bạn điền `DB_PASSWORD` trong `.env` (hiện còn trống) rồi chạy `database/setup-mysql.ps1` (tạo DB + tài khoản, cuối script chạy migrate)
- [ ] Chờ duyệt `docs/notes/ra-soat-csdl.md` (3 câu); duyệt xong cập nhật ERD + mục 2.2 ở giai đoạn 3

## Tồn đọng
- [ ] Chờ bạn hướng dẫn cách vẽ lại sơ đồ hoạt động (Hình 2.5) và tuần tự (Hình 2.7)
- [ ] Các file `.md` phần đầu và chương 4–6 mới là khung (`[...]`), điền dần theo giai đoạn

## Việc tiếp theo
1. Giai đoạn 2: cập nhật PRODUCT.md, README, chương 1 theo quyết định đã chốt
2. Giai đoạn 3: thiết kế hoàn chỉnh gồm audit trail; duyệt xong mới code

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
