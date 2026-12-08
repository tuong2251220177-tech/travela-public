@php
    $shellNotifications = collect();
    $adminNotificationCount = 0;
    if (\Illuminate\Support\Facades\Schema::hasTable('tbl_admin_notifications') && \Illuminate\Support\Facades\Schema::hasTable('tbl_admin_notification_reads')) {
        $notificationQuery = \App\Services\ThongBaoQuanTri::forAdmin((string) session('admin'));
        $adminNotificationCount = (clone $notificationQuery)->whereNull('r.readAt')->count();
        $shellNotifications = $notificationQuery->orderByDesc('n.created_at')->orderByDesc('n.id')->limit(3)->get();
    }
@endphp
<link rel="stylesheet" href="{{ asset('admin/assets/css/admin-shell.css?v=20261204-dark-brown') }}">
<aside id="admin-shell-sidebar" class="shell-sidebar" aria-label="Điều hướng quản trị">
<div class="shell-brand-row"><a class="shell-brand" href="{{ route('admin.dashboard') }}">@include('shared.brand-logo')<img class="travela-pa1-mark" src="{{ asset('clients/assets/images/brand/travela-pa1-mark.svg?v=20261115') }}" width="36" height="36" alt="Travela"><small>HỆ THỐNG QUẢN TRỊ</small></a><button type="button" id="shell-close" aria-label="Đóng menu"><i class="fa fa-times" aria-hidden="true"></i></button></div>
<div class="shell-profile"><img data-admin-avatar src="{{ asset('admin/assets/images/user-profile/' . session('adminAvatar', 'avt_admin.svg')) }}" alt=""><div class="shell-label"><strong>{{ session('admin', 'Quản trị viên') }}</strong><small>Quản trị viên</small></div></div>
<nav class="shell-menu" aria-label="Menu chính"><section class="shell-group"><h2>Tổng quan</h2>
<a class="shell-link {{ request()->routeIs('admin.dashboard', 'admin.tour-statistics') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}" title="Tổng quan" @if(request()->routeIs('admin.dashboard', 'admin.tour-statistics')) aria-current="location" @endif><i class="fa fa-dashboard" aria-hidden="true"></i><span class="shell-label">Tổng quan</span></a>
<a class="shell-link {{ request()->routeIs('admin.notifications') ? 'is-active' : '' }}" href="{{ route('admin.notifications') }}" title="Thông báo" @if(request()->routeIs('admin.notifications')) aria-current="location" @endif><i class="fa fa-bell-o" aria-hidden="true"></i><span class="shell-label">Thông báo</span></a>
</section>
<section class="shell-group"><h2>Quản lý tour</h2>
<button type="button" class="shell-link {{ request()->routeIs('admin.tours', 'admin.page-add-tours', 'admin.transport.*') ? 'is-active' : '' }}" id="shell-tours-toggle" aria-controls="shell-tours" aria-expanded="{{ request()->routeIs('admin.tours', 'admin.page-add-tours', 'admin.transport.*') ? 'true' : 'false' }}" title="Quản lý tour"><i class="fa fa-map-o" aria-hidden="true"></i><span class="shell-label">Quản lý tour</span><i class="fa fa-angle-down shell-chevron" aria-hidden="true"></i></button>
<div id="shell-tours" class="shell-submenu" @unless(request()->routeIs('admin.tours', 'admin.page-add-tours', 'admin.transport.*')) hidden @endunless>
<a href="{{ route('admin.page-add-tours') }}" @if(request()->routeIs('admin.page-add-tours')) aria-current="page" @endif>Thêm tour</a>
<a href="{{ route('admin.tours') }}" @if(request()->routeIs('admin.tours', 'admin.transport.*')) aria-current="location" @endif>Danh sách tour</a></div>
<a class="shell-link {{ request()->routeIs('admin.departures', 'admin.departures.passengers') ? 'is-active' : '' }}" href="{{ route('admin.departures') }}" title="Lịch khởi hành" @if(request()->routeIs('admin.departures', 'admin.departures.passengers')) aria-current="location" @endif><i class="fa fa-calendar" aria-hidden="true"></i><span class="shell-label">Lịch khởi hành</span></a>
<a class="shell-link {{ request()->routeIs('admin.private-tours.*') ? 'is-active' : '' }}" href="{{ route('admin.private-tours.index') }}" title="Yêu cầu tour riêng" @if(request()->routeIs('admin.private-tours.*')) aria-current="location" @endif><i class="fa fa-users" aria-hidden="true"></i><span class="shell-label">Yêu cầu tour riêng</span></a>
<a class="shell-link {{ request()->routeIs('admin.guide-assignment', 'admin.trip-resolution') ? 'is-active' : '' }}" href="{{ route('admin.guide-assignment') }}" title="Phân công hướng dẫn viên" @if(request()->routeIs('admin.guide-assignment', 'admin.trip-resolution')) aria-current="location" @endif><i class="fa fa-user" aria-hidden="true"></i><span class="shell-label">Phân công hướng dẫn viên</span></a>
<a class="shell-link {{ request()->routeIs('admin.guides') ? 'is-active' : '' }}" href="{{ route('admin.guides') }}" title="Quản lý hướng dẫn viên" @if(request()->routeIs('admin.guides')) aria-current="location" @endif><i class="fa fa-users" aria-hidden="true"></i><span class="shell-label">Quản lý hướng dẫn viên</span></a>
</section>
<section class="shell-group"><h2>Giao dịch</h2>
<a class="shell-link {{ request()->routeIs('admin.booking', 'admin.booking-detail') ? 'is-active' : '' }}" href="{{ route('admin.booking') }}" title="Đơn đặt tour" @if(request()->routeIs('admin.booking', 'admin.booking-detail')) aria-current="location" @endif><i class="fa fa-calendar-check-o" aria-hidden="true"></i><span class="shell-label">Đơn đặt tour</span></a>
<a class="shell-link {{ request()->routeIs('admin.sepay') ? 'is-active' : '' }}" href="{{ route('admin.sepay') }}" title="Đối soát ngân hàng" @if(request()->routeIs('admin.sepay')) aria-current="location" @endif><i class="fa fa-bank" aria-hidden="true"></i><span class="shell-label">Đối soát ngân hàng</span></a>
<a class="shell-link {{ request()->routeIs('admin.coupons') ? 'is-active' : '' }}" href="{{ route('admin.coupons') }}" title="Mã giảm giá" @if(request()->routeIs('admin.coupons')) aria-current="location" @endif><i class="fa fa-ticket" aria-hidden="true"></i><span class="shell-label">Mã giảm giá</span></a>
</section>
<section class="shell-group"><h2>Quản trị</h2>
<a class="shell-link {{ request()->routeIs('admin.admin') ? 'is-active' : '' }}" href="{{ route('admin.admin') }}" title="Quản trị viên" @if(request()->routeIs('admin.admin')) aria-current="location" @endif><i class="fa fa-user-secret" aria-hidden="true"></i><span class="shell-label">Quản trị viên</span></a>
<a class="shell-link {{ request()->routeIs('admin.users') ? 'is-active' : '' }}" href="{{ route('admin.users') }}" title="Người dùng" @if(request()->routeIs('admin.users')) aria-current="location" @endif><i class="fa fa-users" aria-hidden="true"></i><span class="shell-label">Người dùng</span></a>
<a class="shell-link {{ request()->routeIs('admin.incidents') ? 'is-active' : '' }}" href="{{ route('admin.incidents') }}" title="Báo cáo sự cố" @if(request()->routeIs('admin.incidents')) aria-current="location" @endif><i class="fa fa-exclamation-triangle" aria-hidden="true"></i><span class="shell-label">Báo cáo sự cố</span></a>
<a class="shell-link {{ request()->routeIs('admin.contact') ? 'is-active' : '' }}" href="{{ route('admin.contact') }}" title="Liên hệ" @if(request()->routeIs('admin.contact')) aria-current="location" @endif><i class="fa fa-envelope-o" aria-hidden="true"></i><span class="shell-label">Liên hệ</span></a>
</section></nav>
<div class="shell-utilities">
<a class="shell-link" href="{{ route('home') }}" title="Xem website"><i class="fa fa-globe" aria-hidden="true"></i><span class="shell-label">Xem website</span></a>
<a class="shell-link" href="{{ route('admin.admin') }}" title="Hồ sơ"><i class="fa fa-user" aria-hidden="true"></i><span class="shell-label">Hồ sơ</span></a>
<a class="shell-link shell-logout" href="{{ route('admin.logout') }}" title="Đăng xuất"><i class="fa fa-sign-out" aria-hidden="true"></i><span class="shell-label">Đăng xuất</span></a>
</div></aside>
<button type="button" class="shell-backdrop" id="shell-backdrop" aria-label="Đóng menu" hidden></button>
<header class="shell-header" id="admin-shell-header">
<button type="button" class="shell-icon-button" id="shell-toggle" aria-label="Thu gọn menu" aria-controls="admin-shell-sidebar" aria-expanded="true"><i class="fa fa-bars" aria-hidden="true"></i></button>
<div class="shell-breadcrumb">Quản trị <span>/</span> <strong>{{ $title ?? 'Travela' }}</strong></div>
<div class="shell-header-actions">
<div class="shell-dropdown">
<button type="button" class="shell-icon-button" data-shell-panel="shell-contacts" aria-controls="shell-contacts" aria-expanded="false" aria-label="Liên hệ chưa đọc: {{ $unreadCount ?? 0 }}" title="Liên hệ"><i class="fa fa-envelope-o" aria-hidden="true"></i>@if(($unreadCount ?? 0) > 0)<span class="shell-badge">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>@endif</button>
<div id="shell-contacts" class="shell-panel" hidden><h2>Liên hệ mới</h2>
@forelse(($unreadContacts ?? collect())->take(3) as $contact)
<a class="shell-preview" href="{{ route('admin.contact') }}"><strong>{{ $contact->fullName }}</strong><span>{{ \Illuminate\Support\Str::limit($contact->message, 120) }}</span></a>
@empty<p class="shell-empty">Không có liên hệ chưa đọc.</p>@endforelse
<a class="shell-panel-all" href="{{ route('admin.contact') }}">Xem tất cả liên hệ →</a></div></div>
<div class="shell-dropdown">
<button type="button" class="shell-icon-button" data-shell-panel="shell-notifications" aria-controls="shell-notifications" aria-expanded="false" aria-label="Thông báo công việc, {{ $adminNotificationCount }} chưa đọc" title="Thông báo"><i class="fa fa-bell-o" aria-hidden="true"></i>@if($adminNotificationCount > 0)<span class="shell-badge">{{ $adminNotificationCount > 99 ? '99+' : $adminNotificationCount }}</span>@endif</button>
<div id="shell-notifications" class="shell-panel" hidden><h2>Thông báo công việc <small>{{ $adminNotificationCount }} chưa đọc</small></h2>
@forelse($shellNotifications as $notification)
<form method="post" action="{{ route('admin.notifications.open', $notification->id) }}">@csrf
<button type="submit" class="shell-preview {{ $notification->readAt ? '' : 'is-unread' }}"><strong>{{ $notification->title }}</strong><span>{{ \Illuminate\Support\Str::limit($notification->message, 120) }}</span><small>Đơn #{{ $notification->bookingId }} · {{ \Carbon\Carbon::parse($notification->created_at)->format('d/m/Y H:i') }} · {{ $notification->readAt ? 'Đã đọc' : 'Chưa đọc' }}</small></button></form>
@empty<p class="shell-empty">Chưa có thông báo.</p>@endforelse
<a class="shell-panel-all" href="{{ route('admin.notifications') }}">Xem tất cả thông báo →</a></div></div>
<div class="shell-dropdown">
<button type="button" class="shell-account" data-shell-panel="shell-account-panel" aria-controls="shell-account-panel" aria-expanded="false" aria-label="Menu tài khoản">
<img data-admin-avatar src="{{ asset('admin/assets/images/user-profile/' . session('adminAvatar', 'avt_admin.svg')) }}" alt=""><span>{{ session('admin', 'Quản trị viên') }}<small>Quản trị viên</small></span><i class="fa fa-angle-down" aria-hidden="true"></i></button>
<div class="shell-panel shell-account-panel" id="shell-account-panel" hidden><h2>{{ session('admin', 'Quản trị viên') }}</h2><a href="{{ route('admin.admin') }}"><i class="fa fa-user" aria-hidden="true"></i> Hồ sơ cá nhân</a><a href="{{ route('admin.notifications') }}"><i class="fa fa-bell-o" aria-hidden="true"></i> Thông báo của tôi</a><a href="{{ route('home') }}"><i class="fa fa-globe" aria-hidden="true"></i> Xem website</a><a class="shell-logout" href="{{ route('admin.logout') }}"><i class="fa fa-sign-out" aria-hidden="true"></i> Đăng xuất</a></div></div>
</div></header>
