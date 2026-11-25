# Tiến độ (Active Thread)

> Cắt gọn 2026-11-19. Nhật ký các đợt trước xem `git log` và bản cũ của file này trong git (trước commit Đợt 21).

## Đang ở đâu
- **Giai đoạn 6:** dùng thử, cải tiến theo yêu cầu người dùng gửi trong chat, viết báo cáo. Giai đoạn 1–5 xong.
- **Bản online:** `https://kairo-mail.tech` (Azure, Email-to-Task qua Mailgun); cài, cập nhật, vận hành ở `docs/trien-khai.md`. Lần cập nhật tới chạy `deploy.sh` (tự `npm ci && npm run build`, `migrate --force`): có các migration `2026_11_19_*` và `2026_11_21_000100` (cột `users.must_change_password`), `2026_11_22_000100` (điền `position` cho việc con cũ); gói npm mới `marked`, `katex`, `@tiptap/extension-mathematics`.
- **Rà soát 2026-11-17 đã xong và file rà soát đã xóa** (xem lại: `git show 4db1b17:docs/notes/ra-soat-2026-11-17.md`). Không làm D1, D3, D4, D5 (phần còn); D1, D3 ghi ở chương 6 là hướng phát triển: D1 `tasks.field_values` gộp field dự án, field cá nhân và section trong một cột JSON (hướng: bảng `task_field_values`, section thành cột riêng); D3 hạn "cả ngày" mã hóa bằng giây thứ 59 (hướng: tách `due_date` và `due_time`).
- **Đợt 2026-11-19 (đã commit):** nguồn lịch Task/Event, sự kiện có độ dài thành việc có ước lượng + khối giờ + hạn lúc kết thúc, Planner Available nguyên giờ làm, sự kiện ẩn làm mờ, bỏ Lunch break, công tắc popup bắt đầu ngày, Documents gộp dòng Page, Admin console bỏ tiêu đề, Page lưu sau 300 ms; P1 phần còn lại (page tải nội dung khi mở, việc đã xong nạp theo trang 50). Chi tiết: `decision.md` 2026-11-19.
- **Inbox kiểu Asana + bỏ Pending, trạng thái inbox + List Documents (2026-11-19, đã commit):** bảng `inbox_notifications` (migration `000400`), 4 tab; trạng thái chỉ `todo`/`done` (migration `000500`), giao việc vào thẳng My tasks + dòng `assigned`, email địa chỉ dự án lỗi vào My tasks, nguồn lịch Task một dòng `calendar_batch` mỗi lần đồng bộ, dọn Accept/Decline, Convert, chọn nhiều, Needs action, chip Inbox, nhóm Inbox của popup và email Your day. Documents List: Edit field Category (`PUT /doc-categories` gộp, có `removed`), bấm tiêu đề cột để sắp, thu gọn nhóm. Chi tiết: `decision.md` 2026-11-19.
- **Việc con trên Timeline và List như Gantt Asana (2026-11-22, chưa commit):** hàng việc con là hàng đầy đủ (thanh kéo, đổi ngày, nối phụ thuộc, đủ cột), mũi tên mở/gấp từng việc, dòng Add subtask ở Timeline; List dùng chung `shared/list-cells`; kéo hoặc Move up/down đổi thứ tự việc con trong việc cha (`position`, migration `2026_11_22_000100` cần chạy khi deploy). Đã kiểm bằng trình duyệt trong app. Rà soát trước deploy cùng ngày: kết luận deploy được; đã sửa menu ⋮⋮ trên Timeline bị hàng dưới che (popover thiếu `data-open`, lỗi có từ trước) và kéo việc cha thả lên chính việc con của nó (bỏ qua, không gửi lên máy chủ). Word: FR06. Chi tiết: `decision.md` cùng ngày.
- **Đổi việc cha kiểu Asana (2026-11-19, đã commit):** Convert to › Task/Milestone/Subtask, Remove as subtask, thanh Find a task trong panel, kéo thả vào/ra ở List và Timeline; `PATCH /tasks/{task}/parent`. Chi tiết: `decision.md` cùng ngày. Word: thêm vào BR04, FR06, Bảng 2.16 (141 route).
- **Cải tiến 2026-11-19 (đã commit):** ô tìm kiếm (chip chưa gõ liệt kê cả loại, lọc từ 1 ký tự, bỏ chip khi đóng, placeholder Search); Inbox Detailed kể việc của dòng gộp lịch bằng bullet; Due date reminders thêm 7 days before, bỏ When overdue (migration `000600`). Tài liệu: `.md` chương 2, 3, `kien-truc-code.md`, ERD xuất lại bằng `erd_png.py` và đã chèn vào Word (Hình 2.2), Word sửa BR36, US04, US30, bảng `users`, `reminder_logs`, Bảng API `/search`, số bảng 24, 35 tệp migration.
- **Hiệu năng đổi tab My tasks/Project (đã đo, chưa làm, người dùng để sau):** List, Board, Timeline, Calendar luôn nằm trong DOM (`x-show`, khoảng 11 nghìn phần tử), đổi tab thì view ẩn vẫn vẽ lại, 150–950ms. Phương án đề xuất: chỉ vẽ view đang mở (`x-if`, giữ vị trí cuộn) + tô tab ngay rồi vẽ ở khung hình sau.
- **Nhánh `feat/docs-markdown-invites` (chưa gộp `main`, chưa push):** 4 commit tính năng: `53e9cb8` Markdown (dán chữ, tải `.md` thành page), nút 6 chấm, mời thẳng + dòng Inbox `added` + Leave project, Rename/Copy link/Move to của tệp/link; `77b6cf4` Move to cho Page (Undo theo lô, dòng `moved`); `3dad04a` cấp tài khoản gửi email + bắt đặt mật khẩu lần đầu; `8e15d75` công thức LaTeX (KaTeX). Chi tiết: `decision.md` 2026-11-21, 2026-11-22.
- **Rà soát trước deploy (2026-11-22, đã commit 3 commit sửa + 1 commit tài liệu):** email cấp tài khoản gửi thẳng (không queue: mật khẩu không nằm trong `jobs`/`failed_jobs`, lỗi gửi báo được admin); toast Undo khi chuyển page bị mất (`$dispatch` sau `await` từ phần tử đã gỡ, đổi sang `toastOf`); bình luận mở đầu bằng khối công thức hiện nguyên HTML (`isHtml` dùng chung ở `tasks/helpers.js`); `AuditLog::ACTIONS` thêm `moved`; dòng `added` ẩn khi dự án trong Trash; bình luận của page vừa về My files ẩn; ô LaTeX tối đa 2000 ký tự; gộp chọn đích Move to (`moveTarget`, `targetsFrom`). Đã kiểm bằng trình duyệt: Move to tệp/page + Undo (cả tab ghim), công thức, dán Markdown/KaTeX, nút 6 chấm, mời thẳng, Inbox `added`, Leave project. Tài liệu `.md` (chương 2, 3, README, đặc tả UC, `kien-truc-code.md`) đã sửa theo; Word chưa sửa (UC17, UC22, UC24, UC42, FR19, FR26, FR44, Bảng 2.16 146 route, bảng `users`, `inbox_notifications`).
- **Giao diện Page theo Asana (2026-11-24, nhánh `ui/page-asana`, commit `97efe49`, `52468d8` và commit sửa lỗi kiểm thử B1, B2, S1–S4, N1–N3, chưa gộp `main`, cần chạy lại kiểm thử các mục lỗi trước khi gộp; inline code và code block C1–C7, C9 cũng đã làm; khi deploy `npm ci` cài thêm `@tiptap/extension-code-block-lowlight`, `lowlight`, `highlight.js`):** khảo sát Asana bằng Playwright, rồi làm: gợi ý theo loại khối ("Heading 1"), nút + ở dòng trống (sprite thiếu icon `plus`), menu 6 chấm Turn into/Duplicate/Delete, nền khối khi rê, thu gọn theo tiêu đề, trang 880px, bỏ vạch kẻ dưới tiêu đề, tiêu đề nhẹ hơn, ô loại khối "Heading 1/2/3". Đã kiểm bằng Playwright. Ghi chú khảo sát và kiểm thử đã xóa (xem lại: `git show 939566c:docs/notes/giao-dien-page-asana.md`, `kiem-thu-page-asana.md`).
- **Quyền xóa việc như Asana + Full screen của Page (2026-11-24, nhánh `ui/page-asana`, chưa gộp `main`):** Biên tập xóa được mọi việc của dự án (`TaskPolicy::delete` = quyền sửa; Chỉ xem không thấy "Delete task"); giữ quy tắc chỉ người tạo hoặc Chủ dự án đưa việc ra khỏi dự án (lý do ở `decision.md`); đã sửa Bảng 2.3, UC09 trong `.md` và file Word. Page có nút Full screen (phủ cả cửa sổ, `&full=1`, Esc thoát khi con trỏ ngoài ô soạn). Đã kiểm bằng Playwright. Thấy thêm (có từ trước, chưa sửa): Chỉ xem vẫn thấy Convert to, Add subtask, Attach files, Duplicate task trong menu "…" của việc.
- **423 test đạt** (2026-11-24), gồm `JsChecksTest` chạy các file `*.check.mjs` bằng Node.
- Quy tắc ở `AGENTS.md` (`CLAUDE.md` chỉ là cầu nối). Trước khi code: đọc `docs/kien-truc-code.md`. Quyết định đã chốt: `docs/decision.md`.

## Lộ trình (2026-11-25, theo thứ tự ưu tiên; quy trình ở `docs/plans/README.md`)
1. **MCP cho Kairo**: đã chốt yêu cầu, chờ chia bước và duyệt. `docs/plans/2026-11-25-mcp.md`
2. **Meeting (ghi hình → AI tóm tắt thành biên bản)**: ý tưởng, chờ khảo sát; khảo sát Asana để sau (chưa chắc có tài khoản). `docs/plans/2026-11-25-meeting.md`
3. **Xuất ảnh Timeline**: ý tưởng. `docs/plans/2026-11-25-timeline-export.md`
4. **Responsive mobile** (mức lướt xem được): ý tưởng. `docs/plans/2026-11-25-mobile.md`

## Việc tiếp theo
0. **Báo cáo đồ án: ngừng cập nhật (2026-11-25, người dùng chốt).** Word, các chương `.md` và assets dời vào `docs/notes/reports/`; phần còn trống của Word để nguyên. Tính năng mới (MCP…) không đưa vào báo cáo.
3. **Sản phẩm nộp chưa có:** slide, video demo, Project Hub, SQL dump, minh chứng kiểm thử (ảnh vào `docs/notes/reports/assets/`), CI (`.github/workflows`), kết quả Pint; sơ đồ hoạt động trên Lucid chưa xuất ảnh (người dùng để vẽ sau; bản UC10 trên Lucid đã lỗi thời); Hình 5.1 (quy trình Git) vẽ khi viết chương 5.

## Để sau (chỉ làm khi người dùng tự báo, không xếp vào kế hoạch)
- Embed link trong editor (menu "/"); dự án đã có tab Embed.
- Đăng nhập Google: người dùng tạo OAuth Client ID trên Google Cloud trước (redirect `/auth/google/callback`), agent cài `laravel/socialite`, gắn tài khoản theo email, sửa UC01, UC02, BR43.
- Schedule tự dàn theo estimate ("Plan my day", "Replan from now"); tra lại cách Super Productivity làm trước khi thiết kế.
- Đồng hồ giúp tập trung (bấm giờ một việc, so với Estimate); khảo sát SP có ảnh `docs/notes/reports/assets/asana/sp-survey-1115-*.png`.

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
