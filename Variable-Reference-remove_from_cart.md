# Variable Reference: remove_from_cart

Platzhalter für das Event `remove_from_cart` (Artikel aus dem Warenkorb entfernt).

**Wann wird gefeuert?** Wenn ein Produkt aus dem Warenkorb entfernt wird. Struktur
identisch zu `add_to_cart`.

## Event-Felder

- `event` -> `remove_from_cart`
- `ecommerce.currency` -> `{currency}`
- `ecommerce.value` -> `{value}` (Wert der entfernten Position)

## Item-Felder (die entfernte Position)

- `item_id` -> `{item.id}`
- `item_name` -> `{item.label}`
- `item_brand` -> `{item.manufacturer.name}`
- `item_variant` -> `{item.variant}` (nur bei Variantenartikeln)
- `price` -> `{item.price}`
- `discount` -> `{item.discount}` (nur bei Streichpreis-Rabatt)
- `quantity` -> `{item.quantity}`

> Marketing-Hinweis: Wie bei `add_to_cart` übergibt Shopware nur die einzelne Position,
> **keinen** vollständigen Warenkorb. `{coupon}`, `{item.coupon}`, `{affiliation}` und
> `{campaign}` bleiben hier leer (siehe `Variable-Reference-common.md`).
