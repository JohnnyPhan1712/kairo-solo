# Tiến độ (Active Thread)

> Cắt gọn 2026-11-19 (Đợt 21 rà soát, T2). Nhật ký các đợt trước xem `git log` và bản cũ của file này trong git (trước commit Đợt 21).

## Đang ở đâu
- **Giai đoạn 6:** dùng thử, cải tiến, rà soát theo "Hàng đợi giao việc" của `docs/notes/ra-soat-2026-11-17.md`, viết báo cáo. Giai đoạn 1–5 xong.
- **Bản online** chạy trên Azure từ 2026-11-09: `https://20.24.213.130.sslip.io`; cách cài, cập nhật, vận hành ở `docs/notes/trien-khai.md`.
- **Rà soát 2026-11-17:** Đợt 1–21, N1, N2 đều xong và commit (Đợt 20 tách `tasks.js` thành `resources/js/tasks/`; Đợt 21 gom gọn tài liệu, các note cũ xóa hẳn, không giữ ở `archived/`). Hàng đợi không còn đợt nào.
- **Đợt cải tiến 2026-11-19 (chưa commit):** nguồn lịch Task/Event, sự kiện có độ dài thành việc có ước lượng + khối giờ + hạn lúc kết thúc, Planner Available nguyên giờ làm, sự kiện ẩn làm mờ, bỏ Lunch break, công tắc popup bắt đầu ngày, Documents gộp dòng Page, Admin console bỏ tiêu đề, Page lưu sau 300 ms. Chi tiết: `decision.md` 2026-11-19, `yeu-cau-cai-tien.md`. 4 migration mới `2026_11_19_*` (bản online phải `php artisan migrate`). Chương 2, 3 `.md` đã sửa theo, Word chưa.
- **411 test đạt**, gồm `JsChecksTest` chạy các file `*.check.mjs` bằng Node.
- Quy tắc ở `AGENTS.md` (`CLAUDE.md` chỉ là cầu nối). Trước khi code: đọc `docs/notes/kien-truc-code.md`. Quyết định đã chốt: `docs/decision.md`.

## Việc tiếp theo
1. **File Word** (người dùng nhờ làm sau khi xong hàng đợi): gom các chỗ Word cần đổi mà mỗi đợt rà soát đã liệt kê; sửa chương 2, 3 theo `.md` (gồm đợt 11-19: BR26, BR30, BR32, BR35, FR02, FR28–FR30, FR32, FR33, FR36, US27, US30, UC30, bảng `users`, `calendar_sources`, `calendar_events`, wireframe Planner).
2. **Báo cáo chưa viết:** chương 4 (test case, bảo mật, vận hành), chương 5 (Git, backlog, đóng góp), chương 6, phụ lục A–D, AI Development Log (mục 3.7). README còn `_TODO_`.
3. **Sản phẩm nộp chưa có:** slide, video demo, Project Hub, SQL dump, minh chứng kiểm thử (ảnh vào `docs/reports/assets/`), CI (`.github/workflows`), kết quả Pint; sơ đồ hoạt động trên Lucid chưa xuất ảnh.
4. Chưa xếp đợt (xem cuối `ra-soat-2026-11-17.md`): P1 phần còn lại (Page tải nội dung khi mở, việc đã xong tải theo trang); D1, D3 ghi vào báo cáo là hướng phát triển.
5. Mục cải tiến người dùng gom khi dùng thử: `docs/notes/yeu-cau-cai-tien.md` (mục "Để sau" chỉ làm khi người dùng tự báo).

## Tồn đọng còn đúng
- `deploy/nginx-kairo.conf` còn trỏ socket `php8.3-fpm.sock` trong khi máy chủ chạy PHP 8.4; khi cài phải sửa tay (đã ghi ở `trien-khai.md`), nên sửa thẳng file mẫu.
- Email-to-Task trên bản online cần tên miền có MX về Mailgun (`trien-khai.md` mục 5).
- Giờ ở trình duyệt theo múi giờ trình duyệt (Profile tự đồng bộ theo trình duyệt nên thường khớp).
- Nguồn lịch chỉ IPv4 (`gethostbynamel`), đồng bộ tuần tự; sự kiện dời ra ngoài 90 ngày tới bị coi là bị xóa ở nguồn.
- Trash: mục con có nơi chứa cũng trong Trash bị ẩn tới khi khôi phục nơi chứa.
- Quy tắc cho module sau: xóa phải qua `AuditService::batch()`; Import ghi dòng `imported` trong lô.

## Ghi chú vận hành
- DB dev `kairo_solo`: Claude bị chặn `migrate:fresh`, nhờ người dùng chạy `php artisan migrate:fresh --seed`. Test chạy bằng CSDL riêng `kairo_solo_test_main` (có thêm `_w1`, `_w2`, `_w3` cho agent chạy song song).
- Cổng 8001 thường do người dùng chạy server riêng; `preview_start kairo` tự sang 8003.
- PlantUML: `tools/plantuml.jar`, chạy bằng `"C:\Program Files\Eclipse Adoptium\jdk-21.0.12.101-hotspot\bin\java.exe" -jar tools/plantuml.jar` (java trên PATH là bản 8).
- Máy dev: PHP chưa có `curl.cainfo` (link `.ics` https báo "could not connect").
