<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\admin\DuLieuBangDieuKhien;
use Illuminate\Http\Request;

class DieuKhienBangDieuKhien extends Controller
{

    private $dashboard;

    public function __construct()
    {
        $this->dashboard = new DuLieuBangDieuKhien();
    }
    public function index(Request $request)
    {
        $request->validate(['task' => 'nullable|in:payment,pickup,cancel,refund', 'taskPage' => 'nullable|integer|min:1']);
        $tourPeriod = app(\App\Services\ThongKeTour::class)->period($request);
        $tourStats = app(\App\Services\ThongKeTour::class)->summary($tourPeriod);
        $tasks = app(\App\Services\ViecCanXuLy::class)->dashboard($request->input('task') ?: 'payment');
        $overviewService = app(\App\Services\TongQuanQuanTri::class);
        $overviewPeriod = $overviewService->period($request);
        $overview = $overviewService->data($overviewPeriod);
        $title = 'Tổng quan';

        $summary = $this->dashboard->getSummary();
        $valueTour = $this->dashboard->getValueDomain();
        $dataDomain = [
            'values' => [
                $valueTour['b'] ?? 0,
                $valueTour['t'] ?? 0,
                $valueTour['n'] ?? 0,
            ]
        ];

        $paymentStatus = $this->dashboard->getValuePayment();

        $toursBooked = $this->dashboard->getMostTourBooked();
        $revenue = $this->dashboard->getRevenuePerMonth();
        $monthlyRefunds = app(\App\Services\DoanhThuThanhToan::class)->monthlyRefunds((int)date('Y'));
        // dd($revenue);

        return view('admin.bang-dieu-khien', compact('overview', 'overviewPeriod', 'tourPeriod', 'tourStats', 'monthlyRefunds', 'tasks', 'title', 'summary', 'dataDomain', 'paymentStatus','toursBooked','revenue'));
    }


    public function tourStatistics(Request $request)
    {
        $service = app(\App\Services\ThongKeTour::class);
        $tourPeriod = $service->period($request);
        $request->validate(['all'=>'nullable|in:1']);
        $all = $request->input('all') === '1';
        $tours = ($all ? \Illuminate\Support\Facades\DB::table('tbl_tours') : $service->tours($tourPeriod))
            ->orderBy('startDate')->orderBy('tourId')->paginate(20)->withQueryString();
        return view('admin.thong-ke-tour', compact('tourPeriod','tours','all') + ['title'=>'Chi tiết thống kê tour']);
    }
}
