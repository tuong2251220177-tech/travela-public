<?php
namespace App\Services;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class ThongKeTour {
    public function period(Request $request): array {
        $v = $request->validate([
            'stats_mode'=>'nullable|in:month,year,range', 'stats_year'=>'nullable|integer|between:1900,2100',
            'stats_month'=>'nullable|integer|between:1,12',
            'stats_from'=>'nullable|required_if:stats_mode,range|date_format:d/m/Y',
            'stats_to'=>'nullable|required_if:stats_mode,range|date_format:d/m/Y',
        ], ['stats_from.date_format'=>'Ngày bắt đầu phải có dạng ngày/tháng/năm.', 'stats_to.date_format'=>'Ngày kết thúc phải có dạng ngày/tháng/năm.']);
        $mode = $v['stats_mode'] ?? 'month';
        $year = (int)($v['stats_year'] ?? now()->year);
        $month = (int)($v['stats_month'] ?? now()->month);
        $from = Carbon::create($year, $mode === 'year' ? 1 : $month, 1)->startOfDay();
        $to = $mode === 'year' ? $from->copy()->endOfYear() : $from->copy()->endOfMonth();
        if ($mode === 'range') {
            $from = Carbon::createFromFormat('!d/m/Y', $v['stats_from']);
            $to = Carbon::createFromFormat('!d/m/Y', $v['stats_to'])->endOfDay();
            if ($to->lt($from)) throw ValidationException::withMessages(['stats_to'=>'Ngày kết thúc phải từ ngày bắt đầu trở đi.']);
        }
        return compact('mode','year','month','from','to');
    }
    public function tours(array $period) {
        return DB::table('tbl_tours')->whereBetween('startDate', [$period['from'], $period['to']]);
    }
    public function summary(array $period): array {
        $year = $period['year'];
        $months = array_fill(1, 12, 0);
        $dates = DB::table('tbl_tours')->whereBetween('startDate', [Carbon::create($year,1,1)->startOfDay(),Carbon::create($year,12,31)->endOfDay()])->pluck('startDate');
        foreach ($dates as $date) $months[Carbon::parse($date)->month]++;
        return ['total'=>DB::table('tbl_tours')->count(), 'selected'=>$this->tours($period)->count(),
            'guides'=>QuanLyHuongDanVien::guides(DB::table('tbl_admin'))->count(),
            'yearTotal'=>array_sum($months), 'months'=>$months];
    }
}
