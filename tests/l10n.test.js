'use strict';

// Prüft die Sprachdateien in l10n/: Jeder Text aus dem Code ist übersetzt, keine Leichen,
// Platzhalter stimmen. Englisch ist die Quellsprache und braucht keine Datei.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const root = path.join(__dirname, '..');
const read = (rel) => fs.readFileSync(path.join(root, rel), 'utf8');

function files(dir, ext) {
	const out = [];
	for (const entry of fs.readdirSync(path.join(root, dir), { withFileTypes: true })) {
		const rel = path.join(dir, entry.name);
		if (entry.isDirectory()) out.push(...files(rel, ext));
		else if (rel.endsWith(ext)) out.push(rel);
	}
	return out;
}

const unquote = (s) => s.replace(/\\(['\\])/g, '$1');
const STR = String.raw`'((?:[^'\\]|\\.)*)'`;

function usedKeys() {
	const keys = new Map();
	const add = (key, where) => { if (!keys.has(key)) keys.set(key, where); };

	for (const rel of files('js', '.js')) {
		const text = read(rel);
		const fn = rel.endsWith('l10n.js') ? String.raw`\b(?:rhT|t)\(\s*` : String.raw`\brhT\(\s*`;
		for (const m of text.matchAll(new RegExp(fn + STR, 'g'))) add(unquote(m[1]), rel);
		for (const m of text.matchAll(new RegExp(String.raw`\brhN\(\s*` + STR + String.raw`\s*,\s*` + STR, 'g'))) {
			add(`_${unquote(m[1])}_::_${unquote(m[2])}_`, rel);
		}
	}
	for (const rel of [...files('lib', '.php'), ...files('templates', '.php')]) {
		const text = read(rel);
		for (const m of text.matchAll(new RegExp(String.raw`->t\(\s*` + STR, 'g'))) add(unquote(m[1]), rel);
	}
	// Startdaten werden beim Installieren übersetzt (InstallDefaults::translate).
	const defaults = read('lib/Migration/InstallDefaults.php');
	for (const block of defaults.matchAll(/private const (LEVELS|REWARDS|PRIZES|BADGES) = \[([\s\S]*?)\n\s*\];/g)) {
		for (const m of block[2].matchAll(new RegExp(STR, 'g'))) {
			if (!/^[a-z]+_[a-z_]+$/.test(m[1])) add(unquote(m[1]), 'lib/Migration/InstallDefaults.php');
		}
	}
	return keys;
}

const languages = fs.readdirSync(path.join(root, 'l10n')).filter(f => f.endsWith('.json'));

function placeholders(text) {
	return [...String(text).replace(/%%/g, '').matchAll(/\{\w+\}|%(?:\d+\$)?s|%n/g)].map(m => m[0]).sort();
}

test('l10n: mindestens Deutsch vorhanden, keine en.json', () => {
	assert.ok(languages.includes('de.json'));
	assert.ok(!languages.includes('en.json'), 'Englisch ist die Quellsprache, en.json wird nicht gebraucht');
});

for (const file of languages) {
	const data = JSON.parse(read(path.join('l10n', file)));
	const translations = data.translations || {};

	test(`l10n/${file}: Aufbau`, () => {
		assert.equal(typeof data.pluralForm, 'string');
		assert.match(data.pluralForm, /nplurals=\d+;\s*plural=/);
		for (const [key, value] of Object.entries(translations)) {
			if (key.startsWith('_') && key.includes('_::_')) {
				assert.ok(Array.isArray(value) && value.every(v => typeof v === 'string' && v !== ''), `Pluralform ${key}`);
			} else {
				assert.equal(typeof value, 'string', key);
				assert.notEqual(value, '', `leere Übersetzung: ${key}`);
			}
		}
	});

	test(`l10n/${file}: jeder Text aus dem Code ist übersetzt`, () => {
		const missing = [...usedKeys()].filter(([key]) => !(key in translations)).map(([key, where]) => `${where}: ${key}`);
		assert.deepEqual(missing, []);
	});

	test(`l10n/${file}: keine ungenutzten Einträge`, () => {
		const used = usedKeys();
		assert.deepEqual(Object.keys(translations).filter(key => !used.has(key)), []);
	});

	test(`l10n/${file}: Platzhalter stimmen überein`, () => {
		const wrong = [];
		for (const [key, value] of Object.entries(translations)) {
			const source = key.startsWith('_') && key.includes('_::_') ? key.split('_::_')[1] : key;
			for (const v of Array.isArray(value) ? value : [value]) {
				if (placeholders(v).join() !== placeholders(source).join()) wrong.push(`${key} -> ${v}`);
			}
		}
		assert.deepEqual(wrong, []);
	});
}

test('l10n: PHP-Texte ohne einzelnes % (Nextcloud jagt sie durch vsprintf)', () => {
	const bad = [];
	const loose = /%(?!%|s|d|n|\d+\$[sd])/;
	for (const rel of [...files('lib', '.php'), ...files('templates', '.php')]) {
		for (const m of read(rel).matchAll(new RegExp(String.raw`->t\(\s*` + STR, 'g'))) {
			const key = unquote(m[1]).replace(/%%/g, '');
			if (loose.test(key)) bad.push(`${rel}: ${m[1]}`);
			for (const file of languages) {
				const value = JSON.parse(read(path.join('l10n', file))).translations[unquote(m[1])];
				if (typeof value === 'string' && loose.test(value.replace(/%%/g, ''))) bad.push(`l10n/${file}: ${value}`);
			}
		}
	}
	assert.deepEqual(bad, []);
});

function withoutHtmlComments(line) {
	let rest = line;
	let start = rest.indexOf('<!--');
	while (start !== -1) {
		const end = rest.indexOf('-->', start + 4);
		if (end === -1) break;
		rest = rest.slice(0, start) + ' ' + rest.slice(end + 3);
		start = rest.indexOf('<!--', start);
	}
	return rest;
}

test('l10n: keine deutschen Texte mehr direkt im Code', () => {
	const hits = [];
	const umlaut = /[äöüÄÖÜß]/;
	for (const rel of [...files('js', '.js'), ...files('templates', '.php')]) {
		read(rel).split(/\r?\n/).forEach((line, i) => {
			const code = withoutHtmlComments(line.replace(/\/\/.*$/, ''));
			if (umlaut.test(code)) hits.push(`${rel}:${i + 1} ${line.trim()}`);
		});
	}
	assert.deepEqual(hits, []);
});
