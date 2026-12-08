(() => {
    const page = document.querySelector('.tour-create-page');
    if (!page) return;
    const form = page.querySelector('#form-step1');
    let saving = false;
    let allowAdvance = false;
    let savedInformation = null;
    const informationSnapshot = () => JSON.stringify(['name', 'destination', 'domain', 'pickup_point', 'minGuests', 'number', 'price_adult', 'price_child', 'start_date', 'end_date', 'description'].map(name => name === 'description' && window.CKEDITOR?.instances.description ? window.CKEDITOR.instances.description.getData() : form.elements[name].value));
    window.refreshTourStepLabels = () => {
        const anchors = page.querySelectorAll('.wizard_steps a');
        if (!anchors.length) return;
        const informationSaved = savedInformation !== null && savedInformation === informationSnapshot();
        const imagesSaved = Boolean(window.tourImagesReady?.());
        const uploads = page.querySelector('#myDropzone').dropzone;
        const imageCount = uploads ? uploads.files.filter(file => file.status === 'success' && file.savedName && !file.removing).length : 0;
        const itinerary = window.tourItineraryProgress?.() || {completed: 0, total: 0, saving: false};
        const complete = [informationSaved, imagesSaved, false];
        anchors.forEach((anchor, index) => {
            const selected = anchor.classList.contains('selected');
            anchor.dataset.complete = String(complete[index]);
            anchor.querySelector('.step_no').textContent = complete[index] && !selected ? '✓' : String(index + 1);
            const badge = anchor.querySelector('.tour-step-status');
            badge.dataset.state = complete[index] ? 'complete' : selected ? 'active' : 'pending';
            badge.textContent = index === 0 ? (saving ? 'Đang lưu' : informationSaved ? 'Đã lưu' : 'Chưa lưu')
                : index === 1 ? (imagesSaved ? 'Đã tải 5/5 ảnh' : 'Đã tải ' + imageCount + '/5 ảnh')
                : itinerary.saving ? 'Đang lưu' : selected ? 'Đang nhập' : 'Chưa hoàn tất';
            anchor.querySelector('.step_descr small').textContent = index === 0 ? (informationSaved ? 'Thông tin đã được lưu' : 'Thông tin, quy mô và giá')
                : index === 1 ? (imagesSaved ? 'Bộ sưu tập đủ hình ảnh tour' : 'Cần đủ 5 ảnh tải thành công')
                : 'Đã hoàn thành ' + itinerary.completed + '/' + itinerary.total + ' ngày';
        });
    };
    const errorBox = page.querySelector('#tour-info-error');
    const parseDate = (value) => {
        const match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(value);
        if (!match) return null;
        const date = new Date(Number(match[3]), Number(match[2]) - 1, Number(match[1]));
        return date.getFullYear() === Number(match[3]) && date.getMonth() === Number(match[2]) - 1 && date.getDate() === Number(match[1]) ? date : null;
    };
    const summary = page.querySelector('.tour-create-sidebar dl');
    [['minGuests', 'Khách tối thiểu'], ['number', 'Khách tối đa'], ['price_adult', 'Giá người lớn'], ['price_child', 'Giá trẻ em'], ['duration', 'Thời lượng']].forEach(([name, label]) => {
        const title = document.createElement('dt');
        title.textContent = label;
        const value = document.createElement('dd');
        value.dataset.tourExtra = name;
        summary.append(title, value);
    });
    const showError = (name, message) => {
        const field = form.elements[name];
        if (!field) return;
        field.setAttribute('aria-invalid', 'true');
        const error = document.createElement('span');
        error.className = 'tour-field-error';
        error.id = 'tour-error-' + name;
        error.textContent = message;
        field.setAttribute('aria-describedby', error.id);
        (name === 'description' ? page.querySelector('#cke_description') || field : field).after(error);
    };
    window.tourCreateStepOne = (context, onSaved) => {
        if (allowAdvance) { allowAdvance = false; return true; }
        if (saving) return false;
        form.querySelectorAll('.tour-field-error').forEach((error) => error.remove());
        form.querySelectorAll('[aria-invalid]').forEach((field) => { field.removeAttribute('aria-invalid'); field.removeAttribute('aria-describedby'); });
        errorBox.hidden = true;
        const editor = window.CKEDITOR && CKEDITOR.instances.description;
        if (editor) editor.updateElement();
        let invalid = false;
        Array.from(form.elements).forEach((field) => {
            if (!field.willValidate) return;
            if (!field.checkValidity() || (field.required && !field.value.trim())) {
                showError(field.name, 'Vui lòng nhập giá trị hợp lệ cho trường này.');
                invalid = true;
            }
        });
        const description = document.createElement('div');
        description.innerHTML = form.elements.description.value;
        if (!description.textContent.trim()) { showError('description', 'Vui lòng nhập mô tả tour.'); invalid = true; }
        if (Number(form.elements.minGuests.value) > Number(form.elements.number.value)) { showError('minGuests', 'Số khách tối thiểu không được lớn hơn số khách tối đa.'); invalid = true; }
        const start = parseDate(form.elements.start_date.value);
        const end = parseDate(form.elements.end_date.value);
        if (!start) { showError('start_date', 'Nhập ngày hợp lệ theo dd/mm/yyyy.'); invalid = true; }
        if (!end || (start && end < start)) { showError('end_date', 'Ngày kết thúc phải hợp lệ và không trước ngày khởi hành.'); invalid = true; }
        if (invalid) {
            const first = form.querySelector('[aria-invalid]');
            first.scrollIntoView({block: 'center'});
            if (first.name === 'description' && editor) editor.focus(); else first.focus();
            return false;
        }
        saving = true;
        const submittedInformation = informationSnapshot();
        window.refreshTourStepLabels();
        page.classList.add('tour-info-saving');
        form.setAttribute('aria-busy', 'true');
        window.jQuery.ajax({
            type: 'POST', url: form.action, data: window.jQuery(form).serialize(),
            success: (response) => {
                if (!response.success) { errorBox.textContent = 'Không thể lưu thông tin tour. Vui lòng thử lại.'; errorBox.hidden = false; return; }
                form.elements.tourId.value = response.tourId;
                savedInformation = submittedInformation;
                page.querySelectorAll('.hiddenTourId').forEach((field) => { field.value = response.tourId; });
                onSaved(response.tourId);
                if (informationSnapshot() !== savedInformation) {
                    errorBox.textContent = 'Thông tin vừa thay đổi. Vui lòng bấm tiếp tục để lưu lại.';
                    errorBox.hidden = false;
                    return;
                }
                window.jQuery(document).trigger('dataUpdated', [Math.round((end - start) / 86400000) + 1]);
                refresh();
                allowAdvance = true;
                window.jQuery(page.querySelector('#wizard')).smartWizard('goForward');
            },
            error: (xhr) => {
                Object.entries(xhr.responseJSON?.errors || {}).forEach(([name, messages]) => showError(name, messages[0]));
                errorBox.textContent = 'Chưa lưu được thông tin. Kiểm tra các trường bên dưới rồi thử lại.';
                errorBox.hidden = false;
                errorBox.scrollIntoView({block: 'center'});
            },
            complete: () => { saving = false; page.classList.remove('tour-info-saving'); form.removeAttribute('aria-busy'); window.refreshTourStepLabels(); }
        });
        return false;
    };
    form.addEventListener('submit', (event) => { event.preventDefault(); window.jQuery(page.querySelector('#wizard')).smartWizard('goForward'); });
    const refresh = () => {
        window.refreshTourStepLabels();
        const valueOf = (name) => form.elements[name].value.trim();
        const integerAtLeast = (name, minimum) => valueOf(name) !== '' && Number.isSafeInteger(Number(valueOf(name))) && Number(valueOf(name)) >= minimum;
        const editor = window.CKEDITOR && window.CKEDITOR.instances.description;
        const description = document.createElement('div');
        description.innerHTML = editor ? editor.getData() : valueOf('description');
        const start = parseDate(valueOf('start_date'));
        const end = parseDate(valueOf('end_date'));
        const criteria = {
            basic: valueOf('name').length > 0 && valueOf('name').length <= 255 && valueOf('destination').length > 0 && valueOf('destination').length <= 255 && ['b', 't', 'n'].includes(valueOf('domain')),
            pickup: valueOf('pickup_point').length > 0 && valueOf('pickup_point').length <= 255,
            description: description.textContent.trim().length > 0,
            guests: integerAtLeast('minGuests', 1) && integerAtLeast('number', 1) && Number(valueOf('number')) <= 200 && Number(valueOf('minGuests')) <= Number(valueOf('number')),
            prices: integerAtLeast('price_adult', 1) && integerAtLeast('price_child', 0),
            dates: Boolean(start && end && end >= start)
        };
        page.querySelectorAll('[data-tour-criterion]').forEach((item) => {
            const passed = criteria[item.dataset.tourCriterion];
            item.classList.toggle('is-complete', passed);
            item.querySelector('.tour-criterion-icon').textContent = passed ? '✓' : '○';
            item.querySelector('[data-criterion-status]').textContent = passed ? 'Đã đạt' : 'Chưa đạt';
        });
        const progress = page.querySelector('#tour-checklist-progress');
        const progressText = 'Đã đạt ' + Object.values(criteria).filter(Boolean).length + '/6 tiêu chí';
        if (progress.textContent !== progressText) progress.textContent = progressText;
        page.querySelectorAll('[data-price-preview]').forEach((output) => {
            const value = form.elements[output.dataset.pricePreview].value;
            output.textContent = value !== '' && Number.isFinite(Number(value))
                ? (output.dataset.priceLabel || 'Xem trước') + ': ' + new Intl.NumberFormat('vi-VN').format(Number(value)) + ' đ' : 'Chưa nhập giá';
        });
        page.querySelectorAll('[data-tour-preview]').forEach((output) => {
            output.textContent = form.elements[output.dataset.tourPreview].value.trim() || 'Chưa nhập';
        });
        page.querySelectorAll('[data-tour-extra]').forEach((output) => {
            const name = output.dataset.tourExtra;
            if (name === 'duration') {
                const start = parseDate(form.elements.start_date.value);
                const end = parseDate(form.elements.end_date.value);
                const nights = start && end ? Math.round((end - start) / 86400000) : -1;
                output.textContent = nights >= 0 ? (nights + 1) + ' ngày ' + nights + ' đêm' : 'Chưa xác định';
            } else {
                const value = form.elements[name].value;
                output.textContent = value === '' ? 'Chưa nhập' : new Intl.NumberFormat('vi-VN').format(Number(value)) + (name.startsWith('price') ? ' đ' : ' khách');
            }
        });
    };
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    window.jQuery(form).on('dp.change change', '#start_date, #end_date', refresh);
    window.jQuery(refresh);
    window.jQuery(() => {
        const editor = window.CKEDITOR && window.CKEDITOR.instances.description;
        if (editor) {
            ['change', 'instanceReady', 'dataReady', 'mode'].forEach((event) => editor.on(event, refresh));
            refresh();
        }
    });
    refresh();
    window.addEventListener('load', () => {
        const wizard = page.querySelector('#wizard');
        const previous = wizard.querySelector('.buttonPrevious');
        const next = wizard.querySelector('.buttonNext');
        const finish = wizard.querySelector('.buttonFinish');
        if (previous) previous.textContent = 'Quay lại';
        if (next) next.textContent = 'Tiếp tục →';
        if (finish) finish.textContent = 'Hoàn tất tạo tour';
        const syncStep = () => {
            const first = wizard.querySelector('.wizard_steps a[href="#step-1"]').classList.contains('selected');
            page.classList.toggle('tour-info-active', first);
            if (next) next.textContent = first ? 'Tiếp tục: Hình ảnh →' : 'Tiếp tục →';
            if (previous) previous.style.display = first ? 'none' : '';
            wizard.querySelectorAll('.wizard_steps a').forEach((anchor, index) => {
                if (anchor.classList.contains('selected')) anchor.setAttribute('aria-current', 'step');
                else anchor.removeAttribute('aria-current');
            });
            window.refreshTourStepLabels();
            if (window.refreshTourImages) window.refreshTourImages();
            if (window.refreshTourItinerary) window.refreshTourItinerary();
        };
        new MutationObserver(syncStep).observe(wizard.querySelector('.wizard_steps'), {subtree: true, attributes: true, attributeFilter: ['class']});
        syncStep();
        const dropzone = page.querySelector('#myDropzone').dropzone;
        if (!dropzone) return;
        const update = () => {
            syncStep();
            const uploaded = dropzone.files.filter((file) => file.status === 'success').length;
            const failed = dropzone.files.filter((file) => file.status === 'error').length;
            page.querySelector('#tour-image-progress').textContent = 'Đã tải thành công ' + uploaded + '/5 ảnh' + (failed ? ' · ' + failed + ' ảnh lỗi' : '');
        };
        ['success', 'error', 'removedfile', 'addedfile', 'complete'].forEach((event) => dropzone.on(event, update));
        update();
    });
})();
