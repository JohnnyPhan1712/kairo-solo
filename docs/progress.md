# Tiến độ (Active Thread)

> Cắt gọn 2026-11-19. Nhật ký các đợt trước xem `git log` và bản cũ của file này trong git (trước commit Đợt 21).

## Đang ở đâu
- **Giai đoạn 6:** dùng thử, cải tiến theo yêu cầu người dùng gửi trong chat, viết báo cáo. Giai đoạn 1–5 xong.
- **Bản online:** `https://kairo-mail.tech` (Azure, Email-to-Task qua Mailgun); cài, cập nhật, vận hành ở `docs/notes/trien-khai.md`. Lần cập nhật tới phải chạy `deploy.sh` (có 7 migration `2026_11_19_*`).
- **Rà soát 2026-11-17 đã xong và file rà soát đã xóa** (xem lại: `git show 4db1b17:docs/notes/ra-soat-2026-11-17.md`). Không làm D1, D3, D4, D5 (phần còn); D1, D3 ghi ở chương 6 là hướng phát triển: D1 `tasks.field_values` gộp field dự án, field cá nhân và section trong một cột JSON (hướng: bảng `task_field_values`, section thành cột riêng); D3 hạn "cả ngày" mã hóa bằng giây thứ 59 (hướng: tách `due_date` và `due_time`).
- **Đợt 2026-11-19 (đã commit):** nguồn lịch Task/Event, sự kiện có độ dài thành việc có ước lượng + khối giờ + hạn lúc kết thúc, Planner Available nguyên giờ làm, sự kiện ẩn làm mờ, bỏ Lunch break, công tắc popup bắt đầu ngày, Documents gộp dòng Page, Admin console bỏ tiêu đề, Page lưu sau 300 ms; P1 phần còn lại (page tải nội dung khi mở, việc đã xong nạp theo trang 50). Chi tiết: `decision.md` 2026-11-19.
- **Inbox kiểu Asana + bỏ Pending, trạng thái inbox + List Documents (2026-11-19, đã commit):** bảng `inbox_notifications` (migration `000400`), 4 tab; trạng thái chỉ `todo`/`done` (migration `000500`), giao việc vào thẳng My tasks + dòng `assigned`, email địa chỉ dự án lỗi vào My tasks, nguồn lịch Task một dòng `calendar_batch` mỗi lần đồng bộ, dọn Accept/Decline, Convert, chọn nhiều, Needs action, chip Inbox, nhóm Inbox của popup và email Your day. Documents List: Edit field Category (`PUT /doc-categories` gộp, có `removed`), bấm tiêu đề cột để sắp, thu gọn nhóm. Chi tiết: `decision.md` 2026-11-19.
- **Đổi việc cha kiểu Asana (2026-11-19, chưa commit):** Convert to › Task/Milestone/Subtask, Remove as subtask, thanh Find a task trong panel, kéo thả vào/ra ở List và Timeline; `PATCH /tasks/{task}/parent`. Chi tiết: `decision.md` cùng ngày. Word: thêm vào BR04, FR06, Bảng 2.16 (141 route).
- **Cải tiến 2026-11-19 (chưa commit):** ô tìm kiếm (chip chưa gõ liệt kê cả loại, lọc từ 1 ký tự, bỏ chip khi đóng, placeholder Search); Inbox Detailed kể việc của dòng gộp lịch bằng bullet; Due date reminders thêm 7 days before, bỏ When overdue (migration `000600`). Tài liệu: `.md` chương 2, 3, `kien-truc-code.md`, ERD xuất lại bằng `erd_png.py` và đã chèn vào Word (Hình 2.2), Word sửa BR36, US04, US30, bảng `users`, `reminder_logs`, Bảng API `/search`, số bảng 24, 35 tệp migration.
- **Hiệu năng đổi tab My tasks/Project (đã đo, chưa làm, người dùng để sau):** List, Board, Timeline, Calendar luôn nằm trong DOM (`x-show`, khoảng 11 nghìn phần tử), đổi tab thì view ẩn vẫn vẽ lại, 150–950ms. Phương án đề xuất: chỉ vẽ view đang mở (`x-if`, giữ vị trí cuộn) + tô tab ngay rồi vẽ ở khung hình sau.
- **Markdown vào Page (2026-11-21, chưa commit):** dán chữ Markdown ra định dạng, tải `.md` lên Documents thành page, sửa nút 6 chấm của page bị ẩn khi rê sang. Dùng thư viện `marked`. Chi tiết: `decision.md` cùng ngày. Word không sửa (người dùng chốt).
- **Mời vào dự án như Asana + Leave project (2026-11-21, chưa commit):** có tài khoản thì thêm thẳng, email + dòng `added` ở Inbox; menu ⌄ có Leave project. Chi tiết: `decision.md` cùng ngày. Word chưa sửa (UC17, UC22, bảng route).
- **Đợt 2026-11-21 đã commit `53e9cb8` ở nhánh `feat/docs-markdown-invites` (chưa gộp `main`):** Markdown, nút 6 chấm, mời thẳng + Leave project, Rename/Copy link/Move to của tệp/link. Sau đó đã commit `77b6cf4` (Move to cho Page) và `3dad04a` (cấp tài khoản gửi email + bắt đổi mật khẩu lần đầu, migration `2026_11_21_000100`, bản online phải migrate). **Chưa commit:** công thức toán LaTeX (2026-11-22). Chi tiết: `decision.md` cùng ngày.
- **421 test đạt**, gồm `JsChecksTest` chạy các file `*.check.mjs` bằng Node.
- Quy tắc ở `AGENTS.md` (`CLAUDE.md` chỉ là cầu nối). Trước khi code: đọc `docs/notes/kien-truc-code.md`. Quyết định đã chốt: `docs/decision.md`.

## Việc tiếp theo
0. **Rà soát báo cáo `.md` + assets (2026-11-19, xong, chưa commit, chờ người dùng xem):** bỏ hết Inbox/Pending kiểu cũ ở Abstract, chương 1, 2, 3, README, PRODUCT, đặc tả UC; luồng chính mới; số liệu (140 route, 24 bảng có `inbox_notifications`); Settings 8 tab, menu avatar, Do not disturb, Estimate, Planner 300px. Quyết định ở `decision.md` cùng ngày. ERD đã xuất lại (24 bảng) bằng `python docs/reports/assets/chapter_02/erd_png.py`.
1. **File Word (2026-11-19 đã điền thân từ `.md`, 214 trang, xem `decision.md` cùng ngày):** còn trống: mục 2.4 (để sau), 2 wireframe, bảng UI/UX, 3.3.10 Quản trị, chương 4–6 và phụ lục A–D theo khung, phần đầu (đề cương, lời cảm ơn, phân công). Từ nay sửa thẳng trong Word; `.md` lệch số bảng với Word. Danh sách cũ dưới đây là các chỗ đã đổi trong `.md` (đã vào Word lần điền này): Đợt rà soát 11-19 đổi: Abstract; chương 1 (1.1, 1.2, 1.3.2, 1.3.3, mục tiêu 2–6, 1.6.1, 1.6.2, persona, 1.8); chương 2: Bảng 2.1 dòng 2, 5, 6, 9, 24; US01, US04, US05, US06, US26, US28, US30; FR04, FR09, FR10, FR17, FR27, FR30, FR31, FR06, FR33, FR36; BR04, BR09, BR13, BR16, BR18, BR23, BR30, BR32–BR34, BR37, BR41, BR42; 2.2.1, Bảng 2.10, 2.11 (thêm `inbox_notifications`), 2.2.4; Bảng 2.13; mục 2.4 viết lại (Bảng 2.14, 2.15, Hình 2.5); Bảng 2.16 (141 route, `PATCH /tasks/{task}/parent`, Inbox, `/tasks/done`, `/fields/{field}/options`, `PUT /doc-categories`); Bảng 2.17; wireframe bỏ số Inbox; lý do thiết kế 2.6.2; 2.6.3. Hình mới: 1.1, 2.4, 3.1; hình vẽ lại: 2.1, 2.5, 2.6 2.2 (ERD, chèn 2026-11-19). Chương 3: Bảng 3.2, 3.3.2, 3.3.3, 3.3.6, 3.3.7, 3.3.8, 3.4. Phụ lục E: Hình E.1–E.10 (sơ đồ tuần tự). Các đợt trước: BR26, BR35, FR02, FR28, FR29, FR32, US27, UC30, bảng `users`, `calendar_sources`, `calendar_events`, wireframe Planner; danh sách cũ hơn trong file rà soát cũ (lệnh `git show` ở trên).
2. **Báo cáo chưa viết:** chương 4 (test case, bảo mật, vận hành), chương 5 (Git, backlog, đóng góp), chương 6, phụ lục A–D, AI Development Log (mục 3.7). README còn `_TODO_`.
3. **Sản phẩm nộp chưa có:** slide, video demo, Project Hub, SQL dump, minh chứng kiểm thử (ảnh vào `docs/reports/assets/`), CI (`.github/workflows`), kết quả Pint; sơ đồ hoạt động trên Lucid chưa xuất ảnh (người dùng để vẽ sau; bản UC10 trên Lucid đã lỗi thời); Hình 5.1 (quy trình Git) vẽ khi viết chương 5.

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
