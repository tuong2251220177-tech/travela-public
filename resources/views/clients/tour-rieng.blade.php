@include('clients.blocks.dau-trang-giao-dien', ['pageClass' => 'private-request-page'])
<main id="main" class="shell private-tour">
    <nav class="request-breadcrumb" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a> / Yêu cầu tour riêng</nav>
    <span class="eyebrow">CHUYẾN ĐI DÀNH RIÊNG CHO BẠN</span><h1>Đi cùng nhau, theo cách riêng.</h1>
    <p>Chọn lịch trình tham khảo và gửi nhu cầu. Travela kiểm tra xe, hướng dẫn viên và gửi báo giá trước khi bạn đặt cọc.</p>
    <div class="request-steps" aria-label="Các bước đặt tour riêng"><span><b>01</b> Chia sẻ nhu cầu</span><span><b>02</b> Nhận phương án và báo giá</span><span><b>03</b> Xác nhận và tạo đơn</span></div>
    <div class="private-columns">
    <section class="private-card"><span class="request-eyebrow">THIẾT KẾ CHUYẾN ĐI CỦA BẠN</span><h2>Gửi yêu cầu tour riêng</h2><p class="request-intro">Điền thông tin hành trình và người đại diện để Travela liên hệ tư vấn. Các trường có dấu * là bắt buộc; nhu cầu của nhóm là mục tùy chọn.</p>
    <form method="post" action="{{ route('private-tours.store') }}" class="private-form">
        @csrf <input type="hidden" name="token" value="{{ old('token', (string) \Illuminate\Support\Str::uuid()) }}">
        <label><span>Lịch trình tham khảo <span class="request-required" aria-hidden="true">*</span></span><select name="tourId" required><option value="">Chọn tour</option>@foreach($tours as $tour)<option value="{{ $tour->tourId }}" @selected(old('tourId', request('tourId')) == $tour->tourId)>{{ $tour->title }}</option>@endforeach</select></label>
        <div class="private-fields"><label><span>Người lớn <span class="request-required" aria-hidden="true">*</span></span><input type="number" name="numAdults" min="1" max="100" value="{{ old('numAdults', 10) }}" required></label><label><span>Trẻ em <span class="request-required" aria-hidden="true">*</span></span><input type="number" name="numChildren" min="0" max="100" value="{{ old('numChildren', 0) }}" required></label></div>
        <label><span>Ngày đi mong muốn <span class="request-required" aria-hidden="true">*</span></span><input type="date" name="requestedDate" aria-describedby="request-date-help" min="{{ now()->addDay()->toDateString() }}" value="{{ old('requestedDate') }}" required><small id="request-date-help">Chọn ngày bằng biểu tượng lịch. Nếu ô hiển thị mm/dd/yyyy: tháng/ngày/năm.</small></label>
        <label><span>Họ tên người liên hệ <span class="request-required" aria-hidden="true">*</span></span><input name="fullName" maxlength="150" autocomplete="name" value="{{ old('fullName') }}" required></label>
        <div class="private-fields"><label><span>Email <span class="request-required" aria-hidden="true">*</span></span><input type="email" name="email" maxlength="150" autocomplete="email" value="{{ old('email') }}" required></label><label><span>Số điện thoại <span class="request-required" aria-hidden="true">*</span></span><input type="tel" name="phoneNumber" maxlength="20" autocomplete="tel" value="{{ old('phoneNumber') }}" required></label></div>
        <label><span>Địa chỉ liên hệ <span class="request-required" aria-hidden="true">*</span></span><input name="address" maxlength="255" autocomplete="street-address" value="{{ old('address') }}" required></label>
        <label>Nhu cầu của nhóm<textarea name="notes" rows="4" maxlength="3000" placeholder="Nơi đón, loại xe, khách sạn, người cao tuổi, trẻ nhỏ…">{{ old('notes') }}</textarea></label>
        <p>Gửi yêu cầu chưa tạo đơn và chưa thu tiền. Nhóm lớn có thể cần nhiều xe; Travela sẽ xác nhận phương án trong báo giá.</p>
        <button class="button" type="submit">Gửi yêu cầu tư vấn ↗</button>
    </form></section>
    <aside class="request-sidebar"><section class="private-card"><span class="request-eyebrow">THEO DÕI HÀNH TRÌNH</span><h2>Yêu cầu của bạn <span class="request-count">{{ $requests->total() }}</span></h2>
        @forelse($requests as $item)<a class="private-list-item" href="{{ route('private-tours.show', $item->id) }}"><span class="private-status status-{{ $item->status }}">{{ \App\Services\TourRieng::LABELS[$item->status] }}</span><h3>#{{ $item->id }} · {{ $item->tourTitle }}</h3><p>{{ $item->numAdults + $item->numChildren }} khách · {{ date('d/m/Y', strtotime($item->requestedDate)) }}</p><span class="request-detail-link">Xem yêu cầu và báo giá →</span></a>@empty<div class="request-empty"><i class="far fa-paper-plane" aria-hidden="true"></i><h3>Bạn chưa có yêu cầu nào.</h3><p>Gửi nhu cầu ở biểu mẫu bên cạnh. Bạn có thể theo dõi phản hồi và mở báo giá ngay tại đây.</p></div>@endforelse
        {{ $requests->links('pagination::bootstrap-4') }}
    </section><section class="private-card request-help"><h2>Cần tư vấn trước?</h2><p>Chưa chắc lịch đi hoặc quy mô đoàn? Trao đổi với Travela để chọn phương án phù hợp.</p><a href="{{ route('contact') }}">Liên hệ tư vấn ↗</a><p class="request-reassurance">Gửi yêu cầu chưa tạo đơn đặt tour và chưa phát sinh thanh toán.</p></section></aside></div>
</main>
@include('clients.blocks.cuoi-trang-giao-dien')
