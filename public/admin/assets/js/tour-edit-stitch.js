(() => {
    const modal = document.querySelector('#edit-tour-modal');
    if (!modal) return;
    const form = modal.querySelector('#form-step1');
    let baseline = null;
    const snapshot = () => JSON.stringify(['name', 'destination', 'domain', 'pickup_point', 'minGuests', 'number', 'price_adult', 'price_child', 'start_date', 'end_date', 'description'].map(name => [name, name === 'description' ? window.CKEDITOR.instances.description.getData().replace(/\r\n/g, '\n').trim() : form.elements[name].value]));
    const isDirty = () => baseline !== null && snapshot() !== baseline;
    window.tourEditInformationLoading = () => {
        baseline = null;
        modal.querySelectorAll('.wizard_steps a').forEach(link => { delete link.dataset.reviewed; });
    };
    window.tourEditInformationSaved = () => { baseline = null; };
    const date = value => {
        const parts = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(value);
        if (!parts) return null;
        const result = new Date(+parts[3], +parts[2] - 1, +parts[1]);
        return result.getDate() === +parts[1] && result.getMonth() === +parts[2] - 1 && result.getFullYear() === +parts[3] ? result : null;
    };
    const refresh = () => {
        if (baseline === null) return;
        modal.querySelectorAll('[data-edit-preview]').forEach(output => { output.textContent = form.elements[output.dataset.editPreview].value || 'Chưa nhập'; });
        modal.querySelectorAll('[data-edit-price]').forEach(output => {
            const value = form.elements[output.dataset.editPrice].value;
            output.textContent = value !== '' ? (output.tagName === 'OUTPUT' ? 'Xem trước: ' : '') + new Intl.NumberFormat('vi-VN').format(Number(value)) + ' đ' : 'Chưa nhập giá';
        });
        const start = date(form.elements.start_date.value);
        const end = date(form.elements.end_date.value);
        const nights = start && end && end >= start ? Math.round((end - start) / 86400000) : null;
        modal.querySelectorAll('[data-edit-duration]').forEach(output => { output.textContent = nights !== null ? (nights + 1) + ' ngày ' + nights + ' đêm' : 'Chưa xác định'; });
        modal.querySelector('#tour-edit-guests').textContent = form.elements.minGuests.value + ' – ' + form.elements.number.value + ' khách';
        const durationInName = /(\d+)\s*N\s*(\d+)\s*[ĐD]/i.exec(form.elements.name.value);
        const warning = modal.querySelector('#tour-edit-duration-warning');
        warning.hidden = nights === null || !durationInName || (Number(durationInName[1]) === nights + 1 && Number(durationInName[2]) === nights);
        if (!warning.hidden) warning.textContent = 'Tên tour ghi ' + durationInName[0] + ' nhưng thời gian đã chọn là ' + (nights + 1) + ' ngày ' + nights + ' đêm. Vui lòng kiểm tra lại; hệ thống không tự đổi tên tour.';
        const dirty = isDirty();
        const status = modal.querySelector('#tour-edit-dirty');
        status.classList.toggle('is-dirty', dirty);
        status.textContent = dirty ? 'Có thay đổi chưa lưu' : 'Thông tin hiện có của tour';
    };
    window.tourEditInformationLoaded = response => {
        baseline = snapshot();
        modal.querySelector('#tour-edit-code').textContent = '#TOUR-' + response.tour.tourId;
        modal.querySelector('#tour-edit-availability').textContent = Number(response.tour.availability) === 1 ? 'Đang mở đặt' : 'Ngừng mở đặt';
        const photo = modal.querySelector('#tour-edit-photo');
        photo.hidden = !response.images.length;
        photo.onerror = () => { photo.hidden = true; };
        if (response.images.length) photo.src = '/admin/assets/images/gallery-tours/' + encodeURIComponent(response.images[0].imageURL);
        refresh();
        sync();
    };
    window.validateTourEditInformation = () => {
        const editor = window.CKEDITOR.instances.description;
        editor.updateElement();
        const min = form.elements.minGuests;
        min.setCustomValidity(Number(min.value) > Number(form.elements.number.value) ? 'Số khách tối thiểu không được lớn hơn số tối đa.' : '');
        const start = date(form.elements.start_date.value);
        const end = date(form.elements.end_date.value);
        form.elements.start_date.setCustomValidity(start ? '' : 'Nhập ngày hợp lệ theo dd/mm/yyyy.');
        form.elements.end_date.setCustomValidity(end && start && end >= start ? '' : 'Ngày kết thúc phải hợp lệ và không trước ngày khởi hành.');
        const invalid = Array.from(form.elements).find(field => field.name !== 'description' && field.willValidate && !field.checkValidity());
        if (invalid) { invalid.reportValidity(); return false; }
        const content = document.createElement('div');
        content.innerHTML = editor.getData();
        if (!content.textContent.trim()) { toastr.error('Vui lòng nhập mô tả tour.'); editor.focus(); return false; }
        return true;
    };
    const sync = () => {
        const wizard = modal.querySelector('#wizard');
        const first = wizard.querySelector('.wizard_steps a[href="#step-1"]').classList.contains('selected');
        const last = wizard.querySelector('.wizard_steps a[href="#step-3"]').classList.contains('selected');
        modal.classList.toggle('edit-itinerary-active', last);
        wizard.querySelectorAll('.wizard_steps a').forEach((link, index) => {
            const selected = link.classList.contains('selected');
            if (selected) link.dataset.reviewed = 'true';
            link.dataset.reviewState = selected ? 'current' : link.dataset.reviewed ? 'visited' : 'pending';
            link.querySelector('.step_no').textContent = String(index + 1);
            if (selected) link.setAttribute('aria-current', 'step');
            else link.removeAttribute('aria-current');
        });
        modal.classList.toggle('edit-info-active', first);
        const previous = wizard.querySelector('.buttonPrevious');
        if (previous) previous.textContent = last ? '← Quay lại: Hình ảnh' : '← Quay lại: Thông tin tour';
        const next = wizard.querySelector('.buttonNext');
        if (next) next.textContent = first ? 'Tiếp tục: Hình ảnh →' : 'Tiếp tục →';
        if (window.refreshTourEditImages) window.refreshTourEditImages();
        const finish = wizard.querySelector('.buttonFinish');
        if (finish) finish.textContent = 'Lưu thay đổi';
        if (window.refreshTourEditItinerary) window.refreshTourEditItinerary();
        const bar = wizard.querySelector('.actionBar');
        if (bar && !bar.querySelector('.tour-edit-cancel')) {
            const cancel = document.createElement('a');
            cancel.href = '#';
            cancel.className = 'tour-edit-cancel';
            cancel.textContent = '← Hủy chỉnh sửa';
            cancel.addEventListener('click', event => { event.preventDefault(); window.jQuery(modal).modal('hide'); });
            bar.append(cancel);
        }
    };
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    window.jQuery(form).on('change dp.change', '#start_date, #end_date', refresh);
    window.jQuery(modal).on('hide.bs.modal', event => {
        if (isDirty() && !window.confirm('Thông tin tour có thay đổi chưa lưu. Bạn muốn đóng và bỏ các thay đổi này?')) event.preventDefault();
    });
    window.jQuery(modal).on('hidden.bs.modal', () => { baseline = null; });
    window.addEventListener('beforeunload', event => {
        if (isDirty()) { event.preventDefault(); event.returnValue = ''; }
    });
    window.jQuery(() => {
        const editor = window.CKEDITOR.instances.description;
        ['change', 'dataReady'].forEach(event => editor.on(event, refresh));
        new MutationObserver(sync).observe(modal.querySelector('.wizard_steps'), {subtree: true, attributes: true, attributeFilter: ['class']});
    });
})();

(() => {
    const modal = document.querySelector('#edit-tour-modal');
    if (!modal) return;
    window.refreshTourEditItinerary = () => {
        const step = modal.querySelector('#step-3');
        const entries = [...step.querySelectorAll('.timeline-entry')];
        let progress = step.querySelector('.edit-itinerary-progress');
        if (!progress) {
            progress = document.createElement('div');
            progress.className = 'edit-itinerary-progress';
            progress.setAttribute('aria-live', 'polite');
            step.prepend(progress);
        }
        const complete = entries.filter((entry, index) => {
            let toggle = entry.querySelector('.edit-day-toggle');
            if (!toggle) {
                toggle = document.createElement('button');
                toggle.type = 'button';
                toggle.className = 'edit-day-toggle';
                entry.prepend(toggle);
                entry.classList.toggle('edit-day-collapsed', index > 0);
                toggle.addEventListener('click', () => {
                    entry.classList.toggle('edit-day-collapsed');
                    window.refreshTourEditItinerary();
                });
            }
            const textarea = entry.querySelector('textarea');
            const editor = window.CKEDITOR.instances[textarea.id];
            const content = document.createElement('div');
            content.innerHTML = editor ? editor.getData() : textarea.value;
            const valid = Boolean(entry.querySelector('input').value.trim() && content.textContent.replace(/\u00a0/g, ' ').trim());
            entry.classList.toggle('itinerary-complete', valid);
            const expanded = !entry.classList.contains('edit-day-collapsed');
            toggle.setAttribute('aria-expanded', String(expanded));
            toggle.textContent = 'Ngày ' + (index + 1) + ' · ' + (valid ? 'Đã nhập đủ' : 'Chưa đủ nội dung') + ' — ' + (entry.querySelector('input').value.trim() || 'Chưa nhập tiêu đề') + (expanded ? ' −' : ' +');
            return valid;
        }).length;
        const ready = entries.length > 0 && complete === entries.length && modal.querySelector('#edit-image-count').classList.contains('is-ready');
        progress.textContent = 'Lịch trình từng ngày — Đã nhập đủ nội dung ' + complete + '/' + entries.length + ' ngày. ' + (ready ? 'Trạng thái mở đặt được giữ nguyên khi lưu.' : 'Cần hoàn thành tất cả ngày lịch trình và đủ 5 ảnh hợp lệ.');
        let review = step.querySelector('.edit-itinerary-review');
        if (!review) {
            review = document.createElement('div');
            review.className = 'tour-edit-notice edit-itinerary-review';
            progress.after(review);
        }
        const durationWarning = modal.querySelector('#tour-edit-duration-warning');
        review.textContent = (durationWarning && !durationWarning.hidden ? durationWarning.textContent + ' ' : '') + 'Đối chiếu địa điểm và nội dung từng ngày với tên tour, điểm đến trước khi lưu. “Đã nhập đủ” chỉ kiểm tra có tiêu đề và nội dung, không xác nhận nội dung chính xác.';
        const finish = modal.querySelector('.buttonFinish');
        if (finish) {
            finish.classList.toggle('edit-save-blocked', !ready);
            finish.setAttribute('aria-disabled', String(!ready));
        }
        return ready;
    };
    modal.querySelector('#step-3').addEventListener('input', window.refreshTourEditItinerary);
})();

(() => {
    const modal = document.querySelector('#edit-tour-modal');
    if (!modal) return;
    window.setupTourEditImages = zone => {
        window.refreshTourEditImages = () => {
            const files = zone.files;
            const successful = files.filter(file => file.status === Dropzone.SUCCESS && file.serverFilename);
            const ready = files.length === 5 && successful.length === 5 && new Set(successful.map(file => file.serverFilename)).size === 5;
            const count = modal.querySelector('#edit-image-count');
            count.textContent = 'Đã sẵn sàng ' + successful.length + '/5 ảnh';
            count.classList.toggle('is-ready', ready);
            if (window.refreshTourEditItinerary) window.refreshTourEditItinerary();
            files.forEach(file => {
                const preview = file.previewElement;
                if (!preview) return;
                const status = preview.querySelector('.edit-image-status');
                const size = preview.querySelector('[data-dz-size]');
                if (size) size.hidden = Boolean(file.url && !file.size);
                status.textContent = file.status === Dropzone.ERROR ? 'Tải thất bại — xóa ảnh và chọn lại' : file.serverFilename ? (file.url ? '✓ Ảnh hiện có' : '✓ Đã tải thành công') : 'Đang tải ảnh…';
                preview.classList.toggle('image-ready', Boolean(file.serverFilename));
            });
            const active = modal.querySelector('.wizard_steps a[href="#step-2"]').classList.contains('selected');
            modal.classList.toggle('edit-images-active', active);
            const next = modal.querySelector('.buttonNext');
            if (next) {
                next.classList.toggle('edit-images-blocked', active && !ready);
                next.setAttribute('aria-disabled', String(active && !ready));
                if (active) next.textContent = 'Tiếp tục: Lịch trình →';
            }
        };
        ['addedfile', 'removedfile', 'success', 'error', 'complete', 'queuecomplete'].forEach(event => zone.on(event, () => setTimeout(window.refreshTourEditImages, 0)));
    };
    modal.addEventListener('click', event => {
        if (event.target.closest('.edit-images-blocked')) {
            event.preventDefault();
            event.stopImmediatePropagation();
            toastr.warning('Cần đủ 5 ảnh tải thành công để tiếp tục.');
        }
    }, true);
})();
