# Tiến độ (Active Thread)

> Cắt gọn 2026-11-19. Nhật ký các đợt trước xem `git log` và bản cũ của file này trong git (trước commit Đợt 21).

## Đang ở đâu
- **Giai đoạn 6:** dùng thử, cải tiến theo yêu cầu người dùng gửi trong chat, viết báo cáo. Giai đoạn 1–5 xong.
- **Bản online:** `https://kairo-mail.tech` (Azure, Email-to-Task qua Mailgun); cài, cập nhật, vận hành ở `docs/notes/trien-khai.md`. Lần cập nhật tới phải chạy `deploy.sh` (có 6 migration `2026_11_19_*`).
- **Rà soát 2026-11-17 đã xong và file rà soát đã xóa** (xem lại: `git show 4db1b17:docs/notes/ra-soat-2026-11-17.md`). Không làm D1, D3, D4, D5 (phần còn); D1, D3 ghi ở chương 6 là hướng phát triển: D1 `tasks.field_values` gộp field dự án, field cá nhân và section trong một cột JSON (hướng: bảng `task_field_values`, section thành cột riêng); D3 hạn "cả ngày" mã hóa bằng giây thứ 59 (hướng: tách `due_date` và `due_time`).
- **Đợt 2026-11-19 (đã commit):** nguồn lịch Task/Event, sự kiện có độ dài thành việc có ước lượng + khối giờ + hạn lúc kết thúc, Planner Available nguyên giờ làm, sự kiện ẩn làm mờ, bỏ Lunch break, công tắc popup bắt đầu ngày, Documents gộp dòng Page, Admin console bỏ tiêu đề, Page lưu sau 300 ms; P1 phần còn lại (page tải nội dung khi mở, việc đã xong nạp theo trang 50). Chi tiết: `decision.md` 2026-11-19.
- **Inbox kiểu Asana + bỏ Pending, trạng thái inbox + List Documents (2026-11-19, chưa commit, chờ người dùng kiểm):** bảng `inbox_notifications` (migration `000400`), 4 tab; trạng thái chỉ `todo`/`done` (migration `000500`), giao việc vào thẳng My tasks + dòng `assigned`, email địa chỉ dự án lỗi vào My tasks, nguồn lịch Task một dòng `calendar_batch` mỗi lần đồng bộ, dọn Accept/Decline, Convert, chọn nhiều, Needs action, chip Inbox, nhóm Inbox của popup và email Your day. Documents List: Edit field Category (`PUT /doc-categories` gộp, có `removed`), bấm tiêu đề cột để sắp, thu gọn nhóm. Chi tiết: `decision.md` 2026-11-19.
- **410 test đạt**, gồm `JsChecksTest` chạy các file `*.check.mjs` bằng Node.
- Quy tắc ở `AGENTS.md` (`CLAUDE.md` chỉ là cầu nối). Trước khi code: đọc `docs/notes/kien-truc-code.md`. Quyết định đã chốt: `docs/decision.md`.

## Việc tiếp theo
0. **Chương 2 bản .md còn nhắc Inbox/Pending** (đã sửa BR01–BR03, FR08, UC10, UC30, bảng `tasks`): bảng so sánh dòng 2 và 5, US04, US05, US06, FR10, BR04, BR18, BR23, BR30, BR32 (câu mục `.ics` ở Inbox), BR33, BR37, BR41, mục 2.4 (trạng thái 4 giá trị), bảng chuyển trạng thái và luồng chính 2.5, API (`/inbox/bulk`, `/tasks/{task}/status`, `/planner`, `/schedule`, `/calendar-sources`, `/calendar-events/convert`, `/trash`), giao diện (thanh bên số Inbox, màn Inbox, wireframe), chương 3 (InboxService). File Word đổi theo sau. Sonnet, effort medium.
1. **File Word:** sửa chương 2, 3 theo `.md` (`.md` là bản đúng). Đợt 11-19 đổi: BR26, BR30, BR32, BR35, FR02, FR28–FR30, FR32, FR33, FR36, US27, US30, UC30, bảng `users`, `calendar_sources`, `calendar_events`, wireframe Planner. Danh sách chỗ Word cần đổi của các đợt rà soát trước nằm trong file rà soát cũ (lệnh `git show` ở trên).
2. **Báo cáo chưa viết:** chương 4 (test case, bảo mật, vận hành), chương 5 (Git, backlog, đóng góp), chương 6, phụ lục A–D, AI Development Log (mục 3.7). README còn `_TODO_`.
3. **Sản phẩm nộp chưa có:** slide, video demo, Project Hub, SQL dump, minh chứng kiểm thử (ảnh vào `docs/reports/assets/`), CI (`.github/workflows`), kết quả Pint; sơ đồ hoạt động trên Lucid chưa xuất ảnh.

## Để sau (chỉ làm khi người dùng tự báo, không xếp vào kế hoạch)
- Embed link trong editor (menu "/"); dự án đã có tab Embed.
- Responsive mobile (NFR09, mục 2.6.3).
- Đăng nhập Google: người dùng tạo OAuth Client ID trên Google Cloud trước (redirect `/auth/google/callback`), agent cài `laravel/socialite`, gắn tài khoản theo email, sửa UC01, UC02, BR43.
- Schedule tự dàn theo estimate ("Plan my day", "Replan from now"); tra lại cách Super Productivity làm trước khi thiết kế.
- Đồng hồ giúp tập trung (bấm giờ một việc, so với Estimate); khảo sát SP có ảnh `docs/reports/assets/asana/sp-survey-1115-*.png`.

## Tồn đọng còn đúng
- Giờ ở trình duyệt theo múi giờ trình duyệt (Profile tự đồng bộ theo trình duyệt nên thường khớp).
- Nguồn lịch chỉ IPv4 (`gethostbynamel`), đồng bộ tuần tự; sự kiện dời ra ngoài 90 ngày tới bị coi là bị xóa ở nguồn.
- Trash: mục con có nơi chứa cũng trong Trash bị ẩn tới khi khôi phục nơi chứa.
- Quy tắc cho module sau: xóa phải qua `AuditService::batch()`; Import ghi dòng `imported` trong lô.

## Ghi chú vận hành
- DB dev `kairo_solo`: Claude bị chặn `migrate:fresh`, nhờ người dùng chạy `php artisan migrate:fresh --seed`. Test chạy bằng CSDL riêng `kairo_solo_test_main` (có thêm `_w1`, `_w2`, `_w3` cho agent chạy song song).
- Cổng 8001 thường do người dùng chạy server riêng; `preview_start kairo` tự sang 8003.
- PlantUML: `tools/plantuml.jar`, chạy bằng `"C:\Program Files\Eclipse Adoptium\jdk-21.0.12.101-hotspot\bin\java.exe" -jar tools/plantuml.jar` (java trên PATH là bản 8).
- Máy dev: PHP chưa có `curl.cainfo` (link `.ics` https báo "could not connect").
