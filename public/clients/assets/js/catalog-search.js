(() => {
    const form = document.querySelector('.catalog-search');
    if (!form) return;
    const from = form.querySelector('#catalog-from');
    const to = form.querySelector('#catalog-to');
    from.addEventListener('change', () => {
        to.min = from.value;
        if (to.value && to.value < from.value) to.value = from.value;
    });
    form.addEventListener('submit', () => {
        const format = value => value ? value.split('-').reverse().join('/') : '';
        form.elements.start_date.value = format(from.value);
        form.elements.end_date.value = format(to.value);
    });
    document.addEventListener('DOMContentLoaded', () => {
        const results = document.getElementById('tours-container');
        const count = document.getElementById('catalog-result-count');
        const chips = document.getElementById('catalog-active-filters');
        if (!results || !count || !chips) return;
        const addChip = (label, remove) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label + ' ×';
            button.setAttribute('aria-label', 'Bỏ lọc: ' + label);
            button.addEventListener('click', remove);
            chips.append(button);
        };
        const updateSummary = () => {
            const total = results.querySelector('[data-catalog-total]');
            if (total) count.textContent = 'Tìm thấy ' + total.dataset.catalogTotal + ' hành trình';
            chips.replaceChildren();
            const labels = {
                domain: { b: 'Miền Bắc', t: 'Miền Trung', n: 'Miền Nam' },
                duration: { '3n2d': '3 ngày 2 đêm', '4n3d': '4 ngày 3 đêm', '5n4d': '5 ngày 4 đêm' }
            };
            document.querySelectorAll('.catalog-sidebar input[type=radio]:checked').forEach(input => {
                const label = labels[input.name]?.[input.value] || input.value + ' sao';
                addChip(label, () => {
                    input.checked = false;
                    window.jQuery(input).trigger('change');
                });
            });
            const slider = window.jQuery('.price-slider-range');
            if (slider.hasClass('ui-slider')) {
                const values = slider.slider('values');
                const minimum = slider.slider('option', 'min');
                const maximum = slider.slider('option', 'max');
                if (values[0] !== minimum || values[1] !== maximum) {
                    const money = value => new Intl.NumberFormat('vi-VN').format(value) + 'đ';
                    addChip(money(values[0]) + ' – ' + money(values[1]), () => {
                        slider.slider('values', [minimum, maximum]);
                        document.getElementById('price').value = money(minimum) + ' – ' + money(maximum);
                        slider.trigger('slide', { values: [minimum, maximum] });
                    });
                }
            }
        };
        new MutationObserver(updateSummary).observe(results, { childList: true });
        updateSummary();
    });
})();
