# 🔒 Security

## Eine Lücke gefunden?

Bitte kein öffentliches Issue dafür. Nutz [GitHub Security Advisories](https://github.com/Gamerhund/rewardhub/security/advisories/new) (Tab Security → Report a vulnerability) – das geht erstmal nur an mich, bevor irgendwas öffentlich sichtbar wird.

Hilfreich dabei: RewardHub- und Nextcloud-Version, wie man's nachstellt, und was im schlimmsten Fall passieren könnte (z. B. Punkte erschleichen, fremde Daten sehen). Ich antworte normalerweise innerhalb ein paar Tage, wie schnell ein Fix kommt hängt vom Schweregrad ab.

## Unterstützte Versionen

| Version | Sicherheits-Updates |
|---|---|
| neueste 1.x | ✅ |
| ältere | ❌ – bitte aktualisieren |

## Wie RewardHub abgesichert ist

**Rechte.** Benutzer-Endpunkte sind mit `#[NoAdminRequired]` freigegeben, alles unter `/admin/...` prüft zusätzlich `checkAdmin()`. Punkte vergeben und abziehen bleibt Admins vorbehalten.

**CSRF.** Jeder Aufruf aus dem Frontend schickt den Nextcloud-`requesttoken` mit (`rhFetch()`). `#[NoCSRFRequired]` gibt es nur für die drei Seitenaufrufe.

**Datenbank.** Alle Abfragen mit Platzhaltern. Einzige Ausnahme ist `LIMIT`, das als typisierter `int` eingesetzt wird, weil MariaDB gebundene Werte dort als String liest.

**Doppelte Aktionen.** Glücksrad, Einlösen und Schulungen laufen unter einer Sperre in der Datenbank. Parallele Anfragen (mehrere Tabs, Skript) können nicht doppelt drehen, Punkte doppelt ausgeben oder Schulungen überbuchen. Jede Sperre gibt nur ihr eigener Besitzer frei. Der Dreh-Token wird atomar verbraucht.

**Punkte buchen.** Schulungsabschluss und Bonus-Freigabe laufen in einer Transaktion, die zuerst den Status per bedingtem `UPDATE` umsetzt. Bricht eine Anfrage mittendrin ab, ist nichts gebucht; ein zweiter Aufruf findet nichts mehr zu tun, auch wenn er gleichzeitig kommt. Abzeichen und Benachrichtigungen folgen erst nach dem Commit.

**Ausgabe.** Namen, Titel, Beschreibungen und Gründe gehen im Frontend über `escapeHtml()`, bevor sie ins HTML kommen.

**Eingaben.** Admin-Eingaben werden auf Wertebereich, Länge und erlaubte Werte geprüft, Punkte gibt es nur für existierende Benutzer.

## Was bei jedem Push und PR geprüft wird

| Prüfung | Was |
|---|---|
| `tests/security-rules.test.js` | keine Shell-/eval-Aufrufe, keine Superglobals, SQL nur mit Platzhaltern, Rechte jedes Controllers, CSRF in jedem `fetch()`, Escaping in `innerHTML` |
| Semgrep | Regelsätze für PHP, JavaScript und Secrets |
| CodeQL | JavaScript (PHP unterstützt CodeQL nicht, dafür gibt es Semgrep und die eigenen Regeln) |
| SonarCloud | Quality Gate |
| Dependabot | wöchentlich neue Versionen der GitHub-Actions und von Semgrep |

## Was davon nicht abgedeckt ist

Die Regeln erkennen Muster, keine Absicht. Logikfehler fallen nur im Review oder im Test auf. RewardHub verlässt sich bei Anmeldung, Sitzungen und Benutzerverwaltung komplett auf Nextcloud.
