# Final handoff

Approved development checkpoint: `4583322b7e510f23a4ca737a071dcc6e311f6a08`.

This file is the preparation note for parallel work. It does not add a store feature. Read it with `AGENTS.md`, `FINAL_PRODUCT_REQUIREMENTS.md`, `FEATURE_MATRIX.md`, and `FINAL_AGENT_TASKS.md`.

## Starting point

| Agent | Branch | Worktree | Editable paths |
| --- | --- | --- | --- |
| A catalogue | `phase5/agent-a` | `C:/FashionStore-worktrees/agent-a` | `wp-content/plugins/fashion-store-catalogue/` |
| B checkout | `phase5/agent-b` | `C:/FashionStore-worktrees/agent-b` | `wp-content/plugins/fs-checkout/` |
| C release | `phase5/agent-c` | `C:/FashionStore-worktrees/agent-c` | `tools/qa/`, `TEST_PLAN.md`, `RELEASE_CHECKLIST.md`, `DEPLOYMENT_GUIDE.md`, and `tools/package-release.ps1` |
| D operations | `phase5/agent-d` | `C:/FashionStore-worktrees/agent-d` | `wp-content/plugins/fs-operations/` |
| E storefront | `phase5/agent-e` | `C:/FashionStore-worktrees/agent-e` | `wp-content/themes/astra-child/modules/storefront/` and `modules/content/` |

The integrator worktree is `C:/Fashion Store` on `phase5/plan`. Agents do not edit `functions.php`, `inc/`, `style.css`, or another agent's path.

`FINAL_AGENT_TASKS.md` still says the four catalogue switches start at `no`. At this checkpoint `features.swatches`, `features.wishlist`, `features.recently_viewed`, and `features.quick_preview` are `yes`. Leave them unless the integrator changes `inc/config.php`.

## Merchandising contract

These four presentations are not built yet. Use the existing WooCommerce data when work is approved.

| Presentation | Writer | Reader | Do not add |
| --- | --- | --- | --- |
| Complete the Look | A, through WooCommerce cross-sells | E, on the product or cart surface WooCommerce already provides | A second link table |
| Shop by Occasion | A, through a real category or tag | E, as a link to that category | Occasion names in code |
| Fashion Lookbook | E, as a content-module page | The page itself | A remote gallery or a new plugin |
| Curated combinations | A, through related products and grouped products | E, through the existing homepage or product hooks | Another product list in Operations |

`FS_Catalogue_Merchandising` remains the only code that caps related products and cross-sells. D does not store a merchandising list. Homepage promotion text still passes through `gj_operations_homepage`.

## Isolated databases

Do not write these existing stores:

- SQLite demonstration store, port 8080
- MariaDB `fashion_store_mysql`, port 8081
- MariaDB `fashion_store_rc`, port 8082

When an agent needs a writable database, create only the matching empty database on the local MariaDB server: `fashion_store_agent_a`, `fashion_store_agent_b`, `fashion_store_agent_c`, `fashion_store_agent_d`, or `fashion_store_agent_e`. Two agents must not use one database. Do not run `tools/package-release.ps1` from A, B, D, or E.
