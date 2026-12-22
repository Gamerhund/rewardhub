# 🏆 RewardHub

[![License: AGPL v3](https://img.shields.io/badge/License-AGPLv3-blue.svg)](LICENSE)
[![Version](https://img.shields.io/badge/Version-1.10.6-green.svg)](appinfo/info.xml)
[![Nextcloud](https://img.shields.io/badge/Nextcloud-33--35-0082C9.svg)](https://nextcloud.com)
[![CI](https://github.com/Gamerhund/rewardhub/actions/workflows/ci.yml/badge.svg)](https://github.com/Gamerhund/rewardhub/actions/workflows/ci.yml)
[![Security](https://github.com/Gamerhund/rewardhub/actions/workflows/security.yml/badge.svg)](https://github.com/Gamerhund/rewardhub/actions/workflows/security.yml)
[![Laufzeittest](https://github.com/Gamerhund/rewardhub/actions/workflows/runtime.yml/badge.svg)](https://github.com/Gamerhund/rewardhub/actions/workflows/runtime.yml)

Gamification für Nextcloud – Punkte, Ränge, Glücksrad und Belohnungen für dein Team.

---

## 📦 Features

| Bereich | Was es tut |
|---|---|
| **Punkte** | Admin vergibt Punkte mit frei wählbarem Grund, Kommentar optional |
| **Ränge** | Beliebig viele Stufen mit eigenen Namen und Punktgrenzen |
| **Glücksrad** | Mindestpunktzahl, Abklingzeit und Preise frei konfigurierbar |
| **Punkte-Shop** | Belohnungen definieren, gegen Punkte einlösen |
| **Rangliste** | Zeigt alle, die schon Punkte bekommen haben; abschaltbar, Admins blenden Einzelne aus, jeder kann sich selbst ausblenden |
| **Abzeichen** | Automatisch vergeben, sobald eine Bedingung erfüllt ist – inkl. Benachrichtigung |
| **Dashboard-Widget** | Rangliste, Glücksrad und Belohnungen auf einen Blick |
| **Saisonales Design** | Ostern, Halloween, Weihnachten, Silvester, Neujahr und Jahreszeiten wechseln automatisch – mit passenden Motiven (Tannen, Schneeflocken, Osterhase, Kürbisse …) und komplett eingefärbtem Dashboard-Widget; global oder einzeln abschaltbar |
| **Bonus** (optional) | Admins legen Bonus-Aufgaben mit freiem Text an; Mitarbeitende melden sie als erledigt, Punkte gibt es erst nach Prüfung. Standardmäßig aus, einschaltbar unter **Allgemeine Einstellungen** |
| **Sortierung** | Ranglisten, offene Schulungen und Bonus-Aufgaben lassen sich nach Name, Punkten oder Datum sortieren |
| **Sprachen** | Deutsch und Englisch; beim ersten Öffnen wählt jeder seine Sprache (oder „wie Nextcloud“), änderbar in den persönlichen Einstellungen. Weitere Sprachen: eine Datei in `l10n/` |

---

## 🚀 Installation

**Über den [App Store](https://apps.nextcloud.com/apps/rewardhub):** Administration → Apps → RewardHub suchen → Herunterladen und aktivieren.

**Manuell** (z. B. für Tests vor der Veröffentlichung):

1. Ordner `rewardhub` nach `custom_apps/` auf dem Nextcloud-Server kopieren
2. `occ app:enable rewardhub`
3. Unter **Administration → RewardHub** Ränge, Belohnungen, Glücksrad, Abzeichen und Bonus einrichten

---

## ⚙️ Konfiguration

Ränge, Belohnungen, Glücksrad-Preise und Abzeichen-Bedingungen lassen sich unter **Administration → RewardHub** anpassen. Unter **Bonus** legst du Aufgaben mit freiem Text an; sie erscheinen erst, wenn du **Bonus für Mitarbeitende anzeigen** einschaltest, und werden erst nach deiner Bestätigung vergütet. Die saisonalen Designs schalten automatisch nach Kalenderdatum um und lassen sich global oder einzeln unter **Allgemeine Einstellungen → Design** abschalten.

Bonus-Aufgaben gelten standardmäßig ganzjährig. Unter „Erweitert“ lassen sie sich auf einen Zeitraum beschränken (z. B. Weihnachten 1.–26. Dezember, Ostern Karfreitag bis Ostermontag, Halloween 24. Oktober bis 1. November) und dort auf einen bestimmten Tag legen.

### Datenschutz

| Wer | Sieht was |
|---|---|
| Alle Mitarbeitenden | In der Rangliste Anzeigename und Punktestand aller, die schon Punkte bekommen haben, keine Benutzer-IDs. Wer sich in den persönlichen Einstellungen ausblendet oder vom Admin ausgeblendet wird, erscheint dort nicht. Bei Schulungen nur die Zahl der Plätze, nicht wer angemeldet ist. |
| Jeder für sich | Eigene Punkte, eigener Verlauf, eigene Abzeichen |
| Admins | Alle Punktestände und Buchungen; Einlösungen kommen als Benachrichtigung |

Die Rangliste lässt sich unter **Allgemeine Einstellungen** ganz abschalten. RewardHub speichert nur, was für Punkte, Verlauf und Einlösungen nötig ist, alles in der Nextcloud-Datenbank. Nichts geht an Dritte.

| Dokumentation | Für wen |
|---|---|
| [CONTRIBUTING.md](CONTRIBUTING.md) | Ablauf für Pull Requests, Review-Kriterien |
| [SECURITY.md](SECURITY.md) | Lücken melden, wie RewardHub abgesichert ist |
| [tests/README.md](tests/README.md) | Tests, Laufzeittest, Workflows |
| [CHANGELOG.md](CHANGELOG.md) | Änderungen je Version |

---

## 🤝 Beitragen

Contributions sind willkommen! Bitte lies [CONTRIBUTING.md](CONTRIBUTING.md) bevor du anfängst – dort stehen Branch-Namen, Tests und Review-Kriterien. Für Bugs und Feature-Wünsche nutze die [Issues](https://github.com/Gamerhund/rewardhub/issues), Sicherheitslücken bitte wie in [SECURITY.md](SECURITY.md) beschrieben.

---

## 📄 Lizenz

[AGPL-3.0](LICENSE) © 2026 Jonas (Gamerhund)

---

## ☕ Projekt unterstützen

Wenn dir RewardHub nützlich ist, würde ich mich über deine Unterstützung freuen – sie hilft mir, neue Features zu entwickeln, Bugs zu beheben und das Projekt langfristig zu pflegen.

 [![ko-fi](https://ko-fi.com/img/githubbutton_sm.svg)](https://ko-fi.com/J3J11Z8R2F)
- ☕ Ko-fi: [https://ko-fi.com/gamerhund](https://ko-fi.com/gamerhund)
- ₿ Bitcoin: `bc1q6aa0a2npu5j8z2yjfcldt4zztlmzz2fh8cnl0a`

Danke für deine Unterstützung! 💚
