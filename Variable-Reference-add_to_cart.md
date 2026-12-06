# Variable Reference: add_to_cart

Primary placeholders for `add_to_cart`.

## Core fields

- `event` -> `add_to_cart`
- `ecommerce.currency` -> `{currency}`
- `ecommerce.value` -> `{value}`

Gilt sinngemäß auch für `remove_from_cart`.

## Item fields

- `item_id` -> `{item.id}`
- `item_name` -> `{item.label}`
- `item_variant` -> `{item.variant}` (nur bei Variantenartikeln)
- `item_brand` -> `{item.manufacturer.name}`
- `price` -> `{item.price}`
- `quantity` -> `{item.quantity}`
- `discount` -> `{item.discount}` (nur wenn ein Streichpreis-Rabatt vorliegt)

> Hinweis: Bei `add_to_cart`/`remove_from_cart` liefert Shopware nur die einzelne Position.
> Eine **Kategorie** (`item_category`) oder **Listen-Info** (`item_list_*`) gibt es hier
> daher nicht – diese Felder stehen nur in `view_item`/`view_item_list` zur Verfügung.

> Marketing-Hinweis: Da Shopware nur die einzelne Warenkorb-Position übergibt, **keinen**
> vollständigen Warenkorb, werden `{coupon}`, `{item.coupon}`, `{affiliation}` und
> `{campaign}` hier **nicht** befüllt — auch wenn sie im Admin auswählbar sind. Für
> Coupon/Affiliate-Tracking die Events `begin_checkout`, `add_shipping_info`,
> `add_payment_info` oder `purchase` verwenden (siehe common.md).
