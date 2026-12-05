# Phân công nắm nghiệp vụ (6 người)

Cập nhật: 2026-12-06. Mục đích: mỗi người hiểu sâu phần mình để trả lời câu hỏi khi bảo vệ; demo do một người làm theo kịch bản riêng. Module theo `docs/nghiep-vu/` (16 module).

| Người | Module phụ trách | Cần biết thêm |
|---|---|---|
| Huy | 04 View và tổ chức việc, 05 Tiến độ và nguồn lực, 11 Cuộc họp + phần chung | 02, 13 |
| Thế Anh | 03 Dự án, 07 Thời gian và chi phí, 08 Báo cáo | 05, 15 |
| Phát | 13 Tích hợp và nhập xuất, 14 MCP | 03, 11 |
| Chiến | 02 Việc, 09 Trao đổi, 15 Lịch sử và khôi phục | 05, 12 |
| Khang | 06 Lập kế hoạch cá nhân, 10 Tài liệu | 01, 05 |
| Quân | 01 Tài khoản và cài đặt, 12 Thông báo, 16 Quản trị | 06, 09 |

**Cần biết thêm:** chỉ cần nắm chỗ module đó dùng tới phần của mình, không học cả module; mục "Liên quan" trong từng use case chỉ ra chỗ đó.

- Huy: Gantt dùng phụ thuộc giữa việc (02); cuộc họp cần kết nối Google (13).
- Thế Anh: Workload dùng giờ ghi và đơn giá (05); bảng Contribution lấy từ nhật ký (15).
- Phát: Import CSV đưa việc vào dự án (03); Meet dùng kết nối Google (11).
- Chiến: Gantt dùng phụ thuộc (05); bình luận và @mention sinh thông báo (12).
- Khang: Planner dùng giờ làm việc (01); Workload so với Planner (05).
- Quân: giờ làm việc dùng cho Planner (06); thông báo sinh ra từ bình luận (09).

**Phần chung (Huy):** tổng quan sản phẩm và tác nhân, ma trận phân quyền, yêu cầu phi chức năng (NFR), kiến trúc code và CSDL, triển khai (VPS, CI, bộ lập lịch).

**Phân quyền:** Thế Anh trả lời ai được làm gì (vai trò trong dự án); Huy trả lời hệ thống chặn thế nào (Policy ở máy chủ, lỗi 403).

**Google Cloud:** Huy (11) và Phát (13) cần có email trong Test users mới dùng được Connect Google.
