<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\admin\DuLieuDatTour;
use App\Models\admin\DuLieuPhanCongHuongDanVien;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class DieuKhienPhanCongHuongDanVien extends Controller
{
    protected $assignment;
    protected $bookings;

    public function __construct()
    {
        $this->assignment = new DuLieuPhanCongHuongDanVien();
        $this->bookings = new DuLieuDatTour();
    }

    public function index(Request $request)
    {
        $title = 'Phân công hướng dẫn viên';
        $guides = $this->assignment->getGuides();
        $tours = $this->assignment->getTours();
        $languageNeeds = app(\App\Services\NgonNguDoan::class)->requirements();
        foreach ($tours as $tour) $tour->languageNeeds = $languageNeeds[$tour->id.':'.$tour->groupNumber] ?? ['languages'=>[], 'unknown'=>0];
        $languageSummaries = app(\App\Services\NgonNguDoan::class)->summaries();
        foreach ($tours as $tour) $tour->languageSummary = $languageSummaries[$tour->id.':'.$tour->groupNumber] ?? 'Chưa có dữ liệu quốc tịch/ngôn ngữ của khách đã xác nhận.';
        $filters = $request->validate([
            'guide_id' => 'nullable|integer|min:1',
            'q' => 'nullable|string|max:100',
            'date' => 'nullable|date_format:Y-m-d',
            'assignment_state' => 'nullable|in:assigned,unassigned',
            'page' => 'nullable|integer|min:1',
        ]);
        $allAssignments = $this->assignment->getAssignments();
        $assignments = $request->filled('guide_id') ? $allAssignments->where('guide_id', $request->integer('guide_id')) : $allAssignments;

        $assignmentsByGroup = $allAssignments->groupBy(fn ($assignment) => $assignment->tour_id . ':' . $assignment->groupNumber);
        $filteredGroups = $tours->filter(function ($tour) use ($filters, $assignmentsByGroup) {
            $groupAssignments = $assignmentsByGroup->get($tour->id . ':' . $tour->groupNumber, collect());
            return (empty($filters['q']) || mb_stripos($tour->title, trim($filters['q'])) !== false)
                && (empty($filters['date']) || substr((string) $tour->startDate, 0, 10) === $filters['date'])
                && (empty($filters['guide_id']) || $groupAssignments->contains('guide_id', (int) $filters['guide_id']))
                && (empty($filters['assignment_state']) || ($filters['assignment_state'] === 'assigned' ? $groupAssignments->isNotEmpty() : $groupAssignments->isEmpty()));
        })->values();
        $page = $request->integer('page', 1);
        $groupPage = new \Illuminate\Pagination\LengthAwarePaginator($filteredGroups->forPage($page, 8)->values(), $filteredGroups->count(), 8, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        return view('admin.phan-cong-huong-dan-vien', compact('title', 'guides', 'tours', 'assignments', 'allAssignments', 'assignmentsByGroup', 'groupPage'));
    }

    public function assign(Request $request)
    {
        $parts = explode(':', (string) $request->input('tour_id'));
        $request->merge(['tour_id' => $parts[0], 'groupNumber' => $parts[1] ?? 1]);
        $request->validate([
            'guide_id' => 'required|integer|min:1',
            'tour_id' => 'required|integer|min:1',
            'groupNumber' => 'required|integer|min:1',
            'tour_status' => 'nullable|in:assigned,in_progress,completed,cancelled',
            'meeting_point' => 'nullable|string|max:255',
            'meeting_time' => 'nullable|date_format:H:i',
            'contact_phone' => ['nullable', 'regex:/^\+?[0-9][0-9 ()-]{7,24}[0-9]$/'],
            'departure_date' => 'nullable|date_format:Y-m-d',
            'incident_note' => 'nullable|string|max:5000',
            'change_reason' => 'nullable|string|max:2000',
            'confirm_reassignment' => 'sometimes|accepted',
        ]);

        abort_unless(DB::table('tbl_booking')->where('tourId', $request->tour_id)->where('groupNumber', $request->groupNumber)->where('bookingStatus', '!=', 'c')->exists(), 422, 'Đoàn không tồn tại.');
        $result = $this->assignment->assignTour([
            'groupNumber' => $request->integer('groupNumber'),
            'guide_id' => $request->input('guide_id'),
            'tour_id' => $request->input('tour_id'),
            'meeting_point' => $request->input('meeting_point'),
            'departure_date' => $request->input('departure_date'),
            'meeting_time' => $request->input('meeting_time'),
            'contact_phone' => $request->input('contact_phone'),
            'tour_status' => $request->input('tour_status'),
            'incident_note' => $request->input('incident_note'),
            'change_reason' => $request->input('change_reason'),
            'confirm_reassignment' => $request->boolean('confirm_reassignment'),
        ]);

        if ($result) {
            toastr()->success('Phân công tour cho hướng dẫn viên thành công.', 'Thông báo');
            return redirect()->route('admin.guide-assignment');
        }

        toastr()->error('Không thể phân công tour. Vui lòng kiểm tra bảng dữ liệu.', 'Thông báo');
        return redirect()->route('admin.guide-assignment');
    }

    public function updatePickup(Request $request, int $id)
    {
        $data = $request->validate([
            'departure_date' => 'required|date_format:Y-m-d',
            'meeting_time' => 'required|date_format:H:i',
            'contact_phone' => ['required', 'regex:/^\+?[0-9][0-9 ()-]{7,24}[0-9]$/'],
        ]);
        DB::transaction(function () use ($id, $data) {
            $reference = DB::table('tbl_guide_assignments')->where('assignment_id', $id)->first();
            abort_unless($reference, 404);
            $groupGuides = DB::table('tbl_guide_assignments')->where('tour_id', $reference->tour_id)
                ->where('groupNumber', $reference->groupNumber)->pluck('guide_id');
            DB::table('tbl_admin')->whereIn('adminId', $groupGuides)->orderBy('adminId')->lockForUpdate()->get();
            $tour = DB::table('tbl_tours')->where('tourId', $reference->tour_id)->lockForUpdate()->first();
            $assignment = DB::table('tbl_guide_assignments')->where('assignment_id', $id)->lockForUpdate()->first();
            abort_unless($assignment, 404);
            if (in_array($assignment->tour_status, ['completed', 'cancelled'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['departure_date' => 'Không sửa lịch tập trung của chuyến đã kết thúc/hủy.']);
            }
            abort_unless($tour, 404);
            app(\App\Services\LichPhanCongHuongDanVien::class)->date($tour, $data['departure_date']);
            $guideIds = DB::table('tbl_guide_assignments')->where('tour_id', $assignment->tour_id)
                ->where('groupNumber', $assignment->groupNumber)->where('tour_status', '!=', 'cancelled')->pluck('guide_id');
            foreach ($guideIds as $guideId) {
                app(\App\Services\LichPhanCongHuongDanVien::class)->check((int) $guideId, $tour, (int) $assignment->groupNumber);
            }
            DB::table('tbl_guide_assignments')->where('tour_id', $assignment->tour_id)->where('groupNumber', $assignment->groupNumber)
                ->update(['departure_date' => $data['departure_date'], 'meeting_time' => $data['meeting_time']]);
            DB::table('tbl_guide_assignments')->where('assignment_id', $id)->update(['contact_phone' => $data['contact_phone'], 'updated_at' => now()]);
            \App\Services\LichSuXuLy::group((int) $assignment->tour_id, (int) $assignment->groupNumber, 'Cập nhật giờ tập trung', (array) $assignment, $data);
        });
        return back()->with('success', 'Đã cập nhật điểm đón cho đoàn. Khách xem được trong chi tiết đơn.');
    }

    public function sendManifest(Request $request)
    {
        $request->validate([
            'guide_id' => 'required|integer',
            'tour_id' => 'required|integer',
            'format' => 'required|in:pdf,xls',
            'groupNumber' => 'required|integer|min:1',
        ]);

        $guide = \App\Services\QuanLyHuongDanVien::guides(DB::table('tbl_admin'))
            ->where('adminId', $request->guide_id)->where('guideEnabled', true)->first();
        abort_unless($guide && DB::table('tbl_guide_assignments')->where('guide_id', $request->guide_id)
            ->where('tour_id', $request->tour_id)->where('groupNumber', $request->integer('groupNumber'))
            ->where('tour_status', '!=', 'cancelled')->exists(), 422, 'Người nhận phải là hướng dẫn viên đang được phân công đúng đoàn.');
        $tour = DB::table('tbl_tours')->where('tourId', $request->tour_id)->first();
        $rows = $this->bookings->getApprovedPassengerManifest($request->tour_id, (int) $request->input('groupNumber', 1));

        if (!$guide || !$tour || !$guide->email) {
            toastr()->error('Hướng dẫn viên hoặc email chưa hợp lệ.', 'Thông báo');
            return back();
        }

        if ($rows->isEmpty()) {
            toastr()->error('Tour chưa có booking đã duyệt để gửi.', 'Thông báo');
            return back();
        }

        $assignment = DB::table('tbl_guide_assignments')->where('guide_id', $request->guide_id)
            ->where('tour_id', $request->tour_id)->where('groupNumber', $request->integer('groupNumber'))->first();
        $tour->groupNumber = $request->integer('groupNumber');
        $tour->meeting_time = $assignment->meeting_time ?? null;
        $tour->departure_date = $assignment->departure_date ?? $tour->startDate;

        if ($request->format === 'pdf') {
            $attachment = Pdf::loadView('exports.danh-sach-doan-pdf', compact('tour', 'rows'))->output();
            $filename = 'tour-' . $tour->tourId . '-passengers.pdf';
            $mime = 'application/pdf';
        } else {
            $attachment = view('exports.danh-sach-doan-excel', compact('tour', 'rows'))->render();
            $filename = 'tour-' . $tour->tourId . '-passengers.xls';
            $mime = 'application/vnd.ms-excel';
        }

        try {
            Mail::send('admin.emails.danh-sach-doan', compact('tour'), function ($message) use ($guide, $tour, $attachment, $filename, $mime) {
                $message->to($guide->email)
                    ->subject('Danh sách hành khách tour ' . $tour->title)
                    ->attachData($attachment, $filename, ['mime' => $mime]);
            });
        } catch (\Throwable $exception) {
            toastr()->error('Không thể gửi manifest: ' . $exception->getMessage(), 'Thông báo');
            return back();
        }

        toastr()->success('Đã gửi manifest cho hướng dẫn viên.', 'Thông báo');
        return back();
    }

    public function addGuide(Request $request)
    {
        $profile = \App\Services\HoSoHuongDanVien::validated($request);
        $request->validate([
            'password' => 'required|string|min:6|max:72',
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:254',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'description' => 'nullable|string|max:500',
        ]);

        $avatarFileName = null;
        if ($request->hasFile('avatar')) {
            $avatar = $request->file('avatar');
            $avatarFileName = 'guide_' . time() . '_' . uniqid() . '.' . $avatar->getClientOriginalExtension();
            $uploadPath = public_path('admin/assets/images/user-profile');

            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }

            $avatar->move($uploadPath, $avatarFileName);
        }

        $result = $this->assignment->createGuide(array_merge($profile, [
            'password' => $request->input('password'),
            'full_name' => $request->input('full_name'),
            'email' => $request->input('email'),
            'avatar' => $avatarFileName,
            'description' => $request->input('description'),
        ]));

        if ($result) {
            $sent = app(\App\Services\ThuTaiKhoanHuongDanVien::class)->send(
                $request->input('email'), $result, $request->input('password'));
            return redirect()->route('admin.guides')->with('guide_account_mail_sent', $sent)->with('guide_account_notice', $sent
                ? 'Đã tạo tài khoản. Máy chủ email đã chấp nhận thư gửi đến ' . trim($request->input('email')) . '. Chưa xác nhận thư đã vào hộp thư đến. Hãy kiểm tra đúng email, mục thư rác; nếu vẫn thiếu, kiểm tra thư báo lỗi trả về trong hộp thư gửi.'
                : 'Đã tạo tài khoản nhưng chưa gửi được email. Kiểm tra cấu hình SMTP; không cần tạo lại tài khoản. Admin cần chuyển thông tin đăng nhập cho hướng dẫn viên qua kênh riêng.');
        }

        toastr()->error('Tên hướng dẫn viên đã tồn tại hoặc dữ liệu không hợp lệ.', 'Thông báo');
        return redirect()->route('admin.guide-assignment');
    }

    public function deleteGuide($id)
    {
        app(\App\Services\QuanLyHuongDanVien::class)->change((int) $id, null);
        return back()->with('success', 'Đã xóa tài khoản chưa có lịch sử phân công.');
    }

    public function updateGuide(Request $request, $id)
    {
        $guide = \App\Services\QuanLyHuongDanVien::guides(DB::table('tbl_admin'))->where('adminId', $id)->first();

        if (!$guide) {
            toastr()->error('Hướng dẫn viên không tồn tại.', 'Thông báo');
            return redirect()->route('admin.guide-assignment');
        }

        if (strtolower((string) $guide->username) === 'admin') {
            toastr()->error('Không thể sửa tài khoản admin chính.', 'Thông báo');
            return redirect()->route('admin.guide-assignment');
        }

        $request->validate([
            'username' => 'nullable|string|min:3|unique:tbl_admin,username,' . $id . ',adminId',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'full_name' => 'nullable|string|max:255',
            'email' => 'nullable|email',
            'description' => 'nullable|string|max:500',
        ]);

        $updateData = \App\Services\HoSoHuongDanVien::validated($request);

        if ($request->filled('username')) {
            $updateData['username'] = $request->input('username');
        }

        if ($request->filled('full_name')) {
            $updateData['full_name'] = $request->input('full_name');
        }

        if ($request->filled('email')) {
            $updateData['email'] = $request->input('email');
        }

        if ($request->filled('description')) {
            $updateData['description'] = $request->input('description');
        }

        if (Schema::hasColumn('tbl_admin', 'avatar') && $request->hasFile('avatar')) {
            $avatar = $request->file('avatar');
            $avatarFileName = 'guide_' . time() . '_' . uniqid() . '.' . $avatar->getClientOriginalExtension();
            $uploadPath = public_path('admin/assets/images/user-profile');

            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }

            $avatar->move($uploadPath, $avatarFileName);
            $updateData['avatar'] = $avatarFileName;
        }

        if (Schema::hasColumn('tbl_admin', 'updated_at')) {
            $updateData['updated_at'] = now();
        }

        if (!empty($updateData)) {
            DB::table('tbl_admin')->where('adminId', $id)->update($updateData);
            toastr()->success('Cập nhật hướng dẫn viên thành công.', 'Thông báo');
        } else {
            toastr()->info('Không có dữ liệu nào được thay đổi.', 'Thông báo');
        }

        return back();
    }
}
