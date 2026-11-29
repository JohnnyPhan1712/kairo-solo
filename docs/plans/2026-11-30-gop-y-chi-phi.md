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
- [ ] 1. Milestone có Estimated, Actual (Planned, khối giờ vẫn không; "việc chưa có Estimate" vẫn bỏ qua milestone)
- [ ] 2. Đồng hồ: mỗi người một cái (bảng `timers`), bấm việc khác thì cái cũ dừng và lưu; dưới 1 phút không lưu; qua nửa đêm chia theo ngày; quá 12 giờ tự dừng, báo Inbox; nộp tuần thì dừng trước
- [ ] 3. Ô và bảng Actual như Asana; việc cha thu gọn cộng giờ việc con (Estimated và Actual)
- [ ] 4. Dòng SUM cuối section cho Estimated, Actual, field số; lưu theo view
- [ ] 5. Thẻ dưới góc phải: Draft message, đồng hồ, việc đang tới giờ (bỏ Now bar khỏi thanh trên); bấm mở việc toàn trang; Next chỉ trong 15 phút trước giờ
- [ ] 6. View Timesheets trong dự án bật Time tracking: người › việc × 7 ngày
- [ ] 7. Nhắc nộp: mỗi người chọn bật/tắt, ngày, giờ (mặc định thứ Sáu 16:00)
- [ ] 8. Test, review, E2E, tài liệu, gộp main
