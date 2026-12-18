(function () {
	'use strict';

	let themePromise = null;

	// Holt einmal pro Seite die Design-Einstellungen und liefert das heute aktive Thema (oder null).
	function loadTheme() {
		if (themePromise) return themePromise;
		if (!window.OC || !OC.generateUrl || !window.RewardHubDomain) {
			return Promise.resolve(null);
		}
		themePromise = fetch(OC.generateUrl('/apps/rewardhub/design/seasonal'), {
			credentials: 'same-origin',
			headers: { requesttoken: OC.requestToken }
		})
			.then(response => response.ok ? response.json() : null)
			.then(settings => {
				if (!settings || settings.enabled !== true) return null;
				return window.RewardHubDomain.getEnabledThemeForDate(new Date(), settings.themes || {});
			})
			.catch(() => null);
		return themePromise;
	}

	function apply(root) {
		if (!root) return Promise.resolve(null);
		return loadTheme().then(theme => {
			if (theme) root.setAttribute('data-seasonal-theme', theme);
			return theme;
		});
	}

	function setupSeasonalDesign() {
		const roots = new Set([
			document.getElementById('rewardhub-app'),
			document.getElementById('rewardhub-personal'),
			document.getElementById('rewardhub-admin'),
			...document.querySelectorAll('.rewardhub-widget')
		].filter(Boolean));
		roots.forEach(apply);
	}

	// Das Dashboard-Widget wird erst nach dem Seitenaufbau eingehängt und ruft apply() selbst auf.
	window.RewardHubSeasonal = { apply };

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', setupSeasonalDesign, { once: true });
	} else {
		setupSeasonalDesign();
	}
})();
