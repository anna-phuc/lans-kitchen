/* Lan's Kitchen – mobile navigation (T13). "Explore" toggles the panel below 1024 px; Esc closes it and returns
   focus to the button; aria-expanded mirrors the state. No library. */
(function () {
	var btn = document.querySelector('[data-menu-btn]');
	var panel = document.querySelector('[data-menu-panel]');
	if (!btn || !panel) {
		return;
	}
	function set(open) {
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		panel.hidden = !open;
	}
	btn.addEventListener('click', function () {
		set(btn.getAttribute('aria-expanded') !== 'true');
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && btn.getAttribute('aria-expanded') === 'true') {
			set(false);
			btn.focus();
		}
	});
	window.matchMedia('(min-width: 1024px)').addEventListener('change', function (m) {
		if (m.matches) {
			set(false);
		}
	});
})();
