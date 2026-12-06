# Event Testmatrix (GTM + MTM)

## Setup Vorab

- `wscDataLayerGoogle = true`
- `wscDataLayerDebug = true`
- GTM aktiv: `wscGoogleGTMEnabled = true`, `wscGoogleGTMID` gesetzt
- MTM aktiv: `enableMatomo = true`, `matomoTagManagerUrl` + `matomoTagManagerId` gesetzt
- DevTools offen (Console + Network)

## Globaler Sollzustand

- Jeder relevante Event erscheint in `window.dataLayer` mit `event` und meist `ecommerce`.
- Matomo-Dispatcher spiegelt dieselben Eventobjekte nach `window._mtm`.
- Keine JavaScript-Fehler in der Konsole.

## Event-Matrix

### `view_item` (Produktdetailseite)

- Trigger: PDP aufrufen
- Erwartete Felder:
  - `event = "view_item"`
  - `ecommerce.currency`
  - `ecommerce.value`
  - `ecommerce.items[0].item_id`
  - `ecommerce.items[0].item_name`
  - `ecommerce.items[0].price`
  - `ecommerce.items[0].quantity`

### `view_item_list` (Kategorie/Listing)

- Trigger: Listingseite aufrufen
- Erwartete Felder:
  - `event = "view_item_list"`
  - `ecommerce.currency`
  - `ecommerce.item_list_id`
  - `ecommerce.item_list_name`
  - `ecommerce.items[]`

### `add_to_cart`

- Trigger: Produkt zum Warenkorb hinzufügen
- Erwartete Felder:
  - `event = "add_to_cart"`
  - `ecommerce.currency`
  - `ecommerce.value`
  - `ecommerce.items[0].item_id`
  - `ecommerce.items[0].quantity`
  - `ecommerce.items[0].price`

### `remove_from_cart`

- Trigger: Produkt aus Warenkorb entfernen
- Erwartete Felder:
  - `event = "remove_from_cart"`
  - `ecommerce.currency`
  - `ecommerce.value`
  - `ecommerce.items[0].item_id`
  - `ecommerce.items[0].quantity`

### `view_cart`

- Trigger: Warenkorbseite öffnen
- Erwartete Felder:
  - `event = "view_cart"`
  - `ecommerce.currency`
  - `ecommerce.value`
  - `ecommerce.items[]`

### `begin_checkout`

- Trigger: Checkout starten / Confirm-Seite
- Erwartete Felder:
  - `event = "begin_checkout"`
  - `ecommerce.currency`
  - `ecommerce.value`
  - `ecommerce.items[]`
  - optional: `ecommerce.shipping_tier`, `ecommerce.payment_type`

### `add_shipping_info` (falls aktiv)

- Trigger: Versandart ausgewählt
- Erwartete Felder:
  - `event = "add_shipping_info"`
  - `ecommerce.shipping_tier`
  - `ecommerce.items[]`

### `add_payment_info` (falls aktiv)

- Trigger: Zahlungsart ausgewählt
- Erwartete Felder:
  - `event = "add_payment_info"`
  - `ecommerce.payment_type`
  - `ecommerce.items[]`

### `purchase`

- Trigger: Bestellabschluss / Thank-you
- Erwartete Felder:
  - `event = "purchase"`
  - `ecommerce.transaction_id`
  - `ecommerce.currency`
  - `ecommerce.value`
  - `ecommerce.tax`
  - `ecommerce.shipping`
  - `ecommerce.items[]` mit `item_id`, `item_name`, `price`, `quantity`

### `view_search_results`

- Trigger: Suchergebnisseite
- Erwartete Felder:
  - `event = "view_search_results"`
  - `ecommerce.search_term`
  - `ecommerce.items[]`

### `login` / `sign_up`

- Trigger: Login bzw. Registrierung
- Erwartete Felder:
  - `event = "login"` oder `event = "sign_up"`
  - `method`
  - optional `user_data`

### `user_data` (falls aktiv)

- Trigger: Eingeloggt + Event aktiv im Builder
- Erwartete Felder:
  - `event = "user_data"`
  - `user_data.*`
  - gehashte Felder gemäß Konfiguration

## Schneller Console-Check

```javascript
window.dataLayer.filter(e => e && e.event).map(e => e.event);
window._mtm.filter(e => e && e.event).map(e => e.event);
```

## Typische Fehlerbilder

- Event nur in `dataLayer`, nicht in `_mtm`: `enableMatomo` oder Dispatcher-Ladung prüfen.
- Event in keinem Layer: `wscDataLayerGoogle` und Event-Trigger prüfen.
- MTM-Skript geladen, aber Tags feuern nicht: Trigger-Mapping in MTM prüfen.
