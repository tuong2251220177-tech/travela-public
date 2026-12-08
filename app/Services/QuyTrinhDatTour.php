<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuyTrinhDatTour
{
    private function reject(string $message): void
    {
        throw ValidationException::withMessages(['booking' => $message]);
    }

    public function create(int $userId, array $data, array $passengers): object
    {
        return $this->persist($userId, $data, $passengers);
    }

    public function createPrivate(int $userId, array $data, array $passengers, int $total, int $requestId): object
    {
        return $this->persist($userId, $data, $passengers, $total, $requestId);
    }

    private function persist(int $userId, array $data, array $passengers, ?int $quotedTotal = null, ?int $requestId = null): object
    {
        return DB::transaction(function () use ($userId, $data, $passengers, $quotedTotal, $requestId) {
            // Serialize reservations for the same tour; never trust browser prices or payment flags.
            $tour = DB::table('tbl_tours')->where('tourId', $data['tourId'])->lockForUpdate()->first();
            $key = hash('sha256', $userId . ':' . $data['bookingToken']);
            $existing = DB::table('tbl_booking')->where('requestKey', $key)->first();
            if ($existing) {
                $existing->wasRecentlyCreated = false;
                return $existing;
            }
            if (!$tour || !$tour->availability || !$tour->startDate || Carbon::parse($tour->startDate)->lte(now())) {
                $this->reject('Tour đã khởi hành hoặc không còn nhận đặt chỗ.');
            }
            if (($tour->privateRequestId ?? null) !== null) {
                $quote = DB::table('tbl_private_tour_requests')->where('id', $requestId)->where('userId', $userId)->first();
                if (!$quote || (int) $tour->privateRequestId !== $requestId || $quote->status !== 'quoted'
                    || (int) $quote->quoteTotal !== $quotedTotal || Carbon::parse($quote->expiresAt)->lte(now())
                    || (int) $quote->numAdults !== (int) $data['numAdults'] || (int) $quote->numChildren !== (int) $data['numChildren']) {
                    $this->reject('Lịch trình riêng chỉ dành cho khách đã nhận báo giá.');
                }
            } elseif ($requestId !== null || $quotedTotal !== null) {
                $this->reject('Không thể áp dụng báo giá riêng cho tour ghép.');
            }
            $count = (int) $data['numAdults'] + (int) $data['numChildren'];
            if ($count < 1 || count($passengers) !== $count) {
                $this->reject('Số hành khách không hợp lệ. Vui lòng kiểm tra danh sách.');
            }
            $transport = $requestId !== null
                ? ['transportOptionId' => null, 'transportName' => 'Theo báo giá tour riêng', 'transportFee' => 0]
                : app(PhuongTienTour::class)->price((int) $tour->tourId, (int) ($data['transportOptionId'] ?? 0), $count, true);
            $groupNumber = app(NhomTour::class)->allocate($tour, $count, $transport['transportOptionId']);
            $subtotal = (int) $data['numAdults'] * (float) $tour->priceAdult + (int) $data['numChildren'] * (float) $tour->priceChild;
            $coupon = $requestId !== null ? '' : strtoupper(trim($data['couponCode'] ?? ''));
            $discount = app(DichVuMaGiamGia::class)->discount($coupon, (int) round($subtotal), true, $userId);
            $total = $quotedTotal ?? round($subtotal - $discount + $transport['transportFee']);
            if ($total <= 0) $this->reject('Giá tour chưa hợp lệ. Vui lòng liên hệ nhân viên.');
            $primary = $passengers[0];
            $paymentPlan = $data['paymentPlan'] ?? 'deposit';
            if (!in_array($paymentPlan, ['deposit', 'full'], true)) $this->reject('Lựa chọn thanh toán không hợp lệ.');
            $id = DB::table('tbl_booking')->insertGetId($transport + [
                'requestKey' => $key, 'tourId' => $tour->tourId, 'userId' => $userId, 'groupNumber' => $groupNumber,
                'fullName' => $primary['fullName'], 'email' => $primary['email'],
                'phoneNumber' => $primary['tel'], 'address' => $primary['address'],
                'numAdults' => $data['numAdults'], 'numChildren' => $data['numChildren'],
                'totalPrice' => $total, 'depositAmount' => round($total * 0.2),
                'paymentPlan' => $paymentPlan,
                'couponCode' => $coupon ?: null, 'discountAmount' => $discount,
                'depositDueAt' => min(now()->addHours(48), Carbon::parse($tour->startDate)),
                'depositStatus' => 'pending', 'bookingDate' => now(), 'bookingStatus' => 'p',
            ]);
            foreach ($passengers as $index => $passenger) {
                $passenger = DanhMucNgonNgu::passenger($passenger);
                $passenger = array_merge($passenger, GiayToHanhKhach::validate($passenger));
                $languageData = [];
                foreach (['nationality','preferredLanguage','documentType','documentNumber'] as $field) {
                    $value = $passenger[$field] ?? null;
                    validator([$field=>$value], [$field=>'nullable|string|max:100'])->validate();
                    if (\Illuminate\Support\Facades\Schema::hasColumn('tbl_booking_passengers',$field)) $languageData[$field] = $value;
                    elseif (!empty($value)) throw \Illuminate\Validation\ValidationException::withMessages(['passengers'=>'Cần cập nhật database thông tin ngôn ngữ hành khách.']);
                }
                DB::table('tbl_booking_passengers')->insert(array_merge($languageData, [
                    'bookingId' => $id, 'passengerNumber' => $index + 1,
                    'passengerType' => $index < $data['numAdults'] ? 'adult' : 'child',
                    'fullName' => $passenger['fullName'], 'email' => $passenger['email'],
                    'phoneNumber' => $passenger['tel'], 'address' => $passenger['address'],
                    'created_at' => now(), 'updated_at' => now(),
                ]));
            }
            DB::table('tbl_checkout')->insert([
                'bookingId' => $id, 'paymentMethod' => $data['payment'], 'amount' => $total,
                'paymentStatus' => 'n', 'transactionId' => null, 'paymentDate' => null,
            ]);
            $booking = DB::table('tbl_booking')->where('bookingId', $id)->first();
            if (($data['pickupMode'] ?? 'self') === 'private') {
                $pickupData = validator($data, ['pickupAddress' => 'required|string|max:500', 'pickupGuests' => 'required|integer|min:1|max:'.$count, 'pickupNote' => 'nullable|string|max:1000', 'pickupMapUrl' => ['nullable','string','max:1000',new \App\Rules\PickupMapUrl()]])->validate();
                $contact = validator($data, ['pickupPhone' => ['nullable', 'regex:/^\+?[0-9 ()-]{9,20}$/'], 'pickupRequestedAt' => 'nullable|date|after:now|before_or_equal:'.$tour->startDate], [
                    'pickupRequestedAt.after' => 'Giờ đón mong muốn phải sau thời điểm hiện tại. Vui lòng chọn lại hoặc để trống để được tư vấn.',
                    'pickupRequestedAt.date' => 'Giờ đón mong muốn không hợp lệ. Vui lòng chọn lại ngày, giờ hoặc để trống để được tư vấn.',
                    'pickupRequestedAt.before_or_equal' => 'Giờ đón mong muốn phải trước hoặc bằng giờ khởi hành tour. Vui lòng chọn lại hoặc để trống để được tư vấn.',
                ])->validate();
                DB::table('tbl_private_pickups')->insert(['bookingId' => $id, 'mapUrl' => $pickupData['pickupMapUrl'] ?? null, 'address' => trim($pickupData['pickupAddress']), 'guests' => $pickupData['pickupGuests'], 'note' => $pickupData['pickupNote'] ?? null, 'contactPhone' => $contact['pickupPhone'] ?? $primary['tel'], 'requestedAt' => empty($contact['pickupRequestedAt']) ? null : Carbon::parse($contact['pickupRequestedAt']), 'created_at' => now(), 'updated_at' => now()]);
            }
            $booking->wasRecentlyCreated = true;
            if (($data['pickupMode'] ?? 'self') === 'private') DB::table('tbl_private_pickups')->where('bookingId', $id)->update(['freeLocal'=>true,'radiusKm'=>config('pickup.radius_km', 5), 'originPoint'=>$tour->pickupPoint ?? null]);
            ThongBaoQuanTri::send($id, 'Có đơn đặt tour mới', 'Khách vừa tạo đơn. Mở chi tiết để xem hành khách và phương thức thanh toán.');
            if (($data['pickupMode'] ?? 'self') === 'private') ThongBaoQuanTri::send($id, 'Có yêu cầu đón miễn phí', 'Kiểm tra khoảng cách theo đường xe chạy từ điểm tập trung đầu tiên của tour và xác nhận giờ đón.');
            return $booking;
        }, 3);
    }

    private function lockedBooking(int $id): object
    {
        $booking = DB::table('tbl_booking')->where('bookingId', $id)->lockForUpdate()->first();
        abort_unless($booking, 404);
        return $booking;
    }

    public function reportTransfer(int $id, int $userId): void
    {
        DB::transaction(function () use ($id, $userId) {
            $booking = $this->lockedBooking($id);
            abort_unless((int) $booking->userId === $userId, 404);
            $checkout = DB::table('tbl_checkout')->where('bookingId', $id)->first();
            if (!$checkout || $checkout->paymentMethod !== 'bank-transfer' || in_array($booking->bookingStatus, ['c', 'f'])) $this->reject('Đơn này không thể báo chuyển khoản.');
            if ($checkout->paymentStatus === 'y' || $booking->transferReportedAt) return;
            DB::table('tbl_booking')->where('bookingId', $id)->update(['transferReportedAt' => now(), 'bookingStatus' => $booking->bookingStatus === 'y' ? 'y' : 'b']);
        }, 3);
    }

    public function requestCancellation(int $id, int $userId, string $reason): void
    {
        DB::transaction(function () use ($id, $userId, $reason) {
            $booking = $this->lockedBooking($id);
            abort_unless((int) $booking->userId === $userId, 404);
            if ($booking->cancelStatus === 'pending') return;
            if (in_array($booking->bookingStatus, ['c', 'f'])) $this->reject('Đơn đã kết thúc hoặc đã hủy.');
            $start = DB::table('tbl_tours')->where('tourId', $booking->tourId)->value('startDate');
            if (!$start || Carbon::parse($start)->lt(now()->addDays(7))) $this->reject('Yêu cầu hủy trực tuyến cần gửi trước ngày đi ít nhất 7 ngày. Vui lòng liên hệ nhân viên.');
            DB::table('tbl_booking')->where('bookingId', $id)->update([
                'cancelStatus' => 'pending', 'cancelReason' => $reason, 'cancelRequestedAt' => now(),
                'cancelNote' => null, 'cancelReviewedAt' => null,
            ]);
            ThongBaoQuanTri::send($id, 'Khách yêu cầu hủy tour', 'Mở đơn để xem lý do và xử lý yêu cầu hủy.');
        }, 3);
    }

    public function reviewCancellation(int $id, bool $approve, string $note): void
    {
        DB::transaction(function () use ($id, $approve, $note) {
            $booking = $this->lockedBooking($id);
            if ($booking->cancelStatus !== 'pending') $this->reject('Yêu cầu đã được xử lý hoặc không tồn tại.');
            if (in_array($booking->bookingStatus, ['c', 'f'])) $this->reject('Đơn đã kết thúc hoặc đã hủy.');
            $changes = ['cancelStatus' => $approve ? 'approved' : 'rejected', 'cancelNote' => $note, 'cancelReviewedAt' => now()];
            if ($approve) {
                $changes['bookingStatus'] = 'c';
                $paid = DB::table('tbl_checkout')->where('bookingId', $id)->value('paymentStatus') === 'y';
                $changes['refundStatus'] = ($paid || ($booking->amountPaid ?? 0) > 0 || $booking->transferReportedAt) ? 'pending' : null;
            }
            DB::table('tbl_booking')->where('bookingId', $id)->update($changes);
            ThongBaoDonTour::send($booking, $approve ? 'Yêu cầu hủy tour đã được chấp thuận' : 'Yêu cầu hủy tour chưa được chấp thuận', 'Mở chi tiết đơn để xem phản hồi và tình trạng xử lý hoàn tiền, nếu có.');
            LichSuXuLy::record($id, 'Xử lý yêu cầu hủy', (array) $booking, $changes);
        }, 3);
    }

    public function receiveMoney(int $id): void
    {
        DB::transaction(function () use ($id) {
            $booking = $this->lockedBooking($id);
            if (in_array($booking->bookingStatus, ['c', 'f'])) $this->reject('Không thể xác nhận tiền cho đơn đã hủy hoặc hoàn thành.');
            $checkout = DB::table('tbl_checkout')->where('bookingId', $id)->first();
            abort_unless($checkout, 404);
            if ($checkout->paymentStatus === 'y') return;
            $this->recordPayment($id, (int) $booking->totalPrice - (int) $booking->amountPaid,
                $checkout->paymentMethod, (string) session('admin', 'system'), '', 'Ghi nhận toàn bộ số tiền còn lại', (string) \Illuminate\Support\Str::uuid());
        }, 3);
    }

    public function recordPayment(int $id, int $amount, string $method, string $staff, string $reference, string $note, string $token, bool $isDemo = false): void
    {
        DB::transaction(function () use ($id, $amount, $method, $staff, $reference, $note, $token, $isDemo) {
            $booking = $this->lockedBooking($id);
            $existing = DB::table('tbl_payment_receipts')->where('requestToken', $token)->first();
            if ($existing) {
                if ((int) $existing->bookingId !== $id || (int) $existing->amount !== $amount) $this->reject('Phiếu thu đã được sử dụng. Vui lòng tải lại trang.');
                return;
            }
            if ($method === 'bank-transfer' && trim($reference) !== '') {
                if (DB::table('tbl_payment_receipts')->where('method', 'bank-transfer')
                    ->whereRaw('UPPER(reference) = ?', [strtoupper(trim($reference))])->exists())
                    $this->reject('Mã giao dịch đã được ghi nhận. Không tạo phiếu thu trùng.');
                if (\Illuminate\Support\Facades\Schema::hasTable('tbl_sepay_transactions')
                    && DB::table('tbl_sepay_transactions')->whereRaw('UPPER(reference) = ?', [strtoupper(trim($reference))])
                        ->where('transactionId', '!=', $token)->exists())
                    $this->reject('Giao dịch đã có trong đối soát ngân hàng. Dùng thao tác Gắn giao dịch vào đơn để tránh ghi nhận trùng.');
            }
            if (in_array($booking->bookingStatus, ['c', 'f']) || $booking->cancelStatus === 'pending') $this->reject('Đơn đã kết thúc hoặc đang chờ xử lý hủy, không thể thu thêm tiền.');
            $paid = (int) $booking->amountPaid;
            $demoPaid = \Illuminate\Support\Facades\Schema::hasColumn('tbl_payment_receipts', 'isDemo')
                ? (int) DB::table('tbl_payment_receipts')->where('bookingId', $id)->where('isDemo', true)->sum('amount')
                : (int) DB::table('tbl_payment_receipts')->where('bookingId', $id)->where('staff', 'OCR DEMO')->sum('amount');
            if (($isDemo && $paid > $demoPaid) || (!$isDemo && $demoPaid > 0)) $this->reject('Không ghi chung tiền thật và tiền thử nghiệm vào cùng một đơn. Vui lòng dùng đơn riêng.');
            if ($amount <= 0 || $amount > (int) $booking->totalPrice - $paid) $this->reject('Số tiền phải lớn hơn 0 và không vượt quá số tiền còn thiếu.');
            if (!in_array($method, ['office-payment', 'bank-transfer'], true)) $this->reject('Phương thức thu tiền không hợp lệ.');
            DB::table('tbl_payment_receipts')->insert(array_merge([
                'bookingId' => $id, 'requestToken' => $token, 'amount' => $amount, 'method' => $method,
                'staff' => $staff, 'reference' => $reference ?: null, 'note' => $note, 'created_at' => now(),
            ], $isDemo ? ['isDemo' => true] : []));
            $paid += $amount;
            LichSuXuLy::record($id, $isDemo ? 'Ghi nhận thanh toán thử nghiệm' : 'Ghi nhận thanh toán', (array) $booking, ['amountPaid'=>$paid], $staff);
            $depositPaid = $paid >= (int) $booking->depositAmount;
            DB::table('tbl_booking')->where('bookingId', $id)->update([
                'amountPaid' => $paid, 'depositStatus' => $depositPaid ? 'paid' : 'pending',
                'transferReportedAt' => null,
                'depositPaidAt' => $depositPaid ? ($booking->depositPaidAt ?: now()) : null,
                'bookingStatus' => $booking->bookingStatus === 'y' ? 'y' : 'b',
            ]);
            DB::table('tbl_checkout')->where('bookingId', $id)->update([
                'paymentStatus' => $paid >= (int) $booking->totalPrice ? 'y' : 'n',
                'paymentDate' => $paid >= (int) $booking->totalPrice ? now() : null,
            ]);
            ThongBaoDonTour::send($booking, $isDemo ? 'Đã ghi nhận thanh toán thử nghiệm' : 'Đã ghi nhận thanh toán',
                'Đơn đã ghi nhận '.number_format($amount, 0, ',', '.').'đ'.($isDemo ? ' trong chế độ thử nghiệm, chưa xác minh tiền thật.' : '.').' Còn phải thanh toán: '.number_format(max(0, (int) $booking->totalPrice - $paid), 0, ',', '.').'đ.');
        }, 3);
    }

    public function transition(int $id, string $target): void
    {
        if (!in_array($target, ['y', 'f'], true)) $this->reject('Trạng thái không hợp lệ.');
        DB::transaction(function () use ($id, $target) {
            $booking = $this->lockedBooking($id);
            if ($booking->bookingStatus === $target) return;
            if ($booking->cancelStatus === 'pending') $this->reject('Vui lòng xử lý yêu cầu hủy trước.');
            $fullyPaid = DB::table('tbl_checkout')->where('bookingId', $id)->value('paymentStatus') === 'y';
            if ($target === 'y' && ($booking->paymentPlan ?? 'deposit') === 'full' && !$fullyPaid)
                $this->reject('Đơn chọn thanh toán toàn bộ cần nhận đủ tiền trước khi xác nhận.');
            if (!$fullyPaid && ($target === 'f' || $booking->depositStatus !== 'paid')) $this->reject('Xác nhận đơn cần nhận đủ cọc; hoàn thành tour cần nhận đủ tiền.');
            if ($target === 'y' && !in_array($booking->bookingStatus, ['p', 'b'])) $this->reject('Đơn không còn ở trạng thái chờ xác nhận.');
            if ($target === 'f') {
                $end = DB::table('tbl_tours')->where('tourId', $booking->tourId)->value('endDate');
                if ($booking->bookingStatus !== 'y' || !$end || Carbon::parse($end)->endOfDay()->gte(now())) $this->reject('Chỉ hoàn thành đơn đã xác nhận sau ngày kết thúc tour.');
            }
            DB::table('tbl_booking')->where('bookingId', $id)->update(['bookingStatus' => $target]);
            LichSuXuLy::record($id, 'Đổi trạng thái đơn', (array) $booking, ['bookingStatus'=>$target]);
        }, 3);
    }

    public function resolveRefund(int $id, string $note, array $details): void
    {
        app(GhiNhanHoanTien::class)->record($id, array_merge($details,['note'=>$note]), 'Admin: '.(session('admin') ?: 'unknown'));
    }

    public function expire(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $booking = $this->lockedBooking($id);
            if (!in_array($booking->bookingStatus, ['p', 'b', 'y']) || $booking->depositStatus !== 'pending'
                || !$booking->depositDueAt || Carbon::parse($booking->depositDueAt)->gte(now())
                || ($booking->amountPaid ?? 0) > 0 || $booking->transferReportedAt || DB::table('tbl_checkout')->where('bookingId', $id)->value('paymentStatus') === 'y') return false;
            $changes = ['bookingStatus' => 'c', 'depositStatus' => 'expired'];
            if ($booking->cancelStatus === 'pending') {
                $changes += ['cancelStatus' => 'approved', 'cancelNote' => 'Hệ thống đã hủy đơn do quá hạn thanh toán.', 'cancelReviewedAt' => now()];
            }
            DB::table('tbl_booking')->where('bookingId', $id)->update($changes);
            return true;
        }, 3);
    }
}
