# Sơ đồ hoạt động (activity diagram, draw.io)

54 sơ đồ hoạt động của Kairo, mã `UCmm.nn` theo `docs/nghiep-vu/`. Kiểu vẽ: khung tiêu đề xám, các làn Tác nhân | Hệ thống | Cơ sở dữ liệu (thêm làn ngoài khi cần), hành động bo góc, rẽ nhánh hình thoi kèm nhãn `[điều kiện]`, bảng CSDL là hình chữ nhật (tên bảng viết thường như ERD).

## Mở và sửa
- Mỗi UC một tệp `UCnn.nn_Ten.drawio`, kèm ảnh `.png` cùng tên nằm cạnh; `kairo-activity-all.drawio` gộp các sơ đồ, mỗi sơ đồ một trang.
- Mở bằng draw.io: web (app.diagrams.net › File › Open from › Device), draw.io Desktop, hoặc extension "Draw.io Integration" của VS Code. Tệp là XML thuần của draw.io nên sửa, kéo, đổi chữ trực tiếp được.
- Các làn là swimlane lồng nhau: kéo cả khung thì các ô đi theo. Đường nối là orthogonal; kéo điểm giữa đường để chỉnh nếu cần.
- Xuất lại ảnh sau khi sửa: trong draw.io dùng File › Export as › PNG.
