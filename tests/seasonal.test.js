'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const domainSource = fs.readFileSync(path.join(__dirname, '..', 'js', 'domain.js'), 'utf8');
const seasonalSource = fs.readFileSync(path.join(__dirname, '..', 'js', 'seasonal.js'), 'utf8');

// element.dataset wie im Browser: dataset.seasonalTheme <-> data-seasonal-theme
function fakeDataset(attributes) {
	const attr = (prop) => 'data-' + String(prop).replace(/[A-Z]/g, c => '-' + c.toLowerCase());
	return new Proxy({}, {
		get: (target, prop) => attributes[attr(prop)],
		set: (target, prop, value) => { attributes[attr(prop)] = String(value); return true; },
	});
}

// Minimaler DOM-Ersatz für decorate()
class FakeElement {
	constructor(tagName, classNames = []) {
		this.tagName = tagName;
		this.children = [];
		this.parent = null;
		this.attributes = {};
		this.dataset = fakeDataset(this.attributes);
		this._classes = new Set(classNames);
		this.style = { _props: {}, setProperty(key, value) { this._props[key] = value; } };
		this.innerHTML = '';
		const self = this;
		this.classList = {
			add(c) { self._classes.add(c); },
			contains(c) { return self._classes.has(c); }
		};
	}

	get className() { return Array.from(this._classes).join(' '); }
	set className(value) { this._classes = new Set(String(value).split(/\s+/).filter(Boolean)); }

	setAttribute(name, value) { this.attributes[name] = value; }
	getAttribute(name) { return this.attributes[name]; }

	appendChild(child) {
		this.children.push(child);
		child.parent = this;
		return child;
	}

	insertBefore(child, ref) {
		const index = ref ? this.children.indexOf(ref) : -1;
		this.children.splice(index === -1 ? 0 : index, 0, child);
		child.parent = this;
		return child;
	}

	remove() {
		if (!this.parent) return;
		const index = this.parent.children.indexOf(this);
		if (index !== -1) this.parent.children.splice(index, 1);
		this.parent = null;
	}

	querySelector(selectorList) {
		const selectors = selectorList.split(',').map(s => s.trim().replace(/^\./, ''));
		const matches = (el) => el._classes && selectors.some(c => el._classes.has(c));
		const dfs = (el) => {
			for (const child of el.children) {
				if (matches(child)) return child;
				const found = dfs(child);
				if (found) return found;
			}
			return null;
		};
		return dfs(this);
	}
}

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
	// Admin-Seite hat keinen Motiv-Kopf
	const HEADER_CLASS = {
		'rewardhub-app': 'rewardhub-header',
		'rewardhub-widget': 'rewardhub-widget-header',
		'rewardhub-personal': 'rewardhub-personal-header'
	};
	const roots = {};
	const headers = {};
	for (const id of ['rewardhub-app', 'rewardhub-widget', 'rewardhub-personal', 'rewardhub-admin']) {
		const root = new FakeElement('div', [id]);
		if (HEADER_CLASS[id]) {
			headers[id] = new FakeElement('div', [HEADER_CLASS[id]]);
			root.appendChild(headers[id]);
		}
		roots[id] = root;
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
			createElement: (tag) => new FakeElement(tag),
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
	return { roots, headers, calls, window };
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
	const attributes = {};
	const lateRoot = { attributes, dataset: fakeDataset(attributes), setAttribute(name, value) { attributes[name] = value; } };
	await window.RewardHubSeasonal.apply(lateRoot);
	assert.equal(lateRoot.attributes['data-seasonal-theme'], 'christmas');
	assert.equal(calls.length, 1);
});

test('decorates the header with SVG motifs', async () => {
	const { headers } = await loadSeasonalDesign({ enabled: true, themes: { christmas: true } }, '2026-12-12');
	const layer = headers['rewardhub-app'].children.find(c => c._classes.has('rh-season-decor'));
	assert.ok(layer, 'decor layer missing');
	assert.ok(layer.children.length > 0, 'no motifs');
	for (const deco of layer.children) {
		assert.ok(deco.innerHTML && deco.innerHTML.startsWith('<svg'), 'motif without SVG');
	}
	assert.equal(headers['rewardhub-app'].classList.contains('rh-has-season-decor'), true);
});

test('uses fewer motifs in the compact widget', async () => {
	const { headers } = await loadSeasonalDesign({ enabled: true, themes: { christmas: true } }, '2026-12-12');
	const appLayer = headers['rewardhub-app'].children.find(c => c._classes.has('rh-season-decor'));
	const widgetLayer = headers['rewardhub-widget'].children.find(c => c._classes.has('rh-season-decor'));
	assert.ok(widgetLayer.children.length < appLayer.children.length, 'widget should show fewer motifs');
});

test('replaces the motif layer when applied again', async () => {
	const { roots, headers, window } = await loadSeasonalDesign({ enabled: true, themes: { christmas: true } }, '2026-12-12');
	await window.RewardHubSeasonal.apply(roots['rewardhub-app']);
	const layers = headers['rewardhub-app'].children.filter(c => c._classes.has('rh-season-decor'));
	assert.equal(layers.length, 1, 'duplicate decor layer');
});

test('leaves the admin page without motifs', async () => {
	const { roots } = await loadSeasonalDesign({ enabled: true, themes: { christmas: true } }, '2026-12-12');
	assert.equal(roots['rewardhub-admin'].children.length, 0);
});

test('builds a stable decoration plan for every season', () => {
	const domainWindow = {};
	vm.runInNewContext(domainSource, { window: domainWindow, Date, Intl, Math, Object, String, Number });
	const domain = domainWindow.RewardHubDomain;

	for (const theme of domain.SEASONS) {
		for (const compact of [false, true]) {
			const plan = domain.getDecorationPlan(theme, compact);
			assert.ok(plan.length > 0, `${theme} (compact=${compact}) should place at least one motif`);
			for (const item of plan) {
				assert.ok(Number.isFinite(item.size) && item.size > 0, `${theme}: motif size must be a positive number`);
				assert.ok(['fall', 'ground', 'float', 'twinkle', 'fly', 'sun'].includes(item.mode), `${theme}: unknown animation mode "${item.mode}"`);
			}
			const again = domain.getDecorationPlan(theme, compact);
			assert.deepEqual(plan, again, `${theme} (compact=${compact}) must be deterministic across calls`);
		}
	}
});

test('renders a known SVG for every motif of every season', async () => {
	const datesByTheme = {
		spring: '2026-03-15',
		summer: '2026-07-01',
		autumn: '2026-09-15',
		winter: '2027-01-10',
		easter: '2026-04-05',
		halloween: '2026-10-28',
		christmas: '2026-12-12',
		silvester: '2026-12-29',
		newyear: '2027-01-03'
	};
	for (const [theme, dateString] of Object.entries(datesByTheme)) {
		const { roots, headers } = await loadSeasonalDesign({ enabled: true, themes: {} }, dateString);
		assert.equal(roots['rewardhub-app'].attributes['data-seasonal-theme'], theme, `${dateString} should resolve to ${theme}`);
		const layer = headers['rewardhub-app'].children.find(c => c._classes.has('rh-season-decor'));
		assert.ok(layer, `${theme}: decor layer should be inserted`);
		assert.ok(layer.children.length > 0, `${theme}: should place at least one motif`);
		for (const deco of layer.children) {
			assert.ok(deco.innerHTML && deco.innerHTML.startsWith('<svg'), `${theme}: motif without SVG`);
		}
	}
});
