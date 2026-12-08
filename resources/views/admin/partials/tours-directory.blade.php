<header class="tours-directory-heading"><div><small>QUẢN TRỊ / QUẢN LÝ TOUR</small><h1>Quản lý tour</h1><p>Quản lý thông tin, lịch trình và tình trạng mở đặt tour.</p></div><div class="tours-directory-actions"><a class="btn btn-default" href="{{ url('/') }}" target="_blank" rel="noopener">Xem website ↗</a><a class="btn btn-primary" href="{{ route('admin.page-add-tours') }}">+ Thêm tour</a></div></header>
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
@if(session('tour_status_success'))<div class="alert alert-success" role="status">{{ session('tour_status_success') }}</div>@endif
<form method="get" action="{{ route('admin.tours') }}" class="tours-directory-filter">
<label class="tours-search">Tìm kiếm<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nhập mã hoặc tên tour" maxlength="100"></label>
<label>Khu vực<select name="domain"><option value="">Tất cả khu vực</option>@foreach(['b'=>'Miền Bắc','t'=>'Miền Trung','n'=>'Miền Nam'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['domain'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
<label>Tình trạng mở đặt<select name="availability"><option value="">Tất cả tình trạng</option><option value="1" @selected(($filters['availability'] ?? '') === '1')>Đang mở đặt</option><option value="0" @selected(($filters['availability'] ?? '') === '0')>Ngừng mở đặt</option></select></label>
<label>Từ ngày khởi hành<input name="from" value="{{ $filters['from'] ?? '' }}" placeholder="dd/mm/yyyy" maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}"></label>
<label>Đến ngày khởi hành<input name="to" value="{{ $filters['to'] ?? '' }}" placeholder="dd/mm/yyyy" maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}"></label>
<button class="btn btn-primary">Lọc kết quả</button>
<div class="tours-filter-footer"><span>Khoảng ngày lọc theo ngày khởi hành của tour.</span><a href="{{ route('admin.tours') }}">↻ Xóa bộ lọc</a></div>
</form>
<section class="tours-directory-list" aria-label="Danh sách tour"><div class="tours-table-scroll"><table><thead><tr><th>Tour du lịch</th><th>Khu vực / điểm đến</th><th>Lịch khởi hành</th><th class="tours-price">Giá tour</th><th>Tình trạng mở đặt</th><th>Thao tác</th></tr></thead><tbody>
@forelse($tours as $tour)
<tr><td><div class="tours-tour-cell"><span class="tours-thumbnail" aria-hidden="true"><i class="fa fa-picture-o"></i>@if($images->get($tour->tourId))<img src="{{ asset('admin/assets/images/gallery-tours/'.basename($images->get($tour->tourId))) }}" alt="" loading="lazy" onerror="this.hidden=true">@endif</span><div><strong>{{ $tour->title }}</strong><small>#{{ $tour->tourId }}</small></div></div></td>
<td>{{ ['b'=>'Miền Bắc','t'=>'Miền Trung','n'=>'Miền Nam'][$tour->domain] ?? 'Chưa phân vùng' }}<small>{{ $tour->destination ?: 'Chưa cập nhật điểm đến' }}</small></td>
<td>{{ $tour->startDate ? \Carbon\Carbon::parse($tour->startDate)->format('d/m/Y') : 'Chưa có ngày đi' }}<small>Đến {{ $tour->endDate ? \Carbon\Carbon::parse($tour->endDate)->format('d/m/Y') : 'chưa cập nhật' }}</small></td>
<td class="tours-price"><strong>{{ number_format($tour->priceAdult,0,',','.') }} đ</strong><small>Trẻ em: {{ number_format($tour->priceChild,0,',','.') }} đ</small></td>
<td><span class="tours-availability {{ $tour->availability ? 'is-open' : '' }}">● {{ $tour->availability ? 'Đang mở đặt' : 'Ngừng mở đặt' }}</span></td>
<td><div class="tours-row-actions"><button type="button" class="edit-tour tours-edit" data-toggle="modal" data-target="#edit-tour-modal" data-tourId="{{ $tour->tourId }}" data-urledit="{{ route('admin.tour-edit') }}">Chỉnh sửa</button><a href="{{ route('tour-detail',['id'=>$tour->tourId]) }}" target="_blank" rel="noopener">Xem website ↗</a></div><details class="tours-more"><summary>Nghiệp vụ khác</summary><a href="{{ route('admin.transport.index',$tour->tourId) }}">Phương tiện →</a><a href="{{ route('admin.incidents',['tour_id'=>$tour->tourId]) }}">Báo cáo sự cố →</a>
@if(($bookingCounts[$tour->tourId] ?? 0) == 0 && empty($tour->privateRequestId))
<a href="{{ route('admin.delete-tour') }}" data-tourId="{{ $tour->tourId }}" class="delete-tour" style="color:#b42318">Xóa tour</a>
@else
<small style="display:block;max-width:220px">{{ !empty($tour->privateRequestId) ? 'Tour riêng: quản lý trong hồ sơ yêu cầu riêng.' : 'Đã có đơn đặt nên không thể xóa. Ngừng mở đặt sẽ giữ nguyên lịch sử.' }}</small>
@endif
@if($tour->availability && empty($tour->privateRequestId))
<form method="post" action="{{ route('admin.tours.close-booking', ['tourId'=>$tour->tourId]) }}" onsubmit="return confirm('Ngừng nhận đơn mới cho tour này? Các đơn đã đặt và lịch sử tour vẫn được giữ nguyên.');" style="margin-top:10px">
@csrf
<button type="submit" class="btn btn-warning btn-sm">Ngừng mở đặt</button>
</form>
@endif
</details></td></tr>
@empty<tr><td colspan="6"><div class="tours-empty"><i class="fa fa-search" aria-hidden="true"></i><h2>{{ $hasTours ? 'Không tìm thấy tour phù hợp' : 'Chưa có tour trong danh sách' }}</h2><p>{{ $hasTours ? 'Hãy thử từ khóa khác hoặc xóa bộ lọc.' : 'Thêm tour mới để bắt đầu quản lý.' }}</p><a class="btn btn-default" href="{{ $hasTours ? route('admin.tours') : route('admin.page-add-tours') }}">{{ $hasTours ? 'Xóa bộ lọc' : 'Thêm tour' }}</a></div></td></tr>@endforelse
</tbody></table></div>
<footer class="tours-pagination"><span>Đang hiển thị {{ $tours->firstItem() ?? 0 }}–{{ $tours->lastItem() ?? 0 }} trong tổng số {{ $tours->total() }} tour</span><nav aria-label="Phân trang tour">@if($tours->previousPageUrl())<a href="{{ $tours->previousPageUrl() }}">‹ Trước</a>@endif<span aria-current="page">Trang {{ $tours->currentPage() }} / {{ $tours->lastPage() }}</span>@if($tours->nextPageUrl())<a href="{{ $tours->nextPageUrl() }}">Sau ›</a>@endif</nav></footer>
</section>
<aside class="tours-business-note"><strong>LƯU Ý NGHIỆP VỤ</strong><p>“Đang mở đặt / Ngừng mở đặt” phản ánh thiết lập nhận đặt của tour, không phải trạng thái thực hiện chuyến đi. Các đoàn, khách đăng ký và hướng dẫn viên được quản lý tại <a href="{{ route('admin.departures') }}">Lịch khởi hành</a>. Tour riêng được quản lý trong hồ sơ yêu cầu riêng.</p></aside>
