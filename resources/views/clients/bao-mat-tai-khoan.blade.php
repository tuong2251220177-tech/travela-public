@php
    $heading = !$token ? 'Khôi phục tài khoản' : ($purpose === 'verify' ? 'Xác minh email' : 'Đặt lại mật khẩu');
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ $heading }} — Travela</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('clients/assets/css/login-stitch.css?v=20261108-fansipan') }}">
    <link rel="stylesheet" href="{{ asset('clients/assets/css/recovery-stitch.css?v=20261109-readable') }}">
    <script src="{{ asset('clients/assets/js/recovery-layout.js?v=20261109') }}" defer></script>
@include('shared.brand-assets')
</head>
<body class="recovery-page">
<main class="recovery-card" id="main">
    <aside class="recovery-story">
        <span class="recovery-eyebrow">ĐỒNG HÀNH CÙNG TRAVELA</span>
        <h2>Tiếp nối những<br>hành trình đáng nhớ.</h2>
        <p>Lấy lại quyền truy cập để quản lý chuyến đi và chuẩn bị cho những trải nghiệm mới.</p>
        <figure><img src="{{ asset('admin/assets/images/gallery-tours/72afcfd7-3af8-4d20-a484-2217942e495a.svg') }}" alt="Những chiếc thuyền bên phố cổ Hội An"><figcaption>HỘI AN · MỘT NHỊP SỐNG CHẬM</figcaption></figure>
        <p class="recovery-safety">Không chia sẻ mật khẩu hoặc liên kết khôi phục tài khoản với người khác.</p>
    </aside>
    <div class="recovery-panel">
        <header class="auth-header"><a class="auth-brand" href="{{ route('home') }}" aria-label="Travela — Trang chủ">@include('shared.brand-logo')</a><a href="{{ route('login') }}">← Quay lại đăng nhập</a></header>
        <h1>{{ $heading }}</h1>
        <p class="auth-intro">{{ !$token ? 'Nhập email liên kết với tài khoản để nhận hướng dẫn từ Travela.' : ($purpose === 'reset' ? 'Tạo mật khẩu mới để tiếp tục sử dụng tài khoản của bạn.' : 'Xác nhận địa chỉ email để hoàn tất kích hoạt tài khoản.') }}</p>
        @if(session('status'))<p class="recovery-notice" role="status">{{ session('status') }}</p>@endif
        @if($errors->any())<div class="recovery-notice is-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <form method="post" action="{{ $token ? route('account.security.complete', compact('purpose', 'token')) : route('account.security.send') }}" id="recovery-form">
            @csrf
            @if(!$token)
                <fieldset class="recovery-options">
                    <legend>Chọn yêu cầu hỗ trợ</legend>
                    <label><input type="radio" name="purpose" value="reset" @checked(old('purpose', 'reset') !== 'verify')><span>Quên mật khẩu</span></label>
                    <label><input type="radio" name="purpose" value="verify" @checked(old('purpose') === 'verify')><span>Gửi lại email xác minh</span></label>
                </fieldset>
                <p class="recovery-tip">Liên kết có hiệu lực tối đa 60 phút và chỉ sử dụng một lần. Mỗi lần yêu cầu thư mới, liên kết cũ sẽ mất hiệu lực ngay. Hãy mở liên kết trong email mới nhất và kiểm tra cả mục thư rác.</p>
                <label for="recovery-email">Địa chỉ email đăng ký <span>*</span></label>
                <input id="recovery-email" type="email" name="email" autocomplete="email" placeholder="vidu@email.com" required maxlength="254" value="{{ old('email') }}" aria-describedby="email-help" @if($errors->has('email')) aria-invalid="true" @endif>
                <p id="email-help" class="recovery-hint">Dùng email đã đăng ký tài khoản Travela.</p>
            @elseif($purpose === 'reset')
                @foreach(['password' => 'Mật khẩu mới', 'password_confirmation' => 'Nhập lại mật khẩu mới'] as $field => $label)
                    <label for="{{ $field }}">{{ $label }} <span>*</span></label>
                    <div class="password-field"><input id="{{ $field }}" type="password" name="{{ $field }}" autocomplete="new-password" minlength="6" maxlength="72" required aria-describedby="password-help"><button class="password-toggle" type="button" aria-controls="{{ $field }}" aria-pressed="false" aria-label="Hiện mật khẩu">Hiện</button></div>
                @endforeach
                <p id="password-help" class="recovery-hint">Mật khẩu từ 6–72 ký tự.</p>
            @else
                <p class="recovery-tip">Nhấn nút bên dưới để xác minh email. Nếu không yêu cầu tạo tài khoản, bạn có thể đóng trang này.</p>
            @endif
            <button class="auth-submit" type="submit">{{ !$token ? 'Gửi liên kết qua email →' : ($purpose === 'reset' ? 'Lưu mật khẩu mới →' : 'Xác minh email →') }}</button>
        </form>
        <section class="recovery-support" aria-labelledby="support-title"><h2 id="support-title">Chưa nhận được email?</h2><p>Kiểm tra lại địa chỉ email và thư rác. Nếu vẫn cần trợ giúp, <a href="{{ route('contact') }}">liên hệ Travela</a> hoặc gọi <a href="tel:0900000000">0900 000 000</a>.</p></section>
        <footer class="auth-footer"><a href="{{ route('home') }}">Về trang chủ Travela</a><span>© {{ date('Y') }} Travela</span></footer>
    </div>
</main>
</body>
</html>
