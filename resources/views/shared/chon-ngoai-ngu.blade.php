@php($selectedLanguages = \App\Services\DanhMucNgonNgu::split($languageValue ?? ''))
@php($languageOptions = array_values(array_unique(array_merge(\App\Services\DanhMucNgonNgu::languages(),$selectedLanguages))))
<input type="hidden" name="language_selection" value="1">
<div class="language-options" style="display:flex;flex-wrap:wrap;gap:10px 18px;padding:12px;border:1px solid #e5def5;border-radius:10px">
@foreach($languageOptions as $language)<label style="display:flex;gap:6px;align-items:center;font-weight:400"><input type="checkbox" name="language_choices[]" value="{{ $language }}" @checked(in_array($language,$selectedLanguages,true))> {{ $language }}@if(!in_array($language,\App\Services\DanhMucNgonNgu::languages(),true)) (dữ liệu cũ — cần xác minh)@endif</label>@endforeach
</div><small>{{ $languageHelp ?? 'Chọn các ngôn ngữ có thể sử dụng khi dẫn đoàn. Ghi mức độ thành thạo hoặc chứng chỉ trong phần bằng cấp, kinh nghiệm. Dữ liệu cũ chưa nhận diện được giữ nguyên đến khi bạn sửa.' }}</small>
