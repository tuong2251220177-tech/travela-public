@include('clients.blocks.dau-trang-giao-dien', ['pageClass' => 'order-page pastel-order'])
@php
    $bookingLabels = ['p' => 'Chờ thanh toán', 'b' => 'Chờ đối chiếu / xác nhận', 'y' => 'Đã xác nhận', 'f' => 'Đã hoàn thành', 'c' => 'Đã hủy'];
    $reference = 'TRAVELA B' . $bookingId;
    $remainingAmount = max(0, (int) $tour_booked->totalPrice - (int) ($tour_booked->amountPaid ?? 0));
    $paidAmount = (int) ($tour_booked->amountPaid ?? 0);
    $closed = in_array($tour_booked->bookingStatus, ['c', 'f']);
    $bankReviews = $bankReviews ?? collect();
    $hasBankReview = $bankReviews->isNotEmpty();
    if ($hasBankReview) { $bookingLabels['p'] = 'Giao dịch cần đối soát'; $bookingLabels['b'] = 'Giao dịch cần đối soát'; }
    $paymentLabel = $tour_booked->paymentStatus === 'y' ? 'Đã thanh toán đủ' : ($hasBankReview ? 'Giao dịch cần đối soát' : ($tour_booked->transferReportedAt ? (config('sepay.enabled') ? 'Chờ xác nhận giao dịch ngân hàng' : 'Chờ nhân viên đối chiếu') : ($tour_booked->depositStatus === 'paid' ? 'Đã nhận cọc' : ($paidAmount > 0 ? 'Đã nhận một phần tiền' : 'Chờ thanh toán'))));
    $fullPlan = ($tour_booked->paymentPlan ?? 'deposit') === 'full';
    if (!$hasBankReview && !$tour_booked->transferReportedAt && $fullPlan && $paidAmount > 0 && $remainingAmount > 0) $paymentLabel = 'Đã thanh toán một phần';
    if (!$hasBankReview && $paidAmount > 0 && $remainingAmount > 0) $bookingLabels['b'] = 'Đã nhận tiền — chờ đủ khoản yêu cầu';
    $confirmationPaid = $fullPlan ? $remainingAmount === 0 : $tour_booked->depositStatus === 'paid';
    $paymentTone = $closed ? 'closed' : ((!$hasBankReview && !$tour_booked->transferReportedAt && ($tour_booked->paymentStatus === 'y' || $tour_booked->depositStatus === 'paid')) ? 'confirmed' : 'pending');
    $depositRemaining = max(0, (int) ($tour_booked->depositAmount ?? 0) - $paidAmount);
    $payNow = ($tour_booked->paymentPlan ?? 'deposit') === 'full' || $depositRemaining === 0 ? $remainingAmount : min($remainingAmount, $depositRemaining);
    $qrUrl = 'https://img.vietqr.io/image/' . rawurlencode(config('bank_transfer.bank')) . '-' . rawurlencode(config('bank_transfer.account_number')) . '-compact2.png?' . http_build_query(['amount' => $payNow, 'addInfo' => $reference, 'accountName' => config('bank_transfer.account_name')]);//dung dan anh
@endphp
<main id="main" class="shell order-main">
    <a href="{{ route('my-tours') }}">← Lịch sử đặt tour</a>
    @if(isset($paymentVersion))
    <div id="payment-watch" data-url="{{ route('booking.payment-status', ['id' => $bookingId]) }}" data-version="{{ $paymentVersion }}">
        <p role="status" aria-live="polite">Trạng thái thanh toán được kiểm tra tự động mỗi 10 giây khi bạn mở trang này.</p>
        <a href="{{ route('tour-booked', ['bookingId' => $bookingId]) }}" hidden>Có cập nhật mới — tải lại trang (nội dung chưa gửi sẽ mất)</a>
    </div>
    @endif
    <header class="order-heading">
        <div class="order-hero-main"><span class="eyebrow">THEO DÕI HÀNH TRÌNH · #{{ $bookingId }}</span><h1>Thông tin đơn đặt tour</h1><p class="order-tour-name">{{ $tour_booked->title }}</p>
            <div class="order-hero-status"><span class="order-badge">{{ $bookingLabels[$tour_booked->bookingStatus] ?? 'Đang xử lý' }}</span>
            @if($paymentLabel !== ($bookingLabels[$tour_booked->bookingStatus] ?? ''))<span class="order-badge payment-badge" data-state="{{ $paymentTone }}">{{ $paymentLabel }}</span>@endif</div>
        </div><a class="order-support-link" href="{{ route('contact') }}">Liên hệ hỗ trợ ↗</a>
        <dl class="order-hero-facts">
            <div><dt>Khởi hành</dt><dd>{{ date('d/m/Y', strtotime($tour_booked->startDate)) }}</dd></div>
            <div><dt>Kết thúc</dt><dd>{{ date('d/m/Y', strtotime($tour_booked->endDate)) }}</dd></div>
            <div><dt>Hành khách</dt><dd>{{ $tour_booked->numAdults }} người lớn{{ $tour_booked->numChildren ? ' · '.$tour_booked->numChildren.' trẻ em' : '' }}</dd></div>
            <div><dt>Mã đơn đặt tour</dt><dd>#{{ $bookingId }} · Đoàn {{ $tour_booked->groupNumber }}</dd></div>
        </dl>
    </header>
    @if(!$closed)
    <ol class="order-progress" aria-label="Tình trạng thanh toán"><li class="complete"><span>✓</span> Đã tạo đơn</li><li class="{{ $hasBankReview || $tour_booked->transferReportedAt || $paidAmount > 0 ? 'complete' : '' }}"><span>2</span> {{ config('sepay.enabled') ? 'Chuyển khoản ngân hàng' : 'Gửi biên lai / nộp tiền' }}</li><li class="{{ $confirmationPaid ? 'complete' : '' }}"><span>3</span> {{ $fullPlan ? 'Đủ tiền xác nhận đơn' : 'Xác nhận tiền cọc' }}</li><li class="{{ $tour_booked->paymentStatus === 'y' ? 'complete' : '' }}"><span>4</span> Thanh toán đủ</li></ol>
    @endif
    @if (session('success')) <div class="alert alert-success" role="status">{{ session('success') }}</div> @endif
    <section class="order-next-action" aria-label="Việc cần làm tiếp theo">
        <div><span class="eyebrow">CẬP NHẬT ĐƠN CỦA BẠN</span>
        @if($closed)
            <h2>{{ $tour_booked->bookingStatus === 'c' ? 'Đơn đã hủy' : 'Hành trình đã hoàn thành' }}</h2><p>Thông tin được giữ lại để bạn tra cứu. Không chuyển thêm tiền cho đơn này.</p>
        @elseif($tour_booked->cancelStatus === 'pending')
            <h2>Yêu cầu hủy đang được xem xét</h2><p>Theo dõi phản hồi của Travela trong mục chính sách và yêu cầu hủy.</p>
        @elseif($hasBankReview && $remainingAmount > 0)
            <h2>Đã phát hiện giao dịch — cần đối soát</h2><p>Ngân hàng đã báo giao dịch liên quan đến đơn. Xem chi tiết bên dưới và chờ nhân viên kiểm tra trước khi chuyển thêm.</p>
        @elseif($tour_booked->transferReportedAt && $remainingAmount > 0)
            <h2>Đang chờ đối chiếu thanh toán</h2><p>Bạn đã gửi thông tin chuyển khoản. Vui lòng chờ kết quả, không chuyển lại khoản vừa báo.</p>
        @elseif($remainingAmount > 0)
            <h2>Thanh toán {{ $depositRemaining > 0 && ($tour_booked->paymentPlan ?? 'deposit') !== 'full' ? 'tiền cọc' : ($paidAmount > 0 ? 'phần còn lại' : 'toàn bộ đơn') }}</h2><p>Số tiền cần thanh toán lần này <strong>{{ \App\Services\TienHienThi::nghin($payNow) }}</strong>. Xem thông tin và hướng dẫn bên dưới.</p>
        @else
            <h2>Đã thanh toán đủ</h2><p>{{ $tour_booked->bookingStatus === 'y' ? 'Kiểm tra điểm tập trung và thông tin liên hệ trước ngày đi.' : 'Chờ Travela xác nhận đơn và cập nhật thông tin chuyến đi.' }}</p>
        @endif
        </div>
        @if(!$closed && $tour_booked->cancelStatus !== 'pending' && $remainingAmount > 0)
        <a class="button" href="#order-payment">{{ $hasBankReview || $tour_booked->transferReportedAt ? 'Xem thông tin thanh toán' : 'Xem hướng dẫn thanh toán' }} ↓</a>
        @else<a class="button" href="#trip-pickup">Xem thông tin chuyến đi ↓</a>@endif
    </section>
    @if(app(\App\Services\DocAnhChuyenKhoan::class)->enabled())
        <p class="order-demo-note"><strong>Thanh toán thử nghiệm — không cần chuyển tiền thật.</strong> OCR chỉ đối chiếu ảnh, không xác minh tiền vào ngân hàng.</p>
    @endif
    @include('shared.giao-dich-cho-doi-soat', ['bankReviews' => $bankReviews])
    @include('shared.tien-du-ngan-hang', ['bankExcess' => $bankExcess ?? collect()])
    @include('shared.ket-qua-ocr', ['ocrBookingId' => $bookingId])
    <nav class="order-section-nav" aria-label="Nội dung đơn đặt tour"><a href="#order-details">Chi tiết đơn</a><a href="#order-payment">Thanh toán</a><a href="#trip-pickup">Điểm tập trung</a><a href="#order-passengers">Hành khách</a></nav>
    <div class="order-layout">
        <div class="order-content">
            <section class="order-card order-tour" id="order-details">
                <div class="trip-card-heading"><span class="trip-group-tag">Đoàn {{ $tour_booked->groupNumber }}</span><span class="trip-reference">Mã đơn #{{ $bookingId }}</span></div>
                <h3>{{ $tour_booked->title }}</h3>
                <div class="trip-group-status">
                @if(!empty($tour_booked->privateRequestId))<p><strong>Đoàn riêng của nhóm bạn — không ghép khách khác.</strong> {{ $groupSummary->ready ? 'Đơn đã được xác nhận.' : 'Chờ hoàn tất đặt cọc và admin xác nhận.' }}</p>
                @else<p>{{ $groupSummary->ready ? "Đủ số khách tối thiểu" : "Chờ đủ khách khởi hành" }} · {{ $groupSummary->confirmed }}/{{ $groupSummary->minimum }} khách đã xác nhận (tối đa {{ $groupSummary->maximum }} khách/đoàn).</p>@endif
                </div>
                <dl class="trip-detail-grid">
                    <div><dt><i class="far fa-calendar-alt" aria-hidden="true"></i> Lịch khởi hành</dt><dd>{{ date('d/m/Y', strtotime($tour_booked->startDate)) }} — {{ date('d/m/Y', strtotime($tour_booked->endDate)) }}</dd></div>
                    <div><dt><i class="fas fa-users" aria-hidden="true"></i> Hành khách</dt><dd>{{ $tour_booked->numAdults }} người lớn · {{ $tour_booked->numChildren }} trẻ em</dd></div>
                    <div class="trip-detail-wide"><dt><i class="fas fa-bus" aria-hidden="true"></i> Phương tiện</dt><dd>{{ $tour_booked->transportName ?? 'Theo chương trình tour' }}<small>Phụ thu {{ \App\Services\TienHienThi::nghin($tour_booked->transportFee ?? 0) }}</small></dd></div>
                    <div><dt>Trạng thái đặt tour</dt><dd>{{ $bookingLabels[$tour_booked->bookingStatus] ?? 'Đang xử lý' }}</dd></div>
                    <div><dt>Trạng thái thanh toán</dt><dd>{{ $paymentLabel }}</dd></div>
                </dl>
                @if ($tour_booked->depositStatus === 'expired')<div class="alert alert-warning">Đơn đã hết hạn thanh toán và được hủy. Không chuyển thêm tiền cho đơn này.</div>@endif
                <div class="trip-contact"><h4>Người liên hệ</h4>
                <dl class="trip-detail-grid"><div><dt>Họ và tên</dt><dd>{{ $tour_booked->fullName }}</dd></div><div><dt>Số điện thoại</dt><dd>{{ $tour_booked->phoneNumber }}</dd></div><div><dt>Email</dt><dd>{{ $tour_booked->email }}</dd></div><div><dt>Địa chỉ</dt><dd>{{ $tour_booked->address }}</dd></div></dl></div>
                <div class="trip-card-footer">
                @if(!empty($tour_booked->privateRequestId))<a href="{{ route('private-tours.show', $tour_booked->privateRequestId) }}">Xem báo giá và điều kiện tour riêng</a>
                @else<a href="{{ route('tour-detail', ['id' => $tour_booked->tourId]) }}">{{ $tour_booked->bookingStatus === 'f' ? 'Xem tour và viết đánh giá' : 'Xem chi tiết tour' }}</a>@endif
                <span aria-hidden="true">↗</span></div>
            </section>
            <section class="order-card" id="order-payment">
                <span class="eyebrow">KÊNH GIAO DỊCH AN TOÀN</span><h2>Hướng dẫn thanh toán</h2>
                @include('clients.blocks.minh-chung-chuyen-khoan')
                @if ($tour_booked->paymentStatus === 'y')
                    <div class="alert alert-success">Đã xác nhận thanh toán đủ.</div>
                @elseif (in_array($tour_booked->bookingStatus, ['c', 'f']))
                    <p>Đơn đã đóng. Không chuyển thêm tiền cho đơn này.</p>
                @elseif ($tour_booked->paymentMethod === 'bank-transfer')
                    <p>Kiểm tra người nhận, số tiền và nội dung trước khi chuyển khoản. Nếu đã chuyển, không quét thanh toán lại.</p>
                    @if(!$hasBankReview)
                    <div class="order-bank-layout"><img src="{{ $qrUrl }}" alt="Mã VietQR cho đơn {{ $bookingId }}. Nếu ảnh không tải, dùng thông tin chuyển khoản bên dưới." width="300" height="380" style="max-width:100%;object-fit:contain;margin:auto">
                    <div class="transfer-details"><p><small>Ngân hàng thụ hưởng</small><strong>{{ config('bank_transfer.bank_name') }}</strong></p><p><small>Chủ tài khoản</small><strong>{{ config('bank_transfer.account_name') }}</strong></p>
                    <p><small>Số tài khoản</small><strong>{{ config('bank_transfer.account_number') }}</strong><button type="button" data-copy="{{ config('bank_transfer.account_number') }}" aria-label="Sao chép số tài khoản">Sao chép</button></p>
                    <p><small>Số tiền chuyển lần này</small><strong>{{ \App\Services\TienHienThi::nghin($payNow) }}</strong><button type="button" data-copy="{{ $payNow }}" aria-label="Sao chép số tiền">Sao chép</button></p>
                    <p><small>Nội dung chuyển khoản</small><strong>{{ $reference }}</strong><button type="button" data-copy="{{ $reference }}" aria-label="Sao chép nội dung chuyển khoản">Sao chép</button></p></div></div><span id="copy-status" role="status"></span>
                    @else
                        <p class="alert alert-warning">Tạm ẩn mã QR và hướng dẫn chuyển thêm trong khi giao dịch được đối soát. Vui lòng liên hệ nhân viên nếu cần hỗ trợ.</p>
                    @endif
                        <form class="order-proof-form" action="{{ route('report-transfer') }}" method="post" enctype="multipart/form-data">
                            <h3>Tải lên biên lai chuyển khoản</h3><p class="order-proof-note">Biên lai được gửi để đối chiếu. Chỉ số tiền đã được xác nhận mới được tính vào khoản đã thanh toán.</p>
                            @csrf
                            <input type="hidden" name="bookingId" value="{{ $bookingId }}">
                            @if(config('sepay.enabled'))
                                <p class="alert alert-info">Hệ thống tự đối soát giao dịch ngân hàng định kỳ. Giữ nguyên số tiền và nội dung chuyển khoản; bạn không cần gửi ảnh để được tự xác nhận. Nếu trạng thái chưa cập nhật, bấm cập nhật trạng thái hoặc gửi ảnh để nhân viên hỗ trợ, không chuyển lại tiền.</p>
                            @endif
                            <label for="transfer-proof">Ảnh chụp màn hình chuyển khoản {{ config('sepay.enabled') ? '(khi cần hỗ trợ)' : '' }}</label>
                            <input class="form-control mb-3" id="transfer-proof" type="file" name="proof" accept="image/jpeg,image/png,image/webp" required>
                            <small>JPG, PNG hoặc WebP, tối đa 5 MB.</small>
                            <button class="btn btn-primary mt-3" type="submit">{{ app(\App\Services\DocAnhChuyenKhoan::class)->enabled() ? 'Gửi ảnh — đối chiếu OCR thử nghiệm' : 'Gửi ảnh chuyển khoản — báo nhân viên' }}</button>
                        </form>
                    @if ($tour_booked->transferReportedAt)
                        <div class="alert alert-info">Đã báo chuyển khoản lúc {{ date('d/m/Y H:i', strtotime($tour_booked->transferReportedAt)) }}. Vui lòng chờ đối chiếu.</div>
                    @endif
                @else
                    <p>Số tiền thanh toán lần này: <strong>{{ \App\Services\TienHienThi::nghin($payNow) }}</strong>. Vui lòng liên hệ nhân viên để hoàn tất thanh toán. Trạng thái sẽ cập nhật sau khi đối chiếu.</p>
                @endif
                @if(!$closed && $tour_booked->paymentMethod === 'bank-transfer' && $proofs->isNotEmpty())
                <details class="order-disclosure" style="margin:20px 0">
                    <summary class="button" style="color:white;padding:12px;border-radius:10px;cursor:pointer">Gửi lại ảnh bị nhầm / sai</summary>
                    <p>Hệ thống đọc và đối chiếu lại ảnh mới như lần đầu. Ảnh cũ được giữ trong lịch sử. Đơn đã thanh toán đủ sẽ không ghi nhận thêm tiền. Bạn không cần chuyển khoản lại.</p>
                    <form action="{{ route('report-transfer') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="bookingId" value="{{ $bookingId }}">
                        <input type="hidden" name="correction" value="1">
                        <label for="replacement-proof">Chọn ảnh chuyển khoản đúng</label>
                        <input class="form-control" id="replacement-proof" type="file" name="proof" accept="image/jpeg,image/png,image/webp" required>
                        <small>JPG, PNG hoặc WebP, tối đa 5 MB.</small>
                        <button class="btn btn-primary" type="submit">Gửi lại ảnh — kiểm tra tự động</button>
                    </form>
                </details>
                @endif
                <a class="mt-3" href="{{ route('tour-booked', ['bookingId' => $bookingId]) }}">Cập nhật trạng thái</a>
            </section>
            <section class="order-card pickup-card" id="trip-pickup">
                <h2><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Thông tin tập trung & liên hệ</h2>
                @if($closed)
                    <p>Đơn đã {{ $tour_booked->bookingStatus === 'c' ? 'hủy' : 'hoàn thành' }}. Thông tin dưới đây dùng để tham khảo.</p>
                @endif
                @if(!empty($pickup))
                <p>Thông tin của đoàn {{ $tour_booked->groupNumber }} · Giờ Việt Nam. Vui lòng kiểm tra lại trước ngày đi.</p>
                @if(empty($pickup->meeting_point) || empty($pickup->meeting_time) || empty($pickup->contact_phone) || (empty($pickup->guideFullName) && empty($pickup->guideUsername)))
                <div class="trip-preparation-notice"><strong>Một số thông tin đang được cập nhật</strong><p>Nếu gần ngày khởi hành mà vẫn thiếu địa điểm, giờ tập trung hoặc số liên hệ, hãy liên hệ Travela để xác nhận trước khi di chuyển.</p></div>
                @endif
                <dl class="trip-detail-grid">
                    <div class="trip-detail-wide"><dt>Điểm tập trung</dt><dd>{{ $pickup->meeting_point ?: 'Điểm đón đang được xác nhận' }}</dd></div>
                    <div><dt>Ngày / giờ tập trung</dt><dd>{{ $pickup->departure_date ? \Carbon\Carbon::parse($pickup->departure_date)->format('d/m/Y') : 'Ngày đang được xác nhận' }}<small>{{ $pickup->meeting_time ? 'Lúc '.substr($pickup->meeting_time, 0, 5) : 'Giờ đang được xác nhận' }}</small></dd></div>
                    <div><dt>Hướng dẫn viên liên hệ</dt><dd>{{ $pickup->guideFullName ?: ($pickup->guideUsername ?: 'Chưa phân công') }}<small>{{ $pickup->contact_phone ?: 'Số điện thoại đang được cập nhật' }}</small></dd></div>
                </dl>
                <div class="pickup-actions">
                    @if($pickup->meeting_point)<a class="button" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($pickup->meeting_point) }}" target="_blank" rel="noopener noreferrer">Xem bản đồ ↗</a>@endif
                    @if($pickup->contact_phone)<a class="button" href="tel:{{ preg_replace('/[^0-9+]/', '', $pickup->contact_phone) }}">Gọi hướng dẫn viên</a>@endif
                    <a class="button" href="{{ route('contact') }}">Liên hệ Travela</a>
                </div>
                @else
                    <p>Tour chưa được cập nhật điểm đón. Vui lòng liên hệ Travela để biết địa điểm tập trung.</p>
                    <a href="{{ route('contact') }}">Liên hệ Travela để được hỗ trợ ↗</a>
                @endif
                <div class="trip-preparation-notice"><strong>Di chuyển đến điểm tập trung</strong><p>Xe {{ $tour_booked->transportName ?: 'tiêu chuẩn' }} phục vụ hành trình của tour. Bạn tự đến điểm tập trung, trừ khi yêu cầu hỗ trợ đón đã được xác nhận. Yêu cầu mới được hỗ trợ miễn phí trong {{ config('pickup.radius_km', 5) }} km theo đường xe chạy từ điểm tập trung đầu tiên.</p></div>
            </section>
            @include('shared.don-rieng', ['pickupBookingId' => $bookingId])
            @if(!$closed)
            <section class="order-card trip-preparation">
                <h2>Chuẩn bị trước ngày đi</h2>
                <ul><li>Kiểm tra đúng địa chỉ, ngày và giờ tập trung của đoàn.</li><li>Lưu số liên hệ hướng dẫn viên hoặc Travela để được hỗ trợ khi cần.</li><li>Chuẩn bị giấy tờ tùy thân của hành khách và mã đơn <strong>#{{ $bookingId }}</strong>.</li><li>Nếu yêu cầu hỗ trợ đón, kiểm tra trạng thái xác nhận, địa chỉ, giờ đón và thông tin xe bên dưới.</li></ul>
                <p>Xem lịch trình và các khoản bao gồm / không bao gồm trong <a href="{{ !empty($tour_booked->privateRequestId) ? route('private-tours.show', $tour_booked->privateRequestId) : route('tour-detail', ['id' => $tour_booked->tourId]) }}">chi tiết {{ !empty($tour_booked->privateRequestId) ? 'báo giá tour riêng' : 'tour' }} ↗</a>.</p>
            </section>
            @endif
            @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <details class="order-card order-disclosure" id="order-passengers" @if($errors->any()) open @endif><summary>Danh sách hành khách <span>{{ $passengers->count() }} người</span></summary><div class="order-passengers">
                @forelse($passengers as $passenger)
                <div class="order-passenger"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div><strong>{{ $passenger->fullName }}</strong><small>{{ $passenger->passengerType === 'adult' ? 'Người lớn' : 'Trẻ em' }} · {{ $passenger->phoneNumber }}</small></div></div>
                @include('clients.partials.bo-sung-hanh-khach')
                @empty<p>Đơn này chưa có danh sách hành khách chi tiết. Liên hệ Travela để được hỗ trợ.</p>@endforelse
            </div></details>
            <details class="order-card order-disclosure" @if($tour_booked->cancelStatus || $tour_booked->refundStatus) open @endif>
                <summary>Chính sách & yêu cầu hủy</summary>
                @if ($tour_booked->cancelStatus)
                    <p><strong>{{ ['pending' => 'Đang chờ duyệt', 'approved' => 'Đã chấp thuận hủy', 'rejected' => 'Chưa được chấp thuận'][$tour_booked->cancelStatus] ?? 'Đang xử lý' }}</strong></p>
                    <p>Lý do: {{ $tour_booked->cancelReason }}</p>
                    @if ($tour_booked->cancelNote)<p>Phản hồi của nhân viên: {{ $tour_booked->cancelNote }}</p>@endif
                @endif
                @if ($tour_booked->refundStatus === 'pending')<div class="alert alert-info">Nhân viên cần đối chiếu khoản đã chuyển và xử lý hoàn tiền theo chính sách. Việc hủy đơn không tự động hoàn tiền.</div>@endif
                @if ($tour_booked->refundStatus === 'resolved')<div class="alert alert-success">Đã hoàn tất đối soát. Xem kết quả trong phản hồi của nhân viên ở trên.</div>@endif
                @if ($hide === '')
                    <form action="{{ route('cancel-booking') }}" method="post">
                        @csrf
                        <input type="hidden" name="bookingId" value="{{ $bookingId }}">
                        <label for="cancel-reason">Lý do muốn hủy</label>
                        <textarea class="form-control mb-3" id="cancel-reason" name="reason" required minlength="5" maxlength="1000" rows="3">{{ old('reason') }}</textarea>
                        <p>Yêu cầu trực tuyến cần gửi trước ngày đi ít nhất 7 ngày. Chỗ chỉ được trả lại sau khi nhân viên duyệt.</p>
                        <button class="btn btn-outline-danger" type="submit">Gửi yêu cầu hủy</button>
                    </form>
                @elseif (!in_array($tour_booked->bookingStatus, ['c', 'f']) && $tour_booked->cancelStatus !== 'pending')
                    <p>Đã gần ngày khởi hành. Vui lòng <a href="{{ route('contact') }}">liên hệ nhân viên</a> nếu cần hỗ trợ hủy.</p>
                @endif
            </details>
        </div>
        <aside class="order-sidebar">
            <section class="order-card order-finance"><span class="eyebrow">CHI PHÍ MINH BẠCH</span><h2>Tóm tắt chi phí đơn tour</h2>
                <dl><div><dt>Giá trước giảm</dt><dd>{{ \App\Services\TienHienThi::nghin($tour_booked->totalPrice + ($tour_booked->discountAmount ?? 0)) }}</dd></div>
                @if($tour_booked->couponCode ?? null)<div><dt>Mã {{ $tour_booked->couponCode }}</dt><dd>−{{ \App\Services\TienHienThi::nghin($tour_booked->discountAmount) }}</dd></div>@endif
                <div class="finance-total"><dt>Tổng giá trị đơn</dt><dd>{{ \App\Services\TienHienThi::nghin($tour_booked->totalPrice) }}</dd></div>
                <div><dt>Phương án thanh toán</dt><dd>{{ $fullPlan ? 'Toàn bộ 100%' : 'Đặt cọc 20%' }}</dd></div>
                @if(!$fullPlan)<div><dt>Tiền cọc yêu cầu</dt><dd>{{ \App\Services\TienHienThi::nghin($tour_booked->depositAmount ?? 0) }}</dd></div>@endif
                <div><dt>Đã được xác nhận</dt><dd>{{ \App\Services\TienHienThi::nghin($paidAmount) }}</dd></div>
                @if(!$closed && !$hasBankReview && !$tour_booked->transferReportedAt && $remainingAmount > 0)<div class="finance-pay-now"><dt>Cần thanh toán lần này</dt><dd>{{ \App\Services\TienHienThi::nghin($payNow) }}</dd></div>@endif
                <div class="finance-remaining"><dt>{{ $hasBankReview ? 'Chưa được xác nhận' : 'Còn thiếu' }}</dt><dd>{{ \App\Services\TienHienThi::nghin($remainingAmount) }}</dd></div></dl>
                @if($hasBankReview)<p>Đã phát hiện {{ \App\Services\TienHienThi::nghin($bankReviews->sum('amount')) }} cần đối soát, chưa cộng vào số tiền đã thu. Chờ kết quả trước khi chuyển thêm.</p>@endif
                <p class="order-badge payment-badge" data-state="{{ $paymentTone }}">{{ $paymentLabel }}</p>
                @if($tour_booked->paymentDate)<p class="order-payment-date">Ngày nhận tiền: {{ date('d/m/Y H:i', strtotime($tour_booked->paymentDate)) }}</p>@endif
                @if($tour_booked->depositDueAt && !$closed && ($fullPlan ? $tour_booked->paymentStatus !== 'y' : $tour_booked->depositStatus !== 'paid') && $tour_booked->paymentStatus !== 'y')<p class="order-deadline">{{ $fullPlan ? 'Hạn thanh toán' : 'Hạn xác nhận cọc' }}: {{ date('d/m/Y H:i', strtotime($tour_booked->depositDueAt)) }}</p>@endif
            </section>
        </aside>
    </div>
</main>
<script src="{{ asset('clients/assets/js/transfer-upload.js?v=20261010-2') }}" defer></script>
<script src="{{ asset('clients/assets/js/order-pastel.js?v=20260917') }}" defer></script>
<script src="{{ asset('clients/assets/js/payment-watch.js?v=1') }}" defer></script>
<link rel="stylesheet" href="{{ asset('clients/assets/css/passenger-suggestions.css?v=1') }}">
<script src="{{ asset('clients/assets/js/passenger-suggestions.js?v=1') }}" defer></script>
@include('clients.blocks.cuoi-trang-giao-dien')

<datalist id="profile-countries">@foreach(\App\Services\DanhMucNgonNgu::countries() as $country)<option value="{{ $country }}">@endforeach</datalist>
<datalist id="profile-languages">@foreach(\App\Services\DanhMucNgonNgu::languages() as $language)<option value="{{ $language }}">@endforeach</datalist>
