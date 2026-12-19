/* FrameLuma · טפסים ציבוריים: שליחה אחת, שגיאה ליד השדה, אישור רק אחרי שמירה בשרת. */
(function () {
	if (!window.flsForms) return;
	document.querySelectorAll('.fl-lead-form').forEach(function (form) {
		var btn = form.querySelector('button[type=submit]');
		var formErr = form.querySelector('.fl-form-error');
		var busy = false;

		// בדיקת התאמה: התווית וסוג השדה מתחלפים לפי הבחירה.
		form.querySelectorAll('input[name=contact_pref]').forEach(function (r) {
			r.addEventListener('change', function () {
				var input = form.querySelector('#fl-contact'), label = form.querySelector('label[for=fl-contact]');
				if (!input || !label) return;
				var mail = r.value === 'email';
				input.type = mail ? 'email' : 'tel';
				input.autocomplete = mail ? 'email' : 'tel';
				label.firstChild.nodeValue = (mail ? 'אימייל' : 'טלפון') + ' ';
			});
		});

		function showErrors(errors) {
			form.querySelectorAll('.fl-error').forEach(function (s) { s.hidden = true; s.textContent = ''; s.parentNode.classList.remove('has-error'); });
			form.querySelectorAll('[aria-invalid]').forEach(function (i) { i.removeAttribute('aria-invalid'); });
			formErr.hidden = true;
			var first = null;
			Object.keys(errors || {}).forEach(function (k) {
				if (k === '_form') { formErr.textContent = errors[k]; formErr.hidden = false; first = first || formErr; return; }
				var s = form.querySelector('#fl-' + k + '-err');
				if (!s) return;
				s.textContent = errors[k]; s.hidden = false; s.parentNode.classList.add('has-error');
				var input = form.querySelector('[name=' + k + ']');
				if (input) { input.setAttribute('aria-invalid', 'true'); first = first || input; }
			});
			if (first) first.focus();
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			if (busy) return; // לחיצה כפולה לא שולחת שוב
			busy = true;
			btn.disabled = true;
			btn.setAttribute('aria-busy', 'true');
			var data = {};
			new FormData(form).forEach(function (v, k) { data[k] = v; });
			fetch(window.flsForms.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data), credentials: 'same-origin' })
				.then(function (r) { return r.json().then(function (j) { return { status: r.status, body: j }; }); })
				.then(function (res) {
					if (res.body && res.body.ok) {
						var ok = document.createElement('div');
						ok.className = 'fl-lead-ok'; ok.setAttribute('role', 'status'); ok.tabIndex = -1;
						ok.textContent = form.dataset.kind === 'fit' ? 'קיבלנו. נחזור אליכם עם הצעה לשני דגמים שלכם, בדרך שבחרתם.' : 'ההודעה נשמרה. נחזור אליכם במייל.';
						form.replaceWith(ok); ok.focus();
						// אחרי שמירה בלבד, בלי פרטים אישיים.
						window.dataLayer = window.dataLayer || [];
						if (form.dataset.kind === 'fit') window.dataLayer.push({ event: 'generate_lead', form_id: 'fit', page_type: document.body.getAttribute('data-fl-page') || '' });
						return;
					}
					showErrors((res.body && res.body.errors) || { _form: 'משהו השתבש. נסו שוב.' });
				})
				.catch(function () {
					// השדות נשמרים, ואותו מפתח שליחה מונע כפילות בניסיון החוזר.
					showErrors({ _form: 'לא הצלחנו לשלוח. בדקו את החיבור ונסו שוב.' });
				})
				.finally(function () { busy = false; btn.disabled = false; btn.removeAttribute('aria-busy'); });
		});
	});
	var ok = document.querySelector('.fl-lead-ok');
	if (ok) ok.focus();
})();
