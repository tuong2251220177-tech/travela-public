const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function createPlayer(reduced = false, playlist = ['first.mp4', 'second.mp4']) {
    const events = {};
    const source = { dataset: { src: 'first.mp4' }, removeAttribute() {}, addEventListener(name, callback) { events[`source:${name}`] = callback; } };
    const toggle = { hidden: true, addEventListener(name, callback) { events[`toggle:${name}`] = callback; } };
    const video = {
        dataset: { playlist: JSON.stringify(playlist) }, paused: true,
        querySelector: () => source,
        addEventListener(name, callback) { events[name] = callback; },
        load() {},
        play() { this.paused = false; events.play?.(); return Promise.resolve(); },
        pause() { this.paused = true; events.pause?.(); },
    };
    const document = {
        hidden: false, body: { classList: { toggle() {} } },
        querySelector: selector => selector === '.hero-video' ? video : toggle,
        addEventListener(name, callback) { events[name] = callback; },
    };
    const window = { scrollY: 0, addEventListener() {}, matchMedia: () => ({ matches: reduced, addEventListener() {} }) };
    vm.runInNewContext(fs.readFileSync('public/clients/assets/js/home-cinema.js', 'utf8'), { document, window, navigator: {} });
    return { events, source, video, toggle, document };
}

const player = createPlayer();
assert.equal(player.source.src, 'first.mp4');
player.video.dataset.slideInactive = 'true';
player.events['hero:slidechange']();
assert.equal(player.video.paused, true);
player.video.dataset.slideInactive = 'false';
player.events['hero:slidechange']();
assert.equal(player.video.paused, false);
player.events.ended();
assert.equal(player.source.src, 'second.mp4');
player.events.ended();
assert.equal(player.source.src, 'first.mp4');
player.events['toggle:click']();
assert.equal(player.video.paused, true);
player.video.dataset.slideInactive = 'true';
player.events['hero:slidechange']();
player.video.dataset.slideInactive = 'false';
player.events['hero:slidechange']();
assert.equal(player.video.paused, true);
player.document.hidden = true;
player.events.visibilitychange();
player.document.hidden = false;
player.events.visibilitychange();
assert.equal(player.video.paused, true);
player.events['toggle:click']();
assert.equal(player.video.paused, false);
player.events['source:error']();
assert.equal(player.source.src, 'second.mp4');
player.events.ended();
assert.equal(player.source.src, 'second.mp4');
player.events['source:error']();
assert.equal(player.toggle.hidden, true);
assert.equal(player.video.hidden, true);

const reducedPlayer = createPlayer(true);
const singlePlayer = createPlayer(false, ['first.mp4']);
singlePlayer.events.ended();
assert.equal(singlePlayer.source.src, 'first.mp4');
assert.equal(singlePlayer.video.paused, false);
const homeTemplate = fs.readFileSync('resources/views/clients/trang-chu-editorial.blade.php', 'utf8');
assert.ok(!homeTemplate.includes('travela-hero-2.mp4'));
assert.ok(homeTemplate.includes('home-hero-slides.js'));
assert.ok(homeTemplate.includes('data-hero-next'));
assert.ok(homeTemplate.includes('hoian-evening.svg'));
assert.equal(reducedPlayer.source.src, undefined);
reducedPlayer.events['toggle:click']();
assert.equal(reducedPlayer.source.src, 'first.mp4');
console.log('Video playlist, looping, pause, reduced motion and error fallback passed.');
