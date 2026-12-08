<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class TrangThaiThanhToan
{
    public function version(int $bookingId, int $userId): string
    {
        $booking = DB::table('tbl_booking')->where('bookingId', $bookingId)->where('userId', $userId)->first();
        abort_unless($booking, 404);
        $fields = ['bookingStatus', 'totalPrice', 'amountPaid', 'depositAmount', 'depositStatus',
            'depositDueAt', 'depositPaidAt', 'paymentPlan', 'transferReportedAt', 'cancelStatus', 'cancelNote', 'refundStatus', 'refundAmount'];
        $state = array_intersect_key((array) $booking, array_flip($fields));
        $checkout = DB::table('tbl_checkout')->where('bookingId', $bookingId)
            ->first(['paymentStatus', 'paymentMethod']);
        return hash('sha256', json_encode([
            $state, $checkout,
            GiaoDichChoDoiSoat::forBookings([$bookingId])->get($bookingId, collect())->all(),
            GiaoDichChoDoiSoat::excessForBooking($bookingId)->all(),
        ], JSON_THROW_ON_ERROR));
    }
}
