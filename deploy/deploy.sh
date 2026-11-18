#!/usr/bin/env bash
# Cập nhật bản online lên commit mới nhất của main. Chạy trên máy chủ, bằng user sở hữu thư mục app:
#   sudo -u www-data bash /var/www/kairo/deploy/deploy.sh
# Lần đầu cài đặt: xem docs/notes/trien-khai.md (mục 3).
set -euo pipefail
cd "$(dirname "$0")/.."

php artisan down --retry=15 || true   # khách thấy trang 503 "Kairo is updating"; Mailgun tự gửi lại webhook
trap 'php artisan up' EXIT            # lỗi giữa chừng vẫn mở lại site (bản cũ hoặc bản đã cập nhật một phần)

git pull --ff-only
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci --no-audit --no-fund
npm run build
php artisan migrate --force           # không seed: seeder tạo tài khoản demo có mật khẩu công khai
php artisan optimize:clear
php artisan optimize                  # cache config, route, view, event
php artisan queue:restart             # worker (kairo-queue.service) xong job đang chạy thì thoát, systemd bật lại bằng code mới

echo "Đã deploy $(git rev-parse --short HEAD)"
