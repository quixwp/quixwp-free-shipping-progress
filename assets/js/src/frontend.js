/* global wp, jQuery */
(() => {
	'use strict';
	const namespace = 'quixwp-free-shipping-progress';
	let revision = 0;
	let timer;
	let controller;
	let lastStoreHtml;
	let lastHtml;
	const hiddenHtml = '<div class="qwp-fsp" data-qwp-fsp="auto" hidden></div>';
	const listeners = new Set();
	const getHtml = (cart) => cart?.extensions?.[namespace]?.html;

	// Only plugin-owned nodes are updated. WooCommerce-managed DOM is untouched.
	function apply(html) {
		if (typeof html !== 'string') return;
		lastHtml = html;
		const template = document.createElement('template');
		template.innerHTML = html.trim();
		const fresh = template.content.querySelector('[data-qwp-fsp]');
		if (!fresh) return;
		document.querySelectorAll('[data-qwp-fsp]').forEach((node) => {
			if (node.closest('[data-qwp-fsp-react]')) return;
			if (node.innerHTML !== fresh.innerHTML) node.innerHTML = fresh.innerHTML;
			node.hidden = fresh.hidden;
		});
		listeners.forEach((callback) => callback(html));
	}

	function readStore() {
		try {
			const store = wp.data.select('wc/store/cart');
			return store?.getCartData ? getHtml(store.getCartData()) : undefined;
		} catch {
			return undefined;
		}
	}

	function storeChanged() {
		const html = readStore();
		if (html !== undefined && html !== lastStoreHtml) {
			lastStoreHtml = html;
			revision++;
			clearTimeout(timer);
			controller?.abort();
			apply(html);
		}
	}

	async function refresh() {
		if (!document.querySelector('[data-qwp-fsp]')) return;
		const current = ++revision;
		controller?.abort();
		controller = new AbortController();
		try {
			const cart = await wp.apiFetch({ path: '/wc/store/v1/cart', signal: controller.signal, cache: 'no-store' });
			const html = getHtml(cart);
			if (typeof html !== 'string') throw new Error('Missing shipping progress');
			if (current === revision) apply(html);
		} catch (error) {
			// Do not retain a monetary promise when refresh fails.
			if (current === revision && error.name !== 'AbortError') {
				apply(hiddenHtml);
				document.querySelectorAll('[data-qwp-fsp]').forEach((node) => { node.hidden = true; });
				lastStoreHtml = undefined;
			}
		}
	}

	function schedule() {
		if (window.qwpFspRuntime?.blocks) return;
		clearTimeout(timer);
		timer = setTimeout(refresh, 100);
	}

	window.qwpFsp = {
		subscribe(callback) {
			listeners.add(callback);
			if (lastHtml !== undefined) callback(lastHtml);
			return () => listeners.delete(callback);
		},
		current: () => lastHtml,
	};

	wp.data.subscribe(storeChanged);
	function ready() {
		storeChanged();
		if (window.jQuery) {
			jQuery(document.body).on(
				'updated_wc_div updated_cart_totals updated_checkout added_to_cart removed_from_cart applied_coupon removed_coupon wc_fragments_refreshed wc_fragments_loaded',
				schedule
			);
		}
		// Hydrate cached pages and manual placements once, unless Blocks already supplied data.
		if (lastHtml === undefined) schedule();
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready, { once: true });
	else ready();
	window.addEventListener('pageshow', (event) => {
		if (!event.persisted) return;
		// A restored document can still contain the previous cart's success message.
		clearTimeout(timer);
		apply(hiddenHtml);
		refresh();
	});
})();

export {};
