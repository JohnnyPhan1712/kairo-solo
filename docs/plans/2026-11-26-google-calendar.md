# Đồng bộ Google Calendar hai chiều

- Nhánh: `feat/google-calendar` · Bắt đầu: 2026-11-26 · Trạng thái: **xong bước 1–7/8 trên nhánh `feat/google-calendar` (2026-11-27), chưa gộp `main`**; còn bước 8 (deploy, cần người dùng)
- Mục tiêu: đọc lịch Google qua Calendar API thay cho link iCal (chiều vào), ghi khối giờ và hạn chót thẳng lên Google Calendar thay cho link Calendar export `.ics` (chiều ra), không sự kiện nào hiện hai lần.
- Không làm: Outlook/Apple qua API (vẫn dùng link `.ics` để đọc); sửa ngược từ Google về Kairo (kéo khối giờ ở Google không đổi Kairo); push notification (`events.watch`), `syncToken` (đọc theo cửa sổ 7 ngày trước – 90 ngày sau như hiện nay là đủ); mời người khác vào khối giờ.

## Bối cảnh

- Người dùng hỏi 2026-11-26: so với Asana (chiều vào: đọc cuộc họp; chiều ra: đẩy hạn chót). Asana chỉ có Start/Due date, không có giờ định làm; Kairo tách hạn chót (`due_at`) và giờ định làm (`time_blocks`), nên chiều ra của Kairo ghi cả hai.
- Hiện có:
  - Chiều vào: `IcsSyncService` đọc link `.ics`, khóa sự kiện `(source_id, uid, recurrence_id)`, `store()` so khác biệt rồi cập nhật trong một giao dịch. Người dự, lời mời đã từ chối, link họp đều dò từ file ICS; chủ lịch đoán từ link (`owners()`).
  - Chiều ra: `IcsExportService` + `GET /calendar/{token}.ics` (UC31–UC33, BR34, FR35): hạn của việc `todo` mình phụ trách; Google làm mới link đăng ký chậm (vài giờ).
  - OAuth Google: `GoogleService` (chỉ scope Meet, bắt buộc có Meet), bảng `google_connections` (token mã hóa), Settings › Apps có nút Connect.
- Chống trùng:
  - Một lịch Google chỉ đọc theo một cách: chặn thêm trùng theo **id lịch** (link iCal Google có id ở đoạn sau `/ical/`).
  - Nguồn iCal Google cũ **chuyển tại chỗ** sang API: `iCalUID` của API trùng `UID` của ICS, nên khóa sự kiện giữ nguyên; việc đã ẩn, việc tạo từ sự kiện, meeting đã ghép không mất. Phải kiểm thật `recurrence_id` của sự kiện lặp (ICS: `RECURRENCE-ID` đổi sang UTC `Ymd\THis\Z`; API: `originalStartTime`).
  - Sự kiện Kairo ghi ra **không bao giờ được đọc vào**: nguồn đọc qua API bỏ sự kiện có dấu `extendedProperties.private.kairo`. File iCal không mang dấu này, nên bật ghi lịch thì nguồn iCal trỏ tới chính lịch chính đó phải chuyển sang API trước (bước 4 làm trước bước 5).
  - Bỏ Calendar export `.ics`: không còn hai bản hạn chót (bản đăng ký link + bản ghi thẳng).

## Câu hỏi cần chốt

1. ~~Ghi ra lịch nào?~~ **Đã chốt 2026-11-26: lịch chính** (scope `calendar.events.owned`), để người khác thấy mình bận như Asana. Kairo chỉ sửa, xóa sự kiện có dấu của nó; sự kiện ghi ra để trạng thái Busy, tắt nhắc mặc định của Google (`reminders.useDefault=false`: Kairo đã tự nhắc theo BR36, BR37).
2. **Bỏ hẳn Calendar export `.ics`** (người dùng đề xuất): người không dùng Google (Outlook, Apple) mất cách xuất lịch. Mặc định: bỏ, ghi vào `decision.md` (sửa UC31–UC33, BR34, FR35).
3. **Ghi gì** (mặc định, theo luật xuất hiện nay): **Due** của việc `todo` mình phụ trách (có giờ: sự kiện 15 phút "Due: …"; chỉ ngày: sự kiện cả ngày) + **Planned có giờ** (mỗi khối giờ `time_blocks` đặt từ Planner, Schedule hay ô Planned của panel là một sự kiện; giữ cả khi việc đã xong: đó là giờ đã làm; bỏ khi việc vào Trash); cửa sổ 7 ngày trước – 90 ngày sau. **Planned chỉ có ngày** (`tasks.planned_on`, chưa xếp giờ): mặc định không ghi (sự kiện cả ngày cho mỗi việc định làm sẽ làm rối lịch); cần chốt.

## Các bước

- [x] 1. Quyền Google và kết nối
  - Bối cảnh: thêm scope `calendar.calendarlist.readonly`, `calendar.events.readonly`, `calendar.events.owned`. Google cho người dùng bỏ tick từng quyền, nên lưu quyền được cấp (`google_connections.scopes`), không bắt buộc Meet nữa (chỉ cần ít nhất một tính năng). Kết nối lại thêm quyền bằng `include_granted_scopes=true`. Settings › Apps ghi rõ đã cấp gì, nút cấp thêm quyền còn thiếu. Meet import bỏ qua kết nối không có scope Meet.
  - File: `GoogleService`, `GoogleController`, `GoogleConnection`, migration `google_connections.scopes`; `account/apps.blade.php`; `ImportMeetTranscripts`.
  - Xong khi: test kết nối chỉ Meet, chỉ lịch, đủ cả hai; thiếu quyền thì giao diện báo đúng.
- [x] 2. Thêm lịch Google từ danh sách
  - Bối cảnh: `GoogleCalendarService::calendars()` (calendarList). Hộp Add a calendar thêm phần "From Google": chọn lịch, kiểu Task/Event, tên, màu như nguồn `.ics`. Nguồn có cột `google_calendar_id` (`url` cho phép null). Chặn trùng theo id lịch, kể cả với nguồn iCal Google cùng id.
  - File: migration `calendar_sources.google_calendar_id`, `CalendarSource`, `CalendarSourceController`, `calendars/sources.blade.php`, JS hộp thêm lịch.
  - Xong khi: test thêm, chặn trùng hai chiều; kiểm bằng trình duyệt (Http giả).
- [x] 3. Đọc sự kiện qua API
  - Bối cảnh: `GoogleCalendarService::rows($source)` trả mảng **cùng dạng** `IcsSyncService::parse()` để dùng lại `store()` (lọc từ, tạo việc, Inbox gộp, xóa sự kiện mất). `events.list` với `singleEvents=true`, `timeMin/timeMax` 7/90 ngày, phân trang. Bỏ `status=cancelled`, sự kiện có dấu Kairo (chính Kairo ghi ra, bước 5) và sự kiện có attendee `self=true` + `responseStatus=declined` (chính xác, không cần `owners()`). Link họp từ `hangoutLink`/`conferenceData` (vẫn qua `CALL_LINK`), người dự từ `attendees` (bỏ `resource`). `sync()` rẽ nhánh theo `google_calendar_id`; `invalid_grant` → `ReconnectNeeded` (last_error "Connect Google again"), lịch bị xóa (404) → last_error, giữ sự kiện cũ.
  - File: `app/Services/GoogleCalendarService.php` (mới), `IcsSyncService::sync()`, `routes/console.php` (`calendars:sync` giữ nguyên).
  - Xong khi: test từng nhánh bằng `Http::fake`; **thử thật** một lịch của người dùng: uid, recurrence_id của sự kiện lặp khớp bản ICS, Upcoming giống hệt trước.
- [x] 4. Chuyển nguồn iCal Google sang API tại chỗ
  - Bối cảnh: nguồn có link iCal của Google mà người dùng đã cấp quyền lịch thì hiện nút "Switch to Google sync": đặt `google_calendar_id` (id lấy từ link), đồng bộ ngay; sự kiện cũ khớp khóa nên giữ nguyên dòng.
  - File: `CalendarSourceController`, `calendars/sources.blade.php`, `IcsSyncService`.
  - Xong khi: test chuyển giữ `hidden`, `task_id`, meeting đã ghép; thử thật với lịch "Phan Johnny".
- [x] 5. Ghi khối giờ và hạn chót lên Google
  - Bối cảnh: Settings › Integrations có công tắc "Show my Kairo schedule in Google Calendar" (ghi vào lịch chính). Bật: nguồn iCal của lịch chính đó chưa chuyển thì chuyển sang API trước. `GoogleCalendarPushService::reconcile($user)`: tập mong muốn (câu 3) so với sự kiện Kairo đã ghi (đánh dấu `extendedProperties.private.kairo` = `block:{id}` / `due:{id}` và `hash` nội dung), thêm thiếu, sửa khác, xóa thừa; không cần bảng ánh xạ. Gọi qua job `PushGoogleCalendar` (duy nhất theo người, trễ ~30 giây để gộp nhiều thao tác) khi khối giờ, hạn, trạng thái, người phụ trách, Trash đổi; thêm lệnh đối soát mỗi giờ phòng job lỡ. Tắt hoặc ngắt kết nối Google: xóa mọi sự kiện có dấu Kairo (tìm bằng `privateExtendedProperty`). Người dùng tự xóa một sự kiện ở Google thì lần đối soát sau tạo lại (Kairo là gốc).
  - File: `app/Services/GoogleCalendarPushService.php`, `app/Jobs/PushGoogleCalendar.php` (mới), observer hoặc lời gọi ở `TaskService`/`PlannerService`, `routes/console.php`, Settings view.
  - Xong khi: test đối soát (thêm, sửa, xóa, không đổi thì không gọi API), job gộp; thử thật: kéo khối giờ ở Planner, khoảng 1 phút sau Google đổi theo.
- [x] 6. Bỏ Calendar export `.ics`
  - Bối cảnh: theo câu 2. Bỏ route `/calendar/{token}.ics` và `/settings/calendar-export`, `CalendarExportController`, `IcsExportService`, tab Settings, mục trong menu My tasks, cột `users.calendar_token` (migration), test liên quan; Settings ghi một dòng nhắc hủy đăng ký link cũ trong Google Calendar. Ghi `decision.md`.
  - File: `routes/modules/email.php`, `email/calendar-export.blade.php`, `settings-tabs`, `settings-dialog`, `organize/partials/my-tasks-menu.blade.php`, `User`, tests `CalendarExportTest`, `DataLayerTest`, `InboxAddressTest`.
  - Xong khi: không còn chỗ nào trỏ tới export; PHPUnit, Larastan xanh.
- [x] 7. Kiểm thử, rà soát, gộp
  - php-reviewer, security-reviewer (OAuth scope, token, dữ liệu sự kiện ngoài vào giao diện), E2E (thêm lịch từ danh sách và công tắc ghi lịch với dữ liệu seed, không gọi Google), toàn bộ PHPUnit + E2E, độ phủ pcov, `decision.md`, `docs/trien-khai.md` (bật Calendar API và thêm scope ở Google Cloud).
- [ ] 8. Deploy
  - Người dùng: bật Google Calendar API, thêm scope vào OAuth consent screen; sau deploy kết nối lại Google để cấp quyền lịch, chuyển nguồn "Phan Johnny" sang API, bật ghi lịch, xóa đăng ký link export cũ trong Google Calendar.

## Rủi ro

- Scope lịch là quyền nhạy cảm: ứng dụng ở chế độ Testing chỉ cho người trong Test users (tối đa 100), màn xin quyền có cảnh báo "chưa xác minh". Đủ cho đồ án; mở công khai phải qua Google xét duyệt.
- `recurrence_id` của API và ICS lệch nhau với sự kiện lặp: chuyển tại chỗ sẽ tạo lại các lần lặp (mất ẩn/việc gắn với lần lặp). Kiểm ở bước 3 trước khi làm bước 4; lệch thì chuẩn hóa trong `rows()`.
- Hạn mức API: mỗi người vài lệnh mỗi lần đồng bộ, đối soát chỉ gọi khi có khác biệt; 429/5xx thì để lần sau.
- Mất kết nối Google (thu hồi quyền): nguồn API báo lỗi và giữ sự kiện cũ; chiều ra dừng, Settings báo kết nối lại. Thu hồi ở phía Google thì Kairo không xóa được sự kiện đã ghi: Settings ghi một dòng nhắc.
- Ghi vào lịch chính: lỗi đối soát có thể đụng sự kiện của người dùng. Giảm: mọi lệnh sửa, xóa đều lọc theo dấu `kairo` trước; test riêng cho trường hợp lịch có sự kiện không mang dấu.

## Kết quả (2026-11-27)
- PHPUnit 531/531, Larastan, Pint sạch; E2E 18/20 cả bộ, 2 test chập chờn (meeting, planner) chạy lại riêng thì đạt.
- php-reviewer, security-reviewer: không có CRITICAL; đã sửa: job trên hàng đợi sync chạy sau khi trả lời và không ném lỗi, link mô tả theo `APP_URL` (băm ổn định), bật qua job, tắt/ngắt kết nối lỗi thì giữ nguyên để dọn được, đổi tài khoản Google thì dọn lịch cũ trước khi thu hồi, giới hạn trang báo lỗi thay vì xóa nhầm, bỏ sự kiện `workingLocation`/`birthday`, tên người dự không có tên thì chỉ phần trước @ (cả ICS), chặn thêm link iCal của lịch chính khi đang ghi lịch, throttle.
- Chưa kiểm thật với tài khoản Google (cần người dùng cấp quyền): khóa sự kiện lặp API khớp ICS mới kiểm bằng test.
- Biết trước: sửa tay sự kiện Kairo trên Google chỉ bị ghi đè khi nội dung ở Kairo đổi; khối giờ của người khác người phụ trách (hiếm, BR30) cập nhật ở lần đối soát mỗi giờ.
- **Đổi 2026-11-27 (người dùng chốt sau khi làm xong):** chiều ra chỉ ghi **Due**, bỏ Planned có giờ. Hạn chỉ có ngày: sự kiện cả ngày; hạn có giờ: sự kiện 15 phút kết thúc đúng giờ hạn; đều Free.
