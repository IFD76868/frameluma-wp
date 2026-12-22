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
		// שקופית אחת: אין מה לדפדף. מסתירים לשוניות וחצים.
		if (slides.length < 2) { slider.classList.add('fl-single'); return; }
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

/* ------------------------------------------------------------------
 * FrameLuma · השוואת מקור ותוצאה
 * מבנה: .fl-compare עם שתי תמונות (data-fl-src, data-fl-res).
 * - ידית: input[type=range] (גרירה, אצבע, חצים במקלדת). מקור מימין.
 * - כפתורי מקור / השוואה / תוצאה שומרים גודל ומיקום.
 * - הגדלה: אותו קנה מידה ואותה נקודה בשני הצדדים, גרירה להזזה.
 * - חסר מקור: תוצאה בלבד עם תווית.
 * ------------------------------------------------------------------ */
window.FLCompare = (function () {
	function setPos(root, v) {
		v = Math.max(0, Math.min(100, Number(v)));
		root.style.setProperty('--fl-pos', v + '%');
		var range = root.querySelector('.fl-compare__range');
		if (range && Number(range.value) !== v) range.value = v;
		root.querySelectorAll('[data-fl-show]').forEach(function (b) {
			var want = b.getAttribute('data-fl-show');
			var on = (want === 'src' && v === 100) || (want === 'res' && v === 0) || (want === 'both' && v > 0 && v < 100);
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
		});
	}

	function setZoom(root, on, x, y) {
		var stage = root.querySelector('.fl-compare__zoom');
		var btn = root.querySelector('[data-fl-zoom]');
		root.classList.toggle('is-zoomed', !!on);
		if (btn) {
			btn.setAttribute('aria-pressed', on ? 'true' : 'false');
			btn.textContent = on ? 'הקטנה' : 'הגדלה';
		}
		if (!stage) return;
		if (on) {
			stage.style.transformOrigin = (x == null ? 50 : x) + '% ' + (y == null ? 50 : y) + '%';
			stage.style.transform = 'scale(' + (root.getAttribute('data-fl-zoom-scale') || 2.5) + ')';
		} else {
			stage.style.transform = '';
		}
	}

	function init(root) {
		if (root.__flCompare) return root.__flCompare;
		var range = root.querySelector('.fl-compare__range');
		var viewport = root.querySelector('.fl-compare__viewport');
		var srcImg = root.querySelector('[data-fl-src]');
		var hasSrc = !!(srcImg && srcImg.getAttribute('src'));
		root.classList.toggle('is-result-only', !hasSrc);

		setPos(root, range ? range.value : 50);
		if (range) {
			range.addEventListener('input', function () { setPos(root, range.value); });
			range.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && root.classList.contains('is-zoomed')) { e.stopPropagation(); setZoom(root, false); }
			});
		}
		root.querySelectorAll('[data-fl-show]').forEach(function (b) {
			b.addEventListener('click', function () {
				var w = b.getAttribute('data-fl-show');
				setPos(root, w === 'src' ? 100 : w === 'res' ? 0 : 50);
			});
		});
		var zbtn = root.querySelector('[data-fl-zoom]');
		if (zbtn) zbtn.addEventListener('click', function () { setZoom(root, !root.classList.contains('is-zoomed')); });

		// בהגדלה: לחיצה כפולה מרכזת, גרירה מזיזה את נקודת ההגדלה בשני הצדדים יחד.
		if (viewport) {
			viewport.addEventListener('dblclick', function (e) {
				var r = viewport.getBoundingClientRect();
				var x = ((e.clientX - r.left) / r.width) * 100, y = ((e.clientY - r.top) / r.height) * 100;
				setZoom(root, !root.classList.contains('is-zoomed'), x, y);
			});
			var drag = null;
			viewport.addEventListener('pointerdown', function (e) {
				if (!root.classList.contains('is-zoomed')) return;
				drag = { id: e.pointerId };
				viewport.setPointerCapture(e.pointerId);
			});
			viewport.addEventListener('pointermove', function (e) {
				if (!drag || drag.id !== e.pointerId) return;
				var r = viewport.getBoundingClientRect();
				var x = Math.max(0, Math.min(100, ((e.clientX - r.left) / r.width) * 100));
				var y = Math.max(0, Math.min(100, ((e.clientY - r.top) / r.height) * 100));
				root.querySelector('.fl-compare__zoom').style.transformOrigin = x + '% ' + y + '%';
			});
			['pointerup', 'pointercancel'].forEach(function (t) { viewport.addEventListener(t, function () { drag = null; }); });
		}

		var api = {
			root: root,
			reset: function () { setZoom(root, false); setPos(root, 50); },
			/* מחליף זוג שלם: טוען את שתי התמונות לפני ההחלפה, כדי שלא יוצג זוג חלקי. */
			load: function (pair) {
				var src = root.querySelector('[data-fl-src]'), res = root.querySelector('[data-fl-res]');
				root.classList.add('is-loading');
				root.setAttribute('aria-busy', 'true');
				var token = {};
				api._token = token;
				var urls = [pair.res, pair.src].filter(Boolean);
				var done = 0, failed = false;
				function finish() {
					if (api._token !== token) return; // נבחר זוג אחר בינתיים
					root.classList.remove('is-loading');
					root.removeAttribute('aria-busy');
					if (failed) { root.classList.add('is-error'); return; }
					root.classList.remove('is-error');
					res.src = pair.res; res.alt = (pair.name || '') + ' · תוצאה';
					if (pair.src) { src.src = pair.src; src.alt = (pair.name || '') + ' · מקור'; } else { src.removeAttribute('src'); src.alt = ''; }
					root.classList.toggle('is-result-only', !pair.src);
					root.setAttribute('data-fl-model', pair.id || '');
					root.setAttribute('data-fl-version', pair.version || '');
					var cap = root.querySelector('.fl-compare__caption');
					if (cap) cap.textContent = pair.name || '';
					api.reset();
				}
				urls.forEach(function (u) {
					var im = new Image();
					im.onload = function () { if (++done === urls.length) finish(); };
					im.onerror = function () { failed = true; if (++done === urls.length) finish(); };
					im.src = u;
				});
			}
		};
		root.__flCompare = api;
		return api;
	}

	document.querySelectorAll('.fl-compare').forEach(init);
	return { init: init };
})();

/* ------------------------------------------------------------------
 * גלריית דגמים עם השוואה בחלון (פרויקט, איך זה עובד, מאמר).
 * .fl-gallery > button.fl-gallery__item[data-id][data-res][data-src][data-name][data-version]
 * .fl-gallery > dialog.fl-lightbox > .fl-compare
 * דפדוף מחליף זוג שלם. סגירה (Esc, כפתור, רקע) מחזירה את המיקוד לדגם שנבחר.
 * ------------------------------------------------------------------ */
(function () {
	document.querySelectorAll('.fl-gallery').forEach(function (gal) {
		var items = Array.prototype.slice.call(gal.querySelectorAll('.fl-gallery__item'));
		var dlg = gal.querySelector('.fl-lightbox');
		if (!items.length || !dlg) return;
		var cmp = window.FLCompare.init(dlg.querySelector('.fl-compare'));
		var counter = dlg.querySelector('.fl-lightbox__count');
		var current = 0, opener = null;
		var pad = function (n) { return (n < 10 ? '0' : '') + n; };

		function pairOf(el) {
			return { id: el.dataset.id, res: el.dataset.res, src: el.dataset.src || '', name: el.dataset.name, version: el.dataset.version };
		}
		function show(i) {
			current = (i + items.length) % items.length;
			cmp.load(pairOf(items[current]));
			if (counter) counter.textContent = pad(current + 1) + ' / ' + pad(items.length);
			items.forEach(function (el, k) { el.setAttribute('aria-current', k === current ? 'true' : 'false'); });
			if (history.replaceState) history.replaceState(null, '', '#' + items[current].dataset.id);
		}
		function open(i, from) {
			opener = from || items[i];
			show(i);
			if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', '');
			var r = dlg.querySelector('.fl-compare__range');
			if (r) r.focus();
		}
		function close() {
			if (dlg.close) dlg.close(); else dlg.removeAttribute('open');
		}
		dlg.addEventListener('close', function () {
			if (history.replaceState) history.replaceState(null, '', location.pathname + location.search);
			(items[current] || opener).focus();
		});
		items.forEach(function (el, i) { el.addEventListener('click', function () { open(i, el); }); });
		var p = dlg.querySelector('[data-fl-lb-prev]'), n = dlg.querySelector('[data-fl-lb-next]'), c = dlg.querySelector('[data-fl-lb-close]');
		if (p) p.addEventListener('click', function () { show(current - 1); });
		if (n) n.addEventListener('click', function () { show(current + 1); });
		if (c) c.addEventListener('click', close);
		dlg.addEventListener('click', function (e) { if (e.target === dlg) close(); });
		dlg.addEventListener('keydown', function (e) {
			// חצים מזיזים את הידית כשהיא בפוקוס; PageUp/PageDown מדפדפים בין דגמים.
			if (e.key === 'PageDown') { e.preventDefault(); show(current + 1); }
			if (e.key === 'PageUp') { e.preventDefault(); show(current - 1); }
		});
		// קישור ישיר לדגם: /work/sakura/#tojiro-165
		var hash = location.hash.slice(1);
		if (hash) items.forEach(function (el, i) { if (el.dataset.id === hash) open(i, el); });
	});
})();

/* ------------------------------------------------------------------
 * dataLayer: לחיצות CTA לפי data-fl-cta. בלי פרטים אישיים.
 * ------------------------------------------------------------------ */
(function () {
	window.dataLayer = window.dataLayer || [];
	document.addEventListener('click', function (e) {
		var el = e.target.closest && e.target.closest('[data-fl-cta]');
		if (!el) return;
		window.dataLayer.push({ event: el.getAttribute('data-fl-event') || 'cta_click', cta_id: el.getAttribute('data-fl-cta'), page_type: document.body.getAttribute('data-fl-page') || '' });
	});
})();
