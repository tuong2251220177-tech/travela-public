const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync('public/admin/assets/js/tour-create-images.js', 'utf8');
const makeNode = () => ({
    style: {setProperty(name, value) { this[name] = value; }},
    classList: {values: new Set(), toggle(name, active) { active ? this.values.add(name) : this.values.delete(name); }, remove(name) { this.values.delete(name); }},
    setAttribute(name, value) { this[name] = value; }
});
const pageNodes = Object.fromEntries(['#tour-image-progress', '#tour-image-choose'].map(selector => [selector, makeNode()]));
const buttons = Object.fromEntries(['.buttonNext', '.buttonFinish', '.buttonPrevious'].map(selector => [selector, makeNode()]));
const files = Array.from({length: 5}, (_, index) => {
    const nodes = Object.fromEntries(['.tour-image-number', '.tour-image-name', 'progress', '[data-image-remove]', '[data-image-retry]'].map(selector => [selector, makeNode()]));
    return {name: `photo-${index}.png`, status: 'success', savedName: `saved-${index}.png`, previewElement: {querySelector: selector => nodes[selector]}, nodes};
});
const page = {...makeNode(), querySelector: selector => pageNodes[selector]};
const wizard = {querySelector: selector => buttons[selector]};
const uploader = {files};
const window = {jQuery: () => ({smartWizard: () => 2})};
const context = vm.createContext({window, uploader, page, wizard, Dropzone: {SUCCESS: 'success', ERROR: 'error'}, busy: file => Boolean(file.removing)});
vm.runInContext(source.match(/window\.tourImagesReady = \(\) => [^;]+;/)[0], context);
const start = source.indexOf('window.refreshTourImages = () => {');
const end = source.indexOf('        const state =', start);
vm.runInContext(source.slice(start, end), context);
window.refreshTourImages();
assert.equal(page.classList.values.has('tour-images-complete'), true);
assert.equal(pageNodes['#tour-image-choose'].disabled, true);
assert.equal(buttons['.buttonPrevious'].style.display, 'inline-flex');
assert.equal(buttons['.buttonPrevious']['aria-disabled'], 'false');
files.forEach((file, index) => {
    assert.equal(file.nodes['.tour-image-number'].textContent, `Ảnh ${index + 1}`);
    assert.equal(file.nodes['.tour-image-name'].title, file.name);
    assert.equal(file.nodes.progress.hidden, true);
});
files.splice(1, 1);
window.refreshTourImages();
assert.equal(page.classList.values.has('tour-images-complete'), false);
assert.equal(pageNodes['#tour-image-choose'].disabled, false);
assert.equal(buttons['.buttonNext']['aria-disabled'], 'true');
assert.equal(files[1].nodes['.tour-image-number'].textContent, 'Ảnh 2');
files[1].status = 'error';
window.refreshTourImages();
assert.equal(files[1].nodes.progress.hidden, false);
console.log('PASS: completed uploads compact the picker, label images, hide progress and retain Back; removal restores selection.');
