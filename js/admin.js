function rhFetch(url, options = {}) {
	options.headers = Object.assign({ 'requesttoken': OC.requestToken }, options.headers || {});
	return fetch(url, options);
}

function escapeHtml(value) {
	return window.RewardHubDomain.escapeHtml(value);
}

let adminUsers = [];
let adminTrainings = [];
let adminSeasonalEvents = [];
let adminSeasonalClaims = [];

document.addEventListener('DOMContentLoaded', function() {
	initializeAdminForms();
	loadAdminData();
});

function initializeAdminForms() {
	const awardForm = document.getElementById('rewardhub-award-form');
	if (awardForm) {
		awardForm.addEventListener('submit', handleAwardPoints);
	}

	const deductButton = document.getElementById('rewardhub-deduct-button');
	if (deductButton) {
		deductButton.addEventListener('click', handleDeductPoints);
	}

	const addRewardForm = document.getElementById('rewardhub-add-reward-form');
	if (addRewardForm) {
		addRewardForm.addEventListener('submit', handleAddReward);
	}

	const addPrizeForm = document.getElementById('rewardhub-add-prize-form');
	if (addPrizeForm) {
		addPrizeForm.addEventListener('submit', handleAddWheelPrize);
	}

	const settingsForm = document.getElementById('rewardhub-settings-form');
	if (settingsForm) {
		settingsForm.addEventListener('submit', handleSaveSettings);
	}

	const levelsForm = document.getElementById('rewardhub-levels-form');
	if (levelsForm) {
		levelsForm.addEventListener('submit', handleSaveLevels);
	}

	const addLevelBtn = document.getElementById('rewardhub-add-level-row-btn');
	if (addLevelBtn) {
		addLevelBtn.addEventListener('click', function() {
			addLevelRow('', 0);
		});
	}

	const trainingForm = document.getElementById('rewardhub-training-form');
	if (trainingForm) {
		trainingForm.addEventListener('submit', handleCreateTraining);
	}

	const addBadgeForm = document.getElementById('rewardhub-add-badge-form');
	if (addBadgeForm) {
		addBadgeForm.addEventListener('submit', handleAddBadge);
	}

	const badgeConditionType = document.getElementById('rewardhub-badge-condition-type');
	const badgeReasonGroup = document.getElementById('rewardhub-badge-reason-group');
	if (badgeConditionType && badgeReasonGroup) {
		badgeConditionType.addEventListener('change', function() {
			badgeReasonGroup.style.display = this.value === 'reason_count' ? 'block' : 'none';
		});
	}

	const seasonalEventForm = document.getElementById('rewardhub-seasonal-event-form');
	if (seasonalEventForm) seasonalEventForm.addEventListener('submit', handleCreateSeasonalEvent);
	const bonusSeason = document.getElementById('rewardhub-seasonal-season');
	if (bonusSeason) {
		bonusSeason.addEventListener('change', updateBonusDayField);
		updateBonusDayField();
	}
	const userSort = document.getElementById('rewardhub-admin-user-sort');
	if (userSort) userSort.addEventListener('change', renderUsers);
	const trainingSort = document.getElementById('rewardhub-admin-trainings-sort');
	if (trainingSort) trainingSort.addEventListener('change', renderTrainings);
	const seasonalSort = document.getElementById('rewardhub-admin-seasonal-sort');
	if (seasonalSort) seasonalSort.addEventListener('change', renderSeasonalAdminEvents);
	const claimsSort = document.getElementById('rewardhub-admin-seasonal-claims-sort');
	if (claimsSort) claimsSort.addEventListener('change', renderSeasonalClaims);
}

async function loadAdminData() {
	try {
		await Promise.all([
			loadRewards(),
			loadUsers(),
			loadConfig(),
			loadLevels(),
			loadWheelPrizes(),
			loadTrainings(),
			loadSeasonalAdminData(),
			loadBadges(),
			loadRedemptions()
		]);
	} catch (error) {
		console.error('Fehler beim Laden der Admin-Daten:', error);
	}
}

async function loadRedemptions() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/redemptions'));
		const data = await response.json();

		const list = document.getElementById('rewardhub-admin-redemptions');
		if (!list || !data.redemptions) {
			return;
		}

		if (data.redemptions.length === 0) {
			list.innerHTML = '<span style="font-size: 13px; color: var(--color-text-maxcontrast);">Noch keine Einlösungen.</span>';
			return;
		}

		list.innerHTML = '';
		data.redemptions.forEach(r => {
			const item = document.createElement('div');
			item.className = 'rewardhub-admin-redemption-item';
			item.innerHTML = `
				<div class="rewardhub-admin-redemption-info">
					<strong>${escapeHtml(r.user)}</strong>
					<span class="rewardhub-admin-redemption-reward">${escapeHtml(r.reward)}</span>
				</div>
				<div class="rewardhub-admin-redemption-meta">
					<span>-${r.points} P</span>
					<span class="rewardhub-admin-redemption-date">${escapeHtml(r.date)}</span>
				</div>
			`;
			list.appendChild(item);
		});
	} catch (error) {
		console.error('Fehler beim Laden der Einlösungen:', error);
	}
}

async function loadRewards() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/rewards'));
		const data = await response.json();

		if (data.rewards) {
			const rewardsList = document.getElementById('rewardhub-admin-rewards');
			rewardsList.innerHTML = '';

			data.rewards.forEach(reward => {
				const rewardItem = document.createElement('div');
				rewardItem.className = 'rewardhub-admin-reward-item';
				rewardItem.innerHTML = `
					<div class="rewardhub-admin-reward-info">
						<span class="rewardhub-admin-reward-points">${reward.points} P</span>
						<span class="rewardhub-admin-reward-name">${escapeHtml(reward.reward)}</span>
					</div>
					<button class="rewardhub-admin-reward-delete" data-id="${escapeHtml(reward.id)}">Löschen</button>
				`;
				rewardsList.appendChild(rewardItem);
			});

			rewardsList.querySelectorAll('.rewardhub-admin-reward-delete').forEach(button => {
				button.addEventListener('click', function() {
					deleteReward(this.getAttribute('data-id'));
				});
			});
		}
	} catch (error) {
		console.error('Fehler beim Laden der Belohnungen:', error);
	}
}

async function loadUsers() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/users'));
		const data = await response.json();

		if (!data.users) {
			return;
		}

		adminUsers = data.users;
		renderUsers();
	} catch (error) {
		console.error('Fehler beim Laden der Benutzerliste:', error);
	}
}

function renderUsers() {
	const order = document.getElementById('rewardhub-admin-user-sort')?.value || 'points_desc';
	const sorted = window.RewardHubDomain.sortUsers(adminUsers, order);
	const leaderboardContainer = document.getElementById('rewardhub-admin-leaderboard');
	if (leaderboardContainer) {
		leaderboardContainer.innerHTML = '';
		sorted.forEach((user, index) => {
			const item = document.createElement('div');
			item.className = 'rewardhub-admin-leaderboard-item' + (user.hidden ? ' rewardhub-user-hidden' : '');
			item.innerHTML = `
				<div class="rewardhub-admin-leaderboard-rank">#${index + 1}</div>
				<div class="rewardhub-admin-leaderboard-user">${escapeHtml(user.displayName)}</div>
				<div class="rewardhub-admin-leaderboard-points">${escapeHtml(user.points)} P</div>
				<button type="button" class="rewardhub-eye-toggle" data-uid="${escapeHtml(user.uid)}">${user.hidden ? 'Einblenden' : 'Ausblenden'}</button>
			`;
			leaderboardContainer.appendChild(item);
		});
		leaderboardContainer.querySelectorAll('.rewardhub-eye-toggle').forEach(button => {
			button.addEventListener('click', () => handleToggleUserVisibility(button.dataset.uid));
		});
	}

	const userSelect = document.getElementById('rewardhub-user');
	if (userSelect) {
		const previousValue = userSelect.value;
		userSelect.innerHTML = '<option value="">Benutzer auswählen...</option>';
		sorted.forEach(user => {
			const option = document.createElement('option');
			option.value = user.uid;
			option.textContent = user.displayName + ' (' + user.points + ' P)';
			userSelect.appendChild(option);
		});
		if (previousValue) userSelect.value = previousValue;
	}
}

async function handleToggleUserVisibility(uid) {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/users/' + encodeURIComponent(uid) + '/toggle'), {
			method: 'POST'
		});
		const result = await response.json();
		if (!response.ok || !result.success) {
			throw new Error(result.error || ('HTTP ' + response.status));
		}
		loadUsers();
	} catch (error) {
		alert('Fehler beim Ändern der Sichtbarkeit (' + error.message + ')');
	}
}

async function handleAwardPoints(event) {
	event.preventDefault();

	const form = event.target;
	const formData = new FormData(form);

	const data = {
		userId: formData.get('user'),
		points: parseInt(formData.get('points')),
		reason: formData.get('reason'),
		comment: formData.get('comment') || null
	};

	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/award'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(data)
		});

		const result = await response.json();

		if (result.success) {
			alert('Punkte erfolgreich vergeben!');
			form.reset();
			loadUsers();
		} else {
			alert('Fehler: ' + (result.error || 'Unbekannter Fehler'));
		}
	} catch (error) {
		alert('Fehler beim Vergeben der Punkte');
	}
}

async function handleDeductPoints() {
	const form = document.getElementById('rewardhub-award-form');
	const formData = new FormData(form);

	const data = {
		userId: formData.get('user'),
		points: parseInt(formData.get('points')),
		reason: formData.get('reason'),
		comment: formData.get('comment') || null
	};

	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/deduct'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(data)
		});

		const result = await response.json();

		if (result.success) {
			alert('Punkte erfolgreich abgezogen!');
			form.reset();
			loadUsers();
		} else {
			alert('Fehler: ' + (result.error || 'Unbekannter Fehler'));
		}
	} catch (error) {
		alert('Fehler beim Abziehen der Punkte');
	}
}

async function handleAddReward(event) {
	event.preventDefault();

	const form = event.target;
	const formData = new FormData(form);

	const data = {
		points: parseInt(formData.get('points')),
		reward: formData.get('reward')
	};

	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/rewards'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(data)
		});

		const result = await response.json();

		if (result.success) {
			alert('Belohnung hinzugefügt!');
			form.reset();
			loadRewards();
		} else {
			alert('Fehler: ' + (result.error || 'Unbekannter Fehler'));
		}
	} catch (error) {
		alert('Fehler beim Hinzufügen der Belohnung');
	}
}

async function deleteReward(rewardId) {
	if (!confirm('Möchtest du diese Belohnung wirklich löschen?')) {
		return;
	}

	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/rewards/' + rewardId), {
			method: 'DELETE'
		});

		const result = await response.json();

		if (result.success) {
			alert('Belohnung gelöscht!');
			loadRewards();
		} else {
			alert('Fehler: ' + (result.error || 'Unbekannter Fehler'));
		}
	} catch (error) {
		alert('Fehler beim Löschen der Belohnung');
	}
}

async function loadConfig() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/config'));
		const data = await response.json();

		if (data.leaderboard_enabled !== undefined) {
			const lb = document.getElementById('rewardhub-leaderboard-enabled');
			const wh = document.getElementById('rewardhub-wheel-enabled');
			const sd = document.getElementById('rewardhub-seasonal-design-enabled');
			const th = document.getElementById('rewardhub-wheel-threshold');
			const cd = document.getElementById('rewardhub-wheel-cooldown');

			if (lb) lb.checked = data.leaderboard_enabled === '1';
			if (wh) wh.checked = data.wheel_enabled === '1';
			if (sd) sd.checked = data.seasonal_design_enabled === '1';
			const bonus = document.getElementById('rewardhub-bonus-enabled');
			if (bonus) bonus.checked = data.bonus_enabled === '1';
			updateBonusState(data.bonus_enabled === '1');
			if (th) th.value = data.wheel_min_points;
			if (cd) cd.value = data.wheel_cooldown_hours || 24;
			const themes = data.seasonal_themes || {};
			document.querySelectorAll('[data-seasonal-theme]').forEach(input => {
				const theme = input.dataset.seasonalTheme;
				input.checked = Object.prototype.hasOwnProperty.call(themes, theme) ? themes[theme] === true : true;
			});
		}
	} catch (error) {
		console.error('Fehler beim Laden der Konfiguration:', error);
	}
}

function addLevelRow(name = '', minPoints = 0) {
	const container = document.getElementById('rewardhub-levels-dynamic-container');
	if (!container) return;

	const row = document.createElement('div');
	row.className = 'rewardhub-level-row';
	row.style.cssText = 'display: flex; gap: 12px; align-items: center; margin-bottom: 8px;';
	row.innerHTML = `
			<input type="text" class="rewardhub-level-name-input" value="${escapeHtml(name)}" placeholder="Rang-Name (z.B. Silber)" required style="flex: 2;">
			<input type="number" class="rewardhub-level-points-input" value="${escapeHtml(minPoints)}" placeholder="Ab Punkte" min="0" required style="flex: 1;">
		<button type="button" class="rewardhub-admin-reward-delete rewardhub-btn-delete-level">Löschen</button>
	`;

	row.querySelector('.rewardhub-btn-delete-level').addEventListener('click', function() {
		row.remove();
	});

	container.appendChild(row);
}

async function loadLevels() {
	const container = document.getElementById('rewardhub-levels-dynamic-container');
	if (!container) return;

	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/levels'));
		const data = await response.json();

		container.innerHTML = '';
		if (data.levels && data.levels.length > 0) {
			data.levels.forEach(level => {
				addLevelRow(level.name, level.min_points);
			});
		} else {
			addLevelRow('Willkommen', 0);
			addLevelRow('Bronze', 50);
			addLevelRow('Silber', 100);
			addLevelRow('Gold', 200);
			addLevelRow('Legende', 500);
		}
	} catch (error) {
		console.error('Fehler beim Laden der Level:', error);
	}
}

async function handleSaveLevels(event) {
	event.preventDefault();
	const container = document.getElementById('rewardhub-levels-dynamic-container');
	if (!container) return;

	const rows = container.querySelectorAll('.rewardhub-level-row');
	const levels = [];

	rows.forEach((row, index) => {
		const name = row.querySelector('.rewardhub-level-name-input').value.trim();
		const points = parseInt(row.querySelector('.rewardhub-level-points-input').value, 10);
		if (name !== '') {
			levels.push({
				order: index + 1,
				name: name,
				min_points: isNaN(points) ? 0 : points
			});
		}
	});

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/levels'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ levels })
		});
		const data = await res.json();
		if (data.success) {
			alert('Ränge und Punktegrenzen erfolgreich gespeichert!');
		} else {
			alert('Fehler: ' + (data.error || 'Speichern fehlgeschlagen'));
		}
	} catch (error) {
		alert('Fehler beim Speichern der Ränge');
	}
}

async function loadWheelPrizes() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/wheel-prizes'));
		const data = await response.json();

		const prizesList = document.getElementById('rewardhub-admin-wheel-prizes');
		if (prizesList && data.prizes) {
			prizesList.innerHTML = '';
			data.prizes.forEach(prize => {
				const prizeItem = document.createElement('div');
				prizeItem.className = 'rewardhub-admin-prize-item';
				prizeItem.innerHTML = `
					<div class="rewardhub-admin-prize-info">
						<span class="rewardhub-admin-prize-name"><strong>${escapeHtml(prize.name)}</strong></span>
						<span class="rewardhub-admin-prize-points">${escapeHtml(prize.points)} Punkte</span>
						<span class="rewardhub-admin-prize-weight">Gewicht: ${escapeHtml(prize.weight)}</span>
					</div>
					<button class="rewardhub-admin-prize-delete" data-id="${escapeHtml(prize.id)}">Löschen</button>
				`;
				prizesList.appendChild(prizeItem);
			});

			prizesList.querySelectorAll('.rewardhub-admin-prize-delete').forEach(button => {
				button.addEventListener('click', function() {
					deleteWheelPrize(this.getAttribute('data-id'));
				});
			});
		}
	} catch (error) {
		console.error('Fehler beim Laden der Glücksrad-Preise:', error);
	}
}

async function handleAddWheelPrize(event) {
	event.preventDefault();
	const form = event.target;
	const formData = new FormData(form);

	const data = {
		name: formData.get('prize_name'),
		points: parseInt(formData.get('points'), 10) || 0,
		weight: parseInt(formData.get('weight'), 10) || 10
	};

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/wheel-prizes'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(data)
		});
		const result = await res.json();
		if (result.success) {
			alert('Glücksrad-Preis hinzugefügt!');
			form.reset();
			loadWheelPrizes();
		} else {
			alert('Fehler: ' + (result.error || 'Fehler beim Hinzufügen'));
		}
	} catch (e) {
		alert('Fehler beim Hinzufügen des Preises');
	}
}

async function deleteWheelPrize(prizeId) {
	if (!confirm('Möchtest du diesen Preis wirklich löschen?')) {
		return;
	}

	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/wheel-prizes/' + prizeId), {
			method: 'DELETE'
		});

		const result = await response.json();

		if (result.success) {
			alert('Preis gelöscht!');
			loadWheelPrizes();
		} else {
			alert('Fehler: ' + (result.error || 'Unbekannter Fehler'));
		}
	} catch (error) {
		alert('Fehler beim Löschen des Preises');
	}
}

async function loadBadges() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/badges'));
		const data = await response.json();

		const list = document.getElementById('rewardhub-admin-badges');
		if (list && data.badges) {
			const conditionLabels = {
				points_total: 'Gesamtpunkte ≥ ',
				activity_count: 'Punkte-Einträge ≥ ',
				reason_count: 'Grund enthält "REASON", mindestens '
			};

			list.innerHTML = '';
			data.badges.forEach(badge => {
				let conditionText = conditionLabels[badge.conditionType] || '';
				if (badge.conditionType === 'reason_count') {
					conditionText = conditionText.replace('REASON', badge.reasonFilter || '');
				}
				conditionText += badge.threshold;

				const item = document.createElement('div');
				item.className = 'rewardhub-admin-badge-item';
				item.innerHTML = `
					<div class="rewardhub-admin-badge-info">
						<span class="rewardhub-admin-badge-name"><strong>${escapeHtml(badge.name)}</strong></span>
						<span class="rewardhub-admin-badge-description">${escapeHtml(badge.description || '')}</span>
						<span class="rewardhub-admin-badge-condition">${escapeHtml(conditionText)}</span>
					</div>
					<button class="rewardhub-admin-badge-delete" data-id="${escapeHtml(badge.id)}">Löschen</button>
				`;
				list.appendChild(item);
			});

			list.querySelectorAll('.rewardhub-admin-badge-delete').forEach(button => {
				button.addEventListener('click', function() {
					deleteBadge(this.getAttribute('data-id'));
				});
			});
		}
	} catch (error) {
		console.error('Fehler beim Laden der Abzeichen:', error);
	}
}

async function handleAddBadge(event) {
	event.preventDefault();
	const form = event.target;
	const formData = new FormData(form);

	const data = {
		name: formData.get('name'),
		description: formData.get('description') || '',
		conditionType: formData.get('conditionType'),
		threshold: parseInt(formData.get('threshold'), 10) || 1,
		reasonFilter: formData.get('conditionType') === 'reason_count' ? formData.get('reasonFilter') : null
	};

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/badges'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(data)
		});
		const result = await res.json();
		if (result.success) {
			form.reset();
			loadBadges();
		} else {
			alert('Fehler: ' + (result.error || 'Fehler beim Hinzufügen'));
		}
	} catch (e) {
		alert('Fehler beim Hinzufügen des Abzeichens');
	}
}

async function deleteBadge(badgeId) {
	if (!confirm('Möchtest du dieses Abzeichen wirklich löschen?')) {
		return;
	}

	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/badges/' + badgeId), {
			method: 'DELETE'
		});
		const result = await response.json();
		if (result.success) {
			loadBadges();
		} else {
			alert('Fehler: ' + (result.error || 'Unbekannter Fehler'));
		}
	} catch (error) {
		alert('Fehler beim Löschen des Abzeichens');
	}
}

async function handleSaveSettings(event) {
	event.preventDefault();

	const form = event.target;
	const formData = new FormData(form);

	const settings = {
		leaderboard_enabled: formData.get('leaderboard_enabled') === 'on' ? '1' : '0',
		wheel_enabled: formData.get('wheel_enabled') === 'on' ? '1' : '0',
		seasonal_design_enabled: formData.get('seasonal_design_enabled') === 'on' ? '1' : '0',
		bonus_enabled: formData.get('bonus_enabled') === 'on' ? '1' : '0',
		seasonal_themes: JSON.stringify(Object.fromEntries(Array.from(form.querySelectorAll('[data-seasonal-theme]'), input => [input.dataset.seasonalTheme, input.checked]))),
		wheel_min_points: formData.get('wheel_threshold'),
		wheel_cooldown_hours: formData.get('wheel_cooldown') || '24'
	};

	try {
		for (const [key, value] of Object.entries(settings)) {
			const res = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/config'), {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ key, value: String(value) })
			});
			const result = await res.json().catch(() => null);
			if (!res.ok || !result || !result.success) {
				throw new Error(key + ': ' + (result && result.error ? result.error : 'HTTP ' + res.status));
			}
		}

		updateBonusState(settings.bonus_enabled === '1');
		alert('Einstellungen erfolgreich gespeichert!');
	} catch (error) {
		alert('Fehler beim Speichern der Einstellungen (' + error.message + ')');
	}
}

async function handleCreateTraining(event) {
	event.preventDefault();

	const form = event.target;
	const formData = new FormData(form);

	const data = {
		title: formData.get('training_name'),
		calendarEventId: formData.get('calendar_event_id') || null,
		points: parseInt(formData.get('training_points'), 10),
		maxParticipants: parseInt(formData.get('training_participants'), 10),
		distribution: formData.get('training_distribution')
	};

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/trainings'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(data)
		});
		const result = await res.json();
		if (result.success) {
			alert('Schulung/Termin erfolgreich angelegt!');
			form.reset();
			loadTrainings();
		} else {
			alert('Fehler: ' + (result.error || 'Erstellen fehlgeschlagen'));
		}
	} catch (error) {
		alert('Fehler beim Erstellen der Schulung');
	}
}

async function loadTrainings() {
	const list = document.getElementById('rewardhub-admin-trainings-list');
	if (!list) return;

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/trainings'));
		const data = await res.json();

		adminTrainings = Array.isArray(data.trainings) ? data.trainings : [];
		renderTrainings();
	} catch (e) {
		list.innerHTML = '<div style="color: var(--color-text-maxcontrast); font-size: 13px;">Schulungen konnten nicht geladen werden.</div>';
	}
}

function renderTrainings() {
	const list = document.getElementById('rewardhub-admin-trainings-list');
	if (!list) return;
	if (adminTrainings.length > 0) {
		list.innerHTML = '';
		const order = document.getElementById('rewardhub-admin-trainings-sort')?.value || 'open_first';
		window.RewardHubDomain.sortTrainings(adminTrainings, order).forEach(t => {
				const item = document.createElement('div');
				item.className = 'rewardhub-training-item';

				const partNames = t.participants.map(p => p.user).join(', ') || 'Keine Teilnehmer';
				const isCompleted = t.status === 'completed';

				item.innerHTML = `
					<div class="rewardhub-training-header">
						<div class="rewardhub-training-title">
							<strong>${escapeHtml(t.title)}</strong>
							<span class="rewardhub-training-meta">(${escapeHtml(t.points)} P gesamt | Max: ${escapeHtml(t.max_participants)} TN | Modus: ${escapeHtml(t.distribution)})</span>
							${t.calendar_event_id ? `<span class="rewardhub-training-event-id">ID: ${escapeHtml(t.calendar_event_id)}</span>` : ''}
						</div>
						<span class="rewardhub-training-status" style="color: ${isCompleted ? '#10b981' : '#f59e0b'};">
							${isCompleted ? 'Abgeschlossen' : 'Offen'}
						</span>
					</div>
					<div class="rewardhub-training-participants">
						Teilnehmer (${escapeHtml(t.current_participants)}/${escapeHtml(t.max_participants)}): ${escapeHtml(partNames)}
					</div>
					<div style="display: flex; gap: 8px; margin-top: 4px;">
						${!isCompleted ? `<button class="rewardhub-button rewardhub-button-primary rewardhub-btn-complete-t" data-id="${t.id}" style="padding: 4px 10px; font-size: 12px;">Punkte verteilen & abschließen</button>` : ''}
						<button class="rewardhub-admin-reward-delete rewardhub-btn-delete-t" data-id="${t.id}" style="padding: 4px 10px; font-size: 12px;">Löschen</button>
					</div>
				`;

				const compBtn = item.querySelector('.rewardhub-btn-complete-t');
				if (compBtn) {
					compBtn.addEventListener('click', () => completeTraining(t.id));
				}
				const delBtn = item.querySelector('.rewardhub-btn-delete-t');
				if (delBtn) {
					delBtn.addEventListener('click', () => deleteTraining(t.id));
				}

				list.appendChild(item);
			});
	} else {
		list.innerHTML = '<div style="color: var(--color-text-maxcontrast); font-size: 13px;">Keine Schulungen vorhanden.</div>';
	}
}

async function completeTraining(id) {
	if (!confirm('Möchtest du diese Schulung jetzt abschließen und die Punkte an alle Teilnehmer ausschütten?')) {
		return;
	}

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/trainings/' + id + '/complete'), {
			method: 'POST'
		});
		const result = await res.json();
		if (result.success) {
			alert(result.message || 'Punkte erfolgreich vergeben!');
			loadTrainings();
			loadUsers();
		} else {
			alert('Fehler: ' + (result.error || 'Abschluss fehlgeschlagen'));
		}
	} catch (e) {
		alert('Fehler bei der Anfrage');
	}
}

async function deleteTraining(id) {
	if (!confirm('Schulung wirklich löschen?')) return;

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/trainings/' + id), {
			method: 'DELETE'
		});
		const result = await res.json();
		if (result.success) {
			loadTrainings();
		} else {
			alert('Fehler beim Löschen');
		}
	} catch (e) {
		alert('Fehler bei der Anfrage');
	}
}

// Der Tag im Zeitraum ergibt nur bei Weihnachten, Ostern und Halloween Sinn.
function updateBonusDayField() {
	const season = document.getElementById('rewardhub-seasonal-season')?.value || 'bonus';
	const group = document.getElementById('rewardhub-seasonal-door-group');
	if (group) group.hidden = !['christmas', 'easter', 'halloween'].includes(season);
}

function updateBonusState(enabled) {
	const state = document.getElementById('rewardhub-bonus-state');
	if (!state) return;
	state.textContent = enabled ? 'Bonus ist für Mitarbeitende eingeschaltet' : 'Bonus ist für Mitarbeitende ausgeschaltet';
	state.classList.toggle('is-on', enabled);
}

async function handleCreateSeasonalEvent(event) {
	event.preventDefault();
	const form = event.target;
	const values = new FormData(form);
	const payload = {
		season: values.get('season') || 'bonus',
		doorNumber: document.getElementById('rewardhub-seasonal-door-group')?.hidden ? 0 : Number.parseInt(values.get('door_number') || '0', 10),
		title: String(values.get('title') || '').trim(),
		description: String(values.get('description') || '').trim(),
		points: Number.parseInt(values.get('points') || '0', 10)
	};
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/seasonal-events'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(payload)
		});
		const result = await response.json();
		if (!response.ok || !result.success) throw new Error(result.error || 'Aktion konnte nicht angelegt werden');
		const doorText = Number(result.door_number) > 0 ? ' (Tag ' + result.door_number + ')' : '';
		alert('Bonus-Aufgabe wurde angelegt.' + doorText);
		form.reset();
		const doorInput = document.getElementById('rewardhub-seasonal-door');
		if (doorInput) doorInput.value = '0';
		updateBonusDayField();
		await loadSeasonalAdminData();
	} catch (error) {
		alert('Bonus-Aufgabe konnte nicht angelegt werden (' + error.message + ')');
	}
}

async function loadSeasonalAdminData() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/seasonal-events'));
		if (!response.ok) throw new Error('HTTP ' + response.status);
		const data = await response.json();
		adminSeasonalEvents = Array.isArray(data.events) ? data.events : [];
		adminSeasonalClaims = Array.isArray(data.claims) ? data.claims : [];
		renderSeasonalAdminEvents();
		renderSeasonalClaims();
	} catch (error) {
		const events = document.getElementById('rewardhub-admin-seasonal-events');
		const claims = document.getElementById('rewardhub-admin-seasonal-claims');
		if (events) events.textContent = 'Bonus-Aufgaben konnten nicht geladen werden.';
		if (claims) claims.textContent = 'Einreichungen konnten nicht geladen werden.';
	}
}

function renderSeasonalAdminEvents() {
	const container = document.getElementById('rewardhub-admin-seasonal-events');
	if (!container) return;
	const order = document.getElementById('rewardhub-admin-seasonal-sort')?.value || 'door';
	const events = window.RewardHubDomain.sortSeasonalEvents(adminSeasonalEvents, order);
	container.innerHTML = '';
	if (events.length === 0) {
		container.textContent = 'Noch keine Bonus-Aufgaben angelegt.';
		return;
	}
	events.forEach(event => {
		const item = document.createElement('article');
		item.className = 'rewardhub-seasonal-admin-item';
		const door = Number(event.door_number) > 0 ? ' · Tag ' + event.door_number : '';
		item.innerHTML = `
			<div class="rewardhub-seasonal-admin-item-header">
				<strong>${escapeHtml(event.title)}</strong>
				<span>${escapeHtml(event.points)} P</span>
			</div>
			<div class="rewardhub-seasonal-admin-meta">${escapeHtml(event.season_label)}${escapeHtml(door)} · offene Einreichungen: ${escapeHtml(event.pending_claims)}</div>
			<p>${escapeHtml(event.description)}</p>
			<div class="rewardhub-seasonal-admin-actions"><button type="button" class="rewardhub-admin-reward-delete rewardhub-seasonal-delete" data-id="${escapeHtml(event.id)}">${event.enabled ? 'Löschen / archivieren' : 'Archiviert'}</button></div>
		`;
		const button = item.querySelector('.rewardhub-seasonal-delete');
		if (event.enabled && button) button.addEventListener('click', () => deleteSeasonalEvent(event.id));
		if (!event.enabled && button) button.disabled = true;
		container.appendChild(item);
	});
}

function renderSeasonalClaims() {
	const container = document.getElementById('rewardhub-admin-seasonal-claims');
	if (!container) return;
	const order = document.getElementById('rewardhub-admin-seasonal-claims-sort')?.value || 'newest';
	const claims = adminSeasonalClaims.slice().sort((a, b) => {
		if (order === 'name') return String(a.user || '').localeCompare(String(b.user || ''), 'de', { sensitivity: 'base' });
		if (order === 'points_desc') return Number(b.points) - Number(a.points) || String(b.claimed_at || '').localeCompare(String(a.claimed_at || ''));
		return String(b.claimed_at || '').localeCompare(String(a.claimed_at || ''));
	});
	container.innerHTML = '';
	if (claims.length === 0) {
		container.textContent = 'Keine offenen Einreichungen.';
		return;
	}
	claims.forEach(claim => {
		const item = document.createElement('article');
		item.className = 'rewardhub-seasonal-admin-item';
		const door = Number(claim.door_number) > 0 ? ' · Tag ' + claim.door_number : '';
		item.innerHTML = `
			<div class="rewardhub-seasonal-admin-item-header"><strong>${escapeHtml(claim.user)}</strong><span>${escapeHtml(claim.points)} P</span></div>
			<div class="rewardhub-seasonal-admin-meta">${escapeHtml(claim.season_label)}${escapeHtml(door)} · ${escapeHtml(claim.title)} · ${escapeHtml(claim.claimed_at)}</div>
			<div class="rewardhub-seasonal-admin-actions">
				<button type="button" class="rewardhub-button rewardhub-button-primary" data-decision="approve" data-id="${escapeHtml(claim.id)}">Bestätigen &amp; Punkte vergeben</button>
				<button type="button" class="rewardhub-button rewardhub-button-secondary" data-decision="reject" data-id="${escapeHtml(claim.id)}">Ablehnen</button>
			</div>
		`;
		item.querySelectorAll('[data-decision]').forEach(button => {
			button.addEventListener('click', () => reviewSeasonalClaim(button.dataset.id, button.dataset.decision));
		});
		container.appendChild(item);
	});
}

async function reviewSeasonalClaim(claimId, decision) {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/seasonal-claims/' + encodeURIComponent(claimId) + '/review'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ decision })
		});
		const result = await response.json();
		if (!response.ok || !result.success) throw new Error(result.error || 'Prüfung fehlgeschlagen');
		await Promise.all([loadSeasonalAdminData(), loadUsers()]);
	} catch (error) {
		alert('Einreichung konnte nicht geprüft werden (' + error.message + ')');
	}
}

async function deleteSeasonalEvent(eventId) {
	if (!confirm('Bonus-Aufgabe löschen? Vorhandene Einreichungen werden archiviert.')) return;
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/admin/seasonal-events/' + encodeURIComponent(eventId)), { method: 'DELETE' });
		const result = await response.json();
		if (!response.ok || !result.success) throw new Error(result.error || 'Löschen fehlgeschlagen');
		await loadSeasonalAdminData();
	} catch (error) {
		alert('Bonus-Aufgabe konnte nicht gelöscht werden (' + error.message + ')');
	}
}
