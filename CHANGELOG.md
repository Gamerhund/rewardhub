# Changelog

Alle nennenswerten Änderungen an RewardHub stehen hier. Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/1.0.0/).

## [1.10.6] - 2026-12-22

### Behoben
- Benachrichtigungen (Abzeichen, Einlösungen) wurden von Nextcloud verworfen, weil das Icon keine absolute URL war
- App-Menü und Link im Dashboard-Widget zeigten seit 1.10.3 ins Leere; sie führen wieder auf die Hauptseite
- Glücksrad-Abklingzeit zählt nur noch echte Drehungen, nicht Belohnungen oder Schulungen mit „Glücksrad“ im Namen
- Rang: Stufen werden nach Punktgrenze sortiert; unter der ersten Stufe (z. B. nach einem Abzug) steht „Noch kein Rang“ statt „Höchste Stufe erreicht“
- Einlösen mit langen Benutzer-IDs (über 53 Zeichen) brach nach dem Abbuchen ab; ein Fehler bei der Benachrichtigung lässt Einlösen oder Punktevergabe nicht mehr scheitern
- Abzeichen „bestimmter Grund“ unterscheidet auf PostgreSQL nicht mehr nach Groß- und Kleinschreibung
- Zeitstempel werden in Ortszeit angezeigt (der Server speichert UTC); Türchen und Zeiträume öffnen nach der Zeitzone des Benutzers
- Saisonale Aufgaben kehren jedes Jahr wieder: Eine Meldung aus dem Vorjahr blockiert nicht mehr
- Bonus melden: Datenbankfehler werden nicht mehr als „schon gemeldet“ verschluckt
- Schulung abschließen ist jetzt alles oder nichts: Punkte und Status werden in einer Transaktion gebucht, die zuerst den Status umsetzt. Bricht die Anfrage mittendrin ab, wird nichts gebucht; ein zweiter Abschluss zahlt nicht erneut aus, auch nicht gleichzeitig
- Bonus-Freigabe: Abzeichen und Benachrichtigungen erst nach dem Speichern, nicht mehr für zurückgerollte Buchungen
- Sperren gibt nur noch ihr Besitzer frei; eine verspätete Anfrage löscht nicht mehr die Sperre einer anderen. Hängengebliebene Sperren gelten erst nach 5 statt 1 Minute als verwaist

### Hinzugefügt
- Jeder kann sich in den persönlichen Einstellungen selbst aus der Rangliste ausblenden; Admins sehen das in der Benutzerliste
- Datenschutz-Abschnitt in der README
- Laufzeittest: fünf gleichzeitige Schulungsabschlüsse, Rangliste ohne Benutzer-IDs und ohne Konten ohne Punkte, selbst ausblenden, Benachrichtigung kommt an, Menüeintrag, Schulungsliste ohne IDs, Einlösen mit langer Benutzer-ID

### Geändert
- Rangliste zeigt nur noch, wer schon Punkte bekommen hat, statt alle Konten der Instanz; schneller bei vielen Benutzern
- Schulungsliste für Mitarbeitende ohne Teilnehmer- und Admin-IDs, nur Belegung und „angemeldet“
- Persönliche Übersicht zeigt keine Platzierung, wenn die Rangliste abgeschaltet ist
- Dashboard-Widget fragt alle 60 statt 30 Sekunden nach und gar nicht, solange der Tab im Hintergrund ist
- Die Rangliste schickt keine Benutzer-IDs mehr an Mitarbeitende, nur Anzeigename, Punkte und eine Markierung für den eigenen Eintrag
- SECURITY.md: CodeQL-Abschnitt aktualisiert, Transaktionen beschrieben

## [1.10.5] - 2026-12-21

### Hinzugefügt
- Kleines Vorschaubild für die App-Liste im App Store

## [1.10.4] - 2026-12-21

### Geändert
- Beschreibung für den App Store neu aufgebaut, mit Bildern
- Neuinstallationen starten mit neutralen Platzhaltern („Belohnung 1“, „Preis 1“) statt Kaffee, Mittagessen oder freier Zeit; bestehende Installationen bleiben unverändert
- Release-Paket hat auch unter Windows gebaut LF-Zeilenenden

## [1.10.3] - 2026-12-19

### Geändert
- `RewardService` in Dienste nach Themen aufgeteilt: Einstellungen, Punktebuch, Abzeichen, Punkte/Rangliste, Shop, Glücksrad, Schulungen, Bonus, Übersicht; gemeinsame Datenbank-Helfer und Sperren in `Store`
- Controller aufgeteilt: Seiten und Sprache, Mitarbeiter-Aktionen, Punkte vergeben, drei Admin-Bereiche mit gemeinsamer Rechteprüfung; Adressen bleiben gleich
- Sicherheitstests prüfen jetzt jeden Controller und dass `/admin`-Adressen nur auf Admin-Aktionen zeigen

## [1.10.2] - 2026-12-19

### Geändert
- Lange Funktionen aufgeteilt (Einlösen, Glücksrad, Schulungen, Bonus, Admin-Einstellungen, Saison-Zeiträume, Übersicht); Prüfungen stehen jetzt in eigenen Hilfsfunktionen, Verhalten unverändert
- PHP mit Leerzeichen statt Tabs eingerückt

## [1.10.1] - 2026-12-19

### Geändert
- Sperren für Glücksrad und Einlösen benutzen SHA-256 statt MD5 für den Schlüssel
- Fehler beim Laden und Speichern landen zusätzlich in der Browser-Konsole
- Übergänge nennen ihre Eigenschaften statt `all`; der Dialog im Widget springt nicht, wenn das System weniger Bewegung wünscht
- Doppelte CSS-Regeln zusammengelegt, Code an mehreren Stellen vereinfacht (SonarCloud)

### Behoben
- Abzeichen „Bereit“ am Glücksrad im Widget: zu wenig Kontrast zwischen weißer Schrift und Grün

## [1.10.0] - 2026-12-19

### Hinzugefügt
- Englisch: die ganze App ist zweisprachig, Texte liegen in `l10n/` statt im Code (Englisch im Code, Deutsch in `l10n/de.json`)
- Sprachwahl beim ersten Öffnen (Automatisch wie Nextcloud, Deutsch, Englisch, jede weitere Sprache mit Datei in `l10n/`), änderbar in den persönlichen Einstellungen
- Benachrichtigungen, Fehlermeldungen und Verlauf in der gewählten Sprache; Startdaten bei Neuinstallation in der Sprache des Installierenden
- Laufzeittest in Nextcloud 33, 34 und 35 mit SQLite, MariaDB und PostgreSQL; PR-Kommentare mit Testergebnis und Labels; README-Abgleich per PR
- Sprachtest (`tests/l10n.test.js`): jeder Text übersetzt, keine Leichen, Platzhalter stimmen

### Behoben
- PostgreSQL: Punkte, Einlösen, Glücksrad und Bonus funktionierten nicht (Spalte `user` im SQL nicht maskiert)

## [1.9.0] - 2026-12-19

### Hinzugefügt
- Nextcloud 35 freigegeben
- Sicherheitstests (`tests/security-rules.test.js`), Security-Workflow mit Semgrep und CodeQL, Dependabot
- SECURITY.md, Issue- und PR-Vorlagen

### Behoben
- Bei einer Neuinstallation fehlten Ränge, Glücksrad-Preise, Belohnungen und Abzeichen (Nextcloud überspringt dabei `postSchemaChange()`); neuer Install-Schritt legt sie an

### Geprüft
- Neuinstallation auf Nextcloud 35.0.4 (MariaDB) und 34.0.7 (SQLite), Durchlauf in Firefox als Mitarbeiter und Admin

## [1.8.0] - 2026-12-18

### Geändert
- „Saisonaktionen & Türchen“ heißen jetzt **Bonus**: Aufgaben mit freiem Text, ganzjährig gültig; Zeitraum und Tag optional unter „Erweitert“
- Bonus ist standardmäßig aus und wird unter Allgemeine Einstellungen eingeschaltet
- Dashboard-Widget im Saison-Design komplett eingefärbt
- Bonus-Eintrag im Widget zeigt die Zahl offener Aufgaben

## [1.7.0] - 2026-12-18

### Hinzugefügt
- Saisonale Motive im Kopf von Hauptseite, Widget und persönlicher Übersicht (Tannen, Schneeflocken, Osterhase, Eier, Kürbisse, Fledermäuse, Feuerwerk, Blumen, Sonne, Blätter)
- Leichter Saison-Schein im Kopf von Widget und persönlicher Übersicht
- Motive stehen still bei `prefers-reduced-motion`

### Behoben
- Helle Motive waren auf hellem Hintergrund kaum sichtbar

## [1.6.2] - 2026-12-18

### Sicherheit
- Glücksrad, Einlösen und Schulungen laufen unter einer Datenbank-Sperre; parallele Anfragen können nicht mehr doppelt drehen, doppelt einlösen oder überbuchen
- Dreh-Token ist Pflicht und wird atomar verbraucht; höchstens ein offener Token pro Benutzer
- `random_int` statt `mt_rand` beim Glücksrad
- Admin-Eingaben werden auf Wertebereich, Länge und erlaubte Werte geprüft
- Punkte nur an existierende Benutzer und nur positive Werte
- Deaktivierte Konten erscheinen nicht in der Rangliste

### Behoben
- Schalter „Rangliste anzeigen“ hatte keine Wirkung
- Belohnungen auf der Hauptseite wurden ohne Rückfrage eingelöst
- `info.xml` entspricht jetzt dem App-Store-Schema

### Hinzugefügt
- `scripts/build-release.sh` baut das App-Store-Paket aus dem committeten Stand

## [1.6.1] - 2026-12-18

### Behoben
- Benutzer ohne Admin-Rechte bekamen bei allen Aufrufen 403 (`#[NoAdminRequired]` fehlte)
- Hauptseite scheiterte am CSRF-Check (`#[NoCSRFRequired]` für Seitenaufrufe)
- Firefox: Glücksrad- und Shop-Dialog waren auf die Größe der Dashboard-Kachel begrenzt
- Hauptseite nutzte nicht die volle Breite
- Widget lud `domain.js` und `seasonal.js` nicht
- Gewinnmeldung im Widget wurde sofort überschrieben
- Ranglistenplatz auf der Hauptseite blieb leer

### Hinzugefügt
- Menüeintrag „RewardHub“ in der Kopfleiste
- Link vom Widget zur Hauptseite

## [1.6.0] - Unreleased

### Hinzugefügt
- Saisonale Designs für Frühling, Sommer, Herbst, Winter, Ostern, Halloween, Weihnachten, Silvester und Neujahr; jedes Thema ist im Design-Bereich separat schaltbar
- Saisonaktionen mit 23 Weihnachts-, 4 Oster- und 8 Halloween-Türchen; freie Türchen können zufällig belegt werden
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
