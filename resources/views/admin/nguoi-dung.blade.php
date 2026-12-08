@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/guide-directory-stitch.css?v=20261110-close') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/users-stitch.css?v=20261113-refined') }}">
<div class="container body"><div class="main_container">
@include('admin.blocks.thanh-ben')
<main class="right_col users-page" role="main">
<header class="users-heading"><small>QUẢN TRỊ / NGƯỜI DÙNG</small><h1>Quản lý người dùng</h1><p>Tra cứu tài khoản và quản lý quyền truy cập của khách hàng.</p></header>
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
@php($states = ['active'=>'Đang hoạt động','blocked'=>'Đã khóa','deleted'=>'Đã xóa mềm'])
<section class="users-filter-card"><nav class="users-tabs" aria-label="Trạng thái tài khoản">@foreach([''=>'Tất cả'] + $states as $key=>$label)<a href="{{ route('admin.users', array_merge(\Illuminate\Support\Arr::except($filters,['status']),['status'=>$key])) }}" class="{{ ($filters['status'] ?? '') === $key ? 'is-active' : '' }}" @if(($filters['status'] ?? '') === $key) aria-current="page" @endif>{{ $label }} <span>{{ $key === '' ? $counts->sum() : $counts->get($key,0) }}</span></a>@endforeach</nav><form method="get" action="{{ route('admin.users') }}" class="users-filters"><label>Tìm kiếm<input name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="Họ tên, tên đăng nhập, email hoặc SĐT"></label><label>Trạng thái<select name="status"><option value="">Tất cả</option>@foreach($states as $key=>$label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label><div><button class="btn btn-primary">Lọc kết quả</button><a href="{{ route('admin.users') }}">Xóa bộ lọc</a></div></form><small>Số đếm theo tìm kiếm, trước khi lọc trạng thái. Kích hoạt tài khoản được hiển thị riêng.</small></section>
<section class="users-table-card"><div class="table-responsive"><table class="table users-table"><thead><tr><th>Người dùng</th><th>Thông tin liên hệ</th><th>Ngày tạo tài khoản</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($users as $user)
@php($state = $user->status === 'b' ? 'blocked' : ($user->status === 'd' ? 'deleted' : 'active'))
<tr><td data-label="Người dùng"><div class="users-identity"><span class="users-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->fullName ?: $user->userName,0,1)) }}</span><div><b>{{ $user->fullName ?: \Illuminate\Support\Str::limit($user->userName, 24) }}</b><small title="{{ $user->userName }}">{{ \Illuminate\Support\Str::limit($user->userName, 24) }} · #KH-{{ $user->userId }}</small>@if(!$user->fullName)<small>Chưa cập nhật họ tên</small>@endif</div></div></td><td data-label="Liên hệ">{{ $user->email ?: 'Chưa cung cấp email' }}<small>{{ ($user->phoneNumber ?? '') ?: 'Chưa cung cấp SĐT' }}</small></td><td data-label="Ngày tạo">{{ !empty($user->createdDate) ? \Carbon\Carbon::parse($user->createdDate)->format('d/m/Y') : 'Chưa lưu' }}</td><td data-label="Trạng thái"><span class="users-state is-{{ $state }}">{{ $states[$state] }}</span><small>{{ $user->isActive === 'y' ? 'Đã kích hoạt' : 'Chưa kích hoạt' }}</small></td><td data-label="Thao tác"><button type="button" class="btn btn-default" data-open-guide="user-{{ $user->userId }}">Xem chi tiết →</button></td></tr>
@empty<tr><td colspan="5">Không có tài khoản phù hợp. Thử bỏ bộ lọc nếu cần.</td></tr>@endforelse
</tbody></table></div><div class="users-pagination"><span>Đang xem {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} trong tổng số {{ $users->total() }} người dùng</span>{{ $users->links('pagination::bootstrap-4') }}</div></section>
<p class="users-help">Thay đổi quyền truy cập không tự hủy đơn, hoàn tiền hoặc xóa lịch sử giao dịch.</p>
@foreach($users as $user)
<dialog class="guide-editor-drawer users-drawer" id="user-{{ $user->userId }}" aria-labelledby="user-title-{{ $user->userId }}"><header class="guide-drawer-heading"><div><span>HỒ SƠ #KH-{{ $user->userId }}</span><h2 id="user-title-{{ $user->userId }}">Chi tiết người dùng</h2></div><button type="button" data-close-guide aria-label="Đóng hồ sơ">×</button></header><div class="guide-drawer-content">
<section class="users-card"><div class="users-identity"><span class="users-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->fullName ?: $user->userName,0,1)) }}</span><div><h3>{{ $user->fullName ?: $user->userName }}</h3>@if(!$user->fullName)<small>Chưa cập nhật họ tên</small>@endif<p>{{ $user->userName }} · Tài khoản khách hàng</p></div></div></section>
<section class="users-card"><h3>Thông tin hồ sơ</h3><dl><div><dt>Email</dt><dd>{{ $user->email ?: 'Chưa cung cấp' }}</dd></div><div><dt>Số điện thoại</dt><dd>{{ ($user->phoneNumber ?? '') ?: 'Chưa cung cấp' }}</dd></div><div><dt>Địa chỉ</dt><dd>{{ ($user->address ?? '') ?: 'Chưa cung cấp' }}</dd></div><div><dt>Ngày tạo tài khoản</dt><dd>{{ !empty($user->createdDate) ? \Carbon\Carbon::parse($user->createdDate)->format('d/m/Y') : 'Chưa lưu' }}</dd></div></dl></section>
<section class="users-card"><h3>Quyền truy cập</h3><p>{{ $user->status === 'b' ? 'Đã khóa' : ($user->status === 'd' ? 'Đã xóa mềm' : 'Đang hoạt động') }} · {{ $user->isActive === 'y' ? 'Đã kích hoạt' : 'Chưa kích hoạt' }}</p><p class="users-help">Khóa hoặc xóa mềm sẽ hạn chế truy cập. Các đơn đặt tour và dữ liệu đã lưu không tự bị xóa.</p><div class="users-actions">
@if($user->status === 'd')
@include('admin.partials.user-action', ['actionLabel'=>'Khôi phục tài khoản','actionStatus'=>'','actionRoute'=>'admin.status-user'])
@else
@include('admin.partials.user-action', ['actionLabel'=>$user->status === 'b' ? 'Mở khóa tài khoản' : 'Khóa tài khoản','actionStatus'=>$user->status === 'b' ? '' : 'b','actionRoute'=>'admin.status-user'])
@include('admin.partials.user-action', ['actionLabel'=>'Xóa mềm tài khoản','actionStatus'=>'d','actionRoute'=>'admin.status-user'])
@if($user->isActive !== 'y')
@include('admin.partials.user-action', ['actionLabel'=>'Kích hoạt tài khoản','actionStatus'=>'','actionRoute'=>'admin.active-user'])
@endif
@endif
</div><p class="users-result" role="status" aria-live="polite"></p></section>
</div><footer class="guide-drawer-save"><button type="button" class="btn btn-default" data-close-guide>Đóng</button></footer></dialog>
@endforeach
<dialog id="users-confirm" class="users-confirm" aria-labelledby="users-confirm-title"><h2 id="users-confirm-title">Xác nhận thay đổi tài khoản</h2><p id="users-confirm-person"></p><p>Thao tác này thay đổi quyền truy cập theo quy định của hệ thống. Đơn đặt tour và lịch sử giao dịch không tự bị xóa, hủy hoặc hoàn tiền.</p><div><button type="button" class="btn btn-default" id="users-cancel">Quay lại</button><button type="button" class="btn btn-primary" id="users-submit">Xác nhận</button></div></dialog>
</main></div></div>
@include('admin.blocks.chan-trang')
<script src="{{ asset('admin/assets/js/guide-directory-stitch.js?v=20261110') }}"></script>
<script src="{{ asset('admin/assets/js/users-stitch.js?v=20261113') }}"></script>
