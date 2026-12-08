@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/phan-cong-huong-dan-vien.css?v=20261013b') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-layout.css?v=3') }}">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<div class="container body">
    <div class="main_container">
        @include('admin.blocks.thanh-ben')

        <div class="right_col guide-assignment-page" role="main">
@include('admin.blocks.tieu-de-khu-vuc')
            <div class="page-title">
                <div class="title_left">
                    <h3>Phân công <small>Hướng dẫn viên</small></h3>
                </div>
            </div>

            <div class="clearfix"></div>
            @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
            @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
            <p><a class="btn btn-warning" href="{{ route('admin.trip-resolution') }}">Đối soát phân công trùng / chuyến quá hạn</a></p>
            <div class="guide-overview" aria-label="Tổng quan phân công">
                <div><span class="guide-stat-icon"><i class="fa fa-users" aria-hidden="true"></i></span><div><strong>{{ count($guides) }}</strong><span>Hướng dẫn viên</span></div></div>
                <div><span class="guide-stat-icon"><i class="fa fa-map-o" aria-hidden="true"></i></span><div><strong>{{ count($assignments) }}</strong><span>Lượt phân công</span></div></div>
                <div><span class="guide-stat-icon"><i class="fa fa-compass" aria-hidden="true"></i></span><div><strong>{{ collect($assignments)->where('tour_status', 'in_progress')->count() }}</strong><span>Đang diễn ra</span></div></div>
            </div>

            <div class="row assignment-workspace">
                <div class="assignment-directory-column">@include('admin.partials.doan-phan-cong')</div>
                <div class="col-12 assignment-editor-column">
                    <div class="x_panel">
                        <div class="x_title">
                            <h2>Chi tiết phân công</h2>
                            <div class="clearfix"></div>
                        </div>
                        <div class="x_content">
                            <p class="guide-section-description">Chọn đoàn trước để xem lịch đi, số khách và hướng dẫn viên phù hợp. Ngày khởi hành, điểm tập trung lấy từ thông tin tour.</p>
                            <form action="{{ route('admin.guide-assignment.store') }}" method="POST" class="guide-assign-form" id="assignment-form">
@csrf
<div class="assignment-comparison"><section class="assignment-step"><header><span class="assignment-step-number">1</span><div><h3>Thông tin đoàn khách</h3><p>Chọn đoàn và xem nhu cầu ngôn ngữ trước khi phân công.</p></div></header><div class="assignment-step-body"><div class="form-group">
                                    <label for="assignment-tour">Tour / đoàn</label>
                                    <select class="form-control" name="tour_id" id="assignment-tour" required>
                                        <option value="">-- Chọn tour --</option>
                                        @forelse ($tours as $tour)
                                            <option data-ready="{{ $tour->confirmed_guests >= $tour->minGuests ? 'yes' : 'no' }}" data-title="{{ $tour->title }} · Đoàn {{ $tour->groupNumber }}" data-detail="{{ $tour->registered_guests }}/{{ $tour->maxGuests }} đăng ký · {{ $tour->confirmed_guests }}/{{ $tour->minGuests }} xác nhận" data-needs="{{ json_encode($tour->languageNeeds) }}" data-languages="{{ $tour->languageSummary }}" value="{{ $tour->id }}:{{ $tour->groupNumber }}" @selected(old('tour_id') === $tour->id . ':' . $tour->groupNumber)>
                                                {{ $tour->title }} · Đoàn {{ $tour->groupNumber }} · {{ $tour->registered_guests }}/{{ $tour->maxGuests }} đăng ký · {{ $tour->confirmed_guests }}/{{ $tour->minGuests }} xác nhận {{ $tour->confirmed_guests >= $tour->minGuests ? "(Đủ Min)" : "(Chờ đủ khách)" }}
                                            </option>
                                        @empty
                                            <option value="">Không có tour</option>
                                        @endforelse
                                    </select>
                                </div><div class="form-group">
                                    <label>Lịch khởi hành – kết thúc</label>
                                    <p id="assignment-dates" class="form-control-plaintext"></p><input type="hidden" name="departure_date" id="assignment-date">
                                </div><div class="form-group"><label>Số khách của đoàn</label><p id="assignment-guests" class="form-control-plaintext" aria-live="polite">Chọn đoàn để xem số khách.</p></div><div class="form-group"><div id="language-match" class="alert alert-info" style="white-space:pre-line" aria-live="polite">Chọn đoàn để đối chiếu ngoại ngữ.</div><label>Quốc tịch / ngôn ngữ khách đã xác nhận</label><p id="group-languages" style="white-space:pre-line" aria-live="polite">Chọn đoàn để xem.</p><small>Không suy đoán ngôn ngữ từ quốc tịch. Khách Hàn Quốc có thể yêu cầu tiếng Hàn hoặc ngôn ngữ khác; hãy đối chiếu nhu cầu đã khai báo.</small></div></div></section><section class="assignment-step"><header><span class="assignment-step-number">2</span><div><h3>Hướng dẫn viên phụ trách</h3><p>Đối chiếu chuyên môn, ngoại ngữ và lịch làm việc.</p></div></header><div class="assignment-step-body"><div class="form-group">
                                    <label for="guide-select">Hướng dẫn viên</label>
                                    <input class="form-control mb-2" type="search" id="guide-search" placeholder="Tìm tên, chuyên môn, ngoại ngữ" aria-label="Tìm hướng dẫn viên">
                                    <select class="form-control" name="guide_id" id="guide-select" required disabled>
                                        <option value="">-- Chọn hướng dẫn viên --</option>
                                        @forelse ($guides as $guide)
                                            <option data-title="{{ $guide->full_name ?: $guide->name }} · {{ $guide->name }} (#{{ $guide->guide_id }})" data-language-list="{{ json_encode(array_values(array_intersect(\App\Services\DanhMucNgonNgu::split($guide->languages ?? ''),\App\Services\DanhMucNgonNgu::languages()))) }}" data-skills="{{ $guide->specialties ?? 'Chưa cập nhật' }}" data-languages="{{ $guide->languages ?? 'Chưa cập nhật' }}" data-qualifications="{{ $guide->qualifications ?? 'Chưa cập nhật' }}" value="{{ $guide->guide_id }}" @selected((string) old('guide_id', request('guide_id')) === (string) $guide->guide_id) data-search="{{ $guide->full_name ?? '' }} {{ $guide->name }} {{ $guide->email }} {{ $guide->specialties ?? '' }} {{ $guide->languages ?? '' }}">
                                                {{ $guide->full_name ?: $guide->name }} · {{ $guide->name }} (#{{ $guide->guide_id }}) · {{ $guide->specialties ?? 'Chưa có chuyên môn' }} · {{ $guide->languages ?? 'Chưa có ngoại ngữ' }}
                                            </option>
                                        @empty
                                            <option value="">Không có hướng dẫn viên</option>
                                        @endforelse
                                    </select>
                                    <small id="guide-search-status" role="status"></small>
                                    <p id="assignment-guide-status" role="status" class="guide-selection-status">Chọn tour / đoàn trước.</p>
                                    <a href="{{ route('admin.guides') }}">Quản lý tài khoản hướng dẫn viên ↗</a>
                                </div><div class="form-group"><label>Năng lực HDV đang chọn</label><p id="guide-capabilities" style="white-space:pre-line" aria-live="polite">Chọn hướng dẫn viên để xem.</p><small>Admin lựa chọn theo chuyên môn, ngoại ngữ và lịch rảnh. Thông tin chưa khai báo cần xác minh trước khi phân công.</small></div></div></section></div><section class="assignment-step"><header><span class="assignment-step-number">3</span><div><h3>Chuẩn bị đón đoàn</h3><p>Hoàn tất thông tin tập trung và liên hệ.</p></div></header><div class="assignment-step-body"><div class="form-group">
                                    <label>Điểm tập trung</label>
                                    <p class="form-control-plaintext" id="assignment-point">Chọn đoàn để xem điểm tập trung.</p>
                                    <small>Thay đổi địa chỉ tại Quản lý tour → Sửa tour.</small>
                                </div><div class="form-group"><label for="meeting-time">Giờ tập trung</label><input id="meeting-time" class="form-control" type="time" name="meeting_time" value="{{ old('meeting_time') }}"></div><div class="form-group"><label for="pickup-phone">Số điện thoại liên hệ đón khách</label><input id="pickup-phone" class="form-control" type="tel" name="contact_phone" maxlength="30" value="{{ old('contact_phone') }}" placeholder="Số điện thoại liên hệ đoàn"></div><div class="form-group">
                                    <label>Ghi chú sự cố</label>
                                    <textarea class="form-control" name="incident_note" rows="3" placeholder="Ghi chú nếu có sự cố hoặc cảnh báo...">{{ old('incident_note') }}</textarea>
                                </div></div></section><div id="reassignment-warning" hidden style="padding:16px;background:#fff3df;border-radius:12px;margin:16px 0">
<p id="reassignment-names"></p>
<label for="change-reason">Lý do đổi hướng dẫn viên (ít nhất 10 ký tự)</label>
<textarea id="change-reason" name="change_reason" class="form-control" minlength="10" maxlength="2000">{{ old('change_reason') }}</textarea>
<label><input id="confirm-reassignment" type="checkbox" name="confirm_reassignment" value="1"> Tôi xác nhận bàn giao đoàn đang chạy cho hướng dẫn viên mới.</label>
</div>
<footer class="assignment-save"><div class="form-group">
                                    <p>Mỗi đoàn có một HDV phụ trách. Chọn người khác sẽ thay thế HDV hiện tại, giữ tiến trình và báo cáo của chuyến.</p>
                                </div><button type="submit" class="btn btn-primary" id="assignment-submit" disabled>Phân công mới</button></footer>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-12 assignment-records-column">
                    <details class="x_panel assignment-records">
                        <summary>Thao tác với phân công hiện tại · {{ count($assignments) }} lượt <small>Mở để sửa giờ tập trung, gửi danh sách khách hoặc quản lý HDV.</small></summary>
                        <div class="x_title">
                            <h2>Danh sách phân công hiện tại</h2>
                            @if(request('guide_id'))<p>Đang xem hướng dẫn viên #{{ request('guide_id') }}. <a href="{{ route('admin.guide-assignment') }}">Xem tất cả phân công</a></p>@endif
                            <div class="clearfix"></div>
                        </div>
                        <div class="x_content">
                            <div class="guide-assignment-table-wrap"><table class="table table-bordered table-striped guide-assignment-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Hướng dẫn viên</th>
                                        <th>Tour</th>
                                        <th>Điểm tập trung</th>
                                        <th>Ngày khởi hành</th>
                                        <th>Trạng thái</th>
                                        <th>Hành động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($assignments as $index => $assignment)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $assignment->guide_name ?? 'Chưa xác định' }}</td>
                                            <td>{{ $assignment->tour_title ?? 'Chưa có' }} · Đoàn {{ $assignment->groupNumber }}</td>
                                            <td>{{ $assignment->meeting_point ?? 'Chưa cập nhật' }}
                                                <br><small>{{ $assignment->meeting_time ? substr($assignment->meeting_time, 0, 5) : 'Chưa có giờ tập trung' }} · {{ $assignment->contact_phone ?: 'Chưa có số liên hệ' }}</small>
                                                @if(!in_array($assignment->tour_status, ['completed', 'cancelled']))
                                                <br><button type="button" class="btn btn-default btn-sm pickup-open" data-dialog="pickup-dialog-{{ $assignment->assignment_id }}">Sửa giờ / liên hệ</button>
                                                <dialog class="pickup-dialog" id="pickup-dialog-{{ $assignment->assignment_id }}" aria-labelledby="pickup-title-{{ $assignment->assignment_id }}">
                                                    <header><div><h3 id="pickup-title-{{ $assignment->assignment_id }}">Giờ tập trung & liên hệ</h3><p>{{ $assignment->tour_title }} · Đoàn {{ $assignment->groupNumber }}</p></div><button type="button" class="pickup-close" aria-label="Đóng">×</button></header>
                                                    <form method="post" action="{{ route('admin.guide-pickup', $assignment->assignment_id) }}" class="pickup-dialog-form">@csrf
                                                        <p>Điểm đón: {{ $assignment->meeting_point ?: 'Chưa cập nhật' }}. Để đổi địa chỉ, sửa thông tin tour.</p>
                                                        <label>Ngày tập trung theo tour</label><p>{{ $assignment->startDate ? \Carbon\Carbon::parse($assignment->startDate)->format('d/m/Y') : 'Chưa cập nhật' }}</p><input type="hidden" name="departure_date" value="{{ $assignment->startDate ? \Carbon\Carbon::parse($assignment->startDate)->format('Y-m-d') : '' }}">
                                                        <label for="pickup-time-{{ $assignment->assignment_id }}">Giờ tập trung</label><input id="pickup-time-{{ $assignment->assignment_id }}" class="form-control mb-2" type="time" name="meeting_time" value="{{ substr($assignment->meeting_time ?? '', 0, 5) }}" required>
                                                        <label for="pickup-tel-{{ $assignment->assignment_id }}">Điện thoại liên hệ</label><input id="pickup-tel-{{ $assignment->assignment_id }}" class="form-control mb-2" type="tel" name="contact_phone" value="{{ $assignment->contact_phone }}" maxlength="30" required>
                                                        <footer><button type="button" class="btn btn-default pickup-close">Hủy</button><button class="btn btn-primary" type="submit">Lưu giờ và liên hệ</button></footer>
                                                    </form>
                                                </dialog>
                                                @endif
                                            </td>
                                            <td>{{ $assignment->departure_date ? \Carbon\Carbon::parse($assignment->departure_date)->format('d/m/Y') : 'Chưa cập nhật' }}</td>
                                            <td>
                                                @switch($assignment->tour_status ?? 'assigned')
                                                    @case('completed')
                                                        <span class="badge badge-success">Đã hoàn thành</span>
                                                        @break
                                                    @case('in_progress')
                                                        <span class="badge badge-warning">Đang diễn ra</span>
                                                        @break
                                                    @case('cancelled')
                                                        <span class="badge badge-danger">Hủy tour</span>
                                                        @break
                                                    @default
                                                        <span class="badge badge-info">Đã phân công</span>
                                                @endswitch
                                            </td>
                                            <td>
                                                <div class="guide-row-actions">
                                                    @if(!in_array($assignment->tour_status, ['completed', 'cancelled']))
                                                    <button type="button" class="btn btn-sm btn-primary" data-edit-tour="{{ $assignment->tour_id }}:{{ $assignment->groupNumber }}" data-edit-guide="{{ $assignment->guide_id }}">Sửa phân công</button>
                                                    @endif
                                                            <form action="{{ route('admin.guide-assignment.send-manifest') }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <input type="hidden" name="guide_id" value="{{ $assignment->guide_id }}">
                                                                <input type="hidden" name="tour_id" value="{{ $assignment->tour_id }}"><input type="hidden" name="groupNumber" value="{{ $assignment->groupNumber }}">
                                                                <input type="hidden" name="format" value="pdf">
                                                                <button type="submit" class="btn btn-sm btn-danger">Gửi PDF</button>
                                                            </form>
                                                            <form action="{{ route('admin.guide-assignment.send-manifest') }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <input type="hidden" name="guide_id" value="{{ $assignment->guide_id }}">
                                                                <input type="hidden" name="tour_id" value="{{ $assignment->tour_id }}"><input type="hidden" name="groupNumber" value="{{ $assignment->groupNumber }}">
                                                                <input type="hidden" name="format" value="xls">
                                                                <button type="submit" class="btn btn-sm btn-success">Gửi Excel</button>
                                                            </form>
                                                    <a class="btn btn-sm btn-default" href="{{ route('admin.guides', ['q' => $assignment->guide_name]) }}">Quản lý</a>
                                                </div>
                                            </td>
                                        </tr>

                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center">Chưa có tour nào được phân công.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table></div>

                        </div>
                    </details>
                </div>
                <div class="assignment-history-column">
@if(\Illuminate\Support\Facades\Schema::hasTable('tbl_guide_assignment_events'))
<details class="x_panel assignment-history"><summary>Lịch sử cập nhật phân công gần nhất</summary>
@forelse(\Illuminate\Support\Facades\DB::table('tbl_guide_assignment_events')->orderByDesc('id')->limit(20)->get() as $event)
<p><strong>{{ $event->tour_title }} · Đoàn {{ $event->groupNumber }}</strong> — HDV #{{ $event->old_guide_id ?? 'chưa có' }} → #{{ $event->guide_id }}<br>{{ $event->reason }}<br><small>{{ $event->actor }} · {{ \Carbon\Carbon::parse($event->created_at)->format('d/m/Y H:i') }}</small></p>
@empty
<p>Chưa có lịch sử cập nhật phân công.</p>
@endforelse
</details>
@endif
                </div>
            </div>
        </div>
    </div>
</div>
<script type="application/json" id="assignment-data">{!! json_encode(['today' => now('Asia/Ho_Chi_Minh')->toDateString(), 'tours' => $tours, 'assignments' => $allAssignments->values()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script src="{{ asset('admin/assets/js/quan-ly-huong-dan-vien.js?v=20261106') }}"></script>
<script src="{{ asset('admin/assets/js/guide-capabilities.js?v=1') }}"></script>
<script src="{{ asset('admin/assets/js/assignment-picker.js?v=20261110') }}"></script>
<script src="{{ asset('admin/assets/js/pickup-dialog.js?v=1') }}"></script>
<script src="{{ asset('admin/assets/js/assignment-stitch.js?v=20261110') }}"></script>
@include('admin.blocks.chan-trang')
