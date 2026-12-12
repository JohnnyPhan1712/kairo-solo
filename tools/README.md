# Công cụ của repo

Mặc định `/tools/*` bị git bỏ qua (xem `.gitignore`); chỉ những mục dưới đây được theo dõi. Công cụ mới cần giữ lâu thì thêm một dòng `!/tools/<ten>` vào `.gitignore` và một dòng vào bảng này.

| Công cụ | Làm gì | Chạy |
|---|---|---|
| `danh-so.php` | Đánh số BR, UC, module cho `docs/agent/nghiep-vu/` | `php tools/danh-so.php` (thêm `--check` để chỉ kiểm) |
| `so-do/` | Vẽ 5 sơ đồ kiến trúc, điều hướng, trạng thái (C4, site map, UML state machine; đơn sắc trắng đen) bằng Graphviz, ra `.svg` và `.png` | `python tools/so-do/ve_tat_ca.py` (thêm một phần tên để vẽ riêng 1 sơ đồ), hoặc chạy thẳng `tong_quan.py`, `kien_truc.py`, `cac_lop.py`, `dieu_huong.py`, `trang_thai.py`; `chung.py` và `c4.py` là phần dùng chung; cần Graphviz (`winget install Graphviz.Graphviz`); riêng site map tự bố cục bằng Python, ra PNG qua `so-do/render_png.mjs` (cần `npm ci`); thư mục con `so-do/erd/` riêng cho ERD (xem bảng "Sơ đồ báo cáo" bên dưới) |

Antigravity dùng chung skill của `.claude/skills/` qua junction `.agents/skills` (git bỏ qua, máy khác hoặc bản clone mới tự tạo): `New-Item -ItemType Directory .agents; New-Item -ItemType Junction -Path .agents\skills -Target .claude\skills` (PowerShell, không cần quyền admin).

## Sơ đồ báo cáo: cách vẽ từng loại
Đầu ra nằm ở `docs/bao-cao/tai-nguyen/chuong-N/`; báo cáo đã ngừng cập nhật từ 2026-11-25, chỉ vẽ lại khi cần.

| Loại | Cách vẽ | Ghi chú |
|---|---|---|
| ERD (`chuong-2/erd/`) | Python trong `so-do/erd/`, rồi `node tools/so-do/erd/render_png.mjs` ra PNG | `generate_chen_compact.py`, `generate_crows_foot.py`, `generate_slide_erd.py` (mỗi cái một kiểu, chạy `python tools/so-do/erd/<tên>.py`); `schema.py` là dữ liệu chung; PNG cần `npm ci` (dùng Playwright) |
| Use case, tuần tự, luồng request | Viết tay `.puml` cạnh ảnh, dựng bằng PlantUML | `java -jar tools/plantuml.jar -tpng <tệp>.puml`; cần Java 11 trở lên (PATH máy này đang là Java 8); `plantuml.jar` 30 MB nằm ngoài git, tải từ trang PlantUML |
| Hoạt động | Sửa tay `.drawio` trong draw.io, xuất PNG | không có script sinh |
| Tổng quan (Hình 1.1), kiến trúc, các lớp MVC, điều hướng, trạng thái việc | Python trong `so-do/`: C4 mức Context, Container, Component và UML state machine, đơn sắc trắng đen, qua Graphviz; site map tự bố cục (cây Home, Section, Subpage) | sửa script của sơ đồ đó trong `so-do/` rồi chạy lại; thay cho Mermaid cũ |

## Quy ước
- Sơ đồ nào có script sinh thì sửa script (hoặc dữ liệu của nó) rồi chạy lại, không sửa tay tệp đầu ra.
- Script mới đặt trong `tools/<ten>/`, ghi đường ra rõ ở đầu tệp, và thêm vào bảng trên cùng commit.
