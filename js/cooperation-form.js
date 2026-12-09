document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('cooperation-form');
    const preview = form?.querySelector('[data-existing-cooperations]');
    const field = form?.querySelector('[data-organization-field][data-input-name="values[organization]"]');
    if (!preview || !field) return;
    field.closest('.data-module').after(preview);
    const labels = JSON.parse(preview.dataset.labels);
    const status = preview.querySelector('[data-existing-status]');
    const list = preview.querySelector('[data-existing-list]');
    let request;
    let version = 0;

    async function update() {
        const current = ++version;
        request?.abort();
        const id = field.querySelector('[data-org-id]')?.dataset.orgId;
        preview.hidden = !id;
        list.replaceChildren();
        list.hidden = true;
        status.hidden = false;
        if (!id) return;
        status.textContent = labels.loading;
        request = new AbortController();
        try {
            const response = await fetch(ROOTPATH + '/api/cooperations/organization/' + encodeURIComponent(id), {signal: request.signal});
            if (!response.ok) throw new Error('Unable to load cooperations');
            const result = await response.json();
            if (current !== version) return;
            status.hidden = result.data.length > 0;
            status.textContent = labels.empty;
            list.hidden = result.data.length === 0;
            result.data.forEach(row => {
                const item = document.createElement('li');
                const link = document.createElement('a');
                link.href = row.url;
                link.textContent = row.title;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                const details = document.createElement('small');
                details.className = 'd-block text-muted';
                details.textContent = [row.origin, row.period, row.status].join(' · ');
                item.append(link, details);
                list.append(item);
            });
        } catch (error) {
            if (current !== version || error.name === 'AbortError') return;
            status.textContent = labels.error;
        }
    }
    field.addEventListener('change', update);
    form.addEventListener('reset', () => setTimeout(update, 0));
    update();
});
