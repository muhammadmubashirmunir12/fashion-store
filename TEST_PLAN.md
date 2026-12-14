# Test plan — garments and jewellery store

**Owner:** Agent E (testing, security, and deployment)  
**Date:** 8 December 2026  
**Audience:** project director, store owner, and the agents who own homepage, catalogue, and checkout  
**Release target:** public launch on InfinityFree free hosting  
**Decision rule:** a case is PASS only after it has been executed and the expected result was observed. Otherwise the status is FAIL, BLOCKED, or NOT RUN.

This plan does not authorise a public deploy. Launch still requires written approval from the project director and the store owner.

## 1. What this plan is based on

The plan was opened while the workspace was empty, then aligned to the architecture that landed:

- `PROJECT_MASTER.md`, `AGENTS.md`, `AGENT_TASKS.md`, and `docs/DEPLOYMENT.md` (architect). Those files were read. They were not edited.
- Active child theme: `wp-content/themes/astra-child`.
- Catalogue plugin: `wp-content/plugins/fashion-store-catalogue/`. The theme module `modules/catalog/module.php` is intentionally empty and points at that plugin.
- Checkout and WhatsApp plugin: `wp-content/plugins/fs-checkout/`. The theme modules `modules/checkout` and `modules/whatsapp` are intentionally empty and point at that plugin.
- Storefront homepage template exists and calls `gj_storefront_render_home()` only when that function exists. The function is not defined, so the template currently prints the header and footer only.
- A separate `fashion-store` child theme was on disk long enough to be zipped, then removed from `wp-content/themes`. Its zip was renamed so it is not the upload package. See `DEPLOYMENT_GUIDE.md`.

The original launch brief and the architect's task board do not describe the same catalogue. The brief asks for men's, women's, kids', unstitched, and ready-to-wear categories, plus earrings, rings, necklaces, bracelets, bangles, and jewellery sets, with variable products. `AGENT_TASKS.md` asks for four simple products and a smaller category list inside the theme module. The catalogue plugin and its demonstration CSV follow the fuller brief, and the CSV rows are drafts marked demonstration. Browser tests below still have to be run after import. A CSV on disk is not a shop.

| Area | Agreed approach |
| --- | --- |
| Platform | WordPress and WooCommerce, Astra child theme |
| Custom code | PHP, CSS, HTML, JavaScript only |
| Money | Pakistani rupee (PKR), Cash on Delivery only |
| Contact | `wa.me` links with a configurable business number. No WhatsApp Business API |
| Catalogue | Native categories, attributes, simple and variable products, search, stock, sale prices |
| Checkout | Guest checkout, Pakistan shipping from configuration, order records in wp-admin |
| Data | Sample products are demonstration data and must not be presented as real commercial listings |
| Secrets | No credentials, customer data, or invented business details in the repository |

Re-read the architecture files before the next execution pass and record route or config changes in `RELEASE_CHECKLIST.md`. Do not edit another agent's implementation to make a test pass. File a defect against the owning agent.

## 2. Environments

| Environment | Purpose | Status on 28 Nov 2026 |
| --- | --- | --- |
| Local WordPress | Functional testing before any public upload | NOT RUN. No local WordPress site is present. PHP CLI is not installed on this machine (`php` is not on PATH). Node.js 22.17.1 and Python 3.10.11 are available. |
| InfinityFree staging URL | Deployment compatibility, HTTPS, real PHP 8.4, order records, mail behaviour | NOT RUN. No hosting account or URL has been supplied. Do not create a public site until the director and owner approve. |
| Desktop, tablet, mobile viewports | Layout | NOT RUN. Execute at 1280×800, 768×1024, and 390×844. |

InfinityFree's browser check can block non-browser clients. Functional tests on the hosted site must use a normal browser. A failed `curl` without a browser user-agent is not, by itself, evidence that the store is down.

## 3. Status vocabulary

| Status | Meaning |
| --- | --- |
| PASS | The steps were executed and the expected result was observed. Evidence is recorded. |
| FAIL | The steps were executed and the expected result was not observed. |
| BLOCKED | The test cannot be executed until a named dependency exists (missing site, missing config, missing tool, or an owning agent's module). |
| NOT RUN | Nobody has executed the test yet. |

## 4. Entry and exit

**Start testing when all of these exist:**

1. Architecture and ownership docs are in the repo.
2. The child theme and any custom plugin load without editing WordPress or WooCommerce core.
3. A local or private site has WooCommerce active, PKR configured, Cash on Delivery enabled, and demonstration products imported.
4. Brand name, WhatsApp number, and shipping charges come from the central config, or the case is marked BLOCKED because the owner has not supplied them.

**Exit for a launch recommendation:**

- Every case in section 6 is PASS, or a FAIL/BLOCKED case is accepted in writing by the director and the owner.
- `RELEASE_CHECKLIST.md` security items for HTTPS, permissions, and secrets are PASS on the environment that will be public.
- Order-email notification is reported separately from order storage. A missing email does not get hidden inside a checkout PASS.
- The recommendation is still NO-GO until the director and the owner approve.

## 5. Test data

Use only the catalogue agent's demonstration CSV, or products created in wp-admin and labelled as demonstration. Record the product names used.

| Data | Rule |
| --- | --- |
| Customer | Fictional test name, a phone number the tester controls, and a Pakistani city. Do not use a real customer's data. |
| Payment | Cash on Delivery only. |
| Variations | One garment with size and colour, and one jewellery item with material or size, if the catalogue provides them. |
| WhatsApp | Read the number from config. If it is empty or a placeholder, WA cases are BLOCKED. Do not invent a business number. |
| Cleanup | After a PASS, cancel or annotate the test order in wp-admin so it cannot be fulfilled as a real sale. |

## 6. Cases

### 6.1 Homepage

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| HP-01 | First load | Open the site root while logged out. | The page returns HTTP 200. Announcement bar, header (logo, navigation, cart), hero, garments section, jewellery section, new arrivals, featured products, benefits, and footer are visible. No PHP warning is shown. |
| HP-02 | Empty catalogue | Repeat HP-01 before products are imported, if that state is still available. | The layout remains usable and does not claim live stock or reviews. |
| HP-03 | Featured products | With demonstration products published, reload the homepage. | Featured products are rendered by WooCommerce (price in PKR, link to the product). Prices match the product record. |

### 6.2 Navigation

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| NAV-01 | Header links | Activate each primary header link, including Home, Garments, Jewellery, and Cart. | Each link reaches the intended WordPress or WooCommerce URL. The current page is indicated if the design provides that. |
| NAV-02 | Mobile menu | At 390×844, open and close the menu, then follow one garments link and one jewellery link. | The menu is keyboard and tap reachable. The page underneath scrolls only while the menu is closed. Focus returns to the menu button on close. |
| NAV-03 | Cart link | Add nothing, open the cart from the header. | The cart page loads and shows an empty state. |

### 6.3 Product categories

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| CAT-01 | Garment parents | Open Men's Clothing, Women's Clothing, Kids' Clothing, Unstitched Clothing, and Ready-to-Wear. | Each archive lists only products assigned to that category, or a clear empty state. |
| CAT-02 | Jewellery parents | Open Earrings, Rings, Necklaces, Bracelets, Bangles, and Jewellery Sets. | Same as CAT-01. |
| CAT-03 | Hierarchy | Open a child category if the catalogue agent created one. | Breadcrumb or title identifies the child. The parent archive still includes the child product if WooCommerce is configured that way. Record the actual behaviour. |
| CAT-04 | Demo labelling | Inspect a published sample product. | The title or catalogue note shows it is demonstration data. It is not worded as a real commercial claim. |

### 6.4 Product search

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| SRCH-01 | Known name | Search for the exact name of a demonstration product. | The product appears in the results. |
| SRCH-02 | No match | Search for a string that is not in the catalogue, such as `zz-no-such-sku`. | The results page explains that nothing matched. No PHP error. |
| SRCH-03 | Attribute filter | On a category archive, filter by a size, colour, or material that exists. | The product list narrows to products with that attribute. Resetting the filter restores the archive. |

### 6.5 Product variations

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| VAR-01 | Garment variation | Open a variable garment. Choose a size and a colour. | Price, availability, and the add-to-cart control update for that variation. An unavailable combination cannot be added. |
| VAR-02 | Jewellery variation | Open a variable jewellery product and choose its attribute. | Same as VAR-01. |
| VAR-03 | Gallery | Change the variation if the catalogue maps a different image. | The gallery shows the variation image or stays on the parent gallery without a console error. |
| VAR-04 | Simple product | Open a simple product with no attributes. | A single price and add-to-cart control are shown. |

### 6.6 Cart

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| CART-01 | Add | From VAR-01, add quantity 1. | The cart count increases. The line shows the product name, the selected attributes, quantity 1, and the PKR line total. |
| CART-02 | Update quantity | Change the line to quantity 2 and update the cart. | The line total doubles and the order total recalculates, including any configured shipping once checkout calculates it. |
| CART-03 | Remove | Remove the line. | The cart is empty or the remaining lines are unchanged. The header count matches. |
| CART-04 | Second line | Add a jewellery variation, then return to the cart. | Both lines remain distinct. Refreshing the cart page keeps both lines. |

### 6.7 Checkout and Cash on Delivery

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| CHK-01 | Guest checkout | Start checkout while logged out. | Account creation is not required. Fields for name, phone, address, and city are present. |
| CHK-02 | Validation | Submit with an empty phone and an empty city. | WooCommerce blocks submission and names the missing fields. No order is created. |
| CHK-03 | Cash on Delivery | Place an order with valid test details. Confirm no other payment method is offered. | The order is received. The thank-you page shows the order number, PKR total, Cash on Delivery, and the shipping amount from configuration. |
| CHK-04 | Shipping | Use a Pakistani city inside the configured zone, then record the shipping line. | The charge matches the value in the central configuration. A city outside the zone shows the configured behaviour (calculated shipping or a clear "no shipping" notice). |
| CHK-05 | Mobile checkout | Repeat CHK-03 at 390×844. | Fields, the payment choice, and the place-order button are usable without horizontal scrolling. |

### 6.8 WhatsApp

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| WA-01 | Link target | On a product page, inspect the WhatsApp control. | The href is `https://wa.me/<digits>` or `https://api.whatsapp.com/send?phone=<digits>` using the configured number. The number is not hard-coded in a template when the config value differs. |
| WA-02 | Message content | Open the link for a selected variation and quantity. | The prefilled text includes the product name, selected variation, quantity, and price. Customer address and phone are not placed in the public URL. |
| WA-03 | New tab | Activate the control. | It opens WhatsApp or a wa.me interstitial in a new tab and does not navigate the store tab away. |
| WA-04 | Missing number | With an empty config value in a private copy only. | The button is hidden or shows a store-owner configuration message. It does not link to a guessed number. |

### 6.9 Layout

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| RSP-01 | Desktop | Review home, a category, a variable product, cart, and checkout at 1280×800. | No overlapping header, no clipped prices, tap targets remain visible. |
| RSP-02 | Tablet | Repeat RSP-01 at 768×1024. | Navigation and product grids reflow. Cart and checkout stay usable. |
| RSP-03 | Mobile | Repeat RSP-01 at 390×844. | No horizontal page scroll. The menu, variation selects, and place-order button are reachable. |

### 6.10 Syntax and browser errors

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| SYN-01 | PHP syntax | Run `php -l` on every custom PHP file in the child theme and custom plugins. | Every file reports no syntax errors. Core WordPress and WooCommerce files are out of scope. |
| SYN-02 | File size | Measure every custom HTML, PHP, and JS file, and the deployable zip. | Each HTML, PHP, and JS file is under 1 MB. `.htaccess` is under 10 KB. The zip and every other custom file are under 10 MB. See `DEPLOYMENT_GUIDE.md`. |
| SYN-03 | Console | Load home, category, product, cart, and checkout with the browser console open. | No uncaught JavaScript exceptions. Failed requests for the custom theme are recorded as FAIL. Third-party browser extensions are ignored. |

### 6.11 Accessibility and performance

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| A11Y-01 | Keyboard | From the top of the homepage, tab through the header, menu, search, and a product card, then through checkout fields. | Focus is visible. Every control can be reached and activated. Variation selects and the place-order button have accessible names. |
| A11Y-02 | Images | Inspect custom images and product thumbnails. | Informative images have alt text. Decorative images have empty alt. |
| A11Y-03 | Contrast | Check announcement bar, gold accent on ivory, and button text. | Text that conveys meaning meets WCAG 2.2 AA contrast (4.5:1 for normal text, 3:1 for large text). |
| A11Y-04 | Motion | Load the homepage with `prefers-reduced-motion: reduce` if the theme animates. | Essential content is visible immediately. |
| PERF-01 | Weight | Record transferred bytes and request count for the homepage in a cold load. | Record the numbers. A FAIL is required if a single custom asset exceeds the hosting file cap, or if the page pulls paid third-party scripts. Soft guideline: homepage under 2 MB transferred excluding uncached media the owner later uploads. |
| PERF-02 | Hits budget | Count requests on the homepage and a product page. | Record the count. InfinityFree free hosting allows 50,000 hits per day, and each asset request counts. Call out the risk in the release recommendation. This case is an observation unless the page is so heavy that a normal visit would threaten the cap by itself. |

### 6.12 HTTPS, permissions, and credentials

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| SEC-01 | HTTPS | Open the public URL with `https://`. Follow an `http://` link to the same host. | The certificate is valid for that hostname. HTTP redirects to HTTPS. The browser shows no mixed-content warnings on home, product, cart, and checkout. |
| SEC-02 | Secrets in repo | Search the repository for private keys, database passwords, SMTP passwords, `wp-config.php`, live `wa.me` numbers that were not meant to be committed, and customer exports. | None are present. Placeholders in sample config are named as placeholders. |
| SEC-03 | Secrets on the server | In the browser, request `wp-config.php`, `.git/config`, `.env`, and any `phpinfo` script. | Each request is denied or returns an empty body. No `phpinfo` page remains. |
| SEC-04 | Debug display | Place a test order and view the store as a logged-out visitor. | `WP_DEBUG_DISPLAY` is off. No SQL, file path, or notice is printed. |
| SEC-05 | Permissions | Inspect the hosted tree with the file manager or FTP. | Directories are 755 and files are 644, or the host's equivalent. Nothing custom is 777. `wp-config.php` is not world-writable. |
| SEC-06 | Editors and users | Confirm the admin username is not `admin`, the password is not stored in the repo, and the theme/plugin file editor is disabled for production (`DISALLOW_FILE_EDIT`). | All three are true on the hosted site. |
| SEC-07 | XML-RPC and readme | Request `/xmlrpc.php` and `/readme.html`. | Record the result. `readme.html` should not advertise the WordPress version. XML-RPC should be unused because this store has no remote-publishing client. |

### 6.13 Orders and notifications

These are separate cases. A stored order is not evidence that an email was sent.

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| ORD-01 | Admin record | After CHK-03, open WooCommerce → Orders in wp-admin as a shop manager. | A new order exists with the test line items, variation attributes, PKR total, Cash on Delivery, and the shipping line. |
| ORD-02 | Customer thank-you | Stay on the thank-you page from CHK-03. | The order number matches ORD-01. |
| NTF-01 | Admin email | Immediately after CHK-03, check the mailbox configured in WooCommerce → Settings → Emails. | Record whether the new-order email arrived, the timestamp, and the subject. On InfinityFree this is expected to fail when mail depends on PHP `mail()`, because that function is not available. Do not mark PASS unless the message is actually received. |
| NTF-02 | Customer email | Check the inbox for the test address used at checkout. | Same evidence rule as NTF-01. |
| NTF-03 | WhatsApp is not email | Confirm the WhatsApp button does not call a paid API and does not write an order by itself. | The order in ORD-01 was created by WooCommerce checkout. The WhatsApp link only opens a chat draft. |

## 7. Defect reporting

For each FAIL record:

- ID and environment URL
- What was expected and what happened
- Screenshot or response excerpt stored outside the public web root
- Owning agent (homepage, catalogue, checkout, or architecture)
- Whether launch is blocked

Agent E does not patch another agent's module in the same change as the failing test.

## 6.14 Phase 5 acceptance rows

These rows sit on top of section 6. A PASS still requires an executed observation. Laboratory timings are not field performance.

| ID | Case | Steps | Expected result |
| --- | --- | --- | --- |
| ISO-01 | Guest tracking secret | Call `fs_guest_can_track` with a matching email, order key, and order number, then with each value wrong. | Only the full match returns true. `hash_equals` is the comparison. |
| ISO-02 | Tracking response | Build `fs_tracking_public_summary` with email, phone, and address present. | Those three keys are absent. Item name and quantity remain. |
| ISO-03 | Account order | Call `fs_account_can_view_order` for the same user, a different user, and user id 0. | Only the matching positive user id returns true. |
| ISO-04 | Live order row | On the demonstration databases, do not delete or edit order 58 or order 29. | This session must not be the writer. A read of the row is recorded separately. |
| JOUR-01 | Guest browse | Logged out, open home, a variable product, and the cart. | Pages return 200. Demonstration titles stay labelled. Cart count stays 0 if nothing was added. |
| JOUR-02 | Registered shopper | Sign in, open My Account orders, and confirm another customer's order is refused. | Only the signed-in customer's orders are listed. |
| EDGE-01 | Out-of-stock variation | On a variable product, choose a variation the CSV marks out of stock. Do not place the order. | Price and stock text update. The add-to-cart control is not available for that combination. |
| EDGE-02 | Blank delivery | Pure matcher with a blank cost and no fallback. | No rate is returned. |
| EDGE-03 | Coupon | Apply a WooCommerce coupon at checkout. | The total changes only for a code the owner created. No code is invented by this test. |
| EDGE-04 | Feature switches | With `features.wishlist`, `features.quick_preview`, `features.swatches`, and `features.recently_viewed` set to `no`, view a product. | Those controls are absent. |
| A11Y-05 | Token contrast | Compute WCAG contrast for the configured pairs, then read computed colors on the homepage. | Normal text is at least 4.5:1. Non-text focus is at least 3:1. |
| PERF-03 | Laboratory vitals | On one quiet local load, record TTFB, FCP, LCP, CLS, and INP if the browser exposes them. | Record the numbers and the viewport. Do not describe them as field data. Targets: LCP ≤ 2.5 s, CLS ≤ 0.1, INP ≤ 200 ms where measurable. |
| HOST-01 | PHP 8.4 | Run `php tools/check-theme.php` on PHP 8.4. | Exit 0. |
| HOST-02 | MariaDB | Dump and restore a throwaway database that is not the demonstration store. | The seeded row returns. The container is removed. |
| NTF-04 | Password recovery | Use the WooCommerce lost-password form with a mailbox the tester controls. | The message arrives, or the case stays BLOCKED while SMTP is unconfigured. |
| PKG-01 | Current archives | List `dist/*.zip` without building a new archive. | Entries match the current trees, contain no `wp-config.php`, and each zip is under 10 MB. |
| REL-01 | Rollback note | Read the rollback section with the owner. | Astra can be activated without deleting orders. A database restore is not run against a database that already has real orders. |

## 8. Current execution snapshot

Executed on 8 December 2026. The decision record is `RELEASE_CHECKLIST.md`.

| ID | Status | Evidence |
| --- | --- | --- |
| SYN-01 / HOST-01 | PASS | PHP 8.3.37 on the workstation ran `php tools/check-theme.php` (exit 0, 69 files at that moment). PHP 8.4.28 `php:8.4-cli` then ran the same command (exit 0, 72 files). |
| SYN-02 | PASS | Static walk of the theme and both plugins found no HTML, PHP, or JS file at or over 1 MB. |
| SEC-02 | PASS | No `wp-config.php` and no `.env` in the tree. Theme `whatsapp.number` and business email are empty. |
| Checkout pure tests | PASS | `run-pure-tests.php` printed `All pure checks passed`, including tracking mismatches and bank transfer staying off. |
| QA edge checks | PASS | `php tools/qa/edge-checks.php` printed `All edge checks passed`. |
| Catalogue regression | PASS | `php wp-content/plugins/fashion-store-catalogue/tools/check-catalogue.php` printed `OK catalogue checks.` |
| EDGE-02 | PASS | `tools/qa/edge-checks.php`: an unknown city with no priced fallback returns no rate. Explicit zero stays free. A negative cost is stored blank. |
| ISO-01, ISO-02, ISO-03 | PASS | Covered by the pure tests and `tools/qa/edge-checks.php`. No demonstration order was opened. |
| HP-01, JOUR-01 | PASS | Logged-out `http://127.0.0.1:8080/` returned the homepage. Header, hero, both collections, new arrivals, featured products in PKR, the cash-on-delivery note, and the footer were present. The announcement bar was not rendered; the theme has no announcement text. Product titles begin with `[DEMONSTRATION]`. |
| NAV-03, CART empty | PASS | `http://127.0.0.1:8080/cart/` showed an empty cart and "Return to shop". Header count was 0 items. |
| VAR-01 / EDGE-01 | PASS | On the demonstration ring, size 16 updated the variation to "Out of stock" and the add-to-cart control gained `disabled` and `wc-variation-is-unavailable`. Cart stayed at 0. |
| WA-04 | PASS | No `wa.me` link was present on the homepage or that product. Theme number is empty. |
| RSP-01, RSP-02, RSP-03 | PASS | Homepage horizontal overflow was false at 1280×800, 768×1024, and 390×844. At 1280 the menu button computed `display: none` and the primary links were in the tree. At 768 and 390 the menu button computed `display: flex`. |
| A11Y-05 focus ring | PASS | Accent `#8c6a3d` on background `#f6f3ee` is 4.47:1, above the 3:1 non-text minimum. |
| A11Y-05 muted text | FAIL | Featured lede computed `rgb(120, 113, 108)` on `rgb(246, 243, 238)` at 14.6px. Ratio 4.33:1, below 4.5:1. |
| CAT-04 | PASS | The ring page states "DEMONSTRATION DATA. Not a real listing." |
| EDGE-04 | FAIL | `inc/config.php` sets the four discovery switches to `no`. Wishlist, preview, and swatch classes still register their hooks, and recently viewed defaults its option to `yes`. The 8080 product page did not render those buttons in this session. |
| PERF-03 | FAIL to meet the target | One laboratory sample at 520px: TTFB 4.96 s, FCP 6.90 s, CLS 0, 18 resources, 161490 transferred bytes. LCP entries were empty. INP was not produced. A later sample during an image download (TTFB 73 s) is discarded. These are not field numbers. |
| HOST-02 | PASS | `tools/qa/isolated-backup.ps1` restored one seeded row on a new MariaDB 11 container named `fs-qa-mariadb-isolated`, then removed the container and the dump. The first attempt failed during startup and was rerun. The demonstration databases were not used. |
| CHK-01 through CHK-05, JOUR-02, EDGE-03, ORD, NTF, ISO-04 row read, SEC-01, SEC-03 through SEC-07, hosted deploy | NOT RUN or BLOCKED | No order was placed and no demonstration database was restored. SMTP is not configured. InfinityFree was not used. |

**Recommendation: NO-GO.** See `RELEASE_CHECKLIST.md`.

## 9. Final acceptance suite

Prepared on 8 December 2026 by release QA on `phase5/agent-c`. The row source is `tools/qa/acceptance-catalog.php`. A row in this section is not a product PASS. Integrated rows stay **NOT RUN** until the integrator supplies the new fixed release SHA and that SHA is the commit checked out in this worktree.

Run preparation, which does not open a shop database:

`php tools/qa/run-acceptance.php`

Integrated execution also requires `FS_RELEASE_SHA` equal to `HEAD`, `FS_RUN_INTEGRATED=1`, `FS_ACCEPT_DATABASE=fashion_store_agent_c`, and an `FS_ACCEPT_URL` that is not port 8080, 8081, or 8082. The runner still does not click the browser journeys. Those stays manual on the isolated site. `tools/qa/isolated-agent-c.ps1` is a dry run unless `-Apply` is passed with a MariaDB client and a defaults file kept outside this repository. `tools/qa/isolated-backup.ps1` remains the throwaway-container backup and does not attach to a shop database.

| Area | Cases | Result until the release SHA |
| --- | --- | --- |
| Previous defect regressions | REG-SKU-01, REG-SKU-02, REG-PREV-01, REG-PREV-02, REG-HOME-01, REG-GAL-01, REG-NAV-01, REG-STYLE-01, REG-WIDTH-01, REG-EMOJI-01, REG-PAY-01, REG-FEAT-01, REG-CON-01, REG-PKG-01, REG-KEEP-01 | NOT RUN, except REG-PKG-01 which only forbids packaging during preparation |
| CF1, CF2, CF3, CF5 | CF1-01, CF2-01, CF3-01, CF5-01 | BLOCKED. No written criterion |
| CF4 draft policy links and terms | CF4-01, CF4-02 | NOT RUN |
| CF6 meta description | CF6-01 | NOT RUN. Fallback sentence is unspecified |
| SKU and variation search | REG-SKU-01, REG-SKU-02, SRCH-01 | NOT RUN in the browser. Pure term handling is a preparation lock |
| Quick preview | REG-PREV-01, REG-PREV-02, PREV-01 | NOT RUN |
| Gallery | REG-GAL-01 | NOT RUN |
| Complete the Look | LOOK-01 | NOT RUN |
| Shop by Occasion | OCC-01 | NOT RUN |
| Shop by Colour | COL-01 | NOT RUN |
| Shoppable lookbooks | BOOK-01 | NOT RUN |
| Gifting and curated sets | GIFT-01 | NOT RUN |
| Guest COD | COD-G-01, REG-PAY-01 | NOT RUN |
| Registered COD | COD-R-01 | NOT RUN |
| Stock reduction and cancellation | STK-01 | NOT RUN |
| Customer-data isolation | ISO-01, COD-R-01 | ISO-01 is pure and may pass in preparation. Live rows stay NOT RUN |
| 360px journey | MOB360-01, REG-WIDTH-01 | NOT RUN |
| 390px journey | MOB390-01 | NOT RUN |
| Security and permissions | SEC-01, SEC-02 | SEC-01 NOT RUN on a site. SEC-02 BLOCKED until a public host exists |
| Backup and restoration | BAK-01 | NOT RUN for this SHA. The throwaway script is the procedure |
| PHP 8.4 | PHP-01 | NOT RUN as a release result. Preparation may run the same commands on the current HEAD |
| Performance and accessibility | PERF-01, A11Y-01, REG-CON-01, REG-STYLE-01 | NOT RUN in the browser |

### Missing acceptance criteria

- CF1, CF2, CF3, and CF5 have no definition in `FINAL_HANDOFF.md`, `FEATURE_MATRIX.md`, or `FINAL_PRODUCT_REQUIREMENTS.md`.
- CF6 names a safe fallback that must not duplicate metadata. It does not say which sentence may be used. The case allows only the existing site title or brand name, or no description.
- Occasion terms are owner-created on `pa_occasion`. A catalogue task names Mehndi, Barat, Walima, Nikah, Eid, Office, Party, and Everyday. Those names are not confirmed, so OCC-01 does not require them.
- The parallel storefront task names Wear It With. `FINAL_HANDOFF.md` requires product-page upsells and cart cross-sells. Wear It With is not an acceptance criterion.
- No production gift price, lookbook page, photograph, legal fact, WhatsApp number, or delivery price is specified. A blank gift price is not a band. Launch blockers B1–B5 in `RELEASE_CHECKLIST.md` remain.
- `FEATURE_MATRIX.md` has no class yet for the five mandatory differentiators. The requirements define the behaviour. The matrix does not.
