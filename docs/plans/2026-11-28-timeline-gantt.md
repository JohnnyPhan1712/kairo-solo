# Timeline và Calendar theo Asana: sửa lỗi và tính năng còn thiếu

- Nhánh: `feat/timeline-gantt` · Bắt đầu: 2026-11-28 · Trạng thái: **xong 2026-11-28**, đã duyệt (grilling 2026-11-28, khảo sát Asana thật bằng Playwright; chưa code) · Làm sau `feat/phim-tat-2` (cùng đụng `view.js`, `view-timeline.js`)
- Mục tiêu: Timeline (tương ứng Gantt của Asana) không lệch khi đổi zoom, có zoom xa, đường găng, baseline, tự xếp lịch việc mới.
- Không làm: Workload, Portfolio, Goals, Forms, Rules.
- Tự kiểm tới khi hết lỗi rồi commit, gộp `main`, push (`AGENTS.md`).

## Asana làm gì (thử thật 2026-11-28, các dự án thử đã xóa)
- Bảng trái Name, Due date, Blocked by (+ Duration, Blocking ở Show/hide columns); thanh xám tổng của section; mốc hình thoi; Today, ‹ ›.
- Zoom: Days, Weeks, Months, Quarters, Half-year, Years, nút − +.
- Options › Dependency settings: Auto-schedule tasks (bật sẵn ở dự án mẫu), Highlight critical path, baseline.
- **Baseline:** bấm "No baseline" mở lịch, **chọn một ngày**; kế hoạch như nó đã có vào ngày đó; có Clear; công tắc Show baseline; thay đổi thuộc **view** (hiện nút Save view). Chưa thấy được hình thanh baseline (dự án thử chưa có lịch sử ngày trước).
- Kéo thanh: toast "[việc] rescheduled to Dec 12 – 19" có nút Undo; trục trên tô khoảng ngày đang kéo; hai đầu thanh có chấm để nối phụ thuộc.

## Đã chốt
- G1. Sửa lỗi lệch khi đổi zoom.
- G2. Zoom Quarters, Half-year, Years; trục dài theo zoom/dữ liệu. Khi làm, khảo sát lại bố cục Asana ở các mức này (nhãn trục, độ rộng, mốc) và làm theo.
- G3. Highlight critical path (bật tắt trong Options, lưu theo view).
- G4a. Baseline là **một ngày** chọn trên lịch như Asana, lưu trong config của tab Timeline (Chủ dự án, Biên tập lưu được view), có Clear.
- G4b. Thanh xám mỏng ngay dưới thanh thật, mốc hình thoi xám; rê chuột "Baseline (Nov 20): Dec 7 – 14"; việc tạo sau ngày đó không có; công tắc Show baseline. So lại với hình của Asana trước khi gộp (tạo dự án thử có lịch sử vài ngày).
- G4c. **Không thêm bảng**: máy chủ dựng ngày bắt đầu/hạn cuối ngày đã chọn bằng cách đi ngược `audit_logs` (Task ghi `start_date`, `due_at`; nhật ký không bị dọn).
- G5. Tự xếp lịch việc mới tạo trong Timeline: công tắc trong Options, **mặc định tắt**; cách gán ngày khảo sát lại Asana khi làm.
- C1. Calendar **Month cuộn dọc liên tục** như Asana: tên tháng ở thanh công cụ đổi theo tháng đang ở đầu khung; ‹ › cuộn tới tuần có ngày 1 của tháng trước/sau; Today đưa tuần có hôm nay lên đầu; chỉ vẽ các tuần quanh khung nhìn, cuộn tới mép thì vẽ thêm.
- C2. Hàng tuần **cao cố định** (đủ 4 việc + "N more", như Asana khoảng 187px); hàng mở bằng "N more" cao theo số việc (đã có từ `997b45b`).
- C3. Week giữ nguyên, không cuộn (như Asana).

## Calendar của Asana (thử thật trên My tasks, 2026-11-28; trả lại chế độ Weeks)
- Months: cuộn dọc liên tục (thử tới 05/2027 và ngược lại), tên tháng đổi theo cuộn; ‹ › tới tuần có ngày 1; Today đưa tuần hiện tại lên đầu; hàng cao cố định, thấy khoảng 3,5–4 tuần; ngày tháng khác chữ mờ, ngày 1 ghi tên tháng ("January 1"). Mỗi ngày tối đa 4 việc, "N more" mở rộng hàng, "Show less".
- Weeks: không cuộn; việc nhiều ngày vẽ thành thanh, cuối tuần hẹp.
- Lý do (suy ra từ cách dùng): hạn sát ranh giới tháng không bị khuất, không có tuần lặp/cắt khi sang tháng, ô ngày luôn đủ chỗ; đổi lại không thấy trọn một tháng trên một màn hình.

## Hiện trạng code
- Zoom `TL_DAY_PX = { day: 40, week: 18, month: 5 }`, trục `TL_DAYS = 280` (`tasks/helpers.js:33-34`); `setZoom` giữ tâm bằng `scrollLeft` (`view-calendar.js:34`); `navToday`, `tlSeen`, `tlOff`, `tlJump`, `tlSpanBar` (`view-calendar.js:46-100`); cột `TL_COLUMNS` (dates, blocked by, duration, blocking).
- Phụ thuộc: `TaskDependencyService`, dời theo `shiftDependents` (maintain/consume, ngày làm việc).
- Config tab: `views.config.timeline` (`columns`, `colorBy`); khóa mới thêm vào `ViewController::KEYS`/`NESTED` + luật validate.

## Lỗi tìm được (chạy thử trên máy dev 2026-11-28)
- L1 (G1): Days, Today, sang Months rồi về Weeks/Days: tâm lệch khoảng 13 ngày. Nguyên nhân: ở Months trục 280 × 5px ngắn hơn khung nên `scrollLeft` bị kẹp, lần đổi sau lấy tâm sai.

## Các bước
- [x] 1. G1: giữ ngày tâm trong state (cập nhật khi cuộn, `navToday`, `tlJump`), `setZoom` dùng ngày đó. Check Node cho phép tính. Opus 5.5, effort low.
- [x] 2. G2: khảo sát Asana ở Quarters/Half-year/Years; thêm mức zoom (`TL_DAY_PX`, `zooms`, header năm/quý); `TL_DAYS` theo khoảng ngày của việc (tối thiểu như nay) để Months trở lên cuộn được; nút − +. Opus 5.5, effort medium.
- [x] 3. G3: hàm thuần `criticalPath(tasks)` (chuỗi phụ thuộc dài nhất kết thúc ở việc có hạn muộn nhất, theo ngày làm việc nếu dự án bật) ở `helpers.js` + check Node; tô đỏ thanh và mũi tên; công tắc `timeline.critical`. Opus 5.5, effort high.
- [x] 4. G4: `GET /projects/{project}/baseline?date=` (`authorize('view')`) trả `{ task_id: { start, due } }` dựng từ `audit_logs` (đi ngược các dòng sau cuối ngày theo múi giờ người xem); config `timeline.baseline` (ngày) + `timeline.showBaseline`; hộp chọn ngày + Clear trong Options; vẽ thanh mờ. Test PHPUnit: đổi hạn sau ngày baseline, việc tạo sau, việc trong Trash, quyền. Opus 5.5, effort high.
- [x] 5. G5: khảo sát Asana Auto-schedule; công tắc `timeline.autoSchedule`; việc mới tạo trong Timeline nhận ngày theo cách Asana. Opus 5.5, effort medium.
- [x] 6. C1–C3 Calendar Month cuộn liên tục: `calDays`/`calWeeks` dựng theo khoảng tuần (cửa sổ quanh khung nhìn, nới khi cuộn tới mép, giữ vị trí khi nới phía trên); `calTitle` theo tuần ở đầu khung; `navStep`, `navToday` cuộn thay vì đổi `calAt` ở Month; hàng cao cố định, hàng mở theo số việc; kéo thả `dropDay`, "Add task" theo ngày, "N more" giữ nguyên. File: `tasks/view-calendar.js`, `shared/task-view.blade.php`, `tasks/helpers.js` (+ check Node). Kiểm hiệu năng: số phần tử DOM không tăng mãi khi cuộn xa. Opus 5.5, effort high.
- [x] 7. Rà soát (`php-reviewer`, `/code-review`, `impeccable`), E2E (zoom giữ tâm, baseline hiện, Calendar cuộn qua tháng và ‹ ›), `kien-truc-code.md`, `nghiep-vu/04-to-chuc-viec.md`, `progress.md`; gộp `main`.

## Rủi ro
- Dựng baseline từ nhật ký chậm với dự án nhiều việc: một truy vấn lấy dòng `updated` của việc trong dự án sau ngày đó, xử lý ở PHP; cache theo (dự án, ngày) nếu cần.
- Nhật ký gộp 5 phút (BR15.01) không ảnh hưởng vì chỉ cần giá trị cũ của dòng đầu sau ngày baseline.
- Đường găng với phụ thuộc vòng: `TaskDependencyService` đã chặn vòng; hàm vẫn phải dừng an toàn.

## Kết quả (2026-11-28)
- Xong G1–G5, C1–C3; tab Timeline đổi tên Gantt, bỏ nút No date ở Gantt (Asana không có).
- Auto-schedule theo Asana thật (thử trên "Work requests"): việc mới bắt đầu ngày làm việc sau hạn của việc ngay trên, dài 3 ngày làm việc; đầu section thì từ hôm nay (Asana: thứ Bảy → thứ Hai); việc trên không có ngày thì không gán.
- Rà soát: `security-reviewer` không có lỗi nặng; `php-reviewer` báo truy vấn baseline nặng: đã lọc dòng có đổi ngày bằng SQL, đọc từng dòng, truy vấn con, throttle 30/phút.
- Chưa so hình thanh baseline với Asana (dự án Asana thử chưa có lịch sử ngày trước).
