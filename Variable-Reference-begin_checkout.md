# Variable Reference: begin_checkout

Primary placeholders for `begin_checkout`.

Gilt sinngemäß auch für `add_shipping_info` und `add_payment_info`.

## Core fields

- `event` -> `begin_checkout`
- `ecommerce.currency` -> `{currency}`
- `ecommerce.value` -> `{value}`

## Marketing fields (hier befüllt, da Warenkorb vorhanden)

- `coupon` -> `{coupon}` (angewendeter Gutscheincode)
- `affiliation` -> `{affiliation}` (Shopware Affiliate-Code, NICHT „Verkäufer/Shop")
- `campaign` -> `{campaign}` (Shopware Campaign-Code)

Details und Test-Anleitung: siehe Variable-Reference-common.md.

## Item fields

- `item_id` -> `{item.id}`
- `item_name` -> `{item.label}`
- `item_variant` -> `{item.variant}` (nur bei Variantenartikeln)
- `price` -> `{item.price}`
- `quantity` -> `{item.quantity}`
- `discount` -> `{item.discount}` (nur wenn ein Streichpreis-Rabatt vorliegt)
- `coupon` -> `{item.coupon}` (gespiegelt vom Event-`coupon`)

## Folge-Events im Checkout

`add_shipping_info` und `add_payment_info` haben dieselbe Struktur wie `begin_checkout`,
ergänzt um je ein Feld:

- `add_shipping_info` zusätzlich `shipping_tier` -> `{shipping_tier}` (siehe
  `Variable-Reference-add_shipping_info.md`)
- `add_payment_info` zusätzlich `payment_type` -> `{payment_type}` (siehe
  `Variable-Reference-add_payment_info.md`)
