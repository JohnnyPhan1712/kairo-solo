# Chương 6. Kết quả và kết luận

## 6.1. Kết quả đạt được

**Bảng 6.1. Mức độ đáp ứng mục tiêu và yêu cầu**

| Mục tiêu / Yêu cầu | Mức độ đáp ứng | Minh chứng |
| --- | --- | --- |
| | | |

## 6.2. So sánh với các hệ thống tương tự

**Bảng 6.2. So sánh sản phẩm với các hệ thống tương tự**

| Tiêu chí | Đề tài | Asana | Super Productivity |
| --- | --- | --- | --- |
| | | | |

## 6.3. Ưu điểm

- [Gạch đầu dòng]

## 6.4. Hạn chế

- [Gạch đầu dòng, nêu rõ nguyên nhân]

## 6.5. Bài học rút ra

[Về kỹ thuật, quản lý dự án, làm việc nhóm]

## 6.6. Hướng phát triển

- Nhãn (Tags) gom chủ đề xuyên dự án: hiện Kairo không có Tags, muốn quản lý riêng một chủ đề thì tạo dự án. Điểm yếu: một việc chỉ thuộc một dự án, không gom được một chủ đề trải trên nhiều dự án, và chuyển việc sang dự án khác thì mất giá trị field của dự án cũ (BR10).
- Bảng dữ liệu có cấu trúc (như Tables của Asana) liên kết bản ghi với việc, và ghi chú cuộc họp tự động (AI Meetings).
- Tách giá trị field khỏi cột JSON `tasks.field_values`: hiện section, field dự án và field cá nhân của người phụ trách nằm chung một cột nên không đặt được khóa ngoại, không đánh chỉ mục theo section và nhiều chỗ phải nhớ lọc field cá nhân. Hướng: bảng `task_field_values(task_id, field_id, value)`, tối thiểu là cột section riêng và giá trị cá nhân theo `(task_id, user_id)`.
- Hạn "cả ngày" lưu riêng: hiện hạn chỉ có ngày được mã hóa bằng giờ 23:59:59 theo múi giờ người dùng, nên người ở múi giờ khác hoặc đổi múi giờ thấy lệch một ngày. Hướng: tách `due_date` (DATE) và `due_time` (TIME, cho phép rỗng).
