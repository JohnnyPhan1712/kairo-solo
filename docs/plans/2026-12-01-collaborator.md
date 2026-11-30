# Collaborator (người theo dõi việc)

- Nhánh: `feat/collaborator` · Ghi: 2026-12-01 · Trạng thái: **ý tưởng** (chưa grill, chưa khảo sát Asana, chưa code)
- Mục tiêu: một việc cần nhiều người cùng nắm (vd. "Báo cáo đồ án ngày X") mà mỗi việc chỉ giao được 1 người phụ trách; thêm collaborator để những người khác cùng theo dõi việc.

## Lời người dùng (2026-12-01)
> làm luôn cái collaborator vì có 1 vài việc cần phải để mọi người cùng nắm như là báo cáo đồ án ngày nào á mà chỉ chọn được 1 người

## Hiện trạng Kairo (đổi những chỗ này khi làm)
- BR05 (`nghiep-vu/viec.md`) ghi rõ "Không có cộng tác viên"; quyết định 2026-11-10 (việc con) và 2026-11-17 (`decision.md`, khung như Asana) đã loại collaborator vì làm phức tạp quyền xem. Làm thì sửa các dòng này.
- Bình luận trên việc dự án báo Inbox cho người phụ trách, người tạo, người đã bình luận (`CommentService::notify`); collaborator sẽ nối vào danh sách này.
- Giao việc báo dòng `assigned` (`Task.php`); email gom ở `DigestService` (mentions, assigned, completed).
- `status_drafts.collaborators` (JSON id) là "Draft collaborators" của Status update, không liên quan việc.

## Asana (mới xem lướt, chưa khảo sát kỹ)
- Header panel việc: chồng avatar collaborator kèm nút "+" cạnh Share.
- Cần xem tiếp: dòng "Collaborators" dưới ô bình luận, Leave task, ai tự thành collaborator (người tạo, người giao, người bình luận, người được @), collaborator nhận thông báo gì, việc riêng có collaborator thì ai thấy, việc con.

## Câu hỏi cần chốt khi grill
1. Ai được thêm làm collaborator: chỉ thành viên dự án, hay cả người ngoài (Asana cho phép, kéo theo quyền xem việc)?
2. Việc "Only me" có thêm collaborator không (thành việc chia sẻ riêng, đổi BR05)?
3. Tự thêm: người tạo, người giao, người bình luận, người được @ có tự thành collaborator như Asana?
4. Collaborator nhận gì: bình luận, đổi hạn, hoàn thành, đổi người phụ trách; Inbox và email gom?
5. Việc có hiện ở My tasks / Planner của collaborator không (Asana: không)?
6. Việc con có collaborator riêng không?
7. Có Leave task, MCP (`get_task`, `update_tasks`), lọc/tìm theo Collaborators không?

## Các bước
- (điền sau khi grill và khảo sát)
