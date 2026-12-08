<section class="card shadow-sm mb-4 detail-status">
            <div class="card-header bg-white">
                <h5 class="mb-0" id="trip-status">Cập nhật trạng thái tour</h5>
            </div>
            <div class="card-body">
                @if($tour->tour_status === 'cancelled')
                    <p class="alert alert-warning">Chuyến đã hủy. Không thể bắt đầu lại hoặc điểm danh chuyến này.</p>
                @else
                    <ol class="detail-progress" aria-label="Tiến độ chuyến đi">
                        @foreach(['assigned' => 'Đã phân công', 'in_progress' => 'Đang diễn ra', 'completed' => 'Đã hoàn thành'] as $step => $stepLabel)
                            <li @if($tour->tour_status === $step) aria-current="step" @endif><span>{{ $loop->iteration }}</span>{{ $stepLabel }}@if($tour->tour_status === $step)<small>Hiện tại</small>@endif</li>
                        @endforeach
                    </ol>
                @endif
                <form method="POST" action="{{ route('guide.update-tour-status', ['groupNumber' => $tour->groupNumber, 'tourId' => $tour->tour_id ?? $tour->tourId]) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-3">
                            <label>Trạng thái tour</label>
                            <select name="tour_status" class="form-control">
                                @foreach($statusLabels as $value => $label)
                                    @if($value === $tour->tour_status || $value === (['assigned' => 'in_progress', 'in_progress' => 'completed'][$tour->tour_status] ?? null))
                                        <option value="{{ $value }}" @selected($value === $tour->tour_status)>{{ $label }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>Điểm tập trung</label>
                            <p class="form-control-plaintext">{{ $tour->meeting_point ?: 'Admin chưa cập nhật điểm đón trong thông tin tour' }}</p>
                        </div>
                        <div class="col-md-3">
                            <label>Ngày khởi hành</label>
                            <p class="form-control-plaintext">{{ $tour->departure_date ? \Carbon\Carbon::parse($tour->departure_date)->format('d/m/Y') : 'Chưa cập nhật' }}</p>
                        </div>

                    </div>
                    <div class="form-group mt-3">
                        <label>Ghi chú chuyến đi (để gửi sự cố, dùng mục Báo cáo sự cố bên dưới)</label>
                        <textarea class="form-control" name="incident_note" maxlength="5000" rows="3">{{ old('incident_note', $tour->incident_note ?? '') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label>Báo cáo sau chuyến đi</label>
                        <textarea class="form-control" name="summary_report" maxlength="10000" rows="4">{{ old('summary_report', $tour->summary_report ?? '') }}</textarea>
                    </div>
                    <p class="text-muted">Cần có báo cáo tổng kết trước khi hoàn thành chuyến. Chỉ chuyển trạng thái theo thứ tự được phép.</p>
                    <div class="detail-submit"><button type="submit" class="btn btn-primary">Lưu cập nhật chuyến đi →</button></div>
                </form>
            </div>
        </section>
