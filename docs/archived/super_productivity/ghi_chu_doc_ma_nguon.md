# Ghi chú đọc mã nguồn Super Productivity

Nguồn: `github.com/johannesjo/super-productivity` (nhánh master, commit `68d27f6` ngày 2026-10-18), clone nông chỉ lấy `src/app/features/{planner,schedule,calendar-integration}` và `src/app/features/issue/providers/calendar`; chỉ đọc, không chạy. File này bổ sung cho `ghi_chu_khao_sat.md` (phần giao diện) và chỉ ghi những điểm Chương 2 dùng.

## Planner

- `planner/planner.model.ts`, `PlannerDay`: `dayDate`, `timeEstimate`, `itemsTotal`, `tasks`, `deadlineTasks`, `allDayEvents`, `scheduledIItems`, `availableHours`, `progressPercentage`. Việc "lên kế hoạch cho ngày" (`tasks`) và việc "có hạn chót rơi vào ngày" (`deadlineTasks`) là hai danh sách riêng.
- `planner/store/planner.selectors.ts`: `timeEstimate` của ngày = ước tính các việc trong ngày **cộng thời lượng các sự kiện lịch có giờ** (`calendarEventsTime`; sự kiện cả ngày bị loại vì "use raw 24h duration"). `availableHours` chỉ có khi bật giờ làm việc; `progressPercentage = tổng / availableHours * 100`.
- `planner/util/calculate-available-hours.ts`: có sẵn = giờ kết thúc làm việc − giờ bắt đầu, trừ khoảng nghỉ trưa nếu nằm trong giờ làm việc; mặc định 8 giờ khi chưa bật giờ làm việc hoặc khi lỗi.

## Schedule (lưới giờ)

- `schedule/schedule.model.ts`: `BlockedBlockType` gồm `ScheduledTask`, `CalendarEvent`, `WorkdayStartEnd`, `LunchBreak`. `isAllDayCalendarEvent`: `isAllDay === true` hoặc thời lượng ≥ 1 ngày ("Some providers expose all-day events as 24h timed events").
- `schedule/schedule-day-panel/`: "Schedule day panel", bảng lịch trong ngày đặt cạnh danh sách việc, có vùng thả với dòng chữ `DROP_TASKS_HERE_TO_SCHEDULE` ("Drop tasks here to schedule them"); có biến thể bottom sheet cho màn hình hẹp (`isInBottomSheet`).
- Kéo thả tự cài bằng Angular CDK: `schedule-week-drag.service.ts` (923 dòng), `schedule-week.component.ts` (519), `schedule-event.component.ts` (682), `schedule-day-panel.component.ts` (855), cộng lại **2.979 dòng** TypeScript (đếm kể cả dòng trống). `schedule-external-drag.service.ts` giữ việc đang được kéo từ danh sách.

## Lịch ngoài (iCal)

- `calendar-integration/calendar-integration.model.ts`, `CalendarIntegrationEvent`: `id`, `calProviderId`, `title`, `description`, `start` (ms), `duration` (ms), `isAllDay` ("should be treated as 'due on a day' rather than scheduled at a specific time"), `legacyIds`, `url`, `color`, `isReferenceCalendar` (chỉ để xem, ẩn nút tạo việc).
- `issue/providers/calendar/calendar.model.ts`, `CalendarProviderCfg`: `icalUrl`, `isAutoImportForCurrentDay`, `isReferenceCalendar`, `color`, `icon`, `checkUpdatesEvery`, `showBannerBeforeThreshold`, `filterIncludeRegex`, `filterExcludeRegex`. `calendar.const.ts`: `checkUpdatesEvery` mặc định 2 giờ.
- `schedule/ical/is-likely-ical.ts`: nội dung phải bắt đầu bằng `BEGIN:VCALENDAR` (không phân biệt hoa thường, bỏ khoảng trắng đầu), nếu không thì ném `NotIcalResponseError`. Lý do trong `get-relevant-events-from-ical.ts`: trang HTML chuyển hướng của link chia sẻ Office 365 đã thu hồi.
- `schedule/ical/get-relevant-events-from-ical.ts`:
  - sửa các dòng gãy trước khi phân tích, đăng ký `VTIMEZONE` của tệp;
  - id sự kiện thường = `UID`; sự kiện lặp = `UID_<thời điểm lần lặp>`; ngoại lệ có `RECURRENCE-ID` = `UID_<recurrenceId>` (UID cũ giữ trong `legacyIds`);
  - bỏ các lần lặp trùng `EXDATE` hoặc `RECURRENCE-ID`, bỏ ngoại lệ `STATUS:CANCELLED`;
  - thời lượng lấy từ `DTEND` hoặc `DURATION`, không có cả hai thì 0;
  - cả ngày khi `DTSTART` kiểu DATE;
  - loại trùng theo id, giữ bản đầy đủ hơn (có mô tả, url), vì Google và Outlook đôi khi phát cùng UID hai lần.
- `calendar-integration/calendar-integration.service.ts`:
  - tải URL bằng HTTP GET; khoảng sự kiện cho lịch = từ 7 ngày trước đến 31 ngày sau (`ONE_WEEK`, `ONE_MONTHS`);
  - lỗi không phải iCal có thông báo riêng; lỗi khác hiện kèm mô tả đã **thay URL bằng tên máy chủ** vì "iCal feed URLs frequently embed a secret token"; log chỉ ghi tên máy chủ, tên lỗi và mã trạng thái;
  - có cache sự kiện (localStorage, bỏ mục cũ hơn 1 tuần) và dùng làm dữ liệu dự phòng khi tải lỗi.
- `issue/providers/calendar/calendar-common-interfaces.service.ts`, `getAddTaskData`: tiêu đề = `title`; `issueId` = id sự kiện, kèm `issueProviderId` và `issueType 'ICAL'`; `timeEstimate` = `duration`; `notes` = `description`; sự kiện cả ngày thì đặt `dueDay` (chỉ ngày), có giờ thì đặt `dueWithTime` = `start`. Khi sự kiện đổi giờ, tiêu đề hoặc thời lượng, việc đã tạo được cập nhật theo (`getFreshDataForIssueTasks`, đánh dấu `issueWasUpdated`).
- `calendar-integration/generate-calendar-task-id.ts`: id việc = `cal_<providerId>_<eventId>`; chú thích: cùng một sự kiện cho cùng một id việc trên mọi thiết bị, "preventing duplicates".
- `calendar-integration/calendar-event-actions.service.ts`: `createAsTask` (đưa vào dự án mặc định), `hideForever`; chỉ sự kiện của plugin provider (như Google Calendar đăng nhập) mới di chuyển hoặc xóa được, sự kiện iCal chỉ đọc.
- `calendar-integration/time-block/time-block-sync.effects.ts`: đẩy khối giờ (việc có giờ) lên Google Calendar qua plugin provider (đăng nhập OAuth, ghi từng sự kiện qua API); gộp các lần ghi trong 1 giây (`COALESCE_MS = 1000`) và tối đa 3 yêu cầu song song "to stay under Google Calendar's per-user QPS".
