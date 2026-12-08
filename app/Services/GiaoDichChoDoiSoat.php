<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GiaoDichChoDoiSoat
{
    public static function excessForBooking(int $id): Collection
    {
        if (!Schema::hasTable('tbl_sepay_allocations')) return collect();
        return DB::table('tbl_sepay_allocations')->where('bookingId', $id)
            ->where('excessAmount', '>', 0)->whereNull('excessResolvedAt')
            ->get(['excessAmount', 'created_at']);
    }

    // Call only after checking ownership, or from the protected admin area.
    public static function forBookings(array $ids): Collection
    {
        if (!$ids || !Schema::hasTable('tbl_sepay_transactions')) return collect();
        return DB::table('tbl_sepay_transactions as s')->whereIn('s.bookingId', $ids)
            ->where('s.status', 'review')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('tbl_payment_receipts as r')
                    ->whereColumn('r.bookingId', 's.bookingId')->where('r.method', 'bank-transfer')
                    ->where('r.staff', '!=', 'OCR DEMO')
                    ->whereColumn('r.amount', 's.amount')
                    ->where(function ($match) {
                        $match->whereColumn('r.requestToken', 's.transactionId')
                            ->orWhere(function ($reference) {
                                $reference->whereNotNull('s.reference')->where('s.reference', '!=', '')
                                    ->whereRaw('UPPER(r.reference) = UPPER(s.reference)');
                            });
                    });
            })
            ->orderByDesc('s.id')->get(['s.bookingId', 's.amount', 's.transactionAt', 's.reason'])->groupBy('bookingId');
    }
}
