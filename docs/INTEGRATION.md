# Integration status

Phase 2 consolidated the parallel work in the single workspace `C:/Fashion Store` on branch `main`. There were no other Git worktrees. `AGENTS.md`, `PROJECT_MASTER.md`, and `AGENT_TASKS.md` are in that workspace and in the first commit. Agents that reported those files missing were not reading this worktree at the time they looked.

## What is integrated

- Astra child theme `wp-content/themes/astra-child`, including the storefront homepage.
- Catalogue plugin `wp-content/plugins/fashion-store-catalogue`. It was moved out of `catalogue/` so WordPress can load it. The theme catalog module stays empty.
- Checkout and WhatsApp plugin `wp-content/plugins/fs-checkout`. The theme checkout and WhatsApp modules stay empty.
- One packager, `tools/package-release.ps1`. `tools/package-theme.ps1` and `tools/qa/package-deployable.ps1` call it. It takes an exclusive lock, writes each zip to a `.partial` file, and renames it only after the archive is closed.

## WhatsApp

The live number is the Fashion Store Checkout option `fs_checkout_settings` key `whatsapp_number`, edited at WooCommerce admin page `fs-checkout`. Theme `inc/config.php` key `whatsapp.number` stays empty. While the plugin is active, `gj_whatsapp_number()` reads only the plugin value.

## Not done

These items are still open. None of them were treated as passed runtime tests.

### P0 — blocks a public launch

- No WordPress, Astra, or WooCommerce installation has been exercised in a browser.
- Business facts are empty: legal name, email, phone, address, city, country, and hours.
- The WhatsApp number has not been supplied.
- Delivery charges are blank, so checkout cannot quote a real delivery fee.

### P1 — blocks a confident local runtime test

- Install WordPress with the free Local app, then install Astra and WooCommerce from wordpress.org.
- Activate `astra-child`, `fashion-store-catalogue`, and `fs-checkout`.
- Walk home, shop, product, cart, and checkout at phone width and desktop width.
- Confirm Cash on Delivery is the gateway and the WhatsApp control stays hidden until a number is saved.

### P2 — follow-up, not a launch secret

- `tools/qa/package-deployable.ps1` no longer writes its own zip. Older notes that quote a fixed catalogue zip size are stale; use `dist/SHA256SUMS.txt`.
- Demonstration product rows live in the catalogue import file and are marked `DEMONSTRATION`. They are not the shop inventory.
- The checkout plugin can set the WooCommerce default country to `PK` on first activation when the current value is empty or the WooCommerce sample default. Confirm the country with the business before launch.
