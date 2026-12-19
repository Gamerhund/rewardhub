// Reporter für node --test: schreibt alle Testergebnisse als JSON, Grundlage für den PR-Kommentar.
// node --test --test-reporter=spec --test-reporter-destination=stdout \
//   --test-reporter=./scripts/ci/test-reporter.mjs --test-reporter-destination=test-report.json tests/*.test.js
import path from 'node:path';

export default async function* reporter(source) {
	const tests = [];
	for await (const event of source) {
		if (event.type !== 'test:pass' && event.type !== 'test:fail') continue;
		const data = event.data;
		if (data.details?.type === 'suite') continue;
		const error = data.details?.error;
		tests.push({
			file: data.file ? path.basename(data.file) : '',
			name: data.name,
			outcome: event.type === 'test:pass' ? (data.skip ? 'skipped' : 'passed') : 'failed',
			message: error ? String(error.cause?.message ?? error.message ?? error).split('\n').slice(0, 6).join('\n') : '',
		});
	}
	const summary = {
		total: tests.length,
		passed: tests.filter(t => t.outcome === 'passed').length,
		failed: tests.filter(t => t.outcome === 'failed').length,
		skipped: tests.filter(t => t.outcome === 'skipped').length,
	};
	yield JSON.stringify({ summary, tests }, null, 2) + '\n';
}
