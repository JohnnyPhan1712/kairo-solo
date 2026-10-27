# Quyết định đã chốt

Mỗi dòng là một quyết định. Chỉ thêm khi đã chốt, không ghi ý định chưa chắc. Quyết định bị thay thế thì giữ lại và ghi "Thay bởi" ở cột cuối.

| Ngày | Quyết định | Lý do | Phương án đã loại | Ghi chú |
|------|------------|-------|-------------------|---------|
| 2026-10-27 | Làm đủ phạm vi thiết kế của nhóm, chỉ cắt cái thật sự không cần hoặc chưa hay | Mục tiêu là sản phẩm có người dùng thật; giả định 4 tuần làm kịp | Rút gọn mạnh thành MVP (bỏ Documents, Timeline, Messages...) | `notes/ra-soat-san-pham.md` |
| 2026-10-27 | Giữ tab Messages của dự án | Trên Zalo tin chủ đề bị trôi giữa chat đùa; Messages giữ chủ đề riêng, trả lời bên dưới, truy vết được nhờ audit trail | Bỏ Messages, dùng Zalo + ghim Page | Người dùng góp ý |
| 2026-10-27 | Giữ kéo chấm nối phụ thuộc trên Timeline, ô Blocked by trong panel làm cách thay thế | Kéo nối là cách người dùng thật dùng; đề bài cần cách thay thế cho kéo thả | Chỉ thêm phụ thuộc trong panel | |
| 2026-10-27 | Page không sửa đồng thời theo thời gian thực; chỉ cảnh báo "X đang sửa" + khôi phục bằng audit trail | Realtime khó và không cần | Sửa đồng thời kiểu Google Docs | |
| 2026-10-27 | Việc được giao vẫn hiện trên bảng dự án với nhãn "Chờ nhận" (sửa BR03) | Tránh việc "biến mất" với trưởng nhóm, việc treo không ai thấy | Ẩn việc tới khi người nhận xác nhận | |
| 2026-10-27 | Mời thành viên bằng email bất kỳ hoặc link mời (bảng `project_invitations`) | Bạn cùng nhóm chưa có tài khoản vẫn vào được; đường lan truyền chính | Chỉ mời tài khoản đã có | |
| 2026-10-27 | Thêm hướng dẫn lần đầu 3 bước: giờ làm việc → link `.ics` → xếp việc đầu tiên | Người mới không thấy app trống, kích hoạt nhanh | Không có hướng dẫn | |
| 2026-10-27 | Bỏ chế độ Tháng của Schedule | Trùng mục đích với tab Calendar (tháng) | Giữ Ngày/Tuần/Tháng | |
| 2026-10-27 | View: bỏ Make a copy, Save as a new tab, đổi icon tab; giữ Save view, Revert | Nhóm nhỏ không quản lý nhiều phiên bản view; Revert cần để bỏ thay đổi tạm | Giữ đủ menu view | |
| 2026-10-27 | Thông báo: giữ 4 mốc nhắc + chỉ gửi trong giờ làm việc; email buổi sáng "Hôm nay của bạn"; @mention/trả lời gom tối đa 2 giờ một lần; bỏ Pause và ô chọn nhịp | Ít cài đặt mà vẫn đủ báo, khớp câu hỏi "hôm nay có gì" | Digest chọn nhịp 1/2/4 giờ/ngày + Pause | |
| 2026-10-27 | Giao diện tiếng Anh | Giữ như PRODUCT.md của nhóm | Tiếng Việt | |
| 2026-10-27 | Trạng thái việc theo chương 2: `inbox`, `todo`, `done` + section | Chương 2 chi tiết và mới hơn; sửa README, PRODUCT.md cho khớp | 5 trạng thái `todo → in_progress → review → done` | |
| 2026-10-27 | Nguồn `.ics` từ Moodle là cửa vào chính của người dùng | Đã kiểm tra: Moodle của trường xuất được link `.ics` | — | |
| 2026-10-27 | Không phỏng vấn người dùng trước khi chốt thiết kế | Người dùng quyết định | Phỏng vấn 5–10 bạn | Kiểm chứng bằng dùng thật ở giai đoạn 5 |
| 2026-10-27 | Giai đoạn 1 tách đôi: dựng xong `docs/` trước, rồi mới chép code | Tài liệu là nền để đối chiếu khi chép và thiết kế | Chép code và docs cùng lúc | |
| 2026-10-27 | Thêm Import CSV (có xem trước, hoàn tác cả lô), Export CSV (theo bộ lọc, có bảng Đóng góp), Mẫu dự án "Đồ án môn học" | Giúp chuyển từ Google Sheet sang nhanh, dữ liệu lấy ra được, người mới có khung sẵn | Việc lặp lại, import Trello/Asana, tự tạo mẫu | `notes/ra-soat-san-pham.md` mục 4.5 |
| 2026-10-27 | Dùng MySQL ngay từ đầu (database `kairo_solo`) | Đúng CSDL đích của đề bài và bản online; tránh lệch hành vi SQLite/MySQL (JSON, CHECK, chỉ mục) | SQLite khi phát triển | |
| 2026-10-27 | Chỉ git local trước, chưa tạo repo GitHub | Người dùng chọn phương án mặc định | Tạo repo GitHub private ngay | Tạo repo khi người dùng yêu cầu |
| 2026-10-27 | Không chép `docs/giao-viec/` của nhóm | Là phân công nội bộ của nhóm, không dùng cho bản này | Chép sang | |
| 2026-10-27 | Thiết kế (gồm audit trail) phải duyệt xong mới code; báo cáo viết `.md` dần, Word làm cuối | Tránh làm lại khi đã code | Code song song với thiết kế | `notes/ke-hoach-tong-the.md` |
| 2026-10-27 | `docs/reports/`: file Word là bản làm việc thật (sửa thẳng vào), mỗi phần trong Word một file `.md` tiền tố số; không dùng `_mapping.md`, `template/` | Tên file đã thể hiện thứ tự, mapping thừa | Word làm khung tham khảo + file mapping | Người dùng góp ý |
| 2026-10-27 | Đề bài để ở `docs/project_requrement.md` (ngoài `reports/`) | Không phải một phần của Word | Để trong `reports/` | Người dùng tự chuyển |
| 2026-10-27 | Bỏ sơ đồ activity và sequence của nhóm (Hình 2.5, 2.7) | Vẽ sai yêu cầu; người dùng sẽ hướng dẫn vẽ lại | Giữ sơ đồ cũ | |
| 2026-10-27 | Chú thích bảng/hình trong `.md` đánh số theo thứ tự xuất hiện | Word tự đánh số; bảng bổ sung (ngoài khung) làm lệch số so với danh mục mẫu | Ép theo số của danh mục mẫu | Hình khớp đúng danh mục Word |
| 2026-10-27 | Chạy test bằng `php -d extension=pdo_sqlite vendor/bin/phpunit` | Test dùng SQLite trong bộ nhớ nhưng `C:\php\php.ini` chưa bật `pdo_sqlite`; không sửa php.ini chung của máy khi chưa hỏi | Sửa php.ini; đổi test sang MySQL | |
| 2026-10-27 | CSDL: bổ sung `audit_logs` (project_id, old/new_values, batch_id, ip, user_agent, user_id rỗng được), bảng `project_invitations`, xóa mềm `attachments`/`calendar_sources`, cột thông báo mới ở `users`, bỏ `views.icon`; việc "Chờ nhận" gán section ngay khi tạo | Khớp các quyết định audit trail, link mời, thông báo, làm gọn View | Giữ ERD cũ | `notes/ra-soat-csdl.md` |
| 2026-10-27 | Chủ dự án chỉ lưu ở `project_members.role = owner`, bỏ `projects.owner_id`; cột sinh `owner_flag` + khóa duy nhất chặn hai chủ | Một nguồn sự thật; CSDL tự giữ BR12 (tối đa một chủ) | Lưu cả hai nơi | `notes/ra-soat-csdl.md` |
| 2026-10-27 | `project_members`, `working_hours` dùng `id` làm khóa chính + khóa duy nhất cặp cột; `task_dependencies` giữ khóa kép | Eloquent không hỗ trợ model khóa chính kép | Khóa chính kép | `notes/ra-soat-csdl.md` |
| 2026-10-27 | Đổi người phụ trách: xóa khối giờ chưa bắt đầu của người cũ, giữ khối đã qua | Thiết kế cũ bỏ ngỏ | Giữ nguyên khối của người cũ | `notes/ra-soat-csdl.md` |
| 2026-10-27 | Đổi `tasks.start_at` (DATE) thành `start_date`; ghi rõ khóa ngoại: assignee, task_id của email/sự kiện, user_id của audit → set null | Tránh nhầm kiểu; tránh xóa dây chuyền | — | `notes/ra-soat-csdl.md` |
| 2026-10-27 | Thêm `messages.last_activity_at`, morph map cho `attachments`, lọc section đọc thẳng JSON (thêm chỉ mục khi đo thấy chậm) | Gợi ý nhỏ, chi phí thấp | — | `notes/ra-soat-csdl.md` |
| 2026-10-27 | Sơ đồ theo nhu cầu từng UC: mọi UC có đặc tả (`notes/dac-ta-use-case.md`), rồi mới chọn Activity, Sequence, cả hai hoặc không vẽ | Vẽ đủ cả hai cho mọi UC chỉ lặp lại; CRUD đơn giản thì bảng đặc tả đã đủ | Vẽ cả hai cho mọi UC | Tiêu chí ở `notes/ke-hoach-tong-the.md` giai đoạn 3 bước 2c |
| 2026-10-27 | Activity vẽ trên Lucid, trong một file Lucid mới cho Kairo; file IS201 của người dùng chỉ đọc làm mẫu | Không làm lẫn đồ án khác | Thêm trang vào file IS201 | |
| 2026-10-27 | Sơ đồ của các UC ngoài luồng chính để ở Phụ lục E. Đặc tả và sơ đồ use case | Chương 2 chỉ có chỗ cho Hình 2.5, 2.7; thêm phụ lục không lệch số hình | Chèn vào chương 2 | |
| 2026-10-27 | Sequence viết PlantUML theo mẫu, xuất ảnh bằng `tools/plantuml.jar` (tải từ GitHub releases chính thức, không commit) | Chạy trên máy, không gửi nội dung ra ngoài; giữ đủ `skinparam` của mẫu | Để Lucid vẽ từ PlantUML | |
| 2026-10-27 | Giữ nguyên mã UC/US/FR/BR cũ; mục mới đánh số tiếp (UC36+, US30+, FR36+, BR32+) và đặt vào đúng nhóm | Chương 3, README, đầu file code đang dẫn mã cũ; mã là định danh, không phải số thứ tự | Đánh số lại toàn bộ | |
| 2026-10-27 | Thêm nhóm "Lịch sử và khôi phục" (audit trail) vào UC, US, FR, BR, module | Điểm khác biệt thứ hai của sản phẩm, đủ lớn để thành nhóm riêng | Rải vào nhóm Dự án và Quản trị | |
| 2026-10-28 | Bỏ bước "Hiệu ứng" riêng ở giai đoạn 3; chuyển động tối thiểu (panel, toast, skeleton) làm cùng mockup; `impeccable` polish cuối giai đoạn 4 là tùy chọn | Mức hiện tại đã ưng; thời gian gấp (mốc 06/11–23/11); mockup sẽ đổi sang trang thật nên chỉnh tỉ mỉ dễ phải làm lại | Giữ bước riêng; bản thu nhỏ cho 3 màn chính | `notes/ke-hoach-tong-the.md` bản 4 |
| 2026-10-28 | Bước 2e, 2f: vẽ một sơ đồ mẫu, người dùng duyệt rồi mới vẽ hàng loạt | Tránh vẽ sai cả loạt | Vẽ hết rồi mới duyệt | |
| 2026-10-28 | Tài liệu không dùng nữa chuyển vào `docs/archived/` thay vì xóa (ảnh và ghi chú khảo sát, mẫu sơ đồ của nhóm) | Lỡ cần thì vẫn tìm lại được; tách khỏi `docs/reports/assets/` để assets chỉ còn thứ báo cáo dùng | Xóa hẳn | `CLAUDE.md` mục lục |
| 2026-10-28 | ERD chỉ giữ `erd.dbml`; bỏ `erd.mmd`, `erd.dbdiagram` | DBML có kiểu cột, ràng buộc, ghi chú, nhóm bảng: đọc để viết migration chính xác nhất; `.dbdiagram` chỉ là vị trí bảng | Giữ Mermaid | |
| 2026-10-28 | Bỏ activity khỏi kế hoạch sau khi vẽ xong 17 sơ đồ; đặc tả UC là nguồn gốc, sơ đồ chỉ minh họa | Code đọc đặc tả và `.puml`, không cần sơ đồ Lucid; đưa activity vào báo cáo do người dùng tự làm | Giữ bước đưa vào báo cáo | |
| 2026-10-28 | Hình 2.1 vẽ bằng script Python của nhóm (`use_case_uml.py`, SVG rồi chụp PNG bằng Edge), mã UC theo Bảng 2.5, đủ 44 UC | Giữ đúng phong cách hình cũ | PlantUML | |
| 2026-10-28 | Bỏ hẳn Hình 2.5, 2.7 (activity, sequence luồng chính) khỏi chương 2; đánh lại số hình (2.6→2.5, 2.8→2.6, 2.9→2.7); bỏ `erd.png`, Hình 2.2 để chỗ trống | Người dùng chốt; sơ đồ từng UC đã có ở Phụ lục E; chưa cần ảnh khi chưa dựng Word | Dùng sơ đồ UC23 làm Hình 2.5, 2.7 | Đề bài yêu cầu sơ đồ luồng chính (dòng 197); Word chưa sửa nên số hình trong Word còn lệch |
| 2026-10-28 | Hai subagent rà soát độc lập, chỉ đọc: `kairo-design-reviewer` (cuối giai đoạn 3, gồm mockup) và `kairo-code-reviewer` (cuối giai đoạn 4) trong `.claude/agents/` | Hai đợt đối chiếu nguồn và công cụ khác nhau; subagent mỗi lần gọi đều mới nên độc lập với phiên làm việc | Một subagent dùng chung cho hai đợt | Người dùng chỉ rà soát ở 2 thời điểm này |
| 2026-10-28 | Giai đoạn 3 và 4: desktop là chính; mobile chưa cần hoàn chỉnh, chỉ cần bố cục không chặn đường làm sau; rà soát không chụp ảnh từng màn | Thời gian gấp; người dùng chủ yếu dùng desktop | Responsive đầy đủ mọi màn | Thay mục "Responsive cho mọi màn" ở kế hoạch bản 4 |
