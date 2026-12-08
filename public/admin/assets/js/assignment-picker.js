(() => {
    const normalize = text => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g, 'd').toLowerCase();
    for (const id of ['assignment-tour', 'guide-select']) {
        const select = document.getElementById(id);
        if (!select) continue;
        const guide = id === 'guide-select';
        const wrapper = document.createElement('div');
        wrapper.className = 'assignment-picker';
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'assignment-picker-trigger';
        trigger.id = id + '-trigger';
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', id + '-panel');
        const panel = document.createElement('div');
        panel.className = 'assignment-picker-panel';
        panel.id = id + '-panel';
        panel.hidden = true;
        const search = document.createElement('input');
        search.type = 'search';
        search.placeholder = guide ? 'Tìm tên, chuyên môn, ngoại ngữ…' : 'Tìm tên tour, số đoàn…';
        search.setAttribute('aria-label', search.placeholder);
        search.className = 'form-control';
        const results = document.createElement('div');
        results.className = 'assignment-picker-results';
        const count = document.createElement('p');
        count.className = 'assignment-picker-count';
        count.setAttribute('aria-live', 'polite');
        panel.append(search, count, results);
        wrapper.append(trigger, panel);
        select.after(wrapper);
        select.classList.add('assignment-native-select');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');
        const label = document.querySelector(`label[for="${id}"]`);
        if (label) label.htmlFor = trigger.id;
        if (guide) {
            document.getElementById('guide-search').hidden = true;
            document.getElementById('guide-search-status').hidden = true;
        }
        function close(focus = false) {
            panel.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            if (focus) trigger.focus();
        }
        function render() {
            trigger.disabled = select.disabled;
            const chosen = select.selectedOptions[0];
            trigger.textContent = select.disabled ? 'Chọn tour / đoàn trước' : chosen?.value ? chosen.dataset.title || chosen.textContent.trim() : guide ? 'Chọn hướng dẫn viên' : 'Chọn tour / đoàn';
            if (select.disabled) close();
            results.replaceChildren();
            const term = normalize(search.value.trim());
            const options = [...select.options].filter(o => !o.value || normalize(o.dataset.search || o.textContent).includes(term));
            if (guide) options.sort((a, b) => {
                if (!a.value || !b.value) return a.value ? 1 : -1;
                return Number(a.disabled) - Number(b.disabled)
                    || Number(a.dataset.languageRank) - Number(b.dataset.languageRank)
                    || Number(a.dataset.workDays) - Number(b.dataset.workDays)
                    || Number(a.dataset.upcoming) - Number(b.dataset.upcoming)
                    || a.textContent.localeCompare(b.textContent, 'vi');
            });
            count.textContent = `${options.filter(o => o.value).length} kết quả tìm kiếm`;
            if (guide) count.textContent += ' · Gợi ý: không trùng lịch → ngoại ngữ → ít ngày dẫn → ít chuyến. Số liệu gồm phân công hiện tại, bỏ chuyến hủy; ngày trùng chỉ tính một lần. Chưa bao gồm lịch nghỉ riêng.';
            let lastGuideGroup = null;
            const groups = {};
            if (!guide) {
                count.textContent += ' · Đủ khách tính theo số đã xác nhận / tối thiểu.';
                for (const [key, label] of [['yes', 'Đã đủ khách'], ['no', 'Chưa đủ khách']]) {
                    const section = document.createElement('section');
                    const heading = document.createElement('h4');
                    const total = options.filter(o => o.value && o.dataset.ready === key).length;
                    heading.textContent = `${label} (${total} đoàn)`;
                    heading.style.cssText = `font-size:13px;font-weight:700;padding:10px;border-radius:8px;margin:10px 0;background:${key === 'yes' ? '#e6f5ed' : '#fff3df'};color:${key === 'yes' ? '#216343' : '#885a11'}`;
                    section.append(heading);
                    if (!total) {
                        const empty = document.createElement('p');
                        empty.textContent = 'Không có đoàn phù hợp.';
                        empty.style.cssText = 'padding:0 10px;font-size:12px;color:#777';
                        section.append(empty);
                    }
                    groups[key] = section;
                    results.append(section);
                }
            }
            for (const option of options) {
                if (guide && option.value && lastGuideGroup !== option.disabled) {
                    lastGuideGroup = option.disabled;
                    const heading = document.createElement('h4');
                    heading.textContent = option.disabled ? 'Trùng lịch / Không thể chọn' : 'Không trùng lịch phân công';
                    heading.style.cssText = 'font-size:13px;font-weight:700;padding:10px;background:#f3effb;border-radius:8px;margin:10px 0';
                    results.append(heading);
                }
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'assignment-picker-option';
                button.disabled = select.disabled || option.disabled;
                button.setAttribute('aria-pressed', String(option.selected));
                const title = document.createElement('strong');
                title.textContent = option.value ? option.dataset.title || option.textContent.trim() : 'Bỏ chọn';
                button.append(title);
                if (option.value) {
                    const detail = document.createElement('span');
                    detail.textContent = guide ? `Chuyên môn: ${option.dataset.skills} · Ngoại ngữ: ${option.dataset.languages}` : option.dataset.detail;
                    button.append(detail);
                    if (guide) {
                        const status = document.createElement('small');
                        status.textContent = option.textContent.split(' — ').pop().trim();
                        button.append(status);
                        if (!option.disabled && option.dataset.languageRank === '0') {
                            const hint = document.createElement('small');
                            hint.textContent = 'Gợi ý so sánh: không trùng lịch, đối chiếu ngoại ngữ và số ngày dẫn bên dưới.';
                            button.append(hint);
                        }
                        for (const text of [option.dataset.workload, option.dataset.languageFit, option.dataset.conflicts]) {
                            if (!text) continue;
                            const line = document.createElement('span');
                            line.textContent = text;
                            button.append(line);
                        }
                    }
                }
                button.addEventListener('click', () => {
                    if (select.disabled || option.disabled) return;
                    select.value = option.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    render();
                    close(true);
                });
                if (!guide && option.value) {
                    (groups[option.dataset.ready] || groups.no).append(button);
                } else if (!guide) {
                    results.prepend(button);
                } else {
                    results.append(button);
                }
            }
        }
        trigger.addEventListener('click', () => {
            if (!panel.hidden) return close();
            search.value = '';
            render();
            panel.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            search.focus();
        });
        search.addEventListener('input', render);
        wrapper.addEventListener('keydown', event => {
            if (event.key === 'Escape') { event.preventDefault(); close(true); }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                const buttons = [...results.querySelectorAll('button:not(:disabled)')];
                if (panel.hidden || !buttons.length) return;
                event.preventDefault();
                const i = buttons.indexOf(document.activeElement);
                buttons[(i + (event.key === 'ArrowDown' ? 1 : -1) + buttons.length) % buttons.length].focus();
            }
        });
        wrapper.addEventListener('focusout', event => { if (!wrapper.contains(event.relatedTarget)) close(); });
        document.addEventListener('click', event => { if (!wrapper.contains(event.target)) close(); });
        select.addEventListener('invalid', event => { event.preventDefault(); trigger.focus(); trigger.click(); });
        select.addEventListener('change', () => { render(); close(); });
        new MutationObserver(render).observe(select, { subtree: true, childList: true, attributes: true, attributeFilter: ['disabled', 'hidden'] });
        document.querySelectorAll('[data-edit-tour]').forEach(button => button.addEventListener('click', render));
        render();
    }
})();
