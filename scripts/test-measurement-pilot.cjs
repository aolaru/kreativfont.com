const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const listeners = new Map(), observers = new Map(), events = [];
function node(classes = []) {
    const handlers = {};
    return {
        classes: new Set(classes), handlers, dataset: {}, hidden: false, textContent: '', attrs: {},
        classList: { contains(name) { return this.owner.classes.has(name); }, owner: null },
        addEventListener(name, fn) { handlers[name] = fn; },
        getAttribute(name) { return this.attrs[name]; },
        matches() { return false; },
    };
}
function makeNode(classes) { const el = node(classes); el.classList.owner = el; return el; }
const form = makeNode(), results = makeNode(), status = makeNode(), panel = makeNode();
panel.dataset.kfmPanel = 'pairing';
panel.querySelector = s => ({ '.kfm-form': form, '.kfm-results': results, '.kfm-status': status })[s];
const identifier = makeNode(), idResult = makeNode();
const document = {
    readyState: 'complete', referrer: '',
    querySelectorAll: s => s === '.kfm-tab-panel' ? [panel] : [],
    querySelector: s => ({ '#gpt-font-id-form': identifier, '#gpt-font-id-result': idResult })[s],
    addEventListener(name, fn) { const list = listeners.get(name) || []; list.push(fn); listeners.set(name, list); },
};
class MutationObserver { constructor(callback) { this.callback = callback; } observe(el) { const list = observers.get(el) || []; list.push(this.callback); observers.set(el, list); } }
function mutated(el) { (observers.get(el) || []).forEach(fn => fn()); }
function submit(el) { if (el.handlers.submit) el.handlers.submit({ target: el }); (listeners.get('submit') || []).forEach(fn => fn({ target: el })); }
const window = { location: { origin: 'https://kreativfont.com', hostname: 'kreativfont.com', pathname: '/fonts/example' }, kreativAnalyticsConfig: { contentType: 'font' }, gtag: (...args) => events.push(args) };
vm.runInNewContext(fs.readFileSync(require('node:path').join(__dirname, '../js/kreativ-analytics-events.js'), 'utf8'), { window, document, navigator: { userAgent: 'browser' }, URL, MutationObserver });
submit(form); results.classes.add('kfm-results--loading'); mutated(results);
results.textContent = 'Private user-entered font name'; results.classes.delete('kfm-results--loading'); mutated(results); mutated(results);
assert.deepEqual(events.map(e => e[1]), ['font_tool_start', 'font_tool_result']);
submit(form); results.classes.add('kfm-results--loading'); mutated(results); status.classes.add('kfm-status-error'); results.classes.delete('kfm-results--loading'); mutated(results);
assert.equal(events.at(-1)[1], 'font_tool_error');
const beforeInvalid = events.length; identifier.attrs['aria-busy'] = 'false'; submit(identifier); assert.equal(events.length, beforeInvalid);
identifier.attrs['aria-busy'] = 'true'; submit(identifier); idResult.classes.add('success'); mutated(idResult); mutated(idResult);
assert.deepEqual(events.slice(-2).map(e => e[1]), ['font_tool_start', 'font_tool_result']);
const target = { href: 'https://creativemarket.com/font', textContent: 'Buy', matches: s => s === '.kreativ-post-content a.btn', closest() { return this; } };
(listeners.get('click') || []).forEach(fn => fn({ target }));
assert.equal(events.at(-1)[1], 'font_cta_click');
assert.equal(JSON.stringify(events).includes('Private user-entered font name'), false);
assert.equal(JSON.stringify(events).includes('creativemarket.com/font'), false);
console.log('PASS: tool starts, results, errors, legacy CTA and privacy-safe event parameters');
