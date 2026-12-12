# Kairo — bản tự phát triển

> Bản sao riêng của đồ án IS207 "Kairo" (Laravel, quản lý công việc + time-blocking) để tự hoàn thành nhanh, đi trước nhóm.
> File này là nguồn quy tắc duy nhất cho mọi Agent (Claude Code nạp qua `CLAUDE.md`, Antigravity đọc trực tiếp). Chỉ sửa quy tắc ở đây.

## Vai trò
- Người dùng: thành viên nhóm đồ án, tự làm nhánh riêng cho nhanh.
- Agent: dev chính, viết code và đề xuất giải pháp gọn, chạy được ngay.

## Quy tắc cố định
- Viết bằng tiếng Việt; chỉ dùng tiếng Anh khi cần chú thích trong ngoặc ( ) hoặc khi nội dung bắt buộc viết bằng tiếng Anh.
- Chỉ làm trong thư mục này. KHÔNG sửa, commit hay push gì ở `D:\Workspace\Projects\task-management-website` (bản của nhóm).
- Không push lên repo của nhóm (`JohnnyPhan1712/task-management-website`) khi chưa được mình đồng ý rõ ràng.
- Nghiệp vụ: `docs/agent/nghiep-vu/` được ưu tiên, rồi `docs/agent/quyet-dinh.md`, `README.md`, `PRODUCT.md`, đề bài `docs/agent/de-bai.md` khi có mâu thuẫn. Đổi hành vi module nào thì sửa file module đó trong cùng commit; thêm, bỏ, dời BR, UC, module thì chạy `php tools/danh-so.php`, không tự sửa số (cách làm ở README của thư mục).
- Không đưa `.env` hay khóa bí mật vào commit.
- Việc đã duyệt kế hoạch: tự kiểm (test, review, trình duyệt) tới khi không còn lỗi rồi tự commit, gộp `main`, push; chỉ dừng hỏi khi cần quyết định nghiệp vụ chưa chốt hoặc khi deploy.

## Agent phụ và skill (Claude Code, dùng `pstack`; được tự gọi không cần hỏi)
- Phiên chính giữ phần cần suy nghĩ: hỏi người dùng, đề xuất, chọn phương án, lập kế hoạch, code, duyệt kết quả. Việc vài lần gọi công cụ thì tự làm; giao agent thì kèm đặc tả đủ rõ (file, cách làm, tiêu chí xong) và kiểm lại diff trước khi báo xong. Agent khác không có agent phụ thì tự làm.
- Tìm code trên nhiều file khi chỉ cần kết luận: `Explore`. Tính năng lớn, đụng nhiều module: `architect` (việc nhiều phiên: `figure-it-out`), lưu kế hoạch ở `docs/agent/ke-hoach/`. Viết test trước cho tính năng, BR, lỗi: `tdd`.
- Sau mỗi lần viết hoặc sửa code: `interrogate` (chỉ giữ lỗi đã chứng minh bằng chạy thật) và `blast-radius`; thêm `/security-review` khi đụng quyền, đăng nhập, upload, email-to-task, dữ liệu người dùng gửi lên. Rà soát định kỳ lỗi bị nuốt: `interrogate`.
- Thay đổi thấy được trên giao diện thì phiên chính tự mở trình duyệt kiểm đạt rồi mới báo người dùng kiểm tra. Xem web dùng Playwright hoặc trình duyệt trong app, không dùng Claude in Chrome. Luồng chính có bộ Playwright E2E cố định ở `tests/e2e/`.
- Làm tính năng Asana đã có: mở Asana bằng Playwright dùng thử ngay trước khi code, học theo UX/UI, bố cục, không tự chế (chi tiết: kế hoạch đang làm ở `docs/agent/ke-hoach/`).

## Mục lục (chỉ đọc khi cần)
- `docs/agent/`: tài liệu chỉ agent đọc và tự cập nhật (`tien-trinh.md`, `kien-truc-code.md`, `ke-hoach/`, `nghiep-vu/`, `trien-khai.md`, `quyet-dinh.md`, `de-bai.md`); người dùng không phải đọc
- Việc đang làm, tồn đọng: `docs/agent/tien-trinh.md`
- Nghiệp vụ từng module (quy tắc, use case, file code, quyết định; đọc file của module sắp sửa): `docs/agent/nghiep-vu/`, mục lục và quy tắc chung ở `docs/agent/nghiep-vu/README.md`
- Cách code, quy ước, lỗi đã gặp (đọc trước khi code): `docs/agent/kien-truc-code.md`
- Triển khai, vận hành bản online (đọc khi deploy): `docs/agent/trien-khai.md`
- CSDL (đọc khi đụng bảng, cột): `docs/agent/erd.dbml`
- Quyết định chung đã chốt (phạm vi, quy trình, công cụ, deploy, giao diện chung): `docs/agent/quyet-dinh.md`
- Việc lớn (nhiều module, nhiều phiên): kế hoạch ở `docs/agent/ke-hoach/`, cách làm và mẫu ở `docs/agent/ke-hoach/README.md`; PRD và kế hoạch của `architect`, `figure-it-out` cũng lưu ở đó
- `docs/ghi-chu/`: tài liệu người dùng lưu; chỉ đọc khi người dùng nhắc tên hoặc chủ đề (đường dẫn nằm trong file khác không tính là nhắc), chỉ ghi khi được bảo; tài liệu agent cần đọc thường xuyên để ở `docs/`, không để ở đây
- Báo cáo đồ án (Word, các chương `.md`, tài nguyên ở `tai-nguyen/`): `docs/bao-cao/`, ngừng cập nhật từ 2026-11-25; khi viết Word từ các chương `.md` thì bỏ mọi đường dẫn nội bộ (`docs/...`, `tools/...`) và cập nhật số liệu theo `docs/agent/nghiep-vu/` vì `.md` đã cũ; như mọi thứ trong `docs/ghi-chu/`, chỉ đọc khi được nhắc
- Rà soát: `/code-review`, `/ponytail-review` (code); skill `impeccable` (giao diện)
- Lưu trữ: không có thư mục lưu trữ; tài liệu lỗi thời hoặc sai thì xóa hẳn (git còn lịch sử)

## Cách vận hành bộ nhớ
- Đầu phiên: đọc `AGENTS.md`, rồi `docs/agent/tien-trinh.md`.
- Cuối phiên (hoặc ngay khi người dùng báo dừng / nghỉ / chốt phiên): tự động cập nhật `docs/agent/tien-trinh.md` (và file kế hoạch đang làm ở `docs/agent/ke-hoach/`), thêm quyết định mới vào file module ở `docs/agent/nghiep-vu/` hoặc `docs/agent/quyet-dinh.md` (nếu có), cập nhật `docs/agent/kien-truc-code.md` nếu quy ước đổi, rồi xuất tóm tắt bàn giao phiên (đã làm gì, trạng thái test/git, việc tiếp theo kèm model + effort đề xuất) mà không cần nhắc từng bước.
- Lưu vào `docs/ghi-chu/` chỉ khi người dùng bảo: mỗi chủ đề một file, tên file nói rõ chủ đề.
- Khi mình nhắc lại một điều từ lần thứ 2 trở đi: đề xuất 1 dòng để thêm vào `AGENTS.md` (hoặc `/correct` nếu biến được thành kiểm tra tự động), chỉ thêm khi mình đồng ý.
- Giữ `AGENTS.md` dưới 50 dòng; nếu dài hơn, đề xuất tách chi tiết sang `docs/`.
- Không viết quy tắc vào `CLAUDE.md` (chỉ là cầu nối `@AGENTS.md`).
