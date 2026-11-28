/**
 * Mobile navigation and announcement dismissal.
 */
(function () {
	'use strict';

	var toggle = document.querySelector('[data-gj-nav-toggle]');
	var nav = document.getElementById('gj-navigation');
	var desktop = window.matchMedia('(min-width: 64rem)');

	function setOpen(open) {
		if (!toggle || !nav) {
			return;
		}

		if (desktop.matches) {
			toggle.setAttribute('aria-expanded', 'false');
			nav.removeAttribute('data-open');
			return;
		}

		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		if (open) {
			nav.setAttribute('data-open', 'true');
			var first = nav.querySelector('a, button');
			if (first) {
				first.focus();
			}
		} else {
			nav.removeAttribute('data-open');
		}
	}

	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			var open = toggle.getAttribute('aria-expanded') === 'true';
			setOpen(!open);
		});

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
				setOpen(false);
				toggle.focus();
			}
		});

		nav.addEventListener('click', function (event) {
			if (event.target.closest('a')) {
				setOpen(false);
			}
		});

		if (typeof desktop.addEventListener === 'function') {
			desktop.addEventListener('change', function () {
				setOpen(false);
			});
		}
	}

	var bar = document.getElementById('gj-announcement');
	var dismiss = document.querySelector('[data-gj-announce-dismiss]');
	if (!bar || !dismiss) {
		return;
	}

	var storageKey = 'gj-announce:' + (bar.getAttribute('data-key') || '');

	try {
		if (window.sessionStorage.getItem(storageKey) === '1') {
			bar.hidden = true;
		}
	} catch (error) {
		/* Storage can be blocked. The bar stays visible. */
	}

	dismiss.addEventListener('click', function () {
		bar.hidden = true;
		try {
			window.sessionStorage.setItem(storageKey, '1');
		} catch (error) {
			/* Dismissal still hides the bar for this view. */
		}
		if (toggle && !desktop.matches) {
			toggle.focus();
		}
	});
})();
