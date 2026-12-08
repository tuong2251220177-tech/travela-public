<form method="get" class="mb-3" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap">
    @if(isset($tour->groupNumber))<input type="hidden" name="groupNumber" value="{{ $tour->groupNumber }}">@endif
    <div><label for="attendance-day">Ngày điểm danh (ngày/tháng/năm)</label>
    <select id="attendance-day" name="attendance_date" class="form-control">
        @foreach(($attendanceDays ?? []) as $value => $label)<option value="{{ $value }}" @selected(($attendanceDate ?? '') === $value)>{{ $label }}</option>@endforeach
    </select></div><button class="btn btn-primary" type="submit">Xem điểm danh</button>
</form>
<p class="text-muted">Kết quả lưu riêng cho từng ngày. Dữ liệu điểm danh cũ chưa có ngày được giữ nguyên, không tính vào kết quả theo ngày.</p>
@if(!($dailyReady ?? false))<div class="alert alert-warning">Cần cập nhật database để sử dụng điểm danh theo ngày.</div>@endif
