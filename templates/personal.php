<?php

declare(strict_types=1);

script('rewardhub', 'domain');
script('rewardhub', 'seasonal');
script('rewardhub', 'personal');
style('rewardhub', 'personal');
style('rewardhub', 'seasonal-decor');

/** @var array $_ */
?>

<div id="rewardhub-personal" class="rewardhub-personal">
	<div class="rewardhub-personal-header">
		<h1>RewardHub - Persönliche Übersicht</h1>
		<p>Deine Punkte, erworbenen Ränge, Auszeichnungen und Prämien</p>
	</div>

	<div class="rewardhub-personal-sections">
		<div class="rewardhub-personal-section">
			<h2>Punktestand & Rang</h2>
			<div class="rewardhub-points-overview">
				<div class="rewardhub-points-value" id="rewardhub-points">...</div>
				<div class="rewardhub-points-label">Aktuelle Punkte</div>
				<div class="rewardhub-level" id="rewardhub-level">...</div>
				<div class="rewardhub-personal-rank" id="rewardhub-rank-badge" style="margin-top: 6px; font-weight: 600; color: var(--color-primary);">Rang: ...</div>
			</div>
			<div class="rewardhub-progress-section" style="margin-top: 14px;">
				<div class="rewardhub-progress-bar">
					<div class="rewardhub-progress-fill" id="rewardhub-progress-fill" style="width: 0%;"></div>
				</div>
				<div class="rewardhub-progress-text" id="rewardhub-progress-text" style="font-size: 12px; margin-top: 4px; color: var(--color-text-maxcontrast);">...</div>
			</div>
		</div>

		<div class="rewardhub-personal-section">
			<h2>Letzter Punkteerhalt</h2>
			<div id="rewardhub-last-received-card" class="rewardhub-last-received-box" style="padding: 16px; background: var(--color-background-dark); border-radius: var(--border-radius); min-height: 80px;">
				<div style="color: var(--color-text-maxcontrast); font-size: 13px;">Wird geladen...</div>
			</div>
		</div>

		<div class="rewardhub-personal-section">
			<h2>Deine Auszeichnungen & Abzeichen</h2>
			<div class="rewardhub-badges" id="rewardhub-badges">
			</div>
		</div>

		<div class="rewardhub-personal-section">
			<h2>Punkte-Möglichkeiten & Schulungen</h2>
			<label class="rewardhub-sort-control" for="rewardhub-personal-trainings-sort">
				Sortieren
				<select id="rewardhub-personal-trainings-sort" class="rewardhub-sort-select">
					<option value="newest">Neueste zuerst</option>
					<option value="title">Titel A–Z</option>
					<option value="points_desc">Punkte absteigend</option>
				</select>
			</label>
			<div id="rewardhub-personal-trainings" class="rewardhub-trainings-list">
				<div style="color: var(--color-text-maxcontrast); font-size: 13px;">Wird geladen...</div>
			</div>
		</div>

		<div class="rewardhub-personal-section">
			<h2>Punkte-Shop: Belohnungen einlösen</h2>
			<div class="rewardhub-rewards" id="rewardhub-rewards">
			</div>
		</div>

		<div class="rewardhub-personal-section">
			<h2>Aktivitäten-Verlauf</h2>
			<div class="rewardhub-activities" id="rewardhub-activities">
			</div>
		</div>
	</div>
</div>
