@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/tour-create-stitch.css?v=20261208-cover') }}">
<div class="container body"><div class="main_container">
@include('admin.blocks.thanh-ben')
<main class="right_col tour-create-page" role="main">
<header class="tour-create-heading"><div><small>QUẢN TRỊ / QUẢN LÝ TOUR / THÊM TOUR</small><h1>Thêm tour mới</h1><p>Nhập thông tin, hình ảnh và lịch trình cho tour mới.</p></div><a href="{{ route('admin.tours') }}">← Về danh sách tour</a></header>
@if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<div class="add-tours"><div id="wizard" class="form_wizard wizard_horizontal">
<ul class="wizard_steps">
<li><a href="#step-1"><span class="step_no">1</span><span class="step_descr">1. Thông tin tour <span class="tour-step-status" data-state="pending">Chưa lưu</span><small>Thông tin, quy mô và giá</small></span></a></li>
<li><a href="#step-2"><span class="step_no">2</span><span class="step_descr">2. Hình ảnh <span class="tour-step-status" data-state="pending">Đã tải 0/5 ảnh</span><small>Cần đủ 5 ảnh tải thành công</small></span></a></li>
<li><a href="#step-3"><span class="step_no">3</span><span class="step_descr">3. Lịch trình <span class="tour-step-status" data-state="pending">Chưa hoàn tất</span><small>Đã hoàn thành 0/0 ngày</small></span></a></li>
</ul>
<div id="step-1">
<div class="tour-create-layout"><form class="form-info-tour" action="{{ route('admin.add-tours') }}" method="POST" id="form-step1">@csrf
<input type="hidden" name="creation_key" value="{{ (string) Illuminate\Support\Str::uuid() }}">
<input type="hidden" name="tourId" value="">
<div id="tour-info-error" role="alert" hidden></div>
<section class="tour-create-card"><h2><i class="fa fa-file-text-o" aria-hidden="true"></i> A. Thông tin cơ bản</h2>
<label>Tên tour <span>*</span><input class="form-control" name="name" placeholder="Nhập tên tour" required></label>
<div class="tour-create-grid"><label>Điểm đến <span>*</span><input class="form-control" name="destination" placeholder="Tỉnh / thành phố, điểm đến" required></label>
<label>Khu vực <span>*</span><select class="form-control" name="domain" id="domain" required><option value="">Chọn khu vực</option><option value="b">Miền Bắc</option><option value="t">Miền Trung</option><option value="n">Miền Nam</option></select></label></div>
<div class="tour-create-inset"><label for="tour-pickup-point">Điểm đón / tập trung đoàn *</label><input id="tour-pickup-point" class="form-control" name="pickup_point" maxlength="255" placeholder="Tên địa điểm và địa chỉ cụ thể" required><small>Áp dụng chung cho mọi đoàn và phương tiện của tour.</small></div>
<label for="description">Mô tả tour *</label><textarea name="description" id="description" rows="10" required></textarea>
</section>
<section class="tour-create-card"><h2><i class="fa fa-users" aria-hidden="true"></i> B. Quy mô đoàn</h2><div class="tour-create-grid">
<label>Số khách tối thiểu khởi hành *<input class="form-control" type="number" name="minGuests" min="1" max="200" value="5" required></label>
<label>Số khách tối đa mỗi đoàn *<input class="form-control" type="number" name="number" min="1" max="200" required></label></div><p class="tour-create-note">Số khách tối thiểu không được lớn hơn số khách tối đa. Đoàn cần đạt số khách đã xác nhận để đủ điều kiện khởi hành.</p></section>
<section class="tour-create-card"><h2><i class="fa fa-money" aria-hidden="true"></i> C. Giá tour <small>Đơn vị VND</small></h2><div class="tour-create-grid">
<label>Giá người lớn *<input class="form-control" type="number" name="price_adult" min="1" step="1" placeholder="3590000" required><output data-price-preview="price_adult">Chưa nhập giá</output></label>
<label>Giá trẻ em *<input class="form-control" type="number" name="price_child" min="0" step="1" placeholder="2490000" required><output data-price-preview="price_child">Chưa nhập giá</output></label></div><small>Nhập số đồng, không dấu chấm hoặc dấu phẩy. Giá trẻ em được nhập riêng.</small></section>
<section class="tour-create-card"><h2><i class="fa fa-clock-o" aria-hidden="true"></i> D. Thời gian hành trình</h2><div class="tour-create-grid">
<label>Ngày khởi hành *<input type="text" class="form-control datetimepicker" id="start_date" name="start_date" autocomplete="off" placeholder="dd/mm/yyyy" required></label>
<label>Ngày kết thúc *<input type="text" class="form-control datetimepicker" id="end_date" name="end_date" autocomplete="off" placeholder="dd/mm/yyyy" required></label></div><p class="tour-create-help">Ngày kết thúc phải bằng hoặc sau ngày khởi hành. Lịch trình được tính gồm cả ngày đi và ngày về.</p></section>
</form>
<aside class="tour-create-sidebar"><section class="tour-create-card"><h2>Tóm tắt tour mới</h2><dl><dt>Tên tour</dt><dd data-tour-preview="name">Chưa nhập</dd><dt>Điểm đến</dt><dd data-tour-preview="destination">Chưa nhập</dd><dt>Khởi hành</dt><dd data-tour-preview="start_date">Chưa nhập</dd><dt>Kết thúc</dt><dd data-tour-preview="end_date">Chưa nhập</dd></dl></section>
<section class="tour-create-note"><strong>LƯU Ý NGHIỆP VỤ</strong><p>Thông tin tour được lưu khi chuyển bước. Tải ảnh chưa đồng nghĩa đã hoàn tất. Theo luồng hiện tại, hoàn tất lịch trình sẽ mở nhận đặt tour; hãy kiểm tra kỹ trước khi lưu.</p></section>
<section class="tour-create-checklist" aria-labelledby="tour-checklist-title">
<h2 id="tour-checklist-title">Tiêu chí bước 1</h2>
<p id="tour-checklist-progress" role="status" aria-live="polite">Đã đạt 0/6 tiêu chí</p>
<ul>
@foreach(['basic' => 'Tên tour, điểm đến và khu vực đầy đủ', 'pickup' => 'Điểm đón / tập trung đã nhập', 'description' => 'Mô tả tour có nội dung', 'guests' => 'Quy mô đoàn hợp lệ', 'prices' => 'Giá người lớn và trẻ em hợp lệ', 'dates' => 'Khoảng ngày khởi hành hợp lệ'] as $criterion => $label)
<li data-tour-criterion="{{ $criterion }}"><span class="tour-criterion-icon" aria-hidden="true">○</span><span>{{ $label }}</span><span class="sr-only" data-criterion-status>Chưa đạt</span></li>
@endforeach
</ul>
</section></aside></div>
</div>
<div id="step-2">
<div class="tour-image-summary"><strong data-tour-preview="name">Chưa nhập</strong><span data-tour-preview="destination"></span><span data-price-preview="price_adult" data-price-label="Giá người lớn"></span><span><span data-tour-preview="start_date"></span> – <span data-tour-preview="end_date"></span></span><button type="button" id="tour-images-edit-info">← Sửa thông tin</button></div>
<section class="tour-create-card tour-images-card"><div class="tour-images-heading"><div><h2>Hình ảnh tour <small>BẮT BUỘC</small></h2><p>Chọn đủ 5 ảnh giới thiệu điểm đến và trải nghiệm trong tour.</p></div><p id="tour-image-progress" role="status" aria-live="polite">Đã tải thành công 0/5 ảnh</p></div>
<form action="{{ route('admin.add-images-tours') }}" data-remove-url="{{ route('admin.remove-creation-image') }}" class="dropzone" id="myDropzone" enctype="multipart/form-data">@csrf<div class="dz-default dz-message"><i class="fa fa-cloud-upload" aria-hidden="true"></i><button type="button" id="tour-image-choose">Kéo thả ảnh vào đây hoặc bấm để chọn tệp</button><small>JPG, PNG, WebP · Tối đa 10 MB/ảnh · Chọn đủ 5 ảnh</small></div></form>
<div id="tour-image-feedback" role="alert"></div><div id="tour-image-previews" class="tour-image-previews"></div>
<div class="tour-images-requirement"><strong>Yêu cầu kiểm duyệt bộ ảnh</strong><p>Cần đủ 5 ảnh tải thành công để tiếp tục. Ảnh lỗi có thể thử lại hoặc xóa để chọn ảnh khác.</p></div>
</section><p class="tour-create-note">Ảnh xem trước chưa đồng nghĩa đã lưu thành công. Không rời trang khi ảnh đang tải. Hoàn tất tải ảnh chưa hoàn tất tạo tour.</p></div>
<div id="step-3"><form action="{{ route('admin.add-timeline') }}" id="timeline-form" method="POST">@csrf<input type="hidden" name="tourId" class="hiddenTourId" value="{{ session('pending_tour_id') }}">
<div class="tour-itinerary-layout"><section class="tour-itinerary-main">
<h2 class="tour-create-section-title">Lịch trình từng ngày</h2><p class="tour-create-help">Nhập tiêu đề và nội dung cho từng ngày. Số ngày được tính theo ngày khởi hành và kết thúc đã lưu.</p>
<div class="tour-itinerary-progress"><div class="tour-itinerary-progress-copy"><strong>Tiến độ nhập lịch trình</strong><div id="tour-itinerary-count" role="status" aria-live="polite">Đã nhập 0/0 ngày</div><div id="tour-itinerary-missing"></div></div><div class="tour-itinerary-progress-meter"><progress id="tour-itinerary-progress" max="1" value="0" aria-label="Tiến độ nhập lịch trình"></progress><span id="tour-itinerary-percent">0%</span></div></div>
<p id="tour-itinerary-date-notice" class="tour-create-help" hidden></p>
<div id="tour-itinerary-errors" role="alert" tabindex="-1" hidden></div>
<div id="tour-itinerary-days"></div>
<p class="tour-create-note"><strong>LƯU Ý TRƯỚC KHI HOÀN TẤT</strong><br>Bấm “Hoàn tất tạo tour” sẽ lưu lịch trình và mở nhận đặt tour. Hãy kiểm tra đầy đủ thông tin, hình ảnh và nội dung từng ngày trước khi xác nhận.</p>
</section>
<aside class="tour-itinerary-summary tour-create-card"><h2>Tóm tắt tour mới <span class="tour-itinerary-step-badge">BƯỚC 3/3</span></h2><h3 data-tour-preview="name">Chưa nhập</h3><p data-tour-preview="destination"></p>
<dl class="tour-itinerary-facts"><div><dt>Thời lượng</dt><dd id="tour-itinerary-duration">Chưa xác định</dd></div><div><dt>Quy mô đoàn</dt><dd id="tour-itinerary-guests">Chưa nhập</dd></div><div class="tour-itinerary-date-range"><dt>Thời gian</dt><dd><span data-tour-preview="start_date"></span> – <span data-tour-preview="end_date"></span></dd></div></dl>
<section class="tour-itinerary-prices"><h4>GIÁ TOUR</h4><dl><div><dt>Người lớn</dt><dd id="tour-itinerary-adult-price">Chưa nhập</dd></div><div><dt>Trẻ em</dt><dd id="tour-itinerary-child-price">Chưa nhập</dd></div></dl></section>
<h4>Hình ảnh đã tải</h4><div id="tour-itinerary-images"></div><p id="tour-itinerary-image-count"></p><p class="tour-create-note">Đang tạo mới · Chưa hoàn tất.<br>Tour sẽ mở nhận đặt sau khi hoàn tất thành công.</p>
</aside></div>
</form></div>
</div></div>
</main></div></div>
@include('admin.blocks.chan-trang')
<script src="{{ asset('admin/assets/js/tour-create-images.js?v=20261208-cover') }}"></script>
<script src="{{ asset('admin/assets/js/tour-create-stitch.js?v=20261208-cover') }}"></script>
<script src="{{ asset('admin/assets/js/tour-create-itinerary.js?v=20261208-cover') }}"></script>
