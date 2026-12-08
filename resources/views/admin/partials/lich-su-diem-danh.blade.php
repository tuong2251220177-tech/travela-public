@if($historyReady)
@php($changes = $history->get($passenger->bookingId.':'.$passenger->passengerNumber, collect()))
<details style="margin-top:12px;min-width:240px"><summary>Lịch sử điểm danh ({{ $changes->count() }} lần)</summary>
@php($labels=['unmarked'=>'Chưa điểm danh','present'=>'Có mặt','absent'=>'Vắng mặt'])
@forelse($changes as $change)<div style="border-bottom:1px solid #e5def5;padding:12px 0"><strong>{{ $labels[$change->before_status] }} → {{ $labels[$change->after_status] }}</strong><p>{{ $change->actor }} (HDV #{{ $change->guide_id }})<br>{{ \Carbon\Carbon::parse($change->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s') }}</p><p style="white-space:pre-wrap;overflow-wrap:anywhere">Ghi chú trước: {{ $change->before_note ?: 'Không có' }}<br>Ghi chú sau: {{ $change->after_note ?: 'Không có' }}<br>Lý do: {{ $change->reason ?: 'Không cung cấp (cập nhật trong ngày)' }}</p></div>
@empty<p>Chưa có lịch sử được ghi nhận. Các lần sửa trước khi bổ sung chức năng không thể khôi phục.</p>@endforelse
</details>
@else<p>Cần cập nhật database để xem lịch sử điểm danh.</p>@endif
