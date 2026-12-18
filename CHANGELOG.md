# Changelog

Alle nennenswerten Änderungen an RewardHub stehen hier. Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/1.0.0/).

## [1.6.1] - Unreleased

### Behoben
- Normale Mitarbeiter (keine Admins) bekamen bei allen Aufrufen (Punkte, Rangliste, Glücksrad, Türchen, persönliche Übersicht) einen 403-Fehler: Nutzer-Endpunkte tragen jetzt `#[NoAdminRequired]`
- Hauptseite `/apps/rewardhub/` scheiterte am CSRF-Check; Seitenaufrufe tragen jetzt `#[NoCSRFRequired]`
- Firefox: Glücksrad- und Shop-Fenster im Dashboard-Widget waren auf die Größe der Kachel beschränkt (Nextclouds `backdrop-filter` macht `position: fixed` dort relativ zur Kachel). Die Fenster hängen jetzt direkt an `<body>`
- Hauptseite schrumpfte im Nextcloud-Flex-Layout auf eine Spaltenbreite; sie füllt jetzt die volle Breite, der Saisonkalender läuft über die ganze Zeile
- Dashboard-Widget lud `domain.js` und `seasonal.js` nicht (HTML-Escaping und Saisondesign fehlten dort)
- Gewinnmeldung im Widget wurde sofort vom Abklingzeit-Hinweis überschrieben
- Ranglistenplatz auf der Hauptseite blieb bei „...“

### Hinzugefügt
- Menüeintrag „RewardHub“ in der Nextcloud-Kopfleiste (Hauptseite mit Türchen, Glücksrad und Rangliste)
- Eintrag „Saisonaktionen & Türchen“ im Dashboard-Widget; der Widget-Link führt jetzt zur Hauptseite
- Saisonaler Hintergrund und hervorgehobene offene Türchen im Saisonkalender

## [1.6.0] - Unreleased

### Hinzugefügt
- Saisonale Designs für Frühling, Sommer, Herbst, Winter, Ostern, Halloween, Weihnachten, Silvester und Neujahr; jedes Thema ist im Design-Bereich separat schaltbar
- Saisonaktionen mit 23 Weihnachts-, 4 Oster- und 8 Halloween-Türchen; freie Türchen werden auf Wunsch zufällig belegt
- Punkte-Einreichungen mit Admin-Prüfung, damit dieselbe Saisonaktion pro Nutzer nur einmal vergütet wird
- Sortierung für Ranglisten, Schulungen, Saisonaktionen und offene Einreichungen
- Lokale Tests für Feiertagsdaten, Türchen-Freischaltung, Sortierung und HTML-Escaping

### Behoben
- Dynamische Namen und Beschreibungen werden vor der HTML-Ausgabe escaped
- Hauptansicht zeigt Abzeichen-Namen statt `[object Object]`

## [1.5.0] - Unreleased

### Hinzugefügt
- Saisonale Designfarben für Ostern, Halloween und Weihnachten mit automatischem Kalenderwechsel und Admin-Schalter
- Glücksradsegmente spiegeln die konfigurierten Gewichte sichtbar wider

### Geändert
- Glücksrad auf der Hauptseite zeigt die konfigurierten Preise an und landet sichtbar auf dem tatsächlich gezogenen Preis

### Behoben
- Wheel-Canvas im Widget erhält eine ausdrückliche responsive CSS-Größe
- Glücksrad zeigt keine erfundenen Standardpreise, wenn keine Preise konfiguriert sind

## [1.4.0] - 2026-09-16

### Hinzugefügt
- Benachrichtigung für Nutzer und Admins bei einer eingelösten Belohnung
- Liste der letzten Einlösungen in der Administration

### Geprüft
- SQLite-Kompatibilität für Schema und repräsentative Abfragen

## [1.3.1] - 2026-09-09

### Hinzugefügt
- Konfigurierbare Abzeichen unter Administration (Name, Beschreibung, Bedingung, Schwellenwert)
- Benachrichtigung, sobald ein neues Abzeichen erreicht wird
- Rangliste zeigt alle echten Nextcloud-Benutzer, einzelne ausblendbar
- Echte Benutzerauswahl beim Punkte-Vergeben statt Freitext

### Behoben
- Realistische Nextcloud-Versionsangabe (33–34 statt einer erfundenen Zukunftsversion)
- CSRF-Token wird bei allen Anfragen korrekt mitgeschickt
- Diverse Datenbank-Kompatibilitätsprobleme auf MariaDB

## [1.0.0] - 2026-09-05

### Hinzugefügt
- Erste Version: Punkte, Ränge, Glücksrad, Belohnungen, Dashboard-Widget
