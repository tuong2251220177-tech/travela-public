<?php
namespace App\Services;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
class BoSungHanhKhach {
    public const FIELDS=['nationality','preferredLanguage','documentType','documentNumber'];
    public static function values(object $passenger): array {
        $out=[]; foreach(self::FIELDS as $field) $out[$field]=$passenger->$field ?? null; return $out;
    }
    public static function version(object $passenger): string {
        return hash('sha256',json_encode(self::values($passenger)).'|'.($passenger->updated_at ?? ''));
    }
    public static function editable(object $booking, $start): bool {
        return $start && Carbon::parse($start,'Asia/Ho_Chi_Minh')->startOfDay()->gt(now('Asia/Ho_Chi_Minh'))
            && in_array($booking->bookingStatus,['p','b','y'],true) && ($booking->cancelStatus ?? null)!=='pending';
    }
    public function update(int $owner,int $bookingId,int $number,array $data): void {
        DB::transaction(function()use($owner,$bookingId,$number,$data){
            $booking=DB::table('tbl_booking')->where('bookingId',$bookingId)->where('userId',$owner)->lockForUpdate()->first();
            abort_unless($booking,404);
            $tour=DB::table('tbl_tours')->where('tourId',$booking->tourId)->lockForUpdate()->first();
            if (!$tour || !self::editable($booking,$tour->startDate)) throw ValidationException::withMessages(['passenger'=>'Đơn đã khóa tự sửa do đến ngày khởi hành, hoàn thành, hủy hoặc đang chờ hủy. Vui lòng liên hệ nhân viên.']);
            if (Schema::hasTable('tbl_guide_assignments') && DB::table('tbl_guide_assignments')->where('tour_id',$booking->tourId)->where('groupNumber',$booking->groupNumber)->whereIn('tour_status',['in_progress','completed','cancelled'])->exists()) throw ValidationException::withMessages(['passenger'=>'Chuyến đã bắt đầu hoặc đóng, vui lòng liên hệ nhân viên để điều chỉnh.']);
            $passenger=DB::table('tbl_booking_passengers')->where('bookingId',$bookingId)->where('passengerNumber',$number)->lockForUpdate()->first();
            abort_unless($passenger,404);
            if (!hash_equals(self::version($passenger),$data['version'])) throw ValidationException::withMessages(['passenger'=>'Thông tin đã thay đổi. Tải lại trang trước khi cập nhật.']);
            if (!Schema::hasTable('tbl_passenger_profile_history')) throw ValidationException::withMessages(['passenger'=>'Chức năng đang được cập nhật. Vui lòng liên hệ nhân viên.']);
            foreach(self::FIELDS as $field) if(!Schema::hasColumn('tbl_booking_passengers',$field)) throw ValidationException::withMessages(['passenger'=>'Cần cập nhật database thông tin hành khách.']);
            $v=validator($data,['nationality'=>'required|string|max:100','preferredLanguage'=>'required|string|max:100','documentType'=>'nullable|string','documentNumber'=>'nullable|string|max:30'])->validate();
            $v=DanhMucNgonNgu::passenger($v);
            $v=array_merge($v,GiayToHanhKhach::validate($v));
            $before=self::values($passenger); $after=[]; foreach(self::FIELDS as $field)$after[$field]=$v[$field] ?? null;
            if($before===$after)return;
            DB::table('tbl_booking_passengers')->where('bookingId',$bookingId)->where('passengerNumber',$number)->update($after+['updated_at'=>now()]);
            DB::table('tbl_passenger_profile_history')->insert(['bookingId'=>$bookingId,'passengerNumber'=>$number,'userId'=>$owner,'before_data'=>json_encode($before,JSON_UNESCAPED_UNICODE),'after_data'=>json_encode($after,JSON_UNESCAPED_UNICODE),'created_at'=>now()]);
        });
    }
}
