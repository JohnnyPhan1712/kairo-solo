# Nâng cấp thanh chọn nhiều việc & menu chuột phải Task / Sidebar theo Asana

- Nhánh: `feat/bulk-va-chuot-phai` (tạo từ `main` sau khi người dùng duyệt kế hoạch) · Lập kế hoạch: 2026-12-05 · Trạng thái: **đang chốt** (đã chốt đủ 7/7 điểm với người dùng, chờ duyệt bắt đầu làm)
- Mục tiêu: hoàn thiện thanh nổi `Selected tasks` chuẩn Asana (SUM cột số, tách 2 nút `Move group` + `Move project`, `Mark complete/incomplete`, `Edit fields`, `Add collaborators`, `Convert to`, `Create dependency` trên List & Gantt), đồng bộ thứ tự nút `Selected documents` theo Asana, và bổ sung menu chuột phải thống nhất cho Task (List, Board, Calendar, Gantt — gồm hành vi đa chọn và `Create follow-up task` tái sử dụng hộp `+ Create › Task`) cùng Dự án ở Sidebar `Starred`. *(Phần Documents — chọn nhiều, chuột phải đơn & nhóm, ẩn nút `⋯` trên desktop — đã hoàn tất ở `feat/documents-bulk-select` và gộp `main`.)*
- Không làm (người dùng chốt 2026-12-05): `Merge duplicate tasks`, `Add card image` trên Board, `Convert to › Approval`, `Add to portfolio` và `Rename` ở chuột phải Sidebar dự án, chuột phải trên bảng trang `/projects` (Asana không có), khối Custom fields trong `Project settings › Project details`. **Không có migration CSDL (0 migration).**

## Quy tắc kiểm chứng trước và sau khi code
- **Mặc định học đúng theo Asana** (bố cục, thứ tự nút/mục, hành vi); chỉ khác khi bị giới hạn bởi nghiệp vụ Kairo đã chốt (1 việc 1 dự án `BR02.05`, không có Portfolio/Approval/ảnh bìa thẻ).
- Đổi hành vi module nào thì cập nhật file tương ứng ở `docs/nghiep-vu/` trong cùng commit; có thêm/bỏ BR, UC thì chạy `php tools/danh-so.php`.
- Sau mỗi bước code: kiểm tra quyền (Owner / Editor / Commenter / Viewer, dự án lưu trữ, Field access), Undo, ARIA (`role=menu`, `Esc`, không tràn khung nhìn), Light & Dark mode.

## Đã xem Asana (khảo sát trực tiếp 2026-12-05 bằng Playwright + ảnh người dùng)
- **My tasks & Project `Work requests` (List, Board, Calendar, Sidebar, `/projects/browse`):**
  - **Thanh nổi `Selected tasks`:** `N tasks selected` + `Estimated time (SUM): 2h 30m` | `⇅ Move tasks between groups` (`Groups`: danh sách nhóm hiện hành của view) | `📋 Edit project or section` | `Assign` | `Due date` | `Delete` | `...` | `✕`.
  - **Menu `...` trên thanh nổi:** `Mark complete`, `Edit fields` *(popover bảng 2 cột neo trên thanh nổi: tên field | giá trị chung hoặc `Multiple Values`)*, `Add collaborators` *(popover gọn dạng chip thành viên neo trên thanh nổi)*, `Copy task links`, ---, `Convert to >` (`Task`, `Milestone`, `Approval`, ---, `Subtask`), `Create dependency`, `Merge duplicate tasks`.
  - **Chuột phải khi đang chọn nhiều:** chuột phải vào một việc *nằm trong nhóm đang chọn* giữ nguyên nhóm và mở đúng 4 mục gọn (`Mark complete`, `Convert to >`, `Copy task links`, `Delete tasks`); chuột phải vào việc *chưa chọn* bỏ nhóm cũ và mở menu 1 việc.
  - **Menu 1 việc (List / Board / Calendar):** `Duplicate task`, `Create follow-up task`, `Mark complete/incomplete`, `Add subtask` *(ẩn ở Calendar)*, ---, `Convert to >` (`Task`, `Milestone`, `Subtask`), ---, `Open task details`, `Open in new tab`, `Copy task link`, ---, `Delete task`.
  - **`Create follow-up task`:** mở chính hộp tạo nhanh `+ Create › Task`, điền sẵn `Title = Follow up on "<tên việc>"`, `Project = trống` (My tasks, chọn dự án khác được ngay trong hộp), `Description = link tới việc gốc`, có chọn hạn và nút `Create task`.
  - **Dự án (Sidebar & `/projects`):** trang `/projects` trên Asana **không** có menu chuột phải; chỉ có ở Sidebar với `Share project`, `Open in new tab`, `Copy link`, `Set color & icon >` *(bảng 16 màu 2×8)*, `Rename` *(bỏ theo chốt người dùng)*, `Remove from starred`, `Add to portfolio` *(bỏ)*, `Archive project`.

## Các bước

- [ ] 1. **Nâng cấp thanh nổi `Selected tasks` chuẩn Asana & đồng bộ `Selected documents`**
  - Bối cảnh: [bulk-bar.blade.php](../../resources/views/shared/bulk-bar.blade.php) và [view-select.js](../../resources/js/tasks/view-select.js) hiện gộp Section + Project vào 1 nút `Move`, `Create dependencies` chỉ bật ở Gantt, và `...` mới có `Mark complete`, `Copy task links`. Backend `PATCH /tasks/{id}` đã hỗ trợ khóa dòng `lockForUpdate()` + trộn JSON `field_values` (`TaskService.php`), `POST /tasks/{id}/collaborators`, `PATCH /tasks/{id}/parent` đều đã có sẵn.
  - Phạm vi:
    - **Tổng cột số (`SUM`) trên thanh nổi:** tính trên `selTasks` cho các cột số đang bật (`totalable(c)` ở `view-options.js`), ưu tiên `Estimated time` trước rồi tới cột số khác đang hiển thị, tối đa **2 mục** khác 0 (vd `Estimated time (SUM): 2h 30m`), dùng `fmtMins` / `fmtNum`.
    - **Tách 2 nút đầu chuẩn Asana & giữ đúng thứ tự nút:**
      - Nút 1 (`arrow-up-down`, `Move tasks between groups`): hiện khi view có `groupField` đổi được (Section hoặc field `single_select` đang Group by; ẩn nếu field nhóm bị khóa Field access); bấm chọn nhóm đích để chuyển cả nhóm việc kèm 1 toast Undo.
      - Nút 2 (`folder-input`, `Move to project`): chuyển dự án / `Only me` (`BR02.05`, giữ quyền chỉ người tạo hoặc Chủ dự án đưa việc ra khỏi dự án).
      - Thứ tự mặt ngoài chuẩn Asana: `N tasks selected` · `[SUM]` · `Move group (⇅)` · `Move project` · `Assign` · `Due date` · `Delete` · `...` | `✕`.
    - **Menu `...` trên `Selected tasks`:**
      - `Mark complete` / `Mark incomplete`: tự đổi thành `Mark incomplete` khi mọi việc đang chọn đều đã `done`; 1 toast Undo chung.
      - `Edit fields` (popover bảng 2 cột neo trên thanh nổi): liệt kê `Estimated time` (khi bật/hiển thị) và toàn bộ custom field chung của các việc đang chọn (đủ 6 kiểu: `single_select`, `multi_select`, `people`, `number`, `text`, `date`; trừ `section`). Ở Project dùng hết field dự án; ở My tasks luôn có field cá nhân + `Estimated time`, thêm field dự án nếu mọi việc chọn cùng thuộc 1 dự án (`BR02.08`). Hiện giá trị chung hoặc `Multiple Values`; ô select cho gõ tạo nhanh option mới; hiện ổ khóa và chặn sửa nếu bị giới hạn Field access (`BR03.04`); 1 toast Undo chung.
      - `Add collaborators` (popover gọn neo trên thanh nổi): hiện khi có ít nhất 1 việc dự án mà người dùng có quyền Commenter trở lên (`BR02.04`); chọn thành viên chung của các dự án đang chọn để thêm làm collaborator hàng loạt qua sync `t.collaborators` sẵn có (`organize.js`), 1 toast Undo chung.
      - `Copy task links`.
      - `Convert to >`: `Task` (bỏ mốc và/hoặc bỏ việc con), `Milestone` (`BR02.10`), `Subtask` (tách `parentPicker` ra khỏi `detail-panel.blade.php` thành hộp dùng chung hoạt động cả khi panel đóng, nâng cấp nhận mảng nhiều việc `tasks[]`, tuần tự gọi `setParent` kèm 1 toast Undo chung, hỏi 1 dòng nếu cha ở dự án khác `BR02.09` / `BR02.05`).
      - `Create dependency`: dời từ nút rời Gantt vào `...`, bật cho **cả List lẫn Gantt** khi chọn ≥ 2 việc cùng dự án và `canOrder`.
    - **Đồng bộ `Selected documents` theo cùng quy luật Asana:** đổi nút `Delete` đứng trước `⋯` (`Move to` · `Category` · `Rename` · `Copy links` · `Delete` · `⋯` | `✕`; khi chọn tệp/link không có nút `⋯` thì `Delete` vẫn nằm ngoài cùng bên phải trước `| ✕`).
  - File: `resources/views/shared/bulk-bar.blade.php`, `resources/js/tasks/view-select.js`, `resources/js/tasks/widgets.js`, `resources/views/components/detail-panel.blade.php`, `docs/nghiep-vu/03-to-chuc-viec.md`, `docs/nghiep-vu/05-tai-lieu.md`, `tests/e2e/document.spec.js`.
  - Xong khi: đủ 6 tính năng mới + tách 2 nút Move chạy mượt trên List / Board / Gantt (My tasks & Project), tôn trọng quyền & Field access, Undo khôi phục đúng, `Selected documents` đồng bộ thứ tự nút, không trùng thuộc tính HTML, 0 lỗi console.

- [ ] 2. **Menu chuột phải thống nhất cho Task (List, Board, Calendar, Gantt) & `Create follow-up task`**
  - Bối cảnh: hiện chỉ có `tlMenu` rời ở [timeline.blade.php](../../resources/views/shared/timeline.blade.php) và [view.js](../../resources/js/tasks/view.js) vẫn xóa `sel` ở mọi sự kiện `contextmenu` pha capture. Hộp `+ Create › Task` ([create/partials/top-bar.blade.php](../../resources/views/create/partials/top-bar.blade.php), [modules/create.js](../../resources/js/modules/create.js)) đã tồn tại toàn cục trên mọi trang.
  - Phạm vi:
    - **Sửa `unpick` ở `view.js`:** chuột phải vào mục `[data-task-item]` đang nằm trong `sel` (`sel.length >= 2`) → **giữ nguyên `sel`** và mở menu chuột phải 4 mục chuẩn Asana (`Mark complete / incomplete`, `Convert to >`, `Copy task links`, `Delete tasks`); chuột phải vào việc chưa chọn → bỏ `sel`, mở menu 1 việc; chuột phải ra vùng trống → bỏ chọn & đóng menu.
    - **Component chung `shared/task-context-menu.blade.php`:** thay thế hẳn `tlMenu` cũ ở Gantt; gắn `@contextmenu` vào hàng việc & hàng việc con ở List, thẻ ở Board (`board-card.blade.php`), thẻ ngày & mục khay `No date` ở Calendar, thanh/mốc/hàng ở Gantt (bỏ qua khi chuột phải trong `<input>`/`<textarea>` đang gõ).
    - **Menu 1 việc chuẩn Asana (lọc theo quyền và loại việc):** `Duplicate task` *(ẩn với việc con, `BR02.12`)*, `Create follow-up task`, `Mark complete / incomplete`, `Add subtask` *(ẩn với việc con và Calendar; tự mở mũi tên/danh sách việc con và focus thẳng ô nhập ở List/Board/Gantt)*, ---, `Convert to >` (`Task` / `Milestone` / `Subtask`) + `Remove as subtask` *(khi là việc con)*, `Clear dates` *(chỉ Gantt khi có ngày)*, ---, `Open task details`, `Open in new tab` (`?task=<id>`), `Copy task link`, ---, `Delete task` (đỏ, Trash + Undo).
    - **`Create follow-up task` tái sử dụng hộp `+ Create › Task` (giống Asana 100%):** nâng cấp `openTask(prefill)` nhận `@quick-add.window="openTask($event.detail)"`, thêm ô `Description` gọn (tùy chọn) vào hộp `New task`; bấm `Create follow-up task` mở hộp với `title = Follow up on "<tên việc>"`, `project = ''` (My tasks, chọn dự án khác được), `description = link tới việc gốc`; tạo qua `POST /tasks` sẵn có, toast có nút mở việc mới.
    - Định vị menu thông minh (`fit` tọa độ sau `$nextTick`, submenu `Convert to >` tự lật trái/phải), đóng bằng `Esc`, click ngoài, cuộn ngoài menu.
  - File: `resources/views/shared/task-context-menu.blade.php` (mới), `resources/views/shared/task-view.blade.php`, `resources/views/shared/board-card.blade.php`, `resources/views/shared/timeline.blade.php`, `resources/views/create/partials/top-bar.blade.php`, `resources/js/modules/create.js`, `resources/js/tasks/view.js`, `resources/js/tasks/view-select.js`, `resources/js/tasks/view-calendar.js`, `docs/nghiep-vu/02-viec.md`, `docs/nghiep-vu/03-to-chuc-viec.md`.
  - Xong khi: chuột phải hoạt động nhất quán trên cả 4 view (List, Board, Calendar, Gantt), hành vi khi chọn nhiều khớp Asana, `Create follow-up task` mở đúng hộp `New task` điền sẵn và tạo đúng việc kèm link, quyền Viewer/Commenter chỉ hiện nhóm mục xem (`Open`, `Copy link`).

- [ ] 3. **Menu chuột phải Dự án trên Sidebar (`Starred`)**
  - Bối cảnh: [starred.blade.php](../../resources/views/projects/partials/starred.blade.php) chỉ liệt kê link dự án đã gắn sao; máy chủ đã sẵn đủ `PATCH /projects/{project}` (`color`, `archived`, chỉ Owner qua `ProjectPolicy::manage`), `PATCH /projects/{project}/star`, và query `?share=1` ở [head.blade.php](../../resources/views/projects/partials/head.blade.php). Trang `/projects` không làm chuột phải (đúng theo Asana).
  - Phạm vi:
    - Truyền thêm cờ `'owner' => $p->pivot->role === 'owner'` cho từng dự án ở `starred.blade.php` (và giữ cờ này trong event `star-changed`).
    - Menu chuột phải 6 mục chuẩn Asana (bỏ `Rename` và `Add to portfolio` theo chốt): `Share project` *(đang ở trang dự án đó thì `$dispatch('open-share')`, trang khác đi tới `/projects/{id}?share=1`)*, `Open in new tab`, `Copy link`, `Set color >` *(Chủ dự án: submenu bảng 16 màu `<x-ink-grid>`)*, `Remove from starred`, `Archive project` *(Chủ dự án)*.
    - Đồng bộ tức thời qua sự kiện `project-updated` / `star-changed`: đổi màu, bỏ sao, lưu trữ từ sidebar cập nhật ngay đầu trang dự án hoặc bảng `/projects` nếu đang mở, và ngược lại.
  - File: `resources/views/projects/partials/starred.blade.php`, `resources/views/projects/partials/head.blade.php`, `resources/js/modules/projects.js`, `docs/nghiep-vu/04-du-an.md`.
  - Xong khi: Chủ dự án dùng đủ 6 mục; Editor/Commenter/Viewer chỉ thấy 4 mục không quản trị (`Share project`, `Open in new tab`, `Copy link`, `Remove from starred`); đổi màu/lưu trữ đồng bộ ngay.

- [ ] 4. **Kiểm thử tự động, rà soát và nghiệm thu giao diện**
  - Phạm vi:
    - Viết bộ Playwright E2E `tests/e2e/bulk-context.spec.js` (thanh nổi `Selected tasks` đủ tính năng + Field access lock + Undo, chuột phải Task 4 view + đa chọn + `Create follow-up task`, chuột phải Sidebar dự án theo vai trò) và cập nhật `tests/e2e/document.spec.js` (kiểm thứ tự `Delete` trước `⋯`).
    - Chạy đủ: `npm run build`, `php artisan test`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse --memory-limit=1G`, Playwright E2E + smoke axe (Light & Dark).
    - Kiểm tra trực tiếp trên trình duyệt thật ở cả Light & Dark, 0 lỗi console/network, đối chiếu lại mục "Đã xem Asana".
  - File: `tests/e2e/bulk-context.spec.js` (mới), `tests/e2e/document.spec.js`, `docs/progress.md`.
  - Xong khi: toàn bộ bộ test xanh, đối chiếu đạt từng mục ở "Đã xem Asana", sẵn sàng gộp `main` và hỏi trước khi push/deploy.

## Rủi ro & cách giảm
- **`parentPicker` đang gắn bên trong `detail-panel.blade.php`:** khi chọn nhiều việc, panel tự đóng (`panel = null`) nên sự kiện `parent-picker` sẽ không mở được hộp chọn việc cha nếu vẫn để trong panel. → Tách hộp `parentPicker` ra dùng chung ở `task-view` (hoặc 1 dialog duy nhất) để hoạt động cả từ panel, menu chuột phải lẫn thanh chọn nhiều.
- **Nhiều lời gọi `PATCH` đồng loạt khi `Edit fields` / `Add collaborators` / `Convert to` trên nhiều việc:** dùng hàng đợi sẵn có của `organize.js` (`push`) và một `undoable(...)` chung; `TaskService` đã có `lockForUpdate()` trên JSON `field_values`; với `setParent` nhiều việc gọi tuần tự từng việc và gom 1 toast Undo chung (tránh 409/race trên cùng việc cha).
- **Trùng sự kiện `contextmenu` và menu tràn mép / bị `overflow-hidden` cắt:** toàn bộ context menu render bằng `fixed z-50` ở gốc view/sidebar (theo mẫu `doc-context-menu.blade.php`), tự `fit` tọa độ sau `$nextTick`, tự đóng khi `Esc` hoặc cuộn ngoài menu.
- **Quyền và Field access ở thao tác hàng loạt:** `Edit fields` và `Move group` kiểm `fieldLocked` / `colLocked` theo từng việc (bỏ qua việc bị khóa và báo rõ nếu có), tuyệt đối không gửi ghi đè trường bị khóa; máy chủ vẫn giữ Policy/403 làm lớp bảo vệ chính.
- **`Create follow-up task` đồng bộ ngay danh sách việc đang mở:** nếu người dùng đang ở đúng `My tasks` (hoặc đúng dự án vừa chọn trong hộp `New task`), gọi `window.taskSync?.adopt(...)` hoặc tải mới để thấy ngay việc vừa tạo mà không cần F5.
