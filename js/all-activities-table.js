/* Paged loading and tab-local state for the central All Activities table only. */
function setupAllActivitiesTable(options, context) {
    const fields = ['quarter', 'icon', 'activity', 'id', 'search-text', 'start', 'end', 'departments',
        'epub', 'raw_type', 'raw_subtype', 'title', 'authors', 'year', 'topics', 'affiliated', 'workflow', 'tags'];
    const filterColumns = { 7: 'unit', 9: 'type', 10: 'subtype', 14: 'topics', 15: 'affiliated', 16: 'workflow', 17: 'tags' };
    const filterTables = {
        unit: '#filter-unit', type: '#filter-type', subtype: '#filter-type .submenu',
        topics: '#filter-topics', affiliated: '#filter-affiliated', workflow: '#filter-workflows', tags: '#filter-tags'
    };
    const key = 'osiris:all-activities:v1:' + context.account + ':' + ROOTPATH + ':' + location.pathname + location.search;
    const hash = new URLSearchParams(location.hash.slice(1));
    let viewHash = location.hash;
    const explicit = [...Object.values(filterColumns), 'start', 'end', 'epub', 'search', 'page'].some(name => hash.has(name));
    let saved = null;
    try {
        saved = JSON.parse(sessionStorage.getItem(key));
        if (!saved || !Array.isArray(saved.columns) || saved.columns.length !== fields.length
            || !saved.columns.every(column => column && typeof column.visible === 'boolean')
            || ![5, 10, 25, 50, 100].includes(saved.length)
            || !Number.isInteger(saved.start) || saved.start < 0
            || !Array.isArray(saved.order) || !saved.order.every(order => Array.isArray(order)
                && (fields.includes(order[0]) || (Number.isInteger(order[0]) && order[0] >= 0 && order[0] < fields.length))
                && ['asc', 'desc'].includes(order[1]))
            || typeof saved.search?.search !== 'string'
            || !saved.activityFilters || typeof saved.activityFilters !== 'object' || Array.isArray(saved.activityFilters)
            || Object.entries(saved.activityFilters).some(([name, value]) => name === 'epub'
                ? typeof value !== 'boolean' : ![...Object.values(filterColumns), 'start', 'end'].includes(name) || typeof value !== 'string')
            || (explicit && saved.activityHash !== viewHash)) saved = null;
    } catch (error) { /* Storage can be unavailable without preventing table use. */ }
    let filters = saved ? { ...saved.activityFilters } : {};
    if (!saved) {
        [...Object.values(filterColumns), 'start', 'end'].forEach(name => {
            if (hash.get(name)) filters[name] = hash.get(name);
        });
        if (!filters.type && context.type) filters.type = context.type;
        if (['true', '1', 'yes'].includes(hash.get('epub'))) filters.epub = true;
        // Older links also used raw '+' characters or tag slugs in the hash.
        if (filters.tags && !$('#filter-tags a[data-type]').filter(function () {
            return $(this).attr('data-type') === filters.tags;
        }).length) {
            const raw = location.hash.slice(1).split('&').find(part => part.startsWith('tags='));
            let legacyTag = filters.tags;
            try { if (raw) legacyTag = decodeURIComponent(raw.slice(5)); } catch (error) { }
            const match = $('#filter-tags a[data-type]').filter(function () {
                return $(this).attr('data-type') === legacyTag || this.id === filters.tags.replace(/[^a-z0-9]+/gi, '-').toLowerCase() + '-btn';
            }).first();
            if (match.length) filters.tags = match.attr('data-type');
        }
    }
    let table;
    let needsFacets = true;
    let lastRequest = {};

    function updateResetButton(api = table) {
        if (!api) return;
        const active = api.search().trim() !== '' || Object.values(filters).some(Boolean);
        $(api.button('resetFilters:name').node()).toggleClass('d-none', !active);
    }

    function writeHash() {
        const current = new URLSearchParams(location.hash.slice(1));
        [...Object.values(filterColumns), 'start', 'end', 'epub', 'time', 'search', 'page'].forEach(name => current.delete(name));
        Object.entries(filters).forEach(([name, value]) => { if (value) current.set(name, String(value)); });
        if (table?.search()) current.set('search', table.search());
        history.replaceState(history.state, '', location.pathname + location.search + (current.size ? '#' + current : ''));
        viewHash = location.hash;
    }
    function renderFilters() {
        activeFilters.empty();
        Object.entries(filterTables).forEach(([name, selector]) => {
            const links = $(selector).find(name === 'type' ? 'a:not(.subitem)' : 'a[data-type]');
            links.removeClass('active');
            if (name !== 'subtype') links.closest('tr').removeClass('active');
            links.each(function () {
                const selected = $(this).attr('data-type') === filters[name];
                $(this).toggleClass('active', selected);
                if (selected && name !== 'subtype') $(this).closest('tr').addClass('active');
            });
        });
        $('#filter-type .submenu').hide();
        if (filters.type) $('#filter-type a:not(.subitem)').filter(function () {
            return $(this).attr('data-type') === filters.type;
        }).closest('tr').find('.submenu').show();
        Object.entries(filters).forEach(([name, value]) => {
            if (!value || name === 'epub') return;
            const column = Object.keys(filterColumns).find(column => filterColumns[column] === name);
            const title = name === 'start' ? headers[5].title : name === 'end' ? headers[6].title : headers[column]?.title || name;
            const badge = $('<span class="badge">').append($('<b>').text(title + ': '), $('<span>').text(String(value)));
            $('<a type="button" class="text-danger">').attr('aria-label', context.removeLabel).text('×').on('click', () => {
                delete filters[name];
                if (name === 'type') delete filters.subtype;
                redraw();
            }).appendTo(badge);
            activeFilters.append(badge);
        });
        minEl.value = filters.start || '';
        maxEl.value = filters.end || '';
        $('#epub-switch').prop('checked', !!filters.epub);
        updateResetButton();
    }
    function redraw() {
        renderFilters();
        writeHash();
        table.draw();
    }
    function renderCounts(facets) {
        Object.entries(filterTables).forEach(([name, selector]) => {
            const counts = new Map();
            (facets[name] || []).forEach(item => {
                const value = name === 'affiliated' ? (item._id ? 'yes' : 'no') : String(item._id);
                counts.set(value, (counts.get(value) || 0) + item.count);
            });
            if (!facets[name]) return;
            $(selector).find(name === 'type' ? 'a:not(.subitem)' : 'a[data-type]').each(function () {
                $(this).find('em.activity-count').remove();
                $('<em class="activity-count">').text(' ' + (counts.get($(this).attr('data-type')) || 0)).appendTo(this);
            });
        });
    }

    // Keep the existing native Excel/CSV/clipboard exporters. Load all matching
    // export fields only on demand into a temporary export table with one DOM row.
    options.buttons.forEach(button => {
        if (!['copyHtml5', 'excelHtml5', 'csvHtml5'].includes(button.extend)) return;
        const original = { ...button };
        button.async = 100;
        button.action = function (event, dt, node, config, done) {
            const sourceButton = this;
            // Replace arrays rather than deep-merging them: an old secondary
            // sort must not survive after the user changes to a single column.
            const request = Object.assign($.extend(true, {}, lastRequest), {
                table_export: '1', table_facets: '0', activity_filters: { ...filters },
                search: { value: table.search() },
                order: table.order().map(([column, dir]) => ({ column, dir }))
            });
            let wrapper;
            let exportTable;
            let finished = false;
            const finish = () => {
                if (finished) return;
                finished = true;
                if (exportTable) exportTable.destroy();
                if (wrapper) wrapper.remove();
                sourceButton.processing(false);
                done();
            };
            const fail = () => { finish(); toastError(context.exportError); };
            $.ajax({ url: ROOTPATH + '/api/all-activities', data: request, dataType: 'json' }).done(response => {
                try {
                    if (!response || response.error || !Array.isArray(response.data)) { fail(); return; }
                    const selected = original.exportOptions.columns;
                    wrapper = $('<div>').css({ position: 'fixed', left: '-100000px', top: 0 }).appendTo(document.body);
                    const element = $('<table>').appendTo(wrapper);
                    exportTable = element.DataTable({
                        data: response.data, stateSave: false, serverSide: false, responsive: false,
                        deferRender: true, paging: true, pageLength: 1, ordering: false, searching: false,
                        layout: { topStart: 'buttons', topEnd: null, bottomStart: null, bottomEnd: null },
                        columns: selected.map(index => ({
                            data: fields[index], title: headers[index].title,
                            defaultContent: '', render: [5, 6].includes(index) ? datatableDate : undefined
                        })),
                        initComplete: function () {
                            const api = this.api();
                            setTimeout(() => api.button(0).trigger(), 0);
                        },
                        buttons: [{
                            ...original, async: 0,
                            exportOptions: { ...original.exportOptions, columns: ':visible' },
                            action: function (e, dt, node, config, callback) {
                                try {
                                    $.fn.dataTable.ext.buttons[original.extend].action.call(this, e, dt, node, config, () => {
                                        callback(); finish();
                                    });
                                } catch (error) { fail(); }
                            }
                        }]
                    });
                } catch (error) { fail(); }
            }).fail(fail);
        };
    });
    options.buttons.push({
        name: 'resetFilters', text: '<i class="ph ph-funnel-simple-x"></i> ' + context.resetLabel, className: 'btn small text-danger ml-10 d-none', action: () => {
            filters = {};
            table.search('');
            redraw();
        }
    });
    Object.assign(options, {
        serverSide: true, processing: false, searchDelay: 400, stateSave: true, stateDuration: -1,
        columns: fields.map(field => ({ name: field })),
        search: { search: hash.get('search') || context.search || '' },
        displayStart: Math.max(0, (parseInt(hash.get('page'), 10) || 1) - 1) * 10,
        stateLoadCallback: () => saved,
        stateSaveCallback: function (settings, state) {
            state.activityFilters = { ...filters };
            state.activityHash = viewHash;
            state.activityScroll = window.scrollY;
            try { sessionStorage.setItem(key, JSON.stringify(state)); } catch (error) { }
        },
        ajax: {
            url: ROOTPATH + '/api/all-activities',
            data: request => {
                Object.assign(request, { page: 'activities', server_side: '1', activity_filters: { ...filters }, table_facets: needsFacets ? '1' : '0' });
                lastRequest = $.extend(true, {}, request);
            },
            dataSrc: response => {
                if (response.facets) { renderCounts(response.facets); needsFacets = false; }
                return response.data;
            }
        },
        initComplete: function () {
            const api = this.api();
            $(api.table().container()).find('input[type="search"]').first().closest('div')
                .append(api.button('resetFilters:name').node());
            renderFilters();
            updateResetButton(api);
            if (saved?.activityScroll) requestAnimationFrame(() => window.scrollTo(0, saved.activityScroll));
        },
        drawCallback: function () {
            const api = this.api();
            const info = api.page.info();
            if (info.page > 0 && info.page >= info.pages) api.page(info.pages ? info.pages - 1 : 0).draw('page');
        }
    });
    // The q parameter was previously configured via legacy oSearch.
    delete options.oSearch;
    // Initial loading uses DataTables' normal in-table placeholder. For later
    // requests, retain the current rows briefly to avoid flashing on fast replies.
    let loadingTimer;
    let loadingRow;
    let previousRows;
    function finishLoading(settings) {
        clearTimeout(loadingTimer);
        settings.nTable.setAttribute('aria-busy', 'false');
        // A successful draw replaces the loading row itself. Otherwise restore
        // the previous rows, including when a request fails before it can draw.
        if (loadingRow?.parentNode === settings.nTBody) {
            loadingRow.remove();
            $(settings.nTBody).append(previousRows);
        } else if (previousRows) previousRows.remove();
        loadingRow = null;
        previousRows = null;
    }
    $('#result-table').on('processing.dt.allActivities', (event, settings, processing) => {
        clearTimeout(loadingTimer);
        settings.nTable.setAttribute('aria-busy', String(processing));
        if (processing) {
            loadingTimer = setTimeout(() => {
                if (!settings.json || loadingRow) return;
                const body = settings.nTBody;
                const height = body.getBoundingClientRect().height;
                previousRows = $(body).children().detach();
                loadingRow = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = settings.api.columns(':visible').count();
                cell.className = 'dt-empty';
                cell.style.height = height + 'px';
                cell.setAttribute('role', 'status');
                cell.innerHTML = settings.oLanguage.sLoadingRecords;
                loadingRow.appendChild(cell);
                body.appendChild(loadingRow);
            }, 200);
        } else {
            finishLoading(settings);
        }
    });
    $('#result-table').on('xhr.dt.allActivities', (event, settings, json, xhr) => {
        // DataTables can suppress processing=false after a failed server draw.
        if (json === null && settings.jqXHR === xhr) finishLoading(settings);
    });
    renderFilters();
    return {
        bind: dt => {
            table = dt;
            window.filterActivities = (btn, value = null, column = 1) => {
                // The existing type-clear link used column 7 instead of 9.
                if (value === null && typeof btn === 'string' && btn.includes('#filter-type')) column = 9;
                const name = filterColumns[column];
                if (!name) return;
                if (value === null || filters[name] === value) delete filters[name];
                else filters[name] = value;
                if (name === 'type') delete filters.subtype;
                redraw();
            };
            window.filterSubtype = (btn, value) => window.filterActivities(btn, value, 10);
            window.filterEpub = () => { filters.epub = $('#epub-switch').prop('checked'); redraw(); };
            window.resetTime = () => { delete filters.start; delete filters.end; redraw(); };
            [minEl, maxEl].forEach((input, index) => input.addEventListener('input', () => {
                const name = index === 0 ? 'start' : 'end';
                if (input.value) filters[name] = input.value; else delete filters[name];
                redraw();
            }));
            table.on('search.dt', () => { writeHash(); updateResetButton(); });
            $('#result-table').on('click', 'a[href]', () => table.state.save());
            $(window).on('pagehide.allActivities', () => table.state.save());
            $(window).on('hashchange.allActivities', () => location.reload());
            $(window).on('pageshow.allActivities', event => {
                if (event.originalEvent.persisted) { needsFacets = true; table.ajax.reload(null, false); }
            });
        }
    };
}
