# Ghi chú khảo sát FullCalendar và Schedule-X

Nguồn: duyệt demo https://fullcalendar.io/docs/external-dragging-demo bằng Playwright ngày 2026-10-18 (ảnh `01` cùng thư mục); đọc trang tài liệu External Dragging, trang giấy phép của FullCalendar và tài liệu của Schedule-X; đọc siêu dữ liệu gói bằng `npm view` (chỉ đọc registry, không cài gì). Schedule-X chỉ đọc tài liệu và npm, **chưa chạy demo**.

## FullCalendar

- Demo chạy **FullCalendar 7.1.3** (trang nạp `cdn.jsdelivr.net/npm/fullcalendar@7.1.3/all/global.min.js` và theme "monarch").
- Bố cục demo: hộp "Draggable Events" (My Event 1 đến 5 và ô "remove after drop") bên trái, lịch bên phải với ba chế độ Month, Week, Day. Week là lưới giờ có hàng "All-day" phía trên (ảnh `01`).
- Đã thử trên Week: kéo "My Event 1" thả vào Thứ Tư lúc 10:00 thì thành khối dài 1 giờ (độ dài mặc định); kéo cạnh dưới để giãn thì nhãn đổi thành "11:00 – 1:30" (khối khớp theo ô 30 phút); kéo thân khối thì dời giờ hoặc ngày; thả thêm "My Event 2" vào Thứ Sáu 9:00. Tên lớp CSS của bản 7 bị băm nên các thao tác chuột được mô phỏng bằng sự kiện `mousedown`, `mousemove`, `mouseup` trong trang; kết quả là khối thật sự xuất hiện và đổi kích thước.
- Tài liệu External Dragging: dùng `Draggable` của plugin interaction, lịch cần `droppable: true`; `eventData` (đối tượng hoặc hàm nhận phần tử đang kéo) hoặc thuộc tính `data-event` (JSON hợp lệ) mô tả sự kiện sẽ tạo; `duration` (ví dụ `"02:00"`) đặt độ dài; `startTime` dùng khi thả vào ô cả ngày; `create: false` để không tạo sự kiện. Callback `drop` luôn bắn khi thả phần tử ngoài; `eventReceive` chỉ bắn khi sự kiện được tạo. Trang không mô tả cách hoàn nguyên khi thả thất bại, **chưa kiểm tra**.
- Giấy phép (trang license): các plugin không premium và gói `fullcalendar` phát hành theo MIT, gồm "free use in commercial projects"; plugin premium và gói `fullcalendar-scheduler` có giấy phép riêng. Trang không liệt kê từng plugin.
- Phân phối (npm registry, 2026-10-18): `fullcalendar` 7.1.3, giấy phép MIT, là một gói với các subpath `./timegrid`, `./interaction`, `./daygrid`, `./list`, `./all`, `./themes/*`; phụ thuộc `preact`, `@fullcalendar/core` 7.1.3 và peer `temporal-polyfill`. Các gói lẻ `@fullcalendar/timegrid` và `@fullcalendar/interaction` vẫn ở **6.1.22** (dist-tag `latest`), trong khi `@fullcalendar/core` đã là 7.1.3 ("FullCalendar core types package"). Hai dòng phiên bản không trộn lẫn được; khi dùng phải chọn một dòng cho tất cả các gói.

## Schedule-X (chỉ đọc tài liệu)

- Trang tài liệu plugin Drag and Drop (`schedule-x.dev/docs/calendar/plugins/drag-and-drop`) ghi: "This is a premium plugin which requires an active license to be used", gói `@sx-premium/drag-and-drop`. Trang plugin Resize ghi cùng câu, gói `@sx-premium/resize`. Hai gói `@sx-premium/*` không có trên npm registry công khai (trả 404).
- Trên npm còn `@schedule-x/drag-and-drop` 3.7.3 (MIT) và `@schedule-x/resize` 3.7.3, trong khi `@schedule-x/calendar` là 4.9.1. Chưa kiểm tra chúng có tương thích với lõi 4.x hay còn được hỗ trợ không.
- Các trang đã đọc không nhắc việc kéo phần tử ngoài lịch (danh sách việc) vào lịch; chưa xác nhận bằng demo. Trang chủ không nêu giấy phép của lõi.
