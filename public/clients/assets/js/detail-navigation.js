(() => {
    const tabs = document.querySelector('.detail-tabs');
    const header = document.querySelector('.site-header');
    if (!tabs || !header) return;
    const links = [...tabs.querySelectorAll('a[href^="#"]')];
    const sections = links.map(link => document.querySelector(link.hash));
    let scheduled = false;
    const update = () => {
        const headerHeight = header.getBoundingClientRect().height;
        const offset = headerHeight + tabs.getBoundingClientRect().height + 24;
        document.documentElement.style.setProperty('--detail-header-height', headerHeight + 'px');
        document.documentElement.style.setProperty('--detail-anchor-offset', offset + 'px');
        let active = 0;
        sections.forEach((section, index) => {
            if (section && section.getBoundingClientRect().top <= offset + 4) active = index;
        });
        links.forEach((link, index) => {
            if (index === active) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
        scheduled = false;
    };
    const schedule = () => {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(update);
    };
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);
    window.addEventListener('load', schedule);
    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(schedule);
        observer.observe(header);
        observer.observe(tabs);
    }
    update();
})();
