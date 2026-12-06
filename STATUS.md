## Aktueller Stand — 2026-09-13

**Aktives Issue:** keins (kein Forgejo-Issue angelegt) — Ad-hoc-Ausbau „Matomo Tag Manager
Standard-Tags" (GA4-Ecommerce-Events + Goals für Christian, Container `MJ4rHLxv`,
Multi-Domain/Site-ID).

**Erledigt diese Sitzung:**

1. **Add-to-Cart Doppel-Feuer-Untersuchung abgeschlossen:** kein echtes Doppel-Feuern
   gefunden, aber 2 reale Bugs im Storefront-JS entdeckt und gefixt (noch nicht committet,
   siehe „Blocker" unten):
   - **Bug 1 (v1.5.8):** Mengenänderung im Off-Canvas-/Warenkorb (`.js-quantity-selector`)
     löste gar kein Tracking aus (fehlender JS-Hook). Fix: `_onCartQuantityChange` +
     `change`-Listener ergänzt, feuert `add_to_cart`/`remove_from_cart` mit Delta-Menge.
   - **Bug 2 (v1.5.9):** Bei Staffelpreisen (graduated pricing) wurde beim Add-to-Cart auf
     der PDP immer der Grundpreis statt des tatsächlich gültigen Preistiers getrackt. Fix:
     `_getGraduatedPrice(quantity)` liest den Preis anhand der Mengen-Staffel-Tabelle
     (`meta[itemprop="price"]`, locale-unabhängig).

2. **Matomo Tag Manager Container `MJ4rHLxv` (Draft, Containerversion 112) komplett auf
   GA4-Standard-Events ausgebaut und live per Preview-Mode getestet** (17 Events insgesamt):
   - Native Matomo-Ecommerce-Äquivalente: `view_item`, `add_to_cart`, `remove_from_cart`,
     `purchase`, `search` (Site Search), `view_item_list` (Ecommerce Category View).
   - User-ID: `login`, `sign_up` → `setUserId` (SHA-256-gehashte E-Mail, kein Klartext-PII).
   - Generische Events (`trackEvent`, kein natives Matomo-Äquivalent bzw. Matomo Funnels
     nicht installiert): `select_item`, `select_promotion`, `view_promotion`,
     `add_to_wishlist`, `remove_from_wishlist`, `add_shipping_info`, `add_payment_info`.
   - **Goals (neu, diese Sitzung):** `sign_up` und `begin_checkout` als Matomo-Goals
     (Match-Typ „Manuell", nie URL-basiert) auf den Sites DE(6)/AT(9)/CH(10)/DDEV(12)
     angelegt und per `trackGoal` verdrahtet. Zwei Lookup-Variablen
     (`VAR_Goal_SignUp`, `VAR_Goal_BeginCheckout`) mappen Domain → idGoal, analog zu
     `VAR_SuchT_MatomoSideID`. Live verifiziert (DDEV, `idgoal=1`/`idgoal=2`, HTTP 204).
   - Details, alle Trigger-/Tag-/Variablen-IDs: private Memory
     `matomo-tagmanager-ecommerce-workaround.md`.

3. **Session-Abschluss:** Container-Backup exportiert und committet
   (`matomo-container-backups/MJ4rHLxv_v112_2026-09-13.json`), neue
   `Matomo-Installation.md` mit Anleitung für Goals/Multi-Domain-Setup/Preview-Mode
   angelegt.

**Nächster Schritt:**
- **Bug-1/Bug-2-Fixes (v1.5.8/v1.5.9) sind noch nicht committet** — `composer.json`,
  `datalayer.plugin.js` und das Storefront-Build liegen als lokale Änderungen vor.
  Christian committen lassen bzw. explizit anfragen.
- Zwei Matomo-Goals (`Sign Up`, `Begin Checkout`) auf `mobirex.fr` (idSite 14) und
  `projectleather.international` (idSite 11) fehlen noch — über den aktuellen
  API-Zugang nicht erreichbar. Siehe `Matomo-Installation.md` Punkt 3+4.
- `generate_lead` fehlt komplett im Storefront (kein `dataLayer.push` vorhanden) —
  Christian möchte das über ein Formular-Absenden (welches Formular noch offen)
  nachziehen, bevor dafür ein Goal sinnvoll ist.
- Containerversion 112 ist weiterhin **Draft**, noch nicht veröffentlicht — Christian
  veröffentlicht selbst, sobald er bereit ist.

**Blocker / Offene Fragen:**
- Soll ich die uncommitteten Bug-1/Bug-2-Fixes in dieser oder einer neuen Sitzung
  committen? Bisher nicht explizit angefragt.
- Welches Formular soll `generate_lead` auslösen (Kontaktformular? Newsletter? Angebot
  anfordern?) — noch nicht spezifiziert.

**Stolperfallen (diese Sitzung):**
- Matomo Goals sind immer pro `idSite` — ein Goal-Name ist nicht global, jede Site
  braucht ein eigenes Goal-Objekt mit eigener `idGoal`. Bei einem geteilten
  Multi-Domain-Container braucht das (wie bei der Site-ID/URL) eine eigene
  Lookup-Variable pro Goal-Event.
- `Goals.addGoal` mit `matchAttribute: "manually"` verlangt trotzdem gültige
  `pattern`/`patternType`-Werte (sonst Validierungsfehler) — diese werden aber nie
  ausgewertet, da das Goal nur über `trackGoal` ausgelöst wird.
- Nicht jede Matomo-Site ist über einen gegebenen API-Zugang erreichbar (hier: 2 von
  6 Sites lieferten „Site not found or access denied") — vermutlich anderes
  Benutzerkonto/andere Berechtigung auf derselben Matomo-Instanz.
- Weitere Lehren zur Preview-Mode-Testmethodik siehe vorherige Einträge in der
  privaten Memory (`matomo-tagmanager-ecommerce-workaround.md`).
