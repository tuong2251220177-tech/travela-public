const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const element = () => ({
    attributes: {}, events: {}, classList: { toggle() {} },
    setAttribute(name, value) { this.attributes[name] = value; },
    addEventListener(name, callback) { this.events[name] = callback; },
});
const slides = [element(), element()];
const selectors = [element(), element()];
const count = element();
const previous = element();
const next = element();
const controls = element();
const rotation = element();
const video = { dataset: {} };
const nodes = { '[data-hero-rotation]': rotation, '[data-hero-count]': count, '[data-hero-previous]': previous, '[data-hero-next]': next, '.hero-slide-controls': controls, '.hero-video': video };
const hero = { ...element(), style: { setProperty() {} }, querySelector: selector => nodes[selector], querySelectorAll: selector => selector === '[data-hero-slide]' ? slides : selectors };
let changes = 0;
let now = 0;
let tick;
const document = { hidden: false, querySelector: () => hero, dispatchEvent() { changes++; }, addEventListener() {} };
vm.runInNewContext(fs.readFileSync('public/clients/assets/js/home-hero-slides.js', 'utf8'), {
    document, Event: class {}, Date: { now: () => now },
    window: { matchMedia: () => ({ matches: false, addEventListener() {} }), setInterval(callback) { tick = callback; } },
});
assert.equal(slides[1].inert, true);
assert.equal(controls.hidden, false);
next.events.click();
assert.equal(slides[0].inert, true);
assert.equal(slides[1].attributes['aria-hidden'], 'false');
assert.equal(video.dataset.slideInactive, 'true');
assert.equal(selectors[1].attributes['aria-pressed'], 'true');
next.events.click();
assert.equal(video.dataset.slideInactive, 'false');
previous.events.click();
assert.equal(slides[1].inert, false);
selectors[0].events.click();
controls.events.keydown({ key: 'ArrowLeft', preventDefault() {} });
assert.equal(slides[1].inert, false);
assert.equal(changes, 6);
selectors[0].events.click();
now += 11900;
tick();
assert.equal(slides[0].inert, false);
now += 100;
tick();
assert.equal(slides[1].inert, false);
now += 7000;
tick();
assert.equal(slides[0].inert, false);
rotation.events.click();
now += 20000;
tick();
assert.equal(slides[0].inert, false);
rotation.events.click();
document.hidden = true;
now += 20000;
tick();
assert.equal(slides[0].inert, false);
document.hidden = false;
hero.events.focusin({ target: next });
now += 20000;
tick();
assert.equal(slides[0].inert, false);
console.log('Hero slides: navigation, wrapping, keyboard, inactive focus and video state passed.');
