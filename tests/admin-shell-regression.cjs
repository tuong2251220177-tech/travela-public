const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const shellCss = fs.readFileSync('public/admin/assets/css/admin-shell.css', 'utf8');
assert.match(shellCss, /\.main_container>\.shell-header\{[^}]*width:auto;/);
assert.match(shellCss, /\.shell-brand \.travela-brand-mark\{[^}]*background-image:url/);

function setup(isMobile = false, saved = null) {
    const elements = new Map();
    let document;
    function element(id) {
        const classes = new Set();
        const handlers = {};
        const attributes = {};
        const node = {
            id, hidden: false, inert: false, dataset: {}, handlers, attributes,
            classList: {
                contains: name => classes.has(name),
                toggle: (name, enabled) => enabled ? classes.add(name) : classes.delete(name),
            },
            style: { setProperty() {} },
            setAttribute(name, value) { attributes[name] = value; },
            getAttribute(name) { return attributes[name]; },
            addEventListener(name, callback) { handlers[name] = callback; },
            focus() { document.activeElement = node; },
            contains(target) { return target === node; },
            getBoundingClientRect() { return { top: 200 }; },
            getClientRects() { return [1]; },
        };
        elements.set(id, node);
        return node;
    }
    const body = element('body');
    const sidebar = element('admin-shell-sidebar');
    const header = element('admin-shell-header');
    const content = element('content');
    const menu = element('menu');
    const toggle = element('shell-toggle');
    const close = element('shell-close');
    const backdrop = element('shell-backdrop');
    const tours = element('shell-tours');
    const toursToggle = element('shell-tours-toggle');
    const buttons = ['shell-contacts', 'shell-notifications', 'shell-account-panel'].map(id => {
        element(id).hidden = true;
        const button = element(id + '-button');
        button.dataset.shellPanel = id;
        return button;
    });
    header.querySelectorAll = () => buttons;
    sidebar.querySelector = () => menu;
    sidebar.querySelectorAll = () => [close, toursToggle];
    const media = { matches: isMobile, addEventListener(name, callback) { this.change = callback; } };
    document = {
        body, activeElement: null, handlers: {},
        getElementById: id => elements.get(id),
        querySelector: () => content,
        addEventListener(name, callback) { this.handlers[name] = callback; },
    };
    const storage = { value: saved, getItem() { return this.value; }, setItem(key, value) { this.value = value; } };
    vm.runInNewContext(fs.readFileSync('public/admin/assets/js/admin-shell.js', 'utf8'), {
        document, localStorage: storage, Event: class {},
        window: { matchMedia: () => media, innerHeight: 800, dispatchEvent() {} },
        setTimeout: callback => callback(),
    });
    return { elements, body, sidebar, header, content, toggle, close, backdrop, tours, toursToggle, buttons, media, document, storage };
}

const desktop = setup();
assert.equal(desktop.toggle.getAttribute('aria-expanded'), 'true');
desktop.toggle.handlers.click();
assert.equal(desktop.body.classList.contains('shell-collapsed'), true);
assert.equal(desktop.storage.value, 'collapsed');
desktop.toursToggle.handlers.click();
assert.equal(desktop.tours.hidden, false);
desktop.document.handlers.keydown({ key: 'Escape' });
assert.equal(desktop.tours.hidden, true);
desktop.buttons[0].handlers.click();
assert.equal(desktop.elements.get('shell-contacts').hidden, false);
desktop.buttons[1].handlers.click();
assert.equal(desktop.elements.get('shell-contacts').hidden, true);
assert.equal(desktop.elements.get('shell-notifications').hidden, false);
desktop.document.handlers.keydown({ key: 'Escape' });
assert.equal(desktop.elements.get('shell-notifications').hidden, true);
assert.equal(desktop.document.activeElement, desktop.buttons[1]);
assert.equal(setup(false, 'collapsed').body.classList.contains('shell-collapsed'), true);

const mobile = setup(true);
assert.equal(mobile.sidebar.inert, true);
mobile.toggle.handlers.click();
assert.equal(mobile.sidebar.inert, false);
assert.equal(mobile.backdrop.hidden, false);
assert.equal(mobile.content.inert, true);
assert.equal(mobile.document.activeElement, mobile.close);
mobile.document.activeElement = mobile.toursToggle;
let prevented = false;
mobile.document.handlers.keydown({ key: 'Tab', preventDefault() { prevented = true; } });
assert.equal(prevented, true);
assert.equal(mobile.document.activeElement, mobile.close);
mobile.document.handlers.keydown({ key: 'Escape' });
assert.equal(mobile.sidebar.inert, true);
assert.equal(mobile.content.inert, false);
assert.equal(mobile.backdrop.hidden, true);
assert.equal(mobile.document.activeElement, mobile.toggle);
mobile.media.matches = false;
mobile.media.change();
assert.equal(mobile.sidebar.inert, false);
assert.equal(mobile.toggle.getAttribute('aria-expanded'), 'true');
const mobileWithSavedCollapse = setup(true, 'collapsed');
mobileWithSavedCollapse.toggle.handlers.click();
mobileWithSavedCollapse.tours.hidden = false;
mobileWithSavedCollapse.document.handlers.keydown({ key: 'Escape' });
assert.equal(mobileWithSavedCollapse.document.activeElement, mobileWithSavedCollapse.toggle);
assert.equal(mobileWithSavedCollapse.sidebar.inert, true);
mobile.toggle.handlers.click();
mobile.document.activeElement = mobile.close;
mobile.media.matches = false;
mobile.media.change();
assert.equal(mobile.document.activeElement, mobile.toggle);
console.log('Admin shell: desktop, dropdowns, mobile focus and viewport checks passed.');
