# Sổ thu và hoàn tiền tour

## Chuẩn bị

Sao lưu database rồi chạy migration mới (không tự suy diễn hoặc sửa các khoản hoàn cũ):

```powershell
php artisan migrate --path=database/migrations/2026_10_17_000001_create_booking_refunds.php
```

Nếu chưa có bảng, dashboard vẫn hiển thị được và cảnh báo thiếu dữ liệu hoàn; thao tác ghi nhận hoàn bị chặn.

## Ghi nhận kết quả

Mở chi tiết đơn đã hủy, phần đối soát hoàn tiền:

- Sau khi hoàn tiền bên ngoài, nhập số tiền thực tế, mã giao dịch/chứng từ, ngày thực tế và ghi chú.
- Đánh dấu đã kiểm tra và lưu. Không có API chuyển tiền trong thao tác này.
- Nhập 0 khi kết quả cuối cùng là không hoàn; ghi rõ thỏa thuận/lý do giữ lại tiền.
- Đây là một kết quả cuối cùng cho mỗi đơn, không phải từng lần hoàn nhỏ. Nếu hoàn qua nhiều đợt, chỉ chốt khi hoàn tất, ghi tổng và mã chứng từ tổng hợp có thể tra cứu.
- Không ghi tiền dư SePay vào sổ này. Xử lý tiền dư tại Đối soát ngân hàng.
- Không hoàn vượt khoản thu thực tế của tour, không ghi hoàn cho tiền demo.
- Chống gửi lại bằng token và ràng buộc duy nhất cho đơn/mã chứng từ. Không hỗ trợ sửa/xóa số tiền đã chốt qua giao diện.
- Lưu người ghi, thời điểm nhập, ngày hoàn và ghi chú. Không giảm số tiền trên phiếu thu gốc.

## Số liệu cũ và báo cáo

Đơn cũ `resolved` chưa có bản ghi sổ hoàn sẽ được đếm là thiếu thông tin. Admin có thể bổ sung theo chứng từ ở chính chi tiết đơn đó; không yêu cầu chuyển tiền lại. Migration không đọc nội dung ghi chú để đoán số tiền.

- Đã thu: phiếu thu thật và khoản thanh toán đủ cũ chưa có phiếu thu.
- Đã hoàn có số liệu: tổng số tiền trong sổ hoàn.
- Còn giữ theo sổ: đã thu trừ đã hoàn có số liệu. Không phải lợi nhuận hay số dư ngân hàng; chưa đầy đủ nếu còn khoản hoàn cũ chưa được bổ sung.
- Theo tháng: tiền thu tính theo ngày nhận; tiền hoàn tính theo ngày thực tế admin nhập. Chênh lệch tháng có thể âm do hoàn tiền đã thu từ tháng trước.
- Tiền dư SePay đang chờ xử lý được hiển thị riêng, không cộng/trừ vào tiền tour.

Kiểm thử dùng SQLite bộ nhớ và không gọi ngân hàng. Cần kiểm chứng trên MySQL và đối chiếu với chứng từ thật trước khi sử dụng số liệu cho báo cáo chính thức.
