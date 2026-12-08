<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tổng quan hướng dẫn viên — Travela</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('clients/assets/css/guide-dashboard-stitch.css?v=20261109-readable') }}">
@include('shared.brand-assets')
</head>
<body class="guide-dashboard">
@include('guide.blocks.dieu-huong')


    <main class="container py-4">
        <div class="guide-welcome"><span class="staff-kicker">HÀNH TRÌNH CỦA BẠN</span><h1>Xin chào, {{ $guideName }}!</h1><p>Theo dõi tour được giao, danh sách khách và cập nhật chuyến đi tại đây.</p></div>

        <p class="guide-stat-scope">Thống kê trên tất cả chuyến được phân công cho bạn; mỗi đoàn tính là một chuyến.</p>
        <div class="row mb-4 guide-stats">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted">Chuyến được phân công</div>
                        <div class="h3 mb-0">{{ $tours->count() }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted">Đang diễn ra</div>
                        <div class="h3 mb-0">{{ $tours->where('tour_status', 'in_progress')->count() }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted">Chuyến đã hoàn thành</div>
                        <div class="h3 mb-0">{{ $tours->where('tour_status', 'completed')->count() }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted">Chuyến có báo cáo tổng kết</div>
                        <div class="h3 mb-0">{{ $tours->filter(fn ($tour) => trim((string) ($tour->summary_report ?? '')) !== '')->count() }}</div>
                    </div>
                </div>
            </div>
        </div>

        @php
            $priorityTour = $tours->firstWhere('tour_status', 'in_progress') ?? $tours->filter(fn ($tour) => $tour->tour_status === 'assigned' && !empty($tour->departure_date) && \Carbon\Carbon::parse($tour->departure_date)->startOfDay()->gte(today()))->sortBy('departure_date')->first();
        @endphp
        @if($priorityTour)
        <section class="priority-trip" aria-labelledby="priority-title">
            <div class="priority-art {{ !empty($priorityTour->cover_image) ? 'has-photo' : '' }}">
                @if(!empty($priorityTour->cover_image))
                    <img src="{{ $priorityTour->cover_image }}" alt="{{ $priorityTour->title }}" fetchpriority="high">
                @else
                    <i class="fa-solid fa-route" aria-hidden="true"></i><span>ĐỒNG HÀNH CÙNG TRAVELA</span>
                @endif
            </div>
            <div class="priority-content"><span class="staff-kicker">{{ $priorityTour->tour_status === 'in_progress' ? 'CHUYẾN ĐI ĐANG DIỄN RA' : 'CHUYẾN ĐI SẮP TỚI' }}</span><h2 id="priority-title">{{ $priorityTour->title }}</h2><p>{{ $priorityTour->destination ?: 'Điểm đến chưa cập nhật' }} · Đoàn {{ $priorityTour->groupNumber }}</p>
            <dl class="trip-facts"><div><dt>Khởi hành</dt><dd>{{ $priorityTour->departure_date ? \Carbon\Carbon::parse($priorityTour->departure_date)->format('d/m/Y') : 'Chưa cập nhật' }}</dd></div><div><dt>Khách đã xác nhận</dt><dd>{{ $priorityTour->registered_guests }} khách</dd></div><div><dt>Điểm tập trung</dt><dd>{{ $priorityTour->meeting_point ?: 'Chờ điều phối bổ sung' }}</dd></div></dl>
            <a class="btn btn-primary" href="{{ route('guide.tour-detail', ['tourId' => $priorityTour->tour_id ?? $priorityTour->tourId, 'groupNumber' => $priorityTour->groupNumber]) }}">Xem chi tiết & danh sách khách →</a></div>
        </section>
        @endif

        @include('guide.blocks.viec-can-xu-ly')

        <div class="card border-0 shadow-sm" id="assignments">
            <div class="card-header bg-white">
                <h2 class="mb-0">Lịch phân công của bạn</h2>
            </div>
            <div class="card-body">
                @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                <form method="GET" action="{{ route('guide.dashboard') }}" class="row mb-3">
                    <div class="col-md-4"><label for="guide-search">Tên tour</label><input id="guide-search" class="form-control" name="q" maxlength="100" value="{{ is_string(request('q')) ? request('q') : '' }}"></div>
                    <div class="col-md-3"><label for="guide-status">Trạng thái</label><select id="guide-status" class="form-control" name="status"><option value="">Tất cả</option>@foreach(['assigned'=>'Đã phân công','in_progress'=>'Đang diễn ra','completed'=>'Đã hoàn thành','cancelled'=>'Đã hủy'] as $value=>$label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></div>
                    <div class="col-md-3"><label for="guide-date">Ngày khởi hành</label><input id="guide-date" type="date" class="form-control" name="date" value="{{ is_string(request('date')) ? request('date') : '' }}"></div>
                    <div class="col-md-2 pt-4"><button class="btn btn-primary">Lọc</button> <a href="{{ route('guide.dashboard') }}">Bỏ lọc</a></div>
                </form>
                @if($tours->isEmpty())
                <div class="guide-empty"><i class="far fa-calendar" aria-hidden="true"></i><h3>Bạn chưa có chuyến đi được phân công</h3><p>Tour sẽ xuất hiện tại đây khi quản trị viên phân công cho bạn. Nếu đang chờ lịch đi, hãy liên hệ người điều phối.</p></div>
                @else
                <div class="table-responsive"><table class="table table-hover mb-0 guide-tour-table">
                    <thead class="thead-light">
                        <tr>
                            <th>Tên tour</th>
                            <th>Ngày khởi hành</th>
                            <th>Trạng thái</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($visibleTours as $index => $tour)
                            <tr>
                                <td data-label="Chuyến đi"><strong>{{ $tour->title ?? 'Tour chưa cập nhật' }}</strong><small>Đoàn {{ $tour->groupNumber }} · {{ $tour->registered_guests }} khách đã xác nhận</small><small>{{ $tour->destination ?? 'Điểm đến chưa cập nhật' }}</small></td>
                                <td data-label="Khởi hành">{{ $tour->departure_date ? \Carbon\Carbon::parse($tour->departure_date)->format('d/m/Y') : 'Chưa cập nhật' }}<small>{{ !empty($tour->meeting_time) ? 'Tập trung lúc ' . substr($tour->meeting_time, 0, 5) : 'Giờ tập trung: chờ admin bổ sung' }}</small><small>{{ trim((string) $tour->meeting_point) !== '' ? $tour->meeting_point : 'Chờ admin bổ sung điểm tập trung' }}</small></td>
                                <td data-label="Trạng thái">
                                    @if(!empty($tour->departure_date) && $tour->tour_status === 'assigned' && \Carbon\Carbon::parse($tour->departure_date)->startOfDay()->lt(today()))
                                        <div class="text-danger small mb-1">Đã qua ngày khởi hành, chưa bắt đầu. Liên hệ admin kiểm tra lịch và trạng thái.</div>
                                    @endif
                                    @php $status = $tour->tour_status ?? 'assigned'; @endphp
                                    @if ($status === 'completed')
                                        <span class="badge badge-success">Đã hoàn thành</span>
                                    @elseif ($status === 'in_progress')
                                        <span class="badge badge-warning">Đang diễn ra</span>
                                    @elseif ($status === 'cancelled')
                                        <span class="badge badge-danger">Hủy</span>
                                    @else
                                        <span class="badge badge-info">Đã phân công</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('guide.tour-detail', ['groupNumber' => $tour->groupNumber, 'tourId' => $tour->tour_id ?? $tour->tourId]) }}" class="btn btn-sm btn-primary">Xem chuyến đi</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">Không có chuyến phù hợp với bộ lọc.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table></div>
                @endif
            </div>
        </div>
        <section class="dashboard-notes"><div><span class="staff-kicker">CHUẨN BỊ CHO HÀNH TRÌNH</span><h2>Trước mỗi chuyến đi</h2><p>Kiểm tra điểm tập trung, giờ khởi hành và danh sách khách trong chi tiết chuyến đi. Liên hệ điều phối nếu thông tin còn thiếu.</p></div><div><h2>Cần hỗ trợ công việc?</h2><p>Trao đổi với Travela khi có thay đổi lịch hoặc cần hỗ trợ trong hành trình.</p><a href="tel:0900000000">0900 000 000 ↗</a></div></section>
        <footer class="dashboard-footer">© {{ date('Y') }} Travela · Không gian hướng dẫn viên</footer>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.12.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
</body>
</html>
