<aside class="detail-contact" aria-label="Liên hệ và nhắc việc">
    <section class="card mb-3"><div class="card-body">
        <span class="staff-kicker">LIÊN HỆ ĐOÀN</span><h2>Trao đổi trước giờ đi</h2>
        <p>Số liên hệ được cập nhật trong phân công của đoàn.</p>
        @if(preg_match('/^\+?[0-9]{8,15}$/', $contactPhone ?? ''))
            <a class="btn btn-secondary btn-block" href="tel:{{ $contactPhone }}">Gọi {{ $tour->contact_phone }}</a>
        @else
            <p class="mb-0">Chưa có số điện thoại hợp lệ. Vui lòng liên hệ Travela để xác nhận.</p>
        @endif
    </div></section>
    <section class="card mb-3 detail-hotline"><div class="card-body">
        <span class="staff-kicker">ĐỒNG HÀNH CÙNG BẠN</span><h2>Hỗ trợ Travela</h2>
        <p>Trao đổi khi lịch thay đổi hoặc cần hỗ trợ trong chuyến đi.</p>
        <a class="btn btn-primary btn-block" href="tel:0900000000">Gọi 0900 000 000 ↗</a>
    </div></section>
    <section class="card"><div class="card-body">
        <h2>Nhắc việc trước chuyến</h2>
        <ul><li>Kiểm tra giờ và điểm tập trung.</li><li>Đối chiếu danh sách khách đã xác nhận.</li><li>Xem lịch trình và các lưu ý của đoàn.</li></ul>
        <p class="mb-0">Không chia sẻ danh sách và thông tin hành khách cho người không có nhiệm vụ.</p>
    </div></section>
</aside>
