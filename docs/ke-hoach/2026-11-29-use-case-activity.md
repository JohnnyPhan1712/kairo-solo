# Sửa use case cho khớp web thật và vẽ activity diagram

- Nhánh: `docs/use-case-activity` · Bắt đầu: 2026-11-29 · Trạng thái: bước 1–2 xong (use case đã soạn), chờ người dùng xem; tiếp theo bước 3 (vẽ)
- Mục tiêu: use case trong `docs/nghiep-vu/` mô tả đúng trang web đang chạy, rồi vẽ activity diagram cho các UC có rẽ nhánh theo đúng luồng đó.
- Nguồn: luồng thật ở `docs/ghi-chu/luong-activity.md`; danh sách câu lệch ở `docs/ghi-chu/doi-chieu-uc.md`. Web đang chạy trùng code HEAD `f5c03e8`.
- Không làm: không sửa code (3 lỗi nghi ngờ ghi riêng ở cuối); không sửa báo cáo Word và `docs/bao-cao/` (đã đóng băng).

## Con số

### Use case cần sửa: 17 UC + 3 BR, trong 7 file
| File `docs/nghiep-vu/` | UC | BR | Mức sửa |
|---|---|---|---|
| `viec.md` | UC05, UC06, UC08, UC10 | BR58 | Vừa: câu toast, ngoại lệ 403/404, bỏ "menu khối lỡ" ở UC06 1b, Timeline → Gantt |
| `to-chuc-viec.md` | UC12 | | Nhỏ: Import CSV không nằm ở Options, thêm 403/404/409 |
| `du-an.md` | UC17, UC21, UC22, UC48 | BR18 | Vừa: UC21 có dòng Inbox `assigned`, hạn mức lời mời, 429/404 |
| `lap-ke-hoach.md` | UC26, UC27 | | Nhỏ: Gantt, From previous days, toast Undo |
| `tich-hop.md` | UC29, UC30, UC31 | BR33 | **Lớn ở UC31** (kiểm DKIM trên `body-mime`, route `/mime`); nhỏ ở UC29, UC30 |
| `thong-bao.md` | UC35 | | Nhỏ: thêm công tắc, Out of office |
| `lich-su.md` | UC38, UC40 | | Vừa: bước hỏi xác nhận ở trình duyệt; UC40 mục bị ẩn chứ không tắt nút |

Sửa theo hướng **đúng với web**, tức là use case chạy theo code, không phải ngược lại.

### Activity diagram cần vẽ
- **Bắt buộc: 17 sơ đồ.** Gồm 16 UC đã chọn từ trước: UC05, 06, 08, 10, 12, 17, 21, 22, 26, 27, 29, 30, 31, 35, 38, 40. Thêm UC48 (Rời dự án), vì phần này đã tách khỏi UC22 trong use case mới. Sơ đồ UC10 cũ trên Lucid đã lỗi thời nên vẽ lại.
- **Tùy chọn: thêm 13 sơ đồ** cho các UC mới (UC44–67) có rẽ nhánh thật: UC33 (link iCal lịch kế hoạch), UC50 (Your day), UC51 (kết nối Google), UC53 (hiện hạn trên Google Calendar), UC54–58 (MCP: kết nối, agent đọc/ghi, Undo, thêm thành viên, cập nhật tài liệu), UC62 (biên bản Meet), UC63 (tự ghi âm), UC64 (duyệt việc gợi ý), UC67 (Google Drive). Nếu vẽ đủ thì tổng là **30 sơ đồ**.
  - Nếu làm UC mới thì use case của 13 UC này cũng phải được đối chiếu với web trước khi vẽ. Phần này chưa làm.
- Không vẽ: các UC còn lại (CRUD hoặc chỉ xem).

## Đã chốt (2026-11-29)
- Vẽ **30** sơ đồ, dựa trên use case mới. Use case sửa **ghi vào file mới** `docs/ghi-chu/use-case-da-sua.md`, giữ nguyên `docs/nghiep-vu/` (format như file cũ, mỗi UC ghi file gốc và đã sửa gì). UC21: sửa use case cho đúng web.
- Còn chờ: công cụ vẽ, nơi lưu sơ đồ.

## Câu hỏi ban đầu
1. Vẽ **17** sơ đồ hay **30** (17 + 13 UC mới)?
2. UC21/BR18: sửa use case thành "có dòng Inbox `assigned`" cho đúng web (đề xuất), hay giữ use case rồi sửa code?
3. Công cụ vẽ:
   - (a) **PlantUML** (đề xuất): có làn Người dùng | Hệ thống | CSDL như mẫu, lưu `.puml` và xuất PNG ngay trong repo, sửa lại dễ. Sequence của dự án cũng đang vẽ bằng PlantUML.
   - (b) draw.io: có tệp `.drawio` + PNG.
   - (c) Agent viết đặc tả từng sơ đồ, người dùng tự vẽ trên Lucid như trước.
4. Nơi lưu sơ đồ: `docs/diagrams/activity/` (đề xuất), mỗi UC một file `NN_TenUseCase.puml` + `.png`.

## Các bước (sau khi duyệt)
- [x] 1. Sửa use case 17 UC + BR18, BR33, BR58 theo `docs/ghi-chu/doi-chieu-uc.md`
  - File: ghi vào `docs/ghi-chu/use-case-da-sua.md` (không sửa 7 file ở bảng trên).
  - Xong khi: mọi câu trong `doi-chieu-uc.md` đã sửa hoặc được ghi lý do giữ nguyên; ghi dòng Quyết định vào file module khi có đổi hành vi.
- [x] 2. (Đã chọn 30) Đối chiếu 13 UC mới với code và web, sửa use case của chúng
- [x] 3. Vẽ activity cho 17 UC (hoặc 30), theo `luong-activity.md` và use case đã sửa
  - Mỗi sơ đồ: làn tác nhân | Hệ thống | CSDL (thêm làn ngoài khi cần), nút rẽ có điều kiện, bảng CSDL viết thường.
  - Xong khi: đủ tệp nguồn + PNG; mỗi sơ đồ được đối chiếu lại với use case.
- [ ] 4. Người dùng xem; sửa theo góp ý; commit trên nhánh, gộp `main`, push lên `kairo-solo`.
- [ ] 5. Cập nhật `handoff.md`, `changelog.md`, `tien-do.md`.

## Lỗi code nghi ngờ (ngoài phạm vi, chờ quyết định riêng)
1. Sync all dừng ở nguồn lịch thứ 11 vì giới hạn 10 lần/phút (UC29).
2. Đổi dự án qua API giữ người phụ trách là Chỉ xem (UC05, `TaskService.php:305`).
3. UC31: tệp thứ 11 trở đi không đếm vào số tệp bị bỏ; `email_issue` để lộ tên dự án cho người không là thành viên.

Sơ đồ vẽ theo hành vi hiện tại. Nếu sau này sửa lỗi thì cập nhật lại sơ đồ.

## Rủi ro
- Code đổi tiếp trong lúc vẽ → sơ đồ lệch lại. Cách giảm: ghi commit đối chiếu (`f5c03e8`) ở đầu mỗi sơ đồ.
- Sơ đồ quá to (UC05, UC31). Cách giảm: chỉ giữ rẽ nhánh nghiệp vụ, gộp các lỗi 422 cùng loại vào một nút.
