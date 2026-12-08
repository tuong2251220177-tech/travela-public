(() => {
    let previousFocus;
    let previousOverflow;
    function openEditor(dialog) {
        if (!dialog || dialog.open) return;
        previousFocus = document.activeElement;
        previousOverflow = document.body.style.overflow;
        dialog.showModal();
        document.body.style.overflow = 'hidden';
    }
    document.querySelectorAll('[data-open-guide]').forEach((button) => {
        button.addEventListener('click', () => openEditor(document.getElementById(button.dataset.openGuide)));
    });
    document.querySelectorAll('.guide-editor-drawer').forEach((dialog) => {
        dialog.querySelectorAll('[data-close-guide]').forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });
        dialog.addEventListener('close', () => {
            document.body.style.overflow = previousOverflow || '';
            previousFocus?.focus();
        });
        dialog.querySelectorAll('input[type="file"]').forEach((input) => {
            const preview = document.createElement('img');
            preview.className = 'guide-avatar-preview';
            preview.alt = 'Ảnh đại diện xem trước, chưa lưu';
            preview.hidden = true;
            input.after(preview);
            let imageUrl;
            input.addEventListener('change', () => {
                if (imageUrl) URL.revokeObjectURL(imageUrl);
                preview.hidden = true;
                preview.removeAttribute('src');
                const file = input.files[0];
                if (!file || !['image/jpeg', 'image/png', 'image/gif', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) return;
                imageUrl = URL.createObjectURL(file);
                preview.src = imageUrl;
                preview.hidden = false;
            });
        });
    });
    openEditor(document.querySelector('.guide-editor-drawer[data-reopen]'));
})();
