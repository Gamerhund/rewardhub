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

	const DAY_MS = 86400000;
	const utcDate = (year, month, day) => new Date(Date.UTC(year, month, day));

	function easterRange(year, firstDayOffset) {
		const easter = easterSunday(year);
		return [new Date(easter.getTime() + firstDayOffset * DAY_MS), new Date(easter.getTime() + DAY_MS)];
	}

	// Kalendertag: öffnet am Tag selbst und bleibt bis zum Ende des Zeitraums offen
	function doorRange(season, door, year) {
		if (season === 'christmas') return [utcDate(year, 11, door), utcDate(year, 11, 26)];
		if (season === 'halloween') return [utcDate(year, 9, 24 + door - 1), utcDate(year, 10, 1)];
		return easterRange(year, door - 3);
	}

	function seasonRange(season, year, month) {
		const winterYear = month <= 1 ? year - 1 : year;
		const ranges = {
			spring: () => [utcDate(year, 2, 1), utcDate(year, 4, 31)],
			summer: () => [utcDate(year, 5, 1), utcDate(year, 7, 31)],
			autumn: () => [utcDate(year, 8, 1), utcDate(year, 10, 30)],
			winter: () => [utcDate(winterYear, 11, 1), utcDate(winterYear + 1, 2, 0)],
			christmas: () => [utcDate(year, 11, 1), utcDate(year, 11, 26)],
			silvester: () => [utcDate(year, 11, 27), utcDate(year, 11, 31)],
			newyear: () => [utcDate(year, 0, 1), utcDate(year, 0, 7)],
			halloween: () => [utcDate(year, 9, 24), utcDate(year, 10, 1)],
			easter: () => easterRange(year, -2),
		};
		return ranges[season] ? ranges[season]() : null;
	}

	function getSeasonalWindow(season, doorNumber = 0, inputDate = new Date()) {
		const today = SEASONS.includes(season) ? asLocalCalendarDate(inputDate) : null;
		if (!today) return null;
		const year = today.getUTCFullYear();
		const door = Number(doorNumber) || 0;
		const doors = CALENDAR_DOORS[season];
		let range;
		if (doors && door > 0) {
			range = door > doors ? null : doorRange(season, door, year);
		} else {
			range = seasonRange(season, year, today.getUTCMonth());
		}
		return range ? { opensOn: dateKey(range[0]), closesOn: dateKey(range[1]) } : null;
	}

	function holidayTheme(month, day) {
		if ((month === 9 && day >= 24) || (month === 10 && day === 1)) return 'halloween';
		if (month === 11) return day <= 26 ? 'christmas' : 'silvester';
		return month === 0 && day <= 7 ? 'newyear' : '';
	}

	function getThemeForDate(inputDate) {
		const date = asLocalCalendarDate(inputDate);
		if (!date) return '';
		const month = date.getUTCMonth();
		const holiday = holidayTheme(month, date.getUTCDate());
		if (holiday) return holiday;
		const [easterStart, easterEnd] = easterRange(date.getUTCFullYear(), -2);
		const key = dateKey(date);
		if (key >= dateKey(easterStart) && key <= dateKey(easterEnd)) return 'easter';
		return seasonForMonth(month);
	}

	function seasonForMonth(month) {
		if (month >= 2 && month <= 4) return 'spring';
		if (month >= 5 && month <= 7) return 'summer';
		if (month >= 8 && month <= 10) return 'autumn';
		return 'winter';
	}

	function getEnabledThemeForDate(inputDate, enabledThemes = {}) {
		const primary = getThemeForDate(inputDate);
		if (!primary) return '';
		if (!Object.hasOwn(enabledThemes, primary) || enabledThemes[primary] === true) return primary;
		const date = asLocalCalendarDate(inputDate);
		const month = date.getUTCMonth();
		const seasonalFallback = seasonForMonth(month);
		if (seasonalFallback !== primary && (!Object.hasOwn(enabledThemes, seasonalFallback) || enabledThemes[seasonalFallback] === true)) {
			return seasonalFallback;
		}
		return '';
	}

	function makeCollator() {
		const locale = global.RewardHubL10n ? global.RewardHubL10n.locale : undefined;
		return new Intl.Collator(locale, { sensitivity: 'base', numeric: true });
	}

	function sortUsers(users, order = 'points_desc') {
		const collator = makeCollator();
		return users.slice().sort((a, b) => {
			if (order === 'points_asc') return Number(a.points) - Number(b.points) || collator.compare(a.displayName || '', b.displayName || '');
			if (order === 'name_asc') return collator.compare(a.displayName || '', b.displayName || '');
			if (order === 'name_desc') return collator.compare(b.displayName || '', a.displayName || '');
			return Number(b.points) - Number(a.points) || collator.compare(a.displayName || '', b.displayName || '');
		});
	}

	function sortTrainings(items, order = 'newest') {
		const collator = makeCollator();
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
		const collator = makeCollator();
		return items.slice().sort((a, b) => {
			if (order === 'title') return collator.compare(a.title || '', b.title || '');
			if (order === 'points_desc') return Number(b.points) - Number(a.points) || collator.compare(a.title || '', b.title || '');
		const dateA = String(a.opens_on || '9999-12-31');
		const dateB = String(b.opens_on || '9999-12-31');
		return dateA.localeCompare(dateB) || Number(a.door_number || 0) - Number(b.door_number || 0) || collator.compare(a.season || '', b.season || '') || collator.compare(a.title || '', b.title || '');
		});
	}

	// mode: fall, ground (unten am Rand), float, twinkle, fly (quer), sun (Ecke oben rechts)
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

	// fester Seed pro Thema, damit die Anordnung beim Neuladen gleich bleibt
	function seededRandom(seedText) {
		let seed = 2166136261;
		for (let i = 0; i < seedText.length; i++) {
			seed = Math.imul(seed ^ seedText.codePointAt(i), 16777619) >>> 0;
		}
		return function () {
			seed = (seed + 0x6D2B79F5) >>> 0;
			let t = seed;
			t = Math.imul(t ^ (t >>> 15), t | 1);
			t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
			return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
		};
	}

	// compact = Widget. Stehende/schwebende Motive nur an den Rändern, nicht über dem Text.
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

	// Der Server speichert „Y-m-d H:i:s“ in UTC (Nextcloud stellt PHP auf UTC), ohne Zonenangabe.
	function parseServerDate(value) {
		const text = String(value == null ? '' : value).trim();
		const match = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?$/.exec(text);
		if (!match) return new Date(text);
		const [, year, month, day, hour, minute, second] = match.map(Number);
		return new Date(Date.UTC(year, month - 1, day, hour, minute, second || 0));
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
		parseServerDate,
		escapeHtml
	});
})(window);
