<div class="incident-handling" style="border-top:1px solid #eaded3;margin-top:18px;padding-top:16px">
@include('shared.phan-hoi-su-co')
@if($handlingReady)
@if($report->status !== 'resolved')
<form id="incident-handle-{{ $report->id }}" method="post" action="{{ route('admin.incidents.handle',$report->id) }}">@csrf
<input type="hidden" name="_incident_id" value="{{ $report->id }}">
<input type="hidden" name="version" value="{{ $report->version }}">
<label for="status-{{ $report->id }}">Cập nhật xử lý</label><select id="status-{{ $report->id }}" name="status" class="form-control"><option value="in_progress">{{ $report->status === 'pending' ? 'Tiếp nhận — đang xử lý' : 'Tiếp tục xử lý' }}</option>@if($report->status==='in_progress')<option value="resolved">Đã xử lý xong</option>@endif</select>
<label for="response-{{ $report->id }}">Phản hồi / kết quả xử lý gửi hướng dẫn viên</label><textarea id="response-{{ $report->id }}" name="response" class="form-control" rows="3" maxlength="5000" required></textarea><button class="btn btn-primary" style="margin-top:12px">Lưu xử lý</button></form>
@endif
<details style="margin-top:12px"><summary>Lịch sử xử lý</summary>@forelse($history->get($report->id, collect()) as $entry)<div style="padding:12px;border-bottom:1px solid #eee"><strong>{{ $entry->actor }}</strong> · {{ \Carbon\Carbon::parse($entry->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }} · {{ ['pending'=>'Chưa xử lý','in_progress'=>'Đang xử lý','resolved'=>'Đã xử lý'][$entry->to_status] }}<p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $entry->response }}</p></div>@empty<p>Chưa có cập nhật xử lý.</p>@endforelse</details>
@else<p>Cần cập nhật database để xử lý báo cáo.</p>@endif
</div>
