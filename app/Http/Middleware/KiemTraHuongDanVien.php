<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class KiemTraHuongDanVien
{
    public function handle(Request $request, Closure $next)
    {
        $guide = $request->session()->has('guide') ? \App\Services\QuanLyHuongDanVien::guides(\Illuminate\Support\Facades\DB::table('tbl_admin'))
            ->where('adminId', $request->session()->get('guide_id'))
            ->where('username', $request->session()->get('guide'))->where('guideEnabled', true)->first() : null;
        if (!$guide) {
            $request->session()->forget(['guide', 'guide_id']);
            toastr()->error('Vui lòng đăng nhập với tài khoản hướng dẫn viên.', 'Thông báo');
            return redirect()->route('guide.login');
        }

        $request->attributes->set('guideDisplayName', trim((string) ($guide->full_name ?? '')) ?: $guide->username);
        $events = \Illuminate\Support\Facades\Schema::hasTable('tbl_guide_assignment_events')
            ? \Illuminate\Support\Facades\DB::table('tbl_guide_assignment_events')
                ->where(function ($q) use ($request) {
                    $q->where('guide_id', $request->session()->get('guide_id'))->orWhere('old_guide_id', $request->session()->get('guide_id'));
                })->orderByDesc('id')->limit(10)->get() : collect();
        $request->attributes->set('guideAssignmentEvents', $events);
        return $next($request);
    }
}
