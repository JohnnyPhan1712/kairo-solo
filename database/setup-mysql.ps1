# Tạo database (kèm <tên>_test cho phpunit) và tài khoản MySQL cho Kairo theo thông tin trong .env.
# Chạy từ thư mục gốc dự án:
#   powershell -ExecutionPolicy Bypass -File database\setup-mysql.ps1
# Mật khẩu root do bạn gõ khi mysql hỏi; script không lưu lại.

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $root '.env'
if (-not (Test-Path $envFile)) { throw "Không tìm thấy $envFile" }

$cfg = @{}
foreach ($line in Get-Content $envFile -Encoding UTF8) {
    if ($line -match '^\s*(DB_[A-Z_]+)\s*=\s*(.*)\s*$') {
        $cfg[$Matches[1]] = $Matches[2].Trim('"', "'")
    }
}
foreach ($k in 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD') {
    if (-not $cfg[$k]) { throw "$k trong .env đang trống. Điền rồi chạy lại." }
}
if ($cfg['DB_USERNAME'] -eq 'root') { throw 'DB_USERNAME không nên là root; dùng tài khoản riêng (ví dụ kairo_solo).' }

$db   = $cfg['DB_DATABASE']
$user = $cfg['DB_USERNAME']
$pass = $cfg['DB_PASSWORD'].Replace('\', '\\').Replace("'", "''")

$mysql = (Get-Command mysql -ErrorAction SilentlyContinue).Source
if (-not $mysql) { $mysql = 'C:\Program Files\MySQL\MySQL Server 8.4\bin\mysql.exe' }
if (-not (Test-Path $mysql)) { throw 'Không tìm thấy mysql.exe; thêm thư mục bin của MySQL vào PATH.' }

# Chạy lại nhiều lần vẫn an toàn: mật khẩu tài khoản luôn được đồng bộ theo .env
$sql = @"
CREATE DATABASE IF NOT EXISTS ``$db`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS ``${db}_test`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$user'@'localhost' IDENTIFIED BY '$pass';
ALTER USER '$user'@'localhost' IDENTIFIED BY '$pass';
GRANT ALL PRIVILEGES ON ``$db``.* TO '$user'@'localhost';
GRANT ALL PRIVILEGES ON ``${db}_test``.* TO '$user'@'localhost';
FLUSH PRIVILEGES;
"@

Write-Host "Tạo database '$db' và tài khoản '$user'@'localhost'. Nhập mật khẩu root của MySQL:"
$sql | & $mysql -u root -p
if ($LASTEXITCODE -ne 0) { throw 'mysql báo lỗi, chưa tạo được database.' }

Write-Host 'Xong. Kiểm tra kết nối bằng migrate:'
Push-Location $root
try { php artisan migrate --force } finally { Pop-Location }
