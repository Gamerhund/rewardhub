function rhFetch(url, options = {}) {
	options.headers = { 'requesttoken': OC.requestToken, ...options.headers };
	return fetch(url, options);
}

function escapeHtml(value) {
	return window.RewardHubDomain.escapeHtml(value);
}

let widgetState = {
	currentUser: (window.OC && OC.getCurrentUser) ? OC.getCurrentUser().uid : '',
	userPoints: 0,
	wheelStatus: null,
	cooldownTimer: null,
	wheelAngle: 0,
	isSpinning: false,
	showingResult: false,
	initialized: false
};

const sliceColors = [
	'#0284c7', '#10b981', '#f59e0b', '#8b5cf6',
	'#ec4899', '#06b6d4', '#f97316', '#6366f1'
];

document.addEventListener('DOMContentLoaded', function() {
	if (window.OCA && OCA.Dashboard && typeof OCA.Dashboard.register === 'function') {
		OCA.Dashboard.register('rewardhub', function(el) {
			setupWidget(el);
		});
	}

	const standalone = document.getElementById('rewardhub-widget');
	if (standalone) {
		setupWidget(standalone);
	}
});

function setupWidget(container) {
	if (!container.querySelector('.rewardhub-widget-content')) {
		container.innerHTML = `
			<div class="rewardhub-widget">
				<div class="rewardhub-widget-header">
					<div class="rewardhub-widget-title-row">
						<span class="rewardhub-widget-title">${escapeHtml(rhT('Leaderboard'))}</span>
						<span class="rewardhub-widget-user-points" id="rewardhub-widget-my-points">…</span>
					</div>
				</div>
				<div class="rewardhub-widget-content">
					<div class="rewardhub-widget-leaderboard-container">
						<div class="rewardhub-widget-leaderboard" id="rewardhub-widget-leaderboard">
							<div class="rewardhub-widget-loading">${escapeHtml(rhT('Loading leaderboard…'))}</div>
						</div>
					</div>
					<div class="rewardhub-widget-actions">
						<div class="rewardhub-widget-action-item" id="rewardhub-widget-wheel-trigger">
							<div class="rewardhub-action-left">
								<span class="rewardhub-action-label">${escapeHtml(rhT('Lucky wheel'))}</span>
							</div>
							<div class="rewardhub-action-right">
								<span class="rewardhub-wheel-timer-badge" id="rewardhub-wheel-timer-badge">${escapeHtml(rhT('Checking…'))}</span>
							</div>
						</div>
						<div class="rewardhub-widget-action-item" id="rewardhub-widget-rewards-trigger">
							<div class="rewardhub-action-left">
								<span class="rewardhub-action-label">${escapeHtml(rhT('Rewards'))}</span>
							</div>
							<div class="rewardhub-action-right">
								<span class="rewardhub-rewards-badge">${escapeHtml(rhT('Open shop'))} →</span>
							</div>
						</div>
						<a class="rewardhub-widget-action-item rewardhub-widget-app-link" id="rewardhub-widget-app-link" href="#" hidden>
							<div class="rewardhub-action-left">
								<span class="rewardhub-action-label">${escapeHtml(rhT('Bonus'))}</span>
							</div>
							<div class="rewardhub-action-right">
								<span class="rewardhub-rewards-badge" id="rewardhub-widget-bonus-badge">${escapeHtml(rhT('Open'))} →</span>
							</div>
						</a>
					</div>
				</div>
			</div>
			<div id="rewardhub-wheel-modal" class="rewardhub-modal" style="display: none;">
				<div class="rewardhub-modal-overlay"></div>
				<div class="rewardhub-modal-dialog">
					<canvas id="rewardhub-confetti-canvas"></canvas>
					<button class="rewardhub-modal-close" id="rewardhub-wheel-modal-close" aria-label="${escapeHtml(rhT('Close'))}">&times;</button>
					<div class="rewardhub-modal-header">
						<h3>${escapeHtml(rhT('Lucky wheel'))}</h3>
						<p id="rewardhub-modal-points-info">…</p>
					</div>
					<div class="rewardhub-modal-body">
						<div class="rewardhub-wheel-wrapper">
							<div class="rewardhub-wheel-pointer">▼</div>
							<canvas id="rewardhub-canvas-wheel" width="320" height="320"></canvas>
						</div>
						<div class="rewardhub-wheel-controls">
							<button id="rewardhub-wheel-spin-btn" class="rewardhub-btn-spin">${escapeHtml(rhT('Spin the wheel!'))}</button>
						</div>
						<div id="rewardhub-wheel-msg" class="rewardhub-wheel-msg"></div>
					</div>
				</div>
			</div>
			<div id="rewardhub-rewards-modal" class="rewardhub-modal" style="display: none;">
				<div class="rewardhub-modal-overlay"></div>
				<div class="rewardhub-modal-dialog">
					<button class="rewardhub-modal-close" id="rewardhub-rewards-modal-close" aria-label="${escapeHtml(rhT('Close'))}">&times;</button>
					<div class="rewardhub-modal-header">
						<h3>${escapeHtml(rhT('Points shop: rewards'))}</h3>
						<p id="rewardhub-rewards-balance">…</p>
					</div>
					<div class="rewardhub-modal-body">
						<div id="rewardhub-rewards-list-container" class="rewardhub-rewards-grid">
							<div class="rewardhub-widget-loading">${escapeHtml(rhT('Loading rewards…'))}</div>
						</div>
					</div>
				</div>
			</div>
		`;
	}

	// Dialoge nach <body>: die Dashboard-Kachel hat backdrop-filter, Firefox setzt
	// position:fixed sonst relativ zur Kachel.
	moveModalsToBody(container);

	const widgetRoot = container.classList.contains('rewardhub-widget')
		? container
		: container.querySelector('.rewardhub-widget');
	if (widgetRoot && window.RewardHubSeasonal) {
		window.RewardHubSeasonal.apply(widgetRoot);
	}

	const appLink = container.querySelector('#rewardhub-widget-app-link');
	if (appLink && window.OC && OC.generateUrl) {
		appLink.href = OC.generateUrl('/apps/rewardhub/');
	}

	initModalEvents();
	void loadWidgetData();
	if (!widgetState.initialized) {
		widgetState.initialized = true;
		setInterval(loadWidgetData, 30000);
	}
}

function moveModalsToBody(container) {
	['rewardhub-wheel-modal', 'rewardhub-rewards-modal'].forEach(id => {
		const modal = container.querySelector('#' + id);
		if (!modal) return;
		const existing = document.body.querySelector(':scope > #' + id);
		if (existing && existing !== modal) {
			existing.remove();
		}
		modal.classList.add('rewardhub-modal-portal');
		document.body.appendChild(modal);
	});
}

function initModalEvents() {
	const wheelTrigger = document.getElementById('rewardhub-widget-wheel-trigger');
	const wheelModal = document.getElementById('rewardhub-wheel-modal');
	const wheelClose = document.getElementById('rewardhub-wheel-modal-close');
	const wheelOverlay = wheelModal ? wheelModal.querySelector('.rewardhub-modal-overlay') : null;
	const spinBtn = document.getElementById('rewardhub-wheel-spin-btn');

	if (wheelTrigger && wheelModal) {
		wheelTrigger.addEventListener('click', function() {
			wheelModal.style.display = 'flex';
			widgetState.showingResult = false;
			const pointsInfo = document.getElementById('rewardhub-modal-points-info');
			if (pointsInfo) {
				pointsInfo.textContent = rhT('Your points: {points}', { points: widgetState.userPoints });
			}
			renderWheel();
			checkSpinButtonState();
		});
	}

	if (wheelClose && wheelModal) {
		wheelClose.addEventListener('click', () => { wheelModal.style.display = 'none'; });
	}
	if (wheelOverlay && wheelModal) {
		wheelOverlay.addEventListener('click', () => { wheelModal.style.display = 'none'; });
	}

	if (spinBtn) {
		spinBtn.addEventListener('click', executeSpin);
	}

	const rewardsTrigger = document.getElementById('rewardhub-widget-rewards-trigger');
	const rewardsModal = document.getElementById('rewardhub-rewards-modal');
	const rewardsClose = document.getElementById('rewardhub-rewards-modal-close');
	const rewardsOverlay = rewardsModal ? rewardsModal.querySelector('.rewardhub-modal-overlay') : null;

	if (rewardsTrigger && rewardsModal) {
		rewardsTrigger.addEventListener('click', function() {
			rewardsModal.style.display = 'flex';
			void loadRewardsShop();
		});
	}

	if (rewardsClose && rewardsModal) {
		rewardsClose.addEventListener('click', () => { rewardsModal.style.display = 'none'; });
	}
	if (rewardsOverlay && rewardsModal) {
		rewardsOverlay.addEventListener('click', () => { rewardsModal.style.display = 'none'; });
	}
}

async function loadWidgetData() {
	try {
		await Promise.all([
			loadMyPoints(),
			loadLeaderboard(),
			loadWheelStatus(),
			loadBonusState()
		]);
	} catch (e) {
		console.error('RewardHub: updating the widget failed', e);
	}
}

async function loadBonusState() {
	const link = document.getElementById('rewardhub-widget-app-link');
	if (!link) return;
	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/seasonal/events'));
		const data = await res.json();
		if (!res.ok || data.enabled !== true) {
			link.hidden = true;
			return;
		}
		const open = (data.events || []).filter(event => event.is_open && !event.claim_status).length;
		const badge = document.getElementById('rewardhub-widget-bonus-badge');
		if (badge) badge.textContent = (open > 0 ? rhN('%n open', '%n open', open) : rhT('Open')) + ' →';
		link.hidden = false;
	} catch (e) {
		console.error('RewardHub:', e);
		link.hidden = true;
	}
}

async function loadMyPoints() {
	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/points'));
		const data = await res.json();
		if (data.points !== undefined) {
			widgetState.userPoints = data.points;
			const ptsEl = document.getElementById('rewardhub-widget-my-points');
			if (ptsEl) {
				ptsEl.textContent = rhT('{points} points ({level})', { points: data.points, level: data.level });
			}
			const modalBalance = document.getElementById('rewardhub-rewards-balance');
			if (modalBalance) {
				modalBalance.textContent = rhT('Your balance: {points} points', { points: data.points });
			}
		}
	} catch (e) {
		console.error(e);
	}
}

async function loadLeaderboard() {
	const container = document.getElementById('rewardhub-widget-leaderboard');
	if (!container) return;

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/leaderboard'));
		const data = await res.json();

		if (data.enabled === false) {
			container.innerHTML = `<div class="rewardhub-widget-loading">${escapeHtml(rhT('The leaderboard is turned off.'))}</div>`;
			return;
		}
		if (data.leaderboard && data.leaderboard.length > 0) {
			container.innerHTML = '';
			data.leaderboard.forEach(entry => {
				const row = document.createElement('div');
				row.className = 'rewardhub-widget-rank-row';
				if (entry.uid === widgetState.currentUser) {
					row.classList.add('is-current-user');
				}

				const rankBadge = `#${entry.rank}`;
				const rankClass = `rank-${entry.rank}`;

				row.innerHTML = `
					<span class="rewardhub-widget-rank-num ${rankClass}">${escapeHtml(rankBadge)}</span>
					<span class="rewardhub-widget-rank-user" title="${escapeHtml(entry.user)}">${escapeHtml(entry.user)}</span>
					<span class="rewardhub-widget-rank-points">${escapeHtml(rhT('{points} P', { points: entry.points }))}</span>
				`;
				container.appendChild(row);
			});
		} else {
			container.innerHTML = `<div class="rewardhub-widget-loading">${escapeHtml(rhT('No leaderboard data yet.'))}</div>`;
		}
	} catch (e) {
		console.error('RewardHub:', e);
		container.innerHTML = `<div class="rewardhub-widget-loading">${escapeHtml(rhT('Leaderboard could not be loaded.'))}</div>`;
	}
}

async function loadWheelStatus() {
	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/wheel/status'));
		const data = await res.json();
		widgetState.wheelStatus = data;
		updateWheelBadge(data);
		checkSpinButtonState();
	} catch (e) {
		console.error(e);
	}
}

function updateWheelBadge(status) {
	const badge = document.getElementById('rewardhub-wheel-timer-badge');
	if (!badge) return;

	if (widgetState.cooldownTimer) {
		clearInterval(widgetState.cooldownTimer);
		widgetState.cooldownTimer = null;
	}

	if (!status?.enabled) {
		badge.textContent = rhT('Disabled');
		badge.className = 'rewardhub-wheel-timer-badge cooldown';
		return;
	}

	if (status.current_points < status.min_points) {
		badge.textContent = rhT('From {points} P', { points: status.min_points });
		badge.className = 'rewardhub-wheel-timer-badge cooldown';
		return;
	}

	if (status.can_spin) {
		badge.textContent = rhT('Ready!');
		badge.className = 'rewardhub-wheel-timer-badge ready';
		return;
	}

	let remaining = status.cooldown_remaining;
	badge.className = 'rewardhub-wheel-timer-badge cooldown';

	const renderTime = (sec) => {
		const h = Math.floor(sec / 3600);
		const m = Math.floor((sec % 3600) / 60);
		const s = sec % 60;
		return rhT('in {h}h {m}m {s}s', { h, m, s });
	};

	badge.textContent = renderTime(remaining);

	widgetState.cooldownTimer = setInterval(() => {
		remaining--;
		if (remaining <= 0) {
			clearInterval(widgetState.cooldownTimer);
			widgetState.cooldownTimer = null;
			void loadWheelStatus();
		} else {
			badge.textContent = renderTime(remaining);
		}
	}, 1000);
}

function checkSpinButtonState() {
	const btn = document.getElementById('rewardhub-wheel-spin-btn');
	const msg = document.getElementById('rewardhub-wheel-msg');
	if (!btn) return;

	if (widgetState.isSpinning) {
		btn.disabled = true;
		return;
	}

	const status = widgetState.wheelStatus;
	if (!status) {
		btn.disabled = true;
		return;
	}

	if (widgetState.showingResult) {
		btn.disabled = !(status.enabled && status.can_spin && status.current_points >= status.min_points);
		return;
	}

	if (!status.enabled) {
		btn.disabled = true;
		if (msg) msg.textContent = rhT('The lucky wheel is currently disabled.');
	} else if (status.current_points < status.min_points) {
		btn.disabled = true;
		if (msg) msg.textContent = rhT('At least {points} points needed.', { points: status.min_points });
	} else if (!status.can_spin) {
		btn.disabled = true;
		if (msg) msg.textContent = rhT('The lucky wheel is still cooling down.');
	} else {
		btn.disabled = false;
		if (msg) msg.textContent = rhT('Click spin to try your luck!');
	}
}

function renderWheel() {
	const canvas = document.getElementById('rewardhub-canvas-wheel');
	if (!canvas) return;
	const ctx = canvas.getContext('2d');
        const prizes = widgetState.wheelStatus?.prizes || [];
		if (prizes.length === 0) {
			ctx.clearRect(0, 0, canvas.width, canvas.height);
			ctx.fillStyle = '#737373';
			ctx.font = '16px sans-serif';
			ctx.textAlign = 'center';
			ctx.fillText(rhT('No prizes'), canvas.width / 2, canvas.height / 2);
			return;
		}

	const numSlices = prizes.length;
        const weights = prizes.map(prize => Math.max(1, Number(prize.weight) || 1));
        const totalWeight = weights.reduce((sum, weight) => sum + weight, 0);
	const centerX = canvas.width / 2;
	const centerY = canvas.height / 2;
	const radius = centerX - 8;

	ctx.clearRect(0, 0, canvas.width, canvas.height);

	ctx.save();
	ctx.translate(centerX, centerY);
	ctx.rotate(widgetState.wheelAngle);

        let passedWeight = 0;
	for (let i = 0; i < numSlices; i++) {
                const angle = (passedWeight / totalWeight) * 2 * Math.PI;
                const arc = (weights[i] / totalWeight) * 2 * Math.PI;
		ctx.beginPath();
		ctx.fillStyle = sliceColors[i % sliceColors.length];
		ctx.moveTo(0, 0);
		ctx.arc(0, 0, radius, angle, angle + arc);
		ctx.lineTo(0, 0);
		ctx.fill();
		ctx.lineWidth = 2;
		ctx.strokeStyle = '#ffffff';
		ctx.stroke();

		ctx.save();
		ctx.rotate(angle + arc / 2);
		ctx.textAlign = 'right';
		ctx.fillStyle = '#ffffff';
		ctx.font = 'bold 13px sans-serif';
		ctx.shadowColor = 'rgba(0,0,0,0.4)';
		ctx.shadowBlur = 3;
		const label = prizes[i].name.length > 15 ? prizes[i].name.substring(0, 14) + '…' : prizes[i].name;
		ctx.fillText(label, radius - 20, 5);
		ctx.restore();
                passedWeight += weights[i];
	}

	ctx.restore();

	ctx.beginPath();
	ctx.arc(centerX, centerY, 28, 0, 2 * Math.PI);
	ctx.fillStyle = '#ffffff';
	ctx.fill();
	ctx.lineWidth = 4;
	ctx.strokeStyle = '#0284c7';
	ctx.stroke();

	ctx.fillStyle = '#0284c7';
	ctx.font = 'bold 14px sans-serif';
	ctx.textAlign = 'center';
	ctx.fillText('WIN', centerX, centerY + 5);
}

async function executeSpin() {
	if (widgetState.isSpinning) return;
	const status = widgetState.wheelStatus;
	if (!status?.can_spin || !status.token) return;

	const btn = document.getElementById('rewardhub-wheel-spin-btn');
	const msg = document.getElementById('rewardhub-wheel-msg');
	widgetState.isSpinning = true;
	if (btn) btn.disabled = true;
	if (msg) msg.textContent = rhT('The wheel is spinning…');

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/wheel/spin'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ token: status.token })
		});
		const result = await res.json();

		if (!result.success) {
			widgetState.isSpinning = false;
			if (msg) msg.textContent = rhT('Error: {error}', { error: result.error || rhT('Spinning failed') });
			checkSpinButtonState();
			void loadWheelStatus();
			return;
		}

		const prizes = status.prizes || [];
		let targetIndex = 0;
		for (let i = 0; i < prizes.length; i++) {
			if (prizes[i].id === result.prize_id || prizes[i].name === result.prize) {
				targetIndex = i;
				break;
			}
		}

                const weights = prizes.map(prize => Math.max(1, Number(prize.weight) || 1));
                const totalWeight = weights.reduce((sum, weight) => sum + weight, 0);
                const priorWeight = weights.slice(0, targetIndex).reduce((sum, weight) => sum + weight, 0);
                const sliceCenterAngle = ((priorWeight + weights[targetIndex] / 2) / totalWeight) * 2 * Math.PI;
		const targetCanvasAngle = (3 * Math.PI / 2) - sliceCenterAngle;

		const currentNormalized = widgetState.wheelAngle % (2 * Math.PI);
		const fullRotations = 5 * 2 * Math.PI;
		let delta = (targetCanvasAngle - currentNormalized) % (2 * Math.PI);
		if (delta < 0) delta += 2 * Math.PI;

		const finalAngle = widgetState.wheelAngle + fullRotations + delta;
		const startAngle = widgetState.wheelAngle;
		const duration = 4000;
		const startTime = performance.now();

		function animate(time) {
			const elapsed = time - startTime;
			const progress = Math.min(1, elapsed / duration);
			const easeOut = 1 - Math.pow(1 - progress, 4);

			widgetState.wheelAngle = startAngle + (finalAngle - startAngle) * easeOut;
			renderWheel();

			if (progress < 1) {
				requestAnimationFrame(animate);
			} else {
				widgetState.isSpinning = false;
				const winText = result.points > 0
					? rhT('Congratulations! You won "{prize}"! (+{points} points credited)', { prize: result.prize, points: result.points })
					: rhT('Congratulations! You won "{prize}"!', { prize: result.prize });
				widgetState.showingResult = true;
				if (msg) msg.textContent = winText;

				launchConfetti();
				void loadWidgetData();
			}
		}

		requestAnimationFrame(animate);
	} catch (e) {
		console.error('RewardHub:', e);
		widgetState.isSpinning = false;
		if (msg) msg.textContent = rhT('Network error while spinning.');
		checkSpinButtonState();
	}
}

function launchConfetti() {
	const canvas = document.getElementById('rewardhub-confetti-canvas');
	if (!canvas) return;

	const dialog = canvas.closest('.rewardhub-modal-dialog');
	const width = dialog ? dialog.clientWidth : 400;
	const height = dialog ? dialog.clientHeight : 400;
	canvas.width = width;
	canvas.height = height;

	const ctx = canvas.getContext('2d');
	const colors = ['#0082c9', '#46ba61', '#e9322d', '#f0a000', '#8b5cf6'];
	const particleCount = 90;
	const gravity = 0.16;
	const particles = [];

	for (let i = 0; i < particleCount; i++) {
		particles.push({
			x: width / 2,
			y: height * 0.35,
			vx: (Math.random() - 0.5) * 9,
			vy: (Math.random() * -7) - 2,
			size: 5 + Math.random() * 5,
			color: colors[Math.floor(Math.random() * colors.length)],
			rotation: Math.random() * 360,
			rotationSpeed: (Math.random() - 0.5) * 14,
			shape: Math.random() > 0.5 ? 'rect' : 'circle'
		});
	}

	const durationMs = 2200;
	const startTime = performance.now();

	function frame(time) {
		const elapsed = time - startTime;
		const progress = Math.min(1, elapsed / durationMs);
		ctx.clearRect(0, 0, width, height);

		particles.forEach(p => {
			p.vy += gravity;
			p.x += p.vx;
			p.y += p.vy;
			p.rotation += p.rotationSpeed;

			ctx.save();
			ctx.globalAlpha = 1 - progress;
			ctx.translate(p.x, p.y);
			ctx.rotate((p.rotation * Math.PI) / 180);
			ctx.fillStyle = p.color;
			if (p.shape === 'rect') {
				ctx.fillRect(-p.size / 2, -p.size / 4, p.size, p.size / 2);
			} else {
				ctx.beginPath();
				ctx.arc(0, 0, p.size / 2, 0, 2 * Math.PI);
				ctx.fill();
			}
			ctx.restore();
		});

		if (progress < 1) {
			requestAnimationFrame(frame);
		} else {
			ctx.clearRect(0, 0, width, height);
		}
	}

	requestAnimationFrame(frame);
}

async function loadRewardsShop() {
	const container = document.getElementById('rewardhub-rewards-list-container');
	if (!container) return;

	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/rewards'));
		const data = await res.json();

		if (data.rewards && data.rewards.length > 0) {
			container.innerHTML = '';
			data.rewards.forEach(reward => {
				const card = document.createElement('div');
				card.className = 'rewardhub-reward-card-item';
				const canAfford = widgetState.userPoints >= reward.points;

				card.innerHTML = `
					<div>
						<div class="rewardhub-reward-title">${escapeHtml(reward.reward)}</div>
						<div class="rewardhub-reward-cost">${escapeHtml(rhT('{points} points required', { points: reward.points }))}</div>
					</div>
					<button class="rewardhub-btn-redeem" ${canAfford ? '' : 'disabled'} data-id="${escapeHtml(reward.id)}">
						${escapeHtml(canAfford ? rhT('Redeem') : rhT('Not enough P'))}
					</button>
				`;

				const btn = card.querySelector('.rewardhub-btn-redeem');
				if (canAfford) {
					btn.addEventListener('click', () => executeRedeem(reward.id, reward.reward, reward.points));
				}

				container.appendChild(card);
			});
		} else {
			container.innerHTML = `<div class="rewardhub-widget-loading">${escapeHtml(rhT('No rewards available in the shop.'))}</div>`;
		}
	} catch (e) {
		console.error('RewardHub:', e);
		container.innerHTML = `<div class="rewardhub-widget-loading">${escapeHtml(rhT('Shop could not be loaded.'))}</div>`;
	}
}

let widgetRedeemInFlight = false;

async function executeRedeem(rewardId, rewardName, pointsCost) {
	if (widgetRedeemInFlight) return;
	if (!confirm(rhT('Redeem "{reward}" for {points} points?', { reward: rewardName, points: pointsCost }))) {
		return;
	}

	widgetRedeemInFlight = true;
	try {
		const res = await rhFetch(OC.generateUrl('/apps/rewardhub/redeem'), {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ rewardId })
		});
		const result = await res.json();

		if (result.success) {
			alert(rhT('Redeemed: {reward}!', { reward: rewardName }));
			await loadWidgetData();
			void loadRewardsShop();
		} else {
			alert(rhT('Error: {error}', { error: result.error || rhT('Could not be redeemed') }));
		}
	} catch (e) {
		console.error('RewardHub:', e);
		alert(rhT('The request failed'));
	} finally {
		widgetRedeemInFlight = false;
	}
}
