# Variable Reference: add_to_wishlist

Platzhalter für das Event `add_to_wishlist` (Produkt auf die Merkliste gelegt).

**Wann wird gefeuert?** Per Storefront-JavaScript, wenn ein Produkt zur Wunschliste/
Merkliste hinzugefügt wird.

> **Wichtig (für Nicht-Programmierer):** Dieses Event wird **direkt vom JavaScript**
> befüllt – **nicht** über die Server-Feldkonfiguration im Admin. Deshalb hat
> `add_to_wishlist` im Admin bewusst **keine** Standard-Felder.

## Typische Felder (vom JavaScript geliefert)

- `event` -> `add_to_wishlist`
- `ecommerce.currency`
- `ecommerce.value`
- `ecommerce.items[]` mit `item_id`, `item_name`, `price`

Anpassungen erfolgen im JavaScript (`datalayer.plugin.js`), nicht im Admin.
