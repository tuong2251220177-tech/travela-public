const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/admin/assets/js/tour-edit-stitch.js', 'utf8');
const fields = ['name', 'destination', 'domain', 'pickup_point', 'minGuests', 'number', 'price_adult', 'price_child', 'start_date', 'end_date', 'description'];
const elements = Object.fromEntries(fields.map(name => [name, {value: name}]));
let html = '<p>Mô tả</p>\n';
const handlers = {};
let confirmResult = false;
let confirmations = 0;
const window = {
    CKEDITOR: {instances: {description: {getData: () => html}}},
    confirm: () => { confirmations++; return confirmResult; },
    jQuery: () => ({on: (event, handler) => { handlers[event] = handler; }})
};
const context = vm.createContext({window, form: {elements}, modal: {}});
vm.runInContext(source.slice(source.indexOf('    let baseline'), source.indexOf('    const date =')), context);
vm.runInContext('baseline = snapshot();', context);
html = '<p>Mô tả</p>\r\n';
elements.unrelated = {value: 'editor-generated-control'};
assert.equal(vm.runInContext('isDirty()', context), false);
elements.name.value = 'Tên đã sửa';
assert.equal(vm.runInContext('isDirty()', context), true);
const start = source.indexOf("    window.jQuery(modal).on('hide.bs.modal'");
const end = source.indexOf("    window.addEventListener('beforeunload'", start);
vm.runInContext(source.slice(start, end), context);
let prevented = false;
handlers['hide.bs.modal']({preventDefault: () => { prevented = true; }});
assert.equal(prevented, true);
confirmResult = true;
prevented = false;
handlers['hide.bs.modal']({preventDefault: () => { prevented = true; }});
assert.equal(prevented, false);
assert.equal(confirmations, 2);
window.tourEditInformationSaved();
handlers['hide.bs.modal']({preventDefault: () => { throw Error('Saved tour must close'); }});
assert.equal(confirmations, 2);
assert.equal(vm.runInContext('isDirty()', context), false);
console.log('PASS: editor formatting and generated controls do not mark dirty; changed info prompts on close, successful save does not.');
