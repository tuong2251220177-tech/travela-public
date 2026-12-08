<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LichPhanCongHuongDanVien
{
    public function date(object $tour, ?string $requested): string
    {
        if (empty($tour->startDate) || empty($tour->endDate)) {
            throw ValidationException::withMessages(['departure_date' => 'Tour chưa có đủ ngày khởi hành và kết thúc. Vui lòng cập nhật tour trước.']);
        }
        $start = Carbon::parse($tour->startDate)->toDateString();
        if (Carbon::parse($tour->endDate)->lt(Carbon::parse($tour->startDate))) {
            throw ValidationException::withMessages(['departure_date' => 'Ngày kết thúc tour không được trước ngày khởi hành.']);
        }
        if ($requested && Carbon::parse($requested)->toDateString() !== $start) {
            throw ValidationException::withMessages(['departure_date' => 'Ngày tập trung phải trùng ngày khởi hành của tour (' . Carbon::parse($start)->format('d/m/Y') . '). Muốn đổi lịch, hãy cập nhật tour trước.']);
        }
        return $start;
    }

    // Caller locks the guide account to serialize concurrent assignments.
    public function check(int $guideId, object $tour, int $group): void
    {
        $start = Carbon::parse($tour->startDate)->startOfDay();
        $end = Carbon::parse($tour->endDate)->endOfDay();
        $others = DB::table('tbl_guide_assignments as ga')
            ->join('tbl_tours as t', 't.tourId', '=', 'ga.tour_id')
            ->where('ga.guide_id', $guideId)->where('ga.tour_status', '!=', 'cancelled')
            ->where(function ($q) use ($tour, $group) {
                $q->where('ga.tour_id', '!=', $tour->tourId)->orWhere('ga.groupNumber', '!=', $group);
            })->get(['ga.departure_date', 't.startDate', 't.endDate']);
        foreach ($others as $other) {
            if (!$other->startDate || !$other->endDate) {
                throw ValidationException::withMessages(['guide_id' => 'Hướng dẫn viên có lịch chưa đủ ngày. Hãy cập nhật lịch cũ trước khi phân công thêm.']);
            }
            // Include both the tour date and an older assignment date if they differ.
            $otherStart = Carbon::parse($other->startDate)->startOfDay();
            if ($other->departure_date) $otherStart = $otherStart->min(Carbon::parse($other->departure_date)->startOfDay());
            if ($start->lte(Carbon::parse($other->endDate)->endOfDay()) && $end->gte($otherStart)) {
                throw ValidationException::withMessages(['guide_id' => 'Hướng dẫn viên đã có chuyến trùng ngày với đoàn khác. Vui lòng chọn người khác.']);
            }
        }
    }
}
