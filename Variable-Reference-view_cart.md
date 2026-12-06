# Variable Reference: view_cart

Platzhalter für das Event `view_cart` (Warenkorb-Seite wird aufgerufen).

**Wann wird gefeuert?** Beim Aufruf der Warenkorb-Seite (`frontend.checkout.cart.page`).

## Event-Felder

- `event` -> `view_cart`
- `ecommerce.currency` -> `{currency}` (Währung, z. B. EUR)
- `ecommerce.value` -> `{value}` (Warenwert ohne Versand)
- `affiliation` -> `{affiliation}` (Shopware Affiliate-Code, NICHT „Verkäufer/Shop")
- `campaign` -> `{campaign}` (Shopware Campaign-Code)

> Affiliate-/Kampagnen-Tracking ist hier befüllt, weil ein Warenkorb existiert.
> Erklärung und Test-Anleitung: siehe `Variable-Reference-common.md`.

## Item-Felder (pro Artikel)

- `item_id` -> `{item.id}` (Artikelnummer/SKU)
- `item_name` -> `{item.label}` (Produktname)
- `item_brand` -> `{item.manufacturer.name}` (Marke)
- `item_variant` -> `{item.variant}` (nur bei Variantenartikeln)
- `price` -> `{item.price}` (Einzelpreis)
- `discount` -> `{item.discount}` (nur wenn ein Streichpreis-Rabatt vorliegt)
- `quantity` -> `{item.quantity}` (Menge)

> Hinweis: Bei `view_cart` wird **kein** `{coupon}`/`{item.coupon}` befüllt – der
> Gutschein-Bezug entsteht erst im Checkout (`begin_checkout` und folgende).
