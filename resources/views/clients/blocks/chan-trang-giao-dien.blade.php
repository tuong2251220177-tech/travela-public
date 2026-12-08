<footer class="site-footer">
    <div class="shell">
        <div class="footer-grid">
            <div>
                <a class="brand" href="{{ route('home') }}" aria-label="Travela — Trang chủ">@include('shared.brand-logo')</a>
                <p>Khám phá vẻ đẹp của những miền đất mới.<br>Trọn vẹn từng trải nghiệm, đáng nhớ từng hành trình.</p>
                <p><strong>Địa chỉ</strong><br>2/56 Phan Hành Sơn, phường Ngũ Hành Sơn, thành phố Đà Nẵng.</p>
                <a href="{{ config('contact.map_url') }}" target="_blank" rel="noopener noreferrer">Xem trên bản đồ ↗</a>
            </div>
            <div>
                <h3>Khám phá</h3>
                <a href="{{ route('tours') }}">Tất cả tour</a>
                <a href="{{ route('destination') }}">Điểm đến</a>
                <a href="{{ route('about') }}">Về Travela</a>
            </div>
            <div>
                <h3>Hỗ trợ hành trình</h3>
                <a href="{{ route('my-tours') }}">Tour đã đặt</a>
                <a href="{{ route('team') }}">Hướng dẫn viên</a>
                <a href="{{ route('user-profile') }}">Tài khoản</a>
                <a href="{{ route('help') }}#dat-tour">Hướng dẫn đặt tour</a>
                <a href="{{ route('help') }}#thanh-toan">Hướng dẫn thanh toán</a>
                <a href="{{ route('help') }}#huy-doi">Hủy, đổi & hoàn tiền</a>
                <a href="{{ route('help') }}#du-lieu">Thông tin cá nhân</a>
                <a href="{{ route('help') }}#cau-hoi">Câu hỏi thường gặp</a>
            </div>
            <div style="min-width:0">
                <h3>Liên hệ Travela</h3>
                <a href="tel:0900000000">Hotline: 0900 000 000</a>
                <a href="mailto:support@example.com" style="overflow-wrap:anywhere">support@example.com</a>
                <p><strong>Giờ làm việc</strong><br>8:00–17:30, thứ Hai–thứ Bảy.</p>
                <a class="text-link" href="{{ route('contact') }}">Gửi yêu cầu hỗ trợ ↗</a>
                <a href="https://www.facebook.com/share/1FFUpJdUqd/" target="_blank" rel="noopener noreferrer">Facebook Travela ↗</a>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© {{ date('Y') }} Travela. Khám phá cùng cảm hứng.</span>
            <a href="{{ route('help') }}">Trung tâm hỗ trợ ↗</a>
        </div>
        @if(app(\App\Services\DocAnhChuyenKhoan::class)->enabled())
            <p style="font-size:12px;margin-top:12px">Website đang bật thanh toán thử nghiệm — không cần chuyển tiền thật.</p>
        @endif
    </div>
</footer>
