# Feature matrix

Classes after the integrated release-candidate run: PASS, IMPLEMENTED BUT UNVERIFIED, INCOMPLETE, BLOCKED, NOT APPLICABLE.

`features.swatches`, `features.wishlist`, `features.recently_viewed`, and `features.quick_preview` are `yes`. Catalogue output checks those switches. A value of `no` hides that control.

| Feature | Class | Evidence |
| --- | --- | --- |
| Premium storefront | PASS | Homepage at `http://127.0.0.1:8082/` returned the hero, collections, arrivals, and the operations kicker `Release candidate`. Mobile menu opened at 390px. |
| Product filters and sorting | PASS | Shop HTML includes `fs-catalogue-filters` and `orderby`. Gold filter URL returned HTTP 200. |
| Swatches | PASS | Ring page includes `fs-catalogue-swatch` and the variation form. Hidden when `features.swatches` is `no`. |
| Wishlist | PASS | Guest product page shows one Save button. Signed-in shoppers use the account saved list. Hidden when `features.wishlist` is `no`. |
| Recently viewed | PASS | A second product view in the same browser session printed the recently viewed markup. The catalogue option and `features.recently_viewed` can turn it off. |
| Quick preview | IMPLEMENTED BUT UNVERIFIED | Homepage cards include the preview button, and `features.quick_preview` can hide it. The dialog was not opened in the browser. |
| Size guides | PASS | Product page links to the published size-guide page. |
| Product care | PASS | Product page links to the published product-care page. |
| Customer reviews | IMPLEMENTED BUT UNVERIFIED | WooCommerce reviews are enabled from the catalogue admin action. No review was submitted in this run. |
| Customer accounts | PASS | Customer `rcshopper` signed in. My Account returned HTTP 200. |
| Guest checkout | PASS | Order 337, guest, cash on delivery, PKR 1,300 (earrings 1,000 plus Lahore 300), status processing. Thank-you page HTTP 200. |
| Registered checkout | PASS | Order 470, user 2, cash on delivery, PKR 1,300, status processing. |
| Coupons | PASS | Store test rejected an unknown code and applied a real test coupon, then removed that coupon. No public coupon is configured. |
| Free shipping | PASS | Store test applied the threshold and restored the zone charge underneath it. The saved threshold on the release candidate is empty, so the feature is off until the owner sets one. |
| Cash on delivery | PASS | Offered and used for orders 337 and 470. |
| Optional bank transfer | PASS | Stays off until a verified account is saved. The store test enabled a fixture account, confirmed the gateway, then cleared it. The release candidate is back to off. |
| WhatsApp | PASS | The number is empty, and the homepage contains no `wa.me` link. One number remains in `fs_checkout_settings`. |
| Order tracking | PASS | `/order-tracking/` returned HTTP 200. Store test accepted the matching email and key and rejected the wrong email and key. |
| Courier tracking | IMPLEMENTED BUT UNVERIFIED | Order screen fields and customer display are in `fs-operations`. No courier was saved on order 337 or 470. |
| Business administration | PASS | WooCommerce, catalogue, checkout, and operations plugins activated. Promotional kicker was saved in `gj_operations_settings` and printed on the homepage. |
| SEO | IMPLEMENTED BUT UNVERIFIED | Front page printed Organization and WebSite JSON-LD and social tags. No owner meta description was saved. |
| Marketing consent | PASS | Operations tests keep tags unloaded until the owner approves an id and the visitor consents. No id is configured, so no marketing script is printed. |
| Business and policy pages | BLOCKED | About, FAQ, privacy, size guide, care, and payment pages are published. Contact, shipping, returns, and terms stay drafts until the owner supplies the missing facts. |
| Card or wallet payment | NOT APPLICABLE | Prohibited. Cash on delivery is the gateway. |
| Order email | BLOCKED | The isolated site stubs `wp_mail`. InfinityFree PHP `mail()` does not deliver. SMTP is an owner setup. |
| Public tracking by order number alone | NOT APPLICABLE | Lookup requires the order number, billing email, and order key. |
| Email campaigns | NOT APPLICABLE | No marketing service. |
| Contact form plugin | NOT APPLICABLE | No form plugin. |
| Complete the Look | INCOMPLETE | Required. Native product-page upsells and cart cross-sells are not yet accepted. No second link table. |
| Shop by Occasion | INCOMPLETE | Required. Shared global attribute `pa_occasion` and collection pages are not yet present. |
| Shop by Colour | INCOMPLETE | Required. Existing `pa_colour` filters remain; this differentiator is not yet accepted as a shopper collection. |
| Shoppable Lookbooks | INCOMPLETE | Required. Editable native pages linked to exact products are not yet present. |
| Gifting and Curated Sets | INCOMPLETE | Required. Editable gift collections, price bands, and native products are not yet accepted. |

## Hosting notes that change the design

InfinityFree deletes an oversized PHP or JS file and counts every asset toward 50,000 daily hits. New JavaScript stays in the owning plugin, unminified only if the file remains far under 1 MB, and is not loaded when the feature switch is off. Do not add Yoast, a page cache, a wishlist SaaS, or a courier client. WooCommerce's own account, coupon, and order screens are the product.
