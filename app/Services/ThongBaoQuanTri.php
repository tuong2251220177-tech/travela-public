<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class ThongBaoQuanTri
{
    public static function send(int $bookingId, string $title, string $message): void
    {
        if (!Schema::hasTable('tbl_admin_notifications')) return;
        DB::table('tbl_admin_notifications')->insert(compact('bookingId', 'title', 'message') + ['created_at' => now()]);
    }
    public static function forAdmin(string $username)
    {
        return DB::table('tbl_admin_notifications as n')->leftJoin('tbl_admin_notification_reads as r', function ($join) use ($username) {
            $join->on('r.notificationId', '=', 'n.id')->where('r.adminUsername', $username);
        })->select('n.*', 'r.readAt');
    }
}
