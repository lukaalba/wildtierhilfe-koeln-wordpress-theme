// Tabs: Direkt aufeinanderfolgende Tierart-Blöcke bzw. Gruppen mit Stil "Tab"
// werden zusammengefasst. Tab-Text: "Tab-Beschriftung" aus dem Editor, sonst die
// Überschrift des Blocks.
// Ohne JavaScript (und im Editor) stehen die Blöcke wie bisher untereinander.
document.addEventListener('DOMContentLoaded', function () {
	var arten = [
		{ selector: '.wp-block-media-text.is-style-tierart', label: 'Tierarten' },
		{ selector: '.wp-block-group.is-style-tab', label: 'Bereiche' },
	];
	var groupCount = 0;
	var groups = [];

	arten.forEach(function (art) {
		document.querySelectorAll(art.selector).forEach(function (block) {
			// Nur beim ersten Block einer Gruppe starten
			var previous = block.previousElementSibling;
			if (previous && previous.matches(art.selector)) {
				return;
			}

			var panels = [block];
			var next = block.nextElementSibling;
			while (next && next.matches(art.selector)) {
				panels.push(next);
				next = next.nextElementSibling;
			}

			if (panels.length < 2) {
				return;
			}

			groupCount++;
			buildTabs(panels, 'tabs-' + groupCount, art.label);
		});
	});

	// SVG-Icons haben oft viel leere Fläche um die Zeichnung, dann wirken sie
	// unterschiedlich groß. Das SVG wird daher auf die Zeichnung zugeschnitten
	// (viewBox = Umriss inkl. Strichstärke) und als data-URL verwendet.
	// PNGs und alles, was schiefgeht, bleiben unverändert.
	function cropIcon(url) {
		if (!/\.svg($|\?)/i.test(url) || !window.fetch || !window.DOMParser) {
			return Promise.resolve(url);
		}

		return fetch(url)
			.then(function (response) {
				return response.ok ? response.text() : Promise.reject();
			})
			.then(function (text) {
				var svg = new DOMParser().parseFromString(text, 'image/svg+xml').documentElement;
				if (!svg || svg.nodeName.toLowerCase() !== 'svg') {
					return url;
				}

				// Nur zum Messen ins Dokument – Skripte und Event-Attribute vorher entfernen
				svg.querySelectorAll('script, foreignObject').forEach(function (el) {
					el.remove();
				});
				[svg].concat(Array.from(svg.querySelectorAll('*'))).forEach(function (el) {
					Array.from(el.attributes).forEach(function (attr) {
						if (/^on/i.test(attr.name)) {
							el.removeAttribute(attr.name);
						}
					});
				});

				var holder = document.createElement('div');
				holder.style.cssText = 'position:absolute;width:0;height:0;overflow:hidden;visibility:hidden';
				holder.appendChild(document.importNode(svg, true));
				document.body.appendChild(holder);

				var measured = holder.firstChild;
				var box = measured.getBBox();
				var stroke = 0;
				measured.querySelectorAll('*').forEach(function (el) {
					stroke = Math.max(stroke, parseFloat(el.getAttribute('stroke-width')) || 0);
				});
				holder.remove();

				if (!box.width || !box.height) {
					return url;
				}

				var pad = stroke / 2;
				var viewBox = [box.x - pad, box.y - pad, box.width + 2 * pad, box.height + 2 * pad];
				svg.setAttribute('viewBox', viewBox.join(' '));
				svg.setAttribute('width', viewBox[2]);
				svg.setAttribute('height', viewBox[3]);

				return 'data:image/svg+xml,' + encodeURIComponent(new XMLSerializer().serializeToString(svg));
			})
			.catch(function () {
				return url;
			});
	}

	function buildTabs(panels, prefix, label) {
		var wrapper = document.createElement('div');
		wrapper.className = 'tabs';

		var list = document.createElement('div');
		list.className = 'tabs__list';
		list.setAttribute('role', 'tablist');
		list.setAttribute('aria-label', label);

		// Eigener Rahmen für den Hintergrund, damit der Fade-Out (Maske auf der Liste) ihn nicht ausblendet
		var bar = document.createElement('div');
		bar.className = 'tabs__bar';

		panels[0].parentNode.insertBefore(wrapper, panels[0]);
		bar.appendChild(list);
		wrapper.appendChild(bar);

		var tabs = panels.map(function (panel, index) {
			var heading = panel.querySelector('h2, h3, h4');
			var tab = document.createElement('button');

			tab.type = 'button';
			tab.className = 'tabs__tab';
			tab.id = prefix + '-tab-' + (index + 1);
			tab.setAttribute('role', 'tab');
			// Beschriftung aus dem Editor, sonst die Überschrift des Blocks
			var text = document.createElement('span');
			text.className = 'tabs__label';
			text.textContent = panel.dataset.tabLabel
				|| (heading ? heading.textContent.trim() : 'Tab ' + (index + 1));
			tab.appendChild(text);

			// Icon vor dem Namen, falls es für die Tierart eines gibt (functions.php).
			// Auf dem Smartphone steht dann nur das Icon da, der Name bleibt für
			// Screenreader erhalten und erscheint als Tooltip.
			if (panel.dataset.tabIcon) {
				tab.title = text.textContent;
				var icon = document.createElement('span');
				icon.className = 'tabs__icon';
				icon.setAttribute('aria-hidden', 'true');
				icon.style.setProperty('--tab-icon', 'url("' + panel.dataset.tabIcon + '")');
				cropIcon(panel.dataset.tabIcon).then(function (url) {
					icon.style.setProperty('--tab-icon', 'url("' + url + '")');
				});
				tab.prepend(icon);
			}

			panel.id = panel.id || prefix + '-panel-' + (index + 1);
			tab.setAttribute('aria-controls', panel.id);
			panel.setAttribute('role', 'tabpanel');
			panel.setAttribute('aria-labelledby', tab.id);

			list.appendChild(tab);
			wrapper.appendChild(panel);
			return tab;
		});

		function select(index) {
			tabs.forEach(function (tab, i) {
				var active = i === index;
				tab.setAttribute('aria-selected', String(active));
				tab.tabIndex = active ? 0 : -1;
				panels[i].hidden = !active;
			});
		}

		// Auf dem Smartphone scrollt die Tab-Leiste (nur seitlich) zum gewählten Tab
		function show(index) {
			select(index);
			list.scrollTo({ left: tabs[index].offsetLeft - (list.clientWidth - tabs[index].offsetWidth) / 2 });
		}

		groups.push({ panels: panels, show: show, wrapper: wrapper });

		list.addEventListener('click', function (event) {
			var tab = event.target.closest('.tabs__tab');
			if (tab) {
				show(tabs.indexOf(tab));
			}
		});

		// Pfeiltasten, Pos1 und Ende wechseln zwischen den Tabs
		list.addEventListener('keydown', function (event) {
			var current = tabs.indexOf(document.activeElement);
			var keys = {
				ArrowLeft: current - 1,
				ArrowRight: current + 1,
				Home: 0,
				End: tabs.length - 1,
			};

			if (current === -1 || !(event.key in keys)) {
				return;
			}

			event.preventDefault();
			var index = (keys[event.key] + tabs.length) % tabs.length;
			show(index);
			tabs[index].focus();
		});

		// Fade-Out an der Seite, in die noch gescrollt werden kann
		function updateFade() {
			var max = list.scrollWidth - list.clientWidth;
			list.classList.toggle('is-fade-start', list.scrollLeft > 1);
			list.classList.toggle('is-fade-end', list.scrollLeft < max - 1);
		}

		// Passen nicht alle Tabs hinein, die Tabs so verbreitern, dass der letzte
		// sichtbare Tab etwa zur Hälfte angeschnitten ist. Sonst kann die Leiste
		// genau zwischen zwei Tabs enden und man sieht nicht, dass sie scrollt.
		function layout() {
			list.style.gridAutoColumns = '';

			if (list.scrollWidth <= list.clientWidth) {
				return;
			}

			var style = getComputedStyle(list);
			var gap = parseFloat(style.columnGap) || 0;
			var available = list.clientWidth - parseFloat(style.paddingLeft);
			var minWidth = tabs[0].offsetWidth; // beim Überlaufen = Mindestbreite aus dem CSS
			var visible = available / (minWidth + gap);
			var target = Math.max(1.3, Math.floor(visible - 0.5) + 0.5);

			list.style.gridAutoColumns = (available / target - gap) + 'px';
		}

		list.addEventListener('scroll', updateFade, { passive: true });
		window.addEventListener('resize', function () {
			layout();
			updateFade();
		});

		// Beim Laden ohne Scrollen: erster Tab aktiv
		select(0);
		layout();
		updateFade();
	}

	// Anker eines Tabs (z. B. "#igel", Unterpunkte von "Tiere" im Menü):
	// passenden Tab öffnen und zur Tab-Leiste scrollen.
	function openFromHash(hash) {
		var id = decodeURIComponent((hash || '').slice(1));

		return id !== '' && groups.some(function (group) {
			var index = group.panels.findIndex(function (panel) {
				return panel.id === id;
			});

			if (index === -1) {
				return false;
			}

			group.show(index);
			group.wrapper.scrollIntoView({ block: 'start' });
			return true;
		});
	}

	document.addEventListener('click', function (event) {
		var link = event.target.closest('a[href*="#"]');

		if (link && link.host === location.host && link.pathname === location.pathname && openFromHash(link.hash)) {
			event.preventDefault();
			history.pushState(null, '', link.hash);
		}
	});

	// Zurück-Taste des Browsers
	window.addEventListener('hashchange', function () {
		openFromHash(location.hash);
	});

	// Von einer anderen Seite kommend, z. B. Impressum → Menü → "Igel"
	openFromHash(location.hash);
});
