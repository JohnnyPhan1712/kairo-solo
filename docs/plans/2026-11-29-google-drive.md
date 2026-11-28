# Gắn tệp Google Drive

- Nhánh: `feat/google-drive` · Chốt: 2026-11-29 · Trạng thái: **đã chốt nghiệp vụ, chờ duyệt bước**
- Mục tiêu: gắn tệp Drive vào việc, dự án, My tasks như Asana: chọn bằng Google Picker, lưu thành attachment `link`, hiện logo Drive.
- Không làm: lưu tệp Kairo lên Drive, đồng bộ thư mục, thumbnail, xem trước trong Kairo, tự chia sẻ quyền tệp, cảnh báo quyền, biểu tượng riêng Docs/Sheets/Slides, thông báo comment của Docs.

## Quyết định đã chốt (grill 2026-11-29)
- Mục đích: chỉ gắn link (như Asana "Upload from Google Drive"); tệp vẫn ở Drive, xóa attachment không đụng tệp Drive.
- Quyền tệp: Kairo không làm gì; người không có quyền thì Google tự hiện "Yêu cầu quyền truy cập" (Asana cũng vậy).
- Xin quyền: lúc bấm "Google Drive" lần đầu mới xin, chỉ xin thêm scope `https://www.googleapis.com/auth/drive.file` (incremental, `include_granted_scopes=true` đã có). Nút Connect ở Settings › Apps giữ nguyên, danh sách quyền ✓/– thêm dòng "Google Drive". Asana xin `drive` đầy đủ; Kairo dùng `drive.file` để không phải qua xác minh app của Google.
- Chỗ gắn: menu thêm attachment ở panel chi tiết việc, cột Attachments của List, menu thêm của Documents (dự án và My tasks). Picker cho chọn nhiều tệp một lần (Asana chỉ một).
- Lưu: `kind = link`, `url` = link Drive, `name` = tên tệp từ Picker; không thêm kind mới, không đổi CSDL.
- Biểu tượng: một logo Drive chung (SVG nhỏ) cho mọi link `drive.google.com`, `docs.google.com`, kể cả link dán tay. Bấm thì mở tab mới.
- Deploy: thêm `GOOGLE_API_KEY` (giới hạn theo HTTP referrer), `GOOGLE_APP_ID` (số project Google Cloud); bật Drive API, Picker API; thêm scope `drive.file` vào màn đồng ý OAuth. Deploy thì dừng hỏi người dùng tạo key.

## Các bước
- [ ] 1. Quyền Drive phía server
  - Bối cảnh: `GoogleService.php:25-34` liệt kê 4 scope, ghép URL ở :50; callback ở :66 bắt buộc có Meet hoặc đọc lịch. `GoogleController` connect :25, callback :39. `GoogleConnection::allows()` :24.
  - Làm: hằng `SCOPE_DRIVE`; `connect` nhận tham số xin riêng Drive (chỉ scope đó + `include_granted_scopes`) và URL quay về (chỉ đường dẫn nội bộ, chống open redirect); callback chấp nhận khi có Drive. Route `GET` trả access token còn hạn (tự refresh) + `apiKey` + `appId` cho Picker, 409 kèm URL xin quyền nếu chưa có `drive.file` hoặc `needs_reconnect`. `config/services.php` thêm `api_key`, `app_id`; `.env.example`.
  - File: `app/Services/GoogleService.php`, `app/Http/Controllers/GoogleController.php`, `routes/`, `config/services.php`, `.env.example`, `resources/views/account/apps.blade.php` (dòng ✓/– Google Drive).
  - Xong khi: test Feature: chưa kết nối → 409 có URL; có `drive.file` → trả token; callback chỉ Drive không báo lỗi; URL quay về ngoài site bị chặn.
- [ ] 2. Picker và mục "Google Drive"
  - Bối cảnh: `store.js:183` `addLink(owner, url, name)`; panel `detail-panel.blade.php:422`; Documents `view-documents.js:193` `addLinkHere`, form ở `task-view.blade.php:77`; cột Attachments ở `shared/list-cells.blade.php`.
  - Làm: một hàm dùng chung `pickDrive(owner)` trong `store.js`: gọi route token (409 thì chuyển tới URL xin quyền, quay về đúng trang), nạp `https://apis.google.com/js/api.js` lười (chỉ khi bấm), mở Picker `MULTISELECT_ENABLED`, mỗi tệp chọn gọi `addLink`. Thêm mục "Google Drive" ở 3 chỗ, cạnh "Add link". Nếu app có CSP thì mở `apis.google.com`, `docs.google.com`.
  - File: `resources/js/tasks/store.js`, 3 blade trên.
  - Xong khi: trên trình duyệt: chọn 2 tệp → 2 attachment hiện ở panel, List, Documents; người chưa kết nối bấm → qua Google → quay lại đúng việc.
- [ ] 3. Logo Drive
  - Bối cảnh: `fileIcon` ở `store.js:157-159` (page → `file-text`, link → `link`); `FILE_ICONS` ở `helpers.js:180`.
  - Làm: host `drive.google.com` hoặc `docs.google.com` → logo Drive (SVG inline, có `aria-hidden`, tên tệp vẫn là chữ). Áp dụng mọi chỗ dùng `fileIcon` (panel, List, Documents grid và list).
  - Xong khi: link Drive dán tay cũng hiện logo; link khác vẫn 🔗.
- [ ] 4. Tài liệu, review
  - `docs/nghiep-vu/tich-hop.md`: BR mới (gắn tệp Drive) + UC + quyết định (scope `drive.file`, không chia sẻ giùm); `docs/trien-khai.md`: các bước Google Cloud ở trên; `docs/nghiep-vu/` file Attachments nếu có quy tắc link.
  - `php-reviewer`, `security-reviewer` (OAuth, token ra trình duyệt, redirect).

## Rủi ro
- Access token đưa ra trình duyệt cho Picker: chỉ trả cho chính chủ, chỉ token ngắn hạn, không bao giờ trả refresh token.
- Picker cần cookie bên thứ ba của Google ở một số trình duyệt; lỗi thì báo toast, vẫn còn "Add link" dán tay.
- App Google đang ở chế độ Testing thì chỉ người trong danh sách test dùng được; ghi vào `trien-khai.md`.
