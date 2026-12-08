<?php
namespace App\Http\Controllers\clients;
use App\Http\Controllers\Controller;
use App\Services\BaoMatTaiKhoan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class DieuKhienBaoMatTaiKhoan extends Controller
{
    public function requestForm() { return view('clients.bao-mat-tai-khoan',['purpose'=>null,'token'=>null]); }
    public function requestLink(Request $request,BaoMatTaiKhoan $service) {
        if (!config('account.email_verification')) return redirect()->route('contact')->with('status','Vui lòng liên hệ Travela để được hỗ trợ tài khoản.');
        $data=$request->validate(['email'=>'required|string|email|max:254','purpose'=>'required|in:verify,reset'],['email.required'=>'Vui lòng nhập email.','email.email'=>'Email chưa đúng định dạng.']);
        $user=DB::table('tbl_users')->whereRaw('LOWER(email) = ?',[strtolower(trim($data['email']))])->first();
        if ($user && ($data['purpose']==='reset' || $user->requiresEmailVerification)) {
            try { $service->send($user,$data['purpose']); } catch (\Throwable $e) { report($e); return back()->withErrors(['email'=>'Chưa gửi được thư. Vui lòng thử lại sau.']); }
        }
        return back()->with('status',in_array(config('mail.default'),['log','array']) ? 'Hệ thống đang thử nghiệm gửi thư, chưa gửi email thật. Vui lòng liên hệ quản trị viên.' : 'Nếu email có tài khoản phù hợp, liên kết đã được gửi. Vui lòng kiểm tra cả thư rác.');
    }
    public function form(string $purpose,string $token) { abort_unless(in_array($purpose,['verify','reset']),404); return view('clients.bao-mat-tai-khoan',compact('purpose','token')); }
    public function complete(Request $request,string $purpose,string $token,BaoMatTaiKhoan $service) {
        abort_unless(in_array($purpose,['verify','reset']),404);
        if ($purpose==='reset') $request->validate(['password'=>'required|string|min:6|max:72|confirmed'],['password.min'=>'Mật khẩu tối thiểu 6 ký tự.','password.confirmed'=>'Mật khẩu nhập lại không khớp.']);
        $service->consume($purpose,$token,$request->input('password'));
        return redirect()->route('account.security.request')->with('status',$purpose==='verify'?'Email đã được xác minh. Bạn có thể đăng nhập.':'Đã đổi mật khẩu. Vui lòng đăng nhập bằng mật khẩu mới.');
    }
}
