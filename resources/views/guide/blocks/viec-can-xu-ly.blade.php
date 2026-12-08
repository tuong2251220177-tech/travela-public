@php
    $actionItems = collect();
    foreach ($tours as $assignedTour) {
        $active = in_array($assignedTour->tour_status, ['assigned', 'in_progress'], true);
        $reasons = [];
        if ($active && (empty($assignedTour->departure_date) || trim((string) ($assignedTour->meeting_point ?? '')) === '' || empty($assignedTour->meeting_time))) {
            $reasons[] = 'Thiếu ngày đi, điểm hoặc giờ tập trung. Liên hệ điều phối để xác nhận.';
        }
        if ($assignedTour->tour_status === 'assigned' && !empty($assignedTour->departure_date) && \Carbon\Carbon::parse($assignedTour->departure_date)->startOfDay()->lt(today())) {
            $reasons[] = 'Đã qua ngày khởi hành nhưng chưa bắt đầu. Kiểm tra lại lịch với điều phối.';
        }
        if ($assignedTour->tour_status === 'completed' && trim((string) ($assignedTour->summary_report ?? '')) === '') {
            $reasons[] = 'Chưa có báo cáo tổng kết sau chuyến đi.';
        }
        if ($reasons) {
            $actionItems->push(['tour' => $assignedTour, 'reasons' => $reasons]);
        }
    }
@endphp
<section class="card action-panel" id="guide-actions" aria-labelledby="guide-actions-title">
    <div class="card-header"><h2 id="guide-actions-title">Việc cần xử lý <small>{{ $actionItems->count() }} chuyến</small></h2><p class="mb-0 text-muted">Nhắc việc dựa trên thông tin phân công và báo cáo hiện có, không phụ thuộc bộ lọc lịch.</p></div>
    <div class="card-body">
        @forelse($actionItems as $actionItem)
            <article class="guide-action">
                <div><h3>{{ $actionItem['tour']->title }} · Đoàn {{ $actionItem['tour']->groupNumber }}</h3><ul>@foreach($actionItem['reasons'] as $reason)<li>{{ $reason }}</li>@endforeach</ul></div>
                <a class="btn btn-primary" href="{{ route('guide.tour-detail', ['tourId' => $actionItem['tour']->tour_id ?? $actionItem['tour']->tourId, 'groupNumber' => $actionItem['tour']->groupNumber]) }}#trip-status">Kiểm tra chuyến đi →</a>
            </article>
        @empty
            <p class="mb-0">Không có chuyến nào cần bổ sung thông tin theo các kiểm tra hiện tại.</p>
        @endforelse
    </div>
</section>
