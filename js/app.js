function rhFetch(url, options = {}) {
	options.headers = Object.assign({ 'requesttoken': OC.requestToken }, options.headers || {});
	return fetch(url, options);
}

function escapeHtml(value) {
	return window.RewardHubDomain.escapeHtml(value);
}

let wheelStatus = null;
let wheelAngle = 0;
let leaderboardEntries = [];
let seasonalEvents = [];
const wheelColors = ['#0082c9', '#46ba61', '#e9322d', '#f0a000', '#8b5cf6', '#0f766e'];

document.addEventListener('DOMContentLoaded', function() {
	loadAllData();

	const spinButton = document.getElementById('rewardhub-spin-button');
	if (spinButton) {
		spinButton.addEventListener('click', spinWheel);
	}
	const leaderboardSort = document.getElementById('rewardhub-public-leaderboard-sort');
	if (leaderboardSort) leaderboardSort.addEventListener('change', renderLeaderboard);
	const seasonalSort = document.getElementById('rewardhub-seasonal-events-sort');
	if (seasonalSort) seasonalSort.addEventListener('change', renderSeasonalEvents);
});

async function loadAllData() {
	try {
		await Promise.all([
			loadUserPoints(),
			loadActivities(),
			loadRewards(),
			loadLeaderboard(),
			loadWheelStatus(),
			loadSeasonalEvents()
		]);
	} catch (error) {
		console.error('Fehler beim Laden der Daten:', error);
	}
}

async function loadUserPoints() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/points'));
		const data = await response.json();

		if (data.points !== undefined) {
			document.getElementById('rewardhub-points').textContent = data.points;
			document.getElementById('rewardhub-level').textContent = data.level;

			if (data.nextGoal && data.nextGoal.goal) {
				const progress = ((data.nextGoal.goal - data.nextGoal.remaining) / data.nextGoal.goal) * 100;
				document.getElementById('rewardhub-progress-fill').style.width = progress + '%';
				document.getElementById('rewardhub-progress-text').textContent =
					`Nächstes Ziel: ${data.nextGoal.goal} Punkte (noch ${data.nextGoal.remaining})`;
			} else {
				document.getElementById('rewardhub-progress-fill').style.width = '100%';
				document.getElementById('rewardhub-progress-text').textContent = 'Maximales Level erreicht!';
			}

			const badgesContainer = document.getElementById('rewardhub-badges');
			badgesContainer.innerHTML = '';
			(data.badges || []).forEach(badge => {
				const badgeElement = document.createElement('span');
				badgeElement.className = 'rewardhub-badge';
				badgeElement.textContent = badge.name || String(badge);
				badgesContainer.appendChild(badgeElement);
			});

		}
	} catch (error) {
		console.error('Fehler beim Laden der Punkte:', error);
	}
}

async function loadWheelStatus() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/wheel/status'));
		wheelStatus = await response.json();
		drawMainWheel(wheelStatus.prizes || [], wheelAngle);
		updateSpinButton();
	} catch (error) {
		const result = document.getElementById('rewardhub-wheel-result');
		if (result) result.textContent = 'Glücksrad konnte nicht geladen werden.';
	}
}

function updateSpinButton() {
	const button = document.getElementById('rewardhub-spin-button');
	if (!button) return;
	const ready = wheelStatus && wheelStatus.enabled && wheelStatus.can_spin && (wheelStatus.prizes || []).length > 0;
	button.disabled = !ready;
}

function drawMainWheel(prizes, angle) {
	const canvas = document.getElementById('rewardhub-main-wheel');
	if (!canvas) return;
	const context = canvas.getContext('2d');
	const center = canvas.width / 2;
	const radius = center - 8;
	context.clearRect(0, 0, canvas.width, canvas.height);
	if (prizes.length === 0) {
		context.fillStyle = '#737373';
		context.font = '16px sans-serif';
		context.textAlign = 'center';
		context.fillText('Keine Preise', center, center);
		return;
	}

	const weights = prizes.map(prize => Math.max(1, Number(prize.weight) || 1));
	const totalWeight = weights.reduce((sum, weight) => sum + weight, 0);
	let passedWeight = 0;
	context.save();
	context.translate(center, center);
	context.rotate(angle);
	prizes.forEach((prize, index) => {
		const start = (passedWeight / totalWeight) * Math.PI * 2;
		const arc = (weights[index] / totalWeight) * Math.PI * 2;
		context.beginPath();
		context.moveTo(0, 0);
		context.arc(0, 0, radius, start, start + arc);
		context.closePath();
		context.fillStyle = wheelColors[index % wheelColors.length];
		context.fill();
		context.strokeStyle = '#ffffff';
		context.lineWidth = 2;
		context.stroke();
		context.save();
		context.rotate(start + arc / 2);
		context.fillStyle = '#ffffff';
		context.font = 'bold 13px sans-serif';
		context.textAlign = 'right';
		context.shadowColor = 'rgba(0,0,0,0.4)';
		context.shadowBlur = 3;
		const name = prize.name.length > 18 ? prize.name.substring(0, 17) + '…' : prize.name;
		context.fillText(name, radius - 18, 5);
		context.restore();
		passedWeight += weights[index];
	});
	context.restore();
	context.beginPath();
	context.arc(center, center, 26, 0, Math.PI * 2);
	context.fillStyle = '#ffffff';
	context.fill();
	context.lineWidth = 4;
	context.strokeStyle = '#0284c7';
	context.stroke();
}

async function loadActivities() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/activities'));
		const data = await response.json();

		if (data.activities) {
			const activitiesContainer = document.getElementById('rewardhub-activities');
			if (!activitiesContainer) return;
			activitiesContainer.innerHTML = '';

			data.activities.forEach(activity => {
				const activityElement = document.createElement('div');
				activityElement.className = 'rewardhub-activity';
				activityElement.innerHTML = `
					<div>
					<div class="rewardhub-activity-reason">${escapeHtml(activity.reason)}</div>
					<div class="rewardhub-activity-date">${escapeHtml(formatDate(activity.date))}</div>
					</div>
					<div class="rewardhub-activity-points">${activity.points > 0 ? '+' : ''}${activity.points}</div>
				`;
				activitiesContainer.appendChild(activityElement);
			});
		}
	} catch (error) {
		console.error('Fehler beim Laden der Aktivitäten:', error);
	}
}

async function loadRewards() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/rewards'));
		const data = await response.json();

		if (data.rewards) {
			const rewardsContainer = document.getElementById('rewardhub-rewards');
			if (!rewardsContainer) return;
			rewardsContainer.innerHTML = '';

			data.rewards.forEach(reward => {
				const rewardElement = document.createElement('div');
				rewardElement.className = 'rewardhub-reward-card';
				rewardElement.innerHTML = `
					<div class="rewardhub-reward-points">${reward.points}</div>
					<div class="rewardhub-reward-name">${escapeHtml(reward.reward)}</div>
				`;
				rewardElement.addEventListener('click', () => redeemReward(reward));
				rewardsContainer.appendChild(rewardElement);
			});
		}
	} catch (error) {
		console.error('Fehler beim Laden der Belohnungen:', error);
	}
}

async function loadLeaderboard() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/leaderboard'));
		const data = await response.json();

		const section = document.getElementById('rewardhub-leaderboard-section');
		if (section) section.hidden = data.enabled === false;
		if (data.leaderboard) {
			leaderboardEntries = data.leaderboard;
			renderLeaderboard();
			const rankElement = document.getElementById('rewardhub-rank');
			const currentUid = (window.OC && OC.getCurrentUser) ? OC.getCurrentUser().uid : '';
			const own = leaderboardEntries.find(entry => entry.uid === currentUid);
			if (rankElement) {
				rankElement.textContent = own ? `Platz ${own.rank} von ${leaderboardEntries.length}` : '';
			}
		}
	} catch (error) {
		console.error('Fehler beim Laden der Rangliste:', error);
	}
}

function renderLeaderboard() {
	const container = document.getElementById('rewardhub-leaderboard');
	if (!container) return;
	const sort = document.getElementById('rewardhub-public-leaderboard-sort')?.value || 'points_desc';
	const sorted = window.RewardHubDomain.sortUsers(
		leaderboardEntries.map(entry => ({ displayName: entry.user, points: entry.points, entry })), sort
	).map(item => item.entry);
	container.innerHTML = '';
	sorted.forEach(entry => {
		const item = document.createElement('div');
		item.className = 'rewardhub-leaderboard-item';
		item.innerHTML = `
			<div class="rewardhub-leaderboard-rank">#${escapeHtml(entry.rank)}</div>
			<div class="rewardhub-leaderboard-user">${escapeHtml(entry.user)}</div>
			<div class="rewardhub-leaderboard-points">${escapeHtml(entry.points)}</div>
		`;
		container.appendChild(item);
	});
}

async function loadSeasonalEvents() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/seasonal/events'));
		if (!response.ok) throw new Error('HTTP ' + response.status);
		const data = await response.json();
		seasonalEvents = Array.isArray(data.events) ? data.events : [];
		renderSeasonalEvents();
	} catch (error) {
		const container = document.getElementById('rewardhub-seasonal-events');
		if (container) container.textContent = 'Bonus-Aufgaben konnten nicht geladen werden.';
	}
}

function renderSeasonalEvents() {
	const section = document.getElementById('rewardhub-seasonal-section');
	const container = document.getElementById('rewardhub-seasonal-events');
	if (!section || !container) return;
	if (seasonalEvents.length === 0) {
		section.hidden = true;
		return;
	}
	section.hidden = false;
	const sort = document.getElementById('rewardhub-seasonal-events-sort')?.value || 'door';
	const sorted = window.RewardHubDomain.sortSeasonalEvents(seasonalEvents, sort);
	const today = new Date();
	const todayKey = [today.getFullYear(), String(today.getMonth() + 1).padStart(2, '0'), String(today.getDate()).padStart(2, '0')].join('-');
	container.innerHTML = '';
	sorted.forEach(event => {
		const item = document.createElement('article');
		item.className = 'rewardhub-seasonal-event' + (event.is_open ? '' : ' is-locked');
		const door = Number(event.door_number) > 0 ? `<span class="rewardhub-seasonal-door">Tag ${escapeHtml(event.door_number)}</span>` : '';
		let status = '';
		let action = '';
		if (event.claim_status === 'approved') {
			status = 'Punkte gutgeschrieben';
		} else if (event.claim_status === 'pending') {
			status = 'Wird geprüft';
		} else if (event.is_open) {
			action = `<button type="button" class="rewardhub-button rewardhub-button-primary rewardhub-seasonal-claim" data-id="${escapeHtml(event.id)}">${event.claim_status === 'rejected' ? 'Erneut einreichen' : 'Erledigt melden'}</button>`;
		} else if (event.opens_on && todayKey < event.opens_on) {
			status = 'Öffnet am ' + formatDateOnly(event.opens_on);
		} else {
			status = 'Aktion derzeit geschlossen';
		}
		item.innerHTML = `
			<div class="rewardhub-seasonal-event-title"><strong>${escapeHtml(event.title)}</strong>${door}</div>
			<div class="rewardhub-seasonal-event-description">${escapeHtml(event.description)}</div>
			<div class="rewardhub-seasonal-event-meta">${event.season === 'bonus' ? '' : escapeHtml(event.season_label) + ' · '}${escapeHtml(event.points)} Punkte${status ? ' · ' + escapeHtml(status) : ''}</div>
			${action}
		`;
		const button = item.querySelector('.rewardhub-seasonal-claim');
		if (button) button.addEventListener('click', () => claimSeasonalEvent(event.id));
		container.appendChild(item);
	});
}

async function claimSeasonalEvent(eventId) {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/seasonal/events/' + encodeURIComponent(eventId) + '/claim'), { method: 'POST' });
		const result = await response.json();
		if (!response.ok || !result.success) throw new Error(result.error || 'Einreichen fehlgeschlagen');
		alert(result.message || 'Aufgabe wurde eingereicht.');
		await loadSeasonalEvents();
	} catch (error) {
		alert('Bonus-Aufgabe konnte nicht gemeldet werden (' + error.message + ')');
	}
}

let redeemInFlight = false;

async function redeemReward(reward) {
	if (redeemInFlight) return;
	if (!confirm(`Möchtest du "${reward.reward}" für ${reward.points} Punkte einlösen?`)) return;
	redeemInFlight = true;
	const rewardId = reward.id;
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/redeem'), {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json'
			},
			body: JSON.stringify({ rewardId })
		});

		const data = await response.json();

		if (data.success) {
			alert(`Belohnung "${data.reward}" erfolgreich eingelöst! ${data.points} Punkte wurden abgezogen.`);
			loadAllData();
		} else {
			alert('Fehler: ' + data.error);
		}
	} catch (error) {
		console.error('Fehler beim Einlösen der Belohnung:', error);
		alert('Fehler beim Einlösen der Belohnung');
	} finally {
		redeemInFlight = false;
	}
}

async function spinWheel() {
	const wheel = document.getElementById('rewardhub-wheel');
	const spinButton = document.getElementById('rewardhub-spin-button');
	const resultDiv = document.getElementById('rewardhub-wheel-result');

	if (!wheel || !spinButton) return;

	spinButton.disabled = true;
	resultDiv.textContent = 'Drehen...';

	try {
		if (!wheelStatus) await loadWheelStatus();
		const statusData = wheelStatus;

		if (!statusData || !statusData.can_spin || !statusData.token || (statusData.prizes || []).length === 0) {
			updateSpinButton();
			resultDiv.textContent = 'Glücksrad ist momentan nicht bereit.';
			return;
		}

		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/wheel/spin'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ token: statusData.token })
		});

		const data = await response.json();
		if (!data.success) {
			resultDiv.textContent = data.error || 'Fehler beim Drehen';
			await loadWheelStatus();
			return;
		}

		const prizes = statusData.prizes;
		const index = prizes.findIndex(prize => prize.id === data.prize_id || prize.name === data.prize);
		const targetIndex = index < 0 ? 0 : index;
		const weights = prizes.map(prize => Math.max(1, Number(prize.weight) || 1));
		const totalWeight = weights.reduce((sum, weight) => sum + weight, 0);
		const priorWeight = weights.slice(0, targetIndex).reduce((sum, weight) => sum + weight, 0);
		const centerAngle = ((priorWeight + weights[targetIndex] / 2) / totalWeight) * Math.PI * 2;
		const targetAngle = (Math.PI * 1.5) - centerAngle;
		const normalized = ((wheelAngle % (Math.PI * 2)) + Math.PI * 2) % (Math.PI * 2);
		const delta = (targetAngle - normalized + Math.PI * 2) % (Math.PI * 2);
		const startAngle = wheelAngle;
		const finalAngle = wheelAngle + 5 * Math.PI * 2 + delta;
		const startTime = performance.now();

		function animate(now) {
			const progress = Math.min(1, (now - startTime) / 4000);
			const eased = 1 - Math.pow(1 - progress, 4);
			wheelAngle = startAngle + (finalAngle - startAngle) * eased;
			drawMainWheel(prizes, wheelAngle);
			if (progress < 1) {
				requestAnimationFrame(animate);
				return;
			}
			resultDiv.textContent = `Gewonnen: ${data.prize}!`;
			if (data.points > 0) resultDiv.textContent += ` (+${data.points} Punkte)`;
			loadAllData();
		}
		requestAnimationFrame(animate);
	} catch (error) {
		resultDiv.textContent = 'Fehler beim Drehen';
		updateSpinButton();
	}
}

function formatDate(dateString) {
	const date = new Date(String(dateString || '').replace(' ', 'T'));
	if (Number.isNaN(date.getTime())) return dateString || '';
	return date.toLocaleDateString('de-DE', {
		day: '2-digit',
		month: '2-digit',
		year: 'numeric',
		hour: '2-digit',
		minute: '2-digit'
	});
}

function formatDateOnly(dateString) {
	const parts = String(dateString || '').split('-').map(Number);
	if (parts.length !== 3 || parts.some(Number.isNaN)) return dateString || '';
	return new Date(parts[0], parts[1] - 1, parts[2]).toLocaleDateString('de-DE', {
		day: '2-digit', month: '2-digit', year: 'numeric'
	});
}
