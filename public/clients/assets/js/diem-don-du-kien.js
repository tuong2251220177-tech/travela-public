(() => {
    const box = document.getElementById('booking-pickup-preview');
    if (!box) return;
    const point = document.getElementById('booking-pickup-point');
    const time = document.getElementById('booking-pickup-time');
    const map = document.getElementById('booking-pickup-map');
    let key = '', sequence = 0, timer, pending;
    window.refreshPickupPreview = () => {
        const values = { tourId: document.getElementById('tourId').value,
            adults: document.getElementById('numAdults').value, children: document.getElementById('numChildren').value,
            transportOptionId: document.getElementById('transport-option').value };
        const query = new URLSearchParams(values).toString();
        if (key === query) return;
        key = query;
        const current = ++sequence;
        clearTimeout(timer);
        if (pending) pending.abort();
        point.textContent = 'Đang kiểm tra điểm đón…';
        time.textContent = '';
        map.hidden = true;
        map.removeAttribute('href');
        timer = setTimeout(async () => {
            pending = new AbortController();
            try {
                const response = await fetch(`${box.dataset.url}?${query}`, { headers: { Accept: 'application/json' }, signal: pending.signal });
                if (!response.ok) throw new Error('pickup');
                const data = await response.json();
                if (current !== sequence) return;
                point.textContent = data.point || 'Điểm đón đang được xác nhận. Vui lòng liên hệ Travela để biết nơi tập trung trước khi đặt.';
                time.textContent = data.date || data.time ? `${data.date || 'Ngày đang xác nhận'} · ${data.time || 'Giờ đang xác nhận'}` : '';
                if (data.point) {
                    map.href = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(data.point)}`;
                    map.hidden = false;
                }
            } catch (error) {
                if (current !== sequence || error.name === 'AbortError') return;
                key = '';
                point.textContent = 'Chưa tải được điểm đón. Vui lòng tải lại trang hoặc liên hệ Travela trước khi đặt.';
            }
        }, 200);
    };
    window.refreshPickupPreview();
})();
