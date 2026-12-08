@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/booking-list-stitch.css?v=20261113-compact') }}">
<div class="container body"><div class="main_container">
@include('admin.blocks.thanh-ben')
<main class="right_col booking-list-page" role="main">
<header class="booking-list-heading"><div><p class="booking-list-eyebrow">QUẢN TRỊ / <span>ĐƠN ĐẶT TOUR</span></p><h1>Quản lý đơn đặt tour</h1><p>Theo dõi đơn đặt, tình trạng thanh toán và các yêu cầu cần xử lý.</p></div><a href="{{ url('/') }}" class="btn btn-default">Xem website ↗</a></header>
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<form class="booking-list-filters" method="get" action="{{ route('admin.booking') }}">
<div><label for="booking-query">Tìm kiếm</label><input id="booking-query" name="q" class="form-control" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Mã đơn, tên người đặt hoặc số điện thoại"></div>
<div><label for="booking-tour">Tour</label><select id="booking-tour" name="tour" class="form-control"><option value="">Tất cả tour</option>@foreach($tours as $tour)<option value="{{ $tour->tourId }}" @selected(($filters['tour'] ?? '') == $tour->tourId)>{{ $tour->title }}</option>@endforeach</select></div>
<div><label for="booking-status">Trạng thái đơn</label><select id="booking-status" name="status" class="form-control"><option value="">Tất cả trạng thái</option>@foreach(['p'=>'Chờ thanh toán','b'=>'Chờ xác nhận','y'=>'Đã xác nhận','f'=>'Hoàn thành','c'=>'Đã hủy'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
<div><label for="booking-payment">Thanh toán</label><select id="booking-payment" name="payment" class="form-control"><option value="">Tất cả</option>@foreach(['unpaid'=>'Chưa nhận tiền','partial'=>'Đã thu một phần','paid'=>'Đã nhận đủ tiền'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['payment'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
<div><label for="booking-from">Từ ngày đặt (ngày/tháng/năm)</label><input id="booking-from" name="from" type="text" class="form-control" placeholder="dd/mm/yyyy" maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" value="{{ !empty($filters['from']) ? \Carbon\Carbon::parse($filters['from'])->format('d/m/Y') : '' }}"></div>
<div><label for="booking-to">Đến ngày đặt (ngày/tháng/năm)</label><input id="booking-to" name="to" type="text" class="form-control" placeholder="dd/mm/yyyy" maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" value="{{ !empty($filters['to']) ? \Carbon\Carbon::parse($filters['to'])->format('d/m/Y') : '' }}"></div>
@if(!empty($filters['attention']))<input type="hidden" name="attention" value="{{ $filters['attention'] }}">@endif
<div class="booking-filter-actions"><a href="{{ route('admin.booking') }}">Xóa bộ lọc</a><button class="btn btn-primary" type="submit">Lọc kết quả</button></div>
@php
    $quickBase = \Illuminate\Support\Arr::except($filters, ['page', 'status', 'attention']);
    $quickTabs = ['all'=>['Tất cả', []], 'pending'=>['Chờ xác nhận', ['status'=>'b']], 'confirmed'=>['Đã xác nhận', ['status'=>'y']], 'review'=>['Yêu cầu hủy & hoàn tiền', ['attention'=>'review']]];
    $activeQuick = !empty($filters['attention']) ? 'review' : (['b'=>'pending','y'=>'confirmed'][$filters['status'] ?? ''] ?? (empty($filters['status']) ? 'all' : ''));
@endphp
<nav class="booking-quick-tabs" aria-label="Lọc nhanh đơn đặt tour">@foreach($quickTabs as $key=>$tab)<a href="{{ route('admin.booking', array_merge($quickBase, $tab[1])) }}" class="{{ $activeQuick === $key ? 'is-active' : '' }}" @if($activeQuick === $key) aria-current="page" @endif>{{ $tab[0] }} <span>{{ $quickCounts[$key] }}</span></a>@endforeach</nav>
<p class="booking-quick-help">Số đếm theo tìm kiếm, tour, thanh toán và khoảng ngày đã chọn; trước khi lọc trạng thái / yêu cầu.</p>
</form>
@php($bankReviewsByBooking = \App\Services\GiaoDichChoDoiSoat::forBookings($bookings->pluck('bookingId')->all()))
<section class="booking-list-results"><div class="booking-list-scroll"><table class="table booking-list-table"><thead><tr><th>Mã đơn / ngày đặt</th><th>Người đặt / liên hệ</th><th>Tour / lịch trình</th><th>Số khách</th><th>Tài chính</th><th>Trạng thái đơn</th><th>Thanh toán</th><th>Thao tác</th></tr></thead><tbody>
@forelse($bookings as $booking)
<tr><td data-label="Mã đơn / ngày đặt"><a href="{{ route('admin.booking-detail', ['id'=>$booking->bookingId]) }}"><strong>#{{ $booking->bookingId }}</strong></a><small>{{ \Carbon\Carbon::parse($booking->bookingDate)->format('d/m/Y H:i') }}</small></td>
<td data-label="Người đặt / liên hệ"><strong>{{ $booking->fullName }}</strong><small class="booking-phone">{{ $booking->phoneNumber ?: 'Chưa cung cấp' }}</small></td>
<td data-label="Tour / lịch trình"><strong>{{ $booking->title }}</strong><small class="booking-group-tag is-{{ $booking->bookingStatus }}">ĐOÀN {{ $booking->groupNumber }} · {{ \Carbon\Carbon::parse($booking->startDate)->format('d/m/Y') }}</small></td>
<td data-label="Số khách">{{ $booking->numAdults }} người lớn<small>{{ $booking->numChildren }} trẻ em</small></td>
<td data-label="Tài chính" class="booking-list-money"><div><span>Tổng:</span><strong>{{ number_format($booking->totalPrice,0,',','.') }} đ</strong></div><div class="booking-paid"><span>Đã thu:</span><span>{{ number_format($booking->amountPaid ?? 0,0,',','.') }} đ</span></div>@if($booking->bookingStatus === 'c')<a href="{{ route('admin.booking-detail',['id'=>$booking->bookingId]) }}#booking-workflow">Xem đối soát ↗</a>@else<div class="{{ $booking->totalPrice > ($booking->amountPaid ?? 0) ? 'booking-remaining' : '' }}"><span>Còn phải thu:</span><span>{{ number_format(max(0,$booking->totalPrice-($booking->amountPaid ?? 0)),0,',','.') }} đ</span></div>@endif</td>
<td data-label="Trạng thái đơn"><span class="booking-list-badge is-{{ $booking->bookingStatus }}">{{ ['p'=>'Chờ thanh toán','b'=>'Chờ xác nhận','y'=>'Đã xác nhận','f'=>'Hoàn thành','c'=>'Đã hủy'][$booking->bookingStatus] ?? 'Đang xử lý' }}</span>@if(($booking->cancelStatus ?? '') === 'pending')<small class="booking-list-warning">Có yêu cầu hủy</small>@endif @if(($booking->refundStatus ?? '') === 'pending')<small class="booking-list-warning">Cần đối soát hoàn tiền</small>@endif @if($bankReviewsByBooking->has($booking->bookingId))<small class="booking-list-warning">Giao dịch cần đối soát: {{ number_format($bankReviewsByBooking->get($booking->bookingId)->sum('amount'),0,',','.') }} đ</small>@endif</td>
<td data-label="Thanh toán"><span class="booking-list-badge {{ $booking->paymentStatus === 'y' ? 'is-y' : 'is-p' }}">{{ $booking->paymentStatus === 'y' ? 'Đã nhận đủ tiền' : (($booking->amountPaid ?? 0)>0 ? 'Đã thu một phần' : 'Chưa nhận tiền') }}</span>@if($booking->paymentStatus !== 'y' && !empty($booking->transferReportedAt))<small>Khách báo đã chuyển, cần kiểm tra giao dịch.</small>@endif</td>
<td data-label="Thao tác"><a class="btn btn-primary" href="{{ route('admin.booking-detail',['id'=>$booking->bookingId]) }}">Xem chi tiết</a></td></tr>
@empty<tr><td colspan="8"><p>Không có đơn đặt tour phù hợp.</p><a href="{{ route('admin.booking') }}">Xóa bộ lọc</a></td></tr>@endforelse
</tbody></table></div><footer><p>Đang xem {{ $bookings->firstItem() ?? 0 }}–{{ $bookings->lastItem() ?? 0 }} trong tổng số {{ $bookings->total() }} đơn.</p>{{ $bookings->links('pagination::bootstrap-4') }}<p>Số tiền theo dữ liệu đã lưu của đơn. Mở chi tiết để đối chiếu, thu tiền hoặc xử lý hủy / hoàn tiền.</p></footer></section>
</main></div></div>
@include('admin.blocks.chan-trang')
