@php
    $ocrReviews = \Illuminate\Support\Facades\Schema::hasTable('tbl_transfer_ocr_reviews')
        ? \Illuminate\Support\Facades\DB::table('tbl_transfer_ocr_reviews')->where('bookingId', $ocrBookingId)->orderByDesc('id')->get()
        : collect();
@endphp
@if($ocrReviews->isNotEmpty())
    @php
        $latest = $ocrReviews->first();
        $approved = $latest->status === 'demo_approved';
    @endphp
    <style>
        .ocr-result{margin:16px 0 24px;padding:22px;border:1px solid #ddd7ed;border-radius:16px;background:#fff;color:#24324b}
        .ocr-result__top{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px}
        .ocr-result__icon{display:grid;place-items:center;width:38px;height:38px;border-radius:50%;background:#fff0d5;color:#815408;font-size:20px}
        .ocr-result--approved .ocr-result__icon{background:#dcf5e9;color:#16704b}
        .ocr-result h2{font-size:18px;margin:0;line-height:1.4}.ocr-result p{margin:8px 0;line-height:1.6}
        .ocr-result__badge{font-size:12px;background:#f2edff;color:#6543b8;border-radius:20px;padding:5px 10px}
        .ocr-result__meta{font-size:12px;color:#65718a}.ocr-result details{border-top:1px solid #ece8f4;margin-top:16px;padding-top:14px}
        .ocr-result summary{cursor:pointer;color:#6543b8;font-weight:600}.ocr-result li{padding:12px 0;border-bottom:1px solid #ece8f4}.ocr-result ol{padding-left:20px}
    </style>
    <section class="ocr-result {{ $approved ? 'ocr-result--approved' : '' }}" aria-label="Kết quả đối chiếu ảnh">
        <div class="ocr-result__top">
            <span class="ocr-result__icon" aria-hidden="true">{{ $approved ? '✓' : '!' }}</span>
            <h2>{{ $approved ? 'Đã duyệt thử nghiệm' : ($latest->status === 'checked' ? 'OCR đã kiểm tra lại' : ($latest->status === 'rejected' ? 'Ảnh chưa được chấp nhận' : 'Cần admin kiểm tra')) }}</h2>
            <span class="ocr-result__badge">Không xác minh tiền thật</span>
        </div>
        <p>{{ $latest->reason }}</p>
        @include('shared.chi-tiet-ocr', ['ocrItem' => $latest])
        <p>{{ $approved ? 'Đã ghi nhận khoản thanh toán thử. Xem số tiền đã thu và còn thiếu trong tổng quan thanh toán bên dưới.' : ($latest->status === 'checked' ? 'Ảnh khớp thông tin khoản chuyển khoản đã ghi nhận. Lần kiểm tra lại không cộng thêm tiền.' : 'Lần gửi này chưa được tự động ghi nhận tiền. Bạn có thể kiểm tra ảnh rồi gửi lại, hoặc chờ admin đối chiếu.') }}</p>
        <div class="ocr-result__meta">Kết quả mới nhất · Ảnh #{{ $latest->proofId }} · {{ \Carbon\Carbon::parse($latest->created_at)->format('d/m/Y H:i') }}</div>
        <a href="{{ route('transfer-proof', ['id' => $latest->proofId]) }}" target="_blank" rel="noopener">Xem ảnh đã gửi ↗</a>
        @if($ocrReviews->count() > 1)
            <details>
                <summary>Lịch sử đối chiếu ({{ $ocrReviews->count() - 1 }} lần trước)</summary>
                <ol>
                    @foreach($ocrReviews->skip(1) as $ocrReview)
                        <li><strong>{{ $ocrReview->status === 'demo_approved' ? 'Đã duyệt thử nghiệm' : 'Chờ kiểm tra tại thời điểm gửi' }}</strong>
                            <p>{{ $ocrReview->reason }}</p>
                            @include('shared.chi-tiet-ocr', ['ocrItem' => $ocrReview])
                            <span class="ocr-result__meta">Ảnh #{{ $ocrReview->proofId }} · {{ \Carbon\Carbon::parse($ocrReview->created_at)->format('d/m/Y H:i') }}</span>
                        </li>
                    @endforeach
                </ol>
            </details>
        @endif
    </section>
@endif
