<h3>Đánh giá của khách hàng</h3>
@if($countReview > 0)
<div class="clients-reviews bgc-black mt-30 mb-60">
    <div class="left">
        <b>{{ number_format($avgStar, 1) }}</b>
        <span>({{ $countReview }} đánh giá)</span>
        <div class="ratting">
            @for ($i = 0; $i < 5; $i++)
                @if ($avgStar && $i < $avgStar)
                    <i class="fas fa-star"></i>
                @else
                    <i class="far fa-star"></i>
                @endif
            @endfor
        </div>
    </div>
    <div class="right">

    </div>
</div>

@else
<p class="review-empty">Chưa có đánh giá. Cảm nhận của bạn sau chuyến đi sẽ giúp những du khách tiếp theo lựa chọn hành trình.</p>
<div class="demo-reviews" aria-label="Đánh giá minh họa giao diện">
    <p class="demo-review-notice">Các nội dung dưới đây chỉ minh họa giao diện, không phải nhận xét thực tế và không được tính vào điểm đánh giá.</p>
    @foreach([
        ['MA', 'Minh Anh', 5, 'Một hành trình để cả gia đình dành thời gian bên nhau, ngắm cảnh và lưu lại những khoảnh khắc đáng nhớ.'],
        ['QB', 'Quốc Bảo', 4, 'Mình thích những chuyến đi kết hợp khám phá cảnh đẹp và tìm hiểu văn hóa địa phương. Đây là kiểu trải nghiệm mình muốn thử.'],
        ['TH', 'Thu Hà', 5, 'Điều mình mong chờ nhất là được tạm rời nhịp sống bận rộn, tận hưởng không gian mới và có thêm những kỷ niệm cùng bạn bè.'],
    ] as [$initials, $name, $rating, $comment])
        <article class="demo-review-card">
            <div class="demo-review-heading"><span class="demo-review-avatar" aria-hidden="true">{{ $initials }}</span><div><strong>{{ $name }}</strong><span class="demo-review-stars" aria-label="{{ $rating }} trên 5 sao, minh họa">{{ str_repeat('★', $rating) }}{{ str_repeat('☆', 5 - $rating) }}</span></div><span class="demo-review-badge">Đánh giá minh họa</span></div>
            <p>{{ $comment }}</p>
        </article>
    @endforeach
</div>
@endif
@if($countReview > 0)
<h3>Ý kiến ​​của khách hàng</h3>
<div class="comments mt-30 mb-60">
    @foreach ($getReviews as $review)
        <div class="comment-body" data-aos="fade-up" data-aos-duration="1500" data-aos-offset="50">
            <div class="author-thumb">
                <img src="{{ asset('admin/assets/images/user-profile/' . $review->avatar) }}" alt="">
            </div>
            <div class="content">
                <h6>{{ $review->fullName }}</h6>
                <div class="ratting">
                    @for ($i = 0; $i < 5; $i++)
                        @if ($review->rating && $i < $review->rating)
                            <i class="fas fa-star"></i>
                        @else
                            <i class="far fa-star"></i>
                        @endif
                    @endfor

                </div>
                <span class="time">{{ $tourDetail->time }}</span>
                <p>{{ $review->comment }}</p>
            </div>
        </div>
    @endforeach
</div>
@endif
