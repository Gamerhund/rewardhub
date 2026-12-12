# Changelog

Alle nennenswerten Änderungen an RewardHub stehen hier. Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/1.0.0/).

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
