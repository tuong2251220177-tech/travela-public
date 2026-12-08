@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/guide-directory-stitch.css?v=20261110-close') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/passenger-stitch.css?v=20261110') }}">
<div class="container body"><div class="main_container">
@include('admin.blocks.thanh-ben')
<main class="right_col passenger-page" role="main">
@include('admin.blocks.tieu-de-khu-vuc')
<nav class="passenger-breadcrumb" aria-label="Đường dẫn"><a href="{{ route('admin.departures', ['date'=>\Carbon\Carbon::parse($tour->startDate)->toDateString()]) }}">← Lịch khởi hành</a><span>/ Danh sách khách</span></nav>
<section class="passenger-tour"><span class="passenger-eyebrow">THÔNG TIN ĐOÀN</span><h2>{{ $tour->title }}</h2><div class="passenger-tour-meta"><span>Đoàn {{ $group }} · Mã tour #{{ $tour->tourId }}</span><span>Khởi hành: {{ \Carbon\Carbon::parse($tour->startDate)->format('d/m/Y') }}</span><span>Kết thúc: {{ \Carbon\Carbon::parse($tour->endDate)->format('d/m/Y') }}</span></div><p>Gồm khách đã đăng ký và đã xác nhận; không bao gồm đơn đã hủy.</p></section>
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<section class="passenger-attendance"><h2>Theo dõi điểm danh</h2>
@include('shared.chon-ngay-diem-danh')
@if($dailyReady)
@php
    $pageCounts = ['present'=>0, 'absent'=>0, 'unmarked'=>0, 'ineligible'=>0];
    foreach ($passengers as $person) {
        if (!in_array($person->bookingStatus, ['y', 'f'])) {
            $pageCounts['ineligible']++;
            continue;
        }
        $personMark = $attendance->get($person->bookingId.':'.$person->passengerNumber);
        $personStatus = in_array($personMark->status ?? '', ['present', 'absent']) ? $personMark->status : 'unmarked';
        $pageCounts[$personStatus]++;
    }
@endphp
<div class="passenger-stats">@foreach(['present'=>'Có mặt', 'absent'=>'Vắng mặt', 'unmarked'=>'Chưa điểm danh', 'ineligible'=>'Chưa đủ điều kiện'] as $state=>$label)<div><span>{{ $label }}</span><strong>{{ $pageCounts[$state] }}</strong></div>@endforeach</div>
<p class="passenger-scope">Thống kê {{ $passengers->count() }} hành khách trên trang đang xem, ngày {{ \Carbon\Carbon::parse($attendanceDate)->format('d/m/Y') }}. Chỉ đơn đã xác nhận hoặc hoàn thành đủ điều kiện điểm danh.</p>
@endif
</section>
<section class="passenger-list"><header><h2>Danh sách hành khách</h2><span>{{ $passengers->total() }} hành khách</span></header>
<div class="passenger-table-wrap"><table class="table passenger-table"><thead><tr><th>STT</th><th>Hành khách</th><th>Điện thoại</th><th>Quốc tịch / ngôn ngữ</th><th>Đơn / trạng thái</th><th>Điểm danh ngày {{ \Carbon\Carbon::parse($attendanceDate)->format('d/m/Y') }}</th><th>Thao tác</th></tr></thead><tbody>
@forelse($passengers as $passenger)
<tr><td data-label="STT">{{ $passengers->firstItem() + $loop->index }}</td><td data-label="Hành khách"><strong>{{ $passenger->fullName }}</strong><small>{{ $passenger->passengerType === 'adult' ? 'Người lớn' : 'Trẻ em' }}</small></td><td data-label="Điện thoại" class="passenger-phone">{{ $passenger->phoneNumber ?: 'Chưa khai báo' }}</td><td data-label="Quốc tịch / ngôn ngữ">{{ ($passenger->nationality ?? '') ?: 'Chưa khai báo quốc tịch' }}<small>{{ ($passenger->preferredLanguage ?? '') ?: 'Chưa khai báo ngôn ngữ' }}</small></td><td data-label="Đơn / trạng thái"><a href="{{ route('admin.booking-detail', ['id'=>$passenger->bookingId]) }}">#{{ $passenger->bookingId }}</a><small>{{ ['p'=>'Chờ thanh toán','b'=>'Chờ xác nhận','y'=>'Đã xác nhận','f'=>'Hoàn thành'][$passenger->bookingStatus] ?? 'Đang xử lý' }}</small></td><td data-label="Điểm danh">@include('admin.partials.trang-thai-hanh-khach')</td><td data-label="Thao tác"><button type="button" class="btn btn-primary" data-open-guide="passenger-{{ $passenger->bookingId }}-{{ $passenger->passengerNumber }}">Xem chi tiết</button></td></tr>
@empty<tr><td colspan="7">Chưa có danh sách hành khách.</td></tr>@endforelse
</tbody></table></div>
@include('admin.partials.phan-trang-lich', ['pages'=>$passengers])
</section>
@foreach($passengers as $passenger)
@include('admin.partials.chi-tiet-hanh-khach')
@endforeach
</main></div></div>
@include('admin.blocks.chan-trang')
<script src="{{ asset('admin/assets/js/guide-directory-stitch.js?v=20261110') }}"></script>
