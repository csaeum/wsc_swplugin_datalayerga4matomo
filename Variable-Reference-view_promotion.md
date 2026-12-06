# Variable Reference: view_promotion

Platzhalter für das Event `view_promotion` (eine Promotion/ein Banner wird angezeigt).

**Wann wird gefeuert?** Per Storefront-JavaScript, wenn ein als Promotion markiertes
Banner/Element sichtbar wird.

> **Wichtig (für Nicht-Programmierer):** Dieses Event wird **direkt vom JavaScript**
> befüllt – **nicht** über die Server-Feldkonfiguration im Admin. Deshalb hat
> `view_promotion` im Admin bewusst **keine** Standard-Felder.

## Typische Felder (vom JavaScript geliefert)

- `event` -> `view_promotion`
- `ecommerce.items[]` mit:
  - `promotion_id` (ID der Promotion)
  - `promotion_name` (Name der Promotion)
  - `creative_name` (Name des Creatives/Banners)
  - `creative_slot` (Position/Slot)

Die Werte kommen aus den `data-…`-Attributen des Promotion-Elements. Anpassungen
erfolgen im JavaScript (`datalayer.plugin.js`), nicht im Admin.
