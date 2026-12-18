document.addEventListener('DOMContentLoaded', () => {
    const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: 'base' });
    DataTable.ext.type.order['initiative-natural-asc'] = (a, b) => collator.compare(a ?? '', b ?? '');
    DataTable.ext.type.order['initiative-natural-desc'] = (a, b) => collator.compare(b ?? '', a ?? '');

    document.querySelectorAll('[data-initiative-overview]').forEach(root => {
        const tableElement = root.querySelector('[data-overview-table]');
        const headers = Array.from(tableElement.querySelectorAll('thead th'));
        // Read the DOM once instead of relying on automatic HTML5 attribute mappings.
        const data = Array.from(tableElement.tBodies[0].rows, row => ({
            status: { ...row.dataset },
            cells: Array.from(row.cells, cell => ({
                display: cell.innerHTML,
                sort: cell.dataset.order ?? cell.textContent,
                search: cell.dataset.search ?? cell.textContent
            }))
        }));
        const rankColumn = headers.findIndex(header => header.dataset.column === 'rank');
        const selected = { state: root.dataset.initialState || null, archive: null, type: null, initiative: null };
        const table = new DataTable(tableElement, {
            data: data,
            responsive: true,
            pageLength: 25,
            orderFixed: [[rankColumn, 'asc']],
            order: [[0, 'asc']],
            columns: headers.map((header, index) => ({
                data: row => row.cells[index].display,
                render: (display, type, row) => {
                    if (type === 'sort' || type === 'type') return row.cells[index].sort;
                    if (type === 'filter') return row.cells[index].search;
                    return display;
                },
                name: header.dataset.column,
                visible: !header.hasAttribute('data-hidden'),
                searchable: !header.hasAttribute('data-hidden'),
                ...(header.hasAttribute('data-natural') ? { type: 'initiative-natural' } : {})
            })),
            dom: 'fBrtip',
            buttons: downloadTableButtons(document.title, ':visible')
        });
        table.search.fixed('initiative-filters', (_search, _data, index) => {
            const row = table.row(index).data().status;
            if (selected.state === 'active' && row.active !== '1') return false;
            if (selected.state === 'past' && row.active !== '0') return false;
            if (selected.state && !['active', 'past'].includes(selected.state) && selected.state !== row.state) return false;
            if (selected.archive !== null && selected.archive !== row.archive) return false;
            if (selected.type !== null && selected.type !== row.type) return false;
            if (selected.initiative !== null && selected.initiative !== row.initiative) return false;
            return true;
        });

        function applyFilters() {
            const badges = root.querySelector('[data-active-filters]');
            badges.replaceChildren();
            root.querySelectorAll('[data-list-filter]').forEach(link => {
                const active = selected[link.dataset.listFilter] === link.dataset.filterValue;
                link.closest('tr').classList.toggle('active', active);
                if (active) link.setAttribute('aria-current', 'true');
                else link.removeAttribute('aria-current');
            });
            root.querySelectorAll('[data-filter-group]').forEach(group => {
                const key = group.dataset.filterGroup;
                const chosen = Array.from(group.querySelectorAll('[data-filter-value]'))
                    .find(link => link.dataset.filterValue === selected[key]);
                if (!chosen) return;
                const badge = document.createElement('span');
                badge.className = 'badge mb-5';
                const label = document.createElement('b');
                label.textContent = group.dataset.label + ': ';
                const value = document.createElement('span');
                value.textContent = chosen.textContent.trim();
                const remove = document.createElement('a');
                remove.href = '#';
                remove.className = 'ml-5';
                remove.textContent = '×';
                remove.setAttribute('aria-label', root.querySelector(`[data-clear-filter="${key}"]`).getAttribute('aria-label') + ': ' + value.textContent);
                remove.addEventListener('click', event => { event.preventDefault(); selected[key] = null; applyFilters(); });
                badge.append(label, value, remove);
                badges.append(badge);
            });
            table.draw();
        }
        root.querySelectorAll('[data-list-filter]').forEach(link => {
            link.addEventListener('click', event => {
                event.preventDefault();
                const group = link.dataset.listFilter;
                const value = link.dataset.filterValue;
                selected[group] = selected[group] === value ? null : value;
                // Avoid a hidden contradiction with the initial active-only filter.
                if (group === 'archive' && selected.archive === '1' && selected.state === 'active') selected.state = null;
                if (group === 'state' && selected.state === 'active' && selected.archive === '1') selected.archive = null;
                applyFilters();
            });
        });
        root.querySelectorAll('[data-clear-filter]').forEach(link => {
            link.addEventListener('click', event => { event.preventDefault(); selected[link.dataset.clearFilter] = null; applyFilters(); });
        });
        applyFilters();
    });
});
