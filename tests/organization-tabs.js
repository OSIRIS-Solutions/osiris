const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname, '../js/organization.js'), 'utf8');
const handlers = {};
const initialized = new Set();
const loads = [];
let adjustments = 0;
function tab(key) {
    let active = key === 'general';
    return {dataset: {organizationTab: key}, classList: {
        contains: () => active, toggle: (_name, value) => { active = value; }
    }, setAttribute() {}, removeAttribute() {}};
}
const tabs = ['general', 'cooperations', 'activities'].map(tab);
const table = {id: 'activities-table', dataset: {organizationActivities: JSON.stringify({organization: 'A'})}};
const sections = tabs.map(item => ({
    dataset: {organizationSection: item.dataset.organizationTab}, hidden: false,
    querySelectorAll: () => item.dataset.organizationTab === 'activities' ? [table] : [],
    querySelector: () => null
}));
const page = {querySelectorAll: selector => selector.includes('[data-organization-tab]') ? tabs : sections};
function jQuery() { return {DataTable: () => ({columns: {adjust: () => { adjustments++; return {}; }}})}; }
jQuery.fn = {DataTable: {isDataTable: target => initialized.has(target)}};
const window = {location: {hash: '#section-cooperations'}, addEventListener: (event, handler) => { handlers[event] = handler; }};
const context = {window, jQuery, document: {querySelector: () => page, addEventListener: (_event, handler) => { handlers.ready = handler; }},
    initActivities: (selector, data) => { loads.push({selector, data}); initialized.add(table); }};
vm.runInNewContext(source, context);
handlers.ready();
assert.deepEqual(sections.map(section => section.hidden), [true, false, true], 'A direct cooperation link opens its tab');
assert.equal(loads.length, 0, 'Activities are loaded only when opened');
window.location.hash = '#section-activities'; handlers.hashchange();
assert.deepEqual(sections.map(section => section.hidden), [true, true, false]);
assert.equal(loads[0].data.filter.organization, 'A');
window.location.hash = '#close-modal'; handlers.hashchange();
assert.equal(sections[2].hidden, false, 'Closing a modal keeps the current tab');
assert.equal(loads.length, 1, 'Revisiting a tab does not reload the table');
assert(adjustments > 0, 'Existing tables adjust after becoming visible');
window.location.hash = '#section-general'; handlers.hashchange();
assert.deepEqual(sections.map(section => section.hidden), [false, true, true], 'Hash navigation returns to general information');
tabs.forEach(item => { item.dataset.cooperationTab = item.dataset.organizationTab; delete item.dataset.organizationTab; });
sections.forEach(item => { item.dataset.cooperationSection = item.dataset.organizationSection; delete item.dataset.organizationSection; });
sections[2].querySelectorAll = () => [table];
table.dataset.activityFilter = JSON.stringify({cooperations: 'cooperation-A'});
delete table.dataset.organizationActivities;
initialized.clear();
window.location.hash = '#section-activities'; handlers.ready();
assert.equal(loads.at(-1).data.filter.cooperations, 'cooperation-A', 'The same tab controller initializes cooperation activities');
window.location.hash = '#section-general'; handlers.hashchange();
assert.deepEqual(sections.map(section => section.hidden), [false, true, true], 'Shared navigation also handles cooperation sections');
console.log('Organization tab navigation checks passed.');
