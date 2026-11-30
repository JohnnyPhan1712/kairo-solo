# Collaborator và lọc việc con

- Nhánh: `feat/collaborator` · Ghi: 2026-12-01 · Trạng thái: **đang chốt** (grill xong 2026-12-01, chờ người dùng xác nhận rồi duyệt)
- Mục tiêu: một việc cần nhiều người cùng nắm (vd. "Báo cáo đồ án ngày X") nhưng chỉ có 1 người phụ trách: thêm collaborator y như Asana. Kèm: bộ lọc áp cho cả việc con như Asana.
- Không làm: nhiều người phụ trách; việc vào My tasks, Planner, Schedule, Google Calendar của collaborator; collaborator cho việc "Only me"; collaborator là người ngoài dự án; báo đổi hạn; sort việc con (Asana cũng giữ thứ tự kéo, BR22 đúng).

## Lời người dùng (2026-12-01)
> làm luôn cái collaborator vì có 1 vài việc cần phải để mọi người cùng nắm như là báo cáo đồ án ngày nào á mà chỉ chọn được 1 người

> thêm vào kế hoạch filter chỉ lọc được task cha không lọc được subtask và dò thêm sort

## Asana (thử bằng Playwright và trang trợ giúp, 2026-12-01)
- Đầu panel việc: chồng avatar collaborator kèm "+" cạnh Share ("Add or remove collaborators"). Bấm mở hộp **Members**: ô thêm người, danh sách người, nút Leave task (hoặc Join task). Chân ô bình luận: "N people will be notified".
- Tự thành collaborator: người tạo, người phụ trách, người bình luận, người được @ (bình luận, mô tả); CC trong email tạo việc.
- Collaborator nhận Inbox, email tùy cài đặt khi: bình luận mới, tệp đính kèm mới, Like, việc hoàn thành; và khi được thêm. Không báo đổi hạn (cố ý để bớt ồn; người dùng Asana phải tự đặt Rule). Việc không vào My tasks của collaborator.
- Quyền "Can comment" trở lên được thêm, bỏ collaborator; chỉ xem thì không.
- Lọc: việc con dưới việc cha cũng qua bộ lọc; việc con bị ẩn thì hiện dòng "Load more subtasks" (bấm hiện hết). Việc cha không khớp thì ẩn cả việc con khớp (thử "Priority is empty"). Sort không xếp việc con.

## Quyết định đã chốt (grill 2026-12-01)
1. Collaborator thuần Asana: Inbox + email gom; không My tasks, không Google Calendar.
2. Chỉ thành viên dự án (mọi vai trò) được làm collaborator.
3. Việc "Only me" không có collaborator (BR05 giữ phần quyền xem).
4. Tự thêm: người tạo, người phụ trách (người cũ giữ khi giao lại), người bình luận, người được @ trong bình luận hoặc mô tả (nếu là thành viên).
5. Báo y hệt Asana: bình luận mới, tệp đính kèm mới, việc hoàn thành, được thêm làm collaborator; không báo đổi hạn. Người thao tác không tự báo mình. Bình luận: thay danh sách cũ (người phụ trách, người tạo, người đã bình luận) bằng collaborator.
6. Commenter trở lên thêm, bỏ người khác; Join task, Leave task cho chính mình: mọi thành viên.
7. Việc con có collaborator riêng, không kế thừa từ việc cha.
8. Rời dự án: bỏ khỏi mọi việc của dự án đó. Chuyển dự án: bỏ người không thuộc dự án mới. Về Only me: bỏ hết.
9. Thêm, bỏ bằng tay ghi History ("X added Y as a collaborator", "removed") và có toast Undo; tự thêm không ghi dòng riêng.
10. MCP: `get_task` trả collaborator, `update_tasks` thêm, bỏ. Search: thêm lọc Collaborators ở trang kết quả.
11. Email forwarding: người CC là thành viên dự án (khớp email đã xác nhận) thành collaborator; đổi quyết định 2026-11-19.
12. Lọc việc con y hệt Asana: List, Board (việc con mở trên thẻ), Gantt; "Load more subtasks"; việc cha không khớp thì ẩn cả cây. My tasks không đổi.

## Các bước
- [ ] 1. CSDL và dữ liệu cũ
  - Bảng `task_collaborators` (`task_id`, `user_id`, unique, cascade). Migration chạy bù cho việc dự án: người tạo, người phụ trách, người đã bình luận, người được @, chỉ người còn là thành viên.
  - File: migration, `app/Models/Task.php`, `docs/erd.dbml`.
  - Xong khi: migrate chạy được trên CSDL dev, test đếm đúng dòng chạy bù.
- [ ] 2. Nghiệp vụ collaborator
  - Thêm, bỏ, Join, Leave (quyền theo QĐ 6); tự thêm ở tạo việc, giao việc, bình luận, @ (`CommentService`, `MentionService`), CC email (`EmailToTaskService`); dọn khi rời dự án (`MembershipService`), chuyển dự án, về Only me (`TaskService`); History và Undo qua `AuditService`.
  - Xong khi: PHPUnit cho từng đường trên.
- [ ] 3. Thông báo
  - `CommentService::notify` báo collaborator; dòng Inbox mới: việc hoàn thành, tệp mới, được thêm; nối vào email gom (`DigestService`) theo công tắc có sẵn (bình luận, tệp, được thêm theo `email_comments`; hoàn thành theo `email_completed`).
  - Xong khi: PHPUnit Inbox và email gom; không báo cho người thao tác.
- [ ] 4. Giao diện panel việc như Asana
  - Chồng avatar + "+" cạnh Share, hộp Members (thêm người từ thành viên dự án, ✕ bỏ, Join/Leave task), chân ô bình luận "N people will be notified". Không hiện ở việc Only me.
  - Xong khi: mở trình duyệt kiểm Light, Dark, mobile; E2E một luồng thêm, bỏ, Leave.
- [ ] 5. MCP và Search
  - `get_task`, `update_tasks` (MCP); lọc Collaborators ở `/search/results`.
  - Xong khi: test MCP và Search.
- [ ] 6. Lọc việc con
  - `view-options.js` và các view List, Board, Gantt: việc con qua bộ lọc, dòng "Load more subtasks" mở hết việc con của việc cha đó; việc cha không khớp ẩn cả cây.
  - Xong khi: E2E lọc List có việc con; kiểm trình duyệt Board, Gantt.
- [ ] 7. Tài liệu
  - `nghiep-vu/viec.md` (BR05, BR03, quyết định), `thong-bao.md`, `tich-hop.md` (CC), `to-chuc-viec.md` (lọc việc con, Search), `mcp.md`, `decision.md` (bỏ "collaborator" khỏi cột không làm), `erd.dbml`.
- [ ] 8. Kiểm toàn bộ: PHPUnit, Larastan, Pint, E2E + axe; `php-reviewer`, `security-reviewer` (quyền, dữ liệu người dùng gửi lên); gộp `main`, push.

## Rủi ro
- Chạy bù trên bảng bình luận lớn: làm theo lô.
- Đổi danh sách nhận bình luận có thể làm người đã Leave không còn nhận như trước: đúng ý Asana, ghi rõ ở `thong-bao.md`.
- Undo của Leave, thêm, bỏ đi qua nhật ký: kiểm 409 như các Undo khác.
