# Phím tắt nhóm 2 và nhớ thu gọn còn lại

- Nhánh: `feat/phim-tat-2` · Bắt đầu: 2026-11-28 · Trạng thái: **đã duyệt** (grilling 2026-11-28, khảo sát Asana thật bằng Playwright; chưa code) · Làm sau `feat/undo`
- Mục tiêu: điều khiển List và Inbox bằng bàn phím như Asana; ba chỗ thu gọn còn lại nhớ sau khi tải lại trang.
- Không làm (P8): Ctrl+C chép việc, → → đi giữa ô, Tab+K/F/J/L/T của Asana (like, theo dõi, tag), Shift+Tab+F; phím ở Board, Timeline, Calendar.
- Tự kiểm tới khi hết lỗi rồi commit, gộp `main`, push (`AGENTS.md`).

## Asana làm gì (thử thật 2026-11-28, dự án thử đã xóa)
- Bấm một hàng mở panel; ↑/↓ đổi hàng, **panel chạy theo**; Esc đóng panel nhưng **giữ** hàng đang chọn, ↑/↓ chạy tiếp; Shift+↑/↓ chọn thêm hàng liền kề.
- Enter khi đang chọn hàng (panel đóng): **sửa tên** việc đó. Enter khi đang sửa tên: tạo việc **ngay dưới**. Shift+Enter khi đang sửa tên: tạo việc **ngay trên**. Tab+Enter: mở panel.
- Ctrl+↑/↓: lên/xuống một hàng, đi qua ranh giới section. Ctrl+Shift+↓/↑: sang **đầu** section dưới / về section trên. Đang sắp theo trường khác (thử: Alphabetical): Ctrl+↓ không làm gì, không báo. Không có toast Undo.
- Tab+N: section mới **ngay sau section của hàng đang chọn**, con trỏ vào ô tên.
- Ctrl+Enter: hoàn thành, con trỏ **xuống việc kế tiếp**; không toast Undo (tick bằng ô tròn cũng không).
- Inbox: J/K xuống/lên, E (hoặc I) Archive, U đưa về Inbox, A/D sang tab Activity/Archive; không có toast.

## Đã chốt
- P1. ↑/↓, Esc, Shift+↑/↓ như Asana. Chỉ ở List (My tasks, dự án), khi con trỏ không ở ô nhập, editor, popover, hộp thoại.
- P2. Enter/Shift+Enter như Asana; thêm Tab+Enter mở panel.
- P3. Ctrl+↑/↓, Ctrl+Shift+↑/↓ như Asana (nhóm theo field chọn một: sang nhóm trên/dưới của field đó); sort không phải Custom thì toast "Switch to custom order to move tasks"; đổi section có toast Undo (Undo Q2), đổi thứ tự thì không.
- P4. Tab+N như Asana. P5. Ctrl+Enter xong thì con trỏ xuống việc kế tiếp.
- P6. Inbox J/K/E/I/U/A/D như Asana, thêm Enter mở dòng đang chọn.
- P7. Tab+E (Estimate), Tab+L (Planned).
- P8. Nhớ thu gọn: mũi tên việc con `kairo.subflip.<scope>.<view>`, Timeline chỉ hiện tên `kairo.tlNarrow.<scope>`, gập tiêu đề Page `kairo.fold.<pageId>` (thứ tự + chữ của tiêu đề), lưu `localStorage`.

## Hiện trạng code
- `modules/shortcuts.js`: một `keydown` toàn cục, `TAB_KEYS`, `target(sc)` (thanh chọn nhiều trước, rồi panel). Bảng phím: `components/shortcuts.blade.php` (`$cols`).
- List: `pick` (hàng tô), `panel`, `sel`, `selAt` (`tasks/view.js:94-100`); `visibleOrder`, `rowClick`, `pickRange` (`view-select.js:11-36`); tạo việc `startAdd`/`addTask` (cuối nhóm); thứ tự `moveBy`/`place` (`view.js:663-729`); section `startSection`/`addSection` (`view.js:738-755`); sửa tên ô `editing`.
- Inbox: component `inbox` (`modules/tasks.js:10-90`), `mark(r, { archived })`, `openRow`, tab `tabs`.
- Thu gọn: `subFlip` (`view.js:75`, về `[]` khi đổi view), `tlNarrow` (`view.js:86`), `Fold` (`tiptap.js:292-350`); mẫu `kairo.collapsed.<scope>` (`view.js:123-133`).

## Các bước
- [x] 1. Hàng đang chọn bằng bàn phím (P1, P5): `cursorBy(d)` theo `visibleOrder` (bỏ nhóm thu gọn, có việc con đang mở), cuộn vào tầm nhìn, panel đang mở thì mở theo; Shift dùng `pickRange`; Esc đóng panel giữ `pick`; Ctrl+Enter xong thì `cursorBy(1)`. Hàng có `aria-selected`, viền focus rõ ở cả hai theme. Hàm `typing(e)` dùng chung để bỏ qua khi đang gõ. File: `tasks/view.js`, `view-select.js`, `modules/shortcuts.js`, `shared/task-view.blade.php`. Opus 5.5, effort medium.
- [x] 2. Enter, Shift+Enter, Tab+Enter (P2): Enter trên hàng chọn vào sửa tên; trong ô sửa tên Enter/Shift+Enter tạo việc cùng nhóm, đặt `pos`/`myPos` giữa hai hàng bằng `place()` (sort không Custom thì việc mới nằm theo sort); việc con tạo việc con cùng cha. File: `tasks/view.js`, `shared/task-view.blade.php`. Opus 5.5, effort medium.
- [x] 3. Ctrl+↑/↓, Ctrl+Shift+↑/↓, Tab+N (P3, P4): `moveBy` qua ranh giới nhóm; sang đầu nhóm dưới / cuối nhóm trên; toast sort; Undo khi đổi nhóm qua `undoable`; Tab+N `startSection(nhóm của hàng)`. File: `tasks/view.js`, `modules/shortcuts.js`. Opus 5.5, effort low.
- [x] 4. Inbox (P6): `cur` trong `inbox`, J/K, Enter, E/I, U (tab Archive), A/D; hàng có viền và `aria-current`. File: `modules/tasks.js`, `tasks/inbox.blade.php`, `modules/shortcuts.js`. Sonnet 5.5, effort low.
- [x] 5. Tab+E, Tab+L, bảng phím tắt (P7): `data-sc="estimate"`, `data-sc="planned"` ở panel; thêm dòng mới vào `$cols`. Sonnet 5.5, effort low.
- [ ] 6. Nhớ thu gọn (P8). File: `tasks/view.js`, `view-options.js`, `tiptap.js`, `editor.js`. Opus 5.5, effort medium.
- [ ] 7. Rà soát (`/code-review`, skill `impeccable` cho viền hàng chọn), E2E bàn phím (đi hàng, Enter tạo việc, Ctrl+↓, Tab+N, Inbox E), smoke a11y; `kien-truc-code.md`, `decision.md`, `progress.md`; gộp `main`.

## Rủi ro
- Phím mũi tên đụng ô nhập, @mention, popover, editor: một hàm `typing(e)`, E2E gõ trong ô.
- `visibleOrder` khác thứ tự đang vẽ khi group 2 tầng, việc con: kiểm cả group Section và group field.
