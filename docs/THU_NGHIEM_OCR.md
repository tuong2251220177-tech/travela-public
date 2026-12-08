# Đối chiếu ảnh chuyển khoản thử nghiệm

Không xác minh giao dịch ngân hàng. Không dùng để duyệt tiền thật. Chỉ hỗ trợ Windows có Windows OCR; ảnh được đọc tại máy chủ, không gửi tới dịch vụ ngoài.

## Bật

1. Bật MySQL trong XAMPP.
2. Chạy `php artisan migrate --path=database/migrations/2026_10_05_000001_create_transfer_ocr_reviews.php --force`.
3. Đặt `APP_ENV=local` và `TRANSFER_OCR_DEMO=true` trong `.env`, chạy `php artisan config:clear`.
4. Tạo đơn thử mới, chọn chuyển khoản. Vào chi tiết đơn và gửi ảnh. Không chuyển tiền thật.

Ảnh cần 4 thông tin: trạng thái chuyển tiền thành công, tài khoản nhận như cấu hình `config/bank_transfer.php`, đúng số tiền đang yêu cầu (cọc hoặc toàn bộ), nội dung `TRAVELA B<mã đơn>`. Không bắt buộc tên ngân hàng hoặc mã giao dịch. Nếu đọc được một mã giao dịch, hệ thống vẫn kiểm tra trùng mã. Luôn kiểm tra trùng nội dung file ảnh đã duyệt; ảnh chỉnh sửa hoặc chụp lại có thể vượt qua kiểm tra này, nên chỉ dùng thử nghiệm.

Định dạng nhận diện hỗ trợ tài khoản đứng riêng một dòng hoặc có nhãn `Tai khoan nhan:`/`Tai khoan thu huong:`, số tiền kèm VND/đồng. Tài khoản được ghi rõ là người gửi không được chấp nhận. Ảnh bố cục khác, chữ mờ, tài khoản bị che hoặc OCR đọc nhầm sẽ chuyển đối soát thủ công. Không tự sửa chữ B thành số 8 hoặc đoán số tài khoản. Máy hiện có gói OCR tiếng Anh nên tiếng Việt có dấu có thể đọc kém.

Ảnh mẫu kỹ thuật tại `storage/app/ocr-demo-test.png` ghi rõ DEMO ONLY, mã đơn 58, số tiền 338.000 VND. Đây không phải biên lai thật; chỉ dùng kiểm tra bộ đọc.

## Kết quả

- Khớp: phiếu thu có nhân viên `OCR DEMO`, ghi chú thanh toán thử nghiệm; đơn xác nhận, tiền cọc/toàn bộ được cập nhật.
- Không khớp/lỗi OCR/trùng giao dịch: không ghi tiền, giữ ảnh cho admin đối chiếu; trang chi tiết hiển thị lý do.
- Nhãn thử nghiệm được lưu trong `tbl_transfer_ocr_reviews` và hiển thị cho khách/admin kể cả khi tắt chế độ.
- Phiếu thu có cột `isDemo`; dashboard tách tiền thử nghiệm khỏi tổng thu thực tế và biểu đồ năm hiện tại. Tổng thu là tiền đã ghi nhận trước hoàn tiền, không phải lợi nhuận. Các khoản cũ đã trả đủ mà chưa có phiếu thu vẫn được giữ trong báo cáo. Đơn demo vẫn xuất hiện trong thống kê khách/đơn; không dùng dữ liệu demo làm số liệu kinh doanh thật.
- Không cho ghi chung tiền thật và thử nghiệm vào cùng một đơn.
- Lần gửi mới lưu bảng so sánh 4 trường trong `details`; lần gửi cũ không có dữ liệu này và không được tự đọc/duyệt lại.
- Admin → Đối chiếu ảnh: xem danh sách chờ, ảnh gốc, thông tin OCR; từ chối kèm lý do hoặc nhập số tiền và xác nhận thử nghiệm. Lưu người xử lý, thời gian và phản hồi cho khách. Duyệt demo bị khóa ngoài local/testing; xác nhận tiền thật dùng chức năng ghi nhận tiền thực tế tại chi tiết đơn sau khi đối soát ngân hàng.
- Form gửi ảnh hiển thị tiến trình, khóa gửi lặp và khôi phục nút khi quay lại trang.

Tắt bằng `TRANSFER_OCR_DEMO=false` rồi `php artisan config:clear`. Môi trường production luôn vô hiệu hóa tự duyệt OCR dù biến bật. Tắt chế độ không hoàn tác các đơn thử đã duyệt.

Kiểm tra: `php artisan test --filter=BookingWorkflowTest`. Bộ test bao gồm số tiền, mã đơn, tài khoản người gửi/nhận, ảnh lỗi, giao dịch trùng, cọc/toàn bộ và khóa production.
