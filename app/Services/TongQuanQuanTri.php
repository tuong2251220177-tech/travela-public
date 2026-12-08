<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class TongQuanQuanTri
{
    public function period(Request $request): array
    {
        $data = $request->validate([
            'overview_period' => 'nullable|in:today,week,month,custom',
            'overview_from' => 'nullable|required_if:overview_period,custom|date_format:d/m/Y,Y-m-d',
            'overview_to' => 'nullable|required_if:overview_period,custom|date_format:d/m/Y,Y-m-d',
        ], [
            'overview_from.date_format' => 'Từ ngày phải là ngày hợp lệ theo dạng ngày/tháng/năm.',
            'overview_to.date_format' => 'Đến ngày phải là ngày hợp lệ theo dạng ngày/tháng/năm.',
        ]);
        $mode = $data['overview_period'] ?? 'month';
        $to = now()->endOfDay();
        $from = now()->startOfDay();
        if ($mode === 'week') $from->subDays(6);
        if ($mode === 'month') $from->startOfMonth();
        if ($mode === 'custom') {
            $from = Carbon::createFromFormat(str_contains($data['overview_from'], '/') ? '!d/m/Y' : '!Y-m-d', $data['overview_from']);
            $to = Carbon::createFromFormat(str_contains($data['overview_to'], '/') ? '!d/m/Y' : '!Y-m-d', $data['overview_to'])->endOfDay();
            if ($to->lt($from) || $from->diffInDays($to) > 92) {
                throw ValidationException::withMessages(['overview_to' => 'Chọn khoảng ngày hợp lệ, tối đa 93 ngày.']);
            }
        }
        return compact('mode', 'from', 'to');
    }

    public function daily(array $period): array
    {
        $days = [];
        for ($date = $period['from']->copy(); $date->lte($period['to']); $date->addDay()) {
            $days[$date->toDateString()] = 0;
        }
        foreach (app(DoanhThuThanhToan::class)->realReceipts() as $receipt) {
            if (!$receipt->paidAt) continue;
            $key = Carbon::parse($receipt->paidAt)->toDateString();
            if (array_key_exists($key, $days)) $days[$key] += (int) $receipt->amount;
        }
        return $days;
    }

    public function data(array $period): array
    {
        $days = $this->daily($period);
        $pending = DB::table('tbl_booking')->where('bookingStatus', 'b')->count();
        $groups = DB::table('tbl_booking')->where('bookingStatus', '!=', 'c')
            ->select('tourId', 'groupNumber')->selectRaw('SUM(numAdults + numChildren) as guests')
            ->groupBy('tourId', 'groupNumber');
        $upcoming = DB::table('tbl_tours as t')->joinSub($groups, 'g', fn ($join) => $join->on('t.tourId', '=', 'g.tourId'))
            ->whereBetween('t.startDate', [today(), today()->addDays(6)->endOfDay()])
            ->select('t.tourId', 't.title', 't.startDate', 'g.groupNumber', 'g.guests')
            ->orderBy('t.startDate')->orderBy('t.tourId')->orderBy('g.groupNumber')->get();
        $assignments = DB::table('tbl_guide_assignments as a')->leftJoin('tbl_admin as guide', 'guide.adminId', '=', 'a.guide_id')
            ->whereIn('a.tour_id', $upcoming->pluck('tourId'))->select('a.*', 'guide.fullName as guideName')
            ->orderByDesc('a.updated_at')->orderByDesc('a.assignment_id')->get()
            ->unique(fn ($item) => $item->tour_id.':'.$item->groupNumber)
            ->keyBy(fn ($item) => $item->tour_id.':'.$item->groupNumber);
        $upcoming = $upcoming->filter(function ($item) use ($assignments) {
            $assignment = $assignments->get($item->tourId.':'.$item->groupNumber);
            $item->guideName = $assignment->guideName ?? null;
            return !$assignment || $assignment->tour_status === 'assigned';
        })->values();
        $recent = DB::table('tbl_booking as b')->leftJoin('tbl_tours as t', 't.tourId', '=', 'b.tourId')
            ->select('b.*', 't.title as tour_name', 't.startDate')->orderByDesc('b.bookingDate')->orderByDesc('b.bookingId')->limit(5)->get();
        $countOptional = fn ($table, $column, $value) => Schema::hasTable($table)
            ? DB::table($table)->where($column, $value)->count() : null;
        return [
            'days' => $days, 'collected' => array_sum($days),
            'newOrders' => DB::table('tbl_booking')->whereBetween('bookingDate', [$period['from'], $period['to']])->count(),
            'pending' => $pending, 'upcomingCount' => $upcoming->count(), 'upcoming' => $upcoming->take(4), 'recent' => $recent,
            'attention' => [
                ['Đơn chờ xác nhận', $pending, route('admin.booking', ['status' => 'b'])],
                ['Yêu cầu hủy / hoàn tiền', DB::table('tbl_booking')->where(function ($query) {
                    $query->where('cancelStatus', 'pending')->orWhere('refundStatus', 'pending');
                })->count(), route('admin.booking', ['attention' => 'review'])],
                ['Giao dịch cần đối soát', $countOptional('tbl_sepay_transactions', 'status', 'review'), route('admin.sepay', ['status' => 'review'])],
                ['Yêu cầu tour riêng chờ tư vấn', $countOptional('tbl_private_tour_requests', 'status', 'pending'), route('admin.private-tours.index', ['status' => 'pending'])],
                ['Liên hệ chưa phản hồi', $countOptional('tbl_contact', 'isReply', 'n'), route('admin.contact', ['status' => 'n'])],
            ],
        ];
    }
}
