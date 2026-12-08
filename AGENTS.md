# Agent contract

Phase 5 replaces the launch letter map. The approved store baseline remains `42a9453fe3c86dd40367fef71d8b46b4986f7806`, tag `pre-phase5`. Do not rebuild that store.

The integrator owns shared files. Implementation chats use one role below and one worktree. Edit only that role's paths.

| Agent | Role | Branch | Worktree |
| --- | --- | --- | --- |
| Integrator | Shared bootstrap and merge | `phase5/plan` | `C:/Fashion Store` |
| A | catalogue | `phase5/agent-a` | `C:/FashionStore-worktrees/agent-a` |
| B | checkout | `phase5/agent-b` | `C:/FashionStore-worktrees/agent-b` |
| C | release | `phase5/agent-c` | `C:/FashionStore-worktrees/agent-c` |
| D | operations | `phase5/agent-d` | `C:/FashionStore-worktrees/agent-d` |
| E | storefront | `phase5/agent-e` | `C:/FashionStore-worktrees/agent-e` |

Read shared files. Do not reformat them. Do not implement another role's area. Do not push or deploy.

## Ownership

| Path | Owner | Rule |
| --- | --- | --- |
| `wp-content/themes/astra-child/functions.php`, `inc/`, `style.css`, `tools/check-theme.php`, `tools/package-theme.ps1`, `tools/package-release.ps1`, `.cursor/rules/`, `docs/DEPLOYMENT.md`, `PROJECT_MASTER.md`, `AGENTS.md`, `AGENT_TASKS.md`, `FINAL_PRODUCT_REQUIREMENTS.md`, `FEATURE_MATRIX.md`, `FINAL_AGENT_TASKS.md`, `FINAL_HANDOFF.md`, `README.md` | integrator | Shared bootstrap, brand config, and this contract |
| `wp-content/plugins/fashion-store-catalogue/` | A catalogue | Attributes, filters, size guide, swatches, wishlist, recently viewed, quick preview |
| `wp-content/themes/astra-child/modules/catalog/` | A catalogue | Frozen no-op. Do not seed products here |
| `wp-content/plugins/fs-checkout/` | B checkout | Guest checkout, Cash on Delivery, Pakistan shipping, privacy note, WhatsApp links, coupons switch |
| `wp-content/themes/astra-child/modules/checkout/` | B checkout | Frozen no-op |
| `wp-content/themes/astra-child/modules/whatsapp/` | B checkout | Frozen no-op |
| `DEPLOYMENT_GUIDE.md`, `TEST_PLAN.md`, `RELEASE_CHECKLIST.md`, `tools/qa/` | C release | Independent QA and test files. C is the only agent who may edit `tools/package-release.ps1` |
| `wp-content/plugins/fs-operations/` | D operations | Fashion Store Operations, including `docs/owner-administration.md`. Option `gj_operations_settings`. Homepage copy through `gj_operations_homepage`. Courier meta `_gj_operations_courier` and `_gj_operations_tracking` |
| `wp-content/themes/astra-child/modules/storefront/` | E storefront | Header, homepage sections, responsive presentation. E does not edit `functions.php`, `inc/`, or `style.css` |
| `wp-content/themes/astra-child/modules/content/` | E storefront | About, Contact, Shipping, Returns, Privacy, and FAQ |
| `wp-content/themes/fashion-store/` | nobody | Removed. Do not recreate this second child theme |

Paths are from the repository root. The active child theme is `astra-child`. Its router loads `modules/storefront/templates/front-page.php` for the front page.

WooCommerce email and My Account templates stay in WooCommerce. Checkout presentation stays in `fs-checkout` through hooks. Do not copy core checkout templates into the child theme.

## One owner for each shared interface

| Interface | Owner | Contract |
| --- | --- | --- |
| `gj_config()` and `features.*` | integrator | Others may read. A new key is an integrator change |
| Palette and public business text | integrator | Empty business fields stay empty |
| Homepage markup | E | Reads config and WooCommerce products. Does not query orders |
| Categories, attributes, shop filters | A | Catalogue plugin is the only writer |
| Delivery zones and WhatsApp number | B | Option `fs_checkout_settings`. Theme `whatsapp.number` stays empty |
| Cash on Delivery | B | WooCommerce core gateway. No payment gateway class |
| Order tracking number | D | Admin meta on the order. Checkout does not collect it |
| Document title | WordPress | D may add a meta description only when `features.seo_description` is non-empty |
| Analytics script | D | Output only when `features.analytics_id` is non-empty. No script in the repository |
| Packaging | C | C verifies `tools/package-release.ps1` and the archive lock. No agent runs the final production package before independent acceptance approval |
| Merge to `phase5/plan` | integrator | One branch at a time, after that owner's acceptance note |
| Complete the Look | A and E | Mandatory. Native WooCommerce upsells on the product page and native cross-sells in the cart. No second link table |
| Shop by Occasion | A and E | Mandatory. One shared global Occasion attribute, `pa_occasion`. E links collection pages to its terms. Do not invent occasion names |
| Shop by Colour | A | Mandatory. The existing global Colour attribute, `pa_colour`, and the catalogue filters. No second colour attribute |
| Shoppable Lookbooks | E | Mandatory. Editable WordPress pages in the content module. Each page links to exact published WooCommerce products |
| Gifting and Curated Sets | A and E | Mandatory. Owner-edited gift collections, WooCommerce price bands, and native products. No invented price and no second catalogue |

## Feature switches

`inc/config.php` group `features` defaults every new control to off or empty. Hide the control in that case. Do not invent a phone number, address, price, or analytics id to make a screen look finished.

Plugin options keep their existing prefixes: `fs_catalogue_` and `fs_checkout_`. Operations uses `gj_operations_settings`. Theme modules keep `gj_{role}_` only where a module already has that prefix. Do not create a second option for the same fact.

## Concurrency

- Work in the worktree named above. Do not commit from another agent's directory.
- Do not run two packaging scripts. The release script already takes an exclusive lock on `dist/.pack.lock`. C owns packaging verification. No agent, including C, executes the final production package before independent acceptance approval.
- Do not edit `wp-content/themes/astra-child/functions.php`, `inc/`, or `style.css` from an agent worktree. Those files stay with the integrator.
- Do not open or copy `fashion-store-runtime` databases into a worktree.
- Do not write the shared stores. SQLite on port 8080, MariaDB `fashion_store_mysql` on port 8081, and MariaDB `fashion_store_rc` on port 8082 stay as they are.
- Each agent writes only its own empty database: `fashion_store_agent_a`, `fashion_store_agent_b`, `fashion_store_agent_c`, `fashion_store_agent_d`, or `fashion_store_agent_e`. Create that database locally when a test needs one. Do not point two agents at the same database.
- Shared files are read-only for A–E. Stop and ask the integrator when a task needs one.

## Integration order

1. Integrator publishes this contract on `phase5/plan`.
2. A and E may proceed together. A styles its widgets in the catalogue plugin. E does not style those widgets.
3. B may proceed beside them. B does not change order meta that D owns.
4. D may edit `wp-content/plugins/fs-operations/` only. D does not edit checkout.
5. C adds tests in parallel but signs the release only after the touched branch has passed the gate below.
6. The integrator merges A, then E, then B, then D, then C's test updates. Re-run the COD smoke after B or A merges.

## Release gate

A feature is not functional until the owner has executed its acceptance check in `FINAL_AGENT_TASKS.md` and C has recorded the result in `TEST_PLAN.md`. Until then the switch stays off. Existing COD, cart, catalogue, and WhatsApp behaviour stays as it is. An unverified change that breaks those paths is not merged.

## Standards

- PHP 7.4 or newer, and the same code must run on PHP 8.4. Tabs. Named callbacks. Text domain `garments-jewellery`.
- Every theme and plugin PHP file starts with `defined( 'ABSPATH' ) || exit;`.
- Escape output and sanitize input. Nonces and capability checks protect writes. SQL goes through `$wpdb->prepare()`.
- Module files must not `require` a path that contains `../`.
- Prefer a WooCommerce hook or setting over new code. Do not edit WordPress core, WooCommerce core, or the Astra parent.
- Do not add a payment gateway class. Do not call a paid or remote API. WhatsApp is a `wa.me` link.
- Do not commit credentials, uploads, orders, or `wp-config.php`.
- Do not deploy from an agent session.
- Run `php tools/check-theme.php` before handing work back.
- Prefix CSS with `.gj-store .gj-{role}` or the plugin's existing prefix. Use `var(--gj-color-*)`. Do not copy hex values into module CSS.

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

Register theme-module hooks inside `gj_{role}_register()` at `gj_module_hook_priority( '{role}' )`.

| Module | Priority |
| --- | --- |
| catalog | 20 |
| content | 30 |
| storefront | 40 |
| checkout | 50 |
| whatsapp | 60 |

## One source for each fact

| Fact | Source |
| --- | --- |
| Theme palette, public business text, and feature switches | `inc/config.php` through `gj_config()` |
| Homepage copy | `modules/storefront/`. Non-empty lines from `gj_operations_homepage` replace the matching heading |
| WhatsApp number and order-button text | `fs_checkout_settings` (`whatsapp_number`, `whatsapp_intro`) |
| Delivery prices | `fs_checkout_settings` zones. A blank cost is not a free rate |
| Categories and attributes | `fashion-store-catalogue` |
| Courier name and tracking number | `fs-operations` order meta `_gj_operations_courier` and `_gj_operations_tracking` |
| Guest order lookup | `fs-checkout` shortcode `[fs_order_tracking]` |
| Guest wishlist | Catalogue browser list `[fs_catalogue_wishlist]` |
| Signed-in saved products | Storefront account endpoint `saved` |

## Conflict rule

If a task needs a file you do not own, stop and report the needed change. Do not edit the file temporarily. Parallel chats are safe only while each chat stays in its own worktree and this map stays intact.
