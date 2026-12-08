(() => {
    let active = null;
    const close = () => {
        if (!active) return;
        active.querySelector('.dashboard-chart-trigger').setAttribute('aria-expanded', 'false');
        active.querySelector('.dashboard-chart-tooltip').classList.remove('is-visible');
        active.classList.remove('is-selected');
        active = null;
    };
    const position = () => {
        if (!active) return;
        const tooltip = active.querySelector('.dashboard-chart-tooltip');
        const bar = active.querySelector('.dashboard-chart-bar').getBoundingClientRect();
        tooltip.style.left = Math.max(8, Math.min(window.innerWidth - tooltip.offsetWidth - 8, bar.left + bar.width / 2 - tooltip.offsetWidth / 2)) + 'px';
        tooltip.style.top = Math.max(8, bar.top - tooltip.offsetHeight - 12) + 'px';
    };
    document.querySelectorAll('.dashboard-chart-trigger').forEach((button) => {
        button.addEventListener('click', () => {
            const column = button.closest('.dashboard-chart-column');
            const repeated = active === column;
            close();
            if (repeated) return;
            active = column;
            button.setAttribute('aria-expanded', 'true');
            column.classList.add('is-selected');
            column.querySelector('.dashboard-chart-tooltip').classList.add('is-visible');
            position();
        });
    });
    document.addEventListener('click', (event) => {
        if (active && !active.contains(event.target)) close();
    });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });
    window.addEventListener('resize', close);
    window.addEventListener('scroll', close, true);
})();
