# Hướng dẫn & Kiến thức triển khai thực tế (DevOps Kairo trên Azure)

> Cập nhật: 2026-11-09 · Trạng thái: **Đã triển khai thành công 100% bản online có HTTPS tại `https://20.24.213.130.sslip.io`**.
> Tài liệu này tổng hợp toàn bộ kiến thức nền tảng, kiến trúc hệ thống, quy trình thao tác và các bài học xử lý sự cố thực tế từ phiên triển khai máy ảo Microsoft Azure.

---

## 1. Bức tranh tổng quan: Web chạy trên Internet như thế nào?

Khi người dùng gõ `https://20.24.213.130.sslip.io` trên trình duyệt điện thoại hoặc máy tính, luồng dữ liệu đi qua các tầng sau:

```
[Trình duyệt người dùng]
        │
        ▼ (1. Phân giải tên miền qua DNS)
[sslip.io DNS Server]  ──> Trả về IP: 20.24.213.130
        │
        ▼ (2. Kết nối mạng qua Internet)
[Tường lửa Azure (NSG)] ──> Cho phép cổng 80 (HTTP), 443 (HTTPS), 22 (SSH)
        │
        ▼
[Tường lửa nội bộ Ubuntu (UFW)] ──> Kiểm tra và chuyển tiếp traffic
        │
        ▼
[Nginx Web Server] ──> Quản lý chứng chỉ SSL (HTTPS Let's Encrypt)
        │             ├── Phục vụ file tĩnh trực tiếp (ảnh, file build CSS/JS)
        │             └── Gặp yêu cầu PHP -> chuyển qua FastCGI
        ▼
[PHP 8.4-FPM] (Giao tiếp qua unix socket /run/php/php8.4-fpm.sock)
        │
        ▼
[Ứng dụng Laravel (Kairo)] ──> Xử lý logic, Route, Blade view
        │
        ▼
[MySQL Database] ──> Đọc/Ghi dữ liệu (Database: kairo, User: kairo)
```

### Giải thích các thành phần kỹ thuật:
1. **VPS (Virtual Private Server - Máy ảo):** Một chiếc máy tính chạy hệ điều hành Linux Ubuntu 24.04 đặt ở trung tâm dữ liệu Microsoft Azure (vùng East Asia - Hồng Kông), hoạt động 24/7 có địa chỉ IP công khai (`20.24.213.130`).
2. **sslip.io (Magic DNS Service):** Dịch vụ phân giải tên miền miễn phí. Bất kỳ tên miền nào có dạng `<IP>.sslip.io` (ví dụ `20.24.213.130.sslip.io`) đều tự động trỏ thẳng về đúng IP đó mà không cần bỏ tiền mua tên miền riêng.
3. **Nginx:** Phần mềm máy chủ web tốc độ cao đóng vai trò **Reverse Proxy**. Nginx đón người dùng đầu tiên, giải mã mã hóa HTTPS, chặn các file nhạy cảm (`.env`, `.git`) và chuyển các yêu cầu động cho PHP xử lý.
4. **PHP-FPM (FastCGI Process Manager):** Tiến trình chạy nền quản lý các worker PHP để thông dịch mã nguồn Laravel. Nginx và PHP-FPM nói chuyện với nhau thông qua file socket nội bộ `/run/php/php8.4-fpm.sock`.
5. **Certbot (Let's Encrypt):** Công cụ tự động xin và cài đặt chứng chỉ số SSL/TLS hoàn toàn miễn phí theo giao thức ACME, tự động gia hạn trước khi hết hạn 90 ngày.
6. **Cron Job:** Bộ lập lịch của hệ điều hành Linux, mỗi phút gọi `php artisan schedule:run` một lần để Laravel tự động chạy các tác vụ ngầm (nhắc việc, đồng bộ lịch `.ics`, dọn thùng rác).

---

## 2. Thông số hạ tầng đã triển khai

| Thành phần | Chi tiết cấu hình | Ghi chú vận hành |
|---|---|---|
| **Nền tảng Cloud** | Microsoft Azure for Students | Tài trợ **$100 credit** (12 tháng) qua GitHub Student Pack, không cần thẻ Visa |
| **Máy ảo (VM Size)** | `Standard_B2als_v2` (AMD EPYC) | 2 vCPU, **4 GB RAM**, 28 GB SSD; đủ RAM build Vite không bao giờ tràn bộ nhớ |
| **Hệ điều hành** | Ubuntu 24.04.5 LTS (x64) | Bản Linux máy chủ chuẩn doanh nghiệp |
| **Vị trí (Region)** | East Asia (Hồng Kông) | Độ trễ mạng về Việt Nam cực thấp (~25ms – 35ms) |
| **IP công khai** | `20.24.213.130` | Mở các cổng: `22` (SSH), `80` (HTTP), `443` (HTTPS) |
| **Tên miền & HTTPS** | `https://20.24.213.130.sslip.io` | Chứng chỉ SSL Let's Encrypt hợp lệ, tự động chuyển hướng HTTP -> HTTPS |
| **PHP & Composer** | PHP 8.4.27 + Composer 2.11.1 | PPA `ondrej/php`, upload max 25M phục vụ đính kèm tệp |
| **Cơ sở dữ liệu** | MySQL 8.0.46 | Database: `kairo`, User: `kairo` |
| **Node.js** | Node v22.23.4 | Nguồn NodeSource, phục vụ build giao diện Vite 7 |
| **Thư mục ứng dụng** | `/var/www/kairo` | Toàn quyền sở hữu bởi user hệ thống `www-data` |

---

## 3. Các sự cố thực tế đã gặp và bài học kinh nghiệm (Troubleshooting)

Trong quá trình triển khai, đã xuất hiện 4 tình huống lỗi kỹ thuật điển hình. Đây là kinh nghiệm DevOps rất giá trị:

### Sự cố 1: Lỗi `-bash: !': event not found` khi đổi mật khẩu MySQL
- **Hiện tượng:** Khi chạy `sudo mysql -e "ALTER USER ... IDENTIFIED BY 'KairoDb@2026!'; ..."` trên terminal thì bị văng lỗi.
- **Nguyên nhân:** Trong trình thông dịch Bash của Linux, ký tự dấu chấm than `!` nằm trong dấu ngoặc kép `"` là ký tự đặc biệt dùng để kích hoạt tính năng **History Expansion** (truy xuất lệnh cũ). Bash tưởng ta muốn gọi lại lệnh nào đó bắt đầu bằng dấu `!`.
- **Cách khắc phục:**
  - Không nhúng câu lệnh SQL chứa ký tự `!` vào tham số dòng lệnh ngoài Bash.
  - Gõ `sudo mysql` để vào môi trường dòng lệnh tương tác riêng của MySQL (`mysql>`), sau đó dán câu lệnh SQL vào thì dấu `!` được hiểu hoàn toàn là ký tự chữ bình thường.

### Sự cố 2: OpenSSH hỏi lặp đi lặp lại `Are you sure you want to continue connecting (yes/no)?`
- **Hiện tượng:** Khi máy chủ kết nối tới GitHub bằng `sudo -u www-data ssh -T git@github.com`, terminal liên tục hỏi xác nhận vân tay (fingerprint) dù đã gõ `yes`.
- **Nguyên nhân:** Cơ chế bảo mật SSH yêu cầu người dùng phải xác thực định danh máy chủ lần đầu tiên (Host Key Verification). Khi dùng SSH qua terminal ảo với quyền `sudo -u www-data`, ký tự xuống dòng (`\n`) bị kẹt khiến tiến trình SSH không nhận được xác nhận hợp lệ.
- **Cách khắc phục:**
  - Dùng lệnh `ssh-keyscan` để chủ động truy vấn và quét khóa công khai của GitHub:
    ```bash
    sudo -u www-data ssh-keyscan -t ed25519 github.com | sudo -u www-data tee -a /var/www/.ssh/known_hosts
    ```
  - Khi GitHub đã nằm trong file danh bạ tin cậy `known_hosts`, máy chủ sẽ không bao giờ hỏi lại xác nhận vân tay nữa.

### Sự cố 3: Xung đột phiên bản PHP (`composer.lock` yêu cầu PHP >= 8.4.1)
- **Hiện tượng:** Khi chạy `composer install`, Composer dừng lại và báo lỗi hàng loạt gói Symfony v8.1.x (`symfony/clock`, `symfony/console`, `symfony/http-foundation`...) yêu cầu PHP tối thiểu `8.4.1`, trong khi Ubuntu 24.04 mặc định chỉ có sẵn PHP `8.3.6`.
- **Nguyên nhân:** Ở máy dev cục bộ (local Windows), môi trường lập trình đang chạy PHP 8.4.25 nên file khóa `composer.lock` đã chốt các phiên bản thư viện hiện đại nhất của hệ sinh thái Laravel 11/Symfony 8.
- **Cách khắc phục:**
  - Thêm kho lưu trữ PPA chính thức của PHP cho Ubuntu (`ppa:ondrej/php`).
  - Cài đặt gói `php8.4-fpm` cùng đầy đủ các extension (mbstring, mysql, xml, curl, zip, gd, intl, bcmath).
  - Cập nhật cấu hình Nginx trỏ vào file socket tương ứng: `/run/php/php8.4-fpm.sock`.

### Sự cố 4: Certbot hủy đăng ký khi ấn nhầm phím điều khoản
- **Hiện tượng:** Khi chạy lệnh cấp chứng chỉ HTTPS tương tác, do có nhiều câu hỏi xác nhận điều khoản dịch vụ (Terms of Service) và chia sẻ email, người dùng dễ ấn nhầm chữ `n` (No) khiến Certbot dừng lại.
- **Cách khắc phục:** Dùng lệnh tự động hóa không tương tác (Non-interactive mode) với cờ xác nhận có sẵn:
  ```bash
  sudo certbot --nginx -d 20.24.213.130.sslip.io --non-interactive --agree-tos -m <email>
  ```
  Certbot tự động hoàn tất từ xin chứng chỉ, ghi file cấu hình Nginx đến nạp lại dịch vụ trong 3 giây.

---

## 4. Quy trình Cập nhật Code mới lên Web (CI/CD Thủ công)

Sau này, bất cứ khi nào bạn chỉnh sửa tính năng, fix bug hoặc thay đổi giao diện ở máy tính cá nhân, quy trình đưa lên web online chỉ gồm **2 bước cực kỳ nhanh gọn**:

### Bước 1: Tại máy tính của bạn (Local Windows)
Mở PowerShell tại thư mục dự án:
```powershell
# 1. Kiểm tra trạng thái các file đã sửa
git status

# 2. Lưu thay đổi thành commit
git add .
git commit -m "feat: mo ta ngan gon noi dung ban vua sua"

# 3. Đẩy lên nhánh main của GitHub
git push origin main
```

### Bước 2: Tại máy ảo (VPS Azure)
Mở cửa sổ PowerShell kết nối SSH vào máy ảo (`ssh azureuser@20.24.213.130`), đứng tại thư mục `/var/www/kairo` và chạy **đúng 1 lệnh duy nhất**:
```bash
sudo -u www-data bash deploy/deploy.sh
```

### Điều gì diễn ra bên trong script `deploy.sh`?
Script đã được tối ưu sẵn theo chuẩn quy trình triển khai Laravel production:
1. `php artisan down --retry=15`: Bật trang bảo trì tạm thời (mã lỗi HTTP 503 với giao diện "Kairo is updating"). Người dùng truy cập lúc này sẽ không thấy lỗi vỡ giao diện hay lỗi dở dang.
2. `git pull --ff-only`: Kéo mã nguồn mới nhất từ nhánh `main` GitHub về.
3. `composer install --no-dev --optimize-autoloader`: Cập nhật các package backend mới (nếu có) và sinh class map tối ưu.
4. `npm ci && npm run build`: Dùng Node 22 biên dịch lại toàn bộ CSS (Tailwind) và Javascript (Vite 7) nén nhỏ đưa vào thư mục `public/build/`.
5. `php artisan migrate --force`: Tự động chạy các file migration CSDL mới mà không cần xác nhận thủ công.
6. `php artisan optimize:clear && php artisan optimize`: Xóa cache cũ và tạo lại bộ cache siêu tốc cho Route, Config, View Blade và Event.
7. `php artisan up` (bẫy lệnh `trap EXIT`): Tự động mở lại trang web ngay cả khi các bước trên có gặp sự cố nhỏ.

---

## 5. Sổ tay lệnh vận hành máy chủ (Cheat Sheet)

Dưới đây là các câu lệnh hữu ích khi bạn cần kiểm tra tình trạng máy chủ:

### 1. Đăng nhập vào máy chủ từ xa
```powershell
ssh azureuser@20.24.213.130
```

### 2. Xem log ứng dụng khi có lỗi
- Xem log lỗi của Laravel:
  ```bash
  tail -n 50 -f /var/www/kairo/storage/logs/laravel.log
  ```
- Xem log lỗi của Nginx:
  ```bash
  sudo tail -n 50 -f /var/log/nginx/error.log
  ```

### 3. Kiểm tra trạng thái các dịch vụ nền
```bash
# Kiểm tra Web server Nginx
sudo systemctl status nginx

# Kiểm tra PHP-FPM 8.4
sudo systemctl status php8.4-fpm

# Kiểm tra Cơ sở dữ liệu MySQL
sudo systemctl status mysql
```

### 4. Khởi động lại dịch vụ khi cần
```bash
sudo systemctl restart nginx
sudo systemctl restart php8.4-fpm
sudo systemctl restart mysql
```

### 5. Kiểm tra danh sách Cron Job tự động
```bash
# Xem các lệnh cron đang lập lịch cho user www-data
sudo crontab -u www-data -l

# Kiểm tra danh sách tác vụ Laravel Scheduler nhận diện
cd /var/www/kairo && sudo -u www-data php artisan schedule:list
```

### 6. Quản trị tài khoản qua Laravel Tinker
- Nâng cấp một email thành Quản trị viên (Admin):
  ```bash
  cd /var/www/kairo && sudo -u www-data php artisan tinker --execute="App\Models\User::where('email','<email-can-nang>')->update(['role'=>'admin'])"
  ```
- Mở khóa cho tài khoản bị khóa:
  ```bash
  cd /var/www/kairo && sudo -u www-data php artisan tinker --execute="App\Models\User::where('email','<email>')->update(['is_locked'=>false])"
  ```
