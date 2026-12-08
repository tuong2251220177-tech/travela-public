(() => {
    'use strict';
    const panel = document.getElementById('payment-watch');
    if (!panel) return;
    const status = panel.querySelector('[role="status"]');
    const refresh = panel.querySelector('a');
    let dirty = false, submitting = false, stopped = false, busy = false, timer;
    const markDirty = event => {
        if (event.target.closest('form') && event.target.matches('input:not([type="hidden"]), textarea, select, [contenteditable="true"]')) dirty = true;
    };
    document.addEventListener('input', markDirty);
    document.addEventListener('change', markDirty);
    document.addEventListener('submit', () => { submitting = true; });
    // Also protect browser-restored values and files selected before this script loaded.
    const hasDraft = () => dirty || submitting || Array.from(document.querySelectorAll('form input, form textarea, form select')).some(el => {
        if (el.type === 'hidden' || el.type === 'submit' || el.type === 'button') return false;
        if (el.type === 'file') return el.files.length > 0;
        if (el.type === 'checkbox' || el.type === 'radio') return el.checked !== el.defaultChecked;
        if (el.tagName === 'SELECT') return Array.from(el.options).some(option => option.selected !== option.defaultSelected);
        return el.value !== el.defaultValue;
    });
    const schedule = delay => { clearTimeout(timer); if (!stopped) timer = setTimeout(check, delay); };
    async function check() {
        if (stopped || busy) return;
        if (document.hidden || navigator.onLine === false) { schedule(10000); return; }
        busy = true;
        let delay = 10000;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 8000);
        try {
            const response = await fetch(panel.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store', signal: controller.signal });
            if (response.redirected || [401, 403, 404].includes(response.status)) {
                stopped = true;
                status.textContent = 'Không thể tiếp tục kiểm tra. Vui lòng tải lại trang hoặc đăng nhập lại.';
                refresh.hidden = false;
                return;
            }
            if (!response.ok) throw new Error('unavailable');
            const data = await response.json();
            if (typeof data.version !== 'string' || !/^[a-f0-9]{64}$/.test(data.version)) throw new Error('invalid response');
            if (data.version !== panel.dataset.version) {
                stopped = true;
                if (hasDraft()) {
                    status.textContent = 'Đơn có cập nhật mới. Trang giữ nguyên để không mất nội dung bạn đang nhập. Hoàn tất hoặc gửi biểu mẫu rồi tải lại.';
                    refresh.hidden = false;
                } else {
                    status.textContent = 'Đang cập nhật thông tin thanh toán…';
                    window.location.reload();
                }
            } else {
                status.textContent = 'Đã kiểm tra trạng thái. Trang sẽ tự cập nhật khi có thay đổi; không chuyển lại khoản tiền đã gửi.';
            }
        } catch (_) {
            delay = 30000;
            status.textContent = 'Tạm chưa kiểm tra được trạng thái. Hệ thống sẽ thử lại; không chuyển lại khoản tiền đã gửi.';
        } finally {
            clearTimeout(timeout);
            busy = false;
            schedule(delay);
        }
    }
    document.addEventListener('visibilitychange', () => { if (!document.hidden) { clearTimeout(timer); check(); } });
    window.addEventListener('online', () => { clearTimeout(timer); check(); });
    window.addEventListener('pagehide', () => { stopped = true; clearTimeout(timer); });
    window.addEventListener('pageshow', event => {
        if (event.persisted) { stopped = false; submitting = false; schedule(10000); }
    });
    schedule(10000);
})();
