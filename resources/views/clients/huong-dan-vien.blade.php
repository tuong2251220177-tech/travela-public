@include('clients.blocks.dau-trang-giao-dien', ['pageClass' => 'guides-page'])
<main id="main" class="shell guides-main">
    <nav class="guides-breadcrumb" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a> / Đội ngũ hướng dẫn viên</nav>
    <header class="guides-heading"><span class="guides-eyebrow">NGƯỜI ĐỒNG HÀNH CÙNG BẠN</span><h1>Đội ngũ hướng dẫn viên</h1><p>Tìm hiểu những người đồng hành cùng Travela qua thông tin giới thiệu, ngôn ngữ và chuyên môn được cập nhật trong hồ sơ.</p></header>
    <p class="guides-count">{{ $guides->count() }} hướng dẫn viên</p>
    <div class="guides-grid">
        @forelse($guides as $guide)
            <article class="guide-card">
                @if($guide->avatar)<img class="guide-photo" src="{{ asset($guide->avatar) }}" alt="{{ $guide->display_name }}" loading="lazy" decoding="async">@else<div class="guide-photo guide-placeholder" role="img" aria-label="Chưa cập nhật ảnh đại diện"><i class="far fa-user" aria-hidden="true"></i><span>Chưa cập nhật ảnh</span></div>@endif
                <div class="guide-card-body"><span class="guides-eyebrow">HƯỚNG DẪN VIÊN TRAVELA</span><h2>{{ $guide->display_name }}</h2>
                    @if(!empty($guide->specialties))<p class="guide-specialty">{{ Str::limit($guide->specialties, 110) }}</p>@endif
                    <div class="guide-languages">@forelse($guide->language_labels as $language)<span>{{ $language }}</span>@empty<span>Ngôn ngữ đang cập nhật</span>@endforelse</div>
                    <p class="guide-intro">{{ $guide->description ? Str::limit($guide->description, 140) : 'Thông tin giới thiệu đang được cập nhật.' }}</p>
                    <button type="button" class="guide-profile-open" data-guide-dialog="guide-dialog-{{ $guide->id }}" aria-haspopup="dialog" aria-controls="guide-dialog-{{ $guide->id }}">Xem hồ sơ →</button>
                    <dialog class="guide-dialog" id="guide-dialog-{{ $guide->id }}" aria-labelledby="guide-title-{{ $guide->id }}">
                        <form method="dialog" class="guide-dialog-close"><button type="submit" aria-label="Đóng hồ sơ" autofocus>Đóng ×</button></form>
                        <span class="guides-eyebrow">HỒ SƠ HƯỚNG DẪN VIÊN</span><h2 id="guide-title-{{ $guide->id }}">{{ $guide->display_name }}</h2>
                        <h3>Ngôn ngữ</h3><div class="guide-languages">@forelse($guide->language_labels as $language)<span>{{ $language }}</span>@empty<span>Ngôn ngữ đang cập nhật</span>@endforelse</div>
                        <h3>Giới thiệu</h3><p>{{ $guide->description ?: 'Chưa cập nhật thông tin giới thiệu.' }}</p>
                        @if(!empty($guide->specialties))<h3>Chuyên môn</h3><p>{{ $guide->specialties }}</p>@endif
                        <a href="{{ route('contact') }}">Liên hệ Travela để được tư vấn ↗</a>
                    </dialog>
                </div>
            </article>
        @empty
            <section class="guides-empty"><h2>Đội ngũ đang được cập nhật</h2><p>Liên hệ Travela để tìm hiểu thông tin hướng dẫn viên cho chuyến đi của bạn.</p><a href="{{ route('contact') }}">Liên hệ tư vấn ↗</a></section>
        @endforelse
    </div>
    <section class="guides-support"><div><span class="guides-eyebrow">HÀNH TRÌNH THEO CÁCH RIÊNG</span><h2>Bạn cần tư vấn cho nhóm của mình?</h2><p>Chia sẻ điểm đến, lịch đi và nhu cầu ngôn ngữ. Travela sẽ kiểm tra phương án phù hợp trước khi xác nhận.</p></div><div class="guides-actions"><a class="guides-primary" href="{{ route('private-tours.index') }}">Yêu cầu tour riêng ↗</a><a href="{{ route('contact') }}">Liên hệ tư vấn</a></div></section>
</main>
<script src="{{ asset('clients/assets/js/guides-layout.js?v=20261109') }}" defer></script>
@include('clients.blocks.cuoi-trang-giao-dien')
