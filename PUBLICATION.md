# Bản công khai Travela

Repository đích: https://github.com/tuong2251220177-tech/travela-public

Đây là bản mã nguồn độc lập, không mang lịch sử Git của repository cũ. Bản gốc đang hoạt động không bị sửa. Không kèm .env, dữ liệu khách hàng, chứng từ, backup, session hoặc mật khẩu mặc định.

Ảnh/video không xác minh được quyền sử dụng đã được tách ra ngoài gói công khai. Minh họa thay thế là SVG hình học tự tạo; xem ASSET_LICENSES.md. Thư mục ví dụ/tài liệu minh họa không cần thiết của thư viện đã được loại, giữ mã chạy và giấy phép đi kèm.

## Kiểm tra trước phát hành

- Cài schema thành công trên MariaDB riêng, không có bản ghi khách hàng.
- Công cụ cài đặt từ chối database không rỗng.
- 154 kiểm thử mục tiêu đạt (tạo tour, ảnh, gợi ý tour, booking, quyền hướng dẫn viên, SePay); không phải toàn bộ bộ kiểm thử.
- Trang chủ, danh sách tour và ba trang đăng nhập trả HTTP 200; không có lỗi JavaScript trong kiểm tra headless.
- Quét toàn bộ file staged theo mẫu bí mật và đối chiếu giá trị cấu hình thật không phát hiện bí mật được kiểm tra.
- Các dịch vụ ngân hàng/Google/AI không được gọi bằng khóa thật trong kiểm tra này.

## Lịch sử cũ

Commit 581ae9f của repository cũ có ảnh avatar và thông tin tài khoản ngân hàng. Lịch sử đó không được đưa vào bản này. Chủ tài khoản đã xác nhận chuyển repository cũ sang Private; không force-push hoặc ghi đè repository đó. Nếu có khóa từng bị lộ, phải thu hồi tại nhà cung cấp, không chỉ xóa file.

## Cài đặt

Đọc README.md. Tạo database và tài khoản quản trị riêng; không dùng mật khẩu mẫu. Ảnh trên giao diện bản công khai là hình minh họa, không phải ảnh chụp điểm đến.
