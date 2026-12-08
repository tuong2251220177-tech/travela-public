<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ThongBaoDonTour
{
    public static function send(object $booking, string $title, string $message): void
    {
        // Compatibility for installations that have not yet applied the migration.
        if (!Schema::hasTable('tbl_booking_notifications')) return;
        DB::table('tbl_booking_notifications')->insert([
            'userId' => $booking->userId, 'bookingId' => $booking->bookingId,
            'title' => $title, 'message' => $message, 'created_at' => now(),
        ]);
    }
}
