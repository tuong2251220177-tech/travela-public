<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\admin\DuLieuDangNhap;
use Illuminate\Http\Request;

class DieuKhienDangNhapQuanTri extends Controller
{

    private $login;

    public function __construct()
    {
        $this->login = new DuLieuDangNhap();
    }
    public function index()
    {
        $title = 'Đăng nhập';

        return view('admin.dang-nhap', compact('title'));
    }

    public function loginAdmin(Request $request)
    {
        $request->validate(['username'=>'required|string|max:255','password'=>'required|string|max:255']);
        $username = trim($request->username);
        $password = (string) $request->password;

        $login = $this->login->login($username, $password);

        if ($login !== null) {
            $request->session()->regenerate();
            $request->session()->put('admin', $username);
            toastr()->success('Đăng nhập thành công');
            return redirect()->route('admin.dashboard');
        } else {
            $request->session()->forget(['admin', 'adminAvatar']);
            toastr()->error('Thông tin đăng nhập không chính xác hoặc tài khoản không có quyền quản trị.');
            return redirect()->route('admin.login')->with('login_error', 'Tên đăng nhập hoặc mật khẩu không chính xác.')->withInput($request->only('username'));
        }
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['admin', 'adminAvatar']);
        toastr()->success("Đăng xuất thành công!", 'Thông báo');
        return redirect()->route('admin.login');
    }
}
