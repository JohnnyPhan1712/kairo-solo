# Triển khai bản dùng thử (giai đoạn 5)

Cập nhật: 2026-11-07 · Trạng thái: **đã chuẩn bị code; tạm hoãn triển khai. Phương án 0 đồng khi làm: Oracle Cloud Always Free + `<ip>.sslip.io` + Gmail SMTP (Email-to-Task cần tên miền mua)**

File đi kèm: `deploy/env.production.example` (mẫu `.env` thật), `deploy/deploy.sh` (cập nhật bản online), `deploy/nginx-kairo.conf`.

## 1. Cần gì và tốn gì (để bàn với team)

| Thứ | Để làm gì | Bắt buộc? | Ghi chú chi phí (tham khảo, kiểm lại lúc mua) |
|---|---|---|---|
| VPS Ubuntu 24.04, 1 GB RAM, có IPv4 | Chạy app, MySQL, cron | Có | Gói nhỏ nhất của DigitalOcean, Vultr, Hetzner hoặc nhà cung cấp Việt Nam, thường vài USD mỗi tháng. GitHub Student Pack có thể còn credit DigitalOcean, kiểm lại |
| Tên miền | HTTPS có tên đẹp; **MX cho Email-to-Task**; Mailgun gửi thư không vào spam | Chỉ bắt buộc cho Email-to-Task và gửi thư cho người ngoài | `.com` khoảng 10 USD mỗi năm; tên miền `.id.vn` rẻ hơn (kiểm chương trình VNNIC hiện tại). DNS quản lý miễn phí bằng Cloudflare |
| Mailgun | Gửi thư (SMTP) và nhận thư (Inbound Route → webhook) | Có cho Email-to-Task | Kiểm gói miễn phí hiện tại khi đăng ký; trước đây gói thử chỉ gửi được tới tối đa 5 người nhận đã xác minh |

**Phương án không tốn tiền tên miền (tạm thời):** dùng IP của VPS với tên miễn phí kiểu `<ip>.sslip.io`, vẫn lấy được HTTPS. Có thể dùng hầu hết app, link xuất lịch Google và email nhắc hạn (dùng Gmail SMTP kèm mật khẩu ứng dụng, hoặc sandbox Mailgun gửi cho thành viên đã xác minh). **Email-to-Task chưa chạy được** vì cần MX trên tên miền của mình. Khi mua tên miền thì chỉ cần đổi `APP_URL`, chạy lại certbot và cấu hình Mailgun.

## 2. Chuẩn bị máy chủ (một lần)

```bash
sudo apt update && sudo apt install -y nginx mysql-server git unzip certbot python3-certbot-nginx \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl php8.3-gd
# Composer
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
# Node 22 (Vite 7 cần Node >= 20.19; bản nodejs của Ubuntu 24.04 là 18, không đủ)
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install -y nodejs
```

- PHP (`/etc/php/8.3/fpm/php.ini`): `upload_max_filesize = 100M`, `post_max_size = 110M` (Đợt 26: tệp tới 100 MB như Asana) (webhook Mailgun kèm tệp); `curl.cainfo` thường đã đúng trên Ubuntu (máy dev Windows thì thiếu). Xong thì `sudo systemctl restart php8.3-fpm`.
- MySQL: `sudo mysql` rồi `CREATE DATABASE kairo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER 'kairo'@'localhost' IDENTIFIED BY '<mat-khau>'; GRANT ALL ON kairo.* TO 'kairo'@'localhost';`
- Tường lửa: `sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable`.

## 3. Cài app lần đầu

Repo `kairo-solo` là private: tạo SSH key trên máy chủ (`sudo -u www-data ssh-keygen -t ed25519`), thêm vào GitHub ở **Settings > Deploy keys** (chỉ đọc).

```bash
sudo mkdir -p /var/www/kairo && sudo chown www-data:www-data /var/www /var/www/kairo   # /var/www là home của www-data: composer, npm cần ghi cache
sudo -u www-data git clone git@github.com:JohnnyPhan1712/kairo-solo.git /var/www/kairo
cd /var/www/kairo
sudo -u www-data cp deploy/env.production.example .env   # rồi điền các chỗ <...>
sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data php artisan key:generate
sudo -u www-data bash deploy/deploy.sh                     # migrate, build, cache
```

- **Không chạy `--seed`**: seeder tạo 4 tài khoản demo có mật khẩu công khai. Đăng ký tài khoản của mình trên web, rồi nâng thành quản trị:
  `sudo -u www-data php artisan tinker --execute="App\Models\User::where('email','<email>')->update(['role'=>'admin'])"`
- nginx: chép `deploy/nginx-kairo.conf` sang `/etc/nginx/sites-available/kairo`, sửa `server_name`, `ln -s` sang `sites-enabled`, `sudo nginx -t && sudo systemctl reload nginx`.
- HTTPS: `sudo certbot --nginx -d <ten-mien-app>` (tự gia hạn).

## 4. Cron (bắt buộc: nhắc hạn, email buổi sáng, đồng bộ `.ics` theo tần suất từng nguồn, dọn Trash)

`sudo crontab -u www-data -e`, thêm:

```
* * * * * cd /var/www/kairo && php artisan schedule:run >> /dev/null 2>&1
30 3 * * * mysqldump --single-transaction kairo | gzip > /var/backups/kairo/kairo-$(date +\%a).sql.gz
```

Dòng thứ hai là bản sao lưu CSDL mỗi đêm, giữ 7 bản xoay theo thứ trong tuần. Cần `sudo mkdir -p /var/backups/kairo && sudo chown www-data /var/backups/kairo`, và tài khoản `kairo` đọc được qua `/var/www/.my.cnf` (`[client]`, `user=kairo`, `password=...`; `chmod 600`, chủ là `www-data`; nằm ngoài `public/` nên nginx không phục vụ). Nên tải bản sao lưu về máy mình định kỳ.

## 4b. Queue worker (bắt buộc: email lời mời, email "hết bị chặn")

Thư phát sinh trong request đi qua bảng `jobs` (`QUEUE_CONNECTION=database`), chỉ vào hàng đợi khi transaction commit. Thư của cron `notifications:send` và nút gửi thư thử vẫn gửi ngay. Tạo `/etc/systemd/system/kairo-queue.service`:

```
[Unit]
Description=Kairo queue worker
After=network.target mysql.service

[Service]
User=www-data
WorkingDirectory=/var/www/kairo
ExecStart=/usr/bin/php artisan queue:work --tries=3 --backoff=60 --max-time=3600
Restart=always

[Install]
WantedBy=multi-user.target
```

Bật: `sudo systemctl daemon-reload && sudo systemctl enable --now kairo-queue`; xem: `systemctl status kairo-queue`, `journalctl -u kairo-queue -f`. `--max-time=3600` cho worker thoát mỗi giờ để systemd bật lại (giải phóng bộ nhớ); `deploy.sh` chạy `queue:restart` để worker nạp code mới.

Thư gửi lỗi 3 lần (cách nhau 60 giây) vào bảng `failed_jobs`: xem bằng `php artisan queue:failed`, gửi lại bằng `php artisan queue:retry all`, bỏ bằng `php artisan queue:flush`.

## 5. Mailgun

1. Thêm domain gửi (ví dụ `mg.<ten-mien>`), khai báo các bản ghi SPF, DKIM theo hướng dẫn của Mailgun trong DNS; lấy SMTP credentials điền `MAIL_*`.
2. Nhận thư: bản ghi MX của `inbox.<ten-mien>` trỏ về Mailgun (theo hướng dẫn Receiving). Tạo Route: `match_recipient(".*@inbox.<ten-mien>")` → `forward("https://<ten-mien-app>/webhooks/inbound-email")`.
3. Lấy **HTTP webhook signing key** điền `MAILGUN_WEBHOOK_SIGNING_KEY`, `INBOUND_EMAIL_DOMAIN=inbox.<ten-mien>`; chạy `php artisan optimize` lại (config đã cache).

## 6. Kiểm tra (điều kiện xong giai đoạn 5)

- [ ] `https://<ten-mien-app>/up` trả 200; trang lạ trả trang 404 của Kairo, không lộ stack trace (`APP_DEBUG=false`).
- [ ] Đăng ký, đăng nhập, mời thành viên: email mời tới hộp thư thật.
- [ ] Gửi thư tới địa chỉ Inbox (Settings > Inbox address) thì sau vài giây việc hiện trong My tasks; thử thêm địa chỉ dự án có dấu `+`.
- [ ] Có email nhắc hạn và email "Your day" trong giờ làm việc (cron đang chạy: `php artisan schedule:list`).
- [ ] Thêm link `.ics` của Moodle loại Course thì sự kiện thành việc ở My tasks; sau 5 phút đồng bộ lại không trùng.
- [ ] Dán link xuất lịch vào Google Calendar (Thêm lịch > Từ URL): Google tải được.
- [ ] Khóa một tài khoản trong Admin: người đó bị đăng xuất ngay.
- [ ] Chạy `deploy/deploy.sh` lần hai: trong lúc chạy thấy trang 503 "Kairo is updating", xong thì vào lại bình thường.

## 7. Cập nhật về sau

Mỗi đợt cải tiến (giai đoạn 6): commit, push `main`, rồi trên máy chủ chạy `sudo -u www-data bash /var/www/kairo/deploy/deploy.sh`. Sửa `.env` thì chạy `php artisan optimize` lại.
