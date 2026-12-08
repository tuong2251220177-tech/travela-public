@if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
<div class="well">
    <h4>Đối chiếu đơn #{{ $invoice_booking->bookingId }}</h4>
    @include('shared.tien-du-ngan-hang', ['bankExcess' => \App\Services\GiaoDichChoDoiSoat::excessForBooking($invoice_booking->bookingId), 'bankReviewAdmin' => true])
    @include('shared.giao-dich-cho-doi-soat', ['bankReviews' => \App\Services\GiaoDichChoDoiSoat::forBookings([$invoice_booking->bookingId])->get($invoice_booking->bookingId, collect()), 'bankReviewAdmin' => true])
    @include('admin.partials.lich-su-xu-ly', ['auditBookingId'=>$invoice_booking->bookingId])
    @include('shared.don-rieng', ['pickupBookingId' => $invoice_booking->bookingId, 'pickupIsAdmin' => true])
    @if ($invoice_booking->couponCode ?? null)<p>Mã giảm giá: <strong>{{ $invoice_booking->couponCode }}</strong> · Đã giảm {{ number_format($invoice_booking->discountAmount, 0, ',', '.') }} đ</p>@endif
    @include('clients.blocks.minh-chung-chuyen-khoan', ['proofReviewAdmin' => true])
    @php
        $paidAmount = (int) ($invoice_booking->amountPaid ?? 0);
        $remainingAmount = max(0, (int) $invoice_booking->totalPrice - $paidAmount);
        $depositRemaining = max(0, (int) $invoice_booking->depositAmount - $paidAmount);
    @endphp
    <p>Đã thu: <strong>{{ number_format($paidAmount, 0, ',', '.') }} đ</strong> · Còn thiếu: <strong>{{ number_format($remainingAmount, 0, ',', '.') }} đ</strong></p>
    @if ($remainingAmount > 0 && !in_array($invoice_booking->bookingStatus, ['c', 'f']) && $invoice_booking->cancelStatus !== 'pending')
        <form id="payment-receipt-form" method="post" action="{{ route('admin.received') }}">
            @csrf
            <input type="hidden" name="bookingId" value="{{ $invoice_booking->bookingId }}">
            <input type="hidden" name="receiptToken" value="{{ old('receiptToken', (string) \Illuminate\Support\Str::uuid()) }}">
            <h4>Ghi nhận thanh toán</h4>
            <p>Cọc cần thu thêm: {{ number_format($depositRemaining, 0, ',', '.') }} đ. Nhập số tiền thực tế vừa nhận, không nhập tổng đã thu.</p>
            <label>Số tiền vừa nhận (đồng)</label>
            <input class="form-control" type="number" name="amount" min="1" max="{{ $remainingAmount }}" step="1" value="{{ old('amount', $depositRemaining ?: $remainingAmount) }}" required>
            <label>Phương thức thực tế</label>
            <select class="form-control" name="method" required>
                <option value="office-payment" @selected(old('method', $invoice_booking->paymentMethod) === 'office-payment')>Tại văn phòng</option>
                <option value="bank-transfer" @selected(old('method', $invoice_booking->paymentMethod) === 'bank-transfer')>Chuyển khoản</option>
            </select>
            <label>Mã giao dịch / số phiếu thu (nếu có)</label>
            <input class="form-control" name="reference" maxlength="255" value="{{ old('reference') }}">
            <label>Ghi chú khoản thu</label>
            <textarea class="form-control" name="note" minlength="3" maxlength="1000" required>{{ old('note') }}</textarea>
            <label><input type="checkbox" name="verified" value="1" required> Tôi đã đối chiếu và thực tế nhận khoản tiền trên.</label>
            <button class="btn btn-primary" type="submit">Lưu khoản thu</button>
        </form>
    @endif
    <h4>Lịch sử thu tiền</h4>
    <div class="table-responsive"><table class="table table-bordered">
        <thead><tr><th>Thời gian ghi nhận</th><th>Số tiền</th><th>Phương thức</th><th>Nhân viên</th><th>Mã đối chiếu</th><th>Ghi chú</th></tr></thead>
        <tbody>@forelse (($receipts ?? collect()) as $receipt)
            <tr><td>{{ $receipt->created_at }}</td><td>{{ number_format($receipt->amount, 0, ',', '.') }} đ<br><strong>{{ ($receipt->isDemo ?? false) ? 'THỬ NGHIỆM' : 'Khoản thu thực tế' }}</strong></td><td>{{ $receipt->method === 'bank-transfer' ? 'Chuyển khoản' : 'Tại văn phòng' }}</td><td>{{ $receipt->staff }}</td><td>{{ $receipt->reference ?: '—' }}</td><td>{{ $receipt->note }}</td></tr>
        @empty <tr><td colspan="6">Chưa có phiếu thu chi tiết. Khoản đã thanh toán trước khi nâng cấp được giữ trong tổng đã thu.</td></tr> @endforelse</tbody>
    </table></div>
    <p>Thanh toán: <strong>{{ $invoice_booking->paymentStatus === 'y' ? 'Đã nhận đủ tiền' : ($paidAmount > 0 ? 'Đã thu một phần' : 'Chưa nhận tiền') }}</strong></p>
    @if ($invoice_booking->paymentMethod === 'bank-transfer')
        <p>Nội dung chuyển khoản của đơn: <strong>TRAVELA B{{ $invoice_booking->bookingId }}</strong></p>
    @endif
    @if ($invoice_booking->transferReportedAt)
        <p>Khách báo đã chuyển khoản: {{ date('d/m/Y H:i', strtotime($invoice_booking->transferReportedAt)) }}. Kiểm tra giao dịch ngân hàng trước khi xác nhận.</p>
    @endif
    @if ($invoice_booking->cancelStatus)
        <h4>Yêu cầu hủy: {{ ['pending' => 'Chờ duyệt', 'approved' => 'Đã chấp thuận', 'rejected' => 'Đã từ chối'][$invoice_booking->cancelStatus] ?? 'Đang xử lý' }}</h4>
        <p>Lý do của khách: {{ $invoice_booking->cancelReason }}</p>
        @if ($invoice_booking->cancelNote)<p>Phản hồi đã gửi: {{ $invoice_booking->cancelNote }}</p>@endif
        @if ($invoice_booking->cancelStatus === 'pending' && !in_array($invoice_booking->bookingStatus, ['c', 'f']))
            <form method="post" action="{{ route('admin.review-cancellation') }}">
                @csrf
                <input type="hidden" name="bookingId" value="{{ $invoice_booking->bookingId }}">
                <label for="cancel-note">Phản hồi cho khách (và hướng dẫn hoàn tiền nếu có)</label>
                <textarea name="note" id="cancel-note" class="form-control" required minlength="5" maxlength="1000" rows="3">{{ old('note') }}</textarea>
                <button type="submit" name="decision" value="approve" class="btn btn-danger mt-3">Chấp thuận hủy và trả chỗ</button>
                <button type="submit" name="decision" value="reject" class="btn btn-default mt-3">Từ chối yêu cầu</button>
            </form>
        @endif
    @endif
    @php
        $refundReady = \Illuminate\Support\Facades\Schema::hasTable('tbl_booking_refunds');
        $refundRecord = $refundReady ? \Illuminate\Support\Facades\DB::table('tbl_booking_refunds')->where('bookingId', $invoice_booking->bookingId)->first() : null;
    @endphp
    @if ($refundRecord)
        <div class="alert alert-info">
            Đã ghi nhận hoàn thực tế: <strong>{{ number_format($refundRecord->amount, 0, ',', '.') }}đ</strong>.
            Ngày xử lý: {{ $refundRecord->refundedAt }}. Chứng từ: {{ $refundRecord->reference ?: 'Không hoàn tiền' }}.
            Người ghi: {{ $refundRecord->actor }}. {{ $refundRecord->note }}
        </div>
    @elseif (in_array($invoice_booking->refundStatus, ['pending', 'resolved']))
        @if (!$refundReady)
            <div class="alert alert-warning">Chưa có sổ hoàn tiền. Cần chạy migration trước khi ghi nhận số tiền thực tế.</div>
        @else
        @if ($invoice_booking->refundStatus === 'resolved')
            <div class="alert alert-warning">Khoản đối soát cũ chưa có số tiền hoàn cụ thể. Chỉ bổ sung theo chứng từ đã có; không chuyển tiền lại.</div>
        @endif
        <div class="alert alert-warning">Cần đối chiếu / xử lý hoàn tiền bên ngoài hệ thống. Việc duyệt hủy không thực hiện chuyển tiền tự động.</div>
        <form method="post" action="{{ route('admin.resolve-refund') }}">
            @csrf
            <input type="hidden" name="bookingId" value="{{ $invoice_booking->bookingId }}">
            <input type="hidden" name="requestToken" value="{{ old('requestToken', (string) \Illuminate\Support\Str::uuid()) }}">
            <label for="refund-amount">Số tiền thực tế đã hoàn (đồng)</label>
            <input id="refund-amount" name="amount" type="number" min="0" step="1" class="form-control" value="{{ old('amount') }}" required>
            <small>Đây là kết quả cuối cùng của đơn. Nhập 0 nếu không hoàn; giải thích rõ phần tiền giữ lại trong ghi chú. Tiền dư SePay không nhập tại đây.</small>
            <label for="refund-reference">Mã giao dịch / chứng từ (bắt buộc nếu có hoàn tiền)</label>
            <input id="refund-reference" name="reference" maxlength="255" class="form-control" value="{{ old('reference') }}">
            <label for="refund-date">Ngày thực tế hoàn tiền / hoàn tất đối soát</label>
            <input id="refund-date" name="refundedAt" type="date" max="{{ now()->toDateString() }}" class="form-control" value="{{ old('refundedAt', now()->toDateString()) }}" required>
            <label for="refund-note">Kết quả xử lý và lý do giữ lại tiền nếu có</label>
            <textarea id="refund-note" name="note" class="form-control" rows="3" required minlength="5" maxlength="1000"></textarea>
            <label><input type="checkbox" name="confirmed" value="1" required> Tôi đã kiểm tra chứng từ và xác nhận đây là kết quả cuối cùng. Lưu không thực hiện chuyển tiền.</label>
            <button class="btn btn-primary mt-3" type="submit">Lưu kết quả hoàn tiền thực tế</button>
        </form>
        @endif
    @endif
</div>
