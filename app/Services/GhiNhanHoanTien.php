<?php
namespace App\Services;

use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;

class GhiNhanHoanTien
{
    public function record(int $id, array $input, string $actor): void
    {
        if (!Schema::hasTable('tbl_booking_refunds')) $this->reject('Cần chạy migration sổ hoàn tiền trước khi ghi nhận.');
        $data = validator($input, [
            'amount'=>'required|integer|min:0|max:999999999999999',
            'reference'=>'nullable|string|max:255',
            'refundedAt'=>'required|date_format:Y-m-d|before_or_equal:today',
            'note'=>'required|string|min:5|max:1000', 'requestToken'=>'required|uuid', 'confirmed'=>'accepted',
        ])->validate();
        $reference = trim($data['reference'] ?? '');
        if ((int) $data['amount'] > 0 && $reference === '') $this->reject('Nhập mã giao dịch hoặc chứng từ hoàn tiền.');
        DB::transaction(function () use ($id,$data,$actor,$reference) {
            $booking = DB::table('tbl_booking')->where('bookingId',$id)->lockForUpdate()->first();
            abort_unless($booking,404);
            $existing = DB::table('tbl_booking_refunds')->where('bookingId',$id)->first();
            if ($existing) {
                if ($existing->requestToken === $data['requestToken'] && (int)$existing->amount === (int)$data['amount']
                    && ($existing->reference ?? '') === $reference && $existing->refundedAt === $data['refundedAt'] && $existing->note === $data['note']) return;
                $this->reject('Đơn đã có kết quả hoàn tiền. Không ghi nhận hoặc ghi đè lần nữa.');
            }
            if ($booking->bookingStatus !== 'c' || !in_array($booking->refundStatus,['pending','resolved'],true)) $this->reject('Đơn không có yêu cầu đối soát hoàn tiền.');
            if ($data['refundedAt'] < substr($booking->bookingDate,0,10)) $this->reject('Ngày hoàn tiền không được trước ngày tạo đơn.');
            $receipts = DB::table('tbl_payment_receipts')->where('bookingId',$id)->get();
            if ($receipts->contains(fn ($r) => ($r->isDemo ?? false) || $r->staff === 'OCR DEMO')) $this->reject('Đơn có tiền thử nghiệm, không ghi hoàn tiền thật.');
            $realPaid = $receipts->sum('amount');
            if ($receipts->isEmpty()) {
                $checkout = DB::table('tbl_checkout')->where('bookingId',$id)->first();
                $realPaid = $checkout && $checkout->paymentStatus === 'y' ? (int)$checkout->amount : 0;
            }
            if ($realPaid <= 0 || (int)$data['amount'] > $realPaid) $this->reject('Số tiền hoàn không được vượt tiền tour thực tế đã thu. Tiền dư SePay xử lý riêng.');
            $key = $reference !== '' ? hash('sha256',mb_strtoupper($reference)) : null;
            if (DB::table('tbl_booking_refunds')->where('requestToken',$data['requestToken'])->exists()
                || ($key && DB::table('tbl_booking_refunds')->where('referenceKey',$key)->exists())) $this->reject('Mã giao dịch hoặc yêu cầu này đã được ghi nhận.');
            DB::table('tbl_booking_refunds')->insert([
                'bookingId'=>$id,'requestToken'=>$data['requestToken'],'amount'=>$data['amount'],
                'reference'=>$reference ?: null,'referenceKey'=>$key,'refundedAt'=>$data['refundedAt'],
                'actor'=>$actor,'note'=>$data['note'],'legacyBackfill'=>$booking->refundStatus === 'resolved','created_at'=>now(),
            ]);
            $note = 'Đã hoàn '.number_format((int)$data['amount'],0,',','.').'đ; chứng từ: '.($reference ?: 'Không hoàn tiền').'. '.$data['note'];
            DB::table('tbl_booking')->where('bookingId',$id)->update(['refundStatus'=>'resolved',
                'cancelNote'=>trim(($booking->cancelNote ?? '')."\nĐối soát ".now()->format('d/m/Y H:i').': '.$note)]);
            LichSuXuLy::record($id,'Ghi nhận kết quả hoàn tiền',(array)$booking,['refundStatus'=>'resolved'],$actor);
            ThongBaoDonTour::send($booking,'Đã cập nhật xử lý hoàn tiền',$note);
        },3);
    }
    private function reject(string $message): void { throw ValidationException::withMessages(['refund'=>$message]); }
}
