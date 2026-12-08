<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KiemTraTrangThaiKhach
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->session()->has('username') && Schema::hasColumn('tbl_users', 'status')) {
            $user = DB::table('tbl_users')->where('userName', $request->session()->get('username'))->first();
            if (!$user || in_array($user->status, ['b', 'd'], true)) {
                $request->session()->forget(['username', 'userId', 'avatar']);
                $request->session()->regenerate();
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Tài khoản không còn quyền truy cập.'], 403);
                }
                return redirect()->route('login')->with('error', 'Tài khoản không còn quyền truy cập.');
            }
            // The persisted account is the authority, not a stale customer ID in the session.
            $request->session()->put('userId', $user->userId);
        }
        return $next($request);
    }
}
