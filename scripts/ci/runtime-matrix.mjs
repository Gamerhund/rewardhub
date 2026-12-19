// Baut die Testmatrix für den Laufzeittest aus appinfo/info.xml, damit neue Nextcloud-Versionen
// automatisch mitgetestet werden, sobald max-version steigt:
//   älteste Version: SQLite, Versionen dazwischen: MariaDB, neueste: SQLite, MariaDB und PostgreSQL.
// Mit --preview kommt die nächste Hauptversion als Vorschau dazu, wenn es dafür schon ein Docker-Image gibt.
//
//   node scripts/ci/runtime-matrix.mjs [--preview]
import fs from 'node:fs';

export function supportedRange(infoXml) {
	const m = infoXml.match(/<nextcloud\s+min-version="(\d+)"\s+max-version="(\d+)"\s*\/>/);
	if (!m) throw new Error('<nextcloud min-version max-version> fehlt in info.xml');
	const min = Number(m[1]);
	const max = Number(m[2]);
	if (min > max) throw new Error(`min-version ${min} ist größer als max-version ${max}`);
	return { min, max };
}

export function buildMatrix({ min, max }, previewVersion = null) {
	const include = [];
	for (let v = min; v <= max; v++) {
		let dbs = ['mysql'];
		if (v === max) dbs = ['sqlite', 'mysql', 'pgsql'];
		else if (v === min) dbs = ['sqlite'];
		for (const db of dbs) include.push({ nextcloud: String(v), db, preview: false });
	}
	if (previewVersion) include.push({ nextcloud: String(previewVersion), db: 'sqlite', preview: true });
	return { include };
}

async function imageExists(version) {
	const url = `https://hub.docker.com/v2/repositories/library/nextcloud/tags/${version}-apache`;
	try {
		const res = await fetch(url, { signal: AbortSignal.timeout(15000) });
		return res.ok;
	} catch {
		return false;
	}
}

async function main() {
	const range = supportedRange(fs.readFileSync('appinfo/info.xml', 'utf8'));
	const preview = process.argv.includes('--preview') && await imageExists(range.max + 1) ? range.max + 1 : null;
	const matrix = JSON.stringify(buildMatrix(range, preview));
	console.log(matrix);
	if (process.env.GITHUB_OUTPUT) fs.appendFileSync(process.env.GITHUB_OUTPUT, `matrix=${matrix}\n`);
}

if (process.argv[1]?.endsWith('runtime-matrix.mjs')) {
	await main();
}
