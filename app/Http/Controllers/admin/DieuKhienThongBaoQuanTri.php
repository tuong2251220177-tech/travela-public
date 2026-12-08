<?php
namespace App\Http\Controllers\admin;
use App\Http\Controllers\Controller;
use App\Services\ThongBaoQuanTri;
use Illuminate\Support\Facades\DB;
class DieuKhienThongBaoQuanTri extends Controller
{
    public function index() {
        $notifications = ThongBaoQuanTri::forAdmin((string) session('admin'))->orderByDesc('n.id')->paginate(15);
        return view('admin.thong-bao', ['title' => 'Thông báo', 'notifications' => $notifications]);
    }
    public function open(int $id) {
        $notification = DB::table('tbl_admin_notifications')->where('id', $id)->first();
        abort_unless($notification, 404);
        DB::table('tbl_admin_notification_reads')->insertOrIgnore(['notificationId' => $id, 'adminUsername' => (string) session('admin'), 'readAt' => now()]);
        return redirect()->route('admin.booking-detail', ['id' => $notification->bookingId]);
    }
}
