function rhFetch(url, options = {}) {
	options.headers = { 'requesttoken': OC.requestToken, ...options.headers };
	return fetch(url, options);
}

function escapeHtml(value) {
	return window.RewardHubDomain.escapeHtml(value);
}

let personalTrainings = [];

document.addEventListener('DOMContentLoaded', function() {
	const sort = document.getElementById('rewardhub-personal-trainings-sort');
	if (sort) sort.addEventListener('change', renderPersonalTrainings);
	const visible = document.getElementById('rewardhub-leaderboard-visible');
	if (visible) visible.addEventListener('change', () => void saveLeaderboardVisibility(visible));
	void loadPersonalData();
});

async function loadPersonalData() {
	try {
		await Promise.all([
			loadSummary(),
			loadPersonalTrainings()
		]);
	} catch (error) {
		console.error('RewardHub: loading personal data failed', error);
	}
}

async function loadSummary() {
	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/summary'));
		const data = await res.json();

		renderSummaryHeader(data);
		renderLastReceived(data);
		renderSummaryBadges(data);
		renderSummaryRewards(data);
		renderSummaryActivities(data);
	} catch (e) {
		console.error('RewardHub: loading the overview failed', e);
	}
}

function renderSummaryHeader(data) {
	const pts = document.getElementById('rewardhub-points');
	const lvl = document.getElementById('rewardhub-level');
	const progFill = document.getElementById('rewardhub-progress-fill');
	const progText = document.getElementById('rewardhub-progress-text');

	if (pts) pts.textContent = data.points;
	if (lvl) lvl.textContent = rhT('Rank: {level}', { level: data.level });
	renderLeaderboardStatus(data);

	if (data.next_goal?.goal) {
		const goal = data.next_goal.goal;
		const remaining = data.next_goal.remaining;
		const pct = Math.min(100, Math.max(0, ((goal - remaining) / goal) * 100));
		if (progFill) progFill.style.width = pct + '%';
		if (progText) progText.textContent = rhT('Next goal: {level} ({goal} P, {remaining} P to go)', { level: data.next_goal.level_name, goal, remaining });
	} else {
		if (progFill) progFill.style.width = '100%';
		if (progText) progText.textContent = rhT('Highest rank reached!') + ' 🏆';
	}
}

function leaderboardStatusText(data) {
	if (data.leaderboard_hidden) return rhT('Hidden from the leaderboard');
	if (data.rank) return rhT('Leaderboard position: #{rank}', { rank: data.rank });
	return rhT('Not on the leaderboard yet');
}

function renderLeaderboardStatus(data) {
	const rankBadge = document.getElementById('rewardhub-rank-badge');
	if (rankBadge) rankBadge.textContent = leaderboardStatusText(data);
	const visible = document.getElementById('rewardhub-leaderboard-visible');
	if (visible) {
		visible.checked = !data.leaderboard_hidden;
		visible.disabled = false;
	}
}

function renderLastReceived(data) {
	const lastCard = document.getElementById('rewardhub-last-received-card');
	if (lastCard) {
		if (data.last_received) {
			const lr = data.last_received;
			lastCard.innerHTML = `
				<div style="display: flex; justify-content: space-between; align-items: center;">
					<span style="font-weight: 700; font-size: 18px; color: var(--color-primary);">${escapeHtml(rhT('+{points} points', { points: lr.points }))}</span>
					<span style="font-size: 12px; color: var(--color-text-maxcontrast);">${escapeHtml(formatDate(lr.date))}</span>
				</div>
				<div style="font-weight: 500; font-size: 14px; margin-top: 4px; color: var(--color-main-text);">${escapeHtml(lr.reason_label || lr.reason)}</div>
				${lr.comment ? `<div style="font-size: 12px; color: var(--color-text-maxcontrast); margin-top: 4px; font-style: italic;">"${escapeHtml(lr.comment_label || lr.comment)}"</div>` : ''}
			`;
		} else {
			lastCard.innerHTML = `<div style="color: var(--color-text-maxcontrast); font-size: 13px;">${escapeHtml(rhT('No points received yet.'))}</div>`;
		}
	}
}

function renderSummaryBadges(data) {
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
			badgesContainer.innerHTML = `<span style="font-size: 13px; color: var(--color-text-maxcontrast);">${escapeHtml(rhT('No badges collected yet.'))}</span>`;
		}
	}
}

function renderSummaryRewards(data) {
	const rewardsContainer = document.getElementById('rewardhub-rewards');
	if (rewardsContainer) {
		rewardsContainer.innerHTML = '';
		if (data.rewards && data.rewards.length > 0) {
			data.rewards.forEach(reward => {
				const card = document.createElement('div');
				card.className = 'rewardhub-reward-card';
				const canAfford = data.points >= reward.points;

				card.innerHTML = `
					<div class="rewardhub-reward-points">${escapeHtml(rhT('{points} P', { points: reward.points }))}</div>
					<div class="rewardhub-reward-name">${escapeHtml(reward.reward)}</div>
					<button class="rewardhub-button ${canAfford ? 'rewardhub-button-primary' : 'rewardhub-button-secondary'}" 
						${canAfford ? '' : 'disabled'} 
						style="margin-top: 10px; width: 100%; font-size: 12px; padding: 6px;">
						${escapeHtml(canAfford ? rhT('Redeem') : rhT('Not enough points'))}
					</button>
				`;

				if (canAfford) {
					card.querySelector('button').addEventListener('click', () => redeemReward(reward.id, reward.reward, reward.points));
				}
				rewardsContainer.appendChild(card);
			});
		} else {
			rewardsContainer.innerHTML = `<div style="color: var(--color-text-maxcontrast); font-size: 13px;">${escapeHtml(rhT('No rewards available.'))}</div>`;
		}
	}
}

function renderSummaryActivities(data) {
	const activitiesContainer = document.getElementById('rewardhub-activities');
	if (activitiesContainer) {
		activitiesContainer.innerHTML = '';
		if (data.activities && data.activities.length > 0) {
			data.activities.forEach(act => {
				const row = document.createElement('div');
				row.className = 'rewardhub-activity';
				row.innerHTML = `
					<div>
						<div class="rewardhub-activity-reason">${escapeHtml(act.reason_label || act.reason)}</div>
						<div class="rewardhub-activity-date">${escapeHtml(formatDate(act.date))}</div>
					</div>
					<div class="rewardhub-activity-points" style="color: ${act.points >= 0 ? '#10b981' : '#ef4444'};">
						${escapeHtml(rhT('{points} P', { points: (act.points > 0 ? '+' : '') + act.points }))}
					</div>
				`;
				activitiesContainer.appendChild(row);
			});
		} else {
			activitiesContainer.innerHTML = `<div style="color: var(--color-text-maxcontrast); font-size: 13px;">${escapeHtml(rhT('No activities yet.'))}</div>`;
		}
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
		console.error('RewardHub:', e);
		container.innerHTML = `<div style="color: var(--color-text-maxcontrast); font-size: 13px;">${escapeHtml(rhT('Trainings could not be loaded.'))}</div>`;
	}
}

function renderPersonalTrainings() {
	const container = document.getElementById('rewardhub-personal-trainings');
	if (!container) return;
	if (personalTrainings.length === 0) {
		container.innerHTML = `<div style="color: var(--color-text-maxcontrast); font-size: 13px;">${escapeHtml(rhT('No open trainings or events right now.'))}</div>`;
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
		let buttonText = rhT('Join');
		if (isJoined) {
			buttonText = rhT('Already registered');
		} else if (isFull) {
			buttonText = rhT('Fully booked');
		}
		card.innerHTML = `
			<div style="display: flex; justify-content: space-between; width: 100%; align-items: center;">
				<strong>${escapeHtml(training.title)}</strong>
				<span style="font-weight: 700; color: var(--color-primary);">${escapeHtml(rhN('%n point', '%n points', Number(training.points)))}</span>
			</div>
			<div style="font-size: 12px; color: var(--color-text-maxcontrast);">
				${escapeHtml(rhT('Places taken: {taken} of {max}', { taken: training.current_participants, max: training.max_participants }))}
				${training.calendar_event_id ? '| ' + escapeHtml(rhT('Event ID: {id}', { id: training.calendar_event_id })) : ''}
			</div>
			<button class="rewardhub-button rewardhub-button-primary rewardhub-btn-join" ${disabled ? 'disabled' : ''} style="padding: 6px 14px; font-size: 12px; margin-top: 4px;">
				${escapeHtml(buttonText)}
			</button>
		`;
		if (!disabled) card.querySelector('.rewardhub-btn-join').addEventListener('click', () => joinTraining(training.id, training.title));
		container.appendChild(card);
	});
}

async function joinTraining(id, title) {
	if (!confirm(rhT('Register for "{title}" to earn points?', { title }))) {
		return;
	}

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/trainings/' + id + '/join'), {
			method: 'POST'
		});
		const result = await res.json();
		if (result.success) {
			alert(rhT('Registered for the event!'));
			void loadPersonalTrainings();
		} else {
			alert(rhT('Error: {error}', { error: result.error || rhT('Registration failed') }));
		}
	} catch (e) {
		console.error('RewardHub:', e);
		alert(rhT('Registration failed'));
	}
}

async function saveLeaderboardVisibility(checkbox) {
	checkbox.disabled = true;
	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/leaderboard/visibility'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ hidden: !checkbox.checked })
		});
		if (!res.ok) throw new Error('HTTP ' + res.status);
		await loadSummary();
	} catch (error) {
		console.error('RewardHub:', error);
		checkbox.checked = !checkbox.checked;
		alert(rhT('Saving failed'));
	} finally {
		checkbox.disabled = false;
	}
}

async function redeemReward(rewardId, rewardName, pointsCost) {
	if (!confirm(rhT('Redeem "{reward}" for {points} points?', { reward: rewardName, points: pointsCost }))) {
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
			alert(rhT('Redeemed: {reward}!', { reward: rewardName }));
			void loadPersonalData();
		} else {
			alert(rhT('Error: {error}', { error: result.error || rhT('Could not be redeemed') }));
		}
	} catch (error) {
		console.error('RewardHub:', error);
		alert(rhT('Redeeming the reward failed'));
	}
}

function formatDate(dateString) {
	if (!dateString) return '-';
	const date = new Date(String(dateString).replace(' ', 'T'));
	if (Number.isNaN(date.getTime())) return dateString;
	return date.toLocaleString(window.RewardHubL10n.locale, {
		day: '2-digit',
		month: '2-digit',
		year: 'numeric',
		hour: '2-digit',
		minute: '2-digit'
	});
}
