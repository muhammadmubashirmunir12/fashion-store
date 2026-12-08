# Final product requirements

Phase 5 turns the verified MVP into the commercial store the owner can operate. It does not replace the MVP. The baseline is `42a9453fe3c86dd40367fef71d8b46b4986f7806`.

Verified before this plan:

- SQLite demonstration store: `http://127.0.0.1:8080`, Cash on Delivery order 58, ₨ 1,100.00.
- MariaDB 11.4 and PHP 8.4 store: `http://127.0.0.1:8081`, Cash on Delivery order 29, ₨ 1,300.00.
- Both servers were restarted for this phase on those same databases. They are local only.

## Product

A Pakistan garments and jewellery shop on WordPress, WooCommerce, and the Astra child theme `astra-child`. Currency is PKR. Payment is Cash on Delivery. WhatsApp is a `wa.me` link, shown only when the checkout setting has a number. Guest checkout stays available.

## Mandatory differentiators

These five are required. They stay on native WooCommerce products, attributes, upsells, cross-sells, prices, and editable WordPress pages. Ownership is in `AGENTS.md`. The integrator does not implement a second copy.

1. Complete the Look: product-page upsells and cart cross-sells.
2. Shop by Occasion: one shared global Occasion attribute, `pa_occasion`, with collection pages.
3. Shop by Colour: the existing shared Colour attribute, `pa_colour`, and its filters.
4. Shoppable Lookbooks: editable native pages linked to exact products.
5. Gifting and Curated Sets: editable gift collections, price bands, and native products.

No agent produces the final production archive before independent acceptance approval. C owns packaging verification.

## Commercial scope

The shop must let a guest find a product, choose an in-stock size and colour, add it to the cart, change quantity, remove it, and place a Cash on Delivery order. A returning customer can use the WooCommerce account Woo already creates. The owner can see the order, record a courier tracking number, and read WooCommerce's order list.

New discovery tools are size guides, colour and size swatches, a wishlist, recently viewed products, and a quick preview. They stay hidden until their `features` switch is turned on. Business pages and FAQs render only facts present in `gj_config()`.

## Out of scope

- Card payments, wallets, and any custom payment gateway.
- Paid plugins, paid themes, and remote product, courier, or marketing APIs.
- A second child theme, a second checkout, or a second catalogue.
- Public deployment during development.
- Invented legal name, email, phone, address, hours, tagline, delivery prices, or WhatsApp number.

## Host limits

InfinityFree free hosting, from its own documentation reviewed on 7 December 2026:

| Limit | Consequence |
| --- | --- |
| PHP 8.4 only, no version picker | Custom code must run on PHP 8.4 |
| No SSH, Git, or system cron | Install from the panel. WP-Cron runs when a visitor arrives |
| PHP `mail()` does not deliver | Orders still save. Mail waits for the owner's SMTP account on port 587 |
| About 5 GB disk and 50,000 hits a day | Every image and script counts. Do not add a heavy plugin |
| HTML, PHP, and JS files over 1 MB are deleted. Other files over 10 MB are deleted | Keep archives small. The current three zips are under 30 KB each |
| Outbound ports other than 80, 443, and 587 are blocked | No courier API and no SMTP on port 465 |

Lightweight substitutes:

| Costly approach | Use instead |
| --- | --- |
| Paid swatch, wishlist, or quick-view plugin | Small catalogue-plugin controls, off by default |
| Elasticsearch or a search SaaS | WooCommerce search and the existing attribute filters |
| Redis or a cache plugin | No extra cache plugin. Keep the homepage query small |
| Courier API | An order meta field the owner types in wp-admin |
| Marketing automation | WooCommerce coupons, created by the owner when they want a code |
| Analytics suite | No script until the owner supplies an id |
| SEO plugin | WordPress titles, plus one meta description when the owner supplies the text |
| Page builder | The existing storefront templates |

## Owner inputs still required

The store cannot present these as ready until the owner supplies them:

- Legal name, email, phone, address, city, hours, and tagline.
- The WhatsApp number, saved in Fashion Store Checkout, not in the theme.
- Real delivery prices. The local numbers on ports 8080 and 8081 are test data and must not be deployed.
- Whether product reviews and coupons should be offered.
- A mailbox for Brevo or Gmail SMTP if order email is required.
- An analytics id, only if the owner wants a measurement script.

## Acceptance of the whole product

The integrator accepts Phase 5 when:

1. Guest COD checkout still completes on the MariaDB store.
2. The SQLite demonstration store still opens and order 58 is unchanged.
3. Every new control is absent while its switch is off.
4. `php tools/check-theme.php` passes and the three deployment zips stay under the host caps.
5. No credentials, orders, or runtime databases are in Git.
