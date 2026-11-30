# Tổ chức việc
Cập nhật: 2026-11-28 · Route: `routes/modules/organize.php`, `routes/modules/search.php`

## Quy tắc
- **BR09. Section.** Section là option của field hệ thống Section (`fields.system_key = section`): mỗi người dùng một field cho My tasks (tạo khi đăng ký), mỗi dự án một field (tạo khi tạo dự án). Thứ tự option là thứ tự section; field này không xóa, không đổi tên được. Section mặc định: My tasks `Recently assigned`, `Do today`, `Do next week`, `Do later` (`Field::MY_SECTIONS`); dự án Blank `To do`, `Doing`, `Done` (`Field::PROJECT_SECTIONS`); dự án từ mẫu lấy section của mẫu. Section của My tasks là riêng từng người; section của dự án do Biên tập trở lên quản lý, cả nhóm cùng thấy. Luôn còn ít nhất một section. Xóa section thì việc trong đó chuyển về section đầu tiên (giá trị field không có khóa ngoại nên ứng dụng tự dời, trong một lô có Undo). Việc vào My tasks không qua một nhóm (được giao, từ lịch, email, Import) vào section đầu của My tasks; việc mới trong dự án vào section được chọn hoặc section đầu. Section chỉ là cách sắp xếp, không đổi trạng thái, dự án hay hạn (kéo sang section tên Done không tự hoàn thành). Việc dự án có hai section độc lập: section trong dự án (chung) và section trong My tasks của người phụ trách (riêng). Không có thao tác đổi thứ tự section; section mới đứng ngay sau section được chọn (hoặc cuối).
- **BR10. Field.** Field thuộc đúng một chủ: một người dùng (field cá nhân, tạo ở My tasks) hoặc một dự án; tên không trùng trong cùng chủ (không phân biệt hoa thường), option trong một field không trùng tên. Sáu kiểu: Single-select, Multi-select (option có tên, màu 1–16), Number, Text, Date, People; kiểu không đổi sau khi tạo. Field **People** (2026-11-30, như Asana): chọn một hay nhiều thành viên dự án (kể cả Chỉ xem); field cá nhân chọn mình và người đang chung dự án. Được chọn không thêm quyền, không thành người phụ trách, không gửi thông báo. Người rời dự án: giá trị cũ giữ ("(former member)"), không chọn mới được. Ô List hiện avatar, panel hiện chip tên. Lọc: contains any, contains all, does not contain any, does not contain all, is empty, is not empty, có mục Me (mỗi người xem view tự ra mình); sắp xếp theo tên; nhóm (List, Gantt, không có ở Board) mỗi người một nhóm, việc nhiều người thì nhóm theo đúng tổ hợp đó, cuối là Nobody; kéo vào nhóm đặt đúng tổ hợp. CSV ghi tên nối "; "; MCP dùng mảng id người; mẫu dự án không chép người, kể cả trong bộ lọc của tab. Field Number có **định dạng** (`fields.format`, như Asana): Number, Percent, Currency (VND, USD, EUR) kèm 0–6 số lẻ, hoặc None (hiện nguyên số; field cũ là None); chỉ đổi cách hiện (ô, card Board, dòng tổng, lịch sử), giá trị lưu, CSV, MCP vẫn là số, 50 ở field Percent hiện 50%. Story points không có định dạng. Mẫu field, mẫu dự án giữ định dạng. **Lọc**: Number (is, is not, is greater than, is less than, is between, is empty, is not empty), Text (contains, does not contain không phân biệt hoa thường, is empty, is not empty); việc không có giá trị không bao giờ khớp so sánh, nhưng vẫn ở lại với is not, does not contain. Field cá nhân chỉ chủ thấy và chỉ đặt được trên việc chủ đang phụ trách (kể cả việc dự án); người khác không thấy gì. Field dự án mọi thành viên thấy, Biên tập trở lên thêm, sửa, xóa. Xóa field thì giá trị của nó trên mọi việc bị xóa (có Undo); bỏ một option thì việc đang chọn option đó thành trống. Chuyển việc sang dự án khác thì bỏ giá trị field của dự án cũ (kể cả Story points). Field hệ thống Section và Story points không xóa, không đổi tên. **Field access**: Chủ dự án đặt cho mỗi field dự án (kể cả Story points, trừ Section; `fields.edit_access`, `fields.editor_ids`) và cho ba cột có sẵn Assignee, Due date, Estimated time (`projects.column_access`; Name không có) ai sửa được: Mọi thành viên (mặc định), Chỉ Chủ dự án, hoặc Chủ dự án và các Biên tập được chọn (người được chọn phải là Biên tập; Chỉ xem không bao giờ). Giới hạn áp cho giá trị trên việc (đặt và bỏ; tạo việc trong nhóm của field bị khóa thì việc không nhận giá trị nhóm; Due date gồm Start date, giờ, Repeats) và với field còn cho định nghĩa (tên, option, xóa); cột có sẵn chỉ khóa giá trị. Máy chủ kiểm ở mọi đường ghi qua `Field::editableBy`; dời theo phụ thuộc, nhân bản việc, chuyển dự án, Undo của chính mình là việc của hệ thống nên không bị chặn. Người không có quyền thấy ổ khóa kèm lý do ở ô và tiêu đề cột. Field cá nhân không có Field access; mẫu dự án không chép Field access.
- **BR11. View (tab).** Mỗi tab là một dòng `views` thuộc My tasks của một người hoặc một dự án. Kiểu: List, Board, Calendar, Documents, Page, Dashboard, Meetings; chỉ ở dự án thêm Gantt (kiểu `timeline`, trước 2026-11-28 tên Timeline; migration `2026_11_29_000200` đổi tên tab cũ), Messages, Embed. List, Board, Calendar, Gantt, Documents, Page, Embed thêm được nhiều lần; Dashboard, Messages, Meetings tối đa một tab và không có cấu hình. Luôn còn ít nhất một List. Tab tạo sẵn: My tasks List, Board, Calendar, Dashboard, Documents, Meetings; dự án List, Board, Gantt, Calendar, Dashboard, Documents, Messages, Meetings; một tab mặc định mỗi nơi (không còn thì List đầu tiên). Xóa tab chỉ bỏ cách hiển thị, không xóa việc, tài liệu, message: tab một-lần luôn còn trong menu "+" (đã là tab thì ghi "Already a tab", bấm mở tab đó); tab Page bỏ ghim thì ghim lại từ Documents. Thêm, đổi tên, xóa, đổi thứ tự, đặt mặc định (chỉ dự án) có hiệu lực ngay; ở dự án do Biên tập trở lên (dự án chưa lưu trữ). Cấu hình (`views.config`: lọc, sắp xếp nhiều cấp, nhóm và nhóm con kèm chiều và ẩn nhóm rỗng, cột và độ rộng, việc con thu gọn/mở, zoom, tùy chọn Board, Timeline, Calendar, link Embed): ở My tasks lưu ngay mỗi khi đổi; ở dự án mọi thay đổi (kể cả độ rộng cột, ẩn cột, zoom) là bản nháp trên trình duyệt người đang xem tới khi Biên tập trở lên bấm Save view, khi đó mọi thành viên thấy; đổi rồi trả lại như cũ thì nút tự ẩn (so sâu). Revert to last save bỏ bản nháp; Save as a new tab đưa bản nháp sang tab mới cùng kiểu, tab đang xem về bản đã lưu. Link Embed lưu thẳng, không qua Save view. Không có nhân bản tab hay icon riêng của tab. Board chỉ nhóm theo Sections hoặc một field single-select. View nhắc tới field đã xóa thì bỏ cột và bộ lọc đó, sắp xếp và nhóm về mặc định. Không lưu lên máy chủ: ô tìm theo tên, nhóm thu gọn (nhớ trong trình duyệt theo nơi, `localStorage` `kairo.collapsed.<my|id dự án>`), mũi tên mở việc con (nhớ theo tab, `kairo.subflip.*`), "chỉ hiện tên" của Timeline (theo nơi, `kairo.tlNarrow.*`). Độ rộng cột List: cột thường 80–600px, Name 240–800px (chưa kéo thì tự giãn); giá trị ngoài khoảng được đưa về khoảng. Gantt (2026-11-29): kéo mép tiêu đề Name và từng cột của bảng trái, bấm đúp để về mặc định (Name 272px), lưu ở `config.timeline.widths` cùng khoảng như List.
- **BR12. Export CSV.** Rows = Current view thì xuất các việc khớp bộ lọc đang xem (kể cả bản nháp ở dự án), All tasks thì thêm mọi việc cấp trên còn lại của nơi đó (My tasks: việc mình phụ trách) mà người xem thấy; Columns = Shown thì các cột đang hiện, All thì thêm mọi cột còn lại; Include subtasks (mặc định tắt) thì việc con thành dòng riêng ngay dưới việc cha kèm cột Parent task. Ở My tasks, việc con mình phụ trách luôn là dòng riêng như trên List (BR04), không lặp khi việc cha cũng là của mình. Giữ thứ tự đang hiện, xuất cả việc đã xong chưa nạp. View đang nhóm thì thêm cột tên cách nhóm ngay sau Name (nhóm con: "Nhóm › Nhóm con"), việc con theo nhóm của việc cha. Không xuất Planned; Estimated time, Actual time xuất bằng số giờ (1.5). Máy chủ kiểm quyền từng id gửi lên (việc ngoài nơi đó bị bỏ) và tự dựng tệp: UTF-8 có BOM, dấu phẩy, dòng CRLF, ngày giờ `YYYY-MM-DDTHH:mm` theo múi giờ người dùng, field nhiều giá trị nối bằng "; "; ô bắt đầu bằng `=`, `+`, `-`, `@`, Tab, CR được thêm `'` ở đầu (chống CSV injection). Tên tệp `<slug nơi xuất>-<ngày>.csv`; không có việc nào vẫn xuất dòng tiêu đề.
- **BR22. Custom order.** Mỗi việc có hai thứ tự: `tasks.position` trong dự án (chung, Biên tập trở lên đổi) và `tasks.my_position` trong My tasks của người phụ trách (riêng; việc cá nhân chỉ dùng thứ tự này); kiểu `double`, kéo vào giữa hai việc lấy số ở giữa. Thứ tự dùng chung cho mọi view của cùng nơi. Kéo dòng, thẻ hay phím Ctrl+↑/↓ chỉ đổi thứ tự khi Sort là Custom order (cấu hình `sort = []`); sort khác thì toast nhắc xóa sort. Kéo sang nhóm khác đổi cả giá trị nhóm lẫn thứ tự. Việc con có thứ tự riêng trong việc cha (dùng lại `position`). Đổi thứ tự không ghi nhật ký. *(Mã BR22 của báo cáo; README xếp BR20–22 vào `tai-lieu.md` nhưng BR22 là quy tắc của module này.)*
- **BR59. Tìm kiếm thanh trên.** Chỉ trả thứ người dùng được xem: việc theo `Task::visibleTo` (thành viên dự án, hoặc chủ việc cá nhân), dự án mình là thành viên, người là mình và người chung dự án. Tìm theo tiêu đề (việc), tên (dự án), tên hoặc email (người) bằng `LIKE` có thoát `\ % _`; lọc từ 1 ký tự, `q` tối đa 100 ký tự; tối đa 20 mục mỗi nhóm (hiện 5, "Show more" mở tới 20). Có chip loại mà chưa gõ chữ thì liệt kê cả loại: Tasks là việc chưa xong giao cho mình ("My open tasks"), Projects A-Z với dự án lưu trữ xuống cuối, People. Việc đã xong xếp sau, mới tạo trước.
- **BR60. Phím tắt.** Phím điều hướng và phím một chữ chỉ chạy khi không đang gõ (ô nhập, editor, danh sách @mention) và không có hộp thoại, menu, popover đang mở. Tab+phím là giữ Tab rồi bấm phím; Tab vẫn chuyển ô như thường. Giữ phím (key repeat) không lặp lại thao tác hoàn thành, lưu trữ, mở. Khi thanh "Selected tasks" đang hiện, Tab+D/M/A/P/Del tác động lên các việc đã chọn; không thì lên việc đang mở trong panel. Phím chỉ thực hiện được điều người dùng có quyền làm bằng tay.

## Use case
### UC11. Xem việc qua view; tìm, lọc, sắp xếp, nhóm; kéo thả
- Tác nhân: Người dùng (My tasks); Chỉ xem trở lên (xem view dự án); Biên tập trở lên (kéo thả, đổi thứ tự ở dự án) · Tiền điều kiện: đã đăng nhập; với dự án là thành viên.
- Luồng chính:
  1. Người dùng mở My tasks (`GET /my-tasks?view=`) hoặc một dự án, chọn một tab. My tasks gom việc mình phụ trách ở mọi dự án và việc cá nhân (việc con có hàng riêng, nhãn `‹ việc cha`); dự án hiện việc cấp trên, việc con nằm dưới việc cha.
  2. Hệ thống nạp một lần mọi việc chưa xong và trang đầu 50 việc đã xong (`MyTasksService::state`, `window.taskState`); lọc, sắp xếp, nhóm chạy trên trình duyệt. Còn việc đã xong chưa nạp thì có nút Load more completed tasks.
  3. Người dùng gõ ô tìm theo tên; chọn Quick filters (Incomplete, Completed, Just my tasks ở dự án, Due this week, Due next week) hoặc Add filter (hoàn thành, Project/Assignee, các ngày, Created by, Task type, field select và date; toán tử is, is not, is empty, is not empty, ngày thêm is between, is not between); Sort nhiều cấp (các ngày, Alphabetical, Project/Assignee, field trừ Multi-select; bấm tiêu đề cột: tăng, giảm, tắt); Group và nhóm con (Sections, các ngày, Assignee/Project, Created by, field single-select, None; chiều, ẩn nhóm rỗng).
  4. Hệ thống hiện kết quả; lưu cấu hình theo BR11.
- Rẽ nhánh:
  - 3a. Board: cột là section hoặc option của field single-select; nhóm con là swimlane cắt ngang mọi cột (có cả hàng, ô trống để thả thẻ; gấp mở hàng; mỗi ô có Add task). Kéo thẻ sang cột, ô khác đổi section hoặc giá trị field, không đổi trạng thái (BR09). Layout options: Card size, Color columns, Wrap task name, Subtasks, field trên thẻ.
  - 3b. Calendar (Week mặc định hoặc Month): việc theo hạn, có ngày bắt đầu thì thành dải, mốc hình thoi. Week lật từng tuần, không cuộn. Month cuộn dọc liên tục như Asana: tên tháng trên thanh công cụ là tháng của Chủ nhật tuần đang ở đầu khung; ‹ › đưa tuần có ngày 1 của tháng trước/sau lên đầu; Today đưa tuần hôm nay lên đầu; ngày 1 ghi tên tháng ("December 1"); hàng tuần cao cố định đủ 4 việc và "N more", "N more" mở cả hàng tuần, "Show less" thu lại; trang chỉ giữ 18 tuần quanh chỗ đang xem. Kéo sang ngày khác dời ngày bắt đầu và hạn cùng số ngày, giữ giờ hạn; thả từ khay No date (việc chưa xong) thì đặt hạn; Add task theo ngày. Không có Sort, Group; Layout options: Color tasks by, thu hẹp cuối tuần. Ở dự án không hiện việc con.
  - 3c. Gantt (chỉ dự án, như Gantt của Asana): bảng trái (Name kèm người phụ trách, bấm để giao; Dates, Duration, Blocked by, Blocking; bấm chỗ trống của hàng mở panel) và thanh từ ngày bắt đầu tới hạn, gom theo Group của view, ngoặc xám của nhóm; zoom Days, Weeks, Months, Quarters, Half-year, Years (menu và nút − +; đổi zoom giữ ngày ở giữa; trục dài theo ngày của các việc; Weeks ghi số tuần ISO "W52" trước khoảng ngày, tuần vắt sang tháng sau ghi tên tháng "Nov 30 – 6"; Days, Weeks, Months tô xám Thứ Bảy, Chủ nhật, Months thêm vạch mờ mỗi thứ Hai); kéo thân thanh dời cả hai ngày, kéo hai đầu đổi từng ngày (mốc chỉ kéo cả hình thoi); bấm lưới trên hàng chưa có ngày để đặt ngày; kéo chấm nối phụ thuộc, bấm mũi tên để gỡ, mũi tên đỏ khi xung đột (UC08); không có khay No date (Asana Gantt cũng không, việc chưa có ngày đặt ngày ngay trên hàng); chuột phải mở menu việc; việc con là hàng đầy đủ dưới việc cha (mũi tên mở/gấp, Add subtask), việc cha giữ ngày riêng, việc con được lố ngày việc cha. Layout options chỉ có Color tasks by. Options › Dependency settings (lưu theo view, trừ dời theo phụ thuộc là cài đặt dự án): Auto-schedule tasks (mặc định tắt; việc mới thêm trên Gantt bắt đầu ngày sau hạn của việc cuối nhóm (việc ngay trên khi không Sort), nhóm trống thì từ hôm nay, dài 3 ngày, chỉ tính thứ Hai–thứ Sáu khi dự án dùng ngày làm việc; việc trên không có ngày thì việc mới cũng không; không áp dụng cho mốc và khi nhóm theo ngày; khi đang gõ ở hàng Add task, hàng đó hiện ngày sẽ nhận và một thanh mờ trên lưới), Highlight critical path (viền cam các việc và mũi tên nối liền tới việc kết thúc muộn nhất, không có ngày trống giữa hai việc; vạch cam ở ngày kết thúc), Baseline (nút mở bộ chọn ngày chung, chỉ chọn được hôm nay trở về trước; thanh xám mỏng dưới thanh thật, hình thoi xám cho mốc, là ngày của việc lúc hết ngày đó theo múi giờ người xem, dựng lại từ `audit_logs`; việc tạo sau ngày đó hay đang trong Trash không có; Clear, Show baseline), cách dời theo phụ thuộc (Đợt 16).
  - 3d. List khi nhóm theo section hoặc field single-select: kéo dòng sang nhóm khác đổi giá trị đó; dòng Add task của nhóm tạo việc mang giá trị đó. Thả vào nửa giữa một hàng (chỉ một việc) thì việc thành việc con của hàng đó.
  - 3e. Sort là Custom order: kéo dòng (List, bảng trái Timeline) hoặc thẻ (Board) đổi thứ tự (BR22); sort khác thì toast nhắc. Việc con: kéo lên hàng việc con cùng cha để đổi thứ tự, sang việc con của cha khác là đổi cha.
  - 3f. Không dùng chuột kéo thả: tay nắm ⋮⋮ có Move up / Move down; đổi section bằng ô chọn trong panel; đổi ngày bằng bộ chọn ngày; phím tắt (UC46).
  - 3g. Chọn nhiều (List, Board, Timeline): Ctrl/Cmd+click thêm hoặc bỏ, Shift+click chọn dải (List, Timeline; Board Shift+click mở panel); hàng chọn nền xanh, panel đóng; bấm chỗ khác hoặc chuột phải thì bỏ chọn. Bấm một việc thì hàng đó được tô (con trỏ phím tắt) và giữ như Asana: đóng panel, bấm vùng trống, nút của view, Esc vẫn tô; chỉ đổi khi bấm việc khác, bấm Add task (bỏ tô) hoặc đổi view (2026-11-29). Thanh nổi "n tasks selected": Create dependencies (Timeline), chuyển section hoặc dự án, giao người, đặt hạn, xóa, Mark complete, Copy task links; mỗi thao tác một toast Undo. Kéo một việc đang chọn thì cả nhóm đổi section, field hoặc thứ tự (việc con ở dự án không đi theo khi đổi section).
  - 3h. Timeline kéo một thanh đang chọn: cả nhóm dời cùng số ngày, lưu một lần (`PATCH /tasks/dates`); phụ thuộc bị ngược, khối giờ sắp tới kết thúc sau hạn mới (BR25) hoặc máy chủ từ chối một việc thì không việc nào dời; toast "n tasks rescheduled" kèm Undo.
  - 3i. Mở link `?task=<id>` thì mở panel việc đó.
- Ngoại lệ:
  - 2a. View nhắc tới field đã xóa: bỏ cột và bộ lọc, sắp xếp và nhóm về mặc định (BR11).
  - 3j. Field nhóm bị khóa bằng Field access: kéo, phím không đổi nhóm, toast lý do (BR10).
  - 3k. Chỉ xem: không kéo, không đổi thứ tự; gọi thẳng thì 403.
  - 4a. Không việc nào khớp: "No tasks match these filters" kèm Clear filters.
- Liên quan: BR05, BR06, BR08, BR09, BR11, BR22, BR25, FR09–FR11, FR13–FR15; Màn hình: My tasks, Chi tiết dự án (List, Board, Calendar, Timeline).

### UC12. Quản lý tab view, Options, Save view
- Tác nhân: Người dùng (My tasks); Biên tập trở lên (tab dự án); Chỉ xem (chỉ đổi tạm) · Tiền điều kiện: đang mở My tasks hoặc một dự án.
- Luồng chính:
  1. Người dùng bấm "+" và chọn kiểu view (BR11).
  2. Hệ thống tạo tab ngay sau thao tác (`POST /views`) và mở ô đổi tên; người dùng gõ tên, Enter. Page tạo page mới và ghim; Embed mở panel Embed.
  3. Người dùng mở Options: Show/hide columns (kéo đổi thứ tự cột), Filters, Sorts, Groups, Subtasks, Layout options, Zoom; ở List có Export CSV (UC15), ở dự án có Import CSV (UC21).
  4. My tasks: hệ thống lưu ngay. Dự án: hiện cụm Save view (thanh công cụ và cuối panel Options); người dùng bấm Save view.
  5. Hệ thống lưu `views.config` (`PATCH /views/{key}` kèm version); mọi thành viên thấy cấu hình mới.
- Rẽ nhánh:
  - 1a. Bấm tab đang mở: Rename, Remove, Set as default (dự án); kéo tab đổi thứ tự (`PUT /views/order`).
  - 1b. Chọn kiểu một-lần khi đã là tab: "Already a tab", bấm vào mở tab đó.
  - 4a. Menu của Save view: Revert to last save bỏ bản nháp; Save as a new tab (trừ Page) tạo tab mới mang bản nháp rồi mở ô đổi tên.
  - 2a. Embed: dán link YouTube, Vimeo, Google Docs/Sheets/Slides, Figma, Canva, Loom, Save; máy chủ đổi sang link nhúng (`POST /embeds/check`), hiện trong khung `sandbox`, có View source, Delete embed link.
- Ngoại lệ:
  - 1c. Remove tab List cuối cùng: toast "Keep at least one List view"; máy chủ cũng từ chối (422). Thêm tab một-lần thứ hai hoặc Timeline/Messages/Embed ở My tasks: 422.
  - 2b. Link Embed khác các nguồn trên: "That link doesn't seem to be working…".
  - 4b. Chỉ xem (hoặc dự án lưu trữ): không có Save view; thay đổi chỉ trên trình duyệt của mình.
  - 5a. Người khác vừa đổi danh sách tab (version lệch): 409, trang lấy lại cả danh sách, bản nháp chưa lưu bị bỏ, toast "Someone else changed these tabs…". Thêm tab không kiểm version.
- Liên quan: BR11, FR12; Màn hình: thanh tab, panel Options, panel Embed.

### UC13. Thêm, đổi tên, xóa section
- Tác nhân: Người dùng (My tasks); Biên tập trở lên (dự án) · Tiền điều kiện: view nhóm theo Sections (List, Board, Timeline).
- Luồng chính:
  1. Người dùng bấm Add section (cuối danh sách) hoặc Add section below/after trong menu của section, gõ tên, Enter.
  2. Hệ thống thêm option vào field Section ngay sau section đó (`POST /fields/{field}/options`, không kiểm version: hai người cùng thêm thì cả hai còn).
  3. Người dùng bấm vào tên section (hoặc Rename section) để đổi tên tại chỗ; hệ thống lưu ngay (`PATCH /fields/{field}/options/{option}` kèm version).
- Rẽ nhánh:
  - 3a. Delete section: việc trong đó chuyển về section đầu còn lại, xóa option (`DELETE …/options/{option}`), toast Undo (BR09, BR40).
- Ngoại lệ:
  - 1a. Tên rỗng: bỏ, không tạo. Tên trùng section khác: 422 "Two options have the same name."
  - 3b. Xóa section cuối cùng: toast "Keep at least one section"; máy chủ cũng từ chối.
  - 3c. Người khác vừa đổi section (version lệch): 409, trang tải lại danh sách, toast.
- Liên quan: BR09, BR40, BR41 (section xóa không vào Trash, chỉ Undo ngay), FR15; Màn hình: My tasks, Chi tiết dự án.

### UC14. Thêm, sửa, xóa field; Field access
- Tác nhân: Người dùng (field cá nhân); Biên tập trở lên (field dự án); Chủ dự án (Field access) · Tiền điều kiện: đang ở My tasks hoặc dự án.
- Luồng chính:
  1. Người dùng bấm "+" cuối hàng tiêu đề của List, chọn một trong sáu kiểu hoặc một mục trong Saved fields (mẫu mình đã lưu; field cùng tên đã có ở nơi này không hiện lại).
  2. Người dùng nhập tên và, với kiểu select, các option kèm màu.
  3. Hệ thống kiểm tên không trùng trong cùng chủ, tạo field (`POST /fields`); field thành một cột ẩn hiện được.
- Rẽ nhánh:
  - 1a. Menu `∨` của cột → Edit field: đổi tên, thêm, sửa, bỏ option; việc đang chọn option bị bỏ thành trống, có Undo (BR10).
  - 1b. Delete field: xác nhận; hệ thống xóa field cùng giá trị trên mọi việc, toast Undo (BR40).
  - 1c. Save to my fields: lưu tên, kiểu, option kèm màu thành mẫu của mình (`field_templates`, `POST /field-templates`); trùng tên (không phân biệt hoa thường) thì cập nhật mẫu. Mẫu chỉ người lưu thấy, dùng được ở My tasks và mọi dự án; ✕ trong Saved fields xóa hẳn mẫu (field đã tạo không đổi).
  - 1d. Field access and permissions (Chủ dự án, menu cột của field dự án hoặc cột Assignee, Due date, Estimated time): chọn mức (BR10), Save (`PUT /fields/{field}/access`, `PUT /projects/{project}/columns/{key}/access`).
- Ngoại lệ:
  - 3a. Tên trùng: 422 "A field with this name already exists."
  - 1e. Section, Story points: không đổi tên, không xóa (422). Không có lựa chọn đổi kiểu.
  - 1f. Lưu mẫu tên Section hoặc Story points: báo đã có ở mọi dự án; quá 50 mẫu: báo lỗi, mời xóa bớt.
  - 1g. Field bị khóa với mình: ô và tiêu đề cột hiện ổ khóa, sửa thì 403. Field access chọn người không phải Biên tập: 422 "Pick editors of this project."
- Liên quan: BR10, BR40, FR16; Màn hình: hộp Add field / Edit field, hộp Field access, List.

### UC15. Xuất danh sách việc ra CSV
- Tác nhân: Người dùng (My tasks); Chỉ xem trở lên (dự án) · Tiền điều kiện: đang mở một tab List.
- Luồng chính:
  1. Người dùng mở Options, chọn Export CSV; hộp Export hỏi Rows (Current view (with filters) / All tasks), Columns (Shown columns / All columns), Include subtasks; bấm Export.
  2. Trình duyệt gửi `POST /tasks/export` với id việc theo thứ tự đang hiện (`ids`), khóa cột (`cols`) và, khi view đang nhóm, tên nhóm của từng việc.
  3. Máy chủ kiểm quyền, lấy lại việc từ CSDL và dựng tệp theo BR12.
  4. Trình duyệt tải tệp.
- Ngoại lệ: 2a. Không có việc nào: tệp chỉ có dòng tiêu đề. 3a. Không phải thành viên dự án: 403.
- Liên quan: BR12, FR17; Màn hình: My tasks, Chi tiết dự án (List). Export CSV của bảng Contribution xem `thong-bao.md`.

### UC46. Dùng phím tắt
- Tác nhân: Người dùng · Tiền điều kiện: đã đăng nhập; phím theo BR60.
- Luồng chính:
  1. Người dùng bấm Ctrl+/ (Mac ⌘/) hoặc nút ? ở đáy sidebar để mở bảng Keyboard Shortcuts (phủ cả màn, Esc đóng).
  2. Người dùng bấm phím; hệ thống làm thao tác tương ứng như bấm tay (cùng quyền, cùng toast Undo).
- Bảng phím (Mod là Ctrl, Mac là ⌘):

| Phím | Ở đâu | Làm gì |
|---|---|---|
| Tab+Q | mọi trang | Quick add task (hộp Create) |
| Mod+Enter | panel việc / List | Hoàn thành việc đang mở; ở List khi có hàng chọn: hoàn thành rồi con trỏ xuống việc kế (việc đã xong thì mở lại); trong ô bình luận là gửi |
| Esc | panel | Đóng panel, giữ hàng đang chọn |
| Tab+X / R / C / S | panel | Toàn màn hình / tới Description / bình luận / Add subtask |
| Tab+D / E / L | panel hoặc việc đã chọn | Due date / Estimate / Planned |
| Tab+M | panel hoặc việc đã chọn | Giao cho mình (việc dự án cần quyền sửa và mình giao được) |
| Tab+A / P / Del | panel hoặc việc đã chọn | Giao việc / chuyển dự án / xóa (toast Undo) |
| ↑ / ↓ | List | Đổi hàng chọn (con trỏ tô viền, `aria-current`); panel đang mở thì chạy theo |
| Shift+↑/↓ | List | Chọn thêm dải từ hàng neo tới con trỏ (lùi lại thì bỏ hàng vừa rời) |
| Enter | List, panel đóng | Sửa tên hàng đang chọn |
| Enter / Shift+Enter | đang sửa tên | Lưu, mở ô việc mới ngay dưới / ngay trên, cùng nhóm |
| Tab+Enter | List | Mở panel hàng đang chọn, trả focus về trang để ↑/↓ chạy tiếp |
| Mod+↑/↓ | List, Custom order | Dời việc lên/xuống một hàng, qua ranh giới nhóm (đổi nhóm có toast Undo); việc con dời trong việc cha |
| Mod+Shift+↑/↓ | List, Custom order | Sang đầu nhóm dưới / cuối nhóm trên |
| Tab+N | List nhóm theo Sections | Ô section mới ngay sau section của hàng chọn |
| Mod+V | ô Add task | Dán nhiều dòng: hỏi "Create N tasks?", tối đa 100 việc |
| Mod+Click / Shift+Click | List, Board, Timeline | Chọn nhiều (UC11 3g) |
| J / K, Enter | Inbox | Thông báo kế / trước, mở thông báo |
| E hoặc I / U | Inbox | Lưu trữ / đưa về Inbox (tab Archive) |
| A / D | Inbox | Sang tab Activity / Archive |
| Tab+Z / I / H | mọi trang | Tới My tasks / Inbox / Schedule |
| Tab+O | mọi trang | Ẩn hiện sidebar |
| Mod+K, Tab+/ | mọi trang | Đưa focus vào ô tìm kiếm |
| Mod+/ | mọi trang | Bảng Keyboard Shortcuts |

  Bảng còn liệt kê phím định dạng của editor (Text Formatting): đó là phím mặc định của Tiptap, không do `shortcuts.js` xử lý.
- Rẽ nhánh: 2a. Sort không phải Custom order khi bấm Mod+↑/↓: toast "Switch to custom order to move tasks". 2b. Nhóm không theo field (hạn, người phụ trách…): Mod+↑/↓ không đổi nhóm. 2c. Đầu/cuối danh sách: phím giữ hành vi mặc định (cuộn).
- Ngoại lệ: 2d. Field nhóm bị khóa: toast lý do, không dời. 2e. Không có quyền sắp xếp (Chỉ xem): Mod+↑/↓, Tab+N không làm gì.
- Liên quan: BR60, BR22, NFR09; Màn hình: My tasks, Chi tiết dự án (List), panel việc, Inbox, bảng Keyboard Shortcuts. Không có phím riêng cho Board, Timeline, Calendar.

### UC47. Tìm kiếm trên thanh trên
- Tác nhân: Người dùng · Tiền điều kiện: đã đăng nhập.
- Luồng chính:
  1. Người dùng bấm ô Search (hoặc Mod+K); chưa gõ gì thì hiện Recents (việc vừa mở panel, dự án vừa vào; tối đa 8, lưu `localStorage` `kairo.recents`).
  2. Người dùng gõ chữ; hệ thống gọi `GET /search?q=` và hiện nhóm Tasks, Projects, People (BR59); ↑/↓ chọn dòng, Enter mở.
  3. Bấm việc mở trang của nơi chứa kèm `?task=` (việc con mở theo việc cha); bấm dự án mở dự án.
- Rẽ nhánh:
  - 2a. Bấm chip Tasks/Projects/People: chỉ tìm loại đó (`type=`); chưa gõ chữ thì liệt kê cả loại. Đóng ô thì bỏ chip.
  - 2b. Bấm một người: hiện "Tasks assigned to <tên>" (`assignee=`), chỉ việc trong dự án mình là thành viên; người không ghi vào Recents.
  - 2c. Nhóm có hơn 5 kết quả: "Show more".
- Ngoại lệ: 2d. Không có kết quả: `No results for "…"`. 2e. `q` quá 100 ký tự: 422.
- Liên quan: BR59; Màn hình: thanh trên (`components/app-shell`).

## File code
| Phần | Máy chủ | Giao diện | Test |
|---|---|---|---|
| My tasks, trạng thái trang | `MyTasksController::index` (JSON khi tải lại sau Undo), `MyTasksService::state` (dựng `window.taskState` đúng dạng store `tasks`; `tz`, `doneNext` trang việc đã xong `DONE_PAGE = 50`, `field()` có `version`, `locked`; `columnAccess()`) | `organize/my-tasks`, `organize/partials/my-tasks-menu`, `shared/task-view` (thanh tab, List, Board, panel Options), `shared/list-cells`, `shared/board-card`, `shared/board-head`, `shared/bulk-bar`, `components/detail-panel`, `components/date-picker`; `resources/js/tasks/store.js`, `view.js` (tab, Save view, section, kéo thả, `canOrder`), `view-options.js` (lọc, sort, nhóm, cột), `view-select.js` (chọn nhiều, con trỏ bàn phím), `helpers.js` (`VIEW_TYPES`, `COLUMNS`, `newConfig`, độ rộng cột); `modules/organize.js` (so từng việc với bản đã gửi rồi gọi route, `?task=` mở panel) | `Organize/MyTasksTest`, `tasks.check.mjs` (qua `JsChecksTest`) |
| Tab view, Embed | `ViewController` (`store`, `update`, `destroy`, `order`, `embed`; `KEYS`/`NESTED` lọc config, `WIDTHS` kẹp độ rộng, `check()` luật BR11, khóa dòng chủ + version `MyTasksService::version`), `App\Support\Embed`, `View::MY_TASKS`/`PROJECT` | `shared/view-parts` (Sorts nhiều cấp, Groups hai tầng, cụm Save view), `shared/embed`; `organize.js` `pushTabs` gom 600 ms, `pagehide` gửi nốt | `Organize/ViewTabTest`, `Organize/EmbedTabTest` |
| Section, field, Field access | `FieldController` (`store`, `update`, `destroy`, `addOption`/`editOption`/`removeOption` kèm version `Field::version()`, `access`, `columnAccess`), `FieldService` (`update` dời việc về section đầu, bỏ option trong `AuditService::batch`), `FieldPolicy` (`manage`, `access` qua `Field::editableBy`), `Field::MY_SECTIONS`/`PROJECT_SECTIONS`, `Project::LOCKABLE`; mẫu: `TemplateController::saveField`/`destroyField`, `TemplateService` (tối đa 50) | `shared/col-head` (kéo, đổi rộng, sort, menu `∨`, Field access, Save to my fields), `shared/field-access`, `components/field-value` (`locked`: chỉ giá trị + ổ khóa); `organize.js` `options()` một request mỗi section | `Organize/FieldTest`, `Organize/SectionOptionTest`, `Organize/FieldAccessTest`, `DefaultSectionsMigrationTest` |
| Board, Calendar, Gantt | (dùng chung route việc: `PATCH /tasks/{id}`, `PATCH /tasks/dates` cho kéo nhóm); baseline `GET /projects/{project}/baseline?date=` (`ProjectController::baseline`, `ProjectService::baseline`) | `shared/timeline`, `resources/js/tasks/view-timeline.js` (thanh, phụ thuộc, kéo nhóm `saveDates`, `tlHead`, `tlBaseBar`, `tlAutoDates`, `tlAutoNext`, `tlBaseDay`), `view-calendar.js` (zoom, `tlRecenter`, `calWeeks`, `calFold` 4 hàng, Month cuộn `calWin`/`calShow`/`calGo`/`calScrolled`, `dropDay`, khay `noDate`), `view.js` (effect `tlDates`, `tlCrit`, `tlBase`), `helpers.js` (`tlAxis`, `tlHeader`, `isoWeek`, `criticalPath`, `autoDates`) | `tasks.check.mjs`, `Projects/BaselineTest`, `Organize/MyTasksTest` |
| Export CSV | `MyTasksController::export` (`POST /tasks/export`, kiểm `view` dự án), `CsvService::export` (`COLUMNS`, `ONLY`, cột nhóm), `CsvService::csv()` (BOM, thoát công thức; dùng chung với Contribution) | `shared/import-dialog` (hộp Export), `exportList` trong `view-options.js` | `Organize/CsvExportTest` |
| Tìm kiếm thanh trên | `SearchController` (`GET /search?q=&type=&assignee=`, `LIMIT = 20`) | `components/app-shell` (combobox), `modules/search.js` (`topbarSearch`, Recents) | `SearchTest`, `RouteAccessTest`, `search.check.mjs` |
| Phím tắt | (không có) | `modules/shortcuts.js` (`TAB_KEYS`, `listKeys`, `inboxKeys`, `typing`), `components/shortcuts` (bảng phím; thêm phím thì sửa cả hai), hàm con trỏ trong `view-select.js` (`cursorBy`, `moveCursor`, `editCursor`, `completeCursor`, `sectionAfterCursor`, `addHere`), `listOrder` trong `helpers.js` | `tests/e2e/keyboard.spec.js` |

Bẫy: config của My tasks đổi từ rất nhiều chỗ nên trình duyệt gom bằng `$watch` rồi so với bản đã gửi, không gọi API tại từng chỗ; mọi khóa mới của config phải thêm vào cả `KEYS` (hoặc `NESTED`) lẫn `configRules()` của `ViewController`, không thì bị bỏ khi lưu. Id option do trình duyệt đặt được giữ ở máy chủ; id field gửi xuống dạng chuỗi.

## Quyết định
| Ngày | Quyết định | Lý do | Đã loại |
|---|---|---|---|
| 2026-10-27 | View bỏ Make a copy, đổi icon tab; giữ Save view, Revert to last save | Nhóm nhỏ không quản lý nhiều phiên bản view; Revert cần để bỏ thay đổi tạm | Giữ đủ menu view |
| 2026-10-28 | Custom order lưu bằng `tasks.position` (dự án, chung, Biên tập trở lên đổi) và `tasks.my_position` (My tasks của người phụ trách, riêng); kéo thả chỉ khi Sort = Custom order; cách thay thế Move up / Move down | Cần chỗ lưu thứ tự; tách hai nơi giống section (BR09) | Thứ tự riêng từng view; lưu trong `field_values` |
| 2026-10-28 | Timeline kéo đổi thứ tự ở bảng trái bằng tay nắm ⋮⋮ như List | Vùng bảng trái tách khỏi vùng kéo thanh, nối phụ thuộc; Asana cũng vậy | Timeline chỉ theo thứ tự List |
| 2026-10-29 | Máy chủ dựng `window.taskState` đúng dạng store `tasks`; `organize.js` so từng việc với bản đã lưu, gọi route rồi lấy bản của máy chủ; người nhận diện bằng nhãn duy nhất trong trang; `position`, `my_position` là `double` | Không viết lại khối JS, Blade lớn đã duyệt; luật nghiệp vụ vẫn ở máy chủ | Viết lại store dùng id |
| 2026-10-29 | Giữ id option do trình duyệt đặt; bỏ option, xóa field chạy trong một lô trả `batch_id` để Undo; id field là chuỗi; field từ mẫu nhận theo tên | Cần Undo cho xóa section, field; khóa trong `field_values` là chuỗi | Thêm cột `lib` vào `fields` |
| 2026-11-01 | Ô tìm kiếm thanh trên chạy thật (`GET /search`, chỉ trả thứ người dùng được xem, không đổi CSDL); Viewer đổi zoom, cột ở Options nhưng không lưu; menu cột `∨` dùng lại hộp field sẵn có | Nút giả làm mất tin người dùng; Board và hộp field đã có nên chỉ mở rộng | Gỡ hẳn thanh tìm kiếm; khóa Options với Viewer; làm hộp field mới |
| 2026-11-04 | Độ rộng cột List như Asana: cột thường 80–600px, Name 240–800px (`cfg.nameW`; nhấp đúp mép để về tự giãn); ngoài khoảng thì đưa về khoảng | Người dùng muốn giống Asana; tên không bị che, cột khác không bị đẩy xa | Name luôn tự giãn |
| 2026-11-05 | Timeline Layout options chỉ có Color tasks by (`cfg.timeline.colorBy`; việc không có giá trị giữ màu dự án) | Người dùng yêu cầu, kiểu Asana | Thêm Card size, Wrap name như Board |
| 2026-11-05 | Nhóm con cho Board (swimlane qua mọi cột, kể cả ô trống) và Timeline (tiêu đề nhóm con thụt vào) | Giống Asana; thấy cả hai chiều | Board: nhóm con là tiêu đề nhỏ trong từng cột (ô trống không nhận thẻ) |
| 2026-11-10 | Mở lại Save as a new tab trong menu của Save view | Người dùng muốn nhân bản tab đang chỉnh như Asana | Giữ bỏ (quyết định 2026-10-27) |
| 2026-11-11 | Add filter theo Asana (toán tử, mốc ngày tương lai cho Start/Due, quá khứ cho Created/Modified/Completed; Filters đếm theo dòng); Task type chỉ Task/Milestone; field Number, Text chưa lọc được | Đúng hành vi Asana; lọc ở trình duyệt nên không đổi API | Giữ "is any of" một kiểu |
| 2026-11-11 | Bỏ Tags: chủ đề riêng thì tạo dự án, My tasks tự gom. Việc con ở My tasks có nhãn `‹ việc cha` | Bớt khối việc trước hạn; khảo sát Asana | Tags thật riêng từng phạm vi |
| 2026-11-11 | My tasks tách cột Project (việc con hiện dự án kế thừa) và Task visibility (chỉ đọc: Only me, Project members, See parent) | Người dùng không muốn một ô gộp; Kairo không có workspace nên ghi "Project members" | Giữ một cột gộp |
| 2026-11-11 | Chọn nhiều ở List, Board, Timeline (kéo nhóm thanh dời cùng số ngày như Gantt Asana); mốc trên Timeline chỉ kéo cả khối; badge ngày khi rê trên Timeline; thẻ Board kiểu Asana (chỉ số bình luận, việc con vì Kairo không có lượt thích) | Khảo sát Asana bằng Playwright; lỗi và giao diện trước | |
| 2026-11-15 | Field access ba mức cho field dự án, khóa cả giá trị lẫn định nghĩa, chỉ Chủ dự án đổi, kiểm ở máy chủ; field cá nhân không có | Người dùng chốt; Asana tách hai phần và cần gói Enterprise, Kairo gộp cho gọn | Field admin / Editor / User như Asana cộng giới hạn giá trị riêng |
| 2026-11-15 | Field access tính ở một chỗ `Field::editableBy` (`FieldPolicy::manage` và `TaskService`); nhân bản, chuyển dự án, Undo của chính mình không bị chặn; người được chọn chỉ là Biên tập; mẫu không chép Field access | Một chỗ quyết định quyền, không sót đường ghi; người được chọn gắn với dự án | Chặn cả nhân bản và Undo; cho chọn cả Chỉ xem |
| 2026-11-15 | Field access mở cho Assignee, Due date (`projects.column_access`, chỉ khóa giá trị) và Story points; Section không khóa | Người dùng hỏi vì sao chỉ custom field; khảo sát lại Asana | Chỉ custom field; khóa cả Section |
| 2026-11-16 | Save view của dự án giữ như cũ: mọi thay đổi cấu hình, kể cả độ rộng cột, là bản nháp tới khi Save view | Thử Asana: kéo độ rộng cột, tắt cột, zoom Gantt đều hiện Save view | Lưu thẳng độ rộng cột cho mọi người, hoặc lưu riêng từng người |
| 2026-11-18 | Section: mỗi thay đổi một request gửi ngay; version là mã băm `options` (bảng không có timestamp), lệch thì 409; thêm không kiểm version; không làm endpoint sắp xếp section; `pagehide` gửi nốt bằng `keepalive` | Người lưu sau không đè người trước; không đổi schema | |
| 2026-11-18 | Tab view: mỗi thay đổi một request, bỏ `PUT /views` thay cả danh sách; version là mã băm danh sách tab của một nơi (thêm không kiểm); máy chủ khóa dòng chủ, chỉ ghi dòng đổi; trình duyệt gom 600 ms qua `$watch`; 409 thì lấy cả danh sách, bỏ bản nháp | Người lưu sau xóa tab người trước vừa thêm; xóa rồi tạo lại đổi id mọi tab | Version theo từng tab (cần cột mới); gọi API tại từng chỗ đổi config |
| 2026-11-19 | Ô tìm kiếm: chip chưa gõ chữ thì liệt kê cả loại; lọc từ 1 ký tự; đóng ô thì bỏ chip; người không ghi Recents; placeholder "Search". Người dùng chốt | Bấm chip mà vẫn hiện Recents đủ loại là lỗi; gõ 1 ký tự chưa lọc gây cảm giác hỏng | Chỉ lọc Recents theo loại; giữ ngưỡng 2 ký tự |
| 2026-11-22 | Việc con trên Timeline và List là hàng đầy đủ như Gantt của Asana, có mũi tên mở/gấp và Add subtask; việc cha giữ ngày riêng, việc con được lố ngày việc cha; việc con có thứ tự riêng (dùng lại `tasks.position`, migration `2026_11_22_000100`). Người dùng chốt | Bản cũ chỉ vẽ thanh 1 ngày, phụ thuộc của việc con không có mũi tên | Tự kéo dãn ngày việc cha; cảnh báo hoặc chặn việc con lố việc cha; Timeline mở sẵn việc con |
| 2026-11-26 | Bỏ tính năng xuất ảnh Timeline | Người dùng chốt: không cần nữa | Giữ xuất ảnh Timeline |
| 2026-11-27 | Section mặc định My tasks Recently assigned, Do today, Do next week, Do later; dự án Blank To do, Doing, Done; migration `2026_11_29_000100` đưa section mặc định lên đầu cho dữ liệu cũ (giữ id, giữ option còn việc dùng, bỏ option trống; không chạy ngược). Nhóm thu gọn nhớ trên trình duyệt theo nơi, không lưu lên máy chủ; khay No date chỉ việc chưa xong; Planned, Estimate là cột tùy chọn (tắt sẵn) ở List của dự án, vẫn chỉ người phụ trách thấy giá trị; nút Group/Sort ghi cách đang dùng | Người dùng yêu cầu, như Asana; người dùng cho cập nhật cả dữ liệu cũ | |
| 2026-11-28 | Phím tắt nhóm 2 như Asana (bảng ở UC46); sort không Custom thì toast nhắc (Asana im lặng); mũi tên việc con, "chỉ hiện tên" của Timeline nhớ trên trình duyệt | Theo hành vi thật của Asana (thử bằng Playwright); Kairo có toast Undo cho phím và hoàn thành | Enter tạo việc ngay; Mod+C chép việc, → → đi giữa ô; phím ở Board, Timeline, Calendar |
| 2026-11-28 | Calendar Month: ô ngày tối đa 4 việc, "N more" mở rộng cả hàng tuần tại chỗ, "Show less" thu lại, cuộn dọc liên tục. Tab Timeline đổi tên Gantt (làm theo Gantt của Asana; Asana có view Timeline khác); Gantt thêm zoom Quarters/Half-year/Years, critical path, baseline dựng từ `audit_logs`, Auto-schedule tasks; bỏ nút No date ở Gantt. Kế hoạch `docs/plans/2026-11-28-timeline-gantt.md` | Asana Gantt có đủ các mục; đã ghi lịch sử `start_date`/`due_at` nên dựng baseline theo ngày được; ô ngày Calendar bị tràn sang tuần dưới | Baseline chụp vào bảng riêng, nhiều bản baseline; Workload, Portfolio, Goals, Forms, Rules; popup danh sách khi bấm "N more" |
| 2026-11-28 | Calendar Month cuộn dọc liên tục như Asana — **chưa làm**, bước 6 của kế hoạch trên; hiện Month vẫn lật từng tháng | Hạn sát ranh giới tháng không bị khuất, không lặp/cắt tuần | Giữ lật từng tháng; vẽ sẵn cả năm (nặng DOM) |
| 2026-11-28 | Export CSV ở My tasks có việc con mình phụ trách (kể cả khi việc cha của người khác) | Tệp khớp những gì List My tasks đang hiện | |
| 2026-11-29 | Kéo độ rộng cột bảng trái của Gantt như List (Name và từng cột, `config.timeline.widths`) | Người dùng yêu cầu | Lưu độ rộng Gantt riêng từng người |
| 2026-11-29 | Hàng đang tô (bấm một việc) giữ như Asana; bấm Add task thì bỏ tô. Người dùng chốt sau khi so với Asana | Thử Asana bằng Playwright: vùng trống, Filter, thanh bên, tiêu đề, Esc đều giữ tô, Add task chuyển tô sang ô nhập | Bấm chỗ không phải việc thì bỏ tô (đã làm ở `db39299` rồi bỏ); Esc bỏ tô |
| 2026-11-29 | Cột Attachments của List (thay quyết định cùng ngày "bấm ô là chọn tệp"): rê chuột thấy +, bấm ô mở **menu 4 lựa chọn như panel việc** (Upload a file, Add a link, Google Drive, Attach a page; component `x-attach-menu` dùng chung, Add a link và Attach a page mở ngay trong popup, panel việc cũng vậy); thả tệp vào ô vẫn upload; ô chỉ hiện số tệp, xem, tải, xóa ở panel việc; người Chỉ xem không thêm được | Người dùng yêu cầu, một chỗ thêm giống nhau ở mọi nơi | Bấm tệp trong ô để tải (người dùng bỏ: tải ở panel); hiện tên tệp trong ô |
| 2026-11-30 | Field Number, Text lọc được; Number có định dạng số, %, tiền tệ như Asana. Không làm Custom label; lọc dùng toán tử riêng vì Add filter của Asana không có Number, Text | Xem Asana 2026-11-30; người dùng chốt phạm vi | Tự đặt nhãn đơn vị |
| 2026-11-30 | Field People nhiều người như Asana; nhóm theo tổ hợp người (chưa xem được Asana nhóm việc nhiều người vì thử sẽ báo người thật); Board không nhóm theo People | Xem Asana 2026-11-30 | Việc nhiều người hiện ở nhiều nhóm (trùng dòng, kéo không rõ nghĩa); chỉ một người |
