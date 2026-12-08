<?php

namespace App\Models\guide;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DuLieuPhanCongHuongDanVien extends Model
{
    use HasFactory;

    public function getAssignedToursForGuide($guideId)
    {
        if (!Schema::hasTable('tbl_guide_assignments')) {
            return collect();
        }

        $tours = DB::table('tbl_guide_assignments as ga')
            ->leftJoin('tbl_tours as t', 't.tourId', '=', 'ga.tour_id')
            ->where('ga.guide_id', $guideId)
            ->select(
                'ga.*',
                't.pickupPoint as meeting_point',
                't.tourId',
                't.title',
                't.destination',
                't.time',
                't.quantity',
                't.description',
                DB::raw("(select coalesce(sum(b.numAdults + b.numChildren), 0) from tbl_booking as b where b.tourId = t.tourId and b.groupNumber = ga.groupNumber and b.bookingStatus in ('y', 'f')) as registered_guests")
            )
            ->orderBy('ga.departure_date', 'asc')
            ->get();

        $images = Schema::hasTable('tbl_images') && $tours->isNotEmpty()
            ? DB::table('tbl_images')->whereIn('tourId', $tours->pluck('tour_id')->unique())->get()->groupBy('tourId')
            : collect();
        foreach ($tours as $tour) {
            $tour->cover_image = $this->coverImage($images->get($tour->tour_id, collect()));
        }

        return $tours;
    }

    public function getAssignedTourDetail($guideId, $tourId, $groupNumber = 1)
    {
        if (!Schema::hasTable('tbl_guide_assignments')) {
            return null;
        }

        $tour = DB::table('tbl_guide_assignments as ga')
            ->leftJoin('tbl_tours as t', 't.tourId', '=', 'ga.tour_id')
            ->where('ga.guide_id', $guideId)
            ->where('ga.tour_id', $tourId)->where('ga.groupNumber', $groupNumber)
            ->select(
                'ga.*',
                't.pickupPoint as meeting_point',
                't.tourId',
                't.title',
                't.description',
                't.destination',
                't.time',
                't.quantity',
                't.minGuests', 't.maxGuests', 't.startDate', 't.endDate',
                't.priceAdult',
                't.priceChild',
                DB::raw("(select coalesce(sum(b.numAdults + b.numChildren), 0) from tbl_booking as b where b.tourId = t.tourId and b.groupNumber = ga.groupNumber and b.bookingStatus in ('y', 'f')) as registered_guests")
            )
            ->first();

        if ($tour) {
            $images = Schema::hasTable('tbl_images')
                ? DB::table('tbl_images')->where('tourId', $tourId)->get()
                : collect();
            $tour->cover_image = $this->coverImage($images);
        }

        return $tour;
    }

    private function coverImage($images): ?string
    {
        foreach ($images as $image) {
            $path = str_replace('\\', '/', trim((string) $image->imageURL));
            $path = str_contains($path, '/') ? ltrim($path, '/') : 'admin/assets/images/gallery-tours/' . $path;
            if (!str_contains($path, '..') && str_starts_with($path, 'admin/assets/images/gallery-tours/')
                && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)
                && is_file(public_path($path))) {
                return asset($path);
            }
        }

        return null;
    }

    public function getGuestsForTour($tourId, $guideId, $groupNumber = 1)
    {
        if (!Schema::hasTable('tbl_booking')) {
            return collect();
        }

        $query = DB::table('tbl_booking as b')
            ->leftJoin('tbl_users as u', 'u.userId', '=', 'b.userId')
            ->where('b.tourId', $tourId)->where('b.groupNumber', $groupNumber)
            ->whereIn('b.bookingStatus', ['y', 'f'])
            ->select(
                'b.bookingId',
                'b.fullName as booking_name',
                'u.username as user_name',
                'b.email',
                'b.numAdults',
                'b.numChildren',
                'b.bookingStatus',
                'b.phoneNumber'
            );

        if (Schema::hasTable('tbl_guide_booking_status')) {
            $query->leftJoin('tbl_guide_booking_status as gbs', function ($join) use ($guideId, $tourId) {
                $join->on('gbs.booking_id', '=', 'b.bookingId')
                    ->where('gbs.guide_id', $guideId)
                    ->where('gbs.tour_id', $tourId);
            })
            ->addSelect('gbs.guest_status', 'gbs.note as guest_note');
        }

        return $query->orderBy('b.bookingDate', 'desc')->get();
    }

    public function getPassengersForTour($tourId, $guideId, $groupNumber = 1, $attendanceDate = null)
    {
        abort_unless(DB::table('tbl_guide_assignments')->where('guide_id', $guideId)
            ->where('tour_id', $tourId)->where('groupNumber', $groupNumber)->exists(), 403);
        return DB::table('tbl_booking_passengers as p')
            ->join('tbl_booking as b', 'b.bookingId', '=', 'p.bookingId')
            ->leftJoin('tbl_guide_passenger_attendance as a', function ($join) use ($guideId, $attendanceDate) {
                $join->on('a.bookingId', '=', 'p.bookingId')->on('a.passengerNumber', '=', 'p.passengerNumber');
                if (Schema::hasColumn('tbl_guide_passenger_attendance', 'attendance_date')) $join->whereRaw('a.id = (select last_mark.id from tbl_guide_passenger_attendance last_mark where last_mark.bookingId = a.bookingId and last_mark.passengerNumber = a.passengerNumber and last_mark.attendance_date = a.attendance_date order by last_mark.updated_at desc, last_mark.id desc limit 1)');
                if (Schema::hasColumn('tbl_guide_passenger_attendance', 'attendance_date')) {
                    $join->where('a.attendance_date', $attendanceDate ?? now('Asia/Ho_Chi_Minh')->toDateString());
                } else { $join->whereRaw('1 = 0'); }
            })
            ->where('b.tourId', $tourId)->where('b.groupNumber', $groupNumber)
            ->whereIn('b.bookingStatus', ['y', 'f'])
            ->select('p.*',
                'p.phoneNumber', 'a.status as guest_status', 'a.note as guest_note',
                'a.updated_at as attendance_updated_at')
            ->orderBy('p.bookingId')->orderBy('p.passengerNumber')->get();
    }

    public function saveTourStatus($tourId, $guideId, array $data, $groupNumber = 1)
    {
        return DB::table('tbl_guide_assignments')
            ->updateOrInsert(
                ['tour_id' => $tourId, 'guide_id' => $guideId, 'groupNumber' => $groupNumber],
                $data
            );
    }

    public function saveGuestStatus($bookingId, $tourId, $guideId, array $data)
    {
        return DB::table('tbl_guide_booking_status')
            ->updateOrInsert(
                ['booking_id' => $bookingId, 'tour_id' => $tourId, 'guide_id' => $guideId],
                $data
            );
    }
}
