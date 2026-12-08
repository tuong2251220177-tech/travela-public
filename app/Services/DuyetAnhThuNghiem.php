<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DuyetAnhThuNghiem
{
    // Called inside the upload transaction, with the booking row locked.
    public function review(object $booking, int $proofId, string $hash, ?string $text): string
    {
        $reader = app(DocAnhChuyenKhoan::class);
        if (!$reader->enabled()) return '';
        $paid = (int) $booking->amountPaid;
        $remaining = max(0, (int) $booking->totalPrice - $paid);
        $deposit = max(0, (int) $booking->depositAmount - $paid);
        $expected = ($booking->paymentPlan ?? 'deposit') === 'full' || !$deposit ? $remaining : min($remaining, $deposit);
        // A fully paid order can be rechecked but must never create another receipt.
        if ($remaining === 0) {
            $result = ['matched'=>false,'reason'=>$text === null ? 'OCR chưa đọc được ảnh. Chờ nhân viên kiểm tra.' : 'Ảnh chưa khớp khoản chuyển khoản đã ghi nhận của đơn. Chờ nhân viên kiểm tra.'];
            $matchedAmount = null;
            if ($text !== null) {
                $amounts = DB::table('tbl_payment_receipts')->where('bookingId', $booking->bookingId)->where('method','bank-transfer')->where('amount','>',0)->distinct()->pluck('amount');
                foreach ($amounts as $amount) {
                    $candidate = $reader->inspect($text, (int)$booking->bookingId, (int)$amount);
                    if ($candidate['matched']) { $result = $candidate; $matchedAmount = (int)$amount; break; }
                }
            }
            $reason = $result['matched'] ? 'OCR đối chiếu lại khớp khoản '.number_format($matchedAmount, 0, ',', '.').'đ đã ghi nhận. Đơn đã thanh toán đủ, không ghi nhận thêm tiền.' : $result['reason'].' Đơn đã thanh toán đủ; kết quả này không thay đổi khoản đã ghi nhận.';
            DB::table('tbl_transfer_ocr_reviews')->insert(['proofId'=>$proofId,'bookingId'=>$booking->bookingId,'status'=>$result['matched'] ? 'checked' : 'pending','reason'=>$reason,'details'=>json_encode($result['details'] ?? [], JSON_UNESCAPED_UNICODE),'created_at'=>now()]);
            return $reason;
        }
        $result = $text === null
            ? ['matched' => false, 'reason' => 'OCR chưa đọc được ảnh. Vui lòng chờ admin kiểm tra.', 'reference' => null]
            : $reader->inspect($text, (int) $booking->bookingId, $expected);
        if ($booking->cancelStatus === 'pending') $result = ['matched' => false, 'reason' => 'Đơn đang chờ hủy, cần admin kiểm tra.', 'reference' => null];
        $row = ['proofId' => $proofId, 'bookingId' => $booking->bookingId, 'status' => 'pending', 'reason' => $result['reason'], 'details' => json_encode($result['details'] ?? [], JSON_UNESCAPED_UNICODE), 'created_at' => now()];
        if ($result['matched']) {
            $row = array_merge($row, ['status' => 'demo_approved', 'reason' => 'Thanh toán thử nghiệm: thông tin ảnh khớp, chưa xác minh tiền thật.',
                'transactionKey' => $result['reference'] ? hash('sha256', 'MB:'.$result['reference']) : null, 'imageHash' => $hash]);
            if (!DB::table('tbl_transfer_ocr_reviews')->insertOrIgnore($row)) {
                $row = array_merge($row, ['status' => 'pending', 'transactionKey' => null, 'imageHash' => null, 'reason' => 'Ảnh hoặc mã giao dịch đã được sử dụng. Chờ admin kiểm tra.']);
                DB::table('tbl_transfer_ocr_reviews')->insert($row);
                return $row['reason'];
            }
            $workflow = app(QuyTrinhDatTour::class);
            $workflow->recordPayment((int) $booking->bookingId, $expected, 'bank-transfer', 'OCR DEMO', $result['reference'] ?? '', $row['reason'], (string) Str::uuid(), true);
            $workflow->transition((int) $booking->bookingId, 'y');
        } else {
            DB::table('tbl_transfer_ocr_reviews')->insert($row);
        }
        return $row['reason'];
    }
}
