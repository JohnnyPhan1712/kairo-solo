# Yêu cầu cải tiến (gom từ dùng thử)

Cập nhật: 2026-11-07 (đợt sửa 4 lỗi Schedule, thêm yêu cầu hạn và kế hoạch, mở lại Đăng nhập Google)

## Cách dùng
- Người dùng ghi thô vào "Mới gom", không cần định dạng.
- Khi lên kế hoạch đợt, agent phân loại Lỗi / Nhóm 2 (chỉ giao diện, cấu hình view) / Nhóm 1 (route, service, CSDL); người dùng chốt thì chuyển sang "Đã chốt, chờ làm" và ghi `docs/decision.md`.
- Làm xong chuyển sang "Đã làm" kèm commit.

## Mới gom (chưa phân loại)
- Email-to-Task chưa dùng được: cần bản online có tên miền MX về Mailgun và webhook công khai (chờ giai đoạn 5, xem mục "Chạy thật cần" trong `docs/progress.md`).
- Từ đối chiếu chương 2 với code (2026-11-07), agent đã phân loại sơ bộ, chờ người dùng chốt:
  - **Lỗi**: "Lỡ" (BR21) bị cắt theo cửa sổ nạp: My tasks 14 ngày (`MyTasksService.php:58`), Schedule 30 ngày (`PlannerService::DAYS_BACK`). Việc có khối cũ hơn không hiện Missed.
  - **Nhóm 2**: Responsive mobile theo NFR09, mục 2.6.3 (đợt bắt buộc trước mốc chấm, xem `ke-hoach-tong-the.md` mục 3).
  - **Nhóm 2 (nhỏ)**: thanh việc đang làm chưa có ở Inbox, Projects, Settings (FR27).
  - **Cân nhắc**: email chỉ có HTML (`body-plain` rỗng) tạo việc mô tả rỗng; đồng bộ `.ics` thủ công chưa giới hạn tần suất (`throttle`).
- Nút **+ Create** kiểu Asana trên thanh trên (người dùng, 2026-11-07; ảnh mẫu Asana: menu Task, Project, Page, Message, Team, Portfolio, Goal, AI Teammate, Table, Invite). Agent phân loại **Nhóm 2**: chỉ giao diện, mọi route tạo đã có. Đề xuất menu:
  - **Task** → hộp thêm nhanh: tiêu đề, hạn, dự án (mặc định "Only me", vào My tasks), người phụ trách; `POST /tasks`. Có lựa chọn **Milestone** (`is_milestone`) như nút Add task tách đôi (FR03).
  - **Project** → hộp tạo dự án trống hoặc từ mẫu tự lưu (FR17), như nút New project ở trang Projects.
  - **Page** → tạo page trong Documents của My tasks hoặc một dự án (`POST /pages`), rồi mở editor.
  - **Message** → mở **khung soạn nổi** góc dưới phải như Asana "Draft message": Add subject, To, nội dung có @mention, nút Send, thu nhỏ, phóng to, đóng. Ô **To chỉ chọn dự án** mà mình là Chủ dự án hoặc Biên tập (chưa lưu trữ). Gửi qua `POST /projects/{project}/messages`, người được @mention nhận email như hiện có. Nhóm 2.
  - Không làm lúc này: gửi message thẳng cho người hoặc email kèm hộp thông báo kiểu Inbox của Asana. Đây là Nhóm 1, xem mục "Để sau".
  - **Calendar link (.ics)** → mở Settings > Calendars, focus ô dán link (`POST /calendar-sources`). Đây là bước kích hoạt chính của người mới.
  - (gạch ngang) **Invite** → chọn dự án mình là Chủ dự án, mở hộp Share (`POST /projects/{project}/invitations`).
  - Không đưa vào: Team, Portfolio, Goal, Table (Kairo không có các thực thể này), AI Teammate (giai đoạn 7 chưa chốt).
  - Vị trí: bên trái ô tìm kiếm của thanh trên (`components/app-shell.blade.php`). Mục nào không có quyền thì ẩn: Message và Invite ẩn khi người dùng không Biên tập hay sở hữu dự án nào. Cần cập nhật chương 2 mục 2.6 (thanh trên) và mockup nếu làm. Lưu ý mobile: ở bản responsive, nút này thu thành icon "+".
- Lịch và kế hoạch (người dùng, 2026-11-07). Lịch học vẫn quản lý trên Google Calendar hoặc nguồn của trường, rồi dán link iCal vào Kairo để hiện thành khối bận như hiện nay; Kairo không tự tạo sự kiện lịch học. Agent phân loại:
  - **Lịch xuất chỉ còn hạn**: một link `.ics` chỉ chứa hạn của việc chưa xong mình phụ trách (có giờ thì đúng giờ, cả ngày thì là sự kiện cả ngày). Bỏ khối giờ khỏi link. Lịch học không xuất lại, vì người dùng đã có trên Google Calendar. Mục đích: xem hạn trên điện thoại qua Google Calendar. Nhóm 1: `IcsExportService`; sửa BR27, FR31, UC29–UC30, US26. Thay H4 (hai link) của kế hoạch "lịch và việc lặp lại" (nhánh `claude/magical-pasteur-aify8b`).
  - **Buổi học lặp lại không vào Inbox**: nguồn bật "Send to Inbox" chỉ đưa sự kiện đơn lẻ (hạn) vào Inbox; sự kiện thuộc chuỗi lặp chỉ hiện trên Schedule. Cần cờ trong `calendar_events` (`IcsSyncService::store`); sửa BR25, UC25–UC26. Nhóm 1.
  - **Giờ bắt đầu + việc lặp lại** (gộp mục 14 bên dưới): lặp kiểu Asana (xong thì sinh lần kế tiếp; dùng chung hàm sao chép với Duplicate task mục 13); link xuất hiện "giờ bắt đầu – hạn". Sửa BR06. Nhóm 1.
  - **Để sau: Schedule tự dàn theo estimate** (chỉ làm khi người dùng đã dùng Schedule đều): Estimate (`tasks.estimate_minutes`), Planner theo ngày (`tasks.planned_on`), "Plan my day" tự đặt việc vào chỗ trống tránh giờ học, "Replan from now" khi trễ; bấm giờ xét sau. Phải tra lại cách Super Productivity làm (nguồn chính thức) trước khi thiết kế.
  - **Việc từ nguồn ngoài: giữ hạn, chưa có kế hoạch** (người dùng, 2026-11-07). Người dùng thấy Super Productivity khi thêm việc từ nguồn ngoài lấy hạn làm ngày kế hoạch (planned) rồi đặt lại deadline, và cho là không hợp lý. Muốn Kairo mặc định: việc có **deadline**, **kế hoạch để trống** (chưa xếp giờ). Câu hỏi còn mở: khi đó Schedule tự xếp lịch ra sao (người dùng chưa hình dung được). Hiện Kairo đã đúng ý này (việc Convert từ Inbox chỉ có `due_at`, nằm ở Waiting tới khi kéo vào lưới); phần còn thiếu là cách tự xếp, gộp vào mục "Schedule tự dàn theo estimate" ngay trên. Thiết kế lại Planner + Schedule kiểu SP (bản nháp, chờ chốt): `thiet-ke-planner-schedule.md`. Chưa kiểm lại hành vi của Super Productivity bằng nguồn chính thức.
- Mở lại từ "Không làm" (người dùng, 2026-11-07), cần xét lại; lý do không làm trước đây ghi kèm:
  - **Đăng nhập Google**: trước đây bỏ vì không cần SSO cho đồ án, tránh cấu hình Google Cloud và đổi UC01, UC02, BR31 (`decision.md` 2026-11-01). Nếu làm: **người dùng** tạo OAuth Client ID (Web) trên Google Cloud Console, thêm redirect URI `http://localhost:8000/auth/google/callback` (và tên miền thật khi triển khai), dán `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` vào `.env`; **agent** cài `laravel/socialite`, route redirect/callback, gắn tài khoản theo email, nút "Continue with Google", test giả lập, sửa chương 2. Để sau, chờ người dùng làm phần Google Cloud.
  - 14 Start time + Repeats: trước đây không làm vì trái quyết định không làm việc lặp lại (Moodle `.ics` đã lặp sẵn); `tasks.start_date` là DATE nên không có giờ bắt đầu. Nguồn: `ra-soat-san-pham.md` (bảng "Đã cân nhắc nhưng không thêm"), `cai-tien-giao-dien-giai-doan-4.md` mục 14 (cả hai đã xóa, xem git `a751879`).
  - 17 Save as a new tab: đã bỏ khỏi menu lưu view, chỉ còn Save view và Revert. Nguồn: `decision.md` 2026-10-27.
  - 21.7 Đổi font vì số 0 gạch chéo: số 0 gạch chéo là đặc điểm chủ ý của Atkinson Hyperlegible Next. Nguồn: `cai-tien-giao-dien-giai-doan-4.md` mục 21.7 (người dùng chốt 2026-10-31).
  - 21.8 Cắt hậu tố "is due" của Moodle: giữ tiêu đề nguyên bản của nguồn lịch (BR25). Nguồn: `cai-tien-giao-dien-giai-doan-4.md` mục 21.8 (người dùng chốt 2026-10-31).

## Đã chốt, chờ làm
| Yêu cầu | Nhóm | Thiết kế, kế hoạch | Ngày chốt |
|---------|------|--------------------|-----------|

## Để sau
| # cũ | Yêu cầu | Nhóm | Tóm tắt |
|------|---------|------|---------|
| 13 | Duplicate task | 1 | Menu `...` của panel chi tiết: nhân bản việc kèm việc con và giá trị field. Cần route/service nhân bản; không đổi bảng, chỉ cần `TaskPolicy` như tạo việc. |
| 15 | Field access and permissions | 1 | Khóa/phân quyền theo field tùy biến (ai xem, ai sửa). Cần cột/bảng quyền field và `FieldPolicy`; đụng CSDL và audit. |
| — | Message gửi thẳng cho người/email + hộp thông báo (người dùng, 2026-11-07) | 1 | Như Asana: ô To nhận người hoặc email, tin vào hộp thông báo của người nhận. Cần bảng người nhận, quyền xem, cách trả lời, Undo, nhật ký, và trang thông báo riêng (Inbox của Kairo là nơi phân loại việc, không nên trộn). Message hiện gắn với dự án (UC19, decision 2026-10-27). Người chưa có tài khoản thì đã có đường mời dự án. |
| 16 | Dependency settings (Auto-schedule, Critical path, Baseline) | 1 | Tùy chọn phụ thuộc nâng cao trên Timeline. Auto-schedule dời ngày theo phụ thuộc (service mới); Baseline cần bảng lưu mốc; ảnh hưởng BR về ngày. |

## Không làm (đã chốt)
| Yêu cầu | Lý do | Nguồn |
|---------|-------|-------|
| Đăng nhập Microsoft | Không cần SSO cho đồ án (Google đã mở lại, xem "Mới gom") | `decision.md` 2026-11-01 |
| Show card images trên Board | Giữ thẻ tối giản, không ảnh bìa | `cai-tien-giao-dien-giai-doan-4.md` (đã xóa, xem git `a751879`) mục 9.2 |

## Đã làm
| Mục cũ | Nội dung | Commit | Ngày |
|--------|----------|--------|------|
| 1, 4, 8 | Panel chi tiết kiểu Asana: Delete trong menu `...`, kéo giãn 440px–50vw, toàn màn hình hai cột, Projects một dòng, bảng field 40/60, ô bình luận dính đáy | 1c6d2e0, e7984f6 | 11-03, 11-04 |
| 2 | Bộ chọn ngày kiểu Asana (+ Start date, gõ DD/MM/YY, giờ hạn mỗi 30 phút, Clear) | 5e4c81e | 11-03 |
| 3, 6, 7 | Cột kéo đổi thứ tự/độ rộng, menu cột, sort 3 lần bấm, Sorts nhiều cấp, nhóm 2 tầng | 410b3ed | 11-03 |
| 5, 9, 10, 11 | Panel Options của Board, Timeline, Calendar | cd38dfb, 4cf99d5 | 11-03 |
| 12 | Tìm kiếm thanh trên chạy thật (`GET /search`), bỏ badge Ctrl K | 4d27b81, b971374, 86ad5a9 | 11-01, 11-05 |
| 18 | Đăng nhập hai bước (email rồi mật khẩu) | 59ae885, 8312c2c | 11-01 |
| 19 | Lỗi Inbox mồ côi: mục Inbox đi theo nguồn lịch và sự kiện | b0a8970 | 11-01 |
| 21.1–21.4, 21.6 | Inbox bốn cột, nút kép Convert theo dự án, mở rộng dòng, bỏ banner | 85ccba6 | 11-01 |
| 21.5 | Thao tác hàng loạt trong Inbox (một giao dịch, một Undo) | 531d2f7 | 11-01 |
| 21.9, 21.10 | Inbox: ô tìm, lọc theo hạn, tiêu đề nhóm khi xếp Due soonest | 44946bd | 11-01 |
| Đợt 11-04 | Min/max độ rộng cột List; Email-to-Task vào My tasks | 84e0107, e2b32b3, 1fc258f | 11-04 |
| Phần A–H | Inbox đủ dữ liệu `.ics` (LOCATION, URL, CATEGORIES, ORGANIZER, ATTENDEE), giải mã `&amp;` | 86ee6b0, 6c85e42 | 11-05 |
| Phần A–H | Timeline Layout options (Color tasks by) | 8097448 | 11-05 |
| Phần A–H | Nhóm con cho Board (swimlane) và Timeline | 01df72a | 11-05 |
| Phần A–H | Schedule: hạn không có độ dài nằm ở hàng Due; ẩn thanh cuộn thừa | 4b9a7cc, 58dbd51 | 11-05 |
| Phần A–H | Inbox (Phần G): bấm dòng chỉ mở rộng, thu lại bằng nút mũi tên | db66344 | 11-05 |
| Phần A–H | Mẫu dự án và mẫu thuộc tính do người dùng tự lưu | 1a93cde | 11-05 |
| Lỗi 11-07 | Schedule: xóa khối giờ có Undo (US34); Starred nhớ thu gập (US14); đồng hồ trang chạy mỗi phút nên ô trống và "missed" theo giờ thật; tạo khối chỉ cho việc mình phụ trách (BR17) | 922e351 | 11-07 |
| Planner 11-07 | Planner + Schedule kiểu Super Productivity: cột ngày (chưa có giờ, có giờ, hạn), From previous days, Planned/Available, + Add, ước tính, ngày kế hoạch, chặn khối sau hạn, chỉ sự kiện kiểu hạn vào Inbox/Convert, Hide/Show hidden, hover tạo việc, Work end (`thiet-ke-planner-schedule.md`) | (commit này) | 11-07 |

Đặc tả chi tiết cũ đã xóa (2026-11-07); tra lại: `git show a751879:docs/archived/cai-tien-giao-dien-giai-doan-4.md`.
