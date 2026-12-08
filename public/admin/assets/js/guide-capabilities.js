(() => {
    const tour = document.getElementById('assignment-tour');
    const guide = document.getElementById('guide-select');
    if (!tour || !guide) return;
    function update() {
        const memberInfo = tour.selectedOptions[0]?.dataset.languages;
        document.getElementById('group-languages').textContent = memberInfo || 'Chọn đoàn để xem.';
        const option = guide.selectedOptions[0];
        const needs = JSON.parse(tour.selectedOptions[0]?.dataset.needs || '{"languages":[],"unknown":0}');
        const match = document.getElementById('language-match');
        if (match) {
            const known = JSON.parse(option?.dataset.languageList || '[]');
            const missing = needs.languages.filter(language => !known.includes(language));
            const candidates = Array.from(guide.options).filter(o => o.value && !o.disabled && needs.languages.length && needs.languages.every(l => JSON.parse(o.dataset.languageList || '[]').includes(l)));
            match.textContent = !tour.value ? 'Chọn đoàn để đối chiếu ngoại ngữ.' :
                (needs.languages.length ? 'Ngôn ngữ cần: ' + needs.languages.join(', ') : 'Chưa đủ dữ liệu ngôn ngữ để gợi ý.') +
                (option?.value && needs.languages.length ? '\nHDV đang chọn: ' + (missing.length ? 'chưa khai báo ' + missing.join(', ') : 'đã khai báo đủ các ngôn ngữ trên') : '') +
                (needs.languages.length ? '\nHDV có ngoại ngữ phù hợp trong danh sách đang khả dụng: ' + (candidates.map(o => o.dataset.title || o.textContent.trim()).join('; ') || 'Chưa có') : '') +
                (needs.unknown ? '\nCó ' + needs.unknown + ' khách chưa khai báo hoặc ngôn ngữ cần xác minh.' : '') +
                '\nĐây là đối chiếu hồ sơ khai báo; admin cần kiểm tra trình độ, chuyên môn và lịch trước khi phân công.';
        }
        document.getElementById('guide-capabilities').textContent = option?.value
            ? `Chuyên môn: ${option.dataset.skills || 'Chưa cập nhật'}\nNgoại ngữ: ${option.dataset.languages || 'Chưa cập nhật'}\nBằng cấp / kinh nghiệm: ${option.dataset.qualifications || 'Chưa cập nhật'}`
            : 'Chọn hướng dẫn viên để xem.';
    }
    tour.addEventListener('change', update);
    guide.addEventListener('change', update);
    document.getElementById('guide-search')?.addEventListener('input', update);
    new MutationObserver(update).observe(guide, {subtree:true, attributes:true, attributeFilter:['disabled'], childList:true});
    update();
})();
