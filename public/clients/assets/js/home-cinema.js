(() => {
    const updateHeader = () => document.body.classList.toggle('header-scrolled', window.scrollY > 50);
    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });

    const video = document.querySelector('.hero-video');
    const toggle = document.querySelector('.hero-video-toggle');
    if (!video || !toggle) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const playlist = JSON.parse(video.dataset.playlist || '[]');
    const failedVideos = new Set();
    let videoIndex = 0;
    let wantsPlayback = !reducedMotion.matches && !navigator.connection?.saveData;
    let inView = true;
    let loaded = false;
    const updateLabel = () => {
        toggle.textContent = video.paused ? 'Phát video' : 'Tạm dừng video';
    };
    const play = () => {
        if (!loaded) {
            const source = video.querySelector('source');
            source.src = playlist[videoIndex] || source.dataset.src;
            source.removeAttribute('type');
            video.load();
            loaded = true;
        }
        video.play().catch(error => {
            if (error.name === 'AbortError' || error.name === 'NotSupportedError') return;
            wantsPlayback = false;
            updateLabel();
        });
    };
    const syncPlayback = () => {
        if (wantsPlayback && inView && !document.hidden && video.dataset.slideInactive !== 'true') play();
        else video.pause();
    };
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        wantsPlayback = video.paused;
        syncPlayback();
    });
    video.addEventListener('play', updateLabel);
    video.addEventListener('pause', updateLabel);
    const nextVideo = () => {
        for (let offset = 1; offset <= playlist.length; offset++) {
            const nextIndex = (videoIndex + offset) % playlist.length;
            if (!failedVideos.has(nextIndex)) {
                videoIndex = nextIndex;
                loaded = false;
                syncPlayback();
                return;
            }
        }
        wantsPlayback = false;
        video.hidden = true;
        toggle.hidden = true;
    };
    video.addEventListener('ended', nextVideo);
    const handleVideoError = () => {
        failedVideos.add(videoIndex);
        nextVideo();
    };
    video.querySelector('source').addEventListener('error', handleVideoError);
    video.addEventListener('error', handleVideoError);
    document.addEventListener('visibilitychange', syncPlayback);
    document.addEventListener('hero:slidechange', syncPlayback);
    reducedMotion.addEventListener('change', () => {
        wantsPlayback = !reducedMotion.matches && !navigator.connection?.saveData;
        syncPlayback();
    });
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(entries => {
            inView = entries[0].isIntersecting;
            syncPlayback();
        }).observe(video.closest('section'));
    }
    updateLabel();
    syncPlayback();
})();
