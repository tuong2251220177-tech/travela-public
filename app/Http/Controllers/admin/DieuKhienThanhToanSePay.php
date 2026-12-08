<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use App\Services\GhiNhanGiaoDichSePay;

class DieuKhienThanhToanSePay extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q'=>'nullable|string|max:100', 'status'=>'nullable|in:review,excess,approved,settled',
            'from'=>'nullable|date_format:Y-m-d', 'to'=>'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
        ]);
        $ready = Schema::hasTable('tbl_sepay_transactions') && Schema::hasTable('tbl_sepay_sync');
        $allocationReady = Schema::hasTable('tbl_sepay_allocations');
        $status = $filters['status'] ?? '';
        $query = $ready ? DB::table('tbl_sepay_transactions')
            ->when(!empty($filters['q']), function ($query) use ($filters) {
                $term = '%'.trim($filters['q']).'%';
                $query->where(function ($search) use ($term) {
                    $search->where('transactionId', 'like', $term)->orWhere('reference', 'like', $term)
                        ->orWhere('content', 'like', $term)->orWhere('bookingId', 'like', $term);
                });
            })
            ->when(!empty($filters['from']), fn ($query) => $query->whereDate('transactionAt', '>=', $filters['from']))
            ->when(!empty($filters['to']), fn ($query) => $query->whereDate('transactionAt', '<=', $filters['to'])) : null;
        $counts = $query ? (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status') : collect();
        $transactions = $query ? $query->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')->paginate(20)->withQueryString() : null;
        $lastSync = $ready ? DB::table('tbl_sepay_sync')->where('bankAccountId', config('sepay.bank_account_id'))->value('updated_at') : null;
        $allocations = $allocationReady && $transactions ? DB::table('tbl_sepay_allocations')
            ->whereIn('transactionId', $transactions->pluck('transactionId'))->get()->keyBy('transactionId') : collect();
        $bookings = $transactions ? DB::table('tbl_booking')->whereIn('bookingId', $transactions->pluck('bookingId')->filter())->get()->keyBy('bookingId') : collect();
        return view('admin.thanh-toan-sepay', compact('ready', 'allocationReady', 'allocations', 'status', 'transactions', 'lastSync', 'filters', 'counts', 'bookings') + ['title' => 'Đối soát ngân hàng']);
    }

    public function assign(Request $request, int $id, GhiNhanGiaoDichSePay $service)
    {
        $data = $request->validate(['bookingId' => 'required|integer|min:1', 'note' => 'required|string|min:10|max:1000', 'confirmed' => 'accepted']);
        $service->apply($id, (int) $data['bookingId'], 'Admin: '.session('admin'), $data['note'], true);
        return redirect()->route('admin.sepay')->with('success', 'Đã liên kết giao dịch và cập nhật tiền của đơn.');
    }

    public function resolveExcess(Request $request, int $id, GhiNhanGiaoDichSePay $service)
    {
        $data = $request->validate(['note' => 'required|string|min:10|max:1000', 'confirmed' => 'accepted']);
        $service->resolveExcess($id, 'Admin: '.session('admin'), $data['note']);
        return redirect()->route('admin.sepay')->with('success', 'Đã lưu kết quả xử lý tiền dư. Thao tác này không chuyển tiền từ ngân hàng.');
    }
}
