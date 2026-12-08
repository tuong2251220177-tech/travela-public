@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/phan-cong-huong-dan-vien.css?v=20261013b') }}">
<div class="container body"><div class="main_container">
@include('admin.blocks.thanh-ben')
<link rel="stylesheet" href="{{ asset('admin/assets/css/guide-directory.css?v=1') }}">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/guide-directory-stitch.css?v=20261110-close') }}">
<div class="right_col guide-assignment-page guide-directory" role="main">
@include('admin.blocks.tieu-de-khu-vuc')
<div class="x_panel"><div class="x_title"><h2>Tài khoản hướng dẫn viên <small>{{ $guides->total() }} kết quả</small></h2><div class="clearfix"></div></div>
<div class="x_content">
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if(session('warning'))<div class="alert alert-warning" role="alert">{{ session('warning') }}</div>@endif
@if(session('guide_account_notice'))<div class="alert {{ session('guide_account_mail_sent') ? 'alert-success' : 'alert-warning' }}" role="status">{{ session('guide_account_notice') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<p><strong>Tổng số hướng dẫn viên: {{ $totalGuides }}</strong> (không phụ thuộc bộ lọc).</p>
<p>Khóa tài khoản để ngừng đăng nhập và phân công mới. Chỉ tài khoản chưa có lịch sử phân công mới được xóa.</p>
<form method="get" class="row" action="{{ route('admin.guides') }}">
<div class="col-md-5 form-group"><label for="guide-query">Tìm tài khoản</label><input id="guide-query" class="form-control" name="q" value="{{ $q }}" maxlength="100" placeholder="Họ tên, tên đăng nhập hoặc email"></div>
<div class="col-md-3 form-group"><label for="guide-status">Trạng thái</label><select id="guide-status" class="form-control" name="status"><option value="">Tất cả</option><option value="active" @selected(request('status') === 'active')>Đang hoạt động</option><option value="locked" @selected(request('status') === 'locked')>Đã khóa</option><option value="inactive" @selected(request('status') === 'inactive')>Ngừng hoạt động</option></select></div>
<div class="col-md-3 form-group"><label for="guide-history">Lịch sử</label><select id="guide-history" class="form-control" name="history"><option value="">Tất cả tài khoản</option><option value="unused" @selected(request('history') === 'unused')>Chưa được phân công</option></select></div>
<div class="col-md-1 form-group"><label>&nbsp;</label><button class="btn btn-primary" type="submit">Tìm</button></div>
</form>
<p class="guide-directory-actions"><a class="btn btn-default" href="{{ route('admin.guide-assignment') }}">Phân công tour</a><a href="{{ route('admin.guides') }}">Xóa bộ lọc</a></p>
@include('admin.partials.them-huong-dan-vien')
<div class="guide-directory-table-wrap">
<table class="table guide-directory-table">
    <thead><tr><th>Hướng dẫn viên</th><th>Liên hệ</th><th>Chuyên môn & ngôn ngữ</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
    <tbody>
    @forelse($guides as $guide)
        <tr>
            <td data-label="Hướng dẫn viên"><div class="guide-table-identity"><span class="guide-person-avatar" aria-hidden="true">{{ mb_substr($guide->full_name ?: $guide->username,0,1) }}</span><div><strong>{{ $guide->full_name ?: $guide->username }}</strong><small>{{ $guide->username }}</small></div></div></td>
            <td data-label="Liên hệ">{{ $guide->email ?: 'Chưa có email' }}<small>{{ ($guide->phone ?? '') ?: 'Chưa cập nhật SĐT' }}</small></td>
            <td data-label="Chuyên môn & ngôn ngữ"><p>{{ ($guide->specialties ?? '') ?: 'Chưa cập nhật chuyên môn' }}</p><div class="guide-language-tags">@forelse(\App\Services\DanhMucNgonNgu::split($guide->languages ?? '') as $language)<span>{{ $language }}</span>@empty<small>Chưa cập nhật ngôn ngữ</small>@endforelse</div></td>
            <td data-label="Trạng thái"><span class="guide-state {{ $guide->guideEnabled ? 'is-active' : 'is-disabled' }}">{{ ($guide->guideInactive ?? false) ? 'Ngừng hoạt động' : ($guide->guideEnabled ? 'Đang hoạt động' : 'Đã khóa') }}</span></td>
            <td data-label="Thao tác"><button type="button" class="btn btn-primary" data-open-guide="guide-editor-{{ $guide->adminId }}">Xem / sửa hồ sơ</button><a class="guide-assign-link" href="{{ route('admin.guide-assignment', ['guide_id' => $guide->adminId]) }}">Xem {{ $guide->assignmentCount }} phân công ↗</a></td>
        </tr>
    @empty<tr><td colspan="5">Không tìm thấy tài khoản phù hợp. Hãy thử thay đổi bộ lọc.</td></tr>@endforelse
    </tbody>
</table>
</div>
@foreach($guides as $guide)
    @include('admin.partials.ho-so-hdv-drawer')
@endforeach
{{ $guides->links('pagination::bootstrap-4') }}
</div></div></div></div></div>
@include('admin.blocks.chan-trang')
<script src="{{ asset('admin/assets/js/quan-ly-huong-dan-vien.js?v=20261014') }}"></script>
<script src="{{ asset('admin/assets/js/guide-directory-stitch.js?v=20261110') }}"></script>
