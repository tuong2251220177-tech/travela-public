<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class GhiNhanGiaoDichSePay
{
    private function reject(string $message): void
    {
        throw ValidationException::withMessages(['transaction' => $message]);
    }

    public function apply(int $id, int $bookingId, string $actor, string $note, bool $manual = false): string
    {
        if (!Schema::hasTable('tbl_sepay_allocations')) $this->reject('Chưa có bảng phân bổ SePay. Cần chạy migration mới trước khi ghi nhận.');
        return DB::transaction(function () use ($id, $bookingId, $actor, $note, $manual) {
            $transaction = DB::table('tbl_sepay_transactions')->where('id', $id)->lockForUpdate()->first();
            abort_unless($transaction, 404);
            $existing = DB::table('tbl_sepay_allocations')->where('transactionId', $transaction->transactionId)->first();
            if ($existing) {
                if ((int) $existing->bookingId !== $bookingId) $this->reject('Giao dịch đã được gắn vào đơn khác.');
                return $transaction->status;
            }
            if ($transaction->status !== 'review') $this->reject('Giao dịch đã được xử lý; không ghi nhận lại.');
            if ($manual && mb_strlen(trim($note)) < 10) $this->reject('Nhập ghi chú xác minh ít nhất 10 ký tự.');
            if ($transaction->bankAccountId !== config('sepay.bank_account_id')
                || $transaction->accountNumber !== (string) config('bank_transfer.account_number'))
                $this->reject('Giao dịch không thuộc tài khoản ngân hàng đang cấu hình.');
            $booking = DB::table('tbl_booking')->where('bookingId', $bookingId)->lockForUpdate()->first();
            if (!$booking) $this->reject('Không tìm thấy đơn đặt tour.');
            if (!in_array($booking->bookingStatus, ['p', 'b', 'y'], true) || $booking->cancelStatus === 'pending')
                $this->reject('Đơn đã kết thúc, đã hủy hoặc đang chờ hủy. Cần xử lý riêng, không tự mở lại đơn.');
            $checkout = DB::table('tbl_checkout')->where('bookingId', $bookingId)->first();
            if (!$checkout || $checkout->paymentMethod !== 'bank-transfer') $this->reject('Đơn không chọn chuyển khoản ngân hàng.');
            $demoQuery = DB::table('tbl_payment_receipts')->where('bookingId', $bookingId);
            $hasDemo = Schema::hasColumn('tbl_payment_receipts', 'isDemo')
                ? $demoQuery->where('isDemo', true)->exists() : $demoQuery->where('staff', 'OCR DEMO')->exists();
            if ($hasDemo) $this->reject('Đơn có tiền thử nghiệm. Không ghi chung tiền thật và tiền demo.');
            if (!$manual) {
                $date = Carbon::parse($transaction->transactionAt, 'Asia/Ho_Chi_Minh');
                if (!$booking->bookingDate || $date->lt(Carbon::parse($booking->bookingDate, config('app.timezone'))))
                    $this->reject('Giao dịch có trước thời điểm tạo đơn.');
                if ($booking->depositStatus === 'pending' && $booking->depositDueAt
                    && $date->gt(Carbon::parse($booking->depositDueAt, config('app.timezone'))))
                    $this->reject('Giao dịch đến sau hạn cọc, cần nhân viên kiểm tra chỗ.');
            }
            $amount = (int) $transaction->amount;
            if ($amount <= 0) $this->reject('Số tiền giao dịch không hợp lệ.');
            $reference = trim($transaction->reference ?? '');
            $receipts = DB::table('tbl_payment_receipts')->where(function ($query) use ($transaction, $reference) {
                $query->where('requestToken', $transaction->transactionId);
                if ($reference !== '') $query->orWhere(function ($q) use ($reference) {
                    $q->where('method', 'bank-transfer')->whereRaw('UPPER(reference) = ?', [strtoupper($reference)]);
                });
            })->lockForUpdate()->get();
            $receiptId = null;
            if ($receipts->isNotEmpty()) {
                if (!$manual || $receipts->count() !== 1) $this->reject('Mã giao dịch đã có trên phiếu thu. Admin cần xác minh và liên kết, không thu tiền lần nữa.');
                $receipt = $receipts->first();
                if ((int) $receipt->bookingId !== $bookingId || $receipt->method !== 'bank-transfer'
                    || ($receipt->isDemo ?? false) || $receipt->staff === 'OCR DEMO'
                    || (int) $receipt->amount <= 0 || (int) $receipt->amount > $amount
                    || DB::table('tbl_sepay_allocations')->where('receiptId', $receipt->id)->exists())
                    $this->reject('Phiếu thu hiện có không khớp đơn/giao dịch hoặc đã được liên kết.');
                $applied = (int) $receipt->amount;
                $receiptId = $receipt->id;
            } else {
                $applied = min($amount, max(0, (int) $booking->totalPrice - (int) $booking->amountPaid));
                if ($applied > 0) {
                    app(QuyTrinhDatTour::class)->recordPayment($bookingId, $applied, 'bank-transfer', $actor,
                        $reference ?: $transaction->transactionId, $note, $transaction->transactionId);
                    $receiptId = DB::table('tbl_payment_receipts')->where('requestToken', $transaction->transactionId)->value('id');
                }
            }
            $excess = $amount - $applied;
            DB::table('tbl_sepay_allocations')->insert([
                'transactionId' => $transaction->transactionId, 'bookingId' => $bookingId, 'receiptId' => $receiptId,
                'appliedAmount' => $applied, 'excessAmount' => $excess,
                'actor' => $actor, 'note' => $note, 'created_at' => now(),
            ]);
            $updated = DB::table('tbl_booking')->where('bookingId', $bookingId)->first();
            $required = ($updated->paymentPlan ?? 'deposit') === 'full' ? (int) $updated->totalPrice : (int) $updated->depositAmount;
            if ((int) $updated->amountPaid >= $required && $required > 0) app(QuyTrinhDatTour::class)->transition($bookingId, 'y');
            $status = $excess > 0 ? 'excess' : 'approved';
            $reason = 'Đã ghi nhận '.number_format($applied, 0, ',', '.').'đ vào đơn.';
            if ($excess > 0) $reason .= ' Dư '.number_format($excess, 0, ',', '.').'đ chờ xử lý; chưa hoàn tiền tự động.';
            elseif ((int) $updated->amountPaid < $required) $reason .= ' Chưa đủ khoản yêu cầu để xác nhận đơn.';
            DB::table('tbl_sepay_transactions')->where('id', $id)->update([
                'bookingId' => $bookingId, 'status' => $status, 'reason' => $reason, 'updated_at' => now(),
            ]);
            ThongBaoQuanTri::send($bookingId, $excess > 0 ? 'Giao dịch có tiền dư cần xử lý' : 'Đã ghi nhận giao dịch MB', $reason);
            if ($excess > 0) ThongBaoDonTour::send($updated, 'Có khoản chuyển dư cần xử lý', $reason);
            return $status;
        }, 3);
    }

    public function resolveExcess(int $id, string $actor, string $note): void
    {
        if (mb_strlen(trim($note)) < 10) $this->reject('Nhập chứng từ hoặc kết quả xử lý ít nhất 10 ký tự.');
        DB::transaction(function () use ($id, $actor, $note) {
            $tx = DB::table('tbl_sepay_transactions')->where('id', $id)->lockForUpdate()->first();
            abort_unless($tx, 404);
            $allocation = DB::table('tbl_sepay_allocations')->where('transactionId', $tx->transactionId)->lockForUpdate()->first();
            if (!$allocation || (int) $allocation->excessAmount <= 0) $this->reject('Giao dịch không có tiền dư để xử lý.');
            if ($allocation->excessResolvedAt) return;
            DB::table('tbl_sepay_allocations')->where('id', $allocation->id)->update([
                'excessResolvedAt' => now(), 'excessResolvedBy' => $actor, 'excessResolutionNote' => $note,
            ]);
            DB::table('tbl_sepay_transactions')->where('id', $id)->update(['status' => 'settled', 'updated_at' => now()]);
            $booking = DB::table('tbl_booking')->where('bookingId', $allocation->bookingId)->first();
            if ($booking) ThongBaoDonTour::send($booking, 'Đã cập nhật xử lý khoản chuyển dư', 'Nhân viên đã ghi nhận kết quả đối soát khoản dư. Liên hệ hỗ trợ để kiểm tra chứng từ nếu cần.');
        }, 3);
    }
}
