# 🤝 Mitmachen

Schön, dass du an RewardHub mitbauen willst. So läuft's ab.

## Bevor's losgeht

Unsicher ob die Idee überhaupt passt? [Issue](https://github.com/Gamerhund/rewardhub/issues) aufmachen und fragen, lieber vorher als nach drei Stunden Code.

## Ablauf

1. Forken
2. Branch nach dem Schema unten
3. Lokal prüfen: PHP-Syntax mit `php -l`, JS mit `node --check`
4. PR auf `main`, kurz beschreiben was sich ändert und warum
5. Ich schau mir's an

## Branch-Namen

Keine harte Regel, aber bitte halbwegs danach:

| Präfix | Wofür |
|---|---|
| `feature/<kurz>` | neue Funktion |
| `fix/<kurz>` | Bugfix |
| `docs/<kurz>` | Doku |
| `chore/<kurz>` | Sonstiges (CI, Tooling) |

## Worauf ich beim Review schaue

- Admin-Endpunkte (`/admin/...`) prüfen weiterhin die Berechtigung – kein neuer Endpunkt ohne `checkAdmin()`
- Datenbank-Abfragen laufen über parametrisierte Queries (`?`-Platzhalter). Ausnahme mit Absicht: `LIMIT`-Werte werden als geprüfter, typisierter Integer direkt in den Query-String geschrieben statt gebunden – MariaDB behandelt gebundene Werte dort als String, `LIMIT '10'` ist ungültige Syntax
- Neue Tabellen oder Spalten kommen über eine Migration unter `lib/Migration/`, nicht direkt ins bestehende Schema
- Kein `fetch()` ohne den `rhFetch()`-Wrapper in den JS-Dateien – sonst fehlt der CSRF-Token (`requesttoken`) und jede Anfrage schlägt mit 412 fehl
- Keine Emojis oder KI-typischen Kommentare im UI-Text oder Code (siehe bestehenden Stil) – Ausnahme: Markdown-Dateien wie diese hier

## Tests

Aktuell keine große automatisierte Test-Suite wie bei [lagersync-plugins](https://github.com/Gamerhund/lagersync-plugins) – dafür läuft bei jedem Push/PR ein schlanker Lint-Check (`.github/workflows/lint.yml`): PHP-Syntax, JS-Syntax, `info.xml` auf gültiges XML. Reicht nicht für Logikfehler, fängt aber Tippfehler ab, bevor sie den Server erreichen.

Fragen? Einfach ein [Issue](https://github.com/Gamerhund/rewardhub/issues) aufmachen.
