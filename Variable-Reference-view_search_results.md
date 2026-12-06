# Variable Reference: view_search_results

Platzhalter für das Event `view_search_results` (Such-Ergebnisseite).

**Wann wird gefeuert?** Beim Aufruf einer Suchergebnisseite (`frontend.search.page`).
Dies ist der GA4-Standard für angezeigte Suchergebnisse. Parallel wird zusätzlich das
Event `search` gefeuert (siehe `Variable-Reference-search.md`).

## Event-Felder

- `event` -> `view_search_results`
- `ecommerce.currency` -> `{currency}`
- `ecommerce.search_term` -> `{search_term}` (eingegebener Suchbegriff)

## Item-Felder (gefundene Produkte, max. 20)

- `item_id` -> `{item.id}`
- `item_name` -> `{item.label}`
- `item_brand` -> `{item.manufacturer.name}`
- `item_variant` -> `{item.variant}` (nur bei Variantenartikeln)
- `item_category` -> `{item.category}` (erste Kategorie; auf der Suchseite gibt es keine
  Breadcrumb-Hierarchie, daher Einzelkategorie statt `{breadcrumb.category1}`)
- `price` -> `{item.price}`
- `discount` -> `{item.discount}` (nur bei Streichpreis-Rabatt)
- `index` -> `{item.index}` (Position in der Ergebnisliste)

> Marketing-Hinweis: Die Suchseite hat keinen Warenkorb-Bezug. `{coupon}`,
> `{affiliation}` und `{campaign}` bleiben leer (siehe `Variable-Reference-common.md`).
