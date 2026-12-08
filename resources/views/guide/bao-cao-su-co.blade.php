<section class="card shadow-sm mb-4" id="trip-incidents" style="grid-column:1/-1">
<div class="card-header bg-white"><h5>Báo cáo sự cố cho quản trị viên</h5></div><div class="card-body">
@if(session('incident_success'))<div class="alert alert-success">{{ session('incident_success') }}</div>@endif
<p>Mỗi lần gửi tạo một báo cáo riêng cho tour và đoàn này, giữ lại nội dung và người gửi.</p>
@if($incidentsReady ?? false)
<form method="post" action="{{ route('guide.incidents.store',['tourId'=>$tour->tour_id ?? $tour->tourId]) }}">
@csrf<input type="hidden" name="groupNumber" value="{{ $tour->groupNumber }}"><input type="hidden" name="submission_key" value="{{ old('submission_key', (string) \Illuminate\Support\Str::uuid()) }}">
<div class="form-group"><label for="incident-time">Thời gian xảy ra (giờ Việt Nam)</label><input class="form-control" id="incident-time" type="datetime-local" name="occurred_at" value="{{ old('occurred_at',now('Asia/Ho_Chi_Minh')->format('Y-m-d\TH:i')) }}" max="{{ now('Asia/Ho_Chi_Minh')->format('Y-m-d\TH:i') }}" required></div>
<div class="form-group"><label for="incident-content">Nội dung sự cố</label><textarea class="form-control" id="incident-content" name="content" rows="3" maxlength="5000" required>{{ old('content') }}</textarea></div>
<div class="form-group"><label for="incident-note">Ghi chú / biện pháp đã thực hiện</label><textarea class="form-control" id="incident-note" name="note" rows="2" maxlength="2000">{{ old('note') }}</textarea></div>
<button class="btn btn-primary" type="submit">Gửi báo cáo sự cố</button></form>
<h5 class="mt-4">Báo cáo bạn đã gửi</h5>
@forelse($incidents as $report)<article class="border rounded p-3 mb-3"><strong>#{{ $report->id }} · Xảy ra {{ \Carbon\Carbon::parse($report->occurred_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</strong><p class="text-muted">Gửi lúc {{ \Carbon\Carbon::parse($report->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</p><p style="white-space:pre-wrap">{{ $report->content }}</p><p style="white-space:pre-wrap">Ghi chú: {{ $report->note ?: 'Không có' }}</p>@include('shared.phan-hoi-su-co')
</article>@empty<p>Chưa có báo cáo sự cố.</p>@endforelse
{{ $incidents->links() }}
@else<div class="alert alert-warning">Cần cập nhật database để gửi và xem báo cáo sự cố.</div>@endif
</div></section>
