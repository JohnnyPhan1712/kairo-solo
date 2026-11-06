# Rà soát thiết kế cơ sở dữ liệu
> **Đã lưu trữ 2026-11-06** — không còn dùng; giữ để tra lại. Nội dung đã vào `docs/decision.md` và `notes/thong-tin-co-so-du-lieu.md`.

Cập nhật: 2026-10-27 · Trạng thái: **đã duyệt hết 2026-10-27** · Nguồn: `docs/reports/assets/chapter_02/erd.dbml` (trước đây `erd.mmd`, đã bỏ), mục 2.2 chương 2, `docs/decision.md`.

## 1. Kết luận ngắn

- **Khung thiết kế đúng hướng, dùng được.** Phần cốt lõi hợp lý: `tasks` là trung tâm; hạn chót (`due_at`) tách khỏi khối giờ (`time_blocks`); chỉ 3 trạng thái; khóa duy nhất chống trùng cho sự kiện `.ics` và email; `reminder_logs` chống gửi trùng; xóa mềm cho dữ liệu chính; link `.ics` mã hóa; token ngẫu nhiên có khóa duy nhất.
- **Chưa thể tạo bảng ngay**, vì:
  1. Một số quyết định mới chốt chưa vào thiết kế: audit trail, link mời, thông báo mới, bỏ icon tab.
  2. Có 5 lỗi thiết kế cần sửa trước khi viết migration (mục 3).
- **Bảng sẽ được tạo bằng migration của Laravel** (đề bài yêu cầu có migration và seeder), không bằng file SQL viết tay. Việc này làm ở giai đoạn 4, sau khi thiết kế (giai đoạn 3) được duyệt.
- **Ngay bây giờ chỉ cần tạo database trống và tài khoản MySQL**, xem mục 5.

## 2. Thay đổi do các quyết định đã chốt

| # | Bảng | Thay đổi | Theo quyết định |
|---|---|---|---|
| 1 | `audit_logs` | Thiết kế hiện chỉ có `subject_type`, `subject_id`, `changes`. Bổ sung: `project_id` (lọc Hoạt động theo dự án, báo cáo đóng góp); `old_values`, `new_values` JSON (khôi phục giá trị); `batch_id` (hoàn tác cả lô Import CSV, gộp các lần sửa liên tiếp); `ip`, `user_agent`. `user_id` cho phép rỗng (thao tác của hệ thống: đồng bộ `.ics`, webhook email). Chỉ mục `(project_id, created_at)`, `(auditable_type, auditable_id)`, `(user_id, created_at)`. Chỉ thêm, không sửa | Audit trail |
| 2 | `project_invitations` (mới) | `project_id`, `email`, `role`, `token` (duy nhất), `invited_by`, `expires_at`, `accepted_at` | Mời bằng email bất kỳ hoặc link |
| 3 | `attachments`, `calendar_sources` | Thêm `deleted_at` (xóa mềm) để khôi phục được | Thùng rác |
| 4 | `users` | Bỏ `inbox_digest_minutes`, `notifications_paused_until`. Thêm `daily_digest` (bật/tắt email buổi sáng), `daily_digest_sent_on` (ngày đã gửi, tránh gửi hai lần), `onboarded_at` (ẩn hướng dẫn lần đầu khi đã xong). Giữ `inbox_digest_sent_at` để gom @mention 2 giờ một lần | Thông báo, hướng dẫn lần đầu |
| 5 | `views` | Bỏ `icon` | Làm gọn View |
| 6 | `tasks` | Không đổi cột. Việc được giao (`inbox`, có `project_id`) **được gán section đầu của dự án ngay khi tạo**, để hiện trên bảng với nhãn "Chờ nhận" (sửa BR03) | Việc "Chờ nhận" |

Không cần bảng cho: Mẫu dự án (danh sách cố định trong code); cảnh báo "X đang sửa trang này" (lưu tạm trong cache); Import/Export CSV (dùng bảng sẵn có + `batch_id`).

## 3. Lỗi thiết kế cần sửa (độc lập với quyết định mới)

| # | Vấn đề | Hậu quả | Đề xuất |
|---|---|---|---|
| 1 | **Chủ dự án lưu hai nơi:** `projects.owner_id` và `project_members.role = owner` | Hai nguồn sự thật, dễ lệch nhau (đổi một chỗ quên chỗ kia) | Bỏ `projects.owner_id`; chủ dự án chỉ là `project_members.role = owner` (chủ cũng cần dòng thành viên để có dấu sao riêng). Thêm cột sinh `owner_flag = IF(role='owner',1,NULL)` kèm khóa duy nhất `(project_id, owner_flag)`, để CSDL tự chặn hai chủ; điều kiện "ít nhất một chủ" do Service kiểm tra (BR12) |
| 2 | **Khóa chính kép** ở `project_members`, `working_hours` | Eloquent không hỗ trợ model có khóa chính kép, sửa/xóa một dòng sẽ khó | Dùng `id` làm khóa chính, giữ cặp cột cũ thành khóa duy nhất. `task_dependencies` là bảng nối thuần nên giữ khóa kép |
| 3 | **Đổi người phụ trách** không nói khối giờ cũ đi đâu (`time_blocks.user_id`) | Người cũ vẫn thấy khối giờ của việc không còn là của mình; người mới không thấy | Thêm quy tắc: đổi người phụ trách thì xóa các khối **chưa bắt đầu** của người cũ, giữ khối đã qua (lịch sử). Không đổi bảng |
| 4 | **`tasks.start_at` có kiểu DATE** nhưng đặt tên `_at` như các cột ngày giờ | Dễ nhầm khi cast và so sánh trong code | Đổi tên thành `start_date` |
| 5 | **Hành vi khi xóa chưa ghi rõ** cho vài khóa ngoại | Xóa nhầm kiểu dây chuyền, hoặc lỗi khóa ngoại khi xóa | `tasks.assignee_id` → `set null`; `inbound_emails.task_id`, `calendar_events.task_id` → `set null`; `audit_logs.user_id` → `set null` (giữ nhật ký). Người dùng không bao giờ bị xóa, chỉ bị khóa |

## 4. Gợi ý nhỏ (không bắt buộc)

- `messages`: thêm `last_activity_at` (cập nhật khi có trả lời) để sắp "bài mới nhất lên đầu" và phân trang nhanh, thay vì tính `MAX` của bình luận mỗi lần.
- `attachments.attachable_type`: khai báo morph map (`task`, `page`, `project`, `user`) để không lưu tên class PHP vào CSDL.
- Lọc theo section trên Board đọc thẳng JSON `field_values`; chỉ thêm cột sinh + chỉ mục khi đo thấy chậm (giữ như thiết kế gốc).

## 5. Việc làm ngay: tạo database và tài khoản

File `database/setup-mysql.ps1`:
- Đọc `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` từ `.env`.
- Tạo database (utf8mb4) và tài khoản chỉ có quyền trên database đó. Chạy lại nhiều lần vẫn an toàn; mật khẩu tài khoản được đồng bộ theo `.env`.
- Mật khẩu root do bạn gõ khi `mysql` hỏi; script không lưu ở đâu.
- Cuối script chạy `php artisan migrate` để kiểm tra kết nối. Hiện chỉ có 3 bảng mặc định của Laravel (`users`, `cache`, `jobs`); bảng nghiệp vụ thêm ở giai đoạn 4.

## 6. Câu hỏi cần bạn chốt

1. Đồng ý các thay đổi ở mục 2?
2. Đồng ý sửa 5 lỗi ở mục 3? Riêng lỗi 1: bỏ `projects.owner_id`, chủ dự án chỉ nằm trong `project_members`.
3. Có làm 3 gợi ý ở mục 4 không? (đề xuất: có, đều nhỏ)

Sau khi chốt, mình cập nhật `erd.mmd`, xuất lại ảnh ERD, và sửa mục 2.2 chương 2 (thuộc giai đoạn 3).
