<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hồ sơ & bảo mật — Travela</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/guide-dashboard-stitch.css?v=20261109-readable') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/guide-profile-stitch.css?v=20261109-refined') }}">
@include('shared.brand-assets')
</head>
<body class="guide-dashboard guide-profile-page">
@include('guide.blocks.dieu-huong')
    <main class="container py-4">
        <header class="profile-heading"><p><a href="{{ route('guide.dashboard') }}">Tổng quan</a> / Hồ sơ & bảo mật</p><h1>Hồ sơ & bảo mật</h1><p>Cập nhật thông tin liên hệ và bảo vệ tài khoản hướng dẫn viên của bạn.</p></header>
        <div class="profile-columns">
            @include('guide.blocks.ho-so-tom-tat')
            <div class="profile-forms">
        <section class="card guide-profile-card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Thông tin cá nhân</h5>
                <a href="{{ route('guide.dashboard') }}" class="btn btn-light btn-sm">Về danh sách tour</a>
            </div>
            <div class="card-body">
                @if(session('guide_success'))<div class="alert alert-success" role="status">{{ session('guide_success') }}</div>@endif
                @if($errors->any())
                    <div class="alert alert-danger" role="alert"><ul class="mb-0">
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul></div>
                @endif
                <form method="POST" action="{{ route('guide.update-profile') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="profile-full_name">Họ và tên *</label>
                            <input type="text" id="profile-full_name" name="full_name" maxlength="100" required class="form-control" value="{{ is_string(old('full_name', $guide->full_name ?? $guideName)) ? old('full_name', $guide->full_name ?? $guideName) : '' }}">
                            @error('full_name')<p class="profile-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="profile-username">Tên đăng nhập · Chỉ đọc</label>
                            <input id="profile-username" type="text" class="form-control" value="{{ $guide->username ?? $guideName }}" readonly><small>Tên đăng nhập do hệ thống cấp, không thể tự thay đổi.</small>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="profile-email">Email *</label>
                            <input type="email" id="profile-email" name="email" maxlength="254" required class="form-control" value="{{ is_string(old('email', $guide->email ?? '')) ? old('email', $guide->email ?? '') : '' }}">
                            @error('email')<p class="profile-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="profile-phone">Số điện thoại</label>
                            @if($supportsPhone)
                            <input type="text" id="profile-phone" name="phone" maxlength="20" class="form-control" value="{{ is_string(old('phone', $guide->phone ?? '')) ? old('phone', $guide->phone ?? '') : '' }}">
                            @error('phone')<p class="profile-error" role="alert">{{ $message }}</p>@enderror
                            @else
                            <p class="text-muted">Vui lòng liên hệ quản trị viên để cập nhật số điện thoại liên hệ đoàn.</p>
                            @endif
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="profile-address">Địa chỉ</label>
                        <textarea id="profile-address" name="address" maxlength="255" class="form-control" rows="3">{{ is_string(old('address', $guide->address ?? '')) ? old('address', $guide->address ?? '') : '' }}</textarea>
                            @error('address')<p class="profile-error" role="alert">{{ $message }}</p>@enderror
                    </div>
                    @if(\Illuminate\Support\Facades\Schema::hasColumn('tbl_admin','languages'))
<div class="form-group"><label>Ngôn ngữ có thể dẫn đoàn</label>@include('shared.chon-ngoai-ngu',['languageValue'=>$guide->languages ?? '', 'languageHelp'=>'Chọn các ngôn ngữ bạn có thể sử dụng khi dẫn đoàn. Liên hệ quản trị viên để cập nhật mức độ thành thạo hoặc chứng chỉ. Dữ liệu cũ chưa nhận diện được giữ nguyên đến khi bạn sửa.'])</div>
@endif
<button type="submit" class="btn btn-primary">Lưu thông tin</button>
                </form>
                </div></section>
                <section class="card profile-security"><div class="card-header"><h2>Đổi mật khẩu</h2><p>Chọn mật khẩu riêng cho tài khoản Travela, không dùng chung với tài khoản khác.</p></div><div class="card-body">
                <p class="text-muted">Các trường có dấu * là bắt buộc.</p>
                <form method="POST" action="{{ route('guide.password') }}">
                    @csrf
                    <div class="form-group"><label for="current-password">Mật khẩu hiện tại *</label><div class="profile-password"><input id="current-password" type="password" name="current_password" autocomplete="current-password" required maxlength="255" class="form-control"><button type="button" data-password-toggle="current-password" aria-controls="current-password" aria-pressed="false" aria-label="Hiện mật khẩu">Hiện</button></div>@error('current_password')<p class="profile-error" role="alert">{{ $message }}</p>@enderror</div>
                    <div class="form-group"><label for="new-password">Mật khẩu mới (8–72 ký tự) *</label><div class="profile-password"><input id="new-password" type="password" name="password" autocomplete="new-password" required minlength="8" maxlength="72" class="form-control"><button type="button" data-password-toggle="new-password" aria-controls="new-password" aria-pressed="false" aria-label="Hiện mật khẩu">Hiện</button></div>@error('password')<p class="profile-error" role="alert">{{ $message }}</p>@enderror</div>
                    <div class="form-group"><label for="confirm-password">Nhập lại mật khẩu mới *</label><div class="profile-password"><input id="confirm-password" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8" maxlength="72" class="form-control"><button type="button" data-password-toggle="confirm-password" aria-controls="confirm-password" aria-pressed="false" aria-label="Hiện mật khẩu">Hiện</button></div>@error('password_confirmation')<p class="profile-error" role="alert">{{ $message }}</p>@enderror</div>
                    <button class="btn btn-primary">Đổi mật khẩu</button>
                </form>
            </div>
        </section>
            </div>
        </div>
        <footer class="dashboard-footer">© {{ date('Y') }} Travela · Không gian hướng dẫn viên</footer>
    </main>

    <script src="{{ asset('clients/assets/js/guide-profile-layout.js?v=20261109') }}" defer></script>
</body>
</html>
