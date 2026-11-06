# Kế hoạch tổng thể — Kairo bản tự phát triển

Cập nhật: 2026-11-05 (bản 4; chỉ sửa trạng thái) · Trạng thái: **giai đoạn 1–4 xong (code và rà soát cuối); tiếp theo giai đoạn 5 (triển khai), xem `docs/progress.md`**

Thay đổi bản 4 (2026-10-28): bỏ bước "Hiệu ứng" khỏi giai đoạn 3 (chuyển động tối thiểu làm cùng mockup); bước 2e, 2f vẽ **một sơ đồ mẫu cho bạn duyệt trước** rồi mới vẽ tiếp.

Thay đổi bản 3: giai đoạn 1 tách đôi (**1a dựng `docs/` → 1b chép code**); phần sản phẩm đã chốt (xem `docs/decision.md`).

Thay đổi so với bản 1: chèn giai đoạn **chốt sản phẩm** trước thiết kế; **thiết kế gồm cả audit trail** và phải xong mới được code; báo cáo viết `.md` dần theo từng giai đoạn, Word làm cuối; thêm mục **dùng subagent / session**. Chi tiết phần sản phẩm ở [ra-soat-san-pham.md](ra-soat-san-pham.md).

## 0. Hiện trạng dự án nhóm (đã khảo sát, chỉ đọc)

- Dự án nhóm hiện là **mockup + khung rỗng**: `/mockup` (Blade tĩnh, dữ liệu giả `MockData`), đăng nhập Breeze, route và class rỗng cho 10 module. Chỉ có model `User` và 3 migration mặc định.
- => "Sao chép y nguyên để dùng y hệt" = chép mockup + đăng nhập chạy được. Phần dùng được thật là việc phải code.
- Audit log đã có trong thiết kế (FR35, UC35, bảng `audit_logs`, mockup `audit.blade.php`); mình mở rộng thêm khôi phục và báo cáo đóng góp.
- Mốc merge của nhóm: 06/11, 13/11, 20/11, chốt 23/11.

## 1. Thứ tự

| # | Giai đoạn | Điều kiện để qua giai đoạn sau |
|---|-----------|------------------|
| 1a | Dựng hoàn chỉnh thư mục `docs/` (reports, assets, mapping, sửa skill) | Cấu trúc `docs/` xong, `CLAUDE.md` trỏ đúng chỗ |
| 1b | Sao chép code, chạy độc lập | `/mockup` giống bản nhóm, bản nhóm vẫn chạy song song |
| 2 | **Chốt sản phẩm**: người dùng, định vị, phạm vi | Bạn duyệt [ra-soat-san-pham.md](ra-soat-san-pham.md); `PRODUCT.md`, chương 1 cập nhật |
| 3 | **Thiết kế hoàn chỉnh**: dữ liệu, sơ đồ, màn hình (kể cả audit trail, mobile) | Bạn duyệt từng màn; chương 2 cập nhật. **Chưa duyệt xong thì chưa code** |
| 4 | Code: dữ liệu → audit trail → module lõi → phần còn lại | Test pass, luồng chính chạy từ đầu đến cuối |
| 5 | Triển khai online + cho người dùng thật dùng thử | Có ít nhất nhóm mình + 2 nhóm khác dùng |
| 6 | Tính năng AI (chốt ý tưởng sau) | — |
| 7 | Báo cáo: hoàn thiện `.md` → dựng Word cuối cùng | Word theo khung mẫu |

Báo cáo `.md` không đợi tới giai đoạn 7: **mỗi giai đoạn xong thì cập nhật chương tương ứng** (2 → chương 1, 3 → chương 2, 4 → chương 3–4, 5 → chương 6). Giai đoạn 7 chỉ còn rà soát và dựng Word.

---

## Giai đoạn 1a — Dựng hoàn chỉnh thư mục `docs/`

**Đã xong 2026-10-27.** Cấu trúc thực tế:

```
docs/
  progress.md, decision.md      bộ nhớ của phiên
  project_requrement.md         đề bài (tham chiếu)
  notes/                        ghi chú theo chủ đề
  reports/
    IS207R11_LucVuong_Kairo.docx   file Word báo cáo, bản làm việc thật (điền thẳng vào đây)
    00_bia.md … 06_tu_viet_tat.md  phần đầu: bìa, đề cương, lời cảm ơn, nhận xét GV, phân công, abstract, từ viết tắt
    07_chuong_1 … 12_chuong_6      sáu chương, đề mục và chú thích hình/bảng khớp Word
    13_tai_lieu_tham_khao.md, 14_phu_luc.md
    assets/                     chỉ giữ ảnh và sơ đồ đang được .md dùng (+ file nguồn: .dbml, .mmd, .puml, .py)
  archived/                     tài liệu không dùng nữa nhưng giữ để tra lại: ảnh, ghi chú khảo sát, mẫu sơ đồ của nhóm
```

- Mỗi phần trong Word là một file `.md`, tiền tố số theo thứ tự → không cần file mapping. Mục lục, danh mục hình, danh mục bảng do Word tự sinh nên không có `.md`.
- Sơ đồ activity và sequence vẽ lại ở giai đoạn 3 bước 2e, 2f (xong 2026-10-28).
- Skill `second-brain-setup` đã sửa theo cấu trúc này, đóng gói chờ bạn tải lên claude.ai.

## Giai đoạn 1b — Sao chép code, chạy độc lập

**Chép gì:** toàn bộ `task-management-website`, **trừ** `.git/`, `vendor/`, `node_modules/`, `.env`, `docs/` (đã làm ở 1a), `.playwright-mcp/`, `.phpunit.result.cache`, `public/build`, `public/hot`, log trong `storage/`. Giữ `.claude/skills/` (impeccable, design-taste-frontend) và `.impeccable/` cho giai đoạn 3.

**Cách ly với bản nhóm:**

| Rủi ro | Cách chặn |
|--------|-----------|
| Dùng chung CSDL | `.env` riêng; MySQL database `kairo_solo` (đã chốt; MySQL 8.4 có sẵn trên máy) |
| Đụng cổng | Bản này chạy `8001`, Vite `5174` |
| Cookie đăng nhập lẫn nhau (cùng `localhost` thì dùng chung cookie dù khác cổng) | `SESSION_COOKIE=kairo_solo_session` |
| Lỡ push lên repo nhóm | `git init` repo riêng; nếu cần kéo code nhóm thì remote `upstream` chỉ fetch: `git remote set-url --push upstream DISABLED` |
| Sửa nhầm bên nhóm | Bên nhóm chỉ đọc, mọi lệnh dùng đường dẫn tuyệt đối trong thư mục này |

**Các bước:** chép file (không chép `docs/` vì đã xử lý ở 1a) → `git init` → `composer install` → `npm install` → `.env` từ `.env.example` (chỉnh như bảng trên) → `php artisan key:generate` → `migrate --seed` → `npm run build` → chạy test → mở `/mockup`, so với bản nhóm.

**Xong khi:** mọi màn `/mockup/*` giống bản nhóm, đăng ký/đăng nhập chạy, test pass, chạy song song với bản nhóm không đụng nhau.

## Giai đoạn 2 — Chốt sản phẩm

Nội dung đầy đủ ở [ra-soat-san-pham.md](ra-soat-san-pham.md). Việc cần làm:

1. ~~Bạn trả lời 7 câu hỏi cuối file rà soát~~ — **đã xong** (tiếng Anh, 3 trạng thái, Moodle xuất được `.ics`, không phỏng vấn).
2. Mình cập nhật `PRODUCT.md`, `README.md` (sửa mâu thuẫn trạng thái), chương 1 (định vị, phạm vi, persona) và ghi các quyết định vào `decision.md`.

## Giai đoạn 3 — Thiết kế hoàn chỉnh (gồm audit trail)

Làm theo thứ tự, mỗi bước bạn duyệt rồi mới sang bước sau:

1. **Dữ liệu:** cập nhật ERD (`erd.dbml`; `erd.mmd` đã bỏ 2026-10-28) và mục 2.2 chương 2: thêm `audit_logs` đầy đủ cột, `project_invitations`, xóa mềm cho `attachments`, `calendar_sources`.
2. **Yêu cầu, đặc tả và sơ đồ** (duyệt 2026-10-27):
   - **2a.** Cập nhật US/UC/FR/BR chương 2 theo phạm vi mới; thêm UC/US/FR/BR cho audit trail (hoàn tác, Lịch sử, Hoạt động, Thùng rác, Đóng góp), Import/Export CSV, mẫu dự án, link mời, hướng dẫn lần đầu.
   - **2b.** Đặc tả từng UC vào `notes/dac-ta-use-case.md` (mã, tên, tác nhân, mô tả, tiền điều kiện, luồng chính, luồng thay thế/ngoại lệ, hậu điều kiện, BR, FR, màn hình, loại sơ đồ).
   - **2c.** Bảng UC → Activity / Sequence / Cả hai / Không, kèm lý do; bạn duyệt. Tiêu chí: Activity khi UC có quy trình nghiệp vụ (rẽ nhánh theo BR, vòng lặp, chuyển giao giữa người và hệ thống); Sequence khi điểm chính là thứ tự gọi giữa các lớp hoặc dịch vụ ngoài (quyền ở server, giao dịch, chống trùng, chữ ký, token); cả hai khi UC vừa nhiều quy tắc vừa nhiều bước kỹ thuật; không vẽ với CRUD đơn giản hoặc chỉ xem.
   - **2e.** ~~Activity~~ — **xong 2026-10-28**: 17 sơ đồ trên Lucid ("IS207 Kairo – Sơ đồ"). Không cần cho các bước sau; đưa vào báo cáo là việc của bạn (hoặc nhờ sau), không nằm trong kế hoạch.
   - **2f.** Sequence PlantUML — **xong, đã duyệt 2026-10-28**: 11 `.puml` + PNG trong `assets/chapter_02/sequence/` (mẫu ở `docs/archived/diagram_templates/sequence`).
   - **2g.** Ghi đường dẫn đặc tả và sơ đồ vào **Phụ lục E** (`14_phu_luc.md`, chưa đưa vào Word); vẽ lại Hình 2.1 — **xong 2026-10-28**. Bỏ hẳn Hình 2.5, 2.7 (sơ đồ ghép luồng chính) và ảnh ERD `erd.png`.
3. **Màn hình (mockup):**
   - Bỏ chế độ Tháng của Schedule; bỏ các nút con thừa của View, gọn phần cài đặt thông báo (mục 4.3 rà soát); thêm cảnh báo "đang sửa" cho Page; sửa việc "Chờ nhận" trên bảng dự án, hộp mời có link mời, hướng dẫn lần đầu 3 bước; thêm màn Import CSV (xem trước, ghép cột, báo lỗi), nút Export CSV, chọn mẫu khi tạo dự án (mục 4.5 rà soát).
   - Thêm màn audit trail: toast hoàn tác, tab Lịch sử trong panel việc, Hoạt động của dự án, Thùng rác, Đóng góp trong Dashboard dự án, chỉnh nhật ký admin.
   - Desktop là chính, chăm chút 3 màn: Hôm nay, Inbox, chi tiết việc. Mobile chưa cần hoàn chỉnh, chỉ cần bố cục không chặn đường làm sau (kéo thả thay được bằng nút/form) — đổi 2026-10-28.
   - Trạng thái rỗng / đang tải / lỗi cho từng màn mới.
   - Chuyển động tối thiểu cho thành phần mới (mở/đóng panel, toast hoàn tác, skeleton): `x-transition` của Alpine, không thêm thư viện, tôn trọng `prefers-reduced-motion`, 150–300ms.
4. **Rà soát cuối thiết kế:** kiểm tra khả năng truy cập (tương phản, bàn phím, nhãn form), nhất quán giữa các màn. Chạy subagent `kairo-design-reviewer` (sau code dùng `kairo-code-reviewer`).

~~Bước "Hiệu ứng" riêng~~ — **đã bỏ 2026-10-28** (xem `decision.md`). Nếu cuối giai đoạn 4 còn thời gian thì chạy `impeccable` (`animate`, `polish`) một lượt; tùy chọn, không phải điều kiện qua giai đoạn.

**Xong khi:** mọi màn trong phạm vi đã duyệt, chương 2 khớp với mockup.

## Giai đoạn 4 — Code

**Tiến độ (2026-10-31):** xong cả 4 bước, lượt ponytail cuối và rà soát `kairo-code-reviewer` (đã sửa lỗi Nghiêm trọng, Cao); lỗi Thấp còn lại ở Tồn đọng của `progress.md`. **Trước đó (2026-10-29):** xong bước 1, 2 và một phần bước 3 (tài khoản, việc + Inbox, My tasks, section/field, dự án, thành viên/lời mời); còn bình luận, Messages, Activity/Trash UI, rồi nguồn lịch → Schedule → xuất `.ics` và bước 4. Chi tiết ở `docs/progress.md`; cách code ở [kien-truc-code.md](kien-truc-code.md) (My tasks, dự án dùng lại thẳng view mockup thay vì chép).

Chuyển mockup sang trang thật theo hướng dẫn README nhóm (`<x-shell>` → `<x-app-shell>`, thay `MockData` bằng dữ liệu thật). Thứ tự:

1. **Tầng dữ liệu:** migration, model, quan hệ, seeder (4 tài khoản demo admin/owner/editor/viewer, dự án, việc đủ trạng thái, khối giờ, nguồn lịch mẫu).
2. **Audit trail:** trait `Auditable`, bảng `audit_logs`, hoàn tác, Lịch sử, Thùng rác, khôi phục giá trị. Làm **trước** module vì gắn vào mọi model.
3. **Module lõi theo luồng chính:** tài khoản → việc + Inbox → My tasks → dự án + thành viên + bình luận → nguồn lịch `.ics` → Schedule + khối giờ → xuất `.ics`.
4. **Phần còn lại:** Documents + Page, Timeline, Dashboard + Đóng góp, thông báo (nhắc hạn + email buổi sáng), Import/Export CSV, Mẫu dự án, Email-to-Task, admin, responsive.

Mỗi module: Policy ở server + Form Request + test (hợp lệ / không hợp lệ / không đủ quyền / biên); xong thì chụp màn hình vào `docs/reports/assets/` và ghi vào chương 3. Xong giai đoạn 4 thì chạy subagent `kairo-code-reviewer`.

## Giai đoạn 5 — Triển khai và người dùng thật

- Chọn hosting (VPS nhỏ hoặc hosting PHP), tên miền, HTTPS, cron cho đồng bộ `.ics` và email sáng.
- Dùng thật trong nhóm mình, mời thêm 2–3 nhóm. Theo dõi chỉ số kích hoạt và quay lại (tính từ `audit_logs`).
- Ghi lỗi phát hiện được vào chương 4, phản hồi người dùng vào chương 6.

## Giai đoạn 6 — Tính năng AI (chưa chốt)

Phương án đã nêu ở bản 1 (giữ để bàn sau): A. email → bản nháp việc; B. thêm nhanh bằng câu tự nhiên; C. gợi ý xếp lịch; D. chia nhỏ việc; E. tóm tắt hoạt động dự án. Nguyên tắc: AI chỉ đề xuất, người dùng xác nhận; gọi API từ PHP; không có khóa API thì tự tắt. Chốt sau giai đoạn 4, khi đã biết người dùng thật cần gì.

## Giai đoạn 7 — Báo cáo

1. Rà soát các file `.md` đã viết dần, điền phần còn thiếu (đánh dấu `[...]`, `[CHÈN HÌNH TẠI ĐÂY]`).
2. Ảnh và sơ đồ lấy từ `docs/reports/assets/`.
3. Điền nội dung từ `.md` vào chính file Word `docs/reports/IS207R11_LucVuong_Kairo.docx` (skill `docx`), giữ định dạng sẵn có — việc **cuối cùng**.

---

## 2. Dùng subagent và session thế nào cho hợp lý

### Hai công cụ, khác nhau ở đâu

| | **Subagent** | **Session riêng** |
|---|---|---|
| Là gì | Một trợ lý phụ mình gọi trong phiên này, chạy nền, làm xong trả kết quả về cho mình | Một phiên Claude độc lập, hiện ở thanh bên, bạn mở xem/nhắn/dừng được |
| Code ở đâu | Cùng thư mục, hoặc bản sao riêng (worktree) | Thường ở worktree + nhánh git riêng, xong thì merge |
| Hợp với | Việc đọc/tìm rộng, rà soát, kiểm thử, viết nháp song song — kết quả **cần gom về** để mình dùng tiếp | Một phần việc **đứng riêng được** và dài (một module), có nhánh riêng, bạn muốn theo dõi riêng |
| Chi phí | Mỗi subagent bắt đầu từ đầu, phải đọc lại ngữ cảnh → chỉ đáng khi việc đủ lớn | Như một phiên mới |

### Khi nào **không** dùng

- Việc tuần tự, bước sau cần kết quả bước trước (tầng dữ liệu, trait audit).
- Việc nhỏ, vài lệnh là xong.
- Việc cần bạn quyết (thiết kế, phạm vi, hiệu ứng cần bạn duyệt).
- Sửa **file dùng chung**: model, migration, `routes/web.php`, `app-shell.blade.php`, `app.css`, `kairo.js`, `vite.config.js`. Giống quy tắc của nhóm: chỉ phiên chính sửa các file này, làm xong trước khi chia việc song song.

### Áp dụng theo giai đoạn

| Giai đoạn | Giao cho | Kiểu | Phiên chính làm |
|---|---|---|---|
| 1b | So sánh từng màn `/mockup` bản sao với bản nhóm bằng trình duyệt, báo màn nào lệch | Subagent | Chép, cài đặt, cấu hình |
| 2 | Tìm hiểu Moodle/LMS xuất `.ics` thế nào; khảo sát app quản lý đồ án nhóm cho sinh viên đang có | Subagent (nghiên cứu web) | Tổng hợp, cập nhật tài liệu |
| 3 | Rà soát thiết kế độc lập: truy cập, nhất quán, đúng phạm vi (`impeccable-finish-reviewer`) | Subagent | Thiết kế (cần bạn duyệt) |
| 4 | Sau khi xong dữ liệu + audit + việc/Inbox: chia **song song** các module không đụng file nhau: (A) nguồn lịch `.ics` + xuất `.ics`, (B) dự án + thành viên + bình luận, (C) admin | **Session riêng**, mỗi cái một worktree/nhánh | Schedule (phụ thuộc nhiều module), merge các nhánh, test tích hợp |
| 4 | Sau mỗi module: viết thêm test biên theo BR/US; rà soát lỗi (`/code-review`), rà soát thừa (`ponytail-review`), rà soát bảo mật | Subagent | Sửa theo kết quả rà soát |
| 5 | Kiểm thử luồng chính trên bản online bằng trình duyệt, chụp ảnh minh chứng | Subagent | Triển khai |
| 7 | Viết nháp song song chương 3, 4, 5, 6 (mỗi chương một subagent đọc code + tài liệu) | Subagent | Rà soát cho thống nhất giọng văn, dựng Word |

### Cách bạn ra lệnh

- Nói thẳng: *"dùng subagent rà soát module tasks"*, *"mở session riêng làm module calendars"*.
- Hoặc để mình đề xuất: tới bước có thể chạy song song, mình sẽ hiện thẻ đề xuất session, bạn bấm là chạy.
- Điều kiện cần: thư mục phải là **git repo** (làm ở giai đoạn 1) để session có nhánh/worktree riêng.

---

## Câu hỏi cần bạn chốt

**Kỹ thuật (từ bản 1):**
1. CSDL: SQLite khi phát triển, kiểm tra lại trên MySQL trước khi nộp — đồng ý?
2. Tạo repo GitHub riêng (private) cho bản này, hay chỉ git local?
3. Chép `docs/giao-viec/` sang không? (mặc định: không)

**Sản phẩm:** đã chốt hết 7 câu (xem `docs/decision.md`).

## Theo dõi

Tiến độ ở `docs/progress.md`; quyết định đã chốt ở `docs/decision.md`.
