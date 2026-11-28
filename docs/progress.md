# Tiến độ (Active Thread)

> Cắt gọn 2026-11-28. Bản dài trước đó xem `git log -- docs/progress.md`. Hành vi từng module ở `docs/nghiep-vu/`.

## Đang ở đâu
- **Giai đoạn 6:** dùng thử, cải tiến theo yêu cầu người dùng gửi trong chat. Giai đoạn 1–5 xong. Báo cáo đồ án ngừng cập nhật từ 2026-11-25 (`docs/notes/reports/`); tính năng mới không đưa vào báo cáo.
- **Mọi nhánh tính năng đã gộp `main`** (2026-11-28, `f5c5bf1`): MCP (41 tool, 4 prompt), Meeting, Google Calendar hai chiều (bỏ xuất lịch `.ics`), Light mode, responsive mobile, Page kiểu Asana, Markdown và KaTeX, mời thẳng, gói sửa giao diện 2026-11-27, phím tắt nhóm 1 và 2, Undo mở rộng, E2E Playwright + CI.
- **Bản online** `https://kairo-mail.tech` (Azure, Mailgun; cách làm ở `docs/trien-khai.md`). **Deploy gần nhất `ea8b6f6` (2026-11-26)**: tới hết MCP đợt 3 và Meeting. **Chưa deploy** mọi thứ sau đó: Google Calendar hai chiều (bật Calendar API và 3 scope, mục 15 `trien-khai.md`; người dùng cấp lại quyền ở Settings › Apps), Light mode, mobile, gói giao diện 2026-11-27 (migration `2026_11_29_000100` không chạy ngược: sao lưu CSDL trước), Undo, phím tắt.
- Kiểm tra trên `main`: PHPUnit, Larastan (baseline), Pint, E2E và axe đều chạy trong CI; cách chạy ở `kien-truc-code.md` mục 4.

## Việc tiếp theo (đã duyệt, quy trình ở `docs/plans/README.md`)
1. **Timeline và Calendar theo Asana:** `docs/plans/2026-11-28-timeline-gantt.md` (sửa lệch zoom, zoom xa, critical path, baseline, tự xếp lịch; Calendar Month cuộn liên tục).
2. **Email forwarding kiểu Asana:** `docs/plans/2026-11-28-email-forwarding.md`; chỉ làm bước 1–3 trên nhánh, không gộp `main`.
3. **Google Classroom:** không làm API; còn kiểm hạn, tên việc, link bài sau khi người dùng thêm lớp đầu tiên (cách dùng ở `nghiep-vu/tich-hop.md`).
4. **Meeting:** thử lại một buổi Meet thật có chọn ngôn ngữ Tiếng Việt ở bảng Transcripts (lần thử 2026-11-26 Meet chép tiếng Việt thành tiếng Anh vô nghĩa; họp tiếng Việt thì dùng Record now).
5. **Sản phẩm nộp chưa có:** slide, video demo, Project Hub, SQL dump, minh chứng kiểm thử (ảnh vào `docs/notes/reports/assets/`).

## Để sau (chỉ làm khi người dùng tự báo, không xếp vào kế hoạch)
- Hiệu năng đổi tab My tasks/Project (đã đo 150–950 ms vì List, Board, Timeline, Calendar luôn trong DOM): chỉ vẽ view đang mở (`x-if`, giữ vị trí cuộn).
- Embed link trong editor (menu "/"); dự án đã có tab Embed.
- Đăng nhập Google: người dùng tạo OAuth Client ID (redirect `/auth/google/callback`), agent cài `laravel/socialite`, gắn tài khoản theo email.
- Schedule tự dàn theo estimate ("Plan my day", "Replan from now"); tra cách Super Productivity làm trước.
- Đồng hồ tập trung (bấm giờ một việc, so với Estimate).
- Hướng phát triển (ghi ở chương 6): field gộp trong cột JSON `tasks.field_values` (bảng `task_field_values` chỉ đáng khi cần lọc, báo cáo theo field ở máy chủ); hạn "cả ngày" mã hóa bằng giây thứ 59 (tách `due_date`, `due_time`).

## Nghi lỗi khi viết `docs/nghiep-vu/` (2026-11-28, chỉ đọc code, chưa kiểm chạy; chờ người dùng chọn sửa)
- `lap-ke-hoach`: nút "Put in first free slot", Reschedule, Reschedule all bị gỡ khỏi giao diện ở `2ef489e` không có quyết định; `nextSlot`, `reschedule`, `fillSlots` thành code chết; việc lỡ không có chỗ trên trang Schedule; `PlannerService::schedule` nạp sự kiện lịch không giới hạn ngày (NFR07); lưới Schedule cứng `firstDay: 1` không theo `weekStart`; `PlannerService::move` dời được khối của việc đã xong.
- `tai-khoan`: `logoutOthers` gọi `Auth::logoutOtherDevices` nhưng không route nào có `auth.session`, phiên khác có thể không bị đăng xuất. `TaskCopyService::duplicate` chép `estimate_minutes` khi không chép người phụ trách.
- `thong-bao`: `DigestService::yourDay` đặt `inbox_digest_sent_at` nên dòng "X assigned you" chưa vào email gom bị bỏ; email "hết bị chặn" rơi vào Do not disturb thì mất hẳn. `tai-lieu`: tự lưu page bị máy chủ từ chối thì thay chữ đang gõ bằng bản máy chủ.
- `du-an`: Project settings ghi "Change owners in Share." nhưng không có chuyển chủ; email lời mời, "added" qua hàng đợi nên lỗi SMTP không báo được và không lọc người bị khóa; `CommentService::edit` có thể gắn "(edited)" khi không đổi; bình luận HTML rỗng (`<p></p>`) lọt `required`.
- `tich-hop`: `calendar:push` và job `PushGoogleCalendar` không bỏ qua tài khoản bị khóa; chú thích cũ "Due + Planned" ở `routes/modules/google.php`, "xuất lịch" ở `InboundEmailController`, `EmailToTaskService`.
- `to-chuc-viec`: Export CSV ở My tasks bỏ việc con mình phụ trách khi việc cha không phải của mình; tìm kiếm mở panel việc cha khi bấm việc con.
- `lich-su`: Undo của sửa hàng loạt, kéo thả (`store.undoable`) gửi PATCH thường, không kiểm 409 như `POST /undo/{batch}`.

## Tồn đọng còn đúng
- Người Chỉ xem vẫn thấy Convert to, Add subtask, Attach files, Duplicate task trong menu "…" của việc (gọi thì máy chủ chặn).
- Giờ ở trình duyệt theo múi giờ trình duyệt (Profile tự đồng bộ theo trình duyệt nên thường khớp).
- Nguồn lịch chỉ IPv4 (`gethostbynamel`), đồng bộ tuần tự; sự kiện dời ra ngoài 90 ngày tới bị coi là bị xóa ở nguồn.
- Trash: mục con có nơi chứa cũng trong Trash bị ẩn tới khi khôi phục nơi chứa.

## Ghi chú vận hành
- DB dev `kairo_solo`: Claude bị chặn `migrate:fresh`, nhờ người dùng chạy `php artisan migrate:fresh --seed`. Test dùng CSDL riêng `kairo_solo_test_main` (thêm `_w1`, `_w2`, `_w3` cho agent chạy song song).
- Cổng 8001 thường do người dùng chạy server riêng; `preview_start kairo` tự sang 8003.
- PlantUML: `tools/plantuml.jar`, chạy bằng `"C:\Program Files\Eclipse Adoptium\jdk-21.0.12.101-hotspot\bin\java.exe" -jar tools/plantuml.jar` (java trên PATH là bản 8).
- Máy dev: PHP chưa có `curl.cainfo` (link `.ics` https báo "could not connect").

## Câu hỏi cho người dùng
- (Undo, 2026-11-28) Chuyển việc từ dự án A sang B làm người phụ trách đổi về mình: field cá nhân của người cũ (section My tasks) bị bỏ mà không ghi nhật ký (BR10), nên Undo trả người phụ trách nhưng việc về section đầu trong My tasks của họ. Có cần lưu và trả lại không? Chuyển về Only me thì không bị.
