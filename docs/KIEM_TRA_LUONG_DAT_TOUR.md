# Kiểm tra luồng đặt tour

Đợt kiểm tra sau khi bổ sung bảo mật mật khẩu, đón riêng và thông báo.

## Kết quả tự động

- 91 kiểm thử thuộc BookingWorkflowTest, GuideAccessTest, PasswordSecurityTest, PickupDetailsTest và PrivateTourTest đạt trên SQLite riêng.
- Bổ sung và chạy đạt 1 kịch bản tích hợp: chọn limousine → đặt cọc → admin báo phí đón → khách mở thông báo → chấp nhận hai lần → thanh toán phần còn lại hai lần → xác nhận tour → hủy và xử lý hoàn tiền.
- Kịch bản xác nhận phí đón chỉ cộng một lần, phiếu thu không lặp, tổng đã thu đúng, cọc ban đầu không đổi và người khác không mở được thông báo.
- 5 tập kiểm thử JavaScript đã chạy đạt: tổng tiền, mã giảm giá/phương tiện, tải danh sách khách, gửi ảnh chuyển khoản, chuyển bước chỉnh sửa tour.
- Bài kiểm thử tổng tiền cũ được cập nhật để phản ánh quy tắc hiện tại: khi số khách thay đổi ngoài luồng chọn thông thường, xóa mã giảm giá cũ để đối chiếu lại thay vì tự áp phần trăm giảm cũ.

## Giới hạn

- Chưa có trình duyệt kết nối trong phiên làm việc; chưa xác nhận trực quan bố cục điện thoại hoặc thao tác đầy đủ trên trình duyệt.
- Không thực hiện giao dịch ngân hàng, gửi email hay thay đổi đơn khách thật.
- Hoàn tiền trong kiểm thử là ghi nhận trạng thái đối soát nội bộ, không tự chuyển tiền ngân hàng.

## Kiểm tra giao diện còn lại

Trên màn hình 360px, 390px và máy tính: kiểm tra thanh điều hướng/chuông không tràn; thẻ phương tiện và báo giá dễ đọc; chọn đón riêng hiện đủ trường; các nút chấp nhận/từ chối hoạt động; kiểm tra thông báo và tổng tiền sau tải lại. Dùng đơn thử riêng.
