# Variable Reference: view_item_list

This reference lists placeholders that are typically available for the `view_item_list` event in this plugin.

## Important behavior

- Placeholders are written as `{path.to.value}`
- Legacy `{{ path.to.value }}` is tolerated
- If a placeholder cannot be resolved, the value becomes `null`
- With debug off, `null` values are removed before push
- With debug on, `null` values stay visible for troubleshooting

## Recommended list-level placeholders

- `{item_list_id}`
- `{item_list_name}`
- `{currency}`

## Recommended item-level placeholders

- `{item.id}` (maps to product item id)
- `{item.label}` (maps to product item name)
- `{item.variant}` (Variantenbezeichnung, nur bei Variantenartikeln)
- `{item.price}`
- `{item.quantity}`
- `{item.manufacturer.name}`
- `{item.category}` (first category if available)
- `{item.discount}` (nur wenn ein Streichpreis-Rabatt vorliegt)

> Marketing-Hinweis: `view_item_list` hat keinen Warenkorb-Bezug. `{coupon}`, `{item.coupon}`,
> `{affiliation}` und `{campaign}` bleiben hier leer (siehe Variable-Reference-common.md).

## Breadcrumb placeholders (current category context)

- `{breadcrumb.category1}`
- `{breadcrumb.category2}`
- `{breadcrumb.category3}`
- `{breadcrumb.category4}`
- `{breadcrumb.category5}`

For your current setup, `item_list_name` and `item_list_id` should come from page category context, and breadcrumb placeholders are useful for explicit category levels.

## Sales channel / context placeholders

- `{context.currency.isoCode}`
- `{context.salesChannel.name}`

## Customer placeholders (if customer is available)

- `{customer.email}`
- `{customer.firstName}`
- `{customer.lastName}`
- `{customer.customerNumber}`

## Practical mapping recommendation for `view_item_list`

- `item_list_id` -> `{item_list_id}`
- `item_list_name` -> `{item_list_name}`
- `item_category` -> `{breadcrumb.category1}` (or desired level)
- `item_category2` -> `{breadcrumb.category2}` (optional)
- `item_category3`..`item_category5` -> disable unless really needed

## Notes about `{item.category}`

`{item.category}` can be `null` depending on loaded product associations. If you need stable category output in listings, prefer breadcrumb placeholders.
