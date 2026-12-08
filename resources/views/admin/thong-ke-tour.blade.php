@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/tour-statistics-detail.css?v=20261115-readable') }}">
<div class="container body"><div class="main_container">
@include('admin.blocks.thanh-ben')
<main class="right_col statistics-detail-page" role="main">
@include('admin.partials.tour-statistics-detail')
</main></div></div>
@include('admin.blocks.chan-trang')
