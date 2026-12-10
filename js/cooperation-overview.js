/** ISO dates allow inclusive comparisons without timezone conversion. */
function cooperationMatchesFilters(row, selected) {
    if (selected.type && row.type !== selected.type) return false;
    if (selected.status && row.status !== selected.status) return false;
    if (selected.organization && row.organization !== selected.organization) return false;
    if (selected.from && selected.to && selected.from > selected.to) return false;
    if (selected.from || selected.to) {
        if (row.datesKnown !== '1' || !row.start) return false;
        if (selected.from && row.end && row.end < selected.from) return false;
        if (selected.to && row.start > selected.to) return false;
    }
    return true;
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-cooperation-overview]');
    if (!root) return;
    const selected = {type: '', status: '', organization: '', from: '', to: ''};
    const organization = root.querySelector('#cooperation-organization');
    const from = root.querySelector('#filter-from');
    const to = root.querySelector('#filter-to');
    const periodError = root.querySelector('[data-period-error]');
    const table = new DataTable('#cooperations-table', {
        responsive: true,
        pageLength: root.dataset?.reportDate ? 5 : 25,
        order: [[5, 'asc'], [3, 'desc'], [0, 'asc']],
        columnDefs: [
            {targets: 1, visible: false},
            {targets: 5, visible: false, searchable: false}
        ]
    });
    table.search.fixed('cooperation-filters', (_search, _data, index) =>
        cooperationMatchesFilters(table.row(index).node().dataset, selected)
    );
    function applyFilters() {
        selected.organization = organization.value;
        selected.from = from?.value || '';
        selected.to = to?.value || '';
        if (periodError) periodError.hidden = !(selected.from && selected.to && selected.from > selected.to);
        root.querySelectorAll('[data-cooperation-filter]').forEach(link => {
            const active = selected[link.dataset.cooperationFilter] === link.dataset.value;
            link.closest('tr').classList.toggle('active', active);
            if (active) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        });
        table.draw();
        if (root.dataset?.reportDate) root.dispatchEvent(new CustomEvent('cooperation:filters', {detail: {...selected}}));
    }
    root.querySelectorAll('[data-cooperation-filter]').forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            const group = link.dataset.cooperationFilter;
            selected[group] = selected[group] === link.dataset.value ? '' : link.dataset.value;
            applyFilters();
        });
    });
    [organization, from, to].filter(Boolean).forEach(input => input.addEventListener('change', applyFilters));
    root.querySelector('[data-reset-period]')?.addEventListener('click', () => {
        from.value = to.value = '';
        applyFilters();
    });
    root.querySelector('[data-reset-cooperation-filters]').addEventListener('click', () => {
        selected.type = selected.status = '';
        organization.value = organization.type === 'hidden' ? organization.defaultValue : '';
        if (from) from.value = '';
        if (to) to.value = '';
        table.search('');
        applyFilters();
    });
});
