# Tests

## Unit- und Regeltests

```bash
node --test tests/*.test.js
```

Node 22, keine Abhängigkeiten.

| Datei | Prüft |
|---|---|
| `security-rules.test.js` | Keine Shell-/eval-/unserialize-Aufrufe, SQL nur mit Platzhaltern, Templates escapen, Rechte und CSRF je Endpunkt, `routes.php` passt zu den Controllern, Nutzerfelder in `innerHTML` laufen durch `escapeHtml()` |
| `domain.test.js` | Saisons, Feiertage (Ostern), Theme-Auswahl, Motiv-Plan |
| `seasonal.test.js` | Motive im Kopfbereich, reduzierte Bewegung |
| `l10n.test.js` | Jeder Text aus dem Code steht in jeder Sprachdatei, keine überflüssigen Einträge, Platzhalter stimmen, keine deutschen Texte mehr direkt im Code |

## Laufzeittest

```bash
bash scripts/ci/runtime-test.sh 35 sqlite ergebnis.json   # sqlite | mysql | pgsql
```

Baut das Release-Paket, startet einen frischen Nextcloud-Container (bei `mysql`/`pgsql` mit Datenbank-Container),
installiert die App und spielt über HTTP durch:

- Startdaten nach der Neuinstallation (Ränge, Preise, Belohnungen, Abzeichen, Einstellungen)
- alle Mitarbeiter-Endpunkte, gesperrte Admin-Endpunkte, Zugriff ohne Anmeldung
- Eingabeprüfung (0 Punkte, unbekannter Benutzer, unbekannte Belohnung)
- Punkte vergeben, Glücksrad mit Einmal-Token und Abklingzeit, Einlösen
- fünf gleichzeitige Einlösungen mit Guthaben für genau eine
- fünf gleichzeitige Schulungsabschlüsse: genau einer zahlt aus, jeder Teilnehmer bekommt seinen Anteil einmal
- Rangliste ohne Benutzer-IDs und ohne Konten ohne Punkte, selbst ausblenden und wieder einblenden, keine Platzierung bei abgeschalteter Rangliste
- Benachrichtigung zur Einlösung kommt an, Menüeintrag führt in die App, Schulungsliste ohne Teilnehmer-IDs, Einlösen mit 63 Zeichen langer Benutzer-ID
- Sprache: Auswahl Deutsch/Englisch, Fehlermeldungen und Verlauf in der gewählten Sprache, unbekannte Sprache abgelehnt
- Bonus: standardmäßig aus, einschalten, melden, doppelt melden, bestätigen
- App aus- und wieder einschalten, Daten bleiben
- keine Fehler der App im Nextcloud-Log

Braucht Docker, `curl`, `jq` und einen sauberen Arbeitsstand (das Paket wird aus `HEAD` gebaut).
Die Container werden am Ende wieder entfernt, die Images bleiben liegen.

## In GitHub Actions

| Workflow | Wann | Was |
|---|---|---|
| `ci.yml` | jeder Push/PR | PHP-Syntax 8.2–8.5, JS-Syntax, Tests, info.xml gegen das App-Store-Schema, Release-Paket; bei PRs Kommentar mit Ergebnis je Bereich und Labels `risk:*`/`type:*` |
| `runtime.yml` | Änderungen an der App, montags | Laufzeittest auf allen Nextcloud-Versionen aus `info.xml` (älteste: SQLite, dazwischen: MariaDB, neueste: alle drei Datenbanken); Ergebnis als PR-Kommentar. Montags zusätzlich die nächste Nextcloud-Version als Vorschau, sobald es ein Docker-Image gibt – das Ergebnis steht dann im Issue „Nextcloud X ist erschienen“ |
| `security.yml` | jeder Push/PR, montags | Sicherheitsregeln, Semgrep, CodeQL (sobald das Repo öffentlich ist) |
| `sync-readme.yml` | Änderungen an info.xml/README/CHANGELOG | gleicht Version und Nextcloud-Versionen in der README ab und öffnet dafür einen PR |
