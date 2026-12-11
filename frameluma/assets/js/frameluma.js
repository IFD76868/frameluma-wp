/* FrameLuma · סליידר סדרות. בלי JS הסליידר עדיין נגלל ידנית. */
(function () {
	document.querySelectorAll('.fl-slider').forEach(function (slider) {
		var track = slider.querySelector('.fl-slides');
		if (!track) return;
		var slides = Array.prototype.slice.call(track.querySelectorAll('.fl-slide'));
		var counter = slider.querySelector('.fl-counter');
		var tabs = Array.prototype.slice.call(slider.querySelectorAll('.fl-tabs button'));
		var prev = slider.querySelector('[data-fl-prev]');
		var next = slider.querySelector('[data-fl-next]');
		var current = 0;
		var pad = function (n) { return (n < 10 ? '0' : '') + n; };

		function render(i) {
			current = i;
			if (counter) counter.textContent = pad(i + 1) + ' / ' + pad(slides.length);
			tabs.forEach(function (t, k) { t.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
		}
		function go(i) {
			var n = (i + slides.length) % slides.length;
			slides[n].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'start' });
			render(n);
		}
		if (prev) prev.addEventListener('click', function () { go(current - 1); });
		if (next) next.addEventListener('click', function () { go(current + 1); });
		tabs.forEach(function (t, k) { t.addEventListener('click', function () { go(k); }); });

		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (entries) {
				entries.forEach(function (e) {
					if (e.isIntersecting && e.intersectionRatio > 0.6) render(slides.indexOf(e.target));
				});
			}, { root: track, threshold: [0.6] });
			slides.forEach(function (s) { io.observe(s); });
		}
		render(0);
	});
})();

/* סימון העמוד הנוכחי בניווט המדיניות */
(function () {
	var here = location.pathname.replace(/\/+$/, '/');
	document.querySelectorAll('.fl-legal-nav a').forEach(function (a) {
		var path = new URL(a.href, location.href).pathname.replace(/\/+$/, '/');
		if (path === here) a.setAttribute('aria-current', 'page');
	});
})();
