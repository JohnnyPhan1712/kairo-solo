# Nâng cấp thanh chọn nhiều việc & menu chuột phải Task / Sidebar theo Asana

- Nhánh: `feat/bulk-va-chuot-phai` (tạo từ `main` sau khi duyệt kế hoạch) · Lập kế hoạch: 2026-12-05 · Trạng thái: **đang chốt** (chờ người dùng duyệt)
- Mục tiêu: hoàn thiện thanh nổi `Selected tasks` gần tương đương Asana (SUM cột số, Mark complete/incomplete, Edit fields, Add collaborators, Convert to, Create dependency trên List & Gantt) và bổ sung menu chuột phải thống nhất cho Task (List, Board, Calendar, Gantt — gồm hành vi đa chọn và `Create follow-up task`) cùng Dự án ở Sidebar `Starred`. *(Phần Documents — thanh nổi chọn nhiều, chuột phải đơn & nhóm, ẩn nút `⋯` trên desktop — đã hoàn tất ở `feat/documents-bulk-select` và gộp `main`.)*
- Không làm (người dùng chốt 2026-12-05): `Merge duplicate tasks` (gộp việc), `Add card image` trên Board, `Convert to › Approval`, `Add to portfolio` ở Sidebar dự án, tách 2 nút Move section / Move to project riêng (giữ 1 nút Move gộp cho gọn). Không thay đổi CSDL (0 migration).

## Quy tắc kiểm chứng trước và sau khi code
- Trước khi code từng bước có mục Asana chưa thử sâu (cụ thể: hộp thoại/luồng `Create follow-up task` và hành vi sửa nhiều kiểu field trong `Edit fields`), mở Asana bằng Playwright đối chiếu lại chi tiết giao diện, không tự chế.
- Đổi hành vi module nào thì cập nhật file tương ứng ở `docs/nghiep-vu/` trong cùng commit; có thêm/bỏ BR, UC thì chạy `php tools/danh-so.php`.
- Sau mỗi bước code: kiểm tra quyền (Owner / Editor / Commenter / Viewer, dự án lưu trữ, Field access), Undo, ánh xạ bàn phím/truy cập (ARIA `role=menu`, `Esc`, không tràn khung nhìn), Light & Dark mode.

## Đã xem Asana (khảo sát nền 2026-12-05 bằng Playwright + ảnh người dùng)
- **My tasks & Project `Work requests` (List, Board, Calendar, Sidebar):**
  - Thanh nổi `Selected tasks`: `N tasks selected` + `Estimated time (SUM): 2h 30m`, cụm nút nhanh và menu `...` gồm `Mark complete`, `Edit fields`, `Add collaborators`, `Copy task links`, `Convert to >` (`Task`, `Milestone`, `Approval`, `Subtask`), `Create dependency`, `Merge duplicate tasks`.
  - `Edit fields` & `Add collaborators` là **popover gọn neo ngay trên thanh nổi** (không phải modal che toàn màn hình): `Edit fields` dạng bảng 2 cột (tên field | giá trị chung hoặc `Multiple Values`); `Add collaborators` dạng hộp chip thành viên giống hộp `Members` ở panel.
  - **Chuột phải khi đang chọn nhiều:** chuột phải vào một việc *nằm trong nhóm đang chọn* giữ nguyên nhóm và mở menu 4 mục (`Mark complete`, `Convert to >`, `Copy task links`, `Delete tasks`); chuột phải vào việc *chưa chọn* bỏ nhóm cũ và mở menu 1 việc.
  - Menu 1 việc (List / Board / Calendar): `Duplicate task`, `Create follow-up task`, `Mark complete/incomplete`, `Add subtask` *(ẩn ở Calendar)*, `Convert to >` (`Task`, `Milestone`, `Subtask`), `Open task details`, `Open in new tab`, `Copy task link`, `Delete task`.
  - Sidebar dự án: `Share project`, `Open in new tab`, `Copy link`, `Set color & icon >` *(bảng 16 màu 2×8, Kairo dùng `Set color >` 16 màu sẵn có)*, `Rename`, `Add/Remove from starred`, `Archive project`.

## Các bước

- [ ] 1. **Nâng cấp thanh nổi chọn nhiều việc (`Selected tasks`)**
  - Bối cảnh: hiện [bulk-bar.blade.php](../../resources/views/shared/bulk-bar.blade.php) và [view-select.js](../../resources/js/tasks/view-select.js) mới có `Move`, `Assign`, `Due date`, `Delete`, `Create dependencies` (chỉ Gantt), `...` (`Mark complete`, `Copy task links`).
  - Phạm vi:
    - **Hiển thị tổng số (`SUM`) trên thanh nổi:** tính trên `selTasks` cho các cột số đang bật trong view (`totalable(c)` ở `view-options.js`), ưu tiên `Estimated time` trước rồi tới các cột số khác đang hiển thị, tối đa **2 mục** có tổng khác 0 (ví dụ `Estimated time (SUM): 2h 30m`); tôn trọng định dạng `fmtMins` / `fmtNum`.
    - **Bố cục nút hợp lý:** giữ 1 nút `Move` (Section + Project), `Assign`, `Due date`, `...`, `Delete` *(đặt ngoài cùng bên phải trước `| ✕` cho đồng bộ với thanh `Selected documents`, hoặc trước `...` như Asana tùy người dùng chốt lúc duyệt)*; đưa `Create dependency` từ nút rời Gantt vào menu `...` và bật cho **cả List lẫn Gantt** khi chọn từ 2 việc trở lên cùng dự án và `canOrder`.
    - **`Mark complete` / `Mark incomplete`:** tự đổi nhãn sang `Mark incomplete` nếu tất cả việc đang chọn đã `done`; ngược lại hiện `Mark complete`. Một toast Undo chung cho cả nhóm.
    - **`Edit fields` (popover trên thanh nổi):** hiện `Estimated time` (khi bật/hiển thị) và các custom field chung của các việc đang chọn (trừ `section`), tôn trọng khóa Field access (`BR03.04`, hiện ổ khóa nếu bị khóa). Hiện giá trị chung nếu mọi việc giống nhau, `Multiple Values` nếu khác nhau; đổi một lần áp cho mọi việc hợp lệ kèm 1 toast Undo. Hỗ trợ đủ 6 kiểu field (`single_select`, `multi_select`, `people`, `number`, `text`, `date`) và `Estimated time`.
    - **`Add collaborators` (popover trên thanh nổi):** hiện khi có ít nhất 1 việc dự án mà người dùng có quyền Commenter trở lên (`BR02.04`). Chọn thành viên chung của các dự án đang chọn để thêm làm collaborator hàng loạt (dùng đồng bộ tự động `t.collaborators` ở `organize.js`), 1 toast Undo.
    - **`Convert to >` (menu con trong `...`):** `Task` (bỏ mốc và/hoặc bỏ việc con), `Milestone` (`BR02.10`), `Subtask` (mở hộp chọn việc cha `parentPicker` nâng cấp nhận mảng nhiều việc `tasks[]`, hoạt động kể cả khi detail panel đang đóng, tuân thủ `BR02.09` & `BR02.05` khi chuyển dự án, có Undo).
  - File: `resources/views/shared/bulk-bar.blade.php`, `resources/js/tasks/view-select.js`, `resources/js/tasks/widgets.js`, `resources/views/components/detail-panel.blade.php`, `docs/nghiep-vu/03-to-chuc-viec.md`.
  - Xong khi: đủ 6 tính năng hoạt động trên List / Board / Gantt (My tasks & Project), tôn trọng quyền & Field access, Undo khôi phục đúng, không trùng thuộc tính HTML (`test_rendered_views_have_no_duplicate_attributes`), không lỗi console.

- [ ] 2. **Menu chuột phải thống nhất cho Task (List, Board, Calendar, Gantt) & `Create follow-up task`**
  - Bối cảnh: hiện chỉ có `tlMenu` rời ở [timeline.blade.php](../../resources/views/shared/timeline.blade.php) và [view.js](../../resources/js/tasks/view.js) vẫn xóa `sel` ở mọi sự kiện `contextmenu` pha capture (đã xử lý riêng `docSel` cho Documents, cần áp dụng tương tự cho `sel`).
  - Phạm vi:
    - **Kiểm chứng nhanh trên Asana:** thử mở hộp thoại/luồng `Create follow-up task` trước khi code, ghi bổ sung vào mục "Đã xem Asana".
    - **Sửa `unpick` ở `view.js`:** chuột phải vào một việc nằm trong nhóm `sel` (`sel.length >= 2`) thì **giữ nguyên `sel`** và mở menu chuột phải nhiều việc (`Mark complete / incomplete`, `Convert to >`, `Copy task links`, `Delete tasks`); chuột phải vào việc chưa chọn thì bỏ `sel` và mở menu 1 việc; chuột phải ra vùng trống vẫn bỏ chọn và đóng menu.
    - **Component chung `shared/task-context-menu.blade.php`:** thay thế luôn `tlMenu` ở Gantt; gắn `@contextmenu` vào hàng việc & hàng việc con ở List, thẻ ở Board (`board-card.blade.php`), thẻ ngày & mục khay `No date` ở Calendar, thanh/mốc/hàng ở Gantt (bỏ qua khi chuột phải trong ô `<input>` đang gõ).
    - **Menu 1 việc (lọc theo quyền và loại việc):** `Duplicate task` *(ẩn nếu là việc con, `BR02.12`)*, `Create follow-up task` *(tạo việc theo dõi cá nhân trong My tasks giao cho mình kèm tiêu đề gợi ý `"Follow up on <tên việc>"` và link tới việc gốc trong mô tả, đi qua `POST /tasks` sẵn có, toast có link mở việc mới)*, `Mark complete / incomplete`, `Add subtask` *(ẩn với việc con và Calendar; mở danh sách việc con và focus thẳng ô nhập ở List/Board/Gantt)*, `Convert to >` (`Task` / `Milestone` / `Subtask`) + `Remove as subtask` *(khi là việc con)*, `Clear dates` *(chỉ Gantt khi có ngày)*, `Open task details`, `Open in new tab`, `Copy task link`, `Delete task` (đỏ, Trash + Undo).
    - Định vị menu không tràn mép màn hình (`fit` sau `$nextTick`, submenu `Convert to >` tự lật trái/phải), đóng bằng `Esc`, click ngoài, cuộn trang (trừ cuộn bên trong chính menu).
  - File: `resources/views/shared/task-context-menu.blade.php` (mới), `resources/views/shared/task-view.blade.php`, `resources/views/shared/board-card.blade.php`, `resources/views/shared/timeline.blade.php`, `resources/js/tasks/view.js`, `resources/js/tasks/view-select.js`, `resources/js/tasks/view-calendar.js`, `docs/nghiep-vu/02-viec.md`, `docs/nghiep-vu/03-to-chuc-viec.md`.
  - Xong khi: chuột phải hoạt động nhất quán trên cả 4 view (List, Board, Calendar, Gantt), hành vi khi chọn nhiều khớp Asana, `Create follow-up task` tạo đúng việc kèm link, quyền Viewer/Commenter chỉ hiện nhóm mục xem (`Open`, `Copy link`).

- [ ] 3. **Menu chuột phải cho Dự án trên Sidebar (`Starred`)**
  - Bối cảnh: [starred.blade.php](../../resources/views/projects/partials/starred.blade.php) chỉ liệt kê link dự án đã gắn sao; máy chủ đã sẵn đủ endpoint `PATCH /projects/{project}` (`name`, `color`, `archived`, chỉ Owner qua `ProjectPolicy::manage`), `PATCH /projects/{project}/star`, và query `?share=1` ở [head.blade.php](../../resources/views/projects/partials/head.blade.php).
  - Phạm vi:
    - Truyền thêm cờ `owner` (`$p->pivot->role === 'owner'`) cho từng dự án ở `starred.blade.php` (và giữ cờ này trong event `star-changed`).
    - Menu chuột phải trên từng mục dự án ở Sidebar `Starred`: `Share project` *(đang ở trang dự án đó thì `$dispatch('open-share')`, trang khác mở `/projects/{id}?share=1`)*, `Open in new tab`, `Copy link`, `Set color >` *(Chủ dự án: submenu bảng 16 màu `<x-ink-grid>`)*, `Rename` *(Chủ dự án: sửa tên tại chỗ ngay trên sidebar, Enter/blur lưu, Esc hủy)*, `Remove from starred`, `Archive project` *(Chủ dự án)*.
    - Đồng bộ tức thời qua sự kiện `project-updated` / `star-changed`: đổi tên, đổi màu, bỏ sao, lưu trữ từ sidebar cập nhật ngay tiêu đề/màu của trang dự án hoặc bảng `/projects` nếu đang mở, và ngược lại.
  - File: `resources/views/projects/partials/starred.blade.php`, `resources/views/projects/partials/head.blade.php`, `resources/js/modules/projects.js`, `docs/nghiep-vu/04-du-an.md`.
  - Xong khi: Chủ dự án dùng đủ 7 mục; Editor/Commenter/Viewer chỉ thấy 4 mục không quản trị (`Share project`, `Open in new tab`, `Copy link`, `Remove from starred`); đổi màu/tên đồng bộ không cần tải lại trang.

- [ ] 4. **Kiểm thử tự động, rà soát và nghiệm thu giao diện**
  - Phạm vi:
    - Viết bộ Playwright E2E `tests/e2e/bulk-context.spec.js` (thanh nổi `Selected tasks`, chuột phải Task 4 view + đa chọn + `Create follow-up task`, chuột phải Sidebar dự án theo vai trò).
    - Chạy đủ: `npm run build`, `php artisan test`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse --memory-limit=1G`, Playwright E2E + smoke axe (Light & Dark).
    - Kiểm tra trực tiếp trên trình duyệt thật ở cả Light & Dark, 0 lỗi console/network, đối chiếu lại mục "Đã xem Asana".
  - File: `tests/e2e/bulk-context.spec.js` (mới), `docs/progress.md`.
  - Xong khi: toàn bộ bộ test xanh, đối chiếu đạt từng mục ở "Đã xem Asana", sẵn sàng gộp `main` và hỏi trước khi push/deploy.

## Rủi ro & cách giảm
- **`parentPicker` đang gắn bên trong `detail-panel.blade.php`:** khi chọn nhiều việc, panel tự đóng (`panel = null`) nên sự kiện `parent-picker` sẽ không mở được hộp chọn việc cha nếu vẫn để trong panel. → Tách hộp `parentPicker` ra dùng chung ở `task-view` (hoặc 1 dialog duy nhất) để hoạt động cả từ panel, menu chuột phải lẫn thanh chọn nhiều.
- **Nhiều lời gọi `PATCH` đồng loạt khi `Edit fields` / `Add collaborators` / `Convert to` trên nhiều việc:** dùng cơ chế queue sẵn có của `organize.js` (`push`) và một `undoable(...)` chung; với `setParent` nhiều việc gọi tuần tự từng việc và gom 1 toast Undo chung (tránh 409/race trên cùng việc cha).
- **Trùng sự kiện `contextmenu` và menu tràn mép / bị `overflow-hidden` cắt:** toàn bộ context menu render bằng `fixed z-50` ở gốc view/sidebar (tương tự `doc-context-menu.blade.php` vừa làm), tự `fit` tọa độ sau `$nextTick`, tự đóng khi `Esc` hoặc cuộn ngoài menu.
- **Quyền và Field access ở thao tác hàng loạt:** `Edit fields` phải kiểm `fieldLocked` / `colLocked` theo từng việc (bỏ qua việc bị khóa và thông báo số mục bỏ qua nếu có), tuyệt đối không gửi ghi đè trường bị khóa; máy chủ vẫn giữ Policy/403 làm lớp bảo vệ chính.
