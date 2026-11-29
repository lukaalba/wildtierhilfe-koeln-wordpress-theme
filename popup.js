// Popups: groups with style "Popup" and an HTML anchor (e.g. "spenden") become
// a dialog (<dialog>) that opens when a link to "#spenden" is clicked.
// Close: ✕, Esc or click outside the dialog.
// Groups with style "Bankangabe" inside get a "Kopieren" (copy) button, and of
// the collapsible sections ("Details" block) only one is open at a time.
// Without JavaScript (and in the editor) the content just appears on the page.
// Runs immediately (script at the end of the page), so the popup doesn't flash
// in the content and is already taken out before tabs.js builds the tabs.
(function () {
	var popups = {};

	document.querySelectorAll('.wp-block-group.is-style-popup[id]').forEach(function (block) {
		var dialog = document.createElement('dialog');
		var heading = block.querySelector('h2, h3, h4');
		var close = document.createElement('button');

		dialog.className = 'popup';
		dialog.id = block.id;
		block.removeAttribute('id');

		if (heading) {
			heading.id = heading.id || dialog.id + '-titel';
			dialog.setAttribute('aria-labelledby', heading.id);
		}

		close.type = 'button';
		close.className = 'popup__close';
		close.setAttribute('aria-label', 'Schließen');
		close.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
		close.addEventListener('click', function () {
			dialog.close();
		});

		dialog.appendChild(close);
		dialog.appendChild(block);
		document.body.appendChild(dialog);

		// Clicking the dimmed backdrop closes the dialog
		dialog.addEventListener('click', function (event) {
			if (event.target === dialog) {
				dialog.close();
			}
		});

		// Collapsible sections ("Details" block): only one open at a time.
		// "toggle" doesn't bubble, hence the capture phase.
		dialog.addEventListener('toggle', function (event) {
			var details = event.target;
			if (details.tagName !== 'DETAILS' || !details.open) {
				return;
			}
			dialog.querySelectorAll('details[open]').forEach(function (other) {
				if (other !== details) {
					other.open = false;
				}
			});
		}, true);

		block.querySelectorAll('.wp-block-group.is-style-bankangabe').forEach(addCopyButton);

		popups[dialog.id] = dialog;
	});

	function addCopyButton(row) {
		var value = row.querySelector('p:last-of-type');

		if (!value || !navigator.clipboard) {
			return;
		}

		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'bankangabe__copy';
		button.textContent = 'Kopieren';

		button.addEventListener('click', function () {
			var text = value.textContent.trim().replace(/\s+/g, ' ');
			// Copy the IBAN without spaces, every banking app accepts that
			if (/^[A-Z]{2}\d{2}[A-Z0-9 ]+$/.test(text)) {
				text = text.replace(/ /g, '');
			}

			navigator.clipboard.writeText(text).then(function () {
				button.textContent = 'Kopiert ✓';
				button.classList.add('is-copied');
				setTimeout(function () {
					button.textContent = 'Kopieren';
					button.classList.remove('is-copied');
				}, 2000);
			});
		});

		// next to the paragraphs, i.e. into the inner container if there is one
		value.parentNode.appendChild(button);
	}

	function open(hash) {
		var dialog = popups[decodeURIComponent((hash || '').slice(1))];

		if (!dialog) {
			return false;
		}
		if (!dialog.open) {
			dialog.showModal();
		}
		return true;
	}

	// Links to "#spenden" open the popup instead of jumping. Capture phase, so
	// other click handlers (tabs.js, menu) don't handle the link first.
	document.addEventListener('click', function (event) {
		var link = event.target.closest('a[href*="#"]');

		if (link && link.host === location.host && link.pathname === location.pathname && open(link.hash)) {
			event.preventDefault();
		}
	}, true);

	// Coming from another page, e.g. a link to "/#spenden": open the popup and
	// remove the anchor, so it doesn't open again on reload.
	if (open(location.hash)) {
		history.replaceState(null, '', location.pathname + location.search);
	}
})();
