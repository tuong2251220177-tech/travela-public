<section class="card mb-4" id="trip-itinerary" aria-labelledby="trip-itinerary-title">
    <div class="card-header"><h2 id="trip-itinerary-title">Lịch trình chuyến đi</h2><p class="mb-0 text-muted">Nội dung do Travela cập nhật cho tour. Xác nhận với điều phối nếu lịch thực tế thay đổi.</p></div>
    <div class="card-body">
        @forelse(($itinerary ?? collect()) as $stage)
            @php
                $stageText = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', (string) ($stage->description ?? ''));
                $stageText = preg_replace('/<\s*br\s*\/?\s*>|<\/(p|div|li|h[1-6])\s*>/i', "\n", $stageText);
                $stageText = trim(html_entity_decode(strip_tags($stageText), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            @endphp
            <details class="guide-itinerary-stage" @if($loop->first) open @endif>
                <summary>{{ $stage->title ?: 'Nội dung lịch trình' }}</summary>
                <div class="guide-itinerary-text">{{ $stageText !== '' ? $stageText : 'Chưa có nội dung chi tiết. Vui lòng liên hệ điều phối.' }}</div>
            </details>
        @empty
            <p class="mb-0">Tour chưa có lịch trình chi tiết. Vui lòng liên hệ Travela trước khi dẫn đoàn.</p>
        @endforelse
    </div>
</section>
