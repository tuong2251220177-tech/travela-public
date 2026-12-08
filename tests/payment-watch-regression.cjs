const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync('public/clients/assets/js/payment-watch.js', 'utf8');
const initial = 'a'.repeat(64), updated = 'b'.repeat(64);
function setup({version=initial, hidden=false, error=false, code=200, fields=[]} = {}) {
    const status = {}, link = {hidden:true}, events = {}, timers = new Map();
    let count=0, calls=0, reloads=0;
    const panel = {dataset:{url:'/bookings/1/payment-status',version:initial},querySelector:s=>s==='a'?link:status};
    const document = {hidden, getElementById:()=>panel, querySelectorAll:()=>fields, addEventListener:(key,fn)=>{events[key]=fn;}};
    const context = {document, navigator:{onLine:true}, AbortController,
        setTimeout:(fn,delay)=>{timers.set(++count,{fn,delay}); return count;}, clearTimeout:id=>timers.delete(id),
        window:{location:{reload:()=>reloads++},addEventListener:(key,fn)=>{events[key]=fn;}},
        fetch:async()=>{calls++; if(error) throw new Error('network'); return {ok:code===200,status:code,json:async()=>({version})};}};
    vm.runInNewContext(source,context);
    return {status,link,events,document,timers,get calls(){return calls;},get reloads(){return reloads;},
        tick:async()=>{const [id,job]=timers.entries().next().value; timers.delete(id); await job.fn();}};
}
(async()=>{
    let s=setup(); await s.tick(); assert.equal(s.reloads,0); assert.equal(s.calls,1); assert.equal(s.timers.size,1);
    s=setup({version:updated}); await s.tick(); assert.equal(s.reloads,1); assert.equal(s.timers.size,0);
    s=setup({version:updated}); s.events.input({target:{closest:()=>true,matches:()=>true}}); await s.tick(); assert.equal(s.reloads,0); assert.equal(s.link.hidden,false);
    s=setup({version:updated,fields:[{type:'file',files:[{}]}]}); await s.tick(); assert.equal(s.reloads,0); assert.equal(s.link.hidden,false);
    s=setup({hidden:true}); await s.tick(); assert.equal(s.calls,0);
    s=setup({error:true}); await s.tick(); assert.equal(s.reloads,0); assert.equal([...s.timers.values()][0].delay,30000);
    s=setup({code:403}); await s.tick(); assert.equal(s.timers.size,0); assert.equal(s.link.hidden,false);
    s=setup({version:updated}); s.events.submit(); await s.tick(); assert.equal(s.reloads,0);
    s=setup(); s.events.pagehide(); assert.equal(s.timers.size,0); s.events.pageshow({persisted:true}); await s.tick(); assert.equal(s.calls,1);
    console.log('Payment watcher: 9 scenarios passed.');
})().catch(error=>{console.error(error);process.exitCode=1;});
