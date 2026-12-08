document.addEventListener('DOMContentLoaded', () => {
    const query = document.getElementById('help-query');
    const groups = [...document.querySelectorAll('[data-help-group]')];
    const topics = [...document.querySelectorAll('[data-help-topic]')];
    const normalize = text => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g, 'd').toLowerCase();
    const topicFromHash = () => groups.some(group => `#${group.id}` === window.location.hash) ? window.location.hash.slice(1) : '';
    const clearHash = () => window.history.replaceState(null, '', window.location.pathname + window.location.search);
    let selected = topicFromHash();
    const filter = () => {
        const words = normalize(query.value.trim()).split(/\s+/).filter(Boolean);
        let count = 0;
        groups.forEach(group => {
            let visible = 0;
            group.querySelectorAll('details').forEach(detail => {
                const matches = (!selected || selected === group.dataset.helpGroup) && words.every(word => normalize(detail.textContent).includes(word));
                detail.hidden = !matches;
                if (words.length) detail.open = matches;
                if (matches) visible++;
            });
            group.hidden = visible === 0;
            count += visible;
        });
        topics.forEach(topic => {
            if (topic.dataset.helpTopic === selected) topic.setAttribute('aria-current', 'true');
            else topic.removeAttribute('aria-current');
        });
        document.getElementById('help-results').textContent = `Hiển thị ${count} câu hỏi`;
        document.getElementById('help-empty').hidden = count !== 0;
    };
    topics.forEach(topic => topic.addEventListener('click', () => {
        selected = topic.dataset.helpTopic;
        query.value = '';
        filter();
    }));
    query.addEventListener('input', () => { selected = ''; clearHash(); filter(); });
    document.getElementById('help-search').addEventListener('submit', event => {
        event.preventDefault();
        selected = '';
        clearHash();
        filter();
        document.getElementById('cau-hoi').scrollIntoView({block: 'start'});
    });
    document.getElementById('help-reset').addEventListener('click', () => {
        selected = '';
        clearHash();
        query.value = '';
        groups.forEach(group => group.querySelectorAll('details').forEach(detail => { detail.open = false; }));
        filter();
    });
    window.addEventListener('hashchange', () => {
        selected = topicFromHash();
        query.value = '';
        filter();
    });
    filter();
});
