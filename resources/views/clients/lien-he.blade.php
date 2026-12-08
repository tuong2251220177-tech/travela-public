@include('clients.blocks.dau-trang-giao-dien', ['pageClass' => 'contact-page'])
<main id="main" class="shell contact-main">
    <nav class="contact-breadcrumb" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a> / Liên hệ</nav>
    <header class="contact-heading"><div class="contact-heading-copy"><span class="contact-eyebrow">KẾT NỐI CÙNG TRAVELA</span><h1>Chuyến đi của bạn bắt đầu<br>từ một lời chào.</h1><p>Chia sẻ hành trình bạn đang ấp ủ hoặc những điều cần giải đáp.<br>Travela sẵn lòng lắng nghe và cùng bạn chuẩn bị chuyến đi.</p><a class="contact-bookings" href="{{ route('my-tours') }}"><i class="far fa-file-alt" aria-hidden="true"></i> Bạn muốn tra cứu đơn? <strong>Xem tour đã đặt →</strong></a></div><figure class="contact-heading-photo"><img src="{{ asset('admin/assets/images/gallery-tours/692de6de-0a5f-4fd7-970a-b1962bae81e5.svg') }}" alt="Bãi biển Đà Nẵng nhìn về bán đảo Sơn Trà" width="5110" height="3407" fetchpriority="high"><figcaption>Đà Nẵng · Nơi bắt đầu những chuyến đi</figcaption></figure></header>
    <div class="contact-layout">
        <aside class="contact-sidebar">
            <section class="contact-card contact-details" aria-labelledby="contact-details-title"><span class="contact-eyebrow">KẾT NỐI TRỰC TIẾP</span><h2 id="contact-details-title">Thông tin liên hệ</h2><dl>
                <div><i class="fas fa-phone-alt" aria-hidden="true"></i><dt>Hotline hỗ trợ</dt><dd><a href="tel:0900000000">0900 000 000</a></dd></div>
                <div><i class="far fa-envelope" aria-hidden="true"></i><dt>Email</dt><dd><a href="mailto:support@example.com">support@example.com</a></dd></div>
                <div><i class="fas fa-map-marker-alt" aria-hidden="true"></i><dt>Địa chỉ Travela</dt><dd>{{ config('contact.address') }}</dd></div>
                <div><i class="far fa-clock" aria-hidden="true"></i><dt>Giờ làm việc</dt><dd>8:00–17:30, thứ Hai–thứ Bảy.</dd></div>
            </dl></section>
            <section class="contact-map-card" aria-labelledby="contact-map-title"><header><h2 id="contact-map-title">Đường đến Travela</h2><a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ rawurlencode(config('contact.map_coordinates')) }}" target="_blank" rel="noopener noreferrer">Xem đường đi ↗</a></header><iframe title="Bản đồ điểm hướng dẫn đến Travela tại Đà Nẵng" src="https://maps.google.com/maps?q={{ rawurlencode(config('contact.map_coordinates')) }}&amp;z=17&amp;output=embed" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe><p>Ghim Google Maps tại 02 Phan Hành Sơn; địa chỉ liên hệ: 2/56 Phan Hành Sơn. Gọi Travela nếu bạn cần hướng dẫn vào kiệt.</p></section>
            <section class="contact-visit"><i class="far fa-comment-dots" aria-hidden="true"></i><div><h3>Trao đổi trước khi ghé thăm</h3><p>Bạn có thể gọi trong giờ làm việc để trao đổi nhu cầu và hỏi đường đến Travela.</p></div></section>
        </aside>
        <section class="contact-card contact-form-card" aria-labelledby="contact-form-title">
            <span class="contact-eyebrow">LỜI NHẮN CỦA BẠN</span><h2 id="contact-form-title">Gửi yêu cầu tới Travela</h2><p class="contact-required">Các trường có dấu <span>*</span> là bắt buộc.</p>
            @if(session('contact_success'))<div class="contact-feedback success" role="status">{{ session('contact_success') }}</div>@endif
            @if(session('contact_error'))<div class="contact-feedback error" role="alert">{{ session('contact_error') }}</div>@endif
            <form id="contactForm" action="{{ route('create-contact') }}" method="post">
                @csrf
                <div class="contact-fields">
                    <div class="contact-field"><label for="contact-name">Họ và tên <span>*</span></label><input id="contact-name" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name" placeholder="Họ và tên của bạn" required @error('name') aria-invalid="true" aria-describedby="contact-name-error" @enderror>@error('name')<p class="contact-field-error" id="contact-name-error">{{ $message }}</p>@enderror</div>
                    <div class="contact-field"><label for="contact-phone">Số điện thoại <span>*</span></label><input id="contact-phone" type="tel" name="phone_number" value="{{ old('phone_number') }}" maxlength="12" autocomplete="tel" placeholder="Ví dụ: 0900000000" required @error('phone_number') aria-invalid="true" aria-describedby="contact-phone-error" @enderror>@error('phone_number')<p class="contact-field-error" id="contact-phone-error">{{ $message }}</p>@enderror</div>
                    <div class="contact-field wide"><label for="contact-email">Email <span>*</span></label><input id="contact-email" type="email" name="email" value="{{ old('email') }}" maxlength="254" autocomplete="email" placeholder="vidu@email.com" required @error('email') aria-invalid="true" aria-describedby="contact-email-error" @enderror>@error('email')<p class="contact-field-error" id="contact-email-error">{{ $message }}</p>@enderror</div>
                </div>
                <div class="contact-tip"><i class="far fa-lightbulb" aria-hidden="true"></i><div><strong>Bạn cần tư vấn chuyến đi?</strong><p>Hãy ghi điểm đến, thời gian dự kiến và số người trong lời nhắn. Nếu cần hỗ trợ đơn đã đặt, bạn có thể kèm mã đơn.</p></div></div>
                <div class="contact-field"><div class="contact-message-label"><label for="contact-message">Nội dung yêu cầu <span>*</span></label><span id="contact-counter">{{ mb_strlen(old('message', '')) }} / 5000</span></div><textarea id="contact-message" name="message" rows="8" maxlength="5000" placeholder="Chia sẻ mong muốn về chuyến đi hoặc câu hỏi bạn cần giải đáp…" required aria-describedby="contact-counter @error('message') contact-message-error @enderror">{{ old('message') }}</textarea>@error('message')<p class="contact-field-error" id="contact-message-error">{{ $message }}</p>@enderror</div>
                <div class="contact-submit"><p>Vui lòng kiểm tra email và số điện thoại để Travela có thể liên hệ lại với bạn.</p><button type="submit">Gửi lời nhắn <i class="far fa-paper-plane" aria-hidden="true"></i></button></div>
                <p id="contact-send-status" role="status" aria-live="polite"></p>
            </form>
        </section>
    </div>
</main>
<script src="{{ asset('clients/assets/js/contact-layout.js?v=20261108') }}" defer></script>
@include('clients.blocks.cuoi-trang-giao-dien')
