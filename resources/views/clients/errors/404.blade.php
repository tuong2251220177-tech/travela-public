@include('clients.blocks.dau-trang-giao-dien', ['pageClass' => 'not-found-page', 'title' => '404 — Không tìm thấy trang'])
<main id="main" class="shell not-found-main">
    <section class="not-found-hero" aria-labelledby="not-found-title">
        <span class="not-found-eyebrow">HÀNH TRÌNH TẠM GIÁN ĐOẠN</span>
        <div class="not-found-code" aria-label="Lỗi 404"><span aria-hidden="true">4</span><svg viewBox="0 0 160 160" aria-hidden="true" focusable="false"><rect x="1" y="1" width="158" height="158" rx="18" fill="#fff"/><circle cx="80" cy="80" r="55" fill="#faf8f5" stroke="#d9b99f" stroke-dasharray="3 4"/><circle cx="80" cy="80" r="39" fill="none" stroke="#dfcfc2"/><path d="M80 24V136M24 80H136" stroke="#b8a58d"/><path d="M80 35 91 80 80 125 69 80Z" fill="#a7472a"/><path d="M35 80 80 69 125 80 80 91Z" fill="#b8a58d"/><circle cx="80" cy="80" r="7" fill="#fff"/><circle cx="80" cy="80" r="3" fill="#a7472a"/></svg><span aria-hidden="true">4</span></div>
        <h1 id="not-found-title">Có vẻ bạn đã lạc đường</h1>
        <p>Trang bạn đang tìm không tồn tại hoặc đã được chuyển sang địa chỉ khác.<br>Hãy trở về trang chủ hoặc khám phá một hành trình mới cùng Travela.</p>
        <div class="not-found-actions"><a class="not-found-primary" href="{{ route('home') }}">Về trang chủ</a><a class="not-found-secondary" href="{{ route('tours') }}">Khám phá tour ↗</a></div>
        <p class="not-found-support"><span>Cần trợ giúp?</span><a href="{{ route('help') }}">Trung tâm hỗ trợ</a><span>hoặc</span><a href="{{ route('contact') }}">Liên hệ Travela</a></p>
    </section>
    <section class="not-found-destinations" aria-labelledby="suggestions-title">
        <h2 id="suggestions-title">Một vài điểm đến để bắt đầu lại</h2>
        <div class="not-found-grid">
            @foreach(['hoi-an', 'sa-pa', 'phu-quoc'] as $place)
                @php($destination = config('destinations.'.$place))
                <a class="not-found-card" href="{{ route('destination', ['place' => $place]) }}#destination-tours">
                    <img src="{{ asset($destination['image']) }}" alt="{{ $destination['name'] }}" loading="lazy" decoding="async">
                    <div><span class="not-found-eyebrow">{{ $destination['subtitle'] }}</span><h3>{{ $destination['name'] }}</h3><span class="not-found-link">Khám phá hành trình →</span></div>
                </a>
            @endforeach
        </div>
    </section>
</main>
@include('clients.blocks.cuoi-trang-giao-dien')
