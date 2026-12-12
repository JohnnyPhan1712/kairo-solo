---
name: kiem-kairo
description: Kiểm Kairo sau khi sửa code hoặc tài liệu nghiệp vụ, chạy test, đánh số BR/UC, định dạng, phân tích tĩnh và E2E. Dùng khi vừa viết xong, trước khi commit hoặc gộp main, hoặc khi người dùng nói "kiểm", "chạy test".
---

# Kiểm Kairo

Chạy theo thứ tự, dừng ở lỗi đầu tiên và sửa rồi chạy lại từ bước đó. Chỉ chạy bước liên quan tới thứ vừa đổi.

1. Đổi `docs/agent/nghiep-vu/` (thêm, bỏ, dời BR, UC, module): `php tools/danh-so.php`, rồi `php tools/danh-so.php --check` phải ra CHECK-OK.
2. Đổi PHP: `vendor/bin/pint --test` (bỏ `--test` để tự sửa), `vendor/bin/phpstan analyse --memory-limit=1G`, `composer test`. Một nhóm: `php artisan test --filter=<Tên>`.
3. Đổi giao diện hoặc luồng chính: `npm run build`, rồi `npm run e2e` (hoặc `npx playwright test tests/e2e/<tên>.spec.js`). E2E tự dựng máy chủ riêng ở `tests/e2e/server.php`, không cần `artisan serve`.
4. Thay đổi thấy được: mở trình duyệt bằng `preview_start` với cấu hình `kairo` (cổng 8001) hoặc Playwright, tự kiểm rồi mới báo người dùng. Không dùng Claude in Chrome. DB dev là dữ liệu thử, được tự thêm, sửa.

Báo lại: bước nào đã chạy, kết quả thật, bước nào bỏ qua và vì sao. Không nói "xong" khi chưa chạy.

## Chi tiết từng công cụ

### PHPUnit
- `php artisan test` dùng MySQL `kairo_solo_test` (RefreshDatabase); gồm `JsChecksTest` chạy các `*.check.mjs` bằng Node, `DocumentTest` cần extension GD. Seed thử trên DB test: `DB_DATABASE=kairo_solo_test php artisan migrate:fresh --seed`.
- Chạy song song với phiên khác thì dùng DB riêng: `DB_DATABASE=kairo_solo_test_w3 php artisan test` (`w1`, `w2`, `w3` có sẵn). Hai tiến trình chung DB làm nhau đỏ hàng loạt `QueryException`.
- `php artisan test | tail && git commit` vẫn commit khi test đỏ (mã thoát là của `tail`): kiểm `grep -c FAILED` trước khi commit.
- Độ phủ trên Windows: tải `php_pcov` khớp `php -i` (NTS, VS17, x64) từ `downloads.php.net/~windows/pecl/releases/pcov/`, nạp tạm bằng `php -d extension=<thư mục>/php_pcov.dll -d pcov.enabled=1 -d pcov.directory=app vendor/bin/phpunit --coverage-text` (không sửa `php.ini`; PHPUnit 12 không đo qua phpdbg). CI dùng pcov, xem Summary của lần chạy.

### Larastan (mức 5, `phpstan.neon`)
- Khoảng 1 phút, không cần DB. Chạy sau mỗi lần sửa PHP, trước khi báo xong, cùng `php artisan test`.
- Lỗi cũ nằm ở `phpstan-baseline.neon`; lỗi mới thì sửa, không thêm vào baseline (chỉ tạo lại bằng `--generate-baseline` khi người dùng đồng ý, ví dụ sau `composer update`).
- Hàm quan hệ của model phải có kiểu trả về và docblock generic (`/** @return BelongsTo<Project, $this> */ public function project(): BelongsTo`), thiếu thì Larastan không biết `$task->project`.

### Pint
- Chạy `vendor/bin/pint` trước khi commit. Lỗi `line_ending` chỉ có ở file CRLF trên máy, CI không gặp.

### E2E (Playwright, `tests/e2e/`)
- DB riêng `kairo_solo_e2e`, cổng 8010, khoảng 2 phút; cần `public/build`. `global-setup` chạy `migrate:fresh --seed` trên DB E2E rồi lưu phiên 4 tài khoản demo vào `tests/e2e/.auth/`.
- Spec dùng `test.use({ storageState: authFile('owner') })`, tên dữ liệu qua `uniq()`, kéo thả HTML5 qua `dragHtml5()`.
- Chạy trước khi gộp nhánh vào `main`, trước deploy, sau khi sửa lớn JS/Alpine/Blade; không chạy sau từng lần sửa. Không chạy cùng lúc hai bộ E2E (chung DB). Lỗi thì `npx playwright show-report`.

### axe (a11y)
- Nằm trong `tests/e2e/smoke.spec.js`: mỗi trang chạy axe (WCAG A/AA), chỉ đỏ khi có loại lỗi chưa có trong `tests/e2e/a11y-baseline.json` (hiện rỗng). Chạy khi sửa giao diện, cùng `npm run e2e`.
- Sửa xong một loại lỗi cũ thì xóa nó khỏi baseline; `A11Y_UPDATE=1 npx playwright test smoke` ghi lại baseline (chỉ khi cố ý chấp nhận lỗi).
- Nút, liên kết có chữ hiện ra thì không đặt `aria-label` khác chữ đó (WCAG 2.5.3); cần thêm nghĩa thì dùng `<span class="sr-only">`. Bảng việc List là `role=table` > `rowgroup` (section) > `row` > `cell`: thêm dòng mới (ô nhập, nút) vào bảng thì bọc `role="row"` > `role="cell"` (`class="contents"` giữ bố cục flex).

### CI (`.github/workflows/ci.yml`, chạy khi push `main` và PR)
- Pint, Larastan, PHPUnit + độ phủ, build, E2E, `composer audit`, `npm audit`. Kiểm tay trước deploy: `composer audit`, `npm audit`.

### Xem giao diện
- `npm run build`, rồi `preview_start` tên `kairo` (cổng 8001 thường bận vì người dùng chạy server riêng, sẽ tự sang 8003). Đăng nhập `owner@kairo.test` / `password` (4 tài khoản demo, README mục 9).
- `migrate:fresh` trên DB dev `kairo_solo` bị chặn với Claude: nhờ người dùng chạy. Chỉ thêm cột thì `php artisan migrate`.
- Khung trình duyệt bị ẩn thì `requestAnimationFrame` không chạy: Alpine treo bước ẩn của `x-show` (thấy cả khung loading lẫn dữ liệu). Không phải lỗi code; kiểm bằng dữ liệu (`Alpine.$data`) thay vì ảnh chụp.
- Khung hay không vẽ được (screenshot timeout): điều khiển bằng `javascript_tool`, ví dụ `Alpine.$data(document.querySelector('[x-data^="shareDialog"]'))`, `Alpine.store('tasks')`. Lỗi mạng xem bằng `read_network_requests`.

## Sau khi push `main`

1. Ngay sau khi push, chạy một lần `gh run list --limit 1 --json status,conclusion,headSha,displayTitle` và đối chiếu `headSha` với `git rev-parse HEAD`; không khớp thì lần chạy đó chưa phải của commit vừa đẩy.
2. Báo trạng thái cho người dùng; chưa xong thì nói "đang chạy", không đặt lịch, không lặp vòng chờ.
3. Đỏ thì chạy `gh run view <id> --log-failed`, đọc bước đỏ, và nói rõ lỗi do thay đổi vừa đẩy hay có sẵn (so với lần chạy trước trên `main` bằng `gh run list`).
4. Không báo "push xong" mà chưa nói trạng thái CI.
