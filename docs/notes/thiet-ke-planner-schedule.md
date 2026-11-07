# Thiết kế lại Planner + Schedule theo kiểu Super Productivity

Cập nhật: 2026-11-07. **Đã chốt (mục 7, xem "Chốt cuối")**, chờ làm từ đợt 0. Chưa sửa chương 2, chưa code.
Nguồn: ảnh người dùng chụp Super Productivity (SP) ngày 2026-11-07 (Planner, Schedule, menu sự kiện bận, ô "+ click to create task", panel lịch). Chưa đối chiếu tài liệu chính thức của SP.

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
