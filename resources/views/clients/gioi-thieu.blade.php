@include('clients.blocks.dau-trang-giao-dien', ['pageClass' => 'about-page'])
<main id="main" class="shell about-main">
    <nav class="about-breadcrumb" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a> / Về Travela</nav>
    <header class="about-heading"><div><span class="about-eyebrow">TÂM HỒN & HÀNH TRÌNH</span><h1>Đi cùng bạn,<br>hiểu từng hành trình.</h1></div><p>Một chuyến đi không chỉ là những nơi ta đến, mà còn là những điều ta cảm nhận. Cùng Travela khám phá vẻ đẹp Việt Nam qua thiên nhiên, văn hóa và những cuộc gặp gỡ trên đường.</p></header>
    <figure class="about-hero"><img src="{{ asset('admin/assets/images/gallery-tours/21b9ee68-7c16-4e6f-a50b-0c55734cf0b2.svg') }}" alt="Toàn cảnh thành phố và vịnh Hạ Long"><figcaption><span>HẠ LONG · QUẢNG NINH</span><span>Mở lòng với những miền đất mới.</span></figcaption></figure>
    <section class="about-story" aria-labelledby="about-story-title">
        <div class="about-story-photos"><img src="{{ asset('admin/assets/images/gallery-tours/692de6de-0a5f-4fd7-970a-b1962bae81e5.svg') }}" alt="Du khách dạo chơi bên bờ biển Đà Nẵng" loading="lazy"><img src="{{ asset('admin/assets/images/gallery-tours/8950639e-aa21-4a9e-b0a7-7c9fd4446533.svg') }}" alt="Ánh bình minh trên đỉnh Fansipan" loading="lazy"></div>
        <div class="about-story-copy"><span class="about-eyebrow">CÂU CHUYỆN CỦA CHÚNG TÔI</span><h2>Nơi tình yêu đất nước<br>trở thành những chuyến đi.</h2><p>Travela hướng đến những hành trình kết nối bạn với thiên nhiên, văn hóa và nhịp sống địa phương. Đó có thể là một buổi dạo phố, một cung đường miền núi hay khoảng lặng bên biển.</p><p>Từ tìm điểm đến, đọc lịch trình đến theo dõi đơn đặt tour, chúng tôi mong muốn giúp bạn chuẩn bị chuyến đi rõ ràng, thuận tiện và phù hợp với nhu cầu của mình.</p><div class="about-story-note">Đi để hiểu thêm một miền đất.<br>Trở về với những kỷ niệm của riêng bạn.</div></div>
    </section>
    <section class="about-values" aria-labelledby="about-values-title"><header class="about-section-heading"><span class="about-eyebrow">NHỮNG ĐIỀU CHÚNG TÔI TRÂN TRỌNG</span><h2 id="about-values-title">Giá trị hướng đến</h2><p>Những nguyên tắc định hướng cách Travela đồng hành cùng bạn.</p></header><div class="about-values-grid">
        <article><i class="far fa-file-alt" aria-hidden="true"></i><h3>Thông tin rõ ràng</h3><p>Giúp bạn tìm hiểu lịch trình, chi phí và các điều kiện trước khi quyết định đặt tour.</p></article>
        <article><i class="fas fa-route" aria-hidden="true"></i><h3>Hành trình phù hợp</h3><p>Lắng nghe mong muốn để tư vấn chuyến đi phù hợp với thời gian, sở thích và ngân sách.</p></article>
        <article><i class="far fa-heart" aria-hidden="true"></i><h3>Tôn trọng văn hóa</h3><p>Khuyến khích tìm hiểu phong tục, gìn giữ cảnh quan và ứng xử có trách nhiệm tại điểm đến.</p></article>
        <article><i class="fas fa-headset" aria-hidden="true"></i><h3>Hỗ trợ khách hàng</h3><p>Kết nối để giải đáp thông tin đặt tour và những điều cần chuẩn bị cho chuyến đi.</p></article>
    </div></section>
    <section class="about-process" aria-labelledby="about-process-title"><header><div><span class="about-eyebrow">CÙNG BẠN TRÊN TỪNG BƯỚC</span><h2 id="about-process-title">Cách Travela đồng hành</h2></div><p>Từ ý tưởng ban đầu đến khi lên đường, mỗi bước chuẩn bị giúp bạn chủ động hơn với hành trình.</p></header><ol>
        <li><span>01</span><h3>Tìm hiểu mong muốn</h3><p>Chia sẻ điểm đến, thời gian và trải nghiệm bạn đang tìm kiếm.</p></li>
        <li><span>02</span><h3>Tư vấn hành trình</h3><p>Xem lịch trình, chi phí và trao đổi những yêu cầu cần làm rõ.</p></li>
        <li><span>03</span><h3>Chuẩn bị chuyến đi</h3><p>Hoàn thiện thông tin hành khách, theo dõi thanh toán và hướng dẫn tập trung.</p></li>
        <li><span>04</span><h3>Hỗ trợ trong hành trình</h3><p>Liên hệ Travela hoặc người phụ trách được cung cấp khi cần hỗ trợ.</p></li>
    </ol></section>
    <section class="about-moments" aria-labelledby="about-moments-title"><header><span class="about-eyebrow">CẢM HỨNG TỪ NHỮNG MIỀN ĐẤT</span><h2 id="about-moments-title">Vẻ đẹp trên từng nhịp hành trình</h2></header><div class="about-moments-grid">
        <a href="{{ route('destination', ['place' => 'sa-pa']) }}#destination-tours"><img src="{{ asset('clients/assets/images/editorial/sapa.svg') }}" alt="Ruộng bậc thang giữa núi rừng" loading="lazy"><span><small>MIỀN NÚI</small>Những cung đường xanh ↗</span></a>
        <a href="{{ route('destination', ['place' => 'hoi-an']) }}#destination-tours"><img src="{{ asset('admin/assets/images/gallery-tours/72afcfd7-3af8-4d20-a484-2217942e495a.svg') }}" alt="Nhịp sống bên sông ở Hội An" loading="lazy"><span><small>HỘI AN</small>Chậm lại bên phố cổ ↗</span></a>
        <a href="{{ route('destination', ['place' => 'phu-quoc']) }}#destination-tours"><img src="{{ asset('admin/assets/images/gallery-tours/a20a9846-5829-43e8-8244-1855587ba29a.svg') }}" alt="Cáp treo trên biển Phú Quốc" loading="lazy"><span><small>PHÚ QUỐC</small>Hẹn cùng biển xanh ↗</span></a>
    </div></section>
    <section class="about-cta"><span class="about-eyebrow">ĐỒNG HÀNH CÙNG BẠN</span><h2>Bắt đầu hành trình của riêng bạn<br>cùng Travela.</h2><p>Chọn một miền đất bạn muốn khám phá, phần chuẩn bị hãy cùng chúng tôi trao đổi.</p><div><a class="about-button" href="{{ route('tours') }}">Khám phá tour ↗</a><a class="about-button secondary" href="{{ route('contact') }}">Liên hệ Travela</a></div></section>
</main>
@include('clients.blocks.cuoi-trang-giao-dien')
