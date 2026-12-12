(function () {
	'use strict';

	function setupSeasonalDesign() {
		const roots = [
			document.getElementById('rewardhub-app'),
			document.getElementById('rewardhub-widget'),
			document.getElementById('rewardhub-personal'),
			document.getElementById('rewardhub-admin')
		].filter(Boolean);
		if (roots.length === 0 || !window.OC || !OC.generateUrl || !window.RewardHubDomain) return;

		fetch(OC.generateUrl('/apps/rewardhub/design/seasonal'), {
			credentials: 'same-origin',
			headers: { requesttoken: OC.requestToken }
		})
			.then(response => response.ok ? response.json() : null)
			.then(settings => {
				if (!settings || settings.enabled !== true) return;
				const themes = settings.themes || {};
				const theme = window.RewardHubDomain.getEnabledThemeForDate(new Date(), themes);
				if (!theme) return;
				roots.forEach(root => root.setAttribute('data-seasonal-theme', theme));
			})
			.catch(() => {});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', setupSeasonalDesign, { once: true });
	} else {
		setupSeasonalDesign();
	}
})();
