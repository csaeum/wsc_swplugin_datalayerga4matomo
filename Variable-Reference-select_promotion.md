# Variable Reference: select_promotion

Platzhalter für das Event `select_promotion` (Klick auf eine Promotion/ein Banner).

**Wann wird gefeuert?** Per Storefront-JavaScript, wenn ein als Promotion markiertes
Banner/Element angeklickt wird.

> **Wichtig (für Nicht-Programmierer):** Dieses Event wird **direkt vom JavaScript**
> befüllt – **nicht** über die Server-Feldkonfiguration im Admin. Deshalb hat
> `select_promotion` im Admin bewusst **keine** Standard-Felder.

## Typische Felder (vom JavaScript geliefert)

- `event` -> `select_promotion`
- `ecommerce.items[]` mit:
  - `promotion_id` (ID der Promotion)
  - `promotion_name` (Name der Promotion)
  - `creative_name` (Name des Creatives/Banners)
  - `creative_slot` (Position/Slot)

Die Werte kommen aus den `data-…`-Attributen des Promotion-Elements. Anpassungen
erfolgen im JavaScript (`datalayer.plugin.js`), nicht im Admin.
