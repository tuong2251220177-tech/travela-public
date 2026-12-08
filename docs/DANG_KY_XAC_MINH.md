# Đăng ký và xác minh tài khoản

- Tài khoản mới cần xác minh email trước khi đăng nhập. Tài khoản cũ không bị khóa bởi thay đổi này.
- Email được chuẩn hóa chữ thường và có unique index. Không áp dụng unique cho họ tên.
- Trang `/account-help` dùng để gửi lại thư xác minh hoặc yêu cầu đặt lại mật khẩu.
- Liên kết hết hạn sau 60 phút, dùng một lần; chỉ lưu hash token trong database. Mở liên kết GET không thực hiện thay đổi, cần xác nhận POST.
- Hiện `.env` dùng `MAIL_MAILER=log`: không có thư gửi đến hộp thư. Liên kết chỉ nằm trong log dành cho phát triển. Không công khai log hoặc token.
- Trước khi sử dụng thật, cấu hình MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_ENCRYPTION, MAIL_FROM_ADDRESS theo nhà cung cấp; cấu hình APP_URL đúng tên miền HTTPS. Chạy `php artisan config:clear` sau khi đổi cấu hình. Không đưa mật khẩu SMTP vào Git.
- Kiểm thử gửi thư đến hộp thư do quản trị viên sở hữu trước khi mở đăng ký thực tế. Không đánh dấu đã xác minh khi gửi thư lỗi.
- Đặt lại mật khẩu chưa thu hồi các phiên đăng nhập cũ; cần bổ sung quản lý phiên nếu triển khai tính năng đăng xuất mọi thiết bị.
