# Nghiệp vụ Kairo (đặc tả sống)

Nguồn đúng nhất về hành vi của sản phẩm: quy tắc (BR), use case (UC), file code và quyết định của từng module. Thay cho bảng quy tắc ở chương 2 báo cáo và `docs/notes/dac-ta-use-case.md` (cả hai đóng băng, chỉ dùng cho báo cáo).

## Cách dùng
- Làm module nào đọc file module đó; quy tắc chung (tác nhân, phân quyền, lỗi chung, yêu cầu phi chức năng) ở file này.
- Đổi hành vi của module thì sửa file module **trong cùng commit** với code (như `docs/erd.dbml`). Quyết định mới của module ghi vào mục "Quyết định" của file đó; quyết định chung (phạm vi, quy trình, công cụ, deploy, giao diện chung) ghi vào `docs/decision.md`.
- Mã giữ nguyên để tra lại được (BR01–BR43, UC01–UC43 từ chương 2; BR44–BR102, UC44–UC66 thêm 2026-11-28); quy tắc, use case mới đánh số tiếp (BR116…, UC73…). Mã bị bỏ thì ghi "(bỏ YYYY-MM-DD, lý do)", không dùng lại số.
- Mã FR, US, NFR trong mục "Liên quan" là nhãn của chương 2 báo cáo; NFR xem bảng dưới.
- Quyết định bị thay thế: sửa thẳng quy tắc, xóa dòng quyết định cũ, dòng mới ghi "thay quyết định ngày X" (git còn bản cũ).

## Mỗi file module

```markdown
# <Module>
Cập nhật: YYYY-MM-DD · Route: `routes/modules/<file>.php`

## Quy tắc
- **BRxx. <tên ngắn>.** <quy tắc hiện hành>

## Use case
### UCxx. <tên>
- Tác nhân · Tiền điều kiện
- Luồng chính: 1. … 2. …
- Rẽ nhánh: 2a. … · Ngoại lệ: 3a. …
- Liên quan: BR…, FR…; Màn hình: …

## File code
| Phần | Máy chủ | Giao diện | Test |

## Quyết định
| Ngày | Quyết định | Lý do | Đã loại |
```

## Module

| File | Phạm vi | UC | BR |
|---|---|---|---|
| [tai-khoan.md](tai-khoan.md) | Đăng ký, đăng nhập, mật khẩu, hồ sơ, múi giờ, giờ làm việc, Settings, Out of office | UC01–03 | BR44–54 |
| [viec.md](viec.md) | Việc, mốc, việc con, phụ thuộc, xóa, giao việc, Inbox, + Create, giờ bắt đầu, lặp lại | UC04–10, UC44–45 | BR01–08, BR55–58 |
| [to-chuc-viec.md](to-chuc-viec.md) | My tasks, view và tab, lọc, sắp xếp, nhóm, section, field, Export CSV, tìm kiếm, phím tắt, Timeline | UC11–15, UC46–47 | BR09–12, BR22, BR59–60 |
| [du-an.md](du-an.md) | Dự án, thành viên, lời mời, bình luận, Messages, Import CSV, mẫu | UC16–22, UC48–49 | BR13–19, BR61–62, BR110, BR114–115 |
| [tai-lieu.md](tai-lieu.md) | Tệp, link, page | UC23–24 | BR20–21, BR63–66 |
| [lap-ke-hoach.md](lap-ke-hoach.md) | Planner, Schedule, khối giờ, ước tính, ngày kế hoạch | UC25–27, UC50 | BR23–30, BR67–69 |
| [tich-hop.md](tich-hop.md) | Nguồn `.ics`, Google Calendar hai chiều, sự kiện thành việc, Email-to-Task, Google Classroom qua lịch, gắn tệp Google Drive | UC28–33, UC51–53, UC67 | BR31–35, BR70–74, BR103, BR104 |
| [thong-bao.md](thong-bao.md) | Cài đặt thông báo, email nhắc, email buổi sáng, @mention, Dashboard | UC34–36 | BR36–38 |
| [lich-su.md](lich-su.md) | Audit trail, Undo, History, Activity, Trash, Contribution | UC37–41 | BR39–42, BR75–78 |
| [quan-tri.md](quan-tri.md) | Quản lý, khóa tài khoản, nhật ký thao tác | UC42–43 | BR43, BR79–81 |
| [mcp.md](mcp.md) | MCP server cho trợ lý AI: OAuth, tool, giới hạn | UC54–60 | BR82–92 |
| [meeting.md](meeting.md) | Bản chép lời Meet, ghi âm, biên bản và gợi ý việc bằng Gemini | UC61–66 | BR93–102 |
| [chi-phi.md](chi-phi.md) | Time tracking: ghi giờ, Actual time; budget, đơn giá, cảnh báo; timesheet | UC68–71 | BR105–109 |

## Tác nhân

| Tác nhân | Loại | Mô tả |
|---|---|---|
| Khách | Người | Chưa đăng nhập; đăng ký, đăng nhập, mở link mời vào dự án (phải đăng nhập hoặc đăng ký mới tham gia được) |
| Người dùng | Người | Đã đăng nhập; toàn quyền với việc cá nhân, cài đặt, nguồn lịch, kết nối Google, địa chỉ email nhận việc của mình; quyền trong từng dự án theo vai trò |
| Quản trị viên | Người | Người dùng có thêm quyền quản lý tài khoản và xem nhật ký thao tác (chỉ siêu dữ liệu, không nội dung) |
| Bộ lập lịch (Scheduler, `routes/console.php`) | Hệ thống | Mỗi phút: `notifications:send` (nhắc, email buổi sáng, @mention gom lại, cảnh báo budget, nhắc timesheet). Mỗi 5 phút: `calendars:sync` (nguồn `.ics` tới lượt), `meetings:close-stale`. Mỗi 10 phút: `meet:import`. Mỗi giờ: `calendar:push` (đối soát Google Calendar chiều ra). Mỗi ngày: `trash:purge` (xóa hẳn mục trong Trash quá 30 ngày) |
| Máy chủ nguồn `.ics` | Ngoài | Trả tệp lịch qua HTTP(S) khi được đồng bộ |
| Google (Calendar API, Meet API) | Ngoài | Đọc, ghi lịch Google của người đã kết nối; trả bản chép lời Meet |
| Mailgun | Ngoài | Gửi email nhận được tới hệ thống qua webhook (Inbound Routes); gửi email đi |
| Gemini | Ngoài | Viết biên bản, gợi ý việc từ bản chép lời |
| Ứng dụng MCP (Claude…) | Ngoài | Gọi tool của Kairo thay người dùng sau khi được cho phép qua OAuth |

Chủ dự án, Biên tập, Bình luận (Commenter), Chỉ xem là **vai trò** của Người dùng trong từng dự án, không phải tác nhân riêng.

## Ma trận phân quyền trong dự án

| Chức năng | Chủ dự án | Biên tập | Bình luận | Chỉ xem |
|---|:-:|:-:|:-:|:-:|
| Xem dự án, việc và mọi view (kể cả Dashboard, Documents, Page, Messages), đọc bình luận | ✓ | ✓ | ✓ | ✓ |
| Xem History, Activity, bảng Contribution; Export CSV, xuất minh chứng đóng góp | ✓ | ✓ | ✓ | ✓ |
| Bình luận việc và page, trả lời message; sửa, xóa (kèm Undo) bình luận của chính mình | ✓ | ✓ | ✓ | |
| Gửi message mới, xóa message của chính mình; đính tệp, ảnh vào bình luận; Resolve luồng ở page | ✓ | ✓ | | |
| Tạo, sửa, hoàn thành, giao việc; quản lý section, field, view (kể cả Save view), phụ thuộc, tài liệu và page; Import CSV | ✓ | ✓ | | |
| Sửa field bị giới hạn bằng Field access (giá trị trên việc, tên, option, xóa) | ✓ | ✓ (khi được chọn) | | |
| Đặt Field access cho field dự án | ✓ | | | |
| Xóa việc | ✓ | ✓ | | |
| Hoàn tác ngay (Undo) | ✓ (thao tác của mình) | ✓ (thao tác của mình) | | |
| Undo import ở dòng Activity | ✓ (mọi lần nhập) | ✓ (lần mình nhập) | | |
| Khôi phục giá trị cũ từ History | ✓ | ✓ | | |
| Khôi phục từ Trash (Trash của mỗi người chỉ có mục người đó xóa) | ✓ (mục do mình xóa) | ✓ (mục do mình xóa) | | |
| Restore mục người khác xóa, từ dòng xóa trong Activity | ✓ | | | |
| Sửa thông tin, lưu trữ, xóa dự án | ✓ | | | |
| Mời (email hoặc link), thu hồi lời mời, đổi vai trò, gỡ thành viên | ✓ | | | |

- Việc cá nhân (không thuộc dự án) chỉ người phụ trách xem được.
- Người Bình luận ngoài phần bình luận ở trên giống hệt Chỉ xem: chỗ nào ở các file module ghi Chỉ xem (Viewer) không sửa, không được giao việc, không ghi giờ thì Bình luận cũng vậy. Code lấy người làm được việc bằng `ProjectMember::WORKERS`, không viết "khác Viewer".
- Người Chỉ xem, Bình luận vẫn lọc, sắp xếp, nhóm trong view của dự án cho riêng mình (thay đổi tạm, BR11) nhưng không lưu view.
- Quản trị viên **không** xem nội dung việc của người khác, kể cả trong nhật ký.
- Mọi kiểm tra quyền ở máy chủ bằng Policy, không dựa vào ẩn hiện nút; mọi thao tác khôi phục cũng ghi nhật ký.

## Quy tắc chung cho mọi use case
- Mọi thao tác thay đổi dữ liệu: kiểm quyền bằng Policy (NFR02), kiểm dữ liệu bằng Form Request hoặc `validate()` (NFR03), ghi nhật ký theo BR39. Use case không nhắc lại trừ khi có điểm riêng.
- Lỗi chung: chưa đăng nhập → trang đăng nhập; không đủ quyền → 403; dữ liệu sai → 422 kèm lỗi theo trường; hết hạn CSRF → 419; dự án đã lưu trữ → chỉ đọc (BR15); tài khoản bị khóa → đăng xuất (BR43).
- Số bước của rẽ nhánh, ngoại lệ dẫn về bước của luồng chính ("3a" rẽ ở bước 3). "Hệ thống" gồm cả kiểm tra ở máy chủ.

## Yêu cầu phi chức năng

| Mã | Nhóm | Yêu cầu |
|---|---|---|
| NFR01 | Bảo mật – xác thực | Mật khẩu băm (bcrypt/argon2 của Laravel); session an toàn; đăng xuất hủy session |
| NFR02 | Bảo mật – phân quyền | Policy ở máy chủ cho mọi thao tác trên việc, dự án, nguồn lịch; kiểm thử bằng tài khoản không đủ quyền |
| NFR03 | Bảo mật – đầu vào | Validation ở máy chủ; Eloquent/query binding chống SQL injection; Blade escape chống XSS; CSRF token cho mọi thao tác thay đổi dữ liệu, kể cả gọi bằng JS; trang HTML gửi `Cache-Control: no-store` (middleware `NoStoreHtml`) |
| NFR04 | Bảo mật – tải link ngoài | Chỉ `http`/`https`; chặn địa chỉ nội bộ và loopback (SSRF), kể cả khi bị chuyển hướng; chờ tối đa ≈10 giây, ≈5 MB; nội dung phải bắt đầu bằng `BEGIN:VCALENDAR` |
| NFR05 | Bảo mật – bí mật | Link `.ics`, token Google, token link iCal lịch kế hoạch mã hóa khi lưu; giao diện, lỗi, log chỉ hiện tên máy chủ, không hiện đường dẫn hay mã; token địa chỉ email ngẫu nhiên; webhook email xác thực chữ ký, từ chối `timestamp` cũ và `token` đã dùng; không đưa secret vào repository |
| NFR06 | Thời gian | Lưu UTC, hiển thị theo múi giờ người dùng; sự kiện cả ngày và sự kiện lặp xử lý đúng trong khoảng đang xem (mở rộng luật lặp ở máy chủ, bỏ `EXDATE` và `STATUS:CANCELLED`, áp `RECURRENCE-ID`) |
| NFR07 | Hiệu năng | Danh sách việc nạp một lần, lọc, sắp xếp ở trình duyệt; trang Admin phân trang; lưới giờ chỉ lấy khoảng ngày đang xem; có chỉ mục cho cột lọc thường dùng |
| NFR08 | Tin cậy | Lỗi tải `.ics` hoặc webhook không làm hỏng dữ liệu cũ (giữ bản sự kiện cũ khi tải lỗi); đồng bộ chạy trong giao dịch; nhận email idempotent |
| NFR09 | Khả dụng và truy cập | Responsive desktop và mobile (dưới 768px: menu ☰, panel toàn màn hình; Timeline, Planner, Board, Calendar, Admin chỉ cần không vỡ); nhãn form, độ tương phản đủ, thao tác bàn phím cho luồng chính (phím tắt ở `to-chuc-viec.md`); xếp việc vào giờ không cần kéo: dòng Planned trong panel chọn ngày và giờ (nút "Put in first free slot" đã gỡ khỏi giao diện ở `2ef489e`, xem `lap-ke-hoach.md`) |
| NFR10 | Lỗi an toàn | Không hiện stack trace hay câu truy vấn; có trang 403, 404, 419, 500, 503 thân thiện |
| NFR11 | Bảo trì | Phân lớp Controller → Service → Model; migration, seeder, factory; Pint; test tự động |
| NFR12 | Bảo mật – link iCal lịch kế hoạch (2026-11-29) | Token 40 ký tự hex ngẫu nhiên, so bằng `hash_equals`; chỉ xuất dữ liệu của chính chủ link; Reset thu hồi link cũ ngay; link chỉ đọc, không mở session, không đặt cookie; giới hạn 60 lần/phút; không ghi token vào log (BR34) |
