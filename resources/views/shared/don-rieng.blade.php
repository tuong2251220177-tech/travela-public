@php
    $privatePickup = \Illuminate\Support\Facades\Schema::hasTable('tbl_private_pickups')
        ? \Illuminate\Support\Facades\DB::table('tbl_private_pickups')->where('bookingId', $pickupBookingId)->first() : null;
    $pickupIsAdmin = $pickupIsAdmin ?? false;
@endphp
@if($privatePickup)
@if($privatePickup->freeLocal ?? false)
    @include('shared.don-mien-phi')
@else
<section class="{{ !$pickupIsAdmin ? 'pickup-quote-card' : '' }}" style="padding:22px;border:1px solid #e4dbf7;border-radius:16px;background:#fff;margin:20px 0">
    @if(!$pickupIsAdmin)
    <div class="pickup-quote-heading"><span class="pickup-quote-icon"><i class="fas fa-car" aria-hidden="true"></i></span><div><span class="pickup-quote-eyebrow">DỊCH VỤ BỔ SUNG</span><h2>Đón riêng đến điểm tập trung</h2></div></div>
    <span class="pickup-quote-status">{{ ['pending' => 'Đang chờ Travela tư vấn', 'quoted' => 'Chờ bạn xác nhận', 'accepted' => 'Đã xác nhận dịch vụ', 'declined' => 'Bạn đã chọn tự đến điểm đón', 'unavailable' => 'Chưa thể phục vụ', 'cancelled' => 'Đã hủy yêu cầu'][$privatePickup->status] }}</span>
    <p class="pickup-quote-caption">Một chiều đến điểm tập trung của tour. Không bao gồm chiều về hoặc chặng liên tỉnh.</p>
    @if($privatePickup->fee !== null)
    <div class="pickup-quote-highlight">
        <div><span>Tổng phí đón riêng</span><strong class="pickup-quote-price">{{ request()->is('admin/*', 'guide/*') ? number_format($privatePickup->fee, 0, ',', '.') . ' đồng' : \App\Services\TienHienThi::nghin($privatePickup->fee) }}</strong><span>Cả nhóm · {{ $privatePickup->guests }} khách · Một chiều</span></div>
        <div class="pickup-quote-time"><span><i class="far fa-clock" aria-hidden="true"></i> Thời gian đón</span><strong>{{ \Carbon\Carbon::parse($privatePickup->pickupAt)->format('H:i') }}</strong><span>Ngày {{ \Carbon\Carbon::parse($privatePickup->pickupAt)->format('d/m/Y') }} · Giờ Việt Nam</span></div>
    </div>
    @endif
    <dl class="pickup-quote-info">
        <div><dt>Địa chỉ yêu cầu đón</dt><dd>{{ $privatePickup->address }}</dd></div>
        <div><dt>Điện thoại liên hệ</dt><dd>{{ $privatePickup->contactPhone ?? 'Chưa bổ sung' }}</dd></div>
        <div><dt>Số khách cần đón</dt><dd>{{ $privatePickup->guests }} khách</dd></div>
        <div><dt>Giờ đón mong muốn</dt><dd>{{ $privatePickup->requestedAt ? \Carbon\Carbon::parse($privatePickup->requestedAt)->format('d/m/Y H:i') : 'Nhờ Travela tư vấn' }}</dd></div>
    </dl>
    @if($privatePickup->adminNote)<div class="pickup-quote-note"><strong>Thông tin từ Travela</strong><p>{{ $privatePickup->adminNote }}</p></div>@endif
    @if($privatePickup->note)<p class="pickup-quote-caption">Ghi chú của bạn: {{ $privatePickup->note }}</p>@endif
    @else
    <h2 style="font-size:20px">Đón riêng đến điểm tập trung</h2>
    <p><strong>{{ ['pending' => 'Chờ tư vấn / báo giá', 'quoted' => 'Chờ khách chấp nhận báo giá', 'accepted' => 'Đã xác nhận dịch vụ', 'declined' => 'Khách từ chối — tự đến điểm đón', 'unavailable' => 'Chưa thể phục vụ — tự đến điểm đón', 'cancelled' => 'Đã hủy yêu cầu — tự đến điểm đón'][$privatePickup->status] }}</strong></p>
    <p>Dịch vụ một chiều từ địa chỉ yêu cầu đến điểm tập trung của tour. Báo giá áp dụng cho cả nhóm, không gồm chiều về hoặc chặng liên tỉnh.</p>
    <p>Điện thoại liên hệ: {{ $privatePickup->contactPhone ?? 'Chưa bổ sung' }}<br>Giờ đón mong muốn: {{ $privatePickup->requestedAt ? \Carbon\Carbon::parse($privatePickup->requestedAt)->format('d/m/Y H:i') : 'Nhờ Travela tư vấn' }}</p>
    <p>Địa chỉ: {{ $privatePickup->address }}<br>Số khách cần đón: {{ $privatePickup->guests }}</p>
    @if($privatePickup->note)<p>Ghi chú của khách: {{ $privatePickup->note }}</p>@endif
    @if($privatePickup->fee !== null)
        <p>Tổng phí đón riêng cho nhóm: <strong>{{ request()->is('admin/*', 'guide/*') ? number_format($privatePickup->fee, 0, ',', '.') . ' đồng' : \App\Services\TienHienThi::nghin($privatePickup->fee) }}</strong><br>Giờ đón: {{ \Carbon\Carbon::parse($privatePickup->pickupAt)->format('d/m/Y H:i') }}</p>
    @endif
    @if($privatePickup->adminNote)<p>Thông tin từ Travela: {{ $privatePickup->adminNote }}</p>@endif
    @endif
    @if($privatePickup->status === 'accepted')
        <p>Phí đón đã nằm trong tổng đơn, không thu cộng thêm lần nữa. Khoản cọc ban đầu giữ nguyên; phí đón được thanh toán cùng phần còn lại. Nếu cần thay đổi, liên hệ Travela.</p>
    @elseif(!$pickupIsAdmin && $privatePickup->status === 'quoted')
        <form method="post" action="{{ route('pickup.decide', ['id' => $pickupBookingId]) }}">
            @csrf<input name="version" type="hidden" value="{{ $privatePickup->version }}">
            <p class="pickup-quote-consent">Chỉ khi bạn đồng ý, <strong>{{ request()->is('admin/*', 'guide/*') ? number_format($privatePickup->fee, 0, ',', '.') . ' đồng' : \App\Services\TienHienThi::nghin($privatePickup->fee) }}</strong> mới được cộng vào tổng đơn. Tự đến điểm đón sẽ không phát sinh phí dịch vụ này.</p>
            <div class="pickup-quote-actions">
            <button class="btn btn-primary" type="submit" name="decision" value="accept">Đồng ý báo giá & giờ đón</button>
            <button class="btn btn-secondary" type="submit" name="decision" value="decline">Tự đến điểm đón</button>
            </div>
        </form>
    @elseif(!$pickupIsAdmin && $privatePickup->status === 'pending')
        <p>Yêu cầu chưa được xác nhận và chưa cộng phí. Theo dõi phản hồi tại đây; không mặc định có xe đến đón trước khi có báo giá được chấp nhận.</p>
    @endif
    @if(!$pickupIsAdmin && !in_array($privatePickup->status, ['accepted', 'cancelled']))
        <details style="margin-top:18px">
            <summary style="cursor:pointer;color:#6739c5;font-weight:600">Sửa yêu cầu đón riêng</summary>
            <form method="post" action="{{ route('pickup.revise', ['id' => $pickupBookingId]) }}" style="display:grid;gap:12px;margin-top:16px">
                @csrf<input type="hidden" name="version" value="{{ $privatePickup->version }}">
                <label>Địa chỉ đón (kèm thành phố)<input class="form-control" name="address" maxlength="500" required value="{{ old('address', $privatePickup->address) }}"></label>
                <label>Số khách cần đón<input class="form-control" type="number" name="guests" min="1" max="200" required value="{{ old('guests', $privatePickup->guests) }}"></label>
                <label>Số điện thoại liên hệ<input class="form-control" type="tel" name="contactPhone" maxlength="20" required value="{{ old('contactPhone', $privatePickup->contactPhone) }}"></label>
                <label>Giờ đón mong muốn (không bắt buộc)<input class="form-control" type="datetime-local" name="requestedAt" value="{{ old('requestedAt', $privatePickup->requestedAt ? \Carbon\Carbon::parse($privatePickup->requestedAt)->format('Y-m-d\TH:i') : '') }}"></label>
                <label>Ghi chú<textarea class="form-control" name="note" maxlength="1000">{{ old('note', $privatePickup->note) }}</textarea></label>
                <small>Sửa yêu cầu sẽ hủy hiệu lực báo giá cũ. Travela cần tư vấn và báo giá lại.</small>
                <button class="btn btn-primary" name="decision" value="update">Gửi yêu cầu cập nhật</button>
            </form>
        </details>
        @if($privatePickup->status === 'pending')
        <form method="post" action="{{ route('pickup.revise', ['id' => $pickupBookingId]) }}" style="margin-top:12px">
            @csrf<input type="hidden" name="version" value="{{ $privatePickup->version }}">
            <button class="btn btn-secondary" name="decision" value="cancel">Hủy yêu cầu đón riêng — tự đến điểm đón</button>
        </form>
        @endif
    @endif
    @if($pickupIsAdmin && !in_array($privatePickup->status, ['accepted', 'cancelled']))
        @if($errors->pickupQuote->any())
            <div class="alert alert-danger" role="alert">@foreach($errors->pickupQuote->all() as $message)<p>{{ $message }}</p>@endforeach</div>
        @endif
        <form method="post" action="{{ route('admin.pickup-quote', ['id' => $pickupBookingId]) }}">
            @csrf<input name="version" type="hidden" value="{{ $privatePickup->version }}">
            <label style="display:block;margin-bottom:14px">Tổng phí đón cả nhóm (đồng)<input class="form-control" type="number" name="fee" min="0" max="100000000" step="1" value="{{ old('fee', $privatePickup->fee) }}"></label>
            <label style="display:block;margin-bottom:14px">Ngày, giờ đón<input id="quote-pickup-at" class="form-control" type="datetime-local" name="pickupAt" aria-describedby="quote-date-preview" value="{{ old('pickupAt', $privatePickup->pickupAt ? \Carbon\Carbon::parse($privatePickup->pickupAt)->format('Y-m-d\TH:i') : '') }}"></label>
            <p id="quote-date-preview" aria-live="polite"></p>
            <script>
                (() => {
                    const input = document.getElementById('quote-pickup-at');
                    const preview = document.getElementById('quote-date-preview');
                    const update = () => {
                        const parts = input.value.match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/);
                        preview.textContent = parts ? `Đã chọn: ngày ${parts[3]} tháng ${parts[2]} năm ${parts[1]}, lúc ${parts[4]}:${parts[5]} (giờ Việt Nam).` : 'Chọn ngày bằng lịch và kiểm tra ngày diễn giải tại đây trước khi gửi.';
                    };
                    input.addEventListener('input', update); update();
                })();
            </script>
            <label style="display:block">Thông tin xe, điểm gặp, liên hệ hoặc lý do không phục vụ<textarea class="form-control" name="adminNote" minlength="5" maxlength="1000" required>{{ old('adminNote', $privatePickup->adminNote) }}</textarea></label>
            <button class="btn btn-primary" type="submit" name="decision" value="quote">Gửi báo giá cho khách</button>
            <button class="btn btn-secondary" type="submit" name="decision" value="unavailable">Không thể phục vụ</button>
        </form>
    @endif
</section>
@endif
@endif
