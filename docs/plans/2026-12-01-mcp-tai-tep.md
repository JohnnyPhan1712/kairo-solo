# MCP: agent tải tệp trên máy lên Kairo

- Nhánh: `feat/mcp-upload` · Ghi: 2026-12-01 · Trạng thái: **đang chốt** (grill xong 2026-12-01, chờ người dùng xác nhận; làm sau Collaborator)
- Mục tiêu: agent có shell (Claude Code, Antigravity) gắn tệp trên máy vào việc, page, Documents dự án, My files; tải ảnh để chèn vào page.
- Không làm: nhận nội dung base64 (AI phải gõ lại cả tệp); nhận URL để máy chủ tự tải (SSRF, không dùng được tệp trên máy); link nhiều tệp.

## Asana (2026-12-01)
- MCP V2 chỉ có `get_attachments` (đọc); không tool tải lên, không nhận URL hay nội dung tệp. Kairo làm vượt Asana.

## Quyết định (grill 2026-12-01)
1. Làm: tool mới trả **link tải lên dùng một lần**; agent chạy `curl -F file=@<tệp> <link>`, nội dung tệp không đi qua AI.
2. Nơi gắn giống `add_link`: một việc, một page, Documents dự án, hoặc My files (không ghi nơi nào). Quyền như web: Biên tập trở lên ở dự án, My files chỉ chủ.
3. Link sống 10 phút, nhận đúng 1 tệp (link không cần đăng nhập nên chính nó là chìa khóa; lộ ra sau đó thì vô dụng). Lúc tải lên kiểm lại quyền, tài khoản còn hoạt động.
4. Ảnh chèn vào page, mô tả việc: xin link với `inline = true` (chỉ cho page, việc; ảnh png, jpeg, gif, webp), không hiện ở Attachments, Documents như ảnh dán trên web (BR20); kết quả trả `/attachments/<id>` để viết `![](...)` trong Markdown.

## Các bước
- [ ] 1. Tool `create_upload_link` (`app/Mcp/Tools`), ghi vào `KairoServer::$tools`: nhận `task_id` | `page_id` | `project_id` | không gì, `inline`; kiểm quyền bằng Policy có sẵn; trả `url` (route ký `URL::temporarySignedRoute`, 10 phút, kèm mã dùng một lần lưu Cache), `expires_at`, lệnh `curl` mẫu.
- [ ] 2. Route `POST /mcp-uploads/{token}` ngoài nhóm `web` (không CSRF, không phiên): kiểm chữ ký, hạn, mã chưa dùng (xóa khỏi Cache nguyên tử trước khi lưu), người dùng còn hoạt động và còn quyền; lưu qua `DocumentService::upload()` (100 MB, chặn đuôi và MIME như BR20; `inline` chỉ nhận ảnh); trả JSON `{attachment_id, name, url, batch_id}`; giới hạn tần suất.
- [ ] 3. Test: đúng nơi, sai quyền, hết hạn, dùng lại, sửa chữ ký, tệp bị chặn, ảnh inline; Undo bằng `batch_id`.
- [ ] 4. Tài liệu: `nghiep-vu/mcp.md` (tool, quyết định, số tool), `tai-lieu.md` (BR20 thêm đường tải qua MCP).
- [ ] 5. Kiểm: PHPUnit, Larastan, Pint; `php-reviewer`, `security-reviewer`; thử thật bằng Claude Code (`kairo-local`) gắn một tệp; gộp `main`, push.

## Rủi ro
- Link lộ trong log: hạn 10 phút, một lần, chỉ một nơi.
- Tệp lớn: route ngoài `web` phải theo giới hạn PHP-FPM, nginx đã nâng 110M (deploy).
