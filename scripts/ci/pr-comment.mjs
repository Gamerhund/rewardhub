// Fasst Test- oder Laufzeitergebnisse als Markdown zusammen, schreibt sie in die Job-Zusammenfassung
// und bei Pull Requests als Kommentar (wird bei jedem Lauf aktualisiert, nicht neu gepostet).
//
//   node scripts/ci/pr-comment.mjs tests test-report.json
//   node scripts/ci/pr-comment.mjs runtime runtime-results/
//
// Im Modus "tests" werden zusätzlich die Labels risk:* und type:* anhand der geänderten Dateien gesetzt.
import fs from 'node:fs';
import path from 'node:path';

const [mode, input] = process.argv.slice(2);
const { GITHUB_TOKEN, GITHUB_REPOSITORY, PR_NUMBER, GITHUB_STEP_SUMMARY, GITHUB_EVENT_NAME } = process.env;

const MARKERS = {
	tests: '<!-- rewardhub-tests -->',
	runtime: '<!-- rewardhub-runtime -->',
	preview: '<!-- rewardhub-nextcloud-preview -->',
};

const CATEGORIES = {
	'security-rules.test.js': ['🔒 Sicherheitsregeln', 'Rechte, CSRF, SQL, Escaping, gefährliche Aufrufe'],
	'domain.test.js': ['🧮 Fachlogik', 'Saisons, Feiertage, Motiv-Plan'],
	'seasonal.test.js': ['🎨 Saison-Design', 'Motive im Kopfbereich'],
	'l10n.test.js': ['🌍 Sprachen', 'Jeder Text übersetzt, keine Leichen, Platzhalter'],
	'runtime-matrix.test.js': ['🧪 Versionsmatrix', 'Nextcloud-Versionen aus info.xml'],
};

const LABELS = {
	'risk: high': 'd73a4a',
	'risk: medium': 'fbca04',
	'risk: low': '0e8a16',
	'type: feature': '0366d6',
	'type: update': '5319e7',
	'type: docs': '0075ca',
	'type: chore': 'cfd3d7',
	'type: other': 'ededed',
};

// Grobe Einschätzung für das Label, ersetzt nicht die Sicherheitstests.
const RISKY_PATCH = [
	/\b(exec|shell_exec|system|passthru|proc_open|popen|eval|unserialize)\s*\(/,
	/\$_(GET|POST|REQUEST|COOKIE|SERVER)\b/,
	/NoCSRFRequired|PublicPage|NoAdminRequired/,
	/\.innerHTML\s*=/,
	/new Function\(|document\.write/,
];
const HIGH_RISK_FILES = [/^lib\/Migration\//, /^lib\/Controller\//, /^appinfo\/(routes\.php|info\.xml)$/, /^\.github\/workflows\//];

function escapeCell(text) {
	return String(text ?? '').replace(/\\/g, '\\\\').replace(/\|/g, '\\|').replace(/\r?\n/g, ' ').slice(0, 300);
}

function testsMarkdown(report) {
	const { total, failed } = report.summary;
	let md = `${MARKERS.tests}\n## 🏆 RewardHub – Tests\n\n`;
	md += failed === 0
		? `✅ **Alle ${total} Tests bestanden.**\n\n`
		: `❌ **${failed} von ${total} Tests fehlgeschlagen** – bitte vor dem Merge beheben.\n\n`;

	md += '| Bereich | Prüft | Status |\n|---|---|---|\n';
	const files = [...new Set([...Object.keys(CATEGORIES), ...report.tests.map(t => t.file)])];
	for (const file of files) {
		const tests = report.tests.filter(t => t.file === file);
		const [label, desc] = CATEGORIES[file] ?? [file, ''];
		const bad = tests.filter(t => t.outcome === 'failed').length;
		const status = tests.length === 0 ? '⚪ keine Tests' : bad === 0 ? `✅ ${tests.length}/${tests.length}` : `❌ ${tests.length - bad}/${tests.length}`;
		md += `| ${label} | ${desc} | ${status} |\n`;
	}

	const failures = report.tests.filter(t => t.outcome === 'failed');
	if (failures.length) {
		md += '\n### Fehlgeschlagen\n\n';
		for (const t of failures) {
			md += `<details><summary><code>${t.file}</code> – ${escapeCell(t.name)}</summary>\n\n\`\`\`\n${t.message}\n\`\`\`\n</details>\n`;
		}
	}
	md += '\nLokal: `node --test tests/*.test.js`\n';
	return md;
}

function readRuns(dir) {
	const runs = fs.existsSync(dir)
		? fs.readdirSync(dir).filter(f => f.endsWith('.json')).map(f => JSON.parse(fs.readFileSync(path.join(dir, f), 'utf8')))
		: [];
	return runs.sort((a, b) => `${a.nextcloud}${a.db}`.localeCompare(`${b.nextcloud}${b.db}`));
}

const isOk = (run) => run.checks.every(c => c.ok);

// Vorschau = nächste Nextcloud-Version, die in info.xml noch nicht freigegeben ist
function previewMarkdown(previews) {
	let md = `${MARKERS.preview}\n`;
	for (const r of previews) {
		const major = r.nextcloud.split('.')[0];
		const bad = r.checks.filter(c => !c.ok);
		md += `Nextcloud **${r.nextcloud}** ist als Docker-Image erschienen. RewardHub ${r.app_version} wurde dagegen getestet (${r.db}):\n\n`;
		md += bad.length === 0
			? `✅ **Alle ${r.checks.length} Prüfungen bestanden.** Zum Freigeben in \`appinfo/info.xml\` \`max-version="${major}"\` setzen; der Laufzeittest nimmt die Version dann automatisch in die Matrix.\n`
			: `❌ **${bad.length} von ${r.checks.length} Prüfungen fehlgeschlagen**, vor dem Freigeben anpassen:\n\n${bad.map(c => `- ${escapeCell(c.name)} – ${escapeCell(c.detail)}`).join('\n')}\n`;
	}
	return md;
}

function runtimeMarkdown(dir) {
	const all = readRuns(dir);
	const runs = all.filter(r => !r.preview);
	const previews = all.filter(r => r.preview);

	let md = `${MARKERS.runtime}\n## 🚀 RewardHub – Laufzeittest in Nextcloud\n\n`;
	if (runs.length === 0) {
		return md + '⚠️ Keine Ergebnisse – die Testläufe sind vorher abgebrochen. Details im Actions-Log.\n';
	}

	const failedRuns = runs.filter(r => !isOk(r));
	md += failedRuns.length === 0
		? `✅ **App ${runs[0].app_version} läuft auf allen ${runs.length} Kombinationen.**\n\n`
		: `❌ **${failedRuns.length} von ${runs.length} Kombinationen mit Fehlern.**\n\n`;

	md += '| Nextcloud | Datenbank | Ergebnis |\n|---|---|---|\n';
	for (const r of runs) {
		const bad = r.checks.filter(c => !c.ok).length;
		md += `| ${r.nextcloud} | ${r.db} | ${bad === 0 ? '✅' : '❌'} ${r.checks.length - bad}/${r.checks.length} |\n`;
	}

	const names = [...new Set(runs.flatMap(r => r.checks.map(c => c.name)))];
	md += '\n<details><summary>Alle Prüfungen</summary>\n\n';
	md += `| Prüfung | ${runs.map(r => `${r.nextcloud.split('.')[0]} · ${r.db}`).join(' | ')} |\n`;
	md += `|---|${runs.map(() => ':---:').join('|')}|\n`;
	for (const name of names) {
		md += `| ${escapeCell(name)} | ${runs.map(r => {
			const c = r.checks.find(x => x.name === name);
			return c ? (c.ok ? '✅' : '❌') : '–';
		}).join(' | ')} |\n`;
	}
	md += '\n</details>\n';

	const problems = runs.flatMap(r => r.checks.filter(c => !c.ok).map(c => `- **${r.nextcloud} · ${r.db}:** ${escapeCell(c.name)} – ${escapeCell(c.detail)}`));
	if (problems.length) md += '\n### Fehler\n\n' + problems.join('\n') + '\n';
	if (previews.length) md += '\n### Vorschau\n\n' + previewMarkdown(previews).replace(MARKERS.preview + '\n', '');
	md += '\nLokal: `bash scripts/ci/runtime-test.sh 35 sqlite ergebnis.json`\n';
	return md;
}

// Wöchentlicher Lauf: gibt es eine neue Nextcloud-Version, steht das Ergebnis in einem Issue.
async function reportPreviewIssue(repo, dir) {
	const previews = readRuns(dir).filter(r => r.preview);
	if (previews.length === 0) return;
	const major = previews[0].nextcloud.split('.')[0];
	const title = `Nextcloud ${major} ist erschienen`;
	const body = previewMarkdown(previews);
	const open = await paginate(`/repos/${repo}/issues?state=open`);
	const existing = open.find(i => !i.pull_request && i.body?.includes(MARKERS.preview));
	if (existing) await gh('PATCH', `/repos/${repo}/issues/${existing.number}`, { title, body });
	else await gh('POST', `/repos/${repo}/issues`, { title, body });
	console.log(`Issue: ${title}`);
}

async function gh(method, url, body) {
	const res = await fetch(`https://api.github.com${url}`, {
		method,
		headers: {
			Authorization: `Bearer ${GITHUB_TOKEN}`,
			Accept: 'application/vnd.github+json',
			'X-GitHub-Api-Version': '2022-11-28',
			...(body ? { 'Content-Type': 'application/json' } : {}),
		},
		body: body ? JSON.stringify(body) : undefined,
	});
	if (!res.ok && res.status !== 422) {
		throw new Error(`${method} ${url}: HTTP ${res.status} ${await res.text()}`);
	}
	return res.status === 204 ? null : res.json();
}

async function paginate(url) {
	const all = [];
	for (let page = 1; page < 20; page++) {
		const items = await gh('GET', `${url}${url.includes('?') ? '&' : '?'}per_page=100&page=${page}`);
		all.push(...items);
		if (items.length < 100) break;
	}
	return all;
}

async function upsertComment(repo, pr, marker, body) {
	const comments = await paginate(`/repos/${repo}/issues/${pr}/comments`);
	const existing = comments.find(c => c.body?.includes(marker) && c.user?.type === 'Bot');
	if (existing) {
		await gh('PATCH', `/repos/${repo}/issues/comments/${existing.id}`, { body });
	} else {
		await gh('POST', `/repos/${repo}/issues/${pr}/comments`, { body });
	}
}

function classify(files, testsFailed) {
	const names = files.map(f => f.filename);
	const code = names.filter(n => /^(lib|js|css|templates|appinfo|img|l10n)\//.test(n));
	const docsOnly = names.every(n => /\.md$/i.test(n) || n === 'LICENSE');
	const choreOnly = names.every(n => /^(\.github|scripts|tests)\//.test(n) || /^\.(gitignore|gitattributes|nextcloudignore|sonarcloud\.properties)$/.test(n));

	let type = 'type: other';
	if (docsOnly) type = 'type: docs';
	else if (choreOnly) type = 'type: chore';
	else if (code.length) type = files.some(f => f.status === 'added' && /^(lib|js|templates)\//.test(f.filename)) ? 'type: feature' : 'type: update';

	let risk = 'risk: low';
	if (code.length || names.some(n => n.startsWith('.github/workflows/'))) risk = 'risk: medium';
	const riskyPatch = files.some(f => (f.patch ?? '').split('\n').some(l => l.startsWith('+') && RISKY_PATCH.some(p => p.test(l))));
	if (testsFailed || riskyPatch || names.some(n => HIGH_RISK_FILES.some(p => p.test(n)))) risk = 'risk: high';
	return [risk, type];
}

async function setLabels(repo, pr, wanted) {
	const existing = new Set((await paginate(`/repos/${repo}/labels`)).map(l => l.name));
	for (const name of wanted) {
		if (!existing.has(name)) await gh('POST', `/repos/${repo}/labels`, { name, color: LABELS[name] });
	}
	const current = (await gh('GET', `/repos/${repo}/issues/${pr}`)).labels.map(l => l.name);
	for (const name of current) {
		if (/^(risk|type): /.test(name) && !wanted.includes(name)) {
			await gh('DELETE', `/repos/${repo}/issues/${pr}/labels/${encodeURIComponent(name)}`);
		}
	}
	await gh('POST', `/repos/${repo}/issues/${pr}/labels`, { labels: wanted });
}

async function main() {
	let body;
	let testsFailed = false;
	if (mode === 'tests') {
		const report = fs.existsSync(input)
			? JSON.parse(fs.readFileSync(input, 'utf8'))
			: { summary: { total: 0, failed: 1 }, tests: [{ file: '-', name: 'Testlauf', outcome: 'failed', message: 'test-report.json fehlt' }] };
		testsFailed = report.summary.failed > 0;
		body = testsMarkdown(report);
	} else if (mode === 'runtime') {
		body = runtimeMarkdown(input);
	} else {
		console.error('Aufruf: pr-comment.mjs <tests|runtime> <eingabe>');
		process.exit(2);
	}

	if (GITHUB_STEP_SUMMARY) fs.appendFileSync(GITHUB_STEP_SUMMARY, body + '\n');
	else console.log(body);

	if (mode === 'runtime' && !PR_NUMBER && GITHUB_TOKEN && GITHUB_REPOSITORY && GITHUB_EVENT_NAME !== 'pull_request') {
		try {
			await reportPreviewIssue(GITHUB_REPOSITORY, input);
		} catch (err) {
			console.warn(`Issue zur neuen Nextcloud-Version nicht angelegt: ${err.message}`);
		}
	}
	if (!PR_NUMBER || !GITHUB_TOKEN || !GITHUB_REPOSITORY) return;
	try {
		await upsertComment(GITHUB_REPOSITORY, PR_NUMBER, MARKERS[mode], body);
		if (mode === 'tests') {
			const files = await paginate(`/repos/${GITHUB_REPOSITORY}/pulls/${PR_NUMBER}/files`);
			const labels = classify(files, testsFailed);
			await setLabels(GITHUB_REPOSITORY, PR_NUMBER, labels);
			console.log(`Labels: ${labels.join(', ')}`);
		}
	} catch (err) {
		// PRs aus Forks bekommen nur ein Lese-Token; dann bleibt es bei der Job-Zusammenfassung.
		console.log(`::warning::PR-Kommentar nicht möglich: ${err.message}`);
	}
}

main();
