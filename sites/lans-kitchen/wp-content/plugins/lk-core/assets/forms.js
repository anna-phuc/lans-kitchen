/* Lan's Kitchen – live catering estimate (PLAN T18b). Price per person x guests, shown in the aria-live estimate
   box(es). Display only: the server recalculates the estimate. Without JavaScript the form still submits. */
(function () {
	var form = document.querySelector('form[data-estimate]');
	if (!form) {
		return;
	}
	var guests = form.querySelector('[name=guests]');
	var amts = document.querySelectorAll('[data-est-amt]');
	var txts = document.querySelectorAll('[data-est-txt]');
	var tpl = form.getAttribute('data-tpl') || '';
	var bad = form.getAttribute('data-invalid') || '';
	// Guest limits come from Settings → Lan's Kitchen (min/max attributes of the field).
	var min = guests ? parseInt(guests.getAttribute('min'), 10) || 1 : 1;
	var max = guests ? parseInt(guests.getAttribute('max'), 10) || 100000 : 100000;
	var last = '';

	function fmt(n) {
		return Number(n).toLocaleString('en-US');
	}
	function set(amount, text) {
		if (amount + text === last) {
			return;
		}
		last = amount + text;
		amts.forEach(function (el) { el.textContent = amount; });
		txts.forEach(function (el) { el.textContent = text; });
	}
	function calc() {
		var pick = form.querySelector('[name=package]:checked');
		var n = parseInt(guests ? guests.value : '', 10);
		if (!pick || !(n >= min && n <= max) || String(n) !== String(guests.value).trim()) {
			set('$0', bad);
			return;
		}
		var price = parseInt(pick.getAttribute('data-price'), 10);
		set('$' + fmt(price * n), tpl.replace('%1$s', fmt(n)).replace('%2$s', fmt(price)).replace('%3$s', pick.getAttribute('data-name')));
	}
	form.addEventListener('input', calc);
	form.addEventListener('change', calc);
	calc();
})();
