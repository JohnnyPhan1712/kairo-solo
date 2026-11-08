# Thiết kế lại Planner + Schedule theo kiểu Super Productivity

Cập nhật: 2026-11-08. **Đợt 11-07 đã xong (`9a5bf62`); Đợt bổ sung 2026-11-08 (Mục 9–11) đã chốt đặc tả và kế hoạch**, sẵn sàng triển khai code.
Nguồn: ảnh người dùng chụp Super Productivity (SP) ngày 2026-11-07 và khảo sát trực tiếp mã nguồn chính thức `github.com/johannesjo/super-productivity` + web app SP ngày 2026-11-08.

## 1. Ý chính và điểm khác SP
Ba khái niệm tách bạch, không cái nào tự đổi cái nào:

| Khái niệm | Lưu ở | Hiện ở |
|---|---|---|
| **Hạn** (deadline) | `tasks.due_at` (đã có) | Phần 3 của cột ngày; không bao giờ bị lên kế hoạch tự dời |
| **Kế hoạch theo ngày** (chưa có giờ) | `tasks.planned_on` (mới) | Phần 1 của cột ngày |
| **Kế hoạch có giờ** | `time_blocks` (đã có) | Phần 2 của cột ngày, lưới Schedule |

- **Khác SP:** SP lấy ngày của sự kiện iCal làm kế hoạch, deadline đặt riêng và vẫn lên kế hoạch sau deadline được. Kairo: việc từ iCal có **hạn = giờ sự kiện, kế hoạch trống**; lên kế hoạch sau hạn thì cảnh báo (câu hỏi Q3).
- Kế hoạch có giờ thắng kế hoạch theo ngày: tạo khối giờ cho việc thì `planned_on` xóa về rỗng.

## 2. Đã có, dùng lại
- `time_blocks` + kéo dời, kéo giãn, xóa có Undo, "Put in first free slot", khối lỡ (BR21), cảnh báo "late" khi khối kết thúc sau hạn (BR19), cảnh báo chồng (BR18).
- `calendar_events` là khối bận; `calendar_events.task_id` nối sự kiện với việc đã tạo. `IcsSyncService::convert` **đã chống trùng đúng ý**: sự kiện đã có việc (không tính việc trong Trash) thì trả việc cũ, xóa việc vào Trash thì thêm lại được. Việc tạo ra có hạn = giờ bắt đầu sự kiện (cả ngày: 23:59).
- `calendar_sources.send_to_inbox`, `working_hours` (giờ làm việc từng thứ), lưới FullCalendar có `businessHours`, hàng Due, danh sách Waiting.

## 3. Dữ liệu cần thêm (Nhóm 1, migration mới, không cần `migrate:fresh`)
| Cột | Kiểu | Ý nghĩa |
|---|---|---|
| `tasks.estimate_minutes` | int, null | Thời lượng ước tính ("1h 15m"); sửa bằng cách bấm vào số thời lượng |
| `tasks.planned_on` | date, null | Ngày định làm, chưa có giờ |
| `calendar_events.hidden_at` | timestamp, null | "Hide" sự kiện khỏi Planner và Schedule (không đụng nguồn, đồng bộ lại không bỏ ẩn) |

## 4. Màn Planner (mới)
```
[Waiting ▸] [From previous days] [☀ Sat 11/7      ] [Sun 11/8 ] ... (7 ngày, cuộn ngang)      [Panel lịch]
             1h 15m               Planned 1h15/8h
             □ Việc A   1h 15m    ▬▬▬───────────
             Calendar · Inbox     PHẦN 1  chưa có giờ
                                    No tasks
                                    + Add
                                  PHẦN 2  ⏰ có giờ
                                    6:00PM □ Việc tự tạo      –
                                    9:30PM □ Business Data  1h15
                                    7:30AM 📅 Hoạch định...  3h15  (khối bận, bấm: Create as task / Hide)
                                  PHẦN 3  ⚑ hạn
                                    11:59PM □ Nộp dataset  (Calendar)
```
- **Đầu cột:** thứ, ngày; `Planned: X / Available: Y` và thanh tiến độ (xanh, quá Available thì đỏ).
  - Available = giờ làm việc của ngày trừ giờ bận (sự kiện có độ dài, chưa ẩn, nằm trong giờ làm).
  - Planned = tổng `estimate_minutes` của phần 1 (chưa ước tính thì tính 0, hiện "–") + tổng độ dài khối giờ của phần 2.
- **Phần 1, chưa có giờ:** việc có `planned_on` = ngày đó. "No tasks" khi trống; **+ Add** tạo nhanh việc vào My tasks với `planned_on` = ngày đó.
- **Phần 2, có giờ:** khối giờ và sự kiện bận của ngày, xếp theo giờ: giờ, ô tick (sự kiện bận thì icon lịch), tiêu đề, chip nguồn, thời lượng.
- **Phần 3, hạn:** việc chưa xong có `due_at` trong ngày, kể cả việc đã có kế hoạch ngày khác (chỉ để nhìn, không tính vào Planned). Sự kiện iCal kiểu điểm (Moodle "is due") chưa thành việc cũng hiện ở đây, bấm ra menu Create as task / Hide.
- **From previous days:** chỉ hiện khi có việc chưa xong mà `planned_on` < hôm nay hoặc có khối lỡ (BR21); đầu cột là tổng thời lượng. Kéo sang cột ngày để lên lại kế hoạch.
- **Một dòng việc:** tiêu đề; chip nơi chứa (My tasks hoặc tên dự án), **Inbox** nếu việc còn ở Inbox, **Calendar** nếu tạo từ `.ics` (`source = ics`); thời lượng bấm để sửa (phần 1 sửa estimate, phần 2 sửa độ dài khối).
- **Kéo thả:** giữa các cột (phần 1 đổi `planned_on`; phần 2 dời khối sang ngày đó, giữ giờ); từ Waiting vào cột (đặt `planned_on`).
- **Waiting** (đã có, thu gập được): việc chưa có kế hoạch nào.

## 5. Màn Schedule (lưới hiện có, nâng cấp)
- Giữ Day / Week, kéo dời, kéo giãn, kéo sang ngày khác, vạch NOW, hàng Due.
- **Rê chuột vào ô trống** hiện khung "+ click to create task" kèm giờ (bước 15 phút); bấm thì gõ tiêu đề, tạo việc My tasks + khối giờ dài bằng estimate (mặc định 60 phút).
- Vạch **Work End** và tô mờ ngoài giờ làm (`businessHours` đã có, thêm nhãn).
- Việc phần 1 (`planned_on`, chưa giờ) hiện ở hàng all-day của ngày; kéo xuống lưới để gán giờ.
- Bấm khối bận: menu **Create as task / Hide**.

## 6. Panel lịch (bên phải, dùng chung Planner và Schedule)
- Một tab cho mỗi nguồn `.ics` (chữ viết tắt từ tên nguồn); ⚙ mở Settings > Calendars; ⊕ thêm nguồn.
- Danh sách sự kiện sắp tới (14 ngày), nhóm theo ngày: `+  giờ – tiêu đề`.
- **+** gọi `POST /calendar-events/{event}/convert` (đã có): việc có hạn = giờ sự kiện, chưa có kế hoạch.
  - Đã có việc (không nằm trong Trash): không tạo thêm, toast "Already added" kèm nút Open; dòng hiện ✓ thay cho +.
  - Việc đã vào Trash: + dùng lại được.
  - Nguồn bật Send to Inbox: sự kiện đã tự vào Inbox nên dòng hiện chip "Inbox".

## 7. Câu hỏi, người dùng trả lời (2026-11-07), rủi ro, đề xuất
Bảng là vòng bàn bạc; chỗ khác với bảng thì theo "Chốt cuối" bên dưới.

| # | Người dùng trả lời | Rủi ro, vấn đề phát sinh | Đề xuất chốt |
|---|---|---|---|
| Q1 | Inbox chỉ để phân loại; chỉ việc `todo` mình phụ trách (My tasks, hoặc việc dự án đã giao cho mình và đã nhận) mới lên kế hoạch | Hạn nộp còn nằm ở Inbox sẽ không hiện trên Planner, dễ sót. Giao lại việc dự án cho người khác thì `planned_on` của người cũ phải xóa (như khối giờ ở BR03). Nút + ở panel lịch hiện chuyển thẳng sang My tasks (bỏ qua Inbox) | Giữ đúng BR03, BR17. Phần 3 (hạn) hiện cả mục Inbox có hạn, **chỉ xem**, chip Inbox, nút Convert. Giao lại, bỏ giao thì xóa `planned_on`. + ở panel = Convert vào My tasks như nút Convert của Inbox |
| Q2 | Sự kiện lặp (buổi học) chỉ là khối bận, không thành việc; sự kiện hạn nộp thì convert được | Có trường hợp nguồn xuất từng buổi học thành sự kiện lẻ (không có RRULE), khi đó "lặp" không nhận ra. Sự kiện lẻ có độ dài (lịch thi, họp một lần) không rõ thuộc loại nào | Chia theo **độ dài**, không theo lặp: sự kiện kiểu hạn (không có độ dài, đã nhận ra ở Phần F) mới Create as task; sự kiện có độ dài (lặp hay không) luôn là khối bận. Đồng thời sự kiện có độ dài **không vào Inbox** (gộp với mục "Buổi học lặp lại không vào Inbox" của `yeu-cau-cai-tien.md`) |
| Q3 | Chặn lên kế hoạch sau hạn; vướng thì cảnh báo đỏ | (1) Hạn kiểu Moodle 12:00 AM nghĩa là 00:00 đầu ngày, nên cả ngày đó bị chặn. (2) Hạn bị đổi sớm hơn **sau khi** đã lên kế hoạch (chủ dự án đổi) thì không chặn được. (3) Việc đã quá hạn không lên lại kế hoạch được, kẹt ở From previous days. (4) "Put in first free slot", Reschedule phải chỉ tìm trước hạn. (5) Đổi BR19 và test hiện có | **Chặn** khi tạo, dời, kéo: khối giờ phải kết thúc trước hạn, ngày kế hoạch phải bắt đầu trước hạn. **Cảnh báo đỏ** (không chặn) cho trường hợp (2) và cho việc đã quá hạn (3). Tìm ô trống chỉ trong khoảng trước hạn; không còn thì báo "No free slot before the due date" |
| Q4 | Một trang, chưa chắc có hợp lý không | Trang nặng nếu tải FullCalendar (~280 KB) cả khi xem Planner; hai chế độ phải đọc chung dữ liệu; mobile không hiện được 7 cột | Hợp lý: một trang `/schedule`, nút chuyển Planner / Schedule, nhớ chế độ trên URL (`?mode=`) và localStorage; chỉ tải FullCalendar khi mở Schedule; mobile Planner hiện 1 cột, vuốt qua ngày. Thanh bên và chương 2 ít phải đổi |
| Q5 | Show hidden trong panel lịch hợp lý | Ẩn một buổi học lặp thì phải ẩn cả chuỗi hay từng buổi. Sự kiện ẩn có còn tính là bận không | Menu Hide: "Hide this event" và, với sự kiện lặp, "Hide all in series". Sự kiện ẩn không tính bận (không trừ Available, ô trống được xếp vào). Đồng bộ cập nhật theo (nguồn, UID, recurrence_id) nên cờ ẩn giữ được qua mỗi lần Sync. Bỏ ẩn: "Show hidden (n)" trong panel lịch |
| Q6 | (mới) Ảnh hộp "+ Add" của SP: ô `A task title #tag @16:00 t25m`, thanh Inbox, Estimate | Kairo không có tag; cú pháp gõ tắt người mới không biết | Hộp + Add: ô tiêu đề hiểu `@16:00` (tạo khối giờ lúc đó, dài bằng estimate hoặc 60 phút) và `t25m` (estimate); chip dự án (mặc định My tasks, chỉ dự án mình Chủ dự án hoặc Biên tập, giao cho mình); bỏ `#tag` |

## 8. Kế hoạch triển khai theo đợt
Mỗi đợt xong là chạy được trên `php artisan serve` (có migration thì `php artisan migrate`, sau đó `npm run build`).

| Đợt | Việc | Model / effort đề xuất |
|---|---|---|
| 0 | Chốt mục 7; sửa chương 2 `.md` (UC22–UC24, thêm Planner; BR17, BR19, BR21, BR25; FR24–FR26; bảng `tasks`, `calendar_events`), `decision.md` | Opus 5.5, medium |
| 1 | Nền (Nhóm 1): migration 3 cột; `PATCH /tasks` nhận `estimate`, `planned_on`; `PATCH /calendar-events/{event}` ẩn/bỏ ẩn; `PlannerService::days(from, to)` trả từng ngày (3 phần, From previous days, Planned, Available); test | Opus 5.5, high |
| 2 | Giao diện Planner: cột ngày, 3 phần, + Add, sửa thời lượng, kéo giữa cột và từ Waiting, menu sự kiện bận | Opus 5.5, high |
| 3 | Lưới Schedule: click-to-create, hàng all-day cho `planned_on`, nhãn Work End, menu sự kiện bận | Opus 5.5, medium |
| 4 | Panel lịch: tab nguồn, danh sách sự kiện, + có chống trùng, Show hidden | Opus 5.5, medium |
| 5 | Mockup `_planner`, Word chương 2, thử tay, chụp minh chứng | Sonnet, medium |
| Sau | "Plan my day" tự xếp theo estimate và hạn, "Replan from now" (`yeu-cau-cai-tien.md`) | Chưa chốt |

**Chốt cuối (người dùng, 2026-11-07):** Q1, Q2, Q4 theo cột "Đề xuất chốt". Riêng:
- **Q3:** chặn khi tạo, dời, kéo; cảnh báo đỏ khi hạn bị đổi sớm hơn sau đó và với việc đã quá hạn. Nút "Put in first free slot", Reschedule, Reschedule all (đã có, BR17, BR21; chưa rõ SP có nút tương đương không) **giữ lại** và chỉ tìm ô trống trước hạn. Lý do: nếu không giới hạn thì nút sẽ đặt khối mà máy chủ từ chối; sửa chỉ là lấy mốc cuối = min(14 ngày, hạn).
- **Q5:** chỉ "Hide this event" (như SP), không ẩn cả chuỗi. Bỏ ẩn bằng "Show hidden (n)" trong panel lịch. Sự kiện ẩn không tính bận. Môn đã bỏ thì ẩn từng buổi hoặc gỡ ở nguồn; cần ẩn cả chuỗi thì xét sau.
- **Q6:** không chép cú pháp SP. Hộp "+ Add" của cột ngày theo kiểu Kairo: ô tiêu đề (Enter tạo, hộp vẫn mở cho việc tiếp theo), chip dự án (mặc định My tasks, chỉ dự án mình Chủ dự án hoặc Biên tập, việc giao cho mình), ô Estimate; `planned_on` = ngày của cột. Không `@giờ`, `t25m`, `#tag`.

---

## 9. Đợt cải tiến bổ sung (2026-11-08) — Đối chiếu mã nguồn Super Productivity & Chốt đặc tả

### 9.1. Kết quả đối chiếu mã nguồn `github.com/johannesjo/super-productivity`
Qua khảo sát trực tiếp mã nguồn SP (`src/app/features/planner`, `src/app/features/schedule`, `src/app/features/right-panel`, `src/app/features/tasks/task-detail-panel`):
1. **Cách SP tách `Planned` và `Deadline`**:
   - Trong `task.model.ts`, SP có 2 cặp trường riêng: `dueDay` / `dueWithTime` (ngày/giờ dự kiến làm — icon `alarm` / `wb_sunny`) và `deadlineDay` / `deadlineWithTime` (hạn chót — icon lá cờ `flag`).
   - Trên `Planner` (`planner-day.component.html`), mỗi cột ngày chia làm 3 vùng: **(1) Việc dự kiến làm trong ngày (chưa gắn giờ) + nút `+ Add`**, **(2) Vùng `scheduled` (icon `alarm`): gộp chung khối giờ của việc và sự kiện lịch `.ics` có giờ**, **(3) Vùng `deadlines` (icon `flag`): liệt kê các việc có hạn chót rơi vào ngày đó**.
   - Trên `Schedule` (`schedule-week.component.html` & `schedule-month.component.html`), SP không vẽ thẻ deadline tràn vào lưới giờ mà hiển thị **huy hiệu lá cờ nhỏ (`deadline-badge`: icon `flag` + số lượng, rê chuột hiện tên các việc tới hạn)** ngay trên góc tiêu đề của mỗi ngày.
2. **Điểm hạn chế của SP mà Kairo cải tiến tốt hơn**:
   - Trong SP, mục `planner-deadline-task` ở vùng lá cờ `Deadlines` **không kéo-thả được** (chỉ bấm mở hộp sửa hạn) và SP **không có ràng buộc** ngăn lên kế hoạch trễ hơn hạn chót.
   - Trong Kairo: đa số công việc của sinh viên (từ Moodle `.ics`, dự án nhóm) đều có sẵn `due_at`. Kairo cho phép **kéo trực tiếp thẻ việc từ vùng Lá cờ `Due` (Phần 3) thả lên vùng kế hoạch (Phần 1)** của chính ngày đó hoặc các ngày trước đó, giữ nguyên dòng hạn ở vùng `Due` (kèm nhãn báo đã lên lịch), đồng thời **chặn cứng và cảnh báo (BR43)** nếu kéo thả sang ngày sau hạn chót.
   - Với các việc chưa có kế hoạch (đặc biệt là việc không có `due_at` hoặc cần kéo thả vào lưới giờ `Schedule`), thay vì giữ cột `Waiting` `340px` cố định chiếm chỗ như bản 11-07 hay nhét ô tìm kiếm vào nút `+ Add` như SP, Kairo dùng **khay đóng/mở `Unscheduled (n)`** trên thanh công cụ (đồng bộ hoàn toàn với khay `No date (n)` của tab `Calendar` trong `My tasks` / `Project`).

---

### 9.2. Đặc tả chi tiết 5 hạng mục cải tiến (Đã chốt 2026-11-08)

#### Hạng mục 1: Tách `Planner` và `Schedule` thành 2 view độc lập trên Sidebar (Nhóm 1 + Nhóm 2)
- **Điều hướng thanh bên (`resources/views/components/app-shell.blade.php`, `shell.blade.php`)**:
  - Tách mục `Schedule` cũ thành 2 mục độc lập đứng liền nhau trong nhóm cá nhân (`Home`, `My tasks`, `Inbox`, **`Planner`**, **`Schedule`**):
    1. **`Planner`** (`href="/planner"`, icon `calendar-range`, `$active === 'planner'`): Bảng lập kế hoạch theo ngày (cột `From previous days` + 7 cột ngày từ hôm nay).
    2. **`Schedule`** (`href="/schedule"`, icon `calendar-days`, `$active === 'schedule'`): Lưới lịch time-blocking (`Day | Week | Month`).
- **Route & Controller (`routes/modules/planner.php`, `app/Http/Controllers/PlannerController.php`)**:
  - `GET /planner` (`name('planner')`): trả về view trang `Planner` (`active = 'planner'`, `title = 'Planner'`). Không nạp/khởi tạo FullCalendar trên trang `/planner`.
  - `GET /schedule` (`name('schedule')`): trả về view trang `Schedule` (`active = 'schedule'`, `title = 'Schedule'`, `?view=day|week|month`, mặc định `week`).
  - Xóa partial `resources/views/planner/partials/view-switch.blade.php` (không còn nút chuyển `Planner | Schedule` bên trong trang).
- **Tách phụ thuộc JS (`resources/js/tasks.js`, `resources/js/planner.js`)**:
  - Trong `Alpine.data('plannerBoard')` (`tasks.js`), khi sửa thời lượng khối giờ (`saveLen`) hoặc kéo khối giờ sang cột ngày khác (`drop` với `d.kind === 'block'`), cập nhật trực tiếp `st.blocks` và gọi `window.plannerSync` (`PATCH /time-blocks/{id}`) thay vì bắt buộc gọi qua `window.__kairoPlanner.grid` của FullCalendar.

#### Hạng mục 2: Bổ sung chế độ xem Tháng (`Month view`) cho `Schedule` & Huy hiệu Lá cờ `Due` (Nhóm 2)
- **Phân định mục đích giữa 2 lịch Tháng**:
  - **Tab `Calendar` của `My tasks` / `Project`**: Theo dõi công việc theo **Hạn chót (`due_at`)**.
  - **Chế độ `Month` của `Schedule` (`/schedule?view=month`)**: Chỉ theo dõi **Kế hoạch tự lên (`time_blocks` + `planned_on`) và Lịch bận (`.ics`)**; **ẩn các thẻ hạn chót (`due_at`)** trên lưới để không trộn lẫn hạn nộp với lịch làm việc.
- **Huy hiệu Lá cờ hạn chót (`deadline-badge`) trên tiêu đề ngày của `Schedule` (`Day` / `Week` / `Month`)**:
  - Ở cả 3 chế độ `Day`, `Week`, `Month` của `Schedule`:
    - Không hiển thị các thẻ việc `kind === 'due'` trên hàng `all-day` hay trong danh sách sự kiện của ô ngày. (Riêng các sự kiện `.ics` kiểu điểm `point` chưa convert vẫn hiển thị hoặc xem qua khay `Calendars`).
    - Trên **tiêu đề cột ngày (`Day` / `Week` — `dayHeaderContent`)** và **góc trên bên trái cạnh số ngày của ô `Month` (`dayCellContent`)**: nếu ngày đó có $k \ge 1$ công việc chưa xong của mình tới hạn (`due_at` rơi vào ngày đó), hiển thị huy hiệu nhỏ gồm **icon lá cờ (`flag`) + số lượng $k$** (màu cảnh báo nhẹ/đỏ nếu quá hạn), khi rê chuột vào (`title` / tooltip) hiện danh sách tên các công việc tới hạn kèm giờ hạn.
- **Tương tác trên `Schedule Month view` (`dayGridMonth` trong `resources/js/planner.js`)**:
  - Bộ chuyển chế độ trên thanh công cụ `Schedule`: `Day | Week | Month` (`timeGridDay`, `timeGridWeek`, `dayGridMonth`).
  - Mỗi ô ngày hiển thị: các khối giờ `time_blocks` (kèm giờ bắt đầu), các việc đã gán `planned_on` vào ngày đó (chưa có khối giờ, hiện dạng thanh cả ngày), và các sự kiện lịch bận `.ics` (chưa ẩn). Tối đa hiển thị gọn (`dayMaxEvents: 3`, vượt quá hiện `+n more`).
  - **Kéo-thả**:
    - Kéo một việc từ khay `Unscheduled` thả vào ô ngày `YYYY-MM-DD` trên `Month view`, hoặc kéo một việc có `planned_on` từ ô ngày này sang ô ngày khác: gán `t.planned = YYYY-MM-DD` (kiểm tra ràng buộc `BR43` — nếu ô ngày đích nằm sau `t.due` thì chặn lại và báo toast lỗi).
    - Kéo một khối giờ (`time_blocks`) sang ô ngày khác trên `Month view`: giữ nguyên giờ bắt đầu/kết thúc, chỉ đổi ngày sang ô ngày đích (kiểm tra `BR43`).
  - **Bấm số ngày (`navLinks: true`, `navLinkDayClick`)**: Bấm vào con số ngày ở góc ô tháng sẽ chuyển ngay sang chế độ `Day` (`timeGridDay`) của đúng ngày đó để xếp khung giờ chi tiết.

#### Hạng mục 3: Bỏ cột `Waiting` cố định → Kéo-thả từ Lá cờ `Due` trên `Planner` + Khay đóng/mở `Unscheduled (n)` (Nhóm 2)
```
+---------------------------------------------------------------------------------------------------+
| Planner                                             [Unscheduled (4)]  [Calendars]                |
+---------------------------------------------------------------------------------------------------+
| [From previous days]  [☀ Sun 11/8 Today     ]  [Mon 11/9             ]  ...   | Unscheduled     X |
|  1 task · 1h 00m       Planned: 1h 15m / 8h     Planned: 0m / 8h              | [All projects  v] |
|  [================]    [====------------]       [--------------------]        | ----------------- |
|  □ Bài tập chương 3    PHẦN 1: Kế hoạch ngày    PHẦN 1: Kế hoạch ngày         | □ Thiết kế ERD    |
|                        □ Ôn tập giữa kỳ  1h15   No tasks                      |   IS207 · Due T6  |
|                        + Add                    + Add                         |   60m        [📅+]|
|                                                                               | □ Viết báo cáo    |
|                        PHẦN 2: ⏰ Scheduled      PHẦN 2: ⏰ Scheduled           |   My tasks · No   |
|                        07:30 📅 Hệ CSDL  3h15   09:00 □ Làm lab 3      2h00   |   due · 45m  [📅+]|
|                                                                               |                   |
|                        PHẦN 3: ⚑ Due            PHẦN 3: ⚑ Due                 |                   |
|                        11:59 PM □ Nộp bài tập   11:59 PM □ Làm lab 3          |                   |
|                          [IS207] (Kéo lên được)   [IS207] [Planned 11/9]      |                   |
+---------------------------------------------------------------------------------------------------+
```
1. **Xóa cột `Waiting` `340px` cố định bên trái**:
   - Giao diện mặc định của cả `/planner` và `/schedule` rộng 100% khung nhìn.
   - Bỏ hẳn nhóm `<details>Scheduled</details>` trùng lặp bên trong `Waiting` cũ.
   - Giữ thanh cảnh báo `Missed plans` (kèm nút `Reschedule` / `Reschedule all`) thành một dải banner gọn phía trên lưới `Schedule` khi có khối giờ bị lỡ (`BR21`), và ở cột `From previous days` trên `Planner`.
2. **Kéo-thả trực tiếp từ Phần 3 (`⚑ Due`) trên `Planner` + Ràng buộc `BR43`**:
   - Mỗi cột ngày của `Planner` giữ bố cục 3 phần từ trên xuống:
     - **Phần 1 (Kế hoạch ngày — chưa gắn giờ)**: Việc có `planned_on` thuộc ngày đó + nút `+ Add` (chỉ dùng để tạo việc mới).
     - **Phần 2 (`⏰ Scheduled`)**: Các khối giờ `time_blocks` và sự kiện lịch bận `.ics` có độ dài trong ngày, xếp theo thứ tự giờ bắt đầu.
     - **Phần 3 (`⚑ Due`)**: Các việc `todo` của mình có hạn chót `due_at` rơi vào ngày đó + mục Inbox có hạn + sự kiện `.ics` kiểu điểm (`point`) chưa convert.
   - **Thao tác kéo từ Phần 3 (`⚑ Due`)**:
     - Mọi dòng việc `todo` của mình (không phải milestone) trong Phần 3 (`⚑ Due`) đều cho phép kéo (`draggable="true"`).
     - Khi kéo một dòng từ Phần 3 (`⚑ Due`) thả vào cột ngày `D` (cùng ngày hoặc ngày trước đó):
       - Gán `planned_on = D` (nếu việc chưa có khối giờ trong ngày `D`), việc xuất hiện ở Phần 1 của cột ngày `D`.
       - **Dòng ở Phần 3 (`⚑ Due`) của ngày hạn chót VẪN GIỮ NGUYÊN KHÔNG MẤT** (vì `due_at` không đổi).
       - Trên dòng ở Phần 3 (`⚑ Due`): nếu việc đã được lên kế hoạch (`planned_on` hoặc có `time_blocks` ở hiện tại/tương lai), hiển thị thêm một badge nhỏ (ví dụ: `Planned` hoặc `Planned 11/9`, chữ dịu hơn) để phân biệt rõ với việc chưa được lên kế hoạch.
   - **Ràng buộc cứng `BR43` khi kéo-thả**:
     - Khi bắt đầu kéo một việc có hạn chót `t.due` (`dragstart` lưu `draggingDue = dueAt(t.due)`): mọi cột ngày trên `Planner` (hoặc ô ngày trên `Schedule`) có thời điểm bắt đầu ngày $\ge \text{dueAt}(t.\text{due})$ sẽ bị làm mờ (`opacity-50`) và hiện viền cảnh báo đỏ khi rê qua.
     - Nếu người dùng vẫn thả vào ngày/khung giờ sau `t.due`: chặn thao tác và bật toast cảnh báo `"Cannot plan “...” after its due date."`.
3. **Khay đóng/mở `Unscheduled (n)` trên thanh công cụ `Planner` và `Schedule`**:
   - Trên thanh công cụ góc phải của cả `Planner` và `Schedule` (đứng cạnh nút `Calendars`), đặt nút **`Unscheduled (n)`** (kiểu dáng và cơ chế đóng/mở giống hệt nút `No date (n)` ở tab `Calendar` của `My tasks` / `Project` trong `resources/views/mockup/_task-view.blade.php`).
   - Mặc định khay `Unscheduled` **đóng**. Mở khay `Unscheduled` sẽ tự đóng khay `Calendars` (và ngược lại) để không chiếm diện tích.
   - **Nội dung bên trong khay `Unscheduled`**:
     - Chỉ liệt kê các việc `todo` mình phụ trách (không phải milestone) **chưa có kế hoạch** (`!t.planned` và chưa có `time_blocks` ở hiện tại/tương lai). Trên màn `Schedule` (`Day`/`Week`), có thêm nhóm nhỏ ở đầu cho các việc **đã chọn ngày `planned_on` nhưng chưa gắn khung giờ** để tiện kéo vào lưới giờ.
     - Có dropdown lọc nhanh theo dự án (`All projects`, `My tasks`, từng dự án).
     - Mỗi dòng hiển thị: tiêu đề (bấm mở `detail-panel`), chip dự án/`My tasks`, nhãn hạn `Due ...` (hoặc `No due date`), thời lượng ước tính (`estimate_minutes`), nút **`Schedule in first free slot` (`calendar-plus`)**, và cho phép **kéo-thả** thẳng vào cột ngày `Planner` hoặc lưới giờ / ô ngày `Schedule`.

#### Hạng mục 4: Đồng bộ `detail-panel` cho `My tasks` + bổ sung dòng `Planned` (Nhóm 2)
```
+-----------------------------------------------------------------------+
| [✓ Mark complete]                                     [⤢] [•••] [✕]   |
+-----------------------------------------------------------------------+
| Làm bài tập lớn chương 3                                              |
|                                                                       |
| Assignee        (H) Huy Phan                                          |
| Due date        [📅 12 Nov 2026, 23:59]  [✕]                          |
| Planned         [📅 09 Nov 2026] [✕]  ·  09:00–10:30 (90m)  [📅+ Auto]|
| Dependencies    + Add dependency                                      |
|                                                                       |
| Project                                                               |
| [▾] [■ My tasks ▾]  [Do today ▾]                                      |
| +---------------------------+---------------------------------------+ |
| | # Effort                  | 3                                     | |
| | ◉ Priority                | [High]                                | |
| +---------------------------+---------------------------------------+ |
+-----------------------------------------------------------------------+
```
Sửa trong `resources/views/components/detail-panel.blade.php`:
1. **Đổi nhãn tiêu đề và vị trí**:
   - Đổi tiêu đề mục dự án từ `Projects <span class="num text-fg-3">1</span>` → **`Project`** (bỏ số `1`, dùng số ít vì mỗi việc chỉ thuộc tối đa 1 dự án).
   - Đổi nhãn vị trí khi việc không thuộc dự án (`!t.project`) từ `'Only me (no project)'` → **`'My tasks'`** (ở cả nút hiển thị lẫn mục đầu tiên trong dropdown chọn dự án).
2. **Đồng bộ chọn Section và bảng Custom fields 40/60 cho `My tasks`**:
   - Gỡ bỏ dropdown chọn section của `My tasks` đang đặt lệch ở bên phải dòng `Assignee` (dòng 103–117 cũ).
   - Đặt dropdown chọn Section của `My tasks` (*Recently assigned, Do today, Do next week, Do later*...) **ngay bên phải nút `My tasks` trong dòng `Project`** — cùng một vị trí, kiểu chữ xám nhỏ `text-[12px] text-fg-2` và hành vi như dropdown Section của việc thuộc Project!
   - Nút mũi tên thu/mở (`fold`) ở đầu dòng `Project` luôn hiển thị khi việc thuộc Project hoặc có custom fields (`x-show="t.project || $store.tasks.taskFields(t).length"`).
   - Chuyển toàn bộ các thuộc tính tùy biến cá nhân (`f.scope === 'my'`, tạo trong `My tasks`) từ danh sách `<dl>` phía trên xuống **bảng 2 cột 40/60 có kẻ khung** ngay dưới dòng `Project: My tasks` (dùng chung `$store.tasks.taskFields(t)` với việc thuộc Project; khi xem việc thuộc Project mà có thêm field cá nhân thì hiện icon ổ khóa `lock` nhỏ cạnh tên field cá nhân).
3. **Bổ sung dòng `Planned` ngay dưới `Due date` (học từ `task-detail-panel` của Super Productivity)**:
   - Hiển thị cho các việc `todo` mình phụ trách (`!t.inbox && !t.pending && !t.milestone && t.assignee === $store.tasks.me`):
     - Bộ chọn ngày kế hoạch (`<x-date-picker model="t.planned" ::max="t.due ? t.due.slice(0, 10) : ''" placeholder="Set planned date" />`) để đặt hoặc xóa nhanh `planned_on` (tự động giới hạn `:max` theo ngày hạn chót `t.due` đúng luật `BR43`).
     - Nếu việc đã có các khối giờ (`time_blocks`), hiển thị tóm tắt khung giờ kế tiếp/trong ngày kèm nút xóa nhanh hoặc nút `Put in first free slot` (`calendar-plus`).

#### Hạng mục 5: Cơ chế mở Panel chi tiết chia màn hình (`split-screen`) trên các view dạng Lịch (Nhóm 2)
- **Quy tắc phân biệt theo màn hình**:
  - **Chế độ Chia màn hình (`Split-screen` / `side-by-side`)**: Áp dụng khi đang ở **`Schedule` (`/schedule` — cả `Day`, `Week`, `Month`)** và khi đang ở **tab `Calendar` của `My tasks` (`/my-tasks`) hoặc `Project` (`/projects/{project}`)**.
  - **Chế độ Che phủ (`Overlay`)**: Giữ nguyên như hiện tại khi đang ở **`Planner` (`/planner`)**, các tab **`List`, `Board`, `Timeline`, `Dashboard`, `Messages`, `Pages`**, hoặc khi người dùng bấm nút phóng to toàn màn hình (`full = true`) trên `detail-panel`.
- **Cơ chế bố cục và co giãn (`app-shell.blade.php`, `shell.blade.php`, `detail-panel.blade.php`, `planner.js`)**:
  - Trong `app-shell.blade.php` và `shell.blade.php`, bọc vùng `<main>` và `{{ $panel }}` trong một flex container ngang (`div class="flex-1 min-h-0 flex overflow-hidden relative"`).
  - Thêm cờ reactive `$store.tasks.splitPanel` (bằng `true` khi ở trang `/schedule` hoặc khi tab đang mở của `taskView` là `calendar`).
  - Trong `detail-panel.blade.php`:
    - Khi `$store.tasks.splitPanel && !full`: `<aside>` dùng class `relative shrink-0 h-full z-20 border-l border-line bg-panel` (chiếm chiều ngang thật trong flex container, đẩy `<main class="flex-1 min-w-0">` co lại sang bên trái, không đổ bóng đè lên lịch). Vẫn giữ nguyên thanh kéo giãn cạnh trái (`440px` đến `50vw`).
    - Khi `!$store.tasks.splitPanel || full`: `<aside>` giữ nguyên class `fixed right-0 bottom-0 top-12 z-30 shadow-[-12px_0_28px_-8px_rgba(0,0,0,0.5)]` (che phủ overlay).
  - Trong `resources/js/planner.js`: gắn `ResizeObserver` lên phần tử lưới `gridEl` để mỗi khi vùng `<main>` co lại hoặc giãn ra (do mở/đóng `detail-panel`, mở/đóng khay `Unscheduled`/`Calendars`, hoặc kéo thanh resize của `detail-panel`), FullCalendar tự động gọi `cal.updateSize()` mượt mà ngay lập tức.

---

## 10. Kế hoạch triển khai đợt 2026-11-08 (Chia làm 4 bước gọn, chạy được ngay sau mỗi bước)

| Bước | Nội dung công việc | File tác động chính |
|---|---|---|
| **Bước 1** | **Đồng bộ `detail-panel` cho My tasks + dòng `Planned` + `#13 Duplicate task` & Cơ chế `Split-screen` trên view Lịch** (Hạng mục 4 & 5):<br>- Sửa `detail-panel.blade.php`: đổi `Projects 1` → `Project`, `Only me (no project)` → `My tasks`, chuyển dropdown Section của My tasks xuống cạnh `My tasks`, gộp custom fields cá nhân vào bảng 40/60 có nút thu/mở, thêm dòng `Planned` dưới `Due date` (có giới hạn `max` theo `due_at`).<br>- Thêm mục **`Duplicate task`** (`#13`) vào menu `...` của `detail-panel` (`POST /tasks/{task}/duplicate` trong `TaskController` & `TaskService::duplicate`, nhân bản việc kèm subtasks và custom fields).<br>- Sửa `app-shell.blade.php`, `shell.blade.php`, `tasks.js`, `planner.js`: bật `split-screen` cho `detail-panel` khi ở `Schedule` và tab `Calendar` (My tasks/Project), giữ `overlay` ở `Planner` và `List/Board/Timeline`; thêm `ResizeObserver` gọi `cal.updateSize()`. | `resources/views/components/detail-panel.blade.php`<br>`resources/views/components/app-shell.blade.php`<br>`resources/views/components/shell.blade.php`<br>`app/Services/TaskService.php`<br>`app/Http/Controllers/TaskController.php`<br>`resources/js/tasks.js`<br>`resources/js/planner.js` |
| **Bước 2** | **Tách `Planner` (`/planner`) và `Schedule` (`/schedule`) + Khay `Unscheduled (n)` + Kéo từ `Due` trên Planner** (Hạng mục 1 & 3):<br>- Thêm route `GET /planner` (`PlannerController::planner`), thêm mục `Planner` trên sidebar (`app-shell`, `shell`), tách view `planner/index.blade.php` và `planner/schedule.blade.php`, gỡ `view-switch.blade.php`.<br>- Bỏ cột `Waiting` 340px cố định và nhóm `Scheduled` trùng lặp; chuyển thành khay đóng/mở `Unscheduled (n)` trên thanh công cụ của `Planner` và `Schedule`.<br>- Trên `Planner`: hoàn thiện kéo-thả từ Phần 3 (`⚑ Due`) lên vùng kế hoạch (giữ nguyên dòng ở `Due` kèm badge `Planned ...`, làm mờ/chặn cột sau `due_at` theo `BR43`); tách `plannerBoard` không phụ thuộc FullCalendar. | `routes/modules/planner.php`<br>`app/Http/Controllers/PlannerController.php`<br>`resources/views/planner/`<br>`resources/views/mockup/_planner.blade.php`<br>`resources/js/tasks.js`<br>`resources/js/planner-days.js` |
| **Bước 3** | **Bổ sung `Month view` cho `Schedule` + Huy hiệu Lá cờ `Due` + Cập nhật Test & Báo cáo Chương 2** (Hạng mục 2):<br>- Bật `dayGridMonth` (`Day | Week | Month`) trong `planner.js` và `_planner.blade.php`.<br>- Ẩn thẻ `kind === 'due'` trên lưới `Schedule`; thêm huy hiệu lá cờ (`flag` + số lượng + tooltip tên việc tới hạn) lên tiêu đề cột ngày (`Day`/`Week`) và góc ô ngày (`Month`).<br>- Hỗ trợ kéo việc từ khay `Unscheduled` thả vào ô ngày `Month` (gán `planned_on`, kiểm tra `BR43`) và bấm số ngày mở `Day` view.<br>- Chạy và cập nhật bộ test (`ScheduleTest.php`, `PlanningTest.php`, `planner-days.check.mjs`), đồng bộ mô tả trong `docs/reports/` Chương 2. | `resources/js/planner.js`<br>`resources/views/mockup/_planner.blade.php`<br>`tests/Feature/Planner/ScheduleTest.php`<br>`tests/Feature/Planner/PlanningTest.php`<br>`resources/js/planner-days.check.mjs`<br>`docs/reports/` |
| **Bước 4** | **Dọn 4 mục nhỏ backend + Test**:<br>- `IcsExportService`: lịch xuất `.ics` chỉ còn hạn chót (`Due: ...`) của việc `todo` mình phụ trách, bỏ xuất khối giờ `time_blocks`.<br>- `MyTasksService`: sửa truy vấn `blocks` để việc `todo` luôn lấy đủ khối giờ quá khứ (không bị cắt `Missed` sau 14 ngày).<br>- `InboundEmailController`: fallback sang `strip_tags(body-html)` khi `body-plain` rỗng.<br>- `routes/modules/calendars.php`: thêm `throttle:10,1` cho route `POST /calendar-sources/{source}/sync`. | `app/Services/IcsExportService.php`<br>`app/Services/MyTasksService.php`<br>`app/Http/Controllers/InboundEmailController.php`<br>`routes/modules/calendars.php` |
