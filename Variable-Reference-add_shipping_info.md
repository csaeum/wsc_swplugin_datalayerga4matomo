# Variable Reference: add_shipping_info

Platzhalter für das Event `add_shipping_info` (Versandart im Checkout gewählt).

**Wann wird gefeuert?** Wenn im Checkout eine Versandart gewählt/bestätigt wird.

## Event-Felder

- `event` -> `add_shipping_info`
- `ecommerce.currency` -> `{currency}`
- `ecommerce.value` -> `{value}` (Warenwert ohne Versand)
- `shipping_tier` -> `{shipping_tier}` (gewählte Versandart, z. B. „Standard")
- `coupon` -> `{coupon}` (angewendeter Gutscheincode, falls vorhanden)
- `affiliation` -> `{affiliation}` (Shopware Affiliate-Code)
- `campaign` -> `{campaign}` (Shopware Campaign-Code)

## Item-Felder (pro Artikel)

- `item_id` -> `{item.id}`
- `item_name` -> `{item.label}`
- `item_brand` -> `{item.manufacturer.name}`
- `item_variant` -> `{item.variant}` (nur bei Variantenartikeln)
- `price` -> `{item.price}`
- `discount` -> `{item.discount}` (nur bei Streichpreis-Rabatt)
- `quantity` -> `{item.quantity}`
- `coupon` -> `{item.coupon}` (gespiegelt vom Event-`coupon`)

> Coupon/Affiliate-Erklärung und Test-Anleitung: siehe `Variable-Reference-common.md`.
