<?php

namespace App\Http\Controllers\clients;

use App\Http\Controllers\Controller;
use App\Models\clients\DuLieuNguoiDung as User;
use Illuminate\Http\Request;

class DieuKhienHoSoNguoiDung extends Controller
{

    public function __construct()
    {
        parent::__construct(); // Gọi constructor của Controller để khởi tạo $user
    }

    public function index()
    {
        $title = 'Thông tin cá nhân';
        $userId = $this->getUserId();
        $user = $this->user->getUser($userId);
        // dd( $userId );
        return view('clients.ho-so-nguoi-dung', compact('title', 'user'));
    }

    public function update(Request $req)
    {
        $userId = $this->getUserId();
        $user = $this->user->getUser($userId);
        abort_unless($user, 404);
        $req->merge(['email'=>strtolower(trim((string)$req->input('email')))]);
        $data = $req->validate([
            'fullName'=>'required|string|max:100', 'address'=>'nullable|string|max:255',
            'email'=>['required','email:rfc','max:254',\Illuminate\Validation\Rule::unique('tbl_users','email')->ignore($userId,'userId')],
            'phone'=>['nullable','regex:/^(0[0-9]{9}|\+84[0-9]{9})$/'],
            'currentPassword'=>'nullable|string|max:4096',
        ], ['fullName.required'=>'Vui lòng nhập họ và tên.','fullName.max'=>'Họ tên tối đa 100 ký tự.','address.max'=>'Địa chỉ tối đa 255 ký tự.','email.required'=>'Vui lòng nhập email đăng nhập.','email.email'=>'Email chưa đúng định dạng.','email.unique'=>'Email này đã được tài khoản khác sử dụng.','phone.regex'=>'Nhập 10 chữ số bắt đầu bằng 0 hoặc dạng +84 và 9 chữ số.']);
        $emailChanged = strtolower((string)$user->email) !== $data['email'];
        if ($emailChanged && !\App\Services\MatKhau::verify((string)$req->input('currentPassword'), $user->passWord)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['currentPassword'=>'Để đổi email, vui lòng nhập đúng mật khẩu hiện tại.']);
        }
        $changes = ['fullName'=>trim($data['fullName']),'address'=>$data['address'] ?? null,'email'=>$data['email'],'phoneNumber'=>$data['phone'] ?? null];
        if ($emailChanged) $changes['emailVerifiedAt'] = null;
        try { $this->user->updateUser($userId, $changes); }
        catch (\Illuminate\Database\QueryException $e) {
            if (\Illuminate\Support\Facades\DB::table('tbl_users')->where('email',$data['email'])->where('userId','!=',$userId)->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['email'=>'Email này đã được tài khoản khác sử dụng.']);
            throw $e;
        }
        return response()->json(['success'=>true,'message'=>'Đã lưu thông tin. Nếu đổi email, lần đăng nhập sau hãy dùng email mới.']);
    }
    public function changePassword(Request $req)
    {
        $req->validate(['oldPass' => 'required|string|max:4096', 'newPass' => 'required|string|min:6|max:72', 'newPass_confirmation'=>'required|string|same:newPass'], [
            'newPass.min' => 'Mật khẩu mới cần ít nhất 6 ký tự.',
            'newPass.max' => 'Mật khẩu mới không được vượt 72 ký tự.',
            'newPass_confirmation.required' => 'Vui lòng nhập lại mật khẩu mới.',
            'newPass_confirmation.same' => 'Mật khẩu nhập lại không khớp.',
        ]);
        $userId = $this->getUserId();
        $user = $this->user->getUser($userId);

        if (\App\Services\MatKhau::verify((string) $req->oldPass, $user->passWord)) {
            if (\App\Services\MatKhau::verify((string) $req->newPass, $user->passWord)) {
                return response()->json(['error' => true, 'message' => 'Mật khẩu mới trùng với mật khẩu cũ!']);
            }
            $update = $this->user->updateUser($userId, ['passWord' => \Illuminate\Support\Facades\Hash::make($req->newPass)]);
            if (!$update) {
                return response()->json(['error' => true, 'message' => 'Mật khẩu mới trùng với mật khẩu cũ!']);
            } else {
                return response()->json(['success' => true, 'message' => 'Đổi mật khẩu thành công!']);

            }
        } else {
            return response()->json(['error' => true, 'message' => 'Mật khẩu cũ không chính xác.'], 422);
        }
    }

    public function changeAvatar(Request $req)
    {
        $userId = $this->getUserId();

        $req->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120', // 5MB
        ]);

        // Lấy tệp ảnh
        $avatar = $req->file('avatar');
        $filename = 'customer_'.$userId.'_'.\Illuminate\Support\Str::uuid().'.'.$avatar->extension();
        $directory = public_path('admin/assets/images/user-profile');
        $user = $this->user->getUser($userId);
        abort_unless($user, 404);
        $avatar->move($directory, $filename);
        try {
            if (!$this->user->updateUser($userId, ['avatar'=>$filename])) throw new \RuntimeException('Avatar update failed');
        } catch (\Throwable $e) {
            if (is_file($directory.DIRECTORY_SEPARATOR.$filename)) unlink($directory.DIRECTORY_SEPARATOR.$filename);
            throw $e;
        }
        $req->session()->put('avatar', $filename);
        $old = $user->avatar ?? '';
        if (preg_match('/^customer_'.(int)$userId.'_[a-f0-9-]{36}\.(jpg|jpeg|png|gif)$/', $old)) {
            $oldPath = $directory.DIRECTORY_SEPARATOR.$old;
            if (is_file($oldPath)) @unlink($oldPath);
        }
        return response()->json(['success' => true, 'message' => 'Cập nhật ảnh thành công!']);
    }

}
