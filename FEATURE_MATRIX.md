# Feature matrix

Classes: EXISTING, CONFIGURATION REQUIRED, IMPLEMENTATION REQUIRED, BLOCKED, NOT APPLICABLE.

A switch of `no` or an empty value means the control is hidden. Existing behaviour is not switched off.

| Feature | Class | Owner | Implementation | Default |
| --- | --- | --- | --- | --- |
| Categories and attributes | EXISTING | A | Catalogue installer | On |
| Shop search and size, colour, material, price filters | EXISTING | A | Catalogue storefront widgets | On when `fs_catalogue_show_filters` is yes |
| Product gallery zoom | EXISTING | A | WooCommerce gallery support | On |
| Simple and variable products, stock, out-of-stock block | EXISTING | A | WooCommerce | On |
| Demonstration CSV | EXISTING | A | Import file only. It does not publish products | Not imported on a public shop |
| Colour and size swatches | IMPLEMENTATION REQUIRED | A | Buttons beside the native selects. Selects remain | `features.swatches` = no |
| Size guide | IMPLEMENTATION REQUIRED | A | Tab or link, hidden when `features.size_guide` is empty | Empty |
| Wishlist | IMPLEMENTATION REQUIRED | A | Local storage for guests, user meta for accounts. No service | `features.wishlist` = no |
| Recently viewed | IMPLEMENTATION REQUIRED | A | Browser storage, four products, no personal data | `features.recently_viewed` = no |
| Quick preview | IMPLEMENTATION REQUIRED | A | Local dialog using the product summary. No remote script | `features.quick_preview` = no |
| Related products | EXISTING | WooCommerce | Native related products | On |
| Guest checkout | EXISTING | B | Checkout plugin | On |
| Cash on Delivery | EXISTING | B | WooCommerce gateway, described by config | On |
| Pakistan address and phone checks, honeypot, rate limit | EXISTING | B | Checkout plugin | On |
| City and province delivery rates | EXISTING | B | `fs_pk_delivery`. Blank cost adds no rate | Prices CONFIGURATION REQUIRED |
| Order confirmation page | EXISTING | B | Checkout plugin | On |
| WhatsApp on product, cart, and thank-you | EXISTING | B | `wa.me` link | Hidden until `whatsapp_number` is set |
| Customer accounts and order history | EXISTING | B | WooCommerce My Account | Guest checkout stays on |
| Order again | EXISTING | B | WooCommerce account action | Available to logged-in customers |
| Coupons | CONFIGURATION REQUIRED | B | WooCommerce coupons. B does not invent codes | No coupons until the owner creates one |
| Product reviews | CONFIGURATION REQUIRED | B | WooCommerce setting | Leave the current WooCommerce setting |
| Public tracking by order number alone | BLOCKED | B | Privacy risk on a shared computer | Do not build |
| Card or wallet payment | NOT APPLICABLE | B | Prohibited | Off |
| Order email | BLOCKED | B | Host PHP `mail()` does not deliver | Orders save. SMTP is an owner setup |
| Header, hero, categories, new arrivals, featured, benefits | EXISTING | E | Storefront module | On. Featured is empty when no product is featured |
| Narrow and wide layout | EXISTING | E | Storefront CSS | On. E may tighten it without a new theme |
| About, Contact, Shipping, Returns, Privacy | IMPLEMENTATION REQUIRED | E | Render `gj_config()` only | Hidden while those fields are empty |
| FAQ | IMPLEMENTATION REQUIRED | E | List from `features.faqs` | Hidden while the list is empty |
| Contact form plugin | NOT APPLICABLE | E | mailto and WhatsApp only | Off |
| Catalogue and checkout settings screens | EXISTING | A and B | Each plugin's own screen | On |
| Meta description | IMPLEMENTATION REQUIRED | D | One tag when `features.seo_description` is set | Hidden |
| Analytics | BLOCKED | D | Waiting for an owner measurement id | No script in the repository |
| Courier tracking number | IMPLEMENTATION REQUIRED | D | Admin field on the order in `fs-store-ops` | Empty until the owner types it |
| Sales reports | EXISTING | D | WooCommerce order list and export | On. Do not add a reporting plugin |
| Email campaigns | NOT APPLICABLE | D | No marketing service | Off |
| Theme contract tests and checkout pure tests | EXISTING | C | `tools/check-theme.php`, `fs-checkout/tests` | Run before hand-off |
| Packaging and file-size gate | EXISTING | C | `tools/package-release.ps1` | Required before a host test |
| Accessibility and performance checks | IMPLEMENTATION REQUIRED | C | Checks and budget. Fixes stay with the screen owner | Gate, not a new plugin |
| Recovery point | EXISTING | C | Tag `pre-phase5` | Use it to leave Phase 5 |

## Hosting notes that change the design

InfinityFree deletes an oversized PHP or JS file and counts every asset toward 50,000 daily hits. New JavaScript stays in the owning plugin, unminified only if the file remains far under 1 MB, and is not loaded when the feature switch is off. Do not add Yoast, a page cache, a wishlist SaaS, or a courier client. WooCommerce's own account, coupon, and order screens are the product.
