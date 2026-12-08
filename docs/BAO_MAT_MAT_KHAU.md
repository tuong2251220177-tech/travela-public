# Mật khẩu và đăng nhập

- Tài khoản mới và đổi mật khẩu dùng Laravel Hash. Không lưu MD5 cho mật khẩu mới.
- Tài khoản MD5 cũ được kiểm tra tương thích và nâng cấp sau lần đăng nhập đúng tiếp theo. Không thể chuyển toàn bộ MD5 sang bcrypt khi không có mật khẩu gốc.
- Đã bỏ cơ chế đăng nhập/tạo admin bằng mật khẩu mặc định dự phòng. Admin phải nhập đúng mật khẩu của tài khoản đang tồn tại và không bị khóa.
- Phiên được đổi ID sau đăng nhập thành công. Các đường đăng nhập giới hạn 10 yêu cầu/phút theo cơ chế throttle của Laravel.
- Tài khoản Google mới dùng mật khẩu ngẫu nhiên, không còn mật khẩu dùng chung. OAuth kiểm tra state của phiên.
- Khi triển khai, chạy migration `2026_10_07_000001_expand_password_columns.php` trước khi nhận đăng nhập để cột mật khẩu đủ 255 ký tự. Không thu hẹp lại cột vì sẽ làm hỏng hash.
- Tài khoản cũ đang dùng mật khẩu yếu vẫn cần chủ tài khoản đổi mật khẩu. Việc nâng cấp hash không làm mật khẩu yếu trở nên mạnh hơn.
- Tài khoản Google đã tạo bằng mật khẩu dùng chung trước đây cần được rà soát và đặt lại mật khẩu riêng; thay đổi này không tự sửa mật khẩu của các tài khoản cũ.

Kiểm thử độc lập bằng SQLite: `php artisan test --filter=PasswordSecurityTest`.
