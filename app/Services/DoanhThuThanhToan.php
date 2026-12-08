<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class DoanhThuThanhToan
{
    public function refundSummary(): array
    {
        $ready = Schema::hasTable('tbl_booking_refunds');
        $refunds = $ready ? DB::table('tbl_booking_refunds')->sum('amount') : 0;
        $unknown = DB::table('tbl_booking')->where('refundStatus','resolved');
        if ($ready) $unknown->whereNotExists(fn ($q) => $q->selectRaw('1')->from('tbl_booking_refunds as r')->whereColumn('r.bookingId','tbl_booking.bookingId'));
        return ['refundLedgerReady'=>$ready, 'refundedAmount'=>(int)$refunds,
            'legacyRefundUnknown'=>$unknown->count(),
            'pendingExcess'=>Schema::hasTable('tbl_sepay_allocations') ? (int)DB::table('tbl_sepay_allocations')->whereNull('excessResolvedAt')->sum('excessAmount') : 0];
    }

    public function monthlyRefunds(int $year): array
    {
        $months = array_fill(0,12,0);
        if (!Schema::hasTable('tbl_booking_refunds')) return $months;
        $rows = DB::table('tbl_booking_refunds')->whereBetween('refundedAt',[$year.'-01-01',$year.'-12-31'])->get(['amount','refundedAt']);
        foreach ($rows as $row) $months[Carbon::parse($row->refundedAt)->month-1] += (int)$row->amount;
        return $months;
    }
    public function realReceipts()
    {
        $receipts = DB::table('tbl_payment_receipts')->where('isDemo', false)->select('amount', 'created_at as paidAt')->get();
        // Keep fully paid legacy orders that predate the receipt ledger.
        $legacy = DB::table('tbl_checkout as c')->join('tbl_booking as b', 'b.bookingId', '=', 'c.bookingId')
            ->where('c.paymentStatus', 'y')->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('tbl_payment_receipts as r')->whereColumn('r.bookingId', 'c.bookingId');
            })->select('c.amount')->selectRaw('COALESCE(c.paymentDate, b.bookingDate) as paidAt')->get();
        return $receipts->concat($legacy);
    }
    public function monthly(int $year): array
    {
        $months = array_fill(0, 12, 0);
        foreach ($this->realReceipts() as $receipt) {
            if (!$receipt->paidAt) continue;
            $date = Carbon::parse($receipt->paidAt);
            if ($date->year === $year) $months[$date->month - 1] += (int) $receipt->amount;
        }
        return $months;
    }
}
