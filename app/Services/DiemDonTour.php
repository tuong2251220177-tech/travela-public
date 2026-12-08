<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class DiemDonTour
{
    public function forGroup(int $tourId, int $groupNumber): ?object
    {
        $tour = DB::table('tbl_tours')->where('tourId', $tourId)->first();
        $pickup = DB::table('tbl_guide_assignments as ga')->join('tbl_admin as a', 'a.adminId', '=', 'ga.guide_id')
            ->where('ga.tour_id', $tourId)->where('ga.groupNumber', $groupNumber)
            ->where('ga.tour_status', '!=', 'cancelled')->where('a.guideEnabled', true)
            ->select('ga.meeting_point', 'ga.departure_date', 'ga.meeting_time', 'ga.contact_phone', 'a.full_name as guideFullName', 'a.username as guideUsername')
            ->orderByDesc('ga.updated_at')->orderByDesc('ga.assignment_id')->first();
        if (!$pickup && empty($tour->pickupPoint)) {
            return null;
        }
        $pickup = $pickup ?? (object) [
            'departure_date' => $tour->startDate ?? null, 'meeting_time' => null,
            'contact_phone' => null, 'guideFullName' => null, 'guideUsername' => null,
        ];
        $pickup->meeting_point = $tour->pickupPoint ?? null;
        return $pickup;
    }
}
