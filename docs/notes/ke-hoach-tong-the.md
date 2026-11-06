# Kế hoạch tổng thể — Kairo bản tự phát triển

Cập nhật: 2026-11-07 (bản 5) · Trạng thái: **giai đoạn 1–4 xong; giai đoạn 5 đã chuẩn bị code nhưng tạm hoãn, đang dùng thử local và cải tiến (giai đoạn 6)**

Thay đổi bản 5: bỏ cách "triển khai một lần rồi mới có người dùng". Thay bằng **triển khai sớm để dùng thật, rồi cải tiến liên tục** theo yêu cầu gom được khi dùng. Lý do: Email-to-Task, email nhắc hạn và link xuất lịch cho Google Calendar chỉ chạy được khi có địa chỉ công khai, nên `php artisan serve` không thử được. Bản 4 (chi tiết giai đoạn 1–4) đã xóa; tra lại: `git show a751879:docs/archived/ke-hoach-tong-the-ban-4.md`.

## 1. Thứ tự

| # | Giai đoạn | Trạng thái / điều kiện xong |
|---|---|---|
| 1 | Dựng `docs/`, chép code chạy độc lập (DB `kairo_solo`, cổng 8001, repo riêng) | Xong 2026-10-27 |
| 2 | Chốt sản phẩm: người dùng, định vị, phạm vi | Xong; quyết định ở `docs/decision.md` |
| 3 | Thiết kế: ERD, đặc tả UC, sơ đồ, 19 màn mockup | Xong 2026-10-28; đặc tả ở [dac-ta-use-case.md](dac-ta-use-case.md) |
| 4 | Code và rà soát cuối, kèm đợt cải tiến giao diện kiểu Asana | Xong 2026-11-05; cách code ở [kien-truc-code.md](kien-truc-code.md), tồn đọng ở `docs/progress.md` |
| **5** | **Triển khai sớm bản dùng thử** | Bản online chạy được Email-to-Task, email nhắc hạn và link xuất lịch Google |
| **6** | **Dùng thử và cải tiến liên tục** (vòng lặp) | Có nhóm mình và 2–3 nhóm khác dùng; mỗi đợt có test và deploy |
| — | Báo cáo (chạy song song, có hạn) | Mốc của nhóm 13/11, 20/11, chốt 23/11 |
| 7 | Tính năng AI (chưa chốt) | Chốt khi đã biết người dùng thật cần gì |

## 2. Giai đoạn 5 — Triển khai sớm bản dùng thử

Mục tiêu: có một địa chỉ công khai để chính bạn dùng hằng ngày, không cần hoàn hảo.

1. **Chọn hạ tầng** (hỏi bạn khi bắt đầu): VPS nhỏ hoặc hosting PHP có SSH và cron; tên miền; HTTPS.
2. **Cấu hình thật**, lấy từ mục "Chạy thật cần" của `docs/progress.md`:
   - Mail: SMTP thật (`MAIL_MAILER`); cron `schedule:run` mỗi phút (nhắc hạn, email buổi sáng, đồng bộ `.ics`).
   - Email-to-Task: tên miền nhận thư có MX về Mailgun, route chuyển tới `/webhooks/inbound-email`, `.env` có `INBOUND_EMAIL_DOMAIN` và `MAILGUN_WEBHOOK_SIGNING_KEY`, `post_max_size`/`upload_max_filesize` ≥ 25M.
   - `SESSION_DRIVER=database`, `CACHE_STORE` dùng chung giữa các tiến trình, `APP_URL` công khai.
3. **Deploy lặp lại được**: ghi các bước (hoặc một script ngắn) gồm `git pull`, `composer install --no-dev`, `migrate --force`, `npm run build`, xóa cache. Đợt cải tiến nào cũng chạy lại được ngay.
4. **Thử luồng chính trên bản online** (subagent dùng trình duyệt), chụp minh chứng vào `docs/reports/assets/`.
5. Nên làm trước khi mời người ngoài: trang lỗi thật 403/404/419/500 (mockup `errors` đã duyệt).

**Xong khi:** gửi thư tới địa chỉ Inbox thì việc hiện ra; có email nhắc hạn; Google Calendar tải được link xuất lịch.

## 3. Giai đoạn 6 — Dùng thử và cải tiến liên tục

Mỗi vòng:

1. **Dùng thật.** Thấy lỗi hoặc muốn thêm gì thì ghi thô vào mục "Mới gom" của [yeu-cau-cai-tien.md](yeu-cau-cai-tien.md), hoặc nói thẳng trong chat.
2. **Phân loại** (agent làm): Lỗi (sai so với thiết kế đã chốt, làm trước) / Nhóm 2 (chỉ giao diện, cấu hình view) / Nhóm 1 (route, service, CSDL; phải sửa đặc tả và chương 2).
3. **Chốt đợt.** Bạn chọn mục cho đợt. Agent lên kế hoạch ngắn rồi ghi quyết định vào `docs/decision.md`.
4. **Code, test, rà soát.** Đọc `kien-truc-code.md` trước. Ponytail (hook tự bật) áp dụng ngay lúc viết code; xong đợt có thể chạy thêm `/ponytail-review`. Đợt lớn thì chạy `kairo-code-reviewer`; đợt có màn mới thì chạy `kairo-design-reviewer`.
5. **Deploy**, rồi chuyển mục sang "Đã làm" kèm commit.

**Đợt bắt buộc trước mốc chấm: responsive (mobile).** Đề bài (mục 2.6, 2.7) yêu cầu dùng được trên desktop và mobile. Hiện giao diện chỉ tối ưu desktop (quyết định 2026-10-28), không có breakpoint. Đích thiết kế nằm ở NFR09 và mục 2.6.3 chương 2: Schedule chia hai tab Việc chờ/Lịch, thanh điều hướng dưới, vùng chạm 44px. Làm sau các đợt sửa lỗi, kiểm bằng `resize_window` mobile; là Nhóm 2 (chỉ giao diện).

Cũng trong giai đoạn này: mời nhóm mình và 2–3 nhóm khác; theo dõi kích hoạt và quay lại qua `audit_logs`; ghi lỗi tìm được vào chương 4 và phản hồi người dùng vào chương 6.

## 4. Báo cáo (song song)

- Ưu tiên theo mốc: sửa Word chương 2 và 3 theo `.md` (danh sách cụ thể ở mục "Việc tiếp theo" của `docs/progress.md`); vẽ lại Hình 2.2 (ERD) và các sơ đồ còn thiếu.
- Chương 4–6 viết dần từ giai đoạn 5–6 (kiểm thử, triển khai, phản hồi).
- Cuối cùng: điền phần còn `[...]`, dựng Word `docs/reports/IS207R11_LucVuong_Kairo.docx` (skill `docx`).

## 5. Giai đoạn 7 — Tính năng AI (chưa chốt)

Các phương án để bàn: A. email thành bản nháp việc; B. thêm nhanh bằng câu tự nhiên; C. gợi ý xếp lịch; D. chia nhỏ việc; E. tóm tắt hoạt động dự án.

Nguyên tắc: AI chỉ đề xuất, người dùng xác nhận; gọi API từ PHP; không có khóa API thì tự tắt.

## 6. Subagent và session

| Việc | Giao cho |
|---|---|
| Đọc hoặc tìm rộng, kiểm kê tài liệu, rà soát code hay thiết kế, kiểm thử bằng trình duyệt trên bản online | Subagent (Sonnet khi việc đã rõ) |
| Một cải tiến đứng riêng được, dài, cần nhánh riêng | Session riêng (worktree) |
| File dùng chung: model, migration, `routes/web.php`, `app-shell.blade.php`, `app.css`, `kairo.js`, `vite.config.js` | Chỉ phiên chính sửa |
| Việc cần bạn quyết (phạm vi, giao diện, hạ tầng) | Phiên chính hỏi bạn |

Worktree xong việc thì gỡ ngay (`git worktree remove`), tránh để lại bản sao nặng trong `.claude/worktrees/`.
