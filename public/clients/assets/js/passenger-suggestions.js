(() => {
    const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').toLowerCase();
    document.querySelectorAll('[data-profile-suggestions]').forEach((input, index) => {
        const source = document.getElementById(input.getAttribute('list'));
        if (!source) return;
        const values = Array.from(source.options, option => option.value);
        input.removeAttribute('list');
        input.autocomplete = 'off';
        const wrapper = document.createElement('span');
        wrapper.className = 'passenger-suggestions';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.append(input);
        const menu = document.createElement('span');
        menu.className = 'passenger-suggestions-menu';
        menu.id = `passenger-options-${index}`;
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;
        wrapper.append(menu);
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-controls', menu.id);
        input.setAttribute('aria-expanded', 'false');
        let active = -1;
        let matches = [];
        const close = () => {
            menu.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
        };
        const choose = value => {
            input.value = value;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            close();
        };
        const show = (filter = '') => {
            active = -1;
            input.removeAttribute('aria-activedescendant');
            matches = values.filter(value => normalize(value).includes(normalize(filter)));
            menu.replaceChildren();
            matches.forEach((value, optionIndex) => {
                const option = document.createElement('span');
                option.id = `${menu.id}-${optionIndex}`;
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', 'false');
                option.textContent = value;
                option.addEventListener('mousedown', event => event.preventDefault());
                option.addEventListener('click', event => { event.preventDefault(); choose(value); });
                menu.append(option);
            });
            if (!matches.length) {
                const hint = document.createElement('span');
                hint.className = 'passenger-suggestions-empty';
                hint.textContent = 'Không có gợi ý phù hợp. Bạn có thể giữ nội dung tự nhập.';
                menu.append(hint);
            }
            menu.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        };
        input.addEventListener('focus', () => show());
        input.addEventListener('click', () => show());
        input.addEventListener('input', () => show(input.value));
        input.addEventListener('blur', close);
        input.addEventListener('keydown', event => {
            if (event.key === 'Escape' || event.key === 'Tab') { close(); return; }
            if (event.key === 'Enter' && !menu.hidden && active >= 0) {
                event.preventDefault(); choose(matches[active]); return;
            }
            if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
            event.preventDefault();
            if (menu.hidden) show();
            if (!matches.length) return;
            active = (active + (event.key === 'ArrowDown' ? 1 : -1) + matches.length) % matches.length;
            Array.from(menu.children).forEach((option, i) => option.setAttribute('aria-selected', String(i === active)));
            input.setAttribute('aria-activedescendant', menu.children[active].id);
            menu.children[active].scrollIntoView({ block: 'nearest' });
        });
    });
})();
