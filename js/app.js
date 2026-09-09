function rhFetch(url, options = {}) {
	options.headers = Object.assign({ 'requesttoken': OC.requestToken }, options.headers || {});
	return fetch(url, options);
}

document.addEventListener('DOMContentLoaded', function() {
	loadAllData();

	const spinButton = document.getElementById('rewardhub-spin-button');
	if (spinButton) {
		spinButton.addEventListener('click', spinWheel);
	}
});

async function loadAllData() {
	try {
		await Promise.all([
			loadUserPoints(),
			loadActivities(),
			loadRewards(),
			loadLeaderboard()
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
			data.badges.forEach(badge => {
				const badgeElement = document.createElement('span');
				badgeElement.className = 'rewardhub-badge';
				badgeElement.textContent = badge;
				badgesContainer.appendChild(badgeElement);
			});

			const spinButton = document.getElementById('rewardhub-spin-button');
			if (spinButton) {
				spinButton.disabled = data.points < 100;
			}
		}
	} catch (error) {
		console.error('Fehler beim Laden der Punkte:', error);
	}
}

async function loadActivities() {
	try {
		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/activities'));
		const data = await response.json();

		if (data.activities) {
			const activitiesContainer = document.getElementById('rewardhub-activities');
			activitiesContainer.innerHTML = '';

			data.activities.forEach(activity => {
				const activityElement = document.createElement('div');
				activityElement.className = 'rewardhub-activity';
				activityElement.innerHTML = `
					<div>
						<div class="rewardhub-activity-reason">${activity.reason}</div>
						<div class="rewardhub-activity-date">${formatDate(activity.date)}</div>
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
			rewardsContainer.innerHTML = '';

			data.rewards.forEach(reward => {
				const rewardElement = document.createElement('div');
				rewardElement.className = 'rewardhub-reward-card';
				rewardElement.innerHTML = `
					<div class="rewardhub-reward-points">${reward.points}</div>
					<div class="rewardhub-reward-name">${reward.reward}</div>
				`;
				rewardElement.addEventListener('click', () => redeemReward(reward.id));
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

		if (data.leaderboard) {
			const leaderboardContainer = document.getElementById('rewardhub-leaderboard');
			leaderboardContainer.innerHTML = '';

			data.leaderboard.forEach(entry => {
				const entryElement = document.createElement('div');
				entryElement.className = 'rewardhub-leaderboard-item';
				entryElement.innerHTML = `
					<div class="rewardhub-leaderboard-rank">#${entry.rank}</div>
					<div class="rewardhub-leaderboard-user">${entry.user}</div>
					<div class="rewardhub-leaderboard-points">${entry.points}</div>
				`;
				leaderboardContainer.appendChild(entryElement);
			});
		}
	} catch (error) {
		console.error('Fehler beim Laden der Rangliste:', error);
	}
}

async function redeemReward(rewardId) {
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
	}
}

async function spinWheel() {
	const wheel = document.getElementById('rewardhub-wheel');
	const spinButton = document.getElementById('rewardhub-spin-button');
	const resultDiv = document.getElementById('rewardhub-wheel-result');

	if (!wheel || !spinButton) return;

	wheel.classList.add('spinning');
	spinButton.disabled = true;
	resultDiv.textContent = 'Drehen...';

	try {
		const statusRes = await rhFetch(OC.generateUrl('/apps/rewardhub/wheel/status'));
		const statusData = await statusRes.json();

		if (!statusData.can_spin || !statusData.token) {
			wheel.classList.remove('spinning');
			spinButton.disabled = false;
			resultDiv.textContent = 'Glücksrad ist momentan nicht bereit.';
			return;
		}

		const response = await rhFetch(OC.generateUrl('/apps/rewardhub/wheel/spin'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ token: statusData.token })
		});

		const data = await response.json();

		setTimeout(() => {
			wheel.classList.remove('spinning');
			spinButton.disabled = false;

			if (data.success) {
				resultDiv.textContent = `🎉 Du hast gewonnen: ${data.prize}!`;
				if (data.points > 0) {
					resultDiv.textContent += ` (+${data.points} Punkte)`;
				}
				loadAllData();
			} else {
				resultDiv.textContent = data.error || 'Fehler beim Drehen';
			}
		}, 3000);
	} catch (error) {
		wheel.classList.remove('spinning');
		spinButton.disabled = false;
		resultDiv.textContent = 'Fehler beim Drehen';
	}
}

function formatDate(dateString) {
	const date = new Date(dateString);
	return date.toLocaleDateString('de-DE', {
		day: '2-digit',
		month: '2-digit',
		year: 'numeric',
		hour: '2-digit',
		minute: '2-digit'
	});
}
