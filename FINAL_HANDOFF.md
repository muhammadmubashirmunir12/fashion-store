# Final handoff

Approved development checkpoint: `4583322b7e510f23a4ca737a071dcc6e311f6a08`.

This file is the preparation note for parallel work. It does not add a store feature. Read it with `AGENTS.md`, `FINAL_PRODUCT_REQUIREMENTS.md`, `FEATURE_MATRIX.md`, and `FINAL_AGENT_TASKS.md`.

## Starting point

| Agent | Branch | Worktree | Editable paths |
| --- | --- | --- | --- |
| A catalogue | `phase5/agent-a` | `C:/FashionStore-worktrees/agent-a` | `wp-content/plugins/fashion-store-catalogue/` |
| B checkout | `phase5/agent-b` | `C:/FashionStore-worktrees/agent-b` | `wp-content/plugins/fs-checkout/` |
| C release | `phase5/agent-c` | `C:/FashionStore-worktrees/agent-c` | `tools/qa/`, `TEST_PLAN.md`, `RELEASE_CHECKLIST.md`, `DEPLOYMENT_GUIDE.md`, and verification of `tools/package-release.ps1` |
| D operations | `phase5/agent-d` | `C:/FashionStore-worktrees/agent-d` | `wp-content/plugins/fs-operations/` |
| E storefront | `phase5/agent-e` | `C:/FashionStore-worktrees/agent-e` | `wp-content/themes/astra-child/modules/storefront/` and `modules/content/` |

The integrator worktree is `C:/Fashion Store` on `phase5/plan`. Agents do not edit `functions.php`, `inc/`, `style.css`, or another agent's path.

`FINAL_AGENT_TASKS.md` still says the four catalogue switches start at `no`. At this checkpoint `features.swatches`, `features.wishlist`, `features.recently_viewed`, and `features.quick_preview` are `yes`. Leave them unless the integrator changes `inc/config.php`.

## Mandatory merchandising

All five differentiators are required. They use WooCommerce and WordPress data. The integrator does not build a second copy.

| Differentiator | Contract |
| --- | --- |
| Complete the Look | A keeps native product-page upsells and cart cross-sells. E may render those WooCommerce surfaces. No new relationship store |
| Shop by Occasion | A owns one shared global attribute, `pa_occasion`. E owns collection pages for terms the owner creates. Empty terms stay hidden |
| Shop by Colour | A keeps the existing `pa_colour` attribute and shop filters. E does not add another colour list |
| Shoppable Lookbooks | E owns editable native pages in the content module. A page links to exact published product IDs. No remote gallery |
| Gifting and Curated Sets | A owns native products and their prices. E presents owner-edited gift collections and WooCommerce price bands. A blank price is not a band |

`FS_Catalogue_Merchandising` remains the only code that caps related products and cross-sells. That cap must leave the upsell and cross-sell surfaces in place. D does not store a merchandising list. Homepage promotion text still passes through `gj_operations_homepage`.

C may verify the packaging script. Nobody runs `tools/package-release.ps1` for the final production archive until independent acceptance is approved.

## Isolated databases

Do not write these existing stores:

- SQLite demonstration store, port 8080
- MariaDB `fashion_store_mysql`, port 8081
- MariaDB `fashion_store_rc`, port 8082

When an agent needs a writable database, create only the matching empty database on the local MariaDB server: `fashion_store_agent_a`, `fashion_store_agent_b`, `fashion_store_agent_c`, `fashion_store_agent_d`, or `fashion_store_agent_e`. Two agents must not use one database.
