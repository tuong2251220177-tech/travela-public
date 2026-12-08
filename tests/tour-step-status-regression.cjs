const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/admin/assets/js/tour-create-stitch.js', 'utf8');
const anchors = [0, 1, 2].map(index => {
    const nodes = {'.step_no': {}, '.tour-step-status': {dataset: {}}, '.step_descr small': {}};
    return {dataset: {}, nodes, classList: {contains: () => index === 2}, querySelector: selector => nodes[selector]};
});
const files = Array.from({length: 5}, () => ({status: 'success', savedName: 'photo.png'}));
const state = {snapshot: 'original', imageReady: true, completed: 0};
const context = vm.createContext({
    savedInformation: 'original', saving: false,
    informationSnapshot: () => state.snapshot,
    page: {querySelectorAll: () => anchors, querySelector: () => ({dropzone: {files}})},
    window: {tourImagesReady: () => state.imageReady, tourItineraryProgress: () => ({completed: state.completed, total: 2, saving: false})}
});
const start = source.indexOf('window.refreshTourStepLabels = () => {');
const end = source.indexOf('    const errorBox', start);
vm.runInContext(source.slice(start, end), context);
const refresh = context.window.refreshTourStepLabels;
refresh();
assert.equal(anchors[0].nodes['.tour-step-status'].textContent, 'Đã lưu');
assert.equal(anchors[0].nodes['.step_no'].textContent, '✓');
assert.equal(anchors[1].nodes['.tour-step-status'].textContent, 'Đã tải 5/5 ảnh');
assert.equal(anchors[2].nodes['.tour-step-status'].textContent, 'Đang nhập');
assert.equal(anchors[2].nodes['.step_descr small'].textContent, 'Đã hoàn thành 0/2 ngày');
state.snapshot = 'edited';
state.imageReady = false;
files.pop();
state.completed = 1;
refresh();
assert.equal(anchors[0].nodes['.tour-step-status'].textContent, 'Chưa lưu');
assert.equal(anchors[0].nodes['.step_no'].textContent, '1');
assert.equal(anchors[1].nodes['.step_no'].textContent, '2');
assert.equal(anchors[1].nodes['.tour-step-status'].textContent, 'Đã tải 4/5 ảnh');
assert.equal(anchors[2].nodes['.step_descr small'].textContent, 'Đã hoàn thành 1/2 ngày');
state.snapshot = 'original';
refresh();
assert.equal(anchors[0].nodes['.tour-step-status'].textContent, 'Đã lưu');
console.log('PASS: step badges reflect saved information, deleted images and live itinerary progress.');
