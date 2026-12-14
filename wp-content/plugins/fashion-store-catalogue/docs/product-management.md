# Product management

This catalogue uses WooCommerce itself: product categories, global attributes, the built-in product editor, and the built-in product CSV importer. It does not add a page builder, a filter plugin, or a connection to an outside service.

Copy the folder `fashion-store-catalogue` into `wp-content/plugins/`, then activate **Fashion Store Catalogue** in WordPress. WooCommerce must already be active. Open **WooCommerce → Catalogue** and confirm every category says Ready.

The plugin creates the category tree, the Size, Colour, Material, and Occasion attributes, and the store defaults below. It does not create products. Prices, stock figures, and descriptions in the sample file are demonstration data. Leave those rows as drafts, and delete them before the shop is used as a live catalogue.

## What the first setup changes

The first setup writes these WooCommerce settings. A later repair of categories and attributes leaves the settings as you last saved them.

| Setting | Value |
| --- | --- |
| Currency | PKR, with the symbol WooCommerce uses for the Pakistani rupee |
| Currency position | Left, with a space |
| Thousands separator | Comma |
| Decimal separator | Point |
| Decimals | 2 |
| Stock management | On |
| Hide out of stock | Off, so the shop can still show an out-of-stock product |
| Stock display | Show a stock message when the quantity is at or below the low-stock threshold |
| Low-stock threshold | 2 |
| Low-stock and out-of-stock email | On, to the WooCommerce stock recipient |
| Weight and dimensions | kg and cm |
| Reviews | On. A new setup also turns on star ratings. An existing shop can turn both on from **WooCommerce → Catalogue** |
| Default shop sort | Menu order, which is the Position column in the CSV |

Change any of these later under **WooCommerce → Settings**. Currency is on the General tab. Stock is on the Products → Inventory tab.

**WooCommerce → Catalogue** has a restore button. It puts back the currency and stock values that were saved before the first catalogue setup. Categories and attributes stay.

## Categories

```text
Garments
    Men's Clothing
    Women's Clothing
    Kids' Clothing
    Unstitched Clothing
    Ready-to-Wear
Jewellery
    Earrings
    Rings
    Necklaces
    Bracelets
    Bangles
    Jewellery Sets
```

Put a product in the child category that matches it. A product can sit in more than one child category. An unstitched women's suit length belongs in both **Unstitched Clothing** and **Women's Clothing**.

In the product editor, choose the child category. WooCommerce then counts the product in the parent as well. You do not also have to tick Garments or Jewellery unless you want the product filed only at the parent.

## Attributes

Four global attributes apply to both garments and jewellery:

| Attribute | Used for | Examples |
| --- | --- | --- |
| Size | Garment sizes, children's ages, unstitched lengths, ring sizes, and bangle sizes | S, M, 5-6 Years, 3 Metre, 14, 2.6, 2.10 |
| Colour | The colour choice shown on the product and in filters | Navy, Maroon, Gold, Rose Gold, Grey |
| Material | Fabric or jewellery material | Lawn, Cotton, Kundan, Sterling Silver |
| Occasion | One shared list for garments and jewellery | Mehndi, Barat, Walima, Nikah, Eid, Office, Party, Everyday |

The full term lists are in `includes/data-attributes.php`. A repair adds a missing catalogue term and leaves a term you already saved, including its name and swatch colour. It does not rename an attribute you have edited. Add another colour or occasion under **Products → Attributes**. Open the attribute, choose **Configure terms**, and add the term. Use the same spelling in the CSV and in the editor. `2.10` is a bangle size, so keep that cell as text if you edit the CSV in a spreadsheet.

The shop filter lists only terms that are assigned to products in the current view. The long size list in admin does not all appear on the shop at once.

## Simple products

Use a simple product when the customer buys one version: one size, one colour, and one material.

1. Open **Products → Add new**.
2. Enter the product name and the two descriptions.
3. Set the regular price in rupees. Leave the currency symbol out of the price box. WooCommerce formats it as PKR.
4. Tick **Manage stock**, enter the quantity, and set the low-stock threshold when this product should warn you earlier than the store default of 2.
5. In **Attributes**, add Size, Colour, and Material. Add Occasion when you have recorded one. Select **Used for variations** only on a variable product. On a simple product, tick **Visible on the product page** and choose one term each.
6. Choose the category.
7. Add images as described below.
8. Publish when the listing is a real product you are ready to sell.

## Variable products

Use a variable product when the customer must choose a size, a colour, or both. Give every variation its own SKU, price, and stock quantity.

1. Set the product type to **Variable product**.
2. Add Size, Colour, and Material.
3. Tick **Used for variations** on Size and on Colour when those values change between variations.
4. Leave **Used for variations** unticked on Material when every variation uses the same material. Tick **Visible on the product page** so the material still shows and can be filtered.
5. On the **Variations** tab, create a variation for each combination you actually sell. You do not have to create a variation for every possible combination.
6. Open each variation and enter its SKU, regular price, sale price if it has one, and stock quantity.
7. Choose the default size and colour the product page should pre-select.

The built-in CSV importer marks every attribute on a variable row as used for variations. After you import a variable product, open **Attributes** and untick **Used for variations** on Material when the material is the same for every variation. Leave the material term selected so filters can still find the product.

## Sale prices

Enter the normal selling price in **Regular price** and the discounted price in **Sale price**. The sale price has to be lower than the regular price. WooCommerce shows the regular price with a line through it and adds the sale badge.

Leave the sale schedule empty when the discount should start as soon as the product is published. To run a scheduled sale, set **Sale price dates** in the editor, or fill `Date sale price starts` and `Date sale price ends` in the CSV as `YYYY-MM-DD`. The start date uses the beginning of that day. The end date uses the end of that day. Dates use the store timezone from **Settings → General**.

A variable product stores the sale price on each variation, not on the parent.

## Stock

Stock is tracked per simple product and per variation. The parent of a variable product does not hold a shared quantity in this catalogue.

- Quantity above the low-stock threshold: in stock. The shop does not show the count.
- Quantity at or below the threshold: in stock, and WooCommerce shows the low-stock message. The store also sends the low-stock email when that notification is on.
- Quantity 0 and backorders not allowed: out of stock. The product can stay visible because **Hide out of stock items** is off.
- Quantity 0 and backorders set to **Allow, but notify customer**: the customer can order it and sees that it is on backorder.

After an order, WooCommerce reduces the stock. When the quantity reaches 0 and backorders are off, the product becomes out of stock on its own.

## Images and galleries

Add pictures in the product editor, or import them with the CSV.

In the editor, set **Product image** to the main photo. Add the other photos under **Product gallery**. The catalogue turns on WooCommerce's zoom, lightbox, and gallery slider. The active theme has to support those features for the slider to show. WooCommerce's own Storefront theme does.

In the CSV, put image addresses in the `Images` column, separated by commas. The first image becomes the product image. The rest become the gallery. WooCommerce can download a public image address into the Media Library, or you can enter the file name of an image that is already in the Media Library:

```text
kurta-front.jpg, kurta-back.jpg, kurta-detail.jpg
```

The sample file leaves `Images` empty on purpose. It does not attach photographs. Add your own photos to a real product before you publish it. The importer does not set image alt text. Add alt text in the Media Library after import.

## Search, filters, and related products

On the shop page and on category pages the catalogue prints WooCommerce's own widgets:

- Product search
- Size, Colour, Material, and Occasion filters
- Price filter
- Active filters, with a link to remove each one

Search looks through published products, including SKU. Filters use the global attributes. A draft product does not appear in search or in filters.

You can hide these blocks under **WooCommerce → Catalogue** if the theme already prints the same widgets.

Attribute archives are on. A Size, Colour, Material, or Occasion term can have its own archive page once a published product uses that term.

Related products are WooCommerce's own related-products block. It shows up to four published products that share a category or a tag with the product being viewed. A shared tag links products across categories, so keep tags specific. To recommend a garment beside jewellery, use **Linked Products** on the product. Upsells are the products WooCommerce prints on the product page. Cross-sells are the products WooCommerce shows in the cart. Grouped products use WooCommerce’s grouped product. The catalogue caps upsells and cross-sells at four and does not keep a second list. Put SKUs in the CSV `Upsells`, `Cross-sells`, and `Grouped products` columns, separated by commas. Those links point at simple or variable parent products, not at variations. The demonstration menswear row cross-sells the demonstration jewellery set.

The shop sort list keeps WooCommerce's menu order, popularity, rating, latest, and price sorts, and adds name A to Z and name Z to A. The default remains menu order until you change it under **WooCommerce → Settings → Products**.

## Size, colour, specifications, and care

On a variable product, Size and Colour show as buttons as well as the normal dropdown. The dropdown is the control that saves the choice. Use it when the buttons are not suitable. A colour button gets a coloured chip only after you save a hex value, such as `#112233`, on that colour under **Products → Attributes → Colour**. Leave the hex blank to show the colour name with no chip. The shop does not invent a colour.

Specifications and size guides are blank until you write them.

On the product editor, open **Catalogue facts**. Garment fields are fabric, pieces, stitching, dimensions, inclusions, and size. Jewellery fields are base metal, finish, stone, dimensions, weight, closure, and set contents. Care applies to either product. Fill only the facts you have recorded. A blank field is hidden on the shop. These notes do not change the shipping weight or the shipping dimensions. The product's own guide replaces the shop default for that guide.

Shop defaults for garment, ring, and bangle guides are under **WooCommerce → Catalogue**. A garment default is used for a product in **Garments** only when that product's garment guide is blank. Ring and bangle defaults work the same way for **Rings** and **Bangles**. A bracelet does not inherit the bangle guide.

Assigned Material terms stay in WooCommerce's Additional information tab. When you write a specification, the Specifications tab also lists the material terms already assigned to that product.

## Wishlist, recently viewed, and quick preview

Create a page and put this shortcode in the content:

```text
[fs_catalogue_wishlist]
```

Save stores the product in that browser only. The shop does not receive the list and does not keep a copy.

Recently viewed uses WooCommerce's `woocommerce_recently_viewed` cookie and stores product numbers for products opened in that browser. Turn it off under **WooCommerce → Catalogue** if you do not want that cookie updated by this catalogue. The list appears under the product you are viewing.

Quick preview opens a short public summary: name, price, photographs, stock text, and a link to the product. A simple in-stock product can use WooCommerce's add-to-cart link. A variable product lists the same visible variations. Choosing an in-stock variation adds that variation. An out-of-stock variation cannot be added from the dialog. A product with no photograph does not show the WooCommerce placeholder as a photo, and its gallery does not open an empty zoom or lightbox.

## Sale, stock, reviews, and bulk editing

WooCommerce's sale flash remains the sale badge. This catalogue adds a text badge for out of stock, low stock, and backorder. Low stock on a variable product shows only when every in-stock variation is at or below its own threshold.

Customer reviews are WooCommerce's reviews. A new catalogue setup turns reviews and star ratings on. On a shop that was set up before that, use **Enable native reviews and star ratings** on **WooCommerce → Catalogue**. That button does not create reviews.

Bulk edit from **Products → All Products** still edits price, stock, status, and categories. The same bulk editor can write a fabric note and a care note onto the selected products. An empty bulk box does not change the stored note. Clear a note from the product editor, or by importing a file that updates that column.

Product galleries use WooCommerce zoom, lightbox, and the gallery slider when the active theme supports them. The catalogue declares that support. Quick preview can also switch gallery images and enlarge the current one.

## CSV import

Two files live in the plugin `import` folder:

| File | What it is |
| --- | --- |
| `woocommerce-product-import-template.csv` | Column headings only. Copy it and add real products. |
| `sample-products-DEMONSTRATION.csv` | 19 demonstration rows for a staging test. 8 simple products, 3 variable products, and 8 variations. |

Save CSVs as UTF-8. The column names match the built-in importer. Keep them. On the mapping screen, leave a column as **Do not import** when you do not want that update. A blank cell in a column you do import can clear the stored value.

### Columns you will fill

| Column | How to fill it |
| --- | --- |
| Type | `simple`, `variable`, or `variation` |
| SKU | Unique code. Leave the `DEMO-` prefix for sample rows only. |
| Name | Product name. A variation needs its own name. |
| Published | `1` published, `0` private, `-1` draft, `2` pending review. New real products can stay `-1` until you have checked them. |
| Visibility in catalog | `visible`, `catalog`, `search`, or `hidden` |
| Short description, Description | Your own text |
| Date sale price starts, Date sale price ends | `YYYY-MM-DD`, or blank |
| In stock? | `1` or `0` |
| Stock | Quantity. A number turns stock management on for that row. Leave the variable parent blank. |
| Low stock amount | Blank uses the store threshold of 2. |
| Backorders allowed? | `0`, `1`, or `notify` |
| Sale price, Regular price | Numbers only, in rupees. No `Rs` and no comma. Use `1000` or `1000.00`. |
| Categories | `Garments > Men's Clothing`. Separate extra categories with a comma. |
| Tags | Comma-separated. Leave blank when you only want related products to use categories. |
| Images | Comma-separated file names or public image addresses. First image is the main image. |
| Parent | On a variation, the parent SKU. |
| Upsells, Cross-sells | SKUs of other parent products, separated by commas. |
| Position | Menu order. Lower numbers sort first when the shop sorts by menu order. |
| Attribute 1 name | `Size` |
| Attribute 1 value(s) | One value, or several separated by commas, on the parent. One value on a variation. |
| Attribute 1 visible | `1` to show it on the product page |
| Attribute 1 global | `1` because Size, Colour, and Material are global attributes |
| Attribute 1 default | The pre-selected value on a variable parent |
| Attribute 2 | Colour, with the same five columns |
| Attribute 3 | Material, with the same five columns |
| Attribute 4 | Occasion, with the same five columns. Leave the name blank when the product has no occasion. |
| meta:fs_catalogue_data | Leave blank on a real product. The sample rows use `demonstration`. |
| meta:fs_catalogue_fabric | Fabric note you have recorded. Blank hides it. |
| meta:fs_catalogue_pieces | Garment pieces you have recorded. Blank hides it. |
| meta:fs_catalogue_stitching | Stitching note you have recorded. Blank hides it. |
| meta:fs_catalogue_dimensions | Garment dimensions you have recorded. Blank hides it. |
| meta:fs_catalogue_inclusions | Garment inclusions you have recorded. Blank hides it. |
| meta:fs_catalogue_size_spec | Garment size note you have recorded. Blank hides it. The Size attribute is separate. |
| meta:fs_catalogue_care | Care note you have recorded. Blank hides it. |
| meta:fs_catalogue_base_metal | Jewellery base metal you have recorded. Blank hides it. |
| meta:fs_catalogue_finish | Jewellery finish you have recorded. Blank hides it. |
| meta:fs_catalogue_stone | Jewellery stone you have recorded. Blank hides it. |
| meta:fs_catalogue_jewellery_dimensions | Jewellery dimensions you have recorded. Blank hides it. |
| meta:fs_catalogue_jewellery_weight | Jewellery display weight you have recorded. Blank hides it. This is not the shipping weight. |
| meta:fs_catalogue_closure | Jewellery closure you have recorded. Blank hides it. |
| meta:fs_catalogue_set_contents | Jewellery set contents you have recorded. Blank hides it. |
| meta:fs_catalogue_garment_guide | Garment measurements or fit notes for this product. Blank uses the shop default only for a garment, and only when that default exists. |
| meta:fs_catalogue_ring_guide | Ring size notes for this product. |
| meta:fs_catalogue_bangle_guide | Bangle size notes for this product. |

The template also includes stock status, reviews, weight, dimensions, tax, shipping class, grouped products, and external-product columns. Leave them blank until you need them. Tax class blank means the standard tax class. This catalogue does not create tax rates. Add Pakistan sales tax, when you charge it, under **WooCommerce → Settings → Tax**.

Weight headers assume kilograms and centimetres: `Weight (kg)`, `Length (cm)`, `Width (cm)`, `Height (cm)`. If you later change the store units, map those columns by hand on the import screen.

### Import a new file

1. Repair the catalogue under **WooCommerce → Catalogue** so the attribute terms exist before the import.
2. Open **Products → All Products → Import**.
3. Choose the CSV. Leave **Update existing products** unticked for a first import.
4. Check the mapping. Confirm `meta:fs_catalogue_data` maps as meta data.
5. Run the importer and read the result for skipped rows.
6. Open each variable product. Confirm the variations, prices, and stock. Untick **Used for variations** on Material when the material does not change.

### Update products you already imported

1. Export the products, or keep a CSV that still has their SKUs.
2. Change the cells you want to update.
3. Import again with **Update existing products** ticked.
4. WooCommerce matches the row by SKU. An empty ID cell is correct for that match. Do not invent an ID. WooCommerce assigns IDs.

To add variations to a variable product that is already in the shop, put the parent row first, then the new variation rows. Leave the variation ID empty, set Type to `variation`, and set Parent to the parent SKU. Import with **Update existing products** ticked. This one-step update is available in WooCommerce 11.1 and later. On an older store, import the parent update first, then import the variation rows with update unticked.

## Demonstration sample

`sample-products-DEMONSTRATION.csv` is a staging test, not a catalogue for sale.

Every sample parent is a draft (`Published` `-1`) and hidden. Every sample name starts with `[DEMONSTRATION]`. Every sample SKU starts with `DEMO-`. Descriptions, the purchase note, and the custom field `fs_catalogue_data` all say the row is demonstration data. Prices are 1000 and 800. Stock numbers are small test quantities. None of these figures are market prices or real inventory.

Variation rows use `Published` `1`. That only enables the variation under its parent. The parent draft keeps the product off the shop, out of search, and out of related products.

The sample leaves every specification, care note, and size guide blank. Those cells are not placeholder measurements. It also leaves Occasion blank.

The sample covers:

| SKU | What it tests |
| --- | --- |
| DEMO-JW-EAR-001 | Simple earrings, in stock |
| DEMO-JW-NEC-001 | Simple necklace, in stock |
| DEMO-JW-SET-001 | Simple set, sale price, stock below the low-stock threshold, cross-sells to the earrings and necklace |
| DEMO-GAR-RTW-001 | Simple ready-to-wear, sale scheduled from 2026-12-01 to 2026-12-15 |
| DEMO-GAR-MEN-001 | Simple menswear, cross-sell to the jewellery set |
| DEMO-GAR-WMN-001 | Variable womenswear. S / Maroon is on sale. M / Ivory is at the regular test price. The parent upsells the ready-to-wear row. |
| DEMO-GAR-KID-001 | Simple kids' garment, quantity 0 |
| DEMO-GAR-UNS-001 | Simple unstitched length in two categories |
| DEMO-JW-RING-001 | Variable ring. Size 14 is the default and is on sale. Size 16 has quantity 0. |
| DEMO-JW-BRC-001 | Simple bracelet, quantity 0, backorders set to notify |
| DEMO-JW-BAN-001 | Variable bangles. Size 2.6 is the default and is on sale. Size 2.8 is below the low-stock threshold. |

Import this file only on a staging site, and only to prove the importer. In **Products → All Products**, search for `DEMONSTRATION`. The Data column shows **Demonstration** on these rows. Trash them when the test is finished. If a demonstration product is published, WooCommerce shows a warning until you draft it or trash it.

Do not reuse `DEMO-` SKUs for real products. Do not publish a row whose name still starts with `[DEMONSTRATION]`.

## A real product, from the template

1. Copy `woocommerce-product-import-template.csv`.
2. Add one row per simple product or variable parent, then one row per variation.
3. Use your own name, description, SKU, price, stock, and photos.
4. Leave `meta:fs_catalogue_data` blank.
5. Import as drafts (`Published` `-1`) if you want to check the products before they appear on the shop.
6. Open each product, check the gallery, attributes, stock, and sale price, then publish.

Replace the sample text. The point of the template is to give you the columns, not the wording.
