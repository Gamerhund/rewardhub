<?php

declare(strict_types=1);

script('rewardhub', 'domain');
script('rewardhub', 'seasonal');
script('rewardhub', 'widget');
style('rewardhub', 'widget');
style('rewardhub', 'seasonal-decor');

/** @var array $_ */
?>

<div id="rewardhub-widget" class="rewardhub-widget">
	<div class="rewardhub-widget-header">
		<div class="rewardhub-widget-title-row">
			<span class="rewardhub-widget-title">Rangliste</span>
			<span class="rewardhub-widget-user-points" id="rewardhub-widget-my-points">... Punkte</span>
		</div>
	</div>

	<div class="rewardhub-widget-content">
		<div class="rewardhub-widget-leaderboard-container">
			<div class="rewardhub-widget-leaderboard" id="rewardhub-widget-leaderboard">
				<div class="rewardhub-widget-loading">Rangliste wird geladen...</div>
			</div>
		</div>

		<div class="rewardhub-widget-actions">
			<div class="rewardhub-widget-action-item" id="rewardhub-widget-wheel-trigger">
				<div class="rewardhub-action-left">
					<span class="rewardhub-action-label">Glücksrad</span>
				</div>
				<div class="rewardhub-action-right">
					<span class="rewardhub-wheel-timer-badge" id="rewardhub-wheel-timer-badge">Prüfe...</span>
				</div>
			</div>

			<div class="rewardhub-widget-action-item" id="rewardhub-widget-rewards-trigger">
				<div class="rewardhub-action-left">
					<span class="rewardhub-action-label">Belohnungen</span>
				</div>
				<div class="rewardhub-action-right">
					<span class="rewardhub-rewards-badge">Shop öffnen →</span>
				</div>
			</div>

			<a class="rewardhub-widget-action-item rewardhub-widget-app-link" id="rewardhub-widget-app-link" href="#" hidden>
				<div class="rewardhub-action-left">
					<span class="rewardhub-action-label">Bonus</span>
				</div>
				<div class="rewardhub-action-right">
					<span class="rewardhub-rewards-badge" id="rewardhub-widget-bonus-badge">Öffnen →</span>
				</div>
			</a>
		</div>
	</div>

	<div id="rewardhub-wheel-modal" class="rewardhub-modal" style="display: none;">
		<div class="rewardhub-modal-overlay"></div>
		<div class="rewardhub-modal-dialog">
			<canvas id="rewardhub-confetti-canvas"></canvas>
			<button class="rewardhub-modal-close" id="rewardhub-wheel-modal-close">&times;</button>
			<div class="rewardhub-modal-header">
				<h3>Glücksrad drehen</h3>
				<p id="rewardhub-modal-points-info">Punkte: ...</p>
			</div>
			<div class="rewardhub-modal-body">
				<div class="rewardhub-wheel-wrapper">
					<div class="rewardhub-wheel-pointer">▼</div>
					<canvas id="rewardhub-canvas-wheel" width="320" height="320"></canvas>
				</div>
				<div class="rewardhub-wheel-controls">
					<button id="rewardhub-wheel-spin-btn" class="rewardhub-btn-spin">Glücksrad drehen!</button>
				</div>
				<div id="rewardhub-wheel-msg" class="rewardhub-wheel-msg"></div>
			</div>
		</div>
	</div>

	<div id="rewardhub-rewards-modal" class="rewardhub-modal" style="display: none;">
		<div class="rewardhub-modal-overlay"></div>
		<div class="rewardhub-modal-dialog">
			<button class="rewardhub-modal-close" id="rewardhub-rewards-modal-close">&times;</button>
			<div class="rewardhub-modal-header">
				<h3>Punkte-Shop: Belohnungen</h3>
				<p id="rewardhub-rewards-balance">Dein Guthaben: ... Punkte</p>
			</div>
			<div class="rewardhub-modal-body">
				<div id="rewardhub-rewards-list-container" class="rewardhub-rewards-grid">
					<div class="rewardhub-widget-loading">Belohnungen werden geladen...</div>
				</div>
			</div>
		</div>
	</div>
</div>
