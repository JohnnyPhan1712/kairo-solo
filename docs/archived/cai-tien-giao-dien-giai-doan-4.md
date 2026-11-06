# Bản đặc tả yêu cầu chi tiết: Cải tiến giao diện giai đoạn 4 (Chuẩn Asana)
> **Đã lưu trữ 2026-11-06** — không còn dùng; giữ để tra lại. Các mục đã làm nằm trong git log; mục còn mở chuyển sang `docs/notes/yeu-cau-cai-tien.md`.

> **Mục đích tài liệu:** Tài liệu đặc tả yêu cầu giao diện và hành vi tương tác (SRS / UI Specification) độc lập và toàn diện. Tài liệu mô tả chi tiết từng pixel, màu sắc, vị trí, menu context, luồng tương tác và trường hợp biên mà không cần phụ thuộc vào hình ảnh, sẵn sàng để giao cho bất kỳ model AI hoặc lập trình viên nào triển khai trực tiếp.
>
> **Phân nhóm triển khai theo tiến độ Giai đoạn 4:**
> - **PHẦN I — NHÓM 2 (Thay đổi thường / Giao diện thuần túy):** Chỉ sửa tầng giao diện (Blade, CSS, `tasks.js`) hoặc lưu trong cột JSON `views.config` sẵn có qua `PUT /views`. Không đụng CSDL, Backend hay báo cáo Chương 2–3. Có thể làm ngay trong Giai đoạn 4.
> - **PHẦN III (mục 18–22, thêm 2026-10-31):** trang đăng nhập kiểu Asana, lỗi mục lịch mồ côi trong Inbox, đánh giá nhận xét của Gemini và danh sách cải tiến view Inbox.
> - **PHẦN II — NHÓM 1 (Thay đổi lớn / Mở rộng nghiệp vụ & kiến trúc):** Đụng vào CSDL (migration/ERD), thêm logic/policy ở máy chủ hoặc mở rộng ngoài phạm vi thiết kế đã chốt ở `decision.md`. Thực hiện **sau khi hoàn tất 100% Giai đoạn 4**.

---

## MỤC LỤC

### PHẦN I — NHÓM 2: THAY ĐỔI THƯỜNG (Không ảnh hưởng CSDL & Backend)
1. [Bố cục & Menu Panel Chi tiết Task (Task Detail Panel)](#1-bố-cục--menu-panel-chi-tiết-task)
2. [Bộ chọn Ngày & Giờ thông minh (Date & Due Time Picker)](#2-bộ-chọn-ngày--giờ-thông-minh-date--due-time-picker)
3. [Tương tác trên Header Cột của Bảng (Resize, Reorder, Quick Sort & Menu Cột)](#3-tương-tác-trên-header-cột-của-bảng-list-view--documents-list)
4. [Kéo giãn độ rộng Panel Chi tiết Task (Resize Panel Width)](#4-kéo-giãn-độ-rộng-panel-chi-tiết-task-resize-panel-width)
5. [Tương tác & Hiển thị trên Timeline View](#5-tương-tác--hiển-thị-trên-timeline-view)
6. [Sắp xếp đa tiêu chí (Multi-level Sort) & Toolbar Pill](#6-sắp-xếp-đa-tiêu-chí-multi-level-sort)
7. [Phân nhóm 2 tầng (Primary Group & Subgroup)](#7-phân-nhóm-2-tầng-primary-group--subgroup)
8. [Chế độ xem toàn màn hình (Fullscreen Task Detail)](#8-chế-độ-xem-toàn-màn-hình-fullscreen-task-detail)
9. [Tùy chọn Bố cục & Hiển thị Thẻ Kanban (Board Options & Layout)](#9-tùy-chọn-bố-cục--hiển-thị-thẻ-kanban-board-options--layout)
10. [Tùy chọn hiển thị Timeline / Gantt Options Panel (Phần cơ bản)](#10-tùy-chọn-hiển-thị-timeline--gantt-options-panel-phần-cơ-bản)
11. [Tùy chọn hiển thị Calendar Options Panel](#11-tùy-chọn-hiển-thị-calendar-options-panel)
12. [Thanh tìm kiếm Topbar: bỏ badge Ctrl K và làm tìm kiếm chạy thật](#12-thanh-tìm-kiếm-topbar-bỏ-badge-ctrl-k-và-làm-cho-tìm-kiếm-chạy-thật) *(Nhóm 1 nhẹ, đã chốt 2026-11-01)*
    - Phụ lục Phần I: bản đồ file dự kiến, nghiệm thu, thứ tự làm

### PHẦN II — NHÓM 1: THAY ĐỔI LỚN (Làm sau khi xong Giai đoạn 4)
13. [Nhân bản công việc (`Duplicate task` trong Menu Panel Chi tiết)](#13-nhân-bản-công-việc-duplicate-task-trong-menu-panel-chi-tiết)
14. [Giờ bắt đầu (`Start time`) & Lặp lại công việc (`Repeats` / Recurrence)](#14-giờ-bắt-đầu-start-time--lặp-lại-công-việc-repeats--recurrence)
15. [Phân quyền & Khóa trường tùy biến (`Field access and permissions`)](#15-phân-quyền--khóa-trường-tùy-biến-field-access-and-permissions)
16. [Cài đặt phụ thuộc nâng cao trên Timeline (`Dependency settings`: Auto-schedule, Critical path, Baseline)](#16-cài-đặt-phụ-thuộc-nâng-cao-trên-timeline-dependency-settings)
17. [Cơ chế Lưu View thành Tab mới (`Save as a new tab` trên Split Button)](#17-cơ-chế-lưu-view-thành-tab-mới-save-as-a-new-tab-trên-split-button)

### PHẦN III — ĐỢT BỔ SUNG 2026-10-31: TRANG ĐĂNG NHẬP VÀ INBOX
18. [Thiết kế lại trang đăng nhập theo kiểu Asana](#18-thiết-kế-lại-trang-đăng-nhập-theo-kiểu-asana) *(Nhóm 2)*
19. [LỖI: mục lịch còn trong Inbox sau khi xóa nguồn lịch](#19-lỗi-mục-lịch-còn-trong-inbox-sau-khi-xóa-nguồn-lịch) *(sửa lỗi, ưu tiên cao)*
20. [Đánh giá nhận xét của Gemini về view Inbox](#20-đánh-giá-nhận-xét-của-gemini-về-view-inbox)
21. [Danh sách cải tiến Inbox đã chốt](#21-danh-sách-cải-tiến-inbox-đã-chốt)
22. [Thứ tự làm đề xuất và câu hỏi còn mở](#22-thứ-tự-làm-đề-xuất-và-câu-hỏi-còn-mở)

---

# PHẦN I — NHÓM 2: THAY ĐỔI THƯỜNG (KHÔNG ẢNH HƯỞNG CSDL & BACKEND)

---

## 1. Bố cục & Menu Panel Chi tiết Task

Panel chi tiết công việc bên phải màn hình được chia thành 2 phân vùng rõ rệt: **Phân vùng Cá nhân (Personal Attributes)** ở phía trên và **Phân vùng Dự án (Project Context & Dependencies)** ở phía dưới.

```
┌────────────────────────────────────────────────────────────────────────┐
│ [✓ Mark complete]                                            ⤢  ...  ✕ │
├────────────────────────────────────────────────────────────────────────┤
│ TIÊU ĐỀ TASK (Tự động xuống dòng khi dài, giãn chiều cao)              │
│                                                                        │
│ Assignee       (HN) Huy Phan Ngọc Đức  [✕]   [ Section trong My Tasks ▼]│
│                                                                        │
│ Due date       (📅) 21 Nov             [✕]                             │
├────────────────────────────────────────────────────────────────────────┤
│ Projects                                                               │
│                                                                        │
│ ▼ [🟠] Study schedule   [ In progress ▼ ]                              │
│    │                                                                   │
│    ├── Effort         [ Medium (xanh lá) ]                             │
│    └── Category       [ English (xanh lá) ]                            │
│                                                                        │
│ Dependencies                                                           │
│   ⌛ Blocked by    Review lecture notes... (15 - 21 Nov)          [✕]   │
│   ⛔ Blocking      dslksfajssfdddd...      (28 Oct - 1 Nov)       [✕]   │
│                                                                        │
│   + Add dependencies                                                   │
├────────────────────────────────────────────────────────────────────────┤
│ Description                                                            │
│ Subtasks...                                                            │
│ Comments & Activity...                                                 │
└────────────────────────────────────────────────────────────────────────┘
(ĐÃ BỎ HOÀN TOÀN DÒNG FOOTER: "Changes save automatically" và nút Delete)
```

### 1.1. Menu `...` (More Actions) trên Top Bar
Nút ba chấm `...` trên thanh công cụ trên cùng của Task Detail mở dropdown menu gồm các tác vụ:
* `Convert to milestone` / `Convert to task` (Chuyển đổi loại việc).
* *(Tác vụ `Duplicate task` nằm ở Phần II — Mục 13).*
* Phân cách `border-t`.
* `Delete task` (Biểu tượng thùng rác `trash-2`, màu chữ đỏ `text-danger`): Xóa công việc chuyển vào Trash.
* **Loại bỏ hoàn toàn:** Không còn hiển thị dòng chữ thông báo `"Changes save automatically"` và nút `"Delete"` lẻ loi ở cuối trang (footer) nữa, vì dữ liệu đã tự động lưu ngầm và nút xóa đã nằm gọn gàng trong menu `...`.

### 1.2. Phân vùng Cá nhân (Personal Attributes)
1. **Tiêu đề công việc (Task Title):**
   * Hiển thị ở đầu tiên, cỡ chữ to rõ ràng (`text-lg font-semibold`).
   * **Tự động xuống dòng (Auto-wrap):** Khi tiêu đề dài hoặc chuỗi ký tự liên tục không dấu cách (`dslksfajssfddddddddđfsdfsadfkdsjflsfdsjfldskjflkds`), chữ tự động rớt xuống dòng 2, dòng 3 (`overflow-wrap: anywhere; word-break: break-word;`).
   * **Co giãn chiều cao (Auto-expand):** Chiều cao ô tiêu đề tự động nở rộng theo số dòng, đẩy các thuộc tính bên dưới xuống mượt mà, **tuyệt đối không xuất hiện thanh cuộn ngang**.
2. **Hàng Assignee & Section cá nhân:**
   * Cột nhãn: `Assignee`.
   * Cột giá trị: Avatar + Tên người thực hiện kèm icon `✕`.
   * **Ô chọn Section cá nhân:** Nằm ngay kế bên tên Assignee trên cùng hàng (đây là Section trong *My Tasks*, ví dụ: *Today, Upcoming, Later*).
3. **Hàng Due date:**
   * Cột nhãn: `Due date`.
   * Cột giá trị: Icon lịch + Giá trị ngày hạn kèm icon `✕`. Bấm vào sẽ mở Popover Date Picker thông minh (chi tiết ở Mục 2).

### 1.3. Phân vùng Dự án (Project Context)
1. **Tiêu đề phân cách `Projects`:**
   * Đứng riêng thành một dòng tiêu đề in đậm (`font-semibold text-fg-2`), tách biệt hoàn toàn với nhóm cá nhân ở trên.
   * Vì 1 task trong Kairo chỉ thuộc về **duy nhất 1 project** (hoặc không có project), nên:
     * **KHÔNG có nút dấu `+` (Add project)**.
     * **KHÔNG có nút icon kính lúp (Search project)**.
2. **Dòng hiển thị Project & Section dự án:**
   * **Nút mũi tên Toggle (`▶` thu gọn / `▼` mở rộng):** Đóng/mở khối thuộc tính tùy biến bên dưới.
   * **Badge màu đại diện Project:** Khối màu tròn/vuông nhỏ (cam `[🟠]`, xanh lam...) phản ánh đúng màu của Project.
   * **Tên Project:** Hiển thị rõ tên dự án (ví dụ: `Study schedule`).
   * **Dropdown Section trong dự án (Thuộc tính Single-select):** Nằm ngay cạnh tên Project (ví dụ: `To do ∨`, `In progress ∨`, `Done ∨`). Bản chất đây là thuộc tính single-select của project, cho phép đổi Section dự án ngay tại đây.
3. **Khối Custom Fields của Dự án (Khi mở rộng `▼`):**
   * Các Custom Fields thuộc dự án (như *Effort, Category, Priority...*) hiển thị thụt lề vào trong.
   * Cột trái: Tên trường + icon. Cột phải: Badge giá trị (ví dụ: `[ Medium ]`, `[ English ]`).
   * Bấm `▶` sẽ thu gọn khối này lại, chỉ giữ dòng tên Project.

### 1.4. Khối Dependencies (Phụ thuộc công việc)
* **Vị trí:** **Đặt ngay bên dưới khối Projects**.
* **Màu sắc trạng thái chuẩn Asana:**
  1. **`Blocked by` (Đang bị chặn bởi việc khác):**
     * **Màu sắc: VÀNG / CAM (Amber/Yellow - Cảnh báo hoãn).**
     * Icon: Đồng hồ cát `⌛` màu vàng.
     * Nội dung: Nhãn `Blocked by` (màu vàng) + Tên việc chặn + Khoảng ngày hạn + Nút `✕`.
  2. **`Blocking` (Đang chặn việc khác):**
     * **Màu sắc: ĐỎ (Red - Nguy cơ tắc nghẽn).**
     * Icon: Dấu tròn gạch ngang / cấm `⛔` màu đỏ.
     * Nội dung: Nhãn `Blocking` (màu đỏ) + Tên việc bị chặn + Khoảng ngày hạn + Nút `✕`.
* Dòng `+ Add dependencies` ở dưới cùng để mở popup liên kết task.

---

## 2. Bộ chọn Ngày & Giờ thông minh (Date & Due Time Picker)

Bộ chọn ngày này xuất hiện khi bấm vào ô ngày hạn trên Bảng (List view) hoặc trong Panel Chi tiết Task, được thiết kế đồng bộ theo Asana (phần `Start time` và `Repeats` tách sang Phần II — Mục 14).

```
┌────────────────────────────────────────────────────────┐
│  [ + Start date ]                 [ 30/10/26       ✕ ] │  <- Hàng Ngày
│                                   [ Due time       ✕ ] │  <- Hàng Giờ hạn (khi bật đồng hồ)
├────────────────────────────────────────────────────────┤
│                    <  October 2026  >                  │
│   M     T     W     T     F     S     S                │
│  28    29    30     1     2     3     4                │
│   5     6     7     8     9    10    11                │
│  12    13    14    15    16    17    18                │
│  19    20    21    22    23    24    25                │
│  26    27    28    29   (30)   31     1                │
│   2     3     4     5     6     7     8                │
├────────────────────────────────────────────────────────┤
│ [🕒]                                             Clear │  <- Thanh Footer
└────────────────────────────────────────────────────────┘
```

### 2.1. Hàng chọn Ngày (Date Inputs Row)
1. **Nút `+ Start date` (Bên trái):**
   * Mặc định khi task chỉ có Due date: Nút hiển thị chữ `+ Start date`.
   * Khi người dùng click vào: Nút biến thành một ô nhập văn bản `[ Start date ]` có đường viền bo góc. Người dùng có thể click ngày trên lịch để gán ngày bắt đầu, hoặc gõ trực tiếp `DD/MM/YY`.
   * Khi đã có Start date: Ô hiển thị giá trị ngày (ví dụ: `25/10/26`) kèm icon `✕` để hủy bỏ Start date và quay về dạng nút `+ Start date`.
2. **Ô `Due date` (Bên phải):**
   * Hiển thị ngày hạn được chọn (ví dụ: `30/10/26`).
   * Khi đang focus chọn ngày này: Ô có viền sáng nổi bật (`ring-1 ring-white` hoặc `border-white`).
   * Có dấu `✕` bên trong ô để xóa nhanh ngày hạn.

### 2.2. Hàng chọn Giờ hạn (`Due time` - Khi bật icon Đồng hồ)
Khi người dùng bấm vào **Icon Đồng hồ `🕒`** ở thanh footer:
* Ô `[ Due time ]` xuất hiện: Khi bấm vào mở dropdown danh sách các mốc thời gian cách nhau 30 phút (`00:00`, `00:30`, ..., `20:00`, `20:30`, `21:00`, ..., `23:30`) có thanh cuộn dọc mượt mà để chọn giờ hết hạn cụ thể.
* Có nút `✕` để xóa giờ mà không làm mất ngày.

### 2.3. Lưới hiển thị Lịch (Calendar Grid)
* **Thanh điều hướng:** Nút lùi tháng `<` bên trái, tiêu đề tháng năm ở giữa (ví dụ `October 2026`), nút tiến tháng `>` bên phải.
* **Tiêu đề thứ:** 7 cột tương ứng `M  T  W  T  F  S  S` (Thứ Hai đến Chủ Nhật).
* **Hiển thị ngày:**
  * Các ngày thuộc tháng trước hoặc tháng sau hiển thị màu chữ mờ (`text-fg-3`).
  * Ngày hôm nay hiển thị chữ đậm hoặc dấu chấm phân biệt.
  * **Ngày được chọn:** Được bao quanh bởi một khối tròn màu xanh dương đậm (`bg-blue-600 text-white font-semibold`).
  * **Khoảng thời gian (Range):** Nếu có cả Start date và Due date, dải ngày nằm giữa 2 mốc được tô màu nền xanh nhẹ (`bg-blue-600/20`) kết nối liền mạch từ ngày bắt đầu đến ngày kết thúc.

### 2.4. Thanh Footer thao tác nhanh (Bottom Bar)
* Nằm ở dưới cùng của popup:
  * **Icon Đồng hồ `🕒`:** Bật/tắt chế độ chọn giờ. Khi bật, icon có nền màu xanh active.
  * **Nút `Clear` (Bên phải):** Xóa toàn bộ ngày bắt đầu, ngày hạn và giờ của công việc, đưa task về trạng thái không có ngày hạn.

---

## 3. Tương tác trên Header Cột của Bảng (List View & Documents List)

```
Trạng thái bình thường:          Khi Hover vào cột:             Khi đang Sort cột đó:
┌────────────────────┐          ┌────────────────────┐         ┌────────────────────┐
│ Due date           │          │ Due date        [∨]│         │ Due date  ↑     [∨]│
└────────────────────┘          └────────────────────┘         └────────────────────┘
```

### 3.1. Kéo thả đổi thứ tự cột (Column Reordering via Drag & Drop)
* Nhấn giữ chuột trái trực tiếp vào tiêu đề cột và kéo sang trái hoặc sang phải.
* Trong lúc kéo:
  * Cột đang kéo có hiệu ứng mờ nhẹ (`opacity-50`).
  * Đường chỉ báo màu xanh (drop indicator) xuất hiện giữa các cột báo vị trí sẽ chèn vào.
* Khi thả chuột: Thứ tự cột được cập nhật ngay lập tức và lưu vào cấu hình view (`cfg.columns`).

### 3.2. Bấm nhanh vào tiêu đề cột để Sort (Quick Column Sort)
* Click chuột trái vào vùng chữ tên cột (ngoài nút mũi tên `∨`):
  * **Click lần 1:** Sắp xếp cột đó theo chiều **Tăng dần (Ascending)**. Xuất hiện icon mũi tên lên `↑` ngay cạnh tên cột (ví dụ: `Due date ↑`).
  * **Click lần 2:** Đổi chiều sắp xếp sang **Giảm dần (Descending)**. Icon đổi thành mũi tên xuống `↓`.
  * **Click lần 3:** Hủy sắp xếp cột đó, đưa về trạng thái không sort (về Custom order nếu không còn cột nào sort). Icon mũi tên biến mất.
* Đồng thời đồng bộ số lượng sort lên nút `[↑ Sorts: 1  ✕]` trên thanh Toolbar.

### 3.3. Nút mũi tên xuống `∨` và Menu tùy chỉnh cột (Column Context Menu)
* Khi rê chuột (hover) vào bất kỳ ô header cột nào, xuất hiện nút mũi tên xuống `∨` ở góc phải header.
* Click vào `∨` mở Dropdown Menu ngữ cảnh:

#### Đối với Cột hệ thống (Built-in columns: Due date, Assignee, Project...):
```
┌─────────────────────────────────────────┐
│ ↑↓ Sort                               > │  (Submenu: Ascending, Descending)
│ ☰ Filter                                │  (Tạo nhanh bộ lọc theo cột này)
│ ⊞ Group                               > │  (Nhóm danh sách theo cột này)
├─────────────────────────────────────────┤
│ + Add column                            │  (Mở popover thêm cột)
│ ⇆ Move column                         > │  (Submenu: Move left, Move right)
│ 👁 Hide column                          │  (Ẩn cột này khỏi view hiện tại)
└─────────────────────────────────────────┘
```

#### Đối với Cột tùy biến (Custom Fields: Effort, Category, Priority...):
```
┌─────────────────────────────────────────┐
│ ✏ Edit field                            │  (Mở modal sửa tên, màu sắc, options)
├─────────────────────────────────────────┤
│ ↑↓ Sort                               > │  (Submenu: Ascending, Descending)
│ ☰ Filter                                │  (Tạo nhanh bộ lọc theo cột này)
│ ⊞ Group                               > │  (Nhóm danh sách theo cột này)
├─────────────────────────────────────────┤
│ + Add column                            │  (Mở popover thêm cột)
│ ⇆ Move column                         > │  (Submenu: Move left, Move right)
│ 👁 Hide column                          │  (Ẩn cột này khỏi view hiện tại)
├─────────────────────────────────────────┤
│ 🗑 Delete field                         │  (Màu đỏ - Xóa vĩnh viễn trường này)
└─────────────────────────────────────────┘
```
*(Mục `🪪 Field access and permissions >` tách sang Phần II — Mục 15).*

### 3.4. Kéo thả độ rộng cột (Column Resizing)
* Rê chuột vào vách ngăn mép phải của ô tiêu đề cột -> Con trỏ chuột chuyển sang `col-resize` (`⬄`).
* Nhấn giữ và kéo để tăng/giảm độ rộng cột thời gian thực.
* **Độ rộng tối thiểu:** Giới hạn nhỏ nhất là **60px** (không cho phép kéo thu nhỏ biến mất hoàn toàn).
* Độ rộng được lưu vào `cfg.columns = [{ key, show, w }, ...]`.
* **Min/max mọi cột (chốt 2026-11-04, như Asana):** cột thường **80–600px** (`COL_MIN`, `COL_MAX`), cột Name **240–800px** (`NAME_MIN`, `NAME_MAX`) trong `tasks.js`; máy chủ đưa giá trị ngoài khoảng về khoảng (`ViewController::WIDTHS`), nên tab cũ lưu 60–2000px vẫn lưu được. Cột Name: kéo mép phải tiêu đề Name. Chưa kéo thì Name tự giãn lấp chỗ trống (`minmax(240px, 1fr)`); đã kéo thì cố định, lưu ở `cfg.nameW`; nhấp đúp vào mép để về tự giãn.

---

## 4. Kéo giãn độ rộng Panel Chi tiết Task (Resize Panel Width)

1. **Vị trí tương tác:** Mép bên trái của Panel chi tiết (`border-l border-line`). Vùng đón chuột rộng khoảng 6px. Khi hover đổi thành con trỏ `col-resize` (`⬄`).
2. **Quy tắc giới hạn kích thước:**
   * **Độ rộng tối thiểu (Min-width):** **`440px`** (mặc định ban đầu).
   * **Độ rộng tối đa (Max-width):** **`50vw`** (1/2 chiều rộng màn hình).
3. **Trải nghiệm kéo:**
   * Kéo sang trái: Panel mở rộng dần ra giữa màn hình (tối đa 50%).
   * Kéo sang phải: Panel thu hẹp lại về sát mép phải (dừng ở 440px).
   * Nội dung bên trong co giãn linh hoạt, mượt mà.

---

## 5. Tương tác & Hiển thị trên Timeline View

```
BẢNG VIỆC (BÊN TRÁI)                      LƯỚI TIMELINE GANTT (BÊN PHẢI)
┌────────────┬─────────────┬─────────────┬──────────────────────────────────────┐
│ Assignee   │ Due date    │ Blocked by  │  Q4 2026   Today - 3 Nov   November  │
├────────────┼─────────────┼─────────────┼──────────────────────────────────────┤
│ (HN)       │ 15 - 21 Nov │             │      [=================]             │
├────────────┼─────────────┼─────────────┼──────────────────────────────────────┤
│ (👤) ACTIVE│ Today - 3Nov│             │████████████[==========]██████████████│ <- HÀNG ĐƯỢC CHỌN
└────────────┴─────────────┴─────────────┴──────────────────────────────────────┘
                                                 (Thanh bar KHÔNG hiện chữ)
```

1. **Highlight dòng được chọn (Active Row Highlighting):**
   * Khi click chọn 1 công việc:
     * Hàng trên bảng danh sách bên trái đổi màu nền sang xanh nổi bật (`bg-accent-soft`).
     * Toàn bộ hàng ngang tương ứng trên lưới biểu đồ Gantt bên phải cũng được phủ dải màu nền highlight chạy suốt chiều ngang.
2. **Hiển thị thanh Bar trên Timeline (Task Bar Clean View):**
   * **Mặc định:** Thanh bar trên lưới Timeline **KHÔNG hiển thị tiêu đề chữ bên trong thanh**.
   * Tiêu đề việc đã hiển thị đầy đủ và thẳng hàng ngay trên bảng danh sách bên trái; việc ẩn chữ trên thanh bar giúp biểu đồ Gantt thoáng mắt, không bị chữ tràn/cắt xén khi thanh bar ngắn.

---

## 6. Sắp xếp đa tiêu chí (Multi-level Sort)

1. **Không có tùy chọn mang tên "Custom order":**
   * Trạng thái danh sách quy tắc sort rỗng (`[]`) mặc định chính là **Custom order** (thứ tự kéo thả thủ công).
2. **Nút Sort trên Toolbar:**
   * Khi chưa sort: Nút hiển thị `[↑↓ Sort]`.
   * Khi đang có sort: Nút đổi thành dạng pill nổi bật: `[↑ Sorts: {số_lượng}  ✕]`.
   * **Click vào dấu `✕` trên Toolbar:** Xóa toàn bộ sort ngay lập tức và đưa danh sách về Custom order mà không cần mở popover.
3. **Popover Sorts:**
   * Nút **Clear** ở góc phải tiêu đề: Xóa sạch các quy tắc sort.
   * Mỗi dòng quy tắc gồm:
     * Tay cầm kéo thả `::` (sắp xếp thứ tự ưu tiên).
     * Dropdown chọn trường: *Start date, Due date, Assignee, Created on, Alphabetical, Custom Fields...*
     * Dropdown chiều: `Ascending` (Tăng dần) / `Descending` (Giảm dần).
     * Nút `✕` xóa tiêu chí đó. Xóa hết thì về Custom order.
   * Nút `+ Add sort` ở dưới cùng để thêm tiêu chí cấp 2, cấp 3 (Tie-breaker).

---

## 7. Phân nhóm 2 tầng (Primary Group & Subgroup)

1. **Popover Groups:**
   * Tiêu đề **Groups**, nút **Clear** bên phải (bỏ nhóm).
   * Hàng Nhóm chính: Dropdown chọn trường (*Sections, Assignee, Due date, Project, Single-select*) + Dropdown chiều (*Custom order, Ascending, Descending*) + Nút `✕`.
   * Nút `+ Add subgroup`: Thêm một trường thứ 2 làm nhóm con.
   * Áp dụng cho **List, Board, Timeline** (mở thêm Board và Timeline ngày 2026-11-05; trước đó chỉ List). Lựa chọn nhóm con giống List (Sections, Assignee, Due date, Project, field single-select; trừ field đang là nhóm chính; ẩn khi nhóm chính là None). Riêng Board: nhóm chính chỉ gồm Sections và field single-select, nhóm con lấy từ cùng danh sách đó. Lưu ở `cfg.subgroup`, `cfg.subgroupDir`, giữ khi Save view và tải lại.
2. **Hiển thị trên List View:**
   * Hiển thị cây phân cấp 2 tầng rõ ràng:
     * **Tầng 1 (Nhóm chính):** Tiêu đề lớn (Heading 1) kèm nút gấp/mở và tổng số việc.
     * **Tầng 2 (Nhóm con - Subgroup):** Tiêu đề nhỏ hơn nằm thụt lề bên trong nhóm chính kèm số lượng việc của nhóm con đó.
     * **Danh sách việc:** Xếp gọn gàng bên dưới nhóm con.
   * Kéo thả việc giữa các nhóm con sẽ tự động cập nhật cả 2 giá trị trường tương ứng.
3. **Hiển thị trên Timeline (2026-11-05):** trong mỗi nhóm chính có tiêu đề nhóm con nhỏ hơn, thụt vào, kèm số việc, gấp/mở riêng. Bảng trái và vùng thanh bên phải dùng **một danh sách hàng** (`tlRows`, hàng nhóm con cao bằng hàng việc) nên luôn thẳng hàng kể cả khi gấp/mở. Kéo đổi thứ tự trong nhóm con, kéo sang nhóm con khác (đổi cả hai field), thả lên tiêu đề nhóm con, nối phụ thuộc vẫn chạy.
4. **Hiển thị trên Board (2026-11-05), kiểu swimlane:** cột vẫn là nhóm chính; mỗi nhóm con là một hàng ngang (swimlane) cắt qua mọi cột, có tiêu đề hàng (chấm màu, tên, số việc) gấp/mở được; tiêu đề cột dính trên cùng khi cuộn. Mọi option của field nhóm con đều có hàng (kể cả hàng trống) và mọi ô (cột × hàng) đều nhận thẻ kéo vào, kể cả ô trống; kéo thẻ sang ô khác đổi cả hai field. Mỗi ô có "Add task" (thêm việc mang cả hai giá trị).

---

## 8. Chế độ xem toàn màn hình (Fullscreen Task Detail)

1. **Nút chuyển đổi:**
   * Nằm trên thanh top bar của Task Detail (cạnh nút đóng `✕`).
   * Khi ở dạng Panel bên phải: Hiển thị icon phóng to `⤢` (`maximize-2`).
   * Khi ở chế độ Fullscreen: Hiển thị icon thu nhỏ `⤡` (`minimize-2`) để quay lại dạng sidebar bình thường.
2. **Bố cục 2 cột thoáng đãng khi mở Fullscreen:**
   * Chiếm trọn màn hình làm việc (`fixed inset-0 z-40 bg-panel`).
   * **Cột trái (60%):** Tiêu đề to, các thuộc tính cá nhân, khối Projects & Dependencies, khung soạn thảo Mô tả chi tiết (Tiptap) và Subtasks.
   * **Cột phải (40%):** Lịch sử hoạt động (Activity log), luồng bình luận (Comments) và khung nhập thảo luận.
   * Dữ liệu đang nhập dở không bao giờ bị mất khi chuyển đổi qua lại.

---

## 9. Tùy chọn Bố cục & Hiển thị Thẻ Kanban (Board Options & Layout)

Phần này đặc tả toàn bộ bảng cài đặt Options bên phải của **Board View** (chế độ xem dạng thẻ Kanban), cho phép tùy biến giao diện thẻ và thông tin hiển thị trên từng cột. *(2026-11-05: Groups của Board có thêm nhóm con, hiện thành swimlane, xem mục 7.)*

```
Panel Options chính của Board:            Menu con "Layout options":
┌──────────────────────────────────────┐  ┌──────────────────────────────────────┐
│ Board                              →|│  │ ← Layout options                     │
├──────────────────────────────────────┤  ├──────────────────────────────────────┤
│ View name                            │  │ Card size                            │
│ [ Board                            ] │  │ [ Large                            ▼]│
│                                      │  │                                      │
│ 🎨 Layout options                   > │  │ Color board columns              [● ]│
├──────────────────────────────────────┤  │ (Màu cột khớp với màu option trường) │
│ 🪟 Show/hide fields      1 hidden   > │  │                                      │
│ ☰ Filters                           > │  │ Wrap task name                   [● ]│
│ ↑↓ Sorts                            > │  │ (Tự động xuống dòng tên task dài)    │
│ ⊞ Groups                            > │  │                                      │
│ ⑂ Subtasks               Collapsed  ▼│  │ (ĐÃ BỎ: Show card images)            │
├──────────────────────────────────────┤  ├──────────────────────────────────────┤
│ Send feedback                        │  │                          [Save view ▼]│
└──────────────────────────────────────┘  └──────────────────────────────────────┘
```

### 9.1. Cấu trúc Panel Options chính của Board View
Khi người dùng bấm nút **Options** trên thanh Toolbar ở tab Board, panel trượt từ cạnh phải mở ra:
1. **Header Panel:** Tiêu đề `Board` kèm nút mũi tên đóng panel `→|` ở góc phải.
2. **Khối View Name:**
   * Ô input chỉnh sửa tên tab (mặc định là `Board`).
3. **Mục `🎨 Layout options >`:** Dẫn sang menu con tùy biến kích cỡ thẻ, màu sắc và hiển thị tên task (chi tiết ở Mục 9.2).
4. **Phân cách `border-t`:**
5. **Danh mục các bộ lọc và cấu hình hiển thị:**
   * **`🪟 Show/hide fields >`:** Có huy hiệu hiển thị số trường đang ẩn (ví dụ: `1 hidden >`). Bấm vào mở menu con chọn các trường xuất hiện trên thẻ Kanban (chi tiết ở Mục 9.3).
   * **`☰ Filters >`:** Mở popover/panel lọc công việc trên Board.
   * **`↑↓ Sorts >`:** Mở menu sắp xếp các thẻ trong từng cột.
   * **`⊞ Groups >`:** Chọn trường để nhóm các cột Board (mặc định nhóm theo *Sections*, hoặc các trường *Single-select* có sẵn).
   * **`⑂ Subtasks` (Tùy chọn hiển thị việc con trên thẻ):**
     * Menu dropdown bên phải có 2 lựa chọn:
       * **`✓ Collapsed`:** Thu gọn danh sách subtasks. Thẻ Kanban chỉ hiển thị một biểu tượng nhánh cây kèm số lượng việc con (ví dụ: `⑂ 2/5`).
       * **`Expanded`:** Mở rộng hiển thị danh sách các việc con trực tiếp ngay bên trong thẻ Kanban, kèm checkbox hoàn thành nhanh từng subtask.
6. **Chân trang:** Nút liên kết `Send feedback` và nút lưu cấu hình.

### 9.2. Menu con `Layout options` (Tùy chọn Bố cục Thẻ & Cột)
Khi người dùng bấm vào mục `Layout options`, panel chuyển sang màn hình con có nút quay lại `← Layout options`:

1. **Kích cỡ thẻ (`Card size`):**
   * Dropdown lựa chọn kích thước hiển thị của thẻ:
     * `Small`: Thẻ nhỏ gọn, khoảng cách đệm (padding) hẹp, cỡ chữ nhỏ (`text-xs`), phù hợp khi muốn xem thật nhiều thẻ trên một màn hình.
     * `Medium`: Kích thước tiêu chuẩn.
     * `Large` (Mặc định trong Asana): Thẻ rộng rãi, padding thoáng, cỡ chữ tiêu chuẩn (`text-sm`), hiển thị đầy đủ các trường thông tin rõ ràng.
2. **Tô màu cột theo giá trị trường (`Color board columns`):**
   * Công tắc bật/tắt (Toggle Switch - Mặc định: **BẬT**).
   * Chú thích bên dưới: *"Column color will match the field option. Only supported for fields with color."*
   * **Hành vi hiển thị:**
     * Khi cột Kanban được nhóm theo trường có gắn màu (ví dụ: Section có màu, hoặc Single-select Status có màu xanh/cam/đỏ):
       * Dải viền trên cùng (top border) của cột hoặc toàn bộ thanh tiêu đề cột được phủ dải màu tương ứng với giá trị đó.
     * Khi nhóm theo trường không có màu: Cột hiển thị màu viền xám mặc định.
3. **Tự động xuống dòng tên task trên thẻ (`Wrap task name`):**
   * Công tắc bật/tắt (Toggle Switch - Mặc định: **BẬT**).
   * **Hành vi hiển thị:**
     * **Khi BẬT (`true`):** Nếu tên công việc dài, chữ sẽ tự động rớt xuống dòng thứ 2, thứ 3 (`whitespace-normal break-words`), giúp người dùng đọc trọn vẹn tiêu đề công việc ngay trên bảng Kanban mà không cần mở xem chi tiết.
     * **Khi TẮT (`false`):** Tên công việc bị giới hạn trên 1 dòng duy nhất, phần chữ dài vượt quá sẽ bị cắt bằng dấu ba chấm `...` (`truncate`), giúp chiều cao các thẻ đều nhau tăm tắp.
4. **Loại bỏ tính năng ảnh bìa:** Theo yêu cầu người dùng, **KHÔNG đưa tùy chọn `Show card images` vào hệ thống** để giữ giao diện tối giản, tập trung vào công việc.

### 9.3. Menu con `Show/hide fields` (Quản lý trường hiển thị trên thẻ)
Khi người dùng bấm vào `Show/hide fields`, panel chuyển sang màn hình con có nút quay lại `← Show/hide fields`:

```
┌──────────────────────────────────────┐
│ ← Show/hide fields                   │
├──────────────────────────────────────┤
│ Show, hide, and reorder card fields  │
│ in this view                  [+ Add]│
│                                      │
│ [::] (v) Effort                  [● ]│
│                                      │
│ [::] (v) Category                [● ]│
│                                      │
│ [::] (📋) Projects                [ ○]│
└──────────────────────────────────────┘
```

1. **Thanh thao tác:**
   * Dòng mô tả: *"Show, hide, and reorder card fields in this view"*.
   * Nút `+ Add`: Mở menu danh sách trường để thêm các trường mới vào thẻ.
2. **Danh sách các trường trên thẻ Kanban:**
   * Mỗi dòng đại diện cho một trường thông tin:
     * **Tay cầm kéo thả (`::`):** Cho phép kéo thả trực tiếp để sắp xếp thứ tự xuất hiện của các trường trên thẻ Kanban từ trên xuống dưới.
     * **Icon & Tên trường:** Icon loại trường (ví dụ icon số, icon thẻ tags, icon dự án...) + Tên trường (*Effort, Category, Projects, Assignee, Due date...*).
     * **Công tắc Toggle (Switch On/Off):**
       * Bật: Trường đó sẽ hiển thị giá trị trên thẻ Kanban (ví dụ badge `[ Medium ]` màu xanh lá).
       * Tắt: Ẩn trường đó khỏi thẻ Kanban (giúp thẻ gọn gàng hơn). Số lượng trường bị tắt sẽ được đếm vào huy hiệu `1 hidden` ở màn hình Options chính.

### 9.4. Lưu trữ & Bền vững cấu hình (Config Persistence)
* Cấu hình Board View được lưu trữ trong thuộc tính `cfg.board` của view:
  ```json
  {
    "cardSize": "large",
    "colorColumns": true,
    "wrapTaskName": true,
    "subtasks": "collapsed",
    "fields": [
      { "key": "effort", "show": true },
      { "key": "category", "show": true },
      { "key": "project", "show": false }
    ]
  }
  ```
* Khi người dùng bấm **Save view**, toàn bộ cấu hình này được gửi lên API `PUT /views` và lưu bền vững vào CSDL để dùng lại cho tất cả các lần mở sau.

---

## 10. Tùy chọn hiển thị Timeline / Gantt Options Panel (Phần cơ bản)

Phần này đặc tả bảng Options của **Timeline / Gantt View** cho các tùy chọn hiển thị cột, mức thu phóng và việc con. *(Mục `Dependency settings` tách sang Phần II — Mục 16.)*

**Cập nhật 2026-11-05 (người dùng yêu cầu, thay câu "không có mục Layout options" trước đây):** Timeline có dòng **`🎨 Layout options >`** ngay dưới ô View name, mở trang con có nút quay lại. Trang con chỉ có **một** ô **Color tasks by**, là danh sách thả kiểu Asana: **Theme color** (mặc định, màu của dự án như trước), các field single-select (Section, Effort, Category...) với dấu ✓ ở mục đang chọn, và sau dấu phân cách là **Add single-select field** (mở hộp Add field của List; field vừa tạo được chọn luôn; chỉ Biên tập trở lên thấy mục này). Lưu ở `cfg.timeline.colorBy` (`''`/rỗng = Theme color), giữ khi Save view và tải lại. Thanh (và hình thoi mốc) tô theo màu option của field đã chọn; việc không có giá trị (hoặc option không màu) giữ màu dự án. Không thêm tùy chọn nào khác vào Layout options của Timeline, chưa làm Dependency settings.

```
Panel Options chính của Timeline/Gantt:    Menu con "Show/hide columns":
┌──────────────────────────────────────┐  ┌──────────────────────────────────────┐
│ Gantt                              →|│  │ ← Show/hide columns                  │
├──────────────────────────────────────┤  ├──────────────────────────────────────┤
│ View name                            │  │ Show, hide, and reorder columns      │
│ [ Gantt                            ] │  │ [📅] Due date                     [● ]│
│                                      │  │ [⌛] Blocked by                    [● ]│
│ 🔍 Zoom                      Weeks  ▼│  │ [⏱] Duration                      [ ○]│
├──────────────────────────────────────┤  │ [⛔] Blocking                      [ ○]│
│ 🪟 Show/hide columns     2 hidden   > │  └──────────────────────────────────────┘
│ ☰ Filters                           > │
│ ↑↓ Sorts                     None   ▼│
│ ⊞ Groups                            > │
│ ⑂ Subtasks               Collapsed  ▼│
├──────────────────────────────────────┤
│ Send feedback                        │
│                          [Save view ▼]│
└──────────────────────────────────────┘
```

### 10.1. Cấu trúc Panel Options của Timeline / Gantt
1. **Header Panel:** Tiêu đề `Gantt` (hoặc `Timeline`) và ô input chỉnh sửa tên view `View name`.
2. **Mục `🔍 Zoom` (Mức thu phóng hiển thị):**
   * Menu dropdown chọn mức hiển thị dòng thời gian trên lưới Gantt, gồm 3 mức:
     * `Day` (Xem chi tiết theo từng ngày).
     * `Week` (Xem theo từng tuần).
     * `Month` (Xem tổng quan theo từng tháng).
3. **Phân cách `border-t`:**
4. **Các mục quản lý hiển thị:**
   * **`🪟 Show/hide columns >`:** Mở màn hình con bật/tắt các cột xuất hiện trên bảng danh sách việc bên trái biểu đồ Gantt (*Due date, Blocked by, Duration, Blocking, Assignee...*). Có badge đếm số lượng cột bị ẩn (ví dụ: `2 hidden >`).
   * **`☰ Filters >`:** Lọc công việc trên Timeline.
   * **`↑↓ Sorts`:** Dropdown sắp xếp thứ tự các hàng công việc (mặc định: `None ∨`).
   * **`⊞ Groups >`:** Gom nhóm các hàng trên Timeline theo Section hoặc Custom Field.
   * **`⑂ Subtasks`:** Dropdown chọn `Collapsed` (thu gọn cây việc con) hoặc `Expanded` (mở rộng danh sách việc con thành các thanh bar riêng trên Timeline).
5. **Chân trang:** Nút liên kết `Send feedback` và nút lưu cấu hình.

---

## 11. Tùy chọn hiển thị Calendar Options Panel

Phần này đặc tả bảng Options của **Calendar View** (Lịch tháng và Lịch tuần).

```
┌──────────────────────────────────────┐
│ Calendar                           →|│
├──────────────────────────────────────┤
│ View name                            │
│ [ Calendar                         ] │
│                                      │
│ 🎨 Layout options                   > │
│ 🔍 Zoom                     Months  ▼│
├──────────────────────────────────────┤
│ ☰ Filters                           > │
├──────────────────────────────────────┤
│ Send feedback                        │
│                          [Save view ▼]│
└──────────────────────────────────────┘
```

1. **Header Panel:** Tiêu đề `Calendar` và ô đổi tên tab view `View name`.
2. **Mục `🎨 Layout options >` (Tùy chọn bố cục lịch):**
   * Mở màn hình con cho phép tùy biến:
     * Tô màu thẻ công việc trên lịch theo màu của Section/Trường (Color tasks by field).
     * Thu nhỏ các cột ngày cuối tuần (Narrow weekends: Thu hẹp thứ 7 và Chủ Nhật để tăng không gian cho các ngày làm việc trong tuần).
3. **Mục `🔍 Zoom` (Phạm vi hiển thị lịch):**
   * Menu dropdown chuyển đổi giữa:
     * `Week` (Xem lịch tuần chi tiết).
     * `Month` (Xem lịch tháng tổng quan).
4. **Mục `☰ Filters >`:** Mở giao diện lọc công việc xuất hiện trên lịch theo người làm, dự án, thẻ hoặc trạng thái.
5. **Chân trang:** Nút `Send feedback` và nút lưu cấu hình.

---

## 12. Thanh tìm kiếm Topbar: bỏ badge Ctrl K và làm cho tìm kiếm chạy thật

> **Cập nhật 2026-11-01 (người dùng chốt phương án A):** hiện thanh tìm kiếm chỉ là một `<button>` trống (`shell.blade.php` dòng 107–109, `app-shell.blade.php` dòng 102–104), bấm không có gì xảy ra và không thuộc use case nào. Nút giả làm người dùng mất tin vào sản phẩm, nên **làm tìm kiếm tối thiểu chạy thật** thay vì chỉ bỏ badge. Mục này vì vậy là **Nhóm 1 nhẹ** (thêm một route và test, **không đổi CSDL**), không còn là Nhóm 2 thuần giao diện.

**Giao diện:**
* **Vị trí:** thanh trên cùng (`shell.blade.php` và `app-shell.blade.php`, sửa cả hai cho khớp).
* **Loại bỏ hoàn toàn** badge `Ctrl K`. Không làm phím tắt ở đợt này.
* Thanh gồm icon kính lúp `search` ở đầu trái và ô nhập thật (thay `<button>`), placeholder **`Search tasks and projects`** (bỏ chữ "events" vì chưa tìm sự kiện lịch, tránh hứa suông).
* Gõ từ 2 ký tự trở lên (trễ khoảng 250 ms) thì hiện hộp kết quả ngay dưới ô, hai nhóm **Tasks** và **Projects**, tối đa 8 mục mỗi nhóm. Mỗi dòng: tên (cắt một dòng), phụ đề (tên dự án hoặc "My tasks", và trạng thái hoàn thành nếu có).
* Chọn bằng chuột, hoặc `↑` `↓` rồi `Enter`; `Esc` hoặc bấm ra ngoài thì đóng. Không có kết quả thì hiện `No results for "<từ khóa>"`. Lỗi mạng hoặc lỗi máy chủ thì hiện một dòng báo lỗi trong hộp (không để hộp trống).
* Chọn một **việc**: mở trang chứa việc đó và bật panel chi tiết (việc dự án mở trang dự án, việc cá nhân mở My tasks). Chọn một **dự án**: mở `/projects/{project}`.

**Máy chủ:**
* Route mới `GET /search?q=` trong nhóm `auth` (tên gợi ý `search`, controller `SearchController`, hàm tìm đặt ở `TaskService` hoặc service riêng nhỏ), trả JSON `{ tasks: [...], projects: [...] }`.
* Tìm theo **tiêu đề** bằng `LIKE %q%`, thoát ký tự `%` `_` `\` của từ khóa. Chưa dùng FULLTEXT.
* Chỉ trả những gì người dùng được xem: việc cá nhân của chính mình; việc dự án khi mình là thành viên (mọi vai trò kể cả Viewer); dự án mình là thành viên. Bỏ việc đã xóa mềm. **Việc ở dự án đã lưu trữ vẫn tìm được** (chỉ đọc), có nhãn `Archived`. Việc con (có `parent_id`) vẫn tìm được, phụ đề ghi tên việc cha. Việc `inbox` cũng tìm được (chọn thì mở Inbox).
* Giới hạn độ dài `q` (tối đa 100 ký tự) và số kết quả; kiểm quyền theo `TaskPolicy`/thành viên, không tin dữ liệu từ trình duyệt.

**Nghiệm thu:**
1. Gõ tên một việc của dự án mình tham gia thì thấy và mở được; việc của dự án mình **không** là thành viên thì không bao giờ hiện (test).
2. Việc cá nhân của người khác không hiện (test, BR10).
3. Từ khóa chứa `%`, `_` không khớp tràn lan (test).
4. Khách chưa đăng nhập gọi `/search` bị chuyển về đăng nhập (đã có `RouteAccessTest` kiểm mọi route, chạy lại).
5. Không còn chữ `Ctrl K` trong `resources/views`.

**Không làm ở đợt này:** tìm sự kiện lịch, tìm trong mô tả, bình luận, Page; phím tắt `Ctrl K`; trang kết quả đầy đủ; lưu lịch sử tìm. Ghi vào Tồn đọng nếu cần sau.

---

## Phụ lục Phần I: bản đồ file dự kiến và thứ tự làm

> Dự kiến để phiên kế hoạch xác nhận lại bằng cách đọc code (chưa đọc kỹ từng file). Quy ước chung: giao diện của việc, danh sách, view dùng chung các partial `mockup/_*` qua store `tasks` (xem `docs/notes/kien-truc-code.md`), nên sửa ở `mockup/_*` và `components/` rồi mới tới `modules/*.js`; cấu hình view lưu trong `views.config` qua `PUT /views` (`ViewController`, có sẵn).

| Mục | File chính dự kiến | Gộp lượt với | Nghiệm thu tối thiểu |
|---|---|---|---|
| 12 Tìm kiếm | `components/shell`, `components/app-shell`, route + controller mới, `resources/js` (móc Alpine) | (độc lập) | Năm điều ở mục 12 |
| 1 Panel chi tiết | `components/detail-panel`, `components/dep-chips`, `components/field` | 4, 8 | Không còn footer "Changes save automatically" và nút Delete lẻ; Delete nằm trong menu `...`; tiêu đề dài không cuộn ngang |
| 4 Kéo giãn panel | `components/detail-panel`, `tasks.js` | 1, 8 | Kéo trong khoảng 440px đến 50vw, tải lại giữ độ rộng (lưu `localStorage`, cho phép hỏng) |
| 8 Toàn màn hình | `components/detail-panel` | 1, 4 | Chuyển qua lại không mất chữ đang gõ ở mô tả, bình luận |
| 2 Date picker | `components/date-picker`, `tasks.js` | (độc lập) | Chọn Start/Due, giờ hạn, Clear; hết Start date thì quay về nút `+ Start date`; ngày lưu đúng múi giờ |
| 3 Cột, 6 Sort, 7 Subgroup | `mockup/_task-view`, `mockup/_view-parts`, `tasks.js`, `modules/organize.js`, `ViewController` (kiểm schema `config` nếu có) | làm **chung một lượt** vì cùng ghi `cfg` | Kéo cột, đổi độ rộng (min 60px), sort 3 lần bấm, Sorts nhiều cấp, nhóm 2 tầng; tải lại giữ nguyên sau Save view |
| 5 Timeline | `mockup/_timeline` | 10 | Hàng chọn tô suốt chiều ngang; thanh bar không chữ |
| 9 Board, 10 Timeline, 11 Calendar options | `mockup/_view-parts`, `mockup/_task-view`, `mockup/_timeline`, `mockup/_planner` | làm chung khung panel Options | Mỗi panel mở được, đổi và Save view thì bền; chỉ đưa vào `cfg` những khóa ghi ở mục 9.4 |

**Thứ tự đề xuất cho Phần I:** 12, rồi cụm 1–4–8, rồi cụm 3–6–7, rồi 2, rồi cụm 9–10–11–5. Mỗi cụm một commit, chạy test sau mỗi cụm. Phần I bị Phần III (lỗi Inbox, đăng nhập) chen trước, xem mục 22.

**Đã chốt (2026-11-01):**
* Mục 9: view Board **đã có sẵn** (`mockup/_task-view.blade.php`, khối `type === 'board'`). Mục 9 chỉ mở rộng panel Options (Layout options, Show/hide fields, Subtasks), không dựng Board mới.
* Mục 5, 9, 10, 11: **Viewer đổi được zoom, ẩn/hiện cột và trường ở panel Options nhưng không lưu** (chỉ phía trình duyệt của họ, không gọi `PUT /views`). Với Viewer ẩn nút Save view và các mục ghi vào `cfg`; Timeline vẫn khóa kéo thả theo `canOrder`. Thêm test: Viewer không gọi được `PUT /views` đổi cấu hình dùng chung (đã bị chặn ở máy chủ thì chỉ cần giữ nguyên).
* Mục 3.3: **dùng lại hộp field sẵn có** (`openField(c.field)`, hộp Add/Edit/Delete field có Undo ở `_task-view.blade.php`). Menu `∨` chỉ gọi hộp đó; không viết hộp mới.

---

# PHẦN II — NHÓM 1: THAY ĐỔI LỚN (LÀM SAU KHI XONG GIAI ĐOẠN 4)

> **Trạng thái 2026-11-01: mục 14 (Start time, Repeats) và mục 17 (Save as a new tab) KHÔNG LÀM.** Mục 14 trái `ra-soat-san-pham.md` 4.5 (đã chốt không làm việc lặp lại), mục 17 trái `decision.md` 2026-10-27 (đã bỏ). Chỉ mở lại khi người dùng đổi quyết định và ghi vào `decision.md`. Mục 13, 15, 16 để sau, không nằm trong đợt này. Phần Start time "một mình" của mục 14 vẫn phải bỏ vì cột `tasks.start_date` là `DATE`.
>
> **Lưu ý kiến trúc:** Các mục dưới đây đụng tới cấu trúc CSDL (migration/ERD), thêm logic hoặc phân quyền ở Backend (`TaskService`, `FieldPolicy`, `TaskPolicy`), hoặc mở rộng các tính năng đã chốt lược bỏ trong `docs/decision.md`. Chỉ triển khai sau khi hoàn thành toàn bộ các Use Case của Giai đoạn 4.

---

## 13. Nhân bản công việc (`Duplicate task` trong Menu Panel Chi tiết)

* **Vị trí:** Trong menu `...` (More Actions) trên thanh công cụ trên cùng của Task Detail Panel (Mục 1.1).
* **Giao diện & Chức năng:**
  * Mục `Duplicate task` (Biểu tượng copy `copy`): Tạo bản sao của công việc hiện tại (sao chép tiêu đề, mô tả, việc con, giá trị các trường tùy biến).
* **Thay đổi Backend / Nghiệp vụ cần làm:**
  * Bổ sung logic nhân bản công việc trên store `tasks` và endpoint/service tương ứng ở máy chủ (`POST /tasks` kèm subtasks/fields hoặc route nhân bản riêng).

---

## 14. Giờ bắt đầu (`Start time`) & Lặp lại công việc (`Repeats` / Recurrence)

Mở rộng Bộ chọn Ngày & Giờ ở Mục 2 để hỗ trợ đầy đủ `Start time` và `Repeats` như Asana:

```
┌────────────────────────────────────────────────────────┐
│  [ + Start date ]                 [ 30/10/26       ✕ ] │  <- Hàng Ngày
│  [ Start time   ]                 [ Due time         ] │  <- Hàng Giờ (khi bật đồng hồ)
├────────────────────────────────────────────────────────┤
│                    <  October 2026  >                  │
│   M     T     W     T     F     S     S                │
│  28    29    30     1     2     3     4                │
│   5     6     7     8     9    10    11                │
│  12    13    14    15    16    17    18                │
│  19    20    21    22    23    24    25                │
│  26    27    28    29   (30)   31     1                │
│   2     3     4     5    (6)    7     8                │
├────────────────────────────────────────────────────────┤
│ Repeats                                      Weekly ∨  │  <- Khối Repeat (khi bật icon xoay)
│ On these days                                          │
│ [ ]   [ ]   [ ]   [ ]   [☑]   [ ]   [ ]                │
│  M     T     W     T     F     S     S                 │
├────────────────────────────────────────────────────────┤
│ [🕒]   [🔄]                                      Clear │  <- Thanh Footer
└────────────────────────────────────────────────────────┘
```

### 14.1. Phần `Start time` (Bên trái hàng chọn Giờ)
* Ban đầu hiển thị nút `+ Start time` (khi đã bật icon Đồng hồ `🕒`).
* Khi bấm vào: Chuyển thành ô `[ Start time ]` mở ra dropdown danh sách các mốc thời gian cách nhau 30 phút (`00:00`, `00:30`, ..., `23:30`).
* **Thay đổi CSDL & Backend:** Đổi hoặc bổ sung lưu giờ cho `tasks.start_date` (hiện đang là kiểu `DATE`), cập nhật `CHECK` constraint BR06 và `TaskService`.

### 14.2. Khối thiết lập Lặp lại (Recurrence / Repeats - Khi bật icon Xoay `🔄`)
Khi người dùng bấm vào **Icon Lặp lại `🔄`** ở thanh footer, khối Repeat mở rộng ra bên dưới lịch:
1. **Dropdown chu kỳ `Repeats`:**
   * Nằm ở hàng đầu tiên: Chữ `Repeats` bên trái, dropdown bên phải (mặc định là `Weekly ∨`, các tùy chọn gồm: `Daily`, `Weekly`, `Monthly`, `Yearly`, `Periodically`).
2. **Chọn ngày trong tuần (`On these days` - Khi chọn Weekly):**
   * Hiển thị dòng tiêu đề `On these days`.
   * Bên dưới là 7 ô checkbox bo tròn/vuông tương ứng với 7 thứ: `M  T  W  T  F  S  S`.
   * Ô được chọn hiển thị dấu tích xanh `☑` (ví dụ chọn thứ 6 `F`).
3. **Phản hồi trực quan trên lịch:**
   * Lịch tự động đánh dấu các ngày lặp lại kế tiếp trong tương lai bằng các vòng tròn xanh (ví dụ: ngày 30/10 và ngày 06/11 đều được đánh dấu vòng tròn xanh để người dùng thấy trước lịch lặp).
4. **Thay đổi CSDL & Backend:**
   * Thêm cột lưu quy tắc lặp (`recurrence` / `rrule`) vào bảng `tasks` và bổ sung logic tự sinh công việc kỳ kế tiếp trong `TaskService` khi đánh dấu hoàn thành công việc lặp.

---

## 15. Phân quyền & Khóa trường tùy biến (`Field access and permissions`)

Trong Menu tùy chỉnh cột của Cột tùy biến (Mục 3.3), bổ sung mục `🪪 Field access and permissions >` ngay dưới `✏ Edit field`:

```
┌──────────────────────────────────────────────┐
│ 👤 Manage field access                       │
├──────────────────────────────────────────────┤
│ ⚙ Restrict value changes in this project     │
└──────────────────────────────────────────────┘
```

1. **`👤 Manage field access` (Quản lý quyền truy cập và chỉnh sửa trường):**
   * **Giao diện & Chức năng:** Mở một modal thiết lập quyền truy cập cho trường tùy biến này:
     * *Phạm vi xem (View permissions):* Ai có thể nhìn thấy trường này (Mọi thành viên dự án hay chỉ những người được chỉ định).
     * *Phạm vi cấu hình (Field edit permissions):* Ai có quyền sửa tên trường, thêm/xóa/đổi màu các options hoặc xóa trường vĩnh viễn (mặc định chỉ Người tạo trường hoặc Project Owner).
2. **`⚙ Restrict value changes in this project` (Khóa chỉnh sửa giá trị trong dự án này):**
   * **Giao diện & Chức năng:** Dạng công tắc bật/tắt (Toggle) hoặc tùy chọn kích hoạt chế độ "Hạn chế sửa đổi giá trị".
   * **Hành vi trên UI:**
     * Khi BẬT: Toàn bộ các ô nhập/chọn giá trị của trường này trên bảng (List, Board) và trong Panel Chi tiết Task sẽ bị **khóa chỉ đọc (disabled)** đối với các thành viên thông thường (Editor / Member). Kèm biểu tượng ổ khóa nhỏ `🔒` hoặc tooltip giải thích: *"Only project admins/owner can change this value"*.
     * Chỉ có **Chủ dự án (Project Owner)** hoặc người được cấp quyền quản trị mới có thể click vào để thay đổi giá trị của trường trên các công việc.
3. **Thay đổi CSDL & Backend:**
   * Mở rộng `FieldPolicy` và `TaskPolicy` / `TaskService` để kiểm tra cờ `restrict_value_changes` khi nhận request cập nhật giá trị trường.
   * Bổ sung cột/cấu hình lưu trữ quyền trên bảng `fields` và ánh xạ với 3 vai trò (`owner`, `editor`, `viewer`).

---

## 16. Cài đặt phụ thuộc nâng cao trên Timeline (`Dependency settings`)

Trong Panel Options của Timeline / Gantt (Mục 10), bổ sung mục `🔗 Dependency settings >`:

```
┌──────────────────────────────────────┐
│ ← Dependency settings                │
├──────────────────────────────────────┤
│ Auto-schedule tasks               [● ]│
│ (Tự tính ngày dựa trên việc phụ thuộc)│
│                                      │
│ Highlight critical path           [ ○]│
│ (Đánh dấu đường găng dự án)          │
│                                      │
│ Show baseline                     [ ○]│
│ (So sánh với mốc kế hoạch cơ sở)    │
└──────────────────────────────────────┘
```

* Mở màn hình con gồm 3 công tắc thiết lập:
  1. **`Auto-schedule tasks` (Mặc định: BẬT):** Tự động dời và tính toán lại ngày cho các công việc liên quan khi một công việc phía trước bị thay đổi ngày hạn (thay vì chỉ cảnh báo xung đột ngày như BR07 hiện tại).
  2. **`Highlight critical path` (Mặc định: TẮT):** Phân tích và tô màu nổi bật chuỗi công việc "đường găng" (Critical Path) quyết định ngày về đích của toàn bộ dự án.
  3. **`Show baseline` (Mặc định: TẮT):** Hiển thị bóng mờ của mốc thời gian kế hoạch ban đầu (Baseline) để so sánh với tiến độ thực tế (cần lưu trữ snapshot ngày kế hoạch cơ sở).

---

## 17. Cơ chế Lưu View thành Tab mới (`Save as a new tab` trên Split Button)

Nâng cấp khu vực lưu cấu hình view ởทั้ง **Thanh công cụ Toolbar** và **Góc dưới của Panel Options** thành nút bấm kép (Split / Dropdown Button):

```
Trên thanh Toolbar:                     Trong Panel Options (Góc dưới):
┌─────────────────────────┐             ┌─────────────────────────┐
│ [ Save view       | ▼ ] │             │ [ Save view       | ▼ ] │
└─────────────────────────┘             └─────────────────────────┘
            │                                       │
            ▼                                       ▼
┌───────────────────────────────────────┐
│ ＋ Save as a new tab                  │
│ ↺  Revert to last save                │
└───────────────────────────────────────┘
```

* Nút được thiết kế dạng nút kép gồm 2 phần:
  1. **Nút chính (`Save view`):** Nằm bên trái. Khi bấm trực tiếp vào nút này: Hệ thống lưu ngay lập tức toàn bộ các thay đổi (bộ lọc, sắp xếp, nhóm, độ rộng cột, zoom, bố cục) đè vào cấu hình của tab view hiện tại qua API `PUT /views`. Nút chuyển về trạng thái disable hoặc biến mất (nếu view không còn thay đổi chưa lưu).
  2. **Mũi tên mở rộng (`▼`):** Nằm bên phải với đường viền phân cách mờ. Khi click vào mũi tên: Mở một menu thả xuống gồm 2 tác vụ:
     * **`＋ Save as a new tab` (Lưu thành tab mới):** Tạo một bản sao độc lập của view với toàn bộ cấu hình đang có thành một tab mới trên thanh tab (ví dụ: *Gantt (Copy)*), giữ nguyên tab gốc. *(Lưu ý: Tính năng này đã chốt lược bỏ trong `decision.md` dòng 15 và Chương 3 báo cáo nên xếp vào Nhóm 1 để làm sau nếu muốn mở rộng).*
     * **`↺ Revert to last save` (Khôi phục lần lưu gần nhất):** Hủy bỏ toàn bộ các thay đổi chưa lưu (bộ lọc tạm, sắp xếp tạm, zoom...), khôi phục view về đúng trạng thái đã được lưu trong CSDL gần nhất.

---

# PHẦN III — ĐỢT BỔ SUNG 2026-10-31: TRANG ĐĂNG NHẬP VÀ INBOX

> Gom từ phiên 2026-10-31 (chưa code gì). Phiên lập kế hoạch sau đọc phần này, `docs/progress.md` và `docs/notes/kien-truc-code.md` rồi chia bước. Phân nhóm giữ theo quy ước đầu file: **Nhóm 2** = chỉ giao diện; **Nhóm 1** = cần route, service hoặc CSDL mới; **Lỗi** = sửa sai so với thiết kế đã chốt, làm trước.

## 18. Thiết kế lại trang đăng nhập theo kiểu Asana

**Nhóm 2 (chỉ Blade, CSS, một đoạn Alpine; không đổi route hay `LoginRequest`).**

**Hiện trạng** (`resources/views/components/guest.blade.php`, `resources/views/auth/login.blade.php`): khung hai cột, trái là cột `bg-rail` rộng 420–520px chứa logo và form, phải là ô xem trước lịch trang trí (4 khối giờ giả). Form có Email, Password, "Keep me signed in", "Forgot password?", nút Sign in, liên kết Create an account.

**Mẫu cần theo** (ảnh Asana người dùng gửi): một cột giữa trang, nền phẳng, rất ít thứ.

```
 [logo Kairo]  (góc trên trái)

                 Welcome to Kairo
            To get started, please sign in

               Email address
               [__________________________]
               [        Continue          ]

               New here? Create an account

 (chân trang, chữ nhỏ: Forgot password?)
```

**Yêu cầu:**
1. Bỏ cột phải (ô xem trước lịch) và bỏ lưới hai cột; một cột căn giữa, rộng tối đa khoảng 460px, logo Kairo ở góc trên trái (như logo Asana), nền dùng màu nền sẵn của giao diện (`bg-bg`), không dùng `bg-rail` và đường kẻ dọc.
2. Tiêu đề lớn `Welcome to Kairo`, dòng phụ `To get started, please sign in` (màu `text-fg-3`). Bỏ câu "Plan the day around the time you actually have." khỏi trang này.
3. **Hai bước trên cùng một trang, không gọi máy chủ ở bước 1:**
   - Bước 1: ô `Email address` + nút `Continue` (nút chính, full width). Bấm Continue chỉ hiện ô Password (Alpine `x-show`), không kiểm email có tồn tại. Giữ UC02 "lỗi chung, không cho biết email có tài khoản hay chưa".
   - Bước 2: hiện thêm ô `Password`, "Keep me signed in", đổi nút thành `Sign in` (nút submit), có liên kết `Use a different email` để quay lại bước 1. Dữ liệu vẫn gửi bằng một `POST /login` như cũ.
   - Khi máy chủ trả lỗi (`$errors->any()`), trang nạp lại **ở bước 2** với email đã điền (`old('email')`) và thông báo lỗi chung. Khi có `request('email')` (link từ lời mời) thì điền sẵn email, vẫn bắt đầu ở bước 1.
   - Không có JavaScript thì vẫn phải đăng nhập được: ô Password và nút Sign in có sẵn trong HTML, chỉ ẩn bằng `x-cloak`/`x-show`.
4. **Không có nút đăng nhập bằng Google hay Microsoft** (người dùng chốt bỏ đăng nhập Google 2026-11-01). Chỉ có form email và mật khẩu.
5. Chân trang chữ nhỏ ở đáy: `Forgot password?`, `Create an account`. Bỏ các liên kết Terms, Privacy, Pricing... của Asana (Kairo không có các trang đó). Có thể thêm một dòng chữ nhỏ xám cho tên đồ án nếu muốn, không bắt buộc.
6. Giữ nguyên: tên trường (`email`, `password`, `remember`), `id`, `autocomplete`, `autofocus` ở ô email, `@csrf`, thông báo `session('status')`, lỗi chung, cơ chế chặn thử lại của `LoginRequest`.

**Phạm vi ảnh hưởng:**
- `x-guest` còn dùng cho Register, Forgot password, Reset password và các màn đăng nhập của mockup (`/mockup`, nhận biết bằng `request()->is('mockup*')`). Đề xuất sửa luôn khung dùng chung để cả nhóm trang xác thực cùng một kiểu (một cột giữa), và bước hai bước chỉ áp dụng cho Login. Mockup đổi theo; mockup chỉ để tham khảo nên chấp nhận được. Nếu báo cáo Word dùng ảnh chụp màn đăng nhập thì chụp lại sau khi sửa.
- Test `Account/AccountTest` dò theo tên trường và thông báo; chạy lại sau khi sửa, thêm một test kiểm trang lỗi mở ở bước 2 (có `autofocus` ở ô mật khẩu).
- Ô `autofocus`: bước 1 focus email, khi sang bước 2 focus Password bằng `$nextTick`.

---

## 19. LỖI: mục lịch còn trong Inbox sau khi xóa nguồn lịch

**Loại: sửa lỗi, ưu tiên cao, làm trước các cải tiến Inbox.**

**Triệu chứng** (ảnh người dùng gửi): thêm nguồn lịch thì sự kiện tự vào Inbox (đúng, BR25). Xóa nguồn lịch thì các dòng vẫn nằm trong Inbox. Trong ảnh, hàng loạt dòng tên `Busy`, "Added Oct 31, 13:05" (cùng một lần đồng bộ), hạn là các ngày thứ Sáu lặp lại, nguồn hiển thị chỉ còn chấm xanh không có tên.

**Nguyên nhân (đã đối chiếu code):**
- `IcsSyncService::store` tạo mỗi sự kiện mới một `Task` độc lập (`status = inbox`, `source = ics`) rồi gắn `calendar_events.task_id`.
- `CalendarSourceController::destroy` chỉ chạy `$source->delete()` (xóa mềm). `CalendarSource::$audit` không có `cascade`, và quan hệ `events()` cũng không xóa theo. Hậu quả: **việc ở Inbox không bị đụng tới**, vẫn đúng điều kiện của `Task::inboxOf` (assignee là mình, `status = inbox`, không có `parent_id`).
- Hậu quả phụ chính là lỗi "chấm tròn mồ côi" mà Gemini nêu (mục 20, nhóm 1 điểm 1): `TaskService::inbox` nạp `calendarEvent.source`, nhưng nguồn đã xóa mềm nên là `null`, `from` rỗng, còn trang Blade tra `$sources` (chỉ gồm nguồn chưa xóa) thì ra màu mặc định. Đây không phải lỗi Blade riêng mà là dữ liệu mồ côi.
- Cùng gốc ở đường thứ hai: khi đồng bộ, sự kiện **biến mất khỏi file `.ics`** (người dùng xóa sự kiện ở Google/Moodle) bị xóa bằng `CalendarEvent::whereKey($old->pluck('id'))->delete()` mà việc Inbox gắn với nó vẫn còn. Cũng là "xóa lịch nhưng còn trong Inbox".

**Hành vi đúng cần có** (bám UC25 bước 1b, UC26 bước 5–7, BR25, BR38, decision 2026-10-28 "xóa mục Inbox kèm Undo"):
1. **Xóa nguồn lịch:** các việc **còn ở Inbox** sinh từ sự kiện của nguồn đó (`status = inbox`, `source = ics`, gắn qua `calendar_events.task_id`) được xóa mềm **trong cùng lô `AuditService::batch`** với nguồn, nên Undo ở toast hoặc Restore ở Trash đưa lại cả nguồn lẫn các mục Inbox. Việc **đã chuyển** sang `todo` hoặc `done` vẫn giữ nguyên (đúng UC25 1b "việc đã chuyển từ sự kiện vẫn giữ").
2. **Đồng bộ phát hiện sự kiện đã bị xóa ở nguồn:** nếu việc gắn với nó **vẫn ở Inbox** thì xóa mềm việc đó (một bản ghi `deleted` do hệ thống, không người dùng, như các việc `.ics` đã ghi `user_id` rỗng). Việc đã `todo` hoặc `done` giữ nguyên (người dùng đã làm việc với nó).
3. **Dữ liệu hiện có đã bị mồ côi** (như ảnh): cần một lần dọn: xóa mềm các việc `inbox`, `source = ics` mà `calendar_events` của chúng thuộc nguồn đã xóa mềm. Làm bằng lệnh Artisan một lần hoặc migration dữ liệu; việc bị dọn nằm trong Trash 30 ngày nên không mất hẳn.
4. **Phòng thủ ở truy vấn:** `TaskService::inbox` bỏ qua việc `ics` có sự kiện thuộc nguồn đã xóa (`whereDoesntHave` hoặc `whereHas('calendarEvent.source')` cho nhánh `source = ics`), để không bao giờ hiện lại dòng không có tên nguồn, kể cả khi lỡ có dữ liệu mồ côi mới.
5. **Khôi phục nguồn từ Trash** (đang ghi ở Tồn đọng "khôi phục nguồn lịch: sự kiện cũ hiện lại ngay..."): lô Undo/Restore đã kéo theo các việc Inbox bị xóa chung lô nên hiện lại cùng nguồn. Cần kiểm lại `AuditService::undo` và Restore ở Trash xử lý đúng khi lô có việc con kiểu này.

**Gợi ý cài đặt:**
- Thêm hàm ở `IcsSyncService` (ví dụ `inboxTasksOf(CalendarSource|Collection $events)`) lấy các `Task` đang `inbox` gắn với sự kiện; gọi ở `CalendarSourceController::destroy` bên trong `batch()` và ở `store()` cho các sự kiện bị bỏ.
- Hoặc khai báo `cascade` mới trong `CalendarSource::$audit` qua một quan hệ `inboxTasks()` (`hasManyThrough` qua `calendar_events`) lọc `status = inbox`. Cách này dùng sẵn cơ chế cascade của `Auditable` (BR38), nhưng quan hệ phải lọc đúng chỉ mục Inbox; cân nhắc khi lập kế hoạch.
- Test cần có (`Calendars/CalendarSourceTest`): xóa nguồn thì Inbox hết mục của nguồn nhưng việc đã Convert còn; Undo trả đủ; đồng bộ khi sự kiện biến mất xóa mục Inbox, không xóa việc đã Convert; truy vấn Inbox không trả việc mồ côi.

**Nguồn gốc dòng `Busy` trong ảnh (người dùng xác nhận 2026-10-31):** người dùng đã thêm nguồn bằng link `.ics` kiểu "chỉ hiện bận" (Google đặt tiêu đề `Busy`, không có tên sự kiện), sau đó thêm lại bằng link đầy đủ và xóa nguồn cũ. Các việc Inbox của nguồn cũ ở lại, đúng như lỗi trên. Vì vậy **không cần luật riêng cho sự kiện `Busy`** (đã bỏ đề xuất bỏ qua Inbox); chỉ cần sửa lỗi xóa nguồn và dọn dữ liệu cũ (điểm 3 phía trên).

---

## 20. Đánh giá nhận xét của Gemini về view Inbox

Đã đối chiếu từng ý với `resources/views/tasks/inbox.blade.php`, `resources/js/modules/tasks.js`, `app/Http/Controllers/InboxController.php`, `app/Services/TaskService::inbox`, `decision.md`. Kết luận: **đa số đúng về hiện tượng**, nhưng có một ý sai sự thật, một ý trái quyết định đã chốt, và vài ý nặng hơn thực tế.

| # | Ý của Gemini | Kết luận | Lý do và hành động |
|---|---|---|---|
| 1.1 | Chấm tròn mồ côi mất tên nguồn | **Đúng, nhưng là triệu chứng của lỗi dữ liệu** | Nguồn đã xóa mềm nên `calendarEvent.source` là `null`. Sửa gốc ở mục 19, không vá ở Blade. Thêm dự phòng: nếu không có tên nguồn thì không vẽ chấm (xem 21.1) |
| 1.2 | Số `0` gạch chéo dễ tưởng deadline bị hủy | **Đúng một phần** | Ảnh người dùng cũng thấy `13:00` với số 0 gạch chéo. Font thân trang là Atkinson Hyperlegible Next, thiết kế chủ ý để phân biệt 0 và chữ O. Ảnh hưởng toàn ứng dụng chứ không riêng Inbox. **Người dùng chốt bỏ qua**, giữ nguyên font (không làm) |
| 1.3 | Tiêu đề thừa "is due" | **Đúng, mức thấp** | Chuỗi do Moodle sinh trong `SUMMARY`. Cắt khi nhập sự kiện mới là được nhưng chạm vào dữ liệu gốc (BR25 sao chép tiêu đề). **Người dùng chốt không cắt**, giữ nguyên tiêu đề (không làm) |
| 1.4 | Chiều cao hàng nhấp nhô, cột lệch | **Đúng** | Đúng như code: cột Item `w-[34%]`, hai cột cuối `w-60`, mô tả `line-clamp-2`. Xem 21.4 |
| 2.1 | Không xem trước, nên mở panel chi tiết | **Đúng nhu cầu, sai cách** | `decision.md` (2026-10-29): "Trang Inbox theo mockup: thao tác ngay trên dòng, không mở panel". Mở panel cần store `tasks` và `window.taskState` (cả hạ tầng My tasks) nên nặng. Chọn **mở rộng ngay dòng** (xem 21.3) |
| 2.2 | Dropdown Project ô `select` lộ thiên, 2 trạm | **Đúng** | Mỗi dòng một `<select>`; Convert vẫn phải chọn rồi bấm. Chọn nút kép (xem 21.2) |
| 2.3 | Thiếu thao tác hàng loạt | **Đúng, giá trị cao** | Đồng bộ Moodle đầu kỳ vào hàng chục mục; hiện phải bấm từng cái. Xem 21.5 |
| 2.4 | Nút xóa sát nút Convert, dễ bấm nhầm | **Đúng nhưng nhẹ** | Gemini bỏ sót là xóa có Undo 6 giây và Ctrl+Z (decision 2026-10-28). Chỉ cần tách khoảng cách, không cần hộp xác nhận. Xem 21.2 |
| 2.5 | Banner "Forward a deadline email" lặp với nút Inbox address | **Đúng** | Banner cố định, không đóng được (dòng 132 của Blade). Xem 21.6 |
| 3.1 | Bộ lọc quá đơn giản (hạn, đính kèm) | **Một nửa đúng** | Lọc theo hạn hợp lý. Lọc theo đính kèm ít giá trị (mục `.ics` không có tệp) nên **bỏ** |
| 3.2 | Thiếu ô tìm kiếm | **Đúng** | Thêm tìm theo tiêu đề và mô tả, xử lý ở trình duyệt. Xem 21.9 |
| 3.3 | Danh sách phẳng, chỉ xếp theo thứ tự thêm | **Một phần sai** | Gemini bỏ sót ô `Sort` đã có (Newest, Oldest, Due soonest). Gom nhóm theo nguồn **trùng** bộ lọc chip. Chỉ giữ tiêu đề nhóm theo hạn khi đang xếp "Due soonest" (21.10) |

---

## 21. Danh sách cải tiến Inbox đã chốt

Mọi mục dưới đây chỉ nói về trang Inbox (`resources/views/tasks/inbox.blade.php`, `resources/js/modules/tasks.js`, `InboxController`, `TaskService::inbox`). Phân nhóm cho từng mục để phiên kế hoạch xếp lịch.

**21.1. Cột "Arrived from" không bao giờ trống (Nhóm 2).** Hàng nguồn lịch luôn có chấm màu **và** tên nguồn; nếu vì lý do nào đó không có tên nguồn thì không vẽ chấm, hiện chữ `Calendar`. Sau khi sửa mục 19 trường hợp này không xảy ra, chỉ là lớp dự phòng.

**21.2. Cột Project và nút thao tác gọn hơn (Nhóm 2).**
- Bỏ cột Project có `<select>` ở mọi dòng. Thay bằng **nút kép** ở cột thao tác: `Convert to task` (bấm một lần đưa vào My tasks, như "Only me" hiện nay) và mũi tên `▾` bên cạnh mở danh sách dự án mình là Biên tập hoặc Chủ (cùng điều kiện UC10 3a, chưa lưu trữ) để chọn `Convert to <tên dự án>`. Một thao tác cho cả hai trường hợp.
- Dòng Pending (việc dự án giao cho mình, BR03) giữ nguyên Decline, Accept; tên dự án hiển thị ngay dưới tiêu đề thay cho cột riêng.
- Nút xóa (thùng rác) đặt tách xa nút Convert (khoảng cách rõ hoặc nhóm riêng ở đầu hàng hoặc chỉ hiện khi rê chuột/focus; trên màn hình cảm ứng luôn hiện). Giữ nguyên hành vi xóa ngay kèm Undo (decision 2026-10-28), **không** thêm hộp xác nhận.
- Hệ quả: chỉ còn 4 cột (Item, Arrived from, Due, Actions); sửa `convert(r, select)` trong `tasks.js` nhận tham số dự án thay cho phần tử `select`.

**21.3. Xem trước nội dung ngay trên dòng (Nhóm 2).**
- Bấm vào dòng (hoặc nút `▸` đầu dòng, có `aria-expanded`) mở rộng dòng tại chỗ: mô tả đầy đủ (không `line-clamp`), tên tệp đính kèm nếu có (từ email), liên kết `Open source`, sự kiện lịch thì thêm giờ bắt đầu, kết thúc. Mặc định thu gọn, mô tả một dòng.
- **Không mở panel chi tiết** (ngược decision 2026-10-29). Lý do và ghi chú để lập kế hoạch: panel chi tiết cần store `tasks` và `window.taskState`; mục Inbox chưa phải việc của My tasks. Nếu sau này vẫn muốn panel thì xếp vào Nhóm 1.
- Dữ liệu đã có trong `present()` (mô tả, `attachments`); không cần route mới.

**21.4. Nhịp hàng đều, bố cục cột (Nhóm 2).** Cột Item rộng linh hoạt (bỏ `w-[34%]`, cho chiếm phần còn lại), các cột còn lại theo nội dung; tiêu đề một dòng cắt bằng `truncate` (đầy đủ khi mở rộng ở 21.3 và qua `title`); mô tả dòng thu gọn cắt một dòng. Chiều cao mọi hàng bằng nhau khi thu gọn.

**21.5. Thao tác hàng loạt (Nhóm 1 nhẹ: thêm route, không đổi CSDL).**
- Ô chọn đầu mỗi dòng + ô "chọn tất cả" ở tiêu đề (chọn tất cả theo bộ lọc đang hiện).
- Có mục được chọn thì hiện thanh nổi ở đáy: `N selected`, `Convert to My tasks`, `Convert to ▾` (dự án), `Delete`, `Clear`.
- Backend: một route nhận danh sách id và hành động, chạy **một giao dịch và một `AuditService::batch`**, để Delete hàng loạt chỉ cần **một Undo** (không phải N toast). Kiểm quyền từng việc như lẻ (`TaskPolicy`), mục Pending không nằm trong lô Convert/Delete (chỉ Accept/Decline theo BR03). Trả về số mục đã xử lý và các mục bỏ qua kèm lý do.
- Phương án dự phòng chỉ giao diện (Nhóm 2): vòng lặp gọi route lẻ, gộp một toast; Undo chỉ trả lại được lô cuối. Không khuyến nghị.
- Phím tắt: `Ctrl+A` trong vùng danh sách chọn tất cả; `Esc` bỏ chọn.

**21.6. Gỡ banner chỉ dẫn email cố định (Nhóm 2).** Xóa khối "Forward a deadline email..." ở đáy trang. Nội dung đó chuyển vào **trạng thái rỗng** ("You are all caught up", thêm một dòng hướng dẫn kèm nút `Inbox address`). Nút `Inbox address` trên đầu trang giữ nguyên.

**21.7. Số `0` gạch chéo: không làm** (người dùng chốt 2026-10-31, giữ font hiện tại; ghi vào `decision.md` là đặc điểm chủ ý của Atkinson Hyperlegible Next để không ai "sửa" lại).

**21.8. Cắt hậu tố `is due` ở tiêu đề Moodle: không làm** (người dùng chốt 2026-10-31, giữ tiêu đề nguyên bản của nguồn lịch, đúng BR25).

**21.9. Ô tìm kiếm (Nhóm 2).** Ô `Search inbox` ở thanh công cụ (trước nút Filter), lọc theo tiêu đề và mô tả ở trình duyệt, kết hợp được với bộ lọc nguồn; dòng đếm "Showing x of y" đã có sẵn cập nhật theo. Cần thêm trường tìm vào `rows` mà Blade truyền vào Alpine (hiện chỉ `id`, `key`, `title`).

**21.10. Lọc theo hạn, tiêu đề nhóm theo hạn (Nhóm 2).**
- Thêm nhóm chip `Due` trong hộp Filters: `Overdue`, `Today`, `This week`, `No due date`. Dùng thêm dữ liệu `data-due` có sẵn trên dòng. Hạn tính theo múi giờ người dùng (đã có ở Blade `$tz`; ghi nhận Tồn đọng: giờ hiển thị ở trình duyệt đang theo múi giờ trình duyệt, nên truyền mốc "hôm nay" từ máy chủ thay vì dùng `Date`).
- Khi đang xếp `Due soonest`: chèn dòng tiêu đề nhóm `Overdue` / `Today` / `This week` / `Later` / `No due date`. Các cách xếp khác không có tiêu đề nhóm.
- **Không làm**: lọc theo đính kèm; gom nhóm theo nguồn (đã có chip nguồn).

---

## 22. Thứ tự làm đề xuất và câu hỏi còn mở

Giai đoạn 4 (code) đã xong và đã qua rà soát cuối (xem `docs/progress.md`), nên **các mục Nhóm 1 làm được ngay**, không phải chờ. *(Phần I mục 1–12 chưa làm gì; xếp sau 6 bước dưới đây, thứ tự ở "Phụ lục Phần I". Mục 12 tìm kiếm có thể làm sớm vì độc lập. Mục 14, 17 không làm.)*

**Thứ tự đề xuất cho phiên kế hoạch** (mỗi bước một commit, chạy test sau mỗi bước):
1. Mục 19: sửa lỗi Inbox mồ côi + lệnh dọn dữ liệu cũ + test. Làm đầu tiên vì đang sai dữ liệu của người dùng.
2. Mục 18: trang đăng nhập (độc lập, nhỏ).
3. Mục 21.1, 21.2, 21.4, 21.6, 21.3 cùng một lượt (cùng sửa Blade và `tasks.js` của Inbox nên làm chung để khỏi sửa hai lần).
4. Mục 21.9, 21.10 (tìm kiếm, lọc và nhóm theo hạn).
5. Mục 21.5 (thao tác hàng loạt, có route mới), làm sau bước 3 vì dùng chung ô chọn và thanh thao tác.

**Đã chốt (người dùng, 2026-10-31):**
- Sự kiện `Busy`: không cần luật riêng, chỉ sửa lỗi mục 19.
- Không cắt `is due`; không đổi số 0 gạch chéo.
- Thao tác hàng loạt làm trong đợt này (Giai đoạn 4 đã xong).
- Đăng nhập bằng Google: **bỏ, không làm** (người dùng chốt 2026-11-01; đã xóa mục 23).

**Còn mở:** hai bước email rồi mật khẩu ở trang đăng nhập (mục 18 điểm 3): chấp nhận hay giữ một form như hiện nay? *Mặc định đề xuất: hai bước, giống Asana.*

**Cần cập nhật khi làm xong:** `docs/decision.md` (BR25 nếu đổi Busy hoặc tiêu đề), UC25 bước 1b và UC26 bước 5–7 (việc Inbox đi theo nguồn, theo sự kiện), `docs/notes/kien-truc-code.md` (bản đồ file Inbox, Nguồn lịch), mockup `mockup/inbox` và `mockup/login` nếu muốn khớp trang thật, Word chương 2 (mô tả UC10, UC25, UC26).
