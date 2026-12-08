const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync('public/admin/assets/js/tour-create-itinerary.js', 'utf8');
let updateDays;
let refreshCount = 0;
const entries = [];
const notice = {};
const context = vm.createContext({
    document: {}, dayCount: 0, entries, Number,
    page: {querySelector: () => notice},
    dateForDay: number => `Ngày thực tế ${number}`,
    makeDay: number => {
        const date = {};
        const entry = {number, value: '', card: {querySelector: () => date}, date};
        entries.push(entry);
        return entry;
    },
    window: {
        jQuery: () => ({on: (name, handler) => { assert.equal(name, 'dataUpdated.tourItinerary'); updateDays = handler; }}),
        refreshTourItinerary: () => { refreshCount++; }
    }
});
const start = source.indexOf("window.jQuery(document).on('dataUpdated.tourItinerary'");
const end = source.indexOf('        const showError', start);
vm.runInContext(source.slice(start, end), context);
updateDays(null, 3);
assert.equal(entries.length, 3);
assert.equal(entries[0].card.open, true);
assert.equal(entries[2].date.textContent, '· Ngày thực tế 3');
entries[2].value = 'Nội dung ngày 3 cần giữ';
updateDays(null, 2);
assert.equal(context.dayCount, 2);
assert.equal(entries[2].card.hidden, true);
assert.equal(notice.hidden, false);
updateDays(null, 3);
assert.equal(entries.length, 3);
assert.equal(entries[2].card.hidden, false);
assert.equal(entries[2].value, 'Nội dung ngày 3 cần giữ');
assert.equal(notice.hidden, true);
assert.equal(refreshCount, 3);

const completionExpression = source.match(/const complete = \(entry\) => ([^;]+);/)[1];
const complete = (title, body) => vm.runInNewContext(completionExpression, {
    entry: {title: {value: title}}, content: () => body,
    plainText: html => html.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim()
});
assert.equal(complete('Ngày 1', '<p>Tham quan</p>'), true);
assert.equal(complete(' ', '<p>Tham quan</p>'), false);
assert.equal(complete('Ngày 1', '<p>&nbsp;<br></p>'), false);
assert.equal(complete('x'.repeat(256), '<p>Tham quan</p>'), false);
console.log('PASS: date changes create exact day cards, retain hidden content and require real titles and descriptions.');
const readyExpression = source.match(/const readyToFinish = \(\) => ([^;]+);/)[1];
const ready = (days, valid, images, saving = false) => vm.runInNewContext(readyExpression, {
    saving, dayCount: days, activeEntries: () => valid, complete: entry => entry,
    window: {tourImagesReady: () => images}
});
assert.equal(ready(2, [false, false], true), false);
assert.equal(ready(2, [true, false], true), false);
assert.equal(ready(2, [true, true], false), false);
assert.equal(ready(2, [true, true], true), true);
assert.equal(ready(2, [true, true], true, true), false);
assert.equal(ready(0, [], true), false);
assert.equal(ready(2, [true], true), false);
console.log('PASS: Finish unlocks only for all required days and five saved images, and locks again while saving.');
const percentExpression = source.match(/const percent = ([^;]+);/)[1];
assert.equal(vm.runInNewContext(percentExpression, {dayCount: 3, completed: 2}), 67);
assert.equal(vm.runInNewContext(percentExpression, {dayCount: 0, completed: 0}), 0);
assert.equal(vm.runInNewContext(percentExpression, {dayCount: 2, completed: 2}), 100);
const missingExpression = source.match(/const missingDays = ([^;]+);/)[1];
const missing = vm.runInNewContext(missingExpression, {activeEntries: () => [true, false, false], complete: entry => entry});
assert.deepEqual(Array.from(missing), [1, 2]);
console.log('PASS: percentage rounds correctly and missing-day links identify incomplete days.');
