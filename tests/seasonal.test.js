'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const domainSource = fs.readFileSync(path.join(__dirname, '..', 'js', 'domain.js'), 'utf8');
const seasonalSource = fs.readFileSync(path.join(__dirname, '..', 'js', 'seasonal.js'), 'utf8');

async function loadSeasonalDesign(settings, dateString) {
	const fixedTime = new Date(dateString + 'T12:00:00').getTime();
	class FixedDate extends Date {
		constructor(...args) {
			super(...(args.length ? args : [fixedTime]));
		}
		static now() {
			return fixedTime;
		}
	}
	const roots = {};
	const ids = ['rewardhub-app', 'rewardhub-widget', 'rewardhub-personal', 'rewardhub-admin'];
	for (const id of ids) {
		roots[id] = { attributes: {}, setAttribute(name, value) { this.attributes[name] = value; } };
	}
	const calls = [];
	const OC = { requestToken: 'test-token', generateUrl: (url) => url };
	const window = { OC };
	const context = {
		window,
		OC,
		Date: FixedDate,
		document: {
			readyState: 'complete',
			getElementById: (id) => roots[id] || null,
			querySelectorAll: (selector) => selector === '.rewardhub-widget' && roots['rewardhub-widget'] ? [roots['rewardhub-widget']] : [],
			addEventListener() {}
		},
		fetch: async (url, options) => {
			calls.push({ url, options });
			return { ok: true, json: async () => settings };
		}
	};
	vm.runInNewContext(domainSource, context);
	vm.runInNewContext(seasonalSource, context);
	await new Promise(resolve => setTimeout(resolve, 0));
	return { roots, calls, window };
}

test('applies the selected holiday theme to every RewardHub view', async () => {
	const { roots, calls } = await loadSeasonalDesign({ enabled: true, themes: { christmas: true } }, '2026-12-12');
	assert.equal(calls.length, 1);
	assert.equal(calls[0].url, '/apps/rewardhub/design/seasonal');
	assert.equal(calls[0].options.credentials, 'same-origin');
	assert.equal(calls[0].options.headers.requesttoken, 'test-token');
	for (const root of Object.values(roots)) assert.equal(root.attributes['data-seasonal-theme'], 'christmas');
});

test('falls back to the enabled regular season when the holiday is switched off', async () => {
	const { roots } = await loadSeasonalDesign({ enabled: true, themes: { christmas: false, winter: true } }, '2026-12-12');
	for (const root of Object.values(roots)) assert.equal(root.attributes['data-seasonal-theme'], 'winter');
});

test('does not apply themes when seasonal design is switched off', async () => {
	const { roots } = await loadSeasonalDesign({ enabled: false, themes: { christmas: true } }, '2026-12-12');
	for (const root of Object.values(roots)) assert.equal(root.attributes['data-seasonal-theme'], undefined);
});

test('applies the theme to a dashboard widget mounted later without a second request', async () => {
	const { calls, window } = await loadSeasonalDesign({ enabled: true, themes: { christmas: true } }, '2026-12-12');
	const lateRoot = { attributes: {}, setAttribute(name, value) { this.attributes[name] = value; } };
	await window.RewardHubSeasonal.apply(lateRoot);
	assert.equal(lateRoot.attributes['data-seasonal-theme'], 'christmas');
	assert.equal(calls.length, 1);
});
