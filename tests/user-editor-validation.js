// Run with: node tests/user-editor-validation.js
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const source = fs.readFileSync(path.join(__dirname, '../js/user-editor.js'), 'utf8');
const context = vm.createContext({
    document: {},
    $: () => ({ ready() {} })
});
vm.runInContext(source, context);

let activeSection;
let reports;
let prevented;
let focused;
const customFields = [];
context.$ = element => typeof element === 'string'
    ? { each(callback) { customFields.forEach(field => callback.call(field)); } }
    : {
        is: () => false,
        data: () => 'email',
        toggleClass() {},
        closest: () => ({ attr: () => element.section })
    };
context.cleanEmptySocials = () => {};
context.checkNewPassword = () => true;
context.toastError = () => {};
context.navigate = section => { activeSection = section; };

function field(section, valid, willValidate = true) {
    const classes = new Set();
    return {
        section, willValidate, validity: { valid },
        classList: {
            add: value => classes.add(value),
            remove: value => classes.delete(value),
            contains: value => classes.has(value)
        },
        focus() {
            assert.equal(activeSection, section, 'Open the tab before focusing its field.');
            focused = this;
        },
        reportValidity() { reports++; }
    };
}

function submit(elements) {
    activeSection = 'biography';
    reports = 0;
    prevented = false;
    focused = null;
    return context.validateUserForm({
        currentTarget: { elements },
        preventDefault() { prevented = true; }
    });
}

const name = field('personal', false);
const email = field('contact', false);
assert.equal(submit([name, email]), false);
assert.equal(prevented, true);
assert.equal(focused, name, 'Focus the first invalid array input, without needing an ID.');
assert.equal(reports, 1, 'Only report the first error so other tabs stay hidden.');
assert.equal(name.classList.contains('is-invalid'), true);

name.validity.valid = true;
assert.equal(submit([name, field('account', false, false)]), true);
assert.equal(prevented, false, 'Valid forms submit; disabled controls do not block them.');
assert.equal(name.classList.contains('is-invalid'), false);

customFields.push(email);
vm.runInContext('validators.email = () => [false, "Invalid email"]', context);
email.validity.valid = true;
assert.equal(submit([name, email]), false, 'Keep custom validation active as well.');
assert.equal(focused, email);

console.log('User editor validation tests passed.');
