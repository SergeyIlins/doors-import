# Mebel Kitchen Importer for MODX Revolution

A separate MODX component for importing the Mebel.com catalogue into MODX Revolution 2.x / PHP 7.4.

- Repository: SergeyIlins/doors-import
- Development branch: feature/mebel-kitchen-importer
- Namespace: kitchenimport
- Nizhny Novgorod JSON feed: https://mebel.com/export/json/nn

This component is deliberately separate from the existing doImport door importer. It reuses the established MODX transport-package pattern, but not door-specific templates, TV names, color mappings, or pricing assumptions.

## Kitchen and module model

The feed distinguishes several kinds of relations:

1. **Composition:** products[].modules[] links a parent product/kitchen to one or more module products. Each relation preserves module id, quantity, and position.
2. **Module product:** a module is itself an entry in products[] and is marked by is_module. It can be reused by multiple parent products.
3. **Product option:** option_to points from an option product to its base product. This is not the kitchen composition relation.
4. **Categories:** category_id is the primary product category. categories[] stores the additional category links used especially for modules.
5. **Characteristics:** properties[] and attributes[] are distinct ID/value relations and use separate dictionaries.

The importer does not flatten a kitchen and its modules into one title or text field. Relationship rows are first-class records so the eventual MODX resource/MIGX structure can preserve module quantity and ordering.

## Current milestone: safe feed staging

Version 0.1.0-alpha1 provides:

- MODX manager menu and dashboard.
- HTTPS feed download with HTTP/response checks.
- JSON structure validation before database writes.
- Additive staging schema using the kitchenimport_ table prefix.
- Reference dictionaries and full product snapshots.
- Separate relation tables for kitchen modules, product categories, properties, attributes, and analogs.
- Feed run history and status counters.

This milestone does **not** create, publish, update, or delete MODX resources. The target kitchen template, resource parent, TV/MIGX mappings, category rules, and price policy must be confirmed before resource transfer is enabled.

## Build a MODX transport package

1. Copy _build/build.config.sample.php to _build/build.config.php.
2. Set MODX_CORE_PATH to the absolute path of the site's MODX core directory.
3. Put this source directory on the MODX host, preferably outside public_html.
4. Run:

   /usr/bin/php7.4 _build/build.transport.php

5. The builder writes kitchenimport-0.1.0-alpha1.transport.zip into the site's core/packages directory. Install it through Extras → Installer.

The installer copies the component files and creates new staging tables with CREATE TABLE IF NOT EXISTS. It does not alter existing site tables or create product resources.

## First use

1. Open Components → Импорт кухонь Mebel.com.
2. Confirm the feed URL is https://mebel.com/export/json/nn.
3. Press “Скачать и сохранить фид”.
4. Review the counts and warnings in the manager.

An invalid or empty feed must not replace the previous staging snapshot.

## Important data rules

- Mebel documents JSON prices as pre-discount. Retail final price is price * (100 - discount) / 100; dealer final price is calculated separately from price_dealer and discount_dealer. All four original values are retained. This milestone does not write prices to MODX resources.
- modules[] and option_to are different relations and are stored independently.
- Supplier IDs are never assumed to be MODX resource IDs.
- Missing module references are reported and retained; they are not silently dropped.
- Products absent from a later feed are marked inactive in staging only. Existing MODX resources are not unpublished or deleted.

## Project layout

- core/components/kitchenimport/ — service, controllers, processors, lexicon, docs.
- assets/components/kitchenimport/ — connector and manager JavaScript.
- _build/ — transport build script, settings, additive install resolver.
- tests/ — JSON fixture and smoke test.

See core/components/kitchenimport/docs/data-model.md for details and the next implementation steps.
