# Variable Reference: add_payment_info

Platzhalter für das Event `add_payment_info` (Zahlart im Checkout gewählt).

**Wann wird gefeuert?** Wenn im Checkout eine Zahlungsart gewählt/bestätigt wird.

## Event-Felder

- `event` -> `add_payment_info`
- `ecommerce.currency` -> `{currency}`
- `ecommerce.value` -> `{value}` (Warenwert ohne Versand)
- `payment_type` -> `{payment_type}` (gewählte Zahlart, z. B. „Rechnung")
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
