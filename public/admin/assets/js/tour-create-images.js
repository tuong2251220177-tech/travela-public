(() => {
    const page = document.querySelector('.tour-create-page');
    if (!page) return;
    Dropzone.autoDiscover = false;
    window.jQuery(() => {
        const form = page.querySelector('#myDropzone');
        const wizard = page.querySelector('#wizard');
        const feedback = page.querySelector('#tour-image-feedback');
        const tourId = () => page.querySelector('#form-step1').elements.tourId.value;
        const csrf = form.querySelector('[name="_token"]').value;
        const previewTemplate = `<article class="dz-preview dz-file-preview tour-image-card">
            <div class="tour-image-thumbnail"><img data-dz-thumbnail alt="Ảnh tour đã chọn"></div>
            <strong class="tour-image-number"></strong>
            <strong class="tour-image-name" data-dz-name></strong><span class="tour-image-size" data-dz-size></span>
            <p class="tour-image-state" role="status">Chờ tải</p>
            <progress class="tour-image-upload-progress" max="100" value="0" aria-label="Tiến độ tải ảnh"></progress>
            <p class="tour-image-error" data-dz-errormessage></p>
            <div class="tour-image-actions"><button type="button" data-image-cover disabled>Đặt làm ảnh đại diện</button><button type="button" data-image-retry hidden>Thử lại</button><button type="button" data-image-remove>Xóa ảnh</button></div>
        </article>`;
        const uploader = new Dropzone(form, {
            url: form.action, paramName: 'image', method: 'post', maxFiles: 5, maxFilesize: 10,
            acceptedFiles: 'image/jpeg,image/png,image/webp', parallelUploads: 1,
            previewsContainer: '#tour-image-previews', clickable: '#tour-image-choose',
            previewTemplate, headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            dictFileTooBig: 'Ảnh vượt quá 10 MB. Vui lòng chọn ảnh nhỏ hơn.',
            dictInvalidFileType: 'Chỉ chấp nhận ảnh JPG, PNG hoặc WebP.',
            dictMaxFilesExceeded: 'Chỉ chọn tối đa 5 ảnh. Hãy xóa ảnh trước khi thêm.',
            dictResponseError: 'Không tải được ảnh. Vui lòng thử lại.',
            accept(file, done) {
                if (!tourId()) done('Vui lòng lưu thông tin ở bước 1 trước khi tải ảnh.');
                else done();
            }
        });
        const busy = (file) => file.status === Dropzone.UPLOADING || file.status === Dropzone.QUEUED || file.removing;
        window.tourImagesReady = () => uploader.files.length === 5 && uploader.files.every(file => file.status === Dropzone.SUCCESS && file.savedName && !file.removing);
        window.refreshTourImages = () => {
            if (window.refreshTourStepLabels) window.refreshTourStepLabels();
            const files = uploader.files;
            if (!files.some(file => file.savedName && file.savedName === window.tourCoverImage && !file.removing)) {
                window.tourCoverImage = files.find(file => file.savedName && !file.removing)?.savedName || '';
            }
            const saved = files.filter(file => file.status === Dropzone.SUCCESS && file.savedName).length;
            const complete = window.tourImagesReady();
            page.classList.toggle('tour-images-complete', complete);
            page.querySelector('#tour-image-choose').textContent = complete ? 'Đã đủ 5 ảnh — xóa một ảnh bên dưới nếu muốn thay thế' : 'Kéo thả ảnh vào đây hoặc bấm để chọn tệp';
            page.querySelector('#tour-image-choose').disabled = complete;
            page.querySelector('#tour-image-progress').textContent = 'Đã tải thành công ' + saved + '/5 ảnh';
            const current = window.jQuery(wizard).smartWizard('currentStep');
            const next = wizard.querySelector('.buttonNext');
            const finish = wizard.querySelector('.buttonFinish');
            const previous = wizard.querySelector('.buttonPrevious');
            page.classList.toggle('tour-images-active', current === 2);
            if (finish) finish.style.setProperty('display', current === 3 ? '' : 'none', 'important');
            if (next) {
                next.style.display = current === 3 ? 'none' : '';
                const blocked = current === 2 && !window.tourImagesReady();
                next.setAttribute('aria-disabled', String(blocked));
                next.classList.toggle('tour-images-blocked', blocked);
                if (current === 2) next.textContent = 'Tiếp tục: Lịch trình →';
            }
            if (previous && current === 2) {
                previous.textContent = '← Quay lại: Thông tin tour';
                previous.style.display = 'inline-flex';
                previous.classList.remove('buttonDisabled');
                previous.setAttribute('aria-disabled', 'false');
            }
            if (window.refreshTourItinerary) window.refreshTourItinerary();
            files.forEach((file, index) => {
                if (!file.previewElement) return;
                file.previewElement.querySelector('.tour-image-number').textContent = 'Ảnh ' + (index + 1);
                file.previewElement.querySelector('.tour-image-name').title = file.name;
                const coverButton = file.previewElement.querySelector('[data-image-cover]');
                const selected = Boolean(file.savedName && file.savedName === window.tourCoverImage);
                coverButton.disabled = !file.savedName || busy(file);
                coverButton.textContent = selected ? '✓ Ảnh đại diện' : 'Đặt làm ảnh đại diện';
                coverButton.setAttribute('aria-pressed', String(selected));
                file.previewElement.querySelector('progress').hidden = file.status === Dropzone.SUCCESS && Boolean(file.savedName);
                file.previewElement.querySelector('[data-image-remove]').disabled = busy(file);
                file.previewElement.querySelector('[data-image-retry]').hidden = file.status !== Dropzone.ERROR || file.accepted !== true || Boolean(file.removing);
            });
        };
        const state = (file, text) => {
            if (file.previewElement) file.previewElement.querySelector('.tour-image-state').textContent = text;
        };
        uploader.on('addedfile', file => {
            file.uploadKey = crypto.randomUUID();
            file.previewElement.querySelector('[data-image-cover]').addEventListener('click', () => {
                if (!file.savedName || busy(file)) return;
                window.tourCoverImage = file.savedName;
                window.refreshTourImages();
            });
            file.previewElement.querySelector('[data-image-retry]').addEventListener('click', () => {
                if (file.status !== Dropzone.ERROR || file.accepted !== true || file.removing) return;
                file.previewElement.classList.remove('dz-error');
                file.previewElement.querySelector('[data-dz-errormessage]').textContent = '';
                file.status = Dropzone.ADDED;
                state(file, 'Chờ tải lại');
                uploader.enqueueFile(file);
                window.refreshTourImages();
            });
            file.previewElement.querySelector('[data-image-remove]').addEventListener('click', async () => {
                if (busy(file)) return;
                if (!file.sent) { uploader.removeFile(file); return; }
                file.removing = true;
                window.refreshTourImages();
                try {
                    const response = await fetch(form.dataset.removeUrl, {
                        method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
                        body: JSON.stringify({tourId: tourId(), upload_key: file.uploadKey})
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) throw new Error(result.message || 'Chưa xóa được ảnh.');
                    uploader.removeFile(file);
                } catch (error) {
                    feedback.textContent = 'Chưa xóa được ảnh trên máy chủ. Vui lòng thử lại.';
                } finally {
                    file.removing = false;
                    window.refreshTourImages();
                }
            });
            window.refreshTourImages();
        });
        uploader.on('sending', (file, xhr, data) => {
            file.sent = true;
            data.append('tourId', tourId());
            data.append('upload_key', file.uploadKey);
            state(file, 'Đang tải 0%');
            feedback.textContent = '';
            window.refreshTourImages();
        });
        uploader.on('uploadprogress', (file, progress) => {
            file.previewElement.querySelector('progress').value = progress;
            state(file, progress >= 100 ? 'Đang lưu trên máy chủ…' : 'Đang tải ' + Math.round(progress) + '%');
        });
        uploader.on('success', (file, response) => {
            if (!response || response.success !== true || !response.data?.filename) {
                file.status = Dropzone.ERROR;
                uploader.emit('error', file, 'Máy chủ chưa xác nhận lưu ảnh. Vui lòng thử lại.');
                return;
            }
            file.savedName = response.data.filename;
            state(file, '✓ Đã tải thành công');
            window.refreshTourImages();
        });
        uploader.on('error', (file, response) => {
            const message = typeof response === 'string' ? response : response?.errors?.image?.[0] || response?.message || 'Tải ảnh thất bại. Vui lòng thử lại.';
            file.previewElement.querySelector('[data-dz-errormessage]').textContent = message;
            state(file, 'Tải ảnh thất bại');
            window.refreshTourImages();
        });
        ['complete', 'removedfile', 'queuecomplete'].forEach(event => uploader.on(event, window.refreshTourImages));
        page.querySelector('#tour-images-edit-info').addEventListener('click', () => window.jQuery(wizard).smartWizard('goToStep', 1));
        document.addEventListener('click', event => {
            const next = event.target.closest('.tour-create-page .buttonNext');
            if (next && window.jQuery(wizard).smartWizard('currentStep') === 2 && !window.tourImagesReady()) {
                event.preventDefault();
                event.stopImmediatePropagation();
                feedback.textContent = 'Cần tải thành công đủ 5 ảnh trước khi tiếp tục.';
            }
        }, true);
        window.addEventListener('beforeunload', event => {
            if (uploader.files.some(busy)) { event.preventDefault(); event.returnValue = ''; }
        });
        window.refreshTourImages();
    });
})();
