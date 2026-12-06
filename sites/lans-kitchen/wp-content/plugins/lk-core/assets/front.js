/* Lan's Kitchen – lk-core front script (QC r1 BUG-005, BUG-013). No library, deferred, footer.
   1. Time trap: pages come from the WP Super Cache, so forms print an empty lk_ts field. Right after the page loads
      we ask GET /wp-json/lk/v1/form-token (never cached) for a fresh signed stamp; the server rejects a form sent
      less than 3 s after that stamp. Without JavaScript the field stays empty and the form is still accepted.
   2. [lk_map]: "Load interactive map" shows the button only when JS runs and builds the OpenStreetMap iframe on
      click (no request to a map provider before the click). */
(function () {
	var fields = document.querySelectorAll('input[data-lk-ts]');
	if (fields.length && window.fetch) {
		fetch(fields[0].getAttribute('data-lk-ts'), { credentials: 'same-origin', cache: 'no-store' })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (d) {
				if (d && typeof d.ts === 'string') {
					fields.forEach(function (f) { f.value = d.ts; });
				}
			})
			.catch(function () {});
	}

	document.querySelectorAll('[data-map-load]').forEach(function (btn) {
		var live = document.getElementById(btn.getAttribute('aria-controls'));
		if (!live) {
			return;
		}
		btn.hidden = false;
		btn.addEventListener('click', function () {
			if (!live.firstChild) {
				var f = document.createElement('iframe');
				f.src = btn.getAttribute('data-src');
				f.title = btn.getAttribute('data-title');
				f.loading = 'lazy';
				f.referrerPolicy = 'no-referrer';
				live.appendChild(f);
			}
			live.hidden = false;
			btn.setAttribute('aria-expanded', 'true');
			btn.hidden = true;
			live.setAttribute('tabindex', '-1');
			live.focus();
		});
	});
})();
