(() => {
	'use strict';
	const form = document.getElementById('qwp-fsp-settings');
	if (!form) return;
	const get = (key) => document.getElementById('qwp-fsp-' + key);
	const preview = get('preview').querySelector('.qwp-fsp');
	const track = preview.querySelector('.qwp-fsp__track');
	const prices = window.qwpFspPrices;
	const minimum = 100;

	function update() {
		const preset = form.querySelector('.qwp-fsp-presets input:checked');
		preview.dataset.preset = preset?.value || 'classic';
		for (const key of ['color', 'track', 'text', 'height', 'radius']) {
			const control = get(key);
			if (!control.validity.valid || !control.value) continue;
			preview.style.setProperty('--qwp-fsp-' + key, control.value + (control.type === 'number' ? 'px' : ''));
		}

		const total = Number(get('sample').value);
		const coupon = get('require-coupon').checked;
		const available = total >= minimum && !coupon;
		const tokens = {
			remaining: prices[Math.max(0, minimum - total)],
			threshold: prices[minimum],
			cart_total: prices[total],
		};
		const parts = [];
		if (total < minimum) parts.push(get('progress_message').value);
		if (coupon) parts.push(get('coupon_message').value);
		if (available) parts.push(get('success_message').value);
		const message = parts.join(' ').replace(/\{(remaining|threshold|cart_total)\}/g, (_, key) => tokens[key]);
		preview.querySelector('.qwp-fsp__item').dataset.state = available ? 'available' : (total >= minimum ? 'conditional' : 'progress');
		preview.querySelector('.qwp-fsp__message span').textContent = message;
		preview.querySelector('.qwp-fsp__icon').style.display = get('icon').checked ? '' : 'none';
		const percent = Math.min(100, total * 100 / minimum);
		track.querySelector('.qwp-fsp__fill').style.width = percent + '%';
		track.setAttribute('aria-valuenow', String(percent));
		track.setAttribute('aria-valuetext', message);
		get('sample-output').value = prices[total];
		get('sample').setAttribute('aria-valuetext', prices[total]);
	}

	form.addEventListener('input', (event) => {
		if (event.target.matches('.qwp-fsp-presets input')) {
			for (const [key, value] of Object.entries(JSON.parse(event.target.dataset.style))) {
				get(key).value = value;
			}
		}
		update();
	});
	const sizes = form.querySelectorAll('button[data-size]');
	sizes.forEach((button) => button.addEventListener('click', () => {
		sizes.forEach((item) => item.setAttribute('aria-pressed', String(item === button)));
		get('preview').dataset.size = button.dataset.size;
	}));
	update();
})();

export {};
