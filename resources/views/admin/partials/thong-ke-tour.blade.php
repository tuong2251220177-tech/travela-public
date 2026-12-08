<link rel="stylesheet" href="{{ asset('admin/assets/css/tour-statistics.css') }}?v=2">
<section class="x_panel tour-statistics" aria-label="Thống kê tour và hướng dẫn viên">
<h2>Thống kê tour & hướng dẫn viên</h2>
<p>Tính theo <strong>ngày khởi hành</strong>. Mỗi tour tính một lần, không nhân theo số đoàn hoặc đơn đặt. Bao gồm tour đang mở, ngừng mở và tour riêng còn lưu trong hệ thống.</p>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="get" action="{{ route('admin.dashboard') }}" style="display:flex;flex-wrap:wrap;gap:12px;align-items:end;margin:20px 0">
<div><label for="stats-mode">Thống kê theo</label><select class="form-control" id="stats-mode" name="stats_mode">@foreach(['month'=>'Tháng','year'=>'Năm','range'=>'Khoảng thời gian'] as $key=>$label)<option value="{{ $key }}" @selected($tourPeriod['mode']===$key)>{{ $label }}</option>@endforeach</select></div>
<div><label for="stats-month">Tháng</label><select class="form-control" id="stats-month" name="stats_month">@for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($tourPeriod['month']===$m)>{{ $m }}</option>@endfor</select></div>
<div><label for="stats-year">Năm</label><input class="form-control" id="stats-year" name="stats_year" type="number" min="1900" max="2100" value="{{ $tourPeriod['year'] }}" required></div>
<div><label for="stats-from">Từ ngày (ngày/tháng/năm)</label><input class="form-control" id="stats-from" name="stats_from" placeholder="dd/mm/yyyy" value="{{ $tourPeriod['from']->format('d/m/Y') }}"></div>
<div><label for="stats-to">Đến ngày (ngày/tháng/năm)</label><input class="form-control" id="stats-to" name="stats_to" placeholder="dd/mm/yyyy" value="{{ $tourPeriod['to']->format('d/m/Y') }}"></div>
<button type="submit" class="btn btn-primary">Xem thống kê</button>
</form>
<p>Đang xem: <strong>{{ $tourPeriod['from']->format('d/m/Y') }} – {{ $tourPeriod['to']->format('d/m/Y') }}</strong>. Bộ lọc này chỉ áp dụng cho thống kê tour bên dưới.</p>
@php($statsQuery = ['stats_mode'=>$tourPeriod['mode'],'stats_year'=>$tourPeriod['year'],'stats_month'=>$tourPeriod['month'],'stats_from'=>$tourPeriod['from']->format('d/m/Y'),'stats_to'=>$tourPeriod['to']->format('d/m/Y')])
<div class="tour-statistics-grid">
<article class="tour-statistics-card"><span>Tổng số tour · mọi thời gian</span><a class="tour-statistics-value" href="{{ route('admin.tour-statistics',['all'=>1]) }}">{{ number_format($tourStats['total']) }}</a><a class="tour-statistics-link" href="{{ route('admin.tour-statistics',['all'=>1]) }}">Xem tất cả tour →</a></article>
<article class="tour-statistics-card"><span>Tour trong thời gian đã chọn</span><a class="tour-statistics-value" href="{{ route('admin.tour-statistics',$statsQuery) }}">{{ number_format($tourStats['selected']) }}</a><a class="tour-statistics-link" href="{{ route('admin.tour-statistics',$statsQuery) }}">Xem danh sách theo bộ lọc →</a></article>
<article class="tour-statistics-card"><span>Tour khởi hành năm {{ $tourPeriod['year'] }}</span><a class="tour-statistics-value" href="{{ route('admin.tour-statistics',['stats_mode'=>'year','stats_year'=>$tourPeriod['year']]) }}">{{ number_format($tourStats['yearTotal']) }}</a><a class="tour-statistics-link" href="{{ route('admin.tour-statistics',['stats_mode'=>'year','stats_year'=>$tourPeriod['year']]) }}">Xem danh sách cả năm →</a></article>
<article class="tour-statistics-card"><span>Tổng hướng dẫn viên · mọi trạng thái</span><a class="tour-statistics-value" href="{{ route('admin.guides') }}">{{ number_format($tourStats['guides']) }}</a><a class="tour-statistics-link" href="{{ route('admin.guides') }}">Xem danh sách hướng dẫn viên →</a></article>
</div>
<details><summary style="cursor:pointer;padding:12px">Số tour từng tháng trong năm {{ $tourPeriod['year'] }}</summary><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Tháng / năm</th><th>Số tour — bấm để xem danh sách</th></tr></thead><tbody>
@foreach($tourStats['months'] as $month=>$count)<tr><td>{{ $month }}/{{ $tourPeriod['year'] }}</td><td><a href="{{ route('admin.tour-statistics',['stats_mode'=>'month','stats_year'=>$tourPeriod['year'],'stats_month'=>$month]) }}">{{ $count }} tour →</a></td></tr>@endforeach
</tbody></table></div></details>
</section>

<script>
(function () {
    const mode = document.getElementById('stats-mode');
    if (!mode) return;
    function refresh() {
        ['month', 'year', 'from', 'to'].forEach(function (field) {
            const input = document.getElementById('stats-' + field);
            const visible = field === 'year' ? mode.value !== 'range' : field === 'month' ? mode.value === 'month' : mode.value === 'range';
            input.parentElement.hidden = !visible;
            input.disabled = !visible;
            input.required = visible;
        });
    }
    mode.addEventListener('change', refresh);
    refresh();
})();
</script>
