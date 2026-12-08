<!DOCTYPE html><html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>Travela — Khám phá Việt Nam theo cách riêng của bạn</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=Open+Sans:ital,wght@0,400;0,600;1,400&family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/fontawesome-5.14.0.min.css') }}"><link rel="stylesheet" href="{{ asset('clients/assets/css/home-stitch.css') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/pastel-photos.css') }}"><link rel="stylesheet" href="{{ asset('clients/assets/css/home-pastel.css?v=20260917-halong') }}">
@include('clients.blocks.kieu-dang-chung')
<link rel="stylesheet" href="{{ asset('clients/assets/css/home-editorial.css?v=20261107-refined') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/home-journey.css?v=20261107') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/home-cinema.css?v=20261108-search-position') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/home-stitch-refined.css?v=20261208-hd') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/terracotta-theme.css?v=20261108') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/travela-text-contrast.css?v=20261108') }}">
@include('shared.brand-assets')
<link rel="stylesheet" href="{{ asset('clients/assets/css/home-introduction.css?v=20261122-refined') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/home-hero-slides.css?v=20261116-hoian-oneline') }}">
</head><body class="pastel-home editorial-home journey-home cinema-home stitch-home">
<a class="skip-link" href="#main">Đến nội dung chính</a>@include('clients.blocks.dieu-huong-giao-dien')
<main id="main">
<section class="pastel-hero pastel-hero-halong travela-slideshow" aria-label="Cảm hứng hành trình" aria-roledescription="trình chiếu">
    <div class="hero-slide is-active" data-hero-slide role="group" aria-roledescription="slide" aria-label="1 trên 2: Minh họa Hạ Long">
    @php
        $heroVideo = collect(['mp4', 'webm'])->map(fn ($extension) => 'clients/assets/videos/travela-hero.' . $extension)->first(fn ($path) => is_file(public_path($path)));
        $heroPlaylist = collect([$heroVideo])->filter()->map(fn ($path) => asset($path))->values();
    @endphp
    @if($heroVideo)
        <video class="hero-video" muted playsinline preload="none" data-playlist='@json($heroPlaylist)' poster="{{ asset('clients/assets/images/hero/halong-gemini.svg') }}" aria-hidden="true" tabindex="-1">
            <source data-src="{{ asset($heroVideo) }}" type="video/{{ pathinfo($heroVideo, PATHINFO_EXTENSION) }}">
        </video>
        <button class="hero-video-toggle" type="button" hidden>Tạm dừng video</button>
    @endif
    <div class="shell hero-layout">
        <div class="hero-copy">
            <span class="pastel-kicker">TRAVELA · KHÁM PHÁ VIỆT NAM THEO CÁCH RIÊNG</span>
            <h1>Những hành trình đáng nhớ</h1>
            <div class="hero-buttons">
                <a class="button" href="{{ route('tours') }}">Khám phá tour</a>
                <a class="hero-secondary" href="#destination">Tìm điểm đến</a>
            </div>
        </div>
    </div>
    </div>
    <div class="hero-slide hero-slide-hoian" data-hero-slide role="group" aria-roledescription="slide" aria-label="2 trên 2: Hội An" aria-hidden="true" inert>
        <img class="hero-slide-image" src="{{ asset('clients/assets/images/hero/hoian-evening.svg') }}" alt="" width="1376" height="768" decoding="async">
        <div class="shell hero-layout"><div class="hero-copy">
            <span class="pastel-kicker">HỘI AN · NƠI THỜI GIAN LẮNG LẠI</span>
            <h2>Chạm vào miền ký ức</h2>
            <div class="hero-buttons"><a class="button" href="{{ route('destination', ['place' => 'hoi-an']) }}">Khám phá Hội An →</a></div>
        </div></div>
    </div>
    <div class="hero-slide-controls" hidden>
        <div class="hero-slide-index"><span class="hero-next-label">TIẾP THEO</span><span data-hero-count aria-live="off" aria-atomic="true">Hội An · Miền ký ức</span>
            <div class="hero-slide-selectors"><button type="button" data-hero-select="0" aria-label="Slide 1: Minh họa Hạ Long" aria-pressed="true"></button><button type="button" data-hero-select="1" aria-label="Slide 2: Hội An" aria-pressed="false"></button></div>
        </div>
        <div class="hero-slide-arrows"><button class="hero-rotation" type="button" data-hero-rotation>Dừng tự chuyển</button><button type="button" data-hero-previous aria-label="Slide trước">←</button><button type="button" data-hero-next aria-label="Slide tiếp theo">→</button></div>
    </div>
</section>
<section class="shell search-section" aria-label="Tìm kiếm tour"><form class="search-dock" action="{{ route('search') }}" method="get" id="home-search">
<input type="hidden" name="source" value="home">
<div class="search-field"><span class="field-icon"><i class="fas fa-map-marker-alt" aria-hidden="true"></i></span><div><label for="destination">ĐIỂM ĐẾN</label><select id="destination" name="destination">
<option value="">Tất cả điểm đến</option>
@foreach($homeDestinations as $destination)<option value="{{ $destination }}">{{ $destination }}</option>@endforeach
</select></div></div>
<div class="search-field"><span class="field-icon"><i class="far fa-calendar-alt" aria-hidden="true"></i></span><div><label for="departure-from">KHỞI HÀNH TỪ</label><input id="departure-from" type="date"><input type="hidden" name="start_date" id="start-date-value"></div></div>
<div class="search-field"><span class="field-icon"><i class="far fa-calendar-check" aria-hidden="true"></i></span><div><label for="departure-to">ĐẾN NGÀY</label><input id="departure-to" type="date"><input type="hidden" name="end_date" id="end-date-value"></div></div><button class="button" type="submit" aria-label="Tìm kiếm tour" title="Tìm kiếm tour"><i class="fas fa-search" aria-hidden="true"></i></button></form>
@if($errors->any())<p class="empty-state" role="alert">{{ $errors->first() }}</p>@endif
</section>
@include('clients.partials.home-introduction')
<section class="shell section" id="journeys"><div class="section-heading"><div><span class="eyebrow">HÀNH TRÌNH ĐƯỢC YÊU THÍCH</span><h2>Tour Nổi Bật</h2><p>Những chuyến đi được tuyển chọn, mang vẻ đẹp nguyên bản và những dấu ấn văn hóa Việt Nam đến gần hơn với bạn.</p></div><div class="region-tabs" aria-label="Lọc tour theo khu vực">@foreach(['all'=>'Tất cả','b'=>'Miền Bắc','t'=>'Miền Trung','n'=>'Miền Nam'] as $region=>$label)<button type="button" data-region="{{ $region }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>@endforeach</div></div>
<div class="tour-grid pastel-tour-grid">@foreach($tours as $tour)<div class="pastel-tour-item" data-domain="{{ $tour->domain ?? '' }}">@include('clients.partials.the-tour-stitch')</div>@endforeach</div>
<p id="region-empty" class="empty-state" @if(count($tours)) hidden @endif>Chưa có tour trong khu vực này. Hãy liên hệ Travela để được tư vấn.</p><div class="section-more"><a class="pastel-link" href="{{ route('tours') }}">Xem tất cả tour →</a></div></section>
<section class="pastel-destinations" id="destinations"><div class="shell section">
<div class="section-heading"><div><span class="eyebrow">ĐIỂM ĐẾN ĐẶC SẮC</span><h2>Đất nước qua ba miền di sản</h2><p>Mỗi miền đất là một câu chuyện. Khám phá những cảnh sắc và nét văn hóa làm nên Việt Nam.</p></div></div>
<div class="editorial-destinations">
@foreach([
['b', 'Miền Bắc', 'Vùng cao & di sản', 'Núi non trong mây, những miền ruộng bậc thang và kỳ quan giữa vịnh biển.', 'sapa', '01'],
['t', 'Miền Trung', 'Cố đô & biển xanh', 'Phố cổ, những dấu xưa và cung đường ven biển đầy nắng.', 'hoian', '02'],
['n', 'Miền Nam', 'Sông nước & biển đảo', 'Từ nhịp sống sông nước đến những ngày bình yên bên biển đảo.', 'phuquoc', '03']
] as [$domain, $name, $heading, $description, $photo, $number])
<a class="editorial-destination destination-{{ $photo }}" href="{{ route('tours', ['domain' => $domain]) }}">
<div><span class="destination-label">{{ $number }} / {{ $heading }}</span><h3>{{ $name }}</h3><p>{{ $description }}</p><span class="destination-action">Khám phá {{ $name }} <span aria-hidden="true">↗</span></span></div>
</a>
@endforeach
</div></div></section>

<section class="pastel-why"><div class="shell section"><div class="center-heading"><span class="eyebrow">GIÁ TRỊ KHÁC BIỆT</span><h2>Vì Sao Chọn Travela</h2><p>Đồng hành cùng bạn để mỗi chuyến đi đều trở thành một trải nghiệm đáng nhớ.</p></div><div class="why-grid">
@foreach([['globe-asia','Tour Đa Dạng & Bản Địa','Khám phá văn hóa và cảnh sắc Việt Nam qua những hành trình mang đậm dấu ấn địa phương.'],['coins','Minh Bạch Chi Phí','Xem giá tour, các dịch vụ đi kèm và chi phí trước khi quyết định đặt hành trình.'],['shield-alt','Đặt Tour Tiện Lợi','Tìm lịch trình, chọn ngày khởi hành và gửi thông tin đặt tour trực tuyến dễ dàng.'],['headset','Hỗ Trợ Tận Tâm','Được tư vấn lịch trình và giải đáp thắc mắc để an tâm chuẩn bị cho chuyến đi.']] as [$icon,$name,$description])<article class="why-card"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i><h3>{{ $name }}</h3><p>{{ $description }}</p></article>@endforeach</div></div></section>

@php
    $illustrativeReviews = !isset($homeReviews) || $homeReviews->isEmpty();
    $displayReviews = $illustrativeReviews ? collect([
        (object) ['rating' => 5, 'comment' => 'Một chuyến đi giữa non nước Hạ Long, cùng gia đình tận hưởng những khoảnh khắc thư thái và khám phá vẻ đẹp của vịnh.', 'fullName' => 'Chị Minh Anh', 'title' => 'Hành trình Hạ Long', 'tourId' => null],
        (object) ['rating' => 5, 'comment' => 'Những cung đường miền núi, sắc hoa và bản làng bình yên tạo nên một hành trình đầy cảm hứng để lưu giữ trong ký ức.', 'fullName' => 'Anh Quốc Bảo', 'title' => 'Khám phá miền Bắc', 'tourId' => null],
        (object) ['rating' => 5, 'comment' => 'Một lịch trình để cả gia đình cùng trải nghiệm phố cổ, thưởng thức món ngon địa phương và dành thời gian bên nhau.', 'fullName' => 'Gia đình anh Tuấn Dũng', 'title' => 'Di sản miền Trung', 'tourId' => null],
    ]) : $homeReviews;
@endphp
<section class="pastel-inspiration" aria-labelledby="home-reviews-title"><div class="shell section"><div class="center-heading"><span class="eyebrow">CẢM NHẬN KHÁCH HÀNG</span><h2 id="home-reviews-title">Ký ức đọng lại</h2><p>{{ $illustrativeReviews ? 'Nội dung minh họa giao diện — chưa phải đánh giá thực tế của khách hàng.' : 'Những chia sẻ chân thực từ khách hàng sau mỗi hành trình.' }}</p></div><div class="region-grid">
@foreach($displayReviews as $review)
<article class="pastel-review">
    <div class="review-stars" aria-label="{{ $review->rating }} trên 5 sao{{ $illustrativeReviews ? ' (minh họa)' : '' }}">{{ str_repeat('★', max(0,min(5,(int)$review->rating))) }}</div>
    <p>“{{ \Illuminate\Support\Str::limit($review->comment,230) }}”</p>
    <div class="review-author">
        <span class="review-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($review->fullName, 0, 1)) }}</span>
        <div><strong>{{ $review->fullName }}</strong>
        @if($review->tourId)<a href="{{ route('tour-detail',['id'=>$review->tourId]) }}#tour-reviews">{{ $review->title }}</a>@else<small>{{ $review->title }} · Minh họa</small>@endif
        </div>
    </div>
</article>
@endforeach
</div></div></section>
<section class="shell cta-section"><div class="pastel-cta"><div><span class="eyebrow">THIẾT KẾ THEO YÊU CẦU</span><h2>Bạn cần một lịch trình riêng<br>cho gia đình hoặc đoàn thể?</h2><p>Chia sẻ mong muốn của bạn. Travela sẽ tư vấn hành trình phù hợp để cả đoàn cùng tận hưởng.</p></div><div class="stitch-cta-actions"><a class="button button-white" href="{{ route('contact') }}">Liên hệ tư vấn <span aria-hidden="true">↗</span></a><a class="stitch-hotline" href="tel:0900000000"><i class="fas fa-phone-alt" aria-hidden="true"></i> 0900 000 000</a></div></div></section>

</main>@include('clients.blocks.chan-trang-chung')
<script src="{{ asset('clients/assets/js/jquery-3.6.0.min.js') }}"></script>@include('clients.blocks.cau-hinh-tro-ly')<script src="{{ asset('clients/assets/js/home-stitch.js?v=20260917-pastel') }}"></script>
<script src="{{ asset('clients/assets/js/home-hero-slides.js?v=20261116-hoian') }}"></script>
<script src="{{ asset('clients/assets/js/home-cinema.js?v=20261116-slides') }}"></script>
</body></html>
