<div class="transport-image-field">
    <label for="transport-image-{{ $imageKey }}">{{ $imagePath ? 'Đổi ảnh phương tiện' : 'Thêm ảnh phương tiện' }}</label>
    <img class="transport-image-preview" @if(!$imagePath) hidden @else src="{{ asset('uploads/transport/'.$imagePath) }}" @endif alt="Ảnh phương tiện">
    <input id="transport-image-{{ $imageKey }}" type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="transport-image-help-{{ $imageKey }}">
    <small id="transport-image-help-{{ $imageKey }}">JPG, PNG, WebP · Tối đa 5 MB. Ảnh chỉ thay đổi sau khi lưu.</small>
    @if($imagePath)<label class="transport-image-remove"><input type="checkbox" name="remove_image" value="1"> Xóa ảnh khi lưu</label>@endif
</div>
