/* global wp */
(() => {
	'use strict';
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;
	const settings = {
		apiVersion: window.quixwpFspBlockVersion || 3,
		title: __('Free Shipping Progress', 'quixwp-free-shipping-progress'),
		description: __('Progress toward WooCommerce’s configured free shipping rules.', 'quixwp-free-shipping-progress'),
		category: 'woocommerce', icon: 'car',
		supports: { html: false, align: ['wide', 'full'], spacing: { margin: true, padding: true } },
		edit: () => el('div', wp.blockEditor.useBlockProps(),
			el('p', {}, __('Sample cart preview', 'quixwp-free-shipping-progress')),
			el('div', { className: 'qwp-fsp' },
				el('p', { className: 'qwp-fsp__message' }, __('You’re 30 away from a sample free shipping minimum of 75.', 'quixwp-free-shipping-progress')),
				el('div', { className: 'qwp-fsp__track' }, el('span', { className: 'qwp-fsp__fill', style: { width: '60%' } }))
			)
		),
		save: () => null,
	};
	wp.blocks.registerBlockType('quixwp/free-shipping-progress', settings);
	wp.blocks.registerBlockType('quixwp/free-shipping-progress-cart', { ...settings, title: __('Free Shipping Progress (Cart area)', 'quixwp-free-shipping-progress'), parent: ['woocommerce/cart-totals-block', 'woocommerce/checkout-totals-block', 'woocommerce/filled-mini-cart-contents-block', 'woocommerce/mini-cart-footer-block'] });
})();

export {};
