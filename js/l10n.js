// Übersetzungen für das Frontend. Die Sprache wählt der Benutzer in RewardHub (Standard: wie Nextcloud);
// der Server liefert die passende l10n/<code>.json als Initial State "rewardhub-l10n" mit.
(function () {
	'use strict';

	function readState() {
		const element = document.getElementById('initial-state-rewardhub-l10n');
		if (!element) return null;
		try {
			const bytes = Uint8Array.from(atob(element.value), c => c.codePointAt(0));
			return JSON.parse(new TextDecoder().decode(bytes));
		} catch (error) {
			// fehlender oder kaputter State: dann gelten die Standardwerte unten
			return null;
		}
	}

	const state = {
		language: 'en',
		choice: '',
		nextcloudLanguage: 'en',
		available: { en: 'English' },
		translations: {},
		pluralForm: 'nplurals=2; plural=(n != 1);',
		...readState(),
	};

	function format(text, vars) {
		if (!vars) return text;
		return text.replace(/\{(\w+)\}/g, (match, key) => (Object.hasOwn(vars, key) ? String(vars[key]) : match));
	}

	// Deckt die üblichen Formen ab (n != 1, n > 1, nur eine Form); alles andere fällt auf n != 1 zurück.
	function pluralIndex(count) {
		const rule = String(state.pluralForm).replace(/\s/g, '');
		if (/nplurals=1/.test(rule)) return 0;
		if (/plural=\(?n>1\)?/.test(rule)) return count > 1 ? 1 : 0;
		return count === 1 ? 0 : 1;
	}

	function t(text, vars) {
		const translated = state.translations[text];
		return format(typeof translated === 'string' && translated !== '' ? translated : text, vars);
	}

	function n(singular, plural, count, vars) {
		const translated = state.translations['_' + singular + '_::_' + plural + '_'];
		const index = pluralIndex(count);
		let text = count === 1 ? singular : plural;
		if (Array.isArray(translated) && translated[index]) {
			text = translated[index];
		}
		return format(text.replaceAll('%n', String(count)), vars);
	}

	window.RewardHubL10n = {
		t,
		n,
		language: state.language,
		choice: state.choice,
		nextcloudLanguage: state.nextcloudLanguage,
		available: state.available,
		locale: String(state.language).replace('_', '-'),
	};
	window.rhT = t;
	window.rhN = n;

	// "auto" folgt der Nextcloud-Sprache, danach alle Sprachen mit Datei in l10n/.
	function languageOptions() {
		const nextcloudName = state.available[state.nextcloudLanguage] || state.nextcloudLanguage;
		return [{ code: 'auto', label: t('Automatic (like Nextcloud: {language})', { language: nextcloudName }) }]
			.concat(Object.keys(state.available).map(code => ({ code, label: state.available[code] })));
	}

	async function saveLanguage(code) {
		const response = await fetch(OC.generateUrl('/apps/rewardhub/language'), {
			method: 'POST',
			headers: { requesttoken: OC.requestToken, 'Content-Type': 'application/json' },
			body: JSON.stringify({ language: code }),
		});
		if (!response.ok) throw new Error('HTTP ' + response.status);
		window.location.reload();
	}

	function bindLanguageSelects() {
		document.querySelectorAll('[data-rewardhub-language-select]').forEach(select => {
			select.textContent = '';
			languageOptions().forEach(option => {
				const element = document.createElement('option');
				element.value = option.code;
				element.textContent = option.label;
				select.appendChild(element);
			});
			select.value = state.choice && state.choice !== '' ? state.choice : 'auto';
			select.addEventListener('change', () => {
				saveLanguage(select.value).catch(error => alert(t('Saving the language failed ({error})', { error: error.message })));
			});
		});
	}

	function setButtonsDisabled(container, disabled) {
		container.querySelectorAll('button').forEach(b => { b.disabled = disabled; });
	}

	// Beim ersten Öffnen der App: Sprache wählen lassen.
	function askLanguage() {
		if (state.choice !== '' || !document.getElementById('rewardhub-app')) return;
		const dialog = document.createElement('div');
		dialog.className = 'rewardhub-language-dialog';
		dialog.setAttribute('role', 'dialog');
		dialog.setAttribute('aria-modal', 'true');
		const box = document.createElement('div');
		box.className = 'rewardhub-language-box';
		const title = document.createElement('h2');
		title.textContent = t('Choose your language');
		const hint = document.createElement('p');
		hint.textContent = t('You can change it later in the personal settings under RewardHub.');
		const list = document.createElement('div');
		list.className = 'rewardhub-language-options';
		languageOptions().forEach(option => {
			const button = document.createElement('button');
			button.type = 'button';
			button.className = 'rewardhub-button ' + (option.code === 'auto' ? 'rewardhub-button-primary' : 'rewardhub-button-secondary');
			button.textContent = option.label;
			button.addEventListener('click', () => {
				setButtonsDisabled(list, true);
				saveLanguage(option.code).catch(error => {
					setButtonsDisabled(list, false);
					alert(t('Saving the language failed ({error})', { error: error.message }));
				});
			});
			list.appendChild(button);
		});
		box.append(title, hint, list);
		dialog.appendChild(box);
		document.body.appendChild(dialog);
		const first = list.querySelector('button');
		if (first) first.focus();
	}

	document.addEventListener('DOMContentLoaded', () => {
		bindLanguageSelects();
		askLanguage();
	});
})();
