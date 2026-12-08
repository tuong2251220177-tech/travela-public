document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('guide-login-form');
    const password = document.getElementById('password');
    const toggle = form.querySelector('.password-toggle');
    const submit = form.querySelector('[type="submit"]');
    const status = document.getElementById('guide-login-status');
    const label = submit.textContent;
    toggle.addEventListener('click', () => {
        const visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        toggle.textContent = visible ? 'Ẩn' : 'Hiện';
        toggle.setAttribute('aria-pressed', String(visible));
        toggle.setAttribute('aria-label', visible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });
    form.addEventListener('submit', () => {
        submit.disabled = true;
        submit.textContent = 'Đang đăng nhập…';
        status.textContent = 'Đang kiểm tra tài khoản…';
    });
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        submit.textContent = label;
        status.textContent = '';
    });
});
