<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HanhTrinhHuongDanVien
{
    private function assignment(int $guide, int $tour, int $group): object
    {
        if (DB::table('tbl_guide_assignments')->where('tour_id',$tour)->where('groupNumber',$group)->count() > 1) {
            throw ValidationException::withMessages(['tour_status'=>'Đoàn có phân công trùng. Admin cần đối soát người phụ trách trước.']);
        }
        $row = DB::table('tbl_guide_assignments')->where('guide_id', $guide)
            ->where('tour_id', $tour)->where('groupNumber', $group)->lockForUpdate()->first();
        abort_unless($row, 403);
        return $row;
    }

    public function attendance(int $guide, int $tour, int $group, array $data): void
    {
        DB::transaction(function () use ($guide, $tour, $group, $data) {
            $assignment = $this->assignment($guide, $tour, $group);
            if (!$assignment->departure_date || Carbon::parse($assignment->departure_date)->startOfDay()->gt(now())) {
                throw ValidationException::withMessages(['guest_status' => 'Chỉ được điểm danh từ ngày khởi hành. Nếu thiếu lịch, vui lòng liên hệ admin.']);
            }
            if (in_array($assignment->tour_status, ['completed', 'cancelled'], true)) {
                throw ValidationException::withMessages(['guest_status' => 'Chuyến đã kết thúc hoặc hủy, không thể sửa điểm danh.']);
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('tbl_guide_passenger_attendance', 'attendance_date')) {
                throw ValidationException::withMessages(['attendance_date'=>'Cần cập nhật database để điểm danh theo ngày.']);
            }
            $tourRow = DB::table('tbl_tours')->where('tourId', $tour)->first();
            $day = $data['attendance_date'];
            $start = $tourRow->startDate ?? null;
            $end = $tourRow->endDate ?? null;
            if (!$start || !$end || $day < Carbon::parse($start)->toDateString()
                || $day > Carbon::parse($end)->toDateString()
                || $day > now('Asia/Ho_Chi_Minh')->toDateString()
                || $day < Carbon::parse($assignment->departure_date)->toDateString()) {
                throw ValidationException::withMessages(['attendance_date'=>'Chỉ điểm danh ngày đã đến trong lịch tour.']);
            }
            $booking = DB::table('tbl_booking')->where('bookingId', $data['booking_id'])
                ->where('tourId', $tour)->where('groupNumber', $group)
                ->whereIn('bookingStatus', ['y', 'f'])->lockForUpdate()->first();
            abort_unless($booking, 403);
            abort_unless(DB::table('tbl_booking_passengers')->where('bookingId', $booking->bookingId)
                ->where('passengerNumber', $data['passenger_number'])->exists(), 403);
            if (!\Illuminate\Support\Facades\Schema::hasTable('tbl_attendance_history')) {
                throw ValidationException::withMessages(['guest_status'=>'Cần cập nhật database lịch sử điểm danh trước khi lưu.']);
            }
            $reason = trim($data['change_reason'] ?? '');
            if ($day < now('Asia/Ho_Chi_Minh')->toDateString() && mb_strlen($reason) < 10) {
                throw ValidationException::withMessages(['change_reason'=>'Điểm danh bổ sung hoặc sửa ngày cũ cần lý do ít nhất 10 ký tự.']);
            }
            $previous = DB::table('tbl_guide_passenger_attendance')->where('bookingId',$booking->bookingId)
                ->where('passengerNumber',$data['passenger_number'])->where('attendance_date',$day)
                ->orderByDesc('updated_at')->orderByDesc('id')->first();
            if ($previous && $previous->status === $data['guest_status'] && (string)$previous->note === (string)($data['guest_note'] ?? '')) return;
            $actor = DB::table('tbl_admin')->where('adminId',$guide)->value('username');
            DB::table('tbl_attendance_history')->insert([
                'tour_id'=>$tour,'groupNumber'=>$group,'bookingId'=>$booking->bookingId,'passengerNumber'=>$data['passenger_number'],
                'attendance_date'=>$day,'guide_id'=>$guide,'actor'=>$actor ?: 'HDV #'.$guide,
                'before_status'=>$previous->status ?? 'unmarked','after_status'=>$data['guest_status'],
                'before_note'=>$previous->note ?? null,'after_note'=>$data['guest_note'] ?? null,
                'reason'=>$reason ?: null,'created_at'=>now(),
            ]);
            $key = ['attendance_date' => $day, 'guide_id' => $guide, 'bookingId' => $booking->bookingId, 'passengerNumber' => $data['passenger_number']];
            $existing = DB::table('tbl_guide_passenger_attendance')->where($key)->first();
            DB::table('tbl_guide_passenger_attendance')->updateOrInsert($key, [
                'status' => $data['guest_status'], 'note' => $data['guest_note'] ?? null,
                'created_at' => $existing->created_at ?? now(), 'updated_at' => now(),
            ]);
        });
    }

    public function update(int $guide, int $tourId, int $group, array $data): void
    {
        DB::transaction(function () use ($guide, $tourId, $group, $data) {
            $row = $this->assignment($guide, $tourId, $group);
            $current = $row->tour_status;
            $target = $data['tour_status'];
            if ($target !== $current) {
                $next = ['assigned' => 'in_progress', 'in_progress' => 'completed'];
                if (($next[$current] ?? null) !== $target) {
                    throw ValidationException::withMessages(['tour_status' => 'Chỉ chuyển từ Đã phân công sang Đang diễn ra, rồi Đã hoàn thành.']);
                }
                $tour = DB::table('tbl_tours')->where('tourId', $tourId)->first();
                $departure = $row->departure_date ?: ($tour->startDate ?? null);
                if ($target === 'in_progress') {
                    if (!$departure || Carbon::parse($departure)->startOfDay()->gt(now())) {
                        throw ValidationException::withMessages(['tour_status' => 'Chưa đến ngày khởi hành hoặc chưa có lịch khởi hành.']);
                    }
                    if (!empty($tour->endDate) && Carbon::parse($tour->endDate)->endOfDay()->lt(now())) {
                        throw ValidationException::withMessages(['tour_status' => 'Lịch tour đã kết thúc. Vui lòng liên hệ quản trị viên kiểm tra.']);
                    }
                    if (!app(NhomTour::class)->summary($tourId, $group)->ready) {
                        throw ValidationException::withMessages(['tour_status' => 'Đoàn chưa đủ số khách đã xác nhận tối thiểu để khởi hành.']);
                    }
                }
                if ($target === 'completed' && (empty($tour->endDate) || Carbon::parse($tour->endDate)->gt(now()))) {
                    throw ValidationException::withMessages(['tour_status' => 'Chỉ hoàn thành chuyến từ thời điểm kết thúc đã lên lịch.']);
                }
            }
            if ($target === 'completed' && trim($data['summary_report'] ?? $row->summary_report ?? '') === '') {
                throw ValidationException::withMessages(['summary_report'=>'Cần nhập báo cáo tổng kết trước khi hoàn thành chuyến.']);
            }
            DB::table('tbl_guide_assignments')->where('assignment_id', $row->assignment_id)->update([
                'tour_status' => $target, 'incident_note' => $data['incident_note'] ?? null,
                'summary_report' => $data['summary_report'] ?? $row->summary_report, 'updated_at' => now(),
            ]);
        });
    }
}
