# Activity diagram (draw.io)

53 sơ đồ hoạt động của Kairo (mã UCmm.nn theo `docs/nghiep-vu/`), vẽ theo `docs/nghiep-vu/` và `docs/notes/use-case-da-sua.md` và luồng thật của web (`docs/notes/luong-activity.md`, code `f5c03e8`). Kiểu vẽ theo `TemplateActivity/`: khung tiêu đề xám, các làn Tác nhân | Hệ thống | Cơ sở dữ liệu (thêm làn ngoài khi cần), hành động bo góc, rẽ nhánh hình thoi kèm nhãn `[điều kiện]`, bảng CSDL là hình chữ nhật (tên bảng viết thường như ERD).

## Mở và sửa
- Mỗi UC một tệp `NN_Ten.drawio`; `kairo-activity-all.drawio` gộp cả 53 sơ đồ, mỗi sơ đồ một trang.
- Mở bằng draw.io: web (app.diagrams.net › File › Open from › Device), draw.io Desktop, hoặc extension "Draw.io Integration" của VS Code. Tệp là XML thuần của draw.io nên sửa, kéo, đổi chữ trực tiếp được.
- Các làn là swimlane lồng nhau: kéo cả khung thì các ô đi theo. Đường nối là orthogonal; kéo điểm giữa đường để chỉnh nếu cần.
- Ảnh PNG sẵn ở `png/` (cùng tên tệp .drawio). Xuất lại sau khi sửa: trong draw.io dùng File › Export as › PNG, hoặc chạy `node docs/diagrams/activity/_tools/export-png.cjs` ở gốc repo (cần `npm ci`, dùng trình xem của draw.io trong Chromium headless).

## Sinh lại từ spec
Spec ngắn gọn ở `_tools/specs.txt` (mỗi ô: loại, làn, hàng, cột, chữ; mỗi đường: `a>b [nhãn] @cổng-ra:cổng-vào`).

```
cd docs/diagrams/activity/_tools
python -I build.py specs.txt ..
PYTHONPATH=. python check.py specs.txt   # kiểm ô chồng nhau, tràn làn, nhánh cụt, đường xuyên ô
```

Sinh lại sẽ **ghi đè** các tệp `.drawio`; nếu đã sửa tay trong draw.io thì sửa luôn spec hoặc đừng sinh lại tệp đó.

## Danh sách
Mã UC theo `docs/nghiep-vu/` (cập nhật 2026-12-06: 33 sơ đồ cũ đổi sang mã mới, thêm 20 sơ đồ mới theo nhóm A và B đã duyệt; UC chỉ xem hoặc đơn giản chưa vẽ).

| UC | Tệp |
|---|---|
| UC01.01 | 01.01_Dang_ky |
| UC01.02 | 01.02_Dang_nhap_xuat_mat_khau |
| UC02.03 | 02.03_Xem_sua_chi_tiet_viec |
| UC02.04 | 02.04_Hoan_thanh_mo_lai_viec |
| UC02.05 | 02.05_Them_sua_viec_con |
| UC02.06 | 02.06_Noi_go_phu_thuoc |
| UC02.08 | 02.08_Xoa_viec |
| UC03.01 | 03.01_Tao_sua_luu_tru_xoa_du_an |
| UC03.03 | 03.03_Moi_quan_ly_thanh_vien |
| UC03.04 | 03.04_Tham_gia_qua_loi_moi |
| UC03.05 | 03.05_Roi_du_an |
| UC03.06 | 03.06_Chuyen_chu_du_an |
| UC04.02 | 04.02_Quan_ly_tab_view |
| UC04.04 | 04.04_Them_sua_xoa_field_Field_access |
| UC05.01 | 05.01_Xem_dieu_chinh_tien_do_Gantt |
| UC06.02 | 06.02_Len_ke_hoach_cho_viec |
| UC06.03 | 06.03_Sua_xoa_khoi_gio |
| UC06.04 | 06.04_Ra_viec_dau_ngay |
| UC07.01 | 07.01_Ghi_gio_da_lam |
| UC07.02 | 07.02_Bam_gio_bang_dong_ho |
| UC07.03 | 07.03_Dat_budget_theo_doi_chi_phi |
| UC07.04 | 07.04_Nop_duyet_timesheet |
| UC09.01 | 09.01_Binh_luan_trong_viec |
| UC09.02 | 09.02_Gui_tra_loi_xoa_message |
| UC10.01 | 10.01_Quan_ly_tep_va_link |
| UC10.02 | 10.02_Tao_soan_xoa_page_ghim_tab |
| UC11.02 | 11.02_Lay_bien_ban_Google_Meet |
| UC11.03 | 11.03_Tu_ghi_am_cuoc_hop |
| UC11.04 | 11.04_Xem_bien_ban_duyet_goi_y |
| UC11.05 | 11.05_Gan_meeting_vao_du_an |
| UC11.07 | 11.07_Len_lich_hop_du_an |
| UC12.02 | 12.02_Gui_email_nhac_va_tong_hop |
| UC12.03 | 12.03_Xem_Inbox |
| UC13.01 | 13.01_Them_sua_xoa_nguon_lich |
| UC13.02 | 13.02_Dong_bo_nguon_lich |
| UC13.03 | 13.03_Chuyen_su_kien_thanh_viec |
| UC13.04 | 13.04_Ket_noi_Google |
| UC13.06 | 13.06_Hien_han_tren_Google_Calendar |
| UC13.07 | 13.07_Dang_ky_lich_ke_hoach |
| UC13.08 | 13.08_Nhan_email_thanh_viec |
| UC13.10 | 13.10_Gan_tep_Google_Drive |
| UC13.11 | 13.11_Xuat_danh_sach_viec_CSV |
| UC13.12 | 13.12_Nhap_viec_tu_CSV |
| UC14.01 | 14.01_Ket_noi_ung_dung_AI |
| UC14.02 | 14.02_Agent_doc_ghi_du_lieu |
| UC14.03 | 14.03_Hoan_tac_thao_tac_agent |
| UC14.04 | 14.04_Them_thanh_vien_qua_agent |
| UC14.05 | 14.05_Cap_nhat_tai_lieu_bang_page_moi |
| UC15.01 | 15.01_Hoan_tac_Undo |
| UC15.02 | 15.02_Lich_su_khoi_phuc_gia_tri |
| UC15.03 | 15.03_Xem_Activity_cua_du_an |
| UC15.04 | 15.04_Trash_khoi_phuc |
| UC16.01 | 16.01_Quan_ly_khoa_mo_khoa_tai_khoan |
