<?php
namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Services\QuanLyHuongDanVien;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DieuKhienQuanLyHuongDanVien extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|in:active,locked,inactive', 'history' => 'nullable|in:unused']);
        $query = QuanLyHuongDanVien::guides(DB::table('tbl_admin as a'), 'a.');
        $q = trim($data['q'] ?? '');
        if ($q !== '') $query->where(function ($query) use ($q) {
            $query->where('a.username', 'like', '%'.$q.'%')->orWhere('a.full_name', 'like', '%'.$q.'%')->orWhere('a.email', 'like', '%'.$q.'%');
        });
        $hasInactive = \Illuminate\Support\Facades\Schema::hasColumn('tbl_admin', 'guideInactive');
        $totalGuides = QuanLyHuongDanVien::guides(DB::table('tbl_admin'))->count();
        if (!empty($data['status'])) {
            $query->where('a.guideEnabled', $data['status'] === 'active');
            if ($hasInactive) $query->where('a.guideInactive', $data['status'] === 'inactive');
            elseif ($data['status'] === 'inactive') $query->whereRaw('1 = 0');
        }
        if (($data['history'] ?? '') === 'unused') $query->whereNotExists(fn ($q) => $q->selectRaw('1')->from('tbl_guide_assignments as ga')->whereColumn('ga.guide_id', 'a.adminId'));
        if (\Illuminate\Support\Facades\Schema::hasTable('tbl_guide_booking_status')) {
            if (($data['history'] ?? '') === 'unused') $query->whereNotExists(fn ($q) => $q->selectRaw('1')->from('tbl_guide_booking_status as gs')->whereColumn('gs.guide_id', 'a.adminId'));
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('tbl_guide_passenger_attendance') && ($data['history'] ?? '') === 'unused') {
            $query->whereNotExists(fn ($q) => $q->selectRaw('1')->from('tbl_guide_passenger_attendance as pa')->whereColumn('pa.guide_id', 'a.adminId'));
        }
        $guides = $query->select('a.*', 'a.adminId as adminId')->selectSub(DB::table('tbl_guide_assignments as ga')->selectRaw('COUNT(*)')->whereColumn('ga.guide_id', 'a.adminId'), 'assignmentCount')
            ->selectSub(DB::table('tbl_guide_assignments as ga')->selectRaw('COUNT(*)')->whereColumn('ga.guide_id', 'a.adminId')->whereIn('ga.tour_status', ['assigned','in_progress']), 'openAssignmentCount')
            ->orderByDesc('a.adminId')->paginate(15)->withQueryString();
        $historyIds = \Illuminate\Support\Facades\Schema::hasTable('tbl_guide_booking_status')
            ? DB::table('tbl_guide_booking_status')->whereIn('guide_id', $guides->pluck('adminId'))->distinct()->pluck('guide_id')->all() : [];
        if (\Illuminate\Support\Facades\Schema::hasTable('tbl_guide_passenger_attendance')) {
            $historyIds = array_merge($historyIds, DB::table('tbl_guide_passenger_attendance')->whereIn('guide_id', $guides->pluck('adminId'))->distinct()->pluck('guide_id')->all());
        }
        foreach ($guides as $guide) $guide->hasGuestHistory = in_array($guide->adminId, $historyIds);
        foreach ($guides as $guide) {
            $guide->registeredAtLabel = 'Chưa có dữ liệu';
            $date = $guide->created_at ?? $guide->createData ?? null;
            if ($date && !str_starts_with((string) $date, '0000-')) {
                try {
                    $guide->registeredAtLabel = \Carbon\Carbon::parse($date)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i');
                } catch (\Exception $e) {
                    // Keep the unknown label for malformed legacy dates.
                }
            }
        }
        return view('admin.quan-ly-huong-dan-vien', ['title' => 'Quản lý hướng dẫn viên', 'guides' => $guides, 'q' => $q, 'totalGuides' => $totalGuides]);
    }

    public function status(Request $request, int $id, QuanLyHuongDanVien $service)
    {
        $data = $request->validate(['enabled'=>'required_without:status|boolean', 'status'=>'nullable|in:active,locked,inactive']);
        $status = $data['status'] ?? (!empty($data['enabled']) ? 'active' : 'locked');
        $service->change($id, $status === 'active', $status === 'inactive');
        return back()->with('success', 'Đã cập nhật trạng thái tài khoản. Lịch sử phân công được giữ nguyên.');
    }

    public function suggestUsername(Request $request)
    {
        $data = $request->validate(['full_name' => 'required|string|max:255']);
        return response()->json(['username' => app(\App\Models\admin\DuLieuPhanCongHuongDanVien::class)->suggestUsername($data['full_name'])])
            ->header('Cache-Control', 'no-store');
    }
}
