# MageSuite_UrlRegeneration

## Overview

- Module: `MageSuite_UrlRegeneration`
- Namespace: `MageSuite\UrlRegeneration`
- Package: `creativestyle/magesuite-url-regeneration`
- GitLab repo: `magesuite/url-regeneration`
- Project: reusable MageSuite module
- Depends on:
  - `Magento_CatalogUrlRewrite`: category and product URL rewrite generators
  - `Magento_Catalog`: collections, repositories, ACL resources of the admin actions
  - `Magento_UrlRewrite`, `Magento_Ui`, `Magento_Backend` (not declared, used directly)
- ACL: `Magento_Catalog::categories` (category action), `Magento_Catalog::products` (product mass action)

## Summary

Regenerates catalog URL rewrites on demand: three CLI commands (all/selected categories with optional subcategories and store filter, all/selected products, products without any URL rewrite), a "Regenerate URLs" split button on the admin category form (this category, with subcategories, optionally only for the current store view) and a "Regenerate URLs" mass action in the admin product grid. Old rewrites of the regenerated entities, including their 301 redirects, are deleted first. It also strips category rewrites with an empty request path generated in the admin.

## Features

### 1. Category URL regeneration (KRA-1917, FZ-656, TT-1533)

- Entry:
  - CLI `catalog:category:url-regeneration` (`Console/Command/CategoryUrlGeneratorCommand.php`, options `-c <id>`, `-w 1` with subcategories, `-s <storeId>` repeatable), registered in `etc/di.xml` `CommandList`
  - admin: `view/adminhtml/ui_component/category_form.xml` button `Block/Adminhtml/Category/Edit/RegenerateUrl.php` -> POST (`mage/dataPost` with form key) `urlregeneration/category/regenerate` (`Controller/Adminhtml/Category/Regenerate.php`); store options only when the form is opened in a store scope (KRA-1917)
- Service: `Service/Category/UrlGenerator.php`
- Logic:
  - per store: deletes all `category` rewrites of the category (recursively for children) in that store, then `CategoryUrlRewriteGenerator::generate()` + `UrlPersist::replace()`
  - categories outside the store's root, and the root category itself, are skipped (root would get an empty request path)
  - rewrites with an empty request path are filtered out before saving
  - without `-c`, the CLI loads every category ID and regenerates each without subcategories
- Gotchas:
  - only category rewrites are rebuilt; product-in-category rewrites are untouched
  - a `replace()` exception is logged and swallowed after the old rewrites were already deleted, leaving the category without URLs

### 2. Product URL regeneration

- Entry:
  - CLI `catalog:product:url-regeneration` (`Console/Command/ProductUrlGeneratorCommand.php`, `-p 1,2,3`)
  - admin mass action `regenerate_url` in `view/adminhtml/ui_component/product_listing.xml` -> `urlregeneration/product/massRegenerate` (`Controller/Adminhtml/Product/MassRegenerate.php`, POST)
- Service: `Service/Product/UrlGenerator.php::regenerate()`
- Logic:
  - for every store view (admin excluded) loads products assigned to the store, visibility not "Not Visible Individually", optionally filtered by IDs
  - per product: deletes all its `product` rewrites in the store (incl. category paths and 301 redirects), then generates and saves new ones
- Gotchas:
  - no batching: one collection load per store and one delete + replace per product; a full run on a large catalog is slow and memory heavy
  - `replace()` exceptions are swallowed silently (`catch (\Exception $e) {}`), the product then has no URL in that store

### 3. Missing product URL generation (ZJ-567)

- Why: products without rewrites returned 404; products that had only 301 redirects were not detected as missing
- Entry: CLI `catalog:product:missing-url-generation` (`Console/Command/MissingProductUrlGeneratorCommand.php`)
- Logic:
  - per store, `getMissingProductsIds()` selects products with no `url_rewrite` row of `redirect_type = 0` in that store and no row in `catalog_product_relation` as child, then runs the same regeneration as feature 2 for them
- Gotchas:
  - when no product is missing in a store, the empty ID list reaches `regenerateStoreUrls()`, which treats `[]` as "no filter" and regenerates every visible product in that store (deleting their redirects)
  - every product with a parent (configurable, bundle or grouped children) is excluded, even when it is visible individually

### 4. Empty request path filter in admin (TT-1533)

- Why: Magento returns an empty URL path for root categories, which produced invalid rewrites
- Entry: `Plugin/Magento/CatalogUrlRewrite/Model/CategoryUrlRewriteGenerator/RemoveRewritesWithEmptyRequestPath.php`, `afterGenerate`, `etc/adminhtml/di.xml`, sortOrder 500; logic in `Service/Category/RemoveRewritesWithEmptyRequestPath.php`
- Gotchas:
  - adminhtml area only, so CLI and other areas do not get it; `Service/Category/UrlGenerator.php` repeats the same filter inline for CLI runs

## Known inaccuracies

- `etc/module.xml` does not sequence `Magento_UrlRewrite`, `Magento_Ui`, `Magento_Backend`
- `i18n/en_US.csv` lacks the two store-scoped category button labels
- no `etc/changelog.xml`; `composer.json` has an empty description

## Tests

- `Test/Integration/Service/Category/UrlRegeneratorTest.php`: single category, root skipped, with subcategories; the store filter test is disabled (method named `atestItRegeneratesUrlForSpecifiedStore`)
- `Test/Integration/Service/Product/UrlRegeneratorTest.php`: selected product, not-visible product skipped
- `Test/Unit/Service/Category/RemoveRewritesWithEmptyRequestPath.php`: file and class lack the `Test` suffix, so PHPUnit does not pick it up
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-url-regeneration/Test/` (run as in `mgs-cli`)
- Not covered: missing-URL generation, CLI commands, admin controllers
