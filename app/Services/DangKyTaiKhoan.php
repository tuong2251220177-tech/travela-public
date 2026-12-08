<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
class DangKyTaiKhoan
{
    public function create(array $input): void
    {
        foreach (['fullName','email_register'] as $key) if (isset($input[$key]) && is_string($input[$key])) $input[$key] = trim($input[$key]);
        if (isset($input['email_register']) && is_string($input['email_register'])) $input['email_register'] = strtolower($input['email_register']);
        $data = validator($input, [
            'fullName'=>'required|string|max:100',
            'email_register'=>['required','string','email:rfc','max:254',function ($attribute,$value,$fail) {
                if (DB::table('tbl_users')->whereRaw('LOWER(email) = ?', [$value])->exists()) $fail('Email này đã được đăng ký. Vui lòng đăng nhập.');
            }],
            'password_register'=>'required|string|min:6|max:72',
            're_pass'=>'required|string|same:password_register',
        ], [
            'fullName.required'=>'Vui lòng nhập họ và tên.', 'fullName.max'=>'Họ và tên tối đa 100 ký tự.',
            'email_register.required'=>'Vui lòng nhập email.', 'email_register.email'=>'Email chưa đúng định dạng, ví dụ: ten@gmail.com.', 'email_register.max'=>'Email tối đa 254 ký tự.',
            'password_register.required'=>'Vui lòng nhập mật khẩu.', 'password_register.min'=>'Mật khẩu phải có ít nhất 6 ký tự.', 'password_register.max'=>'Mật khẩu tối đa 72 ký tự.',
            're_pass.required'=>'Vui lòng nhập lại mật khẩu.', 're_pass.same'=>'Mật khẩu nhập lại không khớp.',
        ])->validate();
        $requiresVerification = (bool) config('account.email_verification', false);
        try {
            $id=DB::table('tbl_users')->insertGetId(['userName'=>'u_'.Str::random(24),'fullName'=>$data['fullName'],'email'=>$data['email_register'],'passWord'=>Hash::make($data['password_register']),'isActive'=>'y','requiresEmailVerification'=>$requiresVerification,'createdDate'=>now()->toDateString(),'updatedDate'=>now()->toDateString()]);
        } catch (\Illuminate\Database\QueryException $e) {
            if (DB::table('tbl_users')->where('email',$data['email_register'])->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['email_register'=>'Email này đã được đăng ký. Vui lòng đăng nhập hoặc yêu cầu gửi lại thư xác minh.']);
            throw $e;
        }
        if (!$requiresVerification) return;
        try { app(BaoMatTaiKhoan::class)->send(DB::table('tbl_users')->where('userId',$id)->first(),'verify'); }
        catch (\Throwable $e) {
            report($e);
            throw \Illuminate\Validation\ValidationException::withMessages(['email_register'=>'Tài khoản đã tạo nhưng chưa gửi được thư. Hãy dùng mục Gửi lại thư xác minh; không cần đăng ký lần nữa.']);
        }
    }
}
