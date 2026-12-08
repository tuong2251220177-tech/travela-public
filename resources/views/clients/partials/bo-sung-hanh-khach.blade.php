<div style="border:1px solid #e5def5;border-radius:12px;padding:16px;margin-bottom:16px">
<p>Quốc tịch: <strong>{{ ($passenger->nationality ?? '') ?: 'Chưa khai báo' }}</strong> · Ngôn ngữ: <strong>{{ ($passenger->preferredLanguage ?? '') ?: 'Chưa khai báo' }}</strong></p>
<p>Giấy tờ: {{ ['cccd'=>'CCCD','passport'=>'Hộ chiếu'][$passenger->documentType ?? ''] ?? 'Chưa cung cấp' }} {{ $passenger->documentNumber ?? '' }}</p>
@if(empty($passenger->nationality) || empty($passenger->preferredLanguage) || empty($passenger->documentNumber))<p style="color:#986100">Thông tin còn thiếu. {{ $passenger->passengerType === 'child' ? 'Trẻ em chưa có giấy tờ: người đại diện liên hệ nhân viên để xác minh.' : 'Vui lòng bổ sung hoặc liên hệ nhân viên trước ngày khởi hành.' }}</p>@endif
@if(\App\Services\BoSungHanhKhach::editable($tour_booked,$tour_booked->startDate) && \Illuminate\Support\Facades\Schema::hasTable('tbl_passenger_profile_history') && ($canEditPassengers ?? false))
<details><summary style="cursor:pointer;color:#6741d9">Bổ sung / sửa thông tin hành khách</summary>
<form method="post" action="{{ route('booking.passenger.update',['bookingId'=>$bookingId,'number'=>$passenger->passengerNumber]) }}" style="display:grid;gap:12px;margin-top:16px">@csrf
<input type="hidden" name="version" value="{{ \App\Services\BoSungHanhKhach::version($passenger) }}">
<label>Quốc tịch<input class="form-control" data-profile-suggestions name="nationality" list="profile-countries" placeholder="Chọn hoặc nhập quốc tịch" maxlength="100" value="{{ $passenger->nationality ?? '' }}" required></label>
<label>Ngôn ngữ giao tiếp<input class="form-control" data-profile-suggestions name="preferredLanguage" list="profile-languages" placeholder="Ví dụ: Tiếng Việt, Tiếng Hàn" maxlength="100" value="{{ $passenger->preferredLanguage ?? '' }}" required></label>
<small>Gõ để tìm hoặc nhập lựa chọn khác. Ngôn ngữ là tiếng khách muốn sử dụng, không phải tên quốc gia.</small>
<label>Loại giấy tờ<select class="form-control" name="documentType"><option value="">Chưa cung cấp</option><option value="cccd" @selected(($passenger->documentType ?? '')==='cccd')>CCCD Việt Nam</option><option value="passport" @selected(($passenger->documentType ?? '')==='passport')>Hộ chiếu</option></select></label>
<label>Số giấy tờ<input class="form-control" name="documentNumber" maxlength="30" autocomplete="off" value="{{ $passenger->documentNumber ?? '' }}"></label>
<small>Nhập thông tin của đúng hành khách phía trên. Khách nước ngoài sử dụng hộ chiếu. Không thay đổi số lượng khách hay người đại diện đặt đơn tại đây.</small>
<button type="submit" class="btn btn-primary">Lưu thông tin hành khách</button></form></details>
@else<p>Đã khóa tự sửa hoặc chức năng chưa sẵn sàng. Vui lòng liên hệ nhân viên để được hỗ trợ.</p>@endif
</div>
