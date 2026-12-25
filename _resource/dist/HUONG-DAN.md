# Bee Resort – hướng dẫn nhanh

## Cài đặt

- **Site mới, có sẵn nội dung demo:** giải nén `bee_resort_quickstart_1.0.0.zip` lên hosting, mở tên miền và làm theo trình cài đặt Joomla. Cần MySQL/MariaDB.
- **Site Joomla đang chạy:** System → Install → Extensions, tải lên `pkg_bee_resort_1.0.0.zip` (gồm template, plugin Bee và module Flex Layout). Sau đó vào System → Site Template Styles, đặt **Bee Resort** làm mặc định. Gói này không có nội dung demo.

## Sửa ở đâu

| Muốn sửa | Vào |
|---|---|
| Logo, màu, font, header, menu mobile, độ rộng | System → Site Template Styles → Bee Resort |
| Ảnh lớn đầu trang, tiêu đề, mô tả đầu trang | Menus → mục menu → Page Heading và các ô Masthead |
| Một section trên trang | Content → Site Modules (tên module bắt đầu bằng tên trang, ví dụ "Dining - Ember") |
| Phòng, trải nghiệm, ưu đãi, bài blog | Content → Articles |
| Link nút đặt phòng | Content → Fields → "Booking link" → Default value (áp dụng cho mọi bài), hoặc sửa riêng trong từng bài |
| Email nhận form | Components → Contacts |

## 10 flex layout

`masthead`, `content`, `cards`, `list`, `slideshow`, `gallery`, `faq`, `table`, `map`, `contact`.
Mỗi layout có các nút bật/tắt từng thành phần (ảnh, nhãn, giá, nút…). Ví dụ `cards` dùng cho phòng, nhà hàng, ưu đãi, blog và slider.

Tab **Section** của module:
- **Color theme:** nền trắng, vàng cát, xanh hoặc than.
- **Show on:** chỉ hiện ở trang danh sách, chỉ ở trang chi tiết, hoặc cả hai.
- **Anchor:** id để liên kết tới section, ví dụ `#faq`.

## Custom fields

- Nhóm **Card & price:** nhãn, giá, nút đặt. Bài có trường giá sẽ dùng giao diện trang phòng.
- Nhóm **Details:** mỗi trường là một dòng trong khung đặt phòng. Thêm trường mới vào nhóm này là nó tự hiện.
- Nhóm **Room page:** tiện nghi, thư viện ảnh, hỏi đáp.
- Nhóm **Story:** thời gian đọc, ảnh và giới thiệu tác giả.

## Cần biết

- Form newsletter chỉ là giao diện mẫu, chưa lưu email. Muốn dùng thật, điền địa chỉ xử lý (Mailchimp, AcyMailing…) vào ô "Form URL of your mailing service" của module.
- Slideshow: mở module `Slideshow - Home` (hoặc tạo module Bee Flex Layout mới với layout `slideshow`). Có thể chỉnh chiều cao (mặc định 75% màn hình), độ tối của ảnh, mũi tên (vị trí, chỉ hiện khi rê chuột), chấm (dots, lines, numbers, names), vòng progress quanh dot đang active, hiệu ứng fade / slide, tốc độ, tự chạy, lặp, kéo chuột.
- Địa chỉ, số điện thoại, email và bản đồ là dữ liệu mẫu: thay bằng thông tin của bạn trước khi mở site.
- Ảnh demo nằm trong `images/bee-resort/` (nguồn: Unsplash). Thay ảnh trong module, bài viết hoặc mục menu.
- Muốn sửa code mà không mất khi cập nhật: đặt file trong thư mục `templates/bee_resort/custom/`.
