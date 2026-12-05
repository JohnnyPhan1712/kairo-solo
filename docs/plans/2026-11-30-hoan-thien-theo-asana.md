# Hoàn thiện các phần còn dở so với Asana (16 mục)

- Nhánh: mỗi bước một nhánh `feat/<tên>` ghi ở bước đó, xong thì gộp `main`, push · Bắt đầu: 2026-11-30 · Trạng thái: **đã duyệt 2026-11-30, xong** 16/16
- Mục tiêu: làm đủ các tính năng đã có nhưng còn dở, theo lựa chọn của người dùng 2026-11-30 (grill 20 mục, đối chiếu ở `docs/notes/so-sanh-kairo-voi-asana.md`).
- Không làm (người dùng chốt 2026-11-30): phụ thuộc SS, FF, SF và khác dự án; nới ước tính quá 24 giờ; tùy chỉnh Dashboard; thư viện field chung. Deploy không nằm trong kế hoạch (phải hỏi).

## Quy tắc tham khảo Asana (bắt buộc, người dùng yêu cầu 2026-11-30)

Áp cho mọi bước có dòng **Asana**. Bước ghi "Asana không có" thì theo mẫu giao diện sẵn có của Kairo.

1. **Tới bước nào dùng thử bước đó.** Ngay trước khi code một bước, mở Asana bằng Playwright, tự thao tác đúng tính năng đó: tạo, sửa, xóa, mở mọi menu, popup, trạng thái trống, lỗi, phím tắt. Không khảo sát gộp nhiều bước một lần, không dùng trí nhớ, khảo sát cũ hay ảnh của bước khác thay cho lần xem này.
2. **Dữ liệu Asana được tạo, sửa, xóa thoải mái, không cần khôi phục.** Ngoại lệ: không mời hay gửi tin cho người thật, không mua hoặc bật dùng thử gói trả phí, không đổi mật khẩu, email hay xóa tài khoản; cần những việc đó thì hỏi người dùng.
3. **Học theo, không tự chế.** Bố cục, thứ tự mục, nhãn chữ, cách mở, luồng thao tác, trạng thái rỗng và lỗi làm giống Asana; màu theo token của Kairo. Phần Asana có mà ngoài phạm vi đã chốt ở bước thì bỏ, không tự nghĩ cái thay thế. Kairo thiếu dữ liệu để làm giống, hoặc Asana khác lựa chọn đã chốt, thì hỏi người dùng (gom câu hỏi, làm phần không phụ thuộc trước).
4. **Ghi lại ngay** dưới bước đó, mục "Đã xem Asana": ngày, màn hình đã thử, các điểm sẽ làm theo, điểm cố ý khác và lý do. Chưa có mục này thì chưa được code giao diện của bước. Ảnh chụp để ở thư mục tạm, không commit.
5. **Chưa đăng nhập:** để cửa sổ Playwright ở trang đăng nhập, báo người dùng đăng nhập (không tự nhập mật khẩu, không qua CAPTCHA thay). Trong lúc chờ làm bước không cần Asana. Quá **15 phút** chưa đăng nhập thì bỏ qua: ghi bước vào "Chờ làm sau" bên dưới, sang bước kế, báo lại trong tóm tắt. Hết các bước khác thì quay lại kiểm đăng nhập một lần; vẫn chưa được thì dừng và báo.
6. **Tài khoản không có tính năng** (thiếu gói, add-on): đọc bài `help.asana.com` của đúng tính năng (thân bài nằm trong shadow DOM, đọc bằng cách duyệt `shadowRoot`). Bài và ảnh đủ rõ bố cục thì làm theo, ghi nguồn; không đủ rõ thì cũng đưa vào "Chờ làm sau", không tự đoán.
7. **So lại sau khi làm:** chạy Kairo bằng Playwright, đối chiếu từng điểm ở "Đã xem Asana", cả Light và Dark, rồi mới đánh dấu xong.

### Chờ làm sau

| Bước | Lý do | Ngày |
|---|---|---|

## Cách làm chung mỗi bước

- Đọc file module ở `docs/nghiep-vu/` và `docs/kien-truc-code.md` trước. Đổi hành vi thì sửa quy tắc, use case, ma trận quyền và thêm dòng Quyết định trong cùng commit; đụng cột, bảng thì sửa `docs/erd.dbml`. Mã mới: BR03.06…, UC03.06….
- Viết test trước (`tdd-guide`). Migration chỉ thêm, dữ liệu cũ giữ nguyên hành vi.
- Đối chiếu đủ nơi đọc ghi: web, MCP, CSV, nhật ký và Undo, tìm kiếm, mẫu, nhân bản.
- Xong khi (chung): PHPUnit, `*.check.mjs`, Larastan, Pint, E2E smoke và axe đạt; `php-reviewer` (thêm `security-reviewer` ở bước ghi †); kiểm trình duyệt theo quy tắc Asana 7; không còn lỗi thì commit, gộp `main`, push, đánh dấu `[x]`, cập nhật `progress.md`.
- Số dòng, tên hàm dưới đây khảo sát ngày 2026-11-30; kiểm lại trước khi sửa.

## Các bước

### Đợt 1. Sửa chỗ sai và rủi ro

- [x] 1. **Chuyển quyền Chủ dự án** † (`feat/owner-transfer`; effort high)
  - Chốt: Chủ dự án chuyển cho một Biên tập (tài khoản không khóa), chủ cũ thành Biên tập và rời được. Admin chuyển được **chỉ khi tài khoản chủ bị khóa**, cho một Biên tập của dự án đó.
  - Bối cảnh: chủ chỉ lưu ở `project_members.role`, cột sinh `owner_flag` + khóa duy nhất chặn hai chủ, nên phải hạ chủ cũ trước rồi nâng chủ mới trong một giao dịch có khóa dòng. `roleOf` nhớ theo request: gọi `Project::forgetRoles`. Phần theo chủ phải sang người mới: budget, đơn giá, duyệt timesheet, Field access mức `owner`, email-to-task, MCP. Field access mức `selected` phải giữ quyền hợp lý cho chủ cũ.
  - Admin chỉ thấy siêu dữ liệu (BR16.04): danh sách chỉ hiện tên dự án và Biên tập, không nội dung; ghi nhật ký. Dự án lưu trữ vẫn chuyển được.
  - File: `MembershipService`, `ProjectMemberController`, `ProjectPolicy`, `AdminUserService`, `Admin/UserController`, `projects/partials/share.blade.php`, `modules/projects.js`, trang Admin › Users.
  - Đã xem Asana (2026-11-30, hộp Share dự án Test): vai trò là nút chữ kèm ⌄, mở menu từng vai trò in đậm + mô tả, dấu ✓ ở vai trò đang chọn; ô mời cùng menu; cuối menu thành viên là dòng đỏ rời dự án. Làm theo: menu và mô tả vai trò. Khác: Asana cho nhiều Project admin nên đổi ngay không hỏi; Kairo một chủ nên hỏi lại trong menu. Phần admin: Asana không có.
  - Xong khi: test hai yêu cầu chuyển đồng thời, người nhận không phải Biên tập hoặc bị khóa, admin khi chủ chưa khóa (403), chủ cũ rời được, thông báo Inbox người nhận, nhật ký đúng.

- [x] 2. **Contribution tính việc con** (`feat/contribution-subtasks`; effort medium)
  - Chốt: mọi cột của bảng Contribution tính cả việc con theo người phụ trách từng việc con; Progress, biểu đồ, các số khác của Dashboard vẫn chỉ đếm việc cấp trên.
  - Bối cảnh: `MyTasksService::contributionTable` lọc `whereNull('parent_id')`; `get_project_report` (MCP), Export CSV Contribution và `projects/evidence` dùng cùng hàm. Danh sách mở từ một số phải gồm việc con. Tránh tính trùng điểm: mỗi việc, mỗi việc con tính điểm của chính nó.
  - File: `MyTasksService`, `shared/dashboard`, `tasks/view-dashboard.js`, test Contribution; BR08.01, BR08.02.
  - Asana không có.
  - Xong khi: người chỉ làm việc con có số đúng ở Dashboard, CSV, bản in, MCP; Progress không đổi.

- [x] 3. **Message báo Inbox** (`feat/message-inbox`; effort medium)
  - Chốt: tin mới báo mọi thành viên (trừ người viết); trả lời báo người viết tin, người đã trả lời, người được @. Người được @ chỉ nhận dòng `mention`, không nhận hai dòng.
  - Bối cảnh: `CommentService::send` và `notify` hiện chỉ báo `mention` cho message; `InboxNotification::TYPES` thêm `message`; `InboxService`, Filter của Inbox, ẩn dòng khi rời dự án, xóa tin, tin trong Trash. Email gom (BR12.02) giữ nguyên. MCP `post_message` đi cùng đường.
  - File: `CommentService`, `InboxNotification`, `InboxService`, view Inbox, `modules` inbox; BR09.01, BR12.03.
  - Đã xem Asana (2026-11-30, trang Inbox; một tài khoản nên không tự gây được tin của người khác, xem dòng message có sẵn của Asana): biểu tượng bóng thoại + tiêu đề message, dòng dưới tên người gửi · thời gian, rồi đoạn trích; bộ lọc là chip. Làm theo: đúng ba dòng đó (Kairo đã cùng bố cục cho mention), thêm chip Messages.
  - Xong khi: test người nhận từng trường hợp, không trùng dòng, tin xóa thì dòng ẩn; bấm dòng mở đúng message.

- [x] 4. **Page báo xung đột khi lưu** † (`feat/page-conflict`; effort high)
  - Chốt: lưu trên bản cũ thì máy chủ từ chối; người sửa chọn lấy bản mới, ghi đè, hoặc chép phần của mình ra page mới. Không sửa đồng thời.
  - Bối cảnh: `PATCH /pages/{page}` (`DocumentController::updatePage`, `DocumentService::updatePage`) không kiểm bản; trình duyệt gửi ở `organize.js` `pushPage`, `meetings.js` cũng ghi nội dung page. Section và tab đã có mẫu version + 409. Chỉ kiểm xung đột khi đổi nội dung hoặc tiêu đề; icon, wide, category không chặn. So và ghi trong một giao dịch khóa dòng. Các lần tự lưu liên tiếp của cùng một người không được tự báo xung đột: mỗi phản hồi trả version mới, các request của một page chạy nối tiếp. Đã có Undo, Restore, MCP `update_page` đổi nội dung: version phải đổi theo.
  - Trong lúc chờ chọn: ngừng tự lưu, giữ chữ trong editor, cảnh báo khi rời trang.
  - File: `DocumentController`, `DocumentService`, `Page`, `organize.js`, `meetings.js`, `UpdatePageTool`; BR10.02.
  - Asana không có (Asana sửa đồng thời): hộp theo mẫu hộp thoại của Kairo.
  - Xong khi: E2E hai trình duyệt cùng sửa, ba lựa chọn đều đúng, không mất chữ; gõ nhanh một mình không báo nhầm; mất mạng rồi có lại vẫn đúng.

### Đợt 2. Field và lịch

- [x] 5. **Field Number, Text: lọc và định dạng** (`feat/field-filter-format`; effort medium)
  - Chốt: lọc Number (bằng, khác, lớn hơn, nhỏ hơn, trong khoảng, trống, không trống), Text (chứa, không chứa, trống, không trống); Number có kiểu số, %, tiền tệ, số chữ số thập phân. Toán tử cụ thể lấy theo Asana lúc xem.
  - Bối cảnh: lọc chạy ở trình duyệt (`helpers.js` `FILTER_OPS`, `filterRule`; `view-options.js`). Định dạng là cột mới của `fields` (JSON), giá trị lưu vẫn là số; field cũ giữ cách hiện hiện tại. Dòng tổng (`view-options.js` `total`) hiện theo định dạng. Story points giữ nguyên. CSV xuất số thô. Máy chủ kiểm `views.config` chấp nhận điều kiện mới.
  - File: `Field`, `FieldService`, `FieldController`, `ViewController` (`KEYS`), `TemplateService`, `field_templates`, `helpers.js`, `view-options.js`, `shared/col-head`, `components/field-value`, `tasks.check.mjs`, MCP `fields`.
  - Đã xem Asana (2026-11-30): hộp Add field có Format (Number 1,000.0 · Percent · Currency · Custom label · None), Decimal places 0–6, Example bên phải; mặc định Number 1 số lẻ, Percent 0, Currency 2 và thêm ô Currency. Ô hiện "$1,234.50" căn phải, khi sửa là số thô; dòng tổng cùng định dạng. Add filter không có Number, Text nên dùng toán tử đã chốt trong bố cục dòng lọc của Kairo; bỏ Custom label. Thiết kế: cột JSON `format` {kind, decimals, currency} ở `fields` và `field_templates`, trống là None; tiền tệ dùng `ProjectBudget::CURRENCIES`; field hệ thống không có định dạng.
  - Xong khi: lọc đúng cả giá trị trống, 0, số âm; Save view giữ lọc; mẫu dự án và mẫu field giữ định dạng.

- [x] 6. **Field People** † (`feat/field-people`; effort high)
  - Chốt: field chọn thành viên dự án; lọc và nhóm được. Không đổi quyền xem việc, không đổi người phụ trách. Chọn một hay nhiều người: theo Asana lúc xem.
  - Bối cảnh: kiểu mới trong `FieldService::TYPES`; giá trị là id người, máy chủ chỉ nhận thành viên hiện tại. Người rời dự án: giá trị cũ giữ, hiện như Former member, không chọn mới được. Field cá nhân: chỉ người chung dự án, nếu Asana không có thì chỉ làm ở dự án. Chuyển dự án bỏ giá trị như BR04.04. Nhóm khi nhiều người: theo Asana lúc xem.
  - File: như bước 5, thêm `TaskService` (kiểm giá trị), `TaskPresenter`, `CsvService`, `TemplateService` (mẫu không chép người), MCP, `AuditService` (nhãn lịch sử).
  - Đã xem Asana (2026-11-30): People chọn **nhiều người** (chip tên + ✕, gõ để tìm, danh sách avatar + tên + email); hộp Add field chỉ có tên; ô List hiện avatar, panel hiện chip tên; lọc contains any, contains all, doesn't contain any, doesn't contain all, is empty, is not empty, có mục Me; nhóm mỗi người một nhóm có avatar, cuối là Nobody. Chưa xem được nhóm khi có nhiều người (tránh báo người thật). Thiết kế: coi như multi_select mà option là thành viên dự án; việc có nhiều người thì nhóm theo tổ hợp tên.
  - Xong khi: test người ngoài dự án (422), người rời, nhật ký và Undo, CSV, MCP, mẫu.

- [x] 7. **Việc con ở Calendar dự án** (`feat/calendar-subtasks`; effort medium)
  - Chốt: Calendar dự án hiện việc con có hạn kèm nhãn việc cha, bật tắt ở Options.
  - Bối cảnh: `view.js` (~420) lọc `!t.parent` ở dự án; My tasks đã có nhãn `‹ việc cha`. Công tắc lưu ở `views.config.calendar`; mặc định và vị trí theo Asana lúc xem, không có mục tương đương thì mặc định bật. Chỉ Calendar, List, Board, Gantt, Dashboard không đổi. Kéo dời ngày việc con dùng đường sẵn có.
  - File: `view.js`, `view-calendar.js`, `view-options.js`, `shared/task-view`, `ViewController`.
  - Đã xem Asana (2026-11-30): Options của Calendar › Layout options chỉ có Color tasks by, Show weekends, Show multi-day tasks, không có mục việc con; nên công tắc Show subtasks đặt cùng hàng các công tắc này, mặc định bật. Thẻ sang tuần khác: Week vát mũi nhọn rộng nửa chiều cao, Month cắt phẳng (người dùng chỉ ra, đã làm theo).
  - Xong khi: bật tắt, kéo, lọc, màu, "N more" đúng; không trùng dòng với việc cha.

### Đợt 3. Quyền và chi phí

- [x] 8. **Vai trò Commenter** † (`feat/commenter`; effort high)
  - Chốt: vai trò thứ tư: xem, bình luận việc và page, trả lời message, được @; sửa, xóa bình luận của mình; không sửa việc. Không gửi message mới. Chỉ xem không đổi.
  - Bối cảnh: `project_members.role` và lời mời `varchar(10)`, `commenter` vừa. Thêm `Project::canCommentBy`, **không** nới `isEditableBy`. Nhiều chỗ lấy "người làm được việc" bằng `role != VIEWER` (`TaskService`, `TimesheetService`, `BudgetService`, `MeetingService`, `ProjectService`, `CsvService`, `MyTasksService` `viewers`): Commenter phải bị loại như Viewer (không được giao việc, ghi giờ, Field access, gán trong meeting). Đổi về danh sách vai trò được phép (OWNER, EDITOR). Hạ Biên tập xuống Commenter bỏ việc đang giao như xuống Chỉ xem (BR03.01).
  - Bình luận đòi đính tệp, ảnh: xem quyền tệp của Asana rồi theo; máy chủ chặn rõ.
  - File: `ProjectMember`, `Project`, `CommentPolicy`, `MessagePolicy`, `AttachmentPolicy`, `MembershipService`, `AuditService` (Undo, restore), `share.blade.php`, `projects/index`, `invitations/show`, `mail/invitation`, `store.js` (`canTalk`), `components/comment-box`, MCP; ma trận quyền ở `nghiep-vu/README.md`.
  - Asana: Share với Commenter, màn hình dự án và panel việc bằng tài khoản Commenter. Cần tài khoản thứ hai của người dùng; không có thì xem bằng Share và bài trợ giúp.
  - Đã xem Asana (2026-11-30): menu vai trò ở Share (Project admin, Editor, Commenter, Viewer và mô tả từng vai trò, lấy nguyên văn); bài trợ giúp individual-project-permissions (Commenter bình luận việc, message; không gửi message, tệp, status, sửa, hoàn thành, field, share). Không có tài khoản thứ hai để mở màn hình Commenter. Cố ý khác: Asana giao việc cho Commenter được, Kairo không.
  - Xong khi: test quyền từng route cho Commenter; không có nút sửa thừa trên giao diện; người Chỉ xem cũ không đổi.

- [x] 9. **Budget theo giờ hoặc tiền** † (`feat/budget-time`; effort high)
  - Chốt: mỗi dự án chọn một kiểu, chuyển qua lại, mỗi kiểu giữ số budget riêng; cảnh báo chạy cho kiểu đang chọn; chỉ Chủ dự án thấy.
  - Bối cảnh: lấy lại Q17 của `2026-11-29-quan-ly-chi-phi-day-du.md` (chỉ phần này và Workload được mở). `ProjectBudget` thêm kiểu và số giờ (phút nguyên); dự án cũ là tiền. `BudgetService` (`summary`, `alerts`, `alert`, `level`): kiểu giờ không nhân đơn giá; đổi kiểu thì đặt lại `alerted`; điều kiện giành quyền báo gồm cả kiểu. Tiền: giữ nguyên số học. Giờ không tính "người chưa có đơn giá".
  - File: migration, `ProjectBudget`, `BudgetService`, `BudgetController`, Project settings › Time & budget, `view-budget.js`, `shared/dashboard`; BR07.03, BR07.04.
  - Asana: Project settings/menu dự án › Budget (add-on có thể thiếu: quy tắc 6).
  - Đã xem Asana (2026-11-30): bản thử không có add-on (menu dự án, Customize, Add tab không có Budget). Bài tracking-project-budgets-and-progress-with-timesheets-and-budgets-add-on và ảnh: hộp Project budget settings (Choosing a budget type: Costs hoặc Time; Actual costs với Included time entries; Set notifications: If actual costs exceed … of …), thanh "10% of budget used, $545.00 of $5,000.00, $4,455.00 remaining". Làm theo: ô Budget type, đổi qua lại, ẩn People and rates khi Time. Cố ý khác: giữ khối Budget ở Dashboard và tab Time & budget đang có; chưa có so với Estimated khi cảnh báo.
  - Xong khi: test chuyển kiểu giữ số, cảnh báo 80/100 ở cả hai kiểu, không lộ cho người khác.

- [x] 10. **Billable trong Budget** (`feat/budget-billable`; effort medium; sau bước 9)
  - Chốt: Chủ dự án chọn Actual của Budget tính tất cả giờ (mặc định), chỉ Billable, hoặc chỉ Non-billable; áp cho cả giờ và tiền.
  - Bối cảnh: mục Billing của lần ghi gồm Choose if billable (chưa chọn): "chỉ Billable" và "chỉ Non-billable" đều không tính giờ chưa chọn, ghi rõ số giờ đó ở khối Budget. Lọc ở `BudgetService::costed` để summary, Cost over time, cảnh báo cùng một luật; cột Cost của Time by member cùng luật. Estimated không đổi. Đổi lựa chọn thì đặt lại `alerted`.
  - Asana: cấu hình Actual costs trong Budget (quy tắc 6 nếu thiếu add-on).
  - Đã xem Asana (2026-11-30): cùng bài ở bước 9; ảnh hộp Project budget settings có ô Included time entries (Billable hours…), chú thích "Choose what counts towards actual costs". Làm theo nhãn, chú thích và vị trí cạnh Actual.
  - Xong khi: ba lựa chọn cho số khớp nhau ở mọi nơi; mặc định không đổi số cũ.

- [x] 11. **Chỉ định người duyệt timesheet** † (`feat/timesheet-reviewers`; effort high)
  - Chốt: admin gán người duyệt cho từng người nộp như Asana; chưa gán thì vẫn là Chủ dự án như hiện tại. Thay quyết định "người duyệt là Chủ dự án" trong `07-thoi-gian-chi-phi.md`.
  - Chốt 2026-11-30: người được gán xem cả tuần, kể cả giờ ở dự án họ không tham gia; ở các dự án đó chỉ thấy số giờ và tên dự án, không thấy tên việc, không mở được việc (nới BR07.05).
  - Bối cảnh: `TimesheetService::people`, `canView`, `canReview`, `reviewers`, `review`, `decide`, `shown`. Có người gán thì Chủ dự án xem giờ dự án của mình như cũ nhưng không duyệt. Người được gán không gán chính mình; bị khóa thì quay về Chủ dự án; đổi người lúc tuần đang In review thì người mới duyệt.
  - Export, cột Timesheet ở Dashboard, Submit on behalf, Recall approval, Inbox theo cùng luật.
  - File: migration, `TimesheetService`, `TimesheetController`, Admin › Users, `timesheet.js`; BR07.05.
  - Asana: Admin console › Timesheets › reviewer, Time review (add-on có thể thiếu: quy tắc 6).
  - Đã xem Asana (2026-11-30): bản thử không có add-on; bài timesheets-and-budgets-add-on (Admin console › người dùng › Profile › Timesheet management › Reviewer; bảng Billable time and timesheets gán hàng loạt) và managing-timesheet-reviewers-and-approvals (Time review liệt kê người nộp của mình, xem giờ cả khi chưa nộp, To review › Approve, Reject, Recall approval). Làm theo: hộp Timesheet management chọn một Reviewer. Cố ý khác: cột ngay ở Admin › Users thay cho trang Profile; không gán hàng loạt; người duyệt không sửa giờ.
  - Xong khi: test người được gán, người thay, khóa tài khoản, không gán; không lộ giờ cho người khác.

### Đợt 4. Dùng hằng ngày

- [x] 12. **Tìm kiếm nội dung và bộ lọc** † (`feat/search-content`; effort high)
  - Chốt: tìm thêm trong mô tả, bình luận, message, page; lọc theo dự án, người phụ trách, trạng thái, hạn. Không có lưu tìm kiếm và trang kết quả riêng, trừ khi Asana dùng trang kết quả cho đúng phần này (hỏi người dùng).
  - Bối cảnh: `SearchController` chỉ `LIKE` tiêu đề, tối đa 20 mỗi nhóm; ô này còn dùng cho chọn việc cha, Timesheets Add task (`time`, `project`): không đổi các lối đó. Quyền: việc theo `Task::visibleTo`, page theo `PagePolicy::view` (kể cả chia sẻ qua link), message theo dự án, bình luận theo nơi chứa, bỏ biên bản meeting mình không thấy. Nội dung là HTML: tìm trên chữ thuần (`pages.content_text` đã có); mô tả, bình luận, message cần cách lọc thẻ không cho kết quả giả, chọn lúc làm và đo trên dữ liệu lớn.
  - File: `SearchController` (tách `SearchService`), `modules/search.js`, `components/app-shell`, test; BR04.05.
  - Asana: ô tìm kiếm, các tab kết quả, bộ lọc, đoạn khớp, phím.
  - Đã xem Asana (2026-11-30): ô thả xuống chỉ tìm tiêu đề (chip Tasks, Projects, People, More; Recents; Saved searches) và dòng "Enter to view all results". Khớp trong mô tả, bình luận chỉ ra ở **trang kết quả** `/search`: tiêu đề `"từ" search results`, tab theo loại kèm số (Tasks, Messages, Projects, Pages…; việc khớp bình luận nằm ở Tasks), hàng lọc Located, Assignee, Collaborators, Due date, More filters, Title only, Sort, View; bảng Task name, Assignee, Due date, Projects; không có đoạn khớp. Nút Filters trong ô mở biểu mẫu ngay tại chỗ: Type, Located (Anywhere, In any of these projects…), Status (All, Incomplete, Closed), Assigned to, Due date (Any date, Specific date, Yesterday, Today, Tomorrow, Within the last/next, Date range), Reset filters, Search (sang trang kết quả). Người dùng chọn trang kết quả như Asana (2026-11-30). Xem lại trang kết quả trước khi code: Sort có Relevance, Assignee, Project, Due date, Last modified, Creation time, Completion date, Likes; tab rỗng hiện kính lúp "There isn’t anything here", "Try clearing your filters or switching types to see more results", Adjust filters; ô tìm giữ từ khóa. Làm theo: tiêu đề, tab kèm số (Tasks, Messages, Projects, Pages), hàng lọc Located, Assignee, Due date, Status (Asana để trong More filters), Title only, Sort (Relevance, Due date, Last modified, Creation time), bảng Task name, Assignee, Due date, Projects, trạng thái rỗng, "View all results" và Enter. Cố ý khác: bộ lọc là ô chọn (select) thay vì popover; bấm việc mở ở nơi chứa thay vì panel trên trang; không lưu tìm kiếm, Collaborators, Tags, View khác List.
  - Cách lưu đã chọn: cột chữ thuần `tasks.description_text`, `comments.body_text`, `messages.body_text` ghi ở hook `saving` bằng `Html::plain` như `pages.content_text`, migration chạy bù.
  - Xong khi: test rò rỉ cho từng loại (người ngoài, đã rời, Trash, Only me), từ có `%`, `_`, dấu tiếng Việt; tốc độ đo và ghi lại.
  - Đã đo (2026-11-30, MySQL 8.4 máy dev): 20.000 việc (mô tả 80 từ) + 20.000 bình luận, một lần tìm (đếm 4 tab + 100 dòng) 0,2–0,55 s; chưa cần FULLTEXT.

- [x] 13. **Cập nhật trạng thái và Overview** † (`feat/project-status`; effort high)
  - Chốt: đặt trạng thái kèm bài viết, lịch sử, báo Inbox thành viên; tab Overview có mô tả dự án, vai trò thành viên, cập nhật gần nhất. Chưa có biểu đồ trong bài, mục nổi bật, nhắc hằng tuần.
  - Bối cảnh: `projects.status` và `ProjectController::status` đang là nhãn; bài cập nhật là bảng mới, nhãn hiện tại là của bài mới nhất. Vẫn cho đặt nhãn nhanh nếu Asana cho. Nội dung bài và mô tả lọc bằng `Html::safe`/`description`. View mới `overview` (một lần mỗi dự án, thêm vào bộ tab mặc định và migration thêm tab cho dự án cũ theo mẫu `2026_11_26_000300`). Xóa, sửa bài: người viết và Chủ dự án. Inbox loại `status`.
  - File: migration, model, `ProjectService`, `ProjectController`, `View`, `head.blade.php`, view Overview, `InboxService`, MCP `get_project`, `UpdateProjectTool`; BR04.01, BR03.03.
  - Asana: Set status › đăng cập nhật, trang cập nhật, lịch sử, tab Overview (mô tả, Project roles, Key resources: chỉ lấy phần đã chốt).
  - Đã xem Asana (2026-11-30): chọn trạng thái mở thẳng hộp soạn (không đặt nhãn nhanh), tiêu đề mặc định "Test - Nov 30", Summary, Next steps; menu có Last update; hộp Status of X; Overview hai cột. Làm theo. Trạng thái: xong trên nhánh, **chưa gộp `main`** (gộp cùng đợt 4, 5).
  - Cố ý không làm: bình luận và cảm xúc ở bài, mục nổi bật, nháp, nhắc hằng tuần, Key resources, Milestones, Portfolio.
  - Xong khi: test quyền, lưu trữ chỉ đọc, Trash và Undo; tab mới không phá tab cũ, mẫu dự án.

- [x] 14. **Import CSV mở rộng** † (`feat/csv-import`; effort high; sau bước 5, 6)
  - Chốt: thêm cột field có sẵn, Start date, Parent task, Estimated time; tạo dự án mới từ CSV. Không tự tạo field.
  - Bối cảnh: `CsvService` (`TARGETS`, `GUESS`, `check`, `createTask`); tệp Kairo xuất phải nhập lại được: Start date, cột tên cách nhóm, Estimated time (giờ thập phân), Parent task theo tên. Trùng tên việc cha, việc cha đứng sau, việc cha là việc con: báo lỗi theo dòng. Giới hạn 500 dòng, 1 MB giữ. Field access kiểm mọi cột field. Giá trị option lạ: theo Asana lúc xem. Tạo dự án mới nằm cùng lô Undo hay không: Undo xóa luôn dự án vừa tạo.
  - File: `CsvService`, `ProjectController`, `shared/import-dialog`, `modules/projects.js`, hộp New project; BR13.14, BR13.13.
  - Asana: CSV importer (Create project › Import, Add via CSV), bước ghép cột, xem trước, báo lỗi.
  - Đã xem Asana (2026-11-30, dự án Test: Actions › Import › CSV hai lần, Create project › Import): tải tệp xong hiện ngay bảng xem trước "Importing N rows as tasks", Make changes cho đổi đích bằng menu ở đầu từng cột; mỗi đích có dòng gợi ý ("Values must be in date format", "Values must be names of tasks", "Use time format … (x, xx:yy, x hr y min, xh ym)", "Values must match single-select options") và bị tắt khi giá trị của cột không khớp hoặc "Already mapped to another column"; "N column ignored" mở danh sách chọn cột; cột lạ được tạo thành field mới (Single-select, Multi-select, Text); Estimated time 2.5 thành 2h 30m; Subtask of chỉ nhận tên việc trong tệp; Create project › Import: "First, tell us about your project" (Project name, Privacy, Select file to import) rồi cùng trình nhập. Làm theo: tên đích Start date, Estimated time, Subtask of; gợi ý giá trị dưới ô ghép; các dạng giờ; option phải khớp; Subtask of trong tệp; nút Select file to import khi tạo dự án. Cố ý khác: giữ hộp hai cột và báo lỗi từng dòng của Kairo (BR13.14) thay vì tắt cả cột; không tự tạo field, option (đã chốt); không có Privacy (dự án Kairo luôn riêng thành viên).
  - Xong khi: xuất rồi nhập lại bằng tệp Kairo giữ đủ cột trên; thử tệp xuất từ Trello, ClickUp; test quyền, Undo.

### Đợt 5. Việc lớn

- [x] 15. **Mẫu dự án có việc** (`feat/template-tasks`; effort high; sau bước 5, 6)
  - Chốt: lúc lưu chọn có chép việc, việc con, mô tả, phụ thuộc, hạn tương đối; tạo dự án thì chọn ngày bắt đầu để hạn tự tính, không chọn thì để trống hạn. Không chép người phụ trách; mẫu vẫn của riêng người lưu. Thay quyết định 2026-11-05 (mẫu không chép việc).
  - Bối cảnh: `TemplateService::saveProject`, `apply` lưu JSON `content`; mẫu cũ phải chạy nguyên. Mốc chuẩn khi lưu: theo Asana lúc xem (ngày bắt đầu dự án; Kairo chưa có thì ngày sớm nhất của việc). Giữ khoảng ngày bắt đầu–hạn, giờ hạn, lặp lại, ước tính, section, thứ tự, giá trị field (id option giữ; People bỏ). Cuối tuần theo Work days. Việc đã xong và việc trong Trash không chép. Mô tả có ảnh hay tệp: không chép tệp, bỏ ảnh. Mọi thành viên kể cả Chỉ xem lưu được mẫu: nội dung chỉ gồm thứ họ xem được; field bị khóa vẫn chép giá trị.
  - File: `TemplateService`, `TemplateController`, `ProjectService`, hộp New project và Save as template; BR03.08.
  - Asana: Save as template, trình sửa mẫu, ngày tương đối, Use template.
  - Đã xem Asana (2026-11-30, dự án Test: Actions › Save as template, trình sửa mẫu, Use template, Create project): Save as template mở trang New template (Title of template, Select a team, Template access, Create template) kèm ghi chú "The following will not be copied to your templates: Apps, any completed tasks, Notes & Dashboard tab contents", không có lựa chọn chép gì; mẫu giữ section, việc, việc con, ước tính, giá trị field, mốc, bỏ người phụ trách; hạn hiện tương đối "N days after" / "On project start date", sửa bằng ô "Due date [n] days [after]", "Due date rule: After project start date"; Use template: New project (Template, Project name, Privacy, Share with) và "Choose a start date for your project" mặc định hôm nay, dòng "Tasks will be scheduled from Today to Dec 8."; "6 days after" từ T2 30/11 thành 8/12 (đếm ngày làm việc, bỏ cuối tuần). Làm theo: chép việc chưa xong, việc con, ước tính, field (bỏ People), không người phụ trách; ngày lưu thành số ngày sau ngày bắt đầu dự án; New project có ô ngày bắt đầu mặc định hôm nay và dòng "Tasks will be scheduled from … to …"; đếm theo Work days của dự án gốc. Cố ý khác: giữ hộp Save as template nhỏ của Kairo, thêm ô chọn "Include tasks" (chốt: lúc lưu chọn có chép việc); không có trình sửa mẫu, Team, Template access (mẫu Kairo là của riêng người lưu, sửa bằng cách lưu lại cùng tên); xóa ô ngày bắt đầu thì việc không có hạn (chốt).
  - Xong khi: test mẫu cũ, hạn qua cuối tuần và năm nhuận, phụ thuộc, việc con, múi giờ, giới hạn số việc (chốt lúc làm, đề xuất 500).

- [x] 16. **Tab Workload trong dự án** † (`feat/workload`; effort high)
  - Chốt: mỗi người một hàng theo tuần, cộng Estimated time so với giờ làm việc, vượt thì tô đỏ; chỉ tính việc của dự án đang mở (không theo Q22 nhiều dự án).
  - Bối cảnh: tool `get_workload` chỉ là kế hoạch của **chính người gọi**, không dùng lại được cho nhóm. Lấy Q26, Q27 của kế hoạch chi phí gác lại: chia đều ước tính trên ngày làm từ bắt đầu tới hạn, không có ngày bắt đầu thì dồn ngày hạn; việc con theo người phụ trách của nó; việc chưa giao một hàng Unassigned; việc chưa hạn hoặc chưa có ước tính nêu số và mở danh sách. Sức chứa từ `working_hours` của từng người, ngày Out of office hiện theo Asana (Asana không trừ, chốt lúc xem). Chỉ việc chưa xong, trừ mốc. Không lộ khối giờ, kế hoạch riêng của người khác.
  - Kéo đổi người, ngày: chỉ làm khi Asana có và người xem được sửa; không thì chỉ xem.
  - File: `View` (kiểu `workload`, một lần mỗi dự án, thêm bằng nút +), `WorkloadService` hoặc hàm thuần ở trình duyệt, `view-workload.js`, `shared/task-view`, test, `*.check.mjs`.
  - Asana: tab Workload của dự án và Portfolio (gói A có thể thiếu: quy tắc 6).
  - Đã xem Asana (2026-11-30, dự án Test: + › Other › Workload "See how busy your team is based on tasks and subtasks"; giao 2 việc cho mình): thanh công cụ Add task, ‹ Today ›, No date (N) mở khung "Tasks with no due dates" theo section, zoom Days (large/small), Weeks, Months, Filter, Sort, Group, thước đo Task count / Percent allocation / Estimated time / Actual time / Cost, Options; lưới ngày, cuối tuần tô nền, vạch hôm nay; hàng Total tasks / Total hours, hàng từng người (mở ra thấy thẻ việc "2.5h Import A, Due Saturday"), Unassigned; chọn Estimated time thì hỏi Set capacity ("Maximum Estimated time per person per week", mặc định 40:00, Apply to everyone); ước tính của việc không có ngày bắt đầu đặt vào ngày hạn. Làm theo: tên tab, gợi ý, Total hours, hàng người mở xem việc, Unassigned, ‹ Today ›, danh sách việc không có hạn; sức chứa theo tuần, vượt tô đỏ. Cố ý khác (chốt): cột theo tuần, chỉ đo Estimated time, sức chứa lấy từ Working hours của từng người thay vì Set capacity; thêm No estimate (N); chưa có kéo đổi người, ngày (chỉ xem).
  - Xong khi: test chia giờ qua cuối tuần, giờ làm, múi giờ, việc con, Unassigned, quyền xem; tải nhanh với 500 việc.

## Cần người dùng

- Đăng nhập Asana trong cửa sổ Playwright khi agent báo; có tài khoản thứ hai để xem vai trò Commenter thì càng tốt.

## Rủi ro

- **Quyền (bước 1, 6, 8, 11, 12):** sót một đường ghi là lộ hoặc lách quyền. Giảm bằng test theo ma trận vai trò và `security-reviewer`.
- **Vai trò mới (bước 8):** nhiều chỗ ngầm hiểu "không phải Viewer là làm được việc"; đổi sang danh sách cho phép trước khi thêm vai trò.
- **Xung đột page (bước 4):** báo nhầm khi gõ nhanh làm hỏng trải nghiệm, nên E2E gõ nhanh là tiêu chí bắt buộc.
- **Số đã báo (bước 2, 9, 10):** Contribution đổi số cho dự án cũ; budget mặc định không đổi.
- **Asana đổi giao diện hoặc thiếu gói:** theo quy tắc 6, không đoán.
- **Migration:** tất cả chỉ thêm; sao lưu CSDL trước khi deploy.
