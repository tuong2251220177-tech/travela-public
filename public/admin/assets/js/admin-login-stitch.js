(() => {
    const form = document.querySelector('#formLoginAdmin');
    const password = form.querySelector('#password');
    const toggle = document.querySelector('#toggle-password');
    const submit = form.querySelector('[type="submit"]');
    const progress = document.querySelector('#login-progress');
    let sending = false;
    toggle.addEventListener('click', () => {
        const visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(visible));
        toggle.setAttribute('aria-label', visible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        toggle.firstElementChild.className = visible ? 'fa fa-eye-slash' : 'fa fa-eye';
    });
    form.querySelectorAll('input[required]').forEach(input => {
        const error = document.getElementById(input.id + '-error');
        input.addEventListener('invalid', () => {
            error.hidden = false;
            input.setAttribute('aria-invalid', 'true');
        });
        input.addEventListener('input', () => {
            error.hidden = true;
            input.removeAttribute('aria-invalid');
        });
    });
    form.addEventListener('submit', event => {
        if (sending) { event.preventDefault(); return; }
        sending = true;
        submit.disabled = true;
        submit.textContent = 'Đang đăng nhập…';
        form.setAttribute('aria-busy', 'true');
        progress.textContent = 'Đang kiểm tra thông tin đăng nhập.';
    });
    window.addEventListener('pageshow', () => {
        sending = false;
        submit.disabled = false;
        submit.textContent = 'Đăng nhập →';
        form.removeAttribute('aria-busy');
        progress.textContent = '';
    });
})();
