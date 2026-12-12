---
name: kiem-kairo
description: Kiểm Kairo sau khi sửa code hoặc tài liệu nghiệp vụ, chạy test, đánh số BR/UC, định dạng, phân tích tĩnh và E2E. Dùng khi vừa viết xong, trước khi commit hoặc gộp main, hoặc khi người dùng nói "kiểm", "chạy test".
---

# Kiểm Kairo

Chạy theo thứ tự, dừng ở lỗi đầu tiên và sửa rồi chạy lại từ bước đó. Chỉ chạy bước liên quan tới thứ vừa đổi.

1. Đổi `docs/nghiep-vu/` (thêm, bỏ, dời BR, UC, module): `php tools/danh-so.php`, rồi `php tools/danh-so.php --check` phải ra CHECK-OK.
2. Đổi PHP: `vendor/bin/pint --test` (bỏ `--test` để tự sửa), `vendor/bin/phpstan analyse`, `composer test`. Một nhóm: `php artisan test --filter=<Tên>`.
3. Đổi giao diện hoặc luồng chính: `npm run build`, rồi `npm run e2e` (hoặc `npx playwright test tests/e2e/<tên>.spec.js`). E2E tự dựng máy chủ riêng ở `tests/e2e/server.php`, không cần `artisan serve`.
4. Chi tiết từng công cụ: `docs/kien-truc-code.md` mục 3.
5. Thay đổi thấy được: mở trình duyệt bằng `preview_start` với cấu hình `kairo` (cổng 8001) hoặc Playwright, tự kiểm rồi mới báo người dùng. Không dùng Claude in Chrome. DB dev là dữ liệu thử, được tự thêm, sửa.

Báo lại: bước nào đã chạy, kết quả thật, bước nào bỏ qua và vì sao. Không nói "xong" khi chưa chạy.
