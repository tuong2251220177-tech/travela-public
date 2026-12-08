@include('admin.blocks.dau-trang')
<link rel="stylesheet" href="{{ asset('admin/assets/css/assignment-stitch.css?v=20261110') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/tours-directory-stitch.css?v=20261114-readable') }}">
<link rel="stylesheet" href="{{ asset('admin/assets/css/tour-edit-stitch.css?v=20261115-navigation') }}">
<div class="container body">
    <div class="main_container">
        @include('admin.blocks.thanh-ben')

        <main class="right_col tours-directory-page" role="main">
            @include('admin.partials.tours-directory')
        </main>
        <!-- Modal Edit Tour-->
        <div class="modal fade" id="edit-tour-modal" tabindex="-1" role="dialog" aria-labelledby="edit-tour-Label"
            aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="edit-tour-Label">Chỉnh sửa tour</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div id="wizard" class="form_wizard wizard_horizontal wizard-edit-tour">
                            <ul class="wizard_steps">
                                <li>
                                    <a href="#step-1">
                                        <span class="step_no">1</span>
                                        <span class="step_descr">
                                            Thông tin tour<br />
                                            <small>Thông tin, quy mô và giá</small>
                                        </span>
                                    </a>
                                </li>
                                <li>
                                    <a href="#step-2">
                                        <span class="step_no">2</span>
                                        <span class="step_descr">
                                            Hình ảnh<br />
                                            <small>Bộ ảnh hiện có của tour</small>
                                        </span>
                                    </a>
                                </li>
                                <li>
                                    <a href="#step-3">
                                        <span class="step_no">3</span>
                                        <span class="step_descr">
                                            Lịch trình<br />
                                            <small>Nội dung từng ngày</small>
                                        </span>
                                    </a>
                                </li>
                            </ul>
                            @include('admin.partials.tour-edit-information')
                            <div id="step-2">
                                <div class="tour-edit-image-heading"><div><h2>Hình ảnh tour</h2><p>Giữ lại hoặc thay thế bộ ảnh hiện có. Cần đủ 5 ảnh hợp lệ.</p></div><strong id="edit-image-count" role="status" aria-live="polite"></strong></div>
                                <form action="{{ route('admin.add-temp-images') }}" class="dropzone dz-clickable"
                                    id="myDropzone-listTour" enctype="multipart/form-data">
                                    @csrf
                                    <div class="dz-default dz-message">
                                        <span>Chọn đủ 5 ảnh JPG, PNG hoặc WebP (tối đa 10 MB/ảnh). Chờ tải thành công trước khi tiếp tục.</span>
                                    </div>
                                </form>
                                <div class="tour-edit-notice">Thay đổi ảnh chỉ được áp dụng khi bấm “Lưu thay đổi” ở bước cuối. Xóa ảnh tại đây chưa xóa ảnh đang hiển thị của tour.</div>
                            </div>
                            <form action="{{ route('admin.edit-tour') }}" id="timeline-form" method="POST">
                                @csrf
                                <input type="hidden" name="tourId" class="hiddenTourId">
                                <div id="step-3">
                                    <h2 class="StepTitle">Nhập lộ trình</h2>

                                </div>

                            </form>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@include('admin.blocks.chan-trang')
<script src="{{ asset('admin/assets/js/tour-edit-stitch.js?v=20261115-navigation') }}"></script>
