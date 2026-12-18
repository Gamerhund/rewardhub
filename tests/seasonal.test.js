'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const domainSource = fs.readFileSync(path.join(__dirname, '..', 'js', 'domain.js'), 'utf8');
const seasonalSource = fs.readFileSync(path.join(__dirname, '..', 'js', 'seasonal.js'), 'utf8');

// Minimaler DOM-Ersatz: nur, was decorate() in seasonal.js braucht (Klassen, Kinder,
// querySelector über '.klasse'-Listen, style.setProperty), damit die Motiv-Einhängung
// gegen echtes Verhalten geprüft werden kann statt nur gegen das data-seasonal-theme-Attribut.
class FakeElement {
	constructor(tagName, classNames = []) {
		this.tagName = tagName;
		this.children = [];
		this.parent = null;
		this.attributes = {};
		this._classes = new Set(classNames);
		this.style = { _props: {}, setProperty(key, value) { this._props[key] = value; } };
		this.innerHTML = '';
		const self = this;
		this.classList = {
			add(c) { self._classes.add(c); },
			contains(c) { return self._classes.has(c); }
		};
	}

	// seasonal.js sets `element.className = 'a b'` directly (not via classList.add), so this
	// accessor must mirror the browser and keep _classes in sync, or querySelector/contains
	// would silently never find anything the production code actually creates.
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
	// Kopfzeilen-Klasse je Ansicht, wie in templates/index.php, widget.php, personal.php.
	// rewardhub-admin bekommt bewusst keine: die Admin-Seite zeigt keine Motive.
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
	const lateRoot = { attributes: {}, setAttribute(name, value) { this.attributes[name] = value; } };
	await window.RewardHubSeasonal.apply(lateRoot);
	assert.equal(lateRoot.attributes['data-seasonal-theme'], 'christmas');
	assert.equal(calls.length, 1);
});

test('decorates every header with motifs that all exist in the registry (no silent gaps)', async () => {
	const { headers } = await loadSeasonalDesign({ enabled: true, themes: { christmas: true } }, '2026-12-12');
	const layer = headers['rewardhub-app'].children.find(c => c._classes.has('rh-season-decor'));
	assert.ok(layer, 'decor layer should be inserted into the header');
	assert.ok(layer.children.length > 0, 'christmas should produce at least one motif');
	for (const deco of layer.children) {
		assert.ok(deco.innerHTML && deco.innerHTML.startsWith('<svg'), 'every placed motif must resolve to real SVG markup, not be silently skipped');
	}
	assert.equal(headers['rewardhub-app'].classList.contains('rh-has-season-decor'), true);
});

test('gives the compact dashboard widget fewer and smaller motifs than the full-size header', async () => {
	const { headers } = await loadSeasonalDesign({ enabled: true, themes: { christmas: true } }, '2026-12-12');
	const appLayer = headers['rewardhub-app'].children.find(c => c._classes.has('rh-season-decor'));
	const widgetLayer = headers['rewardhub-widget'].children.find(c => c._classes.has('rh-season-decor'));
	assert.ok(widgetLayer.children.length < appLayer.children.length, 'the small dashboard tile should show fewer motifs than the full page');
});

test('clears old motifs instead of stacking a second layer when applied again', async () => {
	const { roots, headers, window } = await loadSeasonalDesign({ enabled: true, themes: { christmas: true } }, '2026-12-12');
	await window.RewardHubSeasonal.apply(roots['rewardhub-app']);
	const layers = headers['rewardhub-app'].children.filter(c => c._classes.has('rh-season-decor'));
	assert.equal(layers.length, 1, 'reapplying must replace the motif layer, not add a second one');
});

test('places no motifs on the admin page, which has no themed header', async () => {
	const { roots } = await loadSeasonalDesign({ enabled: true, themes: { christmas: true } }, '2026-12-12');
	// rewardhub-admin has no header child at all; decorate() must not throw when it finds nothing.
	assert.equal(roots['rewardhub-admin'].children.length, 0);
});

test('every season has a non-empty, deterministic decoration plan with valid fields', () => {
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

test('every season resolves all its motifs to real SVG markup when actually decorated', async () => {
	// One date per theme that domain.getThemeForDate() is known to pick for that theme,
	// so this exercises the real apply()->decorate() path end to end instead of just
	// domain.js's plan shape. Catches a motif name that exists in domain.js but was
	// renamed or forgotten in seasonal.js's MOTIFS registry.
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
			assert.ok(deco.innerHTML && deco.innerHTML.startsWith('<svg'), `${theme}: motif "${[...deco._classes].join(' ')}" must resolve to real SVG, not be silently skipped`);
		}
	}
});
