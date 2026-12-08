(() => {
    document.querySelectorAll('.transport-page input[name="surcharge"]').forEach(input => {
        const output = document.createElement('output');
        output.className = 'transport-price-preview';
        output.setAttribute('for', input.id);
        output.setAttribute('aria-live', 'polite');
        input.after(output);
        const refresh = () => {
            output.textContent = input.value === '' ? 'Chưa nhập phụ thu' : input.validity.valid ? 'Xem trước: ' + new Intl.NumberFormat('vi-VN').format(Number(input.value)) + ' đ' : 'Nhập số nguyên từ 0 đến 100.000.000 đ';
        };
        input.addEventListener('input', refresh);
        refresh();
    });
})();

(() => {
    document.querySelectorAll('.transport-image-field').forEach(field => {
        const input = field.querySelector('input[type="file"]');
        const preview = field.querySelector('img');
        const remove = field.querySelector('input[type="checkbox"]');
        const original = preview.getAttribute('src');
        let objectUrl;
        const refresh = () => {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = null;
            const file = input.files[0];
            const valid = !file || (['image/jpeg', 'image/png', 'image/webp'].includes(file.type) && file.size <= 5 * 1024 * 1024);
            input.setCustomValidity(valid ? '' : 'Chọn ảnh JPG, PNG hoặc WebP tối đa 5 MB.');
            if (file && valid) {
                objectUrl = URL.createObjectURL(file);
                preview.src = objectUrl;
                preview.hidden = false;
            } else {
                if (original) preview.src = original;
                preview.hidden = !original || Boolean(remove?.checked);
            }
        };
        input.addEventListener('change', () => {
            if (remove && input.files.length) remove.checked = false;
            refresh();
            input.reportValidity();
        });
        remove?.addEventListener('change', () => {
            if (remove.checked) input.value = '';
            refresh();
        });
    });
})();
