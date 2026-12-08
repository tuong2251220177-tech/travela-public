@if(\Illuminate\Support\Facades\Schema::hasColumn('tbl_admin', 'specialties'))
@foreach(['phone'=>'Số điện thoại','address'=>'Địa chỉ','birthDate'=>'Ngày sinh','specialties'=>'Sở trường, chuyên môn','languages'=>'Ngoại ngữ và mức độ thành thạo','qualifications'=>'Bằng cấp, chứng chỉ và kinh nghiệm'] as $field=>$label)
<div class="form-group"><label for="capability-{{ $profileGuide->adminId ?? 'new' }}-{{ $field }}">{{ $label }}</label>
@if($field === 'languages')
@include('shared.chon-ngoai-ngu',['languageValue'=>$profileGuide->languages ?? ''])
@elseif(in_array($field,['specialties','qualifications']))
<textarea id="capability-{{ $profileGuide->adminId ?? 'new' }}-{{ $field }}" class="form-control" name="{{ $field }}" maxlength="1000" rows="2" placeholder="{{ $field === 'languages' ? 'Ví dụ: Anh — thành thạo; Hàn — giao tiếp' : '' }}">{{ $profileGuide->{$field} ?? '' }}</textarea>
@else
<input id="capability-{{ $profileGuide->adminId ?? 'new' }}-{{ $field }}" class="form-control" type="{{ $field === 'birthDate' ? 'date' : 'text' }}" name="{{ $field }}" maxlength="{{ $field === 'phone' ? 20 : 255 }}" value="{{ $profileGuide->{$field} ?? '' }}">
@endif</div>
@endforeach
@else
<p class="text-warning">Cần cập nhật database để nhập hồ sơ năng lực hướng dẫn viên.</p>
@endif
