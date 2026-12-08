(() => {
    const type = document.getElementById('coupon-type');
    const value = document.getElementById('coupon-value');
    const cap = document.getElementById('coupon-cap');
    const updateType = () => {
        const percent = type.value === 'percent';
        value.max = percent ? '99' : '1000000000';
        document.getElementById('coupon-value-label').textContent = percent ? 'Mức giảm (%)' : 'Mức giảm (đồng)';
        cap.hidden = !percent;
        cap.querySelector('input').disabled = !percent;
    };
    type.addEventListener('change', updateType);
    updateType();
    const dialog = document.getElementById('coupon-confirm');
    let pendingForm;
    document.querySelectorAll('[data-coupon-toggle]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.elements.active.value !== '0') return;
            event.preventDefault();
            pendingForm = form;
            document.getElementById('coupon-confirm-text').textContent = `Bạn muốn tắt mã ${form.dataset.code}?`;
            dialog.showModal();
        });
    });
    document.getElementById('coupon-confirm-cancel').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { pendingForm = null; });
    document.getElementById('coupon-confirm-submit').addEventListener('click', (event) => {
        if (!pendingForm) return;
        event.currentTarget.disabled = true;
        HTMLFormElement.prototype.submit.call(pendingForm);
    });
})();
