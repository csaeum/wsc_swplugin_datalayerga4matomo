# Variable Reference: search

Platzhalter für das Event `search` (GA4-Empfehlungs-Event für den Suchvorgang).

**Wann wird gefeuert?** Parallel zu `view_search_results` auf der Suchergebnisseite –
mit **denselben Daten**. So stehen im GTM beide GA4-Eventnamen zur Verfügung:

- `view_search_results` = GA4-Standard für angezeigte Such-Ergebnisse
- `search` = GA4-Empfehlungs-Event für den Suchvorgang

Du kannst im GTM frei wählen, welches der beiden du an GA4 weitergibst. Beide werden nur
gefeuert, wenn das jeweilige Event im Plugin aktiv ist.

## Event-Felder

- `event` -> `search`
- `ecommerce.currency` -> `{currency}`
- `ecommerce.search_term` -> `{search_term}` (eingegebener Suchbegriff)

## Item-Felder (gefundene Produkte, max. 20)

- `item_id` -> `{item.id}`
- `item_name` -> `{item.label}`
- `item_brand` -> `{item.manufacturer.name}`
- `item_variant` -> `{item.variant}` (nur bei Variantenartikeln)
- `item_category` -> `{item.category}`
- `price` -> `{item.price}`
- `discount` -> `{item.discount}` (nur bei Streichpreis-Rabatt)
- `index` -> `{item.index}` (Position in der Ergebnisliste)

> Hinweis: Wenn du nur **eines** der beiden Such-Events nutzen willst, deaktiviere das
> andere im Admin (Event-Konfiguration) – dann wird es auch nicht mehr in den dataLayer
> geschrieben.
