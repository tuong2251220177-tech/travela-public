(() => {
    const form = document.getElementById('admin-profile-edit-form');
    const dialog = document.getElementById('admin-profile-editor');
    const save = document.getElementById('admin-profile-save');
    let dirty = false;
    let busy = false;
    form.addEventListener('input', () => { dirty = true; });
    const allowClose = () => !busy && (!dirty || window.confirm('Bạn có thay đổi chưa lưu. Đóng và bỏ thay đổi?'));
    dialog.querySelectorAll('[data-close-guide]').forEach((button) => button.addEventListener('click', (event) => {
        if (!allowClose()) { event.preventDefault(); event.stopImmediatePropagation(); }
    }, true));
    dialog.addEventListener('cancel', (event) => { if (!allowClose()) event.preventDefault(); });
    dialog.addEventListener('close', () => { form.reset(); dirty = false; });
    window.addEventListener('beforeunload', (event) => { if (dirty || busy) { event.preventDefault(); event.returnValue = ''; } });
    document.getElementById('admin-toggle-password').addEventListener('click', (event) => {
        const show = event.currentTarget.getAttribute('aria-pressed') !== 'true';
        ['password', 'password_confirmation', 'current_password'].forEach((name) => { form.elements[name].type = show ? 'text' : 'password'; });
        event.currentTarget.setAttribute('aria-pressed', String(show));
        event.currentTarget.textContent = show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu';
    });
    async function send(target) {
        const response = await fetch(target.action, {method:'POST', body:new FormData(target), headers:{Accept:'application/json'}, credentials:'same-origin'});
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.errors ? Object.values(data.errors).flat().join('\n') : (data.message || 'Không thể cập nhật. Vui lòng thử lại.'));
        return data;
    }
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (busy) return;
        busy = true; save.disabled = true;
        const result = form.querySelector('.admin-profile-result');
        result.textContent = 'Đang lưu…';
        try {
            const response = await send(form);
            for (const [name, selector] of [['fullName','[data-admin-name]'], ['email','[data-admin-email]'], ['address','[data-admin-address]']]) {
                document.querySelector(selector).textContent = response.data[name] || 'Chưa cung cấp';
                form.elements[name].value = response.data[name] || '';
                form.elements[name].defaultValue = response.data[name] || '';
            }
            ['password','password_confirmation','current_password'].forEach((name) => { form.elements[name].value = ''; });
            dirty = false;
            result.textContent = 'Đã lưu thông tin tài khoản.';
        } catch (error) { result.textContent = error.message; }
        finally { busy = false; save.disabled = false; }
    });
    const avatarForm = document.getElementById('admin-avatar-form');
    const avatarInput = document.getElementById('admin-avatar-file');
    const avatarSave = document.getElementById('admin-avatar-save');
    const avatarPreview = document.getElementById('admin-avatar-preview');
    const avatarName = document.getElementById('admin-avatar-name');
    const avatarResult = avatarForm.querySelector('.admin-profile-result');
    let savedAvatar = avatarPreview.src;
    let previewUrl = null;
    let selection = 0;
    let avatarBusy = false;
    let avatarValid = false;
    window.addEventListener('beforeunload', (event) => {
        if (avatarBusy || avatarValid) { event.preventDefault(); event.returnValue = ''; }
    });
    const clearPreview = () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        avatarPreview.src = savedAvatar;
    };
    avatarInput.addEventListener('change', async () => {
        const currentSelection = ++selection;
        const file = avatarInput.files[0];
        clearPreview();
        avatarValid = false;
        avatarSave.disabled = true;
        avatarResult.textContent = '';
        avatarName.textContent = file ? file.name : 'Chưa chọn ảnh mới';
        if (!file) return;
        try {
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) throw new Error('Vui lòng chọn ảnh JPG, PNG hoặc WebP.');
            if (file.size > 5 * 1024 * 1024) throw new Error('Ảnh không được vượt quá 5 MB.');
            const candidateUrl = URL.createObjectURL(file);
            previewUrl = candidateUrl;
            const candidate = new Image();
            await new Promise((resolve, reject) => {
                candidate.onload = resolve;
                candidate.onerror = () => reject(new Error('Không đọc được ảnh. Vui lòng chọn tệp khác.'));
                candidate.src = candidateUrl;
            });
            if (currentSelection !== selection) return;
            if (candidate.naturalWidth > 6000 || candidate.naturalHeight > 6000) throw new Error('Kích thước ảnh không được vượt quá 6000 × 6000 px.');
            avatarPreview.src = candidateUrl;
            avatarValid = true;
            avatarSave.disabled = false;
            avatarResult.textContent = 'Ảnh hợp lệ. Nhấn lưu để cập nhật.';
        } catch (error) {
            if (currentSelection !== selection) return;
            clearPreview();
            avatarInput.value = '';
            avatarResult.textContent = error.message;
        }
    });
    avatarForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = avatarSave;
        const result = avatarForm.querySelector('.admin-profile-result');
        if (avatarBusy || !avatarValid || button.disabled) return;
        avatarBusy = true;
        button.disabled = true;
        result.textContent = 'Đang tải ảnh…';
        try {
            const request = send(avatarForm);
            avatarInput.disabled = true;
            const response = await request;
            document.querySelectorAll('[data-admin-avatar], #navbarDropdown img, img.profile_img').forEach((image) => { image.src = response.url; });
            savedAvatar = response.url;
            clearPreview();
            avatarValid = false;
            avatarName.textContent = 'Chưa chọn ảnh mới';
            avatarForm.reset(); result.textContent = 'Đã cập nhật ảnh đại diện.';
        } catch (error) { result.textContent = error.message; }
        finally { avatarBusy = false; avatarInput.disabled = false; button.disabled = !avatarValid; }
    });
    window.addEventListener('pagehide', clearPreview);
})();
