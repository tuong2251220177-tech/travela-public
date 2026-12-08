@include('clients.blocks.dau-trang-giao-dien', ['pageClass' => 'private-detail-page'])
<main id="main" class="shell private-tour">
    <nav class="private-breadcrumb" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a> / <a href="{{ route('private-tours.index') }}">Yêu cầu tour riêng</a> / #{{ $item->id }}</nav>
    <header class="private-heading"><div><span class="private-eyebrow">HÀNH TRÌNH THEO CÁCH RIÊNG</span><h1>Chi tiết yêu cầu tour riêng</h1><p>Theo dõi yêu cầu, xem báo giá và chuẩn bị hành trình của nhóm bạn.</p></div><span class="private-status status-{{ $item->status }}">{{ \App\Services\TourRieng::LABELS[$item->status] }}</span></header>
    @if(session('success'))<p class="private-notice" role="status">{{ session('success') }}</p>@endif
    <div class="private-layout">
    <aside>
        <section class="private-card"><span class="private-eyebrow">YÊU CẦU #{{ $item->id }}</span><h2>Thông tin đăng ký ban đầu</h2><h3>{{ $item->tourTitle }}</h3><p>Đoàn riêng, không ghép khách khác.</p>
            <dl class="private-facts">
                <div><dt>Ngày đi mong muốn</dt><dd>{{ date('d/m/Y', strtotime($item->requestedDate)) }}</dd></div>
                <div><dt>Quy mô đoàn</dt><dd>{{ $item->numAdults }} người lớn · {{ $item->numChildren }} trẻ em</dd></div>
                <div><dt>Người đại diện</dt><dd>{{ $item->fullName }}</dd></div>
                <div><dt>Số điện thoại</dt><dd>{{ $item->phoneNumber }}</dd></div>
                <div><dt>Email</dt><dd>{{ $item->email }}</dd></div>
            </dl>
            @if($item->notes)<h3>Mong muốn của nhóm</h3><p class="private-text private-note">{{ $item->notes }}</p>@endif
        </section>
        <section class="private-card private-support"><h2>Cần trao đổi thêm?</h2><p>Liên hệ Travela và cung cấp mã yêu cầu #{{ $item->id }} để được tư vấn hoặc trao đổi điều chỉnh báo giá.</p><a href="{{ route('contact') }}" class="private-secondary">Liên hệ tư vấn ↗</a></section>
        @if(in_array($item->status, ['pending', 'quoted']))<form class="private-withdraw" method="post" action="{{ route('private-tours.cancel', $item->id) }}">@csrf<button class="private-secondary" type="submit">Rút yêu cầu này</button></form>@endif
    </aside>
    <div class="private-detail-content">
        <section class="private-card">
            <span class="private-eyebrow">PHƯƠNG ÁN CHO NHÓM BẠN</span>
            <h2>{{ $item->quoteTotal ? 'Báo giá hành trình' : 'Tình trạng yêu cầu' }}</h2>
            @if($item->quoteTotal)
                <div class="private-quote"><span>Tổng giá cả nhóm</span><strong>{{ \App\Services\TienHienThi::nghin($item->quoteTotal) }}</strong><p>Đặt cọc 20%: <b>{{ \App\Services\TienHienThi::nghin(round($item->quoteTotal * .2)) }}</b></p><p>Không áp dụng mã giảm giá tour ghép.</p></div>
                <dl class="private-quote-dates"><div><dt>Khởi hành</dt><dd>{{ date('d/m/Y H:i', strtotime($item->startDate)) }}</dd></div><div><dt>Kết thúc</dt><dd>{{ date('d/m/Y H:i', strtotime($item->endDate)) }}</dd></div><div><dt>Hạn chấp nhận báo giá</dt><dd>{{ date('d/m/Y H:i', strtotime($item->expiresAt)) }} · Giờ Việt Nam</dd></div></dl>
                @if($item->status === 'quoted' && !\Carbon\Carbon::parse($item->expiresAt)->isFuture())<p class="private-notice private-error">Báo giá đã hết hạn. Vui lòng liên hệ Travela để được báo giá lại.</p>@endif
            @elseif($item->status === 'pending')
                <div class="private-waiting"><h3>Đang chờ báo giá</h3><p>Yêu cầu của bạn đã được tiếp nhận. Báo giá và điều kiện dịch vụ sẽ xuất hiện tại đây khi Travela gửi phương án.</p><p>Bạn chưa cần thanh toán ở bước này.</p></div>
            @else
                <p>{{ \App\Services\TourRieng::LABELS[$item->status] }}. Liên hệ Travela nếu bạn cần hỗ trợ thêm.</p>
            @endif
            @if($item->quoteNotes)<h3>{{ $item->status === 'declined' ? 'Phản hồi từ Travela' : 'Dịch vụ và điều kiện báo giá' }}</h3><p class="private-text">{{ $item->quoteNotes }}</p>@endif
        </section>
    @if($item->status === 'accepted')
        <section class="private-card"><h2>Đơn đặt đã được tạo</h2><p>Theo dõi đặt cọc, thanh toán và yêu cầu hủy trong chi tiết đơn.</p><a class="button" href="{{ route('tour-booked', ['bookingId' => $item->bookingId]) }}">Mở đơn #{{ $item->bookingId }} →</a></section>
    @elseif($item->status === 'quoted' && \Carbon\Carbon::parse($item->expiresAt)->isFuture())
        <section class="private-card"><h2>Chấp nhận báo giá</h2><p>Nhập tên từng hành khách. Thông tin liên hệ dùng chung của người đại diện nhóm.</p>
        <form method="post" action="{{ route('private-tours.accept', $item->id) }}" class="private-form">
            @csrf <input type="hidden" name="revision" value="{{ $item->revision }}">
            <div class="private-fields">@for($i = 0; $i < $item->numAdults + $item->numChildren; $i++)<label>{{ $i < $item->numAdults ? 'Người lớn' : 'Trẻ em' }} · Khách {{ $i + 1 }}<input name="passengers[{{ $i }}][fullName]" maxlength="150" value="{{ old('passengers.'.$i.'.fullName', $i === 0 ? $item->fullName : '') }}" required></label>@endfor</div>
            <label>Phương thức thanh toán<select name="payment"><option value="bank-transfer">Chuyển khoản QR</option><option value="office-payment" @selected(old('payment') === 'office-payment')>Tại văn phòng</option></select></label>
            <label>Số tiền muốn thanh toán<select name="paymentPlan"><option value="deposit">Đặt cọc 20%</option><option value="full" @selected(old('paymentPlan') === 'full')>Thanh toán toàn bộ (100%)</option></select></label>
            <p>Đặt cọc trong 48 giờ sau khi tạo đơn hoặc trước giờ khởi hành nếu sớm hơn. Hủy trực tuyến cần gửi trước ngày đi ít nhất 7 ngày; gần ngày đi vui lòng liên hệ để xử lý. Việc hủy/hoàn tiền cần admin duyệt theo điều kiện báo giá.</p>
            <label class="private-check"><input type="checkbox" name="agree" value="1" required> Tôi đồng ý tổng giá, lịch đi, dịch vụ và điều kiện báo giá trên.</label>
            <button type="submit" class="button">Đồng ý và tạo đơn tour riêng</button>
        </form></section>
    @endif
    </div>
    </div>
</main>
@include('clients.blocks.cuoi-trang-giao-dien')
