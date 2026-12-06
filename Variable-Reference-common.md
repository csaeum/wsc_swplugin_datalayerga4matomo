# Variable Reference: common

Common placeholders used across major events.

## Syntax

- Preferred: `{path.to.value}`
- Legacy tolerated: `{{ path.to.value }}`

## General event data

- `{event}`
- `{currency}`
- `{value}`
- `{item_list_id}`
- `{item_list_name}`

## Context

- `{context.currency.isoCode}`
- `{context.salesChannel.name}`

## Customer (when available)

- `{customer.email}`
- `{customer.firstName}`
- `{customer.lastName}`
- `{customer.customerNumber}`
- `{customer.defaultBillingAddress.city}`
- `{customer.defaultBillingAddress.zipcode}`
- `{customer.defaultBillingAddress.country.iso}`

## Item-level (inside items mappings)

- `{item.id}`
- `{item.label}`
- `{item.variant}` — Variantenbezeichnung (z. B. „Farbe: Rot, Größe: M"), nur bei Variantenartikeln
- `{item.price}`
- `{item.quantity}`
- `{item.manufacturer.name}`
- `{item.category}`
- `{item.discount}` — Rabatt pro Artikel aus dem Streichpreis, wenn vorhanden
- `{item.coupon}` — gespiegelt vom Event-Coupon (siehe Marketing-Abschnitt unten)

## Marketing: Affiliate-Tracking & Gutscheine (für Nicht-Programmierer)

Dieser Abschnitt erklärt drei oft missverstandene Variablen. Bitte genau so verwenden.

### `{affiliation}` und `{campaign}` — Affiliate-Tracking (NICHT „Verkäufer/Shop")

Wichtig: In Google Analytics 4 bedeutet „affiliation" eigentlich der *verkaufende Shop/die
Filiale* (für Marktplätze/Multi-Store). **In diesem Plugin nutzen wir die Variable bewusst
anders** — nämlich für **Affiliate-/Kampagnen-Tracking**:

- `{affiliation}` = Shopware **Affiliate-Code** (URL-Parameter `affiliate-code`)
- `{campaign}` = Shopware **Campaign-Code** (URL-Parameter `campaign-code`)

Damit lässt sich auswerten, über welchen Affiliate- bzw. Kampagnen-Link ein Kunde gekommen ist.
Shopware speichert diese Codes automatisch im Warenkorb und in der Bestellung (Voraussetzung:
Shopwares Affiliate-Tracking ist aktiv, das ist der Standard).

**Wo werden die Werte tatsächlich gefüllt?** Nur dort, wo ein Warenkorb oder eine Bestellung
existiert: `view_cart`, `begin_checkout`, `add_shipping_info`, `add_payment_info`, `purchase`.
Auf `view_item`, `view_item_list`, `search`, `add_to_cart` und `remove_from_cart` gibt es keinen
Warenkorb-Bezug — dort bleiben `{affiliation}`/`{campaign}` leer, auch wenn sie im Admin
auswählbar sind.

**Test (Schritt für Schritt):**
1. Shop mit `?affiliate-code=PARTNER1&campaign-code=SOMMER` aufrufen.
2. Ein Produkt in den Warenkorb legen und die Bestellung abschließen.
3. Im `purchase`-Push müssen `affiliation = "PARTNER1"` und `campaign = "SOMMER"` stehen
   (ebenso in `begin_checkout`, `add_shipping_info`, `add_payment_info`, `view_cart`).

### `{coupon}` (Event) und `{item.coupon}` (pro Artikel)

- `{coupon}` = der im Warenkorb/in der Bestellung angewendete Gutscheincode (für den ganzen Kauf).
- `{item.coupon}` = **derselbe** Gutscheincode, gespiegelt auf jeden einzelnen Artikel.

Hintergrund: GA4 erlaubt einen Coupon sowohl auf Event- als auch auf Artikel-Ebene. Shopware-
Promotions sind eigene Positionen und lassen sich nicht zuverlässig einer einzelnen Produktzeile
zuordnen. Deshalb wird der Event-Coupon bewusst 1:1 auf jeden Artikel kopiert (GA4-konform).

**Wo wird gefüllt?** Nur wo ein Coupon existieren kann: `begin_checkout`, `add_shipping_info`,
`add_payment_info`, `purchase`. Auf `view_item` gibt es keinen Warenkorb → `{coupon}` und
`{item.coupon}` sind dort immer leer (das ist korrekt, kein Fehler).

**Test (Schritt für Schritt):**
1. Produkt in den Warenkorb legen und einen Gutscheincode anwenden.
2. Checkout starten (`begin_checkout`) bzw. Bestellung abschließen (`purchase`).
3. `{coupon}` trägt den Code; zusätzlich trägt jedes `{item.coupon}` denselben Code.

> Hinweis: Eine frühere Variable `{item.affiliation}` wurde entfernt — bitte nicht mehr verwenden.

## Breadcrumb helpers

- `{breadcrumb.category1}`
- `{breadcrumb.category2}`
- `{breadcrumb.category3}`
- `{breadcrumb.category4}`
- `{breadcrumb.category5}`

## Null handling

- Debug on: `null` values remain visible
- Debug off: `null` values are removed before push
