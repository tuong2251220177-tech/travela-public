@php($attendanceMark = $attendance->get($passenger->bookingId.':'.$passenger->passengerNumber))
@if(!in_array($passenger->bookingStatus, ['y','f']))
<span class="passenger-state is-ineligible">Chưa đủ điều kiện điểm danh</span>
@elseif(!$dailyReady)
<span class="passenger-state is-ineligible">Chưa có dữ liệu điểm danh theo ngày</span>
@else
<span class="passenger-state is-{{ $attendanceMark->status ?? 'unmarked' }}">{{ ['present'=>'Có mặt','absent'=>'Vắng mặt','unmarked'=>'Chưa điểm danh'][$attendanceMark->status ?? 'unmarked'] ?? 'Chưa điểm danh' }}</span>
@endif
