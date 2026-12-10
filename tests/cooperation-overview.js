const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname, '../js/cooperation-overview.js'), 'utf8');
let initialize;
const context = vm.createContext({document: {addEventListener: (_event, callback) => { initialize = callback; }}});
vm.runInContext(source, context);
const matches = context.cooperationMatchesFilters;
const independent = {origin: 'cooperation', type: 'type:cooperation', organization: 'A', start: '2024-07-01', end: '2027-12-31', datesKnown: '1'};
const project = {...independent, origin: 'project', type: 'origin:project'};
const open = {...project, origin: 'infrastructure', type: 'origin:infrastructure', end: ''};
assert(matches(independent, {}));
assert(matches({...independent, end: '2000-01-01'}, {}), 'No initial lifetime filter');
assert(matches(project, {origin: 'project', type: 'origin:project', organization: 'A'}));
assert(!matches(project, {type: 'type:cooperation'}));
assert(!matches(independent, {type: 'origin:project'}));
assert(!matches(project, {type: 'origin:infrastructure'}));
assert(!matches(project, {organization: 'B'}));
assert(matches(independent, {from: '2027-12-31', to: '2027-12-31'}), 'Inclusive end');
assert(matches(independent, {from: '2024-07-01', to: '2024-07-01'}), 'Inclusive start');
assert(matches(independent, {from: '2025-01-01', to: '2025-12-31'}), 'Source surrounds the selected period');
assert(matches(independent, {from: '2020-01-01', to: '2030-01-01'}), 'Selected period surrounds the source');
assert(!matches(independent, {from: '2028-01-01'}));
assert(!matches(independent, {to: '2024-06-30'}));
assert(matches(open, {from: '2099-01-01'}), 'Open-ended duration');
assert(!matches(open, {to: '2020-01-01'}));
assert(!matches(open, {from: '2026-12-31', to: '2026-01-01'}), 'Reversed period');
assert(matches({...open, datesKnown: '0'}, {}), 'Unknown duration stays visible without a time filter');
assert(!matches({...open, datesKnown: '0'}, {from: '2026-01-01'}));
for (const status of ['active', 'future', 'expired']) {
    assert(matches({...independent, status}, {status}), 'Each status can be selected');
    assert(!matches({...independent, status: 'unknown'}, {status}), 'Unknown status is excluded by a specific status filter');
}
assert(!matches({...independent, status: 'expired'}, {status: 'active'}));
assert(matches({...independent, status: 'expired'}, {}), 'No initial status filter');

// Exercise the real table binding and click/change/reset handlers.
function element(value = '') {
    return {value, hidden: true, handlers: {}, addEventListener(event, callback) { this.handlers[event] = callback; }};
}
const organization = element(); const from = element(); const to = element(); const error = element();
const periodReset = element(); const reset = element();
function link(group, value) {
    const result = element();
    result.dataset = {cooperationFilter: group, value};
    result.closest = () => ({classList: {toggle() {}}});
    result.setAttribute = () => {}; result.removeAttribute = () => {};
    return result;
}
const typeLink = link('type', 'origin:project'); const infrastructureLink = link('type', 'origin:infrastructure');
const statusLink = link('status', 'active');
const controls = {'#cooperation-organization': organization, '#filter-from': from, '#filter-to': to, '[data-period-error]': error, '[data-reset-period]': periodReset, '[data-reset-cooperation-filters]': reset};
const root = {dataset: {}, querySelector: selector => controls[selector], querySelectorAll: () => [typeLink, infrastructureLink, statusLink]};
context.document.querySelector = () => root;
let options; let predicate; let visible; let searchTerm = '';
context.DataTable = function (_selector, config) {
    options = config;
    this.row = index => ({node: () => ({dataset: [independent, project, open][index]})});
    this.draw = () => { visible = [independent, project, open].filter((row, index) => predicate('', row, index)); };
    this.search = value => { searchTerm = value; };
    this.search.fixed = (_name, callback) => { predicate = callback; };
};
initialize();
assert.deepEqual(JSON.parse(JSON.stringify(options.order)), [[5, 'asc'], [3, 'desc'], [0, 'asc']]);
assert(options.columnDefs.some(column => column.targets === 1 && column.visible === false), 'Type remains hidden');
infrastructureLink.handlers.click({preventDefault() {}});
assert.equal(visible.length, 1);
assert.equal(visible[0].origin, 'infrastructure');
typeLink.handlers.click({preventDefault() {}});
assert.equal(visible.length, 1);
assert.equal(visible[0].origin, 'project');
from.value = '2028-01-01'; from.handlers.change();
assert.equal(visible.length, 0);
periodReset.handlers.click();
assert.equal(visible.length, 1, 'Clearing the period retains the selected cooperation kind');
from.value = '2027-01-01'; to.value = '2026-01-01'; to.handlers.change();
assert.equal(error.hidden, false);
reset.handlers.click();
assert.equal(visible.length, 3);
assert.equal(searchTerm, '');
assert.equal(error.hidden, true);
statusLink.handlers.click({preventDefault() {}});
assert.equal(visible.length, 0, 'Status selection is applied through the shared filter controls');
reset.handlers.click();
assert.equal(visible.length, 3, 'Reset clears the status filter too');
organization.type = 'hidden'; organization.defaultValue = 'A'; organization.value = 'A';
reset.handlers.click();
assert.equal(organization.value, 'A', 'Reset preserves a server-scoped organization');
// Reporting-date pages reuse the same filters without overlap-period inputs.
delete controls['#filter-from']; delete controls['#filter-to'];
delete controls['[data-period-error]']; delete controls['[data-reset-period]'];
const emitted = [];
root.dataset.reportDate = '2020-12-31';
root.dispatchEvent = event => emitted.push(event);
context.CustomEvent = class { constructor(type, options) { this.type = type; this.detail = options.detail; } };
initialize();
assert.equal(options.pageLength, 5, 'Statistics keep the evidence table compact');
typeLink.handlers.click({preventDefault() {}});
assert.equal(visible.length, 1, 'Kind filters work on reporting-date pages');
assert.equal(emitted.at(-1).type, 'cooperation:filters');
assert.equal(emitted.at(-1).detail.type, 'origin:project', 'Shared filters notify all statistics of the selected kind');
reset.handlers.click();
assert.equal(visible.length, 3, 'Reset works without changing the server-selected snapshot');
assert.equal(emitted.at(-1).detail.type, '', 'Reset also refreshes the aggregations');
console.log('Cooperation filter and table binding checks passed.');
