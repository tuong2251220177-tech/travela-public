(() => {
    const nameInput = document.getElementById('guide-create-name');
    const preview = document.getElementById('guide-username-preview');
    if (nameInput && preview) {
        let timer, revision = 0;
        const hint = document.getElementById('guide-username-hint');
        const suggest = () => {
            clearTimeout(timer);
            const current = ++revision;
            const fullName = nameInput.value.trim();
            preview.value = '';
            hint.textContent = fullName ? 'Đang lấy tên đăng nhập…' : 'Nhập họ tên để xem gợi ý.';
            if (!fullName) return;
            timer = setTimeout(async () => {
                try {
                    const url = new URL(preview.dataset.url, location.href);
                    url.searchParams.set('full_name', fullName);
                    const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                    if (!response.ok) throw new Error('Cannot suggest username');
                    const data = await response.json();
                    if (current !== revision) return;
                    preview.value = data.username;
                    hint.textContent = 'Tên dự kiến. Số thứ tự được chốt khi tạo tài khoản.';
                } catch {
                    if (current === revision) hint.textContent = 'Chưa lấy được gợi ý. Hệ thống vẫn tự sinh tên khi tạo tài khoản.';
                }
            }, 300);
        };
        nameInput.addEventListener('input', suggest);
        suggest();
    }
    const dataNode = document.getElementById('assignment-data');
    if (dataNode) {
        const data = JSON.parse(dataNode.textContent);
        const tourSelect = document.getElementById('assignment-tour');
        const guideSelect = document.getElementById('guide-select');
        const submit = document.getElementById('assignment-submit');
        const date = value => (value || '').slice(0, 10);
        const displayDate = value => date(value).split('-').reverse().join('/') || 'Chưa cập nhật';
        const options = Array.from(guideSelect.options).filter(o => o.value);
        options.forEach(o => o.dataset.label = o.textContent.trim());
        const selectedTour = () => data.tours.find(t => `${t.id}:${t.groupNumber}` === tourSelect.value);
        const existing = t => data.assignments.find(a => String(a.guide_id) === guideSelect.value && a.tour_id == t.id && a.groupNumber == t.groupNumber);
        function updateButton(fill) {
            const t = selectedTour();
            const a = t ? existing(t) : null;
            const assignedGroup = t && data.assignments.find(row => row.tour_id == t.id && row.groupNumber == t.groupNumber);
            const replacingRunning = assignedGroup?.tour_status === 'in_progress' && guideSelect.value && String(assignedGroup.guide_id) !== guideSelect.value;
            const warning = document.getElementById('reassignment-warning');
            if (warning) {
                warning.hidden = !replacingRunning;
                for (const id of ['change-reason', 'confirm-reassignment']) {
                    document.getElementById(id).required = !!replacingRunning;
                    document.getElementById(id).disabled = !replacingRunning;
                }
                if (fill) document.getElementById('confirm-reassignment').checked = false;
                document.getElementById('reassignment-names').textContent = replacingRunning
                    ? `Đoàn đang chạy: đổi từ ${assignedGroup.guide_name} sang ${guideSelect.selectedOptions[0].dataset.title}. Lịch sử điểm danh và sự cố được giữ nguyên.` : '';
            }
            submit.textContent = a ? 'Cập nhật phân công' : assignedGroup ? 'Thay hướng dẫn viên phụ trách' : 'Phân công mới';
            submit.disabled = !t || !guideSelect.value || guideSelect.selectedOptions[0].disabled;
            const selected = guideSelect.selectedOptions[0];
            document.getElementById('assignment-guide-status').textContent = !t ? 'Chọn tour / đoàn trước.'
                : !guideSelect.value ? 'Chọn hướng dẫn viên; các lịch không phù hợp đã được vô hiệu hóa.'
                : selected.disabled ? 'Không thể lưu: ' + selected.textContent
                : a ? 'Đang cập nhật phân công hiện có. Tiến trình chuyến được giữ nguyên.'
                : 'Hướng dẫn viên không trùng lịch phân công hiện có.';
            if (fill) {
                const group = a || (t && data.assignments.find(a => a.tour_id == t.id && a.groupNumber == t.groupNumber));
                document.getElementById('meeting-time').value = (group?.meeting_time || '').slice(0, 5);
                document.getElementById('pickup-phone').value = group?.contact_phone || '';
                document.querySelector('[name="incident_note"]').value = group?.incident_note || '';
            }
        }
        function updateTour(fill) {
            const t = selectedTour();
            document.getElementById('assignment-date').value = date(t?.startDate);
            document.getElementById('assignment-dates').textContent = t ? `${displayDate(t.startDate)} – ${displayDate(t.endDate)}` : 'Chọn đoàn để xem lịch';
            document.getElementById('assignment-point').textContent = t?.pickupPoint || 'Chưa có điểm tập trung';
            document.getElementById('assignment-guests').textContent = t
                ? `${Number(t.confirmed_guests)} khách xác nhận / ${Number(t.registered_guests)} khách đăng ký. Tối thiểu ${Number(t.minGuests)}, tối đa ${Number(t.maxGuests)} khách.`
                : 'Chọn đoàn để xem số khách.';
            guideSelect.disabled = !t;
            const todayString = data.today;
            options.forEach(o => {
                const rows = data.assignments.filter(a => String(a.guide_id) === o.value && a.tour_status !== 'cancelled');
                const same = t && data.assignments.find(a => String(a.guide_id) === o.value && a.tour_id == t.id && a.groupNumber == t.groupNumber);
                const closed = same && ['completed','cancelled'].includes(same.tour_status);
                const conflicts = t ? rows.filter(a => {
                    if (a.tour_id == t.id && a.groupNumber == t.groupNumber) return false;
                    const start = date(a.departure_date) && date(a.departure_date) < date(a.startDate) ? date(a.departure_date) : date(a.startDate);
                    return !a.startDate || !a.endDate || (date(t.startDate) <= date(a.endDate) && date(t.endDate) >= start);
                }) : [];
                const conflict = conflicts.length > 0;
                const invalid = t && (!t.startDate || !t.endDate || date(t.endDate) < date(t.startDate) || (!same && date(t.endDate) < todayString));
                const upcoming = rows.filter(a => !['completed', 'cancelled'].includes(a.tour_status) && date(a.startDate) >= todayString).length;
                const month = date(t?.startDate).slice(0, 7);
                const days = new Set();
                if (month) {
                    const monthStart = Date.parse(month + '-01T00:00:00Z');
                    const monthEnd = Date.UTC(Number(month.slice(0, 4)), Number(month.slice(5, 7)), 1);
                    rows.forEach(a => {
                        if (!a.startDate || !a.endDate) return;
                        const start = date(a.departure_date) && date(a.departure_date) < date(a.startDate) ? date(a.departure_date) : date(a.startDate);
                        const from = Math.max(monthStart, Date.parse(start + 'T00:00:00Z'));
                        const to = Math.min(monthEnd - 86400000, Date.parse(date(a.endDate) + 'T00:00:00Z'));
                        for (let day = from; day <= to; day += 86400000) days.add(day);
                    });
                }
                const needs = JSON.parse(tourSelect.selectedOptions[0]?.dataset.needs || '{"languages":[]}').languages;
                const known = JSON.parse(o.dataset.languageList || '[]');
                const missing = needs.filter(l => !known.includes(l));
                o.dataset.languageRank = missing.length ? '1' : '0';
                o.dataset.workDays = days.size;
                o.dataset.upcoming = upcoming;
                o.dataset.workload = t ? `${upcoming} chuyến sắp tới · ${days.size} ngày dẫn trong tháng ${month.slice(5)}/${month.slice(0,4)}` : '';
                o.dataset.languageFit = needs.length ? (missing.length ? 'Chưa khai báo: ' + missing.join(', ') : 'Đáp ứng ngoại ngữ đã khai báo của đoàn') : 'Chưa có nhu cầu ngoại ngữ để đối chiếu';
                o.dataset.conflicts = conflicts.map(a => `${a.tour_title} · Đoàn ${a.groupNumber}: ${displayDate(a.startDate)} – ${displayDate(a.endDate)}`).join('; ');
                o.disabled = !!(closed || conflict || invalid);
                o.textContent = o.dataset.label + (t ? ` — ${closed ? 'Chuyến đã kết thúc/hủy' : invalid ? 'Lịch chưa phù hợp' : conflict ? 'Trùng lịch / cần kiểm tra lịch cũ' : same ? 'Đã được giao đoàn' : 'Không trùng lịch phân công'}` : '');
            });
            updateButton(fill);
        }
        tourSelect.addEventListener('change', () => updateTour(true));
        guideSelect.addEventListener('change', () => updateButton(true));
        document.querySelectorAll('[data-edit-tour]').forEach(button => button.addEventListener('click', () => {
            if (!Array.from(tourSelect.options).some(o => o.value === button.dataset.editTour) ||
                !options.some(o => o.value === button.dataset.editGuide)) {
                window.alert('Đoàn hoặc hướng dẫn viên không còn khả dụng. Kiểm tra trạng thái tài khoản và đơn đặt tour.');
                return;
            }
            tourSelect.value = button.dataset.editTour;
            guideSelect.value = button.dataset.editGuide;
            document.getElementById('guide-search').value = '';
            options.forEach(o => o.hidden = false);
            document.getElementById('guide-search-status').textContent = '';
            updateTour(true);
            document.getElementById('assignment-form').scrollIntoView({ block: 'start', behavior: 'smooth' });
            document.getElementById('meeting-time').focus({ preventScroll: true });
        }));
        updateTour(false);
    }
    document.querySelectorAll('.guide-account-action').forEach(form => form.addEventListener('submit', event => {
        const remove = form.querySelector('[name="_method"]')?.value === 'DELETE';
        const lock = form.querySelector('[name="enabled"]')?.value === '0';
        let message = `${remove ? 'Xóa' : lock ? 'Khóa' : 'Mở khóa'} tài khoản ${form.dataset.guide}?`;
        if (remove) message += ' Thao tác không thể hoàn tác.';
        if (lock && Number(form.dataset.open) > 0) message += ` Có ${form.dataset.open} chuyến chưa kết thúc. Cần bố trí người thay trước khi khóa.`;
        if (!window.confirm(message)) event.preventDefault();
    }));
    const search = document.getElementById('guide-search');
    const select = document.getElementById('guide-select');
    const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g, 'd').toLowerCase();
    if (search && select) search.addEventListener('input', () => {
        const term = normalize(search.value.trim());
        let count = 0;
        for (const option of select.options) {
            if (!option.value) continue;
            const matches = normalize(option.dataset.search || option.textContent).includes(term);
            option.hidden = !matches && !option.selected;
            if (matches) count++;
        }
        document.getElementById('guide-search-status').textContent = `${count} hướng dẫn viên phù hợp. `;
    });
    const openAccount = () => { if (location.hash === '#them-huong-dan-vien') {
        const form = document.getElementById('them-huong-dan-vien');
        if (form) { form.open = true; form.scrollIntoView({ block: 'start' }); }
    } };
    window.addEventListener('hashchange', openAccount);
    openAccount();
})();
