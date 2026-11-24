# Kiểm thử nhánh `ui/page-asana` trước khi gộp

Kiểm 2026-11-24, nhánh `ui/page-asana` (`97efe49`, `52468d8`) so với `main` (`9b049da`). Trình duyệt: Playwright (Chromium), giao diện tối, khung 1600×950 và 800×900; server dev cổng 8002 (8001 đang bận). Tài khoản `owner@kairo.test`, page chỉ đọc bằng `viewer@kairo.test`. Page thử: **page 10 "QA page-asana"** (dự án 1). Để biết lỗi nào có từ trước, đã dựng tạm bản `main` (worktree trong thư mục tạm, cổng 8003, đã gỡ). Ảnh và log ở `.playwright-mcp/` (không đưa vào git).

## Kết luận

**Chưa gộp được** (lúc kiểm). Có 2 lỗi chặn gộp (B1, B2), cả hai đều làm mất hoặc hỏng nội dung người dùng. 4 lỗi nên sửa (S1–S4) có thể làm cùng đợt. **Đã sửa hết, xem mục "Đã sửa"; cần chạy lại kiểm thử các mục lỗi trước khi gộp.**

## Đã sửa (2026-11-24, cùng nhánh)

Sửa hết B1, B2, S1–S4, N1–N3; kiểm lại từng mục bằng Playwright (cổng 8001). Kết quả: build đạt, 5 tệp `*.check.mjs` đạt, `php artisan test` 423/423, console không lỗi.

| Mục | Cách sửa | Kiểm lại |
|-----|----------|----------|
| B1 | `DragHandle.update`: tài liệu đổi khi chuột đang trên khối thì tìm lại khối dưới chuột (`hit` theo `lastY`), không dùng `at.pos` cũ | Ctrl+A Delete khi chuột trên dòng 2, gõ `abc`, tải lại: còn `abc`, không `RangeError` |
| B2 | Học Asana (đã thử trên Asana): **menu 6 chấm chỉ ở Page**. Ô mô tả: 6 chấm để kéo, bấm thì chọn cả khối (chữ được bôi đen, con trỏ ở lại trong ô). Ô bình luận (có `submit`): không có 6 chấm và nút +. Menu của Page kiểm khối trước khi Turn into/Duplicate/Delete (`takeBlock`: node tại `pos` phải đúng node lúc mở menu) | Ô mô tả: bấm 6 chấm chọn "QA line two", không có menu. Page: mở menu, chèn đoạn phía trên, bấm Delete thì không xóa gì; Delete bình thường vẫn đúng |
| S1 | `Fold`: con trỏ đi vào phần đang ẩn (Enter ở cuối tiêu đề thu gọn, Outline…) thì mở phần đó ra, lồng nhau thì mở dần từ ngoài | Thu gọn Gamma, Enter ở cuối Gamma, gõ: dòng mới ngay dưới Gamma, Delta nguyên vẹn. Bấm vào tiêu đề vẫn giữ thu gọn |
| S2 | `refocus()`: sau khi Alpine gỡ menu (`$nextTick`) gọi thẳng `view.focus()`, giữ chỗ con trỏ. `commands.focus` chờ `requestAnimationFrame`, có lúc trễ nên phím gõ rơi mất; Esc cũ còn dùng `focus()` mặc định `'start'` | Chọn ngôn ngữ bằng Enter, bằng chuột, Esc, gõ ngay sau 50 ms: 3/3 lần chữ vào đúng code block. Esc ở menu 6 chấm: chữ vào đúng chỗ cũ |
| S3 | Menu lật lên thì khối chứa `items-end` | Khung 1600×540: menu chính đứng yên (y=349) khi mở Turn into |
| S4 | Như B2: ô bình luận không có 6 chấm/nút + | Không còn `.rte-handle` trong ô bình luận |
| N1 | Ô ngôn ngữ xếp: khớp đúng tên, rồi bắt đầu bằng chữ tìm, rồi chỗ khác | "java" ra Java đầu tiên |
| N2 | `blockKey`: ↑ ↓ (vòng), → / Enter / Space ở Turn into mở menu con và đưa tiêu điểm vào loại đang chọn, ← quay về | Đạt |
| N3 | `HEADINGS` = "Heading 1/2/3" | Menu `/` ghi Heading 1/2/3 |

Dữ liệu thử: page 10 còn nội dung thử (AAA/BBB/CCC); mô tả "Midterm demo" về như cũ; trên Asana đã xóa các dòng thử khỏi "Task 1".

## Tự động

| Mục | Kết quả |
|-----|---------|
| `npm run build` | Đạt. Cảnh báo chunk `tiptap` 676 kB > 500 kB (`main` cũng có cảnh báo này; nhánh nặng thêm vì lowlight + 18 ngữ pháp) |
| `resources/js/**/*.check.mjs` (5 tệp) | Đạt cả 5 |
| `php artisan test` | Đạt 423/423 (3048 assertion), có `JsChecksTest` |

## Lỗi

### Chặn gộp

**B1. Rê chuột trên một khối rồi làm tài liệu ngắn lại thì mọi thao tác sau đó ném `RangeError`, nội dung gõ không được lưu.**
- Tái hiện: page 10, gõ 2 dòng dài, để chuột nằm yên trên dòng 2, Ctrl+A rồi Delete, gõ `abc`, đợi 3 giây, tải lại trang: page vẫn là 2 dòng cũ, `abc` mất. Console: `RangeError: Position 22 outside of fragment` lặp lại ở mỗi phím (log `.playwright-mcp/console-2026-11-24T10-28-48-333Z.log`). Làm y như vậy nhưng chuột để ngoài editor thì lưu bình thường, không lỗi.
- Nguyên nhân: `tiptap.js`, `DragHandle`: `update: () => sync()` (mới) gọi `look()` → `empty()` → `view.state.doc.nodeAt(at.pos)` với `at.pos` cũ khi `hovering` còn true. `nodeAt` ném lỗi khi vị trí vượt quá tài liệu; lỗi nằm trong `updatePluginViews` nên Tiptap bỏ qua sự kiện `update`, không gọi lưu, thanh công cụ cũng đứng (ô loại khối ghi sai "Normal text").
- Hướng sửa: trong `sync`/`empty` bỏ `at` khi `at.pos` không còn hợp lệ (vượt `doc.content.size`, hoặc ánh xạ qua `tr.mapping`), rồi tính lại bằng `hit` hay `rest()`.

**B2. Ô mô tả của việc: bấm nút 6 chấm, menu không hiện; lần sau bấm vào ô thì menu "ma" hiện lại, bấm Delete xóa nhầm một đoạn chữ vắt qua hai khối.**
- Tái hiện: mở việc "Midterm demo", thêm dòng "QA line two" trong Description, rê lên dòng đó, bấm 6 chấm: không thấy menu (trong DOM `block` đã có, nhưng menu bị ẩn). Bấm vào cuối dòng "QA line two": menu hiện ra ở chỗ cũ (`qa-19-desc-menu-late.png`). Thêm một đoạn "INSERTED" phía trên rồi bấm Delete trên menu đó: `"INSERTEDedfasf" + "QA line two"` thành `"INSERline two"`, mất chữ ở 2 khối (`qa-19-desc-stale-delete.png`). Đã hoàn tác dữ liệu thử.
- Nguyên nhân: menu khối (và ô ngôn ngữ) nằm trong `shared/editor-bar`, mà ô mô tả (`detail-panel.blade.php`), ô bình luận dạng đủ (`comment-box`, không `simple`) và ô sửa bình luận đặt thanh này trong `x-show="focused"`. Bấm 6 chấm (div, không giữ tiêu điểm) làm editor mất tiêu điểm nên thanh và menu bị ẩn, nhưng `block` không xóa. `turnInto`, `duplicateBlock`, `deleteBlock` dùng `b.pos` đã cũ mà không kiểm, nên xóa lệch.
- Hướng sửa: `mousedown.preventDefault` trên nút 6 chấm (giữ tiêu điểm, như nút +), hoặc đưa menu ra ngoài khối `x-show` (như `only => 'menus'`); đóng menu khi tài liệu đổi và kiểm `nodeAt(pos)` đúng khối trước khi thao tác.

### Nên sửa

**S1. Enter ở cuối tiêu đề đang thu gọn: chữ gõ tiếp rơi vào tiêu đề kế tiếp.** Thu gọn "Gamma" (H3), bấm cuối "Gamma", Enter, gõ "new line": đoạn mới nằm trong phần đang ẩn, chữ chen vào đầu "Delta" thành "new lineDelta" (`qa-08-fold-enter.png`). Sửa chữ trong tiêu đề đang thu gọn thì vẫn đúng. Hướng sửa: Enter ở tiêu đề đang thu gọn thì mở phần đó ra hoặc chèn sau cả phần; tự mở khi con trỏ đi vào phần đang ẩn.

**S2. Chọn ngôn ngữ (Enter hoặc bấm) xong thì tiêu điểm rơi về `body`, phím gõ tiếp bị mất.** Esc ở ô ngôn ngữ thì trả về editor. Esc ở menu 6 chấm phần lớn cũng rơi về `body` (1 lần trả về đúng). Nhiều khả năng `ed.chain().focus()` chạy trước khi Alpine gỡ `x-if` đang chứa phần tử có tiêu điểm; nên gọi trong `$nextTick`. Lưu ý thêm: `focus()` mặc định là `'start'`, nếu chạy được sẽ đưa con trỏ về đầu trang thay vì chỗ cũ. Undo/Redo đổi ngôn ngữ vẫn đúng khi đã bấm lại vào editor.

**S3. Menu khối lật lên ở gần đáy cửa sổ: rê vào "Turn into" thì cả menu nhảy lên khoảng 170px.** Khung 1600×540, khối ở y≈452: menu ở 360–475, rê vào Turn into thì menu chính lên 191–306, chuột nằm ngoài menu (`qa-06-menu-bottom.png`). Lý do: khối chứa neo `bottom` với `items-start`, menu con cao hơn nên đẩy cả khối lên. Hướng sửa: `items-end` khi lật lên, hoặc định vị menu con riêng.

**S4. Ô bình luận: dấu + đứng sẵn ở dòng trống và bị cắt mất nửa.** Bấm "Add comment" hay bấm vào ô bình luận trống: nút + hiện ở x=1284 trong khi ô bắt đầu ở x=1292, ô có `overflow-y: auto` nên chỉ còn nửa dấu + ở góc (`qa-15-comment-box-zoom.png`, `qa-16-comment-plus.png`). Trên `main` nút này ẩn. Ô mô tả cũng có + đứng sẵn, đè lên viền khung (đúng thiết kế "che viền", không bị cắt). Nên tắt + đứng sẵn ngoài Page, hoặc đặt lề trong ô bình luận.

### Nhỏ

- **N1.** Ô ngôn ngữ: gõ "java" rồi Enter chọn JavaScript (khớp đầu tiên) thay vì Java (khớp đúng tên). Nên ưu tiên tên khớp đúng, rồi tên bắt đầu bằng chuỗi tìm.
- **N2.** Bàn phím trong menu 6 chấm: ↑ ↓ không chuyển mục (Tab thì được); → và Enter trên "Turn into" không mở menu con (chỉ mở khi rê chuột); nút 6 chấm không lấy tiêu điểm bằng Tab (`tabIndex -1`, Asana cũng vậy).
- **N3.** Menu `/` vẫn ghi "Large/Medium/Small heading", trong khi thanh công cụ và Turn into đã đổi sang "Heading 1/2/3".

### Có từ trước, không do nhánh (đối chiếu `main`)

- Bấm nút + rồi bấm ra ngoài: dấu "/" vẫn còn trong dòng. Trên `main` menu còn không đóng; nhánh đóng được menu nhưng vẫn còn "/". Esc thì bỏ "/" đúng.
- Khung 800px: nút "Comments" của thanh công cụ đè lên các nút định dạng (`qa-25-main-narrow.png` chụp từ `main`).
- Đã ghi trong `giao-dien-page-asana.md`: menu khối không tự đóng khi cuộn; Outline bấm vào tiêu đề nằm trong phần đang thu gọn thì không mở phần đó ra.

## Bảng mục kiểm

| Nhóm | Mục | Kết quả |
|------|-----|---------|
| Chữ gợi ý | "Type / for menu" chỉ ở đoạn trống đang gõ (15px) | Đạt |
| | "Heading 1/2/3" cùng cỡ tiêu đề (24 / 19.95 / 16.5px) khi chọn từ `/` | Đạt |
| | "Code" trong code block trống | Đạt |
| Nút + | Đứng sẵn ở dòng trống đang gõ; rê chuột: dòng trống là +, dòng có chữ là 6 chấm; tiêu đề trống là 6 chấm | Đạt (ô bình luận: S4) |
| | Bấm mở menu chèn khối (16 mục); Esc bỏ "/" | Đạt |
| | Bấm ra ngoài thì bỏ "/" | Lỗi có từ trước |
| 6 chấm | Kéo thả khối (CCC lên trên AAA) | Đạt |
| | Menu Turn into / Duplicate / Delete, tiêu điểm vào mục đầu, trang không cuộn | Đạt |
| | Turn into: đoạn → H1 → Bulleted → Numbered → Checklist → Quote → H3 → H2 → Paragraph; mục giữa danh sách → H2; trích dẫn → Numbered; mục danh sách → Paragraph; dấu ✓ đúng loại hiện tại | Đạt |
| | Bảng, ảnh, công thức chỉ có Duplicate/Delete, cả hai chạy đúng | Đạt |
| | Đóng bằng Esc, bấm ra ngoài, bấm lại nút | Đạt (tiêu điểm sau Esc: S2) |
| | Gần đáy thì lật lên | Đạt, nhưng nhảy khi mở menu con (S3) |
| | Khi tài liệu ngắn lại dưới chuột | **Lỗi B1** |
| | Ô mô tả của việc | **Lỗi B2** |
| | Bàn phím | Nhỏ (N2) |
| Nền khối | Nền sáng khi rê, chỉ ở Page | Đạt |
| Thu gọn | Thu gọn/mở H2, H1 bao cả H2/H3 con, mở lại giữ trạng thái con; nhãn `Collapse/Expand section`, `aria-expanded` | Đạt |
| | Sửa chữ trong tiêu đề đang thu gọn | Đạt |
| | Enter ở cuối tiêu đề đang thu gọn | **Lỗi S1** |
| Bề rộng | 880px, Wide 1120px, không vạch kẻ dưới tiêu đề, tiêu đề trang đậm 500 | Đạt |
| Thanh công cụ | Ô loại khối "Heading 2/3", "Code block"; ẩn nút định dạng khi con trỏ trong code | Đạt |
| Inline code | Gõ `` `x` ``, nút "Inline code"; chữ vàng, viền 1px, 13.5px | Đạt |
| Code block | Số dòng, nền dòng đang gõ | Đạt |
| | Tab thụt 2 dấu cách, Shift+Tab bỏ thụt, ở lại trong khối (Page và ô mô tả) | Đạt |
| | Ô ngôn ngữ: ô tìm có tiêu điểm, None đầu và có ✓, tìm "scr" ra JavaScript/TypeScript, ↑ ↓ vòng, Esc đóng, "rust" ra "No language matches" | Đạt (N1) |
| | Chọn JavaScript/Python/PHP thì tô màu; None không tô | Đạt |
| | Tiêu điểm sau khi chọn ngôn ngữ | **Lỗi S2** |
| | Undo/Redo đổi ngôn ngữ | Đạt |
| | Copy chép đúng nội dung + toast "Code copied" | Đạt |
| | Lưu, tải lại vẫn giữ ngôn ngữ và tô màu | Đạt |
| | Export Markdown ra ` ```javascript `; dán Markdown ` ```js ` / ` ```py ` ra JavaScript/Python, ` ```rust ` giữ tên "rust"; dán chữ trong code block không bị đọc thành Markdown | Đạt |
| Page chỉ đọc | `viewer@kairo.test` mở `/pages/10/view`: không sửa được, ô ngôn ngữ khóa (không mũi tên, bấm không mở), Copy + toast vẫn chạy, không có +/6 chấm/nền/thu gọn, vẫn tô màu, không vạch kẻ | Đạt |
| Ô mô tả | Gợi ý riêng: "What does reaching this milestone mean?" khi không gõ, "Type / for menu" khi gõ; code block + ô ngôn ngữ hiện được | Đạt (menu 6 chấm: B2) |
| Ô bình luận | Gửi bình luận gắn chữ chạy | Đạt (+ bị cắt: S4) |
| Bôi đen | Hiện Copy as Markdown (chép đúng "BBB"), Create task, Add comment; Add comment đưa tiêu điểm vào ô bình luận | Đạt |
| Search this page | "line 1" ra "1 of 11", đúng số chỗ khớp | Đạt |
| Outline | Liệt kê tiêu đề, bấm thì cuộn tới | Đạt |
| Version history | Restore anyway về bản cũ, rồi về bản có code PHP, giữ ngôn ngữ và tô màu | Đạt |
| Màn hẹp 800px | Menu khối và menu con nằm trong màn hình, ô ngôn ngữ không tràn | Đạt (thanh công cụ đè: có từ trước) |
| Bàn phím | Tab: tiêu đề → editor → ô ngôn ngữ → Copy; thanh code hiện khi có tiêu điểm, có viền focus 2px; Enter trên ô ngôn ngữ mở danh sách | Đạt |
| Console | Không lỗi mới ngoài B1 | Đạt trừ B1 |

## Dữ liệu dev đã đổi

Page 10 "QA page-asana" (dự án 1, nội dung thử); 1 luồng bình luận "Comment from QA" trên page 10; 1 ảnh thử đã tải lên rồi xóa khỏi page (tệp có thể vẫn còn trong storage). Mô tả việc "Midterm demo" đã hoàn tác về như cũ.
