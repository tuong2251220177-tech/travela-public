@if(($bankExcess ?? collect())->isNotEmpty())
<div class="alert alert-warning" role="status">
    <strong>Khoản chuyển dư chờ xử lý: {{ request()->is('admin/*', 'guide/*') ? number_format($bankExcess->sum('excessAmount'), 0, ',', '.') . ' đồng' : \App\Services\TienHienThi::nghin($bankExcess->sum('excessAmount')) }}</strong>
    <p>Khoản này được theo dõi riêng, không cộng thêm vào tiền thanh toán của tour. Nhân viên sẽ đối soát phương án hoàn/xử lý tiền dư; hệ thống chưa tự chuyển tiền hoàn.</p>
    @if($bankReviewAdmin ?? false)<a href="{{ route('admin.sepay', ['status' => 'excess']) }}">Xử lý tiền dư</a>@else<a href="{{ route('contact') }}">Liên hệ hỗ trợ</a>@endif
</div>
@endif
