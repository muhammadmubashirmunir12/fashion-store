/**
 * Mobile navigation and announcement dismissal.
 * Search uses a native disclosure and does not need this file.
 */
(function () {
	'use strict';

	if (window.gjStorefrontNavigation) {
		return;
	}
	window.gjStorefrontNavigation = true;

	var toggle = document.querySelector('[data-gj-nav-toggle]');
	var closeButton = document.querySelector('[data-gj-nav-close]');
	var nav = document.getElementById('gj-navigation');
	var desktop = window.matchMedia('(min-width: 64rem)');

	function focusable() {
		if (!nav) {
			return [];
		}
		return nav.querySelectorAll('a[href], button:not([disabled])');
	}

	function setOpen(open) {
		if (!toggle || !nav) {
			return;
		}

		if (desktop.matches) {
			toggle.setAttribute('aria-expanded', 'false');
			nav.removeAttribute('data-open');
			document.body.classList.remove('gj-nav-open');
			return;
		}

		toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		if (open) {
			nav.setAttribute('data-open', 'true');
			document.body.classList.add('gj-nav-open');
			if (closeButton) {
				closeButton.focus();
			}
		} else {
			nav.removeAttribute('data-open');
			document.body.classList.remove('gj-nav-open');
		}
	}

	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			var open = toggle.getAttribute('aria-expanded') === 'true';
			setOpen(!open);
		});

		if (closeButton) {
			closeButton.addEventListener('click', function () {
				setOpen(false);
				toggle.focus();
			});
		}

		document.addEventListener('keydown', function (event) {
			if (event.key !== 'Escape' || toggle.getAttribute('aria-expanded') !== 'true') {
				return;
			}
			setOpen(false);
			toggle.focus();
		});

		nav.addEventListener('keydown', function (event) {
			if (event.key !== 'Tab' || toggle.getAttribute('aria-expanded') !== 'true') {
				return;
			}

			var items = focusable();
			if (!items.length) {
				return;
			}

			var first = items[0];
			var last = items[items.length - 1];
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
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
