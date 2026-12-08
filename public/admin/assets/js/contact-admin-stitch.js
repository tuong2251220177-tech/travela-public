(() => {
    const confirmation = document.getElementById('contact-confirm');
    const sendButton = document.getElementById('contact-send');
    let pendingForm;
    let sending = false;
    document.querySelectorAll('.contact-reply-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (sending || form.dataset.sent) return;
            const field = form.elements.message;
            field.setCustomValidity(field.value.trim() ? '' : 'Vui lòng nhập nội dung phản hồi.');
            if (!form.reportValidity()) return;
            pendingForm = form;
            document.getElementById('contact-recipient').textContent = form.dataset.recipient;
            confirmation.showModal();
        });
        form.elements.message.addEventListener('input', () => form.elements.message.setCustomValidity(''));
    });
    document.getElementById('contact-cancel').addEventListener('click', () => confirmation.close());
    confirmation.addEventListener('close', () => { pendingForm = null; });
    sendButton.addEventListener('click', async () => {
        if (!pendingForm || sending) return;
        const form = pendingForm;
        const result = form.querySelector('.contact-result');
        const submit = document.querySelector(`button[form="${form.id}"]`);
        const field = form.elements.message;
        sending = true;
        submit.disabled = true;
        submit.textContent = 'Đang gửi…';
        field.readOnly = true;
        result.textContent = 'Đang gửi phản hồi…';
        confirmation.close();
        try {
            const response = await fetch(form.action, {method:'POST', body:new FormData(form), headers:{Accept:'application/json'}, credentials:'same-origin'});
            const data = await response.json();
            if (!response.ok || !data.success) {
                const errors = data.errors ? Object.values(data.errors).flat().join(' ') : '';
                throw new Error(errors || data.message || 'Không thể hoàn tất phản hồi.');
            }
            form.dataset.sent = 'true';
            submit.textContent = 'Đã phản hồi';
            result.textContent = 'Hệ thống đã gửi phản hồi qua dịch vụ email. Điều này không xác nhận thư đã vào hộp thư khách. Tải lại trang để cập nhật danh sách.';
        } catch (error) {
            result.textContent = `${error.message} Nội dung được giữ nguyên. Kiểm tra lịch sử gửi thư trước khi thử lại để tránh gửi trùng.`;
            submit.disabled = false;
            submit.textContent = 'Gửi phản hồi';
            field.readOnly = false;
        } finally {
            sending = false;
        }
    });
})();
