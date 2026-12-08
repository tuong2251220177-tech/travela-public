# Tự đối soát MB Bank bằng SePay API v2

Travela chủ động lấy giao dịch mỗi phút, dùng được trên localhost:8000. Không cần webhook, tên miền hay URL công khai. Chỉ gọi GET tới SePay; không thực hiện chuyển tiền hoặc hoàn tiền ngân hàng.

## Trạng thái sau khi thêm mã

- Cài mới mặc định `SEPAY_ENABLED=false`. Nếu bạn đã cấu hình SePay, giữ nguyên token/UUID/mốc bắt đầu khi nâng cấp; không thay đổi `.env` theo giá trị mẫu bên dưới.
- Khi bật SePay, OCR tự duyệt demo bị vô hiệu hóa dù `TRANSFER_OCR_DEMO=true`. Nên đặt rõ biến này thành `false` khi dùng tiền thật.
- Không dùng lại đơn đã có phiếu thu OCR demo để nhận tiền thật. Dữ liệu thử được giữ nguyên, không tự xóa hoặc chuyển thành tiền thật.

## 1. Liên kết và cấu hình (chủ tài khoản thực hiện)

Đăng ký SePay, liên kết tài khoản MB bằng API theo tài liệu chính thức; kiểm tra quyền cấp và phí trước khi xác nhận. Tạo API token Production tại phần API Access. Nhập token trực tiếp trong `.env`, không gửi qua chat và không commit Git.

```dotenv
SEPAY_ENABLED=false
SEPAY_API_TOKEN=token_cua_ban
SEPAY_BANK_ACCOUNT_ID=
SEPAY_START_AT="2026-10-15 09:00:00"
TRANSFER_OCR_DEMO=false
```

Thay `SEPAY_START_AT` bằng ngày giờ Việt Nam bắt đầu nhận giao dịch thật cho đợt triển khai của bạn, trước khi tạo các đơn mới. Không sao chép nguyên thời gian ví dụ và không dùng thời gian tương lai. Giao dịch cũ hơn mốc này bị bỏ qua.

Sau khi sửa `.env`, chạy:

```powershell
php artisan config:clear
php artisan sepay:accounts
```

Lệnh `sepay:accounts` chỉ đọc danh sách tài khoản, không ghi dữ liệu thanh toán. Lấy UUID đúng dòng MB và điền vào `SEPAY_BANK_ACCOUNT_ID`. Đây là UUID do SePay cấp, **không phải số tài khoản MB**. Token sandbox không dùng được với endpoint Production của tích hợp này.

Đối chiếu số tài khoản đó với `account_number` trong `config/bank_transfer.php`, ngân hàng `MB` và tên người nhận. QR hiện tại và bộ đối soát cùng dùng cấu hình này. Bản này chỉ nhận giao dịch của tài khoản chính, chưa hỗ trợ QR dùng số VA khác tài khoản chính.

## 2. Chuẩn bị database

Sao lưu database và kiểm tra các migration nghiệp vụ trước đó đã được áp dụng đầy đủ, đặc biệt phiếu thu và trường tiền cọc. Không chạy `migrate:fresh` trên dữ liệu cần giữ.

Migration mới chỉ tạo hai bảng riêng `tbl_sepay_transactions` và `tbl_sepay_sync`. Sau khi kiểm tra database, chạy riêng migration này:

```powershell
php artisan migrate --path=database/migrations/2026_10_15_000001_create_sepay_transactions.php
```

Sau đó tạo bảng phân bổ giao dịch (nếu đã có hai bảng ở phiên bản cũ, chỉ cần chạy lệnh này):

```powershell
php artisan migrate --path=database/migrations/2026_10_16_000001_create_sepay_allocations.php
```

Bảng `tbl_sepay_allocations` liên kết mỗi giao dịch với tối đa một phiếu thu và một đơn, lưu số tiền áp dụng cho đơn, tiền dư và người xử lý. Migration chỉ tạo bảng, không tự ghi nhận lại các giao dịch cũ. Agent chưa thực hiện migration này trên MySQL.

Khi nâng cấp, dừng `schedule:work` trước khi chạy migration và khởi động lại sau khi xong. Nếu thiếu bảng phân bổ, đồng bộ sẽ báo lỗi và dừng trước khi gọi API, không xử lý tiền theo schema thiếu. Không xóa các bảng/lịch sử cũ.

## 3. Bật đồng bộ

Đặt `SEPAY_ENABLED=true` trong `.env`, rồi:

```powershell
php artisan config:clear
php artisan sepay:sync
```

`sepay:sync` **có thể tự ghi nhận tiền thật** từ lịch sử giao dịch kể từ mốc đã cấu hình. Chỉ chạy sau khi hoàn tất các bước kiểm tra trên. Lệnh in tổng số đã ghi nhận, có tiền dư, cần đối soát, đã nhập và bỏ qua; không in token hoặc toàn bộ dữ liệu ngân hàng.

Để chạy mỗi phút trên máy local, mở một terminal riêng:

```powershell
php artisan schedule:work
```

Giữ terminal này hoạt động cùng máy có Internet. `php artisan serve` chỉ chạy website, không tự chạy scheduler. Scheduler cũng thực hiện tác vụ hủy đơn hết hạn cọc đã có từ trước. Dừng scheduler thì đồng bộ tự động cũng dừng.

## 4. Quy tắc duyệt

- Chỉ xử lý tiền vào đúng UUID tài khoản, đúng số tài khoản nhận và ngân hàng MB; giao dịch tiền ra không được ghi nhận.
- Nội dung có duy nhất mã `TRAVELA B<mã đơn>`; giữ nguyên nội dung trên QR hiện có.
- Đơn còn hiệu lực, chọn chuyển khoản, không chờ hủy, giao dịch không trước thời điểm tạo đơn hoặc sau hạn cọc khi chưa nhận cọc.
- Chuyển thiếu nhưng đúng mã đơn/tài khoản và đủ điều kiện: ghi phiếu thu đúng khoản thực nhận, cộng dồn các giao dịch khác nhau. QR lần sau tính số còn thiếu; không cần ảnh chuyển khoản.
- Đơn đặt cọc: chỉ xác nhận khi tổng đã nhận đạt tiền cọc. Đơn trả toàn bộ: chỉ xác nhận khi nhận đủ tổng giá trị đơn, dù trước đó đã vượt tiền cọc. Ghi nhận tiền và xác nhận tour là hai bước riêng.
- Tiền vượt tổng đơn: chỉ đưa phần còn thiếu vào phiếu thu; phần dư lưu riêng trong bảng phân bổ, không cộng vào doanh thu tour và không tự hoàn tiền. Nếu đơn đã thanh toán đủ, giao dịch mới hợp lệ được lưu toàn bộ thành tiền dư. Đơn đã hủy/hoàn thành vẫn chuyển sang đối soát, không tự mở lại.
- Ghi phiếu thu thật với người ghi nhận `SEPAY API`, cập nhật tiền đã nhận và thông báo admin. Tổng tiền đã thu không vượt tổng giá trị đơn.
- Đơn có tiền thực nhận một phần không bị tác vụ hết hạn tự hủy. Nếu chưa được xác nhận và đã quá hạn, đơn xuất hiện trong việc cần xử lý thanh toán của admin. Giao dịch mới đến sau hạn cọc khi chưa đủ cọc vẫn cần admin kiểm tra chỗ; không tự mở rộng hạn.
- ID giao dịch và mã tham chiếu ngân hàng được chống trùng bằng index unique. Các bước lưu giao dịch, thu tiền và đổi trạng thái dùng transaction; lỗi giữa chừng được rollback.
- Không tự sửa tiền demo thành tiền thật, không tự mở lại đơn đã hủy, không tự hoàn tiền.

## 5. Theo dõi trên admin

Mở **Đối soát ngân hàng** (`/admin/bank-transactions`). Trang hiển thị thời điểm đồng bộ thành công, tự tải lại mỗi phút khi đang xem và cho phép lọc các giao dịch cần đối soát. Trạng thái đơn trên các trang khác được cập nhật khi tải lại; không có WebSocket.

Với giao dịch **Cần đối soát**, dùng **Gắn giao dịch vào đơn**: nhập mã đơn, ghi chú xác minh và tích xác nhận đã kiểm tra đúng khách/giao dịch. Hệ thống khóa giao dịch và đơn, ghi nhận tiền một lần, lưu người xử lý và ghi chú. Không dùng biểu mẫu thu tiền thông thường để nhập lại giao dịch SePay.

Nếu đã có một phiếu thu thủ công đúng mã tham chiếu, đúng đơn và số tiền phù hợp, thao tác này liên kết phiếu thu hiện có thay vì tạo phiếu thu mới. Phiếu thu đã gắn với giao dịch khác hoặc thông tin mâu thuẫn bị từ chối. Giao dịch đã xử lý không được chuyển sang đơn khác.

Các giao dịch thiếu tiền đã lưu ở trạng thái `review` trước khi nâng cấp **không tự chạy lại**, kể cả với `--rescan`. Admin dùng thao tác gắn giao dịch để xử lý từng khoản; không yêu cầu khách chuyển thêm trước khi ghi nhận khoản đã nhận. Giao dịch `approved` của phiên bản cũ vẫn giữ nguyên, không bị thu lại.

Với **Tiền dư cần xử lý**, thực hiện hoàn tiền/đối soát bên ngoài trước, sau đó nhập chứng từ và xác nhận **Lưu kết quả xử lý**. Thao tác này chỉ lưu hồ sơ, không gọi API chuyển tiền và không trừ số tiền đã ghi nhận cho tour. Không ghi nhận lại cùng khoản dư nhiều lần.

Trang đối soát tạm ngừng tự tải lại khi người dùng đang sửa biểu mẫu để không làm mất nội dung nhập. Khách và admin thấy khoản dư chờ xử lý riêng với số tiền tour.

## 6. Mất kết nối và đọc lại

Lỗi HTTP hoặc phản hồi sai cấu trúc không đẩy mốc đồng bộ về phía trước. Trang đã nhập thành công trước lỗi được giữ; lần chạy sau bỏ qua giao dịch trùng. Không có log chứa token hoặc toàn bộ response ngân hàng.

Lần chạy tiếp đọc lùi 2 ngày từ mốc thành công để tìm giao dịch về trễ. Khi nghi giao dịch được ngân hàng bổ sung trễ hơn khoảng này, đọc lại từ mốc khởi đầu:

```powershell
php artisan sepay:sync --rescan
```

Lệnh này vẫn có thể ghi nhận tiền cho giao dịch mới phát hiện, không duyệt lại các giao dịch đã được lưu ở trạng thái cần đối soát. Giới hạn 100 trang/lần; khi vượt giới hạn lệnh báo lỗi và không cập nhật mốc, cần chia lại phạm vi sau khi đối soát, không bỏ qua dữ liệu một cách tùy ý.

## 7. Kiểm thử

`tests/Feature/SePaySyncTest.php` dùng SQLite trong bộ nhớ và HTTP fake, không gọi API thật. Có kiểm tra cộng dồn/cọc/trả toàn bộ, tiền dư, liên kết phiếu thu cũ, thao tác admin lặp lại, chống trùng, đơn hủy, tiền demo, rollback, phân trang/lỗi API, quyền admin và escape nội dung giao dịch. Các migration trong test chỉ chạy trong SQLite bộ nhớ.

Trước vận hành thật cần kiểm tra kết nối tài khoản, một đơn mới và giao dịch nhỏ có kiểm soát; kiểm tra đồng thời trên MySQL/InnoDB thực tế (SQLite không chứng minh khóa hàng MySQL). Theo dõi cả SePay và lịch sử phiếu thu Travela. Không thử tiền thật bằng đơn demo cũ.

## Tài liệu tham khảo

- https://docs.sepay.vn/ket-noi-mb-api.html
- https://developer.sepay.vn/vi/sepay-api/v2/bat-dau-nhanh
- https://developer.sepay.vn/vi/sepay-api/v2/giao-dich/danh-sach
