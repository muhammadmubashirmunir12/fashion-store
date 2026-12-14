# Catalogue verification checklist

Automated checks were run in the project folder on 8 December 2026. Shop checks need a WordPress site with WooCommerce. This workspace does not have one, so those rows are still open.

## Automated checks

| Check | Result |
| --- | --- |
| `woocommerce-product-import-template.csv` has the importer headings and no product rows | Pass |
| `sample-products-DEMONSTRATION.csv` parses as 19 data rows | Pass |
| Row mix is 8 simple, 3 variable parents, and 8 variations | Pass |
| Every sample name starts with `[DEMONSTRATION]` | Pass |
| Every sample description and short description starts with `DEMONSTRATION DATA` | Pass |
| Every sample SKU starts with `DEMO-` and is unique | Pass |
| Simple and variable rows are drafts (`Published` `-1`) and hidden | Pass |
| Variation rows are enabled (`Published` `1`) and visible, and each parent SKU exists earlier in the file | Pass |
| Variation attribute values are values already listed on the parent | Pass |
| Size, Colour, and Material are global and visible on every row | Pass |
| Every attribute value used in the sample is a term in `includes/data-attributes.php` | Pass |
| Every category name used in the sample is a category in `includes/data-categories.php` | Pass |
| Sample `Images` cells are empty | Pass |
| Sale prices in the sample are lower than the matching regular price | Pass |
| The scheduled sample sale ends after it starts | Pass |
| Upsells and cross-sells point at simple or variable SKUs in the same file | Pass |
| `meta:fs_catalogue_data` is `demonstration` on every sample row | Pass |
| Fabric, care, and size-guide meta columns exist and are empty on every sample row | Pass |
| Offline catalogue checks in `tools/check-catalogue.php` | Pass when that command exits 0 |
| PHP `php -l` syntax check | Run `php tools/check-theme.php` from the repository root. It lints this plugin. |

Regenerate and repeat the CSV checks with:

```powershell
powershell -NoProfile -File wp-content\plugins\fashion-store-catalogue\tools\New-CatalogueCsv.ps1
php wp-content\plugins\fashion-store-catalogue\tools\check-catalogue.php
```

The script overwrites both CSV files. Run it before you edit the sample by hand, or it will replace those edits.

## Install the plugin

- [ ] WooCommerce is active.
- [ ] The folder `fashion-store-catalogue` is in `wp-content/plugins/`.
- [ ] **Fashion Store Catalogue** is active.
- [ ] **WooCommerce → Catalogue** opens.
- [ ] Currency on that screen is PKR.
- [ ] Stock management is On.
- [ ] Every category row says Ready.
- [ ] Size, Colour, and Material show term counts, not Missing.
- [ ] **Products → Attributes** lists Size, Colour, and Material, each with archives enabled and sorted by custom ordering.
- [ ] No product was created by activating the plugin.

## Shop behaviour, after at least one real published product exists

- [ ] The shop shows a product search box.
- [ ] Size, Colour, and Material filters list terms used by the published products.
- [ ] Choosing a colour limits the products.
- [ ] Active filters shows that colour, and clearing it restores the list.
- [ ] The price slider limits the products.
- [ ] Searching for a published SKU finds that product.
- [ ] A product with several gallery images shows the main image and the gallery.
- [ ] A product on sale shows the sale price and the sale badge.
- [ ] A product with stock at or below 2 shows the low-stock message.
- [ ] A product with quantity 0 cannot be added to the cart unless backorders are allowed.
- [ ] Related products on a published product are other published products from the same category or tag.
- [ ] An upsell appears on the product page.
- [ ] A cross-sell appears in the cart.
- [ ] The shop sort list still offers menu order, popularity, rating, latest, and both price directions, and also offers name A to Z and Z to A.
- [ ] A variable product still changes price and stock when a variation is chosen from the dropdown.
- [ ] Size and colour buttons select the same value as the dropdown. With JavaScript off, the dropdown still submits the variation.
- [ ] A colour with no hex value shows its name and no coloured chip.
- [ ] A product with no fabric, care, or size-guide text does not show those headings.
- [ ] After a garment size guide is saved on the product, that text appears on the product and the shop default does not replace it.
- [ ] Save adds a product only in this browser. The wishlist page shortcode `[fs_catalogue_wishlist]` can remove it. No wishlist request is sent to the shop.
- [ ] Opening two products shows the earlier one under Recently viewed. Turning the catalogue checkbox off stops new cookie updates from this plugin.
- [ ] Quick preview shows the public name and price. Choosing an in-stock variation in the dialog adds that variation. An out-of-stock variation does not.
- [ ] An out-of-stock product shows the text badge Out of stock. A product on sale still uses WooCommerce's sale flash.
- [ ] The product gallery still zooms, opens the lightbox, and slides when the theme supports those features.
- [ ] Reviews can be submitted on a published product after native reviews are on. No sample review exists.
- [ ] Bulk edit of two products can set one care note, and a blank bulk care box leaves the other products unchanged.
- [ ] Re-importing the demonstration file does not fill fabric, care, or size guides.

## Sample import, staging only

- [ ] Import `sample-products-DEMONSTRATION.csv` with **Update existing products** left unticked.
- [ ] The importer reports 19 imported rows and no skipped rows.
- [ ] All 11 parent products (8 simple and 3 variable) are drafts.
- [ ] None of them appear on the shop, in search, or in related products.
- [ ] The Data column says Demonstration.
- [ ] `DEMO-GAR-WMN-001` has two variations. S / Maroon is 800 against a 1000 regular price. M / Ivory is 1000.
- [ ] `DEMO-JW-RING-001` has sizes 12, 14, and 16. Size 16 has quantity 0.
- [ ] `DEMO-JW-BAN-001` has sizes 2.4, 2.6, and 2.8.
- [ ] `DEMO-GAR-UNS-001` is in both Unstitched Clothing and Women's Clothing.
- [ ] `DEMO-JW-SET-001` cross-sells are the sample earrings and necklace.
- [ ] `DEMO-GAR-WMN-001` upsell is the sample ready-to-wear product.
- [ ] Material on each variable product is visible. Untick **Used for variations** on Material where the material is the same on every variation.
- [ ] Trash every sample product when the test is done.
- [ ] Publish none of them on the live shop.

## Real catalogue import

- [ ] Copy the header template and fill it with real names, prices, stock, and photos.
- [ ] Leave `meta:fs_catalogue_data` blank.
- [ ] Import one real product as a draft and check the editor before publishing.
- [ ] The published product uses PKR formatting.
- [ ] The gallery uses the first CSV image as the product image and the later images as the gallery.
