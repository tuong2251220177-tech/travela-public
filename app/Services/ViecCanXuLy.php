<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class ViecCanXuLy
{
    public const LABELS = ['payment' => 'Đối chiếu thanh toán', 'pickup' => 'Yêu cầu hỗ trợ đón', 'cancel' => 'Yêu cầu hủy tour', 'refund' => 'Đối soát hoàn tiền'];

    public function query(string $type)
    {
        $query = DB::table('tbl_booking as b')->join('tbl_tours as t', 't.tourId', '=', 'b.tourId')
            ->select('b.bookingId', 'b.fullName', 't.title', 't.startDate');
        if ($type === 'refund') {
            return $query->where('b.bookingStatus', 'c')->where('b.refundStatus', 'pending')->addSelect('b.cancelReviewedAt as waitingSince');
        }
        $query->whereNotIn('b.bookingStatus', ['c', 'f']);
        if ($type === 'cancel') return $query->where('b.cancelStatus', 'pending')->addSelect('b.cancelRequestedAt as waitingSince');
        $query->where(fn ($q) => $q->whereNull('b.cancelStatus')->orWhere('b.cancelStatus', '!=', 'pending'));
        if ($type === 'pickup') {
            return $query->join('tbl_private_pickups as p', 'p.bookingId', '=', 'b.bookingId')
                ->where('p.status', 'pending')->where('t.startDate', '>', now())->addSelect('p.updated_at as waitingSince');
        }
        return $query->where(function ($q) {
            $q->whereNotNull('b.transferReportedAt')->orWhere(function ($partial) {
                $partial->where('b.amountPaid', '>', 0)->where('b.bookingStatus', '!=', 'y')->where('b.depositDueAt', '<', now());
            });
        })->whereColumn('b.amountPaid', '<', 'b.totalPrice')->selectRaw('COALESCE(b.transferReportedAt, b.depositDueAt) as waitingSince');
    }

    public function dashboard(string $type): array
    {
        $counts = [];
        foreach (self::LABELS as $key => $label) $counts[$key] = $this->query($key)->count();
        $items = $this->query($type)->orderBy('waitingSince')->orderBy('b.bookingId')->paginate(8, ['*'], 'taskPage')->withQueryString();
        return compact('counts', 'items', 'type');
    }
}
