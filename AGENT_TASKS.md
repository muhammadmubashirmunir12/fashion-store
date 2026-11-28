# Agent tasks

Status of the 60-minute launch. One agent chat takes one task. The architect task is done. T1–T5 can run at the same time. T6 starts when they are all ready.

| ID | Owner | Status | Where the code lives |
| --- | --- | --- | --- |
| T0 | architect | Done | `astra-child` bootstrap, config, loader, this contract |
| T1 | catalog | In progress outside the stub | `catalogue/fashion-store-catalogue/` |
| T2 | content | Ready | `astra-child/modules/content/` |
| T3 | storefront | In progress | `astra-child/modules/storefront/` |
| T4 | checkout | In progress outside the stub | `wp-content/plugins/fs-checkout/` |
| T5 | whatsapp | In progress inside checkout | `wp-content/plugins/fs-checkout/` |
| T6 | architect | Blocked | Integration after T1–T5 report done |

Shared rules are in `AGENTS.md`. Every task ends with `php tools/check-theme.php` and a hand-off that lists changed files, how to test, and blockers.

## T0 — Architect

Done in this skeleton.

- Child theme bootstrap, config, loader, template router, and contract test.
- No catalog terms, pages, home layout, checkout behaviour, or WhatsApp button.

## T1 — Catalog

Own `catalogue/fashion-store-catalogue/` only. Do not add seed code to `astra-child/modules/catalog/`.

WordPress loads plugins from `wp-content/plugins/`. This copy sits outside that directory, so the architect will place it during T6. Keep working in the current directory until then.

Stay on WooCommerce APIs. Do not claim precious-metal purity or hallmarks. Do not commit product photographs. Demonstration products must be obvious sample data.

## T2 — Content

Own `astra-child/modules/content/` only. Do not edit the privacy class inside `fs-checkout`.

Create these pages only when the slug is missing. Do not overwrite an existing page.

| Slug | Purpose |
| --- | --- |
| `about` | Short original shop introduction using `brand.name` and `brand.tagline` |
| `contact` | Email, phone, address, hours, and WhatsApp URL when that URL is not empty |
| `shipping` | `store.shipping_note` plus a short original delivery note |
| `returns` | Short original returns note |
| `privacy` | Short original privacy note: what a COD order collects, no copied legal text |

Create a Primary menu and a Footer menu only when that theme location is empty. Add the pages above and the WooCommerce Shop page if it exists. Never replace a menu the merchant already assigned.

Copy comes from `gj_config()` and `gj_public_config()`. Escape it on output. No form plugin and no custom form handler. Contact actions are `mailto:` and WhatsApp.

## T3 — Storefront

Own `astra-child/modules/storefront/` only. Do not recreate `wp-content/themes/fashion-store/`.

`templates/front-page.php` is already the homepage entry. Register hooks from `gj_storefront_register()`. Use `gj_config()` for the brand and `var(--gj-color-*)` for colours. The layout must hold at 360px width. Do not style checkout and do not register a payment method.

## T4 — Checkout

Own `wp-content/plugins/fs-checkout/` for checkout behaviour. Do not add a second implementation under `astra-child/modules/checkout/`.

Keep WooCommerce checkout. Do not add a class that extends `WC_Payment_Gateway`. Cash on Delivery stays the core gateway. Shipping may use a `WC_Shipping_Method`. Preserve unknown gateway settings.

## T5 — WhatsApp

Own the WhatsApp classes inside `wp-content/plugins/fs-checkout/`. Do not add a second button under `astra-child/modules/whatsapp/`.

Use `wa.me` only. Hide the control when the configured number is empty. Escape the URL, use `target="_blank"` and `rel="noopener noreferrer"`, and keep the control off the Place order button at 360px width. No WhatsApp Business API and no token in the repository.

## T6 — Architect integration

Blocked until T1–T5 report done.

1. Run `php tools/check-theme.php`.
2. Confirm each owner stayed in the directory named above. Leave working internals in place.
3. Copy `catalogue/fashion-store-catalogue` to `wp-content/plugins/fashion-store-catalogue` only when the catalog agent has stopped editing it. WordPress will not load it from `catalogue/`.
4. Activate `astra-child` only. Do not recreate a second child theme.
5. Keep the WhatsApp number in one merchant-facing setting. Today the order buttons read `fs-checkout`, while public page copy reads `inc/config.php`.
6. On a WordPress site with Astra and WooCommerce, walk home → category → product → cart → checkout at 360px and at desktop width.
7. Confirm Cash on Delivery shows and the WhatsApp control is absent until a number is saved. Confirm no class extends `WC_Payment_Gateway`.

## Hand-off format

```text
Role:
Files changed:
Check command result:
Manual test:
Blockers:
```

## Conflict protocol

Need a new config key, a new template mapping, or a bug in `inc/`? Stop and hand that change to the architect. Do not patch `functions.php` from a feature chat.

Two agents must not edit the same path. The module entry file was created as an empty register function so the owner can fill it in without colliding with another module.
