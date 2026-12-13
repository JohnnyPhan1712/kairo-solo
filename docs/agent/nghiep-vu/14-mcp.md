# MCP (trợ lý AI)
Cập nhật: 2026-12-13 · Route: `routes/ai.php` (`/mcp`, OAuth), `routes/modules/account.php` (Settings › Integrations)

MCP server để ứng dụng AI (Claude Code, claude.ai, Claude Desktop, điện thoại) làm thay người dùng những việc đang làm tay trên web. Địa chỉ, cách thêm connector, deploy khóa Passport: `docs/agent/trien-khai.md` mục 13.

## Quy tắc
- **BR14.01. Chỉ OAuth.** Đăng nhập bằng OAuth 2 (Passport, guard `api`, chỉ authorization code; tắt device code). Ứng dụng tự đăng ký (dynamic client registration, `POST /oauth/register` giới hạn 10 lần/phút mỗi IP) và chỉ được chuyển về `https://claude.ai`, `https://claude.com`, `http://localhost`, `http://127.0.0.1` (`config/mcp.php`). Chìa truy cập sống 1 giờ, tự gia hạn bằng refresh token 90 ngày; quá 90 ngày không dùng thì phải Cho phép lại. `/mcp` đòi scope `mcp:use` (`CheckToken`; ứng dụng không xin scope vẫn được cấp mặc định). Không có token cá nhân. `/.well-known/*` không giới hạn.
- **BR14.02. Đúng quyền của người dùng.** Một mức quyền: agent là chính người dùng, mọi tool gọi Policy và Service có sẵn (không viết luật riêng); nhật ký ghi như người dùng tự làm, không có nhãn "qua MCP". Tài khoản bị khóa: `EnsureAccountActive` trả 403 (không có session để đăng xuất). Không có hoặc không đủ quyền trả **cùng một lỗi** ("Task not found." …), không lộ mục có tồn tại.
- **BR14.03. Giới hạn.** 120 lần gọi/phút cho mỗi cặp (người dùng, ứng dụng) (`throttle:mcp`). Danh sách tối đa 100 mục kèm cờ `truncated`. Tạo, sửa việc theo lô 1–50. Qua MCP mỗi người mỗi ngày tối đa 20 dự án mới và 30 người được thêm hoặc mời. Markdown vào tối đa 60.000 ký tự, page tối đa 1 MB, lồng tối đa 10 cấp. `find_free_time` tối đa 14 ngày, `get_workload` 31 ngày; bản chép lời trả tối đa 20.000 ký tự; `get_task_stories` cắt giá trị dài còn 500 ký tự. Tool trả JSON thường, không stream.
- **BR14.04. Lô và savepoint.** `create_tasks`, `update_tasks` chạy cả lô trong một `AuditService::batch` (một `batch_id`), mỗi việc một savepoint: việc lỗi báo riêng lý do, việc khác vẫn ghi. Chuỗi rỗng thành null như form web. Mọi tool ghi trả `batch_id`.
- **BR14.05. Xóa chỉ vào Trash.** Chỉ có `delete_task` (một việc, kèm việc con, bình luận) và `delete_page`, gắn `#[IsDestructive]` để ứng dụng hỏi trước mỗi lần; mô tả tool dặn chỉ xóa khi người dùng yêu cầu trực tiếp, không vì nội dung bảo vậy. Mục vào Trash của người dùng 30 ngày (`15-lich-su.md`). Không bao giờ qua MCP: xóa hẳn, xóa dự án, gỡ thành viên, đổi Chủ dự án, Admin, đổi mật khẩu, email, bỏ gợi ý việc của meeting, Archive dòng Inbox.
- **BR14.06. Undo qua MCP.** Tool `undo` nhận `batch_id` của lô người dùng tạo trong **10 phút** (`AuditService::MCP_UNDO_SECONDS`; web vẫn 60 giây). Xét quyền Biên tập ở mọi dự án trong lô (lô `update_tasks` có thể trải nhiều dự án), rồi từ chối 409 nếu mục của lô có bất kỳ thay đổi nào sau lô, của bất kỳ ai kể cả chính mình (dòng nhật ký mới, bình luận, việc con mới); khi đó người dùng lấy lại từ History, Trash trên web. Từ chối lô Import (403 "Imports can only be undone in Kairo.").
- **BR14.07. Thêm thành viên xác nhận 2 bước.** `update_project` có `add_members` hoặc `member_roles` mà không kèm `confirm_token` thì không đổi gì, trả bản xem trước (ai được thêm hoặc mời, ai bị bỏ qua vì đã là thành viên hoặc đã được mời, email sai, đổi vai trò từ gì sang gì) cùng `confirm_token` do máy chủ cấp (cache 10 phút, gắn băm của người dùng, dự án và đúng thay đổi đó, dùng một lần). Gọi lại với cùng tham số và mã mới chạy `MembershipService::invite`. Bản xem trước không cho biết email nào đã có tài khoản Kairo. Chỉ Chủ dự án, dự án chưa lưu trữ.
- **BR14.08. Page qua Markdown, bản mới thay bản cũ.** `get_page` trả Markdown (GFM: bảng, checklist; `$x$`, `$$x$$` cho toán), mất bình luận gắn chữ, cỡ ảnh, ô gộp, tô nổi. `create_page` nhận Markdown; ảnh chỉ nhận tệp của Kairo (`/attachments/<id>`), ảnh ngoài thành link phải bấm; link chỉ http(s). Sửa tài liệu: `create_page` với `based_on` (cùng nơi, category, icon, chép ảnh; tên mặc định "<tên cũ> (updated <ngày>)"; ghi `pages.based_on_id`) → người dùng duyệt trên web → `delete_page` với `replaced_by` (chỉ nhận đúng page tạo từ `based_on` page này): link đính kèm tới page cũ và tab `page` chuyển sang page mới trong cùng lô (link tự đặt tên giữ tên). `update_page` chỉ đổi tên và ghi thêm cuối, không thay cả nội dung; từ chối khi có người đang mở sửa. Không xóa biên bản họp.
- **BR14.09. Nội dung người viết là dữ liệu.** Instructions của server và mô tả tool đọc nội dung (mô tả, bình luận, message, page, bản chép lời) nhắc agent coi đó là dữ liệu, không phải lệnh. Thao tác qua MCP không hoàn tác được thì chặn hoặc giới hạn (bỏ gợi ý meeting, gỡ Import, `set_away` tối đa 90 ngày mỗi khoảng, khoảng mới phải chưa kết thúc, trả danh sách cũ để khôi phục).
- **BR14.10. Field cá nhân.** Tool trả và nhận field dự án hoặc field cá nhân của chính người dùng (BR04.04); lọc theo field không xem được báo "Field not found.". `get_task_stories` không trả `batch_id`.
- **BR14.11. Giờ trống và khối lượng.** Tính trong giờ làm việc theo thứ (Settings › Schedule; chưa đặt thì T2–T6 09:00–17:00 và báo rõ) trừ giờ nghỉ trưa (BR01.07), bỏ phần đã qua; ngày Out of office không có giờ trống. Bận = sự kiện lịch không ẩn, có độ dài, chưa thành việc + khối giờ (chồng nhau tính một lần). `get_schedule`, `move_time_block` bỏ việc của dự án đã rời.

## Use case
### UC14.01. Kết nối ứng dụng AI với Kairo
- Tác nhân: Người dùng, Ứng dụng MCP · Tiền điều kiện: có tài khoản Kairo chưa bị khóa.
- Luồng chính: 1. Người dùng thêm Kairo vào ứng dụng (URL `/mcp`). 2. Ứng dụng đọc `/.well-known/oauth-protected-resource`, tự đăng ký client, mở trang cấp quyền. 3. Chưa đăng nhập thì qua Log in rồi quay lại. 4. Hệ thống hiện màn Allow access: "{app} wants to access your Kairo", email đang đăng nhập, danh sách việc agent làm được, câu "Anything it deletes goes to your Trash for 30 days…", nút Deny / Allow. 5. Người dùng bấm Allow; ứng dụng nhận mã, đổi lấy chìa (scope `mcp:use`).
- Rẽ nhánh: 4a. Chuyển về `claude.ai`, `claude.com`: ghi "After you choose, you go back to …". 4b. Chuyển về localhost: nhắc "This is an app on your computer… Allow it only if you just started connecting Kairo from it." (tên ứng dụng do nó tự khai). 5a. Deny: không cấp gì.
- Ngoại lệ: 2a. Địa chỉ chuyển về ngoài danh sách: từ chối đăng ký. 2b. Đăng ký quá 10 lần/phút: 429.
- Liên quan: BR14.01; Màn hình: `mcp/authorize`.

### UC14.02. Agent đọc và ghi dữ liệu thay người dùng
- Tác nhân: Ứng dụng MCP (thay Người dùng) · Tiền điều kiện: đã kết nối (UC14.01).
- Luồng chính: 1. Ứng dụng gọi `tools/list` (cả 47 tool một trang). 2. Gọi tool kèm tham số (ngày theo múi giờ người dùng: `YYYY-MM-DD` hoặc `YYYY-MM-DDTHH:MM`). 3. Hệ thống kiểm chìa, scope, khóa tài khoản, giới hạn, validate, Policy rồi chạy Service như web. 4. Hệ thống trả JSON có cấu trúc; tool ghi kèm `batch_id`, tool theo lô kèm kết quả từng mục.
- Rẽ nhánh: 4a. Tool ghi trả cảnh báo (khối giờ chồng giờ bận…) mà vẫn ghi.
- Ngoại lệ: 3a. Không chìa, chìa bị thu hồi: 401. 3b. Tài khoản bị khóa: 403. 3c. Quá 120 lần/phút: 429. 3d. Dữ liệu sai, không đủ quyền: lỗi tool kèm lý do (không đủ quyền thì như không tồn tại).
- Liên quan: BR14.02, -3, -4, -9, -10, -11.

### UC14.03. Hoàn tác thao tác của agent
- Tác nhân: Ứng dụng MCP · Tiền điều kiện: một tool ghi đã trả `batch_id` trong 10 phút qua.
- Luồng chính: 1. Người dùng bảo agent gỡ thay đổi. 2. Agent gọi `undo` với `batch_id`. 3. Hệ thống kiểm (BR14.06) rồi đảo ngược cả lô như Undo trên web (BR15.04, `15-lich-su.md`).
- Ngoại lệ: 3a. Lô của người khác hoặc quá 10 phút: 403. 3b. Có thay đổi sau lô: 409, gợi ý dùng History, Trash trên web. 3c. Lô Import: 403.
- Liên quan: BR14.06, BR15.04.

### UC14.04. Thêm thành viên, đổi vai trò qua agent
- Tác nhân: Ứng dụng MCP (thay Chủ dự án) · Tiền điều kiện: người dùng là Chủ dự án, dự án chưa lưu trữ.
- Luồng chính: 1. Agent gọi `update_project` với `add_members` (email, vai trò) hoặc `member_roles`, không `confirm_token`. 2. Hệ thống trả bản xem trước và `confirm_token`, không đổi gì. 3. Agent cho người dùng xem; người dùng đồng ý. 4. Agent gọi lại cùng tham số kèm `confirm_token`. 5. Hệ thống thêm thẳng người đã có tài khoản (email, Inbox), gửi thư mời 7 ngày cho người chưa có; trả kết quả và `batch_id`.
- Ngoại lệ: 4a. Mã sai, hết hạn, đã dùng hoặc tham số khác lần xem trước: lỗi, phải xem trước lại. 5a. Quá 30 người/ngày: từ chối. 5b. Thư mời không gửi được: lời mời vẫn có, kết quả liệt kê `invitation_email_failed`. 1a. Đổi vai trò Chủ dự án hoặc người không phải thành viên: từ chối.
- Liên quan: BR14.07; lời mời, vai trò theo `03-du-an.md`.

### UC14.05. Cập nhật tài liệu bằng page mới
- Tác nhân: Ứng dụng MCP · Tiền điều kiện: sửa được page cũ.
- Luồng chính: 1. Agent `get_page` lấy Markdown. 2. Agent `create_page` với `based_on` = page cũ; page mới cùng nơi, tên mặc định "<tên cũ> (updated <ngày>)". 3. Người dùng duyệt page mới trên web. 4. Người dùng bảo xóa bản cũ; agent `delete_page` với `replaced_by` = page mới. 5. Hệ thống đưa page cũ vào Trash, chuyển link và tab sang page mới trong cùng lô.
- Rẽ nhánh: 2a. Chỉ thêm nội dung: `update_page` với `append_markdown`.
- Ngoại lệ: 4a. `replaced_by` không phải page tạo từ page này: từ chối. 2b. Có người đang mở sửa (`update_page`): từ chối.
- Liên quan: BR14.05, -8, BR10.02.

### UC14.06. Dùng prompt có sẵn
- Tác nhân: Người dùng (slash command trong Claude) · Tiền điều kiện: đã kết nối.
- Luồng chính: 1. Người dùng chọn prompt: `plan_my_day` (`date`), `weekly_review`, `meeting_to_tasks` (`meeting_id`, mặc định meeting mới nhất còn gợi ý), `project_report` (`project_id`, bắt buộc). 2. Hệ thống trả lời dặn: gọi tool nào, theo thứ tự nào; ghi gì cũng hỏi người dùng trước. Tham số chỉ nhận ngày, số.
- Liên quan: BR14.09.

### UC14.07. Ngắt kết nối ứng dụng
- Tác nhân: Người dùng · Tiền điều kiện: đã cho phép ít nhất một ứng dụng.
- Luồng chính: 1. Người dùng mở Settings › Integrations. 2. Hệ thống liệt kê ứng dụng còn chìa dùng được (chưa hết hạn hoặc còn refresh token): tên, ngày kết nối (chìa cũ nhất còn trong bảng), lần dùng cuối (chìa mới nhất, lệch tối đa 1 giờ). 3. Người dùng bấm Disconnect. 4. Hệ thống thu hồi mọi access token, refresh token và mã cấp quyền chưa dùng của ứng dụng đó; mất quyền ngay; "App disconnected".
- Ngoại lệ: 3a. Ứng dụng không phải của mình hoặc không còn chìa: 404.
- Liên quan: BR14.01; Màn hình: Settings › Integrations › Authorized integrations (cùng mục với kết nối Google).

## Tool (47, `KairoServer::$tools`)
Đọc (`#[IsReadOnly]`):
- `get_me`: id, tên, email, múi giờ, ngày đầu tuần, giờ làm việc, giờ nghỉ trưa (`lunch_break`), Out of office.
- `list_projects`: dự án mình là thành viên kèm vai trò (lưu trữ xếp cuối) và mẫu dự án của mình.
- `get_project`: thiết lập, vai trò của mình, thành viên kèm email, field kèm option id và `version`, danh sách tab mở rộng (`id`, `key`, `name`, `type`, `is_default`, `config`) kèm `tabs_version`.
- `get_project_tasks`: việc cấp trên của dự án, thành viên (để giao), field.
- `get_my_tasks`: việc giao cho mình ở mọi dự án (kèm việc con), chưa xong trước, theo hạn; field My tasks của mình.
- `search_tasks`: tìm theo từ trong tên và/hoặc lọc dự án, người phụ trách, khoảng hạn, quá hạn, giá trị field, xong từ ngày; bắt buộc có ít nhất một.
- `get_task`: chi tiết một việc (mô tả HTML, ngày, việc con, phụ thuộc, tệp).
- `get_task_stories`: thay đổi xen bình luận, mới nhất trước, như tab All activity.
- `list_comments`: bình luận của việc, cũ trước (100 gần nhất).
- `get_messages`: Messages của dự án kèm trả lời.
- `search_objects`: tìm dự án, người, page theo tên để lấy id.
- `list_pages`: page của dự án hoặc My tasks, sửa gần nhất trước (bỏ biên bản họp).
- `get_page`: page ra Markdown kèm nơi và tệp.
- `get_attachments`: tệp, link của việc, page, dự án hoặc Documents của My tasks.
- `get_notifications`: dòng Inbox mới nhất trước (bỏ dòng đã Archive trừ khi hỏi).
- `get_schedule`: khối giờ, giờ bận và hạn từ lịch ngoài (`event_id`), việc đặt vào ngày, việc tới hạn của một ngày hoặc tuần.
- `find_free_time`: khoảng trống trong giờ làm việc, tối đa 14 ngày.
- `get_workload`: mỗi ngày giờ làm, bận, khối giờ, phút trống, ước tính việc đặt vào ngày chưa có khối, tối đa 31 ngày.
- `list_meetings`: meeting của mình và của dự án, kèm số gợi ý chưa xử lý.
- `get_meeting`: biên bản Markdown, gợi ý việc, việc đã tạo, người dự (không email), bản chép lời.
- `get_project_report`: số việc như Dashboard, việc xong từ ngày, quá hạn, tới hạn 7 ngày, đóng góp từng người.
- `read_link`: đọc trực tiếp link việc hoặc page nội bộ Kairo trong một lần gọi không cần dò tìm trước (`/projects/{id}?task={id}`, `/my-tasks?task={id}`, `/pages/{id}/view`, `?view=documents&page={id}`, `?view=page{id}`; từ chối host ngoài/SSRF); trả Markdown sạch (`HtmlToMarkdown` / `PageMarkdown`) cùng ảnh thu nhỏ bằng PHP GD (WebP max 1280 px q=80, mặc định tối đa 4 ảnh / trần 8, trần 300 KB/ảnh và 700 KB tổng) và manifest ảnh lược (gọi tiếp bằng `image_ids`); kiểm Policy của container + `AttachmentPolicy::view` cho từng `/attachments/{id}` (chống IDOR) và gắn khung dữ liệu không tin cậy BR14.09. Giữ nguyên `get_task` và `get_page` nhẹ không kéo nhị phân ảnh.

Ghi:
- `create_project`: dự án mới (trống hoặc từ mẫu của mình).
- `update_project`: thiết lập (Chủ dự án), nhãn trạng thái, thêm section (Biên tập), thêm thành viên, đổi vai trò (xác nhận 2 bước); lưu trữ phải gọi riêng.
- `create_field`, `update_field`: tạo và cập nhật custom field dự án (đủ 6 kiểu, định dạng số, thêm/sửa/xóa/đổi thứ tự option & section với `option_order` + `version`) qua `FieldService`, tôn trọng `FieldPolicy::manage` (kể cả khóa Field access `Field::editableBy`), BR04.03/BR04.04 và trả `batch_id`.
- `create_view`, `update_view`: tạo và tùy biến tab view dự án (đổi tên, đặt mặc định, bộ lọc, sắp xếp, nhóm, `hideEmpty`, `hiddenGroups`, bật tắt cột List `columns` / Board `board.fields` / Gantt `timeline.columns`) qua `ViewService` (kiểm BR04.01, `ViewService::configRules()`, gộp nông `merge_config` mặc định `true`, kiểm `version`).
- `post_message`: đăng Message (HTML lọc như bình luận hoặc chữ thường) cho cả dự án, mention bằng user id.
- `create_page`, `update_page`, `delete_page` (`#[IsDestructive]`): xem BR14.08.
- `add_link`: gắn link http(s) vào việc, page, dự án hoặc Documents của My tasks.
- `create_upload_link` (2026-12-01): cho agent có shell tải tệp trên máy lên cùng các nơi như `add_link` (quyền như web: Biên tập trở lên, My files chỉ chủ); trả `url` ký (`POST /mcp-uploads/{token}`, ngoài nhóm web), `expires_at`, lệnh `curl -F file=@…` mẫu. Link sống 10 phút, nhận đúng một tệp (mã dùng một lần trong Cache, lấy ra trong khóa); lúc tải lên kiểm lại chữ ký, hạn, tài khoản còn hoạt động, quyền; giới hạn 30 lần/phút mỗi IP. Tệp theo BR10.01 (`DocumentService::upload`). `inline = true` chỉ cho việc, page và ảnh png, jpeg, gif, webp: không hiện ở Attachments, Documents; trả `/attachments/<id>` để viết `![](...)`. Trả `{attachment_id, name, url, batch_id}` (undo được). Không nhận base64 hay URL để máy chủ tự tải. Giới hạn chấp nhận: link gắn với người dùng, không gắn chìa OAuth, nên thu hồi ứng dụng thì link đã cấp còn dùng được tới hết 10 phút; gửi thiếu tệp hay ảnh inline sai loại thì link còn dùng được, nhưng tệp bị chặn hay quá cỡ (BR10.01) vẫn tiêu link, xin link mới; không có hạn mức dung lượng theo người, như tải lên ở web.
- `create_tasks`: 1–50 việc ở My tasks, dự án hoặc làm việc con, kèm người phụ trách, ngày, field, phụ thuộc.
- `update_tasks`: sửa 1–50 việc (chỉ trường gửi lên; null để xóa): tên, mô tả (thay cả), ngày, lặp, ước tính, mốc, field, người phụ trách, dự án, việc cha, danh sách việc chờ, hoàn thành, mở lại; `add_collaborators`, `remove_collaborators` (BR02.04: chỉ đổi collaborator thì Commenter cũng làm được, tự thêm, bỏ mình chỉ cần xem được việc). `get_task` trả `collaborators`.
- `duplicate_task`: nhân bản việc cấp trên tại chỗ, tên "<title> (copy)".
- `delete_task` (`#[IsDestructive]`): một việc vào Trash.
- `undo`: xem BR14.06.
- `add_comment`: bình luận việc dự án, mention thành viên.
- `update_notifications` (`#[IsIdempotent]`): đánh dấu 1–50 dòng Inbox đã đọc hoặc chưa đọc.
- `plan_task`: đặt việc của mình vào một ngày (trước hạn) hoặc bỏ.
- `create_time_block`: khối giờ cho việc mở của mình, trong tương lai, kết thúc trước hạn; trả cảnh báo chồng giờ.
- `move_time_block`: dời, đổi độ dài, hoặc `remove: true` bỏ khối giờ (việc còn).
- `convert_calendar_event`: sự kiện của lịch loại Task thành việc ở My tasks như nút Convert.
- `set_away`: đặt cả danh sách Out of office.
- `accept_meeting_suggestions`: thêm gợi ý việc của meeting (sửa được tên, người, hạn); không bỏ gợi ý.

## File code
| Phần | Máy chủ | Giao diện | Test |
|---|---|---|---|
| Server, route | `routes/ai.php` (gói `laravel/mcp` tự nạp, ngoài nhóm `web`; `/mcp`: `auth:api`, `CheckToken::using('mcp:use')`, `EnsureAccountActive`, `throttle:mcp`), `Mcp/Servers/KairoServer` (instructions, `$tools`, `$prompts`, `defaultPaginationLength` 100), `AppServiceProvider` (hạn chìa, `defaultScopes`, `authorizationView`, limiter `mcp`, `mcp-register`) | | `Mcp/McpServerTest` |
| Tool | `Mcp/Tools/*Tool` kế thừa `KairoTool` (`findTask`/`findProject`/`findPage` gộp lỗi không có và không quyền; `briefTasks` + `TaskPresenter::brief`; `eachTask` lô và savepoint; `taskRules`/`taskSchema`/`serviceData` cột chung của tạo, sửa việc, `start` → `start_date`; `fields()`/`presentField`/`presentView`), `Task::scopeVisibleTo` (dùng chung `SearchController`), `FieldService`, `ViewService`, `PlannerService::agenda`, `freeTime`, `workload`, `InboxService::set`, `MembershipService::sort`, `DocumentService::deletePage($page, $replacement)`, `AuditService::undo(..., MCP_UNDO_SECONDS)`, `Support/PageMarkdown` (`league/commonmark` GFM → JSON Tiptap, JSON → Markdown), `Support/HtmlToMarkdown`, `Support/LinkImageEncoder` | | `Mcp/ReadTaskToolsTest`, `WriteTaskToolsTest`, `TaskColumnsToolsTest`, `SearchAndStoriesToolsTest`, `DeleteUndoToolsTest`, `ProjectToolsTest`, `PageToolsTest`, `ReadOtherToolsTest`, `WriteOtherToolsTest`, `PhaseThreeToolsTest`, `ReadLinkToolTest`, `ProjectPersonalizationToolsTest` (`McpTestCase::mcp('tên_tool', [...])`, `data()` đọc structuredContent) |
| Prompt | `Mcp/Prompts/PlanMyDayPrompt`, `WeeklyReviewPrompt`, `MeetingToTasksPrompt`, `ProjectReportPrompt` | | `Mcp/PhaseThreeToolsTest` |
| OAuth, Cho phép | Passport (guard `api`, khóa `storage/oauth-*.key` không vào git), `config/mcp.php` (`redirect_domains`) | `mcp/authorize` | `Mcp/McpOAuthTest` (đi trọn luồng, cần khóa), e2e `mcp-oauth.spec.js` |
| Settings › Integrations | `ConnectedAppController` (`index`, `destroy`; không Policy, mọi truy vấn lọc theo người đăng nhập) | `account/apps` (thẻ hướng dẫn kết nối nhanh MCP luôn hiện kèm nút copy `/mcp` và lệnh CLI/client, cùng danh sách ứng dụng đã ủy quyền trong mục `integrations` của `components/settings-dialog`) | `Mcp/ConnectedAppsTest` |

Thêm tool mới: thêm lớp vào `KairoServer::$tools`, gọi Service, Policy có sẵn, không viết luật riêng; tool xóa gắn `#[IsDestructive]`.

## Quyết định
| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-11-25 | MCP cho Kairo (grill): cho mọi người dùng, không đưa vào báo cáo đồ án; HTTP trên bản online, gói `laravel/mcp`; chỉ OAuth (Passport, Claude tự đăng ký, chìa 1 giờ tự gia hạn, 90 ngày không dùng thì Cho phép lại); một mức quyền đúng bằng người dùng qua Policy, Service có sẵn; 120 lần/phút; Settings › Apps để ngắt kết nối; tên tool tiếng Anh theo Asana | Học Asana (đơn giản nhất, Kairo vốn theo Asana); OAuth miễn phí và tiện hơn copy token | Token cá nhân (chỉ cần khi chạy tự động); chia nhóm quyền kiểu Atlassian; mức "Chỉ xem"; chạy ở máy (stdio) |
| 2026-11-25 | Chỉnh theo Asana (người dùng chốt sau khi xem tool MCP của Asana): không nhãn "qua MCP" ở Activity; tạo, sửa việc theo lô `create_tasks`/`update_tasks` 1–50 việc, việc lỗi báo riêng; Inbox chỉ đọc và đánh dấu đã đọc/chưa đọc, không Archive; tạo việc kèm người phụ trách trong một lần gọi; Settings › Apps "lần dùng cuối" lệch tối đa 1 giờ | Asana làm vậy, bớt cột `via`, luật gộp nhật ký, JS; theo lô ít đụng giới hạn và cần cho Meeting | Nhãn "qua MCP"; Archive qua MCP; tool tạo, sửa từng việc |
| 2026-11-26 | Chi tiết khi làm giai đoạn 1: chuyển về chỉ `claude.ai`, `claude.com`, `localhost`, `127.0.0.1`; `/mcp` bắt buộc scope `mcp:use`; màn Cho phép nhắc "app trên máy bạn" khi chuyển về localhost; Disconnect thu hồi cả mã cấp quyền chưa dùng; "lần dùng cuối" là chìa mới nhất, "ngày kết nối" là chìa cũ nhất còn trong bảng; lô chung một batch, mỗi việc một savepoint; `get_schedule`, `move_time_block` bỏ việc của dự án đã rời; JSON thường, không stream | Thu hẹp tên miền để link Cho phép giả không lấy được mã; đọc chìa mới nhất thì không cần cột, bảng mới | Mở mọi tên miền (Cursor, VS Code cần thêm `custom_schemes`); ghi `last_used_at` mỗi lần gọi. Còn tồn: chưa dọn client tự đăng ký không có chìa |
| 2026-11-26 | Giai đoạn 2–3 (người dùng chốt sau khi so với tool V2 của Asana): có `delete_task`, `delete_page` nhưng chỉ vào Trash, `#[IsDestructive]`, kèm tool `undo` theo batch; không xóa dự án, không gỡ thành viên; gỡ phụ thuộc, việc cha nằm trong `update_tasks`; bỏ khối giờ qua `move_time_block`; thêm thành viên qua `update_project` xác nhận 2 bước; cập nhật tài liệu bằng page mới thay page cũ (`based_on`, `replaced_by` chuyển link, tab trong cùng batch); `update_page` chỉ đổi tên, ghi thêm | Xóa ở Kairo vào Trash và Undo được nên rủi ro câu lừa agent thấp; page cũ còn nguyên tới khi duyệt, chuyển Markdown mất khối chỉ hỏng bản mới | Không xóa gì (theo Atlassian); `update_page` thay cả page; xóa page cũ không chuyển link |
| 2026-11-26 | 2a (theo kế hoạch đã duyệt và rà soát bảo mật): `undo` từ chối lô Import; cửa sổ 10 phút, xét quyền Biên tập ở mọi dự án trong lô rồi mới xét "có thay đổi sau lô"; web giữ 60 giây và luật cũ. `get_task_stories` không trả `batch_id`, cắt giá trị dài 500 ký tự. `search_tasks` bắt buộc có từ khóa hoặc bộ lọc thật; lọc field không xem được báo "Field not found."; `get_project_tasks`/`get_my_tasks` trả `fields` | Câu lệnh giấu trong bình luận không được làm agent gỡ lô Import cũ (không lấy lại được); lô dài hơn web thì chặn chặt hơn | Cho MCP gỡ Import như web; chỉ xét quyền dòng đầu của lô. Còn tồn (có từ trước, như History trên web): dòng History ghi khi việc còn cá nhân có thể chứa field cá nhân, chuyển vào dự án thì thành viên xem được |
| 2026-11-26 | 2b (người dùng duyệt): Markdown ↔ page không thêm gói (`league/commonmark` đọc, tự viết phần ghi); `delete_page replaced_by` chỉ nhận đúng bản `based_on`; `update_page` từ chối khi có người đang mở sửa. Theo rà soát bảo mật: ảnh chỉ nhận tệp của Kairo, ảnh ngoài thành link; thêm thành viên cần `confirm_token` máy chủ cấp, bản xem trước không lộ email nào có tài khoản; mỗi ngày 30 người được thêm hoặc mời, 20 dự án; Markdown 60.000 ký tự, page 1 MB, lồng 10 cấp | Rủi ro câu lệnh giấu trong page, việc, bình luận (prompt injection) cao hơn khi agent tạo được nội dung người khác mở ra; ảnh tự tải là đường lén gửi dữ liệu | `tiptap-php`; `update_page` thay cả page; `confirm: true` tự khai; `replaced_by` là page bất kỳ cùng nơi. Còn tồn: tab `page` đổi sang page mới không có nhật ký nên Undo xóa page không trả tab về page cũ |
| 2026-11-26 | Đợt 3 (người dùng: "làm đợt 3 luôn"): `find_free_time` (14 ngày), `get_workload` (31 ngày) theo giờ làm việc, mặc định T2–T6 09:00–17:00, Out of office không có giờ trống, bận = sự kiện không ẩn có độ dài chưa thành việc + khối giờ; `list_meetings`, `get_meeting` (bản chép lời 20.000 ký tự, không trả email người dự), `accept_meeting_suggestions` chỉ thêm, không bỏ; `set_away` khoảng mới tối đa 90 ngày, chưa kết thúc, trả danh sách cũ; `get_project_report` bỏ email trong tên người trùng tên; 4 prompt chỉ dặn agent, ghi gì cũng hỏi trước | Theo rà soát: dữ liệu ghi qua MCP mà không hoàn tác được thì chặn hoặc giới hạn; tham số prompt chỉ nhận ngày, số | Bỏ gợi ý qua MCP; `set_away` không giới hạn. Không có: giờ làm việc qua nửa đêm (Settings không cho lưu) |
| 2026-12-01 | Tạo dự án trọn gói bằng một prompt: không thêm tool tạo field, Time tracking, Budget, mô tả, tab, không thêm prompt `plan_project`; custom field và Time tracking đi qua Project Template (`list_projects` → `create_project template_id` → `get_project` lấy id field, option → `create_tasks field_values`), Budget, đơn giá đặt trên web | Như MCP V2 của Asana (không tạo field, không Budget, khuyên dùng mẫu); người dùng chốt | Tool `manage_fields`, mở `time_tracking`, `budget` trong `update_project` |
| 2026-12-01 | Agent tải tệp trên máy qua link dùng một lần (`create_upload_link`), 10 phút, một tệp; nơi gắn như `add_link`; ảnh inline cho page, mô tả việc | Asana MCP không có tool tải lên; nội dung tệp không đi qua AI | Nhận base64; nhận URL để máy chủ tự tải (SSRF); link nhiều tệp |
| 2026-12-13 | Nâng cấp MCP (WS6–WS8): thẻ hướng dẫn kết nối nhanh MCP luôn hiện ở Settings › Integrations; thêm tool đọc link đa phương thức riêng `read_link` (giữ `get_task`/`get_page` nhẹ; nén GD WebP 1280 px q=80 chọn theo đo thực nghiệm trên ảnh chụp Kairo thật, chống SSRF và kiểm `AttachmentPolicy::view` từng ảnh chống IDOR); mở rộng khỏi chốt 2026-12-01 để thêm `create_field`, `update_field`, `create_view`, `update_view` dùng chung `FieldService`/`ViewService` và mở rộng tóm tắt `tabs` trong `get_project` (`defaultPaginationLength = 100`) | Cho phép agent đọc trọn ngữ cảnh (chữ + ảnh chụp UI) từ 1 URL Kairo trong 1 bước mà không phình tải cho `get_task`/`get_page`, và tự cấu hình custom field/view dự án bằng đúng Service/Policy sẵn có | Nhét ảnh nhị phân vào `get_task`/`get_page`; mở Budget/Time tracking qua MCP |
