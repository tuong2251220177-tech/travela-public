@include('clients.blocks.dau-trang')
<section class="catalog-intro">
    <div class="shell">
        <nav class="catalog-breadcrumb" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a><span aria-hidden="true">/</span><span aria-current="page">Khám phá tour</span></nav>
        <span class="eyebrow">HÀNH TRÌNH TRẢI NGHIỆM</span>
        <h1>Chuyến đi mới.<br><em>Dấu ấn riêng của bạn.</em></h1>
        <p>Khám phá những hành trình đáng nhớ qua ba miền Việt Nam.<br>Chọn điểm đến, phần còn lại để Travela đồng hành.</p>
        <form class="catalog-search" action="{{ route('search') }}" method="get">
            <label><i class="fas fa-map-marker-alt" aria-hidden="true"></i><span>ĐIỂM ĐẾN<select name="destination" required><option value="">Bạn muốn đi đâu?</option>@foreach(['dn'=>'Đà Nẵng','hl'=>'Hạ Long','pq'=>'Phú Quốc','dl'=>'Đà Lạt','hn'=>'Hà Nội','hcm'=>'TP. Hồ Chí Minh','nb'=>'Ninh Bình','cd'=>'Côn Đảo','kh'=>'Khánh Hòa','ct'=>'Cần Thơ','vt'=>'Vũng Tàu','qn'=>'Quảng Ninh','la'=>'Lào Cai','bd'=>'Bình Định','qt'=>'Quảng Trị'] as $code=>$name)<option value="{{ $code }}">{{ $name }}</option>@endforeach</select></span></label>
            <label><i class="far fa-calendar-alt" aria-hidden="true"></i><span>KHỞI HÀNH TỪ<input type="date" id="catalog-from"><input type="hidden" name="start_date"></span></label>
            <label><i class="far fa-calendar-check" aria-hidden="true"></i><span>ĐẾN NGÀY<input type="date" id="catalog-to"><input type="hidden" name="end_date"></span></label>
            <button type="submit" aria-label="Tìm kiếm tour"><i class="fas fa-search" aria-hidden="true"></i></button>
        </form>
        <div class="catalog-intro-links">
            @foreach(['' => 'Tất cả hành trình', 'b' => 'Miền Bắc', 't' => 'Miền Trung', 'n' => 'Miền Nam'] as $region => $label)
                <a href="{{ route('tours', $region ? ['domain' => $region] : []) }}" @if(request('domain', '') === $region) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </div>
</section>
<section class="catalog-content shell" aria-label="Danh sách tour">
    <aside class="catalog-sidebar" aria-label="Bộ lọc tour">
        <details class="catalog-filter-panel" open>
            <summary><span><i class="fas fa-sliders-h" aria-hidden="true"></i> Bộ lọc hành trình</span><span aria-hidden="true">⌄</span></summary>
            <div class="catalog-filter-body">
                <a class="catalog-reset" href="{{ route('tours') }}">Đặt lại bộ lọc ↗</a>
                <div class="widget widget-filter">
                    <h2 class="widget-title">Ngân sách mỗi người</h2>
                    <div class="price-filter-wrap"><div class="price-slider-range"></div><label class="price" for="price">Khoảng giá<input type="text" id="price" readonly></label></div>
                </div>
                <fieldset class="widget"><legend class="widget-title">Miền đất muốn đến</legend>
                    <ul class="radio-filter">
                    @foreach(['b' => ['Miền Bắc', 'mien_bac'], 't' => ['Miền Trung', 'mien_trung'], 'n' => ['Miền Nam', 'mien_nam']] as $region => [$label, $countKey])
                        <li><input type="radio" name="domain" id="region-{{ $region }}" value="{{ $region }}" @checked(request('domain') === $region)><label for="region-{{ $region }}">{{ $label }}<span>{{ $domainsCount[$countKey] ?? 0 }}</span></label></li>
                    @endforeach
                    </ul>
                </fieldset>
                <fieldset class="widget"><legend class="widget-title">Thời gian chuyến đi</legend>
                    <ul class="radio-filter">
                    @foreach(['3n2d' => '3 ngày 2 đêm', '4n3d' => '4 ngày 3 đêm', '5n4d' => '5 ngày 4 đêm'] as $duration => $label)
                        <li><input type="radio" name="duration" id="duration-{{ $duration }}" value="{{ $duration }}"><label for="duration-{{ $duration }}">{{ $label }}</label></li>
                    @endforeach
                    </ul>
                </fieldset>
                <fieldset class="widget"><legend class="widget-title">Đánh giá khách hàng</legend>
                    <ul class="radio-filter">
                    @foreach([5, 4, 3, 2, 1] as $rating)
                        <li><input type="radio" name="filter_star" id="rating-{{ $rating }}" value="{{ $rating }}"><label for="rating-{{ $rating }}"><span class="catalog-stars" aria-hidden="true">{{ str_repeat('★', $rating) }}</span>{{ $rating }} sao</label></li>
                    @endforeach
                    </ul>
                </fieldset>
            </div>
        </details>
        <div class="catalog-help"><span class="eyebrow">ĐỒNG HÀNH CÙNG BẠN</span><h2>Chưa biết chọn<br>hành trình nào?</h2><p>Chia sẻ mong muốn để Travela tư vấn chuyến đi phù hợp.</p><a href="{{ route('contact') }}">Nhận tư vấn <span aria-hidden="true">↗</span></a></div>
    </aside>
    <div class="catalog-results">
        <div class="catalog-toolbar">
            <div><span class="eyebrow">KHÁM PHÁ VIỆT NAM</span><h2 id="catalog-result-count" aria-live="polite">Tìm thấy {{ $tours->total() }} hành trình</h2><div id="catalog-active-filters" aria-label="Bộ lọc đang áp dụng"></div></div>
            <div class="catalog-sort"><label for="sorting_tours">Sắp xếp theo</label><select id="sorting_tours">
                <option value="default">Gợi ý cho bạn</option><option value="new">Mới nhất</option><option value="old">Cũ nhất</option><option value="hight-to-low">Giá: cao đến thấp</option><option value="low-to-high">Giá: thấp đến cao</option>
            </select></div>
        </div>
        <div class="tour-grid-wrap"><div class="loader" role="status" aria-label="Đang tải tour"></div><div class="row" id="tours-container" aria-live="polite">@include('clients.partials.loc-tour')</div></div>
    </div>
</section>
<section class="shell catalog-consult-wrap"><div class="catalog-consult"><div><h2>Chưa tìm thấy hành trình phù hợp?</h2><p>Chia sẻ sở thích để Travela tư vấn chuyến đi dành riêng cho bạn và gia đình.</p></div><a href="{{ route('contact') }}">Liên hệ tư vấn <span aria-hidden="true">↗</span></a></div></section>
<script src="{{ asset('clients/assets/js/catalog-search.js?v=20261108-filters') }}"></script>
<script>var filterToursUrl = @json(route('filter-tours'));</script>
@include('clients.blocks.chan-trang')
