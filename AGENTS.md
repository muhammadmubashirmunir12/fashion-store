# Agent contract

Five development agents share this repository. Each chat still uses one role below and edits only that role's paths.

| Agent | Role | Owns |
| --- | --- | --- |
| A | architect | Child-theme bootstrap, `inc/config.php`, `PROJECT_MASTER.md`, `AGENTS.md`, `AGENT_TASKS.md` |
| B | storefront and content | `modules/storefront/`, `modules/content/` |
| C | catalog | `wp-content/plugins/fashion-store-catalogue/` and the frozen catalog stub |
| D | checkout and whatsapp | `wp-content/plugins/fs-checkout/` and the frozen checkout and WhatsApp stubs |
| E | release | `DEPLOYMENT_GUIDE.md`, `TEST_PLAN.md`, `RELEASE_CHECKLIST.md`, `tools/qa/` |

Each chat has one role: `architect`, `catalog`, `content`, `storefront`, `checkout`, or `whatsapp`. Stay inside that role's paths. Read shared files. Do not reformat them.

Do not implement another role's area. The architect integrates only after each owner reports their tree ready. Do not start a second copy of a feature that already has a directory below.

## Ownership

| Path | Owner | Rule |
| --- | --- | --- |
| `wp-content/themes/astra-child/functions.php`, `inc/`, `style.css`, `tools/check-theme.php`, `tools/package-theme.ps1`, `.cursor/rules/`, `docs/DEPLOYMENT.md`, `PROJECT_MASTER.md`, `AGENTS.md`, `AGENT_TASKS.md`, `README.md` | architect | Shared bootstrap and brand config |
| `wp-content/themes/astra-child/modules/content/` | content | About, Contact, Shipping, and Returns pages |
| `wp-content/themes/astra-child/modules/catalog/` | catalog | Frozen no-op. Do not seed products here |
| `wp-content/themes/astra-child/modules/storefront/` | storefront | Homepage and storefront presentation |
| `wp-content/themes/astra-child/modules/checkout/` | checkout | Frozen no-op |
| `wp-content/themes/astra-child/modules/whatsapp/` | whatsapp | Frozen no-op |
| `wp-content/plugins/fashion-store-catalogue/` | catalog | Categories, attributes, and shop filters |
| `wp-content/themes/fashion-store/` | nobody | Removed. Do not recreate this second child theme |
| `wp-content/plugins/fs-checkout/` | checkout | Cash on Delivery, Pakistan shipping, privacy note, and WhatsApp links |
| `DEPLOYMENT_GUIDE.md`, `TEST_PLAN.md`, `RELEASE_CHECKLIST.md`, `tools/qa/` | release | Host limits, packaging checks, and the no-go gate |

Paths are from the repository root.

The active child theme is `astra-child`. Its router loads `modules/storefront/templates/front-page.php` for the front page. Do not create a second child theme.

WooCommerce email and My Account templates stay in WooCommerce. Checkout presentation stays in `fs-checkout` through hooks. Do not copy core checkout templates into either child theme.

## Shared hooks and options

Register hooks inside `gj_{role}_register()` at `gj_module_hook_priority( '{role}' )`.

| Module | Priority |
| --- | --- |
| catalog | 20 |
| content | 30 |
| storefront | 40 |
| checkout | 50 |
| whatsapp | 60 |

Options and transients use `gj_{role}_`. Reserved seed options are `gj_catalog_seeded`, `gj_content_seeded`, and `gj_checkout_seeded`.

Read configuration with `gj_config( 'brand.name' )`. Public output goes through `gj_public_config()`, `gj_text()`, `gj_email()`, `gj_phone()`, and `gj_http_url()`. WhatsApp links use `gj_whatsapp_url()` and `gj_whatsapp_product_message()`. An empty number means there is no link.

Enqueue a module stylesheet like this:

```php
$path = gj_module_path( 'storefront' ) . '/assets/style.css';
if ( is_readable( $path ) ) {
	wp_enqueue_style(
		'gj-storefront',
		gj_module_uri( 'storefront' ) . '/assets/style.css',
		array( 'gj-child' ),
		gj_asset_version( $path )
	);
}
```

Prefix CSS with `.gj-store .gj-{role}`. Use `var(--gj-color-*)`. Do not copy hex values into module CSS.

## Standards

- PHP 7.4 or newer. Tabs. Named callbacks. Text domain `garments-jewellery`.
- Every theme PHP file starts with `defined( 'ABSPATH' ) || exit;`.
- Escape output and sanitize input. Nonces and capability checks protect writes. SQL goes through `$wpdb->prepare()`.
- Module files must not `require` a path that contains `../`.
- Do not edit WordPress core, WooCommerce core, or the Astra parent.
- Do not add a payment gateway class. Cash on Delivery is the WooCommerce gateway.
- Do not call a paid API. WhatsApp is a `wa.me` link.
- Do not commit credentials, uploads, orders, or `wp-config.php`.
- Do not deploy from an agent session.
- Run `php tools/check-theme.php` before handing work back.

A new config key, a new module slug, or a shared-file change goes back to the architect. Do not widen your folder to get around that.

## One source for each fact

| Fact | Source |
| --- | --- |
| Theme palette and public business text | `wp-content/themes/astra-child/inc/config.php` through `gj_config()` |
| Homepage copy | `modules/storefront/` and `gj_config()` |
| WhatsApp number and order-button text | Fashion Store Checkout option `fs_checkout_settings` (`whatsapp_number`, `whatsapp_intro`). Theme `whatsapp.number` stays empty |
| Categories and attributes | `fashion-store-catalogue` |

Do not add a third copy of the phone number, palette, or category tree. The active child theme is `astra-child`. Integration still has to copy the catalogue plugin into `wp-content/plugins/` when the catalog agent has stopped editing it.

## Conflict rule

If a task needs a file you do not own, stop and report the needed change. Do not edit the file "temporarily." Parallel chats are safe only while this map stays intact.
