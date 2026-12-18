(function () {
	'use strict';

	let themePromise = null;

	// Eigene, einfache Vektorgrafiken (keine fremden Bilder). Statischer Inhalt, keine Nutzereingaben.
	const MOTIFS = Object.freeze({
		'bat': '<svg viewBox="0 0 64 34"><path d="M32 12c1.5-3 3-6 3.5-8l1.5 5c2.5.3 4.5 1.5 5.5 3.5 4-6 12-9 21-7-5 2-6.5 6-5.5 10.5-4-2-8.5-1-10.5 3-2-3-6.5-3-8.5 0-1-3-3.5-4.5-7-4.5s-6 1.5-7 4.5c-2-3-6.5-3-8.5 0-2-4-6.5-5-10.5-3 1-4.5-.5-8.5-5.5-10.5 9-2 17 1 21 7 1-2 3-3.2 5.5-3.5L28.5 4c.5 2 2 5 3.5 8z" fill="#2b1d35"/><circle cx="29.5" cy="13.5" r="1" fill="#ffd166"/><circle cx="34.5" cy="13.5" r="1" fill="#ffd166"/></svg>',
		'bunny': '<svg viewBox="0 0 64 80"><g fill="#fff" stroke="#e2d6ca" stroke-width="1.5"><ellipse cx="22" cy="21" rx="7" ry="19" transform="rotate(-10 22 21)"/><ellipse cx="42" cy="21" rx="7" ry="19" transform="rotate(10 42 21)"/><ellipse cx="32" cy="56" rx="22" ry="20"/></g><ellipse cx="22" cy="22" rx="3.2" ry="13" fill="#f7b6c8" transform="rotate(-10 22 22)"/><ellipse cx="42" cy="22" rx="3.2" ry="13" fill="#f7b6c8" transform="rotate(10 42 22)"/><circle cx="24" cy="52" r="2.8" fill="#33302e"/><circle cx="40" cy="52" r="2.8" fill="#33302e"/><circle cx="18" cy="60" r="3.5" fill="#fbd0dc"/><circle cx="46" cy="60" r="3.5" fill="#fbd0dc"/><ellipse cx="32" cy="59" rx="3.2" ry="2.4" fill="#f28fad"/><path d="M32 61.5v3M32 64.5c-2 2-5 2-6 0M32 64.5c2 2 5 2 6 0" stroke="#5c5752" stroke-width="1.4" fill="none" stroke-linecap="round"/></svg>',
		'egg-a': '<svg viewBox="0 0 64 66"><path d="M32 4C18 4 8 28 8 42c0 12 10 20 24 20s24-8 24-20C56 28 46 4 32 4z" fill="#f6a5c0"/><path d="M10 34l7-5 7 5 8-5 8 5 7-5 7 5" stroke="#fff" stroke-width="3" fill="none" stroke-linejoin="round"/><path d="M9 46l7-5 7 5 9-5 9 5 7-5 7 5" stroke="#d94f86" stroke-width="2.4" fill="none" stroke-linejoin="round"/></svg>',
		'egg-b': '<svg viewBox="0 0 64 66"><path d="M32 4C18 4 8 28 8 42c0 12 10 20 24 20s24-8 24-20C56 28 46 4 32 4z" fill="#8fd3f4"/><g fill="#fff"><circle cx="24" cy="22" r="3"/><circle cx="38" cy="18" r="2.5"/><circle cx="20" cy="38" r="3.2"/><circle cx="34" cy="32" r="3"/><circle cx="46" cy="40" r="3"/><circle cx="28" cy="50" r="3"/><circle cx="42" cy="54" r="2.5"/></g></svg>',
		'egg-c': '<svg viewBox="0 0 64 66"><path d="M32 4C18 4 8 28 8 42c0 12 10 20 24 20s24-8 24-20C56 28 46 4 32 4z" fill="#ffd166"/><path d="M9 36h46v9H9z" fill="#ef476f"/><path d="M12 28h40" stroke="#06a77d" stroke-width="3"/><path d="M11 52h42" stroke="#06a77d" stroke-width="3"/></svg>',
		'firework-a': '<svg viewBox="0 0 64 64"><path d="M41.0 32.0L57.0 32.0M39.8 36.5L53.7 44.5M36.5 39.8L44.5 53.7M32.0 41.0L32.0 57.0M27.5 39.8L19.5 53.7M24.2 36.5L10.3 44.5M23.0 32.0L7.0 32.0M24.2 27.5L10.3 19.5M27.5 24.2L19.5 10.3M32.0 23.0L32.0 7.0M36.5 24.2L44.5 10.3M39.8 27.5L53.7 19.5" stroke="#ffd166" stroke-width="2.6" stroke-linecap="round"/><circle cx="61.0" cy="32.0" r="2.4" fill="#ffd166"/><circle cx="57.1" cy="46.5" r="2.4" fill="#ef476f"/><circle cx="46.5" cy="57.1" r="2.4" fill="#ffd166"/><circle cx="32.0" cy="61.0" r="2.4" fill="#ef476f"/><circle cx="17.5" cy="57.1" r="2.4" fill="#ffd166"/><circle cx="6.9" cy="46.5" r="2.4" fill="#ef476f"/><circle cx="3.0" cy="32.0" r="2.4" fill="#ffd166"/><circle cx="6.9" cy="17.5" r="2.4" fill="#ef476f"/><circle cx="17.5" cy="6.9" r="2.4" fill="#ffd166"/><circle cx="32.0" cy="3.0" r="2.4" fill="#ef476f"/><circle cx="46.5" cy="6.9" r="2.4" fill="#ffd166"/><circle cx="57.1" cy="17.5" r="2.4" fill="#ef476f"/><circle cx="32" cy="32" r="4" fill="#fff8e1"/></svg>',
		'firework-b': '<svg viewBox="0 0 64 64"><path d="M41.0 32.0L57.0 32.0M39.8 36.5L53.7 44.5M36.5 39.8L44.5 53.7M32.0 41.0L32.0 57.0M27.5 39.8L19.5 53.7M24.2 36.5L10.3 44.5M23.0 32.0L7.0 32.0M24.2 27.5L10.3 19.5M27.5 24.2L19.5 10.3M32.0 23.0L32.0 7.0M36.5 24.2L44.5 10.3M39.8 27.5L53.7 19.5" stroke="#7bdff2" stroke-width="2.6" stroke-linecap="round"/><circle cx="61.0" cy="32.0" r="2.4" fill="#7bdff2"/><circle cx="57.1" cy="46.5" r="2.4" fill="#b388ff"/><circle cx="46.5" cy="57.1" r="2.4" fill="#7bdff2"/><circle cx="32.0" cy="61.0" r="2.4" fill="#b388ff"/><circle cx="17.5" cy="57.1" r="2.4" fill="#7bdff2"/><circle cx="6.9" cy="46.5" r="2.4" fill="#b388ff"/><circle cx="3.0" cy="32.0" r="2.4" fill="#7bdff2"/><circle cx="6.9" cy="17.5" r="2.4" fill="#b388ff"/><circle cx="17.5" cy="6.9" r="2.4" fill="#7bdff2"/><circle cx="32.0" cy="3.0" r="2.4" fill="#b388ff"/><circle cx="46.5" cy="6.9" r="2.4" fill="#7bdff2"/><circle cx="57.1" cy="17.5" r="2.4" fill="#b388ff"/><circle cx="32" cy="32" r="4" fill="#fff8e1"/></svg>',
		'firework-c': '<svg viewBox="0 0 64 64"><path d="M41.0 32.0L57.0 32.0M39.8 36.5L53.7 44.5M36.5 39.8L44.5 53.7M32.0 41.0L32.0 57.0M27.5 39.8L19.5 53.7M24.2 36.5L10.3 44.5M23.0 32.0L7.0 32.0M24.2 27.5L10.3 19.5M27.5 24.2L19.5 10.3M32.0 23.0L32.0 7.0M36.5 24.2L44.5 10.3M39.8 27.5L53.7 19.5" stroke="#ff9f1c" stroke-width="2.6" stroke-linecap="round"/><circle cx="61.0" cy="32.0" r="2.4" fill="#ff9f1c"/><circle cx="57.1" cy="46.5" r="2.4" fill="#ffe066"/><circle cx="46.5" cy="57.1" r="2.4" fill="#ff9f1c"/><circle cx="32.0" cy="61.0" r="2.4" fill="#ffe066"/><circle cx="17.5" cy="57.1" r="2.4" fill="#ff9f1c"/><circle cx="6.9" cy="46.5" r="2.4" fill="#ffe066"/><circle cx="3.0" cy="32.0" r="2.4" fill="#ff9f1c"/><circle cx="6.9" cy="17.5" r="2.4" fill="#ffe066"/><circle cx="17.5" cy="6.9" r="2.4" fill="#ff9f1c"/><circle cx="32.0" cy="3.0" r="2.4" fill="#ffe066"/><circle cx="46.5" cy="6.9" r="2.4" fill="#ff9f1c"/><circle cx="57.1" cy="17.5" r="2.4" fill="#ffe066"/><circle cx="32" cy="32" r="4" fill="#fff8e1"/></svg>',
		'flower-a': '<svg viewBox="0 0 64 96"><path d="M32 34V96" stroke="#3f9b4f" stroke-width="4"/><ellipse cx="42" cy="66" rx="10" ry="5" fill="#4caf50" transform="rotate(-30 42 66)"/><ellipse cx="22" cy="78" rx="9" ry="4.5" fill="#4caf50" transform="rotate(30 22 78)"/><circle cx="32.0" cy="15.0" r="9" fill="#ff8fab"/><circle cx="42.5" cy="22.6" r="9" fill="#ff8fab"/><circle cx="38.5" cy="34.9" r="9" fill="#ff8fab"/><circle cx="25.5" cy="34.9" r="9" fill="#ff8fab"/><circle cx="21.5" cy="22.6" r="9" fill="#ff8fab"/><circle cx="32" cy="26" r="6.5" fill="#ffd54a"/></svg>',
		'flower-b': '<svg viewBox="0 0 64 96"><path d="M32 34V96" stroke="#3f9b4f" stroke-width="4"/><ellipse cx="42" cy="66" rx="10" ry="5" fill="#4caf50" transform="rotate(-30 42 66)"/><ellipse cx="22" cy="78" rx="9" ry="4.5" fill="#4caf50" transform="rotate(30 22 78)"/><circle cx="32.0" cy="15.0" r="9" fill="#b892ff"/><circle cx="42.5" cy="22.6" r="9" fill="#b892ff"/><circle cx="38.5" cy="34.9" r="9" fill="#b892ff"/><circle cx="25.5" cy="34.9" r="9" fill="#b892ff"/><circle cx="21.5" cy="22.6" r="9" fill="#b892ff"/><circle cx="32" cy="26" r="6.5" fill="#ffd54a"/></svg>',
		'ghost': '<svg viewBox="0 0 64 72"><path d="M32 4C18 4 10 15 10 30v38l7-6 7 6 8-6 8 6 7-6 7 6V30C54 15 46 4 32 4z" fill="#f4f1ff" stroke="#d9d2f2" stroke-width="1.5"/><ellipse cx="25" cy="30" rx="4" ry="6" fill="#2b1d35"/><ellipse cx="39" cy="30" rx="4" ry="6" fill="#2b1d35"/><ellipse cx="32" cy="44" rx="4" ry="5" fill="#2b1d35"/></svg>',
		'leaf-a': '<svg viewBox="0 0 64 66"><path d="M32 4C48 16 56 30 52 46 48 58 38 62 32 62S16 58 12 46C8 30 16 16 32 4z" fill="#d9622b"/><path d="M32 8V64M32 26l-10-6M32 26l10-6M32 40l-13-7M32 40l13-7" stroke="#8c3a14" stroke-width="2" stroke-linecap="round"/></svg>',
		'leaf-b': '<svg viewBox="0 0 64 66"><path d="M32 4C48 16 56 30 52 46 48 58 38 62 32 62S16 58 12 46C8 30 16 16 32 4z" fill="#e8a33d"/><path d="M32 8V64M32 26l-10-6M32 26l10-6M32 40l-13-7M32 40l13-7" stroke="#9a5f12" stroke-width="2" stroke-linecap="round"/></svg>',
		'leaf-c': '<svg viewBox="0 0 64 66"><path d="M32 4C48 16 56 30 52 46 48 58 38 62 32 62S16 58 12 46C8 30 16 16 32 4z" fill="#a63d2a"/><path d="M32 8V64M32 26l-10-6M32 26l10-6M32 40l-13-7M32 40l13-7" stroke="#5e1f14" stroke-width="2" stroke-linecap="round"/></svg>',
		'petal': '<svg viewBox="0 0 64 64"><ellipse cx="32" cy="32" rx="12" ry="24" fill="#ffc2d4" transform="rotate(30 32 32)"/></svg>',
		'pumpkin': '<svg viewBox="0 0 64 60"><path d="M29 14c0-6 2-10 7-12l2 3c-3 2-4 5-4 9z" fill="#4d7c2a"/><g fill="#f2842a" stroke="#c75a12" stroke-width="1.5"><ellipse cx="19" cy="37" rx="14" ry="20"/><ellipse cx="45" cy="37" rx="14" ry="20"/><ellipse cx="32" cy="37" rx="15" ry="21"/></g><path d="M22 29l6 7H16zM42 29l6 7H36zM17 44c6 7 24 7 30 0l-3 7-4-3-4 4-4-4-4 4-4-4-4 3z" fill="#3a1f0b"/></svg>',
		'snowflake': '<svg viewBox="0 0 64 64"><path d="M32 32L32.0 4.0M32.0 18.0L26.3 12.3M32.0 18.0L37.7 12.3M32.0 11.0L27.8 6.8M32.0 11.0L36.2 6.8M32 32L56.2 18.0M44.1 25.0L46.2 17.3M44.1 25.0L51.8 27.1M50.2 21.5L51.8 15.7M50.2 21.5L56.0 23.1M32 32L56.2 46.0M44.1 39.0L51.8 36.9M44.1 39.0L46.2 46.7M50.2 42.5L56.0 40.9M50.2 42.5L51.8 48.3M32 32L32.0 60.0M32.0 46.0L37.7 51.7M32.0 46.0L26.3 51.7M32.0 53.0L36.2 57.2M32.0 53.0L27.8 57.2M32 32L7.8 46.0M19.9 39.0L17.8 46.7M19.9 39.0L12.2 36.9M13.8 42.5L12.2 48.3M13.8 42.5L8.0 40.9M32 32L7.8 18.0M19.9 25.0L12.2 27.1M19.9 25.0L17.8 17.3M13.8 21.5L8.0 23.1M13.8 21.5L12.2 15.7" stroke="#fff" stroke-width="3.6" stroke-linecap="round" fill="none"/><circle cx="32" cy="32" r="3.5" fill="#fff"/></svg>',
		'sparkle': '<svg viewBox="0 0 64 64"><path d="M32 2c2 18 12 28 30 30-18 2-28 12-30 30-2-18-12-28-30-30 18-2 28-12 30-30z" fill="#fff6c2"/></svg>',
		'star': '<svg viewBox="0 0 64 64"><path d="M32 4l8.2 16.6 18.3 2.7-13.2 12.9 3.1 18.2L32 45.8 15.6 54.4l3.1-18.2L5.5 23.3l18.3-2.7z" fill="#f5c542" stroke="#fff3b0" stroke-width="2" stroke-linejoin="round"/></svg>',
		'sun': '<svg viewBox="0 0 64 64"><path d="M52.0 32.0L61.0 32.0M49.3 42.0L57.1 46.5M42.0 49.3L46.5 57.1M32.0 52.0L32.0 61.0M22.0 49.3L17.5 57.1M14.7 42.0L6.9 46.5M12.0 32.0L3.0 32.0M14.7 22.0L6.9 17.5M22.0 14.7L17.5 6.9M32.0 12.0L32.0 3.0M42.0 14.7L46.5 6.9M49.3 22.0L57.1 17.5" stroke="#ffd54a" stroke-width="4" stroke-linecap="round"/><circle cx="32" cy="32" r="15" fill="#ffc83d"/><circle cx="27" cy="28" r="4" fill="#ffe28a"/></svg>',
		'tree': '<svg viewBox="0 0 64 80"><path d="M32 6L50 30H42L56 50H44L60 70H4L20 50H8L22 30H14Z" fill="#1f7a4d"/><path d="M32 6L50 30H42L56 50H44L60 70H32Z" fill="#17643e"/><rect x="27" y="70" width="10" height="9" rx="1.5" fill="#7a4a24"/><circle cx="24" cy="44" r="3" fill="#e5484d"/><circle cx="41" cy="57" r="3" fill="#f5c542"/><circle cx="37" cy="35" r="2.6" fill="#4ea1f3"/><circle cx="20" cy="62" r="3" fill="#f5c542"/><circle cx="30" cy="52" r="2.4" fill="#e5484d"/><path d="M32 0l2.4 5 5.4.6-4 3.7 1.1 5.3-4.9-2.7-4.9 2.7 1.1-5.3-4-3.7 5.4-.6z" fill="#f5c542"/></svg>'
	});

	const DECOR_TARGETS = '.rewardhub-header, .rewardhub-widget-header, .rewardhub-personal-header';

	// Hängt die Motive des Themas in den Kopfbereich der Ansicht. Ohne Thema werden alte Motive entfernt.
	function decorate(root, theme) {
		if (!root || typeof root.querySelector !== 'function' || !window.RewardHubDomain || !window.RewardHubDomain.getDecorationPlan) return;
		const target = root.querySelector(DECOR_TARGETS);
		if (!target) return;
		Array.from(target.children).forEach(child => {
			if (child.classList && child.classList.contains('rh-season-decor')) child.remove();
		});
		if (!theme) return;
		const compact = target.classList.contains('rewardhub-widget-header');
		const plan = window.RewardHubDomain.getDecorationPlan(theme, compact);
		if (plan.length === 0) return;
		const layer = document.createElement('div');
		layer.className = 'rh-season-decor';
		layer.setAttribute('aria-hidden', 'true');
		plan.forEach(item => {
			const svg = MOTIFS[item.motif];
			if (!svg) return;
			const element = document.createElement('span');
			element.className = 'rh-deco rh-deco-' + item.motif;
			element.setAttribute('data-mode', item.mode);
			element.style.setProperty('--x', item.x + '%');
			element.style.setProperty('--y', item.y + '%');
			element.style.setProperty('--size', item.size + 'px');
			element.style.setProperty('--delay', item.delay + 's');
			element.style.setProperty('--dur', item.duration + 's');
			element.style.setProperty('--drift', item.drift + 'px');
			element.innerHTML = svg;
			layer.appendChild(element);
		});
		target.classList.add('rh-has-season-decor');
		target.insertBefore(layer, target.firstChild);
	}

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
			decorate(root, theme);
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
