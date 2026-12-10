/** Count each partnership once and each partner organization once per group. */
function cooperationStatisticCounts(rows) {
    return {cooperations: new Set(rows.map(row => row.key)).size, partners: new Set(rows.map(row => row.organization)).size};
}

function cooperationStatisticsAt(rows, date) {
    return rows.filter(row => row.datesKnown === '1' && row.start && row.start <= date && (!row.end || row.end >= date));
}

function buildCooperationStatistics(rows, filters, reportdate) {
    const matching = Array.from(new Map(rows.filter(row => row.datesKnown === '1' && cooperationMatchesFilters(row, filters)).map(row => [row.key, row])).values());
    const active = cooperationStatisticsAt(matching, reportdate);
    function groupBy(field, labelField) {
        const groups = new Map();
        active.forEach(row => {
            const key = row[field];
            if (!groups.has(key)) groups.set(key, {key, label: row[labelField] || key, iso3: row.iso3, rows: []});
            groups.get(key).rows.push(row);
        });
        return Array.from(groups.values(), group => ({key: group.key, label: group.label, iso3: group.iso3, ...cooperationStatisticCounts(group.rows)}))
            .sort((a, b) => b.cooperations - a.cooperations || a.label.localeCompare(b.label));
    }
    const reportYear = Number(reportdate.slice(0, 4));
    const past = matching.filter(row => row.start <= reportdate);
    const firstYear = past.length ? Math.max(reportYear - 9, Math.min(...past.map(row => Number(row.start.slice(0, 4))))) : reportYear + 1;
    const timeline = [];
    for (let year = firstYear; year <= reportYear; year++) {
        const date = year === reportYear ? reportdate : String(year).padStart(4, '0') + '-12-31';
        timeline.push({date, ...cooperationStatisticCounts(cooperationStatisticsAt(matching, date))});
    }
    return {summary: cooperationStatisticCounts(active), types: groupBy('type', 'typeLabel'), countries: groupBy('country', 'countryName'), timeline};
}

document.addEventListener('DOMContentLoaded', () => {
    const source = document.getElementById('cooperation-statistics-data');
    if (!source) return;
    const data = JSON.parse(source.textContent);
    const root = document.querySelector('[data-cooperation-statistics]');
    const overview = document.querySelector('[data-cooperation-overview]');
    const style = getComputedStyle(document.body);
    const primary = style.getPropertyValue('--link-color').trim() || '#008083';
    const font = {family: style.fontFamily, color: style.color};
    const config = {responsive: true, displaylogo: false};
    const escape = value => String(value).replace(/[&<>"']/g, character => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[character]));
    const exportTitle = document.title.split(' | ')[0] + ' ' + data.reportdate;
    const tables = {};
    ['country', 'type', 'timeline'].forEach(kind => {
        tables[kind] = new DataTable('#cooperation-' + kind + '-statistics', {
            data: [], responsive: true, pageLength: 5, order: [[kind === 'timeline' ? 0 : (kind === 'country' ? 2 : 1), 'desc']],
            columns: [{data: kind === 'timeline' ? 'date' : 'label', render: DataTable.render.text()}, {data: 'cooperations'}, {data: 'partners'}],
            buttons: downloadTableButtons(exportTitle)
        });
    });
    function replaceTable(kind, rows) {
        tables[kind].clear().rows.add(rows).draw();
    }
    function bars(id, rows) {
        Plotly.react(id, rows.length ? [{
            type: 'bar', orientation: 'h', x: rows.map(row => row.cooperations).reverse(),
            y: rows.map(row => escape(row.label)).reverse(), marker: {color: primary},
            hovertemplate: '%{y}: %{x}<extra></extra>'
        }] : [], {
            height: Math.min(500, Math.max(260, rows.length * 32 + 100)), font,
            margin: {t: 20, b: 60, l: 10, r: 20},
            xaxis: {title: data.labels.cooperations, rangemode: 'tozero', tickformat: ',d', dtick: rows.length && Math.max(...rows.map(row => row.cooperations)) <= 5 ? 1 : undefined}, yaxis: {automargin: true, type: 'category'},
            annotations: rows.length ? [] : [{text: escape(data.labels.empty), showarrow: false, xref: 'paper', yref: 'paper', x: 0.5, y: 0.5}]
        }, config);
    }
    function update(filters = {}) {
        const result = buildCooperationStatistics(data.rows, filters, data.reportdate);
        root.querySelector('[data-statistic-partners]').textContent = result.summary.partners;
        root.querySelector('[data-statistic-cooperations]').textContent = result.summary.cooperations;
        root.querySelector('[data-statistics-empty]').hidden = result.summary.cooperations > 0;
        replaceTable('country', result.countries);
        replaceTable('type', result.types); replaceTable('timeline', result.timeline);
        bars('cooperation-type-chart', result.types);
        const mapped = result.countries.filter(row => row.iso3);
        const map = document.getElementById('cooperation-country-map');
        const mapEmpty = root.querySelector('[data-map-empty]');
        map.hidden = mapped.length === 0;
        mapEmpty.hidden = mapped.length > 0;
        if (mapped.length) {
            Plotly.react(map, [{
                type: 'choropleth', locationmode: 'ISO-3', locations: mapped.map(row => row.iso3),
                z: mapped.map(row => row.partners), text: mapped.map(row => escape(row.label)),
                colorscale: [['0', 'rgb(253,230,205)'], ['1', primary]],
                colorbar: {title: data.labels.partners, len: 0.6}, hovertemplate: '%{text}: %{z}<extra></extra>'
            }], {height: 400, font, geo: {projection: {type: 'robinson'}}, margin: {t: 20, b: 10, l: 10, r: 10}}, config).catch(() => {
                map.hidden = true;
                mapEmpty.hidden = false;
            });
        }
        Plotly.react('cooperation-timeline-chart', [
            {name: data.labels.cooperations, color: primary, field: 'cooperations'},
            {name: data.labels.partners, color: '#d48646', field: 'partners'}
        ].map(series => ({
            name: series.name, type: 'scatter', mode: 'lines+markers',
            x: result.timeline.map(row => row.date), y: result.timeline.map(row => row[series.field]),
            line: {color: series.color}, hovertemplate: '%{x|%d.%m.%Y}: %{y}<extra>%{fullData.name}</extra>'
        })), {
            height: 350, font, margin: {t: 20, b: 70, l: 50, r: 20},
            xaxis: {type: 'date'}, yaxis: {rangemode: 'tozero', tickformat: ',d', dtick: Math.max(0, ...result.timeline.map(row => row.cooperations)) <= 5 ? 1 : undefined}, legend: {orientation: 'h', y: -0.2}
        }, config);
    }
    overview.addEventListener('cooperation:filters', event => update(event.detail));
    root.querySelector('details').addEventListener('toggle', event => {
        if (event.target.open) tables.timeline.columns.adjust().responsive?.recalc();
    });
    update();
});
