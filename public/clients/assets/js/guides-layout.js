document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-guide-dialog]').forEach(button => {
        const dialog = document.getElementById(button.dataset.guideDialog);
        button.addEventListener('click', () => {
            dialog.showModal();
            document.body.classList.add('guide-dialog-visible');
        });
        dialog.addEventListener('close', () => {
            document.body.classList.remove('guide-dialog-visible');
            button.focus({preventScroll: true});
        });
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const bounds = dialog.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
        });
    });
});
