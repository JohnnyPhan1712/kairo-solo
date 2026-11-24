# Giao diện Page: so với Asana

Khảo sát 2026-11-24 bằng Playwright, cùng khung 1920×992, giao diện tối. Asana: một Page nháp trong tài khoản thử. Kairo: `/projects/1?view=documents&page=7` (tài khoản `owner@kairo.test`). Ảnh chụp nằm ở `.playwright-mcp/` (không đưa vào git): `asana-*.png`, `kairo-*.png`.

Nguyên tắc: bố cục và cách thao tác theo Asana, màu và font theo Kairo (xem `decision.md`).

## Số đo Asana

| Thứ | Asana |
|-----|-------|
| Chữ thường | 14px/22px, 400; mỗi đoạn đệm trên 4px |
| H1 / H2 / H3 | 24/32, 20/28, 16/24; đậm 500 |
| Rãnh trái của khối | 48px trong khối (chỗ đặt nút + và 6 chấm) |
| Chữ gợi ý | Chỉ hiện ở **dòng trống đang có con trỏ**. Đoạn văn: "Type / for menu" 14px. Tiêu đề: "Heading 1" (2, 3) cùng cỡ chữ với tiêu đề đó. Màu xám mờ `rgb(99,99,99)` |
| Nút ở rãnh trái | Dòng trống đang gõ: nút **+** 28×28 (aria "Add content"), bấm mở cùng menu chèn khối như `/`. Dòng có chữ, khi rê chuột: **6 chấm** 16×20, bo 4px |
| Rê chuột lên khối | Cả khối có nền sáng hơn một chút, bo góc |
| Bấm 6 chấm | Menu 160px, dòng 36px, đệm 2px 10px, icon 16px, chữ 14px; bóng `0 0 0 1px` viền + `0 6px 12px`. Mục: **Turn into ›**, **Duplicate**, kẻ ngăn, **Delete** |
| Turn into | Paragraph (có dấu ✓ ở loại hiện tại), Heading 1, 2, 3, kẻ ngăn, Bulleted list, Numbered list, kẻ ngăn, Quote |
| Menu `/` | 240px; nhóm: tiêu đề, danh sách, Mention/Emoji/Embed link, Table/Divider/Quote/Code block, Image |
| Tiêu đề H1–H3 | Có tam giác thu gọn bên trái khi rê chuột |

## Đã làm (2026-11-24, nhánh `ui/page-asana`)

Người dùng bảo làm hết. Mã: `tiptap.js` (`DragHandle`, `Fold`, Placeholder), `editor.js` (`TURN`, `openBlock`, `turnInto`, `duplicateBlock`, `deleteBlock`), `shared/editor-bar.blade.php` (menu khối), `app.css` (`.rte-hover`, `.rte-fold`, cỡ tiêu đề), `shared/task-view.blade.php` (bề rộng 880px, bỏ vạch kẻ, tiêu đề nhẹ hơn).

| # | Kết quả |
|---|---------|
| 1 | Xong. Gợi ý "Heading 1/2/3", "Code"; đoạn văn "Type / for menu". Ô mô tả vẫn dùng hàm gợi ý riêng |
| 2 | Không phải lỗi: Placeholder của Tiptap vốn chỉ hiện ở dòng đang gõ (đo lần đầu nhầm vì dòng đó đang có con trỏ) |
| 3 | Xong. Nút + đã có từ trước nhưng **sprite thiếu icon `plus`** nên trống; thêm vào sprite (kèm `at-sign`, `smile` mà menu `/` cũng thiếu). + đứng sẵn ở dòng trống đang gõ, chỉ với đoạn văn |
| 4 | Xong. Menu bên trái nút (hẹp thì sang phải), gần đáy thì lật lên; Turn into có thêm Checklist; bảng, ảnh, công thức chỉ có Duplicate, Delete |
| 5 | Xong, chỉ ở Page (ô mô tả không có) |
| 6 | 880px (Wide giữ 1120px), không nới hết 1024px để dòng chữ còn dễ đọc |
| 7 | Tiêu đề 1.6/1.33/1.1em, đậm 600; chữ thường giữ 15px của Kairo |
| 8 | Bỏ vạch kẻ, tiêu đề trang `font-medium`; giữ icon trang |
| 9 | Xong: "Heading 1/2/3" |
| 10 | Xong, chỉ nhớ khi page đang mở (không lưu) |

Đã kiểm bằng Playwright (khung 1920×992 và 800×900): gợi ý, nút +, menu khối và Turn into/Duplicate/Delete, thu gọn/mở, thanh nổi khi bôi đen, ô mô tả của việc; các tệp `*.check.mjs` đạt. Chưa chạy bộ test PHP (không đổi mã PHP).

Còn lại: giao diện sáng chưa có trong Kairo nên không kiểm; menu khối không tự đóng khi cuộn trang; mục lục (Outline) bấm vào tiêu đề nằm trong phần đang thu gọn thì không mở phần đó ra.

## Bảng khác biệt (lúc khảo sát)

Mức: **Thiếu** = Asana có, Kairo chưa; **Sai** = có mà hành xử khác; **Lệch** = chỉ khác vẻ ngoài.

| # | Kịch bản | Asana | Kairo hiện tại | Mức | Đề xuất |
|---|----------|-------|----------------|-----|---------|
| 1 | Chọn Heading từ `/`, dòng còn trống | "Heading 1" ngắn, cùng cỡ tiêu đề | Cả câu "Start typing, or type / for headings…" ở cỡ 26px đậm, dài ngoằng | Sai | Chữ gợi ý theo loại khối: Heading 1/2/3, List, Quote, Code; đoạn văn giữ câu gợi ý `/` nhưng ngắn |
| 2 | Dòng trống không có con trỏ | Không hiện gợi ý | Mọi dòng trống đều hiện gợi ý | Sai | Chỉ hiện ở dòng đang có con trỏ (`showOnlyCurrent`) |
| 3 | Dòng trống đang gõ | Nút **+** ở rãnh trái, bấm mở menu chèn khối | Không có gì | Thiếu | Thêm nút + dùng lại menu `/` sẵn có |
| 4 | Bấm 6 chấm | Menu Turn into / Duplicate / Delete | Không có gì (chỉ kéo được) | Thiếu | Thêm menu; Turn into dùng lại các lệnh đổi khối của `/` (thêm Checklist vì Kairo có) |
| 5 | Rê chuột lên khối | Nền khối sáng nhẹ, bo góc | Chỉ hiện 6 chấm | Lệch | Thêm nền nhẹ khi rê |
| 6 | Bề rộng cột chữ | ~1024px | 704px | Lệch | Cần bạn chọn: giữ 704 cho dễ đọc hay nới theo Asana |
| 7 | Cỡ chữ và nhịp | 14/22, tiêu đề đậm 500 | 15/24, tiêu đề đậm 650–700 | Lệch | Giữ font Kairo; cân nhắc hạ độ đậm tiêu đề cho gần Asana |
| 8 | Đầu trang | Tiêu đề lớn, chữ nhạt, không có đường kẻ | Icon + tiêu đề đậm + đường kẻ dưới | Lệch | Cần bạn chọn |
| 9 | Thanh công cụ, ô loại khối | "Normal text" có icon | "Medium he…" bị cắt chữ | Lệch | Nới ô hoặc dùng tên ngắn (Heading 2) như menu Turn into |
| 10 | Thu gọn theo tiêu đề | Tam giác thu gọn ở H1–H3 | Không có | Thiếu | Tính năng mới, chỉ ghi lại; làm khi bạn chọn |

Chưa kiểm: thanh nổi khi bôi đen bên Kairo (thao tác nhấp đúp trong lần chạy không hiện thanh, cần thử lại bằng kéo chọn), bảng, ảnh, code block, giao diện sáng, màn hẹp.

## Inline code và code block (khảo sát 2026-11-24)

Ảnh: `.playwright-mcp/asana-10-code.png` đến `asana-13-js-hover.png`, `kairo-20-code.png`.

| # | Thứ | Asana | Kairo | Mức | Đề xuất |
|---|-----|-------|-------|-----|---------|
| C1 | Inline code | Mono **14px như chữ thường**, chữ **vàng** `rgb(233,195,0)`, nền `rgb(43,43,43)`, **viền 1px** `rgb(66,66,66)`, bo 4px, đệm 2px 4px; gõ `` `x` `` ra luôn | Mono 0.86em (12.9px, nhỏ hơn chữ thường), cùng màu chữ thường, nền `--raised`, không viền; gõ `` `x` `` ra luôn | Lệch | 0.9em, chữ màu nhấn của Kairo (vàng `--warn`), thêm viền `--line` |
| C2 | Cỡ chữ code block | 14px/24px | 0.82em (12.3px)/19.7px, quá nhỏ so với chữ 15px | Lệch | 0.88em, line-height 1.65 |
| C3 | Nền code block | Sáng hơn nền trang một chút (`38` trên `30`), viền 1px, bo 4px, đệm dưới 24px | Tối hơn nền trang (`--rail`), viền, bo 6px | Lệch | Dùng `--raised` cho khớp inline code |
| C4 | **Phím Tab** | Thụt vào 2 dấu cách, ở lại trong khối | **Con trỏ nhảy ra khỏi editor** (tới checkbox của checklist); phím gõ sau đó mất, phím cách tích/bỏ tích checklist | **Sai** | Tab chèn 2 dấu cách, Shift+Tab bỏ thụt (chỉ trong code block) |
| C5 | Tô màu cú pháp + chọn ngôn ngữ | Có; 18 ngôn ngữ (None, JavaScript, TypeScript, Python, Java, SQL, HTML, XML, CSS, JSON, YAML, Shell, Go, C#, Kotlin, Mermaid, Scala, Swift), màu kiểu One Dark | Không; thuộc tính `language` có lưu (từ Markdown) nhưng không hiện, không đổi được | Thiếu | `@tiptap/extension-code-block-lowlight` + `lowlight` (gói mới), chỉ nạp vài ngôn ngữ phổ biến |
| C6 | Thanh trên khối | Rê chuột: góc trên phải có **ô ngôn ngữ** + **nút Copy**; ngoài lề phải có **X** xóa khối. Bấm ô ngôn ngữ mở danh sách có **ô tìm "Search for a language…"** ở trên, None đứng đầu | Không có | Thiếu | Node view: ô ngôn ngữ (danh sách có ô tìm, None đầu tiên) + Copy (xóa khối đã có ở menu 6 chấm) |
| C7 | Số dòng, tô dòng đang gõ | Có (CodeMirror), dòng đang gõ nền sáng | Không | Thiếu | Tùy chọn; làm bằng decoration, tốn công vừa |
| C8 | Thu gọn theo khối lệnh, tự đóng ngoặc | Có (CodeMirror: tam giác ở dòng `{`, gõ `{` ra `{}`) | Không | Thiếu | Không nên làm: phải nhúng CodeMirror, nặng và dễ vỡ với ProseMirror |
| C9 | Thanh công cụ khi con trỏ trong code | Thanh chính đổi còn Code block, Quote, ngôn ngữ, Copy | Vẫn đủ nút định dạng (đậm, nghiêng... không có tác dụng trong code) | Lệch | Ẩn nút định dạng chữ khi đang trong code block |

### Đã làm C1–C7, C9 (2026-11-24); không làm C8

- **Gói mới:** `@tiptap/extension-code-block-lowlight` 3.32.0 (khớp bộ Tiptap), `lowlight` 3, `highlight.js` 11. Chỉ nạp 18 ngữ pháp (`tiptap.js`, `createLowlight`); file editor (chỉ tải khi mở editor) lớn thêm vì phần này.
- **Code** (`tiptap.js`): thay `codeBlock` của StarterKit; node view `.rte-code` gồm thanh (ô ngôn ngữ + Copy), cột số dòng, `pre > code`; plugin `codeLine` gắn số dòng đang gõ vào decoration để node view tô nền. Tab/Shift+Tab thụt 2 dấu cách (`enableTabIndentation`). Ngôn ngữ: theo Asana + C++, PHP; "None" lưu `language = null`, tô như chữ thường (`defaultLanguage: 'plaintext'`, không đoán); Mermaid là chữ thường; tên ngắn từ Markdown (`js`, `py`, `sh`...) đổi về id qua `LANG_ALIAS`.
- **Ô ngôn ngữ** (`editor.js` `openLang`, `pickLang`; `editor-bar.blade.php`): ô tìm, ↑ ↓ Enter, Esc, dấu ✓.
- **Thanh công cụ:** trong code block ô loại khối ghi "Code block", ẩn các nút định dạng chữ.
- **Kiểm bằng Playwright:** số dòng, nền dòng đang gõ, Tab ở lại trong khối, Shift+Tab, tìm "scr" ra JavaScript/TypeScript, chọn xong tô màu, Copy chép đúng + toast "Code copied", page cũ có code `js` hiện "JavaScript" và tô màu.
- **Chưa kiểm:** page chia sẻ chỉ đọc (ô ngôn ngữ tắt, Copy vẫn dùng được theo mã).
