# Light mode

- Nhánh: `feat/light-mode` (tạo khi duyệt) · Bắt đầu: 2026-11-26 · Trạng thái: **ý tưởng**
- Ưu tiên: 4 (thay cho Xuất ảnh Timeline, người dùng bỏ 2026-11-26)
- Ý tưởng: Kairo hiện chỉ có giao diện tối; thêm giao diện sáng.

## Khảo sát nhanh (2026-11-26)
- Màu đã gom về biến ở `:root` trong `resources/css/app.css` (nền 3 lớp, chữ 3 mức, accent, ok/warn/danger, 16 màu route `--r1`–`--r16`); chú thích ở đầu file đã dự tính: light chỉ cần ghi đè biến dưới `[data-theme='light']`.
- Còn màu viết cứng cần rà: khoảng 14 chỗ `oklch`/`rgb` ngoài phần biến trong `app.css`, lớp phủ `bg-black/55` (hộp thoại), `bg-white/10`, `text-white` (lightbox, thanh chọn nhiều, ô bình luận), vài mã hex ở `projects/evidence.blade.php`. Email (`resources/views/mail`) không đổi.
- Asana: Settings › Display › Theme có Light / Dark / System.

## Câu hỏi cần chốt
- [ ] Mặc định cho người mới: theo hệ điều hành (System), Light hay Dark?
- [ ] Chỗ đổi: chỉ trong Settings (như Asana) hay thêm nút nhanh ở menu tài khoản?
- [ ] Lưu theo tài khoản (cột `users.theme`, mở máy khác vẫn giữ) hay chỉ trên trình duyệt?
- [ ] Trang đăng nhập, đăng ký (chưa có tài khoản) theo hệ điều hành?

## Các bước
Chưa có.
