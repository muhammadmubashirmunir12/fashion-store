# Release checklist — garments and jewellery store

- **Owner:** release QA
- **Reviewed:** 15 December 2026
- **Target host:** InfinityFree free hosting
- **Tested Phase 5 source:** `80dda3515685254c07b85f5803106b2e1a9436f6`
- **Decision:** NO-GO for public launch. Local Phase 5 QA passed. Production configuration, verification, packaging, and approvals remain open.

## Passed in the isolated Phase 5 store

| Check | Evidence |
| --- | --- |
| Merchandising | Complete the Look showed native upsells and cart cross-sells. Occasion and Colour returned the assigned product and hid unused terms. The unpublished lookbook stayed hidden, then linked the two published products after publication. Gifting hid the blank band, filtered to the saved band, and kept the native grouped set visible. |
| Mobile and guest checkout | At 360px and 390px the menu measured 44×44, Escape restored focus, there was no horizontal overflow, and cart quantity persisted through reload. At 360px a missing phone was rejected, then a valid guest COD order for PKR 3,250 confirmed, including PKR 250 fixture shipping. Those amounts are test data. |
| Accessibility | The final axe scans found zero violations on the tested home, product, settled cart, and mobile checkout pages. Keyboard navigation, reduced motion, and fixture image alt text passed. Fixes covered contrast, link styling, duplicate card description IDs, and checkout labels. |
| Local performance | At 360px and 390px, home and product LCP ranged from 400 to 924 ms, CLS was 0, and the scripted interaction measured 24 ms. These are loopback lab samples. |
| Regression and environment | 22 browser checks plus the separate pre-publish check passed. The WooCommerce runtime suite passed 66 assertions, including shipping, coupons, stock restoration, and order access. Repository checks passed on PHP 8.3 and 8.4, with 99 PHP files linted. The isolated MariaDB dump and restore returned the expected fixture row. |

## Additional local launch checks

On 15 December 2026, 12 further browser checks passed. These covered parent and variation SKU search, Quick Preview, feature switches, wishlist and recently viewed, draft and published terms behavior, gallery display, desktop landmarks, disabled telemetry, and sampled text contrast. Local courier tracking saved under the shop-manager role and rendered on the customer order view. A separate restore of the disposable QA database matched the source row counts for posts, options, and WooCommerce orders.

CF6 is open. The standard owner description prints once, and the blank description and SEO-plugin suppression checks passed. The implementation and operations tests omit social description tags, while the acceptance catalogue requires a matching Open Graph description. The owner needs to choose the intended rule and blank fallback. CF1, CF2, CF3, and CF5 still lack approved acceptance criteria.

## Remaining local walkthroughs

All three checks passed on the isolated Phase 5 store after the checkout locale fix at 1b36e57.

| Check | Evidence |
| --- | --- |
| Screen reader | NVDA 2026.3.2 with Edge announced the skip link, shop search, size selector, out-of-stock alert, cart quantity button, checkout form, province selector, and Place order. The first pass announced phone as optional and required. After the locale fix, NVDA announced “Mobile number” as required, with no optional label. |
| Mapped variation images | Small, Large, and Small again each loaded the corresponding image and alternative text. Clear restored the parent image. The Large fixture remained out of stock and could not be added. |
| Signed-in checkout | A signed-in fixture customer placed a COD order for PKR 1,750 including PKR 250 delivery. The buyer could open it from My Account. A second signed-in customer was denied access through the direct order view. Fixture mail was intercepted. |

## Open before public launch

- [ ] **Owner and catalogue.** Confirm the legal and contact details, WhatsApp number, approved shipping zones and charges, and policy copy. Load the real catalogue and merchandising content. Confirm that demonstration items and test orders are excluded from the public store.
- [ ] **Hosted acceptance.** On the chosen host, verify HTTPS and redirects, permissions, disabled file editing and debug display, and the shop-manager role. Smoke-test product, cart, checkout, enabled payment methods, and tracking with the approved settings. Verify courier updates and the customer-facing display. Run the rollback and backup review with the owner.
- [ ] **Email.** Configure SMTP and verify actual receipt of admin and customer order emails and a customer password reset (NTF-01, NTF-02, NTF-04).
- [ ] **Outstanding acceptance.** Confirm feature switches again with production settings. Complete manual contrast review for elements the automated scan could not assess. Recheck performance on the hosted storefront with real media. Resolve the undefined CF1, CF2, CF3, and CF5 criteria and the CF6 fallback with the owner before signing them off. The local browser pass did not cover every integrated row in `TEST_PLAN.md`.
- [ ] **Package and approvals.** The November 28 archives are stale. After independent acceptance approval, build and verify fresh production archives and checksums, including the operations plugin. Obtain project director and store owner approval before public upload.

## 8 December QA history

The following entries describe the earlier QA pass. Use the current sections above for launch status.

### Recommendation

#### NO-GO

The shop is not ready for a public launch.

This pass did not place an order, did not restore either demonstration database, and did not build a new release zip. Local reads used `http://127.0.0.1:8080`. Order 58 on that store and order 29 on `http://127.0.0.1:8081` were not edited by this session. The MariaDB port was not re-tested here; an earlier phase reported it, and this pass does not repeat that claim as new evidence.

Laboratory timings below are not field performance. LCP was not exposed by the browser sample, and INP was not measured.

### 1. What passed

| Item | Evidence |
| --- | --- |
| Theme contract and PHP syntax | `php tools/check-theme.php` on PHP 8.3.37 exited 0. The same command in `php:8.4-cli` (PHP 8.4.28, built 24 November 2026) exited 0 and reported `OK 72 PHP files linted.` |
| Checkout regression | `php wp-content/plugins/fs-checkout/tests/run-pure-tests.php` printed `All pure checks passed`. |
| Extra pure edges | `php tools/qa/edge-checks.php` printed `All edge checks passed`. |
| Catalogue regression | `php wp-content/plugins/fashion-store-catalogue/tools/check-catalogue.php` printed `OK catalogue checks.` |
| Guest tracking logic | A match needs email, order key, and order number. A wrong email, wrong key, wrong number, or a key shorter than 10 characters returns false. Comparison uses `hash_equals`. |
| Tracking payload | `fs_tracking_public_summary` drops email, phone, and address. |
| Account boundary | `fs_account_can_view_order` is true only when both ids are positive and equal. |
| Homepage on the SQLite demo | Logged-out `http://127.0.0.1:8080/` showed the brand, hero, garments and jewellery collections, new arrivals, featured products with PKR prices, the cash-on-delivery note, and the footer. Titles use the `[DEMONSTRATION]` prefix. |
| Empty cart | `http://127.0.0.1:8080/cart/` showed "Return to shop" and "Cart, 0 items". |
| Out-of-stock variation | Size 16 on the demonstration ring changed the variation text to "Out of stock" and marked the add-to-cart control `disabled` and `wc-variation-is-unavailable`. The cart count stayed 0. |
| WhatsApp hidden | No `wa.me` link on the homepage or that product. Theme `whatsapp.number` is empty. |
| Viewports | Homepage `scrollWidth` did not exceed `clientWidth` at 1280×800, 768×1024, or 390×844. At 1280 the menu button computed `display: none`. At 768 and 390 it computed `display: flex`. |
| Focus contrast | `#8c6a3d` on `#f6f3ee` is 4.47:1. The non-text minimum is 3:1. |
| Secrets in the tree | No `wp-config.php` and no `.env`. Custom plugin PHP does not call `$wpdb` directly. Admin saves for checkout and catalogue use a nonce and `manage_woocommerce`. |
| File caps | HTML, PHP, and JS files walked in the theme and both plugins were under 1 MB. |
| Demonstration label | The ring page says "DEMONSTRATION DATA. Not a real listing." |

### 2. Launch blockers

These are unmet requirements. They are not all code defects.

| ID | Severity | Owner | Evidence |
| --- | --- | --- | --- |
| B1 | P0 | business, content | Legal name, email, phone, address, city, and hours in `inc/config.php` are empty. Public pages must not invent them. |
| B2 | P0 | business, checkout | The WhatsApp number is unset, so the control stays hidden. Launch criteria require it only after the owner saves it. |
| B3 | P0 | business, checkout | Production delivery prices are not approved. Blank costs do not invent a rate. The numbers on the local stores are test data and must not be copied to the host. |
| B4 | P0 | business | SMTP is not configured. Password recovery and order mail were not received. PHP `mail()` does not deliver on the free host. |
| B5 | P0 | release | No InfinityFree hostname was tested. HTTPS, file permissions, `DISALLOW_FILE_EDIT`, and a real shop-manager account were not observed. |
| B6 | P0 | catalog | The SQLite demonstration store publishes sample products, including a ring whose additional information says "Sterling Silver". That catalogue must not be the public catalogue. |

### 3. Defects

| ID | Severity | Owner | Evidence |
| --- | --- | --- | --- |
| D-FEAT-01 | P1 | catalog | `features.swatches`, `features.wishlist`, `features.quick_preview`, and `features.recently_viewed` are `no` in `inc/config.php`. The swatch, wishlist, and preview classes still register their front-end hooks. Recently viewed treats a missing option as on. Phase 5 requires those controls to stay absent while the switch is off. On this session's 8080 product page the buttons were not in the accessibility tree, so that running process was not shown to be executing the new hooks. |
| D-CONTRAST-01 | P2 | storefront | Featured lede on `http://127.0.0.1:8080/` computed `rgb(120, 113, 108)` on `rgb(246, 243, 238)` at 14.6px. Contrast is 4.33:1. WCAG 2.2 AA for that size is 4.5:1. Ivory on `#1c1917` and `#292524` on `#f6f3ee` pass. |
| D-PKG-01 | P1 | architect, when a package is requested | `dist/astra-child.zip` (22551 bytes), `dist/fashion-store-catalogue.zip` (29146 bytes), and `dist/fs-checkout.zip` (28228 bytes) were last written on 28 November 2026. They contain 25, 19, and 19 entries. They do not contain the tracking class or the wishlist class. They must not be uploaded. This pass did not build replacements. |
| D-PAY-01 | P2 | checkout | `payment_gateways()` removes bank transfer unless `fs_bacs_is_configured` is true, and pure tests keep that path off by default. The same function does not remove every other WooCommerce gateway. Checkout was not submitted, so this was not seen in the browser. |

### 4. Not executed

| Item | Why it is not a PASS |
| --- | --- |
| Guest Cash on Delivery order | Adding a line and placing an order would write the demonstration database. The cart was left empty. |
| Registered customer and order history | No account was signed in. |
| Coupon | No owner coupon was applied. |
| Shipping total on a checkout page | The empty cart never reached the checkout form. Pure tests cover blank, zero, negative, city, and province matching only. |
| Customer isolation against a live order | Logic tests passed. Order 58 and order 29 were not opened, so their rows were not re-read. |
| Keyboard path from the top of the page through checkout | Skip link, named size and colour selects, and a menu button with `aria-expanded` were observed. A full tab sequence was not completed. |
| LCP and INP | The sample did not expose a largest-contentful-paint entry. No interaction produced an INP value. |
| SMTP and password recovery | No mailbox and no SMTP plugin. `FS_Accounts` documents that recovery stays on WooCommerce and that the class does not send mail. |
| Backup of the shop databases | Not performed. See HOST-02 for the separate throwaway database. |
| `http://127.0.0.1:8081` | A request during this pass timed out while other local work was running. It was not retried against the order table. |
| Hosted HTTPS, permissions, XML-RPC, debug display | No public host. |

### 5. Performance

Controlled local sample, embedded browser, viewport 520× the window height, `http://127.0.0.1:8080/`, one navigation:

| Measure | Result | Target |
| --- | --- | --- |
| Time to first byte | 4.96 s | Record only |
| First contentful paint | 6.90 s | Record only |
| Largest contentful paint | Not exposed by this browser sample | At or below 2.5 s where measured |
| Cumulative layout shift | 0 | At or below 0.1 |
| Interaction to next paint | Not measured | At or below 200 ms where measurable |
| Transferred bytes | 161490 | Record only |
| Resource requests | 18 | Record only |

CLS in this single sample is within the suggested laboratory bound. The paint times do not show that a 2.5 second LCP target was met. A second load while a container image was downloading reported a 73 second time to first byte and is discarded. None of these figures are CrUX or other field data.

Custom theme and checkout assets on disk were about 22 KB in the static walk. That is not the transferred size of a WordPress page, which also includes Astra and WooCommerce.

### 6. Host and data

| Check | Result |
| --- | --- |
| PHP 8.4.28 syntax | PASS, command above. This is not a MariaDB or WooCommerce runtime. |
| Direct SQL in custom PHP | None found. WooCommerce and WordPress APIs remain the data path. |
| Throwaway MariaDB backup | PASS on the second run. `tools/qa/isolated-backup.ps1` printed `PASS isolated MariaDB 11 backup and restore returned the seeded row.` The container and dump were removed. The first run failed with `Access denied` because it queried MariaDB before the root account was ready. That failure did not touch a shop database. This is not a restore of the WordPress demonstration data and it does not prove WooCommerce queries on MariaDB 11.4. |
| Disabled host functions | No `exec`, `shell_exec`, `passthru`, `proc_open`, or `system` call in the theme or plugin runtime files. `tools/check-theme.php` uses `exec` for `php -l` and is not one of the three upload trees. |
| Free-host budget | 18 requests on the sampled homepage. The host counts each request toward 50,000 hits a day. One shopper loading that page does not exhaust the cap. Product images added later will. |

### 7. Rollback

Do this only after the director and the owner approve a deploy. Do not point it at the local demonstration databases.

1. Keep the previous approved zip on the owner's computer, outside `htdocs`.
2. To leave the child theme, activate Astra in wp-admin. WooCommerce orders stay in the database.
3. If wp-admin will not load, rename `wp-content/themes/astra-child` to `astra-child.off` over FTP and reload. WordPress falls back to a default theme.
4. Restore a phpMyAdmin export only to recover a bad import, and only from a dump taken before that import. Restoring an older database after real orders exist deletes those orders.
5. Do not restore by uploading a full WordPress zip over FTP.
6. Cancel or annotate any launch-day test order so it is not delivered.

SMTP, when the owner is ready, is an external account on port 587 with STARTTLS. It is not part of this repository. Until a real lost-password message and a real new-order message arrive, NTF-01, NTF-02, and NTF-04 stay open, and the owner checks WooCommerce → Orders on a schedule.

### 8. Approval

| Role | Decision | Date | Notes |
| --- | --- | --- | --- |
| Release QA | NO-GO | 8 Dec 2026 | Regressions, a read-only guest browse, and one out-of-stock variation passed. Checkout, mail, hosting, and a current package did not. |
| Project director | Pending | | Required before any public upload. |
| Store owner | Pending | | Required before any public upload. |

### 9. Final acceptance readiness

Prepared on 8 December 2026. No new release SHA was supplied, so this section does not replace the NO-GO above and does not mark a feature functional.

| Item | State |
| --- | --- |
| Suite | `tools/qa/acceptance-catalog.php`, executed by `php tools/qa/run-acceptance.php` |
| Integrated rows | NOT RUN. The runner withholds them until `FS_RELEASE_SHA` matches this worktree |
| Isolated data | `fashion_store_agent_c` only. Ports 8080, 8081, and 8082 stay closed to this work |
| Packaging | Not run |
| Missing criteria | CF1, CF2, CF3, and CF5 are undefined. CF6 does not specify the fallback sentence. Occasion names are not confirmed. See `TEST_PLAN.md` section 9 |

Preparation command, PHP 8.4.28, this worktree only: `php tools/qa/run-acceptance.php` printed `Acceptance preparation passed. Integrated acceptance is withheld.` Branch `phase5/agent-c` was at `29fe1b15d47d9fbadf7d95a8a943e31214100d95`. That SHA was not supplied as the fixed release, so it is not an acceptance result. The same run passed the regression locks, edge checks, static gate, `tools/check-theme.php` (91 PHP files), catalogue checks, checkout pure checks, and operations pure checks. `tools/qa/isolated-agent-c.ps1` printed a dry run and created no database. No browser journey was clicked. Ports 8080, 8081, and 8082 were not opened. No archive was built.
