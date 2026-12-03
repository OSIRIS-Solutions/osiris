// Run with: node tests/event-list-renderers.js
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../pages/events/list.php'), 'utf8');
for (const field of ['topics', 'tags']) {
    const match = source.match(new RegExp("data: '" + field + "',[\\s\\S]*?render: function\\(data, type, row\\) \\{([\\s\\S]*?)\\n\\s*\\}"));
    assert(match, `Find the actual ${field} column renderer.`);
    const render = vm.runInNewContext('(function(data, type, row) {' + match[1] + '})');
    for (const type of ['display', 'filter', 'sort', 'export']) {
        for (const value of [null, undefined, [], '', {}, 0]) {
            assert.equal(render(value, type, {}), '', `${field}: missing or malformed lists render empty (${type}).`);
        }
        assert.equal(render(['climate', 'water'], type, {}), 'climate water', `${field}: valid lists remain searchable and exportable (${type}).`);
    }
}
const countMatch = source.match(/dataTable\.column\(key\)\.data\(\)\.filter\(function\(d\) \{([\s\S]*?)\}\)\.length/);
assert(countMatch, 'Find the actual filter counter.');
const counter = vm.runInNewContext('(function(key, type) { return function(d) {' + countMatch[1] + '}; })');
for (const column of ['5', '6']) {
    const matches = counter(column, 'climate');
    const values = [null, undefined, [], '', {}, 0, 'climate', ['climate'], ['water'], ['climate-related']];
    assert.equal(values.filter(matches).length, 1, 'Count exact list entries and ignore missing or malformed lists.');
}
assert.equal([null, undefined, 'conference', 'workshop'].filter(counter('4', 'conference')).length, 1, 'Event types still use scalar comparisons.');
const topicMatch = source.match(/function renderTopic\(data\) \{([\s\S]*?)\n    \}/);
assert(topicMatch, 'Find the topic icon renderer.');
const renderTopic = vm.runInNewContext('(function(data) {' + topicMatch[1] + '})', {topicsEnabled: true});
for (const value of [null, undefined, [], 'climate', {}]) assert.equal(renderTopic(value), '', 'Missing or malformed topics produce no icons.');
assert(renderTopic(['climate']).includes('topic-climate'), 'Valid topics retain their icons.');
console.log('Event list renderer and filter counter checks passed.');
