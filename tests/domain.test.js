'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const domainWindow = {};
const domainSource = fs.readFileSync(path.join(__dirname, '..', 'js', 'domain.js'), 'utf8');
vm.runInNewContext(domainSource, { window: domainWindow, Date, Intl, Math, Object, String, Number });
const domain = domainWindow.RewardHubDomain;
const localDate = (year, month, day) => new Date(year, month - 1, day, 12);

test('computes Easter Sunday across leap and non-leap years', () => {
	assert.equal(domain.easterSunday(2024).toISOString().slice(0, 10), '2024-03-31');
	assert.equal(domain.easterSunday(2026).toISOString().slice(0, 10), '2026-04-05');
	assert.equal(domain.easterSunday(2027).toISOString().slice(0, 10), '2027-03-28');
});

test('selects holiday themes before the regular season theme', () => {
	assert.equal(domain.getThemeForDate(localDate(2026, 4, 3)), 'easter');
	assert.equal(domain.getThemeForDate(localDate(2026, 10, 24)), 'halloween');
	assert.equal(domain.getThemeForDate(localDate(2026, 12, 1)), 'christmas');
	assert.equal(domain.getThemeForDate(localDate(2026, 12, 31)), 'silvester');
	assert.equal(domain.getThemeForDate(localDate(2027, 1, 1)), 'newyear');
});

test('falls back to the enabled regular season when a holiday theme is disabled', () => {
	assert.equal(domain.getEnabledThemeForDate(localDate(2026, 10, 31), { halloween: false, autumn: true }), 'autumn');
	assert.equal(domain.getEnabledThemeForDate(localDate(2026, 12, 12), { christmas: false, winter: false }), '');
	assert.equal(domain.getEnabledThemeForDate(localDate(2026, 12, 12), {}), 'christmas');
});

test('selects each regular season at its boundaries', () => {
	assert.equal(domain.getThemeForDate(localDate(2026, 3, 1)), 'spring');
	assert.equal(domain.getThemeForDate(localDate(2026, 6, 1)), 'summer');
	assert.equal(domain.getThemeForDate(localDate(2026, 9, 1)), 'autumn');
	assert.equal(domain.getThemeForDate(localDate(2026, 12, 27)), 'silvester');
	assert.equal(domain.getThemeForDate(localDate(2027, 2, 15)), 'winter');
});

test('opens the last door of each seasonal calendar on the right date', () => {
	const christmas = domain.getSeasonalWindow('christmas', 23, localDate(2026, 1, 1));
	assert.equal(christmas.opensOn, '2026-12-23');
	assert.equal(christmas.closesOn, '2026-12-26');

	const halloween = domain.getSeasonalWindow('halloween', 8, localDate(2026, 1, 1));
	assert.equal(halloween.opensOn, '2026-10-31');
	assert.equal(halloween.closesOn, '2026-11-01');

	const easter = domain.getSeasonalWindow('easter', 1, localDate(2026, 1, 1));
	assert.equal(easter.opensOn, '2026-04-03');
	assert.equal(easter.closesOn, '2026-04-06');
	assert.equal(domain.getSeasonalWindow('easter', 5, localDate(2026, 1, 1)), null);
});

test('sorts users without mutating the source array', () => {
	const users = [
		{ displayName: 'Zoe', points: 10 },
		{ displayName: 'Änne', points: 10 },
		{ displayName: 'Ben', points: 30 }
	];
	assert.deepEqual(domain.sortUsers(users, 'points_desc').map(user => user.displayName), ['Ben', 'Änne', 'Zoe']);
	assert.deepEqual(domain.sortUsers(users, 'points_asc').map(user => user.displayName), ['Änne', 'Zoe', 'Ben']);
	assert.deepEqual(domain.sortUsers(users, 'name_asc').map(user => user.displayName), ['Änne', 'Ben', 'Zoe']);
	assert.equal(users[0].displayName, 'Zoe');
});

test('sorts open trainings before completed items and supports other orders', () => {
	const trainings = [
		{ title: 'Zwei', status: 'completed', points: 30, date: '2026-12-12' },
		{ title: 'Alpha', status: 'open', points: 10, date: '2026-12-10' },
		{ title: 'Beta', status: 'open', points: 40, date: '2026-12-11' }
	];
	assert.deepEqual(domain.sortTrainings(trainings, 'open_first').map(item => item.title), ['Beta', 'Alpha', 'Zwei']);
	assert.deepEqual(domain.sortTrainings(trainings, 'title').map(item => item.title), ['Alpha', 'Beta', 'Zwei']);
	assert.deepEqual(domain.sortTrainings(trainings, 'points_desc').map(item => item.title), ['Beta', 'Zwei', 'Alpha']);
});

test('escapes user-controlled strings before HTML rendering', () => {
	assert.equal(domain.escapeHtml(`<img src=x onerror='alert(1)'>&`), '&lt;img src=x onerror=&#39;alert(1)&#39;&gt;&amp;');
});

test('maps every seasonal calendar door to its daily opening date', () => {
	for (let door = 1; door <= 23; door++) {
		assert.equal(domain.getSeasonalWindow('christmas', door, localDate(2026, 1, 1)).opensOn, '2026-12-' + String(door).padStart(2, '0'));
	}
	for (let door = 1; door <= 8; door++) {
		assert.equal(domain.getSeasonalWindow('halloween', door, localDate(2026, 1, 1)).opensOn, '2026-10-' + String(23 + door).padStart(2, '0'));
	}
	for (let door = 1; door <= 4; door++) {
		assert.equal(domain.getSeasonalWindow('easter', door, localDate(2026, 1, 1)).opensOn, '2026-04-' + String(2 + door).padStart(2, '0'));
	}
});

test('returns standard seasonal windows and sorts events by date, points, or title', () => {
	const spring = domain.getSeasonalWindow('spring', 0, localDate(2026, 4, 1));
	assert.equal(spring.opensOn, '2026-03-01');
	assert.equal(spring.closesOn, '2026-05-31');
	const winter = domain.getSeasonalWindow('winter', 0, localDate(2027, 1, 1));
	assert.equal(winter.opensOn, '2026-12-01');
	assert.equal(winter.closesOn, '2027-02-28');
	const events = [
		{ title: 'Weihnachten', season: 'christmas', door_number: 1, opens_on: '2026-12-01', points: 2 },
		{ title: 'Ostern', season: 'easter', door_number: 1, opens_on: '2026-04-03', points: 5 },
		{ title: 'Halloween', season: 'halloween', door_number: 1, opens_on: '2026-10-24', points: 10 }
	];
	assert.deepEqual(domain.sortSeasonalEvents(events).map(event => event.title), ['Ostern', 'Halloween', 'Weihnachten']);
	assert.deepEqual(domain.sortSeasonalEvents(events, 'points_desc').map(event => event.title), ['Halloween', 'Ostern', 'Weihnachten']);
	assert.deepEqual(domain.sortSeasonalEvents(events, 'title').map(event => event.title), ['Halloween', 'Ostern', 'Weihnachten']);
});
test('reads server timestamps as UTC', () => {
	assert.equal(domain.parseServerDate('2026-12-22 08:30:00').toISOString(), '2026-12-22T08:30:00.000Z');
	assert.equal(domain.parseServerDate('2026-03-29 01:05').toISOString(), '2026-03-29T01:05:00.000Z');
	assert.ok(Number.isNaN(domain.parseServerDate('kein Datum').getTime()));
});
