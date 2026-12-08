# Travela — Website quản lý và đặt tour du lịch

Bản mã nguồn công khai phục vụ đồ án tốt nghiệp. PHP/Laravel 9, MySQL/MariaDB, Blade và JavaScript. Bản này không kèm tài khoản đăng nhập, dữ liệu khách hàng, chứng từ hoặc khóa dịch vụ.

## Chức năng thực tế

- **Khách hàng:** tìm kiếm/lọc tour, chi tiết lịch trình, đăng ký/đăng nhập và Google OAuth tùy cấu hình; đặt tour, danh sách hành khách (nhập tay hoặc bảng tính), phương tiện/điểm đón, mã giảm giá, cọc hoặc thanh toán toàn bộ, VietQR, theo dõi đơn và yêu cầu hủy; yêu cầu tour riêng, hồ sơ và thông báo.
- **Quản trị viên:** quản lý tour/ảnh đại diện/lịch trình, booking và thanh toán, đối soát SePay, yêu cầu đón/tour riêng, lịch khởi hành, phân công hướng dẫn viên theo đoàn và lịch rảnh, xử lý sự cố, thống kê và quản lý tài khoản.
- **Hướng dẫn viên:** xem chuyến được phân công, danh sách khách, điểm danh theo ngày, cập nhật tiến độ, báo cáo sự cố và quản lý hồ sơ.
- Tour quá ngày khởi hành/ngừng nhận đặt được lọc khỏi danh sách công khai. Điểm danh chỉ được thực hiện trong ngày hợp lệ. Không thể xác nhận tiền bằng việc chỉ tải lại trang.

## Yêu cầu môi trường

- PHP 8.2 khuyến nghị; Composer 2; MySQL/MariaDB (bản gốc chạy XAMPP).
- PHP extensions: PDO MySQL, mbstring, OpenSSL, fileinfo, tokenizer, XML/DOM, ctype, curl; zip cho bảng tính; GD nếu sử dụng chức năng xử lý ảnh có yêu cầu.
- Node.js/npm nếu cần build Vite. Thư viện giao diện tĩnh đang sử dụng được giữ trong `public/`; dependency PHP/Node cài từ lockfile, không đưa `vendor` hay `node_modules` lên Git.

## Cài đặt trên database MỚI

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Chỉnh `.env`: `APP_URL=http://127.0.0.1:8000`, `DB_DATABASE=travela_public`, `DB_USERNAME`, `DB_PASSWORD` theo máy của bạn. Tạo database rỗng tên tương ứng bằng phpMyAdmin/MySQL, mã hóa `utf8mb4`.

**Migration lịch sử đầu tiên có bảng khung và không đủ mô tả schema hiện tại.** Vì vậy bản nộp có `database/schema/public-schema.sql`: chỉ cấu trúc, không INSERT dữ liệu người dùng/đặt tour. Dùng công cụ dưới đây cho database rỗng:

```powershell
php scripts/install-public-schema.php travela_public
php artisan migrate:status
php scripts/create-public-admin.php
php artisan serve --host=127.0.0.1 --port=8000
```

Công cụ schema kiểm tra tên database chính xác và từ chối database có bảng; không có lệnh xóa/reset. Nó ghi nhận các migration đã có trong schema làm baseline. **Không chạy rollback/reset/fresh trên baseline hoặc database có dữ liệu.** Migration thêm sau bản phát hành có thể chạy bằng `php artisan migrate` sau khi sao lưu.

Công cụ tạo admin hỏi mật khẩu ẩn, không có mật khẩu mặc định. Khách có thể đăng ký trên giao diện; admin tạo hướng dẫn viên qua trang quản trị. Database trống nên cần thêm tour, ảnh và lịch trình trong trang admin trước khi thử đặt tour.

Đường dẫn: `/` khách hàng, `/admin/login` quản trị viên, `/guide/login` hướng dẫn viên.

Nếu phát triển asset Vite:

```powershell
npm ci
npm run build
```

## Cấu hình dịch vụ tùy chọn

- **Google OAuth:** cấu hình `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`; đăng ký redirect URI khớp tuyệt đối `http://127.0.0.1:8000/auth/google/callback`. Nếu ứng dụng còn Testing, quản lý test users trong Google Cloud.
- **Email:** mặc định `MAIL_MAILER=log` để không gửi thư thật. Muốn gửi email, cấu hình SMTP riêng. Log có thể chứa liên kết đăng nhập/khôi phục nên không công khai. Bật xác minh email khi đã cấu hình thư phù hợp.
- **VietQR:** điền `BANK_TRANSFER_BANK`, `BANK_TRANSFER_BANK_NAME`, `BANK_TRANSFER_ACCOUNT_NUMBER`, `BANK_TRANSFER_ACCOUNT_NAME` trong `.env`. Không dùng luồng chuyển khoản khi chưa cấu hình tài khoản; bản mẫu cố ý để trống. Hiện bộ đồng bộ SePay kiểm tra giao dịch MB, không tự hỗ trợ ngân hàng khác chỉ bằng đổi nhãn.
- **SePay:** mặc định tắt. Chỉ bật `SEPAY_ENABLED=true` sau khi điền token, bank account ID, mốc `SEPAY_START_AT` đúng giờ Việt Nam và xác nhận tài khoản nhận. Lịch đồng bộ mỗi phút yêu cầu scheduler: `php artisan schedule:work` khi chạy local hoặc cron khi triển khai. Scheduler còn xử lý đơn hết hạn cọc; chỉ chạy trên đúng môi trường dự định. `sepay:sync` có thể ghi nhận tiền và đổi trạng thái đơn, không dùng tùy tiện trên dữ liệu thật.
- **PayPal:** dùng thông tin sandbox riêng; khóa live để trống. Không coi việc có mã tích hợp là dịch vụ đã được cấu hình/chứng nhận hoạt động trên máy mới.
- **MoMo:** giữ cấu hình endpoint thử nghiệm và khóa trống; cần tài khoản dịch vụ riêng.
- **Trợ lý AI:** điền `OPENAI_API_KEY` và endpoint/model khi sử dụng. Dịch vụ gợi ý tour riêng mặc định tắt; chỉ bật nếu đã triển khai dịch vụ tương ứng.
- `TRANSFER_OCR_DEMO=false` mặc định. Đối chiếu ảnh thử nghiệm không chứng minh tiền thật đã vào ngân hàng.

Sau khi thay `.env`, chạy `php artisan config:clear`. Không đưa thông tin bí mật vào `VITE_*`, mã JavaScript hay README.

## Kiểm thử

```powershell
php artisan test
```

Kiểm thử được thiết kế dùng môi trường test; kiểm tra `phpunit.xml` và cấu hình kết nối trước khi chạy. Không dùng cơ sở dữ liệu thật làm database test. Không gửi tiền thật để demo. Các kiểm thử được giữ nguyên; kiểm thử tham chiếu bộ thiết kế hoặc ảnh baseline đã loại có thể cần chuẩn bị fixture riêng trước khi chạy.

## Dữ liệu và tài nguyên

- Không có dump dữ liệu khách hàng, tài khoản thật, lịch sử thanh toán hoặc mật khẩu mặc định.
- Ảnh đại diện mặc định là biểu tượng chung; ảnh người dùng thật không được đóng gói.
- Hình ảnh tour và thư viện giao diện được giữ để duy trì giao diện; không mặc nhiên cấp lại quyền sử dụng thương mại các tài nguyên bên thứ ba. Chủ đồ án cần xác nhận quyền sử dụng hình ảnh trước khi phát hành ngoài mục đích học thuật.
- Nội dung liên hệ tĩnh đã dùng địa chỉ/số mẫu. Cần cấu hình lại cho đơn vị triển khai.
- File upload phát sinh, log, session, khóa và backup phải được giữ ngoài Git. `.gitignore` không thay thế kiểm tra bí mật và không xóa dữ liệu trong lịch sử Git cũ.

## Công khai GitHub

Bản này không mang theo `.git` của dự án gốc. Không force-push repository cũ. Nếu ảnh/dữ liệu cũ cần bảo vệ đã từng công khai, commit xóa file không loại được chúng khỏi lịch sử. Xem `PUBLICATION.md` trước khi đưa lên GitHub.
