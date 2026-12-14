# Triển khai và vận hành bản online

Cập nhật: 2026-12-05 · Trạng thái: **đang chạy tại `https://kairo-mail.tech`** (Azure for Students, Nhật Bản), Email-to-Task chạy qua Mailgun.

File đi kèm trong `deploy/`: `env.production.example` (mẫu `.env` thật), `deploy.sh` (cập nhật bản online), `nginx-kairo.conf` (cấu hình nginx).

Mật khẩu và khóa bí mật **không ghi ở đây**: chỗ nào cần thì ghi `<...>` kèm nơi lấy. Giá trị thật chỉ nằm trong `/var/www/kairo/.env` trên máy chủ.

## 1. Đường dẫn quản trị

| Dịch vụ | Để làm gì | Đường dẫn |
|---|---|---|
| Kairo | Trang người dùng; `/up` trả 200 khi Laravel chạy | https://kairo-mail.tech · https://kairo-mail.tech/up |
| Azure Portal | Máy ảo, IP, tường lửa (NSG), theo dõi tài nguyên | https://portal.azure.com (Virtual machines) |
| Name.com | DNS của `kairo-mail.tech` (tên miền từ GitHub Student Pack) | https://www.name.com/account/domain/details/kairo-mail.tech/dns |
| Mailgun | Gửi thư (domain `mg.kairo-mail.tech`), nhận thư (Routes), khóa ký webhook | https://app.mailgun.com (Sending › Domains; Receiving › Routes; Settings › API Security) |
| GitHub | Mã nguồn `JohnnyPhan1712/kairo-solo` (nhánh `main`), Deploy key chỉ đọc của máy chủ | https://github.com/JohnnyPhan1712/kairo-solo · Settings › Deploy keys |

## 2. Máy chủ

| Thành phần | Cấu hình |
|---|---|
| Máy ảo | Azure for Students (100 USD credit), VM `kairo-sg` (nhóm `kairo-sg-rg`), 28 GB SSD, Ubuntu 24.04 LTS, Nhật Bản (`Japan East` — chuyển từ Hồng Kông ngày 2026-12-05 để gọi thẳng Gemini API không bị chặn vùng) |
| Mạng | IP `52.246.177.3`; NSG mở 22 (SSH), 80 (HTTP, cấp chứng chỉ), 443 (HTTPS); UFW mở OpenSSH và Nginx Full |
| Phần mềm | nginx, PHP 8.4-FPM (PPA `ondrej/php`, có sẵn `sodium`), Composer 2, MySQL 8.0, Node 22 |
| Thư mục | `/var/www/kairo`, chủ là `www-data:www-data` (`/var/www` là home của `www-data`) |
| SSH | `ssh -i ~/.ssh/kairo-sg_key.pem azureuser@52.246.177.3` (khóa SSH riêng ở `~/.ssh/kairo-sg_key.pem`) |

Luồng request: trình duyệt → DNS Name.com → NSG Azure → UFW → nginx (HTTPS, tệp tĩnh, chặn `.env`, `.git`) → PHP-FPM qua `/run/php/php8.4-fpm.sock` → Laravel → MySQL.

## 3. DNS (Name.com)

| Loại | Host | Giá trị | Ưu tiên | Để làm gì |
|---|---|---|---|---|
| A | `@` | `52.246.177.3` | | `kairo-mail.tech` về máy chủ |
| CNAME | `www` | `kairo-mail.tech` | | `www.kairo-mail.tech` về `kairo-mail.tech` |
| MX | `inbox` | `mxa.mailgun.org` | 10 | Thư gửi tới `@inbox.kairo-mail.tech` vào Mailgun (Email-to-Task) |
| MX | `inbox` | `mxb.mailgun.org` | 10 | Như trên, máy dự phòng |
| TXT | `mg` | `v=spf1 include:mailgun.org ~all` | | SPF cho thư gửi đi từ `mg.kairo-mail.tech` |
| TXT | `k1._domainkey.mg` | `<khóa DKIM>` | | DKIM, thư không vào Spam. Lấy ở Mailgun › Sending › Domains › `mg.kairo-mail.tech` › DNS records |
| CNAME | `email.mg` | `mailgun.org` | | Theo dõi lượt mở, bấm link của Mailgun |

## 4. Mailgun

- **Gửi (SMTP):** domain `mg.kairo-mail.tech`, máy `smtp.mailgun.org` cổng 587 (TLS), tài khoản `postmaster@mg.kairo-mail.tech`, mật khẩu `<lấy hoặc đặt lại ở Mailgun › Sending › Domain settings › SMTP credentials>`, thư đi từ `no-reply@kairo-mail.tech`.
- **Nhận (Email-to-Task):** Receiving › Routes có route `match_recipient(".*@inbox.kairo-mail.tech")`, hành động Forward tới `https://kairo-mail.tech/webhooks/inbound-email/mime` (từ 2026-11-29; URL kết thúc bằng `mime` thì Mailgun gửi thư gốc `body-mime` để Kairo tự kiểm DKIM; Destination chỉ một URL, nhiều URL thì tách bằng dấu phẩy, không xuống dòng). URL cũ `/webhooks/inbound-email` vẫn nhận nhưng không nhận ra người gửi cho `x@`.
- **Khóa ký webhook:** Settings › API Security › HTTP webhook signing key, điền vào `MAILGUN_WEBHOOK_SIGNING_KEY`. Webhook kiểm chữ ký, timestamp và token dùng một lần (`InboundEmailController`).
- Địa chỉ người dùng: `{token}@inbox.kairo-mail.tech` (My tasks, cho quy tắc tự chuyển tiếp của Gmail). Từ 2026-11-29 (deploy `9d9f891`): thêm địa chỉ chung `x@inbox.kairo-mail.tech` (My tasks) và `x+p{id}@…` (dự án), nhận người qua chữ ký DKIM Kairo tự kiểm. Giới hạn kích thước (thư gốc tới 25 MB nằm trong một trường POST; tệp tải lên tới 100 MB): PHP-FPM `/etc/php/8.4/fpm/conf.d/99-kairo-inbound.ini` (hoặc `/etc/php/8.4/fpm/php.ini`) đặt `upload_max_filesize = 100M`, `post_max_size = 110M`; nginx `client_max_body_size 110M` (trước 2026-11-29 bản online đặt 25M, khác file mẫu). Địa chỉ `{token}+p{id}@…` **ngừng nhận** (bỏ im lặng). Người dùng không tự sửa email ở Profile nữa; thư gửi `x@` phải để địa chỉ ở To hoặc Cc (không Bcc). Lần deploy đó cần `php artisan migrate` (bảng `user_emails`, cột `inbound_emails.recipient`, đánh dấu email mọi tài khoản hiện có là đã xác nhận) và `INBOUND_EMAIL_SHARED=x` (mặc định `x`, không đặt cũng được).

## 5. MySQL

MySQL 8.0 tại `127.0.0.1:3306`, CSDL `kairo` (`utf8mb4_unicode_ci`), tài khoản `kairo`, mật khẩu `<trong .env trên máy chủ>`.

Tạo lần đầu: `sudo mysql` rồi gõ ở dấu nhắc `mysql>` (tránh Bash hiểu `!` trong mật khẩu): `CREATE DATABASE kairo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER 'kairo'@'localhost' IDENTIFIED BY '<mat-khau>'; GRANT ALL ON kairo.* TO 'kairo'@'localhost';`

## 6. File `.env` (`/var/www/kairo/.env`)

Chép từ `deploy/env.production.example` (đã điền sẵn tên miền), chủ `www-data`, `chmod 600`. Những chỗ phải tự điền:

| Biến | Lấy ở đâu |
|---|---|
| `APP_KEY` | `sudo -u www-data php artisan key:generate` (chỉ lần đầu; đổi khóa là mất phiên và dữ liệu mã hóa như link `.ics`) |
| `DB_PASSWORD` | Mật khẩu tài khoản MySQL `kairo` (mục 5) |
| `MAIL_PASSWORD` | Mật khẩu SMTP Mailgun (mục 4) |
| `MAILGUN_WEBHOOK_SIGNING_KEY` | HTTP webhook signing key (mục 4) |

Các giá trị cố định: `APP_URL=https://kairo-mail.tech`, `APP_DEBUG=false`, `REGISTRATION=false` (chỉ Admin tạo tài khoản), `SESSION_SECURE_COOKIE=true`, `QUEUE_CONNECTION=database` (cần queue worker, mục 9), `INBOUND_EMAIL_DOMAIN=inbox.kairo-mail.tech`. Sửa `.env` xong thì `sudo -u www-data php artisan optimize` (config đã cache).

## 7. Nginx và HTTPS

- Chép `deploy/nginx-kairo.conf` sang `/etc/nginx/sites-available/kairo` (đã đặt `server_name kairo-mail.tech www.kairo-mail.tech`, socket `php8.4-fpm.sock`, `client_max_body_size 110M`, header bảo mật, CSP chỉ báo), `ln -s` sang `sites-enabled`, rồi `sudo nginx -t && sudo systemctl reload nginx`.
- Chứng chỉ Let's Encrypt (certbot tự thêm khối 443 và chuyển hướng 80, tự gia hạn):
  `sudo certbot --nginx -d kairo-mail.tech -d www.kairo-mail.tech --non-interactive --agree-tos -m <email-cua-ban>`
- PHP (`/etc/php/8.4/fpm/php.ini`): `upload_max_filesize = 100M`, `post_max_size = 110M` (tệp tới 100 MB, webhook Mailgun kèm tệp), rồi `sudo systemctl restart php8.4-fpm`.

## 8. Cron (`sudo crontab -u www-data -e`)

```
* * * * * cd /var/www/kairo && php artisan schedule:run >> /dev/null 2>&1
30 3 * * * mysqldump --single-transaction --no-tablespaces kairo | gzip > /var/backups/kairo/kairo-$(date +\%a).sql.gz
```

- Dòng 1: nhắc hạn, email "Your day", email gom, đồng bộ `.ics` theo tần suất từng nguồn, dọn Trash.
- Dòng 2: sao lưu CSDL 03:30 UTC (10:30 giờ Việt Nam) mỗi ngày, giữ 7 bản xoay theo thứ (`--no-tablespaces`: tài khoản `kairo` không có quyền PROCESS). Cần thư mục và `/var/www/.my.cnf` lấy mật khẩu từ `.env` (sửa 2026-12-01: trước đó thiếu cả hai nên cron chưa tạo bản nào):
  ```bash
  sudo install -d -o www-data -g www-data -m 700 /var/backups/kairo
  sudo -H -u www-data bash -c 'umask 077; cd /var/www/kairo; v(){ grep "^$1=" .env | cut -d= -f2- | sed "s/^\"//; s/\"$//"; }; printf "[client]\nuser=%s\npassword=\"%s\"\n" "$(v DB_USERNAME)" "$(v DB_PASSWORD)" > /var/www/.my.cnf'
  ```
  Thử: `sudo -H -u www-data bash -c 'mysqldump --single-transaction --no-tablespaces kairo | gzip > /var/backups/kairo/kairo-thu.sql.gz' && sudo zcat /var/backups/kairo/kairo-thu.sql.gz | tail -1` phải ra `-- Dump completed`. Nên tải bản sao lưu về máy định kỳ.

## 9. Queue worker (email lời mời, email "hết bị chặn")

Thư phát sinh trong request đi qua bảng `jobs`, chỉ vào hàng đợi khi transaction commit; thư của cron và thư thử gửi ngay. Tạo `/etc/systemd/system/kairo-queue.service`:

```
[Unit]
Description=Kairo queue worker
After=network.target mysql.service
StartLimitIntervalSec=0

[Service]
User=www-data
WorkingDirectory=/var/www/kairo
ExecStart=/usr/bin/php artisan queue:work --tries=3 --backoff=60 --max-time=3600
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

Bật: `sudo systemctl daemon-reload && sudo systemctl enable --now kairo-queue`. Thư lỗi 3 lần vào `failed_jobs`: xem `php artisan queue:failed`, gửi lại `queue:retry all`, bỏ `queue:flush`. Nếu `.env` đang để `QUEUE_CONNECTION=sync` thì thư gửi ngay trong request (vẫn chạy, chỉ chậm khi mời nhiều người); đổi sang `database` thì phải bật worker này.

## 10. Cài lần đầu (máy mới)

```bash
sudo add-apt-repository -y ppa:ondrej/php     # composer.lock cần PHP >= 8.4.1
sudo apt update && sudo apt install -y nginx mysql-server git unzip certbot python3-certbot-nginx \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-bcmath php8.4-intl php8.4-gd
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install -y nodejs   # Vite 7 cần Node >= 20.19
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable
```

Repo private: tạo khóa SSH cho `www-data` (`sudo -u www-data ssh-keygen -t ed25519`), thêm vào GitHub Deploy keys (chỉ đọc), rồi `sudo -u www-data ssh-keyscan -t ed25519 github.com | sudo -u www-data tee -a /var/www/.ssh/known_hosts`.

```bash
sudo mkdir -p /var/www/kairo && sudo chown www-data:www-data /var/www /var/www/kairo
sudo -u www-data git clone git@github.com:JohnnyPhan1712/kairo-solo.git /var/www/kairo
cd /var/www/kairo
sudo -u www-data cp deploy/env.production.example .env   # điền các chỗ <...> (mục 6)
sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data php artisan key:generate
sudo -u www-data bash deploy/deploy.sh                     # migrate, build, cache
```

Sau đó làm mục 7, 8, 9. **Không chạy `--seed`** (seeder tạo 4 tài khoản demo mật khẩu công khai). Tài khoản đầu tiên: bật tạm `REGISTRATION=true`, đăng ký, nâng thành admin (mục 12), tắt lại; các tài khoản sau tạo ở Admin › Users.

## 11. Cập nhật code

Commit, push `main`, rồi trên máy chủ:

```bash
cd /var/www/kairo && sudo -u www-data bash deploy/deploy.sh
```

`deploy.sh` lần lượt: `artisan down` (trang 503 "Kairo is updating"), `git pull --ff-only`, `composer install --no-dev`, `npm ci && npm run build`, `migrate --force`, `optimize:clear && optimize`, `queue:restart`; `artisan up` chạy qua `trap EXIT` nên trang mở lại cả khi một bước lỗi.

Sau khi cập nhật nên thử: `/up` trả 200; đăng nhập; gửi một thư tới địa chỉ Inbox thì việc hiện trong My tasks sau vài giây; `php artisan schedule:list` có lịch.

## 12. Lệnh vận hành

- Nâng admin: `cd /var/www/kairo && sudo -u www-data php artisan tinker --execute="App\Models\User::where('email','<email>')->update(['role'=>'admin'])"`
- Mở khóa tài khoản: `... --execute="App\Models\User::where('email','<email>')->update(['is_locked'=>false])"`
- Log: `tail -n 50 -f /var/www/kairo/storage/logs/laravel-$(date +%F).log` (`LOG_CHANNEL=daily`), `sudo tail -n 50 -f /var/log/nginx/error.log`, `journalctl -u kairo-queue -f`.
- Dịch vụ: `sudo systemctl status nginx php8.4-fpm mysql kairo-queue` (`restart` để khởi động lại).
- Cron: `sudo crontab -u www-data -l`; `cd /var/www/kairo && sudo -u www-data php artisan schedule:list`.

## 13. MCP (Claude kết nối Kairo, 2026-11-26)

Địa chỉ cho Claude: `https://kairo-mail.tech/mcp` (OAuth, Claude tự đăng ký; chỉ nhận chuyển về `claude.ai`, `claude.com`, `localhost` theo `config/mcp.php`).

Lần deploy đầu có MCP (sau `deploy.sh`, vì cần gói và migration Passport):

```bash
php -m | grep -i sodium                                     # Passport cần ext-sodium; thiếu thì: sudo apt install php8.4-sodium && sudo systemctl restart php8.4-fpm
cd /var/www/kairo && sudo -u www-data php artisan passport:keys   # tạo storage/oauth-*.key, KHÔNG đưa vào git
sudo chmod 600 /var/www/kairo/storage/oauth-*.key
curl -s https://kairo-mail.tech/.well-known/oauth-authorization-server   # phải ra JSON có registration_endpoint
```

- **Không chạy lại `passport:keys --force`**: khóa mới làm mọi kết nối của mọi người mất hiệu lực, ai cũng phải Cho phép lại.
- Lộ khóa (`storage/oauth-private.key`): chạy `passport:keys --force` (mọi kết nối mất, người dùng kết nối lại). Một người nghi lộ chìa khóa: tự bấm Disconnect ở Settings › Apps.
- Tool trả JSON thường (không stream) nên không cần tắt buffering của nginx cho `/mcp`; nginx đã cho qua `/.well-known/`.
- Thêm vào claude.ai: Settings › Connectors › Add custom connector, URL như trên, rồi đăng nhập Kairo và bấm Allow (gói Free được 1 custom connector). Claude Code: `claude mcp add --transport http kairo https://kairo-mail.tech/mcp`, rồi `/mcp` để đăng nhập.

## 14. Meeting (biên bản cuộc họp bằng AI, 2026-11-26)

- **`.env`:** `GEMINI_API_KEY` (Google AI Studio, dự án Google Cloud **không bật billing** thì là gói miễn phí; dữ liệu gói miễn phí được Google dùng cải thiện sản phẩm), `GEMINI_MODEL` (không đặt thì `gemini-3.5-flash,gemini-flash-latest,gemini-3.8-flash`: model quá tải thì sang model sau), `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` (OAuth client loại Web application), `DB_QUEUE_RETRY_AFTER=960` (mặc định trong `config/queue.php` cũng là 960; phải lớn hơn `ProcessMeeting::$timeout` 900 giây, không thì job chép lời dài bị chạy hai lần). Sửa xong `sudo -u www-data php artisan optimize`.
- **Google Cloud:** bật Google Meet REST API; màn đồng ý External, trạng thái Testing (tối đa 100 test user, phải thêm email từng người dùng thử; quyền đã cấp có thể hết sau 7 ngày, khi đó Kairo báo "Reconnect"); scope `https://www.googleapis.com/auth/meetings.space.readonly`; redirect URI `https://kairo-mail.tech/google/callback` (máy dev: `http://127.0.0.1:8001/google/callback`, đúng `APP_URL`).
- **Queue worker (mục 9) bắt buộc:** biên bản, chép lời ghi âm chạy qua hàng đợi (`ProcessMeeting`). Không có worker thì meeting kẹt ở "Writing minutes…", lệnh `meetings:close-stale` đánh lỗi sau 30 phút.
- **Cron (mục 8) đã đủ:** `schedule:run` chạy `meet:import` (mỗi 10 phút lấy bản chép lời Meet mới), `meetings:sync-planned` (mỗi 15 phút đồng bộ cuộc họp Kairo lên lịch theo Google Calendar, BR11.11) và `meetings:close-stale` (mỗi 5 phút: bản ghi bỏ dở 30 phút thì tự kết thúc, meeting kẹt thành lỗi, âm thanh bản ghi lỗi quá 7 ngày thì xóa). Kiểm: `php artisan schedule:list`.
- **Ổ đĩa:** âm thanh tự ghi nằm ở `storage/app/private/meetings/{id}/` (tối đa 64 MB mỗi bản ghi, thường khoảng 15 MB/giờ), xóa khi chép lời xong. Đoạn gửi lên 30 giây/lần, tối đa 1 MB, nằm dưới `upload_max_filesize` sẵn có.
- **Ghi âm cần HTTPS** (trình duyệt chỉ cho `getDisplayMedia` trên trang an toàn hoặc localhost) và Chrome/Edge trên máy tính.
## 15. Google Calendar hai chiều (2026-11-27)

- **Google Cloud (cùng OAuth client của mục 14):** bật **Google Calendar API**; màn đồng ý thêm 3 scope `https://www.googleapis.com/auth/calendar.calendarlist.readonly`, `.../calendar.events.readonly`, `.../calendar.events.owned` (đều là quyền nhạy cảm: chế độ Testing vẫn dùng được với Test users, màn xin quyền có cảnh báo chưa xác minh). Không cần biến `.env` mới.
- **Migration:** `2026_11_27_000100` (`google_connections.scopes`, `push_calendar`; `calendar_sources.google_calendar_id`, `url` cho phép null), `2026_11_27_000200` (bỏ `users.calendar_token`: link `/calendar/{token}.ics` cũ trả 404). Chạy bằng `migrate --force` trong `deploy.sh`.
- **Queue worker (mục 9) bắt buộc:** ghi Due lên lịch chính chạy qua job `PushGoogleCalendar` (trễ 30 giây). Cron (mục 8) chạy thêm `calendar:push` mỗi giờ (đối soát phòng job lỡ) và `calendars:sync` như cũ (nguồn Google đọc qua API).
- **Người dùng sau deploy:** Settings › Apps › Allow the rest (cấp quyền lịch), Settings › Integrations › menu ⋯ của lịch Google cũ › Sync through Google, Settings › Apps › Show my due dates in Google Calendar › Turn on; gỡ đăng ký link `.ics` cũ của Kairo trong Google Calendar.

## 16. Gắn tệp Google Drive (2026-11-29)
- **Google Cloud (cùng project, OAuth client của mục 14):** bật **Google Drive API** và **Google Picker API**; màn đồng ý thêm scope `https://www.googleapis.com/auth/drive.file` (không nhạy cảm, không cần xác minh); tạo **API key** (Credentials › Create credentials › API key), giới hạn *Websites* `https://kairo-mail.tech/*` (máy dev thêm `http://127.0.0.1:8001/*`, `http://localhost:8001/*`) và *API restrictions* chỉ Google Picker API; **số project** ở IAM & Admin › Settings › Project number.
- **`.env`:** `GOOGLE_API_KEY=<API key>`, `GOOGLE_APP_ID=<số project>`; sửa xong `sudo -u www-data php artisan optimize`. Thiếu key thì bấm Google Drive báo "Google Drive is not set up on this server".
- App Google đang ở chế độ Testing: chỉ Test users dùng được (như mục 14). Người dùng không cần làm gì trước: lần đầu bấm Google Drive, Kairo tự xin thêm quyền Drive.
