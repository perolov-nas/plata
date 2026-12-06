/**
 * Kakor – samtyckeshantering
 */
(() => {
	const data = window.kakorData || {};
	const root = document.getElementById('kakor-root');

	if (!root) {
		return;
	}

	const banner = root.querySelector('.kakor__banner');
	const reopen = root.querySelector('.kakor__reopen');

	root.hidden = false;

	const setCookie = (categories) => {
		const payload = {
			version: data.version,
			timestamp: Math.floor(Date.now() / 1000),
			categories,
		};

		const maxAge = Math.max(1, Number(data.consentDays) || 180) * 24 * 60 * 60;
		const secure = window.location.protocol === 'https:' ? '; Secure' : '';

		document.cookie =
			`${data.cookieName}=${encodeURIComponent(JSON.stringify(payload))}` +
			`; Path=/; Max-Age=${maxAge}; SameSite=Lax${secure}`;
	};

	const enableBlockedScripts = (categories) => {
		document
			.querySelectorAll('script[type="text/plain"][data-kakor-category]')
			.forEach((blocked) => {
				const category = blocked.getAttribute('data-kakor-category');

				if (!categories[category]) {
					return;
				}

				const script = document.createElement('script');

				Array.from(blocked.attributes).forEach((attr) => {
					if (attr.name === 'type' || attr.name === 'data-kakor-category') {
						return;
					}
					script.setAttribute(attr.name, attr.value);
				});

				script.type = 'text/javascript';

				if (blocked.textContent) {
					script.textContent = blocked.textContent;
				}

				blocked.parentNode.replaceChild(script, blocked);
			});
	};

	const openBanner = () => {
		if (banner) {
			banner.hidden = false;
		}
		// Den runda knappen sitter i samma hörn som listen.
		if (reopen) {
			reopen.hidden = true;
		}
		banner?.querySelector('button')?.focus();
	};

	const persist = (categories) => {
		setCookie(categories);
		enableBlockedScripts(categories);

		if (banner) {
			banner.hidden = true;
		}

		if (reopen) {
			// Knappen man klickade på försvinner nu, så fokus flyttas till
			// den enda kvarvarande ingången.
			reopen.hidden = false;
			reopen.focus();
		}

		root.classList.add('kakor--has-choice');
		data.hasChoice = true;

		document.dispatchEvent(
			new CustomEvent('kakor:consent', { detail: { categories } })
		);
	};

	const choose = (allowOptional) => {
		const categories = { necessary: true };

		(data.optional || []).forEach((key) => {
			categories[key] = allowOptional;
		});

		persist(categories);
	};

	document.addEventListener('click', (event) => {
		const target = event.target.closest(
			'[data-kakor-accept], [data-kakor-reject], [data-kakor-open]'
		);

		if (!target) {
			return;
		}

		if (target.hasAttribute('data-kakor-accept')) {
			choose(true);
		} else if (target.hasAttribute('data-kakor-reject')) {
			choose(false);
		} else {
			openBanner();
		}
	});

	// Om samtycke redan finns: aktivera tillåtna script som PHP blockerat
	// (t.ex. efter soft reload där cookien lästes fel eller saknades i PHP).
	if (data.hasChoice && data.consent?.categories) {
		enableBlockedScripts(data.consent.categories);
	}
})();
