# Rà soát sản phẩm — nhìn Kairo như một sản phẩm có người dùng thật
> **Đã lưu trữ 2026-11-06** — không còn dùng; giữ để tra lại. Nội dung đã chốt vào `docs/decision.md` (giai đoạn 2 đã xong).

Cập nhật: 2026-10-27 (bản 3) · Trạng thái: **đã chốt 2026-10-27** · Nguồn đã đọc: `PRODUCT.md`, `README.md`, chương 1–2, đề bài (`project_requrement.md`) của bản nhóm.

**Giả định của bản 2 (theo yêu cầu của bạn):** làm đủ phạm vi trong khoảng 4 tuần và mỗi tính năng đều đạt mức "đủ tốt" (tiêu chí "đủ tốt" sẽ định nghĩa riêng sau). Vì vậy **công sức không còn là lý do để cắt**. Chỉ cắt những gì **người dùng thật không cần** hoặc **thiết kế chưa hay**. Phần AI chưa bàn ở đây.

---

## 1. Kết luận ngắn

1. **Giữ gần như toàn bộ phạm vi.** Phần lớn tính năng có giá trị thật với sinh viên và nhóm đồ án.
2. **Chỉ bỏ hẳn 1 thứ:** **chế độ Tháng của Schedule**, vì trùng với màn khác (mục 4.2). *(Bản 2 có đề xuất bỏ Messages; sau góp ý đã giữ lại, lý do ở mục 4.1.)*
3. **Làm gọn phần thừa trong 2 tính năng** (View, Thông báo): giữ tính năng, chỉ bỏ các tùy chọn con ít giá trị (mục 4.3).
4. **Sửa 3 chỗ thiết kế chưa hay** (**đã chốt**): việc được giao **biến mất khỏi bảng dự án** cho tới khi người nhận xác nhận; chỉ mời được **người đã có tài khoản**; người mới vào thấy app trống (mục 4.4).
5. **Thêm phần audit trail** (khôi phục + báo cáo đóng góp). Đây là điểm khác biệt mạnh nhất của Kairo với nhóm đồ án (mục 5).

## 2. Người dùng thật và nỗi đau thật

| | Ai | Nỗi đau | Hiện họ xoay xở bằng | Kairo phải làm tốt nhất |
|---|---|---|---|---|
| Chính | Sinh viên đại học (bắt đầu từ UIT) | Deadline rải rác: Moodle, email trường, nhóm Zalo; biết hạn thứ Sáu nhưng không biết làm lúc nào | Lịch Google, ghi chú điện thoại, nhớ trong đầu | Mở app là thấy *hôm nay có gì, hạn gì, giờ nào trống* |
| Chính | Trưởng nhóm đồ án | Chia việc, nhắc việc, cuối kỳ phải chứng minh ai làm gì; thành viên sửa/xóa mất nội dung | Zalo, Google Sheet phân công, Trello | Giao việc, thấy tiến độ, **xuất minh chứng đóng góp**, **khôi phục khi bị xóa nhầm** |
| Phụ (về sau) | Giảng viên | Chấm điểm cá nhân trong nhóm mà không có dữ liệu | Hỏi vấn đáp, đọc commit Git | Xem báo cáo đóng góp của từng nhóm (chỉ đọc) |

**Cần kiểm chứng (không tự bịa):**
- Moodle của trường có cho xuất lịch `.ics` gồm hạn nộp bài không? Nếu có, đây là cửa vào mạnh nhất: "dán một link, thấy hết deadline cả học kỳ".
- Thời khóa biểu trên cổng sinh viên có xuất `.ics` không?
- Phỏng vấn nhanh 5–10 bạn cùng lớp: hiện quản lý deadline bằng gì, đồ án nhóm khổ nhất ở đâu.

## 3. Định vị và hướng kinh doanh

**Một câu định vị:** *Kairo giúp sinh viên không sót deadline và giúp nhóm đồ án minh bạch ai làm gì.*

| Bước | Làm gì | Ai trả tiền | Đo bằng gì |
|---|---|---|---|
| 1. Kiểm chứng (học kỳ này) | Đưa online, dùng thật trong nhóm mình và 2–3 nhóm khác | Chưa thu tiền | Có quay lại dùng sau 1 tuần không; nhóm có ≥3 người cùng hoạt động không |
| 2. Lan trong trường | Mỗi nhóm đồ án mời thành viên, app tự lan (một người mời 4–7 người) | Chưa thu tiền | Số nhóm mới mỗi tuần mà mình không phải đi mời |
| 3. Thu tiền | Freemium: cá nhân miễn phí; **nhóm** trả phí nhỏ để xuất báo cáo đóng góp PDF, giữ lịch sử lâu hơn 30 ngày | Nhóm sinh viên (ít tiền, nhạy giá) | Tỉ lệ nhóm trả tiền lúc gần nộp đồ án |
| 4. Bán cho trường (dài hạn) | Màn hình giảng viên xem đóng góp của mọi nhóm trong lớp | Khoa / trường (bên có tiền và phải chấm điểm) | Một giảng viên dùng thử cho một lớp |

Nói thẳng: sinh viên hiếm khi trả tiền cho app quản lý việc. Tiền thật nằm ở **bước 4**, nhưng chỉ bán được khi bước 1–2 chứng minh sinh viên dùng thật. Vì vậy mục tiêu học kỳ này là **có người dùng thật**, chưa phải doanh thu, nên **bắt buộc đưa app online**.

**Chi phí cần biết sớm:** hosting, tên miền, dịch vụ nhận email (cho Email-to-Task), dịch vụ gửi email.

**Chỉ số theo dõi (tính từ `audit_logs`, không cần công cụ ngoài):**
- Kích hoạt: đăng ký → kết nối nguồn lịch → xếp khối giờ đầu tiên ngay trong ngày đầu.
- Tỉ lệ quay lại sau 7 ngày.
- Số nhóm có ≥3 thành viên hoạt động.

## 4. Xét từng tính năng (theo giá trị, không theo công sức)

### 4.1. Giữ nguyên

| Nhóm | Tính năng | Giá trị với người dùng thật |
|---|---|---|
| Việc | Inbox + phân loại; việc con; mốc; hoàn thành/mở lại | Cửa vào của mọi việc; mốc rất hợp đồ án (demo, nộp báo cáo) |
| Tổ chức | My tasks (List, Board, Calendar); section; trường tùy chỉnh 5 kiểu + thư viện | Field **Course (môn học)** là thứ sinh viên cần nhất để gom việc theo môn |
| Dự án | Thành viên, vai trò, lưu trữ, gắn sao; bình luận + @mention; Story points | Story points là trọng số để báo cáo đóng góp công bằng (việc to ≠ việc nhỏ) |
| Tài liệu | Tab Documents: tệp + link của việc/dự án | Nơi gom link Google Drive, đề bài, slide của nhóm |
| Lập kế hoạch | Schedule Ngày/Tuần, kéo thả, "Xếp vào ô trống đầu tiên", khối lỡ, đã xếp/có sẵn, giờ làm việc, thanh việc đang làm | Trái tim của time-blocking, điểm khác biệt số 1 |
| Tích hợp | Nguồn `.ics`; Convert to task; Email-to-Task; xuất `.ics` | Xuất `.ics` sang Google Calendar là cách rẻ nhất để có **nhắc việc trên điện thoại** |
| Báo cáo | Dashboard My tasks + Dashboard dự án | Gộp thêm phần Đóng góp (mục 5) |
| Quản trị | Người dùng, khóa tài khoản, nhật ký | Đề bài bắt buộc |
| Timeline + phụ thuộc | Thanh ngày, mốc, zoom; **kéo chấm để nối phụ thuộc** trên Timeline, mũi tên đỏ khi xung đột | Trưởng nhóm cần nhìn cả học kỳ trên một trục. Kéo nối là cách người dùng thật hay dùng; ô Blocked by trong panel vẫn giữ làm **cách thay thế cho kéo thả** (đề bài và PRODUCT.md yêu cầu mọi thao tác kéo thả có cách bằng form; trên mobile cũng cần) |
| Messages của dự án | Thảo luận theo chủ đề, trả lời nằm ngay dưới chủ đề, @mention | **Khác Zalo ở chỗ chủ đề không bị trôi**: trên Zalo, tin của trưởng nhóm bị đẩy lên bởi tin nói đùa, chat lan man; ở đây mỗi chủ đề là một khung riêng, trả lời nằm bên dưới. Có audit trail nên **truy vết được** ai nói gì, ai xóa gì. Zalo vẫn dùng để chat nhanh, Messages dùng cho thông báo và quyết định cần giữ lại |
| Page | Editor, Outline, ghim thành tab; cảnh báo "X đang sửa trang này" | Không làm sửa đồng thời theo thời gian thực (khó, không cần). Chỉ thêm cảnh báo khi có người khác đang mở sửa; audit trail giữ bản cũ để khôi phục nếu bị ghi đè |

### 4.2. Bỏ hẳn

| Tính năng | Vì sao bỏ | Thay bằng |
|---|---|---|
| **Chế độ Tháng của Schedule** | Chỉ hiện tổng giờ mỗi ngày, trùng mục đích với tab Calendar của My tasks (đã xem theo tháng, theo hạn). Xếp giờ cho cả tháng không ai làm | Tab Calendar (tháng) + Schedule Tuần |

### 4.3. Giữ tính năng, bỏ phần con ít giá trị

| Tính năng | Bỏ phần con | Giữ | Vì sao |
|---|---|---|---|
| View (tab) | Make a copy, Save as a new tab, đổi icon tab | Thêm/xóa/đổi tên/đổi thứ tự tab; Options (lọc, sắp xếp, nhóm, cột); **Save view và Revert** ở dự án | Nhóm 4–7 sinh viên không quản lý nhiều phiên bản view; các nút này chỉ làm menu rối. Revert phải giữ (giải thích bên dưới) |
| Thông báo | Pause/Resume; chọn nhịp gửi email tổng hợp (1, 2, 4 giờ, 1 ngày) | 4 mốc nhắc theo hạn; chỉ gửi trong giờ làm việc; email tổng hợp gửi theo **một lịch cố định** (giải thích bên dưới) | Ít cài đặt hơn mà vẫn đủ báo |

**Revert là gì?** Ở dự án, khi bạn đổi bộ lọc, sắp xếp hay ẩn cột trên một tab, thay đổi đó **chỉ là tạm, chỉ mình bạn thấy**, để một người lọc thử không làm đổi màn hình của cả nhóm. Khi đó cuối panel hiện hai nút: **Save view** (lưu cho cả nhóm thấy) và **Revert to last save** (bỏ thay đổi tạm, trở về bản cả nhóm đang dùng). Bản 2 đề xuất bỏ Revert là **sai**: thiếu nó thì người dùng lọc thử xong không có cách quay lại, nên giữ. Hai nút bỏ được là Make a copy (nhân bản tab) và Save as a new tab (lưu thay đổi tạm thành tab mới): cùng việc đó làm được bằng thêm tab rồi chỉnh.

**Đề xuất thông báo, nói cụ thể:**

| | Thiết kế nhóm | Đề xuất |
|---|---|---|
| Nhắc theo hạn | 4 mốc bật/tắt riêng: 1 ngày trước, 1 giờ trước, khi tới hạn, quá hạn 1 ngày | **Giữ nguyên** |
| Giờ gửi | Chỉ trong giờ làm việc của từng người | **Giữ nguyên** |
| Email tổng hợp (mục mới trong Inbox, @mention, bình luận, message mới) | Người dùng tự chọn nhịp: mỗi 1, 2, 4 giờ hoặc 1 lần/ngày | Bỏ ô chọn nhịp. **Email buổi sáng "Hôm nay của bạn"** lúc bắt đầu giờ làm việc: lịch và khối giờ hôm nay, việc tới hạn/quá hạn, mục mới trong Inbox, @mention và trả lời chưa đọc. Trong ngày, @mention và trả lời mới **gom lại gửi tối đa 2 giờ một lần** (cố định); không có gì mới thì không gửi |
| Tạm dừng | Pause 1 giờ, 3 giờ, tới mai, tới tuần sau; Resume | Bỏ: đã chỉ gửi trong giờ làm việc và gom 2 giờ một lần, nên không còn bị dội email. Muốn im hẳn thì tắt công tắc |
| Gửi email thử | Có | Giữ (để người dùng kiểm tra email có vào hộp thư rác không) |

Lý do: email buổi sáng trả lời đúng câu hỏi chính của sản phẩm "hôm nay có gì"; người dùng gần như không bao giờ chỉnh nhịp gửi, nên một lịch cố định hợp lý dễ dùng hơn 4 lựa chọn.

### 4.4. Sửa thiết kế chưa hay — **đã chốt 2026-10-27**

| # | Hiện tại | Vấn đề với người dùng thật | Đề xuất |
|---|---|---|---|
| 1 | Việc được giao vào Inbox của người nhận và **không hiện trên bảng dự án** cho tới khi người nhận xác nhận (BR03) | Trưởng nhóm giao việc xong thì việc *biến mất* khỏi bảng, tưởng lỗi; người nhận quên xác nhận thì việc "treo" mà không ai thấy | Việc vẫn hiện trên bảng dự án kèm nhãn **"Chờ nhận"**; người nhận vẫn xác nhận trong Inbox; quá 2 ngày chưa nhận thì đưa vào email buổi sáng của trưởng nhóm |
| 2 | Chỉ mời được email **đã có tài khoản** (US13) | Bạn cùng nhóm chưa đăng ký thì không mời được. Đây là **cửa lan truyền chính** của sản phẩm mà lại bị chặn | Mời bằng email bất kỳ hoặc **link mời**; người chưa có tài khoản đăng ký xong thì vào thẳng dự án |
| 3 | Người dùng mới vào app trống trơn | Không biết bắt đầu từ đâu, rời app ngay | **Hướng dẫn lần đầu 3 bước**: đặt giờ làm việc → dán link lịch `.ics` → xếp việc đầu tiên |

### 4.5. Thêm mới — **đã chốt 2026-10-27**

Tiêu chí: chỉ thêm thứ giúp người dùng **chuyển sang Kairo** hoặc **yên tâm ở lại**.

| Tính năng | Mô tả | Vì sao |
|---|---|---|
| **Import CSV** vào dự án | Tải file hoặc dán CSV (xuất từ Google Sheet phân công): tên việc, người phụ trách (email), hạn, section, mô tả. Màn **xem trước**: ghép cột file ↔ trường Kairo, báo dòng lỗi (email không phải thành viên, ngày sai định dạng), bấm xác nhận mới nhập. Việc nhập vào ở `todo` (người nhập chủ động, không qua Inbox). Cả lần nhập là **một lô trong audit log** → hoàn tác được cả lô | Google Sheet là đối thủ thật của trưởng nhóm; chuyển sang mất 1 phút thay vì gõ lại 30 việc |
| **Export CSV** | Xuất danh sách việc của dự án hoặc My tasks theo **bộ lọc đang xem**; xuất bảng Đóng góp. Mã hóa UTF-8 có BOM để Excel mở đúng tiếng Việt | Người dùng tin dữ liệu của mình lấy ra được; giảng viên/nhóm mở bằng Excel. Báo cáo đóng góp PDF vẫn giữ để nộp minh chứng |
| **Mẫu dự án** | Khi tạo dự án chọn: Trống, hoặc **Đồ án môn học** (section To do / In progress / Review / Done; các mốc: Chốt đề tài, Demo giữa kỳ, Nộp báo cáo, Vấn đáp; field Story points). Mẫu là danh sách cố định trong mã, không cho người dùng tự tạo mẫu | Người mới có khung ngay, hợp với hướng dẫn lần đầu; chi phí thấp |

**Đã cân nhắc nhưng không thêm:**

| Tính năng | Vì sao không |
|---|---|
| Việc lặp lại | Moodle xuất `.ics` nên deadline lặp đã tự vào qua lịch |
| Thêm nhanh toàn cục | Làm chung với phương án AI "gõ câu tự nhiên" ở giai đoạn 6 |
| Import từ Trello/Asana | Sinh viên ít dùng; CSV đã đủ |
| Người dùng tự tạo mẫu dự án | Chưa có nhu cầu thật; thêm khi có người xin |

### 4.6. Mâu thuẫn trong tài liệu nhóm cần chốt

| # | Mâu thuẫn | Đề xuất |
|---|---|---|
| 1 | Trạng thái: `README.md`, `PRODUCT.md` ghi 5 trạng thái (`todo → in_progress → review → done`); chương 2 (BR02) chốt 3 trạng thái `inbox`, `todo`, `done` + section | Theo **chương 2** (chi tiết và mới hơn); sửa README, PRODUCT.md trong bản này |
| 2 | Responsive: `PRODUCT.md` ghi "chỉ desktop"; đề bài yêu cầu "dùng được trên desktop và mobile, không chỉ thu nhỏ" | Mọi màn xem/sửa đều responsive. Kéo thả trên mobile thay bằng nút/form (đã có "Xếp vào ô trống đầu tiên"). Ưu tiên chăm chút 3 màn: Hôm nay, Inbox, chi tiết việc |
| 3 | Chương 2 quyết định bỏ "All activity" (dòng 24 bảng 2.1) | Thêm lại dưới dạng tab **Lịch sử** cho audit trail (mục 5) |
| 4 | Ngôn ngữ: `PRODUCT.md` chốt giao diện tiếng Anh | Người dùng thật là sinh viên Việt Nam thì nên dùng tiếng Việt. Cần bạn quyết |
| 5 | Tên "Kairo" chưa chốt | Giữ; chốt trước khi đưa online (cần mua tên miền) |

## 5. Thiết kế audit trail (đưa vào giai đoạn thiết kế)

### 5.1. Người dùng cần gì (theo thứ tự hay gặp)

1. **Lỡ tay xóa** → cần hoàn tác **ngay**. Đây là trường hợp gặp nhiều nhất. Giải pháp: toast "Đã xóa · Hoàn tác".
2. **Phát hiện muộn** là có người xóa hoặc sửa mất nội dung → cần tìm lại. Giải pháp: **Thùng rác** của dự án và tab **Lịch sử** trong việc/page.
3. **Tranh cãi ai làm gì, hoặc cần chấm điểm** → cần bằng chứng. Giải pháp: **báo cáo đóng góp** của dự án.
4. **Quản trị viên điều tra sự cố** → cần biết ai làm gì, lúc nào. Giải pháp: trang nhật ký admin (đã có mockup), không hiển thị nội dung việc.

### 5.2. Ghi gì, không ghi gì

| Ghi | Không ghi (gây nhiễu) |
|---|---|
| **Việc:** tạo; sửa tiêu đề, mô tả, hạn, người phụ trách, dự án, section, field; hoàn thành, mở lại; xóa, khôi phục | **Dời khối giờ cá nhân** (chỉ ghi khi xóa khối) |
| **Dự án:** tạo, đổi tên, lưu trữ, xóa, khôi phục | **Đổi bộ lọc, sắp xếp** trên giao diện |
| **Thành viên:** mời, đổi vai trò, gỡ | **Thao tác chỉ đọc/xem** |
| **Page:** lưu nội dung, xóa | **Gõ từng chữ** trong mô tả/page: gộp các lần sửa liên tiếp của cùng một người trong 5 phút thành một dòng |
| **Bình luận, message:** sửa, xóa (message bị xóa vẫn khôi phục được kèm các trả lời) | |
| **Tệp/link:** thêm, xóa | |
| **Field:** xóa field, xóa option (mất giá trị trên nhiều việc) | |
| **Nguồn lịch:** thêm, xóa | |
| **Tài khoản:** khóa, mở khóa | |

### 5.3. Màn hình cần thiết kế thêm

| Màn | Ở đâu | Nội dung |
|---|---|---|
| Toast hoàn tác | Mọi chỗ có xóa | "Đã xóa việc 'X' · Hoàn tác", tự ẩn sau khoảng 6 giây |
| Tab **Lịch sử** | Panel chi tiết việc (cạnh Comments) và trong Page | Dòng thời gian: ai, lúc nào, đổi gì (`cũ → mới`); nội dung dài thì có "Xem bản trước"; nút **Khôi phục giá trị này**, cảnh báo nếu giá trị đã bị sửa tiếp sau đó |
| **Hoạt động** của dự án | Tab mới trong dự án | Dòng thời gian toàn dự án, lọc theo người, hành động, ngày |
| **Thùng rác** | Trong dự án và trong My tasks (việc cá nhân) | Danh sách đã xóa, ai xóa, khi nào, nút Khôi phục; tự xóa hẳn sau 30 ngày |
| **Đóng góp** | Gộp vào Dashboard dự án (bảng Members) | Mỗi thành viên: việc được giao, việc xong, Story points xong, số lần cập nhật, bình luận; bấm vào ra danh sách việc và dòng thời gian của người đó; nút **Xuất minh chứng** (in/PDF) |
| Nhật ký admin | Đã có mockup `audit.blade.php` | Ẩn nội dung việc; chỉ hiện ai, hành động, loại đối tượng, thời điểm, IP |

> Bảng 5.3–5.4 là bản đề xuất ban đầu. Đã thay bởi `docs/decision.md` ngày 28/10: Activity là panel (không phải tab), Trash là của từng người (mục thanh bên), Chủ dự án khôi phục mục người khác xóa từ Activity, bảng Members đổi thành Contribution.

### 5.4. Quyền

| | Owner | Editor | Viewer | Admin |
|---|---|---|---|---|
| Xem Lịch sử / Hoạt động | ✓ | ✓ | ✓ | Chỉ siêu dữ liệu, không nội dung |
| Hoàn tác ngay (toast) | ✓ | ✓ (thao tác của mình) | – | – |
| Khôi phục từ Thùng rác | ✓ | Việc do mình xóa (đề xuất) | – | – |
| Khôi phục giá trị cũ | ✓ | Đề xuất ✓ (thao tác khôi phục cũng được ghi log, nên khó lạm dụng) | – | – |
| Xuất minh chứng đóng góp | ✓ | ✓ | ✓ | – |

### 5.5. Thay đổi dữ liệu (cập nhật ERD chương 2)

- **`audit_logs`** (chỉ thêm):
  - Cột: `user_id`, `action`, `auditable_type`, `auditable_id`, `project_id`, `old_values` JSON, `new_values` JSON, `ip`, `user_agent`, `created_at`.
  - Chỉ mục: `(project_id, created_at)`, `(auditable_type, auditable_id)`, `(user_id, created_at)`.
- **Xóa mềm** (`deleted_at`): thêm cho `attachments`, `calendar_sources`; `tasks`, `projects`, `pages`, `comments`, `messages` đã có.
- **Thêm** `project_invitations` (email, token, vai trò, hạn dùng) cho link mời (mục 4.4).
- **Cách ghi:** dùng sự kiện model của Eloquent qua trait `Auditable`. Quy ước: thao tác cần ghi vết phải đi qua model/Service, không dùng `update()` hàng loạt.

## 6. Đối chiếu đề bài

| Yêu cầu đề bài (mục 2.6) | Đáp ứng bằng |
|---|---|
| Xác thực, phân quyền | Breeze + vai trò hệ thống + owner/editor/viewer, Policy ở server |
| CRUD dữ liệu chính | Việc, dự án, thành viên, field, view, page, tệp, nguồn lịch, khối giờ, bình luận |
| Tìm kiếm / lọc / phân trang | My tasks, Projects, Inbox, Documents, Hoạt động, Thùng rác, nhật ký admin |
| Luồng nghiệp vụ chính | Lịch `.ics`/email → Inbox → phân loại → xếp giờ → hoàn thành (+ khôi phục) |
| Quản trị | Người dùng, khóa tài khoản, nhật ký |
| Dashboard | Dashboard My tasks, Dashboard dự án + Đóng góp |
| Xử lý lỗi | Lỗi đồng bộ `.ics` không mất dữ liệu cũ; trang 403/404/419/500 |
| Responsive | Mọi màn responsive, thay kéo thả bằng nút/form trên mobile |
| Audit (khuyến khích) | Vượt yêu cầu: có khôi phục và báo cáo đóng góp |
| Triển khai online (cộng điểm) | Bắt buộc với mình vì cần người dùng thật |

## 7. Câu hỏi cần bạn chốt — **đã trả lời 2026-10-27**

Trả lời: 1 đồng ý · 2 đồng ý · 3 đồng ý · 4 **tiếng Anh** · 5 đồng ý · 6 Moodle **xuất được** `.ics` · 7 không phỏng vấn. Chi tiết ở `docs/decision.md`.

1. Đồng ý bỏ **chế độ Tháng của Schedule**?
2. Đồng ý **làm gọn View** (bỏ Make a copy, Save as a new tab, đổi icon; giữ Save view, Revert)?
3. Đồng ý **đề xuất thông báo** ở mục 4.3 (giữ 4 mốc nhắc; email buổi sáng; @mention gom 2 giờ một lần; bỏ Pause)?
4. Ngôn ngữ giao diện: **tiếng Việt** hay giữ **tiếng Anh**?
5. Trạng thái việc theo **chương 2** (3 trạng thái + section)?
6. Bạn có kiểm tra được Moodle/cổng sinh viên của trường có xuất link `.ics` không?
7. Có muốn phỏng vấn nhanh 5–10 bạn trước khi chốt thiết kế không? (mình soạn sẵn bộ câu hỏi 10 phút)
