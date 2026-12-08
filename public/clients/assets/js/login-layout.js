document.addEventListener('DOMContentLoaded', () => {
    const loginPanel = document.getElementById('login-panel');
    const registerPanel = document.getElementById('register-panel');
    const showPanel = (focusHeading = false) => {
        const registering = window.location.hash === '#register';
        loginPanel.hidden = registering;
        registerPanel.hidden = !registering;
        document.getElementById('login-scene').hidden = registering;
        document.getElementById('register-scene').hidden = !registering;
        document.getElementById('main').classList.toggle('is-register', registering);
        document.title = `${registering ? 'Đăng ký' : 'Đăng nhập'} — Travela`;
        if (focusHeading) document.getElementById(registering ? 'register-title' : 'login-title').focus();
    };
    window.addEventListener('hashchange', () => showPanel(true));
    showPanel();
    document.querySelectorAll('.password-toggle').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.textContent = visible ? 'Ẩn' : 'Hiện';
            button.setAttribute('aria-pressed', String(visible));
            button.setAttribute('aria-label', visible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        });
    });
    const form = document.getElementById('login-form');
    const status = document.getElementById('login-status');
    const submit = form.querySelector('[type="submit"]');
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled) return;
        submit.disabled = true;
        submit.textContent = 'Đang đăng nhập…';
        status.dataset.state = 'loading';
        status.textContent = 'Đang kiểm tra tài khoản…';
        try {
            const response = await fetch(form.action, {method: 'POST', body: new FormData(form), headers: {Accept: 'application/json'}});
            if (response.status === 419) {
                status.dataset.state = 'error';
                status.textContent = 'Phiên đăng nhập đã hết hạn hoặc thay đổi ở tab khác. ';
                const reload = document.createElement('button');
                reload.type = 'button';
                reload.textContent = 'Tải lại trang';
                reload.addEventListener('click', () => window.location.reload());
                status.append(reload);
                return;
            }
            if (response.status === 429) throw new Error('Bạn thử quá nhiều lần. Vui lòng đợi một phút rồi thử lại.');
            const data = await response.json();
            if (response.ok && data.success) {
                status.textContent = 'Đăng nhập thành công. Đang chuyển trang…';
                window.location.assign(data.redirectUrl || '/');
                return;
            }
            status.dataset.state = 'error';
            status.textContent = data.message || 'Không thể đăng nhập. Vui lòng kiểm tra thông tin và thử lại.';
        } catch (error) {
            status.dataset.state = 'error';
            status.textContent = error.message.startsWith('Bạn thử') ? error.message : 'Không kết nối được máy chủ. Vui lòng thử lại.';
        } finally {
            submit.disabled = false;
            submit.textContent = 'Đăng nhập →';
        }
    });
});
