# Phân tích thiết kế cơ sở dữ liệu Kairo

Cập nhật: 2026-11-17 (đồng bộ với migration đến Đợt 26: thêm bảng `mention_logs`, `away_ranges`; nhiều cột mới ở `users`, `projects`, `fields`, `pages`, `attachments`, `comments`, `calendar_sources`; bỏ `calendar_sources.send_to_inbox`)

Nguồn: `docs/reports/assets/chapter_02/erd.dbml` (sơ đồ), mục 2.2 chương 2, `docs/decision.md`; lý do sửa thiết kế ở các dòng 2026-10-27 của `docs/decision.md`. Hệ quản trị: MySQL 8. Gồm **23 bảng** chia 7 nhóm.

## 1. Tổng quan

- **`tasks` là trung tâm.** Việc thuộc một dự án (`project_id`) hoặc là việc cá nhân (`project_id` NULL); có thể có việc con một cấp (`parent_id`), người tạo, người phụ trách, phụ thuộc, khối giờ, bình luận.
- **Hạn chót tách khỏi khối giờ.** `tasks.due_at` là hạn; `time_blocks` là khung giờ người dùng xếp để làm việc đó (time-blocking). Một việc có thể có nhiều khối. `tasks.planned_on` (ngày định làm, chưa có giờ) là khái niệm thứ ba, tách khỏi hạn và khối giờ (BR30).
- **Chỉ ba trạng thái:** `inbox` (chưa xếp), `todo`, `done`.
- **Không xóa người dùng, chỉ khóa** (`users.is_locked`, BR43), nên mọi khóa ngoại về người tạo/tác giả đều `RESTRICT`.
- **Xóa mềm** (`deleted_at`) cho dữ liệu chính để khôi phục (thùng rác): `projects`, `messages`, `comments`, `tasks`, `pages`, `attachments`, `calendar_sources`.
- **Chủ sở hữu kiểu "một trong hai":** `fields`, `views`, `pages` thuộc cá nhân (`user_id`) hoặc dự án (`project_id`), đúng một trong hai (CHECK).
- **Dữ liệu linh hoạt dùng JSON:** `tasks.field_values`, `fields.options`, `views.config`, `pages.content`, `mentions`, `projects.column_access`, `users.nav`, `audit_logs.old_values/new_values`.

## 2. Quan hệ giữa các bảng

| Từ | Đến | Loại | Khi xóa cha |
|----|-----|------|-------------|
| `projects` — `project_members` | `users` | nhiều-nhiều qua `project_members` | cascade |
| `project_invitations.project_id` | `projects` | N-1 | cascade |
| `project_invitations.invited_by` | `users` | N-1 | restrict |
| `messages.project_id` | `projects` | N-1 | cascade |
| `messages.author_id`, `comments.author_id` | `users` | N-1 | restrict |
| `comments.task_id` / `message_id` / `page_id` | `tasks` / `messages` / `pages` | N-1 (đúng một trong ba) | cascade |
| `mention_logs.user_id`, `.actor_id` | `users` | N-1 | cascade |
| `away_ranges.user_id` | `users` | N-1 | cascade |
| `tasks.project_id` | `projects` | N-1, tùy chọn | cascade |
| `tasks.parent_id` | `tasks` | tự tham chiếu (việc con) | cascade |
| `tasks.creator_id` | `users` | N-1 | restrict |
| `tasks.assignee_id` | `users` | N-1, tùy chọn | set null |
| `task_dependencies` | `tasks` ↔ `tasks` | nhiều-nhiều tự nối | cascade |
| `time_blocks.task_id`, `.user_id` | `tasks`, `users` | N-1 | cascade |
| `reminder_logs.task_id`, `.user_id` | `tasks`, `users` | N-1 | cascade |
| `working_hours.user_id` | `users` | N-1 | cascade |
| `fields`, `views`, `pages` (`user_id` / `project_id`) | `users` / `projects` | N-1 (đúng một trong hai) | cascade |
| `pages.creator_id`, `attachments.creator_id` | `users` | N-1 | restrict |
| `attachments` (`attachable_type`, `attachable_id`) | task / page / project / user | quan hệ morph, không có khóa ngoại | do ứng dụng |
| `calendar_sources.user_id` | `users` | N-1 | cascade |
| `calendar_events.source_id` | `calendar_sources` | N-1 | cascade |
| `calendar_events.task_id` | `tasks` | 1-1, tùy chọn | set null |
| `inbound_emails.user_id` | `users` | N-1 | cascade |
| `inbound_emails.task_id` | `tasks` | N-1, tùy chọn | set null |
| `audit_logs.user_id`, `.project_id` | `users`, `projects` | N-1, tùy chọn | set null (giữ nhật ký) |
| `project_templates.user_id`, `field_templates.user_id` | `users` | N-1 | cascade (mẫu của riêng người lưu, 2026-11-05) |

## 3. Từ điển dữ liệu

### 3.1 Tài khoản

**`users`**
| Cột | Ý nghĩa |
|-----|---------|
| `role` | `user` hoặc `admin` |
| `is_locked` | tài khoản bị khóa (thay cho xóa) |
| `timezone` | múi giờ IANA; mọi "ngày" của việc tính theo đây |
| `remind_day_before`, `remind_hour_before`, `remind_at_due`, `remind_overdue` | bật/tắt từng mốc nhắc hạn |
| `daily_digest` | bật email buổi sáng "Your day" |
| `daily_digest_sent_on` | ngày đã gửi, chống gửi hai lần trong ngày |
| `mention_digest` | bật email gom thông báo @mention và trả lời (boolean, mặc định bật; thêm bởi migration `2026_10_30_000000_add_mention_digest_to_users.php`) |
| `notify_unblocked` | bật email khi việc mình đang chờ đã xong (mặc định bật) |
| `email_assigned`, `email_comments`, `email_completed` | bật email khi được giao việc, có bình luận, việc hoàn thành (mặc định bật) |
| `weekly_overdue`, `weekly_overdue_sent_on` | bật email tuần về việc quá hạn; ngày đã gửi |
| `inbox_digest_sent_at` | lần gom thông báo @mention gần nhất (tối đa 2 giờ một lần) |
| `notify_paused_until` | Pause notifications đến lúc nào (timestamp, NULL = không tạm dừng) |
| `quiet_on`, `quiet_from`, `quiet_to`, `quiet_days` | Do not disturb: bật, khung giờ (mặc định 17:00–09:00), JSON ngày nghỉ (0 = Chủ nhật) |
| `browser_notify` | thông báo trình duyệt (mặc định tắt) |
| `away_pause` | dừng email khi đang trong khoảng nghỉ của `away_ranges` (mặc định bật) |
| `lunch_start`, `lunch_end` | giờ nghỉ trưa, `varchar(5)`, NULL = tắt |
| `day_review_on` | ngày popup bắt đầu ngày đã hiện, để mỗi ngày chỉ hiện một lần |
| `about` | Profile › About me |
| `week_start`, `toast_seconds`, `compact`, `row_numbers` | Display: ngày đầu tuần (1 = thứ Hai, 0 = Chủ nhật), thời gian thông báo nổi (NULL = mặc định), thu gọn, hiện số dòng |
| `nav` | JSON `[{key, on}]`: thứ tự và ẩn/hiện mục chính của thanh bên |
| `doc_categories` | JSON `[{id, name, color}]`: danh mục Documents của My tasks |
| `inbox_token` | chuỗi ngẫu nhiên duy nhất, tạo địa chỉ email nhận việc |
| `calendar_token` | chuỗi ngẫu nhiên duy nhất, tạo link xuất lịch `.ics` |

**`away_ranges`**: các khoảng ngày nghỉ (Out of office) của `user_id`: `start_date`, `end_date`; chỉ mục `(user_id, end_date)`.

**`working_hours`**: giờ làm việc theo thứ, dùng để gợi ý/chặn khi xếp khối giờ. `weekday` 0–6 (0 = Chủ nhật), duy nhất `(user_id, weekday)`, `end_time > start_time`.

**`reminder_logs`**: ghi nhận đã gửi nhắc nào. `stage` ∈ `day_before | hour_before | at_due | overdue`. Duy nhất `(task_id, user_id, stage, due_at)` nên đổi hạn thì được nhắc lại, không đổi thì không gửi trùng.

### 3.2 Dự án

**`projects`**: `name` ≤ 100 ký tự, `color`, `archived_at` (lưu trữ). Không lưu chủ dự án ở đây. Thêm: `status` (nhãn Set status, NULL được), `due_date` (hạn cả dự án), `dependency_shift` (`none | maintain | consume`, mặc định `none`: dời ngày theo phụ thuộc), `work_days` (`all | business`, mặc định `all`; `business` là T2–T6, dời ngày bỏ qua cuối tuần), `column_access` (JSON quyền sửa cột có sẵn như Assignee, Due date; không có khóa = mọi thành viên), `doc_categories` (JSON danh mục Documents của dự án).

**`project_members`**: `role` ∈ `owner | editor | viewer`; `starred` (dấu sao riêng của từng người). Duy nhất `(project_id, user_id)`. Cột sinh `owner_flag` (= 1 khi owner, ngược lại NULL) cùng duy nhất `(project_id, owner_flag)` nên CSDL tự chặn hai chủ; "ít nhất một chủ" do Service kiểm tra (BR13).

**`project_invitations`**: lời mời. `email` NULL nghĩa là invite link; `role` ∈ `editor | viewer`; `token` duy nhất; `expires_at` (chỉ lời mời email; link không hết hạn); `accepted_at`. BR17 (mỗi email một lời mời đang chờ, mỗi dự án một link bật cho mỗi vai trò) kiểm tra ở `MembershipService` vì MySQL không có chỉ mục duy nhất có điều kiện.

**`messages`**: bài đăng trong dự án. `mentions` là mảng `user_id` được nhắc; `last_activity_at` là lúc có bài hoặc trả lời mới nhất, dùng để xếp "mới nhất lên đầu" mà không phải tính `MAX` bình luận.

**`comments`**: bình luận của việc, message hoặc page (CHECK đúng một trong `task_id`, `message_id`, `page_id`). Có `mentions`, `edited_at`. Bình luận của page gắn vào đoạn chữ: `thread` (id luồng, cũng là id dấu tô trong nội dung page), `quote` (đoạn chữ lúc bình luận), `resolved_at` (đã giải quyết, ở bình luận đầu luồng). Chỉ mục thêm `(page_id, created_at)`.

**`mention_logs`**: ai được nhắc (@) trong mô tả việc hoặc page, để gửi email "mentioned you" (bình luận đã có cột `mentions`). `user_id` (người được nhắc) và `actor_id` (người nhắc) cascade theo `users`; `mentionable_type` (`task | page`) + `mentionable_id` là morph, không có khóa ngoại. Chỉ có `created_at`. Chỉ mục `(user_id, created_at)`.

### 3.3 Việc

**`tasks`**
| Cột | Ý nghĩa |
|-----|---------|
| `project_id` | NULL = việc cá nhân |
| `parent_id` | việc con, chỉ một cấp |
| `creator_id` / `assignee_id` | người tạo / người phụ trách (tùy chọn) |
| `status` | `inbox | todo | done` |
| `start_date` | ngày bắt đầu (kiểu DATE); không sau ngày của `due_at`; mốc thì NULL |
| `start_time` | giờ bắt đầu, kiểu TIME, NULL = không có giờ; chỉ có khi có `start_date`, giờ địa phương như `start_date`; bỏ cùng `start_date` (BR06; migration `2026_11_12_000000_add_start_time_and_repeat_to_tasks`) |
| `due_at` | hạn chót (ngày giờ) |
| `repeat` | quy tắc lặp, `varchar(32)`, NULL = không lặp: `daily`, `weekly:<thứ, 0 = Chủ nhật, cách nhau dấu phẩy>`, `monthly`, `yearly`, `periodic:<n ngày sau khi xong, 1–999>` (`TaskService::REPEAT_RULE`); chỉ đặt được khi có hạn; hoàn thành thì sinh lần kế tiếp (BR06) |
| `estimate_minutes` | thời lượng ước tính, `smallint`, NULL = chưa ước tính, 5–1440 phút (BR30); Planner cộng vào Planned khi việc chưa có giờ; không tự tạo khối giờ |
| `planned_on` | ngày định làm, kiểu DATE, NULL = chưa lên kế hoạch ngày; chưa có giờ. Chỉ người phụ trách, việc `todo`, không mốc, không việc con; ngày (00:00 theo múi giờ người dùng) phải trước hạn, trừ việc đã quá hạn. Về NULL khi giao lại, bỏ giao, thành mốc, hoặc khi tạo khối giờ cho việc (BR30) |
| `is_milestone` | việc mốc (không có ngày bắt đầu, BR07) |
| `position` | thứ tự trong dự án, kiểu `double` để chèn số lẻ giữa hai việc khi kéo thả (BR22) |
| `my_position` | thứ tự trong My tasks của người phụ trách |
| `source`, `source_ref` | nguồn tạo: `manual | ics | email`, kèm mã tham chiếu nguồn |
| `field_values` | JSON, khóa là id của field (gồm Section và Story points) |
| `completed_at` | lúc hoàn thành, dùng cho báo cáo |

Chỉ mục: `(assignee_id, status)`, `(project_id, status)`, `(project_id, completed_at)`, `due_at`.

**`task_dependencies`**: `task_id` phải chờ `blocked_by_id` xong trước. Khóa chính kép (bảng nối thuần); CHECK hai việc khác nhau. Chống vòng phụ thuộc do ứng dụng.

**`time_blocks`**: khối giờ của `user_id` cho `task_id`, kết thúc không sau hạn của việc (chặn ở ứng dụng, trừ việc đã quá hạn, BR25), `end_at > start_at`, chỉ mục `(user_id, start_at)` để dựng lịch ngày/tuần nhanh. Đổi người phụ trách thì xóa khối chưa bắt đầu của người cũ, giữ khối đã qua.

### 3.4 Tổ chức việc

**`fields`**: field tùy chỉnh. `type` ∈ `single_select | multi_select | number | text | date`; `options` là JSON `[{id, name, color}]`; `system_key` ∈ `section | points | NULL` đánh dấu field hệ thống; `edit_access` (`all | owner | selected`, mặc định `all`) và `editor_ids` (JSON user_id, dùng khi `selected`) khóa việc sửa giá trị và định nghĩa field dự án.

**`views`**: tab hiển thị. `type` ∈ `list | board | calendar | timeline | dashboard | documents | page | messages`; `config` JSON chứa lọc, sắp xếp, nhóm, cột, việc con, zoom, page; `is_default`.

### 3.5 Tài liệu

**`pages`**: trang tài liệu. `content` là JSON của editor, `content_text` là văn bản thuần để tìm kiếm; có `icon`, `position`, `wide` (boolean, độ rộng Narrow/Wide), `category` (id option trong `doc_categories` của chủ; không có field, Đợt 6).

**`attachments`**: tệp hoặc link đính kèm. `kind` ∈ `file | link`; tệp dùng `path`, `size`, `mime_type`; link dùng `url` (chỉ http, https); `inline` (ảnh chèn vào văn bản, không hiện ở Attachments, Documents); `category` (như `pages`). Gắn vào task/page/project/user qua morph; không có khóa ngoại tới chủ nên ứng dụng phải kiểm tra chủ tồn tại.

### 3.6 Lịch và email

**`calendar_sources`**: nguồn lịch `.ics` của người dùng. `url` mã hóa khi lưu; `kind` (`calendar` chỉ là giờ bận, `course` mọi sự kiện mới thành việc `todo` ở My tasks) và `sync_minutes` (5, 15, 30, 60); `skip_words` (bỏ sự kiện có tiêu đề chứa cụm, mỗi dòng một cụm) và `only_words` (chỉ giữ sự kiện chứa cụm); đồng bộ không tạo mục Inbox (BR32); `last_error` chỉ ghi tên máy chủ, không ghi link.

**`calendar_events`**: sự kiện đồng bộ về. Duy nhất `(source_id, uid, recurrence_id)` chống trùng khi đồng bộ lại (`recurrence_id` rỗng nếu không lặp); `task_id` duy nhất (một sự kiện chuyển thành tối đa một việc). Từ 2026-11-05 thêm `location`, `url` (chỉ http/https), `categories` (tên môn của Moodle), `organizer`, `attendees` để Inbox và Schedule hiện ngay. Từ 2026-11-07 thêm `hidden_at` (timestamp, NULL): người dùng ẩn sự kiện khỏi Planner và Schedule, sự kiện ẩn không tính là bận; đồng bộ lại cập nhật dòng cũ theo khóa duy nhất nên cờ ẩn giữ nguyên (BR35). Sự kiện **kiểu hạn** (không có độ dài: `end_at` NULL hoặc bằng `start_at`, hoặc cả ngày) mới vào Inbox và Convert được; sự kiện có độ dài là khối bận (BR32).

**`inbound_emails`**: email gửi tới địa chỉ nhận việc. Duy nhất `(user_id, message_id)` chống nhập trùng khi webhook gửi lại. `sender` hiện ở cột Arrived from của Inbox.

**`project_templates`, `field_templates`** (2026-11-05): mẫu dự án (`content` JSON: section, field, tên mốc, tab kèm config) và mẫu thuộc tính (`name`, `type`, `options`) do người dùng tự lưu, duy nhất `(user_id, name)`; thay mẫu Course project và thư viện field cố định trong mã (BR19, FR16).

### 3.7 Lịch sử

**`audit_logs`**: nhật ký chỉ thêm, không sửa. `user_id` NULL = hệ thống (đồng bộ `.ics`, webhook email); `project_id` NULL = không thuộc dự án; `old_values`/`new_values` để khôi phục giá trị; `batch_id` (uuid) gom một thao tác xóa (kèm mục xóa theo) hoặc một lần Import CSV để Undo theo lô. Chỉ mục `(project_id, created_at)`, `(auditable_type, auditable_id)`, `(user_id, created_at)`, `batch_id`.

## 4. Ràng buộc và quy tắc nghiệp vụ trong CSDL

| Quy tắc | Cách thực hiện |
|---------|----------------|
| BR13: tối đa một chủ dự án | cột sinh `owner_flag` + duy nhất `(project_id, owner_flag)` |
| BR43: không xóa tài khoản | `is_locked`; khóa ngoại người tạo/tác giả là `RESTRICT` |
| BR06: ngày bắt đầu không sau ngày hạn | CHECK theo cận rộng UTC+14; phép so chính xác theo múi giờ nằm ở ứng dụng |
| BR07: việc mốc không có ngày bắt đầu | CHECK `NOT is_milestone OR start_date IS NULL` |
| BR17: không trùng lời mời | ứng dụng (`MembershipService`) |
| BR22: kéo thả thứ tự | `position`/`my_position` kiểu `double` |
| BR30: `estimate_minutes` 5–1440, `planned_on` trước hạn và về NULL khi giao lại, bỏ giao, thành mốc, tạo khối giờ | ứng dụng; không có CHECK vì "trước hạn" phụ thuộc múi giờ người dùng |
| BR25: khối giờ kết thúc không sau hạn | ứng dụng, chặn khi tạo, dời, kéo giãn; việc đã quá hạn chỉ cảnh báo |
| BR35: ẩn sự kiện giữ qua đồng bộ | cột `calendar_events.hidden_at`; khóa duy nhất `(source_id, uid, recurrence_id)` làm đồng bộ cập nhật dòng cũ |
| Khung giờ hợp lệ | CHECK `end_at > start_at`, `end_time > start_time`, `weekday` 0–6 |
| Không tự phụ thuộc | CHECK `task_id <> blocked_by_id` |
| "Đúng một trong hai" | CHECK trên `fields`, `views`, `pages` |
| "Đúng một trong ba" | CHECK trên `comments`: `task_id`, `message_id`, `page_id` |
| Không nhắc/nhập/đồng bộ trùng | khóa duy nhất ở `reminder_logs`, `calendar_events`, `inbound_emails` |

## 5. Quyết định thiết kế đáng nhớ

- **Chủ dự án chỉ ở `project_members`**, bỏ `projects.owner_id` để không có hai nguồn sự thật.
- **Dùng `id` làm khóa chính** cho `project_members`, `working_hours` (Eloquent không hỗ trợ khóa chính kép); chỉ `task_dependencies` giữ khóa kép.
- **`start_date` kiểu DATE**, tránh nhầm với các cột ngày giờ đặt tên `_at`.
- **Khóa ngoại "giữ lại dữ liệu"** dùng `set null` (`assignee_id`, các `task_id` ở email/lịch, `audit_logs`) để xóa việc hoặc người không làm mất nhật ký.
- **Không tạo bảng cho:** cảnh báo "X đang sửa trang này" (cache), Import/Export CSV (dùng bảng sẵn có + `batch_id`).
- **Lọc theo section trên Board** đọc thẳng JSON `field_values`; chỉ thêm cột sinh + chỉ mục khi đo thấy chậm.
- **Morph `attachable_type`** dùng morph map (`task`, `page`, `project`, `user`), không lưu tên class PHP.
