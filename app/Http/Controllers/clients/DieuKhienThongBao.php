<?php
namespace App\Http\Controllers\clients;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class DieuKhienThongBao extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';
        $query = DB::table('tbl_booking_notifications')->where('userId', $this->getUserId());
        $totalCount = (clone $query)->count();
        $unreadCount = (clone $query)->whereNull('readAt')->count();
        if ($filter === 'unread') $query->whereNull('readAt');
        $notifications = $query->orderByDesc('id')->paginate(6)->withQueryString();
        return response()->view('clients.thong-bao', compact('notifications', 'filter', 'totalCount', 'unreadCount') + ['title' => 'Thông báo'])->header('Cache-Control', 'private, no-store');
    }
    public function readAll()
    {
        DB::table('tbl_booking_notifications')->where('userId', $this->getUserId())->whereNull('readAt')->update(['readAt' => now()]);
        return redirect()->route('notifications.index')->with('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }
    public function read(Request $request, int $id)
    {
        $query = DB::table('tbl_booking_notifications')->where('id', $id)->where('userId', $this->getUserId());
        abort_unless((clone $query)->exists(), 404);
        $query->whereNull('readAt')->update(['readAt' => now()]);
        return redirect()->route('notifications.index', ['filter' => $request->input('filter') === 'unread' ? 'unread' : 'all'])->with('success', 'Đã đánh dấu thông báo là đã đọc.');
    }
    public function open(int $id)
    {
        $notification = DB::table('tbl_booking_notifications')->where('id', $id)->where('userId', $this->getUserId())->first();
        abort_unless($notification, 404);
        DB::table('tbl_booking_notifications')->where('id', $id)->where('userId', $this->getUserId())->whereNull('readAt')->update(['readAt' => now()]);
        return redirect()->route('tour-booked', ['bookingId' => $notification->bookingId]);
    }
}
