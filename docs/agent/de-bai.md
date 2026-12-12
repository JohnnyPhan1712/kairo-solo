# HƯỚNG DẪN THỰC HIỆN PROJECT CHÍNH
## MÔN PHÁT TRIỂN ỨNG DỤNG WEB

## 1. THÀNH LẬP NHÓM VÀ QUY ĐỊNH CHUNG

### 1.1. Lập nhóm

- Lập nhóm khoảng 8 sinh viên (1 nhóm trưởng).
- Nhóm trưởng điều phối tiến độ, nhưng mọi thành viên đều phải tham gia công việc nhóm và có commit/issue/PR hoặc minh chứng công việc phù hợp.
- Điểm nhóm có thể được điều chỉnh theo cá nhân dựa trên đóng góp, đánh giá của nhóm, trả lời phản biện kỹ thuật và minh chứng trên repository.

### 1.2. Công việc của nhóm

- Mỗi nhóm làm một Project chính cho môn học và các bài thực hành nhóm (teamwork).
- Nhóm trưởng hoặc thành viên được phân công đại diện nhóm nộp bài.

### 1.3. Đặc điểm Project chính

| Khía cạnh | Project chính |
| --- | --- |
| **Mục tiêu** | Học Web engineering và xây hệ thống hoàn chỉnh |
| **Quy mô** | Lớn, nhiều vai trò (role), nghiệp vụ (workflow) và luồng |
| **Stack** | PHP là backend chính, MySQL/MariaDB là CSDL chính |
| **AI** | Là công cụ hỗ trợ, không bắt buộc. Nếu sử dụng, nhóm phải khai báo, kiểm tra và chịu trách nhiệm về kết quả |

### 1.4. Quy định chung

- Không sao chép sản phẩm/tài liệu giữa các nhóm hoặc nộp lại nguyên sản phẩm đã có từ khóa/lớp khác.
- Được dùng template, thư viện, code mẫu, tham khảo Stack Overflow, GitHub và AI nếu phù hợp nhưng phải hiểu, kiểm tra và ghi nguồn phù hợp.
- Nhóm phải giải thích được và chịu trách nhiệm cuối cùng đối với nội dung, code, dữ liệu và hành vi của website.
- Tất cả tài khoản demo, dữ liệu mẫu và API bên ngoài phải tuân thủ quy định về quyền riêng tư và điều khoản sử dụng.
- Nếu thành viên không giải thích được phần việc được khai báo là của mình, GV có thể điều chỉnh điểm cá nhân.
- Các yêu cầu chi tiết về lịch nộp, nền tảng nộp và số nhóm trình bày do GV thông báo theo từng lớp.

### 1.5. Quản lý dự án và version control

#### 1.5.1. Repository chung

- Dùng GitHub/GitLab/Bitbucket hoặc nền tảng VCS tương đương.
- Mỗi thành viên phải có commit hoặc minh chứng kỹ thuật phù hợp với phần việc.
- Không dùng một tài khoản chung để commit cho cả nhóm.
- `README` phải hướng dẫn cách cài đặt chạy, cấu hình, CSDL và tài khoản demo nếu có.
- Không commit secret, file cấu hình nhạy cảm hoặc credential thật.

#### 1.5.2. Quản lý công việc và quy trình Git

- Khuyến khích: các chức năng/lỗi quan trọng được theo dõi bằng issue/task, tạo branch riêng và dùng Pull Request hoặc quy trình review tương đương.
- Nhóm phải có backlog/danh sách công việc và phân công người phụ trách.
- Tên issue/task đủ rõ để biết mục tiêu.
- Commit message có ý nghĩa.
- Các thay đổi quan trọng được review bởi ít nhất một thành viên khác khi khả thi.

#### 1.5.3. Trang tổng hợp dự án (Project Hub)

- Nền tảng: Notion, GitHub Pages, website của nhóm hoặc tương đương.
- **Tối thiểu gồm:** mục tiêu, thành viên, bản điều lệ dự án, thỏa thuận làm việc nhóm, phân công nhiệm vụ, phạm vi, danh sách công việc/mốc tiến độ, kiến trúc, UI/UX, tiến độ, liên kết đến kho mã nguồn và bản demo, đánh giá đóng góp thành viên.

---

## 2. PROJECT CHÍNH

### 2.1. Thông tin chung

Project chính là đồ án nhóm nhằm vận dụng tổng hợp kiến thức và kỹ năng của môn học để phân tích, thiết kế, hiện thực hóa, kiểm thử và vận hành một ứng dụng Web tương đối hoàn chỉnh. Khuyến khích triển khai website trên môi trường trực tuyến có thể truy cập khi chấm (staging hoặc production). Trọng tâm là khả năng xây dựng hệ thống theo yêu cầu nghiệp vụ, tổ chức kiến trúc và mã nguồn hợp lý, làm việc với CSDL, phát triển chức năng theo phân quyền, bảo đảm tính đúng đắn, dễ sử dụng, bảo mật cơ bản và khả năng cài đặt, vận hành thực tế.

**Nguyên tắc cốt lõi:** Chất lượng ứng dụng Web và năng lực Web engineering của nhóm là trọng tâm. AI được phép và khuyến khích sử dụng như công cụ hỗ trợ trong phân tích, thiết kế, lập trình, kiểm thử, sửa lỗi và tài liệu hóa. Tuy nhiên, nhóm phải hiểu, kiểm tra và chịu trách nhiệm đối với hệ thống, giải thích được các quyết định kỹ thuật và các thành phần quan trọng của mã nguồn, CSDL và kiến trúc, kể cả những phần có AI hỗ trợ.

### 2.2. Mục tiêu

- Thiết kế, phát triển, kiểm thử và vận hành được ứng dụng Web có frontend, backend và CSDL. Thể hiện kiến thức về phân tích yêu cầu, UI/UX, kiến trúc, MVC, PHP, CSDL, bảo mật, kiểm thử, quản lý dự án và vận hành website.
- Mã nguồn thể hiện rõ sự phân tách trách nhiệm theo MVC; có thể kết hợp kiến trúc phân lớp khi phù hợp.
- Ưu tiên chất lượng luồng nghiệp vụ, thiết kế và chất lượng kỹ thuật hơn việc tăng số lượng chức năng.
- Có ít nhất 01 luồng nghiệp vụ chính hoàn chỉnh từ đầu đến cuối, gồm nhiều bước/trạng thái hoặc quy tắc nghiệp vụ, không chỉ là chuỗi CRUD độc lập.
- Khuyến khích triển khai trực tuyến.

### 2.3. Định hướng đề tài

| Nhóm đề tài | Ví dụ |
| --- | --- |
| **Thương mại điện tử** | B2C/B2B/C2C, đặt vé, marketplace nhỏ, booking dịch vụ… |
| **Quản lý, vận hành** | Quản lý phòng, thiết bị, lịch, kho, đơn yêu cầu, phê duyệt, helpdesk… |
| **Nội dung, cộng đồng** | CMS, diễn đàn, mạng xã hội mini, chia sẻ nội dung có moderation… |
| **Dashboard, dữ liệu** | Trực quan hóa dữ liệu, dashboard vận hành, theo dõi KPI… |
| **Giáo dục** | Đăng ký hoạt động, quản lý học tập, tài nguyên, lịch, mượn/trả… |
| **Đề tài khác** | Được chấp nhận nếu có độ phức tạp tương đương và được GV duyệt phạm vi. |

*Không bắt buộc tích hợp chatbot, recommendation hay LLM vào sản phẩm.*

### 2.4. Công nghệ

- **Backend chính:** PHP.
- **CSDL chính:** MySQL/MariaDB hoặc hệ quản trị khác được GV đồng ý.
- **Frontend:** HTML, CSS, JavaScript. Có thể dùng Bootstrap, Tailwind CSS hoặc tương đương.
- Mã nguồn phải thể hiện rõ phân tách MVC. Khuyến khích framework PHP hỗ trợ MVC (CodeIgniter, Laravel, Symfony hoặc tương đương được GV chấp thuận). Có thể kết hợp kiến trúc phân lớp (Presentation – Business/Service – Data Access).
- Nếu dùng React, Vue, Angular hoặc công cụ build cần Node/npm: Node.js chỉ là môi trường cho frontend toolchain (package manager, bundler, dev server), **không** thay thế backend PHP. Xử lý nghiệp vụ phía server phải bằng PHP.
- **KHÔNG** dùng Node.js, Python, .NET, Java hoặc nền tảng khác thay backend PHP, trừ khi GV phê duyệt riêng. (Nhằm bảo đảm chuẩn đầu ra môn IS207.)

### 2.5. Kiến trúc tối thiểu

- **Sơ đồ kiến trúc:** browser/client, web server, backend, database và dịch vụ ngoài (nếu có).
- Phân rã và mô tả các module/thành phần chính.
- Mô hình dữ liệu / ERD và giải thích các quan hệ quan trọng.
- Mô tả luồng xử lý cho ít nhất 01 trường hợp sử dụng chính (ưu tiên luồng nghiệp vụ chính).
- Giải thích tổ chức và trách nhiệm của Model – View – Controller; nếu thêm Service, Repository hoặc lớp khác thì giải thích vai trò.

### 2.6. Yêu cầu chức năng

| Nhóm yêu cầu | Định hướng |
| --- | --- |
| **Xác thực và phân quyền** | Đăng ký/đăng nhập nếu phù hợp, quản lý session, vai trò, quyền và kiểm soát truy cập. |
| **Quản lý dữ liệu** | CRUD cho dữ liệu chính; có thể kiểm tra hợp lệ phía client để cải thiện trải nghiệm. Dữ liệu gửi đến server phải được kiểm tra hợp lệ ở phía server. |
| **Tìm kiếm / Lọc / Phân trang** | Có tìm kiếm/lọc, phân trang khi danh sách có quy mô phù hợp. |
| **Luồng nghiệp vụ chính (bắt buộc)** | Ít nhất 01 luồng hoàn chỉnh có trạng thái/quy tắc nghiệp vụ, không chỉ CRUD độc lập. |
| **Quản trị / Quản lý** | Có giao diện và chức năng quản lý phù hợp với vai trò quản trị. |
| **Báo cáo / Dashboard** | Ít nhất một báo cáo, thống kê hoặc dashboard có ý nghĩa. |
| **Xử lý tình huống lỗi** | Thông báo lỗi rõ ràng, xử lý hợp lý trường hợp thất bại hoặc dữ liệu không hợp lệ. |
| **Giao diện thích ứng (Responsive)** | Sử dụng được trên desktop và mobile. |

*Các nhóm chức năng là khung tham chiếu; có thể thay bằng chức năng có độ phức tạp tương đương sau khi trao đổi với GV.*

### 2.7. Các yêu cầu khác

- Bố cục nhất quán, điều hướng rõ ràng; xử lý hợp lý các trạng thái đang tải, lỗi và không có dữ liệu.
- Responsive trên ít nhất desktop và mobile, không chỉ thu nhỏ giao diện.
- Form có label, kiểm tra hợp lệ và thông báo rõ ràng.
- Màu sắc, độ tương phản, cỡ chữ và vùng tương tác dễ sử dụng.
- Khuyến khích semantic HTML và hỗ trợ điều hướng bằng bàn phím cho các luồng chính.
- UI đẹp là điểm cộng, nhưng tính dễ sử dụng và nhất quán quan trọng hơn hiệu ứng.
- Phải xử lý các rủi ro Web cơ bản và có minh chứng trong mã nguồn và/hoặc kết quả kiểm thử.

| Nhóm kiểm soát | Yêu cầu |
| --- | --- |
| **Xác thực / phiên** | Băm mật khẩu phù hợp (ví dụ `password_hash()` / `password_verify()`), quản lý session và đăng xuất đúng, không lưu mật khẩu dạng văn bản thuần. |
| **Phân quyền** | Kiểm tra quyền ở phía máy chủ, không chỉ ẩn/hiện thành phần ở giao diện. |
| **Kiểm tra đầu vào** | Kiểm tra phía server theo kiểu dữ liệu, phạm vi, định dạng và quy tắc nghiệp vụ. Kiểm tra phía client không thay thế kiểm tra phía server. |
| **SQL Injection & XSS** | Dùng parameterized query / prepared statement / ORM có parameter binding; không nối dữ liệu người dùng vào chuỗi SQL. Output encoding/escaping phù hợp ngữ cảnh khi hiển thị dữ liệu không tin cậy. |
| **CSRF** | Với xác thực dựa trên cookie/session, áp dụng CSRF token hoặc cơ chế của framework cho thao tác thay đổi dữ liệu. |
| **Thông tin bí mật** | Không đưa API key, mật khẩu thật, token hoặc thông tin xác thực nhạy cảm lên repository. |
| **Xử lý lỗi an toàn** | Không hiển thị stack trace, câu truy vấn hoặc thông tin xác thực cho người dùng cuối. |
| **Lưu vết (Audit)** | Khuyến khích ghi log thao tác quan trọng, đặc biệt sửa/xóa dữ liệu hoặc đổi trạng thái nhạy cảm. |

### 2.8. Kiểm thử và quản lý chất lượng

- **Yêu cầu cơ bản:** kiểm tra các chức năng chính và luồng nghiệp vụ chính trước khi nộp.
- **Khuyến khích:** áp dụng các hoạt động dưới đây tùy quy mô và đề tài. Không quy định số test case cố định; ưu tiên chất lượng và mức độ phù hợp.

| Hoạt động khuyến khích | Nội dung |
| --- | --- |
| **Kiểm thử chức năng (hợp lệ & không hợp lệ)** | Test case cho các chức năng, đặc biệt luồng nghiệp vụ chính; gồm dữ liệu thiếu, sai định dạng, không đủ quyền, trạng thái nghiệp vụ không cho phép. |
| **Trường hợp biên** | Danh sách rỗng, dữ liệu trùng, số lượng bằng 0, vượt giới hạn, ngày không hợp lệ… |
| **Kiểm thử phân quyền** | Truy cập chức năng/dữ liệu bằng tài khoản không có quyền, không chỉ kiểm tra ẩn/hiện nút. |
| **Kiểm thử responsive** | Kiểm tra luồng chính trên desktop và mobile, nhiều kích thước/trình duyệt khi phù hợp. |
| **Rà soát mã nguồn** | Thành viên khác nhận xét thay đổi quan trọng trước khi merge (có thể qua Pull Request). |
| **Format, linting, phân tích tĩnh** | Dùng công cụ phù hợp với công nghệ dự án. |
| **Theo dõi lỗi** | Ghi nhận lỗi đáng chú ý, nguyên nhân, cách xử lý qua issue/task hoặc tài liệu nhóm. |
| **Kiểm thử và rà soát có hỗ trợ AI** | Dùng AI đề xuất test case, trường hợp biên, rà soát mã; nhóm phải chọn lọc và xác minh kết quả. |
| **Hiệu năng, accessibility, bảo mật nâng cao** | Khuyến khích với nhóm có khả năng và khi phù hợp. |

*Lưu minh chứng ngắn gọn: bảng test case, ảnh/video kết quả, issue/bug đã xử lý, Pull Request, log công cụ hoặc mô tả trong báo cáo. Không cần tài liệu kiểm thử dài nếu không mang lại giá trị.*

### 2.9. Triển khai và vận hành

- Triển khai trực tuyến là tùy chọn. Nếu không, phải bảo đảm cài đặt, chạy và demo ổn định trên local. Bản online ổn định được xem xét trong đánh giá nâng cao.
- README ghi rõ cách cài đặt, cấu hình môi trường, tài khoản demo và URL triển khai nếu có.
- Môi trường demo (local/staging/production) phải có CSDL và dữ liệu mẫu đủ để GV kiểm tra.
- Chuẩn bị phương án demo dự phòng (video hoặc bản chạy local).
- **Điểm nâng cao:** tên miền riêng, CI/CD, sao lưu, giám sát, ghi nhật ký, đánh giá hiệu năng, analytics…

### 2.10. Sản phẩm nộp

| STT | Sản phẩm | Yêu cầu |
| --- | --- | --- |
| 1 | **Báo cáo PDF/DOCX** | Theo cấu trúc Mục 2.12, cô đọng, có hình/sơ đồ và tài liệu tham khảo. |
| 2 | **Slide trình bày** | Tập trung vào bài toán, thiết kế, luồng nghiệp vụ, quyết định kỹ thuật, demo và bài học. |
| 3 | **Mã nguồn** | Nộp đầy đủ mã nguồn và cung cấp repository, không chỉ nộp liên kết. |
| 4 | **README** | Cài đặt, cấu hình môi trường, CSDL, tài khoản demo, cấu trúc project, URL triển khai nếu có. |
| 5 | **CSDL** | Script tạo cấu trúc (SQL schema/dump) hoặc migration, kèm dữ liệu mẫu/seed script khi cần. |
| 6 | **Minh chứng kiểm thử** | Minh chứng kiểm tra luồng nghiệp vụ chính; khuyến khích test case có hệ thống (hợp lệ, không hợp lệ, biên), nhật ký lỗi, rà soát mã nguồn… |
| 7 | **AI Development Log (nếu có dùng AI)** | Ghi các tương tác AI tiêu biểu và cách kiểm tra/xác minh. Nếu không dùng AI, ghi rõ trong báo cáo. Mẫu ở Phụ lục. |
| 8 | **Project Hub** | Notion, GitHub Pages, website nhóm hoặc tương đương. |
| 9 | **URL triển khai (nếu có)** | Chạy được tại thời điểm chấm. |
| 10 | **Video demo** | Khuyến khích, có thể dùng làm bản dự phòng. |

### 2.11. Báo cáo tiến độ

- **Mốc 1 – Thiết kế:** duyệt mô tả vấn đề, phạm vi, kiến trúc, ERD, UI/UX và backlog.
- **Mốc 2 – Phát triển:** trình diễn luồng nghiệp vụ chính, kiểm tra đóng góp, Git và AI Development Log (nếu dùng AI).
- **Hoàn tất (Final):** hệ thống hoàn thiện, đã kiểm tra, đáp ứng bảo mật cơ bản, tài liệu đầy đủ, trình bày kết quả triển khai online nếu có.
- *Lịch cụ thể có thể điều chỉnh theo thông báo của GV.*

### 2.12. Cấu trúc báo cáo đồ án

| Phần | Nội dung chính |
| --- | --- |
| **Phần đầu** | Bìa & bìa phụ; mục lục tự động; danh mục hình và bảng (nếu có); Abstract (tiếng Anh, khoảng 1/3–1/2 trang A4, tóm tắt kết quả Project); Đề cương chi tiết. |
| **Chương 1. Tổng quan và bài toán** | Bối cảnh, nhu cầu, khảo sát và so sánh hệ thống tương tự, mô tả vấn đề, mục tiêu, phạm vi, persona và các bên liên quan. |
| **Chương 2. Yêu cầu và thiết kế hệ thống** | User story/use case, tiêu chí chấp nhận, kiến trúc, ERD, sơ đồ tuần tự, sơ đồ hoạt động hoặc mô hình phân tích–thiết kế phù hợp cho luồng nghiệp vụ chính (kỹ thuật PTTK HTTT), giải thích quyết định UI/UX. |
| **Chương 3. Cài đặt và quá trình phát triển** | Công nghệ, cấu trúc mã nguồn, module chính, quyết định kỹ thuật, quá trình hiện thực các chức năng chính, các trường hợp tiêu biểu trong AI Development Log (nếu có). |
| **Chương 4. Kiểm thử, bảo mật và vận hành** | Minh chứng và test case luồng nghiệp vụ chính, kiểm thử bổ sung, lỗi quan trọng đã xử lý, biện pháp bảo mật, môi trường cài đặt/vận hành, kết quả triển khai online nếu có. |
| **Chương 5. Quản lý dự án** | Project Charter, danh sách công việc, giai đoạn/sprint và mốc tiến độ, phân công, quy trình Git và minh chứng đóng góp; issue, branch, PR/rà soát mã nguồn nếu có; đánh giá tiến độ và thành viên. |
| **Chương 6. Kết quả và kết luận** | Kết quả đạt được, mức độ đáp ứng mục tiêu/yêu cầu, so sánh với hệ thống tương tự, ưu điểm, hạn chế, bài học, hướng phát triển. |

#### Hình thức trình bày báo cáo

- Dùng format báo cáo của Trường.
- Trích dẫn theo một chuẩn thống nhất (IEEE/APA/Harvard).
- Không kéo dài báo cáo bằng ảnh giao diện lặp lại; ưu tiên sơ đồ, quyết định thiết kế, test và minh chứng.
- Báo cáo viết bằng tiếng Việt; Abstract bằng tiếng Anh; thuật ngữ chuyên môn và tên công nghệ có thể giữ nguyên tiếng Anh.
- Font Times New Roman, cỡ 13pt, dãn dòng 1.5 lines.
- Lề trên 2.5 cm, dưới 2.5 cm, trái 3.5 cm, phải 2 cm. Đánh số trang ở giữa bên dưới.

### 2.13. Báo cáo cuối kỳ

- Không chỉ giới thiệu màn hình: phải chứng minh hệ thống hoạt động, hiểu kiến trúc/mã nguồn và giải thích được quyết định kỹ thuật.
- Demo theo luồng nghiệp vụ chính và các luồng quan trọng khác; không mở lần lượt toàn bộ menu.
- GV có thể chọn ngẫu nhiên một chức năng và yêu cầu giải thích một HTTP request từ trình duyệt được xử lý qua các thành phần/lớp nào.
- GV có thể hỏi về phân quyền, kiểm tra dữ liệu, thiết kế CSDL, xử lý lỗi.
- Nếu dùng AI: GV có thể hỏi AI hỗ trợ phần nào, nhóm kiểm tra/xác minh ra sao, vì sao chấp nhận/chỉnh sửa/từ chối đề xuất.
- GV có thể yêu cầu một thay đổi nhỏ hoặc giải thích nhanh để kiểm tra mức độ hiểu.
- Mỗi thành viên phải sẵn sàng trả lời về phần việc được khai báo.

---

## 3. CÁC MẪU BIỂU VÀ ĐỀ CƯƠNG

### 3.1. Trang bìa (A4)

```
TRƯỜNG ĐẠI HỌC CÔNG NGHỆ THÔNG TIN
KHOA HỆ THỐNG THÔNG TIN

<TÊN NHÓM>
<HỌ VÀ TÊN CÁC SINH VIÊN>

<TÊN ĐỀ TÀI>
ĐỒ ÁN PHÁT TRIỂN ỨNG DỤNG WEB

TP. HCM, <NĂM xxxx>
```

### 3.2. Trang bìa phụ (A4)

```
TRƯỜNG ĐẠI HỌC CÔNG NGHỆ THÔNG TIN
KHOA HỆ THỐNG THÔNG TIN

<TÊN NHÓM>
<HỌ VÀ TÊN CÁC SINH VIÊN> - <MÃ SỐ SINH VIÊN>

<TÊN ĐỀ TÀI>
ĐỒ ÁN PHÁT TRIỂN ỨNG DỤNG WEB

GIẢNG VIÊN: <TÊN GV>

TP. HCM, <NĂM xxxx>
```

### 3.3. Đề cương chi tiết

**TÊN ĐỀ TÀI:**

**TÊN ĐỀ TÀI (TIẾNG ANH):**

**Giảng viên hướng dẫn:**

**Thời gian thực hiện:** Từ ngày ……/2026 đến ngày …../2027

**Sinh viên thực hiện:**

- Nguyễn Văn A (MSSV: ……….)
- …

**Short Description:** *(10–15 dòng về nội dung đồ án, bằng tiếng Anh)*

**Technologies/Frameworks/Tools/Languages:** *(công nghệ, công cụ, ngôn ngữ, nền tảng sử dụng)*

#### Tóm tắt nội dung đề tài

1. **Lý do chọn đề tài:** *(10–15 dòng)*
2. **Mục tiêu:**
3. **Phạm vi:**
    - Phạm vi chức năng
    - Phạm vi người dùng/vai trò
    - Phạm vi dữ liệu
    - Phạm vi kỹ thuật và triển khai
4. **Đối tượng sử dụng:**
5. **Phương pháp thực hiện:**
    - Phương pháp tổ chức làm việc nhóm
    - Phương pháp phân tích và thiết kế
    - Công nghệ và phương pháp phát triển
    - Phương pháp kiểm thử và đánh giá
6. **Kết quả mong đợi:**

#### Kế hoạch làm việc

Thời gian thực hiện từ ngày ………….. đến ngày …………..

Nhóm chia thành …… giai đoạn cụ thể: *(ví dụ mẫu tham khảo)*

- **Sprint 1 (Tuần 3–4):** Thiết kế ERD, sơ đồ kiến trúc; trang đăng ký, đăng nhập (hoạt động với DB).
- **Sprint 2 (Tuần 5–6):** Quản lý sản phẩm (CRUD sản phẩm, danh mục); trang người dùng xem danh sách sản phẩm; giao diện responsive cơ bản.
- **Sprint 3 (Tuần 7–8):** Giỏ hàng (thêm/xóa); đặt hàng (tạo đơn, lưu DB); trang quản trị đơn hàng (xem, cập nhật trạng thái).
- **Sprint 4 (Tuần 9–10):** Tích hợp API thanh toán giả lập; tìm kiếm nâng cao, lọc sản phẩm; báo cáo doanh thu cơ bản (biểu đồ).
- **Sprint 5 (Tuần 11–12):** Hoàn thiện UI/UX; bảo mật (hash mật khẩu, chống SQLi/XSS/CSRF); hoàn thiện môi trường demo, chuẩn bị triển khai online; kiểm thử; báo cáo, slide, rehearsal demo.

---

## PHỤ LỤC. MẪU AI DEVELOPMENT LOG (nếu dùng AI)

| Nhiệm vụ (Task) | Công cụ AI (AI Tool) | Đầu vào / Ngữ cảnh (Input/Context) | Kết quả AI (AI Output) | Quyết định của nhóm (Human Decision) | Kiểm tra / Xác minh (Verification) |
| --- | --- | --- | --- | --- | --- |
|  |  |  |  |  |  |

**Ghi chú:**

- Chỉ ghi các tương tác AI có ý nghĩa (ảnh hưởng đến thiết kế, mã nguồn, sửa lỗi, kiểm thử, review) và có bước đánh giá/xác minh; không cần toàn bộ lịch sử chat, không cần ghi câu hỏi cú pháp, dịch thuật, chính tả.
- Mỗi dòng ứng với một nhiệm vụ/quyết định kỹ thuật; tóm tắt, không chép nguyên prompt và câu trả lời.
- **Task:** vấn đề cần giải quyết (ví dụ: thiết kế bảng dữ liệu, sửa lỗi đăng nhập, tạo test case).
- **AI Tool:** công cụ đã dùng (ChatGPT, Codex, Copilot, Cursor…).
- **Input/Context:** yêu cầu, user story, đoạn code, lỗi, dữ liệu, ràng buộc đã cung cấp.
- **AI Output:** AI đề xuất/tạo ra gì.
- **Human Decision:** nhóm chấp nhận, chỉnh sửa hay từ chối; đã thay đổi gì và vì sao (quan trọng nhất).
- **Verification:** cách kiểm tra và kết quả (chạy chương trình, test case, code review, kiểm tra CSDL, test responsive, đối chiếu tài liệu chính thức, kiểm thử bảo mật, commit/PR…).