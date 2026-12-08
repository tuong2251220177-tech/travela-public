document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('register-form');
    if (!form) return;
    form.noValidate = true;
    const fields = {fullName:'validate_username_regis',email_register:'validate_email_regis',password_register:'validate_password_regis',re_pass:'validate_repass'};
    const status = document.createElement('p'); status.setAttribute('role','status'); form.append(status);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('[type="submit"]');
        if (button.disabled) return;
        Object.entries(fields).forEach(([name,id]) => { document.getElementById(id).textContent=''; form.elements[name].removeAttribute('aria-invalid'); });
        status.textContent='Đang tạo tài khoản…'; button.disabled=true;
        try {
            const response = await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'}});
            if (response.status === 419) {
                status.textContent='Phiên đăng ký đã hết hạn hoặc thay đổi ở tab khác. ';
                const reload=document.createElement('button'); reload.type='button'; reload.textContent='Tải lại trang';
                reload.addEventListener('click',()=>window.location.reload()); status.append(reload);
                return;
            }
            const data = await response.json();
            if (response.ok && data.success) { form.reset(); status.textContent=data.message; }
            else if (data.errors) {
                status.textContent='Vui lòng kiểm tra các ô được báo lỗi.';
                Object.entries(data.errors).forEach(([name,messages]) => {
                    const target=document.getElementById(fields[name]);
                    if (target) { target.style.display='block'; target.textContent=messages[0]; form.elements[name].setAttribute('aria-invalid','true'); form.elements[name].setAttribute('aria-describedby',fields[name]); }
                });
                form.querySelector('[aria-invalid="true"]')?.focus();
            } else status.textContent=response.status===429 ? 'Bạn gửi quá nhiều lần. Vui lòng chờ một phút.' : 'Chưa tạo được tài khoản. Vui lòng thử lại sau.';
        } catch { status.textContent='Không kết nối được máy chủ. Vui lòng thử lại.'; }
        finally { button.disabled=false; }
    });
});
