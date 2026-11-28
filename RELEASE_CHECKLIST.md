# Release checklist — garments and jewellery store

**Owner:** Agent E (testing, security, and deployment)  
**Reviewed:** 28 November 2026  
**Target host:** InfinityFree free hosting  
**Public deploy:** not done, and not authorised.

Status words are defined in `TEST_PLAN.md`: **PASS**, **FAIL**, **BLOCKED**, **NOT RUN**. A row is PASS only when that check was executed.

## Recommendation

### NO-GO

The shop is not ready for a public launch.

What was actually executed:

- PHP 8.4.28 syntax check of every repository PHP file (48 files, 0 failures).
- Architect contract test `php tools/check-theme.php` (exit 0, "OK 21 PHP files linted" for the theme and `tools/` only).
- Checkout pure tests for phone, address, honeypot, delivery rates, and `wa.me` message text (all passed). These tests do not create a WooCommerce order.
- `node --check` on `fs-checkout` `checkout.js`, `whatsapp.js`, and `admin.js`.
- File-size measurement against InfinityFree caps, and four zip packages.
- A repository search for secrets.
- A read of `PROJECT_MASTER.md`, `AGENTS.md`, `AGENT_TASKS.md`, `docs/DEPLOYMENT.md`, the theme modules, and the two plugins.

What was not executed, and why the launch stops:

- No WordPress, WooCommerce, or Astra process is running in this workspace.
- Docker Desktop is installed, and its engine was not running (`dockerDesktopLinuxEngine` pipe missing). A local shop was not started.
- No InfinityFree account or hostname was provided. HTTPS, permissions, a real checkout, and a real order row were not observed.
- The homepage template does not render a homepage body. `front-page.php` calls `gj_storefront_render_home()` only if that function exists, and nothing in the repository defines it.
- Theme config has an empty phone, address, email, and WhatsApp number. The live WhatsApp number is the Fashion Store Checkout setting, which is also empty.
- Order email was not received by anyone. On this host, PHP `mail()` is unavailable, so email remains a separate open item even after a future checkout PASS.

## 1. Architecture gate

| Item | Status | Evidence |
| --- | --- | --- |
| `PROJECT_MASTER.md`, `AGENTS.md`, `AGENT_TASKS.md` read | PASS | Read on 28 Nov 2026. Not modified. |
| Agent E stayed out of theme, catalogue, and checkout source | PASS | Edits are `TEST_PLAN.md`, `DEPLOYMENT_GUIDE.md`, `RELEASE_CHECKLIST.md`, and `tools/qa/package-deployable.ps1`. `dist/` holds built zips. |
| One child theme to activate | FAIL | `astra-child` is the theme in the tree. A second theme, `fashion-store`, existed, was packaged, and then disappeared from `wp-content/themes`. The leftover zip is named `dist/snapshot-fashion-store-not-for-deploy.zip`. |
| Modules integrated into one shop | FAIL | Catalogue and checkout are plugins. Their theme modules are empty on purpose. The storefront home function they would call is missing. Content pages are not created. |

`AGENTS.md` assigns root `*.md` and `tools/` to the architect. These three launch documents and `tools/qa/` were added because this role was told to produce them. The architect's files were left as they were.

## 2. Functional cases

| ID | Case | Status | Evidence |
| --- | --- | --- | --- |
| HP-01 | Homepage load | NOT RUN | No site. Source shows the routed front page would call a missing renderer and otherwise output header and footer only. |
| HP-02 | Homepage before products | NOT RUN | |
| HP-03 | Featured products in PKR | NOT RUN | |
| NAV-01 | Header navigation | NOT RUN | |
| NAV-02 | Mobile menu | NOT RUN | The menu script that was in the removed `fashion-store` theme is not in `astra-child`. |
| NAV-03 | Empty cart link | NOT RUN | |
| CAT-01 | Garment categories | NOT RUN | Category tree exists in the catalogue plugin. It has not been installed into WooCommerce here. |
| CAT-02 | Jewellery categories | NOT RUN | Same as CAT-01. |
| CAT-03 | Category hierarchy | NOT RUN | |
| CAT-04 | Demonstration products are labelled | NOT RUN | CSV rows are named `[DEMONSTRATION]` and say they are not real listings. They were not imported into a shop. `Published` is `-1` and catalog visibility is `hidden` on the parent rows that were inspected. |
| SRCH-01 | Search hit | NOT RUN | |
| SRCH-02 | Search miss | NOT RUN | |
| SRCH-03 | Attribute filter | NOT RUN | |
| VAR-01 | Garment variation | NOT RUN | Demonstration CSV contains a variable women's garment. It was not purchased or viewed in a browser. |
| VAR-02 | Jewellery variation | NOT RUN | Demonstration CSV contains a variable ring. Not viewed in a browser. |
| VAR-03 | Variation gallery | NOT RUN | |
| VAR-04 | Simple product | NOT RUN | |
| CART-01 | Add to cart | NOT RUN | |
| CART-02 | Update quantity | NOT RUN | |
| CART-03 | Remove line | NOT RUN | |
| CART-04 | Two lines survive refresh | NOT RUN | |
| CHK-01 | Guest checkout fields | NOT RUN | Plugin code and pure tests cover validation. No checkout page was submitted. |
| CHK-02 | Invalid checkout blocked | NOT RUN | Pure test "incomplete customer returns five errors" passed in CLI. The checkout form was not submitted. |
| CHK-03 | Cash on Delivery order | NOT RUN | |
| CHK-04 | Shipping charge matches config | NOT RUN | Pure tests check rate matching. No WooCommerce total was calculated. |
| CHK-05 | Checkout on a phone-width viewport | NOT RUN | |
| WA-01 | WhatsApp href uses config number | NOT RUN | Theme `whatsapp.number` is `''`. Plugin default number is empty (pure test passed). No link was clicked. |
| WA-02 | Message includes variation, quantity, price | NOT RUN | Pure test built that text for fixture data and confirmed the URL text has no address and no customer phone. No browser link was opened. |
| WA-03 | Link opens a new tab | NOT RUN | |
| WA-04 | Empty number does not invent a link | NOT RUN | CLI: missing number hides the link. Theme helper test inside `check-theme.php` also requires an empty number to hide the link. Not confirmed in a browser. |
| RSP-01 | Desktop 1280×800 | NOT RUN | |
| RSP-02 | Tablet 768×1024 | NOT RUN | |
| RSP-03 | Mobile 390×844 | NOT RUN | |

## 3. Engineering, accessibility, performance

| ID | Case | Status | Evidence |
| --- | --- | --- | --- |
| SYN-01 | PHP syntax | PASS | `C:\Users\muham\AppData\Local\Temp\php84\php.exe` is PHP 8.4.28. `php -l` on 48 PHP files: 0 failures. `php tools/check-theme.php`: exit 0. |
| SYN-02 | File size caps | PASS | Walk of the repo found no HTML, PHP, or JS file at or over 1 MB, no `.htaccess` at or over 10 KB, and no other file at or over 10 MB. Zips are 12–30 KB. |
| SYN-03 | Browser console | NOT RUN | `node --check` passed for the three `fs-checkout` scripts. No document was loaded. |
| A11Y-01 | Keyboard | NOT RUN | |
| A11Y-02 | Alt text | NOT RUN | |
| A11Y-03 | Contrast | NOT RUN | |
| A11Y-04 | Reduced motion | NOT RUN | |
| PERF-01 | Homepage weight | NOT RUN | |
| PERF-02 | Hit count | NOT RUN | Host cap remains 50,000 hits/day. Not measured. |

## 4. Security and hosting

| ID | Case | Status | Evidence |
| --- | --- | --- | --- |
| SEC-01 | HTTPS | NOT RUN | No hostname. |
| SEC-02 | Secrets in the repository | PASS | Search for private keys, `DB_PASSWORD`, `AUTH_KEY`, and live SMTP passwords found only the words inside `tools/check-theme.php` and this guide. No `wp-config.php` or `.env`. Business email in `inc/config.php` is empty. Fixture number `923001112233` is used in tests, not in `inc/config.php`. |
| SEC-03 | Sensitive URLs denied | NOT RUN | |
| SEC-04 | Errors hidden from shoppers | NOT RUN | |
| SEC-05 | Permissions | NOT RUN | No hosted tree. |
| SEC-06 | Admin user and file editor | NOT RUN | |
| SEC-07 | `readme.html` and XML-RPC | NOT RUN | |
| DEP-01 | Deploy zips | PASS | `dist/astra-child.zip` (12153 bytes), `dist/fs-checkout.zip` (28342), `dist/fashion-store-catalogue.zip` (29132). Zip entries use forward slashes and the correct top folder. |
| DEP-02 | WordPress via VistaPanel | NOT RUN | Not installed. |
| DEP-03 | Permalinks and `.htaccess` | NOT RUN | |
| DEP-04 | Host PHP 8.4, then delete `phpinfo` | NOT RUN | Local lint used 8.4.28. The host was not inspected. |
| DEP-05 | No disabled host functions in custom code | PASS | Search of PHP for `exec(`, `shell_exec`, `passthru`, `proc_open`, `set_time_limit`, and `sleep(` found `exec(` only in `tools/check-theme.php`, which is a local contract test and is not inside the theme or plugin zips. |

`docs/DEPLOYMENT.md` still says to choose PHP 8.0 or 8.1. Free hosting does not offer that choice and runs PHP 8.4. Follow `DEPLOYMENT_GUIDE.md` for the host limits. The architect owns `docs/DEPLOYMENT.md`.

## 5. Orders and notifications

| ID | Case | Status | Evidence |
| --- | --- | --- | --- |
| ORD-01 | Order row in WooCommerce | NOT RUN | No order was placed. |
| ORD-02 | Thank-you page matches that order | NOT RUN | |
| NTF-01 | Admin email received | NOT RUN | Plugin does not call `wp_mail`. WooCommerce would use PHP `mail()`, which InfinityFree does not provide. This stays open until a message is received or the owner accepts manual order checks. |
| NTF-02 | Customer email received | NOT RUN | Same as NTF-01. |
| NTF-03 | WhatsApp did not replace the order | NOT RUN | Pure tests show the link is a `wa.me` URL. No order was created to compare. |

## 6. Owner configuration still required

| Item | Status |
| --- | --- |
| Public hostname with working HTTPS | NOT RUN |
| Real brand facts in `inc/config.php` (legal name, email, phone, address) and the Fashion Store Checkout WhatsApp number | NOT RUN |
| WhatsApp number in theme config and in the checkout plugin settings | NOT RUN |
| Pakistan delivery charges entered in the plugin (blank rows stay inactive) | NOT RUN |
| Decision on email versus checking WooCommerce → Orders by hand | NOT RUN |
| Demonstration CSV stays unpublished, or stays labelled if a row is later made public | NOT RUN |
| Admin password created only on the host | NOT RUN |

Catalogue note for the catalogue owner: the demonstration ring rows use the material text "Sterling Silver". `AGENT_TASKS.md` says not to claim precious-metal purity. The rows are hidden demonstration data. They must not be published with that wording unless the owner changes it.

## 7. Defects to hand back

| ID | Severity | Owner | Summary |
| --- | --- | --- | --- |
| D1 | Launch blocker | storefront | `modules/storefront/templates/front-page.php` calls `gj_storefront_render_home()` and that function is not defined. The home body is empty. |
| D2 | Launch blocker | architect | Two implementation lines exist (theme modules plus `fashion-store-catalogue` and `fs-checkout`). Only the plugins contain the shop behaviour, and they are not activated by the theme. `docs/DEPLOYMENT.md` also tells the owner to select PHP 8.0 or 8.1, which free hosting does not allow. |
| D3 | Launch blocker | content | About, Contact, Shipping, Returns, and Privacy are not created. `modules/content/module.php` is still the empty register function. |
| D4 | Before any real listing | catalog | Demonstration material text "Sterling Silver" conflicts with the task rule against purity claims. Safe while the CSV stays hidden. |
| D5 | Process | architect / Agent E | `dist/snapshot-fashion-store-not-for-deploy.zip` is a leftover theme. Do not upload it. |

Agent E did not patch these files.

## 8. Approval

| Role | Decision | Name | Date | Notes |
| --- | --- | --- | --- | --- |
| Agent E | NO-GO | Agent E | 28 Nov 2026 | Syntax and packaging passed. Shop flows, HTTPS, and order records were not run. |
| Project director | Pending | | | Required before any public upload. |
| Store owner | Pending | | | Required before any public upload. |

## 9. Execution log

| When | Command or check | Result |
| --- | --- | --- |
| 28 Nov 2026 | Read architecture and ownership docs | Read. Not edited. |
| 28 Nov 2026 | `docker info` | Failed. Engine pipe not present. |
| 28 Nov 2026 | PHP 8.4.28 `php -l` on 48 PHP files | 0 failures. |
| 28 Nov 2026 | `php tools/check-theme.php` | Exit 0. `OK 21 PHP files linted.` |
| 28 Nov 2026 | `php wp-content/plugins/fs-checkout/tests/run-pure-tests.php` | `All pure checks passed.` |
| 28 Nov 2026 | `node --check` on three checkout scripts | Exit 0. |
| 28 Nov 2026 | `tools/qa/package-deployable.ps1` | Exit 0. Three deploy zips plus one quarantined snapshot. |
| 28 Nov 2026 | Browser, checkout, HTTPS, wp-admin orders | Not run. |
