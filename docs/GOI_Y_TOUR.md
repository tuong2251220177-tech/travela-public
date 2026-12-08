# Gợi ý tour

Trang chủ và chi tiết tour dùng chung `App\Services\GoiYTour`.

- Mặc định gọi dịch vụ Python tại `http://127.0.0.1:5555`.
- Có thể cấu hình `TOUR_RECOMMENDATIONS_URL` trong môi trường triển khai.
- Đặt `TOUR_RECOMMENDATIONS_ENABLED=false` nếu không chạy dịch vụ Python.
- Giới hạn kết nối 1 giây, tổng yêu cầu 2 giây; không tự thử lại hoặc theo redirect.
- Chỉ nhận danh sách mã tour nguyên dương, loại trùng và giới hạn 12 mã.
- Trang chủ dùng tour phổ biến nếu không lấy được gợi ý hợp lệ từ database.
- Trang chi tiết dùng tối đa 6 tour công khai còn nhận đặt, sắp theo ngày khởi hành, nếu không có gợi ý hợp lệ. Loại chính tour đang xem.
- Nếu không có tour phù hợp, danh sách trống; không dựng dữ liệu tour giả.

Không cần migration. Khi thay cấu hình ở môi trường có cache, chạy `php artisan config:clear`.
Kiểm thử `TourRecommendationsTest` dùng HTTP giả lập và SQLite bộ nhớ; chưa xác nhận kết nối dịch vụ Python thật.
