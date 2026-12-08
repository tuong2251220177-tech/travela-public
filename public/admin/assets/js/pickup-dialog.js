(() => {
    document.querySelectorAll('.pickup-open').forEach(button => {
        const dialog = document.getElementById(button.dataset.dialog);
        if (!dialog) return;
        // Keep the modal outside the scrolling table and its inherited styles.
        document.body.append(dialog);
        button.addEventListener('click', () => dialog.showModal());
        dialog.querySelectorAll('.pickup-close').forEach(close => {
            close.addEventListener('click', () => dialog.close());
        });
        dialog.addEventListener('close', () => button.focus());
    });
})();
