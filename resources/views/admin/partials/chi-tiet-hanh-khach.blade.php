<dialog class="guide-editor-drawer passenger-drawer" id="passenger-{{ $passenger->bookingId }}-{{ $passenger->passengerNumber }}" aria-labelledby="passenger-title-{{ $passenger->bookingId }}-{{ $passenger->passengerNumber }}">
<header class="guide-drawer-heading"><div><span>ĐƠN ĐẶT TOUR #{{ $passenger->bookingId }}</span><h2 id="passenger-title-{{ $passenger->bookingId }}-{{ $passenger->passengerNumber }}">Chi tiết hành khách</h2></div><button type="button" data-close-guide aria-label="Đóng chi tiết hành khách">×</button></header>
<div class="guide-drawer-content">
<section class="passenger-identity"><span class="passenger-avatar" aria-hidden="true">{{ mb_substr($passenger->fullName, 0, 1) }}</span><div><h3>{{ $passenger->fullName }}</h3><p>{{ $passenger->passengerType === 'adult' ? 'Người lớn' : 'Trẻ em' }} · Đoàn {{ $group }}</p><p>{{ $tour->title }}</p></div></section>
<section class="passenger-detail-section"><h3>Thông tin liên hệ & khai báo</h3><dl><div><dt>Số điện thoại</dt><dd>{{ $passenger->phoneNumber ?: 'Chưa khai báo' }}</dd></div><div><dt>Quốc tịch</dt><dd>{{ ($passenger->nationality ?? '') ?: 'Chưa khai báo' }}</dd></div><div><dt>Ngôn ngữ giao tiếp</dt><dd>{{ ($passenger->preferredLanguage ?? '') ?: 'Chưa khai báo' }}</dd></div></dl><p class="passenger-scope">Ngôn ngữ theo thông tin đã khai báo, không suy đoán từ quốc tịch.</p></section>
<section class="passenger-detail-section"><h3>Trạng thái đặt tour</h3><a href="{{ route('admin.booking-detail', ['id'=>$passenger->bookingId]) }}">Xem đơn #{{ $passenger->bookingId }} ↗</a><p>{{ ['p'=>'Chờ thanh toán','b'=>'Chờ xác nhận','y'=>'Đã xác nhận','f'=>'Hoàn thành'][$passenger->bookingStatus] ?? 'Đang xử lý' }}</p></section>
<section class="passenger-detail-section"><h3>Điểm danh ngày {{ \Carbon\Carbon::parse($attendanceDate)->format('d/m/Y') }}</h3>
@include('admin.partials.trang-thai-hanh-khach')
@php($mark = $attendance->get($passenger->bookingId.':'.$passenger->passengerNumber))
@if($dailyReady && in_array($passenger->bookingStatus, ['y','f']) && $mark)<p>Cập nhật: {{ \Carbon\Carbon::parse($mark->updated_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }} (giờ Việt Nam)</p><p class="passenger-note">{{ $mark->note ?: 'Không có ghi chú điểm danh.' }}</p>@endif
@include('admin.partials.lich-su-diem-danh')
</section>
<section class="passenger-detail-section"><h3>Giấy tờ đã khai báo</h3><p>{{ ['cccd'=>'CCCD','passport'=>'Hộ chiếu'][$passenger->documentType ?? ''] ?? 'Chưa cung cấp' }}</p><p class="passenger-note">{{ $passenger->documentNumber ?? '' }}</p>
@if(empty($passenger->documentNumber))<p class="passenger-scope">{{ $passenger->passengerType === 'child' ? 'Trẻ em: xác minh giấy tờ với người đại diện' : 'Cần bổ sung giấy tờ trước khởi hành' }}</p>@endif
@include('admin.partials.lich-su-ho-so-hanh-khach')
@if($profileHistory->get($passenger->bookingId.':'.$passenger->passengerNumber, collect())->isEmpty())<p class="passenger-scope">Chưa có lịch sử bổ sung thông tin.</p>@endif
</section>
</div><footer class="guide-drawer-save"><button type="button" class="btn btn-default" data-close-guide>Đóng</button></footer>
</dialog>
