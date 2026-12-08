<?php

namespace App\Models\clients;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DuLieuDangNhap extends Model
{
    use HasFactory;

    protected $table = 'tbl_users';

    //Đăng ký người dùng mới
    public function registerAcount($data)
    {
        $userId = DB::table($this->table)->insertGetId($data);

        if ($userId) {
            return DB::table($this->table)->where('userId', $userId)->first();
        }

        return null;
    }
    //Kiểm tra username or email người dùng đã tồn tại hay chưa return true false
    public function checkUserExist($username, $email)
    {
        $check = DB::table($this->table)
              ->where('userName', $username)
            ->orWhere('email', $email)
            ->exists();

        return $check;
    }

    // Kiểm tra người dùng tồn tại theo token kích hoạt
    public function getUserByToken($token)
    {
        return DB::table($this->table)->where('activation_token', $token)->first();
    }

    // Cập nhật thông tin kích hoạt tài khoản
    public function activateUserAccount($token)
    {
        return DB::table($this->table)
            ->where('activation_token', $token)
            ->update(['activation_token' => null, 'isActive' => 'y']);
    }

    public function login($account)
    {
        $getUser = DB::table($this->table)
              ->where(function ($query) use ($account) {
                  $query->where('userName', trim($account['username']))->orWhereRaw('LOWER(email) = ?', [strtolower(trim($account['username']))]);
              })
            ->first();

        if ($getUser && in_array($getUser->status ?? null, ['b', 'd'], true)) return null;
        return \App\Services\MatKhau::authenticate($getUser, (string) $account['password'], $this->table, 'userId', 'passWord');
    }


    //Login with google
    public function checkUserExistGoogle($google_id)
    {
        $check = DB::table($this->table)
            ->where('google_id', $google_id)->first();

        return $check;
    }
}
