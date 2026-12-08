<?php
namespace App\Services;
use Illuminate\Support\Facades\{DB,Mail,Hash};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class BaoMatTaiKhoan
{
    public function send(object $user, string $purpose): void
    {
        $token=Str::random(64);
        DB::table('tbl_account_tokens')->updateOrInsert(['userId'=>$user->userId,'purpose'=>$purpose],['tokenHash'=>hash('sha256',$token),'expiresAt'=>now()->addMinutes(60)]);
        $url=route('account.security.form',['purpose'=>$purpose,'token'=>$token]);
        Mail::raw("Travela\n".($purpose==='verify'?'Xác minh email':'Đặt lại mật khẩu')."\nMở liên kết sau trong 60 phút:\n".$url."\nLiên kết chỉ dùng một lần. Nếu đã yêu cầu thư mới, liên kết trong thư cũ không còn hiệu lực. Hãy mở email mới nhất.\nNếu không yêu cầu, bạn có thể bỏ qua thư này.",function($mail) use($user,$purpose) { $mail->to($user->email)->subject($purpose==='verify'?'Travela — Xác minh email':'Travela — Đặt lại mật khẩu'); });
    }
    public function consume(string $purpose,string $token,?string $password): void
    {
        DB::transaction(function() use($purpose,$token,$password) {
            $row=DB::table('tbl_account_tokens')->where('purpose',$purpose)->where('tokenHash',hash('sha256',$token))->lockForUpdate()->first();
            if (!$row || now()->gte(\Carbon\Carbon::parse($row->expiresAt))) throw ValidationException::withMessages(['token'=>'Liên kết không hợp lệ, đã hết hạn, đã được sử dụng hoặc đã bị thay thế bởi yêu cầu mới. Hãy mở liên kết trong email mới nhất; nếu vẫn không được, vui lòng yêu cầu thư mới.']);
            $changes=$purpose==='verify' ? ['emailVerifiedAt'=>now(),'requiresEmailVerification'=>false] : ['passWord'=>Hash::make($password)];
            DB::table('tbl_users')->where('userId',$row->userId)->update($changes);
            DB::table('tbl_account_tokens')->where('id',$row->id)->delete();
        });
    }
}
