# Email tài khoản hướng dẫn viên

Khi admin tạo hướng dẫn viên tại Quản lý hướng dẫn viên, email là bắt buộc. Tài khoản được tạo trước; sau đó gửi thư trực tiếp gồm tên đăng nhập, mật khẩu ban đầu và URL `/guide/login`.

- Database chỉ lưu hash mật khẩu. Không lưu nội dung thư vào queue, log hoặc session.
- Mailer `log`, `array`, `failover` không được dùng gửi thư chứa mật khẩu. Nếu cấu hình chưa phù hợp/gửi thất bại, tài khoản vẫn tồn tại và admin thấy cảnh báo; không đăng ký lại.
- Không có chức năng khôi phục mật khẩu rõ từ database để gửi lại.
- SMTP chấp nhận thư không bảo đảm thư đã vào Inbox; người nhận nên kiểm tra thư rác.

Để gửi thật bằng Gmail, chủ dự án tự cấu hình trong `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=[EMAIL_GUI]
MAIL_PASSWORD=[MAT_KHAU_UNG_DUNG]
MAIL_FROM_ADDRESS=[EMAIL_GUI]
MAIL_FROM_NAME=Travela
APP_URL=[DIA_CHI_WEBSITE_HUONG_DAN_VIEN_TRUY_CAP_DUOC]
```

Thay các placeholder trên bằng cấu hình riêng, không commit hoặc gửi mật khẩu trong hội thoại. Sau khi cấu hình, chạy `php artisan config:clear`. Địa chỉ `127.0.0.1`/`localhost` chỉ mở website trên máy của người đang bấm link; cần URL truy cập được từ máy hướng dẫn viên nếu dùng từ xa.

Lần triển khai này chưa gửi thư thật: môi trường hiện dùng mail log, chưa có thông tin đăng nhập SMTP.
