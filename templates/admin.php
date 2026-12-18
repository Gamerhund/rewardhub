<?php

declare(strict_types=1);

script('rewardhub', 'domain');
script('rewardhub', 'seasonal');
script('rewardhub', 'admin');
style('rewardhub', 'admin');

/** @var array $_ */
?>

<div id="rewardhub-admin" class="rewardhub-admin">
	<div class="rewardhub-admin-header">
		<h1>RewardHub Administration</h1>
		<p>Punkte vergeben, Regeln festlegen und Belohnungen definieren</p>
	</div>

	<div class="rewardhub-admin-sections">
		<div class="rewardhub-admin-section">
			<h2>Punkte vergeben</h2>
			<form id="rewardhub-award-form" class="rewardhub-form">
				<div class="rewardhub-form-group">
					<label for="rewardhub-user">Benutzer</label>
					<select id="rewardhub-user" name="user" required>
						<option value="">Benutzer auswählen...</option>
					</select>
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-points">Punkte</label>
					<input type="number" id="rewardhub-points" name="points" required placeholder="z.B. 10">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-reason">Grund</label>
					<input type="text" id="rewardhub-reason" name="reason" required placeholder="z.B. Kunde gelobt, Kollegen geholfen ...">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-comment">Kommentar (optional)</label>
					<textarea id="rewardhub-comment" name="comment" rows="3"></textarea>
				</div>
				<div class="rewardhub-form-actions">
					<button type="submit" class="rewardhub-button rewardhub-button-primary">Punkte vergeben</button>
					<button type="button" class="rewardhub-button rewardhub-button-secondary" id="rewardhub-deduct-button">Punkte abziehen</button>
				</div>
			</form>
		</div>

		<div class="rewardhub-admin-section">
			<h2>Belohnungen verwalten</h2>
			<div class="rewardhub-rewards-list" id="rewardhub-admin-rewards">
			</div>
			<form id="rewardhub-add-reward-form" class="rewardhub-form">
				<h3>Neue Belohnung hinzufügen</h3>
				<div class="rewardhub-form-group">
					<label for="rewardhub-new-reward-points">Punkte</label>
					<input type="number" id="rewardhub-new-reward-points" name="points" required placeholder="z.B. 50">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-new-reward-name">Belohnung</label>
					<input type="text" id="rewardhub-new-reward-name" name="reward" required placeholder="z.B. Kaffee">
				</div>
				<div class="rewardhub-form-actions">
					<button type="submit" class="rewardhub-button rewardhub-button-primary">Belohnung hinzufügen</button>
				</div>
			</form>
		</div>

		<div class="rewardhub-admin-section">
			<h2>Rangliste</h2>
			<p class="rewardhub-section-desc">Alle Mitarbeiter, sortiert nach Punkten. Mit dem Button rechts legst du fest, wer im öffentlichen Widget auftaucht.</p>
			<label class="rewardhub-sort-control" for="rewardhub-admin-user-sort">
				Sortieren
				<select id="rewardhub-admin-user-sort" class="rewardhub-sort-select">
					<option value="points_desc">Punkte absteigend</option>
					<option value="points_asc">Punkte aufsteigend</option>
					<option value="name_asc">Name A–Z</option>
					<option value="name_desc">Name Z–A</option>
				</select>
			</label>
			<div class="rewardhub-admin-leaderboard" id="rewardhub-admin-leaderboard">
			</div>
		</div>

		<div class="rewardhub-admin-section">
			<h2>Level & Ränge konfigurieren</h2>
			<p class="rewardhub-section-desc">Definiere die Rangstufen und ab welcher Punktzahl ein Benutzer welchen Rang erreicht.</p>
			<form id="rewardhub-levels-form" class="rewardhub-form">
				<div id="rewardhub-levels-dynamic-container" class="rewardhub-levels-dynamic">
				</div>
				<div class="rewardhub-form-actions">
					<button type="button" class="rewardhub-button rewardhub-button-secondary" id="rewardhub-add-level-row-btn">+ Weitere Stufe hinzufügen</button>
					<button type="submit" class="rewardhub-button rewardhub-button-primary">Ränge speichern</button>
				</div>
			</form>
		</div>

		<div class="rewardhub-admin-section">
			<h2>Glücksrad-Preise verwalten</h2>
			<div class="rewardhub-wheel-prizes-list" id="rewardhub-admin-wheel-prizes">
			</div>
			<form id="rewardhub-add-prize-form" class="rewardhub-form">
				<h3>Neuen Preis hinzufügen</h3>
				<div class="rewardhub-form-group">
					<label for="rewardhub-prize-name">Preis-Bezeichnung</label>
					<input type="text" id="rewardhub-prize-name" name="prize_name" required placeholder="z.B. Kaffee, 15 Min Pause, 25 Bonuspunkte">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-prize-points">Punkte (optional, wenn Sachpreis dann 0)</label>
					<input type="number" id="rewardhub-prize-points" name="points" value="0" min="0">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-prize-weight">Wahrscheinlichkeit / Gewichtung</label>
					<input type="number" id="rewardhub-prize-weight" name="weight" value="10" min="1">
				</div>
				<div class="rewardhub-form-actions">
					<button type="submit" class="rewardhub-button rewardhub-button-primary">Preis hinzufügen</button>
				</div>
			</form>
		</div>

		<div class="rewardhub-admin-section">
			<h2>Schulungen & Kalender-Termine</h2>
			<form id="rewardhub-training-form" class="rewardhub-form">
				<h3>Neuen Termin / Schulung anlegen</h3>
				<div class="rewardhub-form-group">
					<label for="rewardhub-training-name">Bezeichnung / Thema</label>
					<input type="text" id="rewardhub-training-name" name="training_name" required placeholder="z.B. Nextcloud Schulung, Brandschutz...">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-training-calendar-id">Kalender-Termin ID / Verknüpfung (optional)</label>
					<input type="text" id="rewardhub-training-calendar-id" name="calendar_event_id" placeholder="z.B. event-1234">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-training-points">Gesamtpunkte</label>
					<input type="number" id="rewardhub-training-points" name="training_points" required value="100" min="1">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-training-participants">Maximale Teilnehmeranzahl</label>
					<input type="number" id="rewardhub-training-participants" name="training_participants" required value="3" min="1">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-training-distribution">Punkteverteilung</label>
					<select id="rewardhub-training-distribution" name="training_distribution">
						<option value="equal">Gleichmäßig aufteilen (z.B. 100 Punkte / 3 Personen = je 33 P)</option>
						<option value="first_only">Nur der Erste / Schnellste bekommt alle Punkte</option>
						<option value="top_three">Staffelung Top 3 (1. Platz 50%, 2. Platz 30%, 3. Platz 20%)</option>
					</select>
				</div>
				<div class="rewardhub-form-actions">
					<button type="submit" class="rewardhub-button rewardhub-button-primary">Termin erstellen</button>
				</div>
			</form>

			<h3 style="margin-top: 24px;">Aktive Schulungen & Teilnehmer</h3>
			<label class="rewardhub-sort-control" for="rewardhub-admin-trainings-sort">
				Sortieren
				<select id="rewardhub-admin-trainings-sort" class="rewardhub-sort-select">
					<option value="open_first">Offene zuerst</option>
					<option value="newest">Neueste zuerst</option>
					<option value="title">Titel A–Z</option>
					<option value="points_desc">Punkte absteigend</option>
				</select>
			</label>
			<div id="rewardhub-admin-trainings-list" class="rewardhub-trainings-list">
			</div>
		</div>

		<div class="rewardhub-admin-section">
			<h2>Bonus</h2>
			<p class="rewardhub-section-desc">Lege Bonus-Aufgaben mit freiem Text an. Mitarbeitende melden sie als erledigt, die Punkte gibt es erst nach deiner Prüfung. <strong id="rewardhub-bonus-state">Bonus ist für Mitarbeitende ausgeschaltet</strong> – einschalten unter „Allgemeine Einstellungen“.</p>
			<form id="rewardhub-seasonal-event-form" class="rewardhub-form">
				<h3>Neue Bonus-Aufgabe anlegen</h3>
				<div class="rewardhub-form-group">
					<label for="rewardhub-seasonal-title">Titel der Aufgabe</label>
					<input type="text" id="rewardhub-seasonal-title" name="title" maxlength="128" required>
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-seasonal-description">Beschreibung</label>
					<textarea id="rewardhub-seasonal-description" name="description" rows="3" maxlength="2000"></textarea>
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-seasonal-points">Punkte nach Prüfung</label>
					<input type="number" id="rewardhub-seasonal-points" name="points" value="10" min="1" max="100000" required>
				</div>
				<details class="rewardhub-bonus-advanced">
					<summary>Erweitert: nur in einem bestimmten Zeitraum anbieten</summary>
					<div class="rewardhub-form-group">
						<label for="rewardhub-seasonal-season">Zeitraum</label>
						<select id="rewardhub-seasonal-season" name="season">
							<option value="bonus" selected>Immer (ganzjährig)</option>
							<option value="christmas">Weihnachten (1.–26.12.)</option>
							<option value="easter">Ostern (Karfreitag–Ostermontag)</option>
							<option value="halloween">Halloween (24.10.–1.11.)</option>
							<option value="silvester">Silvester (27.–31.12.)</option>
							<option value="newyear">Neujahr (1.–7.1.)</option>
							<option value="spring">Frühling</option>
							<option value="summer">Sommer</option>
							<option value="autumn">Herbst</option>
							<option value="winter">Winter</option>
						</select>
					</div>
					<div class="rewardhub-form-group" id="rewardhub-seasonal-door-group" hidden>
						<label for="rewardhub-seasonal-door">Tag im Zeitraum (optional)</label>
						<input type="number" id="rewardhub-seasonal-door" name="door_number" value="0" min="0" max="23">
						<p class="rewardhub-section-desc">Nur bei Weihnachten, Ostern und Halloween: Die Aufgabe öffnet erst an diesem Tag. 0 = zufälliger freier Tag.</p>
					</div>
				</details>
				<div class="rewardhub-form-actions">
					<button type="submit" class="rewardhub-button rewardhub-button-primary">Bonus-Aufgabe anlegen</button>
				</div>
			</form>
			<h3>Bonus-Aufgaben</h3>
			<label class="rewardhub-sort-control" for="rewardhub-admin-seasonal-sort">
				Sortieren
				<select id="rewardhub-admin-seasonal-sort" class="rewardhub-sort-select">
					<option value="door">Zeitraum</option>
					<option value="title">Titel A–Z</option>
					<option value="points_desc">Punkte absteigend</option>
				</select>
			</label>
			<div id="rewardhub-admin-seasonal-events" class="rewardhub-seasonal-admin-list"></div>
			<h3>Offene Einreichungen</h3>
			<label class="rewardhub-sort-control" for="rewardhub-admin-seasonal-claims-sort">
				Sortieren
				<select id="rewardhub-admin-seasonal-claims-sort" class="rewardhub-sort-select">
					<option value="newest">Neueste zuerst</option>
					<option value="name">Name A–Z</option>
					<option value="points_desc">Punkte absteigend</option>
				</select>
			</label>
			<div id="rewardhub-admin-seasonal-claims" class="rewardhub-seasonal-admin-list"></div>
		</div>

		<div class="rewardhub-admin-section">
			<h2>Allgemeine Einstellungen</h2>
			<form id="rewardhub-settings-form" class="rewardhub-form">
				<h3>Design</h3>
				<div class="rewardhub-form-group">
					<label>
						<input type="checkbox" id="rewardhub-seasonal-design-enabled" name="seasonal_design_enabled" checked>
						Saisonale Designs automatisch aktivieren
					</label>
					<p class="rewardhub-section-desc">Schaltet Feiertags- und Jahreszeitenfarben automatisch zum passenden Kalenderzeitraum ein. Einzelne Themen kannst du hier separat abschalten.</p>
					<fieldset class="rewardhub-theme-options">
						<legend>Design-Themen</legend>
						<label><input type="checkbox" data-seasonal-theme="easter" checked> Ostern</label>
						<label><input type="checkbox" data-seasonal-theme="halloween" checked> Halloween</label>
						<label><input type="checkbox" data-seasonal-theme="christmas" checked> Weihnachten</label>
						<label><input type="checkbox" data-seasonal-theme="silvester" checked> Silvester</label>
						<label><input type="checkbox" data-seasonal-theme="newyear" checked> Neujahr</label>
						<label><input type="checkbox" data-seasonal-theme="spring" checked> Frühling</label>
						<label><input type="checkbox" data-seasonal-theme="summer" checked> Sommer</label>
						<label><input type="checkbox" data-seasonal-theme="autumn" checked> Herbst</label>
						<label><input type="checkbox" data-seasonal-theme="winter" checked> Winter</label>
					</fieldset>
				</div>
				<h3>Funktionen</h3>
				<div class="rewardhub-form-group">
					<label>
						<input type="checkbox" id="rewardhub-bonus-enabled" name="bonus_enabled">
						Bonus für Mitarbeitende anzeigen
					</label>
					<p class="rewardhub-section-desc">Standardmäßig aus. Eingeschaltet erscheint „Bonus“ auf der RewardHub-Seite und im Dashboard-Widget.</p>
				</div>
				<div class="rewardhub-form-group">
					<label>
						<input type="checkbox" id="rewardhub-leaderboard-enabled" name="leaderboard_enabled" checked>
						Rangliste im Widget aktivieren
					</label>
				</div>
				<div class="rewardhub-form-group">
					<label>
						<input type="checkbox" id="rewardhub-wheel-enabled" name="wheel_enabled" checked>
						Glücksrad aktivieren
					</label>
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-wheel-threshold">Mindestpunkte zum Drehen</label>
					<input type="number" id="rewardhub-wheel-threshold" name="wheel_threshold" value="100" min="0">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-wheel-cooldown">Abklingzeit (in Stunden)</label>
					<input type="number" id="rewardhub-wheel-cooldown" name="wheel_cooldown" value="24" min="1">
				</div>
				<div class="rewardhub-form-actions">
					<button type="submit" class="rewardhub-button rewardhub-button-primary">Einstellungen speichern</button>
				</div>
			</form>
		</div>

		<div class="rewardhub-admin-section">
			<h2>Abzeichen konfigurieren</h2>
			<p class="rewardhub-section-desc">Lege fest, unter welcher Bedingung ein Mitarbeiter ein Abzeichen automatisch erhält.</p>
			<div id="rewardhub-admin-badges" class="rewardhub-admin-badges-list">
			</div>

			<h3 style="margin-top: 24px;">Neues Abzeichen hinzufügen</h3>
			<form id="rewardhub-add-badge-form" class="rewardhub-form">
				<div class="rewardhub-form-group">
					<label for="rewardhub-badge-name">Name</label>
					<input type="text" id="rewardhub-badge-name" name="name" required placeholder="z.B. Frühaufsteher">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-badge-description">Beschreibung</label>
					<input type="text" id="rewardhub-badge-description" name="description" placeholder="z.B. 5x pünktlich zur Frühschicht">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-badge-condition-type">Bedingung</label>
					<select id="rewardhub-badge-condition-type" name="conditionType">
						<option value="points_total">Gesamtpunkte erreicht</option>
						<option value="activity_count">Anzahl Punkte-Einträge erreicht</option>
						<option value="reason_count">Bestimmter Grund X-mal vergeben</option>
					</select>
				</div>
				<div class="rewardhub-form-group" id="rewardhub-badge-reason-group" style="display: none;">
					<label for="rewardhub-badge-reason">Grund enthält</label>
					<input type="text" id="rewardhub-badge-reason" name="reasonFilter" placeholder="z.B. Hilfe">
				</div>
				<div class="rewardhub-form-group">
					<label for="rewardhub-badge-threshold">Schwellenwert</label>
					<input type="number" id="rewardhub-badge-threshold" name="threshold" value="10" min="1">
				</div>
				<div class="rewardhub-form-actions">
					<button type="submit" class="rewardhub-button rewardhub-button-primary">Abzeichen hinzufügen</button>
				</div>
			</form>
		</div>

		<div class="rewardhub-admin-section">
			<h2>Letzte Einlösungen</h2>
			<p class="rewardhub-section-desc">Wer hat was zuletzt gegen Punkte eingetauscht – als Nachweis, ohne extra nachfragen zu müssen.</p>
			<div id="rewardhub-admin-redemptions" class="rewardhub-admin-redemptions-list">
			</div>
		</div>
	</div>
</div>
