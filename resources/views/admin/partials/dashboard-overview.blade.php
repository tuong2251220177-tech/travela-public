<section class="dashboard-metrics" aria-label="Thống kê mọi thời gian">
    <article><div>TOUR ĐANG MỞ <i class="fa fa-map-o" aria-hidden="true"></i></div><strong>{{ number_format($summary['tourWorking'],0,',','.') }}</strong><small>Tour đang mở trong hệ thống</small></article>
    <article><div>TIỀN ĐÃ THU <i class="fa fa-credit-card" aria-hidden="true"></i></div><strong>{{ number_format($summary['totalAmount'],0,',','.') }} <span>đ</span></strong><small>Mọi thời gian · chưa trừ hoàn tiền</small></article>
    <article><div>ĐƠN ĐẶT TOUR <i class="fa fa-calendar-check-o" aria-hidden="true"></i></div><strong>{{ number_format($summary['countBooking'],0,',','.') }}</strong><small>Mọi thời gian · không gồm đơn hủy</small></article>
    <article><div>NGƯỜI DÙNG <i class="fa fa-users" aria-hidden="true"></i></div><strong>{{ number_format($summary['userCount'],0,',','.') }}</strong><small>Tổng tài khoản trong hệ thống</small></article>
</section>
<div class="dashboard-main-grid">
<section class="dashboard-panel"><div class="dashboard-section-heading"><div><h2>Tiền đã thu theo tháng</h2><p>Năm {{ date('Y') }} · đơn vị VND</p></div></div>
@php($chartMaximum = max(1, max($revenue)))
<div class="dashboard-chart" role="list" aria-label="Tiền thu thực tế từng tháng">
@foreach($revenue as $month => $collected)
<div class="dashboard-chart-column {{ $collected > 0 ? 'has-receipts' : 'no-receipts' }}" role="listitem" tabindex="0" aria-label="Tháng {{ $month+1 }}: {{ number_format($collected,0,',','.') }} đồng"><div class="dashboard-chart-track"><div class="dashboard-chart-bar" style="height:{{ max(0, $collected) / $chartMaximum * 100 }}%"></div></div><span>T{{ $month+1 }}</span><span class="dashboard-chart-tooltip">{{ number_format($collected,0,',','.') }} đ</span></div>
@endforeach
</div>
<dl class="dashboard-chart-values" aria-label="Số thu các tháng có phát sinh">
@foreach($revenue as $month => $collected)
@if($collected > 0)<div><dt>Tháng {{ $month+1 }}</dt><dd>{{ number_format($collected,0,',','.') }} đ</dd></div>@endif
@endforeach
</dl>
<p class="dashboard-chart-caption">Chiều cao cột theo cùng một tỷ lệ; tháng thu ít có thể rất thấp. Tháng không có khoản thu không hiển thị cột.</p>
@if(array_sum($revenue) == 0)<p class="dashboard-empty">Chưa ghi nhận khoản thu thực tế trong năm.</p>@endif
<p class="dashboard-notice">Không gồm tiền thử nghiệm và tiền dư SePay. Đây là tiền thu thực tế, không phải lợi nhuận hoặc số dư ngân hàng. Xem sổ thu & hoàn tiền bên dưới để đối chiếu.</p>
</section>
<section class="dashboard-panel dashboard-tasks"><div class="dashboard-section-heading"><div><h2>Cần xử lý</h2><p>Tồn đọng hiện tại</p></div></div>
@foreach(\App\Services\ViecCanXuLy::LABELS as $key => $label)
<a href="{{ route('admin.dashboard',['task'=>$key]) }}#viec-can-xu-ly"><span>{{ $label }}</span><strong>{{ $tasks['counts'][$key] }}</strong><span aria-hidden="true">→</span></a>
@endforeach
<p class="dashboard-notice">Một đơn có thể có nhiều việc. Mở chi tiết để kiểm tra; không thực hiện hoàn tiền tại màn hình này.</p>
</section>
</div>
