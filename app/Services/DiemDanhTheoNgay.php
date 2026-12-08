<?php
namespace App\Services;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
class DiemDanhTheoNgay {
    public function selection(Request $request, $start, $end): array {
        $data = $request->validate(['attendance_date'=>'nullable|date_format:Y-m-d']);
        $days = [];
        if ($start && $end) {
            $first = Carbon::parse($start)->startOfDay();
            $last = Carbon::parse($end)->startOfDay();
            for ($day = $first->copy(); $day->lte($last); $day->addDay()) {
                $days[$day->toDateString()] = $day->format('d/m/Y');
            }
        }
        $today = now('Asia/Ho_Chi_Minh')->toDateString();
        $selected = $data['attendance_date'] ?? (isset($days[$today]) ? $today : (array_key_first($days) ?? $today));
        abort_unless(!$days || isset($days[$selected]), 422, 'Ngày điểm danh nằm ngoài lịch tour.');
        return ['attendanceDays'=>$days, 'attendanceDate'=>$selected,
            'dailyReady'=>Schema::hasColumn('tbl_guide_passenger_attendance', 'attendance_date')];
    }
}
