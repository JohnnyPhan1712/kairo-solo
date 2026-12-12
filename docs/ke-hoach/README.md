# Kế hoạch việc lớn

Mỗi việc lớn (nhiều module, nhiều phiên) có một file `YYYY-MM-DD-<ten-viec>.md` ở đây. Agent đọc file khi `docs/tien-trinh.md` trỏ tới.

File đi qua các trạng thái: **ý tưởng** (ghi lời người dùng + câu hỏi cần chốt) → **đang chốt** (grill bằng skill `grilling`, khảo sát) → **đã duyệt** (có các bước, người dùng đồng ý) → **đang làm** → gộp xong thì xóa. Chưa duyệt thì không code.

- PRD (`/prp-prd`, chỉ khi ý tưởng còn mơ hồ) và kế hoạch (`planner`, `/prp-plan`, skill `blueprint`) đều lưu ở đây, không lưu vào `.claude/PRPs/` hay `plans/` như mặc định của ECC. PRD đặt tên `...-prd.md`.
- Người dùng duyệt kế hoạch rồi mới code; code trên nhánh `feat/<ten-viec>`.
- Xong bước nào đánh dấu `[x]` ngay; cuối phiên cập nhật cả file kế hoạch lẫn dòng trỏ trong `tien-trinh.md`.
- Quyết định chốt trong lúc làm ghi vào mục Quyết định của file module ở `docs/nghiep-vu/` (quyết định chung vào `docs/quyet-dinh.md`), không ghi ở đây; đổi hành vi thì sửa luôn quy tắc, use case của module.
- Gộp vào `main` xong: tóm tắt vào `tien-trinh.md`, rồi xóa file kế hoạch (xem lại bằng `git log -- docs/ke-hoach/`).

## Mẫu

```markdown
# <Tên việc>

- Nhánh: `feat/<ten-viec>` · Bắt đầu: YYYY-MM-DD · Trạng thái: đang làm bước N/M
- Mục tiêu: <một câu>
- Không làm: <phạm vi loại trừ>

## Các bước
- [ ] 1. <tên bước>
  - Bối cảnh: <đủ để phiên mới đọc vào làm được ngay>
  - File: <các file bị đụng>
  - Xong khi: <tiêu chí, lệnh kiểm tra>
- [ ] 2. ...

## Rủi ro
- <rủi ro và cách giảm>
```
