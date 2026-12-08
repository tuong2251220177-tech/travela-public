<dialog class="guide-editor-drawer" id="guide-editor-{{ $guide->adminId }}" aria-labelledby="guide-editor-title-{{ $guide->adminId }}" @if((string) old('_guide_editor_id') === (string) $guide->adminId && $errors->any()) data-reopen @endif>
<header class="guide-drawer-heading"><div><span>HỒ SƠ NGHIỆP VỤ</span><h2 id="guide-editor-title-{{ $guide->adminId }}">Chỉnh sửa hồ sơ HDV</h2></div><button type="button" data-close-guide aria-label="Đóng hồ sơ">×</button></header>
<div class="guide-drawer-content">
@if((string) old('_guide_editor_id') === (string) $guide->adminId && $errors->any())
<div class="alert alert-danger m-3" role="alert"><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
@endif
<article class="guide-person">
<header class="guide-person-header">
<div class="guide-person-identity"><span class="guide-person-avatar" aria-hidden="true">{{ mb_substr($guide->full_name ?: $guide->username,0,1) }}</span><div><h3>{{ $guide->full_name ?: $guide->username }}</h3><span>#{{ $guide->adminId }} · {{ $guide->username }}</span><p>{{ $guide->email ?: 'Chưa có email' }}</p></div></div>
<span class="guide-state {{ $guide->guideEnabled ? 'is-active' : 'is-disabled' }}">{{ ($guide->guideInactive ?? false) ? 'Ngừng hoạt động' : ($guide->guideEnabled ? 'Hoạt động' : 'Đã khóa') }}</span>
</header>
<div class="guide-person-overview"><div><span>Ngày tạo tài khoản</span><strong>{{ $guide->registeredAtLabel }}</strong><small>Giờ Việt Nam</small></div><div><span>Lượt phân công</span><a href="{{ route('admin.guide-assignment', ['guide_id' => $guide->adminId]) }}">{{ $guide->assignmentCount }} chuyến →</a></div><div><span>Ngoại ngữ</span><strong>{{ ($guide->languages ?? '') ?: 'Chưa cập nhật' }}</strong></div></div>
<div class="guide-person-actions">
<form class="d-inline guide-account-action" data-guide="{{ $guide->full_name ?: $guide->username }}" data-open="{{ $guide->openAssignmentCount }}" method="post" action="{{ route('admin.guides.status', $guide->adminId) }}">@csrf<input type="hidden" name="enabled" value="{{ $guide->guideEnabled ? 0 : 1 }}"><button class="btn btn-sm {{ $guide->guideEnabled ? 'btn-warning' : 'btn-success' }}" type="submit">{{ $guide->guideEnabled ? 'Khóa' : 'Mở khóa' }}</button></form>
@if(!$guide->assignmentCount && !$guide->hasGuestHistory)
<form class="d-inline guide-account-action" data-guide="{{ $guide->full_name ?: $guide->username }}" data-open="{{ $guide->openAssignmentCount }}" method="post" action="{{ route('admin.delete-guide', $guide->adminId) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit">Xóa</button></form>
@else<small>Giữ lịch sử tour</small>@endif
</div>
<details class="guide-person-section"><summary>Hồ sơ năng lực <span>Xem chi tiết</span></summary>
<dl class="guide-facts">@foreach(['phone'=>'Điện thoại','address'=>'Địa chỉ','birthDate'=>'Ngày sinh','specialties'=>'Sở trường, chuyên môn','languages'=>'Ngoại ngữ','qualifications'=>'Bằng cấp và kinh nghiệm'] as $field=>$label)<div><dt>{{ $label }}</dt><dd style="white-space:pre-line">{{ ($guide->{$field} ?? '') ?: 'Chưa cập nhật' }}</dd></div>@endforeach</dl></details>
<form class="guide-status-form" method="post" action="{{ route('admin.guides.status', $guide->adminId) }}">@csrf
<label>Trạng thái tài khoản<select name="status" class="form-control"><option value="active" @selected($guide->guideEnabled)>Đang hoạt động</option><option value="locked" @selected(!$guide->guideEnabled && !($guide->guideInactive ?? false))>Bị khóa</option><option value="inactive" @selected($guide->guideInactive ?? false)>Ngừng hoạt động</option></select></label><button class="btn btn-sm btn-default">Lưu trạng thái</button></form>
<details class="guide-person-section guide-edit-section" open><summary>Sửa thông tin <span>Mở biểu mẫu</span></summary>
<form id="guide-edit-form-{{ $guide->adminId }}" method="post" action="{{ route('admin.update-guide', $guide->adminId) }}" enctype="multipart/form-data" class="guide-person-edit">@csrf @method('PUT')<input type="hidden" name="_guide_editor_id" value="{{ $guide->adminId }}">
<div class="form-group"><label for="username-{{ $guide->adminId }}">Tên đăng nhập</label><input id="username-{{ $guide->adminId }}" class="form-control mb-2" name="username" value="{{ (string) old('_guide_editor_id') === (string) $guide->adminId && is_string(old('username')) ? old('username') : $guide->username }}" required></div>
<div class="form-group"><label for="name-{{ $guide->adminId }}">Họ và tên</label><input id="name-{{ $guide->adminId }}" class="form-control mb-2" name="full_name" value="{{ (string) old('_guide_editor_id') === (string) $guide->adminId && is_string(old('full_name')) ? old('full_name') : $guide->full_name }}"></div>
<div class="form-group"><label for="email-{{ $guide->adminId }}">Email</label><input id="email-{{ $guide->adminId }}" class="form-control mb-2" type="email" name="email" value="{{ (string) old('_guide_editor_id') === (string) $guide->adminId && is_string(old('email')) ? old('email') : $guide->email }}"></div>
<div class="form-group"><label for="description-{{ $guide->adminId }}">Mô tả</label><textarea id="description-{{ $guide->adminId }}" class="form-control mb-2" name="description" maxlength="500">{{ (string) old('_guide_editor_id') === (string) $guide->adminId && is_string(old('description')) ? old('description') : $guide->description }}</textarea></div>
<div class="form-group"><label for="avatar-{{ $guide->adminId }}">Ảnh đại diện (tối đa 5 MB)</label><input id="avatar-{{ $guide->adminId }}" class="form-control mb-2" type="file" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp"></div>
@include('admin.partials.ho-so-nang-luc', ['profileGuide' => $guide])
</form></details>
</article>
</div>
<div class="guide-drawer-save"><button type="button" class="btn btn-default" data-close-guide>Đóng</button><button type="submit" form="guide-edit-form-{{ $guide->adminId }}" class="btn btn-primary btn-sm">Lưu thay đổi</button></div>
</dialog>
