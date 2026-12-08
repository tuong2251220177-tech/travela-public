<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class NgonNguDoan
{
    public function requirements(): array {
        if (!Schema::hasColumn('tbl_booking_passengers','preferredLanguage')) return [];
        return DB::table('tbl_booking_passengers as p')->join('tbl_booking as b','b.bookingId','=','p.bookingId')
            ->whereIn('b.bookingStatus',['y','f'])->get(['b.tourId','b.groupNumber','p.preferredLanguage'])
            ->groupBy(fn($r)=>$r->tourId.':'.$r->groupNumber)->map(function($rows){
                $values=$rows->map(fn($r)=>DanhMucNgonNgu::language($r->preferredLanguage));
                return ['languages'=>$values->filter(fn($v)=>in_array($v,DanhMucNgonNgu::languages(),true))->unique()->values()->all(),
                    'unknown'=>$values->filter(fn($v)=>!in_array($v,DanhMucNgonNgu::languages(),true))->count()];
            })->all();
    }
    public function summaries(): array
    {
        if (!Schema::hasColumn('tbl_booking_passengers','preferredLanguage')) return [];
        $rows = DB::table('tbl_booking_passengers as p')->join('tbl_booking as b','b.bookingId','=','p.bookingId')
            ->whereIn('b.bookingStatus',['y','f'])->get(['b.tourId','b.groupNumber','p.nationality','p.preferredLanguage']);
        return $rows->groupBy(fn ($r) => $r->tourId.':'.$r->groupNumber)->map(function ($members) {
            $labels = [];
            foreach (['nationality'=>'Quốc tịch', 'preferredLanguage'=>'Ngôn ngữ giao tiếp'] as $field=>$title) {
                $counts = $members->countBy(fn ($r) => trim((string)$r->{$field}) ?: 'Chưa khai báo');
                $labels[] = $title.': '.$counts->map(fn ($count,$name) => $name.' ('.$count.' khách)')->implode('; ');
            }
            return implode("\n",$labels);
        })->all();
    }
}
