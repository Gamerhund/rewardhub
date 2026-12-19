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
	const service = read('lib/Service/RewardService.php');
	for (const m of service.matchAll(/function (\w+)\([^)]*\$limit\b[^)]*\)/g)) {
		assert.match(m[0], /int \$limit/, `${m[1]}: $limit muss als int typisiert sein`);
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

test('RewardsController: Rechte und CSRF wie vorgesehen', () => {
	const text = read('lib/Controller/RewardsController.php');
	const adminOnly = new Set(['awardPoints', 'deductPoints', 'admin']);
	const pages = new Set(['index', 'widget', 'admin']);
	for (const m of publicMethods(text)) {
		const noAdmin = m.attrs.includes('#[NoAdminRequired]');
		const noCsrf = m.attrs.includes('#[NoCSRFRequired]');
		assert.equal(noAdmin, !adminOnly.has(m.name), `${m.name}: NoAdminRequired falsch gesetzt`);
		assert.equal(noCsrf, pages.has(m.name), `${m.name}: NoCSRFRequired nur für Seitenaufrufe`);
	}
	for (const name of ['awardPoints', 'deductPoints']) {
		const body = text.slice(text.indexOf(`function ${name}(`), text.indexOf(`function ${name}(`) + 400);
		assert.match(body, /isAdmin\(/, `${name} prüft isAdmin() nicht`);
	}
});

test('AdminController: jede Aktion prüft checkAdmin() und lockert keine Rechte', () => {
	const text = read('lib/Controller/AdminController.php');
	assert.doesNotMatch(text, /#\[(NoAdminRequired|NoCSRFRequired|PublicPage)\]/);
	for (const m of publicMethods(text)) {
		const body = text.slice(m.index, m.index + 250);
		assert.match(body, /if \(!\$this->checkAdmin\(\)\)/, `${m.name} prüft checkAdmin() nicht als Erstes`);
	}
});

test('routes.php zeigt nur auf vorhandene Controller-Methoden', () => {
	const routes = read('appinfo/routes.php');
	const controllers = {
		Rewards: read('lib/Controller/RewardsController.php'),
		Admin: read('lib/Controller/AdminController.php')
	};
	for (const m of routes.matchAll(/'name'\s*=>\s*'(\w+)#(\w+)'/g)) {
		assert.ok(controllers[m[1]], `unbekannter Controller ${m[1]}`);
		assert.match(controllers[m[1]], new RegExp(`public function ${m[2]}\\(`), `${m[1]}#${m[2]} fehlt`);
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
