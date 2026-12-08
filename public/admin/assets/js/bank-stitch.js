(() => {
    const confirmation = document.getElementById('bank-confirm');
    const confirmButton = document.getElementById('bank-confirm-submit');
    let pendingForm;
    let previousFocus;
    let edited = false;
    document.querySelectorAll('.bank-page form').forEach((form) => {
        form.addEventListener('input', () => { edited = true; });
    });
    document.querySelectorAll('.bank-action-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (form.dataset.submitting) return;
            pendingForm = form;
            previousFocus = document.activeElement;
            const booking = form.elements.namedItem('bookingId');
            document.getElementById('bank-confirm-summary').textContent = form.dataset.action === 'review'
                ? `Giao dịch ${form.dataset.reference}, số tiền ${form.dataset.amount}. Xác minh và gắn vào đơn #${booking.value}. Hệ thống chỉ phân bổ khoản phù hợp; tiền dư được theo dõi riêng.`
                : `Giao dịch ${form.dataset.reference}: lưu kết quả xử lý tiền dư đã thực hiện bên ngoài. Không chuyển tiền ngân hàng.`;
            confirmation.showModal();
        });
    });
    document.querySelectorAll('[data-dismiss-bank-confirm]').forEach((button) => {
        button.addEventListener('click', () => confirmation.close());
    });
    confirmation.addEventListener('close', () => { pendingForm = null; previousFocus?.focus(); });
    confirmButton.addEventListener('click', () => {
        if (!pendingForm || pendingForm.dataset.submitting || !pendingForm.reportValidity()) return;
        pendingForm.dataset.submitting = 'true';
        confirmButton.disabled = true;
        confirmButton.textContent = 'Đang xử lý…';
        HTMLFormElement.prototype.submit.call(pendingForm);
    });
    document.getElementById('bank-refresh').addEventListener('click', () => {
        if (!edited || window.confirm('Tải lại sẽ bỏ nội dung chưa lưu. Bạn có muốn tiếp tục?')) window.location.reload();
    });
    setInterval(() => {
        if (!document.hidden && !edited && !document.querySelector('dialog[open]') && document.getElementById('sepay-refresh').checked) window.location.reload();
    }, 60000);
})();
