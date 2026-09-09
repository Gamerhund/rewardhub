<?php

declare(strict_types=1);

script('rewardhub', 'app');
style('rewardhub', 'style');

/** @var array $_ */
?>

<div id="rewardhub-app" class="rewardhub-app">
	<div class="rewardhub-container">
		<div class="rewardhub-header">
			<h1>RewardHub</h1>
			<p>Mitarbeiter-Belohnungssystem</p>
		</div>

		<div class="rewardhub-main">
			<div class="rewardhub-points-section">
				<div class="rewardhub-points-card">
					<div class="rewardhub-points-value" id="rewardhub-points">...</div>
					<div class="rewardhub-points-label">Punkte</div>
				</div>
				<div class="rewardhub-level-card">
					<div class="rewardhub-level" id="rewardhub-level">...</div>
					<div class="rewardhub-rank" id="rewardhub-rank">...</div>
				</div>
			</div>

			<div class="rewardhub-progress-section">
				<h3>Nächstes Ziel</h3>
				<div class="rewardhub-progress-bar">
					<div class="rewardhub-progress-fill" id="rewardhub-progress-fill"></div>
				</div>
				<div class="rewardhub-progress-text" id="rewardhub-progress-text">...</div>
			</div>

			<div class="rewardhub-badges-section">
				<h3>Abzeichen</h3>
				<div class="rewardhub-badges" id="rewardhub-badges">
				</div>
			</div>

			<div class="rewardhub-wheel-section">
				<h3>Glücksrad</h3>
				<div class="rewardhub-wheel-container">
					<div class="rewardhub-wheel" id="rewardhub-wheel">
						<div class="rewardhub-wheel-segment" data-prize="15 Min früher">🎁</div>
						<div class="rewardhub-wheel-segment" data-prize="Kaffee">☕</div>
						<div class="rewardhub-wheel-segment" data-prize="Snack">🍪</div>
						<div class="rewardhub-wheel-segment" data-prize="Wunschlied">🎵</div>
						<div class="rewardhub-wheel-segment" data-prize="10 Punkte">⭐</div>
					</div>
					<button class="rewardhub-wheel-button" id="rewardhub-spin-button" disabled>
						🎁 Belohnung drehen
					</button>
				</div>
				<div class="rewardhub-wheel-result" id="rewardhub-wheel-result"></div>
			</div>

			<div class="rewardhub-activities-section">
				<h3>Letzte Aktivitäten</h3>
				<div class="rewardhub-activities" id="rewardhub-activities">
				</div>
			</div>

			<div class="rewardhub-rewards-section">
				<h3>Belohnungen einlösen</h3>
				<div class="rewardhub-rewards" id="rewardhub-rewards">
				</div>
			</div>

			<div class="rewardhub-leaderboard-section">
				<h3>Rangliste</h3>
				<div class="rewardhub-leaderboard" id="rewardhub-leaderboard">
				</div>
			</div>
		</div>
	</div>
</div>
