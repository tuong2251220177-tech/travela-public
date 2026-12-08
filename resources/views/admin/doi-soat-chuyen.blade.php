@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/trip-resolution-stitch.css?v=20261115-refined') }}">
<div class="container body"><div class="main_container">
@include('admin.blocks.thanh-ben')
<main class="right_col trip-resolution-page" role="main">
@include('admin.partials.trip-resolution-content')
</main></div></div>
@include('admin.blocks.chan-trang')
