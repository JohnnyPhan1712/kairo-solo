# Ghi chú khảo sát Vikunja

Nguồn: (1) đọc mã nguồn thư mục `pkg/models` của `github.com/go-vikunja/vikunja` (clone nông, commit `3557e17` ngày 2026-10-18, chỉ đọc, không chạy); (2) duyệt bản demo https://try.vikunja.io bằng Playwright ngày 2026-10-18 với tài khoản demo do chính trang đăng nhập công bố. Ảnh `01`-`06` cùng thư mục. Chỉ tham khảo cấu trúc và luồng, không sao chép giao diện hay mã.

Lưu ý khi xem ảnh:

- Demo là dữ liệu dùng chung và tự xóa định kỳ ("Do not use this for real data"). Tôi tạo dự án mẫu "Group project (survey)" với 3 việc giả để minh họa, không có thông tin cá nhân.
- Ngôn ngữ của tài khoản demo là tiếng Đức. Đổi sang English chỉ giữ trong phiên, tải lại là về tiếng Đức. Ảnh `01`, `02` bằng tiếng Anh; ảnh `03` đến `06` bằng tiếng Đức. Đối chiếu: Eingang = Inbox, Priorität = Priority, Fälligkeitsdatum = Due date, Beschreibung = Description, Kommentare = Comments, Fertig = Done, Hoch = High, Mittel = Medium, Teilen = Share, Ansichten = Views, "Erledigt Spalte" = Done column, "Standard-Spalte" = Default column.

## Cấu trúc dữ liệu (đọc từ mã `pkg/models`)

- **Project** (`project.go`): `id`, `title` (≤ 250), `description`, `identifier` (≤ 10 ký tự, dùng ghép mã việc kiểu `PROJ-12`), `hex_color`, `owner_id`, `parent_project_id` (dự án lồng nhau), `is_archived` (chú thích trong mã: "Archived projects are read-only"), ảnh nền, `position`, `created`, `updated`. Không có cột hạn của dự án.
- **View** (`project_view.go`): mỗi dự án có nhiều view thuộc bốn loại `list`, `gantt`, `table`, `kanban`; bốn view này được tạo sẵn khi tạo dự án (ảnh `02`, hộp "Ansichten bearbeiten" liệt kê đủ bốn). View có `filter` (JSON), `position`, `bucket_configuration_mode` (`none`, `manual`, `filter`), `default_bucket_id`, `done_bucket_id`. Chú thích trong mã: "If tasks are moved to the done bucket, they are marked as done. If they are marked as done individually, they are moved into the done bucket."
- **Bucket** (`kanban.go`): `id`, `title`, `project_view_id` (bucket thuộc view, không thuộc thẳng dự án), `limit` ("How many tasks can be at the same time on this board max"), `position`. Việc nằm trong bucket qua bảng `task_buckets`, duy nhất theo (`task_id`, `project_view_id`).
- **Task** (`tasks.go`): `id`, `title` (bắt buộc, ít nhất 1 ký tự), `description`, `project_id`, `done` (boolean) kèm `done_at`, `due_date`, `start_date`, `end_date` (ba cột DATETIME riêng), `priority` (số nguyên), `percent_done` (0 đến 1), `hex_color`, `repeat_after` và `repeat_mode`, `index` (số thứ tự trong dự án, duy nhất theo `project_id` + `index`), `uid` (chỉ dùng cho CalDAV), `cover_image_attachment_id`, `created_by_id`, `deleted_at` (xóa mềm, "kept for 30 days"), `created`, `updated`. Chỉ mục ghép `(project_id, done, due_date)`.
- Dữ liệu của việc nằm ở bảng khác: người được giao (`task_assignees`), nhãn (`label_tasks`), nhắc nhở (`task_reminders`), tệp đính kèm, bình luận, quan hệ giữa các việc, vị trí theo từng view (`task_positions`).
- **Label** (`label.go`): `id`, `title` (≤ 250), `description`, `hex_color`, `created_by_id`; gắn vào việc qua bảng nối `label_tasks` (`task_id`, `label_id`).
- **Quan hệ việc** (`task_relation.go`): 11 kiểu `subtask`, `parenttask`, `related`, `duplicateof`, `duplicates`, `blocking`, `blocked`, `precedes`, `follows`, `copiedfrom`, `copiedto`; tạo quan hệ thì tạo luôn quan hệ ngược. Việc con là quan hệ `subtask`, không có cột "cha", không giới hạn số cấp.
- **Quyền** (`permissions.go`): `Read` = 0, `Write` = 1 ("Can write in a like projects and tasks. Cannot create new projects"), `Admin` = 2 ("Can manage a project, can do everything"). Chia sẻ dự án theo người dùng (`users_projects`), theo team (`team_projects`), hoặc bằng link (`link_shares`). Dự án còn có `owner_id` riêng, nên một dự án có thể có nhiều người quyền Admin.

## Giao diện (demo)

- Thanh bên: Overview, Upcoming, Projects, Labels, Teams, rồi danh sách dự án (dự án gắn sao nằm trên). Mỗi tài khoản có dự án mặc định **Inbox** (thấy ở ảnh `01`); trang Settings › General có mục "Default project" đang là Inbox (không lưu ảnh).
- Tạo dự án (hộp "New project"): Title, Parent Project, Color. Dự án mới có sẵn bốn view List | Gantt | Table | Kanban (ảnh `02`).
- Thêm việc nhanh ở ô "Add a task…" có cú pháp tắt: `*nhãn`, `!mức ưu tiên`, ngày bằng ngôn ngữ tự nhiên. Thử "Write report chapter 2 *report !3 next friday" cho ra việc có nhãn `report`, ưu tiên High, "Due in 5 days". List hiển thị ưu tiên bằng chữ (High, Medium), nhãn dạng chip, hạn "Due in 5 days" (ảnh `02`).
- Kanban (ảnh `03`): ba bucket mặc định **To-Do**, **Doing**, **Done**, bucket Done có dấu tích. Thẻ hiện số `#1`, hạn, nhãn, ưu tiên. Kéo thả bằng chuột chạy được. Kéo việc "Review database design" vào Done thì thẻ hiện nhãn "Fertig" (Done): đúng với chú thích `done_bucket_id` trong mã.
- Menu của cột (ảnh `05`): Limit ("Nicht festgelegt"), Done column, Default column, Collapse column, Delete.
- Chi tiết việc là hộp thoại (ảnh `04`): `#số` + tiêu đề, dòng "dự án > bucket"; Priority, Due date, Labels, Description (trình soạn rich text), Comments. Cột nút bên phải: Mark as done, Unsubscribe, Add to favorites; nhóm Organisation: Add label, Set priority, Set progress, Set color; nhóm Management: Assign user, Add attachments, Add relation, Move, Duplicate; nhóm Date and time: Set due date, **Set start date**, **Set end date**, Set reminders, Set repeating; Delete; cuối hộp có "Created … by demo / Updated …". Hạn, ngày bắt đầu, ngày kết thúc là ba trường riêng.
- Mức ưu tiên (ô chọn trong chi tiết việc, đọc bằng cách liệt kê các tùy chọn): 0 Not set, 1 Low, 2 Medium, 3 High, 4 Urgent, 5 DO NOW. Trong mã chỉ lưu số nguyên, không thấy hằng số tên.
- Menu dự án: Edit, Views, Background, Share, Duplicate, Archive, Subscribe, Webhooks, Create project (dự án con), Delete. Hộp "Edit views" có chế độ cấu hình bucket Manual hoặc Filter.
- Chia sẻ (ảnh `06`): chia cho người dùng, cho team, hoặc tạo link chia sẻ (quyền, tên và mật khẩu tùy chọn). Ô chọn quyền có ba mức: Nur Leserechte (Read only) = 0, Lesen & Schreiben (Read & write) = 1, Admin = 2. Chưa tạo link thật.
- Settings: Default project, Default view, Minimum visible task priority, Default due time ("Used as the default time when setting a task's due date without specifying a time"), Language, Time zone, Week starts on, Date format, Color scheme, Quick Add Magic mode; ngoài ra có CalDAV, Atom Feed, API Tokens, Webhook Notifications.

## Chưa xem

- Chưa mở view Gantt và Table, chưa xem phần nhắc nhở và lặp lại ngoài tên nút.
- Trong menu dự án và Settings đã xem không thấy mục nhận email thành việc hay nạp link `.ics` làm lịch; chưa kiểm tra toàn bộ ứng dụng.
- Không thấy lưới giờ để xếp việc vào khung giờ ở các màn đã xem (Gantt dùng ngày bắt đầu và kết thúc của việc, chưa mở).
