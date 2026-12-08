<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết tour</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/guide-dashboard-stitch.css?v=20261109-readable') }}">
<link rel="stylesheet" href="{{ asset('clients/assets/css/guide-trip-stitch.css?v=20261109-compact') }}">
@include('shared.brand-assets')
</head>
<body class="guide-dashboard guide-trip-page">
@include('guide.blocks.dieu-huong')
    <div class="container py-4 guide-detail-layout">
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <div class="d-flex justify-content-between align-items-center mb-3 guide-page-heading">
            <span>Chi tiết chuyến đi / Đoàn {{ $tour->groupNumber }}</span>
            <a href="{{ route('guide.dashboard') }}" class="btn btn-secondary">Quay lại</a>
        </div>

        <nav class="guide-shortcuts" aria-label="Thao tác chuyến đi">
            <a href="#trip-overview">Tổng quan</a>
            <a href="#trip-itinerary">Lịch trình</a>
            <a href="#trip-status">Tiến độ & tổng kết</a>
            <a href="#passengers">Danh sách khách & điểm danh</a>
            <a href="#trip-incidents">Báo cáo sự cố</a>
        </nav>
        <div class="card shadow-sm mb-4 detail-overview" id="trip-overview">
            <div class="card-body">
                <div class="detail-hero-heading">
                    <div><span class="staff-kicker">HÀNH TRÌNH CỦA BẠN · ĐOÀN {{ $tour->groupNumber }}</span><h1>{{ $tour->title }}</h1><p>Thông tin phân công và công việc trong chuyến đi của bạn.</p></div>
                    @if(!empty($tour->cover_image))<img src="{{ $tour->cover_image }}" alt="{{ $tour->title }}" class="detail-cover">@endif
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Địa điểm:</strong> {{ $tour->destination }}</p>
                        <p><strong>Thời gian:</strong> {{ $tour->time }}</p>
                        <p><strong>Điểm tập trung:</strong> {{ $tour->meeting_point ?: 'Chờ admin bổ sung điểm tập trung' }}</p>
                        <p><strong>Giờ tập trung:</strong> {{ !empty($tour->meeting_time) ? substr($tour->meeting_time, 0, 5) : 'Chờ admin bổ sung giờ tập trung' }}</p>
                        @php $contactPhone = preg_replace('/[\s.()-]+/', '', (string) ($tour->contact_phone ?? '')); @endphp
                        <p><strong>Liên hệ đoàn:</strong>
                            @if(preg_match('/^\+?[0-9]{8,15}$/', $contactPhone))
                                <a href="tel:{{ $contactPhone }}">{{ $tour->contact_phone }} · Gọi ngay</a>
                            @else
                                {{ ($tour->contact_phone ?? '') ?: 'Chưa cập nhật' }}
                            @endif
                        </p>
                        <p><strong>Hỗ trợ Travela:</strong> <a href="tel:0900000000">0900 000 000</a></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Ngày khởi hành:</strong> {{ $tour->departure_date ? \Carbon\Carbon::parse($tour->departure_date)->format('d/m/Y') : 'Chưa cập nhật' }}</p>
                        <p><strong>Đã xác nhận:</strong> {{ $tour->registered_guests ?? 0 }} / {{ $tour->minGuests }} khách tối thiểu</p>
                        @if($tour->maxGuests < 1 || $tour->maxGuests > 200 || $tour->minGuests < 1 || $tour->minGuests > $tour->maxGuests)
                            <p class="text-danger">Sức chứa đoàn không hợp lệ. Vui lòng liên hệ admin kiểm tra cấu hình tour (1–200 khách).</p>
                        @else
                            <p>Tối đa {{ $tour->maxGuests }} khách/đoàn.</p>
                        @endif
                        <p>{{ $tour->registered_guests >= $tour->minGuests ? 'Đủ số khách tối thiểu' : 'Chờ đủ khách khởi hành' }}</p>
                        @php
                            $statusLabels = ['assigned' => 'Đã phân công', 'in_progress' => 'Đang diễn ra', 'completed' => 'Đã hoàn thành', 'cancelled' => 'Đã hủy'];
                        @endphp
                        <p><strong>Trạng thái:</strong> {{ $statusLabels[$tour->tour_status] ?? 'Chưa cập nhật' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="detail-planning">
            @include('guide.blocks.lich-trinh')
            @include('guide.blocks.lien-he-doan')
        </div>
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0" id="passengers">Danh sách khách trong tour</h5>
                    <div>
                        <a class="btn btn-sm btn-outline-danger" href="{{ route('guide.manifest', ['groupNumber' => $tour->groupNumber, 'tourId' => $tour->tour_id ?? $tour->tourId, 'format' => 'pdf']) }}">Tải PDF</a>
                        <a class="btn btn-sm btn-outline-success" href="{{ route('guide.manifest', ['groupNumber' => $tour->groupNumber, 'tourId' => $tour->tour_id ?? $tour->tourId, 'format' => 'xls']) }}">Tải Excel</a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                @include('shared.chon-ngay-diem-danh')
                <p>Điểm danh từng hành khách: {{ $guests->where('guest_status', 'present')->count() }} có mặt · {{ $guests->where('guest_status', 'absent')->count() }} vắng · {{ $guests->filter(fn ($guest) => !in_array($guest->guest_status, ['present', 'absent']))->count() }} chưa điểm danh.</p>
                @if($guests->count() < ($tour->registered_guests ?? 0))
                    <p class="alert alert-warning">Danh sách hành khách chưa đầy đủ so với số khách đã xác nhận. Liên hệ quản trị viên bổ sung; không dùng điểm danh theo đơn cũ để suy ra điểm danh từng người.</p>
                @endif
                <p class="text-muted small">Ngày giờ cập nhật điểm danh được ghi tự động theo giờ Việt Nam, hiển thị lần cập nhật gần nhất.</p>
                <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th scope="col">STT</th>
                            <th>Họ tên</th>
                            <th>SĐT</th><th>Quốc tịch / ngôn ngữ</th>
                            <th>Đơn / loại khách</th>
                            <th>Ghi chú</th>
                            <th>Trạng thái</th>
                            <th>Điểm danh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($guests as $guest)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $guest->fullName }}</td>
                                <td>{{ $guest->phoneNumber ?? 'N/A' }}</td><td>{{ $guest->nationality ?? 'Chưa khai báo' }}<br><small>{{ $guest->preferredLanguage ?? 'Chưa khai báo ngôn ngữ' }}</small></td>
                                <td>#{{ $guest->bookingId }} · Khách {{ $guest->passengerNumber }}<br>{{ $guest->passengerType === 'child' ? 'Trẻ em' : 'Người lớn' }}</td>
                                <td>{{ $guest->guest_note ?? 'Không có' }}</td>
                                <td>
                                    @php $guestStatus = $guest->guest_status ?? 'unmarked'; @endphp
                                    @if ($guestStatus === 'present')
                                        <span class="badge badge-success">Đã có mặt</span>
                                    @elseif ($guestStatus === 'absent')
                                        <span class="badge badge-danger">Vắng mặt</span>
                                    @else
                                        <span class="badge badge-warning">Chưa điểm danh</span>
                                    @endif
                                    @if(!empty($guest->attendance_updated_at))
                                        <small class="d-block mt-2 text-muted">Cập nhật: {{ \Carbon\Carbon::parse($guest->attendance_updated_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if(($dailyReady ?? false) && isset($attendanceDays[$attendanceDate]) && $attendanceDate <= now('Asia/Ho_Chi_Minh')->toDateString() && !in_array($tour->tour_status, ['completed', 'cancelled']) && !empty($tour->departure_date) && \Carbon\Carbon::parse($tour->departure_date)->startOfDay()->lte(now()))
                                    <details class="attendance-editor">
                                    <summary>Cập nhật điểm danh<span class="sr-only"> cho {{ $guest->fullName }}</span></summary>
                                    <form method="POST" action="{{ route('guide.update-guest-status', ['groupNumber' => $tour->groupNumber, 'tourId' => $tour->tour_id ?? $tour->tourId]) }}">
                                        @csrf
                                        <input type="hidden" name="attendance_date" value="{{ $attendanceDate }}">
                                        <input type="hidden" name="booking_id" value="{{ $guest->bookingId }}">
                                        <input type="hidden" name="passenger_number" value="{{ $guest->passengerNumber }}">
                                        <select name="guest_status" class="form-control form-control-sm mb-2" aria-label="Điểm danh {{ $guest->fullName }}">
                                            <option value="unmarked" {{ $guestStatus == 'unmarked' ? 'selected' : '' }}>Chưa điểm danh</option>
                                            <option value="present" {{ $guestStatus == 'present' ? 'selected' : '' }}>Đã có mặt</option>
                                            <option value="absent" {{ $guestStatus == 'absent' ? 'selected' : '' }}>Vắng mặt</option>
                                        </select>
                                        <input type="text" name="guest_note" maxlength="1000" class="form-control form-control-sm" aria-label="Ghi chú cho {{ $guest->fullName }}" placeholder="Ghi chú điểm danh" value="{{ $guest->guest_note ?? '' }}">
                                        <label class="mt-2" for="reason-{{ $guest->bookingId }}-{{ $guest->passengerNumber }}">Lý do cập nhật{{ $attendanceDate < now('Asia/Ho_Chi_Minh')->toDateString() ? ' (bắt buộc với ngày cũ)' : ' (không bắt buộc)' }}</label>
                                        <textarea id="reason-{{ $guest->bookingId }}-{{ $guest->passengerNumber }}" name="change_reason" maxlength="2000" rows="2" class="form-control form-control-sm" @if($attendanceDate < now('Asia/Ho_Chi_Minh')->toDateString()) required minlength="10" @endif placeholder="Nêu lý do điểm danh bổ sung hoặc chỉnh sửa"></textarea>
                                        <button type="submit" class="btn btn-sm btn-success mt-2">Cập nhật</button>
                                    </form>
                                    </details>
                                    @else
                                        Chỉ điểm danh ngày đã đến trong lịch tour; khóa khi chuyến hoàn thành hoặc bị hủy.
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">Chưa có khách đặt trong tour này.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>
        </div>
        @include('guide.blocks.tien-do')
        @include('guide.bao-cao-su-co')
        <footer class="dashboard-footer">© {{ date('Y') }} Travela · Không gian hướng dẫn viên</footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.12.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
</body>
</html>
