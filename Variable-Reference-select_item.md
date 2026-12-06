# Variable Reference: select_item

Platzhalter für das Event `select_item` (Klick auf ein Produkt in einer Liste).

**Wann wird gefeuert?** Per Storefront-JavaScript, wenn ein Produkt in einem Listing/
Slider angeklickt wird.

> **Wichtig (für Nicht-Programmierer):** Dieses Event wird **direkt vom JavaScript** der
> Storefront befüllt – **nicht** über die Server-Feldkonfiguration im Admin. Deshalb hat
> `select_item` im Admin bewusst **keine** Standard-Felder. Die Werte (Produkt-ID, Name,
> Listenname …) kommen aus den `data-…`-Attributen der Produkt-Kacheln.

## Typische Felder (vom JavaScript geliefert)

- `event` -> `select_item`
- `ecommerce.item_list_id` (Listen-ID)
- `ecommerce.item_list_name` (Listenname)
- `ecommerce.items[]` mit `item_id`, `item_name`, `price`, `index`

Anpassungen erfolgen hier im JavaScript (`datalayer.plugin.js`), nicht im Admin.
