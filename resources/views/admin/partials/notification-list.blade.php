<section class="notifications-list" aria-label="Danh sách thông báo">
@forelse($notifications as $notification)
<article class="notification-card {{ $notification->readAt ? 'is-read' : 'is-unread' }}">
    <span class="notification-icon" aria-hidden="true"><i class="fa {{ $notification->readAt ? 'fa-file-text-o' : 'fa-bell-o' }}"></i></span>
    <div class="notification-content">
        <h2>{{ $notification->title }}</h2>
        <p>{{ $notification->message }}</p>
        <div class="notification-meta"><span class="notification-booking">Đơn #{{ $notification->bookingId }}</span><time datetime="{{ \Carbon\Carbon::parse($notification->created_at)->toIso8601String() }}"><i class="fa fa-clock-o" aria-hidden="true"></i> {{ \Carbon\Carbon::parse($notification->created_at)->format('d/m/Y · H:i') }}</time><span class="notification-state">{{ $notification->readAt ? '✓ Đã đọc' : '● Chưa đọc' }}</span></div>
    </div>
    <form method="post" action="{{ route('admin.notifications.open', $notification->id) }}">@csrf<button type="submit" class="notification-open">Mở đơn #{{ $notification->bookingId }} ↗</button></form>
</article>
@empty
<div class="notifications-empty"><span class="notification-icon" aria-hidden="true"><i class="fa fa-bell-o"></i></span><h2>Chưa có thông báo</h2><p>Cập nhật mới từ khách hàng sẽ xuất hiện tại đây.</p><a class="notifications-link" href="{{ route('admin.dashboard') }}">← Về Tổng quan</a></div>
@endforelse
</section>
@if($notifications->hasPages())
<nav class="notifications-pagination" aria-label="Phân trang thông báo">
@if($notifications->previousPageUrl())<a href="{{ $notifications->previousPageUrl() }}" rel="prev">← Trang trước</a>@else<span aria-disabled="true">← Trang trước</span>@endif
<span>Trang {{ $notifications->currentPage() }} / {{ $notifications->lastPage() }}</span>
@if($notifications->nextPageUrl())<a href="{{ $notifications->nextPageUrl() }}" rel="next">Trang sau →</a>@else<span aria-disabled="true">Trang sau →</span>@endif
</nav>
@endif
