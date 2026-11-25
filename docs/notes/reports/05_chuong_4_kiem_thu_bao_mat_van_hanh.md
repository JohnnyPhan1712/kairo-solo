# Chương 4. Kiểm thử, bảo mật và vận hành

[Mở đầu chương]

## 4.1. Kiểm thử

### 4.1.1. Chiến lược kiểm thử

**Bảng 4.1. Phạm vi và công cụ kiểm thử**

| Loại kiểm thử | Phạm vi | Công cụ / Phương pháp | Người thực hiện |
| --- | --- | --- | --- |
| Kiểm thử tự động (feature) | Luồng nghiệp vụ chính, phân quyền | PHPUnit (Laravel feature test) | |
| Kiểm thử đơn vị | Service, quy tắc nghiệp vụ (BR) | PHPUnit | |
| Kiểm thử thủ công | Giao diện, kéo thả, responsive | Trình duyệt, Playwright | |
| Kiểm thử phân quyền | Truy cập trực tiếp URL/API | PHPUnit, trình duyệt | |
| Định dạng, phân tích tĩnh | Toàn bộ mã PHP | Laravel Pint | |
| Rà soát có hỗ trợ AI | Mã nguồn, test case biên | | |

### 4.1.2. Test case luồng nghiệp vụ chính

[Gồm cả trường hợp hợp lệ và không hợp lệ: thiếu dữ liệu, sai định dạng, không đủ quyền, trạng thái không cho phép]

**Bảng 4.2. Test case luồng nghiệp vụ chính**

| Mã TC | Mô tả | Dữ liệu / Điều kiện | Kết quả mong đợi | Kết quả thực tế | Trạng thái |
| --- | --- | --- | --- | --- | --- |
| | | | | | |

### 4.1.3. Trường hợp biên

**Bảng 4.3. Kiểm thử trường hợp biên**

| Mã | Tình huống biên | Kết quả mong đợi | Kết quả thực tế |
| --- | --- | --- | --- |
| | | | |

### 4.1.4. Kiểm thử phân quyền

[Truy cập trực tiếp URL/API bằng tài khoản không có quyền, không chỉ kiểm tra ẩn/hiện nút]

**Bảng 4.4. Kiểm thử phân quyền**

| Mã | Chức năng / URL | Tài khoản thử | Kết quả mong đợi | Kết quả thực tế |
| --- | --- | --- | --- | --- |
| | | | | |

### 4.1.5. Kiểm thử responsive

**Bảng 4.5. Kiểm thử responsive**

| Màn hình / Luồng | Desktop | Tablet | Mobile | Ghi chú |
| --- | --- | --- | --- | --- |
| | | | | |

### 4.1.6. Lint, định dạng và phân tích tĩnh

[Công cụ sử dụng (Laravel Pint…) và kết quả]

### 4.1.7. Rà soát mã nguồn và kiểm thử có hỗ trợ AI

[Quy trình review PR; test case/rà soát do AI đề xuất và cách nhóm chọn lọc, xác minh]

## 4.2. Lỗi quan trọng đã phát hiện và xử lý

**Bảng 4.6. Các lỗi quan trọng đã xử lý**

| Mã lỗi | Mô tả | Nguyên nhân | Cách xử lý | Issue / PR |
| --- | --- | --- | --- | --- |
| | | | | |

## 4.3. Biện pháp bảo mật

**Bảng 4.7. Tổng hợp biện pháp bảo mật theo nhóm kiểm soát**

| Nhóm kiểm soát | Biện pháp áp dụng | Minh chứng (file / test) |
| --- | --- | --- |
| Xác thực và phiên | Băm mật khẩu, session Laravel, đăng xuất hủy session (NFR01) | |
| Phân quyền phía server | Policy cho mọi thao tác trên việc, dự án, nguồn lịch (NFR02) | |
| Kiểm tra đầu vào | Form Request phía server (NFR03) | |
| SQL Injection và XSS | Eloquent/query binding; Blade escape (NFR03) | |
| CSRF | CSRF token cho mọi thao tác thay đổi dữ liệu, kể cả gọi bằng JS (NFR03) | |
| Thông tin bí mật | `.env`, mã hóa link `.ics`, token ngẫu nhiên (NFR05, NFR12) | |
| Xử lý lỗi an toàn | `APP_DEBUG=false`, trang 403/404/419/500 (NFR10) | |
| Audit log | `audit_logs` chỉ thêm; hoàn tác, thùng rác, khôi phục | |

### 4.3.1. Xác thực và phiên

[Băm mật khẩu, quản lý session, đăng xuất đúng]

### 4.3.2. Phân quyền phía server

[Kiểm tra quyền ở server (middleware/policy), không chỉ ẩn/hiện giao diện]

### 4.3.3. Kiểm tra đầu vào

[Validate phía server theo kiểu, phạm vi, định dạng, quy tắc nghiệp vụ]

### 4.3.4. SQL Injection và XSS

[Prepared statement / ORM binding; escape output theo ngữ cảnh]

### 4.3.5. CSRF

[CSRF token cho mọi thao tác thay đổi dữ liệu]

### 4.3.6. Thông tin bí mật

[Không commit API key, mật khẩu, token; dùng .env và .env.example]

### 4.3.7. Xử lý lỗi an toàn

[Không hiển thị stack trace, câu truy vấn cho người dùng cuối; trang lỗi thân thiện]

### 4.3.8. Audit log

[Ghi log thao tác quan trọng: sửa/xóa dữ liệu, đổi trạng thái nhạy cảm; hoàn tác, thùng rác, khôi phục giá trị]

## 4.4. Môi trường cài đặt và vận hành

### 4.4.1. Yêu cầu môi trường và hướng dẫn cài đặt

**Bảng 4.8. Yêu cầu môi trường**

| Thành phần | Yêu cầu / Phiên bản |
| --- | --- |
| PHP | 8.3 trở lên (khuyến nghị 8.4); `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `curl` |
| Composer | 2.x |
| Node.js, npm | Node.js 20 trở lên (chỉ làm toolchain build frontend) |
| CSDL | MySQL 8 hoặc MariaDB 10.6 trở lên |
| Trình duyệt | Chrome, Edge, Firefox bản mới |
| Hệ điều hành | Windows, macOS hoặc Linux |

[Các bước cài đặt (tóm tắt từ README)]

### 4.4.2. Cấu hình, CSDL, dữ liệu mẫu và tài khoản demo

**Bảng 4.9. Tài khoản demo**

| Vai trò | Tên đăng nhập / Email | Mật khẩu | Ghi chú |
| --- | --- | --- | --- |
| Quản trị viên | | | Dữ liệu giả lập |
| Chủ dự án | | | Dữ liệu giả lập |
| Thành viên (Biên tập / Chỉ xem) | | | Dữ liệu giả lập |

### 4.4.3. Triển khai trực tuyến

[Nền tảng, URL, tên miền, CI/CD, sao lưu, giám sát (nếu có)]

### 4.4.4. Phương án demo dự phòng

[Video demo, bản chạy local, dữ liệu mẫu dự phòng]
