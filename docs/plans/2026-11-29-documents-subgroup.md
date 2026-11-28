# Subgroup cho Documents

- Nhánh: `feat/documents-subgroup` · Chốt: 2026-11-29 · Trạng thái: **đã chốt nghiệp vụ, chờ duyệt bước**
- Mục tiêu: Documents nhóm được hai cấp, giống Subgroup của List việc.
- Không làm: khóa nhóm mới, nhóm cấp ba.

## Quyết định đã chốt (grill 2026-11-29)
- Nhóm con chọn trong cùng danh sách khóa với nhóm (File type, Source, Attached by, Project ở My tasks, Category), trừ khóa đang dùng cho nhóm cha.
- Có ở cả Grid và List (đổi dạng không mất nhóm con); Grid: tiêu đề nhóm con là dòng nhỏ, thẻ ở dưới.
- Nhóm con thu gọn được (khóa `g.key + '/' + sg.key`, lưu localStorage như List việc); `subgroup` lưu vào view config như việc.

## Các bước
- [ ] 1. Tính nhóm con
  - Bối cảnh: `view-documents.js:8-25` `groupItems` (nhóm một cấp, nhóm thu gọn dồn cuối); List việc tính nhóm con ở `view-options.js` `subgroupList` :263, `subKey` :270, `groups` gắn `subs` :325-333, `bucketsOf` :293.
  - Làm: `groupItems` gắn `subs` cho mỗi nhóm khi có `cfg.subgroup`, dùng lại cách nhóm của chính nó (gọi lại theo khóa con), không chép logic của việc. `subgroupList` cho Documents trả các khóa Documents trừ khóa nhóm.
  - Xong khi: nhóm File type + nhóm con Attached by ra đúng cây như ví dụ trong grill.
- [ ] 2. Giao diện
  - Bối cảnh: chọn Subgroup ở `view-parts.blade.php:104-146`, `col-head.blade.php:51-52`; Documents render grid `task-view.blade.php:563`, list :596; nhóm con của việc render ở :239-250.
  - Làm: mở mục Subgroup cho Documents; render nhóm con ở grid và list, nút thu gọn.
  - Xong khi: trên trình duyệt, cả grid và list: chọn, thu gọn, tải lại trang vẫn giữ subgroup (view config), đổi dạng vẫn giữ.
- [ ] 3. Kiểm, tài liệu
  - `ViewController::KEYS` đã có `subgroup` (:26, :203), chỉ cần test lưu view Documents có `subgroup`.
  - Sửa file nghiệp vụ Documents ở `docs/nghiep-vu/`; `php-reviewer` nếu đụng PHP.

## Rủi ro
- `task-view.blade.php` dài: nếu phần Documents phình thêm nhiều, tách partial.
