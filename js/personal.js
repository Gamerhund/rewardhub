function rhFetch(url, options = {}) {
	options.headers = Object.assign({ 'requesttoken': OC.requestToken }, options.headers || {});
	return fetch(url, options);
}

function escapeHtml(value) {
	return window.RewardHubDomain.escapeHtml(value);
}

let personalTrainings = [];

document.addEventListener('DOMContentLoaded', function() {
	const sort = document.getElementById('rewardhub-personal-trainings-sort');
	if (sort) sort.addEventListener('change', renderPersonalTrainings);
	loadPersonalData();
});

async function loadPersonalData() {
	try {
		await Promise.all([
			loadSummary(),
			loadPersonalTrainings()
		]);
	} catch (error) {
		console.error('Fehler beim Laden der persönlichen Daten:', error);
	}
}

async function loadSummary() {
	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/summary'));
		const data = await res.json();

		const pts = document.getElementById('rewardhub-points');
		const lvl = document.getElementById('rewardhub-level');
		const rankBadge = document.getElementById('rewardhub-rank-badge');
		const progFill = document.getElementById('rewardhub-progress-fill');
		const progText = document.getElementById('rewardhub-progress-text');

		if (pts) pts.textContent = data.points;
		if (lvl) lvl.textContent = `Rang: ${data.level}`;
		if (rankBadge) {
			rankBadge.textContent = data.rank ? `Ranglisten-Platzierung: #${data.rank}` : 'Noch nicht in der Rangliste';
		}

		if (data.next_goal && data.next_goal.goal) {
			const goal = data.next_goal.goal;
			const remaining = data.next_goal.remaining;
			const pct = Math.min(100, Math.max(0, ((goal - remaining) / goal) * 100));
			if (progFill) progFill.style.width = pct + '%';
			if (progText) progText.textContent = `Nächstes Ziel: ${data.next_goal.level_name} (${goal} P, noch ${remaining} P fehlen)`;
		} else {
			if (progFill) progFill.style.width = '100%';
			if (progText) progText.textContent = 'Höchste Rangstufe erreicht! 🏆';
		}

		const lastCard = document.getElementById('rewardhub-last-received-card');
		if (lastCard) {
			if (data.last_received) {
				const lr = data.last_received;
				lastCard.innerHTML = `
					<div style="display: flex; justify-content: space-between; align-items: center;">
						<span style="font-weight: 700; font-size: 18px; color: var(--color-primary);">+${lr.points} Punkte</span>
						<span style="font-size: 12px; color: var(--color-text-maxcontrast);">${escapeHtml(formatDate(lr.date))}</span>
					</div>
					<div style="font-weight: 500; font-size: 14px; margin-top: 4px; color: var(--color-main-text);">${escapeHtml(lr.reason)}</div>
					${lr.comment ? `<div style="font-size: 12px; color: var(--color-text-maxcontrast); margin-top: 4px; font-style: italic;">"${escapeHtml(lr.comment)}"</div>` : ''}
				`;
			} else {
				lastCard.innerHTML = '<div style="color: var(--color-text-maxcontrast); font-size: 13px;">Bisher noch keine Punkte erhalten.</div>';
			}
		}

		const badgesContainer = document.getElementById('rewardhub-badges');
		if (badgesContainer) {
			badgesContainer.innerHTML = '';
			if (data.badges && data.badges.length > 0) {
				data.badges.forEach(badge => {
					const el = document.createElement('div');
					el.className = 'rewardhub-badge';
				el.innerHTML = `<strong>${escapeHtml(badge.name)}</strong><span class="rewardhub-badge-description">${escapeHtml(badge.description || '')}</span>`;
					badgesContainer.appendChild(el);
				});
			} else {
				badgesContainer.innerHTML = '<span style="font-size: 13px; color: var(--color-text-maxcontrast);">Noch keine Abzeichen gesammelt.</span>';
			}
		}

		const rewardsContainer = document.getElementById('rewardhub-rewards');
		if (rewardsContainer) {
			rewardsContainer.innerHTML = '';
			if (data.rewards && data.rewards.length > 0) {
				data.rewards.forEach(reward => {
					const card = document.createElement('div');
					card.className = 'rewardhub-reward-card';
					const canAfford = data.points >= reward.points;

					card.innerHTML = `
						<div class="rewardhub-reward-points">${reward.points} P</div>
						<div class="rewardhub-reward-name">${escapeHtml(reward.reward)}</div>
						<button class="rewardhub-button ${canAfford ? 'rewardhub-button-primary' : 'rewardhub-button-secondary'}" 
							${canAfford ? '' : 'disabled'} 
							style="margin-top: 10px; width: 100%; font-size: 12px; padding: 6px;">
							${canAfford ? 'Einlösen' : 'Zu wenig Punkte'}
						</button>
					`;

					if (canAfford) {
						card.querySelector('button').addEventListener('click', () => redeemReward(reward.id, reward.reward, reward.points));
					}
					rewardsContainer.appendChild(card);
				});
			} else {
				rewardsContainer.innerHTML = '<div style="color: var(--color-text-maxcontrast); font-size: 13px;">Keine Belohnungen verfügbar.</div>';
			}
		}

		const activitiesContainer = document.getElementById('rewardhub-activities');
		if (activitiesContainer) {
			activitiesContainer.innerHTML = '';
			if (data.activities && data.activities.length > 0) {
				data.activities.forEach(act => {
					const row = document.createElement('div');
					row.className = 'rewardhub-activity';
					row.innerHTML = `
						<div>
							<div class="rewardhub-activity-reason">${escapeHtml(act.reason)}</div>
							<div class="rewardhub-activity-date">${escapeHtml(formatDate(act.date))}</div>
						</div>
						<div class="rewardhub-activity-points" style="color: ${act.points >= 0 ? '#10b981' : '#ef4444'};">
							${act.points > 0 ? '+' : ''}${act.points} P
						</div>
					`;
					activitiesContainer.appendChild(row);
				});
			} else {
				activitiesContainer.innerHTML = '<div style="color: var(--color-text-maxcontrast); font-size: 13px;">Keine Aktivitäten vorhanden.</div>';
			}
		}

	} catch (e) {
		console.error('Fehler beim Laden der Übersicht:', e);
	}
}

async function loadPersonalTrainings() {
	const container = document.getElementById('rewardhub-personal-trainings');
	if (!container) return;

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/trainings'));
		if (!res.ok) throw new Error('HTTP ' + res.status);
		const data = await res.json();
		personalTrainings = Array.isArray(data.trainings) ? data.trainings : [];
		renderPersonalTrainings();
	} catch (e) {
		container.innerHTML = '<div style="color: var(--color-text-maxcontrast); font-size: 13px;">Schulungen konnten nicht geladen werden.</div>';
	}
}

function renderPersonalTrainings() {
	const container = document.getElementById('rewardhub-personal-trainings');
	if (!container) return;
	if (personalTrainings.length === 0) {
		container.innerHTML = '<div style="color: var(--color-text-maxcontrast); font-size: 13px;">Aktuell keine offenen Schulungen oder Termine.</div>';
		return;
	}
	const order = document.getElementById('rewardhub-personal-trainings-sort')?.value || 'newest';
	const user = (window.OC && OC.getCurrentUser) ? OC.getCurrentUser().uid : '';
	container.innerHTML = '';
	window.RewardHubDomain.sortTrainings(personalTrainings, order).forEach(training => {
		const card = document.createElement('div');
		card.className = 'rewardhub-admin-reward-item';
		card.style.cssText = 'flex-direction: column; align-items: flex-start; gap: 8px; margin-bottom: 10px;';
		const isJoined = Array.isArray(training.participants) && training.participants.some(participant => participant.user === user);
		const isFull = Number(training.current_participants) >= Number(training.max_participants);
		const disabled = isJoined || isFull;
		const buttonText = isJoined ? 'Bereits angemeldet' : (isFull ? 'Voll belegt' : 'Teilnehmen');
		card.innerHTML = `
			<div style="display: flex; justify-content: space-between; width: 100%; align-items: center;">
				<strong>${escapeHtml(training.title)}</strong>
				<span style="font-weight: 700; color: var(--color-primary);">${escapeHtml(training.points)} Punkte</span>
			</div>
			<div style="font-size: 12px; color: var(--color-text-maxcontrast);">
				Belegte Plätze: ${escapeHtml(training.current_participants)} von ${escapeHtml(training.max_participants)}
				${training.calendar_event_id ? `| Termin-ID: ${escapeHtml(training.calendar_event_id)}` : ''}
			</div>
			<button class="rewardhub-button rewardhub-button-primary rewardhub-btn-join" ${disabled ? 'disabled' : ''} style="padding: 6px 14px; font-size: 12px; margin-top: 4px;">
				${buttonText}
			</button>
		`;
		if (!disabled) card.querySelector('.rewardhub-btn-join').addEventListener('click', () => joinTraining(training.id, training.title));
		container.appendChild(card);
	});
}

async function joinTraining(id, title) {
	if (!confirm(`Möchtest du dich für "${title}" anmelden, um Punkte zu erhalten?`)) {
		return;
	}

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/trainings/' + id + '/join'), {
			method: 'POST'
		});
		const result = await res.json();
		if (result.success) {
			alert('Erfolgreich für den Termin angemeldet!');
			loadPersonalTrainings();
		} else {
			alert('Fehler: ' + (result.error || 'Anmeldung fehlgeschlagen'));
		}
	} catch (e) {
		alert('Fehler bei der Anmeldung');
	}
}

async function redeemReward(rewardId, rewardName, pointsCost) {
	if (!confirm(`Möchtest du "${rewardName}" für ${pointsCost} Punkte einlösen?`)) {
		return;
	}

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/redeem'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ rewardId })
		});
		const result = await res.json();

		if (result.success) {
			alert(`Erfolgreich eingelöst: ${rewardName}!`);
			loadPersonalData();
		} else {
			alert('Fehler: ' + (result.error || 'Konnte nicht eingelöst werden'));
		}
	} catch (error) {
		alert('Fehler beim Einlösen der Belohnung');
	}
}

function formatDate(dateString) {
	if (!dateString) return '-';
	const date = new Date(String(dateString).replace(' ', 'T'));
	if (isNaN(date.getTime())) return dateString;
	return date.toLocaleDateString('de-DE', {
		day: '2-digit',
		month: '2-digit',
		year: 'numeric',
		hour: '2-digit',
		minute: '2-digit'
	});
}
