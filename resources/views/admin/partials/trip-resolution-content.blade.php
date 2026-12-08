@php
    $states = ['assigned'=>'Đã phân công', 'in_progress'=>'Đang thực hiện', 'completed'=>'Đã hoàn thành', 'cancelled'=>'Đã hủy'];
    $actions = ['duplicate'=>'Xử lý trùng phân công', 'completed'=>'Xác nhận hoàn thành', 'cancelled'=>'Xác nhận hủy'];
@endphp
<header class="resolution-heading"><div><small>QUẢN TRỊ / PHÂN CÔNG HDV / ĐỐI SOÁT CHUYẾN</small><h1>Đối soát chuyến</h1><p>Kiểm tra phân công trùng và xác nhận kết quả thực tế của chuyến quá hạn.</p></div><a href="{{ route('admin.guide-assignment') }}">← Phân công hướng dẫn viên</a></header>
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
<div class="resolution-notice"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i><p>Chỉ lưu kết quả sau khi đã xác minh thực tế. Lịch sử đối soát được lưu lại; dữ liệu điểm danh, báo cáo sự cố và thanh toán được giữ nguyên.</p></div>
<h2 class="resolution-section-title">Chuyến cần đối soát <span>{{ $groups->count() }} chuyến cần xử lý</span></h2>
@forelse($groups as $rows)
@php
    $first = $rows->first();
    $duplicate = $rows->count() > 1;
    $key = $first->tour_id.'-'.$first->groupNumber;
    $submitted = (string) old('tour_id') === (string) $first->tour_id && (string) old('groupNumber') === (string) $first->groupNumber;
@endphp
<section class="resolution-card">
<header><div><h3>{{ $first->title }}</h3><p>Tour #{{ $first->tour_id }} · Đoàn {{ $first->groupNumber }} · Kết thúc: {{ $first->endDate ? \Carbon\Carbon::parse($first->endDate)->format('d/m/Y H:i') : 'Chưa có ngày' }}</p></div><span class="resolution-badge {{ $duplicate ? 'is-duplicate' : 'is-overdue' }}">{{ $duplicate ? 'Phân công trùng' : 'Chuyến quá hạn' }}</span></header>
<div class="table-responsive"><table class="table resolution-table"><caption>Danh sách phân công hiện tại</caption><thead><tr><th scope="col">Mã phân công</th><th scope="col">Tài khoản HDV</th><th scope="col">Trạng thái ghi nhận</th></tr></thead><tbody>
@foreach($rows as $row)<tr><td>#{{ $row->assignment_id }}</td><td>{{ $row->username ?? 'Không có tài khoản' }}</td><td>{{ $states[$row->tour_status] ?? $row->tour_status }}</td></tr>@endforeach
</tbody></table></div>
<form method="post" action="{{ route('admin.trip-resolution.store') }}">@csrf
<input type="hidden" name="tour_id" value="{{ $first->tour_id }}"><input type="hidden" name="groupNumber" value="{{ $first->groupNumber }}">
<div class="resolution-fields"><label for="keep-{{ $key }}">{{ $duplicate ? 'Phân công giữ lại' : 'Phân công cần xử lý' }} <span>*</span><select id="keep-{{ $key }}" name="keep_id" required><option value="">Chọn người phụ trách đã xác minh</option>@foreach($rows as $row)<option value="{{ $row->assignment_id }}" @selected($submitted && (string) old('keep_id') === (string) $row->assignment_id)>#{{ $row->assignment_id }} · {{ $row->username ?? 'Không có tài khoản' }} · {{ $states[$row->tour_status] ?? $row->tour_status }}</option>@endforeach</select></label>
<label for="action-{{ $key }}">Kết quả đối soát <span>*</span><select id="action-{{ $key }}" name="action" required>@if($duplicate)<option value="duplicate">Giữ phân công đã chọn, lưu trữ các phân công trùng</option>@else<option value="" @selected(!$submitted || !in_array(old('action'), ['completed', 'cancelled']))>Chọn kết quả đã xác minh</option><option value="completed" @selected($submitted && old('action') === 'completed')>Chuyến thực tế đã hoàn thành</option><option value="cancelled" @selected($submitted && old('action') === 'cancelled')>Chuyến thực tế đã hủy</option>@endif</select></label></div>
<label for="reason-{{ $key }}">Lý do / căn cứ xác minh <span>*</span></label><textarea id="reason-{{ $key }}" name="reason" required minlength="10" maxlength="2000" rows="4" aria-describedby="reason-help-{{ $key }}" placeholder="Nhập kết quả xác minh và căn cứ xử lý...">{{ $submitted ? old('reason') : '' }}</textarea><small id="reason-help-{{ $key }}">Từ 10 đến 2.000 ký tự.</small>
<div class="resolution-form-actions"><p>{{ $duplicate ? 'Các phân công trùng được lưu trong lịch sử đối soát trước khi loại khỏi danh sách hiện tại.' : 'Không tự đánh dấu hoàn thành chỉ vì đã qua ngày kết thúc. Cần xác minh trước khi lưu.' }}</p><button type="submit">Lưu kết quả đối soát</button></div>
</form><small class="resolution-footnote">Mỗi lần lưu chỉ áp dụng cho tour và đoàn trong thẻ này.</small>
</section>
@empty
<div class="resolution-empty"><i class="fa fa-check-circle" aria-hidden="true"></i><h3>Không có chuyến cần đối soát</h3><p>Hiện không có phân công trùng hoặc chuyến quá hạn cần xử lý.</p></div>
@endforelse
<h2 class="resolution-section-title">Lịch sử đối soát @if($history)<span>{{ $history->total() }} bản ghi</span>@endif</h2>
<section class="resolution-history" aria-label="Lịch sử đối soát">
@forelse(($history ?? collect()) as $log)
<details><summary><span><strong>Tour #{{ $log->tour_id }} · Đoàn {{ $log->groupNumber }}</strong><small>{{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y · H:i') }} · Thực hiện: {{ $log->actor }}</small></span><span class="resolution-badge is-{{ $log->action }}">{{ $actions[$log->action] ?? $log->action }}</span></summary>
<div class="resolution-history-body"><h3>Lý do / căn cứ xác minh</h3><p>{{ $log->reason }}</p><h3>Phân công trước đối soát</h3>
@foreach((json_decode($log->before_data) ?? []) as $previous)<div class="resolution-snapshot"><strong>Phân công #{{ $previous->assignment_id }} · HDV #{{ $previous->guide_id }}</strong><p>{{ $states[$previous->tour_status] ?? $previous->tour_status }}</p>@if(!empty($previous->incident_note))<p>Ghi chú: {{ $previous->incident_note }}</p>@endif @if(!empty($previous->summary_report))<p>Báo cáo tổng kết: {{ $previous->summary_report }}</p>@endif</div>@endforeach
<small>Bản ghi chỉ đọc, không thể sửa hoặc hoàn tác tại đây.</small></div></details>
@empty<p class="resolution-empty-history">Chưa có lịch sử đối soát.</p>@endforelse
</section>
@if($history && $history->hasPages())<nav class="resolution-pagination" aria-label="Phân trang lịch sử đối soát">@if($history->previousPageUrl())<a href="{{ $history->previousPageUrl() }}">← Trang trước</a>@else<span aria-disabled="true">← Trang trước</span>@endif<span>Trang {{ $history->currentPage() }} / {{ $history->lastPage() }}</span>@if($history->nextPageUrl())<a href="{{ $history->nextPageUrl() }}">Trang sau →</a>@else<span aria-disabled="true">Trang sau →</span>@endif</nav>@endif
