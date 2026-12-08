@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/tour-transport-stitch.css?v=20261115-images') }}">
<div class="container body"><div class="main_container">
@include('admin.blocks.thanh-ben')
<div class="right_col transport-page" role="main">
<header class="transport-heading"><div><small>QUẢN TRỊ / QUẢN LÝ TOUR / PHƯƠNG TIỆN</small><h1>Phương tiện tour</h1><p>Quản lý lựa chọn nâng cấp và phụ thu cho tour.</p></div><a href="{{ route('admin.tours') }}">← Danh sách tour</a></header>
<div class="transport-tour"><div><small>TOUR #{{ $tour->tourId }}</small><h2>{{ $tour->title }}</h2><p>{{ $tour->destination }} · @if($options->isEmpty())Chưa có lựa chọn nâng cấp @else{{ $options->where('active', 1)->count() }}/{{ $options->count() }} lựa chọn đang mở @endif</p><div class="clearfix"></div></div></div>

@if(session('success'))<p class="alert alert-success">{{ session('success') }}</p>@endif
@if($errors->any())<p class="alert alert-danger">{{ $errors->first() }}</p>@endif
<div class="transport-layout"><section aria-label="Lựa chọn phương tiện">
<div class="transport-standard"><i class="fa fa-check-circle" aria-hidden="true"></i> <strong>Phương tiện tiêu chuẩn</strong> — Đã bao gồm trong giá tour, không phụ thu.</div>
<h3>Lựa chọn nâng cấp</h3>
@forelse($options as $option)
<form class="transport-card" method="post" enctype="multipart/form-data" action="{{ route('admin.transport.update', [$tour->tourId, $option->id]) }}">
@csrf
<div class="transport-card-heading"><span class="transport-caption">PHƯƠNG TIỆN</span><h3>{{ $option->name }}</h3><span class="transport-state {{ $option->active ? 'is-active' : '' }}">{{ $option->active ? 'Đang mở' : 'Đã tắt' }}</span></div>
<p class="transport-saved">Thông tin hiện tại: <span>Giá đang lưu: <strong>{{ number_format($option->surcharge, 0, ',', '.') }} đ</strong> / {{ $option->chargeUnit === 'person' ? 'khách' : 'đơn' }}</span></p>
<div class="transport-fields"><div class="form-group"><label for="fee-{{ $option->id }}">Phụ thu (đ)</label><input id="fee-{{ $option->id }}" class="form-control" type="number" name="surcharge" step="1" min="0" max="100000000" required value="{{ $option->surcharge }}"></div>
<div class="form-group"><label for="unit-{{ $option->id }}">Cách tính</label><select id="unit-{{ $option->id }}" class="form-control" name="chargeUnit"><option value="person" @selected($option->chargeUnit === 'person')>Mỗi khách</option><option value="booking" @selected($option->chargeUnit === 'booking')>Cả đơn</option></select></div>
<div class="form-group"><label for="active-{{ $option->id }}">Trạng thái</label><select id="active-{{ $option->id }}" class="form-control" name="active"><option value="1" @selected($option->active)>Đang mở</option><option value="0" @selected(!$option->active)>Đã tắt</option></select></div>
</div>
@include('admin.partials.transport-image', ['imageKey' => $option->id, 'imagePath' => $option->imagePath ?? null])
<div class="transport-card-actions"><button class="btn btn-primary" type="submit">Lưu thay đổi</button></div>
</form>
@empty
<div class="transport-empty">Chưa có lựa chọn nâng cấp. Khách sử dụng phương tiện tiêu chuẩn đã gồm trong giá tour.</div>
@endforelse
</section><aside><section class="transport-create"><h3><span aria-hidden="true">＋</span> Thêm phương tiện mới</h3><p>Lựa chọn mới được mở ngay sau khi thêm.</p>
<form method="post" enctype="multipart/form-data" action="{{ route('admin.transport.store', $tour->tourId) }}">@csrf
<div class="form-group"><label for="transport-name">Tên phương tiện <span class="transport-required" aria-hidden="true">*</span></label><input id="transport-name" class="form-control" name="name" maxlength="100" required value="{{ old('name') }}" placeholder="Ví dụ: Xe limousine" aria-describedby="transport-name-help"><small id="transport-name-help" class="transport-help">Tối đa 100 ký tự.</small></div>
<div class="form-group"><label for="transport-fee">Phụ thu (VND) <span class="transport-required" aria-hidden="true">*</span></label><input id="transport-fee" class="form-control" type="number" name="surcharge" step="1" min="0" max="100000000" required value="{{ old('surcharge') }}" placeholder="Ví dụ: 200000" aria-describedby="transport-fee-help"><small id="transport-fee-help" class="transport-help">Nhập số nguyên từ 0–100.000.000, không dấu chấm/phẩy.</small></div>
<div class="form-group"><label for="transport-unit">Cách tính</label><select id="transport-unit" class="form-control" name="chargeUnit"><option value="person" @selected(old('chargeUnit') !== 'booking')>Mỗi khách (người lớn và trẻ em)</option><option value="booking" @selected(old('chargeUnit') === 'booking')>Cả đơn đặt tour</option></select></div>
@include('admin.partials.transport-image', ['imageKey' => 'new', 'imagePath' => null])
<button type="submit" class="btn btn-success">Thêm phương tiện</button>
</form></section>
<section class="transport-note"><h3><i class="fa fa-lightbulb-o" aria-hidden="true"></i> Lưu ý áp dụng nghiệp vụ</h3><ul>
<li>Phụ thu theo khách áp dụng cho cả người lớn và trẻ em.</li><li>Phụ thu theo đơn chỉ cộng một lần cho toàn bộ đơn đặt tour.</li><li>Mã giảm giá không giảm phần phụ thu phương tiện.</li><li>Khách chọn cùng loại phương tiện được xếp cùng loại đoàn.</li><li>Chỉ mở phương tiện phù hợp quy mô tối thiểu/tối đa của tour.</li><li>Cập nhật giá không thay đổi giá trong các đơn đã đặt.</li>
</ul></section></aside></div></div></div></div>
@include('admin.blocks.chan-trang')
<script src="{{ asset('admin/assets/js/tour-transport-stitch.js?v=20261115-images') }}"></script>
