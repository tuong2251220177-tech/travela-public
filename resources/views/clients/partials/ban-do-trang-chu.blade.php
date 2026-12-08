<style>
    .home-location{margin-bottom:32px;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.7fr);border:1px solid #e6dff5;border-radius:22px;overflow:hidden;background:#f8f5ff}
    .home-location__info{padding:24px 28px;align-self:center}.home-location__info h2{font-size:25px;margin:8px 0 12px}.home-location__info p{line-height:1.7;margin:10px 0}.home-location__info .button{margin-top:6px}
    .home-location iframe{display:block;width:100%;height:300px;border:0;background:#eee8f7}
    @media(max-width:700px){.home-location{grid-template-columns:1fr}.home-location__info{padding:24px}.home-location iframe{height:280px}}
</style>
<section class="shell home-location" aria-labelledby="home-location-title">
    <div class="home-location__info">
        <span class="eyebrow">KẾT NỐI VỚI TRAVELA</span>
        <h2 id="home-location-title">Ghé thăm Travela</h2>
        <p>{{ config('contact.address') }}</p>
        <a class="button" href="https://www.google.com/maps/dir/?api=1&amp;destination={{ rawurlencode(config('contact.map_coordinates')) }}" target="_blank" rel="noopener noreferrer">Chỉ đường ↗</a>
        <p><small>Ghim Google Maps tại 02 Phan Hành Sơn; địa chỉ liên hệ: 2/56 Phan Hành Sơn. Gọi Travela nếu bạn cần hướng dẫn vào kiệt.</small></p>
    </div>
    <iframe title="Bản đồ địa chỉ Travela tại Đà Nẵng" src="https://maps.google.com/maps?q={{ rawurlencode(config('contact.map_coordinates')) }}&amp;z=17&amp;output=embed" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
</section>
