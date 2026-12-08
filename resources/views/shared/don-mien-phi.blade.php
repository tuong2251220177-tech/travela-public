<section class="pickup-quote-card" style="padding:22px;border:1px solid #e4dbf7;border-radius:16px;background:white;margin:20px 0">
<h2 style="font-size:20px">Hỗ trợ đón miễn phí</h2>
<span class="pickup-quote-status">{{ ['pending'=>'Chờ kiểm tra khoảng cách','accepted'=>'Đã xác nhận đón miễn phí','unavailable'=>'Không thể hỗ trợ — tự đến điểm tập trung','cancelled'=>'Đã hủy yêu cầu','declined'=>'Tự đến điểm tập trung'][$privatePickup->status] ?? 'Đang xử lý' }}</span>
<p>Miễn phí một chiều trong phạm vi <strong>{{ (float)$privatePickup->radiusKm }} km theo đường xe chạy</strong> từ điểm tập trung đầu tiên của tour. Travela sẽ kiểm tra khoảng cách và khả năng xe tiếp cận trước khi xác nhận.</p>
@php
$freeOrigin = \Illuminate\Support\Facades\DB::table('tbl_booking as b')->join('tbl_tours as t','t.tourId','=','b.tourId')->where('b.bookingId',$pickupBookingId)->value('t.pickupPoint');
@endphp
<dl class="pickup-quote-info">
<div><dt>Điểm tập trung của tour</dt><dd>{{ $privatePickup->status === 'accepted' ? ($privatePickup->originPoint ?: $freeOrigin) : ($freeOrigin ?: 'Chưa cập nhật') }}</dd></div>
<div><dt>Địa chỉ yêu cầu đón</dt><dd>{{ $privatePickup->address }}</dd></div>
@if(!empty($privatePickup->mapUrl) && (new \App\Rules\PickupMapUrl())->passes('mapUrl', $privatePickup->mapUrl))
<div><dt>Vị trí khách cung cấp</dt><dd><a href="{{ $privatePickup->mapUrl }}" target="_blank" rel="noopener noreferrer">Mở vị trí trên Google Maps ↗</a></dd></div>
@endif
<div><dt>Số khách / liên hệ</dt><dd>{{ $privatePickup->guests }} khách · {{ $privatePickup->contactPhone }}</dd></div>
<div><dt>Giờ mong muốn</dt><dd>{{ $privatePickup->requestedAt ? \Carbon\Carbon::parse($privatePickup->requestedAt)->format('d/m/Y H:i') : 'Nhờ Travela tư vấn' }}</dd></div>
</dl>
@if($privatePickup->distanceKm !== null)<p>Quãng đường admin đã kiểm tra: <strong>{{ (float)$privatePickup->distanceKm }} km</strong>.</p>@endif
@if($privatePickup->status === 'accepted')<div class="pickup-quote-highlight"><strong>Miễn phí · Không cộng vào tổng đơn</strong><p>Giờ đón: {{ \Carbon\Carbon::parse($privatePickup->pickupAt)->format('d/m/Y H:i') }}</p></div>@endif
@if($privatePickup->adminNote)<p><strong>Thông tin Travela:</strong> {{ $privatePickup->adminNote }}</p>@endif
@if($privatePickup->note)<p>Ghi chú của khách: {{ $privatePickup->note }}</p>@endif
@if(!$pickupIsAdmin && $privatePickup->status === 'accepted')
<p>Vui lòng có mặt đúng giờ tại điểm gặp đã xác nhận. Cần thay đổi địa chỉ, giờ đón hoặc hủy hỗ trợ? Gọi <a href="tel:0900000000">Travela: 0900 000 000</a> để được sắp xếp lại.</p>
@endif
@if($pickupIsAdmin && !in_array($privatePickup->status,['accepted','cancelled']))
@if($errors->pickupQuote->any())<div class="alert alert-danger">{{ $errors->pickupQuote->first() }}</div>@endif
<p>Kiểm tra đúng địa chỉ điểm tập trung và vị trí khách cung cấp trước khi nhập km. Nếu địa chỉ chưa rõ, liên hệ khách để bổ sung. Chỉ xác nhận khi phù hợp đường xe tiếp cận và lịch trình đoàn.</p>
@if($freeOrigin)<a target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/dir/?api=1&amp;origin={{ rawurlencode($freeOrigin) }}&amp;destination={{ rawurlencode($privatePickup->address) }}&amp;travelmode=driving">Kiểm tra đường xe chạy trên bản đồ ↗</a>@endif
<form method="post" action="{{ route('admin.pickup-quote',['id'=>$pickupBookingId]) }}" style="display:grid;gap:12px;margin-top:16px">
@csrf<input type="hidden" name="version" value="{{ $privatePickup->version }}">
<label>Quãng đường đã kiểm tra (km)<input class="form-control" type="number" name="distanceKm" min="0" step="0.01" value="{{ old('distanceKm', $privatePickup->distanceKm) }}"></label>
<label><input type="checkbox" name="distanceVerified" value="1"> Đã kiểm tra đường xe chạy từ điểm tập trung và khả năng tiếp cận địa chỉ này</label>
@php
    $pickupStart = \Illuminate\Support\Facades\DB::table('tbl_booking as b')->join('tbl_tours as t','t.tourId','=','b.tourId')->where('b.bookingId',$pickupBookingId)->value('t.startDate');
    $pickupStart = \Carbon\Carbon::parse($pickupStart);
@endphp
<fieldset id="pickup-time-picker" data-min="{{ now()->format('Y-m-d\TH:i') }}" data-max="{{ $pickupStart->format('Y-m-d\TH:i') }}">
    <legend style="font-size:14px">Ngày, giờ đón (ngày → tháng → năm → giờ)</legend>
    <p>Khởi hành: {{ $pickupStart->format('d/m/Y H:i') }} · Giờ Việt Nam</p>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <select class="form-control" id="pickup-day" aria-label="Ngày đón" style="width:auto"><option value="">Ngày</option></select>
        <select class="form-control" id="pickup-month" aria-label="Tháng đón" style="width:auto"><option value="">Tháng</option></select>
        <select class="form-control" id="pickup-year" aria-label="Năm đón" style="width:auto"><option value="">Năm</option></select>
        <input class="form-control" id="pickup-clock" type="time" aria-label="Giờ đón" style="width:auto">
    </div>
    <input id="pickup-requested-at" type="hidden" name="pickupAt" value="{{ old('pickupAt', $privatePickup->pickupAt ? \Carbon\Carbon::parse($privatePickup->pickupAt)->format('Y-m-d\TH:i') : '') }}">
    @if($privatePickup->requestedAt)
        <button type="button" class="btn btn-light" id="pickup-suggest" data-value="{{ \Carbon\Carbon::parse($privatePickup->requestedAt)->format('Y-m-d\TH:i') }}">Dùng giờ khách mong muốn: {{ \Carbon\Carbon::parse($privatePickup->requestedAt)->format('d/m/Y H:i') }}</button>
    @endif
    <button type="button" class="btn btn-light" id="pickup-time-clear">Xóa giờ đã chọn</button>
    <small style="display:block">Chọn giờ sau hiện tại và không muộn hơn giờ khởi hành.</small>
</fieldset>
<script src="{{ asset('clients/assets/js/pickup-time-picker.js') }}"></script>
<label>Điểm gặp, liên hệ hoặc lý do không hỗ trợ<textarea class="form-control" name="adminNote" minlength="5" maxlength="1000" required placeholder="Ghi rõ điểm gặp, số điện thoại tài xế / điều phối và thông tin xe nếu đã có. Nếu không hỗ trợ, ghi rõ lý do.">{{ old('adminNote') }}</textarea></label>
<div><button class="btn btn-primary" name="decision" value="confirm">Xác nhận đón miễn phí</button> <button class="btn btn-secondary" name="decision" value="unavailable">Không thể hỗ trợ</button></div>
</form>
@elseif(!$pickupIsAdmin && !in_array($privatePickup->status,['accepted','cancelled']))
<p>Chỉ có xe đón khi yêu cầu được xác nhận. Nếu ngoài phạm vi cho phép, bạn tự đến điểm tập trung.</p>
<details><summary>Sửa địa chỉ / thông tin đón</summary><form method="post" action="{{ route('pickup.revise',['id'=>$pickupBookingId]) }}" style="display:grid;gap:12px">
@csrf<input type="hidden" name="version" value="{{ $privatePickup->version }}">
<label>Địa chỉ (kèm thành phố)<input class="form-control" name="address" maxlength="500" required value="{{ old('address',$privatePickup->address) }}"></label>
<small>Ghi số nhà / tên khách sạn, đường, phường và thành phố; sân bay cần có tên, nhà ga / cổng đón.</small>
<label>Vị trí Google Maps (không bắt buộc)<input class="form-control" type="url" name="mapUrl" maxlength="1000" placeholder="Dán liên kết chia sẻ từ Google Maps" value="{{ old('mapUrl',$privatePickup->mapUrl ?? '') }}"></label>
<label>Số khách<input class="form-control" type="number" min="1" max="200" name="guests" required value="{{ old('guests',$privatePickup->guests) }}"></label>
<label>Điện thoại<input class="form-control" name="contactPhone" maxlength="20" required value="{{ old('contactPhone',$privatePickup->contactPhone) }}"></label>
<label>Giờ mong muốn<input class="form-control" type="datetime-local" name="requestedAt" value="{{ old('requestedAt') }}"></label>
<label>Ghi chú<textarea class="form-control" name="note" maxlength="1000">{{ old('note',$privatePickup->note) }}</textarea></label>
<button class="btn btn-primary" name="decision" value="update">Gửi lại để kiểm tra khoảng cách</button></form></details>
<form method="post" action="{{ route('pickup.revise',['id'=>$pickupBookingId]) }}">@csrf<input type="hidden" name="version" value="{{ $privatePickup->version }}"><button class="btn btn-secondary" name="decision" value="cancel">Hủy yêu cầu — tự đến điểm tập trung</button></form>
@endif
</section>
