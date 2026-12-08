<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
class BaoCaoSuCo {
    public function send(int $guide, int $tour, int $group, array $data): void {
        if (!Schema::hasTable('tbl_guide_incidents')) throw ValidationException::withMessages(['incident'=>'Cần cập nhật database để gửi báo cáo sự cố.']);
        DB::transaction(function () use ($guide,$tour,$group,$data) {
            $assignment = DB::table('tbl_guide_assignments')->where('guide_id',$guide)->where('tour_id',$tour)->where('groupNumber',$group)->lockForUpdate()->first();
            abort_unless($assignment,403);
            $existing = DB::table('tbl_guide_incidents')->where('submission_key',$data['submission_key'])->first();
            if ($existing) { abort_unless((int)$existing->guide_id === $guide && (int)$existing->tour_id === $tour && (int)$existing->groupNumber === $group,403); return; }
            $person = DB::table('tbl_admin')->where('adminId',$guide)->first();
            $trip = DB::table('tbl_tours')->where('tourId',$tour)->first();
            abort_unless($trip && $person,404);
            DB::table('tbl_guide_incidents')->insert([
                'guide_id'=>$guide,'tour_id'=>$tour,'groupNumber'=>$group,
                'guide_name'=>$person->full_name ?? $person->username,'tour_title'=>$trip->title ?? '',
                'content'=>$data['content'],'note'=>$data['note'] ?? null,
                'occurred_at'=>\Carbon\Carbon::createFromFormat('Y-m-d\TH:i',$data['occurred_at'],'Asia/Ho_Chi_Minh')->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
                'submission_key'=>$data['submission_key'],'created_at'=>now(),'updated_at'=>now(),
            ]);
        });
    }
}
