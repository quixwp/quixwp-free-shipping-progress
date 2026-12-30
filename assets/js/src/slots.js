/* global wp */
(() => {
	'use strict';
	const api = window.wc?.blocksCheckout;
	if (!api) return;
	const { createElement: el, useEffect, useState } = wp.element;
	function Progress() {
		const [html, setHtml] = useState(window.qwpFsp?.current());
		useEffect(() => window.qwpFsp?.subscribe(setHtml), []);
		if (!html) return null;
		return el('div', { 'data-qwp-fsp-react': true, dangerouslySetInnerHTML: { __html: html } });
	}
	const parents = ['woocommerce/cart-totals-block', 'woocommerce/checkout-totals-block', 'woocommerce/filled-mini-cart-contents-block', 'woocommerce/mini-cart-footer-block'];
	if (api.registerCheckoutBlock && api.hasInnerBlocks) {
		const supported = parents.filter((parent) => api.hasInnerBlocks(parent));
		if (supported.length) api.registerCheckoutBlock({ metadata: { name: 'quixwp/free-shipping-progress-cart', parent: supported }, component: Progress, force: false });
	}
	const Slot = api.OrderMeta || api.ExperimentalOrderMeta;
	if (Slot && window.qwpFspPlacement?.enabled) {
		wp.plugins.registerPlugin('quixwp-free-shipping-progress', {
			scope: 'woocommerce-checkout',
			render: () => el(Slot, {}, el(Progress)),
		});
	}
})();

export {};
