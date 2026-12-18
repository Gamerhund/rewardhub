# 🏆 RewardHub

[![License: AGPL v3](https://img.shields.io/badge/License-AGPLv3-blue.svg)](LICENSE)
[![Version](https://img.shields.io/badge/Version-1.6.1-green.svg)](appinfo/info.xml)
[![Nextcloud](https://img.shields.io/badge/Nextcloud-33--34-0082C9.svg)](https://nextcloud.com)

Gamification für Nextcloud – Punkte, Ränge, Glücksrad und Belohnungen für dein Team.

---

## 📦 Features

| Bereich | Was es tut |
|---|---|
| **Punkte** | Admin vergibt Punkte mit frei wählbarem Grund, Kommentar optional |
| **Ränge** | Beliebig viele Stufen mit eigenen Namen und Punktgrenzen |
| **Glücksrad** | Mindestpunktzahl, Abklingzeit und Preise frei konfigurierbar |
| **Punkte-Shop** | Belohnungen definieren, gegen Punkte einlösen |
| **Rangliste** | Zeigt alle echten Nextcloud-Benutzer, einzelne ausblendbar |
| **Abzeichen** | Automatisch vergeben, sobald eine Bedingung erfüllt ist – inkl. Benachrichtigung |
| **Dashboard-Widget** | Rangliste, Glücksrad und Belohnungen auf einen Blick |
| **Saisonales Design** | Ostern, Halloween, Weihnachten, Silvester, Neujahr und Jahreszeiten wechseln automatisch; globale und einzelne Themen lassen sich im Design-Bereich abschalten |
| **Saisonaktionen** | Admins legen Punkte-Aufgaben und 23 Weihnachts-, 4 Oster- oder 8 Halloween-Türchen an; Türchen können nummeriert oder zufällig verteilt werden |
| **Prüfbare Punkte-Aufgaben** | Mitarbeitende reichen erledigte Saisonaktionen ein; Admins bestätigen die Einreichung, bevor Punkte gutgeschrieben werden |
| **Sortierung** | Ranglisten, offene Schulungen und Saisonaktionen lassen sich nach Name, Punkten, Datum oder Türchen sortieren |

---

## 🚀 Installation

**Über den App Store** (sobald veröffentlicht): Administration → Apps → RewardHub suchen → Herunterladen und aktivieren.

**Manuell** (z. B. für Tests vor der Veröffentlichung):

1. Ordner `rewardhub` nach `custom_apps/` auf dem Nextcloud-Server kopieren
2. `occ app:enable rewardhub`
3. Unter **Administration → RewardHub** Ränge, Belohnungen, Glücksrad, Abzeichen und Saisonaktionen einrichten

---

## ⚙️ Konfiguration

Ränge, Belohnungen, Glücksrad-Preise und Abzeichen-Bedingungen lassen sich unter **Administration → RewardHub** anpassen. Unter **Saisonaktionen & Kalender** legst du Aufgaben an; selbst gemeldete Aufgaben werden erst nach deiner Bestätigung vergütet. Die saisonalen Designs schalten automatisch nach Kalenderdatum um und lassen sich global oder einzeln unter **Allgemeine Einstellungen → Design** abschalten.

Die Saisonkalender verwenden diese Zeiträume: Weihnachten 1.–23. Dezember (Türchen bleiben bis zum 26. Dezember geöffnet), Ostern Karfreitag bis Ostermontag (4 Türchen) und Halloween 24.–31. Oktober (8 Türchen). Jahreszeiten sowie Silvester und Neujahr erhalten jeweils eigene Designzeiträume.

| Dokumentation | Für wen |
|---|---|
| [CONTRIBUTING.md](CONTRIBUTING.md) | Ablauf für Pull Requests |

---

## 🤝 Beitragen

Contributions sind willkommen! Bitte lies [CONTRIBUTING.md](CONTRIBUTING.md), bevor du anfängst. Für Bugs und Feature-Wünsche nutze die [Issues](https://github.com/Gamerhund/rewardhub/issues).

---

## 📄 Lizenz

[AGPL-3.0](LICENSE) © 2026 Jonas (Gamerhund)
