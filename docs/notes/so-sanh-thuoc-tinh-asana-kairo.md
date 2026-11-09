# So sánh Thuộc tính Mặc định và Loại Trường giữa Asana và Kairo

> Tài liệu tổng hợp đối chiếu kiến trúc dữ liệu thuộc tính công việc (Task Attributes / Fields) và các kiểu trường tùy chỉnh (Field Types) giữa Asana và Kairo. Dùng làm cơ sở tham chiếu để đưa ra quyết định mở rộng tính năng trong các đợt phát triển tiếp theo.
> Cập nhật: 2026-11-09.

---

## 1. Bảng 1: Thuộc tính Mặc định Có sẵn (Default Columns / Fields)

Đối chiếu 12 thuộc tính có sẵn của Asana (trong menu *Show/hide columns* của List view) với hiện trạng mã nguồn Kairo:

| STT | Thuộc tính Asana | Kairo hiện tại | Trạng thái trong Codebase Kairo | Phân tích & Đánh giá |
|:---:|---|:---:|---|---|
| 1 | **Assignee**<br>*(Người phụ trách)* | ✅ **ĐÃ CÓ** | `COLUMNS.assignee` (`tasks.js:91`) | Hiển thị avatar tròn; hỗ trợ phân công hoặc gỡ gán thành viên. |
| 2 | **Due date**<br>*(Hạn chót)* | ✅ **ĐÃ CÓ** | `COLUMNS.due` (`tasks.js:92`) | Hỗ trợ ngày bắt đầu (`start_date`), hạn chót (`due`), giờ hạn (`due_time`). |
| 3 | **Collaborators**<br>*(Người cộng tác)* | ❌ **CHƯA CÓ** | Chưa có trong CSDL và UI | Dùng để thêm nhiều người cùng theo dõi/nhận thông báo khi task có cập nhật. Kairo hiện mô hình hóa theo 1 Assignee + người tạo việc. |
| 4 | **Created by**<br>*(Người tạo)* | ✅ **ĐÃ CÓ** | `COLUMNS.createdBy` (`tasks.js:95`) | Đã có sẵn dữ liệu và component render trong List view, mặc định đang tắt (`on: false`). |
| 5 | **Created on**<br>*(Ngày tạo)* | ✅ **ĐÃ CÓ** | `COLUMNS.created` (`tasks.js:96`) | Đã có sẵn dữ liệu `createdAt`, mặc định đang tắt (`on: false`). |
| 6 | **Last modified on**<br>*(Ngày sửa gần nhất)* | ✅ **ĐÃ CÓ** | `COLUMNS.modified` (`tasks.js:97`) | Đã có sẵn dữ liệu `updatedAt`, mặc định đang tắt (`on: false`). |
| 7 | **Completed on**<br>*(Ngày hoàn thành)* | ✅ **ĐÃ CÓ** | `COLUMNS.completed` (`tasks.js:98`) | Đã có sẵn dữ liệu `completedAt`, mặc định đang tắt (`on: false`). |
| 8 | **Projects**<br>*(Dự án trực thuộc)* | ⚠️ **MỘT PHẦN** | `COLUMNS.visibility` (`tasks.js:94`) | Kairo hiện chỉ có ở *My tasks* (chuyển đổi giữa "Only me" hoặc Dự án). Trong Project view chưa có vì Kairo chưa hỗ trợ đa dự án (multi-homing: 1 việc nằm trong nhiều dự án). |
| 9 | **Tags**<br>*(Thẻ nhãn màu)* | ❌ **CHƯA CÓ** | Chưa có bảng `tags` riêng | Kairo đang dùng Custom Fields (`single_select` / `multi_select`) để thay thế vai trò phân loại của Tags. |
| 10 | **Blocked by**<br>*(Bị chặn bởi)* | ✅ **ĐÃ CÓ** | `COLUMNS.blockedBy` (`tasks.js:99`) | Đã có sẵn chip liên kết phụ thuộc và đường nối Timeline màu đỏ khi có xung đột ngày. |
| 11 | **Blocking**<br>*(Đang chặn việc khác)* | ✅ **ĐÃ CÓ** | `COLUMNS.blocking` (`tasks.js:100`) | Đã có sẵn chip liên kết phụ thuộc xuôi. |
| 12 | **Attachments**<br>*(Tệp đính kèm)* | ✅ **ĐÃ CÓ** | `COLUMNS.files` (`tasks.js:101`) | Đã có icon kẹp ghim và số lượng file đính kèm. |

> **Tổng kết Bảng 1:** Kairo đã có sẵn **9/12 thuộc tính** trong codebase frontend. Chúng chỉ đang được để ở trạng thái ẩn mặc định (`on: false`), người dùng chỉ cần bật trong *Show/hide columns* là xuất hiện trên bảng.

---

## 2. Bảng 2: Các Loại Trường Tùy Chỉnh (Custom Field Types)

Đối chiếu 11 kiểu trường tùy biến của Asana với hiện trạng mã nguồn Kairo:

| STT | Loại trường Asana | Kairo hiện tại | Định dạng & Cách hoạt động | Đánh giá & Độ ưu tiên triển khai |
|:---:|---|:---:|---|---|
| 1 | **Single-select**<br>*(Chọn 1 nhãn)* | ✅ **ĐÃ CÓ** | `FIELD_TYPES.single_select`<br>(`tasks.js:56`) | Hộp chọn thả xuống với các nhãn có màu sắc khác nhau. Rất hay dùng (Trạng thái, Phân loại, Section). |
| 2 | **Multi-select**<br>*(Chọn nhiều nhãn)* | ✅ **ĐÃ CÓ** | `FIELD_TYPES.multi_select`<br>(`tasks.js:57`) | Cho phép chọn cùng lúc nhiều nhãn màu (thay thế cho Tags). |
| 3 | **Date**<br>*(Ngày tháng)* | ✅ **ĐÃ CÓ** | `FIELD_TYPES.date`<br>(`tasks.js:60`) | Bộ chọn ngày tháng độc lập với hạn chót chính. |
| 4 | **People**<br>*(Thành viên)* | ❌ **CHƯA CÓ** | Chọn tài khoản từ danh sách thành viên dự án | **Độ ưu tiên CAO:** Rất hữu ích (làm người duyệt, QA, Tester...) và dễ triển khai vì Kairo đã có sẵn danh sách `st.members(project)`. |
| 5 | **Reference**<br>*(Tham chiếu)* | ❌ **CHƯA CÓ** | Liên kết trỏ tới một Task/Project/Mục khác | Độ ưu tiên THẤP: Cần quản lý quan hệ thực thể phức tạp, đồ án sinh viên chưa cần thiết. |
| 6 | **Lookup**<br>*(Tra cứu tự động)* | ❌ **CHƯA CÓ** | Tự động lấy giá trị từ bản ghi liên kết Reference | Độ ưu tiên THẤP: Đi kèm Reference, logic truy vấn phức tạp. |
| 7 | **Text**<br>*(Văn bản ngắn)* | ✅ **ĐÃ CÓ** | `FIELD_TYPES.text`<br>(`tasks.js:59`) | Nhập chuỗi văn bản tự do. |
| 8 | **Number**<br>*(Con số)* | ✅ **ĐÃ CÓ** | `FIELD_TYPES.number`<br>(`tasks.js:58`) | Nhập số thực hoặc số nguyên; hỗ trợ tính điểm Story points cho Dashboard. |
| 9 | **Formula**<br>*(Công thức)* | ❌ **CHƯA CÓ** | Tính toán biểu thức số học giữa các trường | Độ ưu tiên THẤP: Tính năng nâng cao doanh nghiệp (Enterprise), chưa cấp thiết. |
| 10 | **ID**<br>*(Mã tự tăng)* | ❌ **CHƯA CÓ** | Tự sinh mã định danh (vd: `TASK-101`) | Độ ưu tiên TRUNG BÌNH: Thích hợp nếu muốn làm giao diện theo phong cách Jira/Issue tracker. |
| 11 | **Timer**<br>*(Đồng hồ bấm giờ)* | ❌ **CHƯA CÓ** | Nút bấm giờ thực tế (Time tracking) | Độ ưu tiên TRUNG BÌNH: Có thể cân nhắc khi mở rộng sâu phân hệ Time-blocking. |

> **Tổng kết Bảng 2:** Kairo hiện có **5/11 trường cốt lõi** (`single_select`, `multi_select`, `date`, `text`, `number`). Trường **`People`** là ứng viên sáng giá nhất để bổ sung tiếp theo.

---

## 3. Quyết định Thiết kế Thẻ Kanban (Board Card)

1. **Chân thẻ cố định (Card Footer):** Luôn giữ `Assignee` (Avatar) và `Due date` (Huy hiệu ngày) ở chân thẻ giống Asana.
2. **Chỉnh sửa nhanh trực tiếp trên thẻ (Inline Quick-edit):**
   - Bấm vào Avatar (hoặc avatar nét đứt `[ + ]` khi chưa có người) ➔ Mở popover chọn thành viên nhanh ngay tại thẻ.
   - Bấm vào Huy hiệu ngày (hoặc icon lịch nét đứt khi chưa có ngày) ➔ Mở bộ chọn ngày mini `<x-date-picker>` ngay tại thẻ.
   - Cả hai thao tác đều cập nhật tức thì mà không cần mở Detail Panel.
3. **Thân thẻ:** Chỉ hiển thị các nhãn Custom Fields (`Category`, `Effort`, `Points`...) theo cấu hình *Show/hide fields*. Không đưa các trường siêu dữ liệu kiểm toán hệ thống (`Created on`, `Last modified on`...) lên thẻ để tránh rác thị giác.
