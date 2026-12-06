/* Lan's Kitchen motion (T20), no library: scroll reveal, back to top, light parallax.
   prefers-reduced-motion: no lk-js class, no reveal, no parallax, instant scroll. */
(function () {
	var d = document, w = window, html = d.documentElement;
	var calm = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;

	// Back to top: shown after 600 px, returns to the top and moves focus to #main.
	var top = d.querySelector('[data-top]');
	if (top) {
		var onScroll = function () {
			top.classList.toggle('show', w.scrollY > 600);
		};
		w.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
		top.addEventListener('click', function () {
			w.scrollTo({ top: 0, behavior: calm ? 'auto' : 'smooth' });
			var main = d.getElementById('main');
			if (main) {
				main.setAttribute('tabindex', '-1');
				main.focus({ preventScroll: true });
			}
		});
	}

	if (calm) {
		return;
	}
	html.classList.add('lk-js');

	// Reveal: only items below the fold are hidden first (no flash, nothing hidden without JS).
	var items = [].slice.call(d.querySelectorAll('.lk-reveal'));
	if ('IntersectionObserver' in w && items.length) {
		var io = new IntersectionObserver(function (entries) {
			var n = 0;
			entries.forEach(function (e) {
				if (e.isIntersecting) {
					e.target.style.setProperty('--d', (n++ % 3) * 60 + 'ms');
					e.target.classList.add('is-in');
					io.unobserve(e.target);
				}
			});
		}, { rootMargin: '0px 0px -8% 0px' });
		items.forEach(function (el) {
			if (el.getBoundingClientRect().top > w.innerHeight) {
				el.classList.add('lk-pending');
				io.observe(el);
			}
		});
	}

	// Parallax: background layer (130 % tall) moves at most 10 % of the band height.
	var layers = [].slice.call(d.querySelectorAll('.lk-parallax'));
	if (!layers.length) {
		return;
	}
	var busy = false;
	var update = function () {
		busy = false;
		var vh = w.innerHeight;
		layers.forEach(function (el) {
			var r = el.parentNode.getBoundingClientRect();
			if (r.bottom < 0 || r.top > vh) {
				return;
			}
			var k = Math.max(-1, Math.min(1, (r.top + r.height / 2 - vh / 2) / vh));
			el.style.transform = 'translate3d(0,' + (-k * r.height * 0.1).toFixed(1) + 'px,0)';
		});
	};
	w.addEventListener('scroll', function () {
		if (!busy) {
			busy = true;
			w.requestAnimationFrame(update);
		}
	}, { passive: true });
	update();
})();
