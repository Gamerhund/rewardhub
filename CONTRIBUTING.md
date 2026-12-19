# 🤝 Mitmachen

Schön, dass du an RewardHub mitbauen willst. So läuft's ab.

## Bevor's losgeht

Unsicher ob die Idee überhaupt passt? [Issue](https://github.com/Gamerhund/rewardhub/issues) aufmachen und fragen, lieber vorher als nach drei Stunden Code. Sicherheitslücken bitte nicht als Issue, sondern wie in [SECURITY.md](SECURITY.md) beschrieben.

## Ablauf

1. Forken
2. Branch nach dem Schema unten
3. Lokal testen: `node --test tests/*.test.js` und `php -l` auf geänderten PHP-Dateien
4. PR auf `main`, kurz beschreiben was sich ändert und warum – die Vorlage hilft
5. Checks abwarten, ich schau mir's an

## Branch-Namen

Keine harte Regel, aber bitte halbwegs danach:

| Präfix | Wofür |
|---|---|
| `feature/<kurz>` | neue Funktion |
| `fix/<kurz>` | Bugfix |
| `docs/<kurz>` | Doku |
| `test/<kurz>` | was an `tests/` |
| `chore/<kurz>` | CI/Tooling |

## Übersetzungen

Texte stehen im Code auf Englisch und werden über `l10n/<sprache>.json` übersetzt – im Format von Nextcloud:

```json
{
	"translations": {
		"Lucky wheel": "Glücksrad",
		"_%n point_::_%n points_": ["%n Punkt", "%n Punkte"]
	},
	"pluralForm": "nplurals=2; plural=(n != 1);"
}
```

- **Neue Sprache:** `l10n/de.json` kopieren, z. B. nach `l10n/fr.json`, und die rechten Seiten übersetzen. Sie taucht danach automatisch in der Sprachwahl auf.
- **Text ändern:** nur die rechte Seite anfassen. Die linke Seite ist der Schlüssel aus dem Code.
- **Neuer Text im Code:** PHP `$l->t('…')`, JavaScript `rhT('…')` bzw. `rhN('%n …', '%n …', anzahl)`, Platzhalter `%s` (PHP) und `{name}` (JS). Danach den Eintrag in jeder Sprachdatei ergänzen.
- `node --test tests/l10n.test.js` meldet fehlende oder überflüssige Einträge und vertauschte Platzhalter.

## Was bei jedem PR automatisch läuft

- **CI** – PHP-Syntax (8.2–8.5), JS-Syntax, alle Tests, `info.xml` gegen das App-Store-Schema, Release-Paket. Das Ergebnis je Bereich kommt als Kommentar in den PR, dazu die Labels `risk: high/medium/low` und `type: feature/update/docs/chore`
- **Laufzeittest** – bei Änderungen an der App: Installation in Nextcloud 33, 34 und 35 mit SQLite, MariaDB und PostgreSQL, danach die wichtigsten Abläufe über HTTP; Ergebnis als zweiter Kommentar
- **Security** – eigene Sicherheitsregeln, Semgrep, CodeQL
- **SonarCloud Quality Gate**

Alles muss grün sein. Über [CODEOWNERS](.github/CODEOWNERS) lande ich automatisch als Reviewer auf jedem PR. Dependabot schlägt montags neue Versionen der Actions vor. Ändert sich die Version in `info.xml`, öffnet ein Workflow einen PR, der die README angleicht.

Details zu allen Tests: [tests/README.md](tests/README.md)

## Worauf ich beim Review schaue

- Neue Benutzer-Endpunkte haben `#[NoAdminRequired]`, Admin-Endpunkte prüfen `checkAdmin()` als Erstes – die Sicherheitstests schlagen sonst an
- Datenbank-Abfragen mit `?`-Platzhaltern. Ausnahme: `LIMIT` als typisierter `int`, weil MariaDB gebundene Werte dort als String liest
- Schema-Änderungen über eine neue Migration in `lib/Migration/`
- Kein `fetch()` ohne `rhFetch()` – sonst fehlt der `requesttoken` und Nextcloud antwortet mit 412
- Nutzertexte im HTML über `escapeHtml()`
- Aktionen, die Punkte bewegen, laufen unter `withLock()`
- Keine Emojis in UI-Texten und Code – Ausnahme: Markdown-Dateien wie diese hier

## Release

`scripts/build-release.sh` baut das Paket aus dem committeten Stand, nur getrackte Dateien. Mit dem App-Store-Schlüssel als Argument gibt es zusätzlich die Signatur aus.

Fragen? Einfach ein [Issue](https://github.com/Gamerhund/rewardhub/issues) aufmachen.
