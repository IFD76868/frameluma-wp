/* FrameLuma Studio · התנהגות משותפת לעמודי הסטודיו. */
(function () {
	// הודעה אחרי פעולה או שגיאה: מקבלת פוקוס כדי שקוראי מסך ישמעו אותה.
	var n = document.querySelector('[data-fls-focus], .fls-content > .fls-notice, .fls-gate > .fls-notice');
	if (n) { n.setAttribute('tabindex', '-1'); n.focus({ preventScroll: false }); }

	// גיליון אישור לפעולות שמנצלות יחידה או מבטלות גישה.
	var sheet = null;
	function confirmSheet(text) {
		return new Promise(function (resolve) {
			if (!window.HTMLDialogElement) { resolve(window.confirm(text)); return; }
			if (!sheet) {
				sheet = document.createElement('dialog');
				sheet.className = 'fls-sheet';
				sheet.innerHTML = '<p class="fls-sheet__text"></p><div class="fls-actions"><button type="button" class="fls-btn" data-ok>אישור</button><button type="button" class="fls-btn fls-btn--ghost" data-cancel>חזרה</button></div>';
				document.body.appendChild(sheet);
			}
			var opener = document.activeElement;
			sheet.querySelector('.fls-sheet__text').textContent = text;
			var ok = sheet.querySelector('[data-ok]'), cancel = sheet.querySelector('[data-cancel]');
			function done(v) { ok.onclick = cancel.onclick = null; sheet.close(); if (opener) opener.focus(); resolve(v); }
			ok.onclick = function () { done(true); };
			cancel.onclick = function () { done(false); };
			sheet.oncancel = function (e) { e.preventDefault(); done(false); };
			sheet.showModal();
			cancel.focus();
		});
	}

	document.querySelectorAll('form').forEach(function (form) {
		form.addEventListener('submit', function (e) {
			if (form.dataset.flsSubmitting === '1') { e.preventDefault(); return; }
			var q = form.getAttribute('data-fls-confirm');
			if (q && form.dataset.flsConfirmed !== '1') {
				e.preventDefault();
				var submitter = e.submitter;
				confirmSheet(q).then(function (yes) {
					if (!yes) return;
					form.dataset.flsConfirmed = '1';
					if (form.requestSubmit) form.requestSubmit(submitter || undefined); else form.submit();
				});
				return;
			}
			// כפתור נעול בזמן שליחה: אין שליחה כפולה.
			if (form.hasAttribute('data-fls-once')) {
				form.dataset.flsSubmitting = '1';
				form.querySelectorAll('button[type=submit]').forEach(function (b) {
					// שומרים את ערך הכפתור שנלחץ לפני הנעילה.
					if (e.submitter === b && b.name) {
						var h = document.createElement('input'); h.type = 'hidden'; h.name = b.name; h.value = b.value; form.appendChild(h);
					}
					b.disabled = true; b.setAttribute('aria-busy', 'true');
				});
			}
		});
	});

	// בקשת תיקון מסרגל או קישור: פותחת את השלב ומעבירה פוקוס לבחירה הראשונה.
	if (location.hash === '#fix') {
		var fix = document.getElementById('fix');
		if (fix) { fix.open = true; var r = fix.querySelector('input[type=radio]'); if (r) r.focus(); }
	}

	// סרגל דביק במובייל: נעלם כשאזור ההחלטה נכנס למסך, כדי שלא יהיה כפתור כפול.
	document.querySelectorAll('[data-fls-sticky-for]').forEach(function (bar) {
		var target = document.getElementById(bar.getAttribute('data-fls-sticky-for'));
		if (!target || !('IntersectionObserver' in window)) return;
		var h = bar.offsetHeight || 72;
		new IntersectionObserver(function (entries) {
			bar.classList.toggle('is-hidden', entries[0].isIntersecting);
		}, { rootMargin: '0px 0px -' + h + 'px 0px' }).observe(target);
	});

	// תצוגה מקדימה של מקור לפני העלאה.
	document.querySelectorAll('input[type=file][data-fls-preview]').forEach(function (input) {
		input.addEventListener('change', function () {
			var img = document.getElementById(input.getAttribute('data-fls-preview'));
			if (!img || !input.files[0]) return;
			img.src = URL.createObjectURL(input.files[0]);
			img.hidden = false;
		});
	});

	// סכום החזר משוער לפי כמות.
	document.querySelectorAll('input[data-fls-price]').forEach(function (input) {
		var hint = document.createElement('span');
		hint.className = 'fls-hint'; hint.setAttribute('aria-live', 'polite');
		input.parentNode.appendChild(hint);
		function upd() {
			var v = Math.max(0, parseInt(input.value || '0', 10)) * parseInt(input.getAttribute('data-fls-price'), 10) / 100;
			hint.textContent = 'סכום משוער: ' + v.toLocaleString('he-IL') + ' ₪ לפני מע״מ';
		}
		input.addEventListener('input', upd); upd();
	});
})();
