# Phase 5 agent tasks

One chat, one role, one worktree from `AGENTS.md`. Do not implement another row. Do not edit `inc/config.php`. The feature switches are already present and off.

Hand-off for every task: files changed, the acceptance check actually run, and any blocker. Run `php tools/check-theme.php` before handing back. Do not commit credentials, orders, or `wp-config.php`. Do not push or deploy.

## Integrator

Done in this preparation: contract, matrix, requirements, feature switches, tag `pre-phase5`, and the agent branches.

Still owned here: merges onto `phase5/plan`, one branch at a time, and any new config key. Merge order is A, E, B, D, then C's test notes. After A or B merges, place one guest COD order on `http://127.0.0.1:8081` and confirm the SQLite store on port 8080 still answers.

## A — Catalogue

Path: `wp-content/plugins/fashion-store-catalogue/`. The theme catalog module stays a frozen no-op.

| Task | Acceptance |
| --- | --- |
| Keep the current filters, attributes, and gallery working | Shop still lists published products and the Gold filter still limits the grid |
| Swatches for colour and size | With `features.swatches` at `no`, the native selects are the only control. When the integrator turns it on, choosing a swatch selects the same variation as the dropdown, and an out-of-stock variation cannot be added |
| Size guide | No guide block while `features.size_guide` is empty. A non-empty value shows that text on a variable product and does not invent measurements |
| Wishlist | No heart control while `features.wishlist` is `no`. When on, a guest wishlist survives a refresh in that browser and a logged-in wishlist is stored on the user |
| Recently viewed | Hidden while off. When on, at most four products appear, excluding the current one |
| Quick preview | Hidden while off. When on, the dialog shows the same title and price as the product page and adds the selected in-stock variation |
| Complete the Look | Product page shows that product's WooCommerce upsells. Cart shows that product's WooCommerce cross-sells. No second relationship store |
| Shop by Occasion | One global attribute `pa_occasion` exists. Its terms filter a collection. The plugin does not invent occasion names |
| Shop by Colour | The existing `pa_colour` attribute and shop filter still limit the grid. No second colour attribute |

Do not edit the storefront homepage. Style these controls in the catalogue plugin stylesheet with `var(--gj-color-*)`.

## B — Checkout

Path: `wp-content/plugins/fs-checkout/` and the frozen checkout and WhatsApp theme stubs.

| Task | Acceptance |
| --- | --- |
| Preserve guest COD, Pakistan rates, confirmation, and WhatsApp | A guest order still saves. An empty WhatsApp number still hides every button. A blank zone cost still adds no rate |
| Accounts and reorder | My Account still opens. Guest checkout remains available. A logged-in customer can use WooCommerce order again on their own order |
| Coupons | The owner can create a WooCommerce coupon and the cart total changes by that coupon. Do not ship a sample coupon |
| Reviews | Leave WooCommerce's current review setting. Document the wp-admin control in the hand-off. Do not enable reviews in code |

Do not add a payment class. Do not build public order lookup. Do not store a courier tracking number; that field belongs to D.

## C — Release

Path: `DEPLOYMENT_GUIDE.md`, `TEST_PLAN.md`, `RELEASE_CHECKLIST.md`, `tools/qa/`.

| Task | Acceptance |
| --- | --- |
| Record the Phase 5 checks | `TEST_PLAN.md` has one row per matrix feature, with the result column empty until that test is executed |
| Accessibility and performance budget | The checklist rejects a new script that loads while its switch is off, a PHP or JS file at or above 1 MB, and a new remote request |
| Recovery | The checklist names tag `pre-phase5` and the SQLite backup under the local runtime `backups` folder. It does not copy that backup into Git |
| Release gate | A feature whose test row is empty cannot be marked functional |
| Packaging verification | The checklist can prove the archive lock and the host file limits. `tools/package-release.ps1` is not executed for the final archive before independent acceptance approval |

Do not fix a catalogue, checkout, or storefront defect inside those trees. Report the file and the owner. Do not run the final production package.

## D — Operations

Path: `wp-content/plugins/fs-operations/` only. No second plugin.

| Task | Acceptance |
| --- | --- |
| Meta description | View source has no extra description while `features.seo_description` is empty. A supplied value appears once |
| Analytics | The page source contains no analytics host while `features.analytics_id` is empty. Do not embed a sample id |
| Courier tracking | An administrator can save a tracking number on an order. A shopper does not get a form for it. The value is visible on that order in wp-admin and in My Account for that customer |
| Reports | The hand-off points the owner at WooCommerce → Orders and its export. Do not install a report plugin |

Do not edit `fs-checkout`. Do not call a courier API.

## E — Storefront

Paths: `wp-content/themes/astra-child/modules/storefront/` and `modules/content/`.

| Task | Acceptance |
| --- | --- |
| Homepage | Hero, category links, new arrivals, featured, and the COD benefit still render. Featured stays an honest empty state when no product is featured |
| Layout | At 360px and at 1440px the header, a product, the cart, and checkout remain usable. Checkout markup stays WooCommerce's |
| Business pages | About, Contact, Shipping, Returns, and Privacy show only non-empty `gj_config()` values. An empty email does not become a link. No page invents an address |
| FAQ | No FAQ section while `features.faqs` is empty |
| Shop by Occasion | Collection pages list products for an Occasion term the owner created. An empty attribute shows no invented occasions |
| Shoppable Lookbooks | An editable content-module page links to exact published products. Empty owner content stays empty |
| Gifting and Curated Sets | A gift collection shows native products and a real WooCommerce price band. A blank price does not become a band |
| Complete the Look | The product page and cart show the upsells and cross-sells from WooCommerce. The theme does not store a second set of links |

Do not style catalogue swatches or the checkout form. Do not add a form plugin.

## Shared acceptance before any merge

The integrator runs these after each merge of A or B, and once at the end:

1. `http://127.0.0.1:8080/` returns the demonstration homepage.
2. On `http://127.0.0.1:8081/`, a guest adds an in-stock product, sees a Pakistan delivery rate after the city is set, and reaches the COD thank-you page.
3. `php tools/check-theme.php` passes.
4. `git status` contains no credentials, database files, or orders.

Until those pass, the branch is not ready for the host. The owner inputs in `FINAL_PRODUCT_REQUIREMENTS.md` remain launch blockers even after the code is accepted.
