---
name: ve-so-do
description: Vẽ hoặc vẽ lại sơ đồ của báo cáo Kairo (tổng quan, kiến trúc, các lớp MVC, điều hướng, trạng thái việc, ERD). Dùng khi người dùng nhắc sơ đồ, hình trong báo cáo, ERD, site map, state machine.
---

# Vẽ sơ đồ báo cáo

Cách quản lý công cụ nằm ở `tools/README.md` (đọc bảng "cách vẽ từng loại" trước). Đầu ra ở `docs/bao-cao/tai-nguyen/chuong-N/`. Báo cáo ngừng cập nhật từ 2026-11-25, chỉ vẽ khi người dùng bảo.

- 5 sơ đồ kiến trúc, điều hướng, trạng thái: mỗi sơ đồ một script trong `tools/so-do/` (`tong_quan`, `kien_truc`, `cac_lop`, `dieu_huong`, `trang_thai`; `chung.py`, `c4.py` dùng chung): sửa script rồi chạy `python tools/so-do/<tên>.py`, hoặc `ve_tat_ca.py [phần tên]`. Cần Graphviz (`C:/Program Files/Graphviz/bin/dot.exe`) và `npm ci` (site map ra PNG qua Playwright).
- ERD: `python tools/so-do/erd/<generate*.py>` từ `docs/agent/erd.dbml`, rồi `node tools/so-do/erd/render_png.mjs`.
- Use case, tuần tự: sửa `.puml`, dựng bằng PlantUML (cần Java 11+, máy này PATH là Java 8; JDK 21 ở `C:\Program Files\Eclipse Adoptium\jdk-21.0.12.101-hotspot\bin`; `tools/plantuml.jar` ngoài git). Hoạt động (75/75 UC): sửa script trong `tools/so-do/hoat_dong/` rồi chạy `python tools/so-do/hoat_dong/ve_tat_ca.py`.

Quy ước: sơ đồ có script thì sửa script rồi chạy lại, không sửa tay đầu ra. Kiểu hiện tại: đơn sắc trắng đen, phông Arial. Xem ảnh PNG sau mỗi lần vẽ, đổi chú thích dưới hình trong chương `.md` nếu đổi cách vẽ, và nhớ cập nhật `tools/README.md`.
