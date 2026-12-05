# Quyết định chung đã chốt

Chỉ ghi quyết định **chung**: phạm vi, quy trình làm việc, công cụ và agent, tài liệu, kỹ thuật dùng chung, kiểm thử, triển khai, giao diện chung. Quyết định của một module ghi ở mục "Quyết định" của file module trong `docs/nghiep-vu/`.

Chỉ thêm khi đã chốt, không ghi ý định chưa chắc. Quyết định bị thay thế: xóa dòng cũ, dòng mới ghi "thay quyết định ngày X" (git còn bản cũ). Bản đầy đủ trước khi tách theo module (239 dòng): `git show f5c5bf1:docs/decision.md`.

## Phạm vi và quy trình

| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-10-27 | Làm đủ phạm vi thiết kế của nhóm, chỉ cắt cái thật sự không cần hoặc chưa hay | Mục tiêu là sản phẩm có người dùng thật | Rút gọn mạnh thành MVP (bỏ Documents, Timeline, Messages...) |
| 2026-10-27 | Không phỏng vấn người dùng trước khi chốt thiết kế; kiểm chứng bằng dùng thật | Người dùng quyết định | Phỏng vấn 5–10 bạn |
| 2026-10-27 | Thiết kế (gồm audit trail) duyệt xong mới code; giai đoạn 1 dựng `docs/` trước rồi mới chép code của nhóm | Tránh làm lại khi đã code; tài liệu là nền để đối chiếu | Code song song với thiết kế |
| 2026-10-27 | Không chép `docs/giao-viec/` của nhóm | Phân công nội bộ của nhóm | Chép sang |
| 2026-10-29 | Thiết kế đã duyệt là yêu cầu bắt buộc: ponytail (mức `full`, hook tự bật mỗi phiên, áp dụng ngay khi viết code) chỉ quyết định cách viết gọn, không được cắt tính năng, BR, kiểm quyền, validation hay ràng buộc CSDL; `/ponytail-review` là lượt rà thêm sau mỗi đợt (ghi ở `kien-truc-code.md`, 2026-11-07) | Code ngắn, dùng sẵn của Laravel; đồ án chấm theo thiết kế nên cắt tính năng là sai | Mức `ultra` (dễ cắt quá tay); tắt ponytail |
| 2026-10-31 | Giữ ba phần có trong đặc tả dù giao diện không gọi: `PlannerService::warnings` (trường `warnings` của `POST`/`PATCH /time-blocks`), `GET /time-blocks?from=&to=`, `GET /dashboard?project=` | Có trong đặc tả; `GET /time-blocks` dùng được khi Schedule xem xa hơn khoảng nạp sẵn | Bỏ cả ba (khoảng 80 dòng) và sửa đặc tả |
| 2026-11-06 | Kế hoạch bản 5: triển khai sớm bản dùng thử (giai đoạn 5) rồi dùng thử và cải tiến liên tục (giai đoạn 6) | Email-to-Task, email nhắc hạn cần địa chỉ công khai; người dùng muốn dùng thật rồi cải tiến dần | Hoàn thiện ở local rồi mới triển khai; triển khai một lần cuối kỳ |
| 2026-11-15 | Bỏ đồng hồ giúp tập trung khỏi lộ trình, để ở "Để sau" của `progress.md` | Người dùng thấy chưa cần | Đồng hồ cộng dồn theo việc như Super Productivity |
| 2026-11-25 | **Quy trình việc lớn**: mỗi việc lớn một file `docs/plans/YYYY-MM-DD-<ten>.md` (mẫu ở `docs/plans/README.md`), `progress.md` trỏ tới, code trên nhánh `feat/<ten>`, gộp xong thì xóa file; PRD (`/prp-prd`) chỉ khi ý tưởng còn mơ hồ; PRD và kế hoạch của ECC lưu ở `docs/plans/` | Agent cần đọc kế hoạch mỗi phiên nên để ở `docs/` | Lưu theo mặc định ECC (`.claude/PRPs/`, `plans/`); thư mục ADR riêng |
| 2026-11-25 | **Ngừng cập nhật báo cáo đồ án**: Word, các chương `.md`, assets ở `docs/notes/reports/`; tính năng mới không đưa vào báo cáo; phần còn trống của Word để nguyên | Người dùng chốt | Sửa Word theo từng tính năng |
| 2026-11-28 | Việc đã duyệt kế hoạch thì agent tự kiểm (test, review, trình duyệt) tới khi hết lỗi rồi tự commit, gộp `main`, push; chỉ dừng hỏi khi cần quyết định nghiệp vụ chưa chốt hoặc khi deploy (ghi ở `AGENTS.md`) | Người dùng không muốn duyệt từng bước | Hỏi trước mỗi commit, gộp |

## Tài liệu

| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-10-27 | Đề bài ở `docs/project_requirement.md`, ngoài báo cáo | Không phải một phần của Word | Để trong `reports/` |
| 2026-10-28 | ERD chỉ giữ `erd.dbml` (bỏ Mermaid, `.dbdiagram`, sau đó `erd.puml`) | DBML có kiểu cột, ràng buộc, ghi chú, nhóm bảng: đọc để viết migration chính xác nhất | Giữ Mermaid, PlantUML |
| 2026-10-29 | Quy tắc dự án chỉ ở `AGENTS.md`; `CLAUDE.md` chỉ chứa `@AGENTS.md` | Claude Code và Antigravity đọc cùng một nguồn, không lệch quy tắc | Giữ quy tắc trong `CLAUDE.md` và chép tay sang file khác |
| 2026-11-07 | Tài liệu lỗi thời hoặc sai thì **xóa hẳn** (git còn lịch sử); `docs/archived/` chỉ giữ tư liệu còn đúng (khảo sát ứng dụng khác, mẫu sơ đồ). Thay quyết định 2026-10-28 (chuyển vào `archived/` thay vì xóa) | Chỉ giữ tài liệu còn đúng và dùng lại được | Giữ tất cả trong `archived/` |
| 2026-11-12 | **Đánh số lại UC, US, FR, BR liên tiếp** (NFR giữ nguyên) trong mọi tài liệu, chú thích code, test, tên file sequence. BR, UC thay bằng mã theo module từ 2026-12-01 (`docs/nghiep-vu/README.md`) | Mã không liền nhau khó tra | Giữ mã cũ xếp lẫn |
| 2026-11-19 | Yêu cầu cải tiến gửi thẳng trong chat (bỏ `notes/yeu-cau-cai-tien.md`); mục Để sau ở `progress.md` | Người dùng muốn gọn tài liệu | Gom yêu cầu vào một file ghi chú |
| 2026-11-25 | **Áp dụng ECC**: `docs/notes/` là kho tài liệu người dùng lưu, agent chỉ đọc khi được nhắc, chỉ ghi khi được bảo; tài liệu agent cần đọc thường xuyên để ở `docs/` | Ghi chú cũ đọc tràn vào ngữ cảnh khi không cần | Để tài liệu agent lẫn trong `notes/` |
| 2026-11-25 | **ERD ở `docs/erd.dbml`** và cập nhật liên tục: thêm hoặc sửa migration thì sửa `erd.dbml` trong cùng commit (bảng của framework, gói như Passport không vẽ) | Agent đọc một file thay vì mọi migration | Để trong báo cáo; chỉ đọc migration |
| 2026-11-28 | **Đặc tả sống `docs/nghiep-vu/`** theo vai trò tài liệu của ECC (`living-docs-governance`): mỗi module một file gồm quy tắc, use case, file code, quyết định của module; viết lại theo code hiện tại từ đặc tả UC cũ và bảng BR, FR của chương 2. Đổi hành vi module thì sửa file module trong cùng commit. `decision.md` chỉ còn quyết định chung; mục 3 (bản đồ file) của `kien-truc-code.md` chuyển vào các file module; `progress.md` cắt gọn; bỏ `docs/notes/_index.md` (quy tắc của notes ghi ở `AGENTS.md`); xóa `notes/dac-ta-use-case.md` | Quy tắc nghiệp vụ hiện hành nằm ở báo cáo đóng băng, đặc tả trong `notes/` và 187KB `decision.md`; làm một module phải ghép 3–4 nơi | ADR mỗi quyết định một file (240 file); CODEMAPS (trùng bản đồ file); thêm file history (trùng `git log`) |
| 2026-12-01 | **Mã BR, UC theo module** (`BRmm.nn`, `UCmm.nn`, file `NN-<ten>.md`, README không đánh số), gom nhóm lại trong từng file; `php tools/danh-so.php` đánh lại số theo vị trí và sửa mọi chỗ dẫn, `NghiepVuNumberingTest` chặn lệch. Mã cũ tra ở `docs/notes/ma-cu.md`; báo cáo, `docs/notes/` giữ mã cũ. Thay quyết định mã cố định 2026-11-28 | Mã xếp theo lúc thêm nên lẫn lộn giữa các module, khó gom nhóm viết báo cáo; thêm tính năng phải tự tìm số | Số liên tiếp toàn cục (mỗi lần thêm dời hàng trăm chỗ, trùng dạng mã cũ) |
| 2026-12-05 | **Đặc tả 16 module, 5 nhóm** (A Nền tảng 01; B Lõi quản lý việc 02–04; C Kế hoạch và theo dõi 05–08; D Cộng tác 09–12; E Mở rộng và vận hành 13–16): thêm Tiến độ và nguồn lực (Gantt từ View, Workload từ Dự án), Báo cáo (Dashboard từ Thông báo, Contribution từ Lịch sử), Trao đổi (bình luận, Messages từ Dự án); Inbox sang Thông báo; Import/Export CSV sang Tích hợp và nhập xuất; đổi tên Thời gian và chi phí, Cuộc họp. Tìm kiếm, phím tắt ở lại module View vì mã BR, UC phải nằm trong một module | Mỗi module một mảng, không mảng nào rải nhiều nơi; nhóm C khớp các mảng quản lý dự án; dễ chia người thuyết trình | Giữ 13 module chỉ đổi tên; đưa tìm kiếm, phím tắt vào README (README không giữ mã) |

## Công cụ, agent, kiểm thử

| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-10-27 | MySQL ngay từ đầu (database `kairo_solo`) | Đúng CSDL đích và bản online; tránh lệch hành vi SQLite/MySQL (JSON, CHECK, chỉ mục) | SQLite khi phát triển |
| 2026-10-27 | Repo riêng `origin` = `JohnnyPhan1712/kairo-solo` (khác repo của nhóm) | Tạo khi người dùng yêu cầu | Đẩy lên repo của nhóm |
| 2026-10-29 | Test chạy trên MySQL, database riêng `kairo_solo_test` (`phpunit.xml`, `RefreshDatabase`); `setup-mysql.ps1` tạo DB và cấp quyền | SQLite xử lý khác MySQL ở cột sinh `owner_flag` + khóa duy nhất, JSON, CHECK, khóa ngoại `set null` | Bật `pdo_sqlite`, giữ test SQLite |
| 2026-11-05 | Hàm thuần JS kiểm bằng file `*.check.mjs`, chạy trong `php artisan test` qua `JsChecksTest` (bỏ qua khi máy không có Node) | Lỗi giao diện thuần JS trước đây chỉ kiểm bằng tay | Thêm Vitest/Jest |
| 2026-11-06 | Dọn `.claude/`: worktree xong việc thì gỡ ngay; **giữ** skill `impeccable` vì hook trong `.claude/settings.json` gọi script của nó | Bản sao 470 MB làm grep đếm gấp ba; file trùng plugin gây nhầm | Xóa cả skill `impeccable` và hook |
| 2026-11-10 | Xem web dùng Playwright hoặc trình duyệt trong app, không dùng Claude in Chrome; thay đổi thấy được trên giao diện phải tự kiểm đạt mới báo người dùng; từ 2026-11-19 phiên chính tự mở trình duyệt (bỏ agent `kairo-browser`) | Agent tự kiểm trước; agent kiểm thử phụ từng chạy hết lượt giữa chừng và làm hỏng dữ liệu thử | Claude in Chrome; agent duyệt web riêng |
| 2026-11-25 | Agent phụ dùng agent ECC: `Explore`, `tdd-guide`, `build-error-resolver`, `planner`, `e2e-runner`, `php-reviewer` (sau mỗi lần viết code), `security-reviewer`, `silent-failure-hunter`; rà soát bằng `/code-review`, `/ponytail-review`, skill `impeccable` (ghi ở `AGENTS.md`). Thay quyết định 2026-11-09 (agent Kairo theo tầng model) | Theo chuẩn Everything Claude Code | Giữ `kairo-worker`, `kairo-scout` |
| 2026-11-26 | **E2E Playwright + CI**: `@playwright/test` 1.63.0 cố định (khớp chromium-1243 có sẵn, không tải trình duyệt); DB riêng `kairo_solo_e2e` (`global-setup` từ chối nếu tên DB không kết thúc `_e2e`); server `php -S -t public` + router `tests/e2e/server.php`, 1 worker; E2E chỉ giữ luồng chính, luật nghiệp vụ để PHPUnit. CI `.github/workflows/ci.yml`: PHPUnit + độ phủ pcov, build, E2E; chặn Pint, `composer audit` | PHPUnit đã kiểm luật; `artisan serve` không truyền `DB_DATABASE`; chạy chung DB với PHPUnit làm nhau đỏ | So sánh ảnh chụp (chập chờn); mutation testing (quá chậm với MySQL) |
| 2026-11-26 | **Larastan mức 5** trên `app/` (`parseModelCastsMethod: true`; lỗi cũ ở `phpstan-baseline.neon`, đã đọc hết, không có lỗi chạy thật), CI chặn lỗi mới. **axe 4.14.0** chạy trong smoke E2E; baseline `tests/e2e/a11y-baseline.json` đã rỗng: mọi lỗi axe WCAG A/AA trên các trang smoke làm CI đỏ. Bảng List là ARIA table hợp lệ (`role=table`, section là `rowgroup`) | Bắt lỗi kiểu và a11y tự động | Sửa hết baseline Larastan một lượt; bỏ `role=row` |

## Kỹ thuật dùng chung

| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-10-29 | Tầng dữ liệu: bảng nghiệp vụ trong migration gốc `2026_10_29_000000_create_kairo_tables.php` (bảng sau thêm bằng migration riêng); CHECK viết bằng `ALTER TABLE`; CHECK của BR02.06 ở CSDL dùng cận rộng `start_date <= DATE(due_at + 14 giờ)`, phép so đúng theo múi giờ ở ứng dụng; múi giờ mặc định tài khoản mới `Asia/Ho_Chi_Minh`; dữ liệu mặc định của tài khoản tạo trong `User::created`; morph map tên ngắn (`task`, `page`...) | `due_at` lưu UTC nên CSDL không biết ngày theo múi giờ người dùng; cận rộng không từ chối dữ liệu đúng mà vẫn chặn lỗi thô | Bỏ CHECK ngày; lưu `due_at` theo giờ địa phương |
| 2026-11-07 | Trang lỗi một component `x-error-page` trong khung `x-guest` (không cần session, CSDL), có trang 503 "Kairo is updating" cho lúc deploy; yêu cầu JSON nhận lỗi JSON (`ErrorPagesTest`) | Trang lỗi 500 không được phụ thuộc thứ có thể đang hỏng; `deploy.sh` chạy `php artisan down` | Dùng `x-app-shell` |
| 2026-11-17 | Xóa hẳn mockup tĩnh (`/mockup`, `MockupController`, `MockData`); partial trang thật ở `resources/views/shared/`, `planner/partials/grid`, `projects/evidence` | Mockup là bề mặt công khai thừa trên bản online; giữ hai bản phải sửa song song | Giữ mockup |
| 2026-11-18 | Thư phát sinh trong request đi qua hàng đợi `database`, **sau khi commit** (`ShouldQueueAfterCommit`, `Mail::queue()` với `$afterCommit`); worker `kairo-queue.service` (`--tries=3 --backoff=60 --max-time=3600`), `deploy.sh` chạy `queue:restart`; thư của cron `notifications:send` và thư thử vẫn `send()`. Ngoại lệ: email cấp tài khoản gửi thẳng (mật khẩu không nằm trong `jobs`) | Không gọi SMTP nối tiếp trong request; thư không gửi khi rollback; thư thử cần báo lỗi ngay | Gửi đồng bộ; Redis; `after_commit` ở cấu hình kết nối |

## Triển khai

| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-11-09 | Bản online trên **Microsoft Azure for Students** (VM Ubuntu 24.04, PHP 8.4, MySQL 8.0, Nginx, HTTPS Let's Encrypt), tên miền `kairo-mail.tech`; deploy bằng `deploy/deploy.sh` (`git pull` trên máy chủ); **Mailgun cho cả gửi và nhận** thư; bản online **không seed**, quản trị nâng bằng tinker; sao lưu CSDL mỗi đêm giữ 7 bản. Chi tiết `docs/trien-khai.md`. Thay quyết định 2026-11-07 (VPS chờ team, rồi tạm hoãn) | $100 credit không cần thẻ quốc tế; 4GB RAM build Vite mượt; toàn quyền cron, PHP extension; một dịch vụ mail cho hai chiều | Oracle Cloud (lỗi xác thực thẻ), DigitalOcean (hết gói Student), cPanel (hạn chế Node, Nginx, cron), Vercel + Supabase (không có ổ đĩa, cron; PostgreSQL), Gmail SMTP |

## Giao diện chung

| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-10-27 | Giao diện tiếng Anh | Giữ như PRODUCT.md của nhóm | Tiếng Việt |
| 2026-12-02 | **Giờ 24 giờ, ô ngày giờ của Kairo**: mọi giờ hiện kiểu 18:00; ô chọn ngày là bộ chọn ngày của Kairo (`x-date-field`), ô chọn giờ là danh sách 24 giờ | Ô của trình duyệt hiện SA/CH, dd/mm/yyyy và lịch tiếng Việt trong khi web tiếng Anh; Planner hiện 6:00 PM còn lưới hiện 18:00 | AM/PM như Asana; giữ ô của trình duyệt |
| 2026-10-28 | Chuyển động tối thiểu (panel, toast, skeleton); `impeccable` polish là tùy chọn | Mức hiện tại đã ưng; thời gian gấp | Bước "Hiệu ứng" riêng |
| 2026-11-11 | Now bar ở mọi view (kể cả Inbox, Projects, Settings); bấm Now bar mở panel chi tiết việc tại trang đang đứng, không nhảy sang Schedule | Người dùng muốn làm Now bar trước | Nhảy sang Schedule |
| 2026-11-30 | **Kích thước gọn như Asana** (bảng đo ở `docs/plans/2026-11-30-gop-y-theo-asana.md` bước 6): nút và thanh công cụ 28px chữ 12, hàng List, Timesheets 36px (tên 13, ô 12), mục thanh bên 32px liền nhau, đầu trang 80px; giữ font Atkinson vì bề rộng gần bằng Segoe UI của Asana | Góp ý 3.6 của người dùng | Thu nhỏ cả `html` (chữ dưới 12px khó đọc); đổi font; tab nền xanh không icon |
| 2026-11-30 | Now bar thành thẻ dưới góc phải như Asana (`shared/dock`: Draft message, thẻ việc đang tới giờ, Next 15 phút trước, đồng hồ); bấm thẻ mở việc toàn trang | Thanh trên chật; Asana gom các thẻ đang chạy một chỗ | Giữ thanh trên |
| 2026-11-17 | **Khung ứng dụng như Asana**: bố cục giống Asana, màu Kairo. Invite chỉ ở Create và Share; nút ? mở thẳng Keyboard shortcuts; màu avatar tự động theo tên; menu ⌄ My tasks (email, Sync/Export) và dự án (Project settings, Set color, Copy link, Save as template, Import CSV, Export or sync, Archive, Delete); ☆ và Set status (chỉ nhãn); Settings là hộp nổi; menu avatar có Set out of office, Admin console. Export trong Options giữ "this view" (Asana không có) | Người dùng gửi ảnh Asana và chọn từng mục | Hộp Help đầy đủ; collaborator (làm 2026-12-01, BR02.04); Manage permissions, Duplicate, Portfolio, JSON, Sync `.ics` dự án; ảnh đại diện; lịch Do not disturb riêng |
| 2026-11-26 | **Light mode**: Settings › Display dòng Theme Light / Dark / System, **mặc định System**; lưu trên trình duyệt (`localStorage` khóa `kairo.theme`); trang khách cũng theo hệ điều hành. Bảng màu sáng ghi đè biến dưới `[data-theme='light']`; ok/warn/danger L 0.5 cho đủ tương phản 4.5:1; bóng đổ `--shade`; trang in giữ màu giấy; smoke E2E chạy cả hai theme | System hợp nhất cho người mới | Lưu theo tài khoản (`users.theme`); nút đổi nhanh ở menu tài khoản; mặc định Dark |
| 2026-12-02 | **Việc xong màu xanh lá như Asana**: nút Completed của panel việc nền xanh nhạt, chữ và viền xanh (`.btn-done`, không còn nút xanh dương); vòng check của việc đã xong tô đặc xanh, dấu check màu nền (`task-check`, symbol `check-done`). Milestone xong giữ hình thoi | Người dùng muốn giống Asana: xanh lá đọc là "đã xong", xanh dương đọc là nút bấm chính | Nút Completed xanh dương (`btn-primary`) |
| 2026-12-01 | **Dark xám trung tính như Notion**: nền xám không ám xanh, thanh bên sáng hơn nền, giữ màu nhấn xanh; thanh chọn nhiều có viền mờ; Light không đổi màu nền | Người dùng không ưng Dark ám xanh; xem ảnh ba phương án rồi chọn A | B kiểu Claude (xám nâu, nhấn cam); C xám pha ấm |
| 2026-11-27 | **Responsive mobile** dưới 768px: thanh bên thành menu ☰, panel việc và panel Today phủ màn hình, nút Open details trên màn cảm ứng; Timeline, Planner, Board, Calendar, Admin chỉ cần không vỡ. Thay các quyết định 2026-10-28, 2026-11-07, 2026-11-11 hoãn mobile | Đề bài yêu cầu dùng được trên mobile | Responsive đầy đủ mọi màn |

## Báo cáo đồ án (đóng băng từ 2026-11-25)

Chỉ cần khi người dùng nhắc tới báo cáo trong `docs/notes/reports/`.

| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-10-27 | File Word là bản làm việc thật; mỗi phần trong Word một file `.md` tiền tố số; chú thích bảng, hình trong `.md` đánh số theo thứ tự xuất hiện | Tên file thể hiện thứ tự; Word tự đánh số | File mapping; ép theo số của danh mục mẫu |
| 2026-10-27 | Sơ đồ theo nhu cầu từng UC (đặc tả trước, rồi mới chọn Activity, Sequence, cả hai hoặc không vẽ); Activity vẽ trên Lucid trong file Kairo riêng; Sequence viết PlantUML, xuất bằng `tools/plantuml.jar` (không commit); vẽ một sơ đồ mẫu, duyệt rồi mới vẽ hàng loạt; sơ đồ ngoài luồng chính ở Phụ lục E | CRUD đơn giản thì đặc tả đã đủ; không gửi nội dung ra ngoài | Vẽ cả hai cho mọi UC; thêm trang vào file IS201 |
| 2026-10-28 | Bỏ hẳn sơ đồ activity, sequence luồng chính khỏi chương 2; activity không cần đối chiếu nữa, đặc tả UC là nguồn gốc; Hình 2.1 vẽ bằng `use_case_uml.py` của nhóm | Người dùng chốt; sơ đồ chỉ minh họa | Giữ bước đưa activity vào báo cáo |
| 2026-11-07 | Báo cáo `.md` mô tả thứ code không có thì sửa tài liệu theo code | Sửa tài liệu rẻ hơn thêm tính năng ít giá trị trước mốc báo cáo | Bổ sung code cho khớp tài liệu |
| 2026-11-19 | Luồng nghiệp vụ chính: nguồn ngoài (lịch `.ics` loại Task, email chuyển tiếp, việc được giao, Import CSV) → My tasks → kế hoạch ngày (Planner) → khung giờ (Schedule) → thực hiện (lỡ thì xếp lại) → hoàn thành; Hình 2.5 vẽ trạng thái `todo`/`done` kèm mốc kế hoạch; sơ đồ tuần tự đánh số Hình E.1–E.10 ở Phụ lục E; ERD xuất bằng `assets/chapter_02/erd_png.py` (dbml → PlantUML) | Trạng thái chỉ còn `todo`/`done` nên tính nhiều bước nằm ở mốc kế hoạch; `erd.dbml` là nguồn duy nhất | Gộp US05 và đánh số lại; xuất ERD tay trên dbdiagram.io |
| 2026-11-19 | Điền Word từ `.md`: giữ bìa, đề cương, lời cảm ơn, phân công, từ viết tắt của mẫu; thân lấy từ `.md`, dùng style và chú thích tự đánh số của mẫu; chỉ sửa Word, `.md` giữ nguyên; Word có 43 bảng đặc tả UC (7 dòng như mẫu); mục 2.4 để sau; sửa tiếp trực tiếp trong Word | Người dùng chọn từng điểm | Theo khung mẫu; sửa cả `.md` |
