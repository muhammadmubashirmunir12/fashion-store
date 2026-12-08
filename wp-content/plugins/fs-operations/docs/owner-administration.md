# Store administration

Use **WooCommerce → Store operations** after activating **Fashion Store Operations**. WordPress, Astra, and WooCommerce come from wordpress.org. This shop does not need a paid SEO, reporting, or marketing plugin.

Currency stays PKR. Payment stays WooCommerce Cash on Delivery. The WhatsApp number and delivery charges stay under **WooCommerce → Checkout and WhatsApp**.

## Business text

Enter only facts the business has supplied. Leave a box blank to keep the theme file. Blank theme values stay blank.

The screen accepts the legal name, email, phone, street address, city, country, hours, a delivery note, and a cash-on-delivery sentence. Placeholder `@example.com` addresses, web addresses inside notes, and telephone text that is not a phone number are refused and the rest of the form still saves.

## Homepage announcement

The announcement box is the tagline the homepage already shows in the bar, the hero, and the footer. Clear it and save to return to the theme file.

Hero kicker, hero text, button labels, button links, and the featured introduction are saved on the same screen. They appear on the homepage after the storefront module reads them. Until then, changing those boxes does not change the buttons already drawn by the theme.

## Merchandising

Products, categories, attributes, pages, and photographs stay in WordPress and WooCommerce. **WooCommerce → Store operations** stores the slugs and labels the homepage may show. It does not keep a second product list. Leave a section unticked, or leave its slug list empty, and that section stays off the homepage. The screen does not fill in a price, a delivery charge, or a product fact.

| Task | Where the record is created | What Store operations stores |
| --- | --- | --- |
| Matching garments and jewellery | Product editor → Linked Products, and Products → Categories | Nothing. Upsells and cross-sells stay on the product |
| Occasion collection | Products → Attributes → Occasion (`pa_occasion`) | Term slugs, after you tick **Show occasion collections** |
| Colour collection | Products → Attributes → Colour (`pa_colour`) | Term slugs, after you tick **Show colour collections** |
| Lookbook | Pages → Add New | Page slugs, after you tick **Show lookbooks** |
| Gift set | A product category or grouped products | The category slug and price bands, after you tick **Show gift collections** |
| Seasonal promotion | A product category, plus a coupon when the promotion has dates | Category slugs, a heading, and an introduction |

### Matching garments and jewellery

Open the product. In **Linked Products**, choose upsells for the product page and cross-sells for the cart. Create the Garments and Jewellery categories under **Products → Categories**, and put each product in the category it belongs to. Photographs are the product image, the gallery, and the category thumbnail. Alt text is edited in the Media Library.

### Occasion collections

Add each occasion as a term on the Occasion attribute. Use the spelling the business chose. Assign that term on the product. Then tick **Show occasion collections** and enter those term slugs, one per line. A slug that does not match a real term stays hidden. This screen does not invent occasion names.

### Colour collections

Add each colour as a term on the Colour attribute. The catalogue uses the same terms for the shop filter and for swatches. Tick **Show colour collections** and enter the slugs to feature. Leave the section off and no colour collection is featured from this screen. The shop filter remains available from the catalogue.

### Lookbooks

Create a WordPress page. In the page content, link to the published products that belong in that look, or insert the WooCommerce products block for a category. Publish the page. Tick **Show lookbooks** and enter the page slug. Enter a page slug, not a product ID. An empty list features no lookbook. Editing the page is how the products in the look change.

### Gift sets

Create a product category for the gift sets, or create grouped products and file them in that category. Enter the category slug and tick **Show gift collections**. Each price band needs a label and a minimum, a maximum, or both, in whole rupees. Leave both prices blank and the row is not saved. A blank price does not become zero. Delivery prices are not entered here. Change those under **WooCommerce → Checkout and WhatsApp**.

### Seasonal promotions

Create a product category for the campaign and assign the products. Tick **Show seasonal campaigns**, enter a heading and an introduction, and enter the category slug. The homepage announcement, hero, and buttons stay in **Homepage promotion**. When the promotion needs a start date, an end date, or a code, create it under **Products → Coupons**. This screen does not store coupon codes.

### Product facts and photographs

Use the WooCommerce product fields for the name, short description, description, SKU, price, and stock. Size, colour, fabric, and care stay on the product and on **Products → Attributes**. Photographs are the product image and gallery. Set alt text in the Media Library. This plugin does not store a second product record.

## Reports, coupons, and products

This screen does not draw charts or store coupon codes.

| Task | Screen |
| --- | --- |
| Sales | WooCommerce Analytics overview and revenue |
| Stock | WooCommerce Analytics stock |
| Coupon campaigns | Products → Coupons, after coupons are enabled |
| Import products | Products → Import |
| Export products | Products → Export |

The catalogue import file and column guide stay in the Fashion Store Catalogue plugin. Import demonstration rows only on a staging site. Prices, stock, and photographs are entered in WooCommerce.

If coupons are off, tick **Enable WooCommerce coupons** and save. Create each campaign on the coupon screen. Set the code, amount, dates, and usage limit there.

## Permalinks and the sitemap

Tick **Use post name permalinks** once. The only structure this tick applies is `/post-name/`. A value typed into another field is ignored. You can also open **Settings → Permalinks** and choose **Post name**.

The sitemap is WordPress at `/wp-sitemap.xml`. It is ready when **Settings → Reading** does not discourage search engines and the site is WordPress 5.5 or newer. WooCommerce includes products. This plugin does not write another sitemap.

## Search description

Leave **Meta description** blank and the shop does not add a description tag. Save one sentence and that sentence is printed once. It is printed only when no other SEO plugin is active. Product text is not copied into that tag. WordPress still supplies the document title. A web address in the sentence is rejected.

## Product metadata

Use the WooCommerce product fields: name, short description, description, SKU, price, stock, and the product image. Image alt text is edited in the Media Library.

WooCommerce prints the product structured data. This plugin does not print a second product record. On the front page it can print an organization and website record from the business name and address. Social titles use the product or page you are viewing. If another SEO plugin is active, this plugin stays out of the way.

Sharing image ID is the Media Library number of a fallback image. An ID that is not an image is refused.

## Search Console

Paste the verification token, not the whole meta tag. The token is letters, numbers, hyphens, and underscores, from 20 to 80 characters. The meta tag is printed only when that check passes and no other SEO plugin is active.

## Analytics and the Meta pixel

Both stay off until you do all of the following:

1. Tick **Approved**.
2. Tick the tag you want and save a valid measurement ID (`G-` or `GT-`) or a numeric pixel ID.
3. A visitor chooses **Allow marketing tags**.

Choosing **Reject marketing tags** keeps the shop usable and loads neither tag. There is no setting that loads them before that choice. Universal Analytics IDs and IDs that contain extra text are refused.

## Couriers and printing

Add a courier name and an `https` link that contains `{tracking}` once. Example shape: `https://track.example/parcel/{tracking}`. `http`, `javascript`, links with a password in them, and links without the placeholder are refused.

Open an order, choose the courier, and enter the tracking number. Letters, digits, and single hyphens are accepted, from 4 to 40 characters. A valid pair becomes a link on the order, in the customer order view, and in the WooCommerce email. An unknown courier or an unsafe link does not become a link. The tracking number can still be saved as text.

**Print order details** opens one order for the shop. It is limited to people who can edit that order. It is not a public page and it is not an export of every order.

## Journal

Tick **Create the Journal page if it does not exist** to add a page with the slug `journal` when that page is missing. An existing page is not overwritten. The homepage is not changed. The page becomes the posts page only when **Settings → Reading** already uses a static homepage and the posts page is empty. Comments stay under **Settings → Discussion**.

## Still needed from the business

- Legal name, email, phone, address, city, country, and hours
- WhatsApp number and delivery charges, on the checkout screen
- Whether search engines may index the site
- Search Console token, if the property will be verified
- Approval, measurement ID, and pixel ID, if those tags will be used
- Courier names and the courier's real `https` tracking link
- A static homepage choice before Journal can be the posts page
- Real product names, prices, stock, and photographs in WooCommerce
- Occasion terms, colour terms, gift categories, lookbook pages, and seasonal categories, if those collections will be shown
- Whole-rupee gift bands, if a gift collection should be split by price
