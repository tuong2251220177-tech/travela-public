@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/guide-directory-stitch.css?v=20261110-close') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/incident-stitch.css?v=20261110-refined') }}">
<div class="container body"><div class="main_container">@include('admin.blocks.thanh-ben')<main class="right_col" role="main">@include('admin.blocks.tieu-de-khu-vuc')
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if(session('incident_success'))<div class="alert alert-success">{{ session('incident_success') }}</div>@endif
<section class="x_panel"><h2>Báo cáo sự cố từ hướng dẫn viên</h2>
<form method="get" class="incident-filters">
<div><label for="incident-tour">Tour</label><select id="incident-tour" name="tour_id" class="form-control"><option value="">Tất cả tour</option>@foreach($tours as $tour)<option value="{{ $tour->tourId }}" @selected(request('tour_id') == $tour->tourId)>#{{ $tour->tourId }} · {{ $tour->title }}</option>@endforeach</select></div>
<div><label for="incident-group">Đoàn</label><input id="incident-group" type="number" min="1" name="groupNumber" class="form-control" placeholder="Tất cả đoàn" value="{{ request('groupNumber') }}"></div>
<div><label for="incident-status">Trạng thái</label><select id="incident-status" class="form-control" name="status"><option value="">Tất cả</option>@foreach(['pending'=>'Chưa xử lý','in_progress'=>'Đang xử lý','resolved'=>'Đã xử lý'] as $key=>$label)<option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>@endforeach</select></div>
<div class="incident-filter-actions"><button class="btn btn-primary">Lọc báo cáo</button><a href="{{ route('admin.incidents') }}">Bỏ lọc</a></div>
</form>
@if(!$ready)<div class="alert alert-warning">Cần cập nhật database báo cáo sự cố.</div>@else
<p>{{ $reports->total() }} báo cáo. Thời gian hiển thị theo giờ Việt Nam. Ghi chú chuyến đi cũ không tự chuyển thành báo cáo có người gửi.</p>
<div class="incident-table-wrap"><table class="table incident-table"><thead><tr><th>Mã / thời gian gửi</th><th>Nội dung sự cố</th><th>Tour / đoàn</th><th>Hướng dẫn viên</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($reports as $report)
<tr><td><strong>#{{ $report->id }}</strong><small>{{ \Carbon\Carbon::parse($report->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</small></td><td>{{ \Illuminate\Support\Str::limit($report->content, 140) }}</td><td>{{ $report->tour_title }}<small>Đoàn {{ $report->groupNumber }}</small></td><td>{{ $report->guide_name }}</td><td><span class="incident-status is-{{ $report->status ?? 'pending' }}">{{ ['pending'=>'Chưa xử lý','in_progress'=>'Đang xử lý','resolved'=>'Đã xử lý'][$report->status ?? 'pending'] ?? 'Chưa xử lý' }}</span></td><td><button type="button" class="btn btn-primary" data-open-guide="incident-{{ $report->id }}">Xem chi tiết</button></td></tr>
@empty<tr><td colspan="6">Chưa có báo cáo sự cố phù hợp.</td></tr>@endforelse
</tbody></table></div>
@foreach($reports as $report)
<dialog class="guide-editor-drawer incident-drawer" id="incident-{{ $report->id }}" aria-labelledby="incident-title-{{ $report->id }}" @if((string) old('_incident_id') === (string) $report->id && $errors->any()) data-reopen @endif>
<header class="guide-drawer-heading"><div><span>TRAVELA / BÁO CÁO #{{ $report->id }}</span><h2 id="incident-title-{{ $report->id }}">Chi tiết báo cáo sự cố</h2></div><button type="button" data-close-guide aria-label="Đóng báo cáo">×</button></header>
<div class="guide-drawer-content">
@if((string) old('_incident_id') === (string) $report->id && $errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<section class="incident-context"><h3>{{ $report->tour_title }} · Đoàn {{ $report->groupNumber }}</h3><p>Hướng dẫn viên: <strong>{{ $report->guide_name }}</strong> (#{{ $report->guide_id }}) · Mã tour #{{ $report->tour_id }}</p><p>Xảy ra: {{ \Carbon\Carbon::parse($report->occurred_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p><p>Gửi báo cáo: {{ \Carbon\Carbon::parse($report->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p></section>
<section class="incident-original"><h3>Báo cáo từ hướng dẫn viên</h3><h4>Nội dung sự cố</h4><p>{{ $report->content }}</p><h4>Ghi chú / biện pháp đã thực hiện</h4><p>{{ $report->note ?: 'Không có' }}</p></section>
@include('admin.partials.xu-ly-su-co')
</div><footer class="guide-drawer-save"><button type="button" class="btn btn-default" data-close-guide>Đóng</button>@if($handlingReady && $report->status !== 'resolved')<button type="submit" form="incident-handle-{{ $report->id }}" class="btn btn-primary">Lưu cập nhật xử lý</button>@endif</footer>
</dialog>
@endforeach
@include('admin.partials.phan-trang-lich',['pages'=>$reports])
@endif</section></main></div></div>@include('admin.blocks.chan-trang')
<script src="{{ asset('admin/assets/js/guide-directory-stitch.js?v=20261110') }}"></script>
