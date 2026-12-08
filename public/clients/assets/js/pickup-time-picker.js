(() => {
    const root = document.getElementById('pickup-time-picker');
    if (!root) return;
    const day = document.getElementById('pickup-day'), month = document.getElementById('pickup-month'), year = document.getElementById('pickup-year');
    const clock = document.getElementById('pickup-clock'), output = document.getElementById('pickup-requested-at');
    const pad = value => String(value).padStart(2, '0');
    const min = root.dataset.min, max = root.dataset.max;
    const options = (select, start, end) => { for (let n = start; n <= end; n++) select.add(new Option(pad(n), pad(n))); };
    options(day, 1, 31); options(month, 1, 12); options(year, Number(min.slice(0,4)), Number(max.slice(0,4)));
    function sync() {
        const y = year.value || min.slice(0,4), m = month.value || min.slice(5,7);
        for (const option of month.options) if (option.value) {
            const key = y + '-' + option.value;
            option.disabled = Boolean(year.value) && (key < min.slice(0,7) || key > max.slice(0,7));
        }
        for (const option of day.options) if (option.value) {
            const key = y + '-' + m + '-' + option.value;
            option.disabled = Boolean(year.value && month.value) && (Number(option.value) > new Date(Number(y), Number(m), 0).getDate() || key < min.slice(0,10) || key > max.slice(0,10));
        }
        const any = day.value || month.value || year.value || clock.value;
        const complete = day.value && month.value && year.value && clock.value;
        const value = complete ? `${year.value}-${month.value}-${day.value}T${clock.value}` : '';
        const invalid = complete && (day.selectedOptions[0].disabled || month.selectedOptions[0].disabled || value <= min || value > max);
        clock.setCustomValidity(any && !complete ? 'Vui lòng chọn đủ ngày, tháng, năm và giờ hoặc chọn để Travela tư vấn.' : invalid ? 'Chọn thời gian sau hiện tại và không muộn hơn lúc khởi hành.' : '');
        output.value = complete && !invalid ? value : '';
    }
    function set(value) {
        year.value = value.slice(0,4); month.value = value.slice(5,7); day.value = value.slice(8,10); clock.value = value.slice(11,16); sync();
    }
    [day, month, year, clock].forEach(input => input.addEventListener('change', sync));
    document.getElementById('pickup-suggest')?.addEventListener('click', event => set(event.currentTarget.dataset.value));
    document.getElementById('pickup-time-clear').addEventListener('click', () => set(''));
    set(output.value);
})();
