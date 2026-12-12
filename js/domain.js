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
		escapeHtml
	});
})(window);
