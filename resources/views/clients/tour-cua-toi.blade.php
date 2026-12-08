@include('clients.blocks.dau-trang-giao-dien', ['pageClass' => 'history-page'])
<main id="main" class="shell history-main">
    <nav class="history-breadcrumb" aria-label="Đường dẫn"><a href="{{ url('/') }}">Trang chủ</a> / Tour đã đặt</nav>
    <header class="history-heading">
        <span class="history-eyebrow">HỒ SƠ KHÁCH HÀNG & HÀNH TRÌNH</span>
        <h1>Những hành trình của bạn</h1>
        <p>Theo dõi đơn đặt tour và chuẩn bị cho chuyến đi tiếp theo.</p>
        <a href="{{ route('private-tours.index') }}">Yêu cầu và báo giá tour riêng ↗</a>
    </header>
    <form class="history-search" method="get" action="{{ route('my-tours') }}">
        <input type="hidden" name="status" value="{{ $status }}">
        <label class="history-query">Tìm đơn đặt tour<input aria-label="Tìm mã đơn hoặc tên tour" name="q" maxlength="150" value="{{ $search }}" placeholder="Mã đơn (ví dụ: #118) hoặc tên tour..."></label>
        <label>Thời gian<select name="period"><option value="all">Tất cả</option><option value="upcoming" @selected($period === 'upcoming')>Chưa khởi hành</option><option value="completed" @selected($period === 'completed')>Đã kết thúc</option></select></label>
        <label>Sắp xếp<select name="sort"><option value="newest">Mới nhất</option><option value="upcoming" @selected($sort === 'upcoming')>Ngày khởi hành</option></select></label>
        <button type="submit" class="history-button">Tìm kiếm đơn</button>
    </form>
    <nav class="history-tabs" aria-label="Lọc trạng thái đơn">
        @foreach(['all' => 'Tất cả', 'p' => 'Chờ thanh toán', 'b' => 'Chờ xác nhận', 'y' => 'Đã xác nhận', 'f' => 'Đã hoàn thành', 'c' => 'Đã hủy'] as $key => $label)
        <a class="{{ $status === $key ? 'active' : '' }}" @if($status === $key) aria-current="page" @endif href="{{ route('my-tours', ['status' => $key, 'q' => $search, 'period' => $period, 'sort' => $sort]) }}">{{ $label }}</a>
        @endforeach
    </nav>
    <p class="history-count" role="status">Tìm thấy {{ $myTours->total() }} đơn đặt tour</p>
    <div class="history-list">
    @forelse($myTours as $tour)
        @php
            $labels = ['p' => 'Chờ thanh toán', 'b' => 'Chờ xác nhận', 'y' => 'Đã xác nhận', 'f' => 'Đã hoàn thành', 'c' => 'Đã hủy'];
            $paid = (int) ($tour->amountPaid ?? 0);
            $remaining = max(0, (int) $tour->totalPrice - $paid);
            $closed = in_array($tour->bookingStatus, ['c', 'f']);
            $reviewing = $bankReviews->has($tour->bookingId) || $tour->transferReportedAt;
            $canPay = !$closed && !$reviewing && $tour->cancelStatus !== 'pending' && $tour->paymentStatus !== 'y' && $remaining > 0;
            $paymentLabel = $reviewing ? 'Chờ đối chiếu thanh toán' : ($tour->paymentStatus === 'y' ? 'Đã thanh toán đủ' : ($paid > 0 ? 'Đã thanh toán một phần' : 'Chưa thanh toán'));
            $paymentState = $reviewing ? 'reviewing' : ($tour->paymentStatus === 'y' ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'));
            $detailUrl = route('tour-booked', ['bookingId' => $tour->bookingId]);
        @endphp
        <article class="history-card" data-status="{{ $tour->bookingStatus }}">
            <a class="history-photo" href="{{ $detailUrl }}"><img loading="lazy" src="{{ asset('admin/assets/images/gallery-tours/' . ($tour->images->first() ?? 'default.jpg')) }}" alt="{{ $tour->title }}"><span>{{ $tour->time }}</span></a>
            <div class="history-info">
                <div class="history-reference"><strong>#{{ $tour->bookingId }}</strong><span>Đặt lúc {{ $tour->bookingDate ? date('H:i, d/m/Y', strtotime($tour->bookingDate)) : 'Chưa cập nhật' }}</span></div>
                <h2><a href="{{ $detailUrl }}">{{ $tour->title }}</a></h2>
                <p><i class="fas fa-map-marker-alt" aria-hidden="true"></i> {{ $tour->destination }}</p>
                <p><i class="far fa-calendar-alt" aria-hidden="true"></i> {{ $tour->startDate ? date('d/m/Y', strtotime($tour->startDate)) : 'Chưa cập nhật' }} → {{ $tour->endDate ? date('d/m/Y', strtotime($tour->endDate)) : 'Chưa cập nhật' }}</p>
                <p><i class="fas fa-users" aria-hidden="true"></i> {{ $tour->numAdults }} người lớn · {{ $tour->numChildren }} trẻ em</p>
                <div class="history-badges"><span data-state="{{ $tour->bookingStatus }}">{{ $labels[$tour->bookingStatus] ?? 'Đang xử lý' }}</span><span data-payment-state="{{ $paymentState }}">{{ $paymentLabel }}</span>@if($tour->cancelStatus === 'pending')<span data-cancel-state="pending">Đang chờ duyệt hủy</span>@endif</div>
            </div>
            <aside class="history-cost" aria-label="Chi phí đơn {{ $tour->bookingId }}">
                <span>TỔNG GIÁ TRỊ ĐƠN</span><strong class="history-price">{{ \App\Services\TienHienThi::nghin($tour->totalPrice) }}</strong>
                <dl><div><dt>Đã thanh toán:</dt><dd>{{ \App\Services\TienHienThi::nghin($paid) }}</dd></div>@if(!$closed)<div><dt>Còn lại:</dt><dd>{{ \App\Services\TienHienThi::nghin($remaining) }}</dd></div>@endif</dl>
                @if($canPay)<a class="history-button" href="{{ $detailUrl }}#order-payment">Hướng dẫn thanh toán ↗</a>
                @elseif(!$closed && $reviewing)<a class="history-secondary" href="{{ $detailUrl }}#order-payment">Theo dõi thanh toán</a>@endif
                <a class="history-detail" href="{{ $detailUrl }}">Xem chi tiết →</a>
            </aside>
        </article>
    @empty
        <section class="history-empty"><i class="fal fa-suitcase-rolling" aria-hidden="true"></i><h2>{{ $tourCounts['all'] ? 'Không tìm thấy đơn phù hợp' : 'Hành trình mới đang chờ bạn' }}</h2><p>{{ $tourCounts['all'] ? 'Thử tìm tên tour khác hoặc bỏ bộ lọc để xem lại các đơn.' : 'Bạn chưa có đơn đặt tour. Khám phá chuyến đi đầu tiên cùng Travela.' }}</p><a class="history-button" href="{{ $tourCounts['all'] ? route('my-tours') : route('tours') }}">{{ $tourCounts['all'] ? 'Xóa bộ lọc' : 'Khám phá tour' }}</a></section>
    @endforelse
    </div>
    @if($myTours->hasPages())<nav class="history-pagination" aria-label="Phân trang">@if(!$myTours->onFirstPage())<a href="{{ $myTours->previousPageUrl() }}">← Trước</a>@endif<span>Trang {{ $myTours->currentPage() }} / {{ $myTours->lastPage() }}</span>@if($myTours->hasMorePages())<a href="{{ $myTours->nextPageUrl() }}">Tiếp →</a>@endif</nav>@endif
    <section class="history-support"><div><h2>Cần hỗ trợ về chuyến đi của bạn?</h2><p>Liên hệ Travela để được hỗ trợ thông tin đơn và chuẩn bị hành trình.</p></div><a class="history-button" href="{{ route('contact') }}">Liên hệ hỗ trợ ↗</a></section>
</main>
@include('clients.blocks.cuoi-trang-giao-dien')
