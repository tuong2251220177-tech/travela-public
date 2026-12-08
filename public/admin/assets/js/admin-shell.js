(() => {
    const sidebar = document.getElementById('admin-shell-sidebar');
    if (!sidebar) return;
    const body = document.body;
    const toggle = document.getElementById('shell-toggle');
    const close = document.getElementById('shell-close');
    const backdrop = document.getElementById('shell-backdrop');
    const header = document.getElementById('admin-shell-header');
    const content = document.querySelector('.main_container > .right_col');
    const mobile = window.matchMedia('(max-width: 991px)');
    const tours = document.getElementById('shell-tours');
    const toursToggle = document.getElementById('shell-tours-toggle');
    const panelButtons = [...header.querySelectorAll('[data-shell-panel]')];
    let collapsed = false;
    try { collapsed = localStorage.getItem('travela-admin-sidebar') === 'collapsed'; } catch {}
    const closePanels = () => panelButtons.forEach(button => {
        document.getElementById(button.dataset.shellPanel).hidden = true;
        button.setAttribute('aria-expanded', 'false');
    });
    const setMobileOpen = open => {
        body.classList.toggle('shell-mobile-open', open);
        backdrop.hidden = !open;
        header.inert = open;
        if (content) content.inert = open;
        sidebar.inert = mobile.matches && !open;
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Đóng menu' : 'Mở menu');
        if (open) { closePanels(); close.focus(); }
    };
    const setCollapsed = value => {
        collapsed = value;
        body.classList.toggle('shell-collapsed', value);
        toggle.setAttribute('aria-expanded', String(!value));
        toggle.setAttribute('aria-label', value ? 'Mở rộng menu' : 'Thu gọn menu');
        if (value) {
            tours.hidden = true;
            toursToggle.setAttribute('aria-expanded', 'false');
        }
    };
    const positionTours = () => {
        const top = Math.max(12, Math.min(toursToggle.getBoundingClientRect().top, window.innerHeight - 130));
        sidebar.style.setProperty('--shell-submenu-top', top + 'px');
    };
    const syncViewport = () => {
        const focusWasInSidebar = sidebar.contains(document.activeElement);
        setMobileOpen(false);
        if (!mobile.matches) setCollapsed(collapsed);
        if ((mobile.matches && focusWasInSidebar) || document.activeElement === close) toggle.focus();
    };
    toggle.addEventListener('click', () => {
        if (mobile.matches) setMobileOpen(true);
        else {
            setCollapsed(!collapsed);
            try { localStorage.setItem('travela-admin-sidebar', collapsed ? 'collapsed' : 'expanded'); } catch {}
            window.dispatchEvent(new Event('resize'));
        }
    });
    const dismissMobile = () => { setMobileOpen(false); toggle.focus(); };
    close.addEventListener('click', dismissMobile);
    backdrop.addEventListener('click', dismissMobile);
    toursToggle.addEventListener('click', () => {
        positionTours();
        tours.hidden = !tours.hidden;
        toursToggle.setAttribute('aria-expanded', String(!tours.hidden));
    });
    sidebar.querySelector('.shell-menu').addEventListener('scroll', positionTours);
    panelButtons.forEach(button => button.addEventListener('click', () => {
        const panel = document.getElementById(button.dataset.shellPanel);
        const opening = panel.hidden;
        closePanels();
        panel.hidden = !opening;
        button.setAttribute('aria-expanded', String(opening));
    }));
    document.addEventListener('click', event => {
        if (!event.target.closest('.shell-dropdown')) closePanels();
        if (collapsed && !mobile.matches && !tours.contains(event.target) && !toursToggle.contains(event.target)) {
            tours.hidden = true;
            toursToggle.setAttribute('aria-expanded', 'false');
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            const activePanel = panelButtons.find(button => button.getAttribute('aria-expanded') === 'true');
            closePanels();
            if (activePanel) activePanel.focus();
            if (body.classList.contains('shell-mobile-open')) dismissMobile();
            if (collapsed && !mobile.matches && !tours.hidden) {
                tours.hidden = true;
                toursToggle.setAttribute('aria-expanded', 'false');
                toursToggle.focus();
            }
        }
        if (event.key === 'Tab' && body.classList.contains('shell-mobile-open')) {
            const focusable = [...sidebar.querySelectorAll('a[href],button')].filter(element => element.getClientRects().length);
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });
    header.addEventListener('focusout', () => setTimeout(() => {
        if (!header.contains(document.activeElement)) closePanels();
    }, 0));
    mobile.addEventListener('change', syncViewport);
    syncViewport();
})();
