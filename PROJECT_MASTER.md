# Project master

Garments and jewellery shop, built as an Astra child theme on WooCommerce. The launch target is a mobile-responsive store with Cash on Delivery and WhatsApp ordering, using free software and free hosting only.

This repository is the child theme, the agent contracts, and the deployment notes. WordPress core, WooCommerce, and Astra are installed on the server from wordpress.org and are not copied here.

## Constraints

- No paid plugins, themes, services, or APIs.
- No edits to WordPress core, WooCommerce core, or the Astra parent theme.
- WooCommerce remains the catalog, cart, checkout, tax, and shipping engine.
- Cash on Delivery remains the built-in WooCommerce gateway.
- WhatsApp ordering is a `wa.me` link, not the WhatsApp Business API.
- No credentials, customer records, or order exports in Git.
- No automatic deployment.
- PHP 7.4 compatible. No Composer and no front-end build step.
- The theme is GPL-2.0-or-later because it is a WordPress derivative work.

## Stack

| Piece | Role |
| --- | --- |
| WordPress 6.2+ | CMS and pages |
| WooCommerce 8+ | Products, cart, checkout, Cash on Delivery |
| Astra | Parent theme, installed and left unchanged |
| `astra-child` | This project |
| PHP 7.4 syntax, PHP 8.4 on InfinityFree | Host runtime. The free plan does not offer a version picker |
| GitHub Free | Private or public history of this repository |
| Manual zip or FTP | The only deploy path |

## Repository

```text
PROJECT_MASTER.md          architecture and decisions
AGENTS.md                  ownership contract
AGENT_TASKS.md             task board
docs/DEPLOYMENT.md         InfinityFree install
tools/check-theme.php      contract test, no WordPress required
tools/package-theme.ps1    builds dist/astra-child.zip
wp-content/themes/astra-child/
  style.css                theme header and focus outline
  functions.php            bootstrap only
  inc/config.php           brand, colours, WhatsApp, business
  inc/helpers.php          readers for that config
  inc/setup.php            theme supports
  inc/assets.php           stylesheet and CSS variables
  inc/template-router.php  home page and WooCommerce template ownership
  inc/module-loader.php    allow-list and loader
  modules/{catalog,content,storefront,checkout,whatsapp}/module.php
```

`functions.php` defines constants, loads `inc/`, and starts the five modules. Feature code does not go there. A directory under `modules/` loads only when `gj_module_registry()` lists it, so agents do not edit the bootstrap to turn on their module.

## Request flow

1. WordPress loads the child theme bootstrap.
2. `gj_config()` reads `inc/config.php` once per request.
3. `inc/assets.php` prints the palette as `--gj-color-*` on the `gj-child` stylesheet.
4. The loader requires each `modules/{slug}/module.php`.
5. The module's `gj_{slug}_register()` attaches hooks at its reserved priority.
6. On the front page, `inc/template-router.php` uses `modules/storefront/templates/front-page.php` when that file exists and the front page is not the shop page.
7. WooCommerce template overrides resolve only from the owning module. Missing files fall through to WooCommerce.

Hook order is catalog (20), content (30), storefront (40), checkout (50), then WhatsApp (60). Data is registered before presentation.

## Configuration

Humans edit `inc/config.php`. Modules read it. Agents do not add keys there during feature work.

| Path | Purpose |
| --- | --- |
| `brand.name`, `brand.tagline` | Store title and line |
| `colors.*` | `#rgb` or `#rrggbb` palette |
| `whatsapp.number` | Kept empty. The live number is Fashion Store Checkout `whatsapp_number` |
| `whatsapp.default_message`, `whatsapp.product_message` | Prefill copy |
| `business.*` | Legal name, email, phone, address, city, country, hours. Empty until the business supplies them |
| `store.currency` | `PKR` |
| `store.payment_gateway` | `cod` |
| `store.cod_description`, `store.shipping_note` | Checkout copy. The shipping note stays empty until delivery terms are known |

`store.currency` and `store.payment_gateway` are the project record. The catalogue installer and `fs-checkout` apply PKR and Cash on Delivery inside WooCommerce. Tax rates and delivery prices stay in WooCommerce and stay unset until the business provides them. `gj_public_config()` is the whitelist safe to print or pass to JavaScript. Do not call `gj_config()` from a `gj_config` filter. An administrator notice lists business fields that are still empty.

The palette in CSS is:

`--gj-color-primary`, `--gj-color-accent`, `--gj-color-accent-contrast`, `--gj-color-background`, `--gj-color-surface`, `--gj-color-text`, `--gj-color-muted`, `--gj-color-line`.

## Coding standards

- Prefix functions `gj_`, options `gj_{module}_`, style handles `gj-{module}`, and selectors `.gj-store .gj-{module}`.
- Escape late, sanitize early, and keep writes behind a nonce and a capability check.
- Prefer a WooCommerce hook over a template copy.
- Module CSS and JavaScript live in that module's `assets/` directory and are enqueued from the module.
- Layouts work at 360px width.
- Run `php tools/check-theme.php` after a change. It lints PHP, checks the config contract, and rejects theme files that escape their module or register a payment gateway.

File ownership and the conflict rule are in `AGENTS.md`. Task acceptance is in `AGENT_TASKS.md`.

## Security

- `ABSPATH` guards theme PHP. `index.php` files that only silence directory listings are the exception.
- Module slugs are limited to lowercase letters and digits. Template names that contain `..` are ignored.
- Colours that are not hex are dropped before they reach CSS.
- WhatsApp and product URLs accept only `http` and `https`.
- `inc/config.php` holds public business facts. It must not hold database passwords, API secrets, or payment keys.
- Responses from the theme send `X-Content-Type-Options: nosniff` and `Referrer-Policy: strict-origin-when-cross-origin`.
- On the host, keep `DISALLOW_FILE_EDIT` in `wp-config.php` and use unique salts. Those lines stay on the server.

## Decisions

| Decision | Reason |
| --- | --- |
| Theme-only Git repository | Core and plugin updates come from wordpress.org, not from merge conflicts |
| Directory name `astra-child` and `Template: astra` | Matches Astra's child-theme loader on shared hosting |
| Allow-listed loader | Modules boot without another edit to `functions.php` |
| Reserved hook priorities | Two agents can attach to the same WooCommerce hook without editing each other |
| Template router | Overrides stay in the owning module instead of a shared `woocommerce/` folder |
| Empty WhatsApp number | The skeleton does not publish a link to a real phone |
| Empty business fields | Email, phone, address, hours, and WhatsApp number are blank until the business provides them |
| Manual deploy | Matches the free-hosting limit and the no-auto-deploy rule |

These choices are reversible: the loader, router, and config are plain PHP in files the architect owns.

## Launch criteria

The shop is launch-ready when all of the following are true:

- Child theme is active, Astra remains installed, and `php tools/check-theme.php` passes.
- Shop, category, product, cart, and checkout work on a phone-width viewport and on a desktop viewport.
- Cash on Delivery is available. No card gateway is required.
- WhatsApp buttons appear only after the Fashion Store Checkout number is saved. A product button includes the product name and price. Theme `whatsapp.number` stays empty.
- About, Contact, Shipping, Returns, and Privacy exist and use the business config.
- Permalinks are "Post name". HTTPS is on. The uploaded tree contains no `.git` directory and no `wp-config.php`.

## Work already on disk

These trees were started in parallel and are now reserved. The catalogue, checkout, and WhatsApp stubs inside `astra-child` stay empty on purpose.

| Tree | Owner | Launch note |
| --- | --- | --- |
| `wp-content/themes/astra-child/modules/storefront/` | storefront | Homepage. A second child theme named `fashion-store` must not be recreated |
| `wp-content/plugins/fashion-store-catalogue/` | catalog | WordPress loads this plugin from `wp-content/plugins` |
| `wp-content/plugins/fs-checkout/` | checkout | COD, Pakistan shipping, privacy note, and WhatsApp links |
| `DEPLOYMENT_GUIDE.md`, `TEST_PLAN.md`, `RELEASE_CHECKLIST.md` | release | Host limits and the current no-go recommendation |

`inc/config.php` is the theme's brand and public-text source. Homepage markup lives in the storefront module. Order-button settings live in `fs-checkout`. Integration has to keep those from drifting; feature agents must not add another copy.

## Current boundary

The skeleton, loader, and ownership lock are in place. Content pages are still open in `modules/content/`. Catalog, storefront, checkout, and WhatsApp stay with the owners above. This pass does not move their files and does not deploy. Host steps are in `docs/DEPLOYMENT.md` and `DEPLOYMENT_GUIDE.md`.
