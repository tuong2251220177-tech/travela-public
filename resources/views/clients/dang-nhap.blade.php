<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — Travela</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('clients/assets/css/travela-brand.css') }}">
    <link rel="stylesheet" href="{{ asset('clients/assets/css/login-stitch.css?v=20261108-fansipan') }}">
    <script src="{{ asset('clients/assets/js/login-layout.js?v=20261108-register') }}" defer></script>
    <script src="{{ asset('clients/assets/js/register.js') }}" defer></script>
@include('shared.brand-assets')
</head>
<body>
<main class="auth-card" id="main">
    <aside class="auth-scene" id="login-scene" aria-label="Cảm hứng hành trình">
        <img src="{{ asset('admin/assets/images/gallery-tours/8950639e-aa21-4a9e-b0a7-7c9fd4446533.svg') }}" alt="Bình minh trên đỉnh Fansipan giữa những dãy núi" fetchpriority="high">
        <span class="scene-location">FANSIPAN · SA PA</span>
        <div class="scene-copy"><span>ĐỒNG HÀNH CÙNG BẠN</span><h2>Trở về với những<br>hành trình đáng nhớ.</h2><p>Cùng Travela khám phá miền đất mới và lưu giữ những khoảnh khắc của riêng bạn.</p></div>
    </aside>
    <aside class="auth-scene register-scene" id="register-scene" aria-label="Khởi đầu hành trình" hidden>
        <img src="{{ asset('admin/assets/images/gallery-tours/72afcfd7-3af8-4d20-a484-2217942e495a.svg') }}" alt="Phố cổ Hội An bên dòng sông và những chiếc thuyền đèn lồng">
        <span class="scene-location">HỘI AN · QUẢNG NAM</span>
        <div class="scene-copy"><span>HÀNH TRÌNH VĂN HÓA VIỆT</span><h2>Khởi đầu<br>hành trình mới.</h2><p>Trải nghiệm vẻ đẹp văn hóa và con người Việt Nam cùng Travela.</p></div>
    </aside>
    <div class="auth-panel">
        <header class="auth-header"><a class="auth-brand" href="{{ route('home') }}" aria-label="Travela — Trang chủ">@include('shared.brand-logo')</a><a href="{{ route('home') }}">← Về trang chủ</a></header>
        @foreach(['error', 'message', 'success'] as $notice)
            @if(session($notice))<p class="auth-notice" role="status">{{ session($notice) }}</p>@endif
        @endforeach
        @if($errors->any())<div class="auth-notice" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <section id="login-panel" aria-labelledby="login-title">
            <h1 id="login-title" tabindex="-1">Đăng nhập tài khoản</h1>
            <p class="auth-intro">Chào mừng bạn trở lại với những chuyến đi cùng Travela.</p>
            <a class="google-link" href="{{ route('login-google') }}">
                <svg class="google-icon" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                    <path fill="#4285F4" d="M43.61 24.46c0-1.36-.12-2.66-.35-3.92H24v7.42h11a9.4 9.4 0 0 1-4.08 6.17v5h6.62c3.87-3.56 6.07-8.8 6.07-14.67Z"/>
                    <path fill="#34A853" d="M24 44c5.51 0 10.13-1.83 13.51-4.95l-6.62-5c-1.83 1.23-4.18 1.97-6.89 1.97-5.32 0-9.83-3.59-11.45-8.42H5.72v5.15A20 20 0 0 0 24 44Z"/>
                    <path fill="#FBBC05" d="M12.55 27.6a12 12 0 0 1 0-7.2v-5.15H5.72a20 20 0 0 0 0 17.5Z"/>
                    <path fill="#EA4335" d="M24 11.98c3 0 5.68 1.03 7.8 3.05l5.85-5.85C34.12 5.9 29.51 4 24 4A20 20 0 0 0 5.72 15.25l6.83 5.15C14.17 15.57 18.68 11.98 24 11.98Z"/>
                </svg>
                Tiếp tục với Google
            </a>
            <div class="auth-divider">Hoặc đăng nhập bằng tài khoản</div>
            <form action="{{ route('user-login') }}" method="POST" id="login-form">
                @csrf
                <label for="username_login">Email hoặc tên đăng nhập cũ <span>*</span></label>
                <input type="text" name="username_login" id="username_login" autocomplete="username" placeholder="Nhập email hoặc tên đăng nhập" required aria-describedby="validate_username">
                <p class="field-error" id="validate_username"></p>
                <label for="password_login">Mật khẩu <span>*</span></label>
                <div class="password-field"><input type="password" name="password_login" id="password_login" autocomplete="current-password" required aria-describedby="validate_password"><button type="button" class="password-toggle" aria-controls="password_login" aria-pressed="false" aria-label="Hiện mật khẩu">Hiện</button></div>
                <p class="field-error" id="validate_password"></p>
                <div class="auth-help">
                    @if(config('account.email_verification'))
                        <a href="{{ route('account.security.request') }}">Quên mật khẩu / Xác minh email?</a>
                    @else
                        <a href="{{ route('contact') }}">Không đăng nhập được? Liên hệ hỗ trợ</a>
                    @endif
                </div>
                <button type="submit" class="auth-submit">Đăng nhập →</button>
                <p id="login-status" role="status" aria-live="polite"></p>
            </form>
            <p class="auth-switch">Bạn chưa có tài khoản? <a href="#register" data-auth-panel="register">Đăng ký tài khoản mới ↗</a></p>
        </section>
        <section id="register-panel" aria-labelledby="register-title" hidden>
            <h1 id="register-title" tabindex="-1">Tạo tài khoản mới</h1>
            <p class="auth-intro">Đăng ký để đặt tour và quản lý những hành trình của bạn.</p>
            <form action="{{ route('register') }}" method="POST" id="register-form">
                @csrf
                @foreach([
                    ['fullName', 'username_register', 'Họ và tên', 'text', 'name', 'validate_username_regis', 100],
                    ['email_register', 'email_register', 'Email', 'email', 'email', 'validate_email_regis', 254],
                    ['password_register', 'password_register', 'Mật khẩu (6–72 ký tự)', 'password', 'new-password', 'validate_password_regis', 72],
                    ['re_pass', 're_pass', 'Nhập lại mật khẩu', 'password', 'new-password', 'validate_repass', 72],
                ] as [$name, $id, $label, $type, $autocomplete, $errorId, $maxLength])
                    <label for="{{ $id }}">{{ $label }} <span>*</span></label>
                    <div @class(['password-field' => $type === 'password'])>
                        <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" autocomplete="{{ $autocomplete }}" maxlength="{{ $maxLength }}" placeholder="{{ ['fullName' => 'Nguyễn Văn A', 'email_register' => 'vidu@email.com', 'password_register' => 'Tạo mật khẩu của bạn', 're_pass' => 'Nhập lại mật khẩu'][$name] }}" required aria-describedby="{{ $errorId }}">
                        @if($type === 'password')<button type="button" class="password-toggle" aria-controls="{{ $id }}" aria-pressed="false" aria-label="Hiện mật khẩu">Hiện</button>@endif
                    </div>
                    <p class="field-error" id="{{ $errorId }}"></p>
                @endforeach
                <button type="submit" class="auth-submit">Tạo tài khoản →</button>
            </form>
            <div class="auth-divider">Hoặc</div>
            <a class="google-link register-google" href="{{ route('login-google') }}">
                <svg class="google-icon" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                    <path fill="#4285F4" d="M43.61 24.46c0-1.36-.12-2.66-.35-3.92H24v7.42h11a9.4 9.4 0 0 1-4.08 6.17v5h6.62c3.87-3.56 6.07-8.8 6.07-14.67Z"/>
                    <path fill="#34A853" d="M24 44c5.51 0 10.13-1.83 13.51-4.95l-6.62-5c-1.83 1.23-4.18 1.97-6.89 1.97-5.32 0-9.83-3.59-11.45-8.42H5.72v5.15A20 20 0 0 0 24 44Z"/>
                    <path fill="#FBBC05" d="M12.55 27.6a12 12 0 0 1 0-7.2v-5.15H5.72a20 20 0 0 0 0 17.5Z"/>
                    <path fill="#EA4335" d="M24 11.98c3 0 5.68 1.03 7.8 3.05l5.85-5.85C34.12 5.9 29.51 4 24 4A20 20 0 0 0 5.72 15.25l6.83 5.15C14.17 15.57 18.68 11.98 24 11.98Z"/>
                </svg>
                Tiếp tục với Google
            </a>
            <p class="auth-switch">Đã có tài khoản? <a href="#login" data-auth-panel="login">Đăng nhập</a></p>
        </section>
        <footer class="auth-footer">© {{ date('Y') }} Travela · Khám phá cùng cảm hứng.</footer>
    </div>
</main>
</body>
</html>
