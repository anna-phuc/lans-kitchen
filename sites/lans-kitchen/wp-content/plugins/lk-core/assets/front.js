/* Lan's Kitchen – lk-core front script (QC r1 BUG-005, BUG-013). No library, deferred, footer.
   1. Time trap: pages come from the WP Super Cache, so forms print an empty lk_ts field. Right after the page loads
      we ask GET /wp-json/lk/v1/form-token (never cached) for a fresh signed stamp; the server rejects a form sent
      less than 3 s after that stamp. Without JavaScript the field stays empty and the form is still accepted.
   2. [lk_map]: "Load interactive map" shows the button only when JS runs and builds the OpenStreetMap iframe on
      click (no request to a map provider before the click).
   3. Reservation time slots (select[data-lk-slot-tz]): when the chosen date is today in the restaurant's timezone,
      the slots that have already passed are disabled (same rule as lk_core_reservation_when_errors(): slot <= now).
      The clock is read here, not printed in the page, because the page may come from the cache. When no slot is
      left today nothing is disabled and the server message explains. The server always checks again. */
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

	document.querySelectorAll('select[data-lk-slot-tz]').forEach(function (sel) {
		var form = sel.form;
		// The date field keeps its name when form-controls.js turns it into a hidden input (same element).
		var date = form && form.elements.namedItem('date');
		var clock;
		if (!date || !window.Intl) {
			return;
		}
		try {
			clock = new Intl.DateTimeFormat('en-CA', {
				timeZone: sel.getAttribute('data-lk-slot-tz') || undefined,
				year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
			});
		} catch (e) {
			return; // unknown timezone: leave every slot enabled
		}
		function now() {
			var p = {};
			clock.formatToParts(new Date()).forEach(function (part) { p[part.type] = part.value; });
			return { day: p.year + '-' + p.month + '-' + p.day, time: ('24' === p.hour ? '00' : p.hour) + ':' + p.minute };
		}
		function update() {
			var n = now();
			var slots = Array.prototype.filter.call(sel.options, function (o) { return '' !== o.value; });
			var left = slots.some(function (o) { return o.value > n.time; });
			var today = date.value === n.day && left;
			slots.forEach(function (o) {
				var off = today && o.value <= n.time;
				if (o.disabled !== off) {
					o.disabled = off;
				}
			});
			var picked = sel.options[sel.selectedIndex];
			if (picked && picked.disabled) {
				sel.value = '';
			}
		}
		form.addEventListener('change', function (e) {
			if (e.target === date) {
				update();
			}
		});
		// Re-check right before the list opens (the time moves on while the page is open).
		var field = sel.closest('.field') || sel.parentNode;
		field.addEventListener('focusin', update);
		field.addEventListener('pointerdown', update);
		update();
	});
})();
