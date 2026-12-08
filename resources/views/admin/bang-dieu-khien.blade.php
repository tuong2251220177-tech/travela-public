@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/dashboard-stitch.css?v=20261114-tooltip-bold') }}">
<div class="container body"><div class="main_container">
@include('admin.blocks.thanh-ben')
<main class="right_col dashboard-stitch-page" role="main">
<header class="dashboard-heading"><div><small>QUẢN TRỊ / TỔNG QUAN</small><h1>Tổng quan</h1><p>Theo dõi hoạt động đặt tour và các công việc cần xử lý.</p></div><a class="btn btn-default" href="{{ url('/') }}" target="_blank" rel="noopener">Xem website ↗</a></header>
<p class="dashboard-notice">Số liệu được truy vấn khi tải trang. Không đồng nghĩa giao dịch ngân hàng đã đồng bộ theo thời gian thực.</p>
@include('admin.partials.dashboard-live')
<details class="dashboard-panel dashboard-worklist-details" @if(request()->has('task') || request()->has('taskPage')) open @endif>
<summary>Công việc bổ sung · {{ array_sum($tasks['counts']) }} việc</summary>
<p class="dashboard-notice">Danh sách nghiệp vụ cũ, có thể trùng với các mục phía trên. Đây không phải tổng số của mục “Cần xử lý”.</p>
@include('admin.partials.viec-can-xu-ly')
</details>
<details class="dashboard-panel"><summary>Thống kê tour & hướng dẫn viên</summary>
@include('admin.partials.thong-ke-tour')
</details>
<details class="dashboard-panel"><summary>Sổ thu & hoàn tiền · chi tiết theo tháng</summary>
            <section class="x_panel" aria-label="Đối soát thu và hoàn tiền">
                <h2>Thu và hoàn tiền tour</h2>
                <p>Đã thu: <strong>{{ number_format($summary['totalAmount'], 0, ',', '.') }}đ</strong> ·
                    Đã hoàn có số liệu: <strong>{{ number_format($summary['refundedAmount'], 0, ',', '.') }}đ</strong> ·
                    Còn giữ theo sổ: <strong>{{ number_format($summary['retainedAmount'], 0, ',', '.') }}đ</strong></p>
                <p>Không phải lợi nhuận hoặc số dư tài khoản ngân hàng. Tiền thử nghiệm và tiền dư SePay không cộng vào tiền tour.
                    Tiền dư SePay chờ xử lý riêng: {{ number_format($summary['pendingExcess'], 0, ',', '.') }}đ.</p>
                @if(!$summary['refundLedgerReady'])<p class="alert alert-warning">Chưa có sổ hoàn tiền; số tiền còn giữ chưa phản ánh các khoản hoàn. Cần chạy migration mới.</p>@endif
                @if($summary['legacyRefundUnknown'])<p class="alert alert-warning">Có {{ $summary['legacyRefundUnknown'] }} đơn đã đối soát nhưng chưa ghi số tiền hoàn. Số còn giữ chưa đầy đủ; mở chi tiết đơn hủy để bổ sung theo chứng từ.</p>@endif
                <div class="table-responsive"><table class="table">
                    <thead><tr><th>Tháng {{ date('Y') }}</th><th>Đã thu</th><th>Đã hoàn</th><th>Thu trừ hoàn trong tháng</th></tr></thead>
                    <tbody>@foreach($revenue as $month => $collected)
                        <tr><td>{{ $month + 1 }}</td><td>{{ number_format($collected, 0, ',', '.') }}đ</td><td>{{ number_format($monthlyRefunds[$month], 0, ',', '.') }}đ</td><td>{{ number_format($collected - $monthlyRefunds[$month], 0, ',', '.') }}đ</td></tr>
                    @endforeach</tbody>
                </table></div>
                <small>Khoản hoàn tính theo ngày thực tế nhập trên chứng từ. Thu trừ hoàn có thể âm nếu hoàn khoản thu từ tháng trước.</small>
            </section>

</details>
<section class="dashboard-panel"><div class="dashboard-section-heading"><h2>Tour được đặt nhiều nhất</h2><a href="{{ route('admin.tours') }}">Quản lý tour →</a></div><div class="dashboard-table"><table><thead><tr><th>Tour</th><th>Khách đã đăng ký</th><th>Số đoàn</th></tr></thead><tbody>@forelse($toursBooked as $item)<tr><td>{{ $item->title }}</td><td>{{ $item->booked_quantity }}</td><td>{{ $item->group_count }}</td></tr>@empty<tr><td colspan="3" class="dashboard-empty">Chưa có dữ liệu đặt tour.</td></tr>@endforelse</tbody></table></div></section>
<details class="dashboard-panel"><summary>Điểm đến & phương thức thanh toán</summary><div class="dashboard-main-grid">
<div class="dashboard-table"><table><thead><tr><th>Điểm đến</th><th>Số tour</th></tr></thead><tbody>
@foreach(['Miền Bắc','Miền Trung','Miền Nam'] as $domainIndex => $domainLabel)<tr><td>{{ $domainLabel }}</td><td>{{ $dataDomain['values'][$domainIndex] }}</td></tr>@endforeach
</tbody></table></div>
<div class="dashboard-table"><table><thead><tr><th>Phương thức thanh toán</th><th>Số bản ghi thanh toán</th></tr></thead><tbody>
@forelse($paymentStatus as $payment)<tr><td>{{ ['bank-transfer'=>'Chuyển khoản ngân hàng','momo-payment'=>'MoMo','paypal-payment'=>'PayPal','cash'=>'Tiền mặt','office-payment'=>'Thanh toán tại văn phòng'][$payment->paymentMethod] ?? ($payment->paymentMethod ?: 'Chưa ghi nhận') }}</td><td>{{ $payment->count }}</td></tr>@empty<tr><td colspan="2">Chưa có dữ liệu thanh toán.</td></tr>@endforelse
</tbody></table></div></div><p class="dashboard-notice">Thống kê phương thức không đồng nghĩa giao dịch đã nhận tiền.</p></details>
<nav class="dashboard-links" aria-label="Thao tác nhanh"><a href="{{ route('admin.page-add-tours') }}">Thêm tour mới →</a><a href="{{ route('admin.users') }}">Quản lý người dùng →</a></nav>
</main></div></div>
<script src="{{ asset('admin/assets/js/dashboard-stitch.js?v=20261114') }}" defer></script>
@include('admin.blocks.chan-trang')
