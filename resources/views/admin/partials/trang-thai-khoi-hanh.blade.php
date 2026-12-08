<span class="departure-badge is-{{ $departure->tripStatus ?? 'unassigned' }}">{{ ['assigned'=>'Chưa bắt đầu','in_progress'=>'Đang diễn ra','completed'=>'Đã hoàn thành','cancelled'=>'Đã hủy'][$departure->tripStatus ?? ''] ?? 'Chưa có trạng thái chuyến đi' }}</span>
@if($departure->overdue)<small class="departure-overdue">Quá ngày khởi hành, chưa ghi nhận bắt đầu. Cần kiểm tra lịch.</small>@endif
