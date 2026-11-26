# Light mode

- Nhánh: `feat/light-mode` · Bắt đầu: 2026-11-26 · Trạng thái: **xong, đã gộp `main`**
- Ưu tiên: 4 (thay cho Xuất ảnh Timeline, người dùng bỏ 2026-11-26)
- Ý tưởng: Kairo hiện chỉ có giao diện tối; thêm giao diện sáng.

## Khảo sát nhanh (2026-11-26)
- Màu đã gom về biến ở `:root` trong `resources/css/app.css` (nền 3 lớp, chữ 3 mức, accent, ok/warn/danger, 16 màu route `--r1`–`--r16`); chú thích ở đầu file đã dự tính: light chỉ cần ghi đè biến dưới `[data-theme='light']`.
- Còn màu viết cứng cần rà: khoảng 14 chỗ `oklch`/`rgb` ngoài phần biến trong `app.css`, lớp phủ `bg-black/55` (hộp thoại), `bg-white/10`, `text-white` (lightbox, thanh chọn nhiều, ô bình luận), vài mã hex ở `projects/evidence.blade.php`. Email (`resources/views/mail`) không đổi.
- Asana: Settings › Display › Theme có Light / Dark / System.

## Đã chốt (2026-11-26)
- [x] Mặc định: theo hệ điều hành (System), đổi theo máy khi máy đổi.
- [x] Chỗ đổi: chỉ Settings › Display, dòng Theme: Light / Dark / System.
- [x] Lưu trên trình duyệt (`localStorage` khóa `kairo.theme`), không thêm cột.
- [x] Trang khách (đăng nhập, đăng ký...) theo hệ điều hành (cùng đoạn script, chưa chọn thì là System).
- Trang in (evidence, in việc) giữ màu giấy, không theo theme.

## Các bước
1. [x] Script đặt `data-theme` trước lần vẽ đầu (partial dùng chung cho app-shell, guest, planner embed), nghe đổi theo hệ điều hành.
2. [x] Bảng màu `[data-theme='light']` trong `app.css` + sửa các màu viết cứng (chip-route trộn trắng, màu cú pháp, ngày đã qua, bóng đổ `--shade`).
3. [x] Dòng Theme ở Settings › Display.
4. [x] Kiểm bằng trình duyệt cả hai theme (List, Board, Timeline, Calendar, Schedule, Page, hộp thoại, đăng nhập); review.

## Kết quả (2026-11-26)
- Kiểm bằng trình duyệt trong app ở theme sáng: đăng nhập, My tasks (List), dự án (List, Board, Timeline, Calendar, panel việc), Schedule (tuần, tháng), Planner, Inbox, Projects, menu Create, Settings › Display (Light, Dark, System đổi theo máy ngay).
- Axe bắt lỗi tương phản của `badge-ok`, ngày Due xanh, badge overlap/missed ở theme sáng → hạ ok/warn/danger về L 0.5.
- Smoke E2E chạy mỗi trang ở cả hai theme (26 test xanh); PHPUnit 562/562.
- Lượt 2: xem thêm Page (khối code, bảng, công thức), Dashboard, Messages, Meetings, trang 404, hộp Share, hovercard, chọn ngày, thanh chọn nhiều; sửa khối code (nền `--rail`), thanh tiến độ Dashboard và hàng xương Meetings (`bg-raised` trắng trùng thẻ → `bg-hover`). Admin chỉ kiểm bằng axe. E2E 33/33.
