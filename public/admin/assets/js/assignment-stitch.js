document.querySelectorAll('[data-select-group]').forEach((button) => {
    button.addEventListener('click', () => {
        const tourSelect = document.getElementById('assignment-tour');
        const guideSelect = document.getElementById('guide-select');
        const guideAvailable = Array.from(guideSelect.options).some((option) => option.value === button.dataset.currentGuide);
        tourSelect.value = button.dataset.selectGroup;
        guideSelect.value = guideAvailable ? button.dataset.currentGuide : '';
        tourSelect.dispatchEvent(new Event('change', { bubbles: true }));
        guideSelect.dispatchEvent(new Event('change', { bubbles: true }));
        document.getElementById('assignment-form').scrollIntoView({ block: 'start', behavior: 'smooth' });
        const guideTrigger = document.getElementById('guide-select-trigger');
        const nextControl = guideTrigger && !guideTrigger.disabled ? guideTrigger : document.getElementById('assignment-tour-trigger');
        nextControl?.focus({ preventScroll: true });
    });
});

const assignmentForm = document.getElementById('assignment-form');
const assignmentSubmit = document.getElementById('assignment-submit');
if (assignmentForm && assignmentSubmit) {
    const hint = document.createElement('p');
    hint.className = 'assignment-submit-hint';
    hint.setAttribute('role', 'status');
    assignmentSubmit.before(hint);
    const updateHint = () => {
        const tourSelect = document.getElementById('assignment-tour');
        const guideSelect = document.getElementById('guide-select');
        hint.textContent = !tourSelect.value ? 'Chọn đoàn, sau đó chọn hướng dẫn viên để lưu phân công.'
            : !guideSelect.value ? 'Đã chọn đoàn. Hãy chọn hướng dẫn viên ở bước 2.'
            : assignmentSubmit.disabled ? 'Chưa thể lưu. Kiểm tra cảnh báo lịch và hướng dẫn viên đã chọn.'
            : 'Kiểm tra giờ tập trung và số liên hệ trước khi lưu.';
    };
    assignmentForm.addEventListener('change', updateHint);
    new MutationObserver(updateHint).observe(assignmentSubmit, { attributes: true, attributeFilter: ['disabled'] });
    updateHint();
}
