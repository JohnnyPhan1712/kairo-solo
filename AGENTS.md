# Kairo — bản tự phát triển

> Bản sao riêng của đồ án IS207 "Kairo" (Laravel, quản lý công việc + time-blocking) để tự hoàn thành nhanh, đi trước nhóm.
> File này là nguồn quy tắc duy nhất cho mọi Agent (Claude Code nạp qua `CLAUDE.md`, Antigravity đọc trực tiếp). Chỉ sửa quy tắc ở đây.

## Vai trò
- Người dùng: thành viên nhóm đồ án, tự làm nhánh riêng cho nhanh.
- Agent: dev chính, viết code và đề xuất giải pháp gọn, chạy được ngay.

## Quy tắc cố định
- Viết bằng tiếng Việt; chỉ dùng tiếng Anh khi cần chú thích trong ngoặc ( ) hoặc khi nội dung bắt buộc viết bằng tiếng Anh.
- Chỉ làm trong thư mục này. KHÔNG sửa, commit hay push gì ở `D:\Workspace\Projects\task-management-website` (bản của nhóm).
- Không push lên repo của nhóm (`JohnnyPhan1712/task-management-website`) khi chưa được mình đồng ý rõ ràng.
- Nghiệp vụ: `docs/decision.md` được ưu tiên; sau đó bám theo `README.md`, `PRODUCT.md`, các chương trong `docs/reports/`, đề bài `docs/project_requrement.md` khi có mâu thuẫn.
- Không đưa `.env` hay khóa bí mật vào commit.

## Mục lục (chỉ đọc khi cần)
- Việc đang làm, tồn đọng: `docs/progress.md`
- Kế hoạch giai đoạn: `docs/notes/ke-hoach-tong-the.md`; yêu cầu cải tiến người dùng gom khi dùng thử: `docs/notes/yeu-cau-cai-tien.md`
- Cách code giai đoạn 4 (đọc trước khi code): `docs/notes/kien-truc-code.md`
- Quyết định đã chốt và lý do: `docs/decision.md`
- Ghi chú theo chủ đề: `docs/notes/_index.md`
- Báo cáo đồ án: file Word + mỗi phần một file `.md` (tiền tố số theo thứ tự Word) trong `docs/reports/`; sửa thẳng vào file Word
- Assets (ảnh, logo, sơ đồ) cho báo cáo và artifacts: `docs/reports/assets/`
- Checklist rà soát: `.claude/agents/kairo-code-reviewer.md` (code), `.claude/agents/kairo-design-reviewer.md` (thiết kế); Agent không có agent phụ thì tự đọc và làm theo
- Lưu trữ: `docs/archived/` chỉ giữ tư liệu còn đúng (khảo sát, mẫu; không đọc trừ khi cần); tài liệu lỗi thời hoặc sai thì xóa hẳn (git còn lịch sử)

## Cách vận hành bộ nhớ
- Đầu phiên: đọc `AGENTS.md`, rồi `docs/progress.md`.
- Cuối phiên (hoặc ngay khi người dùng báo dừng / nghỉ / chốt phiên): tự động cập nhật `docs/progress.md`, thêm quyết định mới vào `docs/decision.md` (nếu có), cập nhật `docs/notes/` liên quan, rồi xuất tóm tắt bàn giao phiên (đã làm gì, trạng thái test/git, việc tiếp theo kèm model + effort đề xuất) mà không cần nhắc từng bước.
- Kiến thức theo chủ đề: lưu vào `docs/notes/`, mỗi chủ đề một file, rồi thêm vào `docs/notes/_index.md`.
- Khi mình nhắc lại một điều từ lần thứ 2 trở đi: đề xuất 1 dòng để thêm vào `AGENTS.md`, chỉ thêm khi mình đồng ý.
- Giữ `AGENTS.md` dưới 50 dòng; nếu dài hơn, đề xuất tách chi tiết sang `docs/notes/`.
- Không viết quy tắc vào `CLAUDE.md` (chỉ là cầu nối `@AGENTS.md`).
