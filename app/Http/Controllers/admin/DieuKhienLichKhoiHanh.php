<?php
namespace App\Http\Controllers\admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DieuKhienLichKhoiHanh extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'from' => 'required_with:to|nullable|date_format:d/m/Y',
            'to' => 'required_with:from|nullable|date_format:d/m/Y|after_or_equal:from',
            'date' => 'nullable|date_format:Y-m-d',
            'reference_date' => 'nullable|date_format:d/m/Y',
            'period' => 'nullable|in:day,week,month',
        ], [
            'from.required_with' => 'Vui lòng nhập ngày bắt đầu.',
            'to.required_with' => 'Vui lòng nhập ngày kết thúc.',
            'from.date_format' => 'Từ ngày phải là ngày hợp lệ theo dạng ngày/tháng/năm.',
            'to.date_format' => 'Đến ngày phải là ngày hợp lệ theo dạng ngày/tháng/năm.',
            'to.after_or_equal' => 'Đến ngày phải bằng hoặc sau Từ ngày.',
            'reference_date.date_format' => 'Vui lòng nhập ngày hợp lệ theo dạng ngày/tháng/năm, ví dụ 01/12/2026.',
        ]);
        $date = !empty($data['reference_date'])
            ? Carbon::createFromFormat('!d/m/Y', $data['reference_date'])
            : Carbon::parse($data['date'] ?? now()->toDateString());
        $period = $data['period'] ?? 'week';
        $from = $date->copy()->startOfDay(); $to = $date->copy()->endOfDay();
        if ($period === 'week') { $from->startOfWeek(); $to->endOfWeek(); }
        if ($period === 'month') { $from->startOfMonth(); $to->endOfMonth(); }
        if (!empty($data['from']) && !empty($data['to'])) {
            $from = Carbon::createFromFormat('!d/m/Y', $data['from'])->startOfDay();
            $to = Carbon::createFromFormat('!d/m/Y', $data['to'])->endOfDay();
        }
        $groups = DB::table('tbl_booking')->where('bookingStatus', '!=', 'c')
            ->select('tourId', 'groupNumber')
            ->selectRaw('SUM(numAdults + numChildren) as registered')
            ->selectRaw("SUM(CASE WHEN bookingStatus IN ('y','f') THEN numAdults + numChildren ELSE 0 END) as confirmed")
            ->selectRaw('MAX(transportName) as transportName')->groupBy('tourId', 'groupNumber');
        $departures = DB::table('tbl_tours as t')->joinSub($groups, 'g', fn ($join) => $join->on('g.tourId', '=', 't.tourId'))
            ->whereBetween('t.startDate', [$from, $to])->select('t.tourId', 't.title', 't.startDate', 't.endDate', 't.minGuests', 't.maxGuests', 'g.*')
            ->orderBy('t.startDate')->orderBy('t.tourId')->orderBy('g.groupNumber')->paginate(15)->withQueryString();
        $assignments = DB::table('tbl_guide_assignments')->whereIn('tour_id', $departures->pluck('tourId'))
            ->orderByDesc('updated_at')->orderByDesc('assignment_id')->get()
            ->unique(fn ($assignment) => $assignment->tour_id.':'.$assignment->groupNumber)
            ->keyBy(fn ($assignment) => $assignment->tour_id.':'.$assignment->groupNumber);
        foreach ($departures as $departure) {
            $departure->pickup = app(\App\Services\DiemDonTour::class)->forGroup((int) $departure->tourId, (int) $departure->groupNumber);
            $departure->tripStatus = $assignments->get($departure->tourId.':'.$departure->groupNumber)->tour_status ?? null;
            $departure->overdue = in_array($departure->tripStatus, [null, 'assigned'], true)
                && Carbon::parse($departure->startDate)->startOfDay()->lt(now()->startOfDay());
        }
        return view('admin.lich-khoi-hanh', compact('departures', 'date', 'period', 'from', 'to') + ['title' => 'Lịch khởi hành']);
    }

    public function passengers(Request $request, int $tourId, int $group)
    {
        $tour = DB::table('tbl_tours')->where('tourId', $tourId)->first();
        abort_unless($tour, 404);
        $daily = app(\App\Services\DiemDanhTheoNgay::class)->selection($request, $tour->startDate, $tour->endDate);
        $passengers = DB::table('tbl_booking_passengers as p')->join('tbl_booking as b', 'b.bookingId', '=', 'p.bookingId')
            ->where('b.tourId', $tourId)->where('b.groupNumber', $group)->where('b.bookingStatus', '!=', 'c')
            ->select('p.*', 'b.bookingStatus')->orderBy('b.bookingId')->orderBy('p.passengerNumber')->paginate(30)->withQueryString();
        $attendance = collect();
        if ($daily['dailyReady']) {
            $attendance = DB::table('tbl_guide_passenger_attendance as a')
                ->join('tbl_booking as b', 'b.bookingId', '=', 'a.bookingId')
                ->where('b.tourId', $tourId)->where('b.groupNumber', $group)
                ->where('a.attendance_date', $daily['attendanceDate'])->select('a.*')->orderBy('a.updated_at')->orderBy('a.id')->get()
                ->keyBy(fn ($row) => $row->bookingId.':'.$row->passengerNumber);
        }
        $historyReady = \Illuminate\Support\Facades\Schema::hasTable('tbl_attendance_history');
        $history = $historyReady ? DB::table('tbl_attendance_history')->where('tour_id',$tourId)->where('groupNumber',$group)
            ->where('attendance_date',$daily['attendanceDate'])->whereIn('bookingId',$passengers->pluck('bookingId'))
            ->orderByDesc('id')->get()->groupBy(fn($row)=>$row->bookingId.':'.$row->passengerNumber) : collect();
        $profileHistory = \Illuminate\Support\Facades\Schema::hasTable('tbl_passenger_profile_history')
            ? DB::table('tbl_passenger_profile_history')->whereIn('bookingId',$passengers->pluck('bookingId'))->orderByDesc('id')->get()->groupBy(fn($r)=>$r->bookingId.':'.$r->passengerNumber) : collect();
        return view('admin.khach-theo-doan', compact('tour', 'group', 'passengers', 'attendance', 'history', 'historyReady', 'profileHistory') + $daily + ['title' => 'Danh sách khách theo đoàn']);
    }
}
