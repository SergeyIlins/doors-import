# Mebel.com feed model and MODX staging

Source: https://mebel.com/page/dlya-internet-magazinov
Nizhny Novgorod JSON feed: https://mebel.com/export/json/nn

## Documented root arrays

categories, color_groups, colors, trademarks, properties, property_values, attributes, attribute_values, products.

## Product relations

- id: supplier product ID; primary external key.
- category_id: primary category.
- categories[]: additional product-to-category links, used for modules.
- is_module: marks a product that can be attached to another product.
- modules[]: composition links; each entry has module id, quantity, and position.
- option_to: points from an option product to its base product; separate from modules[].
- properties[]: property/value IDs. Each property definition can be marked is_accessory; this means the value is shown in the supplier site's “Комплектующие” tab. It is a property-display flag, not the same thing as modules[].
- attributes[]: attribute/value IDs for products combined into options.
- analogs[]: analog product IDs.

Each module is itself a product. It may be referenced by multiple parent products. Store the module product once and each parent/module relation separately.

## Prices

The documentation states JSON prices are before discounts. Keep price, discount, price_dealer, and discount_dealer unchanged in staging. Once a site price policy is configured, calculated values can be:

    retail_final = price * (100 - discount) / 100
    dealer_final = price_dealer * (100 - discount_dealer) / 100

No site price is written in this milestone.

## Safe staging guarantees

- HTTP/JSON validation completes before the staging transaction begins.
- An invalid or empty feed does not touch the previous snapshot.
- Snapshot writes run in a database transaction.
- Existing local_resource_id values are not overwritten by source updates.
- Items missing from a newer feed are marked inactive in staging only.
- No modResource or TV records are created, updated, unpublished, or deleted.

## Next stages

1. Inspect the live Mebel JSON payload on the target server and compare it with the published schema.
2. Inspect all MODX product templates and existing kitchen/category/TV/MIGX conventions.
3. Build configurable mappings for categories, supplier properties, values, and colors.
4. Build a dry-run resource preview.
5. Implement idempotent transfer of kitchen products and modules, preserving quantity and position.
6. Implement option_to relationships as a distinct concept.
7. Add image download/cache management and a site price policy.
8. Add reconciliation reports for missing/retired/changed supplier products.
