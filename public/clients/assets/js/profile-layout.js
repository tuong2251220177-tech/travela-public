document.addEventListener('DOMContentLoaded', () => {
    const avatarForm = document.querySelector('.profile-avatar-form');
    const passwordForm = document.querySelector('.profile-password-form');
    const profileForm = document.querySelector('.profile-page .updateUser');
    if (!profileForm) return;

    const email = profileForm.elements.email;
    const confirmation = profileForm.elements.currentPassword;
    const confirmationField = confirmation.closest('.profile-field');
    let savedEmail = email.value.trim().toLowerCase();
    const updateConfirmation = () => {
        const changed = email.value.trim().toLowerCase() !== savedEmail;
        confirmationField.hidden = !changed;
        confirmation.disabled = !changed;
        if (!changed) confirmation.value = '';
    };
    email.addEventListener('input', updateConfirmation);
    email.addEventListener('change', updateConfirmation);
    updateConfirmation();

    const menuLinks = document.querySelectorAll('.profile-menu a[href^="#"]');
    const updateMenu = () => {
        const target = location.hash === '#profile-security' ? '#profile-security' : '#profile-information';
        menuLinks.forEach(link => {
            if (link.getAttribute('href') === target) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
    };
    window.addEventListener('hashchange', updateMenu);
    updateMenu();

    document.querySelectorAll('.profile-page input[type="password"]').forEach(input => {
        const wrapper = document.createElement('div');
        wrapper.className = 'profile-password-control';
        input.before(wrapper);
        wrapper.append(input);
        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'profile-password-toggle';
        toggle.textContent = 'Hiện';
        toggle.setAttribute('aria-label', 'Hiện mật khẩu');
        toggle.setAttribute('aria-controls', input.id);
        toggle.setAttribute('aria-pressed', 'false');
        const hidePassword = () => {
            input.type = 'password';
            toggle.textContent = 'Hiện';
            toggle.setAttribute('aria-label', 'Hiện mật khẩu');
            toggle.setAttribute('aria-pressed', 'false');
        };
        toggle.addEventListener('click', () => {
            if (input.type === 'text') hidePassword();
            else {
                input.type = 'text';
                toggle.textContent = 'Ẩn';
                toggle.setAttribute('aria-label', 'Ẩn mật khẩu');
                toggle.setAttribute('aria-pressed', 'true');
            }
        });
        input.form.addEventListener('reset', hidePassword);
        input.form.addEventListener('profile:saved', hidePassword);
        wrapper.append(toggle);
    });

    const upload = avatarForm.elements.avatar;
    const fileName = document.createElement('span');
    fileName.className = 'profile-file-name';
    fileName.setAttribute('aria-live', 'polite');
    const updateFileName = () => { fileName.textContent = upload.files[0]?.name || 'Chưa chọn ảnh'; };
    upload.classList.add('profile-file-input');
    avatarForm.querySelector('label[for="profile-avatar-upload"]').classList.add('profile-file-label');
    upload.after(fileName);
    upload.addEventListener('change', updateFileName);
    avatarForm.addEventListener('reset', () => setTimeout(updateFileName, 0));
    updateFileName();

    profileForm.addEventListener('reset', () => {
        profileForm.querySelectorAll('.profile-error').forEach(element => element.remove());
        profileForm.querySelectorAll('[aria-invalid]').forEach(element => {
            element.removeAttribute('aria-invalid');
            element.removeAttribute('aria-describedby');
        });
        profileForm.querySelector('[role="status"]').textContent = '';
        setTimeout(updateConfirmation, 0);
    });
    profileForm.addEventListener('profile:saved', () => {
        savedEmail = email.value.trim().toLowerCase();
        updateConfirmation();
        document.querySelectorAll('[data-profile-name]').forEach(element => {
            element.textContent = profileForm.elements.fullName.value;
        });
        document.querySelectorAll('[data-profile-email]').forEach(element => {
            element.textContent = profileForm.elements.email.value;
        });
        Array.from(profileForm.elements).forEach(element => {
            if (element.tagName === 'INPUT') element.defaultValue = element.value;
        });
    });

    [avatarForm, passwordForm].forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const button = form.querySelector('[type="submit"]');
            if (button.disabled) return;
            const status = form.querySelector('[role="status"]');
            const file = form === avatarForm ? form.elements.avatar.files[0] : null;
            status.dataset.error = 'false';
            status.dataset.state = 'loading';
            if (file && file.size > 5 * 1024 * 1024) {
                status.dataset.error = 'true';
                status.textContent = 'Ảnh không được lớn hơn 5 MB.';
                return;
            }
            button.disabled = true;
            status.textContent = 'Đang lưu…';
            try {
                const response = await fetch(form.action, {
                    method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }
                });
                if (response.status === 419) throw new Error('Phiên đã hết hạn. Vui lòng tải lại trang.');
                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Chưa lưu được. Vui lòng thử lại.'));
                }
                status.textContent = data.message;
                status.dataset.state = 'success';
                if (file) {
                    const reader = new FileReader();
                    reader.addEventListener('load', () => {
                        document.querySelectorAll('[data-profile-avatar]').forEach(image => { image.src = reader.result; });
                    });
                    reader.readAsDataURL(file);
                }
                form.reset();
            } catch (error) {
                status.dataset.error = 'true';
                status.textContent = error.message || 'Không kết nối được máy chủ. Vui lòng thử lại.';
            } finally {
                button.disabled = false;
            }
        });
    });
});
