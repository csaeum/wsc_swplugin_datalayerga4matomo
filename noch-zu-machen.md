# Noch zu machen – DataLayer Plugin

Stand: 2026-06-10 · Plugin-Version: 1.3.48

> Erledigte Befunde stehen jetzt in `was-wir-haben.md`, der laufende Plan in `was-noch-zu-tun-ist.md`.
> Diese Datei führt nur noch die optionalen Restpunkte.

## ⏳ Offen / optional

### 1. Runtime-Verifikation (empfohlen, noch nicht getestet)
- **`item_variant`**: mit echtem Varianten-Artikel im Shop prüfen (Optionen werden korrekt als Label ausgegeben?).
- **`coupon`**: mit echtem Gutscheincode prüfen (`begin_checkout`, `add_shipping_info`, `add_payment_info`, `purchase`).
- DDEV-Test-Shop: Plugin ist installiert + aktiviert (Migrationen liefen).

### 2. Item-Level `discount` (bewusst ausgelassen)
- GA4 unterstützt pro Item ein `discount`-Feld. Promotion-Line-Items werden aktuell im Builder herausgefiltert.
- Größeres eigenständiges Feature – noch nicht umgesetzt.

### 3. Such-Event-Name (Phase D – bewusst NICHT geändert)
- `view_search_results` bleibt (GA4-Standard wäre `search`).
- Umbenennen würde bestehende GTM-Trigger + DB-Config brechen → nur auf ausdrücklichen Wunsch via `custom_event_name` + Migration.

### 4. Vorbestehende PHPStan-Fehler (außerhalb dieses Auftrags)
- `phpstan analyse src/ --level=3` meldet 10 Fehler in **nicht** angefassten Dateien, v. a. `FieldMappingService.php`
  (`getCurrencyPrice()` mit 0 statt 1 Parameter, `SalesChannelContext::getLanguage()` nicht vorhanden).
- Eigene Aufräum-Aufgabe wert.

### 5. Nicht zu diesem Auftrag gehörend
- `AGENTS.md` und `Projekt.md` haben uncommittete Änderungen, die **vor** dieser Aufgabe bestanden – nicht von mir; bitte selbst prüfen/committen.

## Hinweise
- Befunde #1–#10 sind auf `main` gemergt + nach Forgejo gepusht (1.3.47).
- CI-`cs-check` ist faktisch wirkungslos (php-cs-fixer 3.95 ohne Config startet nur Onboarding) – optional eine `.php-cs-fixer.dist.php` im Plugin ergänzen.
