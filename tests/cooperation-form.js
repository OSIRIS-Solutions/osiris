const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname, '../js/cooperation-form.js'), 'utf8');
function element() {
    return {children: [], handlers: {}, hidden: false,
        append(...items) { this.children.push(...items); },
        replaceChildren() { this.children = []; },
        addEventListener(event, callback) { this.handlers[event] = callback; }};
}
const status = element(); const list = element(); const preview = element();
preview.dataset = {labels: JSON.stringify({loading: 'Loading', empty: 'None', error: 'Error'})};
preview.querySelector = selector => selector === '[data-existing-status]' ? status : list;
const field = element(); let selected = 'A';
field.querySelector = () => selected ? {dataset: {orgId: selected}} : null;
field.closest = () => ({after(target) { assert.equal(target, preview); }});
const form = element();
form.querySelector = selector => selector === '[data-existing-cooperations]' ? preview : field;
const pending = [];
let initialize;
vm.runInNewContext(source, {
    ROOTPATH: '/osiris', AbortController, setTimeout,
    document: {getElementById: () => form, createElement: element, addEventListener: (_event, callback) => { initialize = callback; }},
    fetch: (url, options) => new Promise(resolve => pending.push({url, options, resolve}))
});
const tick = () => new Promise(resolve => setImmediate(resolve));
async function run() {
    initialize();
    assert.equal(pending[0].url, '/osiris/api/cooperations/organization/A', 'A preselected organization loads immediately');
    selected = 'B'; field.handlers.change();
    assert(pending[0].options.signal.aborted, 'Changing organizations cancels the previous request');
    pending[1].resolve({ok: true, json: async () => ({data: [{title: '<script>Partner B</script>', url: '/osiris/cooperations/view/B', origin: 'Independent', period: '2026', status: 'Active'}]})});
    await tick();
    assert.equal(list.children[0].children[0].textContent, '<script>Partner B</script>', 'Titles are assigned as text');
    assert.equal(list.children[0].children[0].target, '_blank', 'Links preserve the unsaved form');
    pending[0].resolve({ok: true, json: async () => ({data: []})});
    await tick();
    assert.equal(list.children.length, 1, 'A stale response cannot overwrite the latest organization');
    selected = ''; field.handlers.change();
    assert(preview.hidden && list.children.length === 0, 'Removing the organization clears and hides the preview');
    selected = 'C'; field.handlers.change();
    pending[2].resolve({ok: true, json: async () => ({data: []})}); await tick();
    assert.equal(status.textContent, 'None'); assert(list.hidden);
    selected = 'D'; field.handlers.change();
    pending[3].resolve({ok: false}); await tick();
    assert.equal(status.textContent, 'Error', 'Failures are visible without blocking form input');
    console.log('Cooperation form preview checks passed.');
}
run().catch(error => { console.error(error); process.exitCode = 1; });
