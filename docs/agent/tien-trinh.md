# Tiến độ (Active Thread)

> Cắt gọn 2026-12-13: mỗi mục chỉ còn trạng thái + con trỏ. Chi tiết xem `git log`, `git log -- docs/tien-trinh.md` (bản dài; đường dẫn cũ trước 2026-12-13), `docs/agent/nghiep-vu/`, `docs/agent/kien-truc-code.md`, `docs/agent/quyet-dinh.md`.

## Đang ở đâu
- **Giai đoạn 6:** dùng thử, cải tiến theo yêu cầu người dùng gửi trong chat. Giai đoạn 1–5 xong. Đã hoàn thành 7/7 bước báo cáo Word (`docs/bao-cao/IS207.R11_LucVuong.docx`, 391 trang theo template UIT), Project Hub (`https://kairo-mail.tech/projects/21`) và `README.md` trên nhánh `docs/hoan-thien-bao-cao-readme` (`docs/agent/ke-hoach/2026-12-14-hoan-thien-bao-cao-readme.md`; chờ commit/gộp `main`; các tồn đọng tách phiên sau gồm rà sửa 53 sơ đồ Hoạt động, chốt `so-do-lop-loi.png`, cập nhật đường dẫn thư mục con Google Drive và rà chỉnh văn bản trước chốt bản Word cuối).
- **Số liệu kiểm mới nhất (2026-12-14, gộp `feat/my-tasks-project-progress`):** `php tools/danh-so.php --check` (`CHECK-OK`), `pint --test` (toàn repo), `phpstan` (222/222 file, 0 lỗi), `npm run build`, PHPUnit **889 passed (7.122 assertions)** (gồm `view-dashboard.check.mjs`), Playwright E2E `time` + `smoke` + `mobile` **49 passed / 0 failed** (0 lỗi axe WCAG A/AA, 375px không tràn ngang) + kiểm ảnh trực tiếp Desktop 1280×800 & Mobile 375×812 (Sáng/Tối/Hover). Cách chạy ở skill `kiem-kairo` (có mục kiểm CI sau push).
- **Bản online** `https://kairo-mail.tech` (Azure Nhật Bản `52.246.177.3`, Mailgun; `docs/agent/trien-khai.md`). Deploy mới nhất `295e4f6` (2026-12-14). Sao lưu CSDL: `/var/backups/kairo`, cron `mysqldump` 03:30 UTC.
- **Mobile native (2026-12-06, đã gộp & deploy):** còn thử trên iPhone, Android thật.
- **Các nhánh ghi "chưa deploy" 2026-12-02…12-05** (Version History Page, rà soát pre-deploy, bulk/chuột phải, Documents bulk, góp ý 12-05, meeting filter/edit/cancel, schedule meeting, date pickers, lunch break, …): commit nằm trước `cfd9735` nên có lẽ đã lên bản online (chưa xác minh).
- E2E: test đầu (`auth-task`) đôi khi chạm 30 s khi `php -S` vừa khởi động; chạy lại thì qua. `collaborator` thỉnh thoảng chập chờn.

### Nhật ký đã gộp `main` (chi tiết ở commit và file module)
- 2026-12-14 Sửa lỗi xung đột HTTP cache trả JSON thô khi Chrome khôi phục tab cũ (`NoStoreHtml` gắn `Cache-Control: no-store, private` + `Vary: Accept` cho cả `text/html` và `application/json`, `api()` thêm `cache: 'no-store'`, `NoStoreHtmlTest` & NFR03) và gỡ nút `Hide empty groups` rời trên thanh công cụ / hộp Filter (chỉ giữ công tắc trong `Options › Group` và hộp `Groups`, `04-to-chuc-viec.md`).
- 2026-12-14 Hoàn thành & gộp `feat/my-tasks-project-progress` (chưa deploy): thay thẻ `Incomplete tasks by project` trên Dashboard My tasks bằng `Project progress` (`08-bao-cao.md`, BR08.01/UC08.01) hiện thanh tiến độ tổng thể cả dự án (việc cấp trên không phải mốc đã xong / tổng số, khớp thẻ Progress của Dashboard dự án; tô xanh `bg-ok` khi đạt 100%) kèm ngày hết hạn dự án (`due_date`, cảnh báo đỏ quá hạn kèm biểu tượng trừ khi xong 100% hoặc status `complete`), sắp theo hạn gần nhất trước (không hạn xếp cuối) rồi tên A→Z, bấm mở thẳng trang dự án; số gốc từ `withCount` (`MyTasksService::state`, `dashboard`) cộng trừ delta cục bộ theo `baseCounts` cho phản hồi tức thì.
- 2026-12-14 Hoàn thành & gộp `feat/page-editor-undo-polish` (chưa deploy): sửa lỗi race context menu E2E trên CI (`bulk-context.spec.js`, thêm `{ preventScroll: true }` và guard `scroll` 150ms trên `task-context-menu`/`doc-context-menu`/`TableControls`); nâng cấp Undo (`15-lich-su.md`: toast Undo mặc định 10s + nút `×` Dismiss, tách `pendingUndo` để `Ctrl+Z` giữ hiệu lực đủ 60s độc lập trạng thái hiển thị toast); nâng cấp Page editor kiểu Notion (`10-tai-lieu.md`: sửa lỗi Flex Cross-Axis Stretch trên `<article>` + `Scroll Past End` `45vh` + `scrollMargin` + `Click-Below-Content` tương thích `BoxSelect`; khối `Callout` 4 kiểu chuẩn GitHub Alert đồng bộ 2 chiều Markdown/MCP; bảng nâng cao 8 màu nền semantic `data-bg` Light/Dark/PDF + căn lề L/C/R khớp GFM + kéo thả tay nắm đổi vị trí hàng/cột an toàn `TableMap`; bố cục `/2 columns` & `/3 columns` chia đều responsive `max-md`, chặn cột lồng cột, đồng bộ 2 chiều Markdown/MCP).
- 2026-12-13 Hoàn thành & gộp `feat/ux-mcp-polish` (8 workstream, chưa deploy): (WS1) tách `ViewService`, `PUT /fields/{field}/options/order` (409), kéo thả/ẩn section theo view (`hiddenGroups` + `Hidden (N)`) & hiện nổi `Hide empty groups` (`04-to-chuc-viec.md`); (WS2) bật lại tự đăng ký mặc định, bỏ `POST /admin/users` + gỡ luồng `must_change_password`/`/first-password` + migration drop cột + đồng bộ `erd.dbml` (`01-tai-khoan.md`, `16-quan-tri.md`); (WS3) kéo thả thanh/mốc Gantt 2 chiều (đổi ngày ngang + đổi thứ tự/section dọc, 1 Undo, không PATCH giữa chừng, `05-tien-do.md`); (WS4) tối ưu chuyển tab lười keep-alive + `tabData` + `popover-manager.js` + `content-visibility` (warm p50 17.9–25.8 ms, p95 43.5–59.7 ms trên dự án 150 việc so với baseline 3.321/7.420 ms); (WS5) bảng Page editor kiểu Notion (resize cột + `colwidth` bền qua reload/read-only/PDF/Markdown, thanh `+` cạnh, menu hàng/cột dùng `TableMap`, rà soát sửa lỗi Page editor, `10-tai-lieu.md`); (WS6) thẻ hướng dẫn kết nối nhanh MCP luôn hiện ở Settings › Integrations; (WS7) tool MCP `read_link` đa phương thức (GD WebP 1280px q80, chống SSRF/IDOR/smuggling chéo container & trần 20 MB/20 MP); (WS8) tool MCP `create_field`, `update_field`, `create_view`, `update_view` + mở rộng `get_project` tabs (47 tool vừa 1 trang `tools/list`, `14-mcp.md`).
- 2026-12-13 Sửa CI đỏ từ 2026-12-06: chuẩn hóa tên múi giờ cũ `Asia/Saigon` (`app/Support/TimeZones.php`, `a29c61a`; Chrome báo tên cũ, PHP Linux từ chối nên 38 test smoke lỗi 422); cập nhật bản vá composer (`4b0aa37`); nâng giới hạn test ghi giờ lên 180 giây (`47f3938`). Dời nghiệp vụ, triển khai, quyết định, đề bài vào `docs/agent/`.
- 2026-12-07 Live sync 3 tầng + chấm Inbox (`feat/live-sync`, `cfd9735`, bảng `sync_stamps`; `12-thong-bao.md`).
- 2026-12-06 Mobile native (`630d524`, `cdb8791`, `ff0e001`); việc trùng giờ chia đều cột (`852a6d0`).
- 2026-12-05 Đặc tả 13 → 16 module (`quyet-dinh.md` mục Tài liệu; mã cũ tra `docs/ghi-chu/ma-cu.md`).
- 2026-12-05 Version History Page, biên bản họp (`0004585`, bảng `page_versions`; `10-tai-lieu.md`, `11-cuoc-hop.md`, `15-lich-su.md`).
- 2026-12-05 Sửa 12 phát hiện rà soát pre-deploy (`f6d29c5`); bulk bar + chuột phải Task/Sidebar (`fe29c75`); Documents bulk + chuột phải (`c4666ed`); góp ý `yeu-cau-cai-tien.docx` (`feat/gop-y-2026-12-05`).
- 2026-12-02 Meeting: lọc Participants (`2f81e29`), Edit/Cancel (`8fce65c`), Schedule meeting cho dự án (`feat/schedule-meeting`, bảng `project_meetings`; BR11.11).
- 2026-12-02 Ô chọn ngày Kairo, giờ nghỉ trưa (cột `users.lunch_*`), lưới 00–24, dashboard My tasks, khay Unscheduled, Time tracking nhanh, tab cuộn ngang, Embed tldraw, sửa link xác nhận email phụ.
- 2026-12-01 Đánh số `docs/agent/nghiep-vu/` (`php tools/danh-so.php`); MCP `create_upload_link`; Collaborator như Asana; mẫu dự án lưu Time tracking; Dark xám trung tính.
- 2026-11-30 Kế hoạch 16 mục so với Asana xong 16/16; quản lý chi phí 3 giai đoạn; Timesheets như Asana; góp ý sau kế hoạch Asana 7/7; Page kéo nhóm khối, hình mờ.
- 2026-11-29 Email forwarding kiểu Asana (`9d9f891`); Settings theo Asana; Google Drive Picker, iCal lịch kế hoạch, Subgroup Documents.
- 2026-11-28 Mọi nhánh tính năng cũ gộp `main` (`f5c5bf1`); Gantt và Calendar theo Asana, Gantt polish.

## Việc tiếp theo (đã duyệt, quy trình ở `docs/agent/ke-hoach/README.md`)
1. **Email forwarding:** thử một thư thật tới `x@` trên bản online; báo nhóm địa chỉ dự án có mã ngừng nhận.
2. **Google Classroom:** kiểm hạn, tên việc, link bài sau khi người dùng thêm lớp đầu tiên (`nghiep-vu/13-tich-hop.md`).
3. **Meeting:** thử lại Meet thật chọn Tiếng Việt ở Transcripts (2026-11-26 chép sai thành tiếng Anh; họp tiếng Việt dùng Record now). Thử Schedule/Edit/Cancel meeting với Google thật một lần (test hiện giả lập API).
4. **Cấu hình Google trên bản online (người dùng làm):** Calendar API + 3 scope (mục 15 `trien-khai.md`, cấp lại quyền ở Settings › Apps); Drive Picker: `GOOGLE_API_KEY`, `GOOGLE_APP_ID`, bật Drive/Picker API (mục 16). Picker thật chưa thử.
5. **Sau deploy sửa link xác nhận email phụ:** bấm Resend link (thư cũ vẫn hỏng) (chưa xác minh đã làm).
6. **Sản phẩm nộp chưa có:** slide, video demo, SQL dump, cập nhật link thư mục con trên Google Drive (Project Hub `/projects/21`, Báo cáo Word nháp hoàn chỉnh `IS207.R11_LucVuong.docx` và `README.md` đã xong 2026-12-14).
- Chưa thử: hai khách cùng vẽ tldraw trong iframe Kairo; so thanh Baseline Gantt với Asana (cần dự án Asana có việc từ hôm trước).

## Để sau (chỉ làm khi người dùng tự báo, không xếp vào kế hoạch)
- Draft with AI ở trang soạn Status update (2026-11-30).
- Embed link trong editor (menu "/"); dự án đã có tab Embed.
- Đăng nhập Google: người dùng tạo OAuth Client ID (redirect `/auth/google/callback`), agent cài `laravel/socialite`, gắn tài khoản theo email.
- Schedule tự dàn theo estimate ("Plan my day", "Replan from now"); tra cách Super Productivity làm trước.
- Hướng phát triển (ghi ở chương 6): field gộp trong cột JSON `tasks.field_values` (bảng `task_field_values` chỉ đáng khi cần lọc, báo cáo theo field ở máy chủ); hạn "cả ngày" mã hóa bằng giây thứ 59 (tách `due_date`, `due_time`).

## Nghi lỗi còn lại sau đợt sửa 2026-11-28 (nhánh `fix/nghi-loi`)
- Thiết kế, không phải lỗi: page tự lưu bị máy chủ từ chối (403, 422) thì trả về bản máy chủ; email "unblocked" lúc Do not disturb thì bỏ (có `shortcut:` trong `TaskDependencyService`); email lời mời, "added" lỗi SMTP vào `failed_jobs`.
- Chưa kiểm chạy: tìm kiếm mở panel việc cha khi bấm việc con (`to-chuc-viec`); Undo của sửa hàng loạt, kéo thả (`store.undoable`) gửi PATCH thường, không kiểm 409 như `POST /undo/{batch}` (`lich-su`).

## Tồn đọng còn đúng
- `document.spec.js:504` (Page Version History) lỗi cục bộ trên Windows (2 lần liên tiếp) nhưng đạt trên CI; chưa rõ nguyên nhân.
- `bootstrap/cache` từng bị gắn cờ chỉ đọc trên Windows làm `artisan` không chạy; chưa rõ tiến trình đặt cờ (gỡ bằng `attrib -R`).
- Chưa kiểm Antigravity nạp skill qua junction `.agents/skills` (cách tạo ở `tools/README.md`).
- Nhánh `main` trên GitHub chưa bật luật chặn force push, chặn xóa (người dùng quyết).
- Giờ ở trình duyệt theo múi giờ trình duyệt (Profile tự đồng bộ theo trình duyệt nên thường khớp).
- Nguồn lịch chỉ IPv4 (`gethostbynamel`), đồng bộ tuần tự; sự kiện dời ra ngoài 90 ngày tới bị coi là bị xóa ở nguồn.
- Trash: mục con có nơi chứa cũng trong Trash bị ẩn tới khi khôi phục nơi chứa.
- `/mcp-uploads/{token}` không cần đăng nhập, nhận tới 110M trước khi kiểm chữ ký (Laravel giới hạn 30 lần/phút/IP); muốn chặt hơn thêm `limit_req` nginx.
- Khi bật CSP chặn thật ở nginx phải giữ `frame-src` cho mọi nguồn Embed.
- **[Nhắc làm sau khi nộp xong toàn bộ đồ án]** Lỗi tương thích schema `field_values` của MCP Kairo (`app/Mcp/Tools/KairoTool.php` khai báo `$schema->object()` không định nghĩa khóa động/`additionalProperties`) với client MCP (Antigravity `call_mcp_tool`) khi gửi object có khóa là số (`"58"`, `"59"`) trên `create_tasks` / `update_tasks` → server báo `"This section, field or option no longer exists, or the value is not valid"` trong khi PHPUnit `TaskColumnsToolsTest` vẫn pass (phát hiện 2026-12-14; chủ động nhắc người dùng xử lý ngay sau khi nộp xong đồ án).

## Ghi chú vận hành
- DB dev `kairo_solo`: Claude bị chặn `migrate:fresh`, nhờ người dùng chạy `php artisan migrate:fresh --seed`. Test dùng CSDL `kairo_solo_test` (theo `phpunit.xml`); chạy song song dùng `kairo_solo_test_w1`, `_w2`, `_w3`.
- Máy không có ParaTest: chạy `php artisan test` tuần tự; `phpunit.xml` đặt `memory_limit` 512M.
- Cổng 8001 thường do người dùng chạy server riêng; `preview_start kairo` tự sang 8003.
- PlantUML: `tools/plantuml.jar`, chạy bằng `"C:\Program Files\Eclipse Adoptium\jdk-21.0.12.101-hotspot\bin\java.exe" -jar tools/plantuml.jar` (java trên PATH là bản 8).
- Máy dev: PHP chưa có `curl.cainfo` (link `.ics` https báo "could not connect").

## Câu hỏi cho người dùng
- (Undo, 2026-11-28) Chuyển việc từ dự án A sang B làm người phụ trách đổi về mình: field cá nhân của người cũ (section My tasks) bị bỏ mà không ghi nhật ký (BR04.04), nên Undo trả người phụ trách nhưng việc về section đầu trong My tasks của họ. Có cần lưu và trả lại không? Chuyển về Only me thì không bị.
- (Template gallery, 2026-11-30) Kairo không còn mẫu dựng sẵn từ 2026-11-05: có muốn thêm lại vài mẫu Kairo (vd. Đồ án môn học) vào Template gallery không?
