// Logged in on a phone: the admin bar scrolls away with the page.
// The still visible part of its height determines how far down the header moves.
document.addEventListener('DOMContentLoaded', function () {
	var adminBar = document.getElementById('wpadminbar');

	if (!adminBar) {
		return;
	}

	function update() {
		var offset = Math.max(0, adminBar.getBoundingClientRect().bottom);
		document.documentElement.style.setProperty('--admin-bar-offset', offset + 'px');
	}

	window.addEventListener('scroll', update, { passive: true });
	window.addEventListener('resize', update);
	update();
});

// Pages with a hero: transparent header as long as the carousel/image behind it
// is visible; once it has scrolled out of view at the top, regular header.
document.addEventListener('DOMContentLoaded', function () {
	var header = document.getElementById('site-header');
	var hero = document.querySelector('.hero, .seitenbild');

	if (!header || !hero || !('IntersectionObserver' in window)) {
		if (header) {
			header.classList.remove('is-transparent');
		}
		return;
	}

	// Only the area below the header is observed.
	var headerBottom = Math.round(header.getBoundingClientRect().bottom);

	new IntersectionObserver(function (entries) {
		header.classList.toggle('is-transparent', entries[0].isIntersecting);
	}, {
		rootMargin: '-' + headerBottom + 'px 0px 0px 0px',
	}).observe(hero);
});

document.addEventListener('DOMContentLoaded', function () {
	var toggle = document.getElementById('nav-toggle');
	var nav = document.getElementById('primary-nav');

	if (!toggle || !nav) {
		return;
	}

	function setOpen(open) {
		nav.classList.toggle('is-open', open);
		toggle.setAttribute('aria-expanded', String(open));
		toggle.setAttribute('aria-label', open ? 'Menü schließen' : 'Menü öffnen');
	}

	// Show all menu items when they fit next to the logo – otherwise put all of
	// them into the hamburger menu. Measured with the expanded menu.
	var header = document.getElementById('site-header');
	var inner = header && header.querySelector('.site-header__inner');

	function updateLayout() {
		header.classList.add('is-expanded');
		var fits = inner.scrollWidth <= inner.clientWidth;
		header.classList.toggle('is-expanded', fits);

		if (fits && nav.classList.contains('is-open')) {
			setOpen(false);
		}
	}

	if (inner) {
		updateLayout();
		window.addEventListener('resize', updateLayout);
		// Text widths change once the web font has loaded
		if (document.fonts) {
			document.fonts.ready.then(updateLayout);
		}
	}

	toggle.addEventListener('click', function () {
		setOpen(toggle.getAttribute('aria-expanded') !== 'true');
	});

	// Placeholder links ("#") of menu items with a submenu shouldn't jump to the top.
	nav.querySelectorAll('a[href="#"]').forEach(function (link) {
		link.addEventListener('click', function (event) {
			event.preventDefault();
		});
	});

	// Close the menu as soon as a real link has been clicked.
	nav.addEventListener('click', function (event) {
		var link = event.target.closest('a');
		if (link && link.getAttribute('href') !== '#') {
			setOpen(false);
		}
	});

	// Close with Escape.
	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape') {
			setOpen(false);
			toggle.focus();
		}
	});
});
