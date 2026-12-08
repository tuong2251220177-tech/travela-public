const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
let submit, restore, valid = true;
const button = {textContent: 'Send', disabled: false};
const status = {textContent: '', setAttribute() {}};
const form = {
    querySelector: () => button, append() {}, checkValidity: () => valid,
    setAttribute() {}, removeAttribute() {},
    addEventListener: (_, handler) => { submit = handler; },
};
vm.runInNewContext(fs.readFileSync('public/clients/assets/js/transfer-upload.js', 'utf8'), {
    document: { querySelectorAll: () => [{form, insertAdjacentElement() {}, addEventListener() {}}], createElement: tag => tag === 'img' ? {style: {}} : status },
    window: { addEventListener: (_, handler) => { restore = handler; } },
});
valid = false;
submit({preventDefault() {}});
assert.equal(button.disabled, false);
valid = true;
submit({preventDefault() {}});
assert.equal(button.disabled, true);
assert.ok(status.textContent.length > 0);
let blocked = false;
submit({preventDefault() { blocked = true; }});
assert.equal(blocked, true);
restore();
assert.equal(button.disabled, false);
assert.equal(button.textContent, 'Send');
assert.equal(status.textContent, '');
console.log('PASS: upload locks repeat submissions and restores on browser back.');
