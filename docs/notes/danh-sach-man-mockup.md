# Danh sách màn mockup — giai đoạn 3 bước 3

Cập nhật: 2026-10-28 · Trạng thái: **xong 13/19** (màn 1–8 duyệt 2026-10-28; thêm màn 18, 19 ngày 2026-10-28, **làm 18, 19 trước rồi mới 9 → 17**)

Cách làm: mỗi lần một màn, người dùng duyệt rồi mới sang màn sau. Màn 1 là **mẫu** (chốt phong cách panel, tab, toast, chuyển động, trạng thái) → duyệt xong mới làm hàng loạt.

Ràng buộc chung (xem `docs/decision.md`):
- Desktop là chính; mobile chỉ cần bố cục không chặn đường làm sau (kéo thả thay được bằng nút/form).
- Mỗi màn mới có trạng thái rỗng / đang tải / lỗi (gom thêm vào `states.blade.php` hoặc trong màn).
- Chuyển động: `x-transition` của Alpine, 150–300ms, tắt khi `prefers-reduced-motion`, không thêm thư viện.
- Giao diện tiếng Anh, dùng lại component có sẵn (`<x-shell>`, `<x-page-head>`, `<x-settings-tabs>`...) và dữ liệu giả ở `app/Support/MockData.php`. Route mockup: `/mockup/{screen}` qua `MockupController`.
- Nghiệp vụ lấy từ đặc tả UC (`dac-ta-use-case.md`), BR ở chương 2; audit trail xem `ra-soat-san-pham.md` mục 5.3–5.4.

## Thứ tự làm

| # | Màn | UC / BR | Sửa hay thêm | File mockup dự kiến | Ghi chú |
|---|-----|---------|--------------|---------------------|---------|
| 1 | ✅ **Chi tiết việc + tab History** (màn mẫu) | UC41, BR36, BR37 | Sửa | `task.blade.php`, `_task-view.blade.php` | Tab History cạnh Comments: ai, lúc nào, `cũ → mới`, "View previous version", nút Restore this value + cảnh báo đã bị sửa tiếp. Chăm chút (1 trong 3 màn chính). **Đã làm:** component `history-list.blade.php` (page History ở màn 13 dùng lại), tab trong `detail-panel.blade.php`, store History trong `tasks.js`, `MockData::history()`, thanh Mockup (Role, kiểu tải) ở `task.blade.php` |
| 2 | ✅ Toast hoàn tác | UC40, BR37 (Ctrl+Z) | Thêm (component dùng chung) | component mới trong `resources/views/components/` | "Task 'X' deleted · Undo", tự ẩn ~6 giây; gắn thử vào xóa việc ở My tasks. **Đã làm:** `toast.blade.php` (`$dispatch('app-toast', { text, undo, done })`, 6 giây, dừng khi rê chuột/focus, Ctrl+Z ngoài ô nhập), Undo cho xóa việc, bình luận; thanh Mockup Undo Works/Fails ở `my-tasks.blade.php` |
| 3 | ✅ Trash | UC43 | Thêm | màn mới `trash` (dự án và My tasks) | Ai xóa, khi nào, Restore; tự xóa hẳn sau 30 ngày; quyền theo mục 5.4. **Đã làm:** `trash.blade.php` (`?project=WDG` hoặc My tasks), bảng + tìm theo tên, Restore (từ chối việc con khi việc cha còn trong Trash), panel chỉ đọc (dải Deleted by + Restore, tab Comments/History không có Restore this value), nút thùng rác ở đầu trang dự án và My tasks; thanh Mockup Trash/Role/Load |
| 4 | ✅ Activity của dự án | UC42 | Thêm (tab dự án) | `project.blade.php` + partial mới | Dòng thời gian toàn dự án, lọc người / hành động / ngày, phân trang. **Đã làm:** `_activity.blade.php` (kiểu tab `activity` trong `VIEW_TYPES`, mở bằng `?view=activity`), nhóm theo ngày, bấm tên mở việc/page/message/Trash, nhãn In Trash / Permanently deleted, Undo import có hỏi xác nhận + toast Undo, Show older changes; thanh Mockup Role/Load |
| 5 | ✅ Dashboard dự án + Contribution | UC44 | Sửa | `_dashboard.blade.php` | Bảng Members: giao, xong, Story points, cập nhật, bình luận; Export evidence (in/PDF) + Export CSV. **Đã làm:** bảng Members → Contribution (thêm Updates, Comments, Former member, Total), bấm tên mở việc + nút "Activity of X" sang Activity đã lọc (`showActivity`, `actWho`), Export CSV (toast, nút thật ở màn 11), Export evidence mở `evidence.blade.php` (giấy trắng, in/PDF); số giả `former`, `counts` trong `MockData::clientState()` |
| 6 | ✅ Nhật ký admin | UC35 | Sửa | `audit.blade.php` | Chỉ siêu dữ liệu (ai, hành động, loại đối tượng, lúc, IP), không nội dung việc. **Đã làm:** bảng When / User (hoặc System) / Action / Object (loại + mã) / IP, bỏ cột tiêu đề việc và nút Export; lọc người, hành động, ngày; phân trang 10 dòng; trạng thái tải, lỗi, rỗng, 403 cho người không phải admin; `MockData::audit()` chỉ dùng hành động có trong BR36; thanh Mockup Signed in as / Load |
| 7 | ✅ Việc "Pending" trên bảng dự án | BR03 | Sửa | `project.blade.php`, `_view-parts.blade.php` | Việc vẫn hiện kèm nhãn Pending; người nhận Accept/Decline trong Inbox. **Đã làm:** component `pending-badge.blade.php` (List cột Assignee, Board), thanh Timeline và thẻ Calendar viền nét đứt, dải Pending trong panel chi tiết (Accept/Decline cho người nhận, cảnh báo sau 2 ngày), Inbox: việc "assigned" có Decline/Accept (bỏ chọn project và Convert); store `setAssignee` (giao người khác → Pending), `accept`, `decline`, `pendingNote`; My tasks và Schedule không hiện việc Pending; `MockData` thêm việc 37, 38 và `pending`, `assignedBy`, `assignedAt`. Màn 17 chỉ còn chăm chút bố cục Inbox |
| 8 | ✅ Hộp mời có link + trang nhận lời mời | UC39 | Sửa + thêm | hộp Share trong `_project-head.blade.php`; màn mới `invite` | Mời email bất kỳ, tạo/tắt link mời; trang nhận lời mời cho người đã/chưa có tài khoản. **Đã làm:** viết lại `share-dialog.blade.php` (UC16): mời nhiều email, kiểm tra từng địa chỉ, công tắc invite link theo vai trò + "New link" hỏi xác nhận, Pending invitations + Revoke, Editor/Viewer chỉ xem danh sách, thanh Mockup Role/Invitation email; `invite.blade.php` (UC39) 8 kết quả chọn bằng thanh Mockup; người mời giả Lan Pham, dự án giả UX Research Team (Minh Tran là chủ WDG) |
| 9 | ✅ Tạo dự án chọn mẫu | (mẫu dự án) | Sửa | `projects.blade.php` | Blank / Course project (section, mốc, Story points). **Đã làm:** hộp New project trong `projects.blade.php`: tên (báo lỗi rỗng, quá 100 ký tự), hai thẻ chọn Blank / Course project (xem trước section và 4 mốc chưa có hạn), ghi chú Story points và các tab tạo sẵn; Creating… → dòng "New" đầu bảng + toast (Course project nhắc đặt hạn mốc); lỗi: khung warn + "Try again"; thanh Mockup Create Works/Fails. Sửa `order()` chỉ sắp các dòng có `data-name` |
| 10 | ✅ Import CSV | UC38 | Thêm | màn mới `import` | 3 bước: tải/dán → ghép cột + xem trước, báo dòng lỗi → xác nhận; xong có toast Undo cả lô. **Đã làm:** màn mới `import.blade.php` (`/mockup/import`, thêm vào SCREENS và index), vào từ menu "…" mới ở đầu trang dự án (ẩn với Viewer): bước 1 chọn/thả file .csv hoặc dán (nút Paste an example), lỗi trước xem trước (rỗng, quá 1 MB, quá 500 dòng, không đọc được, thiếu cột Title); bước 2 bảng xem trước: mỗi cột có ô ghép (tự đoán theo tên cột, mỗi đích một cột), cột Check báo lỗi từng dòng (tiêu đề rỗng/quá 255, email không phải thành viên, ngày sai, Story points âm), đếm ready/skipped, section sẽ tạo mới; Import n tasks (lỗi: khung warn + Try again); bước 3 kết quả + toast Undo cả lô ("Import undone…"); Viewer: khung từ chối; thanh Mockup Role/File/Import |
| 11 | ✅ Nút Export CSV | UC37 | Sửa | menu "…" ở My tasks và dự án (`_view-parts.blade.php`) | Theo bộ lọc đang xem; UTF-8 BOM. **Đã làm:** hàm dùng chung `$store.tasks.csv(place, rows)` (UTF-8 BOM, ô bắt đầu bằng = + - @ thêm dấu nháy, tên file `<nơi>-<ngày>.csv`, tải thật bằng Blob); nút "…" cạnh Options chỉ ở List với Export CSV (mọi việc khớp bộ lọc, đúng thứ tự và cột đang hiện, ngày ISO; rỗng thì chỉ dòng tên cột, toast báo); Export CSV của bảng Contribution (`exportTeam`) thay toast giả ở màn 5 |
| 12 | Hướng dẫn lần đầu 3 bước | UC36 | Thêm | màn mới `onboarding` | Giờ làm việc → dán link `.ics` → xếp việc đầu tiên; bỏ qua được |
| 13 | Page: cảnh báo "đang sửa" | UC21, BR41 | Sửa | `_project-page.blade.php`, `_editor-bar.blade.php` | "X is editing this page" / "X and n others", vẫn sửa được |
| 14 | Schedule bỏ chế độ Tháng | quyết định 2026-10-27 | Sửa | `_planner.blade.php` (dòng 3, 136, 145) | Chỉ Day / Week |
| 15 | View bỏ nút thừa | `ra-soat-san-pham.md` 4.3 | Sửa | `_task-view.blade.php`, `_view-parts.blade.php` | Bỏ Make a copy, Save as a new tab, đổi icon tab; giữ Save view, Revert |
| 16 | Cài đặt thông báo gọn | 4.3 | Sửa | `reminders.blade.php` | Bỏ Pause/Resume, bỏ chọn nhịp; 4 mốc nhắc, email buổi sáng, email @mention, gửi thử |
| 17 | Chăm chút Hôm nay (Schedule ngày) và Inbox | — | Sửa | `schedule.blade.php`, `inbox.blade.php` | Hai màn chính còn lại; Accept/Decline trong Inbox đã làm ở màn 7 |
| 18 | ✅ Thuộc tính Due date một bộ chọn (kiểu Notion) | FR04, BR06 | Sửa | `x-date-picker`, `detail-panel.blade.php`, cột Due ở `_task-view.blade.php`, `tasks.js` | Gộp Start date + Due date thành một dòng Due date: một bộ chọn, công tắc **Start date** (thêm ô ngày bắt đầu, chỉ ngày) và **Include time** (giờ của hạn), Clear; mốc không có công tắc Start date. Cột List và panel hiện cùng dạng `Oct 19 → Oct 24, 17:00`. Không có Date format, Timezone, Remind. Làm trước màn 9. **Đã làm:** `date-picker.blade.php` thêm prop `task`: hai ô Start | Due ở đầu (ô đang chọn viền accent nhận ngày bấm tiếp), lịch tô dải ngày, công tắc Start date (ẩn với mốc) và Include time (mặc định 09:00), nút Today; bỏ hàng Today/Tomorrow/Next week khi dùng cho Due date. Panel gộp hai dòng thành một dòng Due date; cột Due của List dùng cùng bộ chọn; dạng hiển thị `Oct 19 → 24, 17:00` (`fmtSpan`). Ngày bắt đầu trùng ngày hạn thì bỏ (một ngày). Bộ chọn của việc con và field ngày giữ kiểu một ngày, có công tắc Include time |
| 19 | ✅ Kéo đổi thứ tự việc (Custom order) | FR11, FR15, BR42 | Sửa | `_task-view.blade.php` (List, Board, bảng trái Timeline), `tasks.js` | Tay nắm ⋮⋮ khi rê dòng, vạch báo chỗ thả, kéo được sang nhóm khác; chỉ khi Sort = Custom order, sort khác thì báo "Sorted by … Switch to Custom order to reorder."; Board đổi thứ tự thẻ trong cột; Calendar không có; menu "…" của dòng có Move up / Move down; người Chỉ xem không kéo được. Làm sau màn 18, trước màn 9. **Đã làm:** store có `pos`, `myPos` (khởi tạo theo thứ tự dữ liệu; việc mới vào cuối), sort Custom order dùng `myPos` ở My tasks, `pos` ở dự án; dòng List và thẻ Board kéo được (vạch accent trên/dưới báo chỗ thả, sang nhóm khác đổi cả giá trị nhóm); tay nắm ⋮⋮ ở lề trái dòng (thẻ Board: góc phải) mở menu Move up / Move down; sort khác thì toast "Sorted by … Switch to Custom order to reorder."; người Chỉ xem không có tay nắm, không kéo được (`canOrder`). Timeline theo thứ tự List, không kéo ở bảng trái |

Sau màn 17: bổ sung **Bảng 2.16** (route) và **Bảng 2.17** (màn hình) chương 2 theo các màn đã duyệt, rồi sang bước 4 (chạy subagent `kairo-design-reviewer`).

## Route đề xuất cho Bảng 2.16 (chốt khi duyệt từng màn)

| Phương thức | Đường dẫn | Màn |
|---|---|---|
| GET | `/tasks/{task}/history`, `/pages/{page}/history` | 1 |
| POST | `/audit-logs/{log}/restore` | 1 |
| POST | `/undo/{batch}` | 2, 10 |
| GET | `/trash?project=` | 3 |
| POST | `/trash/{type}/{id}/restore` | 3 |
| GET | `/projects/{project}/activity?user=&action=&from=&to=` | 4 |
| GET | `/projects/{project}/contribution/export?format=pdf\|csv` | 5 |
| POST, DELETE | `/projects/{project}/invitations`, `/projects/{project}/invite-link` | 8 |
| GET, POST | `/invitations/{token}` | 8 |
| GET, POST | `/projects/{project}/import` (xem trước), `/projects/{project}/import/confirm` | 10 |
| GET | `/tasks/export?project=&view=` | 11 |
| GET, POST | `/onboarding` | 12 |
| POST | `/pages/{page}/editing` | 13 |
| PATCH | `/tasks/reorder` (JSON: việc, nơi `project` hoặc `my`, việc đứng trước) | 19 |
