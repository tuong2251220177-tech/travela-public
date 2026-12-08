<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — Travela</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('clients/assets/css/login-stitch.css?v=20261108-fansipan') }}">
    <link rel="stylesheet" href="{{ asset('clients/assets/css/guide-login-stitch.css?v=20261109') }}">
    <script src="{{ asset('clients/assets/js/guide-login-layout.js?v=20261109') }}" defer></script>
@include('shared.brand-assets')
</head>
<body class="guide-login-page">
<main id="main" class="auth-card">
    <aside class="auth-scene" aria-label="Cảm hứng hành trình">
        <img src="{{ asset('admin/assets/images/gallery-tours/72afcfd7-3af8-4d20-a484-2217942e495a.svg') }}" alt="Phố cổ Hội An bên dòng sông với những chiếc thuyền đèn lồng" fetchpriority="high">
        <span class="scene-location">KHÔNG GIAN HƯỚNG DẪN VIÊN</span>
        <div class="scene-copy"><span>ĐỒNG HÀNH CÙNG TRAVELA</span><h2>Kết nối hành trình,<br>chia sẻ trải nghiệm.</h2><p>Chuẩn bị cho chuyến đi, theo dõi lịch dẫn đoàn và đồng hành cùng du khách.</p></div>
    </aside>
    <div class="auth-panel">
        <header class="auth-header"><a class="auth-brand" href="{{ route('home') }}" aria-label="Travela — Trang chủ">@include('shared.brand-logo')</a><a href="{{ route('home') }}">← Về trang chủ</a></header>
        <section aria-labelledby="guide-login-title">
            <span class="guide-login-eyebrow">CỔNG DÀNH CHO HƯỚNG DẪN VIÊN</span>
            <h1 id="guide-login-title">Đăng nhập hướng dẫn viên</h1>
            <p class="auth-intro">Sử dụng tài khoản được Travela cấp để xem lịch dẫn tour và quản lý công việc của bạn.</p>
            @if($errors->any())<div class="guide-login-error" role="alert"><strong>Chưa thể đăng nhập</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @if(session('error'))<p class="guide-login-error" role="alert">{{ session('error') }}</p>@endif
            <form id="guide-login-form" action="{{ route('guide.login-account') }}" method="POST">
                @csrf
                <label for="username">Tên đăng nhập <span>*</span></label>
                <input type="text" name="username" id="username" maxlength="255" autocomplete="username" value="{{ is_string(old('username')) ? old('username') : '' }}" required placeholder="Nhập tài khoản được cấp" @if($errors->has('username')) aria-invalid="true" @endif>
                <label for="password">Mật khẩu <span>*</span></label>
                <div class="password-field"><input type="password" name="password" id="password" maxlength="255" autocomplete="current-password" required placeholder="Nhập mật khẩu" @if($errors->has('password')) aria-invalid="true" @endif><button type="button" class="password-toggle" aria-controls="password" aria-pressed="false" aria-label="Hiện mật khẩu">Hiện</button></div>
                <button type="submit" class="auth-submit">Đăng nhập vào hệ thống →</button>
                <p id="guide-login-status" role="status" aria-live="polite"></p>
            </form>
            <div class="guide-login-help"><h2>Cần trợ giúp tài khoản?</h2><p>Nếu quên mật khẩu hoặc chưa được cấp tài khoản, vui lòng <a href="{{ route('contact') }}">liên hệ Travela</a> hoặc gọi <a href="tel:0900000000">0900 000 000</a>.</p></div>
        </section>
        <footer class="auth-footer">© {{ date('Y') }} Travela · Cổng hướng dẫn viên</footer>
    </div>
</main>
</body>
</html>
