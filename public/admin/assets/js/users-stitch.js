(() => {
    const confirmation = document.getElementById('users-confirm');
    const submit = document.getElementById('users-submit');
    const cancel = document.getElementById('users-cancel');
    let pendingForm;
    let busy = false;
    document.querySelectorAll('.users-action-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (busy) return;
            pendingForm = form;
            document.getElementById('users-confirm-title').textContent = `${form.dataset.label}?`;
            document.getElementById('users-confirm-person').textContent = form.dataset.person;
            submit.textContent = `Xác nhận ${form.dataset.label.toLocaleLowerCase('vi')}`;
            confirmation.showModal();
        });
    });
    cancel.addEventListener('click', () => confirmation.close());
    confirmation.addEventListener('cancel', (event) => { if (busy) event.preventDefault(); });
    confirmation.addEventListener('close', () => { pendingForm = null; });
    submit.addEventListener('click', async () => {
        if (!pendingForm || busy) return;
        const form = pendingForm;
        const result = form.closest('.users-card').querySelector('.users-result');
        busy = true;
        submit.disabled = true;
        cancel.disabled = true;
        submit.textContent = 'Đang xử lý…';
        try {
            const response = await fetch(form.action, {method:'POST', body:new FormData(form), headers:{Accept:'application/json'}, credentials:'same-origin'});
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Không thể cập nhật tài khoản.');
            window.location.reload();
        } catch (error) {
            confirmation.close();
            result.textContent = `${error.message} Hãy tải lại trang để kiểm tra trạng thái trước khi thử lại.`;
            busy = false;
            submit.disabled = false;
            cancel.disabled = false;
        }
    });
})();
