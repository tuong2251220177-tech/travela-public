<?php

namespace App\Http\Controllers\clients;

use App\Http\Controllers\Controller;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DieuKhienDangNhapGoogle extends Controller
{

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            // Keep Socialite's OAuth state verification enabled.
            $google = Socialite::driver('google')->user();
            $id = (string) $google->getId();
            $email = strtolower(trim((string) $google->getEmail()));
            if ($id === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return $this->failure();
            $user = DB::transaction(function () use ($google, $id, $email) {
                $existing = DB::table('tbl_users')->where('google_id', $id)->lockForUpdate()->first();
                if ($existing) return $existing;
                // An email match is not permission to link a password account.
                if (DB::table('tbl_users')->whereRaw('LOWER(email) = ?', [$email])->exists()) return null;
                $userId = DB::table('tbl_users')->insertGetId([
                    'google_id' => $id, 'userName' => 'u_'.Str::random(24),
                    'fullName' => mb_substr((string) $google->getName(), 0, 100),
                    'passWord' => Hash::make(Str::random(64)), 'email' => $email,
                    'isActive' => 'y', 'createdDate' => now()->toDateString(), 'updatedDate' => now()->toDateString(),
                ]);
                return DB::table('tbl_users')->where('userId', $userId)->first();
            });
            if (!$user) return redirect()->route('login')->with('error', 'Email đã có tài khoản. Vui lòng đăng nhập bằng mật khẩu hoặc dùng chức năng quên mật khẩu.');
            if (in_array($user->status ?? null, ['b', 'd'], true)) return $this->failure();
            session()->regenerate();
            session()->put(['username' => $user->userName, 'userId' => $user->userId, 'avatar' => $user->avatar ?? 'user_avatar.svg']);
            return redirect()->intended('/');
        } catch (\Throwable $e) {
            return $this->failure();
        }
    }

    private function failure()
    {
        return redirect()->route('login')->with('error', 'Không thể đăng nhập Google. Vui lòng thử lại hoặc dùng tài khoản khác.');
    }
}
