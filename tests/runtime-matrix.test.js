'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const load = () => import(path.join(__dirname, '..', 'scripts', 'ci', 'runtime-matrix.mjs').replaceAll('\\', '/').replace(/^([A-Za-z]):/, 'file:///$1:'));
const infoXml = fs.readFileSync(path.join(__dirname, '..', 'appinfo', 'info.xml'), 'utf8');

test('Matrix deckt jede freigegebene Nextcloud-Version aus info.xml ab', async () => {
	const { supportedRange, buildMatrix } = await load();
	const range = supportedRange(infoXml);
	const { include } = buildMatrix(range);
	for (let v = range.min; v <= range.max; v++) {
		assert.ok(include.some(e => e.nextcloud === String(v)), `Nextcloud ${v} fehlt in der Matrix`);
	}
	const newest = include.filter(e => e.nextcloud === String(range.max)).map(e => e.db).sort();
	assert.deepEqual(newest, ['mysql', 'pgsql', 'sqlite'], 'neueste Version mit allen drei Datenbanken');
	assert.ok(include.every(e => e.preview === false));
});

test('Matrix: neue max-version kommt automatisch dazu, Vorschau nur auf Wunsch', async () => {
	const { buildMatrix } = await load();
	const { include } = buildMatrix({ min: 33, max: 36 }, 37);
	assert.deepEqual(include.map(e => `${e.nextcloud}-${e.db}${e.preview ? '-vorschau' : ''}`), [
		'33-sqlite', '34-mysql', '35-mysql', '36-sqlite', '36-mysql', '36-pgsql', '37-sqlite-vorschau',
	]);
	assert.deepEqual(buildMatrix({ min: 35, max: 35 }).include.map(e => e.db), ['sqlite', 'mysql', 'pgsql']);
});

test('Matrix: kaputte Versionsangabe in info.xml fällt auf', async () => {
	const { supportedRange } = await load();
	assert.throws(() => supportedRange('<info></info>'), /fehlt/);
	assert.throws(() => supportedRange('<nextcloud min-version="36" max-version="35"/>'), /größer/);
});
