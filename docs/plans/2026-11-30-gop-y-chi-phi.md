# Góp ý chi phí 2026-11-30 (học Asana)

- Nhánh: `feat/gop-y-chi-phi` · Bắt đầu: 2026-11-30 · Trạng thái: đã duyệt (Q1–Q7 chốt trong chat), đang làm
- Mục tiêu: ô giờ, đồng hồ, dòng tổng, thẻ dưới góc, Timesheets trong dự án, nhắc nộp theo kiểu Asana.
- Không làm: duyệt timesheet, ghi hộ, giờ không gắn việc.

## Đã khảo sát Asana (bản dùng thử Advanced, 2026-11-30)
- Ô Actual: rê hiện ▷ và ∨; bấm mở bảng: trống thì ô `hh mm` (gợi ý 15 min, 30 min, 45 min, 1 hour, 2 hours), Today, avatar, Cancel / Add time; đã có thì danh sách (bút, thùng rác sát số phút khi rê; ngày, avatar bên phải), vạch, `30m Total`, nút Start timer, + Add time. Đang chạy: chấm vuông đỏ + `34m`, bấm là dừng.
- Panel: `Add actual time ∨`, `+`, `▷ Start timer`. Milestone có cả Estimated và Actual.
- Việc con thu gọn thì giờ cộng vào việc cha, mở ra thì tách riêng.
- Cuối section: `SUM 1h 45m`, rê hiện menu Show/Hide subtask totals, None, Sum, Average, Count, Minimum, Maximum.
- Thẻ dưới góc phải: `⏱ 17m  Tên việc` (bấm mở việc), cạnh thẻ Draft message. Timesheets: mục sidebar và tab dự án. Submission reminders ở Admin console.

## Các bước
- [x] 0. Góp ý nhỏ: nút Budget, milestone cuộn, menu cột (Sort), Export as PDF
- [x] 1. Milestone có Estimated, Actual (Planned, khối giờ vẫn không; "việc chưa có Estimate" vẫn bỏ qua milestone) — b049071
- [x] 2. Đồng hồ, phía máy chủ (BR109, UC71): bảng `timers` (migration `2026_11_30_000800`, đã chạy ở DB dev), `Timer`, `TimerService` (start, stop, stopFor, stopForgotten, running), `TimerController`; `POST /tasks/{task}/timer`, `GET|DELETE /timer?task=`, trả `{ timer: {task, title, url, started_at}|null, stopped: {task, minutes, note, actual}|null }`; loại Inbox `timer`; `TimerTest` 11 test. `AppShellComposer` đã truyền `timer` nhưng `app-shell.blade.php` chưa in ra (làm ở bước 3)
- [ ] 3. Ô và bảng Actual như Asana
  - Store Alpine cho đồng hồ (in `$timer` ra `window`, nhịp 1 giây, nạp lại `GET /timer` khi quay lại tab); dừng xong thì gán `t.actual = stopped.actual`, `timeChanged()`, toast `stopped.note` (minutes 0 và không note: báo dưới 1 phút nên không lưu)
  - Ô List: rê hiện ▷ và ∨; đang chạy: chấm vuông + `34m`, bấm là dừng; bấm ô mở danh sách (bút, thùng rác cạnh số phút khi rê; ngày, avatar bên phải), vạch, `30m Total`, Start timer, Add time (ô `hh mm`, gợi ý 15m, 30m, 45m, 1h, 2h, Today, Cancel / Add time); trống thì mở thẳng form
  - Panel: `Add actual time ∨`, `+`, `▷ Start timer` (hoặc Stop)
  - Việc cha đang thu gọn cộng Estimated và Actual của việc con, mở ra thì tách riêng
  - File: `components/time-entries.blade.php`, `resources/js/tasks/time-entries.js`, `shared/list-cells.blade.php` (ô Actual), `components/detail-panel.blade.php` (dòng Estimated, Actual), `components/estimate-picker.blade.php`, `store.js` (`timed`, `canLog`, `canEstimate`); thêm icon (timer, square) vào `resources/svg/icons/`
- [ ] 4. Dòng SUM cuối mỗi section: menu None/Sum/Average/Count/Minimum/Maximum, Show/Hide subtask totals; cho Estimated, Actual, field số; lưu theo view (KEYS ở `ViewController.php`; hàm tính có `.check.mjs`)
- [ ] 5. Thanh thẻ dưới góc phải: Draft message (`create/partials/top-bar.blade.php`), đồng hồ (Stop), mỗi việc đang tới giờ một thẻ (giữ Mark complete, đếm ngược); bỏ `planner/partials/now-bar` khỏi thanh trên (`app-shell.blade.php`, `widgets.js` `nowBar`); bấm thẻ mở việc toàn trang (`panel = id; full = true` ở `detail-panel`); Next chỉ trong 15 phút trước giờ; không che toast, mobile
- [ ] 6. View Timesheets trong dự án bật Time tracking (nút "+"): lưới tuần theo người rồi từng việc × 7 ngày; ai cũng xem, chỉ sửa giờ của mình, Chủ dự án sửa giờ đã ghi của mọi người (tuần đã nộp vẫn khóa với chính người đó); giữ trang Timesheets ở sidebar
  - File: `app/Models/View.php` (PROJECT types), `helpers.js` (~282), `MyTasksService::ICONS`, `ViewController.php` (KEYS ~26, mỗi dự án một cái ~165), `TimesheetService`, `modules/timesheet.js`
- [ ] 7. Nhắc nộp: mỗi người chọn bật/tắt, ngày, giờ ở Settings › Notifications, mặc định thứ Sáu 16:00 (cột mới ở `users`, migration `2026_11_30_000900`; `TimesheetService::dueAt/remind/status`, `NotificationController`, `notifications/settings.blade.php`)
- [ ] 8. Kiểm và gộp: Pint, Larastan, build, full PHPUnit, `.check.mjs`, E2E (cả axe), Playwright, `php-reviewer` + `security-reviewer`; tài liệu: `chi-phi.md` (BR105, BR107, BR108, thêm BR109, UC71, quyết định milestone có giờ, có đồng hồ), `lap-ke-hoach.md` (BR29/BR30 Now bar thành thẻ, milestone có ước tính), `thong-bao.md`, `README.md` nghiệp vụ (số kế tiếp), `decision.md` (Now bar), `erd.dbml` (timers, cột users), `progress.md` (bỏ "Đồng hồ tập trung" ở Để sau); xóa file này; gộp `main`, push `origin`, CI xanh

## Quyết định đã chốt trong chat (2026-11-30)
- Milestone có giờ như Asana (người dùng gửi ảnh). Q2–Q7: đúng như các bước trên.
- Đồng hồ: mỗi người một cái; bấm việc khác thì cái cũ dừng và lưu; chạy khi đóng trình duyệt; dưới 1 phút không lưu; qua nửa đêm chia theo ngày; quá 12 giờ tự dừng, báo Inbox; nộp tuần thì dừng trước; tuần đã nộp không bấm được. Bản code thêm: quá 24 giờ/ngày thì cắt, rời dự án thì không lưu, cả hai có `note`.
- 2026-11-30 (chiều, sau khi Asana mở Timesheets thật): tab Timesheets của dự án là My timesheet lọc theo dự án ("only visible to you"), không phải lưới của mọi người; xem tuần người khác ở tab Time review của trang Timesheets (thẻ từng người: dự án × ngày, Submitted/Not submitted, View timesheet). Ẩn thứ Bảy, Chủ nhật (Show weekends). Bấm ô mở bảng Actual time của ngày đó.
- 2026-11-30: My tasks có công tắc Time tracking riêng như Asana, áp cho mọi việc mình phụ trách (kể cả việc ở dự án đang tắt; giờ đó chưa vào Budget, Timesheet của dự án cho tới khi dự án bật). Estimated vẫn luôn có (Schedule dùng). Ô Estimated, Actual trong panel giữ ở khung chung.
- SUM, việc con, Estimated giữ popup hiện tại. Không tạo hay sửa dữ liệu trong Asana, chỉ xem.
