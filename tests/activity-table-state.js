// Run with: node tests/activity-table-state.js. Controller tests without a browser or dependencies.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(__dirname + '/../js/all-activities-table.js', 'utf8');
const validState = () => ({columns: Array.from({length: 18}, () => ({visible: true})),
    start: 25, length: 25, order: [[5, 'desc']], search: {search: 'Climate'},
    activityFilters: {type: 'publication'}, activityHash: '#type=publication'});
function fixture({saved = null, hash = '', storageBlocked = false} = {}) {
    const events = {};
    const calls = {errors: 0, completed: 0, processing: [], page: []};
    const location = {hash, pathname: '/activities', search: ''};
    const empty = {length: 0, empty() {return this;}, find() {return this;},
        filter() {return this;}, first() {return this;}, each() {return this;},
        removeClass() {return this;}, closest() {return this;}, hide() {return this;}, show() {return this;},
        prop() {return this;}, on(event, callback) {events[event] = callback; return this;},
        append() {return this;}, text() {return this;}, attr() {return this;}, appendTo() {return this;}};
    const $ = () => Object.create(empty);
    // jQuery's array merge keeps trailing entries. The exporter must replace them explicitly.
    $.extend = function(deep, target, ...sources) {
        for (const source of sources) for (const key of Object.keys(source)) {
            const value = source[key];
            if (value && typeof value === 'object') {
                target[key] = $.extend(true, target[key] || (Array.isArray(value) ? [] : {}), value);
            } else target[key] = value;
        }
        return target;
    };
    $.ajax = options => {
        calls.request = options.data;
        return {done(callback) {calls.success = callback; return this;}, fail(callback) {calls.failure = callback; return this;}};
    };
    const input = () => ({value: '', addEventListener() {}});
    const sandbox = {URLSearchParams, $, ROOTPATH: '/osiris', location,
        sessionStorage: {getItem() {if (storageBlocked) throw Error('blocked'); return JSON.stringify(saved);},
            setItem(key, value) {if (storageBlocked) throw Error('blocked'); calls.saved = JSON.parse(value);}},
        history: {state: null, replaceState(state, title, url) {location.hash = url.includes('#') ? '#' + url.split('#')[1] : '';}},
        window: {scrollY: 23}, activeFilters: Object.create(empty), headers: Array.from({length: 18}, () => ({title: 'Column'})),
        minEl: input(), maxEl: input(), requestAnimationFrame() {}, datatableDate() {},
        toastError() {calls.errors++;}};
    vm.createContext(sandbox); vm.runInContext(source, sandbox);
    const options = {buttons: [{extend: 'csvHtml5', exportOptions: {columns: [0, 5]}}]};
    const controller = sandbox.setupAllActivitiesTable(options, {account: 'member', resetLabel: 'Reset'});
    const table = {search() {return 'Climate';}, order() {return [[5, 'asc']];}, draw() {},
        state: {save() {}}, on() {}, page(index) {calls.page.push(index); return this;}};
    controller.bind(table);
    return {options, calls, sandbox, table};
}
assert.equal(fixture({saved: validState()}).options.stateLoadCallback().start, 25, 'Valid tab state must restore.');
const namedState = validState(); namedState.order = [['start', 'asc']];
assert.equal(fixture({saved: namedState}).options.stateLoadCallback().start, 25, 'DataTables 2 stores sort columns by name; this state must also restore.');
assert.equal(fixture({saved: validState(), hash: '#type=software'}).options.stateLoadCallback(), null, 'An explicit link must override a different saved filter.');
for (const mutate of [state => state.length = -1, state => state.start = -25,
    state => state.order = [[99, 'asc']], state => state.order = {},
    state => state.search = {}, state => state.columns[0] = null,
    state => state.activityFilters = {type: {$ne: ''}}]) {
    const state = validState(); mutate(state);
    assert.equal(fixture({saved: state}).options.stateLoadCallback(), null, 'Invalid stored state must fall back to defaults.');
}
const blocked = fixture({storageBlocked: true});
assert.equal(blocked.options.stateLoadCallback(), null, 'Blocked storage must not prevent table loading.');
blocked.options.stateSaveCallback({}, {});
const exportTest = fixture();
exportTest.options.ajax.data({order: [{column: 5, dir: 'desc'}, {column: 11, dir: 'asc'}], activity_filters: {type: 'old'}});
const sourceButton = {processing(value) {exportTest.calls.processing.push(value);}};
exportTest.options.buttons[0].action.call(sourceButton, null, exportTest.table, null, null, () => exportTest.calls.completed++);
assert.equal(exportTest.calls.request.order.length, 1, 'Exports must not retain a stale secondary sort.');
assert.equal(exportTest.calls.request.order[0].dir, 'asc');
assert.deepEqual(Object.keys(exportTest.calls.request.activity_filters), [], 'Exports must not retain a removed filter.');
assert.equal(exportTest.calls.request.table_export, '1');
exportTest.calls.success({error: 'Unavailable', data: []});
assert.equal(exportTest.calls.completed, 1, 'A failed export must release its processing state.');
assert.equal(exportTest.calls.errors, 1, 'A failed export must show a user-facing error.');
const pageTest = fixture();
for (const [info, expected] of [[{page: 3, pages: 0}, 0], [{page: 8, pages: 3}, 2]]) {
    const api = {page: Object.assign(index => {pageTest.calls.page.push(index); return {draw() {}};}, {info: () => info})};
    pageTest.options.drawCallback.call({api: () => api});
    assert.equal(pageTest.calls.page.at(-1), expected, 'Stale pages must resolve to a valid nonnegative page.');
}
console.log('Activity table state/export checks passed (restore, deep links, storage failure, invalid state, export errors and stale pages).');
