import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import { readFileSync } from 'node:fs';
const source = readFileSync(new URL('../assets/js/dist/frontend.js', import.meta.url), 'utf8');
function fixture() {
	let storeCallback;
	let storeData = {};
	let scheduled;
	let eventHandler;
	const requests = [];
	const node = { innerHTML: '', hidden: false, closest: () => null };
	const listeners = {};
	const context = {
		AbortController, Set,
		document: { readyState: 'complete', body: {},
			querySelector: () => node,
			querySelectorAll: () => [node],
			createElement: () => ({ content: { querySelector: () => ({ innerHTML: context.freshHtml, hidden: false }) } }),
			addEventListener: (name, fn) => { listeners[name] = fn; },
		},
		setTimeout: (fn) => { scheduled = fn; return 1; }, clearTimeout: () => { scheduled = undefined; },
		jQuery: () => ({ on: (_, fn) => { eventHandler = fn; } }),
		wp: { data: { select: () => ({ getCartData: () => storeData }), subscribe: (fn) => { storeCallback = fn; } },
			apiFetch: (options) => new Promise((resolve, reject) => { requests.push({ options, resolve, reject }); }) },
		freshHtml: '', addEventListener: (name, fn) => { listeners[name] = fn; },
	};
	context.window = context;
	vm.runInNewContext(source, context);
	return { context, requests, node,
		flush: async () => { const fn = scheduled; scheduled = undefined; if (fn) await fn(); },
		start: () => { const fn = scheduled; scheduled = undefined; return fn?.(); },
		event: () => eventHandler(),
		restore: () => listeners.pageshow({ persisted: true }),
		store: (html) => { storeData = { extensions: { 'quixwp-free-shipping-progress': { html } } }; context.freshHtml = html; storeCallback(); },
	};
}
const response = (html) => ({ extensions: { 'quixwp-free-shipping-progress': { html } } });
test('initial request uses Store API; repeated classic events coalesce', async () => {
	const f = fixture();
	f.event(); f.event(); f.event();
	const pending = f.start();
	assert.equal(f.requests.length, 1);
	assert.equal(f.requests[0].options.path, '/wc/store/v1/cart');
	f.context.freshHtml = 'new'; f.requests[0].resolve(response('new')); await pending;
	assert.equal(f.node.innerHTML, 'new');
});
test('newer store response wins over an in-flight classic response', async () => {
	const f = fixture(); const pending = f.start();
	f.store('store-new');
	assert.equal(f.requests[0].options.signal.aborted, true);
	f.requests[0].resolve(response('stale')); await pending;
	assert.equal(f.node.innerHTML, 'store-new');
});
test('older request cannot overwrite a later completed request', async () => {
	const f = fixture(); const first = f.start();
	f.event(); const second = f.start();
	f.context.freshHtml = 'second'; f.requests[1].resolve(response('second')); await second;
	f.context.freshHtml = 'stale'; f.requests[0].resolve(response('first')); await first;
	assert.equal(f.node.innerHTML, 'second');
});
test('refresh failure hides stale shipping claims', async () => {
	const f = fixture(); const pending = f.start();
	f.requests[0].reject(new Error('offline')); await pending;
	assert.equal(f.node.hidden, true);
});
test('React subscribers receive current and subsequent data, then unsubscribe', () => {
	const f = fixture(); f.store('one');
	const seen = []; const unsubscribe = f.context.qwpFsp.subscribe((html) => seen.push(html));
	f.store('two'); unsubscribe(); f.store('three');
	assert.deepEqual(seen, ['one', 'two']);
});
test('unchanged store payload does not rerender subscribers', () => {
	const f = fixture(); let count = 0;
	f.context.qwpFsp.subscribe(() => count++); f.store('same'); f.store('same');
	assert.equal(count, 1);
});

test('restoring a Blocks page refreshes even without a new store notification', async () => {
	const f = fixture();
	f.context.qwpFspRuntime = { blocks: true };
	f.store('qualified');
	f.restore();
	assert.equal(f.requests.length, 1);
	assert.match(f.context.qwpFsp.current(), /hidden/);
	f.context.freshHtml = 'remaining';
	f.requests[0].resolve(response('remaining'));
	await new Promise(resolve => setImmediate(resolve));
	assert.equal(f.node.innerHTML, 'remaining');
});
test('a cart response missing the extension hides the previous claim', async () => {
	const f = fixture();
	const pending = f.start();
	f.requests[0].resolve({ extensions: {} });
	await pending;
	assert.equal(f.node.hidden, true);
});
