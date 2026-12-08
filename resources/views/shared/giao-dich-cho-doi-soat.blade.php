@if($bankReviews->isNotEmpty())
<div class="alert alert-warning" role="status">
    <strong>Đã phát hiện giao dịch ngân hàng — cần đối soát</strong>
    @foreach($bankReviews as $bankReview)
        <p>{{ request()->is('admin/*', 'guide/*') ? number_format($bankReview->amount, 0, ',', '.') . ' đồng' : \App\Services\TienHienThi::nghin($bankReview->amount) }} · {{ $bankReview->transactionAt }} (giờ Việt Nam)<br>{{ $bankReview->reason }}</p>
    @endforeach
    @if($bankReviewAdmin ?? false)
        <p>Các khoản trên chưa được ghi nhận vào số tiền đã thu. Mở đối soát ngân hàng, xác minh khách và dùng “Gắn giao dịch vào đơn và ghi nhận”. Không nhập thêm phiếu thu cho cùng giao dịch.</p>
        <a href="{{ route('admin.sepay', ['status' => 'review']) }}">Mở đối soát ngân hàng</a>
    @else
        <p>Các khoản trên chưa được ghi nhận vào số tiền đã thu. Vui lòng chờ nhân viên kiểm tra trước khi chuyển thêm; không chuyển lại toàn bộ tiền đơn.</p>
        <a href="{{ route('contact') }}">Liên hệ hỗ trợ</a>
    @endif
</div>
@endif
