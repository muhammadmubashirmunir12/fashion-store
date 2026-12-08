# Deployment guide — InfinityFree

**Owner:** Agent E (testing, security, and deployment)  
**Date:** 8 December 2026  
**Applies to:** the garments and jewellery WordPress store (WooCommerce, Astra child theme, Cash on Delivery, WhatsApp links, PKR)  
**This guide does not deploy the site.** Public upload waits for approval from the project director and the store owner.

Limits below are taken from InfinityFree's own documentation and staff replies. Confirm them again in VistaPanel on the day of upload. Free-hosting limits change without notice to this repository.

## 1. Hosting limitations

Sources checked 28 November 2026:

- [Which PHP version does my website use?](https://forum.infinityfree.com/t/which-php-version-does-my-website-use/122048) (official, 20 November 2026)
- [What can I do with my hosting account](https://forum.infinityfree.com/t/what-can-i-do-with-my-hosting-account/49316)
- [Why are my files deleted after uploading them?](https://forum.infinityfree.com/t/why-are-my-files-deleted-after-uploading-them/49310)
- [File size and upload limits](https://forum.infinityfree.com/t/file-size-and-upload-limits/49308)
- [Free plan details, staff and admin replies](https://forum.infinityfree.com/t/request-for-details-regarding-your-free-hosting-plan/119773) (17 July 2026)
- [SMTP is allowed to external providers; PHP mail is not](https://forum.infinityfree.com/t/smtp/112151)
- [htdocs `.htaccess` is editable; the account-root `.htaccess` is not](https://forum.infinityfree.com/t/assistance-required-for-smtp-configuration-and-htaccess-permissions/102722)

| Limit | What it means for this store |
| --- | --- |
| PHP 8.4 only | Free hosting does not offer a PHP version picker. A July 2026 volunteer reply that said "8.3 only" is superseded by the 20 November 2026 documentation and by staff confirmation in October 2026 that free servers run PHP 8.4 (8.4.27 after the October security update). Custom code must run on PHP 8.4. WordPress and WooCommerce must be current releases that support PHP 8.4. |
| No SSH, Git, or cron | Nothing can be deployed with `git pull` on the server. WordPress pseudo-cron (a visitor hitting `wp-cron.php`) is the scheduler. Do not depend on a real cron job for order mail. |
| No email accounts and no PHP `mail()` | WooCommerce's default new-order and customer emails will not leave the server. External SMTP on port 587 with STARTTLS is allowed by the host, but it needs a mailbox the owner controls and a plugin or custom mailer. That setup is outside this release until the owner approves it. WhatsApp `wa.me` links do not need mail. |
| 5 GB disk | WordPress, WooCommerce, Astra, the child theme, and product images must stay inside 5 GB. Do not host video files. |
| 50,000 hits per day | Every image, CSS file, and script request counts as a hit. There is no separate monthly bandwidth cap. A heavy homepage shortens how many visits the shop can take. |
| Fair-use CPU, memory, and inodes | VistaPanel documents the exact thresholds. A catalogue import or a backup plugin can trip them. There is no uptime SLA. |
| File size caps, enforced by deletion | HTML, PHP, and JS files: **1 MB** each. `.htaccess`: **10 KB**. Every other file, including zip archives and images: **10 MB**. Over-limit files can look uploaded and then disappear. |
| PHP upload limit 20 MB | WordPress media and the theme uploader reject files over 20 MB even before the 10 MB on-disk cap deletes a stored zip. |
| Upload location | Website files live in the domain's `htdocs` folder. Files outside `htdocs` are deleted. |
| No remote MySQL | The database is reachable only from the website on that account, through phpMyAdmin in VistaPanel. |
| SSL | A free subdomain (`*.infinityfreeapp.com`, `*.rf.gd`, and similar) gets a managed certificate. A custom domain's certificate is installed by the owner and is **not** auto-renewed. |
| Control panel | VistaPanel, with FTP and a file manager. |
| Disabled PHP functions | Shell and process functions (`exec`, `shell_exec`, `system`, `passthru`, `proc_open`, and related calls) are disabled. `set_time_limit` and `sleep` have been disabled on these servers. Custom code must not call them. `phpinfo` has been disabled in older images; the November 2026 official check still uses a temporary `phpinfo` file. Delete that file immediately either way. |
| Bot filter | The host blocks many non-browser clients. Test with a browser. |
| Ads | The host does not inject ads. The Site.Pro builder does, so do not use that builder. |
| WordPress core | Do not upload WordPress by FTP. Large core JavaScript files can exceed 1 MB and be deleted. Use the VistaPanel WordPress installer. |

WooCommerce and Astra are installed from the WordPress admin on the server (Plugins → Add New, Appearance → Themes → Add New) so their packages are fetched by the host. If a package zip is deleted before it extracts because it is over 10 MB, stop and extract it on a computer, then upload the **extracted** folders by FTP. Each PHP, HTML, and JS file inside must still be under 1 MB.

## 2. Required configuration

Do this on the hosting account. Do not commit the resulting secrets.

### 2.1 Account and WordPress

1. The owner creates the InfinityFree account and a website. Prefer a free subdomain for the first public URL so HTTPS is managed.
2. Install WordPress from VistaPanel into that domain's `htdocs`.
3. In VistaPanel → MySQL, create a database and user. Point WordPress at them during install. Store the password only in `wp-config.php` on the server.
4. Set the WordPress address and site address to `https://` plus the hostname.
5. Timezone: `Asia/Karachi`. Date and currency are then set again by WooCommerce.
6. Permalinks: **Post name**. Confirm `htdocs/.htaccess` exists, is under 10 KB, and contains the WordPress rewrite block. The account-root `.htaccess` is not the file WordPress edits.
7. Until the director and owner approve launch: Settings → Reading → discourage search engines.
8. Create a shop-manager user whose username is not `admin`. Keep the password out of git, chat logs, and screenshots.
9. Production `wp-config.php` must define unique salts, `WP_DEBUG` false, `WP_DEBUG_DISPLAY` false, and `DISALLOW_FILE_EDIT` true. Leave `DISALLOW_FILE_MODS` false so the owner can still update plugins from wp-admin.

### 2.2 Store

1. Install and activate the current Astra theme and WooCommerce from wordpress.org.
2. Upload and activate the child theme zip from `dist/` (section 4). Appearance → Themes → Add New → Upload Theme. If the upload is rejected, use FTP to `htdocs/wp-content/themes/<child-theme-slug>/`.
3. WooCommerce → Settings → General: store country Pakistan, currency **PKR** (Pakistani rupee), selling location as the owner configured.
4. WooCommerce → Settings → Payments: enable **Cash on Delivery** only.
5. WooCommerce → Settings → Shipping: a Pakistan zone and a rate whose amount matches the central business config. Do not type a second, different price into the theme.
6. WooCommerce → Settings → Accounts and privacy: allow guest checkout. Require the phone, address, and city fields the checkout module added.
7. WooCommerce → Settings → Products: enable stock management if the catalogue module expects it.
8. Import the demonstration CSV only after the catalogue agent's instructions. Leave demonstration products identifiable. Remove or draft them before the owner announces the shop as open for real goods.
9. Set the WhatsApp number, brand name, and colours only through the central config the architect created. If that file is still a placeholder, do not publish the WhatsApp button.

### 2.3 HTTPS

1. On a free subdomain, open the site with `https://` and confirm the padlock.
2. In `htdocs/.htaccess`, above the WordPress block, add a short redirect from HTTP to HTTPS only if VistaPanel has not already forced HTTPS. Keep the whole file under 10 KB.
3. In WordPress, replace any `http://` media URLs (WooCommerce → Status → Tools, or a search of post content) so pages do not mix content.
4. For a custom domain, install a certificate the host accepts and put a renewal reminder on the owner's calendar. An expired custom certificate is a launch blocker.

### 2.4 Permissions

VistaPanel and FTP are the controls. There is no shell `chmod` from this project.

| Path | Expected |
| --- | --- |
| Directories under `htdocs` | 755 |
| Files | 644 |
| `wp-config.php` | 640 or 644, never 666 or 777 |
| `wp-content/uploads` | writable by PHP, still not 777 |
| `wp-content/upgrade` | writable during updates, created by WordPress |

After install, delete `phpinfo.php` if one was created, and do not leave `wp-config.php` copies, database dumps, or the `dist/` zip inside `htdocs`.

### 2.5 Order notifications

Treat these as three different systems:

| Channel | Expectation on InfinityFree |
| --- | --- |
| WooCommerce order in wp-admin | Required. Checkout must create this without email. |
| Customer and admin email | Will not send through PHP `mail()`. Mark NTF-01 and NTF-02 FAIL or BLOCKED until the owner configures external SMTP and a real message is received. Do not install an SMTP plugin as part of an unapproved release. |
| WhatsApp link | Opens a draft chat for the customer. It is not a delivery receipt and it does not create the order. |

The owner needs an operating procedure for the gap: check WooCommerce → Orders on a schedule, because new-order email is not reliable on this host.

## 3. What is uploaded from this repository

Upload only the custom child theme and any custom plugin this project owns.

Do not upload:

- WordPress core, WooCommerce, or Astra (install those on the server)
- `.git`, `node_modules`, agent notes, test CSVs that contain real customers
- `wp-config.php`, database dumps, SMTP passwords
- Demonstration product photos that the catalogue marked as non-distributable

## 3a. Packages on disk

The zips in `dist/` were written on 28 November 2026. On 8 December 2026 they still did not contain the order-tracking class or the wishlist class. Do not upload them. QA does not build a replacement archive. When the architect runs `tools/package-release.ps1`, compare the new checksums with `dist/SHA256SUMS.txt` and scan the new zips before any upload.

The 28 November sizes were `dist/astra-child.zip` 22551 bytes, `dist/fs-checkout.zip` 28228 bytes, and `dist/fashion-store-catalogue.zip` 29146 bytes. A later note that quotes a different size is stale until a new archive is actually built.

## 3b. Earlier package notes

`tools/qa/package-deployable.ps1` was run after the architecture landed. It writes forward-slash paths, which the WordPress uploader on Linux can extract. Every zip is far under the 10 MB cap.

| Zip | Bytes | Upload to | Notes |
| --- | --- | --- | --- |
| `dist/astra-child.zip` | 12153 | Appearance → Themes → Upload, then activate **Garments & Jewellery** | The theme the architect owns. Astra must already be installed. |
| `dist/fashion-store-catalogue.zip` | see SHA256SUMS.txt | Plugins → Add New → Upload, then activate | Source is `wp-content/plugins/fashion-store-catalogue/`. The zip root is the plugin folder. |
| `dist/fs-checkout.zip` | 28342 | Plugins → Add New → Upload, then activate | Guest checkout, Cash on Delivery alignment, shipping zones, WhatsApp links. |
| `dist/snapshot-fashion-store-not-for-deploy.zip` | 18005 | Do not upload | Point-in-time copy of a second child theme that is no longer in `wp-content/themes`. Uploading it would create a competing theme. |

Uploading only `astra-child.zip` does not enable the catalogue or the checkout plugin. All three current zips are required, plus Astra, WooCommerce, and WordPress from the host.

`docs/DEPLOYMENT.md` tells the owner to pick PHP 8.0 or 8.1 in a PHP selector. That step does not match the host. Free hosting runs PHP 8.4 and does not offer a version picker (InfinityFree documentation, 20 November 2026). Leave the server on the PHP version VistaPanel already uses. That file belongs to the architect and was not changed.

`tools/package-theme.ps1` builds `dist/astra-child.zip` as well and does not check the 1 MB file cap. Prefer `tools/qa/package-deployable.ps1` because it checks the caps and also packs the two custom plugins.

## 4. Small zip packages

`tools/qa/package-deployable.ps1` builds one zip per custom theme or plugin. It refuses to zip a tree that breaks InfinityFree's file caps.

Run it from the repository root after the child theme exists:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\tools\qa\package-deployable.ps1
```

The script writes `dist/*.zip` and prints the size of every packaged file. Each zip must be under 10 MB. Each HTML, PHP, and JS file inside must be under 1 MB. CSS and images must be under 10 MB each.

If a zip would exceed 10 MB, do not raise the limit. Deploy that component by FTP as loose files:

1. Connect with the FTP host, username, and password from VistaPanel → FTP Details. Use FTP or FTPS as the panel instructs. Do not put those credentials in this repo.
2. Change to `htdocs/wp-content/themes/` or `htdocs/wp-content/plugins/`.
3. Upload the theme or plugin directory. Skip `.git`, `.github`, `tests`, `node_modules`, and markdown files.
4. After transfer, refresh the remote listing and confirm no PHP or JS file is missing. A missing file usually means it was over 1 MB and the host deleted it.
5. In wp-admin, activate the theme or plugin.

File Manager upload is acceptable for a single zip under 10 MB. The same deletion rules apply.

## 5. Order of operations on launch day

Only after `RELEASE_CHECKLIST.md` is signed off and the director and owner have approved:

1. Confirm a fresh database backup from phpMyAdmin exists on the owner's computer, not in the web root.
2. Upload the approved `dist` zip or FTP tree.
3. Activate the child theme.
4. Apply section 2. Flush permalinks by opening Settings → Permalinks and saving once.
5. Run the hosted half of `TEST_PLAN.md` (HTTPS, checkout, order record, email, mobile).
6. Turn off "discourage search engines" only when those hosted cases pass and the owner wants to be found.
7. Cancel the test orders or mark them with a private note so they are not shipped.

## 6. Rollback

Do not run a restore against the local demonstration databases on ports 8080 and 8081. Those already hold test orders.

1. Activate the parent Astra theme in wp-admin. The store keeps WooCommerce data.
2. If the child theme took the site down, rename its folder over FTP to `<slug>.off` and reload. WordPress will fall back to a default theme.
3. Restore the phpMyAdmin backup only if a bad import changed products or orders. Restoring an old database after real orders have arrived will delete those orders.
4. Do not restore by uploading a full WordPress zip over FTP.
5. A throwaway MariaDB drill lives in `tools/qa/isolated-backup.ps1`. It creates `fs-qa-mariadb-isolated`, dumps one seeded row, restores it, and deletes that container. It is not a backup of the shop.

Password recovery stays on the WooCommerce lost-password form. It sends mail through WordPress. Until the owner connects an external SMTP account on port 587 with STARTTLS and a real message arrives, treat password recovery and order email as unproven. Do not install an SMTP plugin as part of an unapproved release. The owner checks WooCommerce → Orders on a schedule while mail is unproven.

## 7. Compatibility checks before upload

These are repository checks. They are not a substitute for a browser test on PHP 8.4.

| Check | How |
| --- | --- |
| Syntax | `php tools/check-theme.php`. On 8 December 2026 this passed on PHP 8.3.37 and on PHP 8.4.28. |
| File caps | `package-deployable.ps1` |
| Secrets | Search for database passwords, authentication salts, PEM private-key blocks, SMTP passwords, and real customer exports |
| PHP 8.4 | No calls to removed PHP 8.4 behaviour, and no `each()`, `create_function()`, or utf8_encode/utf8_decode in custom code |
| Host functions | No `exec`, `shell_exec`, `passthru`, `proc_open`, `set_time_limit`, or `sleep` in custom code |
| Core integrity | The diff contains no edits under a bundled `wordpress/` or `woocommerce/` core tree |

Record the command output in `RELEASE_CHECKLIST.md` on the day it is run.
