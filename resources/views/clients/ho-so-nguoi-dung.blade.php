@include('clients.blocks.dau-trang-giao-dien', ['pageClass' => 'profile-page'])
@php
    $avatar = data_get($user, 'avatar') ?: 'user_avatar.svg';
    $displayName = data_get($user, 'fullName') ?: data_get($user, 'userName', '');
@endphp
<main id="main" class="shell profile-main">
    <nav class="profile-breadcrumb" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a> / Tài khoản của tôi / Thông tin cá nhân</nav>
    <header class="profile-heading"><span>TÀI KHOẢN CỦA BẠN</span><h1>Thông tin cá nhân</h1><p>Quản lý hồ sơ để thuận tiện khi đặt tour và chuẩn bị cho hành trình.</p></header>
    <div class="profile-layout">
        <aside class="profile-sidebar">
            <section class="profile-identity">
                <img data-profile-avatar src="{{ asset('admin/assets/images/user-profile/' . $avatar) }}" alt="Ảnh đại diện {{ $displayName }}">
                <h2 data-profile-name>{{ $displayName }}</h2><p data-profile-email>{{ data_get($user, 'email', '') }}</p>
                <span>Hồ sơ khách hàng Travela</span>
            </section>
            <nav class="profile-menu" aria-label="Quản lý tài khoản">
                <a href="#profile-information" aria-current="page"><i class="far fa-user" aria-hidden="true"></i> Thông tin cá nhân</a>
                <a href="{{ route('my-tours') }}"><i class="fas fa-suitcase" aria-hidden="true"></i> Tour đã đặt</a>
                <a href="#profile-security"><i class="fas fa-shield-alt" aria-hidden="true"></i> Bảo mật tài khoản</a>
                <a href="{{ route('logout') }}"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Đăng xuất</a>
            </nav>
            <section class="profile-help"><strong>Cần hỗ trợ tài khoản?</strong><p>Liên hệ Travela nếu bạn gặp khó khăn khi cập nhật thông tin.</p><a href="{{ route('contact') }}">Liên hệ hỗ trợ ↗</a></section>
        </aside>
        <div class="profile-content">
            <section class="profile-card" id="profile-information" aria-label="Chỉnh sửa hồ sơ">
                <form class="profile-avatar-form" action="{{ route('change-avatar') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <h2>Ảnh đại diện hồ sơ</h2><p>Chọn một bức ảnh để cá nhân hóa tài khoản của bạn.</p>
                    <div class="profile-avatar-row"><img data-profile-avatar src="{{ asset('admin/assets/images/user-profile/' . $avatar) }}" alt="Ảnh đại diện hiện tại">
                        <div><label for="profile-avatar-upload">Chọn ảnh mới</label><input id="profile-avatar-upload" type="file" name="avatar" accept="image/jpeg,image/png,image/gif" required><small>JPG, PNG hoặc GIF, tối đa 5 MB. Ảnh được lưu riêng với thông tin hồ sơ.</small><button type="submit" class="profile-secondary">Cập nhật ảnh</button></div>
                    </div><p role="status" class="avatar-status" aria-live="polite"></p>
                </form>
                <form action="{{ route('update-user-profile') }}" method="post" name="updateUser" class="updateUser" novalidate>
                    @csrf
                    <div class="profile-field"><label for="inputFullName">Họ và tên <span>*</span></label><input name="fullName" id="inputFullName" value="{{ $displayName }}" maxlength="100" autocomplete="name" required></div>
                    <div class="profile-field"><label for="inputEmailAddress">Email đăng nhập <span>*</span></label><input name="email" id="inputEmailAddress" type="email" value="{{ data_get($user, 'email', '') }}" maxlength="254" autocomplete="email" required><small>Đổi email sẽ thay đổi địa chỉ dùng để đăng nhập.</small></div>
                    <div class="profile-field"><label for="inputPhone">Số điện thoại</label><input name="phone" id="inputPhone" type="tel" value="{{ data_get($user, 'phoneNumber', '') }}" autocomplete="tel"><small>Nhập số bắt đầu bằng 0 hoặc +84 để Travela liên hệ về chuyến đi.</small></div>
                    <div class="profile-field"><label for="inputLocation">Địa chỉ liên hệ</label><input name="address" id="inputLocation" value="{{ data_get($user, 'address', '') }}" maxlength="255" autocomplete="street-address"></div>
                    <div class="profile-field"><label for="profile-current-password">Mật khẩu hiện tại</label><input id="profile-current-password" name="currentPassword" type="password" autocomplete="current-password"><small>Chỉ cần nhập khi bạn thay đổi email đăng nhập.</small></div>
                    <div class="profile-actions"><button type="reset" class="profile-secondary">Hủy thay đổi</button><button type="submit" class="profile-primary" id="update_profile">Lưu thay đổi</button></div>
                </form>
            </section>
            <section class="profile-card" id="profile-security">
                <h2>Bảo mật tài khoản</h2><p>Đổi mật khẩu để bảo vệ tài khoản của bạn.</p>
                <form action="{{ route('change-password') }}" method="post" class="profile-password-form">
                    @csrf
                    <div class="profile-field"><label for="profile-old-password">Mật khẩu hiện tại</label><input id="profile-old-password" name="oldPass" type="password" autocomplete="current-password" required></div>
                    <div class="profile-password-grid">
                        <div class="profile-field"><label for="profile-new-password">Mật khẩu mới</label><input id="profile-new-password" name="newPass" type="password" autocomplete="new-password" minlength="6" maxlength="72" required><small>Từ 6 đến 72 ký tự.</small></div>
                        <div class="profile-field"><label for="profile-confirm-password">Nhập lại mật khẩu mới</label><input id="profile-confirm-password" name="newPass_confirmation" type="password" autocomplete="new-password" minlength="6" maxlength="72" required></div>
                    </div>
                    <div class="profile-actions"><button type="submit" class="profile-primary">Đổi mật khẩu</button></div><p role="status" class="password-status" aria-live="polite"></p>
                </form>
            </section>
        </div>
    </div>
</main>
<script src="{{ asset('clients/assets/js/profile-form.js?v=20261108-refined') }}" defer></script>
<script src="{{ asset('clients/assets/js/profile-layout.js?v=20261108-refined') }}" defer></script>
@include('clients.blocks.cuoi-trang-giao-dien')
