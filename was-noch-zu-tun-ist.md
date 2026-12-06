# Was noch zu tun ist

> Diese Datei = **offene Punkte**. Gegenstück: `was-wir-haben.md` (erledigt). Stand: 2026-06-12.

## Offen / optional

- **Vorbestehende DAL-Konventionswarnungen** (`dal:validate`): `isDefault`-Getter-Namenskonvention
  und nullable toMany-Setter in den DataLayer-Entities – kosmetisch, eigene Aufräum-Aufgabe.
- **Finale QA im Browser:** Event-für-Event mit `QA-Event-Checklist.md` durchgehen (echte
  Variantenartikel, Gutscheincode, Affiliate-Link). Migration/Install + Such-Events sind in DDEV
  bereits verifiziert.
- **php-cs-fixer / phpstan lokal:** Tools sind im Plugin nicht installiert (laufen nur isoliert in
  der CI). Bei Bedarf `tools/php-cs-fixer/` einrichten – Composer-Installation vorher freigeben.
- **`generate_lead` auslösen:** Das Event ist als GA4-konforme Vorlage angelegt, wird aber nicht
  automatisch gefeuert. Für Formulare einen GTM-Trigger / `dataLayer.push` ergänzen
  (siehe `Variable-Reference-generate_lead.md`).

## Referenz-Doku (Google)

- **Google Doku aller Events:** https://developers.google.com/analytics/devguides/collection/ga4/reference/events?hl=de&client_type=gtm
- **Google Doku Events für E-Commerce:** https://developers.google.com/analytics/devguides/collection/ga4/reference/events?hl=de&client_type=gtm
