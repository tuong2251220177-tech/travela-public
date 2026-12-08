(() => {
    document.querySelectorAll('input[name="proof"]').forEach(input => {
    const form = input.form;
    if (!form) return;
    const button = form.querySelector('button[type="submit"]');
    const original = button.textContent;
    const preview = document.createElement('img');
    preview.alt = 'Xem trước ảnh chuyển khoản đã chọn';
    preview.style.cssText = 'display:none;max-width:100%;max-height:280px;object-fit:contain;margin:12px auto;border-radius:10px';
    input.insertAdjacentElement('afterend', preview);
    let previewUrl;
    input.addEventListener('change', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        preview.removeAttribute('src');
        preview.style.display = 'none';
        input.setCustomValidity('');
        const file = input.files[0];
        if (!file) return;
        if (!['image/jpeg','image/png','image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
            input.setCustomValidity('Chọn ảnh JPG, PNG hoặc WebP, tối đa 5 MB.');
            input.reportValidity();
            return;
        }
        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.style.display = 'block';
    });
    const progress = document.createElement('p');
    progress.setAttribute('role', 'status');
    progress.setAttribute('aria-live', 'polite');
    form.append(progress);
    let pending = false;
    form.addEventListener('submit', event => {
        if (pending) { event.preventDefault(); return; }
        if (!form.checkValidity()) return;
        pending = true;
        button.disabled = true;
        form.setAttribute('aria-busy', 'true');
        button.textContent = 'Đang gửi và đọc ảnh…';
        progress.textContent = 'Vui lòng chờ kết quả, không gửi lại ảnh hoặc tải lại trang.';
    });
    window.addEventListener('pageshow', () => {
        pending = false;
        button.disabled = false;
        button.textContent = original;
        form.removeAttribute('aria-busy');
        progress.textContent = '';
    });
    });
})();
