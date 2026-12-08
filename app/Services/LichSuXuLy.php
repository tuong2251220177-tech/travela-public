<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class LichSuXuLy
{
    public static function record(int $bookingId, string $action, array $before, array $after, ?string $actor = null): void
    {
        if (!Schema::hasTable('tbl_booking_audit')) return;
        $allowed = ['amountPaid','totalPrice','bookingStatus','cancelStatus','refundStatus','status','fee','pickupAt','guide_id','departure_date','meeting_time','tour_status'];
        $changes = [];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $after) && (string) ($before[$key] ?? '') !== (string) ($after[$key] ?? '')) {
                $changes[$key] = ['before' => $before[$key] ?? null, 'after' => $after[$key]];
            }
        }
        if (!$changes) return;
        DB::table('tbl_booking_audit')->insert(['bookingId'=>$bookingId,'actor'=>$actor ?? (session('admin') ? 'Admin: '.session('admin') : 'Hệ thống'), 'action'=>$action,'changes'=>json_encode($changes, JSON_UNESCAPED_UNICODE),'created_at'=>now()]);
    }
    public static function group(int $tourId, int $group, string $action, array $before, array $after): void
    {
        if (!Schema::hasTable('tbl_booking_audit')) return;
        foreach (DB::table('tbl_booking')->where('tourId',$tourId)->where('groupNumber',$group)->where('bookingStatus','!=','c')->pluck('bookingId') as $id) self::record((int) $id, $action, $before, $after);
    }
}
