@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/notifications-stitch.css?v=20261115') }}">
<div class="container body"><div class="main_container">
@include('admin.blocks.thanh-ben')
<main class="right_col notifications-page" role="main">
<header class="notifications-heading"><div><small>QUẢN TRỊ / THÔNG BÁO CÔNG VIỆC</small><h1>Thông báo công việc</h1><p>Theo dõi cập nhật mới từ khách hàng liên quan đến đơn đặt tour.</p></div><a class="notifications-link" href="{{ route('admin.dashboard') }}#viec-can-xu-ly">Xem việc cần xử lý ↗</a></header>
<div class="notifications-note"><i class="fa fa-info-circle" aria-hidden="true"></i><p>Trạng thái đã đọc được lưu riêng cho từng quản trị viên. Đọc thông báo không đồng nghĩa đã xử lý công việc.</p></div>
@include('admin.partials.notification-list')
</main></div></div>
@include('admin.blocks.chan-trang')
