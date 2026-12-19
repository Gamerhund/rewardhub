## Was ändert sich?



## Warum?



## Checkliste

- [ ] `node --test tests/*.test.js` läuft lokal grün
- [ ] Neue Endpunkte: Rechte geklärt (`#[NoAdminRequired]` nur für Benutzer-Endpunkte, Admin-Endpunkte prüfen `checkAdmin()`)
- [ ] Schema-Änderungen über eine neue Migration in `lib/Migration/`
- [ ] Nutzertexte im HTML über `escapeHtml()`
- [ ] CHANGELOG.md ergänzt
