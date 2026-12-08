(() => {
    const form = document.querySelector('.booking-container');
    const passengers = document.getElementById('passenger-information');
    if (!form || !passengers) return;
    const quantitySection = document.querySelector('.booking__quantity')?.closest('.checkout-card');
    const transportSection = document.querySelector('.transport-choices')?.closest('.checkout-card');
    if (quantitySection && transportSection) transportSection.before(quantitySection);
    const enhance = () => {
        passengers.querySelectorAll('.passenger-card').forEach(card => {
            if (card.querySelector('.passenger-collapse')) return;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'passenger-collapse';
            button.textContent = 'Thu gọn thông tin';
            button.setAttribute('aria-expanded', 'true');
            button.addEventListener('click', () => {
                const invalid = [...card.querySelectorAll('input, select')].find(input => !input.disabled && !input.validity.valid);
                if (!card.classList.contains('passenger-collapsed') && invalid) {
                    invalid.reportValidity();
                    return;
                }
                const collapsed = card.classList.toggle('passenger-collapsed');
                button.textContent = collapsed ? 'Chỉnh sửa thông tin' : 'Thu gọn thông tin';
                button.setAttribute('aria-expanded', String(!collapsed));
            });
            card.querySelector('h3')?.after(button);
        });
    };
    form.addEventListener('invalid', event => {
        const card = event.target.closest('.passenger-card');
        if (!card) return;
        card.classList.remove('passenger-collapsed');
        const button = card.querySelector('.passenger-collapse');
        if (button) {
            button.textContent = 'Thu gọn thông tin';
            button.setAttribute('aria-expanded', 'true');
        }
    }, true);
    new MutationObserver(enhance).observe(passengers, { childList: true });
    enhance();
    const summary = form.querySelector('.booking-summary');
    const header = document.querySelector('.site-header');
    if (summary && header) {
        const positionSummary = () => {
            const top = Math.min(header.getBoundingClientRect().height + 16, window.innerHeight - summary.getBoundingClientRect().height - 16);
            summary.style.setProperty('--booking-summary-top', top + 'px');
        };
        window.addEventListener('resize', positionSummary);
        window.addEventListener('load', positionSummary);
        if ('ResizeObserver' in window) {
            const observer = new ResizeObserver(positionSummary);
            observer.observe(summary);
            observer.observe(header);
        }
        positionSummary();
    }
})();
