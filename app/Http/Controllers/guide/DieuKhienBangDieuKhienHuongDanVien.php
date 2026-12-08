<?php

namespace App\Http\Controllers\guide;

use App\Http\Controllers\Controller;
use App\Models\admin\DuLieuDatTour;
use App\Models\guide\DuLieuPhanCongHuongDanVien;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DieuKhienBangDieuKhienHuongDanVien extends Controller
{
    protected $guideAssignments;
    protected $bookings;

    public function __construct()
    {
        $this->guideAssignments = new DuLieuPhanCongHuongDanVien();
        $this->bookings = new DuLieuDatTour();
    }

    public function index(Request $request)
    {
        $guideId = $this->resolveGuideId($request);
        $guideName = trim((string) DB::table('tbl_admin')->where('adminId', $guideId)->value('full_name'))
            ?: $request->session()->get('guide');
        $tours = $this->guideAssignments->getAssignedToursForGuide($guideId);

        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:assigned,in_progress,completed,cancelled',
            'date' => 'nullable|date_format:Y-m-d',
        ]);
        $visibleTours = $tours->filter(function ($tour) use ($filters) {
            return (empty($filters['q']) || mb_stripos($tour->title ?? '', trim($filters['q'])) !== false)
                && (empty($filters['status']) || $tour->tour_status === $filters['status'])
                && (empty($filters['date']) || substr((string) $tour->departure_date, 0, 10) === $filters['date']);
        })->values();
        return view('guide.bang-dieu-khien', compact('tours', 'visibleTours', 'guideName'));
    }

    public function detail(Request $request, $tourId)
    {
        $guideId = $this->resolveGuideId($request);
        $tour = $this->guideAssignments->getAssignedTourDetail($guideId, $tourId, (int) $request->input('groupNumber', 1));
        if (!$tour) {
            toastr()->error('Bạn không có quyền xem tour này.', 'Thông báo');
            return redirect()->route('guide.dashboard');
        }

        $itinerary = \Illuminate\Support\Facades\Schema::hasTable('tbl_timeline')
            ? DB::table('tbl_timeline')->where('tourId', $tourId)->orderBy('timelineId')->get()
            : collect();
        $daily = app(\App\Services\DiemDanhTheoNgay::class)->selection($request, $tour->startDate, $tour->endDate);
        $guests = $this->guideAssignments->getPassengersForTour($tourId, $guideId, (int) $request->input('groupNumber', 1), $daily['attendanceDate']);

        $incidentsReady = \Illuminate\Support\Facades\Schema::hasTable('tbl_guide_incidents');
        $incidents = $incidentsReady ? DB::table('tbl_guide_incidents')->where('tour_id',$tourId)->where('groupNumber',$tour->groupNumber)->where('guide_id',$guideId)->orderByDesc('id')->paginate(10, ['*'], 'incident_page')->withQueryString() : collect();
        return view('guide.chi-tiet-tour', compact('tour', 'guests', 'incidentsReady', 'incidents', 'itinerary') + $daily);
    }

    public function downloadManifest(Request $request, $tourId, $format)
    {
        $guideId = $this->resolveGuideId($request);
        $tour = $this->guideAssignments->getAssignedTourDetail($guideId, $tourId, (int) $request->input('groupNumber', 1));
        if (!$tour) {
            abort(403);
        }

        $rows = $this->bookings->getApprovedPassengerManifest($tourId, (int) $request->input('groupNumber', 1));
        if ($rows->isEmpty()) {
            abort(404, 'Chưa có booking đã duyệt cho tour này.');
        }

        if ($format === 'pdf') {
            return Pdf::loadView('exports.danh-sach-doan-pdf', compact('tour', 'rows'))
                ->download('tour-' . $tourId . '-passengers.pdf');
        }

        if (in_array($format, ['xls', 'xlsx'], true)) {
            $content = app(\App\Services\XuatDanhSachHanhKhach::class)->excel($tour, $rows);
            return response($content, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="tour-' . $tourId . '-passengers.xlsx"',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        abort(404);
    }

    public function updateTourStatus(Request $request, $tourId)
    {
        $guideId = $this->resolveGuideId($request);
        $groupNumber = (int) $request->input('groupNumber', 1);
        $request->validate([
            'groupNumber' => 'required|integer|min:1',
            'tour_status' => 'required|in:assigned,in_progress,completed,cancelled',
            'incident_note' => 'nullable|string|max:5000',
            'summary_report' => 'nullable|string|max:10000',
        ]);

        app(\App\Services\HanhTrinhHuongDanVien::class)->update($guideId, (int) $tourId, $groupNumber,
            $request->only(['tour_status', 'incident_note', 'summary_report']));

        toastr()->success('Cập nhật trạng thái tour thành công.', 'Thông báo');
        return redirect()->route('guide.tour-detail', ['tourId' => $tourId, 'groupNumber' => $request->input('groupNumber', 1)]);
    }

    public function updateGuestStatus(Request $request, $tourId)
    {
        $guideId = $this->resolveGuideId($request);
        $data = $request->validate([
            'groupNumber' => 'required|integer|min:1',
            'booking_id' => 'required|integer|min:1',
            'passenger_number' => 'required|integer|min:1',
            'attendance_date' => 'required|date_format:Y-m-d',
            'guest_status' => 'required|in:unmarked,present,absent',
            'guest_note' => 'nullable|string|max:1000',
            'change_reason' => 'nullable|string|max:2000',
        ]);
        app(\App\Services\HanhTrinhHuongDanVien::class)->attendance(
            $guideId, (int) $tourId, (int) $data['groupNumber'], $data);

        toastr()->success('Cập nhật trạng thái khách thành công.', 'Thông báo');
        return back();
    }

    public function reportIncident(Request $request, int $tourId)
    {
        $data = $request->validate([
            'groupNumber'=>'required|integer|min:1', 'content'=>'required|string|max:5000',
            'note'=>'nullable|string|max:2000', 'submission_key'=>'required|uuid',
            'occurred_at'=>'required|date_format:Y-m-d\TH:i|before_or_equal:'.now('Asia/Ho_Chi_Minh')->format('Y-m-d\TH:i'),
        ]);
        app(\App\Services\BaoCaoSuCo::class)->send($this->resolveGuideId($request), $tourId, (int)$data['groupNumber'], $data);
        return redirect()->route('guide.tour-detail', ['tourId'=>$tourId,'groupNumber'=>$data['groupNumber']])->with('incident_success','Đã gửi báo cáo sự cố cho quản trị viên.');
    }

    public function profile(Request $request)
    {
        $guideName = $request->session()->get('guide');
        $guide = DB::table('tbl_admin')->where('username', $guideName)->first();
        $supportsPhone = \Illuminate\Support\Facades\Schema::hasColumn('tbl_admin', 'phone');

        return view('guide.ho-so', compact('guide', 'guideName', 'supportsPhone'));
    }

    public function updateProfile(Request $request)
    {
        $guideName = $request->session()->get('guide');
        $data = $request->validate([
            'full_name' => 'required|string|max:100',
            'email' => 'required|string|email|max:254',
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ()-]{9,20}$/'],
            'address' => 'nullable|string|max:255',
        ], [], [
            'full_name' => 'Họ và tên', 'email' => 'Email',
            'phone' => 'Số điện thoại', 'address' => 'Địa chỉ',
        ]);

        $changes = [
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'address' => $data['address'] ?? null,
        ];
        if ($request->has('language_selection')) {
            $profile = \App\Services\HoSoHuongDanVien::validated($request);
            if (array_key_exists('languages',$profile)) $changes['languages']=$profile['languages'];
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('tbl_admin', 'phone')) {
            $changes['phone'] = $data['phone'] ?? null;
        } elseif (!empty($data['phone'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['phone' => 'Database hiện tại chưa hỗ trợ lưu số điện thoại hướng dẫn viên.']);
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('tbl_admin', 'updated_at')) {
            $changes['updated_at'] = now();
        }
        DB::table('tbl_admin')->where('username', $guideName)
            ->where('adminId', $request->session()->get('guide_id'))->update($changes);

        toastr()->success('Cập nhật thông tin cá nhân thành công.', 'Thông báo');
        return redirect()->route('guide.profile')->with('guide_success', 'Cập nhật thông tin cá nhân thành công.');
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string|max:255',
            'password' => 'required|string|min:8|max:72|confirmed|different:current_password',
        ], [], ['current_password' => 'Mật khẩu hiện tại', 'password' => 'Mật khẩu mới']);
        DB::transaction(function () use ($request, $data) {
            $query = DB::table('tbl_admin')->where('adminId', $request->session()->get('guide_id'))
                ->where('username', $request->session()->get('guide'));
            $guide = (clone $query)->lockForUpdate()->first();
            abort_unless($guide, 403);
            if (!\App\Services\MatKhau::verify($data['current_password'], $guide->password)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'current_password' => 'Mật khẩu hiện tại không đúng.',
                ]);
            }
            $query->update(['password' => \Illuminate\Support\Facades\Hash::make($data['password'])]);
        });
        $request->session()->regenerate();
        return redirect()->route('guide.profile')->with('guide_success', 'Đã đổi mật khẩu thành công.');
    }

    private function resolveGuideId(Request $request): int
    {
        $guideId = (int) $request->session()->get('guide_id', 0);
        $guideName = $request->session()->get('guide');

        if (empty($guideName)) {
            return $guideId;
        }

        $guide = DB::table('tbl_admin')
            ->where('username', $guideName)
            ->value('adminId');

        if ($guide) {
            $request->session()->put('guide_id', (int) $guide);
            return (int) $guide;
        }

        return 0;
    }
}
