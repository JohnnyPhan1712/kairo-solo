# Link iCal của lịch kế hoạch

- Nhánh: `feat/ical-plan` · Chốt: 2026-11-29 · Trạng thái: **đã chốt nghiệp vụ, chờ duyệt bước**
- Mục tiêu: mỗi người có một link `.ics` bí mật chứa khối giờ và việc định làm (`planned_on`) để đăng ký vào Google Calendar, Apple, Outlook.
- Không làm: hạn việc (BR73 đã ghi thẳng lên Google, đưa vào đây sẽ trùng), ghi khối giờ thẳng lên Google qua API, nút ở Planner, mô tả hay bình luận của việc trong sự kiện.

## Quyết định đã chốt (grill 2026-11-29)
- Đảo một phần BR34: bỏ link cho hạn (giữ BR73), khôi phục link cho lịch kế hoạch. Lý do: lịch kế hoạch đổi nhiều lần trong ngày, đẩy qua API tốn; link dùng được không cần kết nối Google; chậm 8–24 giờ chấp nhận được.
- Link `/ical/{user_id}/{token}.ics`; cột `users.calendar_token` khôi phục, cast `encrypted` (NFR05) để hiện lại link; tra theo id, giải mã, `hash_equals`; sai → 404. Không thêm cột hash hay bảng riêng.
- Giao diện: chỉ thẻ "Subscribe to your plan in a calendar app" ở Settings › Apps. Mặc định chưa có link; "Create link" → có Copy, "Reset link" (link cũ hết hiệu lực ngay). Dòng cảnh báo: ai có link xem được tên việc; Google cập nhật chậm 8–24 giờ.
- Nội dung, khoảng 30 ngày trước tới 90 ngày sau:
  - Khối giờ: tất cả, kể cả việc đã xong (tên thêm "✓"); sự kiện có giờ, tên là tên việc.
  - `planned_on`: chỉ việc chưa xong; sự kiện cả ngày.
  - Mô tả sự kiện: link mở việc trong Kairo. Không có mô tả, bình luận, tệp của việc.
  - Bỏ việc trong Trash và khối giờ của nó; chỉ dữ liệu của chính chủ link.

## Các bước
- [ ] 1. Token và route
  - Bối cảnh: cột cũ tạo ở `database/migrations/0001_01_01_000000_create_users_table.php:31`, gỡ ở `2026_11_27_000200_drop_users_calendar_token.php`; route xuất cũ đã bỏ (`routes/modules/email.php:3`).
  - Làm: migration thêm lại `calendar_token` (text, nullable); `User` cast `encrypted`, `hidden`. Route đăng nhập: tạo/đặt lại (`Str::random(40)`). Route công khai `GET /ical/{user}/{token}.ics` có throttle, trả `text/calendar`, header `Cache-Control: private`; không ghi token vào log.
  - Xong khi: test Feature: chưa tạo → 404; token sai → 404; reset → link cũ 404, link mới 200.
- [ ] 2. Dựng nội dung lịch
  - Làm: service dựng VCALENDAR bằng `sabre/vobject` (đã có trong `composer.json`, không thêm package). UID ổn định (`block-{id}@host`, `planned-{task_id}@host`) để Google cập nhật thay vì nhân đôi; giờ UTC; `X-WR-CALNAME` "Kairo plan".
  - Xong khi: test: có khối giờ (cả việc đã xong, có "✓"), có `planned_on` việc chưa xong, không có việc đã xong ở `planned_on`, không có Trash, không có dữ liệu người khác, ngoài khoảng 30/90 ngày bị bỏ, không có mô tả việc.
- [ ] 3. Thẻ ở Settings › Apps
  - Bối cảnh: `resources/views/account/apps.blade.php` (thẻ Google ở :29-84).
  - Làm: thẻ mới theo kiểu thẻ "Show my due dates in Google Calendar"; Copy dùng clipboard; Reset hỏi xác nhận.
  - Xong khi: trên trình duyệt: tạo, copy, reset chạy; tải link về mở được bằng Google Calendar "From URL" (thử trên bản online lúc deploy).
- [ ] 4. Tài liệu, review
  - `docs/nghiep-vu/tich-hop.md`: viết lại BR34 (lịch kế hoạch), UC, dòng quyết định :115; `docs/nghiep-vu/README.md`: khôi phục NFR12, sửa NFR05; `docs/erd.dbml` cột `calendar_token`.
  - `php-reviewer`, `security-reviewer` (route công khai, token).

## Rủi ro
- Link lộ thì lộ tên việc: có Reset, cảnh báo trên thẻ.
- Google tải lại chậm, người dùng tưởng lỗi: ghi rõ trên thẻ.
