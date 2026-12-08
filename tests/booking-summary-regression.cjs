const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync('public/clients/assets/js/custom-js.js', 'utf8');
const start = source.indexOf('    function updateSummary()');
const end = source.indexOf('    // Sự kiện tăng/giảm', start);
const values = { '#numAdults': 2, '#numChildren': 1 };
const texts = {};
let available = 10;
const context = {
    window: {},
    discount: 250000, totalPrice: 0, couponCounts: '2:1', couponRequest: null,
    refreshCouponButtons: () => {},
    getQuantityAvailable: () => available,
    renderPassengerFields: () => {},
    toastr: { error: () => {} },
    $: selector => ({
        length: 1,
        val: value => value === undefined ? values[selector] : (values[selector] = value),
        data: () => selector === '#numAdults' ? 1000000 : selector === '#numChildren' ? 500000 : 0,
        each: () => {},
        text: text => { texts[selector] = text; },
    }),
};
vm.createContext(context);
vm.runInContext(fs.readFileSync('public/clients/assets/js/money-display.js', 'utf8'), context);
vm.runInContext(source.slice(start, end), context);
context.updateSummary();
assert.equal(context.totalPrice, 2250000);
values['#numAdults'] = 3;
context.updateSummary();
assert.equal(context.discount, 0);
assert.equal(values['#applied-coupon'], '');
assert.equal(context.totalPrice, 3500000);
assert.equal(texts['.transfer-amount'], '3.500.000 ₫');
assert.equal(texts['.deposit-price'], '700.000 ₫');
available = 2;
values['#numAdults'] = 8;
values['#numChildren'] = 1;
context.updateSummary();
assert.equal(values['#numAdults'], 2);
assert.equal(values['#numChildren'], 0);
assert.equal(context.totalPrice, 2000000);
console.log('PASS: changed guests clear the stale coupon, totals update, restored guests fit available seats.');
