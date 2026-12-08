@include('clients.blocks.dau-trang-giao-dien', ['pageClass' => 'notifications-page'])
<main id="main" class="shell notification-page">
    <nav class="notification-breadcrumb" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a> / <a href="{{ route('user-profile') }}">Tài khoản của tôi</a> / Thông báo</nav>
    <header class="notification-heading">
        <div><span class="notification-eyebrow">ĐỒNG HÀNH CÙNG BẠN</span><h1>Thông báo của bạn</h1><p>Cập nhật trạng thái đơn đặt tour, thanh toán và thông tin cho hành trình.</p></div>
        <dl class="notification-counts"><div><dd>{{ $unreadCount }}</dd><dt>Chưa đọc</dt></div><div><dd>{{ $totalCount }}</dd><dt>Tổng cộng</dt></div></dl>
    </header>
    @if(session('success'))<p class="notification-success" role="status">{{ session('success') }}</p>@endif
    <div class="notification-toolbar">
        <nav aria-label="Lọc thông báo"><a href="{{ route('notifications.index') }}" @if($filter === 'all') aria-current="page" @endif>Tất cả <span>{{ $totalCount }}</span></a><a href="{{ route('notifications.index', ['filter' => 'unread']) }}" @if($filter === 'unread') aria-current="page" @endif>Chưa đọc <span>{{ $unreadCount }}</span></a></nav>
        <form method="post" action="{{ route('notifications.read-all') }}">@csrf<button class="notification-secondary" type="submit" @disabled($unreadCount === 0)><i class="fas fa-check-double" aria-hidden="true"></i> Đánh dấu tất cả đã đọc</button></form>
    </div>
    <div class="notification-list">
    @forelse($notifications as $notification)
        <article class="notification-item {{ $notification->readAt ? '' : 'unread' }}">
            <span class="notification-icon" aria-hidden="true"><i class="{{ $notification->readAt ? 'far fa-envelope-open' : 'far fa-bell' }}"></i></span>
            <div class="notification-content">
                <div class="notification-meta"><strong>{{ $notification->readAt ? 'Đã đọc' : '● Chưa đọc' }}</strong><span>Đơn #{{ $notification->bookingId }}</span><time datetime="{{ \Carbon\Carbon::parse($notification->created_at)->toIso8601String() }}">{{ \Carbon\Carbon::parse($notification->created_at)->format('d/m/Y H:i') }}</time></div>
                <h2>{{ $notification->title }}</h2><p>{{ $notification->message }}</p>
            </div>
            <div class="notification-actions">
                <form method="post" action="{{ route('notifications.open', $notification->id) }}">@csrf<button class="notification-open" type="submit" aria-label="Xem đơn #{{ $notification->bookingId }}">Xem đơn ↗</button></form>
                @if(!$notification->readAt)<form method="post" action="{{ route('notifications.read', $notification->id) }}">@csrf<input type="hidden" name="filter" value="{{ $filter }}"><button class="notification-read" type="submit">✓ Đánh dấu đã đọc</button></form>@endif
            </div>
        </article>
    @empty
        <section class="notification-empty"><i class="far fa-bell" aria-hidden="true"></i><h2>{{ $filter === 'unread' && $totalCount > 0 ? 'Bạn đã đọc hết thông báo' : 'Chưa có thông báo' }}</h2><p>Các cập nhật mới về đơn tour sẽ xuất hiện tại đây.</p><a href="{{ $filter === 'unread' && $totalCount > 0 ? route('notifications.index') : route('my-tours') }}">{{ $filter === 'unread' && $totalCount > 0 ? 'Xem tất cả thông báo' : 'Xem tour đã đặt' }} ↗</a></section>
    @endforelse
    </div>
    @if($notifications->total() > 0)<div class="notification-list-footer"><span>Hiển thị {{ $notifications->firstItem() ?? 0 }}–{{ $notifications->lastItem() ?? 0 }} / {{ $notifications->total() }} thông báo</span>
    @if($notifications->hasPages())<nav class="notification-pagination" aria-label="Phân trang thông báo">@if($notifications->previousPageUrl())<a href="{{ $notifications->previousPageUrl() }}">← Trước</a>@endif<span>Trang {{ $notifications->currentPage() }} / {{ $notifications->lastPage() }}</span>@if($notifications->nextPageUrl())<a href="{{ $notifications->nextPageUrl() }}">Tiếp →</a>@endif</nav>@endif</div>@endif
    <section class="notification-support"><div><span class="notification-eyebrow">HỖ TRỢ HÀNH TRÌNH</span><h2>Cần hỗ trợ về chuyến đi của bạn?</h2><p>Liên hệ Travela để được giải đáp thông tin đơn và các yêu cầu của bạn.</p></div><a href="{{ route('contact') }}">Liên hệ tư vấn ↗</a></section>
</main>
@include('clients.blocks.cuoi-trang-giao-dien')
