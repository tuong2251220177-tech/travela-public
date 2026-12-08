<?php

namespace App\Http\Controllers\clients;

use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use App\Models\clients\DuLieuDangNhap as Login;
use App\Models\clients\DuLieuNguoiDung as User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class DieuKhienDangNhap extends Controller
{

    private $login;
    protected $user;

    public function __construct()
    {
        $this->login = new Login();
        $this->user = new User();
    }
    public function index()
    {
        $title = 'Đăng nhập';
        return view('clients.dang-nhap', compact('title'));
    }


    public function register(Request $request)
    {
        app(\App\Services\DangKyTaiKhoan::class)->create($request->all());
        if (!config('account.email_verification')) return response()->json(['success'=>true,'message'=>'Đăng ký thành công! Bạn có thể đăng nhập ngay bằng email và mật khẩu.']);
        if (in_array(config('mail.default'), ['log','array'])) return response()->json(['success'=>true,'message'=>'Đã tạo tài khoản chờ xác minh. Hệ thống đang ở chế độ thử nghiệm gửi thư, chưa gửi email thật. Vui lòng liên hệ quản trị viên để hoàn tất xác minh.']);
        return response()->json(['success'=>true,'message'=>'Đã tạo tài khoản. Vui lòng mở thư xác minh email trước khi đăng nhập.']);
    }

    public function sendActivationEmail($email, $token)
    {
        $activation_link = route('activate.account', ['token' => $token]);

        Mail::send('clients.mail.thu-kich-hoat', ['link' => $activation_link], function ($message) use ($email) {
            $message->to($email);
            $message->subject('Kích hoạt tài khoản của bạn');
        });
    }

    public function activateAccount($token)
    {
        $user = $this->login->getUserByToken($token);
        if ($user) {
            $this->login->activateUserAccount($token);

            return redirect('/login')->with('message', 'Tài khoản của bạn đã được kích hoạt!');
        } else {
            return redirect('/login')->with('error', 'Mã kích hoạt không hợp lệ!');
        }
    }

    //Xử lý người dùng đăng nhập
    public function login(Request $request)
    {
        $username = $request->input('username', $request->input('username_login'));
        $password = $request->input('password', $request->input('password_login'));

        $data_login = [
            'username' => $username,
            'password' => (string) $password
        ];

        $user_login = $this->login->login($data_login);
        if (config('account.email_verification') && $user_login && ($user_login->requiresEmailVerification ?? false)) {
            return response()->json(['success'=>false,'message'=>'Vui lòng xác minh email trước khi đăng nhập. Bạn có thể chọn Gửi lại thư xác minh.']);
        }
        $user = $user_login;

        if ($user_login != null) {
            $request->session()->regenerate();
            $request->session()->put('username', $user_login->userName);
            $request->session()->put('userId', $user_login->userId);
            $request->session()->put('avatar', $user->avatar ?? 'user_avatar.svg');
            toastr()->success("Đăng nhập thành công!", 'Thông báo');

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Đăng nhập thành công!',
                    'redirectUrl' => route('home'),
                ]);
            }

            return redirect()->route('home');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Thông tin tài khoản không chính xác!',
            ]);
        }

        toastr()->error('Thông tin tài khoản không chính xác!', 'Thông báo');
        return redirect()->back();
    }

    //Xử lý đăng xuất
    public function logout(Request $request)
    {
        // Xóa session lưu trữ thông tin người dùng đã đăng nhập
        $request->session()->forget('username');
        $request->session()->forget('avatar');
        $request->session()->forget('userId');
        toastr()->success("Đăng xuất thành công!",'Thông báo');
        return redirect()->route('home');
    }


}
