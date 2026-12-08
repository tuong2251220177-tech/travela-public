@php
    $auditRows = \Illuminate\Support\Facades\Schema::hasTable('tbl_booking_audit') ? \Illuminate\Support\Facades\DB::table('tbl_booking_audit')->where('bookingId', $auditBookingId)->orderByDesc('id')->paginate(10, ['*'], 'historyPage')->withQueryString() : null;
    $auditLabels = ['amountPaid'=>'Đã thu', 'totalPrice'=>'Tổng tiền', 'bookingStatus'=>'Trạng thái đơn', 'cancelStatus'=>'Yêu cầu hủy', 'refundStatus'=>'Hoàn tiền', 'status'=>'Đón riêng', 'fee'=>'Phí đón', 'pickupAt'=>'Giờ đón', 'guide_id'=>'Mã hướng dẫn viên', 'departure_date'=>'Ngày tập trung', 'meeting_time'=>'Giờ tập trung', 'tour_status'=>'Trạng thái đoàn'];
    $auditStates = ['p'=>'Chờ thanh toán','b'=>'Chờ đối chiếu','y'=>'Đã xác nhận','f'=>'Hoàn thành','c'=>'Đã hủy','pending'=>'Đang chờ','approved'=>'Đã chấp thuận','rejected'=>'Từ chối','resolved'=>'Đã đối soát','quoted'=>'Đã báo giá','accepted'=>'Đã chấp nhận','unavailable'=>'Không thể phục vụ','assigned'=>'Đã phân công','in_progress'=>'Đang diễn ra','completed'=>'Hoàn thành','cancelled'=>'Đã hủy'];
@endphp
<section id="lich-su-xu-ly" style="background:white;border:1px solid #e5def2;border-radius:14px;padding:20px;margin:16px 0">
<h2 style="font-size:18px">Lịch sử xử lý</h2>
<p>Ghi nhận thay đổi từ khi bật chức năng. Lịch sử chỉ để tra cứu; không tự thực hiện thanh toán hay hoàn tiền.</p>
@if($auditRows && $auditRows->count())
@foreach($auditRows as $entry)
<article style="border-top:1px solid #eee7f5;padding:14px 0">
    <strong>{{ $entry->action }}</strong><br><small>{{ $entry->actor }} · {{ \Carbon\Carbon::parse($entry->created_at)->format('d/m/Y H:i:s') }}</small>
    <ul style="margin:10px 0;padding-left:20px">
    @foreach(json_decode($entry->changes, true) ?? [] as $field=>$change)
    @php
        $displayAuditValue = function ($value) use ($field, $auditStates) {
            if ($value === null || $value === '') return 'Chưa có';
            if (in_array($field, ['amountPaid','totalPrice','fee'])) return number_format((float) $value, 0, ',', '.').'đ';
            if (in_array($field, ['bookingStatus','cancelStatus','refundStatus','status','tour_status'])) return $auditStates[$value] ?? $value;
            return $value;
        };
    @endphp
    <li>{{ $auditLabels[$field] ?? $field }}: {{ $displayAuditValue($change['before']) }} → <strong>{{ $displayAuditValue($change['after']) }}</strong></li>
    @endforeach
    </ul>
</article>
@endforeach
@if($auditRows->hasPages())<nav style="display:flex;justify-content:space-between" aria-label="Phân trang lịch sử"><span>@if($auditRows->previousPageUrl())<a href="{{ $auditRows->previousPageUrl() }}#lich-su-xu-ly">← Mới hơn</a>@endif</span><span>Trang {{ $auditRows->currentPage() }} / {{ $auditRows->lastPage() }}</span><span>@if($auditRows->nextPageUrl())<a href="{{ $auditRows->nextPageUrl() }}#lich-su-xu-ly">Cũ hơn →</a>@endif</span></nav>@endif
@else<p>Chưa có lịch sử xử lý được ghi nhận.</p>@endif
</section>
