# Kiểm thử nhóm trên bản online (Azure)

Cập nhật: 2026-11-13 (thêm tính năng Đợt 12–14 và các bản sửa 11-12, 11-13; sheet trên Drive đã có thêm dòng tương ứng) · Bản online: `https://20.24.213.130.sslip.io` · Đặc tả từng UC (luồng chính, thay thế, ngoại lệ): `dac-ta-use-case.md`

## 0. Trước khi giao
- [ ] Deploy `main` mới nhất, chạy `php artisan migrate`; ghi mã commit vào mục 3.
- [ ] Mỗi người tự đăng ký tài khoản bằng email thật; 1 tài khoản admin cho Chiến (UC42, UC43).
- [ ] Repo `kairo-solo`: push 2 mẫu `.github/ISSUE_TEMPLATE/bao-loi.md`, `de-xuat.md`; thêm 5 người làm collaborator (nếu repo private); tạo nhãn `nghiem-trong`, `cao`, `thap`, `gop-y`, `khong-sua`.
- [ ] Không test: UC31 (Email-to-Task, chưa có tên miền), responsive mobile. UC35 (email nhắc) chỉ test nếu đã cấu hình SMTP.

## 1. Phân công theo UC
Cách test mỗi UC: mở UC trong `dac-ta-use-case.md`, chạy **luồng chính**, rồi **từng luồng thay thế, ngoại lệ** (2a, 3b...). Mỗi luồng đạt thì tick, lỗi thì ghi vào mục 3 kèm mã luồng.

### Quân: Việc, Inbox, Undo (8 UC; so với Asana)
| UC | Tên | Điểm cần soi thêm | Đạt |
|----|-----|-------------------|-----|
| UC04 | Thêm việc hoặc mốc | + Create → Task; Enter thêm liên tục ở List, Board, Timeline | [ ] |
| UC05 | Xem, sửa chi tiết việc | Giờ bắt đầu; Repeats (Daily, Weekly theo thứ, Monthly, Yearly, Periodically); bỏ hạn khi đang lặp; **Description soạn như Page** (đậm, danh sách, link, "/"), rời ô mới lưu, dán `<script>` không chạy; hạn hiện Yesterday/Today/Tomorrow có màu; lần đầu mở panel vẫn thấy tiêu đề | [ ] |
| UC06 | Hoàn thành, mở lại việc | Việc lặp: xong thì sinh lần kế tiếp đúng ngày | [ ] |
| UC07 | Thêm, sửa việc con | Panel riêng của việc con; giao việc con cho người khác; List: bấm đúng tên thì sửa tại chỗ, bấm chỗ khác hoặc › mở panel; thẻ Board: `n ⛓ ▾` mở danh sách việc con, + Add subtask có ngày và người | [ ] |
| UC08 | Nối, gỡ phụ thuộc | Nối vòng, nối trùng bị chặn; Timeline: bấm ô Blocked by / Blocking để thêm, gỡ; chọn nhiều rồi Create dependencies | [ ] |
| UC09 | Xóa việc | Xóa việc có việc con, bình luận, tệp | [ ] |
| UC10 | Phân loại việc trong Inbox | Accept, Decline việc được giao; Convert; gán dự án; bố cục mới (cột giữa, nhóm Today / Past 7 days / Earlier, nút hiện khi rê); Ctrl/Cmd+click, Shift+click chọn nhiều rồi Convert, Delete hàng loạt; Convert xong bấm **Open task** mở đúng việc | [ ] |
| UC37 | Undo | Undo mọi kiểu xóa; Ctrl+Z | [ ] |

### Phát: View và tổ chức việc (7 UC; so với Asana)
| UC | Tên | Điểm cần soi thêm | Đạt |
|----|-----|-------------------|-----|
| UC11 | Xem qua các view; lọc, sắp xếp, nhóm; kéo thả | Add filter (is, is not, is between); Calendar, Timeline kéo đổi ngày; Milestone chỉ kéo cả khối; **chọn nhiều** (Ctrl/Cmd+click, Shift+click) ở List, Board, Timeline và thanh nổi (Move, Assign, Set due date, Delete, Mark complete, Copy task links); kéo một việc đang chọn thì kéo cả nhóm; Timeline kéo nhóm rồi Undo; Timeline: người phụ trách trong cột Name, bấm hàng mở panel | [ ] |
| UC12 | Tab view, Options, Save view | Save as a new tab, Revert; Chỉ xem đổi tạm không lưu | [ ] |
| UC13 | Section | Xóa section còn việc | [ ] |
| UC14 | Field | 5 kiểu field, Saved fields, xóa option đang dùng | [ ] |
| UC18 | Danh sách dự án, gắn sao | Lọc, sắp xếp, Starred trên thanh bên | [ ] |
| UC15 | Xuất CSV | Mở bằng Excel đúng tiếng Việt | [ ] |
| UC21 | Nhập CSV | Dòng lỗi, Undo cả lô | [ ] |

### Thế Anh: Dự án và cộng tác (8 UC, cần 2–3 tài khoản; so với Asana)
| UC | Tên | Điểm cần soi thêm | Đạt |
|----|-----|-------------------|-----|
| UC16 | Tạo, sửa, lưu trữ, xóa dự án | Từ mẫu, Save as template | [ ] |
| UC17 | Mời, thu hồi, đổi vai trò, gỡ | Không gỡ được Chủ dự án duy nhất | [ ] |
| UC22 | Tham gia qua lời mời | Link hết hạn, bị thu hồi; email không khớp | [ ] |
| UC19 | Bình luận | @mention; Chỉ xem không bình luận được | [ ] |
| UC20 | Message dự án | + Create → Message | [ ] |
| UC38 | History, khôi phục giá trị | Restore khi giá trị đã bị sửa tiếp | [ ] |
| UC39 | Activity | Restore dòng xóa (Chủ dự án) | [ ] |
| UC40 | Trash | Khôi phục kèm việc con, tệp | [ ] |
Cuối cùng: đăng nhập vai trò **Chỉ xem**, thử sửa mọi thứ ở trên (phải bị chặn), kể cả thanh chọn nhiều và ô Blocked by trên Timeline. Thêm: một người gắn Page cá nhân vào việc dự án (Attach a page), người kia mở liên kết thì **chỉ đọc**, không sửa được; người ngoài dự án mở thì bị chặn.

### Khang: Lập kế hoạch và lịch (8 UC + Estimate; mọi thứ so với Super Productivity)
| UC | Tên | Điểm cần soi thêm | Đạt |
|----|-----|-------------------|-----|
| UC25 | Xem Planner và Schedule | Planner cuộn thêm ngày; Day, Week, Month; ⚑; Now bar ở mọi trang; Planner so với Super Productivity: cột 300px, tiêu đề xuống dòng, nhãn chữ mờ có icon, mọi dòng việc có số ước lượng bấm sửa được (kể cả dòng Missed, dòng hạn), `Planned: … / Available: …` | [ ] |
| UC26 | Lên kế hoạch | Kéo từ Unscheduled; kéo từ List vào ngăn Schedule; bấm ô trống tạo việc; khối sau hạn bị chặn; panel: ô Planned hiện sẵn Planned time, chọn giờ thì có khối trên Schedule | [ ] |
| UC27 | Sửa, xóa, xếp lại khối giờ | Khối lỡ: Reschedule, Reschedule all, Remove block | [ ] |
| UC28 | Nguồn lịch `.ics` | Link Moodle thật; link sai | [ ] |
| UC29 | Đồng bộ nguồn lịch | Sync all; sự kiện đổi giờ ở nguồn | [ ] |
| UC30 | Convert, ẩn sự kiện | Convert lần 2 không tạo trùng; Show hidden | [ ] |
| UC32 | Địa chỉ nhận email, link xuất lịch | Tạo lại link thì link cũ hết dùng | [ ] |
| UC33 | Tải lịch xuất `.ics` | Đăng ký link vào Google Calendar | [ ] |
| UC05 (phần SP) | Estimate | Panel: hàng Estimate dưới Planned, chọn nhanh 15m–4h hoặc gõ `1h 15m`, Clear; Planner, Schedule đổi độ dài theo; so với Time estimate của Super Productivity | [ ] |

### Chiến: Tài khoản, tài liệu, thông báo, quản trị (10 UC, UC nhẹ; so với Asana)
| UC | Tên | Điểm cần soi thêm | Đạt |
|----|-----|-------------------|-----|
| UC01 | Đăng ký | Email trùng, mật khẩu ngắn | [ ] |
| UC02 | Đăng nhập, đăng xuất | Quên mật khẩu (nếu có SMTP) | [ ] |
| UC03 | Hồ sơ, múi giờ, giờ làm việc | Đổi giờ làm thì Planner, Schedule đổi theo | [ ] |
| UC23 | Tệp và link | Tệp lớn, tệp cấm (SVG, exe); Attach a page trong panel (chỉ Page của mình hoặc của chính dự án), liên kết mở đúng Page | [ ] |
| UC24 | Page | Hai người cùng mở; History; Pin to tab; Documents dự án → Add page (Page cá nhân), thành viên khác đọc được nhưng không sửa | [ ] |
| UC34 | Cài đặt thông báo | Send test email | [ ] |
| UC35 | Email nhắc, "Your day" | Chỉ khi có SMTP; ghi "bỏ qua" nếu không | [ ] |
| UC36 | Dashboard | Bấm số mở đúng danh sách việc; gõ thẳng `/dashboard` (hoặc đăng nhập lại) thì vào tab Dashboard, không hiện JSON | [ ] |
| UC41 | Contribution | Export evidence, Export CSV | [ ] |
| UC42, UC43 | Quản trị tài khoản, nhật ký | Tài khoản bị khóa không vào được | [ ] |

Hạn: tạo issue trước **16/11**. Mỗi người 2 buổi; buổi cuối dành 30 phút dùng tự do cả app như người dùng thật.

## 2. Báo lỗi bằng GitHub Issue
- Repo: `https://github.com/JohnnyPhan1712/kairo-solo/issues` → **New issue** → chọn mẫu **Báo lỗi** (file `.github/ISSUE_TEMPLATE/bao-loi.md`). Mỗi lỗi một issue; người test lấy theo tài khoản GitHub tạo issue.
- Tiêu đề: `[UC26] Khối giờ mất sau khi tải lại` (mã UC + mô tả ngắn).
- Ảnh, video: kéo thả thẳng vào ô nội dung issue.
- Nhãn: `bug` + một mức độ `nghiem-trong` / `cao` / `thap`. Góp ý (không phải lỗi) tạo issue bằng mẫu **Đề xuất bổ sung / chỉnh sửa** (`de-xuat.md`, nhãn `gop-y` tự gắn).
- Trước khi tạo: tìm trong Issues xem đã có ai báo chưa; có rồi thì bình luận thêm vào issue đó.

Mẫu (đã có sẵn khi chọn mẫu Báo lỗi):
```
**UC:** UC26 · **Luồng:** chính | 2a | 3b ...
**Vai trò/tài khoản Kairo:**
**Trang:** /schedule (Week)

**Bước:**
1.
2.

**Mong đợi:**
**Thực tế:**

**Mức độ:** Nghiêm trọng | Cao | Thấp
**Lặp lại được:** Luôn | Thỉnh thoảng | 1 lần
**Trình duyệt:**
```
Mức độ: **Nghiêm trọng** = mất dữ liệu, lỗi 500, thấy dữ liệu người khác, vượt quyền · **Cao** = luồng chính không làm được · **Thấp** = giao diện, chữ, khó dùng.

## 3. Đề xuất bổ sung, chỉnh sửa
Không bắt buộc: thấy chỗ nào nên bổ sung hay chỉnh sửa thì tạo issue bằng mẫu Đề xuất, ví dụ:
- **Giao diện:** chỗ phải bấm nhiều bước, chữ khó hiểu, khó tìm nút, bố cục chật hoặc thừa.
- **Liên kết tính năng:** dữ liệu ở trang này nên hiện, sửa được ở trang khác. Ví dụ: số bình luận đang hiện trên thẻ Board, nên hiện cả ở dòng List như Asana.
- **So với app mẫu:** app mẫu của phần mình (Khang: Super Productivity; Quân, Phát, Thế Anh, Chiến: Asana) làm việc đó tiện hơn thế nào.
Người sửa lỗi xem đề xuất, chốt cái nào làm rồi chép vào `yeu-cau-cai-tien.md`.

## 4. Theo dõi sửa lỗi
- Bản đang test: `<commit>`.
- Sửa xong thì commit ghi `fix #<số issue>` để GitHub tự đóng issue; người báo kiểm lại trên bản online, còn lỗi thì mở lại (Reopen).
- Không sửa thì đóng issue kèm lý do (nhãn `khong-sua`).
