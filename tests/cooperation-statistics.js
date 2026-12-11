const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
let initialize;
const context = vm.createContext({document: {addEventListener: (_event, handler) => { initialize = handler; }}});
vm.runInContext(fs.readFileSync(path.join(__dirname, '../js/cooperation-overview.js'), 'utf8'), context);
vm.runInContext(fs.readFileSync(path.join(__dirname, '../js/cooperation-statistics.js'), 'utf8'), context);
const base = {organization: 'A', country: 'DE', countryName: 'Germany', iso3: 'DEU', datesKnown: '1', start: '2020-01-01', end: '2020-12-31', type: 'type:cooperation', typeLabel: 'Cooperation', origin: 'cooperation'};
const partner = organization => organization === 'A' ? {} : {organization: 'B', country: 'FR', countryName: 'France', iso3: 'FRA'};
const rows = [
    {...base, key: 'c1'},
    {...base, key: 'c2', start: '2020-06-01', end: null, type: 'type:framework', typeLabel: 'Framework'},
    ...['A', 'B'].map(id => ({...base, ...partner(id), key: 'project:' + id, origin: 'project', type: 'origin:project', typeLabel: 'Project', start: '2020-12-31', end: '2021-12-31'})),
    ...['A', 'B'].map(id => ({...base, ...partner(id), key: 'infrastructure:' + id, origin: 'infrastructure', type: 'origin:infrastructure', typeLabel: 'Infrastructure', start: '2018-01-01'})),
    {...base, key: 'expired', start: '2018-01-01', end: '2019-12-31'},
    {...base, key: 'future', organization: 'B', start: '2021-01-01', end: null},
    {...base, key: 'unknown', start: null, datesKnown: '0'},
    {...base, key: 'invalid', start: '2021-01-01', end: '2020-01-01', datesKnown: '0'},
    {...base, key: 'single-day', start: '2020-02-29', end: '2020-02-29'},
];
const model = (selected = {}, date = '2020-12-31', input = rows) => JSON.parse(JSON.stringify(context.buildCooperationStatistics(input, selected, date)));
let result = model();
assert.deepEqual(result.summary, {cooperations: 6, partners: 2}, 'Several agreements and sources do not multiply distinct partner organizations');
assert.deepEqual(model({}, '2020-12-31', rows.concat(rows[0], rows[2])).summary, result.summary, 'Duplicate partnership keys are counted once');
assert.equal(result.types.find(row => row.key === 'origin:project').cooperations, 2);
assert.equal(result.types.length, 4, 'Configured types and derived partnership kinds remain separate');
assert.deepEqual(result.countries.map(row => [row.key, row.cooperations, row.partners]), [['DE', 4, 1], ['FR', 2, 1]], 'Countries count distinct organizations rather than their cooperation records');
assert.deepEqual(result.timeline.map(row => [row.date, row.cooperations, row.partners]), [['2018-12-31', 3, 2], ['2019-12-31', 3, 2], ['2020-12-31', 6, 2]], 'Historical counts include partnerships that are no longer active at the selected date');
assert.deepEqual(model({organization: 'A'}).summary, {cooperations: 4, partners: 1});
assert.deepEqual(model({type: 'origin:project'}).summary, {cooperations: 2, partners: 2});
assert.deepEqual(model({type: 'type:cooperation'}).summary, {cooperations: 1, partners: 1});
assert.deepEqual(model({type: 'origin:project', organization: 'A'}).summary, {cooperations: 1, partners: 1}, 'Combined filters affect every aggregation');
assert.deepEqual(model({}, '2021-01-01').summary, {cooperations: 4, partners: 2}, 'An ended period is inactive the following day');
assert.deepEqual(model({}, '2020-02-29').summary, {cooperations: 4, partners: 2}, 'Inclusive single-day leap-year cooperation');
assert.deepEqual(model({organization: 'missing'}).summary, {cooperations: 0, partners: 0});
assert.deepEqual(model({}, '1900-01-01').timeline, [], 'Future rows do not introduce future points into the timeline');
const unknownCountry = {...base, key: 'unknown-country', organization: 'C', country: '', countryName: 'Unknown', iso3: ''};
result = model({}, '2020-12-31', rows.concat(unknownCountry));
assert.equal(result.summary.partners, 3);
assert(result.countries.some(row => row.label === 'Unknown' && row.partners === 1), 'Unmapped organizations stay in the country table and totals');
const ancient = {...base, key: 'ancient', start: '1900-01-01', end: '1900-12-31'};
result = model({}, '2020-06-15', rows.concat(ancient));
assert.equal(result.timeline.length, 10);
assert.equal(result.timeline[0].date, '2011-12-31');
assert.equal(result.timeline.at(-1).date, '2020-06-15', 'The final point is the exact reporting date, with at most ten years');

// Exercise the actual page controller, table refreshes, chart values and filter event.
const nodes = Object.fromEntries(['[data-statistic-partners]', '[data-statistic-cooperations]', '[data-statistics-empty]', '[data-map-empty]'].map(key => [key, {}]));
const events = {};
const root = {querySelector: selector => selector === 'details' ? {addEventListener(event, callback) { events[event] = callback; }} : nodes[selector]};
const overview = {addEventListener(event, callback) { events[event] = callback; }};
const tables = {}; const figures = {}; const map = {};
let exportButtons = 0;
context.document = {
    title: 'Cooperations | OSIRIS', body: {},
    getElementById: id => id === 'cooperation-statistics-data' ? {textContent: JSON.stringify({rows, reportdate: '2020-12-31', labels: {cooperations: 'Cooperations', partners: 'Partners', empty: 'Empty'}})} : map,
    querySelector: selector => selector === '[data-cooperation-statistics]' ? root : overview
};
context.getComputedStyle = () => ({getPropertyValue: () => '#008083', fontFamily: 'sans-serif', color: '#222'});
context.downloadTableButtons = () => { exportButtons++; return []; };
context.DataTable = function (selector, options) {
    const instance = this;
    tables[selector] = this;
    this.options = options;
    this.clear = () => { this.data = []; return this; };
    this.rows = {add: rows => { this.data = rows; return this; }};
    this.draw = () => this;
    this.columns = {adjust: () => ({responsive: {recalc() { instance.adjusted = true; }}})};
};
context.DataTable.render = {text: () => 'escaped-text-renderer'};
context.Plotly = {react: (id, traces, layout) => { figures[typeof id === 'string' ? id : 'map'] = {traces, layout}; return Promise.resolve(); }};
initialize();
assert.equal(exportButtons, 3, 'All aggregate tables use the shared export buttons');
assert.equal(Number(nodes['[data-statistic-cooperations]'].textContent), 6);
assert.deepEqual(Array.from(figures.map.traces[0].z), [1, 1], 'The map visualizes distinct partners');
assert.equal(tables['#cooperation-country-statistics'].data.length, 2);
events['cooperation:filters']({detail: {type: 'origin:project', organization: 'A'}});
assert.equal(Number(nodes['[data-statistic-partners]'].textContent), 1);
assert.equal(Number(nodes['[data-statistic-cooperations]'].textContent), 1);
assert.equal(tables['#cooperation-origin-statistics'], undefined, 'There is no separate origin breakdown');
assert.equal(tables['#cooperation-type-statistics'].data[0].cooperations, 1);
assert.deepEqual(Array.from(figures.map.traces[0].locations), ['DEU']);
events['cooperation:filters']({detail: {organization: 'missing'}});
assert.equal(Number(nodes['[data-statistic-cooperations]'].textContent), 0);
assert.equal(nodes['[data-statistics-empty]'].hidden, false);
assert.equal(map.hidden, true, 'An empty filter clears the geographic display');
assert.equal(tables['#cooperation-timeline-statistics'].data.length, 0);
events.toggle({target: {open: true}});
assert(tables['#cooperation-timeline-statistics'].adjusted, 'The collapsed timeline table resizes when opened');
console.log('Cooperation aggregation and statistics interface checks passed.');
