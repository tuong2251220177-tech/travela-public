@php($backUrl = route('admin.dashboard', request()->except(['page', 'all'])))
<header class="statistics-detail-heading"><div><small>QUẢN TRỊ / TỔNG QUAN / CHI TIẾT THỐNG KÊ TOUR</small><h1>Chi tiết thống kê tour</h1><p>Danh sách tour thuộc phạm vi thống kê đã chọn.</p></div><a href="{{ $backUrl }}">← Tổng quan thống kê</a></header>
<section class="statistics-scope" aria-label="Phạm vi thống kê">
<div><i class="fa fa-calendar" aria-hidden="true"></i><h2>{{ $all ? 'Tất cả tour' : 'Tour trong thời gian đã chọn' }}</h2><span class="statistics-period">{{ $all ? 'Mọi thời gian' : $tourPeriod['from']->format('d/m/Y').' – '.$tourPeriod['to']->format('d/m/Y') }}</span><strong>Tổng cộng {{ number_format($tours->total(), 0, ',', '.') }} tour</strong></div>
<p><i class="fa fa-info-circle" aria-hidden="true"></i> Tính theo ngày khởi hành. Mỗi tour tính một lần, bao gồm mọi trạng thái và tour riêng còn lưu trong hệ thống.</p>
</section>
<section class="statistics-table-card" aria-labelledby="statistics-list-heading">
<header><h2 id="statistics-list-heading"><i class="fa fa-list-alt" aria-hidden="true"></i> Lịch trình & trạng thái chi tiết</h2><small>SẮP XẾP THEO NGÀY KHỞI HÀNH</small></header>
@if($tours->isEmpty())
<div class="statistics-empty"><i class="fa fa-calendar-o" aria-hidden="true"></i><h2>{{ $all ? 'Chưa có tour trong hệ thống' : 'Không có tour trong khoảng thời gian này' }}</h2><p>Quay lại Tổng quan thống kê để xem hoặc chọn khoảng thời gian khác.</p><a href="{{ $backUrl }}">← Tổng quan thống kê</a></div>
@else
<div class="table-responsive"><table class="table statistics-detail-table"><thead><tr><th scope="col">Mã tour</th><th scope="col">Tên tour</th><th scope="col">Điểm đến</th><th scope="col">Khởi hành</th><th scope="col">Kết thúc</th><th scope="col">Mở đặt tour</th></tr></thead><tbody>
@foreach($tours as $tour)
<tr class="{{ !empty($tour->privateRequestId) ? 'statistics-private' : '' }}"><td>#{{ $tour->tourId }}</td><td><strong>{{ $tour->title }}</strong>@if(!empty($tour->privateRequestId))<span class="statistics-private-label">Tour riêng</span>@endif</td><td>{{ $tour->destination }}</td><td>{{ $tour->startDate ? \Carbon\Carbon::parse($tour->startDate)->format('d/m/Y') : 'Chưa có ngày' }}</td><td>{{ $tour->endDate ? \Carbon\Carbon::parse($tour->endDate)->format('d/m/Y') : 'Chưa có ngày' }}</td><td><span class="statistics-availability {{ $tour->availability ? 'is-open' : '' }}">{{ $tour->availability ? '● Đang mở đặt' : '● Ngừng mở đặt' }}</span></td></tr>
@endforeach
</tbody></table></div>
<p class="statistics-disclaimer"><i class="fa fa-info-circle" aria-hidden="true"></i> Trạng thái mở đặt thể hiện thiết lập nhận đặt của tour, không phải trạng thái thực hiện chuyến đi.</p>
<footer class="statistics-pagination"><span>Hiển thị {{ $tours->firstItem() }}–{{ $tours->lastItem() }} trong tổng số {{ $tours->total() }} tour</span><nav aria-label="Phân trang thống kê tour">
@if($tours->previousPageUrl())<a href="{{ $tours->previousPageUrl() }}" rel="prev">← Trang trước</a>@else<span aria-disabled="true">← Trang trước</span>@endif
<span class="statistics-current">Trang {{ $tours->currentPage() }} / {{ $tours->lastPage() }}</span>
@if($tours->nextPageUrl())<a href="{{ $tours->nextPageUrl() }}" rel="next">Trang sau →</a>@else<span aria-disabled="true">Trang sau →</span>@endif
</nav></footer>
@endif
</section>
