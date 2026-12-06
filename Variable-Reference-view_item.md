# Variable Reference: view_item

Primary placeholders for `view_item` (product detail page).

## Core fields

- `event` -> `view_item`
- `ecommerce.currency` -> `{currency}`
- `ecommerce.value` -> `{value}`

## Item fields (first item)

- `item_id` -> `{item.id}`
- `item_name` -> `{item.label}`
- `item_variant` -> `{item.variant}` (nur bei Variantenartikeln)
- `item_brand` -> `{item.manufacturer.name}`
- `price` -> `{item.price}`
- `quantity` -> `{item.quantity}`
- `discount` -> `{item.discount}` (nur wenn ein Streichpreis-Rabatt vorliegt)

> Marketing-Hinweis: `view_item` hat keinen Warenkorb-Bezug. `{coupon}`, `{item.coupon}`,
> `{affiliation}` und `{campaign}` bleiben hier daher immer leer (siehe Variable-Reference-common.md).

## Category mapping recommendation

- `item_category` -> `{breadcrumb.category1}`
- `item_category2` -> `{breadcrumb.category2}` (optional)
- `item_category3..5` -> `{breadcrumb.category3..5}`, enable only if needed

> Note: `{breadcrumb.category1}` is the first real category. The sales-channel
> root category is removed by the plugin (see fix in 1.3.48), so there is no
> longer an off-by-one shift to `category2`.
