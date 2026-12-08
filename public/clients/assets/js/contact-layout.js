document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('.contact-page #contactForm');
    if (!form) return;
    const message = form.elements.message;
    const counter = document.getElementById('contact-counter');
    const button = form.querySelector('[type="submit"]');
    const status = document.getElementById('contact-send-status');
    const updateCounter = () => { counter.textContent = `${Array.from(message.value).length} / 5000`; };
    message.addEventListener('input', updateCounter);
    updateCounter();
    form.addEventListener('submit', event => {
        if (button.disabled) { event.preventDefault(); return; }
        button.disabled = true;
        button.textContent = 'Đang gửi…';
        status.textContent = 'Đang gửi lời nhắn, vui lòng chờ.';
    });
    window.addEventListener('pageshow', () => {
        button.disabled = false;
        button.textContent = 'Gửi lời nhắn ↗';
        status.textContent = '';
        updateCounter();
    });
});
