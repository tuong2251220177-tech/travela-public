(() => {
    const page = document.querySelector('.tour-create-page');
    if (!page) return;
    window.jQuery(() => {
        const form = page.querySelector('#timeline-form');
        const info = page.querySelector('#form-step1');
        const wizard = page.querySelector('#wizard');
        const container = page.querySelector('#tour-itinerary-days');
        const errors = page.querySelector('#tour-itinerary-errors');
        const entries = [];
        let dayCount = 0;
        let saving = false;
        let imageSignature = '';
        let missingSignature = null;
        const plainText = (html) => {
            const element = document.createElement('div');
            element.innerHTML = html;
            return element.textContent.trim();
        };
        const content = (entry) => window.CKEDITOR.instances[entry.textarea.id]?.getData() ?? entry.textarea.value;
        const complete = (entry) => entry.title.value.trim().length > 0 && entry.title.value.trim().length <= 255 && plainText(content(entry)).length > 0;
        const activeEntries = () => entries.slice(0, dayCount);
        window.tourItineraryProgress = () => ({completed: activeEntries().filter(complete).length, total: dayCount, saving});
        const readyToFinish = () => !saving && dayCount > 0 && activeEntries().length === dayCount && activeEntries().every(complete) && Boolean(window.tourImagesReady?.());
        const finishHint = document.createElement('p');
        finishHint.id = 'tour-itinerary-finish-hint';
        finishHint.setAttribute('role', 'status');
        finishHint.setAttribute('aria-live', 'polite');
        wizard.querySelector('.actionBar').append(finishHint);
        const ensureEditor = (entry) => {
            if (window.CKEDITOR.instances[entry.textarea.id]) return;
            const editor = window.CKEDITOR.replace(entry.textarea.id, {
                toolbar: [
                    {name: 'basicstyles', items: ['Bold', 'Italic', 'RemoveFormat']},
                    {name: 'paragraph', items: ['NumberedList', 'BulletedList', 'Blockquote']},
                    {name: 'links', items: ['Link', 'Unlink']},
                    {name: 'insert', items: ['Image', 'Table']},
                    {name: 'styles', items: ['Format']},
                    {name: 'tools', items: ['Maximize']}
                ],
                contentsCss: ['/admin/assets/css/tour-create-editor.css'], height: 260,
                filebrowserImageUploadUrl: window.itineraryUploadUrl, filebrowserUploadMethod: 'xhr'
            });
            ['change', 'dataReady', 'instanceReady', 'mode'].forEach(event => editor.on(event, () => window.refreshTourItinerary()));
        };
        const makeDay = (number) => {
            const card = document.createElement('details');
            card.className = 'tour-itinerary-day';
            card.innerHTML = `<summary><span class="tour-itinerary-day-number">${number}</span><span class="tour-itinerary-day-heading"><strong>Ngày ${number} <span class="tour-itinerary-date"></span></strong><span class="tour-itinerary-day-preview">Chưa nhập tiêu đề</span></span><span class="tour-itinerary-status">Chưa đủ</span></summary>
                <div class="tour-itinerary-day-body"><label for="day-${number}">Tiêu đề ngày ${number} <span>*</span></label><input class="form-control" id="day-${number}" name="day-${number}" maxlength="255" placeholder="Ví dụ: Đón khách – Tham quan – Nghỉ đêm">
                <label for="itinerary-${number}">Chi tiết lịch trình <span>*</span></label><p class="tour-create-help">Mô tả các hoạt động, điểm tham quan và thời gian dự kiến. Có thể chèn ảnh hoặc liên kết vào nội dung.</p>
                <textarea id="itinerary-${number}" name="itinerary-${number}" rows="10"></textarea><p class="tour-itinerary-field-error" hidden>Nhập đủ tiêu đề và nội dung cho ngày này.</p></div>`;
            container.append(card);
            const entry = {card, title: card.querySelector('input'), textarea: card.querySelector('textarea')};
            entries.push(entry);
            entry.title.addEventListener('input', () => window.refreshTourItinerary());
            entry.textarea.addEventListener('input', () => window.refreshTourItinerary());
            card.addEventListener('toggle', () => { if (card.open) ensureEditor(entry); });
            return entry;
        };
        const dateForDay = (number) => {
            const parts = info.elements.start_date.value.split('/').map(Number);
            const date = new Date(parts[2], parts[1] - 1, parts[0] + number - 1);
            return new Intl.DateTimeFormat('vi-VN').format(date);
        };
        window.refreshTourItinerary = () => {
            if (window.refreshTourStepLabels) window.refreshTourStepLabels();
            const current = window.jQuery(wizard).smartWizard('currentStep');
            page.classList.toggle('tour-itinerary-active', current === 3);
            page.classList.toggle('tour-itinerary-saving', saving);
            const completed = activeEntries().filter(complete).length;
            const count = page.querySelector('#tour-itinerary-count');
            const label = 'Đã nhập ' + completed + '/' + dayCount + ' ngày';
            if (count.textContent !== label) count.textContent = label;
            const progress = page.querySelector('#tour-itinerary-progress');
            progress.max = dayCount || 1;
            progress.value = completed;
            const percent = dayCount > 0 ? Math.round(completed / dayCount * 100) : 0;
            page.querySelector('#tour-itinerary-percent').textContent = percent + '%';
            const missingDays = activeEntries().map((entry, index) => complete(entry) ? null : index).filter(index => index !== null);
            const signature = JSON.stringify([dayCount, missingDays]);
            const missing = page.querySelector('#tour-itinerary-missing');
            if (signature !== missingSignature) {
                missing.replaceChildren();
                const label = document.createElement('span');
                label.textContent = missingDays.length ? 'Còn thiếu: ' : dayCount > 0 ? 'Đã nhập đủ lịch trình' : 'Chưa xác định số ngày';
                missing.append(label);
                missingDays.forEach(index => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = 'Ngày ' + (index + 1);
                    button.setAttribute('aria-label', 'Mở lịch trình còn thiếu của ngày ' + (index + 1));
                    button.addEventListener('click', () => {
                        const entry = entries[index];
                        entry.card.open = true;
                        ensureEditor(entry);
                        entry.card.scrollIntoView({behavior: 'smooth', block: 'center'});
                        if (!entry.title.value.trim()) entry.title.focus({preventScroll: true});
                        else {
                            const editor = window.CKEDITOR.instances[entry.textarea.id];
                            if (editor.status === 'ready') editor.focus();
                            else editor.once('instanceReady', () => editor.focus());
                        }
                    });
                    missing.append(button);
                });
                missingSignature = signature;
            }
            missing.querySelectorAll('button').forEach(button => { button.disabled = saving; });
            activeEntries().forEach(entry => {
                const valid = complete(entry);
                entry.title.disabled = saving;
                const editor = window.CKEDITOR.instances[entry.textarea.id];
                if (editor && editor.status === 'ready' && editor.readOnly !== saving) editor.setReadOnly(saving);
                entry.card.classList.toggle('is-complete', valid);
                entry.card.querySelector('.tour-itinerary-status').textContent = valid ? '✓ Đã đủ' : 'Chưa đủ';
                entry.card.querySelector('.tour-itinerary-day-preview').textContent = entry.title.value.trim() || 'Chưa nhập tiêu đề';
                if (valid) {
                    entry.card.querySelector('.tour-itinerary-field-error').hidden = true;
                    entry.title.removeAttribute('aria-invalid');
                }
            });
            const next = wizard.querySelector('.buttonNext');
            const previous = wizard.querySelector('.buttonPrevious');
            const finish = wizard.querySelector('.buttonFinish');
            finishHint.hidden = current !== 3;
            if (current === 3) {
                const remaining = dayCount - completed;
                const requirements = [];
                if (!dayCount) requirements.push('Cần kiểm tra thời gian tour');
                else if (remaining > 0) requirements.push('Cần hoàn thành ' + remaining + ' ngày lịch trình');
                if (!window.tourImagesReady?.()) requirements.push('Cần tải thành công đủ 5 ảnh');
                const hint = saving ? 'Đang lưu tour, vui lòng chờ…' : requirements.join(' · ');
                if (finishHint.textContent !== hint) finishHint.textContent = hint;
                finishHint.hidden = !hint;
                if (next) next.style.display = 'none';
                if (previous) {
                    previous.style.display = 'inline-flex';
                    previous.textContent = '← Quay lại: Hình ảnh';
                    previous.classList.remove('buttonDisabled');
                    previous.setAttribute('aria-disabled', String(saving));
                }
                if (finish) {
                    finish.textContent = saving ? 'Đang lưu tour…' : 'Hoàn tất tạo tour';
                    const disabled = !readyToFinish();
                    finish.setAttribute('aria-disabled', String(disabled));
                    finish.setAttribute('aria-describedby', finishHint.id);
                    finish.classList.toggle('buttonDisabled', disabled);
                    finish.classList.toggle('tour-finish-disabled', disabled);
                }
            }
            const value = name => info.elements[name].value;
            page.querySelector('#tour-itinerary-duration').textContent = dayCount ? dayCount + ' ngày ' + (dayCount - 1) + ' đêm' : 'Chưa xác định';
            page.querySelector('#tour-itinerary-guests').textContent = value('minGuests') + ' – ' + value('number') + ' khách';
            page.querySelector('#tour-itinerary-adult-price').textContent = new Intl.NumberFormat('vi-VN').format(Number(value('price_adult'))) + ' đ';
            page.querySelector('#tour-itinerary-child-price').textContent = new Intl.NumberFormat('vi-VN').format(Number(value('price_child'))) + ' đ';
            const uploads = page.querySelector('#myDropzone').dropzone;
            const photos = uploads ? uploads.files.filter(file => file.status === 'success' && file.savedName && !file.removing) : [];
            page.querySelector('#tour-itinerary-image-count').textContent = photos.length + '/5 ảnh đã lưu thành công';
            const photoSignature = photos.map(file => file.savedName + ':' + (file.dataURL || '')).join('|');
            if (photoSignature !== imageSignature) {
                const strip = page.querySelector('#tour-itinerary-images');
                strip.replaceChildren();
                photos.forEach((file, index) => {
                    const image = document.createElement('img');
                    image.src = file.dataURL || '/admin/assets/images/gallery-tours/' + encodeURIComponent(file.savedName);
                    image.alt = 'Ảnh tour ' + (index + 1);
                    strip.append(image);
                });
                imageSignature = photoSignature;
            }
        };
        window.jQuery(document).on('dataUpdated.tourItinerary', (event, days) => {
            dayCount = Number(days);
            if (!Number.isSafeInteger(dayCount) || dayCount < 1) { dayCount = 0; return; }
            while (entries.length < dayCount) makeDay(entries.length + 1);
            entries.forEach((entry, index) => {
                entry.card.hidden = index >= dayCount;
                if (index < dayCount) entry.card.querySelector('.tour-itinerary-date').textContent = '· ' + dateForDay(index + 1);
            });
            const notice = page.querySelector('#tour-itinerary-date-notice');
            notice.hidden = entries.length <= dayCount;
            notice.textContent = 'Thời gian tour đã rút ngắn. Các ngày ngoài khoảng mới không được gửi; nội dung vẫn được giữ trong phiên này nếu bạn tăng lại số ngày.';
            entries[0].card.open = true;
            window.refreshTourItinerary();
        });
        const showError = (message) => {
            errors.textContent = message;
            errors.hidden = false;
            errors.focus();
        };
        window.submitTourItinerary = async () => {
            if (!readyToFinish()) {
                window.refreshTourItinerary();
                return false;
            }
            errors.hidden = true;
            if (!dayCount || !window.tourImagesReady?.()) {
                showError('Kiểm tra lại thời gian tour và tải thành công đủ 5 ảnh trước khi hoàn tất.');
                return false;
            }
            const invalid = activeEntries().filter(entry => !complete(entry));
            if (invalid.length) {
                invalid.forEach(entry => {
                    entry.card.open = true;
                    entry.card.querySelector('.tour-itinerary-field-error').hidden = false;
                    entry.title.setAttribute('aria-invalid', 'true');
                });
                showError('Còn ' + invalid.length + ' ngày chưa có đủ tiêu đề và nội dung.');
                invalid[0].title.focus();
                return false;
            }
            const data = new FormData();
            data.append('_token', form.querySelector('[name="_token"]').value);
            data.append('tourId', info.elements.tourId.value);
            data.append('creation_key', info.elements.creation_key.value);
            data.append('cover_image', window.tourCoverImage || '');
            activeEntries().forEach((entry, index) => {
                data.append('day-' + (index + 1), entry.title.value.trim());
                data.append('itinerary-' + (index + 1), content(entry));
            });
            saving = true;
            form.setAttribute('aria-busy', 'true');
            window.refreshTourItinerary();
            try {
                const response = await fetch(form.action, {method: 'POST', headers: {Accept: 'application/json'}, body: data});
                const result = await response.json();
                if (!response.ok || !result.success) {
                    const messages = Object.values(result.errors || {}).flat();
                    throw new Error(messages.join(' ') || result.message || 'Chưa lưu được tour. Vui lòng thử lại.');
                }
                window.location.assign(result.redirect);
            } catch (error) {
                showError(error.message || 'Lỗi kết nối. Nội dung vẫn được giữ, bạn có thể thử lại.');
                saving = false;
                form.removeAttribute('aria-busy');
                window.refreshTourItinerary();
            }
            return false;
        };
        form.addEventListener('submit', event => { event.preventDefault(); window.submitTourItinerary(); });
        document.addEventListener('click', event => {
            if (saving && event.target.closest('.tour-create-page .actionBar, .tour-create-page .wizard_steps')) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);
        window.refreshTourItinerary();
    });
})();
