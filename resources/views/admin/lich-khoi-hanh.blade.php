@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/guide-directory-stitch.css?v=20261110-close') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/departure-stitch.css?v=20261110-refined') }}">
<div class="container body"><div class="main_container">
@include('admin.blocks.thanh-ben')
<main class="right_col departure-page" role="main">
@include('admin.blocks.tieu-de-khu-vuc')
<p class="departure-intro">Theo dõi lịch các đoàn và chuẩn bị cho từng chuyến đi. <a href="{{ route('admin.guide-assignment') }}">Phân công hướng dẫn viên ↗</a></p>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form class="departure-filter" method="get" action="{{ route('admin.departures') }}">
    <div><label for="departure-from">Từ ngày (ngày/tháng/năm)</label><input class="form-control" id="departure-from" type="text" name="from" value="{{ old('from', $from->format('d/m/Y')) }}" placeholder="dd/mm/yyyy" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" maxlength="10" required></div>
    <div><label for="departure-to">Đến ngày (ngày/tháng/năm)</label><input class="form-control" id="departure-to" type="text" name="to" value="{{ old('to', $to->format('d/m/Y')) }}" placeholder="dd/mm/yyyy" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" maxlength="10" required></div>
    <button class="btn btn-primary" type="submit">Xem lịch</button>
    @foreach(['day'=>'Hôm nay', 'week'=>'Tuần này', 'month'=>'Tháng này'] as $quickPeriod=>$quickLabel)
        @php
            $quickFrom = now()->startOfDay();
            $quickTo = now()->endOfDay();
            if ($quickPeriod === 'week') { $quickFrom->startOfWeek(); $quickTo->endOfWeek(); }
            if ($quickPeriod === 'month') { $quickFrom->startOfMonth(); $quickTo->endOfMonth(); }
        @endphp
        <a class="btn btn-default" href="{{ route('admin.departures', ['from'=>$quickFrom->format('d/m/Y'), 'to'=>$quickTo->format('d/m/Y')]) }}">{{ $quickLabel }}</a>
    @endforeach
    <small style="flex-basis:100%">Lọc theo ngày khởi hành, bao gồm cả ngày bắt đầu và ngày kết thúc. Ví dụ: 04/11/2026 đến 15/11/2026.</small>
</form>
<p><strong>{{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</strong> · {{ $departures->total() }} đoàn. Lọc theo ngày khởi hành của tour; chỉ hiển thị đoàn có đơn chưa hủy. Số khách xác nhận không bao gồm đơn đang chờ thanh toán.</p>
<div class="departure-table-wrap"><table class="table departure-table"><thead><tr><th>Khởi hành / kết thúc</th><th>Tour / đoàn</th><th>Khách xác nhận</th><th>Hướng dẫn viên</th><th>Tập trung</th><th>Trạng thái chuyến đi</th><th>Thao tác</th></tr></thead><tbody>
@forelse($departures as $departure)
<tr>
<td data-label="Khởi hành / kết thúc">{{ \Carbon\Carbon::parse($departure->startDate)->format('d/m/Y') }}<small>→ {{ \Carbon\Carbon::parse($departure->endDate)->format('d/m/Y') }}</small></td>
<td data-label="Tour / đoàn"><strong>{{ $departure->title }}</strong><small>Đoàn {{ $departure->groupNumber }} · Mã tour #{{ $departure->tourId }}</small></td>
<td data-label="Khách xác nhận"><strong>{{ $departure->confirmed }}</strong> / {{ $departure->minGuests }} tối thiểu<small>Tối đa {{ $departure->maxGuests }} khách</small>@if($departure->confirmed < $departure->minGuests)<span class="departure-badge is-warning">Chưa đủ khách</span>@endif</td>
<td data-label="Hướng dẫn viên">{{ $departure->pickup->guideFullName ?? $departure->pickup->guideUsername ?? 'Chưa phân công' }}</td>
<td data-label="Tập trung">{{ $departure->pickup->meeting_point ?? 'Chưa có điểm tập trung' }}<small>{{ !empty($departure->pickup->meeting_time) ? substr($departure->pickup->meeting_time, 0, 5) : 'Chưa có giờ tập trung' }}</small></td>
<td data-label="Trạng thái chuyến đi">@include('admin.partials.trang-thai-khoi-hanh')</td>
<td data-label="Thao tác"><button type="button" class="btn btn-primary" data-open-guide="departure-{{ $departure->tourId }}-{{ $departure->groupNumber }}">Xem chi tiết</button></td>
</tr>
@empty<tr><td colspan="7">Không có đoàn khởi hành trong khoảng thời gian này. Hãy chọn ngày khác.</td></tr>@endforelse
</tbody></table></div>
@foreach($departures as $departure)
@php($pickup = $departure->pickup)
<dialog class="guide-editor-drawer departure-drawer" id="departure-{{ $departure->tourId }}-{{ $departure->groupNumber }}" aria-labelledby="departure-title-{{ $departure->tourId }}-{{ $departure->groupNumber }}">
<header class="guide-drawer-heading"><div><span>TRAVELA / LỊCH KHỞI HÀNH</span><h2 id="departure-title-{{ $departure->tourId }}-{{ $departure->groupNumber }}">Chi tiết chuyến đi</h2></div><button type="button" data-close-guide aria-label="Đóng chi tiết chuyến đi">×</button></header>
<div class="guide-drawer-content">
<article class="departure-card">
    <small>Khởi hành {{ \Carbon\Carbon::parse($departure->startDate)->format('d/m/Y') }} · Đoàn {{ $departure->groupNumber }}</small>
    <h2>{{ $departure->title }}</h2>
    @include('admin.partials.trang-thai-khoi-hanh')
    <div class="departure-warnings">
        @if($departure->confirmed < $departure->minGuests)<span>Chưa đủ khách xác nhận (tối thiểu {{ $departure->minGuests }})</span>@endif
        @if(empty($pickup->guideUsername))<span>Chưa phân công hướng dẫn viên</span>@endif
        @if(empty($pickup->meeting_point))<span>Thiếu điểm tập trung</span>@endif
        @if(empty($pickup->meeting_time))<span>Thiếu giờ tập trung</span>@endif
        @if(empty($pickup->contact_phone))<span>Thiếu số liên hệ</span>@endif
    </div>
    <dl class="departure-grid">
        <div><dt>Hành khách</dt><dd><strong>{{ $departure->confirmed }}</strong> đã xác nhận / {{ $departure->registered }} đăng ký<br>Tối đa {{ $departure->maxGuests }} khách</dd></div>
        <div><dt>Phương tiện</dt><dd>{{ $departure->transportName ?: 'Chưa cập nhật' }}</dd></div>
        <div><dt>Hướng dẫn viên</dt><dd>{{ $pickup->guideFullName ?? $pickup->guideUsername ?? 'Chưa phân công' }}<br>{{ $pickup->contact_phone ?? 'Chưa có số liên hệ' }}</dd></div>
        <div><dt>Điểm tập trung</dt><dd>{{ $pickup->meeting_point ?? 'Chưa cập nhật' }}</dd></div>
        <div><dt>Ngày / giờ tập trung</dt><dd>{{ !empty($pickup->departure_date) ? \Carbon\Carbon::parse($pickup->departure_date)->format('d/m/Y') : 'Chưa cập nhật' }}<br>{{ !empty($pickup->meeting_time) ? substr($pickup->meeting_time, 0, 5).' (giờ Việt Nam)' : 'Chưa có giờ tập trung' }}</dd></div>
        <div><dt>Kết thúc tour</dt><dd>{{ \Carbon\Carbon::parse($departure->endDate)->format('d/m/Y') }}</dd></div>
    </dl>
</article>
</div><footer class="guide-drawer-save"><button type="button" class="btn btn-default" data-close-guide>Đóng</button><a class="btn btn-default" href="{{ route('admin.departures.passengers', ['tourId'=>$departure->tourId, 'group'=>$departure->groupNumber]) }}">Danh sách khách ↗</a><a class="btn btn-primary" href="{{ route('admin.guide-assignment') }}">Đến trang phân công ↗</a></footer>
</dialog>
@endforeach
@include('admin.partials.phan-trang-lich', ['pages' => $departures])
</main></div></div>
@include('admin.blocks.chan-trang')
<script src="{{ asset('admin/assets/js/guide-directory-stitch.js?v=20261110') }}"></script>
