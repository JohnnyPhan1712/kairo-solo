# Công cụ của repo

Mặc định `/tools/*` bị git bỏ qua (xem `.gitignore`); chỉ những mục dưới đây được theo dõi. Công cụ mới cần giữ lâu thì thêm một dòng `!/tools/<ten>` vào `.gitignore` và một dòng vào bảng này.

| Công cụ | Làm gì | Chạy |
|---|---|---|
| `danh-so.php` | Đánh số BR, UC, module cho `docs/nghiep-vu/` | `php tools/danh-so.php` (thêm `--check` để chỉ kiểm) |
| `erd/` | Vẽ ERD từ `docs/erd.dbml` (3 kiểu), xuất SVG, `.drawio`, `.html`, rồi `.png` | xem bên dưới |

## Sơ đồ báo cáo: cách vẽ từng loại
Đầu ra nằm ở `docs/bao-cao/tai-nguyen/chuong-N/`; báo cáo đã ngừng cập nhật từ 2026-11-25, chỉ vẽ lại khi cần.

| Loại | Cách vẽ | Ghi chú |
|---|---|---|
| ERD (`chuong-2/erd/`) | Python trong `erd/`, rồi `node tools/erd/render_png.mjs` ra PNG | `generate_chen_compact.py`, `generate_crows_foot.py`, `generate_slide_erd.py` (mỗi cái một kiểu, chạy `python tools/erd/<tên>.py`); `schema.py` là dữ liệu chung; PNG cần `npm ci` (dùng Playwright) |
| Use case, tuần tự, luồng request | Viết tay `.puml` cạnh ảnh, dựng bằng PlantUML | `java -jar tools/plantuml.jar -tpng <tệp>.puml`; cần Java 11 trở lên (PATH máy này đang là Java 8); `plantuml.jar` 30 MB nằm ngoài git, tải từ trang PlantUML |
| Hoạt động | Sửa tay `.drawio` trong draw.io, xuất PNG | không có script sinh |
| Mermaid `.mmd` | Viết tay, không có công cụ dựng trong repo | 5 sơ đồ; cần vẽ lại thì chuyển sang PlantUML hoặc draw.io |

## Quy ước
- Sơ đồ nào có script sinh thì sửa script (hoặc dữ liệu của nó) rồi chạy lại, không sửa tay tệp đầu ra.
- Script mới đặt trong `tools/<ten>/`, ghi đường ra rõ ở đầu tệp, và thêm vào bảng trên cùng commit.
