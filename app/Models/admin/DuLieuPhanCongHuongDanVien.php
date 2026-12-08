<?php

namespace App\Models\admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DuLieuPhanCongHuongDanVien extends Model
{
    use HasFactory;

    protected $table = 'tbl_guide_assignments';

    public function getGuides()
    {
        $select = ['adminId as guide_id', 'username as name', 'email'];

        if (Schema::hasColumn('tbl_admin', 'full_name')) {
            $select[] = 'full_name';
        }

        if (Schema::hasColumn('tbl_admin', 'avatar')) {
            $select[] = 'avatar';
        }

        if (Schema::hasColumn('tbl_admin', 'description')) {
            $select[] = 'description';
        }

        foreach (['specialties', 'languages', 'qualifications'] as $field) {
            if (Schema::hasColumn('tbl_admin', $field)) $select[] = $field;
        }
        $query = DB::table('tbl_admin')->select($select);

        if (Schema::hasColumn('tbl_admin', 'role')) {
            $query->where('role', 'guide');
        } else {
            $query->where('username', '!=', 'admin');
        }

        $query->where('guideEnabled', true);
        return $query->orderBy('username')->get();
    }

    public function getTours()
    {
        if (!Schema::hasTable('tbl_booking')) {
            return collect();
        }

        return DB::table('tbl_tours as t')
            ->join('tbl_booking as b', 'b.tourId', '=', 't.tourId')
            ->where('b.bookingStatus', '!=', 'c')
            ->select('t.tourId as id', 't.title', 't.destination', 't.time', 't.minGuests', 't.maxGuests', 'b.groupNumber', 't.startDate', 't.endDate', 't.pickupPoint')
            ->selectRaw('SUM(b.numAdults + b.numChildren) as registered_guests')
            ->selectRaw("SUM(CASE WHEN b.bookingStatus IN ('y', 'f') THEN b.numAdults + b.numChildren ELSE 0 END) as confirmed_guests")
            ->groupBy('t.tourId', 't.title', 't.destination', 't.time', 't.minGuests', 't.maxGuests', 'b.groupNumber', 't.startDate', 't.endDate', 't.pickupPoint')
            ->orderByDesc('t.tourId')
            ->get();
    }

    public function getAssignments()
    {
        return DB::table('tbl_guide_assignments as ga')
            ->leftJoin('tbl_admin as a', 'a.adminId', '=', 'ga.guide_id')
            ->leftJoin('tbl_tours as t', 't.tourId', '=', 'ga.tour_id')
            ->select(
                'ga.assignment_id',
                'ga.groupNumber',
                'ga.guide_id',
                'ga.tour_id',
                't.pickupPoint as meeting_point',
                'ga.departure_date',
                'ga.meeting_time',
                'ga.contact_phone',
                'ga.tour_status',
                't.startDate', 't.endDate', 'ga.incident_note',
                'a.username as guide_name',
                't.title as tour_title',
                't.destination as tour_destination'
            )
            ->orderByDesc('ga.assignment_id')
            ->get();
    }

    public function assignTour(array $data)
    {
        return DB::transaction(function () use ($data) {
            $guide = \App\Services\QuanLyHuongDanVien::guides(DB::table('tbl_admin'))->where('adminId', $data['guide_id'])->where('guideEnabled', true)->lockForUpdate()->first();
            if (!$guide) throw \Illuminate\Validation\ValidationException::withMessages(['guide_id' => 'Hướng dẫn viên đã bị khóa hoặc không tồn tại. Vui lòng chọn lại.']);
        if (Schema::hasTable($this->table)) {
            $tour = DB::table('tbl_tours')->where('tourId', $data['tour_id'])->lockForUpdate()->first();
            abort_unless($tour, 422, 'Tour không tồn tại.');
            $key = ['tour_id' => $data['tour_id'], 'groupNumber' => $data['groupNumber']];
            $existing = DB::table($this->table)->where($key)->lockForUpdate()->get();
            if ($existing->count() > 1) throw \Illuminate\Validation\ValidationException::withMessages(['guide_id'=>'Đoàn đang có nhiều phân công cũ. Cần đối soát người phụ trách trước khi thay đổi để giữ đúng lịch sử.']);
            $current = $existing->first();
            $status = $current->tour_status ?? 'assigned';
            $changing = $current && (int) $current->guide_id !== (int) $data['guide_id'];
            if ($changing && $status === 'in_progress') {
                validator($data, ['change_reason'=>'required|string|min:10|max:2000', 'confirm_reassignment'=>'accepted'], [
                    'change_reason.required'=>'Vui lòng ghi lý do đổi HDV khi đoàn đang chạy.',
                    'change_reason.min'=>'Lý do cần ít nhất 10 ký tự.',
                    'confirm_reassignment.accepted'=>'Vui lòng xác nhận bàn giao đoàn đang chạy cho HDV mới.',
                ])->validate();
            }

            if (isset($data['tour_status']) && $data['tour_status'] !== $status) {
                throw \Illuminate\Validation\ValidationException::withMessages(['tour_status' => 'Phân công không được đổi trạng thái chuyến. Hướng dẫn viên cập nhật tiến trình trong chuyến được giao.']);
            }
            $schedule = app(\App\Services\LichPhanCongHuongDanVien::class);
            $data['departure_date'] = $schedule->date($tour, $data['departure_date'] ?? null);
            if (in_array($status, ['completed', 'cancelled'], true) || (!$current && \Carbon\Carbon::parse($tour->endDate)->endOfDay()->lt(now()))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['tour_id' => 'Không thể phân công hoặc sửa phân công đã kết thúc/hủy.']);
            }
            $schedule->check((int) $data['guide_id'], $tour, (int) $data['groupNumber']);
            $data['tour_status'] = $status;
            $previous = DB::table($this->table)->where('tour_id', $data['tour_id'])->where('groupNumber', $data['groupNumber'])->orderByDesc('updated_at')->first();
            foreach (['meeting_point', 'departure_date', 'meeting_time'] as $field) $data[$field] = ($data[$field] ?? null) ?: ($previous->$field ?? null);
            // Attendance belongs to its original recorder; reassigning a trip must not rewrite history.
            $result = DB::table($this->table)
                ->updateOrInsert(
                    $key,
                    [
                        'guide_id' => $data['guide_id'],
                        'meeting_point' => $data['meeting_point'] ?? null,
                        'departure_date' => $data['departure_date'] ?? null,
                        'meeting_time' => $data['meeting_time'] ?? null,
                        'contact_phone' => ($data['contact_phone'] ?? null) ?: ($current->contact_phone ?? null),
                        'tour_status' => $data['tour_status'] ?? 'assigned',
                        'incident_note' => $data['incident_note'] ?? ($current->incident_note ?? null),
                        'updated_at' => now(),
                    ]
                );
            DB::table($this->table)->where('tour_id', $data['tour_id'])->where('groupNumber', $data['groupNumber'])->update([
                'meeting_point' => $data['meeting_point'], 'departure_date' => $data['departure_date'], 'meeting_time' => $data['meeting_time'],
            ]);
            \App\Services\LichSuXuLy::group((int) $data['tour_id'], (int) $data['groupNumber'], 'Phân công / cập nhật hướng dẫn viên', (array) ($previous ?? []), ['guide_id'=>$data['guide_id'], 'departure_date'=>$data['departure_date'], 'meeting_time'=>$data['meeting_time'], 'tour_status'=>$data['tour_status'] ?? 'assigned']);
            $after = DB::table($this->table)->where($key)->first();
            $fields = ['guide_id','departure_date','meeting_time','contact_phone','incident_note'];
            $beforeValues = array_intersect_key((array) ($current ?? []), array_flip($fields));
            $afterValues = array_intersect_key((array) $after, array_flip($fields));
            if ($beforeValues != $afterValues && Schema::hasTable('tbl_guide_assignment_events')) {
                DB::table('tbl_guide_assignment_events')->insert([
                    'tour_id'=>$data['tour_id'], 'groupNumber'=>$data['groupNumber'],
                    'old_guide_id'=>$current->guide_id ?? null, 'guide_id'=>$data['guide_id'],
                    'tour_title'=>$tour->title, 'actor'=>session('admin', 'Hệ thống'),
                    'reason'=>$data['change_reason'] ?? null,
                    'before_data'=>json_encode($beforeValues, JSON_UNESCAPED_UNICODE),
                    'after_data'=>json_encode($afterValues, JSON_UNESCAPED_UNICODE), 'created_at'=>now(),
                ]);
            }
            return $result;
        }

        return false;
        });
    }

    public function suggestUsername(string $fullName, $names = null): string
    {
        $parts = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY);
        $base = strtolower(preg_replace('/[^a-zA-Z]/', '', \Illuminate\Support\Str::ascii(end($parts) ?: 'guide')));
        $base = substr($base ?: 'guide', 0, 40);
        $number = 0;
        foreach ($names ?? DB::table('tbl_admin')->pluck('username') as $name) {
            if (preg_match('/^' . preg_quote($base, '/') . '(\d+)$/i', $name, $match)) {
                $number = max($number, (int) $match[1]);
            }
        }
        return $base . str_pad((string) ($number + 1), 3, '0', STR_PAD_LEFT);
    }

    public function createGuide(array $data)
    {
        if (!Schema::hasTable('tbl_admin')) {
            return false;
        }

        return DB::transaction(function () use ($data) {
        // Lock existing accounts in a stable order so simultaneous creations serialize.
        $names = DB::table('tbl_admin')->orderBy('adminId')->lockForUpdate()->pluck('username');
        $username = $this->suggestUsername($data['full_name'], $names);

        $insert = [
            'username' => $username,
            'password' => \Illuminate\Support\Facades\Hash::make((string) ($data['password'] ?? '')),
            'email' => $data['email'] ?? null,
        ];

        if (Schema::hasColumn('tbl_admin', 'full_name')) {
            $insert['full_name'] = trim((string) ($data['full_name'] ?? $username));
        }

        if (Schema::hasColumn('tbl_admin', 'avatar')) {
            $insert['avatar'] = $data['avatar'] ?? null;
        }

        if (Schema::hasColumn('tbl_admin', 'description')) {
            $insert['description'] = $data['description'] ?? null;
        }

        if (Schema::hasColumn('tbl_admin', 'role')) {
            $insert['role'] = 'guide';
        }

        if (Schema::hasColumn('tbl_admin', 'created_at')) {
            $insert['created_at'] = now();
        }
        if (Schema::hasColumn('tbl_admin', 'createData')) {
            $insert['createData'] = now();
        }

        if (Schema::hasColumn('tbl_admin', 'updated_at')) {
            $insert['updated_at'] = now();
        }

        foreach (['phone','address','birthDate','specialties','languages','qualifications'] as $field) {
            if (array_key_exists($field, $data) && Schema::hasColumn('tbl_admin', $field)) $insert[$field] = $data[$field];
        }
        DB::table('tbl_admin')->insert($insert);
        return $username;
        }, 3);
    }
}
