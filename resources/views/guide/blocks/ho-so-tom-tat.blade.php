@php
    $displayName = trim((string) ($guide->full_name ?? '')) ?: $guideName;
@endphp
<aside class="profile-sidebar" aria-label="Thông tin tài khoản">
    <section class="card"><div class="card-body">
        <div class="profile-identity"><span class="profile-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($displayName, 0, 1)) }}</span><div><h2>{{ $displayName }}</h2><span class="profile-role">Hướng dẫn viên Travela</span></div></div>
        <div class="profile-account"><span>TÊN ĐĂNG NHẬP</span><strong>{{ $guide->username ?? $guideName }}</strong><p>Tài khoản do Travela cấp.</p></div>
    </div></section>
    <section class="card"><div class="card-body">
        <h2>Thông tin chuyên môn</h2>
        <dl><dt>Chuyên môn</dt><dd>{{ trim((string) ($guide->specialties ?? '')) ?: 'Chưa cập nhật' }}</dd><dt>Giới thiệu</dt><dd>{{ trim((string) ($guide->description ?? '')) ?: 'Chưa cập nhật' }}</dd></dl>
        <p class="profile-note">Các thông tin này do quản trị viên quản lý. Liên hệ Travela nếu cần cập nhật.</p>
    </div></section>
    <section class="card profile-safety"><div class="card-body">
        <h2>Lưu ý an toàn & hỗ trợ</h2>
        <ul><li>Không chia sẻ tài khoản hoặc mật khẩu.</li><li>Đăng xuất khi sử dụng thiết bị dùng chung.</li><li>Không gửi thông tin hành khách cho người không có nhiệm vụ.</li></ul>
        <p>Cần hỗ trợ tài khoản? Liên hệ Travela.</p>
        <a class="btn btn-primary" href="tel:0900000000">Gọi 0900 000 000 ↗</a>
    </div></section>
</aside>
