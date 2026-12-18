(function (global) {
	'use strict';

	const CALENDAR_DOORS = Object.freeze({ christmas: 23, easter: 4, halloween: 8 });
	const SEASONS = Object.freeze([
		'spring', 'summer', 'autumn', 'winter',
		'easter', 'halloween', 'christmas', 'silvester', 'newyear'
	]);

	function easterSunday(year) {
		const a = year % 19;
		const b = Math.floor(year / 100);
		const c = year % 100;
		const d = Math.floor(b / 4);
		const e = b % 4;
		const f = Math.floor((b + 8) / 25);
		const g = Math.floor((b - f + 1) / 3);
		const h = (19 * a + b - d - g + 15) % 30;
		const i = Math.floor(c / 4);
		const k = c % 4;
		const l = (32 + 2 * e + 2 * i - h - k) % 7;
		const m = Math.floor((a + 11 * h + 22 * l) / 451);
		const month = Math.floor((h + l - 7 * m + 114) / 31);
		const day = ((h + l - 7 * m + 114) % 31) + 1;
		return new Date(Date.UTC(year, month - 1, day));
	}

	function asLocalCalendarDate(input) {
		const date = input instanceof Date ? input : new Date(input);
		if (Number.isNaN(date.getTime())) return null;
		return new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()));
	}

	function dateKey(date) {
		return [date.getUTCFullYear(), String(date.getUTCMonth() + 1).padStart(2, '0'), String(date.getUTCDate()).padStart(2, '0')].join('-');
	}

	function getSeasonalWindow(season, doorNumber = 0, inputDate = new Date()) {
		if (!SEASONS.includes(season)) return null;
		const today = asLocalCalendarDate(inputDate);
		if (!today) return null;
		const year = today.getUTCFullYear();
		const door = Number(doorNumber) || 0;
		let start;
		let end;

		if (CALENDAR_DOORS[season] && door > 0) {
			if (door > CALENDAR_DOORS[season]) return null;
			if (season === 'christmas') {
				start = new Date(Date.UTC(year, 11, door));
				end = new Date(Date.UTC(year, 11, 26));
			} else if (season === 'halloween') {
				start = new Date(Date.UTC(year, 9, 24 + door - 1));
				end = new Date(Date.UTC(year, 10, 1));
			} else {
				const easter = easterSunday(year);
				start = new Date(easter.getTime() + (door - 3) * 86400000);
				end = new Date(easter.getTime() + 86400000);
			}
		} else {
			switch (season) {
			case 'spring': start = new Date(Date.UTC(year, 2, 1)); end = new Date(Date.UTC(year, 4, 31)); break;
			case 'summer': start = new Date(Date.UTC(year, 5, 1)); end = new Date(Date.UTC(year, 7, 31)); break;
			case 'autumn': start = new Date(Date.UTC(year, 8, 1)); end = new Date(Date.UTC(year, 10, 30)); break;
			case 'winter': {
				const startYear = today.getUTCMonth() <= 1 ? year - 1 : year;
				start = new Date(Date.UTC(startYear, 11, 1));
				end = new Date(Date.UTC(startYear + 1, 2, 0));
				break;
			}
			case 'christmas': start = new Date(Date.UTC(year, 11, 1)); end = new Date(Date.UTC(year, 11, 26)); break;
			case 'silvester': start = new Date(Date.UTC(year, 11, 27)); end = new Date(Date.UTC(year, 11, 31)); break;
			case 'newyear': start = new Date(Date.UTC(year, 0, 1)); end = new Date(Date.UTC(year, 0, 7)); break;
			case 'halloween': start = new Date(Date.UTC(year, 9, 24)); end = new Date(Date.UTC(year, 10, 1)); break;
			case 'easter': {
				const easter = easterSunday(year);
				start = new Date(easter.getTime() - 2 * 86400000);
				end = new Date(easter.getTime() + 86400000);
				break;
			}
			default: return null;
			}
		}

		return { opensOn: dateKey(start), closesOn: dateKey(end) };
	}

	function getThemeForDate(inputDate) {
		const date = asLocalCalendarDate(inputDate);
		if (!date) return '';
		const year = date.getUTCFullYear();
		const month = date.getUTCMonth();
		const day = date.getUTCDate();
		const key = dateKey(date);

		if ((month === 9 && day >= 24) || (month === 10 && day === 1)) return 'halloween';
		if (month === 11 && day >= 1 && day <= 26) return 'christmas';
		if (month === 11 && day >= 27) return 'silvester';
		if (month === 0 && day <= 7) return 'newyear';

		const easter = easterSunday(year);
		const easterStart = new Date(easter.getTime() - 2 * 86400000);
		const easterEnd = new Date(easter.getTime() + 86400000);
		if (key >= dateKey(easterStart) && key <= dateKey(easterEnd)) return 'easter';

		if (month >= 2 && month <= 4) return 'spring';
		if (month >= 5 && month <= 7) return 'summer';
		if (month >= 8 && month <= 10) return 'autumn';
		return 'winter';
	}

	function getEnabledThemeForDate(inputDate, enabledThemes = {}) {
		const primary = getThemeForDate(inputDate);
		if (!primary) return '';
		if (!Object.prototype.hasOwnProperty.call(enabledThemes, primary) || enabledThemes[primary] === true) return primary;
		const date = asLocalCalendarDate(inputDate);
		const month = date.getUTCMonth();
		const seasonalFallback = month >= 2 && month <= 4 ? 'spring'
			: (month >= 5 && month <= 7 ? 'summer'
				: (month >= 8 && month <= 10 ? 'autumn' : 'winter'));
		if (seasonalFallback !== primary && (!Object.prototype.hasOwnProperty.call(enabledThemes, seasonalFallback) || enabledThemes[seasonalFallback] === true)) {
			return seasonalFallback;
		}
		return '';
	}

	function sortUsers(users, order = 'points_desc') {
		const collator = new Intl.Collator('de', { sensitivity: 'base', numeric: true });
		return users.slice().sort((a, b) => {
			if (order === 'points_asc') return Number(a.points) - Number(b.points) || collator.compare(a.displayName || '', b.displayName || '');
			if (order === 'name_asc') return collator.compare(a.displayName || '', b.displayName || '');
			if (order === 'name_desc') return collator.compare(b.displayName || '', a.displayName || '');
			return Number(b.points) - Number(a.points) || collator.compare(a.displayName || '', b.displayName || '');
		});
	}

	function sortTrainings(items, order = 'newest') {
		const collator = new Intl.Collator('de', { sensitivity: 'base', numeric: true });
		return items.slice().sort((a, b) => {
			if (order === 'open_first') {
				const statusOrder = Number(a.status === 'completed') - Number(b.status === 'completed');
				if (statusOrder) return statusOrder;
			}
			if (order === 'title') return collator.compare(a.title || '', b.title || '');
			if (order === 'points_desc') return Number(b.points) - Number(a.points) || collator.compare(a.title || '', b.title || '');
			return String(b.date || '').localeCompare(String(a.date || '')) || collator.compare(a.title || '', b.title || '');
		});
	}

	function sortSeasonalEvents(items, order = 'door') {
		const collator = new Intl.Collator('de', { sensitivity: 'base', numeric: true });
		return items.slice().sort((a, b) => {
			if (order === 'title') return collator.compare(a.title || '', b.title || '');
			if (order === 'points_desc') return Number(b.points) - Number(a.points) || collator.compare(a.title || '', b.title || '');
		const dateA = String(a.opens_on || '9999-12-31');
		const dateB = String(b.opens_on || '9999-12-31');
		return dateA.localeCompare(dateB) || Number(a.door_number || 0) - Number(b.door_number || 0) || collator.compare(a.season || '', b.season || '') || collator.compare(a.title || '', b.title || '');
		});
	}

	// Saisonale Motive: welche Grafik, wie sie sich bewegt und wie viele davon.
	// mode: fall = fällt von oben, ground = steht unten am Rand, float = schwebt,
	// twinkle = funkelt, fly = fliegt quer, sun = Sonne in der Ecke.
	const DECORATIONS = Object.freeze({
		christmas: [
			{ motif: 'tree', mode: 'ground', count: 3, size: [44, 64] },
			{ motif: 'snowflake', mode: 'fall', count: 16, size: [10, 22] },
			{ motif: 'star', mode: 'twinkle', count: 3, size: [14, 20] }
		],
		winter: [
			{ motif: 'snowflake', mode: 'fall', count: 18, size: [10, 22] },
			{ motif: 'tree', mode: 'ground', count: 2, size: [40, 56] }
		],
		newyear: [
			{ motif: 'sparkle', mode: 'twinkle', count: 8, size: [10, 20] },
			{ motif: 'snowflake', mode: 'fall', count: 8, size: [10, 18] }
		],
		silvester: [
			{ motif: ['firework-a', 'firework-b', 'firework-c'], mode: 'twinkle', count: 5, size: [34, 54] },
			{ motif: 'sparkle', mode: 'twinkle', count: 6, size: [10, 18] }
		],
		easter: [
			{ motif: 'bunny', mode: 'ground', count: 1, size: [56, 60] },
			{ motif: ['egg-a', 'egg-b', 'egg-c'], mode: 'float', count: 6, size: [18, 28] },
			{ motif: ['flower-a', 'flower-b'], mode: 'ground', count: 2, size: [30, 40] }
		],
		spring: [
			{ motif: ['flower-a', 'flower-b'], mode: 'ground', count: 6, size: [28, 42] },
			{ motif: 'petal', mode: 'fall', count: 8, size: [8, 13] }
		],
		summer: [
			{ motif: 'sun', mode: 'sun', count: 1, size: [58, 58] },
			{ motif: 'sparkle', mode: 'twinkle', count: 5, size: [10, 16] }
		],
		autumn: [
			{ motif: ['leaf-a', 'leaf-b', 'leaf-c'], mode: 'fall', count: 14, size: [14, 24] }
		],
		halloween: [
			{ motif: 'pumpkin', mode: 'ground', count: 3, size: [30, 44] },
			{ motif: 'bat', mode: 'fly', count: 4, size: [22, 30] },
			{ motif: 'ghost', mode: 'float', count: 2, size: [24, 32] }
		]
	});

	// Kleiner, deterministischer Zufall: gleiche Saison = gleiches Bild, keine Sprünge beim Neuladen.
	function seededRandom(seedText) {
		let seed = 2166136261;
		for (let i = 0; i < seedText.length; i++) {
			seed = Math.imul(seed ^ seedText.charCodeAt(i), 16777619) >>> 0;
		}
		return function () {
			seed = (seed + 0x6D2B79F5) >>> 0;
			let t = seed;
			t = Math.imul(t ^ (t >>> 15), t | 1);
			t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
			return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
		};
	}

	/**
	 * Liefert die Motive für ein Thema. compact = kleiner Kopf (Dashboard-Widget).
	 * Motive am Boden und schwebende Motive bleiben am linken oder rechten Rand,
	 * damit sie den Text in der Mitte nicht verdecken.
	 */
	function getDecorationPlan(theme, compact = false) {
		const groups = DECORATIONS[theme];
		if (!groups) return [];
		const random = seededRandom(theme + (compact ? ':compact' : ':full'));
		const between = (min, max) => min + random() * (max - min);
		const edgeX = (index) => (index % 2 === 0 ? between(1, 22) : between(76, 96));
		const scale = compact ? 0.6 : 1;
		const plan = [];
		groups.forEach(group => {
			const count = compact ? Math.max(1, Math.ceil(group.count / 2)) : group.count;
			for (let i = 0; i < count; i++) {
				const motifs = Array.isArray(group.motif) ? group.motif : [group.motif];
				const item = {
					motif: motifs[i % motifs.length],
					mode: group.mode,
					size: Math.round(between(group.size[0], group.size[1]) * scale),
					delay: Math.round(between(0, 8) * 10) / 10,
					duration: Math.round(between(6, 12) * 10) / 10,
					drift: Math.round(between(-30, 30)),
					x: 0,
					y: 0
				};
				if (group.mode === 'fall') {
					item.x = Math.round(between(0, 98));
					item.y = Math.round(between(5, 85));
				} else if (group.mode === 'ground') {
					item.x = Math.round(edgeX(i + plan.length));
				} else if (group.mode === 'sun') {
					item.x = 84;
					item.y = 6;
				} else if (group.mode === 'fly') {
					item.y = Math.round(between(8, 55));
					item.delay = Math.round((i * 3.5 + between(0, 2)) * 10) / 10;
					item.duration = Math.round(between(11, 16) * 10) / 10;
				} else {
					item.x = Math.round(edgeX(i));
					item.y = Math.round(between(8, 60));
				}
				plan.push(item);
			}
		});
		return plan;
	}

	function escapeHtml(value) {
		return String(value == null ? '' : value).replace(/[&<>"']/g, character => ({
			'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
		})[character]);
	}

	global.RewardHubDomain = Object.freeze({
		CALENDAR_DOORS,
		SEASONS,
		easterSunday,
		getSeasonalWindow,
		getThemeForDate,
		getEnabledThemeForDate,
		sortUsers,
		sortTrainings,
		sortSeasonalEvents,
		getDecorationPlan,
		escapeHtml
	});
})(window);
