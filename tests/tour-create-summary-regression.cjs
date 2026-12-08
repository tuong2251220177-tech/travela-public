const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync('public/admin/assets/js/tour-create-stitch.js', 'utf8');
const elements = Object.fromEntries(['name', 'destination', 'domain', 'pickup_point', 'description', 'start_date', 'end_date', 'minGuests', 'number', 'price_adult', 'price_child'].map(name => [name, {value: ''}]));
const progress = {};
const criteria = ['basic', 'pickup', 'description', 'guests', 'prices', 'dates'].map(name => ({
    dataset: {tourCriterion: name},
    classList: {toggle(className, passed) { this.passed = passed; }},
    querySelector: () => ({})
}));
const previews = ['start_date', 'end_date'].map(name => ({dataset: {tourPreview: name}}));
const extras = [];
const nativeHandlers = {};
const jqueryHandlers = {};
const ready = [];
const form = {elements, addEventListener: (event, handler) => { nativeHandlers[event] = handler; }};
const summary = {append: (title, value) => extras.push(value)};
const page = {
    querySelector: selector => selector === '#form-step1' ? form : selector === '.tour-create-sidebar dl' ? summary : selector === '#tour-checklist-progress' ? progress : {},
    querySelectorAll: selector => selector === '[data-tour-preview]' ? previews : selector === '[data-tour-extra]' ? extras : selector === '[data-tour-criterion]' ? criteria : []
};
const jquery = target => {
    if (typeof target === 'function') { ready.push(target); return; }
    return {on: (events, selector, handler) => {
        assert.equal(target, form);
        assert.equal(selector, '#start_date, #end_date');
        events.split(' ').forEach(event => { jqueryHandlers[event] = handler; });
    }};
};
const editorEvents = {};
const editor = {getData: () => elements.description.value, on: (event, handler) => { editorEvents[event] = handler; }};
vm.runInNewContext(source, {
    document: {querySelector: () => page, createElement: () => ({dataset: {}, textContent: '', set innerHTML(value) { this.textContent = value.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' '); }})},
    window: {jQuery: jquery, CKEDITOR: {instances: {description: editor}}, addEventListener() {}}, Intl, Date
});
const duration = extras.find(output => output.dataset.tourExtra === 'duration');
assert.equal(duration.textContent, 'Chưa xác định');
elements.start_date.value = '15/11/2026';
elements.end_date.value = '17/11/2026';
jqueryHandlers['dp.change']();
assert.equal(previews[0].textContent, '15/11/2026');
assert.equal(previews[1].textContent, '17/11/2026');
assert.equal(duration.textContent, '3 ngày 2 đêm');
elements.end_date.value = '15/11/2026';
nativeHandlers.input();
assert.equal(duration.textContent, '1 ngày 0 đêm');
elements.end_date.value = '';
jqueryHandlers['dp.change']();
assert.equal(previews[1].textContent, 'Chưa nhập');
assert.equal(duration.textContent, 'Chưa xác định');
elements.end_date.value = '31/11/2026';
jqueryHandlers.change();
assert.equal(duration.textContent, 'Chưa xác định');
elements.end_date.value = '14/11/2026';
nativeHandlers.change();
assert.equal(duration.textContent, 'Chưa xác định');
elements.end_date.value = '17/11/2026';
ready.forEach(handler => handler());
assert.equal(duration.textContent, '3 ngày 2 đêm');
console.log('PASS: picker changes, typing, clearing, invalid ranges and initial dates refresh the tour summary.');
assert.equal(progress.textContent, 'Đã đạt 1/6 tiêu chí');
Object.entries({name: 'Tour Huế', destination: 'Huế', domain: 't', pickup_point: 'Bến xe', description: '<p>Mô tả tour</p>', minGuests: '5', number: '20', price_adult: '10000', price_child: '0'}).forEach(([name, value]) => { elements[name].value = value; });
nativeHandlers.input();
assert.equal(progress.textContent, 'Đã đạt 6/6 tiêu chí');
assert.ok(criteria.every(item => item.classList.passed));
elements.description.value = '<p>&nbsp;</p>';
editorEvents.change();
assert.equal(progress.textContent, 'Đã đạt 5/6 tiêu chí');
elements.minGuests.value = '21';
elements.price_adult.value = '0';
nativeHandlers.change();
assert.equal(progress.textContent, 'Đã đạt 3/6 tiêu chí');
elements.number.value = '201';
elements.price_adult.value = '1.5';
nativeHandlers.input();
assert.equal(progress.textContent, 'Đã đạt 3/6 tiêu chí');
console.log('PASS: checklist updates for valid fields, free child prices, empty editor content, invalid capacity and invalid prices.');
