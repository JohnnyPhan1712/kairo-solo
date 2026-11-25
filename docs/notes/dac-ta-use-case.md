# Đặc tả use case

Cập nhật: 2026-11-19 (UC07 thêm đổi việc cha: Convert to › Subtask, Remove as subtask, kéo thả; UC10 viết lại thành Xem Inbox, bỏ Pending/Accept/phân loại theo chương 2; trước đó 2026-11-13: UC05, UC07, UC08, UC10, UC11, UC23–UC26 theo Đợt 12–14 và các bản sửa 11-12, 11-13; trước đó 2026-11-07: UC25–UC27, UC29, UC30 theo thiết kế Planner/Schedule (file đã xóa, xem git)) · Trạng thái: **đã duyệt** đặc tả và 4 điểm cần chốt (2026-10-27); bảng chọn sơ đồ (bước 2c) đã duyệt; sơ đồ đã vẽ xong (2026-10-28)

Nguồn: chương 2 (`docs/notes/reports/03_chuong_2_yeu_cau_thiet_ke.md`) gồm Bảng 2.3 (quyền), 2.4 (US), 2.5 (UC), 2.7 (FR), 2.9 (BR), 2.16 (route), 2.17 (màn hình). Khi đặc tả và chương 2 lệch nhau, **chương 2 đúng**; sửa đặc tả cho khớp.

Cách đọc:

- Mỗi UC gồm tác nhân, mô tả, tiền điều kiện, luồng chính, luồng thay thế (A), ngoại lệ (E), hậu điều kiện và mã liên quan. Số bước của luồng thay thế, ngoại lệ dẫn về bước của luồng chính (ví dụ "3a" rẽ ở bước 3).
- "Hệ thống" gồm cả kiểm tra ở máy chủ. Mọi thao tác thay đổi dữ liệu đều kiểm tra quyền bằng Policy (NFR02), dữ liệu bằng Form Request (NFR03) và ghi nhật ký theo BR39; các ý này không nhắc lại ở từng UC trừ khi có điểm riêng.
- Lỗi chung không nhắc lại: chưa đăng nhập → chuyển tới đăng nhập; không đủ quyền → 403; dữ liệu sai → 422 kèm lỗi theo trường; hết hạn CSRF → 419; dự án đã lưu trữ → chỉ đọc (BR15).
- Màn hình ghi ở mỗi UC khớp tên trong Bảng 2.17 (đã thiết kế ở bước 3, mockup).
- Loại sơ đồ của từng UC chọn ở bước 2c (bảng cuối file).

Mục lục: [Tài khoản](#tài-khoản) · [Việc](#việc) · [Tổ chức việc](#tổ-chức-việc) · [Dự án](#dự-án) · [Tài liệu](#tài-liệu) · [Lập kế hoạch](#lập-kế-hoạch) · [Tích hợp lịch và email](#tích-hợp-lịch-và-email) · [Thông báo và báo cáo](#thông-báo-và-báo-cáo) · [Lịch sử và khôi phục](#lịch-sử-và-khôi-phục) · [Quản trị](#quản-trị)

---

## Tài khoản

### UC01. Đăng ký

- **Tác nhân:** Khách.
- **Mô tả:** Khách tạo tài khoản để dùng hệ thống.
- **Tiền điều kiện:** Chưa đăng nhập; bản cài đặt cho phép tự đăng ký (`REGISTRATION=true`). Bản dùng nội bộ tắt đăng ký: `/register` trả 404, quản trị viên tạo tài khoản ở UC42 (4b) với cùng dữ liệu mặc định ở bước 3.
- **Luồng chính:**
  1. Khách mở trang Đăng ký, nhập email, rồi tên và mật khẩu (Đợt 26: không có ô nhập lại mật khẩu; nút hiện mật khẩu để tự kiểm).
  2. Hệ thống kiểm tra: đủ trường, email đúng định dạng và chưa được dùng, mật khẩu đủ độ dài.
  3. Hệ thống băm mật khẩu (NFR01) và tạo tài khoản kèm dữ liệu mặc định: field Section của My tasks với một section Recently assigned (BR09); các tab List, Board, Calendar, Dashboard, Documents (BR11); giờ làm việc thứ Hai đến thứ Sáu 08:00–17:00 (FR02); token địa chỉ nhận email và token link xuất lịch (NFR05, NFR12); bốn mốc nhắc, email buổi sáng, email @mention đều bật.
  4. Hệ thống đăng nhập luôn và mở trang Schedule.
- **Luồng thay thế:**
  - 4a. Khách đến từ link mời (UC22): sau khi đăng ký, hệ thống quay lại trang lời mời để tham gia dự án.
- **Ngoại lệ:**
  - 2a. Email đã có tài khoản: báo "email đã được dùng", gợi ý đăng nhập hoặc quên mật khẩu.
  - 2b. Thiếu trường hoặc mật khẩu ngắn: báo lỗi theo trường, giữ dữ liệu đã nhập (trừ mật khẩu).
- **Hậu điều kiện:** Có tài khoản mới đang đăng nhập.
- **Liên quan:** FR01, FR02; BR09, BR11; NFR01. **Màn hình:** Đăng ký.

### UC02. Đăng nhập, đăng xuất

- **Tác nhân:** Khách (đăng nhập), Người dùng (đăng xuất).
- **Mô tả:** Vào và ra khỏi hệ thống; quên mật khẩu thì đặt lại qua email.
- **Tiền điều kiện:** Đăng nhập: có tài khoản. Đăng xuất: đang đăng nhập.
- **Luồng chính (đăng nhập):**
  1. Khách nhập email, mật khẩu, tùy chọn Remember me.
  2. Hệ thống đối chiếu mật khẩu băm và kiểm tra tài khoản không bị khóa (BR43).
  3. Hệ thống tạo lại session (chống session fixation) và mở trang Khách định vào, mặc định là Schedule.
- **Luồng chính (đăng xuất):**
  1. Người dùng chọn Log out ở menu avatar.
  2. Hệ thống hủy session, tạo lại CSRF token và về trang đăng nhập (NFR01).
- **Luồng thay thế:**
  - 1a. Quên mật khẩu: Khách nhập email, hệ thống gửi link đặt lại (có hạn dùng); mở link, nhập mật khẩu mới thì đăng nhập được. Email không tồn tại vẫn hiện cùng thông báo để không lộ ai có tài khoản.
- **Ngoại lệ:**
  - 2a. Sai email hoặc mật khẩu: báo chung "email hoặc mật khẩu không đúng", không nói sai phần nào.
  - 2b. Sai nhiều lần liên tiếp: tạm chặn thử lại trong một khoảng thời gian.
  - 2c. Tài khoản bị khóa: từ chối, báo tài khoản đã bị khóa.
- **Hậu điều kiện:** Đăng nhập: có session hợp lệ. Đăng xuất: session cũ không dùng được nữa.
- **Liên quan:** FR01; BR43; NFR01. **Màn hình:** Đăng nhập; menu avatar.

### UC03. Cập nhật hồ sơ, múi giờ, giờ làm việc từng ngày

- **Tác nhân:** Người dùng.
- **Mô tả:** Sửa thông tin cá nhân và giờ làm việc, thứ quyết định giờ "có sẵn", ô trống để xếp việc và giờ gửi email.
- **Tiền điều kiện:** Đã đăng nhập.
- **Luồng chính:**
  1. Người dùng mở Settings → tab hồ sơ và giờ làm việc.
  2. Người dùng sửa tên, email, mật khẩu (nhập mật khẩu cũ), múi giờ; bật tắt ngày làm bằng nút Mon…Sun và đặt giờ bắt đầu, kết thúc cho từng ngày làm.
  3. Hệ thống hiện số giờ từng ngày và tổng mỗi tuần ngay khi đổi.
  4. Người dùng lưu; hệ thống kiểm tra (bước 15 phút, kết thúc sau bắt đầu, email chưa ai dùng) rồi lưu `users` và `working_hours`.
- **Ngoại lệ:**
  - 4a. Giờ kết thúc không sau giờ bắt đầu, hoặc không theo bước 15 phút: báo lỗi ở ngày đó.
  - 4b. Mật khẩu cũ sai khi đổi mật khẩu: báo lỗi, không đổi gì.
- **Hậu điều kiện:** Giờ "có sẵn" (BR26), "Put in first free slot" (FR28), giờ gửi email (BR36, BR37) tính theo giờ làm việc mới; thời gian hiển thị theo múi giờ mới (NFR06).
- **Liên quan:** US23; FR02; BR26, BR36, BR37. **Màn hình:** Cài đặt (tab hồ sơ và giờ làm việc).

*(Hướng dẫn lần đầu ba bước: đã bỏ theo quyết định ngày 2026-10-29; mã của nó không còn trong bảng đánh số).*

---

## Việc

### UC04. Thêm việc hoặc mốc

- **Tác nhân:** Người dùng (việc cá nhân); Biên tập trở lên (việc dự án).
- **Mô tả:** Tự thêm một việc hoặc một mốc vào My tasks hoặc dự án; việc tự thêm không qua Inbox.
- **Tiền điều kiện:** Đã đăng nhập; với dự án: là Biên tập trở lên, dự án chưa lưu trữ.
- **Luồng chính:**
  1. Người dùng bấm Add task ở đầu My tasks hoặc trang dự án (thêm vào nhóm đầu), dòng Add task trong một nhóm, hoặc + Create → Task ở thanh trên (hộp thêm nhanh: tiêu đề, hạn, dự án, người phụ trách, Milestone).
  2. Người dùng gõ tiêu đề và nhấn Enter; ở List, Board, Timeline ô nhập được giữ dưới việc vừa tạo để thêm liên tục.
  3. Hệ thống kiểm tra tiêu đề (bắt buộc, tối đa 255 ký tự) và quyền.
  4. Hệ thống tạo việc `todo` (BR01): nhận section hoặc giá trị field của nhóm (BR09); ở dự án thì thuộc dự án đó và chưa giao ai; ở My tasks thì là việc cá nhân, người phụ trách là người tạo.
  5. Dòng mới hiện trong nhóm; hạn, người phụ trách, field, mô tả sửa sau trong panel (UC05).
- **Luồng thay thế:**
  - 1a. Chọn Milestone ở menu của nút Add task: hệ thống tạo mốc (`is_milestone`) ở nhóm đầu và mở panel để đặt hạn (BR07).
  - 1b. Bấm "Add task" trong một ngày của Calendar: việc có hạn là ngày đó (FR13).
  - 1c. Thêm ở dòng Add task của nhóm theo field single-select: việc mang giá trị field đó (FR15).
- **Ngoại lệ:**
  - 3a. Tiêu đề rỗng hoặc quá 255 ký tự: báo lỗi tại ô, không tạo.
  - 3b. Người Chỉ xem hoặc dự án đã lưu trữ: không có nút Add task; gọi thẳng thì 403.
- **Hậu điều kiện:** Có một việc `todo` mới trong đúng nhóm.
- **Liên quan:** US01, US03; FR03, FR07; BR01, BR07, BR09. **Màn hình:** My tasks, Chi tiết dự án, Calendar (tab).

### UC05. Xem, sửa chi tiết việc

- **Tác nhân:** Người dùng (việc cá nhân); Biên tập trở lên (sửa việc dự án), Chỉ xem (chỉ xem).
- **Mô tả:** Mở panel chi tiết để xem và sửa mọi thuộc tính của việc, hoặc sửa nhanh ngay trong dòng.
- **Tiền điều kiện:** Thấy được việc (BR05).
- **Luồng chính:**
  1. Người dùng bấm chỗ trống của dòng (hoặc tên việc ở thanh việc đang làm); panel mở bên phải, không rời trang.
  2. Người dùng sửa tiêu đề, mô tả, ngày bắt đầu, hạn (ngày, giờ), người phụ trách, dự án, section, giá trị field.
  3. Hệ thống tự lưu từng thay đổi sau khi kiểm tra quyền và dữ liệu; mọi view đang mở dùng chung dữ liệu nên thấy ngay (FR09).
- **Luồng thay thế:**
  - 2a. Sửa nhanh tên, hạn, dự án, giá trị field ngay trong ô của dòng (FR04).
  - 2b. Đặt người khác làm người phụ trách: việc thành `todo` của người đó, vào thẳng section đầu, cuối My tasks của họ, Inbox của họ có dòng "X assigned you this task"; tự đặt mình thì không có dòng (BR03, UC10); các khối giờ chưa bắt đầu của người cũ bị xóa và ngày kế hoạch về rỗng (BR30).
  - 2c. Đổi dự án hoặc chuyển về "Only me": áp dụng BR05 (người phụ trách, việc con, field, section, phụ thuộc, bình luận).
  - 2d. Dời hạn lên trước ngày bắt đầu, xóa hạn, hoặc ngày bắt đầu trùng ngày hạn: ngày bắt đầu tự bỏ (BR06); các mốc nhắc tính lại (BR36).
  - 2e. Menu "…" → Convert to milestone / Convert to task (BR07).
  - 2g. Mô tả: bấm vào ô Description ("What is this task about?") thì hiện thanh công cụ của editor Page (đậm, nghiêng, gạch, link, tô nổi, mã, danh sách, menu "/"); rời ô thì lưu. Máy chủ lọc HTML theo danh sách thẻ cho phép (bỏ script, thuộc tính sự kiện, link `javascript:`, ảnh ngoài); mô tả chữ thường cũ vẫn hiện đúng.
  - 2h. Estimate (hàng dưới Planned, không có ở mốc): bấm mở hộp chọn nhanh 15m, 30m, 45m, 1h, 1h 30m, 2h, 3h, 4h hoặc tự gõ (`45m`, `1h 15m`, từ 5 phút đến 24 giờ), Clear estimate; Planner, Schedule dùng làm độ dài (trống thì 1h).
  - 2i. Planned (việc của mình còn mở): bộ chọn hiện sẵn ô Planned time; chọn giờ là đặt khối giờ trên Schedule (UC26).
  - 2j. Hạn hiện bằng chữ Yesterday, Today, Tomorrow khi rơi vào ba ngày đó; quá hạn đỏ, hôm nay và ngày mai xanh lá (List, Board, Timeline, panel, việc con).
  - 2f. Bộ chọn ngày: đặt giờ bắt đầu cùng ngày bắt đầu (`start_time`) và mục Repeats ở chân bộ chọn (`daily`, `weekly:<thứ>`, `monthly`, `yearly`, `periodic:<n>`, BR06); Milestone chỉ có hàng Due date và Due time (chọn từ danh sách), không có Start date.
- **Ngoại lệ:**
  - 3c. Đặt Repeats khi việc chưa có hạn: 422 "Set a due date before making the task repeat.", giữ giá trị cũ (BR06).
  - 3a. Ngày bắt đầu sau hạn, người phụ trách không phải thành viên dự án, dữ liệu sai: 422, panel hiện lỗi tại trường và giữ giá trị cũ.
  - 3b. Người Chỉ xem: các ô ở chế độ chỉ đọc; gọi thẳng thì 403.
- **Hậu điều kiện:** Việc mang giá trị mới; các lần sửa liên tiếp trong 5 phút gộp thành một dòng History (BR39).
- **Liên quan:** US03, US05, US06; FR04, FR07, FR16; BR03, BR05, BR06, BR07, BR10. **Màn hình:** Chi tiết việc (panel).

### UC06. Hoàn thành, mở lại việc

- **Tác nhân:** Người dùng (việc cá nhân); Biên tập trở lên (việc dự án).
- **Mô tả:** Đánh dấu xong một việc, hoặc mở lại việc đã xong.
- **Tiền điều kiện:** Việc ở `todo` (hoàn thành) hoặc `done` (mở lại); có quyền sửa việc.
- **Luồng chính (hoàn thành):**
  1. Người dùng bấm vòng tròn ở dòng, Mark complete trong panel hoặc trên thanh việc đang làm.
  2. Hệ thống đổi `todo` → `done`, ghi `completed_at` (BR02).
  3. Hệ thống trả lại giờ (BR28): xóa khối chưa bắt đầu, cắt khối đang chạy về bây giờ (làm tròn lên 15 phút); hủy các mốc nhắc còn lại (BR36).
  4. Dòng hiện đã xong; số liệu Dashboard và "đã xếp" cập nhật.
- **Luồng chính (mở lại):**
  1. Người dùng bấm lại vòng tròn của việc đã xong.
  2. Hệ thống đổi `done` → `todo`, xóa `completed_at`; không khôi phục khối giờ đã xóa hoặc đã cắt (BR28).
- **Luồng thay thế:**
  - 1a. Việc đang bị chặn (BR08): vẫn hoàn thành được, không hỏi lại.
  - 1b. Việc có khối lỡ: hoàn thành từ menu của khối lỡ trên Schedule (UC27).
  - 2a. Việc lặp lại (`repeat`, BR06): hoàn thành thì hệ thống sinh lần kế tiếp (bản sao như Duplicate, cùng người phụ trách, hạn dời theo kiểu lặp tính theo múi giờ người phụ trách và giữ giờ, ngày bắt đầu dời cùng số ngày; `periodic` tính từ ngày xong); việc vừa xong thôi lặp; việc con cũng lặp (lần kế tiếp là việc con mới của cùng việc cha); `PATCH /tasks/{task}/status` trả kèm `next`.
- **Ngoại lệ:**
- **Hậu điều kiện:** Việc ở `done` (hoặc `todo` khi mở lại); việc chờ nó có thể hết bị chặn.
- **Liên quan:** US06, US24; FR05; BR02, BR08, BR28, BR36. **Màn hình:** My tasks, Chi tiết dự án, Chi tiết việc, Thanh trên, Schedule.

### UC07. Thêm, sửa việc con

- **Tác nhân:** Người dùng (việc cá nhân); Biên tập trở lên (việc dự án).
- **Mô tả:** Chia một việc thành các việc con một cấp, mỗi việc con có hạn và người được giao riêng.
- **Tiền điều kiện:** Việc cha là việc cấp trên (không phải việc con); có quyền sửa việc cha.
- **Luồng chính:**
  1. Người dùng bấm "Add subtask" trong panel, hoặc mở mũi tên của dòng trong List rồi bấm "Add subtask".
  2. Người dùng gõ tên, tùy chọn đặt hạn (ngày, giờ) và người được giao.
  3. Hệ thống kiểm tra (tên bắt buộc; người được giao là thành viên dự án, hoặc chính mình với việc cá nhân) và lưu việc con cùng dự án với việc cha (BR04).
  4. Dòng việc cha hiện số việc con đã xong trên tổng.
- **Luồng thay thế:**
  - 2a. Sửa tên, hạn, người được giao hoặc hoàn thành việc con ngay ở dòng thụt vào. Ở List: bấm đúng chữ tên thì sửa tại chỗ (Enter, Esc hoặc bấm ra ngoài là xong); bấm chỗ khác trên dòng hoặc nút › thì mở panel của việc con.
  - 1b. Board: thẻ có việc con hiện `n ⛓ ▾` ở chân thẻ (kèm số bình luận nếu có); bấm mở danh sách việc con ngay trên thẻ (hạn, avatar, sửa tên tại chỗ, rê chuột hiện nút đặt hạn); `+ Add subtask` mở dòng "Write a task name" kèm nút lịch và nút người phụ trách.
  - 1c. Biến một việc có sẵn thành việc con (2026-11-19, như Asana): menu "..." của panel › Convert to › Subtask mở thanh "Find a task" dưới thanh đầu panel; ô trống gợi ý việc cấp trên cùng nơi, gõ từ 2 ký tự thì tìm trong mọi việc người dùng thấy (việc con không hiện vì không làm việc cha được). Chọn một việc: hệ thống đặt việc cha, bỏ section (giữ ngày, kế hoạch, khối giờ), toast có Undo. Ở List và bảng trái Timeline: kéo một dòng thả vào nửa giữa dòng khác (viền xanh cả dòng) cũng làm như vậy.
  - 1d. Việc cha ở dự án khác (hoặc "Only me"): thanh hỏi một dòng "It goes to … with …" (Back / Move and convert); đồng ý thì việc chuyển sang nơi của việc cha như BR05 (mất field, phụ thuộc của nơi cũ) rồi thành việc con.
  - 1e. Bỏ làm việc con: menu "..." › Remove as subtask (hoặc Convert to › Task): việc vào section của việc cha cũ, ngay sau nó; ở List, Timeline kéo dòng việc con ra thả giữa các việc thì việc thành việc thường ở chỗ thả. History có dòng "Parent task", Restore this value được.
- **Ngoại lệ:**
  - 1a. Việc cha đã là việc con: không có "Add subtask" (chỉ một cấp).
  - 1f. Việc đem đi đã có việc con riêng: báo "This task has its own subtasks. Move or remove them first." (một cấp).
  - 1g. Không sửa được việc cha đã chọn, hoặc Biên tập không phải người tạo mà việc phải rời dự án: 422 kèm lý do, không đổi gì.
  - 3a. Giao cho người không thuộc dự án: 422.
- **Hậu điều kiện:** Có việc con mới (hoặc việc đã đổi việc cha); việc con được giao thì vào My tasks của người được giao kèm nhãn việc cha (BR04).
- **Liên quan:** US02; FR06; BR04. **Màn hình:** Chi tiết việc, My tasks (List), Chi tiết dự án (List).

### UC08. Nối, gỡ phụ thuộc giữa việc

- **Tác nhân:** Biên tập trở lên.
- **Mô tả:** Đặt việc A chờ việc B xong mới bắt đầu (kiểu FS), để cả nhóm thấy việc nào trễ kéo theo việc nào.
- **Tiền điều kiện:** Hai việc cùng một dự án chưa lưu trữ.
- **Luồng chính (trong panel):**
  1. Người dùng mở panel của việc A, dòng Dependencies → Add dependencies.
  2. Hệ thống liệt kê việc cùng dự án, bỏ chính A, việc đã nối và việc sẽ gây vòng lặp.
  3. Người dùng chọn B làm Blocked by (hoặc làm Blocking).
  4. Hệ thống kiểm tra lại ở máy chủ (cùng dự án, không tự nối, không trùng hay ngược, không vòng kể cả gián tiếp) và lưu liên kết (BR08).
  5. A hiện đồng hồ cát khi B chưa xong; nếu A bắt đầu vào hoặc trước hạn của B thì ngày và mũi tên tô đỏ, hệ thống không tự dời ngày.
- **Luồng thay thế:**
  - 1a. Trên Timeline: kéo chấm sau thanh của B thả lên thanh của A (FR14); bước 4–5 như trên.
  - 1b. Gỡ: bấm "x" ở dòng Blocked by / Blocking trong panel, hoặc bấm mũi tên trên Timeline.
  - 1c. Trên Timeline: bấm ô Blocked by (hoặc Blocking khi bật cột) để mở hộp: danh sách việc đang nối (bấm mở việc, ✕ để gỡ), ô tìm và danh sách việc nối được (như bước 2).
  - 1d. Chọn nhiều việc trên Timeline (Ctrl/Cmd+click) rồi bấm Create dependencies ở thanh nổi: nối theo thứ tự hàng, việc dưới chờ việc trên; cặp nào không hợp lệ thì bỏ qua và báo lý do.
- **Ngoại lệ:**
  - 4a. Nối gây vòng lặp, nối trùng hoặc khác dự án (gọi thẳng hoặc thả trên Timeline): 422, báo lý do, không lưu.
- **Hậu điều kiện:** Có (hoặc bỏ) một liên kết trong `task_dependencies`.
- **Liên quan:** US03, US12; FR07, FR14; BR08. **Màn hình:** Chi tiết việc, Timeline (tab dự án).

### UC09. Xóa việc

- **Tác nhân:** Người dùng (việc cá nhân); Chủ dự án và Biên tập (mọi việc của dự án, chốt 2026-11-24 như Asana).
- **Mô tả:** Xóa một việc; xóa là xóa mềm nên hoàn tác hoặc khôi phục được.
- **Tiền điều kiện:** Có quyền xóa việc (Bảng 2.3, BR14).
- **Luồng chính:**
  1. Người dùng chọn Delete task ở menu "…" của panel hoặc của dòng.
  2. Hệ thống xóa mềm việc cùng việc con, bình luận, tệp của nó trong một lô (BR41); gỡ liên kết phụ thuộc (BR08); khối giờ của việc không còn hiện trên Schedule.
  3. Hệ thống hiện "Task 'X' deleted · Undo" khoảng 6 giây (UC37).
- **Luồng thay thế:**
  - 3a. Bấm Undo khi thông báo còn hiện: việc và các mục cùng lô trở lại như cũ (UC37).
  - 3b. Phát hiện muộn: khôi phục từ Trash trong 30 ngày (UC40).
- **Ngoại lệ:**
  - 1b. Chỉ xem hoặc dự án đã lưu trữ: không có lựa chọn Delete; gọi thẳng thì 403. Biên tập xóa nhầm việc của người khác: Chủ dự án bấm Restore ở dòng "deleted the task" trong Activity (BR41).
- **Hậu điều kiện:** Việc nằm trong Trash; sự kiện `.ics` đã chuyển thành việc này chuyển lại được (BR32).
- **Liên quan:** US32, US04; FR04, FR39, FR42; BR08, BR14, BR32, BR41. **Màn hình:** Chi tiết việc, My tasks, Chi tiết dự án.

### UC10. Xem Inbox (thông báo)

- **Tác nhân:** Người dùng.
- **Mô tả:** Xem ở một chỗ những gì mới liên quan tới mình (việc email vừa thêm, việc được giao, việc mới từ lịch, bình luận, @mention, việc hết bị chặn) và mở việc từ thông báo. Inbox là hộp thông báo như Asana, không chứa việc chờ phân loại (2026-11-19).
- **Tiền điều kiện:** Đã đăng nhập.
- **Luồng chính:**
  1. Người dùng mở Inbox (thanh bên không có số đếm): một cột giữa, dòng nhóm Today / Past 7 days / Earlier theo lúc đến; dòng chưa đọc có chấm và chữ đậm.
  2. Người dùng chọn tab: Activity (mọi dòng chưa lưu trữ), Bookmarks, Archive, @Mentioned.
  3. Người dùng lọc và sắp xếp nếu cần: Filter theo Unread và theo loại (Email, Assigned to me, Calendar, Comments, Mentions, Unblocked), Sort mới nhất hoặc cũ nhất, Density.
  4. Người dùng bấm một dòng; hệ thống đánh dấu dòng đã đọc và mở việc đó (dòng gộp của nguồn lịch mở My tasks).
- **Luồng thay thế:**
  - 4a. Rê chuột vào dòng, bấm ⋯ chọn Mark as unread hoặc Mark as read.
  - 4b. Bấm Bookmark: dòng hiện ở tab Bookmarks.
  - 4c. Bấm Archive: dòng sang tab Archive, rời Activity.
  - 4d. Menu ⋯ của trang: Mark all as read, Archive all.
- **Hậu điều kiện:** Trạng thái đọc, Bookmark, Archive của dòng được lưu (`inbox_notifications`: `read_at`, `bookmarked_at`, `archived_at`); không có việc nào đổi trạng thái.
- **Liên quan:** US04, US05; FR08; BR03, BR16, BR32, BR33. **Màn hình:** Inbox, Chi tiết việc.

---

## Tổ chức việc

### UC11. Xem việc qua các view; tìm, lọc, sắp xếp, nhóm; kéo thả

- **Tác nhân:** Người dùng (My tasks); Chỉ xem trở lên (xem view dự án), Biên tập trở lên (kéo thả ở dự án).
- **Mô tả:** Xem việc dưới dạng List, Board, Calendar, Timeline; tìm, lọc, sắp xếp, nhóm; kéo thả để đổi section, giá trị field hoặc ngày.
- **Tiền điều kiện:** Đã đăng nhập; với dự án: là thành viên.
- **Luồng chính:**
  1. Người dùng mở My tasks hoặc một dự án, chọn một tab view.
  2. Hệ thống tải cấu hình của view (`views.config`: lọc, sắp xếp, nhóm, cột, việc con) và trả về việc người dùng được thấy (BR05); danh sách phân trang (NFR07).
  3. Người dùng gõ ô tìm theo tiêu đề, đổi Filter, Sort, Group.
  4. Hệ thống hiện kết quả mới. Ở My tasks cấu hình lưu ngay; ở dự án thay đổi chỉ là tạm, chỉ người đang xem thấy, cho tới khi Save view (UC12, BR11).
- **Luồng thay thế:**
  - 3a. Board: kéo thẻ sang cột khác thì đổi section hoặc giá trị field single-select của cột, trạng thái không đổi (BR09).
  - 3b. Calendar: kéo việc sang ngày khác thì dời ngày bắt đầu và hạn cùng số ngày, giữ giờ hạn; thả từ khay "No date" thì đặt hạn (BR06, FR13).
  - 3c. Timeline: kéo thân thanh dời cả hai ngày, kéo hai đầu đổi từng ngày (FR14).
  - 3d. List khi nhóm theo section hoặc field: kéo dòng giữa nhóm đổi giá trị đó (FR15).
  - 3e. Không dùng kéo thả: đổi section bằng ô chọn section, đổi ngày bằng bộ chọn ngày trong panel, đổi thứ tự bằng Move up / Move down (NFR09).
  - 3g. Sort là Custom order: kéo dòng (List, bảng trái Timeline) hoặc thẻ (Board) lên xuống thì đổi thứ tự, ở dự án cả nhóm thấy, ở My tasks chỉ mình thấy; sort khác thì báo cần chuyển sang Custom order (BR22).
  - 3h. Chọn nhiều (List, Board, Timeline; như Asana): Ctrl/Cmd+click dòng, thẻ, ô tên hoặc thanh để thêm hoặc bỏ; Shift+click chọn dải (List, Timeline; ở Board Shift+click mở panel); dòng chọn nền xanh, panel đóng; Esc không bỏ chọn. Thanh nổi đen "n tasks selected": (Timeline) Create dependencies (UC08), chuyển section hoặc dự án, giao người, đặt hạn, xóa (một Undo), `...` Mark complete, Copy task links, ✕ bỏ chọn. Kéo một việc đang chọn (List, Board) thì cả nhóm đổi section, field hoặc thứ tự.
  - 3i. Timeline: kéo một thanh đang chọn thì cả nhóm dời cùng số ngày, lưu một lần (`PATCH /tasks/dates`); nếu tạo thêm phụ thuộc bị ngược hoặc một việc có khối giờ sắp tới kết thúc sau hạn mới (BR25), hoặc máy chủ từ chối một việc, thì không việc nào dời; thông báo "n tasks rescheduled" kèm Undo. Hàng chọn nền xanh, thanh nền trắng viền xanh, trục ngày có dải xanh từ ngày đầu tới ngày cuối của nhóm.
  - 3j. Timeline: bấm bất kỳ chỗ nào trên ô trái của hàng mở panel; người phụ trách nằm trong cột Name (viền nét đứt khi chưa giao), bấm để giao.
  - 2a. View nhắc tới field đã bị xóa: bỏ cột và bộ lọc đó, sắp xếp và nhóm về mặc định (BR11).
- **Ngoại lệ:**
  - 3f. Người Chỉ xem: không kéo được; gọi thẳng thì 403 (US07).
  - 4a. Không có việc phù hợp: hiện trạng thái rỗng kèm nút xóa bộ lọc.
- **Hậu điều kiện:** Xem: không đổi dữ liệu. Kéo thả: việc mang section, field, ngày hoặc thứ tự mới.
- **Liên quan:** US06, US07, US08, US11, US12; FR09, FR10, FR11, FR13, FR14, FR15; BR05, BR06, BR09, BR11, BR22. **Màn hình:** My tasks, Chi tiết dự án (tab List, Board, Calendar, Timeline).

### UC12. Quản lý tab view, Options, Save view

- **Tác nhân:** Người dùng (My tasks); Biên tập trở lên (tab của dự án); Chỉ xem (chỉ thay đổi tạm).
- **Mô tả:** Thêm, đổi tên, xóa, sắp xếp tab; chỉnh Options của một view; ở dự án thì lưu cho cả nhóm hoặc bỏ thay đổi tạm.
- **Tiền điều kiện:** Đang mở My tasks hoặc một dự án.
- **Luồng chính:**
  1. Người dùng bấm "+" và chọn kiểu view (List, Board, Calendar, Documents, Page, Timeline của dự án; Dashboard, Messages tối đa một tab).
  2. Hệ thống tạo tab và mở ngay ô đổi tên; người dùng gõ tên, Enter.
  3. Người dùng mở Options, chỉnh Show/hide columns, Filters, Sorts, Groups, Subtasks (Options còn có Import CSV ở dự án, UC21, và Export CSV ở List, UC15).
  4. My tasks: hệ thống lưu ngay. Dự án: cuối panel hiện Save view và Revert to last save; người dùng bấm Save view.
  5. Hệ thống lưu `views.config`; mọi thành viên thấy cấu hình mới (BR11).
- **Luồng thay thế:**
  - 1a. Bấm tab đang mở: Rename, Remove, (dự án) Set as default; kéo tab để đổi thứ tự.
  - 4a. Bấm Revert to last save: bỏ thay đổi tạm, trở về bản đã lưu.
  - 1b. Chọn Dashboard hoặc Messages khi đã là tab: menu ghi "Already a tab", bấm vào mở tab đó.
- **Ngoại lệ:**
  - 1c. Remove tab List cuối cùng: không cho, 422.
  - 4b. Người Chỉ xem: không có Save view; thay đổi chỉ là tạm trên trình duyệt của mình.
- **Hậu điều kiện:** Tab và cấu hình đã lưu; xóa tab không xóa việc, tài liệu hay message (BR11).
- **Liên quan:** US10; FR12; BR11. **Màn hình:** Thanh tab, Panel Options của view.

### UC13. Thêm, đổi tên, xóa, sắp xếp section

- **Tác nhân:** Người dùng (My tasks); Biên tập trở lên (dự án).
- **Mô tả:** Quản lý section, tức các option của field Section, dùng làm cột Board và nhóm của List.
- **Tiền điều kiện:** View đang nhóm theo section, hoặc mở field Section.
- **Luồng chính:**
  1. Người dùng bấm Add section, gõ tên.
  2. Hệ thống thêm option vào field Section của nơi đó.
  3. Người dùng đổi tên tại chỗ (bấm vào tên) hoặc kéo để đổi thứ tự; hệ thống lưu ngay.
- **Luồng thay thế:**
  - 3a. Xóa section: hệ thống chuyển việc trong đó về section đầu tiên, xóa option và hiện thông báo Undo (BR09, BR40).
- **Ngoại lệ:**
  - 3b. Xóa section cuối cùng: không cho (luôn còn ít nhất một section).
  - 1a. Tên rỗng hoặc trùng: báo lỗi.
- **Hậu điều kiện:** Thứ tự option là thứ tự section; section xóa không vào Trash, chỉ Undo ngay được (BR41).
- **Liên quan:** US06, US07; FR15; BR09, BR40, BR41. **Màn hình:** My tasks, Chi tiết dự án (List, Board, Timeline).

### UC14. Thêm, sửa, xóa field

- **Tác nhân:** Người dùng (field cá nhân); Biên tập trở lên (field dự án).
- **Mô tả:** Tạo trường tùy chỉnh để phân loại việc (ví dụ Course), sửa tên và option, xóa field.
- **Tiền điều kiện:** Đang ở My tasks (field cá nhân) hoặc dự án (field dự án).
- **Luồng chính:**
  1. Người dùng bấm "+" cuối hàng tiêu đề của List, chọn một trong năm kiểu hoặc một mục trong **Saved fields** (mẫu thuộc tính chính mình đã lưu; field cùng tên đã có ở nơi này không hiện lại). Web không có thư viện field dựng sẵn (2026-11-05).
  2. Người dùng nhập tên và, với kiểu select, các option kèm màu.
  3. Hệ thống kiểm tra tên không trùng trong cùng chủ và tạo field; field thành một cột (FR16).
- **Luồng thay thế:**
  - 1a. Bấm tên cột → Edit field: đổi tên, thêm, sửa, bỏ option; việc đang chọn option bị bỏ thành trống (BR10).
  - 1b. Delete field: xác nhận; hệ thống xóa field cùng giá trị trên mọi việc, hiện Undo (BR40).
  - 1e. Save to my fields (menu `∨` của cột): hệ thống lưu tên, kiểu, các option kèm màu thành mẫu thuộc tính của người dùng (`field_templates`); trùng tên (không phân biệt hoa thường) thì cập nhật mẫu đó. Mẫu chỉ người lưu thấy, dùng được ở My tasks và mọi dự án; nút ✕ trong Saved fields xóa hẳn mẫu (field đã tạo từ mẫu không đổi).
- **Ngoại lệ:**
  - 3a. Tên trùng: báo lỗi.
  - 1c. Field hệ thống Section, Story points: không đổi tên, không xóa.
  - 1d. Đổi kiểu field: không có lựa chọn này (kiểu cố định sau khi tạo).
  - 1f. Lưu mẫu tên Section hoặc Story points: báo lỗi (đã có ở mọi dự án); quá 50 mẫu: báo lỗi, mời xóa bớt.
- **Hậu điều kiện:** Field cá nhân chỉ chủ thấy; field dự án mọi thành viên thấy (BR10).
- **Liên quan:** US09; FR16; BR10, BR40. **Màn hình:** Hộp Add field / Edit field, List.

### UC15. Xuất danh sách việc ra CSV

- **Tác nhân:** Người dùng (My tasks); Chỉ xem trở lên (dự án).
- **Mô tả:** Xuất đúng danh sách đang xem ra file CSV mở được bằng Excel.
- **Tiền điều kiện:** Đang mở một view List.
- **Luồng chính:**
  1. Người dùng mở Options của view List, chọn Export CSV; hộp nhỏ hỏi Rows (Current view / All tasks), Columns (Shown / All), Include subtasks; bấm Export.
  2. Hệ thống lấy việc theo Rows (Current view: khớp bộ lọc, kể cả thay đổi tạm ở dự án; All tasks: mọi việc của nơi đó), theo sắp xếp hiện tại, không chỉ trang đang xem; cột theo Columns (Shown: cột đang hiện; All: mọi cột); Include subtasks thì việc con thành dòng riêng kèm cột Parent task (BR12); không xuất cột Planned.
  3. Hệ thống ghi file UTF-8 có BOM, ngày giờ ISO 8601 theo múi giờ người dùng; ô bắt đầu bằng `=`, `+`, `-`, `@` thêm dấu nháy đơn ở đầu.
  4. Trình duyệt tải file tên gồm tên nơi xuất và ngày.
- **Ngoại lệ:**
  - 2a. Không có việc nào: vẫn xuất file chỉ có dòng tiêu đề cột.
- **Hậu điều kiện:** Không đổi dữ liệu.
- **Liên quan:** US13; FR17; BR12. **Màn hình:** My tasks, Chi tiết dự án (List).

---

## Dự án

### UC16. Tạo, sửa, lưu trữ, xóa dự án

- **Tác nhân:** Người dùng (tạo); Chủ dự án (sửa, lưu trữ, xóa).
- **Mô tả:** Tạo dự án trống hoặc từ một mẫu dự án người dùng đã tự lưu; lưu một dự án thành mẫu; đổi tên; lưu trữ để chỉ đọc; xóa.
- **Tiền điều kiện:** Đã đăng nhập; sửa, lưu trữ, xóa: là Chủ dự án.
- **Luồng chính (tạo):**
  1. Người dùng bấm New project, nhập tên, ở Start from chọn Blank hoặc một mẫu của mình (thẻ mẫu hiện section, field, mốc).
  2. Hệ thống tạo dự án, đặt người tạo là Chủ dự án (`project_members.role = owner`), tạo field Section, field Story points và các tab List, Board, Timeline, Calendar, Dashboard, Documents, Messages (BR09, BR11, BR38).
  3. Blank: một section Untitled section và các tab mặc định. Từ mẫu: section (giữ màu), field dự án, tab đã lưu kèm cấu hình (id field đổi sang field mới) và các mốc chưa có hạn của mẫu (BR19).
  4. Hệ thống mở trang dự án.
- **Luồng thay thế:**
  - 1a. Đổi tên: Chủ dự án sửa tên ở đầu trang dự án.
  - 1b. Lưu trữ: dự án thành chỉ đọc, xếp cuối danh sách, bỏ khỏi mục Starred (BR15); bỏ lưu trữ thì trở lại như cũ.
  - 1c. Xóa: xác nhận; hệ thống xóa mềm dự án cùng việc, message trong một lô, hiện Undo; dự án vào Trash 30 ngày (BR14, BR41).
  - 1f. Save as template (nút ở đầu trang dự án, mọi thành viên): người dùng đặt tên; hệ thống lưu section, field dự án, tab đã lưu, tên các mốc thành mẫu của người đó (`project_templates`), không chép việc, thành viên, tệp, Page ghim; trùng tên thì cập nhật mẫu đó.
  - 1g. Xóa mẫu: nút thùng rác trên thẻ mẫu ở Start from, hỏi xác nhận, xóa hẳn (dự án đã tạo từ mẫu không đổi).
- **Ngoại lệ:**
  - 1d. Tên rỗng hoặc quá 100 ký tự: báo lỗi.
  - 1e. Không phải Chủ dự án: không có lựa chọn sửa, lưu trữ, xóa; gọi thẳng thì 403.
  - 1h. Mẫu không phải của mình (hoặc giá trị `course` cũ): báo lỗi "Start from Blank or one of your templates."; người không là thành viên lưu mẫu từ dự án: 403.
- **Hậu điều kiện:** Dự án mới có đúng một Chủ dự án (BR13); hoặc dự án đã đổi tên, lưu trữ, nằm trong Trash.
- **Liên quan:** US14; FR18; BR09, BR11, BR13, BR14, BR15, BR19, BR41. **Màn hình:** Danh sách dự án, hộp New project, Chi tiết dự án (Save as template).

### UC17. Mời, thu hồi lời mời, đổi vai trò, gỡ thành viên

- **Tác nhân:** Chủ dự án.
- **Mô tả:** Đưa người vào dự án bằng email bất kỳ hoặc invite link, quản lý vai trò và thành viên.
- **Tiền điều kiện:** Là Chủ dự án của dự án chưa lưu trữ.
- **Luồng chính (mời theo email):**
  1. Chủ dự án bấm Share, nhập một hoặc nhiều email, chọn vai trò Biên tập hoặc Chỉ xem, bấm Invite.
  2. Hệ thống bỏ email đã là thành viên hoặc đang có lời mời chờ. Email đã có tài khoản: thêm thẳng vào dự án với vai trò đã chọn, gửi email "X added you to Y" và tạo dòng `added` ở Inbox của người đó (2026-11-21, như Asana). Email chưa có tài khoản: tạo lời mời (token, hạn 7 ngày) và gửi email có link (BR17).
  3. Người được thêm hiện ngay trong "Who has access"; lời mời hiện trong mục "Pending invitations" của hộp Share.
- **Luồng thay thế:**
  - 1a. Invite link: Chủ dự án bật link cho một vai trò, bấm Copy link; tắt link hoặc tạo lại link thì link cũ ngừng hoạt động.
  - 3a. Thu hồi: bấm Revoke ở một lời mời đang chờ; link trong email không dùng được nữa.
  - 1b. Đổi vai trò của một thành viên giữa Biên tập và Chỉ xem.
  - 1c. Gỡ thành viên: xác nhận; người đó mất quyền vào dự án ngay; việc đang giao cho họ về chưa giao, khối giờ chưa bắt đầu của họ cho các việc đó bị xóa và ngày kế hoạch về rỗng (BR13, BR30).
- **Ngoại lệ:**
  - 2a. Email sai định dạng: báo lỗi ở email đó, các email khác vẫn mời.
  - 2c. Tắt đăng ký (dùng nội bộ) mà email chưa có tài khoản: không tạo lời mời, báo nhờ quản trị viên tạo tài khoản rồi mời lại.
  - 1d. Gỡ hoặc hạ vai trò Chủ dự án duy nhất: không cho (BR13).
  - 2b. Gửi email lỗi: lời mời vẫn được tạo, báo không gửi được và gợi ý gửi link trực tiếp.
- **Hậu điều kiện:** Có thành viên mới, lời mời chờ, link đang bật, hoặc thành viên đã đổi vai trò, đã bị gỡ.
- **Liên quan:** US14; FR19; BR13, BR17, BR42. **Màn hình:** Hộp Share (thêm invite link, Pending invitations).

### UC18. Tìm, lọc, sắp xếp danh sách dự án; gắn sao

- **Tác nhân:** Người dùng (Chỉ xem trở lên ở từng dự án).
- **Mô tả:** Tìm dự án và gắn sao để dự án hay dùng hiện trên thanh bên.
- **Tiền điều kiện:** Đã đăng nhập.
- **Luồng chính:**
  1. Người dùng mở Projects; hệ thống liệt kê dự án mình là thành viên.
  2. Người dùng tìm theo tên; lọc Owner, Your role, Status, Starred; sắp xếp Name, Due soonest, Progress (dự án lưu trữ xếp cuối).
  3. Người dùng bấm sao ở một dòng; hệ thống lưu `starred` riêng của mình, dự án hiện trong mục Starred của thanh bên.
- **Luồng thay thế:**
  - 3a. Bấm sao lần nữa: gỡ khỏi Starred.
- **Ngoại lệ:**
  - 3b. Dự án đã lưu trữ: không có nút sao.
  - 2a. Không có dự án phù hợp: thông báo kèm Clear.
- **Hậu điều kiện:** Dấu sao không ảnh hưởng thành viên khác.
- **Liên quan:** US17; FR22. **Màn hình:** Danh sách dự án, Thanh bên.

### UC19. Bình luận trong việc

- **Tác nhân:** Biên tập trở lên (viết); Chỉ xem (đọc).
- **Mô tả:** Trao đổi ngay trong một việc dự án, nhắc tên đồng đội bằng @mention.
- **Tiền điều kiện:** Việc thuộc một dự án chưa lưu trữ.
- **Luồng chính:**
  1. Người dùng mở panel, cuộn tới Comments, gõ nội dung; gõ "@" kèm đầu tên thì chọn thành viên.
  2. Người dùng bấm Comment hoặc Ctrl+Enter.
  3. Hệ thống kiểm tra nội dung không rỗng, người được nhắc là thành viên hiện tại, lưu bình luận kèm `mentions` (BR16).
  4. Bình luận hiện cuối danh sách; người được báo sẽ thấy trong email @mention hoặc email buổi sáng (BR16, BR37).
- **Luồng thay thế:**
  - 3a. Sửa bình luận của mình: lưu, ghi `edited_at`, hiện "(edited)".
  - 3b. Xóa bình luận của mình: xóa mềm, hiện Undo (BR40).
- **Ngoại lệ:**
  - 3c. Nội dung rỗng: không gửi.
  - 1a. Người Chỉ xem, dự án đã lưu trữ, việc cá nhân: không có ô bình luận; gọi thẳng thì 403.
- **Hậu điều kiện:** Bình luận lưu theo việc; chuyển việc sang dự án khác thì bình luận đi theo (BR16).
- **Liên quan:** US18; FR23; BR16. **Màn hình:** Chi tiết việc (Comments).

### UC20. Gửi, trả lời, xóa message của dự án

- **Tác nhân:** Biên tập trở lên (viết); Chỉ xem (đọc).
- **Mô tả:** Gửi thông báo chung cho cả nhóm theo chủ đề, trả lời ngay bên dưới để chủ đề không bị trôi.
- **Tiền điều kiện:** Là thành viên dự án chưa lưu trữ.
- **Luồng chính:**
  1. Người dùng mở tab Messages, bấm "Send message to members".
  2. Người dùng nhập Subject (bắt buộc, tối đa 255 ký tự) và nội dung (bắt buộc, có @mention), bấm Send.
  3. Hệ thống lưu message, đặt `last_activity_at`; message lên đầu danh sách; mọi thành viên được báo (BR16).
- **Luồng thay thế:**
  - 1a. Trả lời: gõ vào ô trả lời dưới message (cùng ô bình luận của UC19); `last_activity_at` cập nhật nên message lên đầu.
  - 1b. Người viết xóa message: xác nhận; hệ thống xóa mềm message kèm trả lời trong một lô, hiện Undo; message vào Trash (BR41).
- **Ngoại lệ:**
  - 2a. Thiếu Subject hoặc nội dung: báo lỗi tại ô.
  - 1c. Người Chỉ xem: chỉ đọc; gọi thẳng thì 403.
- **Hậu điều kiện:** Message và trả lời lưu theo dự án.
- **Liên quan:** US19; FR24; BR16, BR41. **Màn hình:** Messages (tab dự án).

### UC21. Nhập việc từ CSV vào dự án

- **Tác nhân:** Biên tập trở lên.
- **Mô tả:** Chuyển bảng phân công từ Google Sheet sang dự án: xem trước, ghép cột, báo lỗi rồi mới nhập; cả lần nhập hoàn tác được.
- **Tiền điều kiện:** Dự án chưa lưu trữ; có file CSV (tối đa 1 MB, 500 dòng).
- **Luồng chính:**
  1. Người dùng mở Options của một view dự án, chọn Import CSV; hộp thoại mở, người dùng tải file lên hoặc dán nội dung, bấm Map CSV headers.
  2. Hệ thống đọc file (UTF-8, dấu phẩy hoặc chấm phẩy, dòng đầu là tên cột) và tự ghép cột với Title, Assignee, Due date, Section, Description, Story points theo tên cột.
  3. Hệ thống hiện xem trước trong hộp thoại: cột trái là bảng ghép cột (đổi được), cột phải là bảng xem trước từng dòng kèm lỗi nếu có, danh sách section sẽ được tạo mới, số dòng hợp lệ.
  4. Người dùng chỉnh ghép cột nếu cần, bấm Import.
  5. Hệ thống kiểm tra lại, trong một giao dịch tạo việc `todo` cho mọi dòng hợp lệ (vào thẳng My tasks, không có dòng Inbox) với chung một `batch_id`, tạo section mới nếu cần (BR18).
  6. Hệ thống hiện "n tasks imported · Undo" và mở List của dự án.
- **Luồng thay thế:**
  - 6a. Bấm Undo khi thông báo còn hiện, hoặc Undo import ở dòng Activity của lần nhập (người nhập hoặc Chủ dự án): xóa mềm cả lô vào Trash (BR40).
  - 4a. Đổi ghép cột: hệ thống kiểm tra lại các dòng ngay.
- **Ngoại lệ:**
  - 2a. File quá lớn, quá 500 dòng, không đọc được, thiếu cột Title: báo lỗi, không sang bước ghép cột.
  - 3a. Dòng lỗi (thiếu tiêu đề, tiêu đề quá 255 ký tự, ngày sai định dạng, email không phải thành viên hoặc là thành viên Chỉ xem, Story points âm): đánh dấu và bỏ qua khi nhập.
  - 4b. Không có dòng hợp lệ nào: nút Import bị tắt.
- **Hậu điều kiện:** Các việc mới thuộc dự án; nhật ký có một dòng Import CSV kèm `batch_id`.
- **Liên quan:** US15; FR20; BR18, BR40. **Màn hình:** Hộp Import CSV (từ panel Options).

### UC22. Tham gia dự án qua lời mời

- **Tác nhân:** Khách, Người dùng.
- **Mô tả:** Người được mời mở link trong email hoặc invite link (thường gửi qua Zalo) để vào thẳng dự án.
- **Tiền điều kiện:** Có link mời.
- **Luồng chính:**
  1. Người dùng mở link `/invitations/{token}` khi đã đăng nhập.
  2. Hệ thống kiểm tra token: còn hiệu lực, dự án chưa lưu trữ hoặc bị xóa; lời mời theo email thì email của tài khoản phải khớp (BR17).
  3. Hệ thống hiện tên dự án, người mời, vai trò, nút Join.
  4. Người dùng bấm Join; hệ thống thêm vào `project_members` với vai trò của lời mời, đánh dấu lời mời theo email là đã dùng, ghi nhật ký.
  5. Hệ thống mở trang dự án.
- **Luồng thay thế:**
  - 1a. Khách chưa đăng nhập: hệ thống chuyển tới đăng nhập hoặc đăng ký (UC01, UC02; email điền sẵn nếu là lời mời theo email), xong thì quay lại bước 2. Tắt đăng ký thì chỉ còn đăng nhập, trang gợi ý nhờ quản trị viên tạo tài khoản.
  - 2a. Đã là thành viên: mở thẳng dự án, vai trò không đổi.
- **Ngoại lệ:**
  - 2b. Token không tồn tại, đã bị thu hồi, hết hạn hoặc đã dùng: báo rõ lý do, gợi ý xin link mới từ người mời.
  - 2c. Email của tài khoản khác email được mời: báo lời mời gửi cho địa chỉ nào, gợi ý đăng nhập đúng tài khoản hoặc xin invite link.
  - 2d. Dự án đã lưu trữ hoặc đã xóa: báo không tham gia được.
  - 6a. Leave project (2026-11-21): thành viên không phải Chủ dự án chọn Leave project ở menu ⌄ của dự án, xác nhận; hệ quả như bị gỡ (việc về chưa giao, UC17 1c), về trang Projects; không có Undo (đã mất quyền, Chủ dự án thêm lại). Chủ dự án không có mục này; gọi thẳng thì báo lỗi.
- **Hậu điều kiện:** Người dùng là thành viên dự án với vai trò của lời mời (hoặc đã rời dự án).
- **Liên quan:** US16; FR19, FR21; BR13, BR17. **Màn hình:** Trang lời mời, Đăng nhập, Đăng ký.

---

## Tài liệu

### UC23. Quản lý tệp và link

- **Tác nhân:** Người dùng (My tasks, việc của mình); Biên tập trở lên (dự án); Chỉ xem (chỉ xem).
- **Mô tả:** Gom tệp, link của việc, page, dự án hoặc My tasks vào tab Documents; đặt field để gom theo môn học.
- **Tiền điều kiện:** Có quyền với nơi chứa tài liệu.
- **Luồng chính:**
  1. Người dùng mở tab Documents (hoặc mục tệp và link trong panel việc), bấm Add → Upload a file, hoặc thả tệp vào trang.
  2. Hệ thống kiểm tra loại, dung lượng tệp, lưu tệp và tạo bản ghi `attachments` thuộc đúng một nơi (BR20).
  3. Tệp hiện trong Documents (dạng thẻ hoặc danh sách) với File name, Attached by, File type, Attached to, Last modified.
- **Luồng thay thế:**
  - 1a. Add a link: nhập địa chỉ (chỉ http, https) và tên.
  - 3b. Lọc theo loại tệp, nguồn, người gắn (My tasks thêm dự án); nhóm, sắp xếp theo người gắn hoặc dự án.
  - 1c. Attach a page (Attachments trong panel): chọn Page cá nhân của mình hoặc Page của chính dự án của việc; lưu thành liên kết tới Page (`/pages/{id}/view`). Gắn là chia sẻ chỉ đọc: ai xem được việc thì đọc được Page; chủ Page bấm liên kết thì về chỗ soạn; gỡ tệp đính kèm là thôi chia sẻ.
  - 3c. Xóa tệp hoặc link: xóa mềm, hiện Undo, vào Trash (BR41).
- **Ngoại lệ:**
  - 2a. Tệp sai loại hoặc quá lớn; link không phải http, https: báo lỗi, không lưu.
  - 1d. Gắn Page của dự án khác, hoặc Page cá nhân của người khác (kể cả đã được chia sẻ cho mình): 403.
  - 1b. Người Chỉ xem ở dự án: không có Add, không xóa; gọi thẳng thì 403.
- **Hậu điều kiện:** Tài liệu thuộc đúng một nơi và hiện ở Documents của nơi đó.
- **Liên quan:** US20; FR25; BR20, BR41. **Màn hình:** Documents (tab), Chi tiết việc.

### UC24. Tạo, soạn, xóa page; ghim thành tab

- **Tác nhân:** Người dùng (My tasks); Biên tập trở lên (soạn ở dự án); Chỉ xem (đọc).
- **Mô tả:** Viết ghi chú dài (biên bản họp, ghi chú bài giảng) bằng editor; ghim page hay dùng lên thanh tab.
- **Tiền điều kiện:** Có quyền với nơi chứa page.
- **Luồng chính:**
  1. Người dùng bấm Add → New page trong Documents.
  2. Hệ thống tạo page, mở editor toàn khung với mẫu Lecture notes, Group meeting notes, Blank page.
  3. Người dùng soạn tiêu đề, icon, nội dung (đoạn văn, H1–H3, danh sách, checklist, bảng, ảnh, tệp, link, menu "/"); hệ thống tự lưu; khung Outline cập nhật theo tiêu đề.
  4. Người dùng chọn Pin to tab; hệ thống thêm một tab Page trỏ tới page (BR20).
- **Luồng thay thế:**
  - 3a. Người khác đang mở page ở chế độ sửa: đầu page hiện "X is editing this page"; vẫn sửa được, lần lưu sau ghi đè, bản cũ lấy lại ở History (BR21, UC38).
  - 4a. Remove from tabs: chỉ bỏ ghim, page vẫn còn.
  - 1b. Documents của dự án → Add page: gắn một Page cá nhân của mình vào dự án dưới dạng liên kết; Page vẫn thuộc mình, thành viên dự án đọc được (chỉ đọc) qua liên kết (UC23 1c).
  - 4b. Delete page: hệ thống xóa mềm page kèm tệp của page, bỏ các tab ghim nó, hiện Undo; page vào Trash (BR20, BR41).
  - 4c. Move to (2026-11-21): menu ⋯ của page → Move to › dự án mình là Biên tập trở lên (chưa lưu trữ) hoặc My files (chỉ người tạo page); ảnh, tệp trong page đi theo; bình luận giữ nguyên, ẩn khi page ở My files; tab ghim ở nơi cũ bị gỡ; liên kết Add page tới page đó ở nơi mới bị gỡ (trùng); Category về trống; toast có Undo (một lô nhật ký, dòng `moved`).
  - 1c. Tải tệp `.md` lên Documents (2026-11-21): mỗi tệp thành một page (tiêu đề là dòng `# ...` đầu tệp, không có thì tên tệp); một tệp thì mở page luôn.
  - 3c. Dán chữ Markdown hoặc công thức LaTeX (`$x$`, `$$x$$`, `\(x\)`, `\[x\]`): ra định dạng; menu "/" có Equation, Inline equation; bấm công thức để sửa (2026-11-22).
- **Ngoại lệ:**
  - 3b. Mất kết nối khi tự lưu: báo chưa lưu được và thử lại; không mất nội dung đang gõ.
  - 1a. Người Chỉ xem: mở page ở chế độ đọc.
- **Hậu điều kiện:** Page lưu nội dung mới nhất; mỗi lần lưu (gộp 5 phút) là một dòng History (BR39).
- **Liên quan:** US20; FR26; BR20, BR39, BR21. **Màn hình:** Page, Documents, Thanh tab.

---

## Lập kế hoạch

### UC25. Xem Planner và Schedule (Day, Week, Month)

- **Tác nhân:** Người dùng.
- **Mô tả:** Xem cùng lúc việc cần lên kế hoạch, kế hoạch theo ngày, khối giờ đã xếp, giờ bận từ lịch ngoài và hạn chót, để trả lời "ngày nào kín, ngày nào trống, hôm nay làm gì, lúc nào".
- **Tiền điều kiện:** Đã đăng nhập (Schedule là màn mở mặc định).
- **Luồng chính:**
  1. Người dùng mở Schedule (`/schedule`, `/` chuyển tới đây) ở chế độ đã nhớ lần trước, chuyển Day / Week / Month bằng nút icon ở đầu trang; hoặc mở Planner (`/planner`) ở thanh bên.
  2. Hệ thống tải trong khoảng đang xem (NFR07): khối giờ của người dùng; sự kiện `.ics` chưa ẩn (sự kiện có độ dài là khối bận chỉ đọc nền trung tính, sự kiện kiểu hạn nằm trong huy hiệu hạn ⚑ hoặc phần hạn của Planner); việc có ngày kế hoạch; hạn của việc (FR27, FR33, BR35).
  3. Planner: hệ thống hiện cột From previous days (chỉ khi có việc cần lên lại kế hoạch) và 15 cột ngày từ hôm nay (màn hẹp 5), cuộn tới cột cuối thì tự thêm 7 ngày; khay Unscheduled (n) mở từ nút ở đầu trang. Đầu cột có icon mặt trời (hôm nay) hoặc Today, Tomorrow, thứ kèm ngày, "Planned / Available" dạng `1h 30m / 8h` và số việc khi trên 5; thân cột có ba phần: chưa có giờ (việc có ngày kế hoạch), có giờ (khối giờ và sự kiện bận theo giờ), hạn (FR31, BR26, BR30).
  4. Day, Week, Month: hệ thống hiện lưới (24 giờ ở Day, Week) và khay Unscheduled (n) mở từ nút ở đầu trang (việc `todo` chưa có khối giờ hoặc ngày kế hoạch từ hôm nay; việc lỡ lên đầu); không hiện Planned / Available, không có hàng Due và hàng cả ngày: việc có ngày kế hoạch chưa có giờ tự xếp vào đầu giờ làm việc, hạn của ngày là huy hiệu cờ ⚑ tròn không số ở tiêu đề mỗi ngày (danh sách hạn ở tooltip); nhãn Start/End giờ làm việc, phần đã qua của hôm nay tô mờ, việc tự xếp tràn quá End gạch đỏ kèm huy hiệu `! n` ở đầu cột; không lùi về quá khứ, nút mặt trời thay Today; Month chỉ hiện kế hoạch (khối giờ, `planned_on`) và lịch bận `.ics`, không hiện thẻ hạn (FR27).
  5. Khối chồng sự kiện bận hoặc khối khác có viền đỏ, huy hiệu, chú thích (BR24); khối kết thúc sau hạn (việc đã quá hạn, hoặc hạn bị đổi sớm hơn sau khi đã có khối) có cảnh báo đỏ "late" (BR25).
  6. Thanh trên hiện việc có khối đang chạy kèm thời gian còn lại, hoặc "Next" và khối kế tiếp (BR29, FR30).
- **Luồng thay thế:**
  - 3a. Planner, phần hạn: hiện cả sự kiện lịch có hạn (chỉ để xem; bấm sự kiện mở menu Convert to task, Hide, UC30; sự kiện cả ngày nằm cuối nhóm việc trong ngày); việc có kế hoạch ngày khác vẫn hiện ở ngày hạn và không tính vào Planned (BR30).
  - 3b. Mỗi dòng (cột ngày rộng 300px, như Super Productivity): tiêu đề xuống dòng đầy đủ; nhãn chữ mờ kèm icon (chấm màu và tên dự án, việc cá nhân không ghi; Calendar; Missed, After due chữ đỏ); số thời lượng căn phải: dòng việc là ước lượng của việc, bấm để sửa (kể cả dòng Missed và dòng hạn; chưa có thì "–"), khối giờ là độ dài khối (UC26, UC27), sự kiện bận chỉ xem. Đầu cột ghi "Planned: … / Available: …".
  - 4a. Khay Unscheduled: Filters theo dự án, nguồn lịch; Sort Due date, Alphabetical, Project (không lưu qua lần tải trang); Reschedule all; nút "Put in first free slot" ở mỗi dòng; việc lỡ có nhãn Missed.
  - 4b. Có khối lỡ: thanh xử lý khối lỡ hiện phía trên lưới, huy hiệu "n missed" (UC27).
  - 6a. Bấm tên việc trên thanh trên: mở panel chi tiết ngay tại trang (UC05).
- **Ngoại lệ:**
  - 2a. Nguồn lịch đang lỗi đồng bộ: vẫn hiện sự kiện của lần đồng bộ thành công gần nhất (BR31, NFR08).
- **Hậu điều kiện:** Không đổi dữ liệu.
  - 4c. Ngăn "Schedule day panel" ở thanh trên (nút không có ở trang Schedule; rộng 440px, nhớ trạng thái mở): lưới Day trong iframe (`/schedule?view=day&embed=1`) với khối bận, kéo khối; ngăn loại trừ ngăn Lịch.
- **Liên quan:** US21, US23, US25; FR27, FR29, FR30, FR33, FR31; BR24–BR27, BR29, BR30, BR35. **Màn hình:** Planner, Schedule, Thanh trên.

### UC26. Lên kế hoạch cho việc: đặt ngày kế hoạch, xếp vào khung giờ

- **Tác nhân:** Người dùng.
- **Mô tả:** Đặt một việc vào một ngày (kế hoạch theo ngày, chưa có giờ) hoặc kéo vào lưới giờ để tạo khối giờ (time-blocking). Hạn không bao giờ tự dời theo kế hoạch (BR30).
- **Tiền điều kiện:** Việc ở `todo` (chưa `done`), không phải mốc; người dùng là người phụ trách (việc con cũng được, BR04).
- **Luồng chính (khung giờ):**
  1. Người dùng kéo việc từ khay Unscheduled thả vào một ô của lưới giờ (Day, Week), hoặc kéo từ List, Board, Calendar, Planner thả vào giờ trong ngăn "Schedule day panel".
  2. Máy chủ kiểm tra quyền, việc ở `todo`, giờ kết thúc sau giờ bắt đầu (BR23) và không sau hạn (BR25).
  3. Hệ thống lưu khối giờ bắt đầu tại ô thả, dài bằng ước tính (mặc định 60 phút khi chưa ước tính), thuộc người dùng (FR28); ngày kế hoạch của việc (nếu có) về rỗng (BR30).
  4. Hệ thống trả về khối kèm cảnh báo nếu chồng sự kiện bận chưa ẩn hoặc khối khác (BR24); khối vẫn được lưu.
  5. Việc rời khay Unscheduled (đã có khối); Planned của Planner cập nhật (BR26).
- **Luồng chính (ngày kế hoạch, Planner):**
  1. Người dùng kéo việc từ khay Unscheduled, từ cột ngày khác hoặc từ From previous days vào một cột ngày (hoặc thả vào ô ngày của Month); hoặc bấm "+ Add" ở phần chưa có giờ, nhập tiêu đề, chọn chip dự án, ô Estimate rồi Enter (hộp vẫn mở cho việc kế tiếp).
  2. Máy chủ kiểm tra quyền, người phụ trách, việc `todo`, không phải mốc, ngày kế hoạch trước hạn trừ việc đã quá hạn (BR30).
  3. Hệ thống lưu `planned_on` = ngày của cột (việc mới tạo từ "+ Add" thuộc My tasks hoặc dự án đã chọn); Planned của cột cộng ước tính của việc (BR26, FR31).
- **Luồng thay thế:**
  - 1a. Không dùng chuột: bấm "Put in first free slot" ở dòng của khay Unscheduled; hệ thống tìm ô trống đầu tiên dài bằng ước tính (mặc định 60 phút) theo BR23 (từ bây giờ, trong giờ làm việc, không chồng sự kiện bận chưa ẩn hay khối khác, kết thúc trước hạn; mốc cuối là 14 ngày tới hoặc hạn, cái nào trước).
  - 1d. Việc đã có khối: thêm một khối nữa (một việc nhiều khối, BR23).
  - 1e. Rê chuột vào ô trống của lưới hiện khung "+ click to create task" kèm giờ (bước 15 phút); người dùng bấm, gõ tiêu đề: hệ thống tạo việc `todo` vào My tasks kèm khối bắt đầu tại ô, dài bằng ước tính (mặc định 60 phút) (US21, FR28).
  - 1f. Kéo việc có ngày kế hoạch (tự xếp ở đầu giờ làm việc) sang giờ khác trên lưới: gán giờ, tạo khối như luồng khung giờ và xóa ngày kế hoạch (BR30).
  - 2a. Việc đã quá hạn: vẫn xếp được (khối hoặc ngày), kèm cảnh báo đỏ "late" (BR25, BR30).
- **Ngoại lệ:**
  - 2b. Việc không ở `todo` (đã `done`), là mốc, là việc con (khi đặt ngày), người dùng không phải người phụ trách, giờ không hợp lệ, không đủ quyền: từ chối, khối bị trả về chỗ cũ, báo lỗi.
  - 2c. Khối kết thúc sau hạn, hoặc ngày kế hoạch không trước hạn (việc chưa quá hạn): từ chối (422), khối trả về chỗ cũ, báo lỗi (BR25, BR30).
  - 1g. Không còn ô trống trong khoảng tìm (nút "Put in first free slot"): báo "No free slot before the due date" (việc có hạn) hoặc không có ô trong 14 ngày tới, gợi ý kéo tay (BR23).
- **Hậu điều kiện:** Việc có thêm một khối giờ và `planned_on` rỗng, hoặc có `planned_on` (không có giờ).
- **Liên quan:** US21, US22, US23; FR27, FR28, FR29, FR31; BR07, BR23, BR24, BR25, BR26, BR30. **Màn hình:** Planner, Schedule, Thanh trên (ngăn Schedule day panel).

### UC27. Sửa, xóa, xếp lại khối giờ (kể cả khối lỡ)

- **Tác nhân:** Người dùng (chủ khối).
- **Mô tả:** Dời, đổi độ dài, xóa khối giờ; xử lý khối đã qua mà việc chưa xong.
- **Tiền điều kiện:** Khối thuộc người dùng.
- **Luồng chính (dời, đổi độ dài):**
  1. Người dùng kéo thân khối để đổi giờ bắt đầu, hoặc kéo cạnh dưới để đổi giờ kết thúc (bước 15 phút).
  2. Máy chủ kiểm tra giờ kết thúc sau giờ bắt đầu (BR23) và không sau hạn (BR25), rồi lưu; trả cảnh báo chồng giờ nếu có (BR24).
- **Luồng chính (khối lỡ):**
  1. Hệ thống đánh dấu khối cuối của việc chưa `done` khi mọi khối đã kết thúc (BR27): sọc đỏ, chữ "missed"; việc lên đầu khay Unscheduled với nhãn Missed; Planner gom việc ở cột From previous days; kéo việc lỡ sang cột ngày chỉ đặt ngày kế hoạch, khối lỡ cũ vẫn ở lưới cho tới khi Remove block hoặc Reschedule.
  2. Người dùng bấm khối lỡ, chọn Mark complete, Reschedule hoặc Remove block.
  3. Reschedule: hệ thống dời chính khối sang ô trống đầu tiên từ bây giờ, trong giờ làm việc, trước hạn, giữ độ dài (BR23).
- **Luồng thay thế:**
  - 2a. Mark complete: như UC06 (BR28).
  - 2b. Remove block: xóa khối, việc về khay Unscheduled như việc chưa xếp; ghi nhật ký (BR39).
  - 2c. "Reschedule all": xếp lại mọi việc lỡ theo thứ tự đang hiện trong khay Unscheduled (mặc định theo hạn), mỗi việc chỉ trước hạn của nó.
  - 1a. Xóa một khối thường: chọn Delete ở menu khối; khối không vào Trash (BR41).
  - 1b. Kéo khối (hoặc việc ở phần có giờ của Planner) sang cột ngày khác: khối dời sang ngày đó, giữ giờ (FR31).
  - 1c. Planner: bấm số thời lượng của khối để sửa độ dài (như kéo cạnh dưới).
  - 1d. Việc đã quá hạn: dời, đổi độ dài khối được, kèm cảnh báo đỏ "late" (BR25). Hạn bị đổi sớm hơn sau khi đã có khối: khối cũ giữ nguyên và hiện cảnh báo đỏ.
- **Ngoại lệ:**
  - 2d. Giờ không hợp lệ, hoặc khối kết thúc sau hạn của việc chưa quá hạn: khối trở về chỗ cũ, báo lỗi.
  - 3a. Không còn ô trống trước hạn: báo "No free slot before the due date" và không xếp lại được, khối giữ nguyên (BR23).
- **Hậu điều kiện:** Khối có giờ mới, bị xóa, hoặc việc lỡ được xử lý; hệ thống không bao giờ tự dời hay tự hoàn thành (BR27).
- **Liên quan:** US22, US24; FR28, FR29, FR31; BR23, BR24, BR25, BR27, BR28. **Màn hình:** Schedule.

---

## Tích hợp lịch và email

### UC28. Thêm, sửa, xóa nguồn lịch `.ics`

- **Tác nhân:** Người dùng.
- **Mô tả:** Dán link lịch (ví dụ lịch Moodle) để thấy giờ học, hạn nộp bài trên lịch của mình.
- **Tiền điều kiện:** Đã đăng nhập; có link `.ics`.
- **Luồng chính:**
  1. Người dùng mở Settings → Nguồn lịch, dán link, đặt tên, chọn màu, chọn loại (Calendar: chỉ giờ bận; Course: mọi sự kiện mới thành việc, BR32) và tần suất đồng bộ (mặc định Calendar 30 phút, Course 5 phút).
  2. Hệ thống kiểm tra link chỉ `http`, `https` và tải thử lần đầu như UC29.
  3. Tải được: hệ thống lưu nguồn với link đã mã hóa (NFR05), lưu sự kiện, hiện thông báo thành công.
- **Luồng thay thế:**
  - 1a. Sửa tên, màu, loại (Task, Event), tần suất đồng bộ (5, 15, 30, 60 phút) hoặc bộ lọc tiêu đề; đổi loại chỉ áp dụng cho sự kiện mới (BR32).
  - 1b. Xóa nguồn: xóa mềm, sự kiện của nguồn không còn hiện; việc đã tạo từ sự kiện (todo, done) vẫn giữ (BR31); hiện Undo; nguồn vào Trash của người xóa (BR41).
- **Ngoại lệ:**
  - 2a. Link sai, không phải iCalendar, quá lớn, tải quá thời gian, trỏ vào địa chỉ nội bộ: báo lỗi rõ ràng chỉ kèm tên máy chủ, không lưu nguồn và sự kiện (NFR04, US26).
- **Hậu điều kiện:** Có nguồn lịch mới, Bộ lập lịch đồng bộ theo tần suất của nguồn (mặc định Course 5 phút, Calendar 30 phút).
- **Liên quan:** US26; FR32; BR31, BR32; NFR04, NFR05. **Màn hình:** Cài đặt (tab Nguồn lịch), Thanh trên (ngăn Lịch).

### UC29. Đồng bộ nguồn lịch

- **Tác nhân:** Bộ lập lịch (chạy mỗi 5 phút, chỉ đồng bộ nguồn chưa đồng bộ lần nào hoặc đã quá `sync_minutes` từ lần thành công cuối), Người dùng (bấm đồng bộ ngay); phụ: Máy chủ nguồn `.ics`.
- **Mô tả:** Tải lại lịch từ nguồn, cập nhật sự kiện; nguồn loại Task thì sự kiện mới thành việc trong My tasks kèm một dòng gộp ở Inbox, không làm hỏng dữ liệu cũ khi lỗi.
- **Tiền điều kiện:** Nguồn tồn tại, chưa bị xóa; chủ nguồn không bị khóa.
- **Luồng chính:**
  1. Bộ lập lịch đưa việc đồng bộ của nguồn vào hàng đợi (hoặc người dùng bấm nút đồng bộ ở ngăn Lịch).
  2. Hệ thống giải mã link, tải từ Máy chủ nguồn với giới hạn thời gian chờ khoảng 10 giây, dung lượng khoảng 5 MB, chặn địa chỉ nội bộ kể cả khi bị chuyển hướng (NFR04).
  3. Hệ thống kiểm tra nội dung bắt đầu bằng `BEGIN:VCALENDAR`, phân tích bằng sabre/vobject.
  4. Hệ thống mở rộng sự kiện lặp trong khoảng 7 ngày trước đến 90 ngày sau, bỏ lần lặp `EXDATE`, `STATUS:CANCELLED`, chỉ giữ một bản khi trùng `UID` (BR31, NFR06). Mỗi sự kiện giữ tiêu đề, giờ, mô tả và (2026-11-05) `LOCATION`, `URL` (chỉ `http`/`https`, dài quá 2048 ký tự thì bỏ), `CATEGORIES` (Moodle ghi tên môn), `ORGANIZER`, `ATTENDEE` (tên hoặc email); chữ được giải mã thực thể HTML một lần (Moodle để `&amp;` trong link). `VALARM` không lưu: Kairo nhắc theo BR36, BR37.
  5. Trong một giao dịch, hệ thống cập nhật sự kiện theo (nguồn, `UID`, `recurrence_id`), thêm sự kiện mới, xóa sự kiện không còn trong nguồn hoặc ra ngoài khoảng; việc đã chuyển từ sự kiện vẫn giữ (BR31). Sự kiện đã bị xóa ở nguồn thì việc tạo từ nó vẫn giữ (BR31).
  6. Nguồn loại Task: mỗi sự kiện vừa tạo trong lần đồng bộ này, bắt đầu từ hôm nay trở đi, thành một việc `todo` vào thẳng My tasks gắn với sự kiện (có việc cá nhân `todo` trùng tên thì gắn vào việc đó); sự kiện có độ dài thì việc có ước tính = độ dài, khối giờ đúng giờ sự kiện, hạn lúc kết thúc. Hệ thống ghi một dòng Inbox gộp cho cả lần đồng bộ. Nguồn loại Event không tạo việc, chỉ là giờ bận (BR32).
  7. Hệ thống ghi lần đồng bộ cuối, xóa lỗi cũ.
- **Ngoại lệ:**
  - 2a–3a. Tải lỗi, quá thời gian, quá lớn, không phải iCalendar, phân tích lỗi: giữ nguyên sự kiện cũ, chỉ ghi `last_error` kèm tên máy chủ, không ghi link vào log (BR31, NFR05, NFR08); ngăn Lịch hiện lỗi.
  - 5a. Lỗi giữa giao dịch: hoàn tác cả giao dịch, giữ dữ liệu cũ, ghi `last_error`.
  - 1a. Nguồn đã bị xóa hoặc chủ nguồn bị khóa khi tới lượt: bỏ qua, không tải.
- **Hậu điều kiện:** Sự kiện khớp nguồn trong khoảng đồng bộ; nguồn loại Task có việc mới trong My tasks và một dòng gộp trong Inbox.
- **Liên quan:** US26; FR32, FR33; BR31, BR32; NFR04–NFR06, NFR08. **Màn hình:** Thanh trên (ngăn Lịch), Cài đặt (Nguồn lịch).

### UC30. Chuyển sự kiện thành việc; ẩn, bỏ ẩn sự kiện

- **Tác nhân:** Người dùng.
- **Mô tả:** Biến một sự kiện của nguồn loại Task thành việc để theo dõi và lên kế hoạch (nguồn Task vốn tự tạo việc cho sự kiện mới; Convert dùng cho sự kiện đã có từ trước hoặc việc cũ đã xóa); ẩn sự kiện không cần xem.
- **Tiền điều kiện:** Đã có nguồn lịch loại Task và sự kiện đã đồng bộ (BR32).
- **Luồng chính:**
  1. Người dùng chọn sự kiện: popup sự kiện trên Schedule, menu của sự kiện trên Planner, hoặc nút + ở dòng trong ngăn Lịch.
  2. Người dùng bấm Convert to task.
  3. Hệ thống tạo việc `todo` vào section đầu của My tasks, mang tiêu đề, mô tả của sự kiện, chưa có ngày kế hoạch, gắn với sự kiện. Sự kiện có độ dài (không cả ngày, tối đa 24 giờ): ước tính bằng độ dài, ngày bắt đầu là lúc bắt đầu, hạn là lúc kết thúc, thêm một khối giờ đúng giờ sự kiện nếu sự kiện chưa kết thúc. Sự kiện không độ dài hoặc cả ngày: hạn là lúc bắt đầu (cả ngày: 23:59 ngày đó).
  4. Hệ thống hiện "Added to My tasks. Open it"; dòng ở ngăn Lịch hiện nhãn "Task"; sự kiện không còn tính là giờ bận.
- **Luồng thay thế:**
  - 1a. Sự kiện thuộc nguồn Event: nút ẩn, máy chủ trả 422 nếu gọi trực tiếp (BR32).
  - 1b. Hide: người dùng ẩn đúng sự kiện đó (không ẩn cả chuỗi lặp); sự kiện biến khỏi Planner và Schedule, không tính là bận, không cộng Planned, không vào email Your day; đồng bộ lại vẫn giữ cờ ẩn (BR35).
  - 1c. Bỏ ẩn: sự kiện ẩn vẫn nằm trong ngăn Lịch (mờ, nút mắt gạch); bấm nút đó để Unhide.
  - 3a. Sự kiện đã có việc (không nằm trong Trash): không tạo thêm, ngăn Lịch báo toast "Already a task: …" và mở việc đó; popup sự kiện trên lưới Schedule hiện "Already a task. Open it".
  - 3b. Đã có việc cá nhân `todo` trùng tên: gắn sự kiện vào việc đó, không tạo việc mới.
- **Ngoại lệ:**
  - 3c. Việc cũ của sự kiện đã bị xóa (nằm trong Trash): được tạo việc mới (BR32).
- **Hậu điều kiện:** Sự kiện liên kết duy nhất một việc; đổi sự kiện về sau không ghi đè việc. Với Hide, Unhide: sự kiện có hoặc không còn `hidden_at`.
- **Liên quan:** US27; FR33; BR02, BR25, BR30, BR31, BR32, BR35. **Màn hình:** Schedule, Planner, Thanh trên (ngăn Lịch).

### UC31. Nhận email thành việc

- **Tác nhân:** Dịch vụ email đến.
- **Mô tả:** Email người dùng chuyển tiếp tới địa chỉ riêng trở thành một việc trong My tasks; gửi tới địa chỉ của một dự án (`{token}+p{mã dự án}@...`) thì thành việc chưa giao của dự án đó (như Asana, N4).
- **Tiền điều kiện:** Người dùng có địa chỉ nhận việc; tài khoản không bị khóa.
- **Luồng chính:**
  1. Dịch vụ email gọi webhook `/webhooks/inbound-email` (không dùng session, CSRF).
  2. Hệ thống xác thực chữ ký và độ mới của `timestamp`, từ chối `token` đã dùng (NFR05).
  3. Hệ thống tìm người dùng theo token trong địa chỉ nhận; địa chỉ có phần sau dấu `+` thì tìm dự án theo mã đó.
  4. Hệ thống kiểm tra cặp (người dùng, Message-ID) chưa xử lý (BR33).
  5. Trong một giao dịch, hệ thống ghi bản ghi email (khóa duy nhất người dùng, Message-ID) trước để chống trùng, rồi tạo việc `todo` giao cho người dùng, ở section đầu và cuối danh sách My tasks; có dự án thì việc thuộc dự án, chưa giao, ở section đầu và cuối danh sách dự án, không vào My tasks của ai (BR33). Tiêu đề bỏ tiền tố Re:, Fw:, Fwd: → tên (rỗng thì "No subject"), nội dung → mô tả, lưu tệp hợp lệ thành tệp của việc.
  6. Hệ thống kết thúc giao dịch.
  7. Hệ thống trả 200.
- **Ngoại lệ:**
  - 2a. Sai chữ ký, `timestamp` quá cũ hoặc `token` đã dùng: trả 401.
  - 3a. Địa chỉ lạ, tài khoản bị khóa: bỏ qua, trả 200 (BR33, BR43).
  - 3b. Mã dự án sai, người dùng không còn là Chủ dự án hoặc Biên tập, dự án đã lưu trữ hoặc trong Trash: việc vào My tasks của chủ địa chỉ (không thuộc dự án), Inbox của họ có dòng ghi lý do; email không bị mất.
  - 4a. Message-ID đã xử lý (kể cả khi hai lần gọi tới cùng lúc: lần sau vướng khóa duy nhất ở bước 5): bỏ qua, trả 200 (idempotent, NFR08).
  - 5a. Tệp sai loại hoặc quá lớn: bỏ tệp đó, vẫn tạo việc.
- **Hậu điều kiện:** Một việc mới trong My tasks của người dùng, hoặc việc chưa giao trong dự án, hoặc trong My tasks ở 3b.
- **Liên quan:** US28; FR34; BR33, BR43; NFR05, NFR08. **Màn hình:** My tasks, trang dự án, Inbox (dòng báo).

### UC32. Xem, sao chép, tạo lại địa chỉ nhận email và link xuất lịch

- **Tác nhân:** Người dùng.
- **Mô tả:** Lấy địa chỉ để chuyển tiếp email và link để Google Calendar đăng ký; tạo lại khi lộ.
- **Tiền điều kiện:** Đã đăng nhập.
- **Luồng chính:**
  1. Người dùng mở Settings → Địa chỉ nhận email (hoặc Link xuất lịch).
  2. Hệ thống hiện địa chỉ (hoặc link) dựng từ token của người dùng, kèm nút Copy và hướng dẫn ngắn; bên dưới là địa chỉ của từng dự án người dùng là Chủ dự án hoặc Biên tập (chưa lưu trữ), mỗi địa chỉ có nút Copy. Danh sách email gần đây ghi việc đã vào đâu (My tasks, tên dự án).
  3. Người dùng bấm Copy.
- **Luồng thay thế:**
  - 3a. Bấm tạo lại, xác nhận: hệ thống sinh token mới ngẫu nhiên; địa chỉ cũ (cả địa chỉ dự án) ngừng nhận việc, link cũ trả 404 (FR34, FR35, NFR12).
- **Hậu điều kiện:** Token còn hiệu lực là token mới nhất.
- **Liên quan:** US28, US29; FR34, FR35; NFR05, NFR12. **Màn hình:** Cài đặt (tab Địa chỉ nhận email, Link xuất lịch).

### UC33. Tải lịch xuất `.ics`

- **Tác nhân:** Ứng dụng lịch ngoài (Google Calendar hoặc tương đương).
- **Mô tả:** Ứng dụng lịch định kỳ tải link xuất để người dùng thấy kế hoạch trên điện thoại.
- **Tiền điều kiện:** Người dùng đã đăng ký link trong ứng dụng lịch.
- **Luồng chính:**
  1. Ứng dụng lịch gửi `GET /calendar/{token}.ics` (không dùng session).
  2. Hệ thống tìm người dùng theo token.
  3. Hệ thống dựng tệp iCalendar gồm mỗi khối giờ là một sự kiện (tiêu đề là tên việc) và mỗi việc `todo` có hạn mà người dùng phụ trách là một sự kiện ngắn tại thời điểm hạn; không gồm việc đã xong, việc trong Trash và khối giờ của nó, sự kiện nhập từ ngoài, mô tả, tệp (BR34).
  4. Hệ thống trả tệp với kiểu `text/calendar`.
- **Ngoại lệ:**
  - 2a. Token không tồn tại (đã tạo lại) hoặc tài khoản bị khóa: trả 404.
- **Hậu điều kiện:** Không đổi dữ liệu; thay đổi bên ứng dụng lịch không quay lại hệ thống.
- **Liên quan:** US29; FR35; BR34; NFR12. **Màn hình:** Không có (endpoint).

---

## Thông báo và báo cáo

### UC34. Cài đặt thông báo, gửi email thử

- **Tác nhân:** Người dùng.
- **Mô tả:** Chọn loại email muốn nhận; ít lựa chọn mà vẫn đủ báo.
- **Tiền điều kiện:** Đã đăng nhập.
- **Luồng chính:**
  1. Người dùng mở Settings → Notifications.
  2. Hệ thống hiện ba phần: bốn mốc nhắc theo hạn (mỗi mốc kèm ví dụ giờ gửi thật theo giờ làm việc), công tắc email buổi sáng "Your day", công tắc email @mention và trả lời.
  3. Người dùng bật tắt; hệ thống lưu ngay vào `users` (BR36, BR37).
- **Luồng thay thế:**
  - 3a. Bấm Send test email: hệ thống gửi một email mẫu tới địa chỉ của người dùng để kiểm tra hộp thư rác.
- **Ngoại lệ:**
  - 3b. Gửi email thử lỗi: báo không gửi được.
- **Hậu điều kiện:** Bộ lập lịch gửi theo cài đặt mới từ lần kiểm tra kế tiếp.
- **Liên quan:** US30; FR36; BR36, BR37. **Màn hình:** Cài đặt (tab Notifications).

### UC35. Gửi email nhắc theo hạn, email buổi sáng và email @mention

- **Tác nhân:** Bộ lập lịch (mỗi phút).
- **Mô tả:** Gửi đúng email, đúng lúc, chỉ trong giờ làm việc của từng người.
- **Tiền điều kiện:** Có người dùng không bị khóa, đang bật ít nhất một loại email.
- **Luồng chính:**
  1. Bộ lập lịch chạy `notifications:send`.
  2. Nhắc theo hạn: với mỗi việc chưa `done` có hạn được giao cho người dùng, hệ thống tính các mốc đang bật theo BR36 (mốc trước hạn rơi ngoài giờ làm việc thì gửi sớm hơn); mốc đến giờ mà chưa có trong `reminder_logs` thì gửi và ghi log.
  3. Email buổi sáng: người dùng đang ở đầu giờ làm việc của ngày làm, `daily_digest_sent_on` khác hôm nay, có nội dung → gửi "Your day" (BR37), ghi `daily_digest_sent_on`.
  4. Email @mention: người dùng trong giờ làm việc, đã qua ít nhất 2 giờ từ `inbox_digest_sent_at`, có @mention, bình luận, trả lời mới mà mình được báo (BR16) → gửi một email gom lại, ghi `inbox_digest_sent_at`.
- **Luồng thay thế:**
  - 2a. Mốc khi tới hạn, quá hạn rơi ngoài giờ làm việc: chờ tới đầu khung giờ làm việc kế tiếp, gom với email khác cùng lúc (BR37).
  - 2b. Dời hạn: các mốc tính lại theo hạn mới; mốc đã gửi của hạn cũ không gửi lại.
- **Ngoại lệ:**
  - 2c. Việc đã xong, bỏ hạn, tài khoản bị khóa: không gửi (BR36, BR43).
  - 3a. Không có gì để báo: không gửi.
  - 4a. Dịch vụ gửi email lỗi: không ghi log, lần chạy sau thử lại.
- **Hậu điều kiện:** Mỗi mốc của một hạn gửi tối đa một email; mỗi ngày tối đa một email buổi sáng.
- **Liên quan:** US30; FR36; BR16, BR36, BR37, BR43. **Màn hình:** Không có (email).

### UC36. Xem Dashboard của My tasks hoặc dự án

- **Tác nhân:** Người dùng; Chỉ xem trở lên (Dashboard dự án).
- **Mô tả:** Tổng quan dựng sẵn: My tasks cho biết mình đang chậm ở đâu; dự án cho biết tiến độ, chia việc có đều, mốc nào có nguy cơ trễ.
- **Tiền điều kiện:** Có tab Dashboard (mặc định có).
- **Luồng chính:**
  1. Người dùng mở tab Dashboard.
  2. Hệ thống tính số liệu khi xem theo BR38, chỉ đếm việc cấp trên, không đếm mốc và việc con.
  3. My tasks: bốn số Overdue, Due in 7 days, Missed blocks, Completed in 7 days; việc chưa xong theo dự án và theo section; việc xong mỗi ngày trong 14 ngày.
  4. Dự án: bốn số Completed, Incomplete, Overdue, Total tasks; bảng Contribution (UC41); Task completion over time 28 ngày; Upcoming milestones kèm At risk, Overdue.
  5. Người dùng bấm một số, thanh, cột hoặc ô; hệ thống mở danh sách đúng các việc đó trong tab, có nút quay lại.
- **Luồng thay thế:**
  - 5a. Bấm một việc trong danh sách: mở panel chi tiết; đánh dấu xong không làm dòng biến mất.
  - 4a. Chưa việc nào có Story points: ẩn cột điểm, Share tính theo số việc.
- **Hậu điều kiện:** Không đổi dữ liệu.
- **Liên quan:** US31; FR37; BR38. **Màn hình:** Dashboard (tab).

---

## Lịch sử và khôi phục

### UC37. Hoàn tác thao tác vừa làm (Undo)

- **Tác nhân:** Người dùng (thao tác của chính mình); người nhập hoặc Chủ dự án (Undo import từ Activity, BR18).
- **Mô tả:** Lấy lại ngay thứ vừa lỡ tay xóa hoặc lần Import CSV vừa nhập sai.
- **Tiền điều kiện:** Vừa xóa (việc, việc con, section, field, bình luận, message, tệp, link, page, nguồn lịch, dự án) hoặc vừa Import CSV; thông báo Undo còn hiện.
- **Luồng chính:**
  1. Sau thao tác, hệ thống hiện thông báo ở góc dưới, ví dụ "Task 'X' deleted · Undo", tự ẩn sau khoảng 6 giây (FR39).
  2. Người dùng bấm Undo (hoặc Ctrl+Z khi con trỏ không ở ô nhập liệu).
  3. Hệ thống kiểm tra lô thuộc thao tác của chính người dùng và còn khôi phục được.
  4. Hệ thống khôi phục nguyên trạng cả lô trong một giao dịch: bỏ `deleted_at` (xóa mềm); xóa mềm cả lô (Import); tạo lại section hoặc field kèm giá trị trên các việc từ `old_values` (BR40).
  5. Hệ thống ghi một dòng nhật ký khôi phục và hiện "Restored"; mục hiện lại đúng chỗ cũ.
- **Luồng thay thế:**
  - 2a. Không bấm, thông báo tự ẩn: không còn Undo; mục xóa mềm lấy lại ở Trash (UC40); section, field thì không lấy lại được nữa (BR41).
- **Ngoại lệ:**
  - 3a. Nơi chứa đã bị xóa hoặc lưu trữ trong lúc đó (ví dụ dự án): báo không hoàn tác được và lý do.
- **Hậu điều kiện:** Dữ liệu như trước thao tác; nhật ký giữ cả dòng xóa và dòng khôi phục.
- **Liên quan:** US32; FR39; BR40, BR41. **Màn hình:** Thông báo Undo trên mọi màn có xóa.

### UC38. Xem History của việc, page; khôi phục giá trị cũ

- **Tác nhân:** Chỉ xem trở lên (xem); Biên tập trở lên (khôi phục); Người dùng (việc, page cá nhân).
- **Mô tả:** Xem ai đổi gì, lúc nào trong một việc hoặc page, và đặt lại một giá trị cũ khi bị sửa sai hoặc bị ghi đè.
- **Tiền điều kiện:** Thấy được việc hoặc page.
- **Luồng chính:**
  1. Người dùng mở tab History trong panel việc (cạnh Comments) hoặc nút History của page.
  2. Hệ thống liệt kê dòng nhật ký của đối tượng, mới nhất trước: người, giờ, trường, `cũ → mới`; nội dung dài có "View previous version" (FR40).
  3. Người dùng bấm Restore this value ở một dòng.
  4. Hệ thống kiểm tra giá trị còn hợp lệ, đặt trường về giá trị cũ, ghi thành một dòng nhật ký mới (BR40).
  5. History hiện dòng khôi phục ở đầu; panel hoặc page hiện giá trị đã khôi phục.
- **Luồng thay thế:**
  - 3a. Trường đã bị sửa tiếp sau mốc được chọn: hệ thống hỏi xác nhận vì sẽ ghi đè giá trị hiện tại.
  - 2a. Page: History có mỗi lần lưu một dòng (người, giờ, dòng đầu là bản hiện tại), View this version để xem bản đó; Restore this version hỏi xác nhận, rồi thêm một dòng mới "Restored the version of X", không mất bản hiện tại.
  - 3b. Khôi phục mô tả hoặc page: thay cả nội dung bằng bản đã chọn.
- **Ngoại lệ:**
  - 4a. Giá trị không còn hợp lệ (người phụ trách không còn là thành viên, section hay option đã xóa): từ chối kèm lý do.
  - 3c. Người Chỉ xem, dự án đã lưu trữ: không có nút Restore.
- **Hậu điều kiện:** Trường mang giá trị cũ; không dòng nhật ký nào bị xóa.
- **Liên quan:** US33; FR38, FR40; BR39, BR40. **Màn hình:** Chi tiết việc (tab History), History của Page.

### UC39. Xem Activity của dự án

- **Tác nhân:** Chỉ xem trở lên; Chủ dự án (Restore mục người khác xóa).
- **Mô tả:** Xem mọi thay đổi của dự án trên một dòng thời gian để trưởng nhóm nắm ai đang làm gì; Chủ dự án lấy lại mục người khác xóa nhầm.
- **Tiền điều kiện:** Là thành viên dự án.
- **Luồng chính:**
  1. Người dùng bấm nút Activity ở đầu trang dự án; panel mở bên phải.
  2. Hệ thống liệt kê dòng nhật ký có `project_id` của dự án, mới nhất trước, nhóm theo ngày: tạo, sửa, hoàn thành, xóa, khôi phục việc; mời, tham gia, đổi vai trò, gỡ thành viên; thêm, xóa tài liệu, page, message; Import CSV (FR41).
  3. Người dùng lọc theo người (không lưu) hoặc bấm Show older để xem thêm.
  4. Người dùng bấm một dòng; hệ thống mở việc hoặc page đó.
- **Luồng thay thế:**
  - 4a. Đối tượng đã bị xóa: dòng ghi "In Trash"; Chủ dự án bấm Restore để khôi phục (vào chỗ cũ như UC40), người khác thấy tên người đã xóa để nhờ người đó.
  - 4b. Dòng Import CSV: người nhập hoặc Chủ dự án bấm Undo import (UC21).
  - 4c. Đối tượng đã bị xóa hẳn (quá 30 ngày): dòng vẫn ghi tiêu đề, người phụ trách lấy từ `old_values` kèm "Permanently deleted", không bấm mở được (BR39).
  - 1a. Từ bảng Contribution, "Activity of X" mở panel đã lọc theo X (UC41).
- **Hậu điều kiện:** Xem: không đổi dữ liệu; Restore: mục hoạt động lại, nhật ký có dòng khôi phục.
- **Liên quan:** US34; FR41; BR39, BR41. **Màn hình:** Chi tiết dự án (panel Activity, mới).

### UC40. Xem Trash, khôi phục mục đã xóa

- **Tác nhân:** Người dùng (mục mình đã xóa); Bộ lập lịch (xóa hẳn).
- **Mô tả:** Tìm lại thứ mình xóa mà phát hiện muộn, trong vòng 30 ngày.
- **Tiền điều kiện:** Có mục người dùng đã xóa mềm chưa quá 30 ngày.
- **Luồng chính:**
  1. Người dùng bấm nút icon Trash ở bên phải thanh tìm kiếm (thanh trên).
  2. Hệ thống liệt kê mục người dùng đã xóa ở My tasks và ở mọi dự án: tên, loại, nơi, lúc xóa, số ngày còn lại; tìm theo tên, lọc theo nơi (FR42).
  3. Người dùng bấm Restore ở một mục (hoặc bấm một việc để mở panel chỉ đọc: dải "Deleted by you · n days left" + Restore, tab History chỉ xem, không có Restore this value).
  4. Hệ thống kiểm tra quyền, khôi phục mục cùng các mục bị xóa kèm theo trong cùng lô (việc con, bình luận, tệp; việc và message của dự án; trả lời của message) (BR41).
  5. Mục trở về chỗ cũ; việc về section cũ, section không còn thì về section đầu; nguồn lịch khôi phục thì đồng bộ lại.
- **Luồng thay thế:**
  - 1a. Bộ lập lịch chạy mỗi ngày: xóa hẳn mục nằm trong Trash quá 30 ngày cùng tệp trên đĩa; dòng nhật ký vẫn giữ.
  - 1b. Mục do người khác xóa: không nằm trong Trash của mình; Chủ dự án khôi phục từ Activity (UC39).
- **Ngoại lệ:**
  - 3a. Người dùng không còn quyền Biên tập ở dự án của mục (bị gỡ hoặc hạ xuống Chỉ xem): Restore bị tắt kèm lý do; gọi thẳng thì 403.
  - 4a. Nơi chứa không còn (việc của một dự án đang nằm trong Trash): báo cần khôi phục dự án trước.
- **Hậu điều kiện:** Mục hoạt động lại như trước khi xóa; nhật ký có dòng khôi phục.
- **Liên quan:** US35; FR42; BR14, BR41. **Màn hình:** Trash (nút trên thanh trên).

### UC41. Xem bảng Contribution, xuất minh chứng đóng góp

- **Tác nhân:** Chỉ xem trở lên.
- **Mô tả:** Có số liệu khách quan về phần việc từng người đã làm khi chia điểm hoặc khi giảng viên hỏi.
- **Tiền điều kiện:** Là thành viên dự án.
- **Luồng chính:**
  1. Người dùng mở Dashboard của dự án, xem bảng Contribution.
  2. Hệ thống tính khi xem, trên toàn bộ thời gian của dự án, cho mỗi thành viên hiện tại và người đã rời (Former member): Assigned, Done, Story points done, Updates, Comments (BR42).
  3. Người dùng bấm một người; hệ thống mở danh sách việc của người đó và dòng Activity của người đó.
  4. Người dùng bấm Export evidence.
  5. Hệ thống dựng bản in được (PDF) gồm bảng, tên dự án, thời điểm xuất, người xuất và dòng "Số liệu tính từ nhật ký thao tác của hệ thống"; trình duyệt mở hộp in hoặc tải file.
- **Luồng thay thế:**
  - 4a. Export CSV: xuất bảng Contribution theo BR12 (UC15).
- **Ngoại lệ:**
  - 2a. Dự án chưa có việc nào: bảng hiện trạng thái rỗng, nút xuất bị tắt.
- **Hậu điều kiện:** Không đổi dữ liệu; hệ thống không chấm điểm hay xếp hạng.
- **Liên quan:** US31, US36; FR37, FR17, FR43; BR12, BR42. **Màn hình:** Dashboard (tab dự án, bảng Contribution mới).

---

## Quản trị

### UC42. Quản lý, khóa, mở khóa tài khoản

- **Tác nhân:** Quản trị viên.
- **Mô tả:** Xem danh sách tài khoản, tạo tài khoản (dùng nội bộ) và khóa tài khoản vi phạm hoặc bị chiếm.
- **Tiền điều kiện:** Đăng nhập bằng tài khoản quản trị.
- **Luồng chính:**
  1. Quản trị viên mở Admin → Users; hệ thống liệt kê tài khoản (tên, email, vai trò, trạng thái, ngày tạo), tìm, lọc, phân trang.
  2. Quản trị viên bấm Lock ở một tài khoản, xác nhận.
  3. Hệ thống đặt `is_locked`, chấm dứt các session đang mở của tài khoản đó, ghi nhật ký (BR39).
- **Luồng thay thế:**
  - 2a. Unlock: tài khoản đăng nhập lại được.
  - 4b. Create user (2026-11-21): quản trị viên nhập tên và email; hệ thống sinh mật khẩu 12 ký tự (chữ, số), tạo tài khoản kèm dữ liệu mặc định như UC01 bước 3 (cùng một hàm `User::open()`), gửi ngay email gồm email đăng nhập, mật khẩu và link đăng nhập; email đã có thì báo lỗi. Lần đăng nhập đầu, mọi trang chuyển về "Choose your password" cho tới khi đặt mật khẩu mới khác mật khẩu trong email; đặt lại qua "Can't log in?" cũng được.
  - 4c. Gửi email lỗi: tài khoản vẫn được tạo, quản trị viên được báo; người dùng dùng "Can't log in?" khi mail chạy lại.
- **Ngoại lệ:**
  - 2b. Tự khóa chính mình hoặc khóa quản trị viên cuối cùng còn hoạt động: không cho (BR43).
  - 1a. Người không phải quản trị viên mở trang: 403 (middleware quản trị).
- **Hậu điều kiện:** Tài khoản bị khóa không đăng nhập được, không nhận email, webhook email không tạo việc, link xuất lịch trả 404 (BR43).
- **Liên quan:** US37; FR44; BR43, BR39. **Màn hình:** Quản trị: Người dùng.

### UC43. Xem nhật ký thao tác (chỉ siêu dữ liệu)

- **Tác nhân:** Quản trị viên.
- **Mô tả:** Điều tra sự cố: ai làm gì, lúc nào, từ đâu, mà không đọc nội dung việc của người khác.
- **Tiền điều kiện:** Đăng nhập bằng tài khoản quản trị.
- **Luồng chính:**
  1. Quản trị viên mở Admin → Audit log.
  2. Hệ thống liệt kê dòng nhật ký mới nhất trước: người (hoặc "System"), hành động, loại đối tượng, mã đối tượng, thời điểm, IP; không hiện tiêu đề, giá trị cũ, mới (FR45, BR39).
  3. Quản trị viên lọc theo người, hành động, khoảng ngày; phân trang.
- **Ngoại lệ:**
  - 1a. Người không phải quản trị viên: 403.
- **Hậu điều kiện:** Không đổi dữ liệu.
- **Liên quan:** US37; FR45, FR38; BR39. **Màn hình:** Quản trị: Nhật ký.

---

## Điểm đã chốt khi đặc tả

Đặc tả lộ ra vài chỗ chương 2 chưa nói. Đã duyệt theo đề xuất (2026-10-27) và đưa vào BR13, BR23, BR43, BR40 của chương 2.

| # | Chỗ thiếu | Đề xuất | UC |
|---|---|---|---|
| 1 | Gỡ thành viên thì việc đang giao cho họ ra sao | Việc bỏ người phụ trách (về chưa giao, vẫn ở dự án), khối giờ chưa bắt đầu của họ bị xóa; bình luận giữ nguyên; Contribution ghi Former member | UC17, UC41 |
| 2 | "Put in first free slot" tìm xa tới đâu | Tối đa 14 ngày tới hoặc tới hạn, cái nào trước (2026-11-07); không có ô thì báo, gợi ý kéo tay | UC26, UC27 |
| 3 | Quản trị viên tự khóa mình | Không cho tự khóa, không khóa quản trị viên cuối cùng | UC42 |
| 4 | Ctrl+Z để Undo trùng phím hoàn tác khi đang gõ | Chỉ nhận Ctrl+Z khi con trỏ không ở ô nhập liệu | UC37 |

## Chọn sơ đồ (bước 2c)

### Tiêu chí

| Vẽ | Khi nào | Câu hỏi sơ đồ trả lời |
|---|---|---|
| **Activity** | UC có quy trình nghiệp vụ: rẽ nhánh theo BR, vòng lặp, chuyển giao giữa người và hệ thống hoặc giữa nhiều người | Chuyện gì xảy ra, theo điều kiện nào |
| **Sequence** | Điểm chính nằm ở thứ tự gọi giữa các lớp hoặc dịch vụ ngoài: quyền ở máy chủ, giao dịch, chống trùng, chữ ký, token, cache | Ai gọi ai, theo thứ tự nào |
| **Cả hai** | UC vừa nhiều quy tắc nghiệp vụ vừa nhiều bước kỹ thuật, thường thuộc luồng chính hoặc điểm khác biệt | Cả hai câu trên |
| **Không** | CRUD đơn giản (một form, kiểm tra dữ liệu, lưu) hoặc chỉ xem, lọc; bảng đặc tả đã đủ | — |

Một UC "nhiều nhánh" nhưng các nhánh chỉ là lỗi dữ liệu chung (422, 403) vẫn tính là CRUD đơn giản.

### Bảng chọn

| UC | Tên | Vẽ | Lý do |
|---|---|---|---|
| UC01 | Đăng ký | Không | Một form; tạo dữ liệu mặc định là các bước tuần tự, không rẽ nhánh nghiệp vụ |
| UC02 | Đăng nhập, đăng xuất | Sequence | Thứ tự kiểm tra bảo mật: băm mật khẩu, khóa tài khoản, giới hạn số lần thử, tạo lại session |
| UC03 | Hồ sơ, giờ làm việc | Không | Form sửa, kiểm tra theo trường |
| UC04 | Thêm việc hoặc mốc | Không | Tạo một bản ghi; các biến thể (mốc, ngày, nhóm) chỉ đổi giá trị mặc định |
| UC05 | Xem, sửa chi tiết việc | Activity | Đổi người phụ trách giao thẳng vào My tasks người mới và xóa khối giờ; đổi dự án kéo theo chuỗi BR05; dời hạn bỏ ngày bắt đầu |
| UC06 | Hoàn thành, mở lại | Activity | BR28 rẽ theo từng khối (chưa bắt đầu, đang chạy, đã qua), hủy nhắc; là bước cuối của luồng chính |
| UC07 | Việc con | Không | Tạo, sửa bản ghi con, ràng buộc đơn giản |
| UC08 | Phụ thuộc | Activity | Hai cách vào (panel, Timeline), kiểm tra cùng dự án, trùng, vòng lặp, cảnh báo xung đột ngày |
| UC09 | Xóa việc | Không | Phần khó (lô, Undo, Trash) đã vẽ ở UC37, UC40 |
| UC10 | Xem Inbox (thông báo) | Không | Chỉ xem danh sách; mở việc, đọc, Bookmark, Archive là cập nhật một cờ. Activity cũ của UC10 cần vẽ lại (người dùng sẽ vẽ sau) |
| UC11 | Xem view, lọc, kéo thả | Không | Chủ yếu xem; kéo thả chỉ là sửa một trường |
| UC12 | Tab view, Save view | Activity | Rẽ theo nơi (My tasks lưu ngay, dự án tạm) và vai trò (Chỉ xem chỉ tạm), Save hay Revert |
| UC13 | Section | Không | CRUD option; xóa section chỉ thêm một bước chuyển việc |
| UC14 | Field | Không | CRUD field |
| UC15 | Export CSV | Không | Một truy vấn rồi ghi file |
| UC16 | Dự án | Không | Form tạo kèm chọn mẫu; lưu trữ, xóa là đổi một trường |
| UC17 | Mời, quản lý thành viên | Activity | Hai cách mời (email, link), bỏ trùng, thu hồi, bảo vệ Chủ dự án, xử lý việc khi gỡ thành viên (BR13) |
| UC18 | Danh sách dự án, sao | Không | Xem, lọc |
| UC19 | Bình luận | Không | Tạo bản ghi kèm `mentions`; báo người liên quan đã vẽ ở UC35 |
| UC20 | Message | Không | Như UC19 |
| UC21 | Import CSV | **Cả hai** | Quy trình xem trước, ghép cột, lỗi từng dòng (Activity); một giao dịch, `batch_id`, Undo cả lô (Sequence) |
| UC22 | Tham gia qua lời mời | **Cả hai** | Rẽ theo đăng nhập, đăng ký, loại lời mời, đã là thành viên (Activity); kiểm tra token, chuyển hướng rồi quay lại (Sequence) |
| UC23 | Tệp và link | Không | Tải lên, lưu bản ghi |
| UC24 | Page | Sequence | Cảnh báo "đang sửa" là trao đổi giữa hai trình duyệt và máy chủ qua cache theo thời gian (BR21) |
| UC25 | Xem Planner và Schedule (Day, Week, Month) | Không | Chỉ xem |
| UC26 | Lên kế hoạch cho việc | **Cả hai** | Luồng chính; kéo thả hoặc tìm ô trống (BR23), chặn sau hạn (BR25), ngày kế hoạch (BR30), cảnh báo chồng giờ (BR24) |
| UC27 | Sửa, xếp lại khối lỡ | Activity | Ba lựa chọn cho khối lỡ, Reschedule all chỉ trước hạn, không tự dời |
| UC28 | Nguồn lịch | Không | Form; phần tải và đồng bộ dẫn về UC29 |
| UC29 | Đồng bộ nguồn lịch | **Cả hai** | Cửa vào chính; nhiều nhánh lỗi giữ dữ liệu cũ (Activity); tải an toàn, phân tích, giao dịch cập nhật, tạo việc My tasks và dòng Inbox gộp (Sequence) |
| UC30 | Chuyển sự kiện thành việc; ẩn sự kiện | **Cả hai** | Luồng chính; rẽ theo sự kiện đã có việc ("Already a task"), nguồn Event (422), việc đã xóa, sự kiện có độ dài (BR32) |
| UC31 | Nhận email thành việc | **Cả hai** | Cửa vào thứ hai; chữ ký, chống phát lại, idempotent, trả 200 khi bỏ qua |
| UC32 | Địa chỉ email, link xuất | Không | Xem, tạo lại token |
| UC33 | Tải lịch xuất | Sequence | Endpoint không session: tra token, dựng iCalendar, trả 404 khi token sai |
| UC34 | Cài đặt thông báo | Không | Bật tắt công tắc |
| UC35 | Gửi email | Activity | Bộ lập lịch rẽ theo ba loại email, giờ làm việc, mốc trước hạn gửi sớm, gom, không gửi lại |
| UC36 | Dashboard | Không | Chỉ xem số liệu |
| UC37 | Undo | Sequence | Khôi phục cả lô trong một giao dịch từ `deleted_at` và `old_values` |
| UC38 | History, khôi phục giá trị | Activity | Rẽ theo giá trị đã bị sửa tiếp (hỏi xác nhận), không còn hợp lệ (từ chối), quyền |
| UC39 | Activity của dự án | Không | Chỉ xem, lọc |
| UC40 | Trash | Activity | Khôi phục kèm mục cùng lô, kiểm tra quyền và nơi chứa còn hay không; Bộ lập lịch xóa hẳn sau 30 ngày |
| UC41 | Contribution | Không | Xem số liệu, xuất bản in |
| UC42 | Khóa tài khoản | Không | Đổi một trường; ràng buộc (BR43) ghi trong đặc tả |
| UC43 | Nhật ký admin | Không | Chỉ xem, lọc |

**Tổng:** Activity 17 sơ đồ (10 UC chỉ Activity + 7 UC cả hai), Sequence 11 sơ đồ (4 + 7), 23 UC không vẽ.

### Sơ đồ luồng chính (chương 2) — đã bỏ 2026-10-28

*Không vẽ; Hình 2.5, 2.7 đã bỏ khỏi chương 2. Giữ bảng dưới để tham khảo.*

Ngoài sơ đồ của từng UC, chương 2 cần hai sơ đồ ghép cho luồng "nguồn ngoài → My tasks → kế hoạch ngày → khung giờ → hoàn thành":

| Hình | Cách vẽ |
|---|---|
| Hình 2.5. Sơ đồ hoạt động luồng nghiệp vụ chính | Một activity ghép UC29/UC31 (Inbox có dòng báo, UC10) → UC26 → UC06; các bước chi tiết ghi "Kích hoạt use case ..." như mẫu |
| Hình 2.7. Sơ đồ tuần tự luồng nghiệp vụ chính | Một sequence tổng dùng `ref over` gọi các sơ đồ con Seq_DongBoNguonLich / Seq_NhanEmail → Seq_XepViec, như mẫu `QuanLyNhaCungCap.puml` |

Sơ đồ của từng UC vào Phụ lục E.

### Cách vẽ theo mẫu

- **Activity** (Lucid, mẫu `docs/archived/diagram_templates/activity`): ba làn tác nhân | Hệ thống | Cơ sở dữ liệu. Làn đầu là tác nhân chính của UC (Người dùng, Chủ dự án, Khách, Bộ lập lịch, Dịch vụ email). UC29 thêm làn Máy chủ nguồn `.ics`. Bảng dữ liệu là hình chữ nhật trong làn CSDL, tên bảng viết thường như ERD (`tasks`, `time_blocks`).
- **Sequence** (PlantUML, mẫu `docs/archived/diagram_templates/sequence`): `actor` tác nhân, `boundary` màn hình (tên theo Bảng 2.17, ví dụ `GUI_Schedule`), `control` Controller, thêm `control` Service khi logic nằm ở đó (`TaskService`, `IcsSyncService`), `entity` là bảng. Tên file `NN_TenUseCase.puml` (NN là số UC), khung `sd Seq_TenUseCase`.
