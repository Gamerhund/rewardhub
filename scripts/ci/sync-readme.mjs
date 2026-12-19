// Hält README.md mit appinfo/info.xml im Gleichklang (Version, unterstützte Nextcloud-Versionen).
//   node scripts/ci/sync-readme.mjs          README anpassen
//   node scripts/ci/sync-readme.mjs --check  nur prüfen, Exit-Code 1 bei Abweichung
import fs from 'node:fs';

const check = process.argv.includes('--check');
const info = fs.readFileSync('appinfo/info.xml', 'utf8');
const version = info.match(/<version>([^<]+)<\/version>/)?.[1];
const nc = info.match(/<nextcloud\s+min-version="(\d+)"\s+max-version="(\d+)"/);
if (!version || !nc) {
	console.error('info.xml: <version> oder <nextcloud min-version max-version> fehlt');
	process.exit(2);
}
const ncRange = nc[1] === nc[2] ? nc[1] : `${nc[1]}--${nc[2]}`;

const readme = fs.readFileSync('README.md', 'utf8');
const synced = readme
	.replace(/badge\/Version-[^-)]+-green/, `badge/Version-${version}-green`)
	.replace(/badge\/Nextcloud-[\d-]+-0082C9/, `badge/Nextcloud-${ncRange}-0082C9`);

const changelog = fs.readFileSync('CHANGELOG.md', 'utf8');
const latest = changelog.match(/^## \[?(\d+\.\d+\.\d+)/m)?.[1];
const problems = [];
if (latest !== version) problems.push(`CHANGELOG.md: oberster Eintrag ist ${latest}, info.xml sagt ${version}`);

if (check) {
	if (synced !== readme) problems.push('README.md: Version oder Nextcloud-Versionen passen nicht zu info.xml');
	for (const p of problems) console.error(p);
	process.exit(problems.length ? 1 : 0);
}

if (synced !== readme) {
	fs.writeFileSync('README.md', synced);
	console.log(`README.md aktualisiert: Version ${version}, Nextcloud ${ncRange.replace('--', '–')}`);
} else {
	console.log('README.md ist aktuell.');
}
for (const p of problems) console.log(`::warning::${p}`);
