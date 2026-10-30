# Bản đặc tả yêu cầu chi tiết: Cải tiến giao diện giai đoạn 4 (Chuẩn Asana)

> **Mục đích tài liệu:** Tài liệu đặc tả yêu cầu giao diện và hành vi tương tác (SRS / UI Specification) độc lập và toàn diện. Tài liệu mô tả chi tiết từng pixel, màu sắc, vị trí, menu context, luồng tương tác và trường hợp biên mà không cần phụ thuộc vào hình ảnh, sẵn sàng để giao cho bất kỳ model AI hoặc lập trình viên nào triển khai trực tiếp.
>
> **Phân nhóm triển khai theo tiến độ Giai đoạn 4:**
> - **PHẦN I — NHÓM 2 (Thay đổi thường / Giao diện thuần túy):** Chỉ sửa tầng giao diện (Blade, CSS, `tasks.js`) hoặc lưu trong cột JSON `views.config` sẵn có qua `PUT /views`. Không đụng CSDL, Backend hay báo cáo Chương 2–3. Có thể làm ngay trong Giai đoạn 4.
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
12. [Chuẩn hóa thanh tìm kiếm Topbar (Loại bỏ badge phím tắt Ctrl K)](#12-chuẩn-hóa-thanh-tìm-kiếm-topbar-loại-bỏ-badge-phím-tắt-ctrl-k)

### PHẦN II — NHÓM 1: THAY ĐỔI LỚN (Làm sau khi xong Giai đoạn 4)
13. [Nhân bản công việc (`Duplicate task` trong Menu Panel Chi tiết)](#13-nhân-bản-công-việc-duplicate-task-trong-menu-panel-chi-tiết)
14. [Giờ bắt đầu (`Start time`) & Lặp lại công việc (`Repeats` / Recurrence)](#14-giờ-bắt-đầu-start-time--lặp-lại-công-việc-repeats--recurrence)
15. [Phân quyền & Khóa trường tùy biến (`Field access and permissions`)](#15-phân-quyền--khóa-trường-tùy-biến-field-access-and-permissions)
16. [Cài đặt phụ thuộc nâng cao trên Timeline (`Dependency settings`: Auto-schedule, Critical path, Baseline)](#16-cài-đặt-phụ-thuộc-nâng-cao-trên-timeline-dependency-settings)
17. [Cơ chế Lưu View thành Tab mới (`Save as a new tab` trên Split Button)](#17-cơ-chế-lưu-view-thành-tab-mới-save-as-a-new-tab-trên-split-button)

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
2. **Hiển thị trên List View:**
   * Hiển thị cây phân cấp 2 tầng rõ ràng:
     * **Tầng 1 (Nhóm chính):** Tiêu đề lớn (Heading 1) kèm nút gấp/mở và tổng số việc.
     * **Tầng 2 (Nhóm con - Subgroup):** Tiêu đề nhỏ hơn nằm thụt lề bên trong nhóm chính kèm số lượng việc của nhóm con đó.
     * **Danh sách việc:** Xếp gọn gàng bên dưới nhóm con.
   * Kéo thả việc giữa các nhóm con sẽ tự động cập nhật cả 2 giá trị trường tương ứng.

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

Phần này đặc tả toàn bộ bảng cài đặt Options bên phải của **Board View** (chế độ xem dạng thẻ Kanban), cho phép tùy biến giao diện thẻ và thông tin hiển thị trên từng cột.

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

Phần này đặc tả bảng Options của **Timeline / Gantt View** cho các tùy chọn hiển thị cột, mức thu phóng và việc con. *(Mục `Dependency settings` tách sang Phần II — Mục 16; không có mục Layout options theo yêu cầu người dùng).*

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

## 12. Chuẩn hóa thanh tìm kiếm Topbar (Loại bỏ badge phím tắt Ctrl K)

* **Vị trí:** Thanh điều hướng trên cùng của hệ thống (Topbar / Shell).
* **Quy chuẩn mới:**
  * **Loại bỏ hoàn toàn** badge hiển thị phím tắt `Ctrl K` nằm ở mép phải của thanh tìm kiếm.
  * Thanh tìm kiếm chỉ gồm:
    * Icon kính lúp `search` ở đầu bên trái.
    * Văn bản giữ chỗ (Placeholder): `Search tasks, projects, events`.
  * **Mục đích:** Giao diện tối giản, sạch sẽ, không tạo cảm giác phụ thuộc vào phím tắt, thân thiện với thao tác chuột và màn hình cảm ứng.

---

# PHẦN II — NHÓM 1: THAY ĐỔI LỚN (LÀM SAU KHI XONG GIAI ĐOẠN 4)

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
