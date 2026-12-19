'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const root = path.join(__dirname, '..');

function files(dir, ext) {
	const out = [];
	for (const entry of fs.readdirSync(path.join(root, dir), { withFileTypes: true })) {
		const rel = path.join(dir, entry.name);
		if (entry.isDirectory()) out.push(...files(rel, ext));
		else if (rel.endsWith(ext)) out.push(rel);
	}
	return out;
}

const read = (rel) => fs.readFileSync(path.join(root, rel), 'utf8');
const lineOf = (text, index) => text.slice(0, index).split('\n').length;

function findAll(rel, text, regex) {
	const hits = [];
	for (const m of text.matchAll(regex)) hits.push(`${rel}:${lineOf(text, m.index)} ${m[0].trim()}`);
	return hits;
}

const phpFiles = [...files('lib', '.php'), ...files('templates', '.php'), ...files('appinfo', '.php')];
const jsFiles = files('js', '.js');

test('PHP: keine Shell-, eval- oder unserialize-Aufrufe', () => {
	const bad = /\b(eval|exec|shell_exec|system|passthru|popen|proc_open|unserialize|assert)\s*\(/g;
	const hits = phpFiles.flatMap(rel => findAll(rel, read(rel), bad));
	assert.deepEqual(hits, []);
});

test('PHP: keine Superglobals, Eingaben nur über den Controller', () => {
	const hits = phpFiles.flatMap(rel => findAll(rel, read(rel), /\$_(GET|POST|REQUEST|COOKIE|SERVER|FILES)\b/g));
	assert.deepEqual(hits, []);
});

test('PHP: SQL nur mit Platzhaltern, Ausnahme LIMIT mit int', () => {
	const hits = [];
	for (const rel of phpFiles) {
		const text = read(rel);
		for (const m of text.matchAll(/->(prepare|executeQuery|executeStatement)\(\s*(['"])(?:(?!\2).)*\2\s*\.\s*\$(\w+)/g)) {
			if (m[3] !== 'limit') hits.push(`${rel}:${lineOf(text, m.index)} ${m[0]}`);
		}
	}
	assert.deepEqual(hits, []);
	for (const rel of files('lib/Service', '.php')) {
		for (const m of read(rel).matchAll(/function (\w+)\([^)]*\$limit\b[^)]*\)/g)) {
			assert.match(m[0], /int \$limit/, `${rel} ${m[1]}: $limit muss als int typisiert sein`);
		}
	}
});

test('PHP: Spalte user in SQL maskiert (reserviertes Wort in PostgreSQL)', () => {
	const hits = [];
	for (const rel of phpFiles) {
		const text = read(rel);
		for (const m of text.matchAll(/->prepare\(\s*(['"])((?:(?!\1)[\s\S])*)\1/g)) {
			if (/(?<![\w`$])(?:\w+\.)?user(?![\w`])/.test(m[2])) hits.push(`${rel}:${lineOf(text, m.index)}`);
		}
	}
	assert.deepEqual(hits, []);
});

test('Templates geben nichts ungefiltert aus', () => {
	const hits = files('templates', '.php').flatMap(rel => findAll(rel, read(rel), /<\?=|print_unescaped|echo\s+\$/g));
	assert.deepEqual(hits, []);
});

function publicMethods(text) {
	const methods = [];
	const re = /((?:\s*#\[[^\]]+\]\s*)*)\s*public function (\w+)\(/g;
	for (const m of text.matchAll(re)) {
		if (m[2] === '__construct') continue;
		methods.push({ name: m[2], attrs: m[1], index: m.index });
	}
	return methods;
}

const controllerFiles = files('lib/Controller', '.php');
const controllerName = (rel) => path.basename(rel, '.php').replace(/Controller$/, '');
const isAdminController = (rel) => controllerName(rel).startsWith('Admin');

test('Controller für Mitarbeiter: Rechte und CSRF wie vorgesehen', () => {
	const adminOnly = new Set(['awardPoints', 'deductPoints', 'admin']);
	const pages = new Set(['index', 'widget', 'admin']);
	for (const rel of controllerFiles.filter(f => !isAdminController(f))) {
		const text = read(rel);
		assert.match(text, /extends Controller \{/, `${rel}: muss von Controller erben`);
		for (const m of publicMethods(text)) {
			const noAdmin = m.attrs.includes('#[NoAdminRequired]');
			const noCsrf = m.attrs.includes('#[NoCSRFRequired]');
			assert.doesNotMatch(m.attrs, /PublicPage/, `${rel} ${m.name}: PublicPage ist nicht erlaubt`);
			assert.equal(noAdmin, !adminOnly.has(m.name), `${rel} ${m.name}: NoAdminRequired falsch gesetzt`);
			assert.equal(noCsrf, pages.has(m.name), `${rel} ${m.name}: NoCSRFRequired nur für Seitenaufrufe`);
			if (m.name === 'awardPoints' || m.name === 'deductPoints') {
				assert.match(text.slice(m.index, m.index + 400), /isAdmin\(/, `${m.name} prüft isAdmin() nicht`);
			}
		}
	}
});

test('Admin-Controller: jede Aktion prüft checkAdmin() und lockert keine Rechte', () => {
	const admin = controllerFiles.filter(isAdminController);
	assert.ok(admin.length >= 2, 'keine Admin-Controller gefunden');
	for (const rel of admin) {
		const text = read(rel);
		assert.doesNotMatch(text, /#\[(NoAdminRequired|NoCSRFRequired|PublicPage)\]/, `${rel}: gelockerte Rechte`);
		if (rel.endsWith('AdminBaseController.php')) {
			assert.match(text, /abstract class AdminBaseController/);
			assert.match(text, /function checkAdmin\(\): bool \{[^}]*isAdmin\(/, 'checkAdmin() muss isAdmin() prüfen');
			assert.deepEqual(publicMethods(text), [], 'Basisklasse darf keine Aktionen haben');
			continue;
		}
		assert.match(text, /extends AdminBaseController \{/, `${rel}: muss von AdminBaseController erben`);
		for (const m of publicMethods(text)) {
			const body = text.slice(m.index, m.index + 250);
			assert.match(body, /if \(!\$this->checkAdmin\(\)\)/, `${rel} ${m.name} prüft checkAdmin() nicht als Erstes`);
		}
	}
});

test('routes.php zeigt nur auf vorhandene Controller-Methoden, /admin nur auf Admin-Aktionen', () => {
	const routes = read('appinfo/routes.php');
	const controllers = Object.fromEntries(controllerFiles.map(rel => [controllerName(rel), read(rel)]));
	for (const m of routes.matchAll(/'name'\s*=>\s*'(\w+)#(\w+)',\s*'url'\s*=>\s*'([^']+)'/g)) {
		const [, controller, method, url] = m;
		assert.ok(controllers[controller], `unbekannter Controller ${controller}`);
		assert.match(controllers[controller], new RegExp(`public function ${method}\\(`), `${controller}#${method} fehlt`);
		if (url.startsWith('/admin')) {
			const allowed = controller.startsWith('Admin') || controller === 'Points' || `${controller}#${method}` === 'Page#admin';
			assert.ok(allowed, `${url} zeigt auf ${controller}#${method}, das ist keine Admin-Aktion`);
		}
	}
});

test('JS: kein eval, new Function oder document.write', () => {
	const hits = jsFiles.flatMap(rel => findAll(rel, read(rel), /\beval\s*\(|new Function\s*\(|document\.write\s*\(/g));
	assert.deepEqual(hits, []);
});

test('JS: jeder fetch() schickt den CSRF-Token mit', () => {
	const hits = [];
	for (const rel of jsFiles) {
		const text = read(rel);
		for (const m of text.matchAll(/(?<![\w.])fetch\(/g)) {
			const before = text.slice(Math.max(0, m.index - 200), m.index);
			if (/function rhFetch\(/.test(before)) continue;
			if (!/requesttoken/.test(text.slice(m.index, m.index + 300))) hits.push(`${rel}:${lineOf(text, m.index)}`);
		}
	}
	assert.deepEqual(hits, []);
});

// Liefert alle ${...}-Ausdrücke eines Template-Strings, auch verschachtelte.
function interpolations(text, start) {
	const exprs = [];
	let i = start;
	function template() {
		while (i < text.length) {
			const c = text[i];
			if (c === '\\') { i += 2; continue; }
			if (c === '`') { i++; return; }
			if (c === '$' && text[i + 1] === '{') {
				i += 2;
				const from = i;
				expression();
				exprs.push(text.slice(from, i - 1));
				continue;
			}
			i++;
		}
	}
	function expression() {
		let depth = 1;
		while (i < text.length && depth > 0) {
			const c = text[i];
			if (c === '`') { i++; template(); continue; }
			if (c === "'" || c === '"') {
				const q = c;
				i++;
				while (i < text.length && text[i] !== q) i += text[i] === '\\' ? 2 : 1;
				i++;
				continue;
			}
			if (c === '{') depth++;
			if (c === '}') depth--;
			i++;
		}
	}
	template();
	return exprs;
}

test('JS: Nutzertexte in innerHTML laufen über escapeHtml()', () => {
	const userFields = /\.(name|title|description|reward|user|reason|comment|displayName|season_label|claimed_at|uid|error|prize|level)\b/;
	const hits = [];
	for (const rel of jsFiles) {
		const text = read(rel);
		for (const m of text.matchAll(/\.innerHTML\s*\+?=\s*`/g)) {
			for (const expr of interpolations(text, m.index + m[0].length)) {
				// verschachtelte Templates werden einzeln geprüft, die Bedingung vor ? ist keine Ausgabe
				const raw = expr
					.replace(/`(?:[^`\\]|\\.)*`/g, '')
					.replace(/escapeHtml\((?:[^()]|\([^()]*\))*\)/g, '')
					.replace(/^[^?:]*\?/, '');
				if (userFields.test(raw)) hits.push(`${rel}:${lineOf(text, m.index)} \${${expr.trim()}}`);
			}
		}
	}
	assert.deepEqual(hits, []);
});
