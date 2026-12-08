<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đăng nhập quản trị — Travela</title>
<link rel="stylesheet" href="{{ asset('admin/vendors/font-awesome/css/font-awesome.min.css') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/admin-login-stitch.css?v=20261115-readable') }}">
@include('shared.brand-assets')
</head>
<body class="admin-login-page">
<main class="admin-login-layout">
<section class="admin-login-visual" aria-label="Không gian quản trị Travela">
<a class="admin-login-brand" href="{{ route('home') }}">@include('shared.brand-logo')<small>HỆ THỐNG QUẢN TRỊ</small></a>
<div class="admin-login-story"><h2>Quản lý hành trình.<br><em>Kết nối trải nghiệm.</em></h2><p>Không gian làm việc dành cho đội ngũ Travela.</p><small>Khám phá vẻ đẹp Việt Nam</small></div>
</section>
<section class="admin-login-panel" aria-labelledby="login-title">
<div class="admin-login-card">
<span class="admin-login-kicker">TRAVELA · QUẢN TRỊ</span>
<h1 id="login-title">Chào mừng trở lại</h1>
<p class="admin-login-subtitle">Đăng nhập để quản lý tour và công việc của bạn.</p>
@if(session('login_error'))<div class="admin-login-error" role="alert">{{ session('login_error') }}</div>@endif
@if($errors->any())<div class="admin-login-error" role="alert">Vui lòng kiểm tra tên đăng nhập và mật khẩu.</div>@endif
<form action="{{ route('admin.login-account') }}" method="POST" id="formLoginAdmin">
@csrf
<label for="username">Tên đăng nhập <span aria-hidden="true">*</span></label>
<div class="admin-login-input"><i class="fa fa-user" aria-hidden="true"></i><input type="text" name="username" id="username" placeholder="Nhập tên đăng nhập" autocomplete="username" maxlength="255" value="{{ old('username') }}" required aria-describedby="username-error"></div>
<p class="admin-login-field-error" id="username-error" hidden>Vui lòng nhập tên đăng nhập.</p>
<label for="password">Mật khẩu <span aria-hidden="true">*</span></label>
<div class="admin-login-input"><i class="fa fa-lock" aria-hidden="true"></i><input type="password" name="password" id="password" placeholder="Nhập mật khẩu" autocomplete="current-password" maxlength="255" required aria-describedby="password-error"><button type="button" id="toggle-password" aria-label="Hiện mật khẩu" aria-controls="password" aria-pressed="false"><i class="fa fa-eye" aria-hidden="true"></i></button></div>
<p class="admin-login-field-error" id="password-error" hidden>Vui lòng nhập mật khẩu.</p>
<button class="admin-login-submit" type="submit">Đăng nhập →</button>
<p id="login-progress" class="admin-login-progress" role="status"></p>
</form>
<p class="admin-login-help">Không thể đăng nhập? Vui lòng liên hệ người quản trị hệ thống.</p>
<a class="admin-login-back" href="{{ route('home') }}">← Về website Travela</a>
<p class="admin-login-restriction">CHỈ DÀNH CHO TÀI KHOẢN ĐƯỢC CẤP QUYỀN</p>
</div>
</section>
</main>
<script src="{{ asset('admin/assets/js/admin-login-stitch.js?v=20261115') }}"></script>
</body>
</html>
