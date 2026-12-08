<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\admin\DuLieuQuanTriVien;
use Illuminate\Http\Request;

class DieuKhienQuanLyQuanTriVien extends Controller
{
    private $admin;

    public function __construct()
    {
        $this->admin = new DuLieuQuanTriVien();
    }
    public function index()
    {
        $title = 'Quản lý Admin';

        $admin = $this->admin->getAdmin();
        abort_unless($admin, 404);
        return view('admin.ho-so-quan-tri', compact('title', 'admin'));
    }

    public function updateAdmin(Request $request)
    {
        $data = $request->validate([
            'fullName'=>'required|string|max:100', 'email'=>'required|email:rfc|max:254',
            'address'=>'nullable|string|max:255', 'password'=>'nullable|string|min:8|max:72|confirmed',
            'current_password'=>'nullable|string|max:4096',
        ]);
        \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            $admin = \Illuminate\Support\Facades\DB::table('tbl_admin')->where('username', session('admin'))->lockForUpdate()->first();
            abort_unless($admin, 404);
            $changes = ['fullName'=>$data['fullName'], 'email'=>$data['email'], 'address'=>$data['address'] ?? null];
            if (!empty($data['password']) || strcasecmp($data['email'], (string) $admin->email) !== 0) {
                if (!\App\Services\MatKhau::verify($data['current_password'] ?? '', $admin->password)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['current_password'=>'Nhập đúng mật khẩu hiện tại để đổi email hoặc mật khẩu.']);
                }
            }
            if (!empty($data['password'])) $changes['password'] = \Illuminate\Support\Facades\Hash::make($data['password']);
            $this->admin->updateAdmin($changes);
        }, 3);
        if (!empty($data['password'])) $request->session()->regenerate();
        $newinfo = $this->admin->getAdmin();
            return response()->json(
                [
                    'success' => true,
                    'data' => ['fullName'=>$newinfo->fullName, 'email'=>$newinfo->email, 'address'=>$newinfo->address]
                ]
            );
    }

    public function updateAvatar(Request $req)
    {
        $req->validate(['avatarAdmin'=>'required|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=6000,max_height=6000']);
        $avatar = $req->file('avatarAdmin');
        $filename = 'admin_'.\Illuminate\Support\Str::uuid().'.'.$avatar->extension();
        $directory = public_path('admin/assets/images/user-profile');
        $avatar->move($directory, $filename);
        try {
            if (!$this->admin->updateAdmin(['avatar'=>$filename])) throw new \RuntimeException('Avatar update failed');
        } catch (\Throwable $e) {
            if (is_file($directory.DIRECTORY_SEPARATOR.$filename)) unlink($directory.DIRECTORY_SEPARATOR.$filename);
            throw $e;
        }
        // Keep earlier files: legacy accounts may share the same image.
        $req->session()->put('adminAvatar', $filename);
        return response()->json(['success' => true, 'message' => 'Cập nhật ảnh thành công!', 'url'=>asset('admin/assets/images/user-profile/'.$filename)]);
    }

}
