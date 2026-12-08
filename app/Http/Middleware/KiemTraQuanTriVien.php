<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;

class KiemTraQuanTriVien
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->session()->has('admin')) {
            $account = \Illuminate\Support\Facades\DB::table('tbl_admin')->where('username', $request->session()->get('admin'))->first();
            if (!$account || ($account->role ?? null) !== 'admin' || !($account->guideEnabled ?? true)) {
                $request->session()->forget(['admin', 'adminAvatar']);
                $request->session()->regenerate();
            } else {
                $request->session()->put('adminAvatar', basename($account->avatar ?? 'avt_admin.svg'));
            }
        }
        if(!$request->session()->has('admin'))
        {
            toastr()->error('Vui lòng đăng nhập vào Admin để thực hiện.', "Thông báo");
            return redirect()->route('admin.login');
        }
        return $next($request);
    }
}
