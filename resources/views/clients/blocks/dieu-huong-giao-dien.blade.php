@php
    $navLinks = [
        ['home', 'Trang chủ'], ['tours', 'Khám phá tour'], ['destination', 'Điểm đến'], ['about', 'Về Travela'], ['contact', 'Liên hệ'], ['help', 'Trung tâm hỗ trợ'],
    ];
@endphp
<link rel="stylesheet" href="{{ asset('clients/assets/css/navigation-colors.css?v=20261204-account') }}">
<header class="site-header"><div class="shell header-inner">
    <a class="brand" href="{{ route('home') }}" aria-label="Travela — Trang chủ">@include('shared.brand-logo')</a>
    <nav class="desktop-nav" aria-label="Điều hướng chính">
        @foreach($navLinks as [$navRoute, $navLabel])
            <a href="{{ route($navRoute) }}" @if(request()->routeIs($navRoute)) class="active" aria-current="page" @endif>{{ $navLabel }}</a>
        @endforeach
    </nav>
    <div class="header-actions">
        <a class="support-link" href="{{ route('contact') }}"><i class="fas fa-headset" aria-hidden="true"></i><span><small>ĐỒNG HÀNH CÙNG BẠN</small><strong>Tư vấn chuyến đi</strong></span></a>
        <a class="button small" href="{{ route('tours') }}">Đặt tour ngay ↗</a>
        @if(session()->has('username'))
            @php
                $headerUser = \Illuminate\Support\Facades\DB::table('tbl_users')->where('userName', session('username'))->first();
                $notificationUserId = $headerUser->userId ?? null;
                $headerDisplayName = trim((string) ($headerUser->fullName ?? ''));
                if ($headerDisplayName === '') {
                    $headerDisplayName = preg_match('/^u_[A-Za-z0-9]{24}$/', (string) session('username')) ? 'bạn' : session('username');
                }
                $unreadNotifications = \Illuminate\Support\Facades\Schema::hasTable('tbl_booking_notifications') ? \Illuminate\Support\Facades\DB::table('tbl_booking_notifications')->where('userId', $notificationUserId)->whereNull('readAt')->count() : 0;
            @endphp
            <a class="notification-bell" href="{{ route('notifications.index') }}" aria-label="Thông báo, {{ $unreadNotifications }} chưa đọc" title="Thông báo" @if(request()->routeIs('notifications.*')) aria-current="page" @endif><i class="far fa-bell" aria-hidden="true"></i>@if($unreadNotifications)<span class="notification-badge" aria-hidden="true">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>@endif</a>
        @endif
        <details class="account-menu"><summary class="account-link" aria-label="Menu tài khoản"><i class="far fa-user" aria-hidden="true"></i></summary><div class="account-menu-panel">
            @if(session()->has('username'))
                <span>Xin chào, {{ $headerDisplayName }}</span><a href="{{ route('user-profile') }}">Thông tin cá nhân</a><a href="{{ route('my-tours') }}">Lịch sử đặt tour</a><a href="{{ route('private-tours.index') }}">Yêu cầu tour riêng</a><a href="{{ route('logout') }}">Đăng xuất ↗</a>
            @else
                <span>Chào mừng đến Travela</span><a href="{{ route('login') }}">Đăng nhập / Đăng ký</a><a href="{{ route('guide.login') }}">Dành cho hướng dẫn viên</a>
            @endif
        </div></details>
        <button class="menu-toggle" aria-controls="mobile-nav" aria-expanded="false" aria-label="Mở menu"><i class="fas fa-bars" aria-hidden="true"></i></button>
    </div>
</div><nav id="mobile-nav" class="mobile-nav" aria-label="Điều hướng di động" hidden>
    @foreach($navLinks as [$navRoute, $navLabel])<a href="{{ route($navRoute) }}">{{ $navLabel }}</a>@endforeach
    <a href="{{ route('team') }}">Đội ngũ hướng dẫn viên</a><a href="{{ route('my-tours') }}">Lịch sử đặt tour</a><a href="{{ route('private-tours.index') }}">Yêu cầu tour riêng</a>
    @if(session()->has('username'))<a href="{{ route('user-profile') }}">Tài khoản</a><a href="{{ route('logout') }}">Đăng xuất</a>@else<a href="{{ route('login') }}">Đăng nhập / Đăng ký</a>@endif
</nav></header>
