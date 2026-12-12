# Bảo trì impeccable và trau chuốt Mobile Web

- Nhánh: `feat/mobile-native-polish` · Bắt đầu: 2026-12-06 · Trạng thái: **đã chốt Q1–Q7** (2026-12-06), chờ người dùng cho chạy Pha 2
- Mục tiêu: dọn cấu hình `impeccable` về bản 4.11 global, khóa thiết kế desktop bằng `PRODUCT.md` + `DESIGN.md` mới, rồi làm Kairo dùng tốt trên điện thoại (< 768px, chuẩn 375×812) và máy tính bảng (768–1023px, chuẩn 768×1024) mà **không đổi giao diện ≥ 1024px** (Q7).
- Không làm: app native, PWA cài đặt, kéo thả bằng cảm ứng cho Gantt/Board/Schedule (vẫn có lối thay thế bằng form), thiết kế lại màn desktop.

## Kết quả Pha 1

### A. `impeccable`

| # | Phát hiện | Bằng chứng |
|---|---|---|
| A1 | Bản cục bộ `.claude/skills/impeccable` là **4.5.0** (binary 0.1.11), bản global `~/.agents/skills/impeccable` (symlink `~/.claude/skills/impeccable`) là **4.11.0** (0.1.30). Bản cục bộ ưu tiên hơn global nên phiên trong repo này đọc hướng dẫn cũ (không có `doctor` mới, `foundations.md`, `critique-rubric.md`, `new-work-world.md`). | `SKILL.md` frontmatter, `scripts/VERSION` |
| A2 | Hook nằm ở `.claude/settings.local.json` (không phải `settings.json` như ghi ở `quyet-dinh.md` 2026-11-06), cả 3 hook gọi `${CLAUDE_PROJECT_DIR}/.claude/skills/impeccable/scripts/impeccable hook` → chạy binary 0.1.11. | `.claude/settings.local.json` |
| A3 | **Hook không quét Blade**: config thiếu `detector.extensions` cho `.blade.php`, nên trong dự án Laravel này hook chỉ soát `app.css` và `.js`, bỏ qua mọi view. | `reference/hooks.md` bản 4.11 |
| A4 | `doctor --json` (bản 4.11): 2 mục `mention`. (1) `surface-brief-orphaned`: brief `/mockup/today` (dark-only, "no mobile", "route ink", Kairo là tên tạm) đang được nạp làm **chuẩn duy nhất** cho mọi lần gọi skill dù trang mockup đã xóa 2026-11-17 → **đã xóa** brief và thư mục `.impeccable/surfaces/` (thư mục `.impeccable/` không vào git). (2) `config-build-path-unset`: chỉ hỏi khi có công cụ tạo ảnh; phiên này không có nên bỏ qua. Không có mục `auto`/`route`. | `impeccable doctor --json` |
| A5 | `context` báo `WORLD_DISCOVERY_REQUIRED` (không có `DESIGN.md`, không nhận ra giao diện Blade là "incumbent") → mọi lần dùng skill cho màn mới sẽ đòi dựng "visual world" từ đầu. `DESIGN.md` sẽ khóa lại. | `impeccable context` |
| A6 | `PRODUCT.md` lỗi thời: "dark là theme duy nhất / light chưa làm", tham chiếu Linear, Google Calendar một chiều (`.ics` xuất), "Schedule chỉ Day/Week", thiếu Meetings, Timesheets, Budget, Version History, MCP 42 tool, khung Asana, kích thước gọn 28/36px, 16 màu dự án, dock góc phải, việc xong màu xanh lá, Dark xám trung tính kiểu Notion, giờ 24h, `x-date-field`. Mục Accessibility nói "dark theme must meet it". | so với `docs/agent/quyet-dinh.md` mục Giao diện chung |

### B. Mobile (Playwright Chromium, `isMobile` + `hasTouch`, 375×812 Light/Dark, 768×1024 Dark)

Ghi chú cách đo: giả lập Chromium, không phải Safari thật; các lỗi chỉ có trên máy thật (hover dính, nhấp nháy khi chạm, phóng to khi chạm ô nhập, tai thỏ, bàn phím) suy ra từ code và cần người dùng thử trên điện thoại.

Đã quét: 3 trang khách + 19 trang đăng nhập ở 375 Light, 375 Dark, 768 Dark; 12 tab dự án + 6 tab My tasks ở 375 Dark; modal/panel ở mục B2. Không trang nào làm cả trang tràn ngang (`scrollWidth = clientWidth`) vì khung app khóa cuộn; lỗi nằm ở từng khối bên trong.

**B1. Khung chung (mọi trang)**

| # | Lỗi | Mức | Nơi sửa |
|---|---|---|---|
| B1.1 | Ô nhập 13px (`.input` 0.8125rem, select, textarea, ô Search trên thanh đầu, ô sửa tên việc): iOS Safari tự phóng to khi chạm. Có ở 100% trang. | Cao | `app.css` |
| B1.2 | Thiếu `viewport-fit=cover`, `theme-color`, không có `env(safe-area-inset-*)` nào: đáy ngăn kéo (avatar), panel việc phủ màn hình, thanh chọn nhiều, toast, dock nằm dưới thanh Home của iPhone. | Cao | `x-app-shell`, `x-guest`, `shared/theme`, `app.css` |
| B1.3 | Khung app `html/body h-full` (100%) + `overflow-hidden`; modal dùng `…vh` (19 chỗ): thanh địa chỉ di động che đáy hộp/nút. Chỉ 1 chỗ đã dùng `dvh` (Status update). | Cao | `app-shell`, các modal |
| B1.4 | 35 luật `:hover` tự viết trong `app.css` (`.btn`, `.input`, `.row-hover`, `.nav-item`…) không bọc `(hover: hover)` → dính trạng thái rê sau khi chạm (Tailwind `hover:` đã tự bọc). | Vừa | `app.css` |
| B1.5 | Không có `touch-action: manipulation`, `-webkit-tap-highlight-color`, `overscroll-behavior` → chạm có chớp xám, cuộn danh sách trong panel kéo cả trang/kéo để tải lại. | Vừa | `app.css` |
| B1.6 | Vùng chạm: ở 375px gần như mọi nút < 44px (hàng List 36px, nút icon 28px, vòng hoàn thành 17px, chevron việc con 20px, mục thanh bên 32px); Planner 18/24 nút < 24px. | Vừa | `app.css` (`pointer-coarse`) |
| B1.7 | Bảng `.tbl` rộng 100% không có độ rộng tối thiểu → ở 375 **và cả 768** bẻ tên từng chữ, hàng cao 70–145px (Projects, Search results, Trash, Admin, Inbox address, Import). | Vừa | `app.css` một chỗ |
| B1.8 | Đầu trang dự án + thanh tab view bẻ 4 hàng (13 tab) chiếm ~300px/812px trước nội dung; My tasks 3 hàng. | Vừa | `shared/task-view`, `projects/show` |

**B1'. Từng màn (375px)**

| # | Màn | Lỗi |
|---|---|---|
| S1 | **Settings** (hộp 2 cột, mọi mục) | **Tràn ngang tới 1016px** ở cả 375 và 768: `w-[1000px] max-w-full` trong lưới `place-items-center` không co; cột nội dung bị cắt (email, mô tả). Lỗi thật, ưu tiên 1. |
| S2 | Schedule (Week) | 7 cột ~45px, nhãn ngày bị cờ deadline che ("M🏴3"), dòng "6 from previous days" bị cắt; khối việc chỉ còn "R…". |
| S3 | Planner | Cột lưới giờ bị ép còn ~70px cạnh khay, không đọc được; ở 768 cột Today cũng bị cắt chữ. |
| S4 | Projects `/projects` | Bảng bẻ chữ (B1.7); bộ lọc 2 hàng. |
| S5 | Search results | 7 bộ lọc chiếm ~300px; bảng bẻ chữ (B1.7). |
| S6 | Template gallery `/projects/new` | Khung xem trước trong thẻ mẫu tràn mép phải thẻ; tiêu đề "Template gallery" 2 dòng chen nút. |
| S7 | Inbox | Cụm nút ⋯ / Bookmark / Archive luôn hiện trên cảm ứng, chiếm 1/3 bề ngang, ép chữ thông báo. |
| S8 | Timesheets (trang và tab dự án) | Cột Name dính ~300px, cột ngày chỉ ló ~75px. |
| S9 | Panel việc | Dòng "Actual" gãy "Add actual time" thành 3 dòng; ô bình luận dính đáy (việc dự án) không có đệm safe-area. |
| S10 | Thanh bên ☰ | Mục 32px; thẻ tài khoản sát đáy (safe-area). |
| S11 | List My tasks | Thanh công cụ (Filters, Sort, Groups, Options) bị cắt "Options" ở mép phải. |
| — | Ổn ở 375 | Login, Forgot password, Dashboard, Messages, Meetings, Meeting chi tiết, Board, Gantt (cuộn ngang), Calendar, Workload, Documents (cuộn ngang), Overview, Trash (cuộn ngang tới Restore). |
| — | 768×1024 | Bố cục desktop (thanh bên 232px); ổn trừ S1, B1.7, S3. |

**B2. Modal, popover, thanh nổi**

| # | Thành phần | Kết quả ở 375px |
|---|---|---|
| M1 | **22 hộp thoại** dùng lớp phủ `fixed inset-0 grid place-items-*` (Settings, Schedule meeting, Out of office, Import, Status update, Project settings, Email dialog, Timesheets, Day review, Field access, Page dialogs, Page conflict, Time remove…) | Lưới không khai cột nên cột giãn theo nội dung; `max-w-full` / `max-w-[calc(100%-2rem)]` tính theo cột đó nên **không co**: mọi hộp rộng cố định > 343px tràn mép phải. Đã thấy tận mắt: **Settings** (1016px, cả ở 768) và **Schedule meeting** (520px, nút chính bị cắt). Sửa gốc: thêm `grid-cols-1` (`minmax(0,1fr)`) cho lớp phủ. |
| M2 | Version History (Page & Meeting) | Ổn: xếp chồng xem trước + danh sách 224px, nút Restore thấy được. Chỉ cần `dvh` (đang `100vh-2rem`) và đệm safe-area đáy. |
| M3 | Thanh chọn nhiều (Selected tasks) | Vừa khung (1 việc). Nhưng **trên cảm ứng không có cách chọn nhiều** (chỉ Ctrl/Shift + bấm), nên thanh này, Edit fields, Add collaborators gần như không dùng được trên điện thoại. |
| M4 | Menu chuột phải việc | Android Chrome phát `contextmenu` khi nhấn giữ; **iOS Safari không phát** → trên iPhone không mở được menu (vẫn còn ⋯ trong panel việc, Documents có ⋯ từng hàng). |
| M5 | Ô tìm trên thanh công cụ List | **Bấm vào làm cả vùng nội dung trượt ngang ~190px và kẹt lệch** (ô mở ngoài mép phải). |
| M6 | Dock / thanh chọn nhiều / toast | Cùng neo đáy: thanh chọn nhiều `bottom-6` giữa, toast `bottom-5` giữa (z 60, đè lên thanh), dock `bottom-0` phải; ở 375px dock (thẻ ~300px) chồng lên thanh. Dock chỉ hiện khi có việc đang/ sắp tới giờ nên đo bằng CSS, không chụp được. |
| M7 | Menu Create, ngăn kéo ☰, panel việc | Hiện đúng; mục ngăn kéo 32px; panel việc cá nhân không có ô bình luận (đúng thiết kế). |
| M8 | Edit fields, Add collaborators (popover 2 cột của thanh chọn nhiều), Parent picker, Schedule meeting khi đã nối Google | Chưa mở được bằng script (cần chọn ≥ 2 việc / Google đã nối); kiểm tay ở Pha 2. Theo code: Parent picker `w-[460px] max-w-[calc(100%-2rem)]` không nằm trong lưới nên co đúng. |

## Q. Quyết định cần chốt

Mặc định không cần hỏi (làm luôn ở Pha 2): sửa M1 (`grid-cols-1`), M5, B1.1–B1.7, S1, S6, S9–S11; toast đứng trên thanh chọn nhiều, dock ẩn khi thanh chọn nhiều đang hiện trên điện thoại.

| # | Câu hỏi | Đề xuất | Chốt |
|---|---|---|---|
| Q1 | Dọn `.claude/skills/impeccable` và hook | Xóa bản cục bộ 4.5 khỏi repo; 3 hook trong `.claude/settings.local.json` trỏ thẳng launcher global 4.11; thêm quét `.blade.php` | Theo đề xuất |
| Q2 | Phạm vi `PRODUCT.md` / `DESIGN.md` | Viết lại các mục lỗi thời của `PRODUCT.md` (giữ persona, nguyên tắc); `DESIGN.md` đủ 8 mục, token Light + Dark, có mục Mobile | Theo đề xuất |
| Q3 | Hộp thoại trên 375px | Phủ toàn màn hình (đầu dính có ✕, thân cuộn, chân dính nút chính); Settings: cột mục thành hàng tab cuộn ngang | Theo đề xuất |
| Q4 | Thanh tab view + đầu trang dự án trên 375px | Một hàng cuộn ngang (menu tab đã `fixed`), đầu trang gọn | Theo đề xuất |
| Q5 | Chọn nhiều và menu ngữ cảnh trên cảm ứng | Nhấn giữ mở menu ngữ cảnh (cả iOS); chưa làm chọn nhiều | Theo đề xuất |
| Q6 | Schedule, Planner, bảng ở 375px | Schedule mặc định Day dưới 768px; Planner ẩn cột lưới giờ, có nút chuyển Unscheduled/Today; bảng `.tbl` cuộn ngang với bề rộng tối thiểu | Theo đề xuất |
| Q7 | Máy tính bảng 768–1023px | Giữ nguyên bố cục desktop, chỉ sửa lỗi gốc chung | **Đổi mốc**: ≥ 1024px giữ nguyên tuyệt đối; 768–1023px thanh bên tự thu thành dải icon 56px (`data-mini` có sẵn, vẫn mở rộng bằng nút), áp luôn các sửa lỗi chung |

## Các bước (Pha 2, sau khi duyệt)

Nguyên tắc chung: thay đổi bố cục điện thoại nằm sau `max-md:` / `@media (max-width: 767px)` hoặc `pointer-coarse:` / `(pointer: coarse)`; máy tính bảng sau `md:max-lg:` / `@media (768px <= width < 1024px)`; **≥ 1024px giữ nguyên tuyệt đối** (so ảnh 1280×800 trước/sau ở bước 9). Ưu tiên sửa ở chỗ dùng chung (`app.css`, component) thay vì từng trang.

- [x] 1. Dọn `impeccable` theo Q1
  - File: `.claude/skills/impeccable/` (git rm), `.claude/settings.local.json` (không vào git), `.impeccable/config.json` (thêm `detector.extensions` cho `.blade.php`), `docs/agent/quyet-dinh.md` (sửa dòng 2026-11-06).
  - Xong khi: `impeccable hooks status` báo `.claude: wired` trỏ bản 4.11; `impeccable doctor --json` không còn finding; sửa thử một file Blade thì hook có phản hồi.
- [x] 2. `PRODUCT.md` + `DESIGN.md` theo Q2 (`reference/init.md`, `reference/document.md` bản 4.11)
  - `DESIGN.md` lấy token thật ở `:root` và `[data-theme='light']` của `app.css` (oklch giữ nguyên), kích thước gọn 28/36/32/80px, `x-date-field`, 16 màu `--r1..--r16`, `.btn-done`, khung Asana; thêm mục Layout cho mobile (các quy ước ở bước 3–7).
  - Xong khi: `impeccable context` không còn `WORLD_DISCOVERY_REQUIRED`; `doctor` sạch.
- [x] 3. Nền `mobile-native` cho khung vỏ
  - `x-app-shell`, `x-guest`, `planner/embed`, `projects/evidence`: `viewport-fit=cover, interactive-widget=resizes-content`; `<meta name="theme-color">` do `shared/theme` cập nhật theo theme đang dùng (Light/Dark/System).
  - `html`: `-webkit-tap-highlight-color: transparent`, `-webkit-text-size-adjust: 100%`; khung app: `h-full` → `height: 100%; height: 100dvh` (giữ fallback), `overscroll-behavior: none` cho `body` của app-shell (trang khách vẫn cuộn tự nhiên), `overscroll-behavior: contain` cho các vùng cuộn độc lập (thanh bên, panel, popover, modal).
  - `button, a, [role=button]`: `touch-action: manipulation`; nút: `user-select: none`.
  - Đệm `env(safe-area-inset-*)`: thanh bên trượt (trái, dưới), panel việc phủ màn hình (dưới), thanh chọn nhiều, dock, toast (dưới), modal phủ màn hình (dưới), đầu trang khi xoay ngang (trái/phải).
  - Các lớp `…vh` của modal (19 chỗ) → `dvh`.
- [x] 4. Ô nhập ≥ 16px dưới 768px trên cảm ứng: `.input`, `textarea`, `select`, vùng soạn Tiptap/ô bình luận, ô tên việc khi sửa tại chỗ; giữ chiều cao hàng 36px (chỉ đổi cỡ chữ, không đổi `height`).
- [x] 5. Hover dính: 35 luật `:hover` tự viết trong `app.css` bọc `@media (hover: hover)` (biến thể `hover:` của Tailwind 4 đã tự bọc); nút hiện khi rê (`opacity-0 group-hover:opacity-100`) đã có `pointer-coarse:opacity-100` ở 9 chỗ, rà thêm chỗ thiếu (Inbox, Documents, thẻ Board).
- [x] 6. Vùng chạm ≥ 44px trên cảm ứng mà không đổi hình: `pointer-coarse:` mở rộng vùng bấm bằng `::after` âm lề cho `.btn-icon`, `.btn-sm`, `x-task-check`, nút ✕, chevron việc con; mục thanh bên 32 → 44px chỉ trong ngăn kéo điện thoại.
- [x] 7. Thích ứng từng màn theo bảng B và Q3–Q7
  - M1: lớp phủ 22 hộp thêm `grid-cols-1`; Q3: dưới 768px hộp phủ toàn màn (đầu dính ✕, thân cuộn, chân dính nút chính + safe-area), Settings đổi cột mục thành hàng tab cuộn ngang; Version History giữ xếp chồng.
  - Q4: `shared/task-view` bỏ `max-md:contents`, tab một hàng cuộn ngang (tự cuộn tới tab đang mở, mép mờ), đầu trang dự án gọn; cập nhật quy ước ở `kien-truc-code.md`.
  - Q5: một hàm nhấn giữ dùng chung (`pointerdown` 500ms, hủy khi di chuyển > 8px hoặc cuộn) phát lại đúng handler `contextmenu` hiện có cho hàng List, thẻ Board, hàng Documents, mục thanh bên; chặn menu gọi ra của iOS (`-webkit-touch-callout: none` trên vùng đó).
  - Q6: Schedule mặc định Day dưới 768px (vẫn chọn Week được); Planner dưới 768px một cột, nút chuyển Unscheduled | Today; `.tbl` có bề rộng tối thiểu + cuộn ngang (một luật trong `app.css`, kiểm không đổi hình ở 1280).
  - Q7: 768–1023px thanh bên tự thu dải icon 56px (dùng `[data-mini]` có sẵn), không ghi đè lựa chọn người dùng đã lưu ở ≥ 1024px.
  - M5 thanh công cụ List trượt ngang, M6 dock/thanh chọn nhiều/toast, S2–S11.
  - Đã làm khác kế hoạch (2026-12-06): hộp phủ màn chỉ áp cho 6 hộp lớn (Settings, Project settings, Status, Out of office, Day review, Schedule meeting); hộp nhỏ giữ dạng thẻ vì sau `grid-cols-1` đã vừa 375px. Planner một cột là mỗi cột rộng bằng màn hình, vuốt ngang bắt dính từng cột (không thêm nút chuyển). Đầu trang dự án, thanh công cụ, Timesheets, bộ lọc tìm kiếm không cần sửa thêm: `mobile.spec.js` quét không thấy tràn.
- [x] 8. E2E `tests/e2e/mobile.spec.js` (375×812, `isMobile`, `hasTouch`, cả hai theme): mỗi trang trong bảng B và mỗi modal chính mở được, `scrollWidth <= clientWidth` cho trang và hộp đang mở, hộp có nút hành động chính trong khung nhìn, ô nhập ≥ 16px, thanh chọn nhiều/dock/toast không chồng nhau.
- [ ] 9. Hậu kiểm `web-design-guidelines`: focus, cuộn, cắt chữ, tương phản Light/Dark ở 375×812 và 768×1024; so ảnh desktop 1280×800 trước/sau; smoke + axe 38/38; `php artisan test`; `php-reviewer` (không đụng PHP thì bỏ), `/code-review`.
- [x] 10. Tài liệu: `docs/agent/quyet-dinh.md` (dòng Responsive mobile 2026-11-27 cập nhật phạm vi mới, dòng `impeccable`), `docs/agent/kien-truc-code.md` (quy ước `max-md`/`pointer-coarse`/`dvh`/safe-area), `docs/agent/tien-trinh.md`; gộp `main`, push (không deploy khi chưa hỏi).

## Rủi ro
- Giả lập Chromium không tái hiện hover dính, trễ chạm, tai thỏ, bàn phím ảo, phóng to ô nhập của iOS Safari: người dùng cần thử trên điện thoại thật (mở `http://<IP máy>:8001`); báo rõ phần nào chỉ kiểm bằng code.
- `overscroll-behavior: none` trên `body` tắt kéo để tải lại của trình duyệt trong app (đổi lấy việc không giật khi cuộn danh sách); trang khách không áp dụng.
- Chữ 16px trong ô nhập 32px trên điện thoại làm ô trông to hơn bản desktop; đã giới hạn ở `max-md` + `pointer: coarse` nên laptop cảm ứng ≥ 768px không đổi.
