# Deployment

Manual install for InfinityFree. Nothing in this process connects to the host from the repository, and no agent should run these steps on its own. Public upload waits for the project director and the store owner. Host limits, file-size caps, and the current no-go note are in `DEPLOYMENT_GUIDE.md` and `RELEASE_CHECKLIST.md`.

The zip contains the child theme only. WordPress, Astra, and WooCommerce are installed on the server.

## Before packaging

1. Put the real shop facts in `wp-content/themes/astra-child/inc/config.php`.
2. Leave `whatsapp.number` empty. After activating Fashion Store Checkout, save the business number on its settings screen.
3. Leave email, phone, address, city, country, and hours empty until the business provides them.
4. Keep `store.currency` as `PKR` and `store.payment_gateway` as `cod`. Do not invent a delivery price in that file.
5. Run `php tools/check-theme.php`.
6. Build the zip:

```powershell
powershell -File tools/package-release.ps1
```

The same command writes `dist/astra-child.zip`, `dist/fs-checkout.zip`, and `dist/fashion-store-catalogue.zip`. Each archive uses forward-slash entry names and a folder at the root. Checksums are written to `dist/SHA256SUMS.txt`. Do not zip the Git repository, `wp-config.php`, or database dumps.

## Host setup

1. Create the free site in the InfinityFree control panel. Create a MySQL database and an FTP account. Store those passwords in a password manager, not in GitHub.
2. Install WordPress with Softaculous into the site root (`htdocs`). Use the MySQL database from step 1. Set the site title to the brand name.
3. In the control panel, turn on the free SSL certificate. After it is active, set WordPress Address and Site Address to `https://`.
4. InfinityFree free hosting runs PHP 8.4 and does not offer a version picker. Confirm the current version in the control panel before upload. Theme code stays compatible with that runtime.
5. In WordPress, open Plugins → Add New and install WooCommerce. In the wizard, skip Jetpack and any paid add-on. Create the shop pages. Enable Cash on Delivery and leave card gateways off.
6. Add one shipping zone that covers the delivery country, with either free shipping or a flat rate.
7. Open Appearance → Themes → Add New, install Astra, and leave it installed.
8. Upload `dist/astra-child.zip` with Appearance → Themes → Add New → Upload Theme. Activate **Garments & Jewellery**. Astra must remain installed because this is a child theme.
9. Open Settings → Permalinks, choose Post name, and save.
10. Open Settings → Reading if you want a static home page. The storefront template also applies when the latest-posts homepage is in use. It does not replace a homepage that is the WooCommerce shop.

If the uploader rejects the zip, use the panel File Manager or FTP. Extract into the directory that contains `wp-config.php`, under `wp-content/themes/astra-child`. Upload text files as UTF-8.

## After upload

- Confirm the active theme is Garments & Jewellery and Astra is still installed.
- View source on the home page and confirm `--gj-color-primary` is present.
- Walk home, shop, a product, cart, and checkout on a narrow viewport and a wide one.
- Place a Cash on Delivery test order only if you are willing to create a real order row in that database. Delete that test order in WooCommerce afterward. Do not export it into Git.
- Open a product WhatsApp link and confirm the message names the product.

## Server file that never enters Git

On the host's `wp-config.php`, after the salts from `https://api.wordpress.org/secret-key/1.1/salt/`:

```php
define( 'DISALLOW_FILE_EDIT', true );
```

Do not add that file to this repository.

## Limits of the free plan

InfinityFree is enough for a small COD catalogue. Expect visit-driven WP-Cron, modest upload limits, and no SSH. Keep images small. Do not install extra plugins for cache, forms, or payments.

There is no staging site. Keep the previous `astra-child.zip` on your computer. To roll back, upload that zip again, or activate Astra long enough to recover. Database rollback is a phpMyAdmin export you store outside Git.

## GitHub

Create an empty repository on GitHub Free, then push this project from your machine:

```bash
git remote add origin <repository-url>
git push -u origin main
```

Do not add a GitHub Action that deploys to InfinityFree. Do not store the FTP password in the repository or in an Actions secret for this project.

## Launch check

- [ ] Config has the real WhatsApp number and business facts
- [ ] `php tools/check-theme.php` passed before packaging
- [ ] HTTPS works
- [ ] Permalinks are Post name
- [ ] Astra is installed and the child theme is active
- [ ] WooCommerce shop, cart, checkout, and My Account pages exist
- [ ] Cash on Delivery is the payment method in use
- [ ] One shipping zone exists
- [ ] WhatsApp prefill includes the product name
- [ ] Phone-width layout does not cover the checkout button
