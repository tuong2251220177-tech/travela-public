@php
    $available = max(0, (int) ($tour->maxGuests ?? 30));
    $initialAdults = min(max(1, (int) request('numAdults', 1)), max(1, $available));
    $initialChildren = min(max(0, (int) request('numChildren', 0)), max(0, $available - $initialAdults));
@endphp
@include('clients.blocks.dau-trang-giao-dien', ['pageClass' => 'booking-page pastel-booking'])
<main id="main" class="shell checkout-main">
<nav class="page-breadcrumb" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a><span>/</span><a href="{{ route('tour-detail', ['id' => $tour->tourId]) }}">Chi tiết tour</a><span>/</span><span>Đặt tour</span></nav>
<div class="checkout-heading"><span class="eyebrow">THỦ TỤC ĐẶT CHỖ TRỰC TUYẾN</span><h1>Hoàn tất thông tin chuyến đi</h1><p>Kiểm tra thông tin để Travela chuẩn bị hành trình dành cho bạn.</p></div>
<ol class="checkout-steps" aria-label="Tiến trình đặt tour"><li aria-current="step"><span>1</span> Thông tin đặt tour</li><li><span>2</span> Tạo đơn & hướng dẫn thanh toán</li><li><span>3</span> Theo dõi xác nhận</li></ol>

<section class="checkout-content" aria-label="Thông tin đặt tour">
    {{-- <h1 class="text-center booking-header">Tổng Quan Về Chuyến Đi</h1> --}}

    <form action="{{ route('create-booking') }}" method="post" class="booking-container" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="bookingToken" value="{{ old('bookingToken', (string) \Illuminate\Support\Str::uuid()) }}">
        <input type="hidden" name="couponCode" id="applied-coupon" value="">
        <!-- Passenger Information -->
        <div class="booking-info">
            <section class="checkout-card"><h2 class="booking-header"><i class="far fa-id-card" aria-hidden="true"></i> Thông tin hành khách & người đại diện</h2><p class="section-caption">Thông tin người lớn đầu tiên được dùng để liên hệ về đơn đặt tour.</p>
            <p class="section-caption">Thông tin có sẵn trong tài khoản được điền sẵn. Bạn có thể bổ sung hoặc sửa nếu đặt hộ người khác.</p>
            <div class="booking__infor" id="passenger-information">
                <div class="passenger-card" data-passenger-index="0" data-passenger-type="adult">
                    <h3>Người lớn 1</h3>
                    <div class="form-group">
                        <label for="username">Họ và tên*</label>
                        <input type="text" id="username" placeholder="Nhập Họ và tên" name="fullName" autocomplete="name" value="{{ old('fullName', $bookingContact->fullName ?? '') }}" required>
                        <span class="error-message" id="usernameError"></span>
                    </div>

                    <div class="form-group">
                        <label for="email">Email*</label>
                        <input type="email" id="email" placeholder="support@example.com" name="email" autocomplete="email" value="{{ old('email', $bookingContact->email ?? '') }}" required>
                        <span class="error-message" id="emailError"></span>
                    </div>

                    <div class="form-group">
                        <label for="tel">Số điện thoại*</label>
                        <input type="tel" autocomplete="tel" id="tel" placeholder="Nhập số điện thoại liên hệ" name="tel" value="{{ old('tel', $bookingContact->phoneNumber ?? '') }}" required>
                        <span class="error-message" id="telError"></span>
                    </div>

                    <div class="form-group">
                        <label for="address">Địa chỉ*</label>
                        <input type="text" id="address" placeholder="Nhập địa chỉ liên hệ" name="address" autocomplete="street-address" value="{{ old('address', $bookingContact->address ?? '') }}" required>
                        <span class="error-message" id="addressError"></span>
                    </div><div class="form-group"><label>Quốc tịch</label><input name="nationality" list="passenger-countries" maxlength="100" placeholder="Chọn hoặc nhập quốc tịch khác"></div><div class="form-group"><label>Ngôn ngữ muốn sử dụng</label><input name="preferredLanguage" list="passenger-languages" maxlength="100" placeholder="Chọn hoặc nhập ngôn ngữ khác"></div><div class="form-group"><label>Loại giấy tờ</label><select class="passenger-document-select" name="documentType" aria-label="Loại giấy tờ hành khách"><option value="">Chưa cung cấp</option><option value="cccd">CCCD Việt Nam</option><option value="passport">Hộ chiếu</option></select></div><div class="form-group"><label>Số CCCD / hộ chiếu</label><input type="text" name="documentNumber" maxlength="30" autocomplete="off"><small>Khách Việt Nam: CCCD hoặc hộ chiếu; khách nước ngoài: hộ chiếu. Trẻ em chưa có giấy tờ được để trống và cần người đại diện liên hệ nhân viên xác nhận. Thông tin thiếu cần bổ sung trước khởi hành.</small>
                    </div>
                </div>
            </div>

            <template id="passenger-information-template">
                <div class="passenger-card" data-passenger-index="__INDEX__" data-passenger-type="__TYPE__">
                    <h3>__TYPE_LABEL__ __TYPE_NUMBER__</h3>
                    <div class="form-group">
                        <label for="passenger-full-name-__INDEX__">Họ và tên*</label>
                        <input type="text" id="passenger-full-name-__INDEX__" placeholder="Nhập Họ và tên"
                            name="passengers[__INDEX__][fullName]" required>
                    </div>
                    <div class="form-group">
                        <label for="passenger-email-__INDEX__">Email*</label>
                        <input type="email" id="passenger-email-__INDEX__" placeholder="support@example.com"
                            name="passengers[__INDEX__][email]" required>
                    </div>
                    <div class="form-group">
                        <label for="passenger-tel-__INDEX__">Số điện thoại*</label>
                        <input type="tel" id="passenger-tel-__INDEX__" placeholder="Nhập số điện thoại liên hệ"
                            name="passengers[__INDEX__][tel]" required>
                    </div>
                    <div class="form-group">
                        <label for="passenger-address-__INDEX__">Địa chỉ*</label>
                        <input type="text" id="passenger-address-__INDEX__" placeholder="Nhập địa chỉ liên hệ"
                            name="passengers[__INDEX__][address]" required>
                    </div><div class="form-group"><label>Quốc tịch</label><input name="passengers[__INDEX__][nationality]" list="passenger-countries" maxlength="100" placeholder="Chọn hoặc nhập quốc tịch khác"></div><div class="form-group"><label>Ngôn ngữ muốn sử dụng</label><input name="passengers[__INDEX__][preferredLanguage]" list="passenger-languages" maxlength="100" placeholder="Chọn hoặc nhập ngôn ngữ khác"></div><div class="form-group"><label>Loại giấy tờ</label><select class="passenger-document-select" name="passengers[__INDEX__][documentType]" aria-label="Loại giấy tờ hành khách"><option value="">Chưa cung cấp</option><option value="cccd">CCCD Việt Nam</option><option value="passport">Hộ chiếu</option></select></div><div class="form-group"><label>Số CCCD / hộ chiếu</label><input type="text" name="passengers[__INDEX__][documentNumber]" maxlength="30" autocomplete="off"><small>Khách Việt Nam: CCCD hoặc hộ chiếu; khách nước ngoài: hộ chiếu. Trẻ em chưa có giấy tờ được để trống và cần người đại diện liên hệ nhân viên xác nhận. Thông tin thiếu cần bổ sung trước khởi hành.</small>
                    </div>
                </div>
            </template>


            <!-- Passenger Details -->
            </section>
            <section class="checkout-card">
                <h2 class="booking-header"><i class="fas fa-bus" aria-hidden="true"></i> Phương tiện di chuyển</h2>
                <p class="section-caption">Chọn xe cho cả nhóm. Phụ thu được cập nhật ngay trong tổng tiền.</p>
                <select id="transport-option" name="transportOptionId" hidden aria-hidden="true" tabindex="-1">
                    <option value="0" data-fee="0" data-unit="person">Phương tiện tiêu chuẩn — Đã gồm trong giá tour</option>
                    @foreach(($transportOptions ?? collect()) as $option)
                    <option value="{{ $option->id }}" data-fee="{{ $option->surcharge }}" data-unit="{{ $option->chargeUnit }}">{{ $option->name }} — +{{ \App\Services\TienHienThi::nghin($option->surcharge) }}/{{ $option->chargeUnit === 'person' ? 'khách' : 'đơn' }}</option>
                    @endforeach
                </select>
                <fieldset class="transport-choices" aria-describedby="transport-help">
                    <legend>Chọn phương tiện</legend>
                    <label class="transport-choice">
                        <input type="radio" name="transport-choice" value="0" checked>
                        <span class="transport-choice-body">
                            <span class="transport-choice-check" aria-hidden="true">✓</span>
                            <img src="{{ asset('clients/assets/images/phuong-tien/xe-tieu-chuan.svg') }}" alt="Xe tiêu chuẩn màu trắng — ảnh minh họa" width="602" height="451" loading="lazy">
                            <span class="transport-choice-info"><strong>Xe tiêu chuẩn</strong><span class="transport-choice-price">Đã gồm trong giá tour</span><small>Ảnh minh họa</small></span>
                        </span>
                    </label>
                    @foreach(($transportOptions ?? collect()) as $option)
                    <label class="transport-choice">
                        <input type="radio" name="transport-choice" value="{{ $option->id }}">
                        <span class="transport-choice-body">
                            <span class="transport-choice-check" aria-hidden="true">✓</span>
                            @if(!empty($option->imagePath))
                            <img src="{{ asset('uploads/transport/'.$option->imagePath) }}" alt="{{ $option->name }}" width="940" height="788" loading="lazy">
                            @else
                            <span class="transport-choice-placeholder"><i class="fas fa-bus" aria-hidden="true"></i></span>
                            @endif
                            <span class="transport-choice-info"><strong>{{ $option->name }}</strong><span class="transport-choice-price">+{{ \App\Services\TienHienThi::nghin($option->surcharge) }}<small>/{{ $option->chargeUnit === 'person' ? 'khách' : 'đơn' }}</small></span><small>Phụ thu ngoài giá tour</small></span>
                        </span>
                    </label>
                    @endforeach
                </fieldset>
                <p id="transport-help" class="section-caption">Phụ thu theo khách tính cho cả người lớn và trẻ em. Các đoàn được xếp theo loại phương tiện đã chọn. Mã giảm giá chỉ áp dụng trên giá tour, không giảm phụ thu phương tiện.</p>
                <fieldset class="pickup-service" aria-describedby="pickup-service-help">
                    <legend>Di chuyển đến điểm tập trung</legend>
                    <p id="pickup-service-help" class="section-caption">Chọn cách bạn đến điểm đón để Travela hỗ trợ hành trình phù hợp.</p>
                    <div class="pickup-service-choices">
                        <label class="pickup-service-choice">
                            <input type="radio" name="pickupMode" value="self" @checked(old('pickupMode', 'self') !== 'private')>
                            <span class="pickup-service-card">
                                <span class="pickup-service-icon"><i class="fas fa-map-marker-alt" aria-hidden="true"></i></span>
                                <span class="pickup-service-check" aria-hidden="true">✓</span>
                                <strong>Tự đến điểm đón</strong>
                                <span>Bạn chủ động phương tiện và chi phí đến điểm tập trung của tour.</span>
                                <small>Không đặt thêm dịch vụ</small>
                            </span>
                        </label>
                        <label class="pickup-service-choice">
                            <input type="radio" name="pickupMode" value="private" aria-controls="private-pickup-fields" @checked(old('pickupMode') === 'private')>
                            <span class="pickup-service-card">
                                <span class="pickup-service-icon"><i class="fas fa-car" aria-hidden="true"></i></span>
                                <span class="pickup-service-check" aria-hidden="true">✓</span>
                                <strong>Hỗ trợ đón miễn phí</strong>
                                <span>Đón tại địa chỉ gần điểm tập trung đầu tiên của tour, tùy khả năng xe tiếp cận.</span>
                                <small>Trong {{ config('pickup.radius_km', 5) }} km · Chờ xác nhận</small>
                            </span>
                        </label>
                    </div>
                    <div id="private-pickup-fields" class="pickup-service-fields">
                        <p class="section-caption"><strong>Phạm vi hỗ trợ:</strong> tối đa {{ config('pickup.radius_km', 5) }} km theo đường xe chạy từ điểm tập trung đầu tiên: {{ $tour->pickupPoint ?: '(đang cập nhật)' }}. Ngoài phạm vi này, bạn tự di chuyển đến điểm tập trung.</p>
                        <div class="pickup-service-fields-heading"><strong>Thông tin đón miễn phí</strong><span>Travela sẽ liên hệ xác nhận khả năng phục vụ.</span></div>
                        <div class="pickup-service-fields-grid">
                        <div>
                        <label for="pickup-address">Địa chỉ cần đón (kèm thành phố)</label>
                        <input id="pickup-address" name="pickupAddress" class="form-control" maxlength="500" value="{{ old('pickupAddress') }}" placeholder="Số nhà / tên khách sạn, đường, phường, thành phố">
                        <small>Ghi địa chỉ cụ thể; nếu ở sân bay, ghi tên sân bay, nhà ga và cổng đón. Không chỉ ghi “sân bay” hoặc “khách sạn”.</small>
                        <label for="pickup-map-url">Vị trí Google Maps (không bắt buộc)</label>
                        <input id="pickup-map-url" name="pickupMapUrl" type="url" class="form-control" maxlength="1000" value="{{ old('pickupMapUrl') }}" placeholder="https://maps.app.goo.gl/…">
                        <small>Mở đúng vị trí trên Google Maps → Chia sẻ → Sao chép liên kết và dán vào đây.</small>
                        </div><div>
                        <label for="pickup-guests">Số khách cần đón</label>
                        <input id="pickup-guests" name="pickupGuests" type="number" min="1" max="200" class="form-control" value="{{ old('pickupGuests', 1) }}">
                        </div></div>
                        <div>
                            <div><label for="pickup-phone">Số điện thoại liên hệ đón</label><input id="pickup-phone" type="tel" name="pickupPhone" class="form-control" maxlength="20" value="{{ old('pickupPhone', old('tel')) }}" placeholder="Dùng số của người đại diện nếu để trống"></div>
                            @php
                                $pickupDeparture = \Carbon\Carbon::parse($tour->startDate);
                                $pickupSuggestion = $pickupDeparture->copy()->subMinutes(30);
                            @endphp
                            <div id="pickup-time-picker" data-min="{{ now()->format('Y-m-d\TH:i') }}" data-max="{{ $pickupDeparture->format('Y-m-d\TH:i') }}">
                                <strong>Tour khởi hành: {{ $pickupDeparture->format('d/m/Y') }}{{ $pickupDeparture->format('H:i') !== '00:00' ? ' lúc '.$pickupDeparture->format('H:i') : ' · Giờ khởi hành đang chờ xác nhận' }}</strong>
                                <p>Giờ đón mong muốn (không bắt buộc). Chọn theo thứ tự <strong>ngày → tháng → năm → giờ</strong>, theo giờ Việt Nam.</p>
                                <div style="display:flex;gap:8px;flex-wrap:wrap">
                                    <select class="form-control" id="pickup-day" aria-label="Ngày đón" style="width:auto"><option value="">Ngày</option></select>
                                    <select class="form-control" id="pickup-month" aria-label="Tháng đón" style="width:auto"><option value="">Tháng</option></select>
                                    <select class="form-control" id="pickup-year" aria-label="Năm đón" style="width:auto"><option value="">Năm</option></select>
                                    <input class="form-control" id="pickup-clock" type="time" aria-label="Giờ đón" style="width:auto">
                                </div>
                                <input id="pickup-requested-at" type="hidden" name="pickupRequestedAt" value="{{ old('pickupRequestedAt') }}">
                                @if($pickupDeparture->format('H:i') !== '00:00' && $pickupSuggestion->isFuture())
                                    <button type="button" class="btn btn-light" id="pickup-suggest" data-value="{{ $pickupSuggestion->format('Y-m-d\TH:i') }}">Gợi ý: {{ $pickupSuggestion->format('d/m/Y H:i') }} (trước khởi hành 30 phút)</button>
                                @endif
                                <p><small>Chỉ chọn thời gian sau hiện tại và không muộn hơn lúc khởi hành. Để trống nếu cần Travela tư vấn; giờ đón chính thức sẽ được xác nhận sau.</small></p>
                                <button type="button" class="btn btn-light" id="pickup-time-clear">Để Travela tư vấn giờ đón</button>
                            </div>
                        </div>
                        <label for="pickup-note">Ghi chú (giờ đến, chuyến bay, hành lý…)</label>
                        <textarea id="pickup-note" name="pickupNote" maxlength="1000" rows="3" class="form-control" placeholder="Giờ đến dự kiến, mã chuyến bay hoặc yêu cầu hỗ trợ…">{{ old('pickupNote') }}</textarea>
                        <p class="pickup-service-notice"><i class="fas fa-info-circle" aria-hidden="true"></i><span>Đón miễn phí một chiều, tùy đường xe tiếp cận và lịch trình đoàn; không phải xe riêng cho nhóm. Gửi yêu cầu chưa có nghĩa là đã có xe đón. Theo dõi xác nhận giờ đón trong chi tiết đơn.</span></p>
                    </div>
                </fieldset>
                <script>
                    (() => {
                        const modes = document.querySelectorAll('input[name="pickupMode"]');
                        const fields = document.getElementById('private-pickup-fields');
                        const update = () => {
                            fields.hidden = !document.querySelector('input[name="pickupMode"][value="private"]').checked;
                            fields.querySelectorAll('input, textarea, select, button').forEach(input => { input.disabled = fields.hidden; input.required = !fields.hidden && ['pickupAddress', 'pickupGuests'].includes(input.name); });
                        };
                        const phone = document.getElementById('pickup-phone');
                        const primaryPhone = document.getElementById('tel');
                        let customPhone = phone.value !== '';
                        phone.addEventListener('input', () => { customPhone = phone.value !== ''; });
                        primaryPhone.addEventListener('input', () => { if (!customPhone) phone.value = primaryPhone.value; });
                        if (!customPhone) phone.value = primaryPhone.value;
                        modes.forEach(mode => mode.addEventListener('change', update)); update();
                    })();
                </script>
                <script src="{{ asset('clients/assets/js/pickup-time-picker.js') }}"></script>
                <div class="booking-pickup-preview" id="booking-pickup-preview" data-url="{{ route('booking.pickup-preview') }}" aria-live="polite">
                    <strong><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Điểm đón của tour</strong>
                    <p id="booking-pickup-point">Đang kiểm tra điểm đón…</p>
                    <p id="booking-pickup-time"></p>
                    <a id="booking-pickup-map" target="_blank" rel="noopener noreferrer" hidden>Xem điểm đón trên bản đồ ↗</a>
                    <small>Xe đã chọn phục vụ hành trình tour. Bạn tự đến điểm tập trung hoặc gửi yêu cầu hỗ trợ đón miễn phí ở trên và chờ xác nhận.</small>
                    <small>Các phương tiện của tour đón khách tại địa điểm này. Giờ tập trung và hướng dẫn viên được cập nhật trong chi tiết đơn.</small>
                </div>
                <script src="{{ asset('clients/assets/js/diem-don-du-kien.js?v=20260930') }}" defer></script>
            </section>
            <section class="checkout-card"><h2 class="booking-header"><i class="fas fa-user-friends" aria-hidden="true"></i> Số lượng hành khách & danh sách đoàn</h2><p class="section-caption">Chọn số khách. Với đoàn từ 3 người, hãy tải mẫu Excel và gửi lại danh sách đã điền.</p>

            <div class="booking__quantity">
                <div class="form-group quantity-selector">
                    <label for="numAdults">Người lớn</label>
                    <div class="input__quanlity">
                        <button type="button" class="quantity-btn">-</button>
                        <input type="number" class="quantity-input" value="{{ $initialAdults }}" min="1" id="numAdults"
                            name="numAdults" data-price-adults="{{ $tour->priceAdult }}" readonly>
                        <button type="button" class="quantity-btn">+</button>
                    </div>
                </div>

                <div class="form-group quantity-selector">
                    <label for="numChildren">Trẻ em</label>
                    <div class="input__quanlity">
                        <button type="button" class="quantity-btn">-</button>
                        <input type="number" class="quantity-input" value="{{ $initialChildren }}" min="0" id="numChildren"
                            name="numChildren" data-price-children="{{ $tour->priceChild }}" readonly>
                        <button type="button" class="quantity-btn">+</button>
                    </div>
                </div>
            </div>
                <div id="passenger-excel-import" class="passenger-excel-import" data-preview-url="{{ route('booking.passenger-preview') }}" data-template-url="{{ route('booking.passenger-template') }}" style="display:none;">
                    <strong>Đặt từ 3 hành khách</strong>
                    <p>Tải mẫu .xlsx, giữ đúng 1 sheet và 10 cột theo mẫu, không đổi tiêu đề, STT hoặc loại khách. Điền đủ số khách đã chọn rồi lưu dạng .xlsx hoặc CSV UTF-8 (tối đa 2 MB). Trẻ em có thể dùng email, số điện thoại và địa chỉ của người giám hộ.</p>
                    <a id="download-passenger-template" class="booking-btn" href="#" download>Tải mẫu Excel</a>
                    <label for="passenger-file">File Excel đã điền</label>
                    <p id="passenger-file-help"><strong>Chỉ nhận 2 loại file: Excel (.xlsx) và CSV UTF-8 (.csv).</strong> Dung lượng tối đa 2 MB.</p>
                    <input type="file" id="passenger-file" name="passenger_file" accept=".xlsx,.csv" aria-describedby="passenger-file-help passenger-file-status" />
                    <div id="passenger-file-preview" style="overflow-x:auto" aria-live="polite"></div>
                    <small id="passenger-file-status" role="status"></small>
                </div>


</section><section class="checkout-card checkout-payment" aria-label="Thanh toán và xác nhận">
            <!-- Payment Method -->
            <h2 class="booking-header">Phương thức thanh toán</h2>
            <p class="deposit-notice" id="payment-terms">Hạn cọc: trong vòng 48 giờ sau khi đặt tour, không muộn hơn thời điểm khởi hành. Đơn chưa thanh toán quá hạn sẽ bị hủy. Nếu đã chuyển khoản, báo cho nhân viên trong chi tiết đơn để đối chiếu.</p>
            <input type="hidden" id="payment-plan" name="paymentPlan" value="deposit">
            <fieldset class="payment-plan-choices">
                <legend>Bạn muốn thanh toán bao nhiêu?</legend>
                <label class="payment-plan-choice">
                    <input type="radio" name="payment-plan-choice" value="deposit" checked>
                    <span class="payment-plan-card">
                        <span class="payment-plan-heading"><strong>Đặt cọc 20%</strong><span class="payment-plan-check" aria-hidden="true">✓</span></span>
                        <span class="payment-plan-price" id="payment-deposit-price">0 ₫</span>
                        <span class="payment-plan-description">Trả trước để giữ chỗ, thanh toán phần còn lại sau.</span>
                    </span>
                </label>
                <label class="payment-plan-choice">
                    <input type="radio" name="payment-plan-choice" value="full">
                    <span class="payment-plan-card">
                        <span class="payment-plan-heading"><strong>Thanh toán toàn bộ</strong><span class="payment-plan-check" aria-hidden="true">✓</span></span>
                        <span class="payment-plan-price" id="payment-full-price">0 ₫</span>
                        <span class="payment-plan-description">Trả 100% giá trị đơn trong một lần.</span>
                    </span>
                </label>
            </fieldset>
            <p class="payment-plan-due"><span>Thanh toán lần này</span><strong id="payment-now-amount">0 ₫</strong></p>
            <p><small>Trạng thái thanh toán được cập nhật sau khi nhân viên đối chiếu tiền thực nhận.</small></p>

            <label class="payment-option">
                <input type="radio" name="payment" value="office-payment" required>
                <img src="{{ asset('clients/assets/images/contact/icon.svg') }}" alt="Office Payment">
                Thanh toán tại văn phòng
            </label>

            <label class="payment-option">
                <input type="radio" name="payment" value="bank-transfer" required>
                <i class="fas fa-qrcode bank-payment-icon" aria-hidden="true"></i>
                Chuyển khoản ngân hàng / Quét VietQR
            </label>





            <div id="bank-transfer-info" class="bank-transfer-box" style="display:none; margin-top:18px;">
                <h3>Thanh toán QR sau khi giữ chỗ</h3>
                <p>Bấm “Xác nhận đặt tour” để kiểm tra chỗ và tạo đơn. Mã QR với số tiền chính xác và nội dung riêng cho đơn sẽ xuất hiện ở trang tiếp theo.</p>
                <p>Chưa chuyển tiền ở bước này. Sau khi chuyển khoản, gửi ảnh biên lai tại trang chi tiết đơn để đối chiếu.</p>
            </div>
            <input type="hidden" name="payment_hidden" id="payment_hidden">
            <!-- Privacy Agreement Section -->
            <div class="privacy-section">
                <p>Bằng cách xác nhận đặt tour, khách hàng đồng ý rằng các điều kiện điều khoản
                    này sẽ được áp dụng. Vui lòng đọc kỹ điều kiện điều khoản trước khi lựa chọn sử dụng dịch vụ của
                    Travela.</p>
                <div class="privacy-checkbox">
                    <input type="checkbox" id="agree" name="agree" required>
                    <label for="agree">Tôi đã đọc và đồng ý với <a href="#payment-terms">Điều khoản thanh
                            toán</a></label>
                </div>
            </div>

                <button type="submit" class="booking-btn btn-submit-booking">Xác nhận đặt tour <span aria-hidden="true">↗</span></button>
                <p class="booking-submit-caption">Tạo đơn trước, thanh toán theo hướng dẫn ở bước tiếp theo. Yêu cầu đón miễn phí cần được Travela xác nhận.</p>

                <button type="button" id="btn-momo-payment" class="booking-btn" style="display: none;"
                    data-urlmomo = "{{ route('createMomoPayment') }}">Thanh toán với Momo <img src="{{ asset('clients/assets/images/booking/icon-thanh-toan-momo.svg') }}" alt="" style="width: 10%"></button>

</section><div class="checkout-help"><i class="fas fa-headset" aria-hidden="true"></i><div><strong>Cần hỗ trợ đặt tour?</strong><p>Kiểm tra kỹ thông tin trước khi xác nhận. <a href="{{ route('contact') }}">Liên hệ Travela</a></p></div></div></div>

        <!-- Order Summary -->
        <div class="booking-summary">
            <h2 class="summary-heading">Tóm tắt hành trình</h2>
            @php
                $summaryImage = data_get($tour->images, '0') ?: 'clients/assets/images/widgets/tour1.svg';
                $summaryImageUrl = str_contains($summaryImage, '/') ? asset($summaryImage) : asset('admin/assets/images/gallery-tours/' . $summaryImage);
            @endphp
            <img class="checkout-tour-image" src="{{ $summaryImageUrl }}" alt="{{ $tour->title }}" width="480" height="260">

            <div class="summary-section">
                <div class="summary-tour-details">
                    <small>MÃ TOUR · {{ $tour->tourId }}</small>
                    <input type="hidden" name="tourId" id="tourId" value="{{ $tour->tourId }}">
                    <h5 class="widget-title">{{ $tour->title }}</h5>
                    <p class="summary-date-range">{{ date('d/m/Y', strtotime($tour->startDate)) }} → {{ date('d/m/Y', strtotime($tour->endDate)) }}</p>
                    <p class="quantityAvailable">Tối đa {{ $tour->maxGuests }} khách / đoàn. Đoàn đầy sẽ mở đoàn tiếp theo.</p>
                </div>

                <div class="order-summary" aria-live="polite">
                    <div class="summary-item">
                        <span>Người lớn:</span>
                        <div>
                            <span class="quantity__adults">1</span>
                            <span>X</span>
                            <span class="total-price">0 ₫</span>
                        </div>
                    </div>
                    <div class="summary-item">
                        <span>Trẻ em:</span>
                        <div>
                            <span class="quantity__children">0</span>
                            <span>X</span>
                            <span class="total-price">0 ₫</span>
                        </div>
                    </div>
                    <div class="summary-item">
                        <span>Giảm giá:</span>
                        <div>
                            <span class="total-price">0 ₫</span>
                        </div>
                    </div>
                    <div class="summary-item"><span>Phụ thu phương tiện:</span><span id="transport-total">0 ₫</span></div>
                    <div class="summary-item total-price">
                        <span>Tổng cộng:</span>
                        <span>0 ₫</span>
                        <input type="hidden" class="totalPrice" name="totalPrice" value="">
                    </div>
                    <div class="summary-deposit"><span>Cọc 20% nếu chọn trả trước</span><strong class="deposit-price">0 ₫</strong></div>
                </div>
                <div class="order-coupon" data-url="{{ route('booking.coupon-preview') }}" data-clear-url="{{ route('booking.coupon-clear') }}">
                    <input type="text" aria-label="Mã giảm giá" placeholder="Mã giảm giá" style="width: 65%;">
                    <button type="button" style="width: 30%" class="booking-btn btn-coupon">Áp dụng</button>
                </div>

                <div id="paypal-button-container"></div>
                <details class="summary-coupons"><summary>Xem mã giảm giá gợi ý</summary>@include('clients.blocks.goi-y-ma-giam-gia')</details>

            </div>
        </div>
    </form>
</section>


</main>
<script src="{{ asset('clients/assets/js/booking-layout.js?v=20261108-summary') }}" defer></script>
@include('clients.blocks.cuoi-trang-giao-dien', ['bookingScripts' => true])

<datalist id="passenger-countries">@foreach(\App\Services\DanhMucNgonNgu::countries() as $country)<option value="{{ $country }}">@endforeach</datalist>
<datalist id="passenger-languages">@foreach(\App\Services\DanhMucNgonNgu::languages() as $language)<option value="{{ $language }}">@endforeach</datalist>
