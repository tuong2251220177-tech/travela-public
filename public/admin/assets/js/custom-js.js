$(document).ready(function () {
    /********************************************
     * USER MANAGEMENT                          *
     ********************************************/
    $("#btn-active").click(function () {
        var button = $(this);
        let dataAttr = button.data("attr");

        let userId = dataAttr.userId;
        let actionUrl = dataAttr.action;

        let formData = {
            userId: userId,
            _token: $('meta[name="csrf-token"]').attr("content"),
        };

        $.ajax({
            type: "POST",
            url: actionUrl,
            data: formData,
            success: function (response) {
                if (response.success) {
                    button
                        .closest(".profile_view")
                        .find(".brief i")
                        .text("Đã kích hoạt");
                    button.hide();
                    toastr.success(response.message);
                } else {
                    toastr.error(response.message);
                }
            },
            error: function (xhr, textStatus, errorThrown) {
                toastr.error("Có lỗi xảy ra. Vui lòng thử lại sau.");
            },
        });
    });

    $("#btn-ban, #btn-delete, #btn-unban, #btn-restore").click(function () {
        var button = $(this);
        let dataAttr = button.data("attr");

        let userId = dataAttr.userId;
        let status = dataAttr.status;
        let actionUrl = dataAttr.action;

        let formData = {
            userId: userId,
            status: status,
            _token: $('meta[name="csrf-token"]').attr("content"),
        };
        console.log(formData);

        $.ajax({
            type: "POST",
            url: actionUrl,
            data: formData,
            success: function (response) {
                if (response.success) {
                    button
                        .closest(".profile_view")
                        .find(".brief i")
                        .text(response.status);
                    button.parent().find("button").hide(); // Ẩn tất cả các nút
                    if (status === "b") {
                        button.parent().find("#btn-unban").show();
                    } else if (status === "d") {
                        button.parent().find("#btn-restore").show();
                    } else {
                        button
                            .parent()
                            .find("#btn-ban, #btn-delete, #btn-active")
                            .show();
                    }
                    toastr.success(response.message);
                } else {
                    toastr.error(response.message);
                }
            },
            error: function (xhr, textStatus, errorThrown) {
                toastr.error("Có lỗi xảy ra. Vui lòng thử lại sau.");
            },
        });
    });
    /********************************************
     * TOURS MANAGEMENT                          *
     ********************************************/
    if ($("#description").length) {
        CKEDITOR.replace("description", document.querySelector('.tour-create-page, #edit-tour-modal') ? {
            toolbar: [
                {name: 'basicstyles', items: ['Bold', 'Italic', 'RemoveFormat']},
                {name: 'paragraph', items: ['NumberedList', 'BulletedList', 'Blockquote']},
                {name: 'links', items: ['Link', 'Unlink']},
                {name: 'insert', items: ['Image', 'Table']},
                {name: 'styles', items: ['Format']},
                {name: 'tools', items: ['Maximize']}
            ],
            contentsCss: ['/admin/assets/css/tour-create-editor.css'],
            height: 240
        } : {});
    }
    $("#start_date, #end_date").datetimepicker({
        format: "d/m/Y",
        timepicker: false,
    });

    var timelineCounter_edit;
    var formDataEdit = {};
    var tourIdSendingImage;
    $(document).on("click", ".edit-tour", function (e) {
        e.preventDefault();
        console.log("edittour-click");
        var tourId = $(this).data("tourid");
        var urlEdit = $(this).data("urledit");
        tourIdSendingImage = tourId;
        if (window.tourEditInformationLoading) window.tourEditInformationLoading();

        init_SmartWizard_Edit_Tour();
        $("#edit-tour-modal").addClass('edit-loading');
        $("#edit-tour-modal #wizard").smartWizard('goToStep', 1);
        formDataEdit = {};

        var csrfToken = $('meta[name="csrf-token"]').attr("content");

        $.ajax({
            type: "GET",
            url: urlEdit,
            data: {
                _token: csrfToken,
                tourId: tourId,
            },
            success: function (response) {
                if (response.success) {
                    console.log(response);

                    const tour = response.tour;
                    $("#edit-tour-modal .hiddenTourId").val(tour.tourId);
                    const images = response.images;
                    const timeline = response.timeline;

                    window.tourEditCover = tour.coverImage || images[0]?.imageURL || "";
                    loadOldImages(images);

                    // Gán giá trị cho datetimepicker
                    const startDate = moment(
                        tour.startDate,
                        "YYYY-MM-DD"
                    ).format("DD/MM/YYYY");
                    const endDate = moment(tour.endDate, "YYYY-MM-DD").format(
                        "DD/MM/YYYY"
                    );

                    // Điền dữ liệu vào các field
                    $("input[name='name']").val(tour.title);
                    $("input[name='destination']").val(tour.destination);
                    $("select[name='domain']").val(tour.domain); // Giá trị select
                    $("input[name='number']").val(tour.maxGuests);
                    $("input[name='minGuests']").val(tour.minGuests);
                    // DECIMAL columns may return whole dong amounts with a .00 suffix.
                    $("#edit-tour-modal input[name='price_adult']").val(String(tour.priceAdult ?? '').replace(/\.0+$/, ''));
                    $("#edit-tour-modal input[name='price_child']").val(String(tour.priceChild ?? '').replace(/\.0+$/, ''));
                    $("input[name='pickup_point']").val(tour.pickupPoint || '');
                    $("#start_date, #end_date").prop("disabled", response.canChangeDates !== true);
                    $("#edit-date-hint").text(response.canChangeDates === true
                        ? "Có thể đổi ngày khi tour chưa phân công HDV. Nhập theo ngày/tháng/năm."
                        : "Tour đã phân công HDV nên lịch được khóa để bảo toàn phân công và điểm danh.");
                    $("#start_date").val(startDate);
                    $("#end_date").val(endDate);

                    // Đảm bảo CKEditor đã sẵn sàng
                    const descriptionEditor = CKEDITOR.instances.description;
                    const fillDescription = () => descriptionEditor.setData(tour.description || '', () => {
                        descriptionEditor.updateElement();
                        $("#edit-tour-modal").removeClass('edit-loading');
                        if (window.tourEditInformationLoaded) window.tourEditInformationLoaded(response);
                    });
                    if (descriptionEditor.status === 'ready') fillDescription();
                    else descriptionEditor.once('instanceReady', fillDescription);
                    timelineCounter_edit = 1; // Đặt lại bộ đếm

                    // Xóa các timeline hiện tại trước khi load dữ liệu
                    $("#step-3").empty();

                    // Duyệt qua mảng timeline và thêm vào giao diện
                    timeline.forEach((item) => {
                        editTimelineEntry(item);
                    });
                } else {
                    toastr.error(response.message);
                    setTimeout(() => {
                        $("#edit-tour-modal").modal("hide");
                    }, 500); // Delay ngắn để đảm bảo modal đóng
                }
            },
            error: function (xhr, textStatus, errorThrown) {
                toastr.error("Có lỗi xảy ra. Vui lòng thử lại sau.");
            },
        });
    });

    function getFormDataImages() {
        if (dropzoneOldImages.getUploadingFiles().length || dropzoneOldImages.getQueuedFiles().length) {
            toastr.warning('Ảnh đang tải lên. Vui lòng chờ tải xong rồi tiếp tục.');
            return false;
        }
        if (dropzoneOldImages.files.some(file => file.status === Dropzone.ERROR)) {
            toastr.error('Có ảnh tải lỗi. Xóa ảnh có dấu lỗi và chọn lại ảnh đó.');
            return false;
        }
        const images = [...new Set(dropzoneOldImages.files.map(file => file.serverFilename).filter(Boolean))];
        if (images.length !== 5) {
            toastr.error(`Cần 5 ảnh tải thành công. Hiện có ${images.length}/5 ảnh.`);
            return false;
        }
        return images;
    }
    function init_SmartWizard_Edit_Tour() {
        if (typeof $.fn.smartWizard === "undefined") {
            return;
        }
        console.log("init_SmartWizard_Edit_Tour");
        // $("#edit-tour-modal #wizard").smartWizard("goToStep", 1);

        $("#edit-tour-modal #wizard").smartWizard({
            keyNavigation: false,
            onLeaveStep: function (obj, context) {
                var stepIndex = context.fromStep; // Lấy chỉ số bước hiện tại khi rời khỏi bước
                var nextStepIndex = context.toStep; // Lấy chỉ số bước tiếp theo
                // Returning to an earlier step must not be blocked by validation.
                // Keep the form, image previews and editors intact for further edits.
                if (nextStepIndex < stepIndex) {
                    return true;
                }
                console.log("Leaving Step: " + stepIndex);
                console.log("Next Step: " + nextStepIndex);

                var finishStep1 = true;
                var finishStep2 = true;
                // Kiểm tra bước 1
                if (stepIndex === 1) {
                    if (window.validateTourEditInformation && !window.validateTourEditInformation()) return false;
                    const adultPrice = $("#edit-tour-modal input[name='price_adult']").val();
                    const childPrice = $("#edit-tour-modal input[name='price_child']").val();
                    if (!adultPrice || !childPrice) {
                        toastr.error('Vui lòng nhập giá người lớn và giá trẻ em. Số mờ trong ô chỉ là ví dụ, chưa phải giá đã nhập.');
                        return false;
                    }
                    if (!/^\d+$/.test(adultPrice) || Number(adultPrice) < 1 || !/^\d+$/.test(childPrice)) {
                        toastr.error('Nhập giá bằng số đồng nguyên, không dấu chấm/phẩy. Ví dụ: 3590000 = 3.590.000 đồng.');
                        return false;
                    }
                    // Kiểm tra các trường trong form step1
                    $(
                        "#form-step1 input, #form-step1 select, #form-step1 textarea"
                    ).each(function () {
                        if (
                            $(this).prop("required") &&
                            $(this).val().trim() === ""
                        ) {
                            finishStep1 = false; // Đặt finishStep1 thành false nếu có trường hợp không hợp lệ
                            $(this).addClass("is-invalid"); // Thêm lớp lỗi
                            toastr.error(
                                "Vui lòng điền đầy đủ các trường bắt buộc!",
                                "Lỗi!"
                            );
                        } else {
                            $(this).removeClass("is-invalid"); // Xóa lớp lỗi nếu trường hợp hợp lệ
                        }
                    });

                    // Kiểm tra trường domain
                    var domain = $("#domain").val();
                    if (!domain) {
                        finishStep1 = false;
                        $("#domain").addClass("is-invalid"); // Thêm lớp lỗi nếu không chọn khu vực
                        toastr.error("Vui lòng chọn khu vực!", "Lỗi!");
                    } else {
                        $("#domain").removeClass("is-invalid");
                    }

                    // Kiểm tra mô tả
                    var description =
                        CKEDITOR.instances["description"].getData();
                    if (!description) {
                        finishStep1 = false;
                        toastr.error("Vui lòng điền mô tả!");
                    }

                    console.log(finishStep1); // Kiểm tra giá trị của finishStep1

                    // Tạo formData từ các trường trong form bước 1
                    formDataEdit = {
                        tourId: tourIdSendingImage,
                        name: $("input[name='name']").val(),
                        destination: $("input[name='destination']").val(),
                        domain: $("#domain").val(),
                        number: $("input[name='number']").val(),
                        minGuests: $("input[name='minGuests']").val(),
                        price_adult: $("input[name='price_adult']").val(),
                        price_child: $("input[name='price_child']").val(),
                        pickup_point: $("input[name='pickup_point']").val(),
                        start_date: $("#start_date").val(),
                        end_date: $("#end_date").val(),
                        description: description,
                        _token: $('input[name="_token"]').val(),
                        images: [],
                        timeline: [],
                    };
                    console.log("formDataEdit step 1:");
                    console.log(formDataEdit);

                    // Nếu tất cả hợp lệ, cho phép chuyển bước
                    if (finishStep1) {
                        return true;
                    } else {
                        return false;
                    }
                }
                // Kiểm tra bước 2 (ảnh)
                if (stepIndex === 2) {
                    var formDataImages = getFormDataImages();

                    if (formDataImages === false) {
                        return false; // Dừng lại nếu ảnh không đủ
                    }

                    // Thêm ảnh vào formDataEdit
                    formDataEdit.images = formDataImages; // Gán danh sách ảnh cho formDataEdit
                    console.log("formDataEdit step 2:");
                    console.log(formDataEdit);
                    if (finishStep2) {
                        return true;
                    } else {
                        return false;
                    }
                }
                return true;
            },
        });

        // Khởi tạo Dropzone
        Dropzone.autoDiscover = false; // Ngăn Dropzone tự động init
        dropzoneOldImages = new Dropzone("#myDropzone-listTour", {
            previewTemplate: '<div class="dz-preview dz-file-preview"><div class="edit-image-thumbnail"><img data-dz-thumbnail alt="Ảnh giới thiệu tour"></div><div class="edit-image-name" data-dz-name></div><div data-dz-size></div><button type="button" data-edit-cover>Đặt làm ảnh đại diện</button><div class="edit-image-status" role="status"></div><div class="dz-progress"><span class="dz-upload" data-dz-uploadprogress></span></div><div class="dz-error-message"><span data-dz-errormessage></span></div></div>',
            url: $("#myDropzone-listTour").attr("action"),
            method: "post",
            paramName: "image",
            acceptedFiles: "image/jpeg,image/png,image/webp",
            maxFilesize: 10,
            addRemoveLinks: true,
            dictRemoveFile: "Xóa ảnh",
            autoProcessQueue: true, // Không tự động upload
            maxFiles: 5, // Giới hạn số file tối đa
            parallelUploads: 5, // Số file được upload song song
            headers: {
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"), // Thêm CSRF token vào headers
            },
            init: function () {
                if (window.setupTourEditImages) window.setupTourEditImages(this);
                const uploader = this;
                const refreshCover = () => {
                    const files = uploader.files.filter(file => file.serverFilename);
                    if (!files.some(file => file.serverFilename === window.tourEditCover)) window.tourEditCover = files[0]?.serverFilename || '';
                    uploader.files.forEach(file => {
                        const button = file.previewElement?.querySelector('[data-edit-cover]');
                        if (!button) return;
                        const selected = Boolean(file.serverFilename && file.serverFilename === window.tourEditCover);
                        button.disabled = !file.serverFilename;
                        button.textContent = selected ? '✓ Ảnh đại diện' : 'Đặt làm ảnh đại diện';
                        button.setAttribute('aria-pressed', String(selected));
                    });
                };
                window.refreshTourEditCover = refreshCover;
                this.on('addedfile', file => {
                    file.previewElement.querySelector('[data-edit-cover]').addEventListener('click', () => {
                        if (!file.serverFilename) return;
                        window.tourEditCover = file.serverFilename;
                        refreshCover();
                    });
                });
                ['complete', 'removedfile'].forEach(event => this.on(event, () => setTimeout(refreshCover, 0)));
                // Lắng nghe sự kiện 'sending' để thêm thông tin vào formData
                this.on('success', function (file, response) {
                    if (response?.success && response.data?.filename) {
                        file.serverFilename = response.data.filename;
                    } else {
                        file.status = Dropzone.ERROR;
                        this.emit('error', file, response?.message || 'Máy chủ chưa lưu được ảnh.');
                    }
                });
                this.on('error', function (file, error, xhr) {
                    const message = xhr?.status === 0 ? 'Không kết nối được máy chủ tải ảnh. Kiểm tra kết nối rồi chọn lại ảnh.'
                        : (error?.errors?.image?.[0] || error?.message || (typeof error === 'string' ? error : 'Không tải được ảnh. Chọn ảnh JPG, PNG hoặc WebP tối đa 10 MB.'));
                    if (file.previewElement) file.previewElement.querySelectorAll('[data-dz-errormessage]').forEach(el => el.textContent = message);
                    toastr.error(message);
                });
                this.on("sending", function (file, xhr, formData) {
                    formData.append("tourId", tourIdSendingImage); // tourId là ID của tour mà bạn cần gửi
                });
            },
        });

        $("#wizard_verticle").smartWizard({
            transitionEffect: "slide",
        });

        $(".buttonNext").addClass("btn btn-success");
        $(".buttonPrevious").addClass("btn btn-primary");
        $(".buttonFinish").addClass("btn btn-default");
    }

    function loadOldImages(images) {
        images.forEach(function (image) {
            let imageUrl = `/admin/assets/images/gallery-tours/${image.imageURL}`; // Tạo đường dẫn đầy đủ

            let mockFile = {
                name: image.imageURL, // Tên tệp ảnh
                url: imageUrl, // Đường dẫn đầy đủ
                status: Dropzone.SUCCESS,
                accepted: true,
                serverFilename: image.imageURL,
            };

            // Thêm file vào Dropzone
            dropzoneOldImages.emit("addedfile", mockFile);
            dropzoneOldImages.emit("thumbnail", mockFile, imageUrl); // Hiển thị thumbnail
            dropzoneOldImages.emit("complete", mockFile);
            dropzoneOldImages.files.push(mockFile);
        });
        if (window.refreshTourEditImages) window.refreshTourEditImages();
        if (window.refreshTourEditCover) window.refreshTourEditCover();
    }

    function editTimelineEntry(data = null) {
        const title = $('<div>').text(data ? data.title : `Ngày ${timelineCounter_edit}`).html().replace(/"/g, '&quot;');
        const description = $('<div>').text(data ? data.description : "").html();

        const timelineEntry = `
        <div class="timeline-entry" id="timeline-entry-${timelineCounter_edit}">
            <label for="day-${timelineCounter_edit}">Ngày ${timelineCounter_edit}</label>
            <input type="text" class="form-control" id="day-${timelineCounter_edit}" 
                   name="day-${timelineCounter_edit}" 
                   placeholder="Ngày thứ..." 
                   value="${title}" 
                   required>
            
            <label for="itinerary-${timelineCounter_edit}" style="margin-top: 10px; display: block;">Lộ trình:</label>
            <textarea id="itinerary-${timelineCounter_edit}" name="itinerary-${timelineCounter_edit}" required>${description}</textarea>
        </div>
    `;

        // Thêm vào div#step-3
        $("#step-3").append(timelineEntry);

        // Khởi tạo CKEditor cho textarea vừa thêm
        if ($(`#itinerary-${timelineCounter_edit}`).length) {
            const editEditor = CKEDITOR.replace(`itinerary-${timelineCounter_edit}`, {filebrowserImageUploadUrl: window.itineraryUploadUrl, filebrowserUploadMethod: 'xhr', height: 220, toolbar: [{name: 'basicstyles', items: ['Bold', 'Italic', 'RemoveFormat']}, {name: 'paragraph', items: ['NumberedList', 'BulletedList']}, {name: 'links', items: ['Link', 'Unlink']}, {name: 'insert', items: ['Image', 'Table']}, {name: 'tools', items: ['Maximize']}]});
            ['change', 'instanceReady', 'dataReady'].forEach(event => editEditor.on(event, () => { if (window.refreshTourEditItinerary) window.refreshTourEditItinerary(); }));
            $(`#itinerary-${timelineCounter_edit}`).before('<p class="itinerary-editor-help">Mỗi chặng nên có vài ý ngắn. Dùng nút Hình ảnh → Tải lên để chèn ảnh thực tế (JPG/PNG/WebP, tối đa 10 MB). Chọn chữ rồi dùng nút Liên kết để thêm trang khám phá địa điểm.</p>');
        }
        // formDataEdit.timeline.push(itineraryData);

        timelineCounter_edit++;
    }

    $("#edit-tour-modal").on("shown.bs.modal", function () {
        $("#edit-tour-modal #wizard .buttonFinish")
            .off("click")
            .on("click", function (e) {
                e.preventDefault();
                if (window.refreshTourEditItinerary && !window.refreshTourEditItinerary()) {
                    toastr.warning('Vui lòng hoàn thành lịch trình và đủ 5 ảnh trước khi lưu.');
                    return;
                }
                const savedImages = getFormDataImages();
                if (!savedImages) return;
                formDataEdit.images = savedImages;
                formDataEdit.cover_image = window.tourEditCover || savedImages[0];
                // Thêm các timeline entries vào formDataEdit
                formDataEdit.timeline = []; // Xóa dữ liệu cũ nếu có
                let missingTimeline = false;
                $("#edit-tour-modal .timeline-entry").each(function () {
                    const title = $(this).find('input[name^="day"]').val(); // Lấy title ngày
                    const textarea = $(this).find("textarea");
                    const editor = CKEDITOR.instances[textarea.attr("id")];
                    if (editor) editor.updateElement();
                    const itinerary = editor ? editor.getData() : textarea.val();
                    if (!title?.trim() || !$("<div>").html(itinerary || '').text().replace(/\u00a0/g, ' ').trim()) missingTimeline = true;
                    formDataEdit.timeline.push({
                        title: title,
                        itinerary: itinerary,
                    });
                });
                if (missingTimeline || !formDataEdit.timeline.length) {
                    toastr.error('Vui lòng nhập tiêu đề và nội dung cho từng ngày trong lịch trình.');
                    return;
                }

                console.log(
                    "formDataEdit sau khi nhấn hoàn thành:",
                    formDataEdit
                );
                var urlUpdate = $("#timeline-form").attr("action");

                $.ajax({
                    url: urlUpdate, // Thay đổi URL phù hợp với API của bạn
                    type: "POST",
                    data: formDataEdit,
                    success: function (response) {
                        if (response.success) {
                            toastr.success(response.message);
                            if (window.tourEditInformationSaved) window.tourEditInformationSaved();
                            $("#edit-tour-modal").modal("hide");
                            // Reload lại toàn bộ trang
                            location.reload();
                        }
                    },
                    error: function (xhr, textStatus, errorThrown) {
                        toastr.error(xhr.responseJSON?.message || "Không lưu được tour. Vui lòng kiểm tra thông tin và ảnh.");
                    },
                });
            });
    });
    // Khi modal đóng
    $("#edit-tour-modal").on("hidden.bs.modal", function () {
        console.log("close modal");

        // Reset SmartWizard về bước đầu tiên
        $("#edit-tour-modal #wizard").smartWizard("goToStep", 1);

        // Kiểm tra nếu Dropzone đã được khởi tạo
        if (Dropzone.forElement("#myDropzone-listTour") !== undefined) {
            // Hủy bỏ Dropzone cũ
            // $("#myDropzone-listTour .dz-preview").remove();
            Dropzone.forElement("#myDropzone-listTour").destroy();
        }
    });

    $(document).on("click", ".delete-tour", function (e) {
        e.preventDefault();
        if (!window.confirm('Xóa tour này? Tour đã có đơn đặt hoặc dữ liệu liên quan sẽ được giữ lại.')) return;
        var tourId = $(this).data("tourid");
        var urlDelete = $(this).attr("href");

        var csrfToken = $('meta[name="csrf-token"]').attr("content");

        $.ajax({
            type: "POST",
            url: urlDelete,
            data: {
                _token: csrfToken,
                tourId: tourId,
            },
            success: function (response) {
                if (response.success) {
                    window.location.reload();
                } else {
                    toastr.error(response.message);
                }
            },
            error: function (xhr, textStatus, errorThrown) {
                toastr.error(xhr.responseJSON?.message || 'Không thể xóa tour. Vui lòng tải lại trang và thử lại.');
            },
        });
    });

    /********************************************
     * ADD TOURS                              *
     ********************************************/

    let timelineCounter = 1;
    let maxTimelineDays;

    $(document).on("dataUpdated", function (event, daysDifference) {
        maxTimelineDays = daysDifference;
    });
    // Hàm thêm một timeline entry mới
    function addTimelineEntry() {
        if (document.querySelector('.tour-create-page')) return;
        // Kiểm tra nếu số lượng timeline entries đã đạt giới hạn
        console.log(maxTimelineDays);

        if ($(".add-tours #step-3 .timeline-entry").length >= maxTimelineDays) {
            toastr.error(`Không thể thêm quá ${maxTimelineDays} ngày.`);
            return;
        }
        const timelineEntry = `
                <div class="timeline-entry" id="timeline-entry-${timelineCounter}">
                    <label for="day-${timelineCounter}">Ngày ${timelineCounter}</label>
                    <input type="text" class="form-control" id="day-${timelineCounter}" name="day-${timelineCounter}" placeholder="Ngày thứ..." required>
                    
                    <label for="itinerary-${timelineCounter}" style="margin-top: 10px; display: block;">Lộ trình:</label>
                    <textarea id="itinerary-${timelineCounter}" name="itinerary-${timelineCounter}" required></textarea>
                    
                    <button type="button" class="btn btn-round btn-danger remove-btn" data-id="${timelineCounter}">Xóa Timeline này</button>
                </div>
            `;

        // Thêm vào div#step-3
        $("#step-3").append(timelineEntry);

        // Khởi tạo CKEditor cho textarea vừa thêm
        if ($(`#itinerary-${timelineCounter}`).length) {
            CKEDITOR.replace(`itinerary-${timelineCounter}`, {filebrowserImageUploadUrl: window.itineraryUploadUrl, filebrowserUploadMethod: 'xhr'});
            $(`#itinerary-${timelineCounter}`).before('<p class="itinerary-editor-help">Mỗi chặng nên có vài ý ngắn. Dùng nút Hình ảnh → Tải lên để chèn ảnh thực tế (JPG/PNG/WebP, tối đa 10 MB). Chọn chữ rồi dùng nút Liên kết để thêm trang khám phá địa điểm.</p>');
        }

        timelineCounter++;
    }

    // Xử lý khi nhấn nút thêm timeline
    $("#step-3").on("click", "#add-timeline", function () {
        addTimelineEntry();
    });

    // Xử lý khi nhấn nút xóa timeline
    $("#step-3").on("click", ".remove-btn", function () {
        const id = $(this).data("id");
        if (CKEDITOR.instances[`itinerary-${id}`]) CKEDITOR.instances[`itinerary-${id}`].destroy();
        $(`#timeline-entry-${id}`).remove(); // Xóa div chứa timeline entry
    });

    // Thêm nút thêm timeline vào div#step-3
    const addButton = `<button type="button" id="add-timeline" class="btn btn-round btn-info" style="margin-top: 20px;">Thêm Timeline</button>`;
    if (!document.querySelector('.tour-create-page')) $("#step-3").append(addButton);

    // Thêm timeline đầu tiên khi trang tải xong
    addTimelineEntry();

    if ($("#myDropzone").length && typeof Dropzone !== "undefined" && !document.querySelector('.tour-create-page')) {
        Dropzone.autoDiscover = false;
        new Dropzone("#myDropzone", {
            url: $("#myDropzone").attr("action"),
            method: "post",
            paramName: "image",
            acceptedFiles: "image/jpeg,image/png,image/webp",
            maxFilesize: 10,
            addRemoveLinks: true,
            maxFiles: 5,
            parallelUploads: 5,
            headers: {
                "X-CSRF-TOKEN": $('input[name="_token"]').val(),
            },
            init: function () {
                this.on("sending", function (file, xhr, formData) {
                    formData.append("tourId", $(".hiddenTourId").first().val());
                });
            },
        });
    }

    function submitTourTimeline() {
        if (window.submitTourItinerary) return window.submitTourItinerary();
        if (window.tourImagesReady && !window.tourImagesReady()) {
            toastr.error('Cần tải thành công đủ 5 ảnh trước khi hoàn tất.');
            return false;
        }
        const form = $(".add-tours #timeline-form")[0];

        if (!form) {
            toastr.error("Không tìm thấy biểu mẫu lộ trình.");
            return false;
        }

        $("#timeline-form input[name='tourId']").val(
            $(".hiddenTourId").first().val()
        );

        Object.keys(CKEDITOR.instances).forEach(function (instanceName) {
            CKEDITOR.instances[instanceName].updateElement();
        });

        $("#timeline-form textarea[required]").each(function () {
            $(this).prop("required", false);
        });

        const hasEmptyTimeline = $("#timeline-form input[name^='day-']").filter(function () {
            return !$(this).val().trim();
        }).length > 0 || $("#timeline-form textarea").filter(function () {
            return !$(this).val().trim();
        }).length > 0;

        if (!hasEmptyTimeline && $("#timeline-form input[name='tourId']").val()) {
            HTMLFormElement.prototype.submit.call(form);
            return true;
        } else {
            toastr.error("Vui lòng điền đầy đủ thông tin trong form!");
            return false;
        }
    }

    $(document).on("click", "#save-tour-timeline", function (event) {
        event.preventDefault();
        submitTourTimeline();
    });

    document.addEventListener("click", function (event) {
        const button = event.target.closest(".add-tours #wizard .buttonNext, .add-tours #wizard .buttonFinish");
        if (!button) return;

        const currentStep = $(".add-tours #wizard").smartWizard("currentStep");
        const isFinishButton = button.classList.contains("buttonFinish");
        if (currentStep < 3 && isFinishButton) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
        if (isFinishButton || currentStep >= 3) {
            event.preventDefault();
            event.stopImmediatePropagation();
            submitTourTimeline();
        }
    }, true);

    $(document).on("click", ".add-tours #wizard .buttonFinish", function (event) {
        event.preventDefault();
        submitTourTimeline();
    });

    /********************************************
     * BOOKING MANAGEMENT                          *
     ********************************************/
    $(document).on("click", ".confirm-booking", function (e) {
        e.preventDefault();

        const bookingId = $(this).data("bookingid");
        const urlConfirm = $(this).data("urlconfirm");
        console.log("Booking ID:", bookingId);
        console.log("urlConfirm:", urlConfirm);

        // Thực hiện các hành động khác, ví dụ gọi AJAX
        $.ajax({
            url: urlConfirm,
            method: "POST",
            data: {
                bookingId: bookingId,
                _token: $('meta[name="csrf-token"]').attr("content"),
            },
            success: function (response) {
                if (response.success) {
                    $("#tbody-booking").html(response.data);
                    $(".confirm-booking").remove();
                    toastr.success(response.message);
                } else {
                    toastr.error(response.message);
                }
            },
            error: function (error) {
                toastr.error("Có lỗi xảy ra. Vui lòng thử lại sau.");
            },
        });
    });

    $(document).on("click", ".finish-booking", function (e) {
        e.preventDefault();

        const bookingId = $(this).data("bookingid");
        const urlFinish = $(this).data("urlfinish");
        console.log("Booking ID:", bookingId);
        console.log("urlFinish:", urlFinish);

        // Thực hiện các hành động khác, ví dụ gọi AJAX
        $.ajax({
            url: urlFinish,
            method: "POST",
            data: {
                bookingId: bookingId,
                _token: $('meta[name="csrf-token"]').attr("content"),
            },
            success: function (response) {
                if (response.success) {
                    $("#tbody-booking").html(response.data);
                    $(".finish-booking").remove();
                    toastr.success(response.message);
                } else {
                    toastr.error(response.message);
                }
            },
            error: function (error) {
                toastr.error("Có lỗi xảy ra. Vui lòng thử lại sau.");
            },
        });
    });

    
    /********************************************
     * BOOKING INVOICE                          *
     ********************************************/
    $("#send-pdf-btn").click(function () {
        // Lấy bookingId và email từ button
        const bookingId = $(this).data("bookingid");
        const email = $(this).data("email");
        const urlSendPdf = $(this).data("urlsendmail");

        // Gửi AJAX request
        $.ajax({
            url: urlSendPdf,
            type: "POST",
            data: {
                bookingId: bookingId,
                email: email,
                _token: $('meta[name="csrf-token"]').attr("content"),
            },
            beforeSend: function () {
                toastr.warning("Đang gửi mail!!!");
            },
            success: function (response) {
                if (response.success) {
                    toastr.success(response.message);
                } else {
                    toastr.error(response.message);
                }
            },
            error: function (xhr, status, error) {
                toastr.error("Đã xảy ra lỗi khi gửi email. Vui lòng thử lại!");
                console.error(xhr.responseText); // Log lỗi chi tiết trong console
            },
        });
    });
    $(document).on("click", "#received-money", function (e) {
        e.preventDefault();
        if (!window.confirm('Bạn đã đối chiếu và nhận đủ số tiền của đơn này?')) return;

        const bookingId = $(this).data("bookingid");
        const urlPaid = $(this).data("urlpaid");
        console.log("Booking ID:", bookingId);
        console.log("url:", urlPaid);

        // Thực hiện các hành động khác, ví dụ gọi AJAX
        $.ajax({
            url: urlPaid,
            method: "POST",
            data: {
                bookingId: bookingId,
                _token: $('meta[name="csrf-token"]').attr("content"),
            },
            success: function (response) {
                if (response.success) {
                    window.location.reload();
                } else {
                    toastr.error(response.message);
                }
            },
            error: function (error) {
                toastr.error("Có lỗi xảy ra. Vui lòng thử lại sau.");
            },
        });
    });

    /********************************************
     * CONTACT MANAGEMENT                       *
     ********************************************/
    $(".contact-item").click(function (e) {
        e.preventDefault();
        $(".mail_view").show();

        // Lấy dữ liệu từ các thuộc tính data-*
        var fullName = $(this).data("name");
        var email = $(this).data("email");
        var message = $(this).data("message");
        var contactId = $(this).data("contactid");

        $(".mail_view .inbox-body .sender-info strong").text(fullName);
        $(".mail_view .inbox-body .sender-info span").text("(" + email + ")");
        $(".mail_view .view-mail p").text(message);

        // Thêm thuộc tính data-email vào button
        $(".send-reply-contact").attr("data-email", email);
        $(".send-reply-contact").attr("data-contactid", contactId);
    });

    if ($("#editor-contact").length) {
        CKEDITOR.replace("editor-contact");
    }

    $(document).on("click", ".send-reply-contact", function (e) {
        e.preventDefault();

        // Lấy thông tin từ nút gửi
        var email = $(this).attr("data-email");
        var contactId = $(this).attr("data-contactid");
        var editorContent = CKEDITOR.instances["editor-contact"].getData();

        var urlReply = $(this).data("url");

        if (!email) {
            toastr.error("Không có địa chỉ email để gửi.");
            return;
        }

        // Gửi AJAX request
        $.ajax({
            url: urlReply,
            type: "POST",
            dataType: "json",
            headers: {
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"), // CSRF Token
            },
            data: {
                contactId: contactId,
                email: email,
                message: editorContent,
            },
            success: function (response) {
                if (response.success) {
                    toastr.success(response.message);
                    // Xóa element contact-item sau khi phản hồi thành công
                    $(
                        ".contact-item[data-contactid='" + contactId + "']"
                    ).remove();
                    $(".mail_view").hide();
                    CKEDITOR.instances["editor-contact"].setData(""); // Xóa nội dung CKEditor
                    $("#editor-contact").empty(); // Dọn sạch nội dung div nếu cần
                    $(".compose").slideToggle();

                    $(this)
                        .removeAttr("data-email")
                        .removeAttr("data-contactid");
                }
            },
            error: function (xhr) {
                const errors = xhr.responseJSON && xhr.responseJSON.errors;
                const message = errors ? Object.values(errors).flat()[0] : (xhr.responseJSON && xhr.responseJSON.message);
                toastr.error(message || "Chưa gửi được phản hồi. Vui lòng kiểm tra lại.");
            },
        });
    });

    /********************************************
     * LOGIN ADMIN                             *
     ********************************************/
    $("#formLoginAdmin").on("submit", function (e) {
        const username = $("#username").val();
        const password = $("#password").val();

        // Biểu thức chính quy an toàn
        const sqlInjectionPattern = /['";=\\-]/;

        // Validate username
        if (sqlInjectionPattern.test(username)) {
            toastr.error("Tên tài khoản chứa ký tự không hợp lệ!");
            e.preventDefault(); // Ngăn form submit
            return false;
        }

        // Validate password
        if (sqlInjectionPattern.test(password)) {
            toastr.error("Mật khẩu chứa ký tự không hợp lệ!");
            e.preventDefault(); // Ngăn form submit
            return false;
        }

        // Đảm bảo mật khẩu có ít nhất 6 ký tự
        if (password.length < 6) {
            toastr.error("Mật khẩu phải có ít nhất 6 ký tự!");
            e.preventDefault(); // Ngăn form submit
            return false;
        }
    });

    /********************************************
     * ADMIN MANAGEMENT                        *
     ********************************************/

    $("#formProfileAdmin").on("submit", function (e) {
        e.preventDefault(); 

        var name = $("#fullName").val().trim();
        var password = $("#password").val();
        var email = $("#email").val().trim();
        var address = $("#address").val().trim();

        var isValid = true;

        if (password !== "" && password.length < 8) {
            isValid = false;
            toastr.error("Mật khẩu mới phải có ít nhất 8 ký tự.");
        }

        var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailPattern.test(email)) {
            isValid = false;
            toastr.error("Email không hợp lệ.");
        }

        if (address === "") {
            isValid = false;
            toastr.error("Vui lòng nhập địa chỉ.");
        }

        if (isValid) {
            $.ajax({
                url: $(this).attr('action'), 
                method: "POST",
                data: {
                    fullName: name,
                    password: password,
                    password_confirmation: $('#password_confirmation').val(),
                    current_password: $('#current_password').val(),
                    email: email,
                    address: address,
                    '_token': $('meta[name="csrf-token"]').attr('content') 
                },
                success: function (response) {
                    if(response.success){
                        toastr.success("Cập nhật thành công!");
                        $('#nameAdmin').text(response.data.fullName);
                        $('#emailAdmin').text(response.data.email);
                        $('#addressAdmin').text(response.data.address);
                        $('#password, #password_confirmation, #current_password').val('');
                    }else{
                        toastr.error(response.message);
                    }
                },
                error: function (xhr, status, error) {
                    const errors = xhr.responseJSON && xhr.responseJSON.errors;
                    toastr.error(errors ? Object.values(errors).flat()[0] : "Chưa lưu được thông tin. Vui lòng thử lại.");
                },
            });
        }
    });
    //Update avatar
    $("#avatarAdmin").on("change", function (event) {
        const file = event.target.files[0];

        if (file) {
            // Hiển thị ảnh vừa chọn trước khi gửi lên server
            var url = $('#btn_avatar').attr('action');
            // Tạo FormData để gửi file qua AJAX
            const formData = new FormData();
            formData.append("avatarAdmin", file);


            // // Gửi AJAX đến server
            $.ajax({
                url: url,
                type: "POST",
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr('content'),
                },
                data: formData,
                contentType: false,
                processData: false,
                success: function (response) {
                    if (response.success) {
                        toastr.success(response.message);
                        $('#avatarAdminPreview, #navbarDropdown img, img.profile_img').attr('src', response.url);
                    } else {
                        toastr.error(response.message);
                    }
                },
                error: function (xhr, status, error) {
                    toastr.error("Có lỗi xảy ra. Vui lòng thử lại sau.");
                },
            });
        }
    });
    /********************************************
     * DASHBOARD                                  *
     ********************************************/
});
