# Variable Reference: purchase

Primary placeholders for `purchase`.

## Core order fields

- `event` -> `purchase`
- `transaction_id` -> `{transaction_id}`
- `currency` -> `{currency}`
- `value` -> `{value}`
- `tax` -> `{tax}`
- `shipping` -> `{shipping}`
- `coupon` -> `{coupon}` (angewendeter Gutscheincode, falls vorhanden)
- `affiliation` -> `{affiliation}` (Shopware Affiliate-Code, NICHT „Verkäufer/Shop")
- `campaign` -> `{campaign}` (Shopware Campaign-Code)

> Quelle für `affiliation`/`campaign` ist hier die Bestellung (`order.getAffiliateCode()` /
> `getCampaignCode()`). Details und Test-Anleitung: siehe Variable-Reference-common.md.

## Purchased item fields

- `item_id` -> `{item.id}`
- `item_name` -> `{item.label}`
- `item_variant` -> `{item.variant}` (nur bei Variantenartikeln)
- `price` -> `{item.price}`
- `quantity` -> `{item.quantity}`
- `discount` -> `{item.discount}` (nur wenn ein Streichpreis-Rabatt vorliegt)
- `coupon` -> `{item.coupon}` (gespiegelt vom Event-`coupon`)

> Hinweis: Bei `purchase` liefert Shopware pro Bestellposition **keine** Marke/Kategorie.
> `item_brand` und `item_category` bleiben hier daher leer und sind bewusst nicht als
> Standard-Felder angelegt. Für Marke/Kategorie die Events `view_item`/`view_item_list`
> nutzen.

## Optional user data (if event config includes it)

- `{customer.email}`
- `{customer.firstName}`
- `{customer.lastName}`
- `{customer.defaultBillingAddress.city}`
