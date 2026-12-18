# Changelog

Alle nennenswerten Änderungen an RewardHub stehen hier. Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/1.0.0/).

## [1.8.0] - 2026-12-18

### Geändert
- „Saisonaktionen & Türchen“ heißt jetzt **Bonus**: Bonus-Aufgaben mit freiem Titel, Text und Punkten, ganzjährig gültig. Saison und Tag sind nur noch eine Option unter „Erweitert“
- Bonus ist **standardmäßig ausgeschaltet** und wird unter Administration → Allgemeine Einstellungen → „Bonus für Mitarbeitende anzeigen“ eingeschaltet. Ausgeschaltet erscheint er weder auf der Hauptseite noch im Dashboard-Widget, und Einreichungen werden abgelehnt
- Dashboard-Widget im Saison-Design ist jetzt **komplett eingefärbt** (Verlauf wie im Kopf der Hauptseite), nicht nur der Kopfbereich hinter den Motiven; Zeilen und Buttons liegen gut lesbar darauf
- Der Bonus-Eintrag im Widget zeigt, wie viele Bonus-Aufgaben offen sind

## [1.7.0] - 2026-12-18

### Hinzugefügt
- Saisonale Motive im Kopfbereich von Hauptseite, Dashboard-Widget und persönlicher Übersicht: Schneeflocken und Tannen zu Weihnachten, Osterhase und bemalte Eier zu Ostern, Kürbisse/Fledermäuse/Gespenster zu Halloween, Feuerwerk zu Silvester, Blumen im Frühling, Sonne im Sommer, fallende Blätter im Herbst, Sterne im Winter – alles eigene, einfache Vektorgrafiken, ohne externe Bilder oder Schriften
- Dashboard-Widget und persönliche Übersicht bekommen dabei erstmals einen leichten, themenfarbenen Schein im Kopf (vorher nur ein schmaler Rand) – macht das „kleine Feld im Hauptmenü“ auf Wunsch bunter
- Jede Ansicht zeigt eine andere, aber immer gleich bleibende Auswahl/Anordnung der Motive (kein Neu-Mischen bei jedem Laden); das Dashboard-Widget zeigt eine kleinere, dezentere Auswahl als die volle Seite
- `prefers-reduced-motion: reduce` friert die Motive ein, statt sie zu animieren

### Behoben
- Helle Motive (Schneeflocke, Funkeln) wären auf hellem Grund unsichtbar gewesen: alle Motive bekommen jetzt einen doppelten „Sticker“-Schatten, der sie auf hellem wie dunklem Untergrund lesbar hält

## [1.6.2] - 2026-12-18

### Sicherheit
- Glücksrad: Parallele Anfragen (mehrere Tabs, Skript) konnten mehrfach drehen und mehrfach Punkte gewinnen. Drehen läuft jetzt unter einer datenbankweiten Sperre, der Dreh-Token wird atomar verbraucht und ist Pflicht
- Einlösen: Parallele Anfragen konnten dieselben Punkte mehrfach ausgeben (Kontostand ins Minus). Einlösen läuft jetzt unter Sperre
- Schulungen: Anmelden und Abschließen unter Sperre (keine Überbuchung, keine doppelte Punktevergabe bei Doppelklick)
- Dreh-Token: Das Widget legte alle 30 Sekunden einen neuen Token an, die Tabelle wuchs unbegrenzt. Jetzt höchstens ein offener Token pro Benutzer
- Zufall beim Glücksrad über `random_int` (kryptografisch sicher) statt `mt_rand`; Gewichte serverseitig wie in der Anzeige (mindestens 1)
- Admin-Eingaben werden geprüft: Belohnungen ab 1 Punkt (negative Werte hätten beim Einlösen Punkte geschenkt), Glücksrad-Gewicht 1–1000, Längen passend zu den Datenbankspalten, nur bekannte Verteilungen und Abzeichen-Bedingungen
- Punkte vergeben/abziehen nur an existierende Benutzer, nur positive Werte (negative Werte drehten „Abziehen“ in „Vergeben“ um)
- Deaktivierte Konten erscheinen nicht mehr in der Rangliste
- Abzeichen werden bei gleichzeitigen Punktebuchungen nicht doppelt eingetragen

### Behoben
- Admin-Schalter „Rangliste anzeigen“ hatte keine Wirkung; ausgeschaltet wird die Rangliste jetzt in Hauptseite und Widget ausgeblendet
- Belohnungen auf der Hauptseite wurden mit einem einzigen Klick ohne Rückfrage eingelöst; jetzt mit Bestätigung und Schutz gegen Doppelklick (auch im Widget)
- `info.xml` nach App-Store-Schema korrigiert (Datenbanken unter `dependencies`), englische Beschreibung, Links zu Repository und Issues

### Hinzugefügt
- `scripts/build-release.sh` baut das App-Store-Paket nur aus committeten Dateien und bricht ab, falls private Notizen darin landen würden

## [1.6.1] - 2026-12-18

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
