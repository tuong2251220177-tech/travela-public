(() => {
    const hero = document.querySelector('.travela-slideshow');
    if (!hero) return;
    const slides = [...hero.querySelectorAll('[data-hero-slide]')];
    const selectors = [...hero.querySelectorAll('[data-hero-select]')];
    const count = hero.querySelector('[data-hero-count]');
    const rotation = hero.querySelector('[data-hero-rotation]');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const durations = [12000, 7000];
    let running = !motion.matches;
    let inView = true;
    let elapsed = 0;
    let previousTime = Date.now();
    let active = 0;
    const updateRotation = () => {
        rotation.textContent = running ? 'Dừng tự chuyển' : 'Bật tự chuyển';
        count.setAttribute('aria-live', running ? 'off' : 'polite');
    };
    const show = index => {
        elapsed = 0;
        previousTime = Date.now();
        hero.style.setProperty('--slide-progress', '0%');
        active = (index + slides.length) % slides.length;
        slides.forEach((slide, position) => {
            const selected = position === active;
            slide.classList.toggle('is-active', selected);
            slide.setAttribute('aria-hidden', String(!selected));
            slide.inert = !selected;
        });
        selectors.forEach((button, position) => button.setAttribute('aria-pressed', String(position === active)));
        count.textContent = active === 0 ? 'Hội An · Miền ký ức' : 'Hạ Long · Minh họa hành trình';
        const video = hero.querySelector('.hero-video');
        if (video) {
            video.dataset.slideInactive = String(active !== 0);
            document.dispatchEvent(new Event('hero:slidechange'));
        }
    };
    selectors.forEach((button, index) => button.addEventListener('click', () => show(index)));
    hero.querySelector('[data-hero-previous]').addEventListener('click', () => show(active - 1));
    hero.querySelector('[data-hero-next]').addEventListener('click', () => show(active + 1));
    hero.querySelector('.hero-slide-controls').addEventListener('keydown', event => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        show(active + (event.key === 'ArrowRight' ? 1 : -1));
    });
    hero.querySelector('.hero-slide-controls').hidden = false;
    rotation.addEventListener('click', () => {
        running = !running;
        previousTime = Date.now();
        updateRotation();
    });
    hero.addEventListener('focusin', event => {
        if (event.target === rotation) return;
        running = false;
        updateRotation();
    });
    document.addEventListener('visibilitychange', () => { previousTime = Date.now(); });
    motion.addEventListener('change', () => {
        if (motion.matches) running = false;
        updateRotation();
    });
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(entries => {
            inView = entries[0].isIntersecting;
            previousTime = Date.now();
        }).observe(hero);
    }
    window.setInterval(() => {
        const now = Date.now();
        const delta = now - previousTime;
        previousTime = now;
        if (!running || !inView || document.hidden) return;
        elapsed += delta;
        hero.style.setProperty('--slide-progress', `${Math.min(100, elapsed / durations[active] * 100)}%`);
        if (elapsed >= durations[active]) show(active + 1);
    }, 100);
    updateRotation();
    show(0);
})();
